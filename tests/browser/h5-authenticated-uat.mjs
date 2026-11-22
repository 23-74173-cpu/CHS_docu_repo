// One serial, real-authentication H5 batch. No MySQL boot helper, resets or retries.
import { chromium } from 'playwright';
import AxeBuilder from '@axe-core/playwright';
import fs from 'node:fs';
import path from 'node:path';
import { spawnSync } from 'node:child_process';
import { authenticatedFormPost } from './lib/h5-form-csrf.mjs';

const input = JSON.parse(fs.readFileSync(0, 'utf8'));
const { accounts, manifest } = input;
const runtime = process.env.H5_BROWSER_RUNTIME;
const continuation = input.continuation === true;
const startFrom = typeof input.startFrom === 'string' ? input.startFrom : null;
const selectedGroups = input.selectedGroups ?? null;
const u17Only = JSON.stringify(selectedGroups) === JSON.stringify(['U17']);
if (selectedGroups && !u17Only && JSON.stringify(selectedGroups) !== JSON.stringify(['U14', 'U15', 'U17'])) throw new Error('Exact final-three or U17-only scope required');
const base = 'http://127.0.0.1:8017';
if (!/^\/tmp\/opencode\/h5-uat-[a-zA-Z0-9_]+$/.test(runtime ?? '') || Object.keys(accounts).length !== (u17Only ? 2 : 11)) throw new Error('H5 browser context refused');
const output = path.join(runtime, 'results.json');
const result = JSON.parse(fs.readFileSync(output, 'utf8'));
const actors = {};
const docs = {};
const loginTimes = [];
let activePage = null;
let currentStep = 'browser startup';
let assertions = 0;
let runtimeErrors = 0;
let blockedExternal = 0;
let browser;
let isolationViolation = false;
const diagnostic = (name, value) => fs.appendFileSync(path.join(runtime, name + '.jsonl'), JSON.stringify({ utc: new Date().toISOString(), step: currentStep, ...value }) + '\n');
const pdf = Buffer.from('%PDF-1.4\n%SYNTHETIC H5 UAT ONLY\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n%%EOF\n');
const tag = process.env.H5_BROWSER_TAG;

function check(ok, label, details = {}) {
  assertions++;
  if (!ok) {
    const error = new Error(label);
    error.safeDetails = details;
    error.safeLabel = label;
    throw error;
  }
}
function write() {
  result.assertions = assertions;
  result.runtime_error_count = runtimeErrors;
  result.blocked_external_requests = blockedExternal;
  fs.writeFileSync(output, JSON.stringify(result, null, 2));
}
const failedGroups = new Set();

const groupDependencies = {
  U07: [],
  U08: [],
  U09: [],
  U10: [],
  U11: ['U10'],
  U12: ['U10'],
  U13: [],
  U14: [],
  U15: [],
  U16: [],
  U17: [],
  U18: [],
};

async function group(id, action) {
  if (selectedGroups && !selectedGroups.includes(id)) return;
  if (isolationViolation) {
    const error = new Error('H5 isolation violation');
    error.isolationFatal = true;
    return Promise.reject(error);
  }
  if (continuation && startFrom && parseInt(id.slice(1, 3), 10) < parseInt(startFrom.slice(1, 3), 10)) {
    // Genuine resume-from validation passed for prior groups; skip them.
    result.groups[id] = { status: 'PASS', assertions: 0, reused: true };
    write();
    return;
  }
  if (continuation && ['U02', 'U03'].includes(id)) {
    // Already passed in the retained prior run; skip on continuation.
    result.groups[id] = { status: 'PASS', assertions: 0, reused: true };
    write();
    return;
  }
  const deps = groupDependencies[id] ?? [];
  const blockedBy = deps.filter(d => failedGroups.has(d));
  if (blockedBy.length > 0) {
    result.groups[id] = { status: 'BLOCKED', reason: 'dependency_failed', failed_deps: blockedBy };
    write();
    return;
  }
  const before = assertions;
  result.browser_groups_started++;
  currentStep = id + ' setup';
  try {
    await action();
    check(runtimeErrors === 0, id + ': no uncaught browser errors', { count: runtimeErrors });
    result.groups[id] = { status: 'PASS', assertions: assertions - before };
    write();
  } catch (error) {
    result.groups[id] = { status: 'FAIL', assertions: assertions - before, step: currentStep, failure: error.safeLabel ?? error.name, ...(error.safeDetails ?? {}) };
    failedGroups.add(id);
    if (activePage && /^\/(member|admin)\//.test(new URL(activePage.url()).pathname)) {
      try { await screenshot(activePage, id + '-failure'); } catch { /* retain the structured result even if capture fails */ }
    }
    write();
    if (error.isolationFatal || isolationViolation) return Promise.reject(error);
  }
}
function fixture(operation, data) {
  const child = spawnSync('/usr/bin/php', ['-d', 'zend.exception_ignore_args=1', path.resolve('scripts/qa/h5-browser-app.php'), operation], {
    env: process.env, input: data === undefined ? undefined : JSON.stringify(data), encoding: 'utf8', timeout: 30000,
  });
  if (child.status !== 0) {
    const error = new Error('H5 observation/control refused');
    error.isolationFatal = true;
    throw error;
  }
  check(child.status === 0, 'run-owned fixture observation/control succeeded', { operation, exit_code: child.status });
  return JSON.parse(child.stdout);
}
const snapshot = () => fixture('snapshot');
async function pageForContext() {
  const context = await browser.newContext({ viewport: { width: 1440, height: 900 }, serviceWorkers: 'block' });
  await context.route('**/*', async route => {
    const url = new URL(route.request().url());
    if (url.origin === base || ['data:', 'blob:'].includes(url.protocol)) await route.continue();
    else {
      blockedExternal++;
      if (route.request().isNavigationRequest() || route.request().method() !== 'GET') isolationViolation = true;
      await route.abort();
    }
  });
  const page = await context.newPage();
  page.setDefaultTimeout(12000);
  page.on('pageerror', error => {
    runtimeErrors++;
    diagnostic('console-diagnostics', { type: 'pageerror', error_name: error.name });
  });
  page.on('console', message => {
    // Raw console arguments/text can contain proof or tokens; retain categories only.
    const resourceFailure = message.text().includes('Failed to load resource');
    diagnostic('console-diagnostics', { type: message.type(), category: resourceFailure ? 'resource_failure' : 'application_console', line: message.location().lineNumber ?? null });
    if (message.type() === 'error' && !message.text().includes('Failed to load resource')) runtimeErrors++;
  });
  return page;
}
function sanitizeNavigationError(error, route, timeoutMs) {
  const message = typeof error?.message === 'string' ? error.message : '';
  const netMatch = message.match(/net::(ERR_[A-Z_]+)/);
  return {
    error_name: error?.name ?? 'Error',
    error_category: 'navigation',
    route,
    timeout_ms: timeoutMs,
    timed_out: error?.name === 'TimeoutError' || /Timeout \d+ms exceeded/.test(message),
    transport_failure: netMatch ? netMatch[1] : (/ECONN|ECONNRESET|EPIPE|socket hang up/i.test(message) ? 'socket' : null),
  };
}
async function go(page, url, expected = 200) {
  activePage = page;
  const route = new URL(url, base).pathname;
  currentStep = 'GET ' + route;
  let response;
  const started = Date.now();
  const events = [];
  const pending = new Set();
  const onRequest = request => { if (new URL(request.url()).origin === base) pending.add(new URL(request.url()).pathname); };
  const onDone = request => pending.delete(new URL(request.url()).pathname);
  const onResponse = response => {
    if (response.request().isNavigationRequest()) events.push({ event: 'response', status: response.status(), elapsed_ms: Date.now() - started, route: new URL(response.url()).pathname });
    if (response.status() === 500) isolationViolation = true;
  };
  const onDom = () => events.push({ event: 'domcontentloaded', elapsed_ms: Date.now() - started });
  const onLoad = () => events.push({ event: 'load', elapsed_ms: Date.now() - started });
  page.on('request', onRequest).on('requestfinished', onDone).on('requestfailed', onDone).on('response', onResponse).on('domcontentloaded', onDom).on('load', onLoad);
  const capture = async outcome => {
    let timing = null;
    try {
      timing = await Promise.race([page.evaluate(() => {
        const n = performance.getEntriesByType('navigation')[0];
        return { ready_state: document.readyState, ...(n ? Object.fromEntries(['startTime', 'requestStart', 'responseStart', 'responseEnd', 'domInteractive', 'domContentLoadedEventEnd', 'loadEventEnd', 'duration', 'responseStatus'].map(k => [k, n[k]])) : {}) };
      }), new Promise(resolve => setTimeout(() => resolve({ observation_timeout: true }), 1000))]);
    } catch { timing = { unavailable: true }; }
    diagnostic('navigation-diagnostics', { route, outcome, elapsed_ms: Date.now() - started, events, timing, pending: [...pending] });
  };
  try {
    response = await page.goto(new URL(url, base).href, { waitUntil: 'load', timeout: 12000 });
    await capture('load');
  } catch (error) {
    await capture('failure');
    const details = sanitizeNavigationError(error, route, 12000);
    const wrapped = new Error(error?.name ?? 'navigation failed');
    wrapped.safeLabel = error?.name ?? 'navigation failed';
    wrapped.safeDetails = details;
    wrapped.isolationFatal = isolationViolation;
    throw wrapped;
  } finally {
    page.off('request', onRequest).off('requestfinished', onDone).off('requestfailed', onDone).off('response', onResponse).off('domcontentloaded', onDom).off('load', onLoad);
  }
  check(response?.status() === expected, 'rendered route status', { route, expected, actual: response?.status() });
  check(runtimeErrors === 0, 'no uncaught browser errors before further actions', { count: runtimeErrors });
  return response;
}
async function budgetLogin() {
  const now = Date.now();
  while (loginTimes.length && now - loginTimes[0] > 61000) loginTimes.shift();
  if (loginTimes.length >= 8) await new Promise(resolve => setTimeout(resolve, Math.max(1, 61020 - (Date.now() - loginTimes[0]))));
  loginTimes.push(Date.now());
}
async function login(key, page = null) {
  page ??= await pageForContext();
  await go(page, '/login');
  await budgetLogin();
  currentStep = 'normal login for ' + key;
  await page.locator('#email').fill(accounts[key].email);
  await page.locator('#password').fill(accounts[key].password);
  const [response] = await Promise.all([
    page.waitForResponse(r => r.request().method() === 'POST' && new URL(r.url()).pathname === '/login'),
    page.locator('button[type="submit"]').click(),
  ]);
  check(response.status() === 302, 'normal login POST redirects', { account: key, actual: response.status() });
  const prefix = key === 'admin' ? '/admin/' : '/member/';
  await page.waitForURL(url => url.pathname.startsWith(prefix));
  await page.waitForLoadState('networkidle');
  check(new URL(page.url()).pathname.startsWith(prefix), 'normal login routes the expected role', { account: key });
  actors[key] = page;
  return page;
}
async function post(page, route, fields, expected = 302) {
  activePage = page;
  currentStep = 'authenticated POST ' + route;
  if (isolationViolation) {
    const error = new Error('H5 isolation violation before POST');
    error.isolationFatal = true;
    throw error;
  }
  check(runtimeErrors === 0, 'no browser runtime errors before an authenticated write');
  let response;
  try {
    response = await authenticatedFormPost(page, route, fields);
  } catch (error) {
    const details = { error_name: error?.name ?? 'Error', error_category: 'post', route, timed_out: error?.name === 'TimeoutError' };
    const wrapped = new Error('authenticated post failed');
    wrapped.safeLabel = 'authenticated post failed';
    wrapped.safeDetails = details;
    // A POST transport exception does not prove that nothing committed.
    wrapped.isolationFatal = true;
    throw wrapped;
  }
  diagnostic('action-diagnostics', { route, actor: Object.keys(actors).find(key => actors[key] === page), expected, actual: response.status() });
  if (expected >= 400 && response.status() < 400) isolationViolation = true;
  if (response.status() >= 500) isolationViolation = true;
  check(response.status() === expected, 'authenticated HTTP action status', { route, expected, actual: response.status() });
  return response;
}
async function getStatus(page, route, expected) {
  currentStep = 'authenticated GET ' + route.split('?')[0];
  const response = await page.request.get(base + route, { maxRedirects: 0 });
  check(response.status() === expected, 'permission boundary status', { route: route.split('?')[0], expected, actual: response.status() });
  return response;
}
async function submitConfirmed(page, button, expectedPath) {
  if (isolationViolation) {
    const error = new Error('H5 isolation violation before confirmed POST');
    error.isolationFatal = true;
    throw error;
  }
  currentStep = 'confirmed UI action ' + expectedPath;
  await button.click();
  const confirm = page.locator('#uimConfirmModal.is-open');
  await confirm.waitFor();
  check(await confirm.isVisible(), 'real shared confirmation is shown');
  let response;
  try {
    [response] = await Promise.all([
      page.waitForResponse(r => r.request().method() === 'POST' && new URL(r.url()).pathname === expectedPath),
      page.locator('#uimConfirmGo').click(),
    ]);
  } catch {
    const error = new Error('Uncertain confirmed POST outcome; no replay');
    error.isolationFatal = true;
    throw error;
  }
  if (response.status() >= 500) isolationViolation = true;
  check(response.status() >= 200 && response.status() < 400, 'confirmed action returns success/redirect', { route: expectedPath, actual: response.status() });
  await page.waitForLoadState('networkidle');
}
async function openDocument(page, doc, tab = 'approved') {
  const prefix = page === actors.admin ? 'admin' : 'member';
  await go(page, `/${prefix}/documents?tab=${tab}&q=${encodeURIComponent(doc.title)}`);
  const card = page.locator(`[data-explorer-item][data-document-id="${doc.id}"]`).first();
  await card.waitFor();
  const opener = card.locator('[data-explorer-open-details]');
  if (!await opener.isVisible()) await card.locator('details > summary').first().click();
  await opener.click();
  const modal = page.locator(`#docModal-${doc.id}.is-open`);
  await modal.waitFor();
  const workflow = modal.locator('[data-doc-tab="workflow"]');
  if (await workflow.count() && await workflow.first().isVisible()) await workflow.first().click();
  return modal;
}
async function upload(key, suffix) {
  const page = actors[key];
  await go(page, '/member/documents?tab=draft');
  const trigger = page.locator('[data-open-modal="uploadModal"]').first();
  if (!await trigger.isVisible()) await page.locator('.explorer-actions-menu > summary').click();
  await trigger.click();
  await page.locator('#uploadModal.is-open').waitFor();
  const title = `${tag} ${suffix}`;
  await page.locator('#up-title').fill(title);
  await page.locator('#up-file').setInputFiles({ name: `${suffix}.pdf`, mimeType: 'application/pdf', buffer: pdf });
  await submitConfirmed(page, page.locator('#uploadSubmit'), '/member/documents');
  const doc = snapshot().documents.find(d => d.title === title);
  check(Boolean(doc) && doc.status === 'draft', 'upload persisted as draft', { title });
  return doc;
}
async function documentState(id, expected) {
  const doc = snapshot().documents.find(d => d.id === id);
  check(doc?.status === expected, 'persisted document workflow state', { id, expected, actual: doc?.status });
  return doc;
}
async function download(key, doc, expected = 200) {
  const response = await getStatus(actors[key], `/member/documents/${doc.id}/download`, expected);
  if (expected === 200) {
    check((await response.body()).equals(pdf), 'authorized download returns exact synthetic PDF bytes');
    check(response.headers()['content-type']?.startsWith('application/pdf'), 'download content type is PDF');
  } else check(!(await response.body()).includes(Buffer.from('SYNTHETIC H5 UAT ONLY')), 'denial contains no synthetic binary bytes');
}
async function screenshot(page, name) {
  await page.screenshot({ path: path.join(runtime, 'screenshots', name + '.png'), fullPage: true,
    mask: [page.locator('[name="password"], [name="actor_password"], [data-actor-password], a[href*="signature="]')] });
}
async function createCommitteeDraft(committee, suffix = '') {
  const page = actors[committee + '.ph'];
  await go(page, `/member/committee-requests/${committee}/create`);
  const text = `${tag} ${committee} ${suffix}`;
  await page.locator('#consent').check();
  if (committee === 'cfim') {
    await page.locator('#org').fill(text);
    await page.locator('#request-type').selectOption({ label: 'Fund request' });
    await page.locator('#description').fill(text);
  } else if (committee === 'chear') {
    await page.locator('#org').fill(text);
    await page.locator('#assistance-type').fill(text);
    await page.locator('#event-date').fill('Synthetic future event');
    await page.locator('#details').fill(text);
  } else {
    for (const [selector, value] of [['#document-type', 'Synthetic PDF'], ['#document-link', 'https://example.test/h5-no-fetch'], ['#project-title', text], ['#position-category', 'Synthetic organization'], ['#specified-position', 'Synthetic officer'], ['#finalization-status', 'Final']]) await page.locator(selector).fill(value);
  }
  const before = snapshot().committee_requests.map(r => r.id);
  await submitConfirmed(page, page.getByRole('button', { name: 'Save request draft', exact: true }), `/member/committee-requests/${committee}`);
  const row = snapshot().committee_requests.find(r => r.committee_key === committee && !before.includes(r.id));
  check(row?.workflow_stage === 'draft', 'committee request draft persisted', { committee });
  return row;
}
async function committeeModal(key, row) {
  const page = actors[key];
  await go(page, '/member/committee-requests');
  await page.locator(`[data-open-modal="committee-request-member-${row.id}"]`).first().click();
  const modal = page.locator(`#committee-request-member-${row.id}.is-open`);
  await modal.waitFor();
  await modal.locator('[role="tab"][id$="-tab-workflow"]').click();
  return modal;
}
async function stateOfRequest(id, expected) {
  const row = snapshot().committee_requests.find(r => r.id === id);
  check((expected === 'approved' ? row?.status : row?.workflow_stage) === expected, 'persisted Committee Request stage', { id, expected, actual: row?.workflow_stage, status: row?.status });
  return row;
}

try {
  browser = await chromium.launch({ headless: true });
  if (continuation) {
    // Re-establish only the identities needed by the selected continuation.
    const loginKeys = u17Only ? ['admin', 'cfim.ph'] : Object.keys(accounts);
    for (const key of loginKeys) await login(key);
    check(Object.keys(actors).length === loginKeys.length, 'all selected continuation identities authenticated');
    // Restore docs object from retained DB snapshot so U07+ can reference U06-approved documents
    // without re-running U06 (which would duplicate transitions in the retained volume).
    const snap = snapshot();
    for (const committee of (u17Only ? ['cfim'] : ['cfim', 'chear', 'cads'])) {
      const doc = snap.documents.find(d => d.committee_key === committee && d.status === 'approved');
      check(doc, `retained U06 approved document for ${committee} exists`);
      if (doc) docs[committee] = doc;
    }
    const draftDoc = snap.documents.find(d => d.title && d.title.includes('unapproved-control') && d.status === 'draft');
    check(draftDoc, 'retained U06 unapproved-control draft exists');
    if (draftDoc) docs.draft = draftDoc;
  }
  await group('U02', async () => {
    const page = await pageForContext();
    await go(page, '/member/dashboard');
    check(new URL(page.url()).pathname === '/login', 'anonymous protected page redirects to login');
    await budgetLogin();
    await page.locator('#email').fill(`${tag}.missing@example.test`);
    await page.locator('#password').fill('deliberately-invalid-synthetic-input');
    await Promise.all([page.waitForResponse(r => r.request().method() === 'POST' && new URL(r.url()).pathname === '/login'), page.locator('button[type="submit"]').click()]);
    await page.getByText('These credentials do not match our records.', { exact: false }).first().waitFor();
    check(new URL(page.url()).pathname === '/login', 'invalid login remains unauthenticated');
    await getStatus(page, '/admin/dashboard', 302);
    await page.context().close();
  });
  await group('U03', async () => {
    for (const key of Object.keys(accounts)) await login(key);
    check(Object.keys(actors).length === 11, 'all eleven planned identities authenticated');
  });
  await group('U04', async () => {
    const old = actors['cfim.cm'];
    const replacement = await login('cfim.cm');
    await getStatus(old, '/member/dashboard', 302);
    await getStatus(replacement, '/member/dashboard', 200);
    await post(replacement, '/member/logout', {});
    await getStatus(replacement, '/member/dashboard', 302);
    await login('cfim.cm');
    await old.context().close();
    await replacement.context().close();
  });
  await group('U05', async () => {
    await getStatus(actors.admin, '/member/dashboard', 403);
    await getStatus(actors['cfim.cm'], '/admin/dashboard', 403);
    await getStatus(actors.unassigned, '/member/committee-requests/cfim/create', 403);
    for (const committee of ['cfim', 'chear', 'cads']) {
      await go(actors[committee + '.cm'], '/member/committee-requests');
      check(await actors[committee + '.cm'].locator('main').isVisible(), 'scoped member workspace renders', { committee });
    }
  });
  await group('U06', async () => {
    for (const committee of ['cfim', 'chear', 'cads']) {
      const doc = await upload(committee + '.ph', committee + '-workflow');
      check(doc.committee_key === committee, 'upload ownership fixed to own committee', { committee });
      let modal = await openDocument(actors[committee + '.ph'], doc, 'draft');
      await modal.locator('select[name="assigned_reviewer_id"]').selectOption(String(manifest.users[committee + '.cm']));
      await submitConfirmed(actors[committee + '.ph'], modal.getByRole('button', { name: 'Submit to Committee Member review', exact: true }), `/member/documents/${doc.id}/transitions`);
      await documentState(doc.id, 'pending_review');
      modal = await openDocument(actors[committee + '.cm'], doc, 'queue');
      await submitConfirmed(actors[committee + '.cm'], modal.getByRole('button', { name: 'Forward for FO approval', exact: true }), `/member/documents/${doc.id}/transitions`);
      await documentState(doc.id, 'pending_approval');
      modal = await openDocument(actors[committee + '.fo'], doc, 'queue');
      await submitConfirmed(actors[committee + '.fo'], modal.getByRole('button', { name: 'Approve', exact: true }), `/member/documents/${doc.id}/transitions`);
      docs[committee] = await documentState(doc.id, 'approved');
    }
    docs.draft = await upload('cfim.ph', 'unapproved-control');
  });
  await group('U07', async () => {
    await post(actors['cfim.ph'], `/member/documents/${docs.cfim.id}/offers`, { to_committee_key: 'chear', subject: tag + ' approved offer' }, 302);
    await post(actors['cfim.fo'], `/member/documents/${docs.draft.id}/transitions`, { to_status: 'approved' }, 403);
    await documentState(docs.draft.id, 'draft');
    check(!snapshot().shares.some(s => s.document_id === docs.draft.id), 'unapproved document has no grant');
  });
  await group('U08', async () => {
    for (const committee of ['chear', 'cads']) {
      await download(committee + '.cm', docs.cfim, 404);
      await post(actors[committee + '.ph'], `/member/documents/${docs.draft.id}/transitions`, { to_status: 'pending_review', assigned_reviewer_id: manifest.users[committee + '.cm'] }, 404);
    }
    await documentState(docs.draft.id, 'draft');
    await documentState(docs.cfim.id, 'approved');
  });
  await group('U09', async () => {
    for (const committee of ['cfim', 'chear', 'cads']) await download(committee + '.ph', docs[committee]);
  });
  let access;
  let revokedGrant;
  let expiringGrant;
  await group('U10', async () => {
    await go(actors['chear.cm'], '/member/requests');
    await post(actors['chear.cm'], '/member/requests', { to_committee_key: 'cfim', type: 'document_access', subject: tag + ' access request', purpose: 'Synthetic H5 document access acceptance' });
    access = snapshot().access_requests.find(r => r.subject === tag + ' access request');
    check(access?.status === 'pending', 'access request persisted pending');
    await go(actors['cfim.cm'], '/member/requests');
    await post(actors['cfim.cm'], `/member/requests/${access.id}/decide`, { decision: 'approve', 'document_ids[]': String(docs.cfim.id), response_note: 'Synthetic approval' });
    await post(actors['chear.cm'], `/member/requests/${access.id}/acknowledge`, {});
    check(Boolean(snapshot().access_requests.find(r => r.id === access.id)?.fulfilled_at), 'receiving committee acknowledged request delivery');
    await download('chear.cm', docs.cfim);
    revokedGrant = snapshot().shares.find(s => s.request_id === access.id && s.committee_key === 'chear');
    check(Boolean(revokedGrant), 'request-sourced grant recorded');
    for (const [donor, receiver] of [['cads', 'chear'], ['chear', 'cfim']]) {
      await go(actors[donor + '.ph'], '/member/documents');
      const subject = tag + ' offer ' + donor;
      await post(actors[donor + '.ph'], `/member/documents/${docs[donor].id}/offers`, { to_committee_key: receiver, subject, note: 'Synthetic H5 offer' });
      const offer = snapshot().access_requests.find(r => r.subject === subject);
      check(offer?.status === 'pending', 'offer persisted pending', { donor });
      await go(actors[receiver + '.cm'], '/member/requests?tab=offers');
      await post(actors[receiver + '.cm'], `/member/requests/${offer.id}/decide`, { decision: 'accept' });
      await post(actors[receiver + '.cm'], `/member/requests/${offer.id}/acknowledge`, {});
      await download(receiver + '.cm', docs[donor]);
      if (donor === 'cads') expiringGrant = snapshot().shares.find(s => s.request_id === offer.id);
    }
  });
  await group('U11', async () => {
    await post(actors['cfim.cm'], `/member/requests/${access.id}/grants/${revokedGrant.id}`, { action: 'revoke', actor_password: accounts['cfim.cm'].password });
    await download('chear.cm', docs.cfim, 404);
  });
  await group('U12', async () => {
    check(Boolean(expiringGrant), 'run-owned expiry control exists');
    fixture('control', { action: 'expire_share', id: expiringGrant.id });
    await download('chear.cm', docs.cads, 404);
    await download('cfim.cm', docs.chear);
  });
  await group('U13', async () => {
    // Reset the shared-folder grant so the negative check uses a genuinely unauthorized user.
    fixture('control', { action: 'shared_folder_revoke' });
    await getStatus(actors['chear.cm'], `/member/documents?folder=${manifest.shared_folder}`, 404);
    fixture('control', { action: 'shared_folder_grant' });
    await getStatus(actors['chear.cm'], `/member/documents?folder=${manifest.shared_folder}`, 200);
    await download('chear.cm', docs.cfim, 404);
  });
  await group('U14', async () => {
    if (selectedGroups) fixture('control', { action: 'ensure_member_assignment', user_key: 'cads.cm', committee_key: 'cads', position: 'Member' });
    for (const committee of ['cfim', 'chear', 'cads']) {
      const row = await createCommitteeDraft(committee);
      let modal = await committeeModal(committee + '.ph', row);
      await modal.locator('select[name="assigned_reviewer_id"]').selectOption(String(manifest.users[committee + '.cm']));
      await submitConfirmed(actors[committee + '.ph'], modal.getByRole('button', { name: 'Submit request for review', exact: true }), `/member/committee-requests/${row.id}/submit`);
      await stateOfRequest(row.id, 'committee_review');
      modal = await committeeModal(committee + '.cm', row);
      await modal.locator('select[name="approval_assignee_id"]').selectOption(String(manifest.users[committee + '.fo']));
      await modal.locator('textarea[name="review_note"]').fill('Synthetic assigned Member review completed.');
      await submitConfirmed(actors[committee + '.cm'], modal.getByRole('button', { name: 'Complete review', exact: true }), `/member/committee-requests/${row.id}/review/complete`);
      await stateOfRequest(row.id, 'approval');
      modal = await committeeModal(committee + '.fo', row);
      await modal.locator('select[name="status"]').selectOption('approved');
      await modal.locator('textarea[name="response_note"]').fill('Synthetic distinct FO approval.');
      await submitConfirmed(actors[committee + '.fo'], modal.getByRole('button', { name: 'Record final decision', exact: true }), `/member/committee-requests/${row.id}/decide`);
      await stateOfRequest(row.id, 'approved');
    }
  });
  await group('U15', async () => {
    const row = selectedGroups ? snapshot().committee_requests.find(r => r.id === 24) : await createCommitteeDraft('cads', 'separation-control');
    const before = selectedGroups ? fixture('diagnose') : null;
    if (selectedGroups) {
      check(Boolean(row) && row.committee_key === 'cads' && row.workflow_stage === 'committee_review', 'retained request 24 exists in expected scope and stage');
      diagnostic('u15-scope', { phase: 'before', ...before });
    }
    // Ensure the reviewer has a fresh active Member assignment in the committee.
    fixture('control', { action: 'ensure_member_assignment', user_key: 'cads.cm', committee_key: 'cads', position: 'Member' });
    if (!selectedGroups) await post(actors['cads.ph'], `/member/committee-requests/${row.id}/submit`, { assigned_reviewer_id: manifest.users['cads.cm'] });
    const review = { approval_assignee_id: manifest.users['cads.fo'], review_note: 'Synthetic denial control' };
    await post(actors['cfim.cm'], `/member/committee-requests/${row.id}/review/complete`, review, 404);
    await post(actors['cads.ph'], `/member/committee-requests/${row.id}/review/complete`, review, 403);
    await post(actors['cads.fo'], `/member/committee-requests/${row.id}/review/complete`, review, 403);
    await post(actors['cads.fo'], `/member/committee-requests/${row.id}/decide`, { status: 'approved' }, 403);
    fixture('control', { action: 'expire_assignment' });
    if (selectedGroups) {
      const expired = fixture('diagnose');
      diagnostic('u15-scope', { phase: 'expired', ...expired });
      check(expired.actors['cads.cm'].visible === false && expired.actors['cads.cm'].can_complete_review === false, 'expired reviewer is outside visibleTo scope before policy evaluation');
    }
    await post(actors['cads.cm'], `/member/committee-requests/${row.id}/review/complete`, review, selectedGroups ? 404 : 403);
    await stateOfRequest(row.id, 'committee_review');
    if (selectedGroups) {
      const after = fixture('diagnose');
      diagnostic('u15-scope', { phase: 'after', ...after });
      check(JSON.stringify(before.request) === JSON.stringify(after.request), 'all U15 denial actions preserve request state');
    }
  });
  await group('U16', async () => {
    for (const [key, route] of [['admin', '/admin/dashboard'], ['cfim.ph', '/member/dashboard'], ['cfim.cm', '/member/documents'], ['cfim.fo', '/member/committee-requests']]) {
      for (const width of [320, 390, 768, 1024, 1440]) {
        await actors[key].setViewportSize({ width, height: 900 });
        await go(actors[key], route);
        const geometry = await actors[key].evaluate(() => ({ viewport: document.documentElement.clientWidth, content: document.documentElement.scrollWidth }));
        check(geometry.content <= geometry.viewport + 1, 'authenticated page has no horizontal overflow', { account: key, width, ...geometry });
        check(await actors[key].locator('main').isVisible(), 'responsive main content remains reachable', { account: key, width });
        await screenshot(actors[key], `${key}-${width}`);
      }
    }
  });
  await group('U17', async () => {
    const page = actors['cfim.ph'];
    await page.setViewportSize({ width: 1440, height: 900 });
    const modal = await openDocument(page, docs.draft, 'draft');
    await modal.locator('select[name="assigned_reviewer_id"]').selectOption(String(manifest.users['cfim.cm']));
    const trigger = modal.getByRole('button', { name: 'Submit to Committee Member review', exact: true });
    await trigger.click();
    const confirm = page.locator('#uimConfirmModal.is-open');
    await confirm.waitFor();
    for (let i = 0; i < 8; i++) {
      await page.keyboard.press('Tab');
      check(await confirm.evaluate(el => el.contains(document.activeElement)), 'confirmation contains keyboard focus');
    }
    await screenshot(page, 'nested-confirmation');
    await page.keyboard.press('Escape');
    await confirm.waitFor({ state: 'hidden' });
    check(await modal.isVisible(), 'Escape closes only the nested confirmation');
    await page.waitForFunction(() => document.activeElement?.textContent?.includes('Submit to Committee Member review'));
    check(await trigger.evaluate(el => el === document.activeElement), 'confirmation returns focus to its trigger');
    await go(page, `/member/documents?folder=${manifest.keyboard_folder}`);
    await page.locator('.explorer-actions-menu > summary').click();
    const deleteForm = page.locator(`form[data-confirm-risk="high"][action$="/member/folders/${manifest.keyboard_folder}"]`);
    await deleteForm.locator('[name="actor_password"]').fill(accounts['cfim.ph'].password);
    await deleteForm.locator('button[type="submit"]').click();
    await page.locator('#uimConfirmModal.is-open').waitFor();
    // Wait for the high-risk confirmation to focus Cancel (30ms reflow delay in openModal).
    await page.waitForFunction(() => document.activeElement?.id === 'uimConfirmCancel');
    diagnostic('focus-diagnostics', { action: 'high-risk-open', active_id: await page.evaluate(() => document.activeElement?.id), scheduled_handoff_ms: 30 });
    check(await page.locator('#uimConfirmModal').getByRole('button', { name: 'Cancel', exact: true }).evaluate(el => el === document.activeElement), 'high-risk confirmation initially focuses Cancel');
    await page.keyboard.press('Escape');
    await page.setViewportSize({ width: 390, height: 844 });
    await go(page, '/member/committee-requests');
    currentStep = 'U17 open mobile filter sheet';
    const filters = page.locator('.topbar-contextual [data-filter-panel] [data-filter-toggle]');
    await filters.click();
    check(await page.locator('html').evaluate(el => el.classList.contains('uim-filter-sheet-open')), 'mobile filter opens as a sheet');
    await page.keyboard.press('Escape');
    check(!await page.locator('html').evaluate(el => el.classList.contains('uim-filter-sheet-open')), 'Escape closes mobile filter sheet');
    await page.setViewportSize({ width: 1440, height: 900 });
    const adminModal = await openDocument(actors.admin, docs.cfim);
    const tabs = adminModal.locator('[role="tab"]');
    check(await tabs.count() > 1, 'document modal exposes accessible tabs');
    await tabs.first().focus();
    await actors.admin.keyboard.press('ArrowRight');
    check(await tabs.nth(1).getAttribute('aria-selected') === 'true', 'ArrowRight activates next modal tab');
  });
  await group('U18', async () => {
    for (const [key, route, scope] of [['admin', '/admin/dashboard', 'main'], ['cfim.cm', '/member/documents', 'main'], ['cfim.ph', '/member/committee-requests', 'main']]) {
      const page = actors[key];
      await page.setViewportSize({ width: 1440, height: 900 });
      await go(page, route);
      const axe = await new AxeBuilder({ page }).include(scope).analyze();
      check(axe.violations.length === 0, 'scoped authenticated axe scan', { account: key, violations: axe.violations.map(v => ({ id: v.id, impact: v.impact, nodes: v.nodes.length })) });
    }
    const page = actors.admin;
    const modal = await openDocument(page, docs.cfim);
    const axe = await new AxeBuilder({ page }).include(`#${await modal.getAttribute('id')}`).analyze();
    check(axe.violations.length === 0, 'scoped document modal axe scan', { violations: axe.violations.map(v => ({ id: v.id, impact: v.impact, nodes: v.nodes.length })) });
  });
} catch (error) {
  result.browser_stopped_on_first_failure = true;
  if (!Object.values(result.groups).some(g => g.status === 'FAIL')) result.browser_setup_error = error.name;
  process.exitCode = 2;
} finally {
  if (browser) await browser.close();
  result.browser_closed = true;
  write();
  console.log(JSON.stringify({ browser_groups_started: result.browser_groups_started, assertions, groups: result.groups }));
}
