import http from 'k6/http';
import { check, fail } from 'k6';
import { Trend, Rate } from 'k6/metrics';

const baseUrl = (__ENV.K6_BASE_URL || '').replace(/\/$/, '');
const email = __ENV.K6_EMAIL || '';
const password = __ENV.K6_PASSWORD || '';
const downloadPath = __ENV.K6_DOWNLOAD_PATH || '';

export const options = {
  scenarios: {
    grade_release_spike: {
      executor: 'ramping-vus',
      startVUs: 0,
      stages: [
        { duration: '2m', target: 500 },
        { duration: '3m', target: 1500 },
        { duration: '3m', target: 3000 },
        { duration: '5m', target: 3000 },
        { duration: '2m', target: 0 },
      ],
      gracefulRampDown: '30s',
    },
  },
  thresholds: {
    http_req_failed: ['rate<0.01'],
    http_req_duration: ['p(95)<800'],
  },
};

const pageLatency = new Trend('portal_page_latency');
const flowFailures = new Rate('portal_flow_failures');

export function setup() {
  if (__ENV.K6_TARGET_ENV !== 'staging') {
    fail('Set K6_TARGET_ENV=staging. This script must not run against production.');
  }
  if (!baseUrl || !email || !password) {
    fail('K6_BASE_URL, K6_EMAIL, and K6_PASSWORD are required.');
  }
}

function csrfToken(html) {
  const match = html.match(/name="_token" value="([^"]+)"/);
  return match ? match[1] : '';
}

function page(path) {
  const response = http.get(`${baseUrl}${path}`, { tags: { flow: path } });
  pageLatency.add(response.timings.duration);
  const ok = check(response, { [`${path} is successful`]: (res) => res.status < 400 });
  flowFailures.add(!ok);
  return response;
}

export default function () {
  if (__ITER === 0) {
    const loginPage = http.get(`${baseUrl}/member/login`);
    const token = csrfToken(loginPage.body);
    const login = http.post(`${baseUrl}/member/login`, {
      _token: token,
      email,
      password,
    }, { redirects: 0, tags: { flow: 'login' } });
    const loggedIn = check(login, { 'login accepted': (res) => [302, 303].includes(res.status) });
    flowFailures.add(!loggedIn);
    if (!loggedIn) return;
  }

  page('/member/dashboard');
  page('/member/documents');
  page('/member/requests');
  if (downloadPath) page(downloadPath);
}
