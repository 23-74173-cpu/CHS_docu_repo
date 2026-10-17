// Staged concurrency ramp for a *staging* environment only.
//
// Distinct account per virtual user and login throttling are handled
// explicitly:
//
//   * Each VU is assigned one account from K6_ACCOUNTS_FILE, cycling if there
//     are fewer accounts than VUs, so concurrent users are distinct wherever
//     the fixture supplies enough accounts.
//   * `/login` is throttled at 10 attempts/minute/IP. From a single load
//     generator that will trip before 100 VUs. Supply a pre-authenticated
//     cookie per account (`{"email":...,"cookie":"..."}`) to skip login, or
//     stagger logins / allow-list the generator on staging. Login failures are
//     counted (`staged_login_failures`) rather than silently ignored.
//
// Refuses to run unless K6_TARGET_ENV=staging. Never run against production,
// the shared development database, or the shared test database.
//
// Usage:
//   K6_TARGET_ENV=staging \
//   K6_BASE_URL=https://staging.example \
//   K6_ACCOUNTS_FILE=/secure/staging-accounts.json \
//   k6 run tests/load/staged-ramp.js
//
// The end-of-test summary reports p50/p95/p99 of `staged_page_latency` and the
// error rate. Record them with CPU, RAM, DB connections, and queue backlog.
// The repository ships no staging target, so these numbers are NOT VERIFIED.

import http from 'k6/http';
import { check, fail } from 'k6';
import { Trend, Rate } from 'k6/metrics';
import { SharedArray } from 'k6/data';

const baseUrl = (__ENV.K6_BASE_URL || '').replace(/\/$/, '');
const accountsFile = __ENV.K6_ACCOUNTS_FILE || '';
const maxVus = Number(__ENV.K6_MAX_VUS || 100);

const accounts = new SharedArray('accounts', () => {
  if (!accountsFile) return [];
  const parsed = JSON.parse(open(accountsFile));
  if (!Array.isArray(parsed) || parsed.length === 0) return [];
  return parsed;
});

export const options = {
  scenarios: {
    staged_ramp: {
      executor: 'ramping-vus',
      startVUs: 0,
      stages: [
        { duration: '30s', target: 10 },
        { duration: '1m', target: 10 },
        { duration: '30s', target: 25 },
        { duration: '1m', target: 25 },
        { duration: '30s', target: 50 },
        { duration: '1m', target: 50 },
        { duration: '30s', target: Math.max(50, maxVus) },
        { duration: '2m', target: Math.max(50, maxVus) },
        { duration: '30s', target: 0 },
      ],
      gracefulRampDown: '30s',
    },
  },
  thresholds: {
    // Error-rate gate only. Latency is reported, not asserted, because the
    // staging target is not provisioned in this repository.
    http_req_failed: ['rate<0.01'],
  },
};

const pageLatency = new Trend('staged_page_latency', true);
const flowFailures = new Rate('staged_flow_failures');
const loginFailures = new Rate('staged_login_failures');

export function setup() {
  if (__ENV.K6_TARGET_ENV !== 'staging') {
    fail('Set K6_TARGET_ENV=staging. This script must not run against production or shared environments.');
  }
  if (!baseUrl) fail('K6_BASE_URL is required.');
  if (accounts.length === 0) fail('K6_ACCOUNTS_FILE must contain at least one {email,password} or {email,cookie} entry.');
}

function csrfToken(html) {
  const match = html.match(/name="_token" value="([^"]+)"/);
  return match ? match[1] : '';
}

function login() {
  const account = accounts[(__VU - 1) % accounts.length];
  if (account.cookie) {
    return `chs_uim_uat_session=${account.cookie}`;
  }

  const loginPage = http.get(`${baseUrl}/login`);
  const token = csrfToken(loginPage.body);
  const response = http.post(`${baseUrl}/login`, { _token: token, email: account.email, password: account.password }, { redirects: 0 });
  const accepted = check(response, { 'login accepted': (res) => [302, 303].includes(res.status) });
  loginFailures.add(!accepted);
  return response.cookies && response.cookies.chs_uim_session ? `chs_uim_session=${response.cookies.chs_uim_session[0].value}` : '';
}

function page(path, cookie) {
  const response = http.get(`${baseUrl}${path}`, { headers: cookie ? { Cookie: cookie } : {}, tags: { flow: path } });
  pageLatency.add(response.timings.duration);
  const ok = check(response, { [`${path} is successful`]: (res) => res.status < 400 });
  flowFailures.add(!ok);
  return response;
}

export default function () {
  const cookie = login();
  page('/member/dashboard', cookie);
  page('/member/documents', cookie);
  page('/member/requests', cookie);
}
