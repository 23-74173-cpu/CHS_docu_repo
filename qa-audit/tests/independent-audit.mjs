// INDEPENDENT QA / SECURITY BROWSER AUDIT
// Written by the external assessor. NOT part of the developer's test suite.
//
// Boots an isolated app on the guarded chs_uim_test database, seeds the
// fictional UAT fixtures with an assessor-chosen password, then probes the
// running app over real HTTP with Playwright. Nothing touches the developer
// database, .env, or production data.
//
// Run: node qa-audit/tests/independent-audit.mjs

import fs from 'node:fs';
import { randomBytes } from 'node:crypto';
import {
  bootApp,
  checkCollector,
  importPlaywright,
  launchBrowser,
} from '../../tests/browser/lib/app-server.mjs';

const { ok, finish } = checkCollector();
const chromium = await importPlaywright();
const password = randomBytes(24).toString('hex');
const { base, stop, artisan } = await bootApp({ uatPassword: password });

const shots = '/tmp/uim-qa-audit';
fs.mkdirSync(shots, { recursive: true });

// Fictional UAT fixtures (idempotent updateOrCreate).
artisan(['db:seed', '--class=UatTestSeeder', '--no-interaction']);
console.log(`# Independent audit app: ${base}`);

const browser = await launchBrowser(chromium);
const anon = await browser.newContext();

async function loginContext(email) {
  const context = await browser.newContext();
  const page = await context.newPage();
  await page.goto(`${base}/login`);
  await page.fill('#email', email);
  await page.fill('#password', password);
  await page.click('button[type="submit"]');
  await page.waitForURL(/\/(member|admin)\/dashboard/, { timeout: 20000 });
  return { context, page };
}

async function text(context, url) {
  return (await context.request.get(url)).text();
}

// ---------------------------------------------------------------------------
// A. Baseline security headers on a public response
// ---------------------------------------------------------------------------
{
  const res = await anon.request.get(`${base}/login`);
  const h = res.headers();
  ok(res.status() === 200, 'A1 public /login responds 200');
  ok((h['x-content-type-options'] || '') === 'nosniff', 'A2 X-Content-Type-Options: nosniff present');
  ok(!!h['x-frame-options'], `A3 X-Frame-Options present (value: ${h['x-frame-options'] || 'MISSING'})`);
  ok(!!h['referrer-policy'], `A4 Referrer-Policy present (value: ${h['referrer-policy'] || 'MISSING'})`);
  ok(!!h['permissions-policy'], 'A5 Permissions-Policy present');
  const csp = h['content-security-policy'] || h['content-security-policy-report-only'] || '';
  ok(csp.length > 0, 'A6 a Content-Security-Policy (report-only) is present');
  ok(/frame-ancestors 'none'/.test(csp), "A7 CSP sets frame-ancestors 'none'");
  ok(!/unsafe-eval/.test(csp), 'A8 CSP does not allow unsafe-eval');
}

// ---------------------------------------------------------------------------
// B. Unauthenticated access cannot reach private surfaces
// ---------------------------------------------------------------------------
{
  for (const [url, label] of [
    [`${base}/admin/dashboard`, 'B1 unauth /admin/dashboard'],
    [`${base}/member/documents`, 'B2 unauth /member/documents'],
    [`${base}/member/guest-requests`, 'B3 unauth /member/guest-requests'],
    [`${base}/member/committee-requests`, 'B4 unauth /member/committee-requests'],
  ]) {
    const r = await anon.request.get(url, { maxRedirects: 0 });
    const loc = r.headers()['location'] || '';
    ok(r.status() === 302 && loc.includes('/login'), `${label} -> 302 to login (got ${r.status()} ${loc})`);
  }
}

// ---------------------------------------------------------------------------
// C. Guest endpoints reject unsigned / tampered links
// ---------------------------------------------------------------------------
{
  for (const [url, label] of [
    [`${base}/guest-receipt/1`, 'C1 guest-receipt unsigned'],
    [`${base}/guest-receipt/1?signature=deadbeef`, 'C2 guest-receipt bad signature'],
    [`${base}/guest-delivery/1`, 'C3 guest-delivery unsigned'],
    [`${base}/guest-delivery/1?signature=deadbeef`, 'C4 guest-delivery bad signature'],
  ]) {
    const r = await anon.request.get(url, { maxRedirects: 0 });
    ok(r.status() === 403, `${label} rejected with 403 (got ${r.status()})`);
  }
}

// ---------------------------------------------------------------------------
// D. CSRF protection on state-changing routes
// ---------------------------------------------------------------------------
const cads = await loginContext('uat.cads.member@example.test');
{
  const docsHtml = await text(cads.context, `${base}/member/documents`);
  ok(/name="_token" value="[^"]+"/.test(docsHtml), 'D1 authenticated pages render a CSRF token');
  const r = await cads.context.request.post(`${base}/member/documents/1/transitions`, {
    form: { to_status: 'approved' },
    maxRedirects: 0,
  });
  ok(r.status() === 419, `D2 POST without CSRF token rejected with 419 (got ${r.status()})`);
}

// ---------------------------------------------------------------------------
// E. Member cannot reach admin surfaces; member retains own portal
// ---------------------------------------------------------------------------
{
  for (const url of ['/admin/dashboard', '/admin/members', '/admin/documents', '/admin/content', '/admin/committee-requests']) {
    const r = await cads.context.request.get(`${base}${url}`, { maxRedirects: 0 });
    ok(r.status() === 403, `E member denied ${url} with 403 (got ${r.status()})`);
  }
  const own = await cads.context.request.get(`${base}/member/dashboard`, { maxRedirects: 0 });
  ok(own.status() === 200, 'E member can reach /member/dashboard');
  await cads.page.goto(`${base}/admin/members`);
  await cads.page.screenshot({ path: `${shots}/01-member-denied-admin-members.png` });
}

// ---------------------------------------------------------------------------
// F. Administrative split: adviser (sensitive) vs executive (oversight only)
// ---------------------------------------------------------------------------
{
  const adviser = await loginContext('uat.adviser@example.test');
  for (const url of ['/admin/members', '/admin/content', '/admin/documents']) {
    const r = await adviser.context.request.get(`${base}${url}`, { maxRedirects: 0 });
    ok(r.status() === 200, `F adviser allowed ${url} with 200 (got ${r.status()})`);
  }
  const exec = await loginContext('uat.higher.executive@example.test');
  for (const url of ['/admin/members', '/admin/content', '/admin/documents']) {
    const r = await exec.context.request.get(`${base}${url}`, { maxRedirects: 0 });
    ok(r.status() === 403, `F executive denied ${url} with 403 (got ${r.status()})`);
  }
  const dash = await exec.context.request.get(`${base}/admin/dashboard`, { maxRedirects: 0 });
  ok(dash.status() === 200, 'F executive can reach /admin/dashboard');
}

// ---------------------------------------------------------------------------
// G. Cross-committee document access (IDOR)
// ---------------------------------------------------------------------------
{
  const cfim = await loginContext('uat.cfim.member@example.test');
  const chear = await loginContext('uat.chear.member@example.test');
  const cfimHtml = await text(cfim.context, `${base}/member/documents?tab=approved`);
  const docId = cfimHtml.match(/\/member\/documents\/(\d+)\/download/)?.[1];
  ok(!!docId, `G0 discovered the CFIM fixture document id (${docId || 'none'})`);
  if (docId) {
    const owner = await cfim.context.request.get(`${base}/member/documents/${docId}/download`, { maxRedirects: 0 });
    ok(owner.status() === 200, `G1 owning committee downloads its document (200, got ${owner.status()})`);
    const shared = await chear.context.request.get(`${base}/member/documents/${docId}/download`, { maxRedirects: 0 });
    ok(shared.status() === 200, `G2 an active share recipient (CHEAR) downloads (200, got ${shared.status()})`);
    const foreign = await cads.context.request.get(`${base}/member/documents/${docId}/download`, { maxRedirects: 0 });
    ok(foreign.status() === 404, `G3 an unrelated committee (CADS) reads as 404 (got ${foreign.status()})`);
  }
}

// ---------------------------------------------------------------------------
// H. Cross-committee committee-request visibility (IDOR)
// ---------------------------------------------------------------------------
{
  const cfim = await loginContext('uat.cfim.member@example.test');
  const chear = await loginContext('uat.chear.member@example.test');
  const cfimHtml = await text(cfim.context, `${base}/member/committee-requests`);
  const chearHtml = await text(chear.context, `${base}/member/committee-requests`);
  const cadsHtml = await text(cads.context, `${base}/member/committee-requests`);
  const requestId = cfimHtml.match(/committee-request-member-(\d+)/)?.[1];
  ok(/UAT document tracking request/.test(cfimHtml), 'H1 creator (CFIM) sees the CADS request');
  ok(/UAT document tracking request/.test(cadsHtml), 'H2 committee member (CADS) sees the CADS request');
  ok(!/UAT document tracking request/.test(chearHtml), 'H3 unrelated committee (CHEAR) does NOT see the request');
  if (requestId) {
    const foreign = await chear.context.request.get(`${base}/member/committee-requests/${requestId}/attachment`, { maxRedirects: 0 });
    ok(foreign.status() === 404, `H4 unrelated committee attachment read is 404 (got ${foreign.status()})`);
  }
}

// ---------------------------------------------------------------------------
// I. Approval workflow works end-to-end (rebukes the stale dev selector)
// ---------------------------------------------------------------------------
{
  const cadsHtml = await text(cads.context, `${base}/member/committee-requests`);
  ok(/<option value="approved">Approve<\/option>/.test(cadsHtml),
    'I1 assigned approver page renders the Approve option (dev suite searched for a "button Approve" and timed out)');
  const decideId = cadsHtml.match(/\/member\/committee-requests\/(\d+)\/decide/)?.[1];
  const csrf = cadsHtml.match(/name="_token" value="([^"]+)"/)?.[1];
  ok(!!decideId, `I2 approver sees a decision form for request ${decideId || 'none'}`);
  if (decideId && csrf) {
    const r = await cads.context.request.post(`${base}/member/committee-requests/${decideId}/decide`, {
      form: { _token: csrf, status: 'approved', response_note: 'Independent QA audit approval.' },
      maxRedirects: 0,
    });
    ok(r.status() === 302, `I3 approver records the decision (302, got ${r.status()})`);
    const after = await text(cads.context, `${base}/member/committee-requests`);
    ok(/is-approved|Approved/.test(after), 'I4 list reflects the approved status after the decision');
  }
}

// ---------------------------------------------------------------------------
// J. Single active session per account
// ---------------------------------------------------------------------------
{
  const first = await loginContext('uat.vp.internal@example.test');
  const second = await loginContext('uat.vp.internal@example.test');
  const old = await first.context.request.get(`${base}/admin/dashboard`, { maxRedirects: 0 });
  const loc = old.headers()['location'] || '';
  ok(old.status() === 302 && loc.includes('/login'),
    `J1 the earlier session is signed out after a second login (got ${old.status()} ${loc})`);
  const fresh = await second.context.request.get(`${base}/admin/dashboard`, { maxRedirects: 0 });
  ok(fresh.status() === 200, 'J2 the newest session stays valid');
}

console.log(`# screenshots in ${shots}`);
await browser.close();
await stop();
finish('INDEPENDENT AUDIT');
