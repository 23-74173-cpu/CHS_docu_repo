// Offline DOM + real modal/tab/error scripts; no application requests or storage.
import assert from 'node:assert/strict';
import { existsSync, readFileSync } from 'node:fs';
import { chromium } from 'playwright';
const source = path => readFileSync(new URL(`../../${path}`, import.meta.url), 'utf8');
const browser = await chromium.launch({ headless: true });
try {
  const page = await browser.newPage();
  let requests = 0;
  await page.route('**/*', route => { requests++; return route.abort(); });
  await page.route('http://uim.test/fixture', route => route.fulfill({ contentType: 'text/html', body: '<!doctype html><title>Offline fixture</title>' }));
  await page.goto('http://uim.test/fixture');
  const record = id => `<div id="docModal-${id}" class="uim-modal" data-form-recovery-scope hidden><div class="uim-modal-panel"><div data-doc-tabs>
    <div role="tablist"><button data-doc-tab="overview" aria-selected="true">Overview</button><button data-doc-tab="workflow" aria-selected="false">Workflow</button></div>
    <div data-doc-panel="overview">Details</div><div data-doc-panel="workflow" hidden><form action="/member/documents/${id}" method="post"><input type="hidden" name="_method" value="PUT"><input type="hidden" name="action" value="reject">
    <input id="title-${id}" name="title" value="Persisted ${id}" aria-describedby="hint-${id}"><span id="hint-${id}">Title hint</span>
    <textarea name="notes"></textarea><input type="checkbox" name="restricted" value="1" checked>
    <select name="status"><option value="approved">Approved</option><option value="rejected">Rejected</option></select>
    <input type="checkbox" name="committees[]" value="cfim" checked><input type="checkbox" name="committees[]" value="chear">
    <input type="password" name="actor_password"><input type="file" name="file"><button type="submit">Save</button></form></div></div></div></div>`;
  await page.setContent(`<div id="errors" class="toast toast-err" data-toast data-error-summary role="alert"><ul><li data-error-field="title">Invalid title</li><li data-error-field="actor_password">Fresh proof required</li><li data-error-field="file">Choose a file</li><li data-error-field="workflow">Workflow blocked</li></ul><button type="button" data-toast-close>Dismiss</button></div>${record(17)}${record(18)}`);
  await page.addScriptTag({ content: source('public/js/uim-confirm.js') });
  await page.addScriptTag({ content: source('public/js/pages/editor-tabs.js') });
  const runtime = new URL('../../public/js/pages/form-errors.js', import.meta.url);
  await page.addScriptTag({ content: existsSync(runtime) ? readFileSync(runtime, 'utf8') : '/* recovery runtime not implemented */' });
  await page.evaluate(() => {
    const form = document.querySelector('#docModal-17 form');
    form.addEventListener('submit', event => event.preventDefault());
    form.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));
  });
  const context = await page.locator('#docModal-17 [name="_uim_form_context"]').getAttribute('value', { timeout: 1000 });
  assert.ok(context, 'submitting an opted-in form includes record/operation context');
  await page.evaluate(context => {
    const payload = document.createElement('script');
    payload.type = 'application/json';
    payload.dataset.formRecovery = '';
    payload.textContent = JSON.stringify({ context: JSON.parse(context), bag: 'default', values: {
      title: 'Unsaved title', notes: 'Safe notes', restricted: '0', status: 'rejected', committees: ['chear'], action: 'approve',
      actor_password: 'must-not-restore', file: 'must-not-restore',
    } });
    document.querySelector('[data-error-summary]').appendChild(payload);
    window.UIMFormErrors.init(document);
  }, context);
  assert.equal(await page.locator('#title-17').inputValue(), 'Unsaved title');
  assert.equal(await page.locator('#title-18').inputValue(), 'Persisted 18', 'other record untouched');
  assert.equal(await page.locator('#docModal-17').isVisible(), true);
  assert.equal(await page.locator('#docModal-18').isHidden(), true);
  assert.equal(await page.locator('#docModal-17 [data-doc-tab="workflow"]').getAttribute('aria-selected'), 'true');
  assert.equal(await page.locator('#docModal-17 [name="notes"]').inputValue(), 'Safe notes');
  assert.equal(await page.locator('#docModal-17 [name="restricted"]').isChecked(), false);
  assert.equal(await page.locator('#docModal-17 [name="status"]').inputValue(), 'rejected');
  assert.equal(await page.locator('#docModal-17 [value="cfim"]').isChecked(), false);
  assert.equal(await page.locator('#docModal-17 [value="chear"]').isChecked(), true);
  assert.equal(await page.locator('#docModal-17 [name="action"]').inputValue(), 'reject', 'persisted operation identity is never overwritten');
  assert.equal(await page.locator('#docModal-17 [name="actor_password"]').inputValue(), '');
  assert.equal(await page.locator('#docModal-17 [name="file"]').inputValue(), '');
  assert.equal(await page.locator('#title-17').evaluate(el => el === document.activeElement), true, 'first invalid control focused');
  assert.equal(await page.locator('#title-17').getAttribute('aria-invalid'), 'true');
  assert.match(await page.locator('#title-17').getAttribute('aria-describedby'), /hint-17 .*error/);
  assert.equal(await page.locator('#docModal-17 [data-error-summary]').count(), 1, 'summary is reachable inside modal');
  assert.equal(await page.locator('[data-error-field="workflow"] a').count(), 0, 'nonfield errors stay readable');
  await page.locator('[data-error-field="actor_password"] a').click();
  assert.equal(await page.locator('#docModal-17 [name="actor_password"]').evaluate(el => el === document.activeElement), true);
  assert.equal(await page.locator('[data-file-reselection]').count(), 1);
  await page.locator('#docModal-17 [data-doc-tab="overview"]').click();
  await page.evaluate(() => document.querySelector('[data-error-field="title"] a').click());
  assert.equal(await page.locator('#title-17').evaluate(el => el === document.activeElement), true, 'field link reopens owning tab');

  // A different operation on the same record cannot consume this payload.
  await page.evaluate(() => {
    document.querySelector('#docModal-17 [name="action"]').value = 'approve';
    document.querySelector('#title-17').value = 'New persisted value';
    const payload = document.querySelector('[data-form-recovery]');
    delete payload.dataset.recoveryReady;
    window.UIMFormErrors.init(document);
  });
  assert.equal(await page.locator('#title-17').inputValue(), 'New persisted value');
  await page.locator('#docModal-17 [data-toast-close]').click();
  assert.equal(await page.locator('[data-error-summary]').count(), 0);
  assert.equal(await page.locator('#title-17').evaluate(field => (field.getAttribute('aria-describedby') || '').split(' ').every(id => !!document.getElementById(id))), true, 'inline descriptions survive explicit summary dismissal');
  assert.equal(requests, 0);
  console.log('PASS: record/operation-scoped safe recovery, modal/tab restore, linked field errors and focus; zero network');
} finally { await browser.close(); }
