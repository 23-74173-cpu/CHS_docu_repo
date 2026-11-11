// QA-8.10-01 regression: the real uim-confirm.js and form-errors.js, loaded in production order,
// on a static recovery-scoped decision form. Requests are fulfilled or aborted in the browser:
// no server, database or network.
import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { importPlaywright, launchBrowser } from './lib/app-server.mjs';

const read = (file) => readFileSync(new URL(`../../${file}`, import.meta.url), 'utf8');
const shell = `<div id="uimConfirmModal" class="uim-modal" hidden><div class="uim-modal-panel"><span id="uimConfirmEyebrow"></span><h2 id="uimConfirmTitle"></h2><p id="uimConfirmMessage"></p><span id="uimConfirmContext"></span><button id="uimConfirmCancel" data-close-modal>Cancel</button><button id="uimConfirmGo"><span id="uimConfirmGoLabel"></span><span id="uimConfirmGoArrow"></span></button></div></div>`;
const fixture = `<main data-form-recovery-scope>
  <form id="decide" method="POST" action="/member/committee-requests/1/decide" class="request-workflow-form" data-confirm data-confirm-review="decision">
    <input type="hidden" name="_token" value="synthetic-csrf">
    <input type="hidden" name="request_id" value="1">
    <label for="decision">Final decision</label>
    <select id="decision" name="status" required><option value="">Choose</option><option value="approved" selected>Approve</option><option value="declined">Decline</option></select>
    <input type="password" name="actor_password" value="synthetic-proof">
    <button id="record" type="submit">Record final decision</button>
  </form>
</main>${shell}`;

const FIXTURE_URL = 'http://uim.test/member/committee-requests';
let browser;
test.before(async () => { browser = await launchBrowser(await importPlaywright()); });
test.after(async () => { await browser?.close(); });

async function openFixture() {
  const page = await browser.newPage();
  // A routed same-origin page: form-errors.js records context only for same-origin actions.
  await page.route('**/*', (route) => (route.request().url() === FIXTURE_URL
    ? route.fulfill({ contentType: 'text/html', body: fixture })
    : route.abort()));
  await page.goto(FIXTURE_URL);
  // uim-confirm.js is a deferred page script; ui.js imports form-errors.js later, so its
  // capture submit listener runs after the confirmation snapshot.
  await page.addScriptTag({ content: read('public/js/uim-confirm.js') });
  await page.addScriptTag({ content: read('public/js/pages/form-errors.js') });
  await page.evaluate(() => {
    document.dispatchEvent(new Event('DOMContentLoaded'));
    window.submissions = [];
    document.addEventListener('submit', (event) => {
      if (event.defaultPrevented) return;
      window.submissions.push(Object.fromEntries(new FormData(event.target, event.submitter)));
      event.preventDefault();
    });
  });
  const submissions = () => page.evaluate(() => window.submissions);
  const message = () => page.locator('#uimConfirmMessage').textContent();
  return { page, submissions, message };
}

const startDecision = (page) => page.click('#record');

test('the recovery-context field added after the snapshot does not reopen review', async () => {
  const { page, submissions, message } = await openFixture();
  await startDecision(page);
  assert.equal(await page.locator('#uimConfirmTitle').textContent(), 'Approve committee request?');
  assert.equal(await page.locator('#decide [name="_uim_form_context"]').count(), 1, 'form-errors.js appended its context during the held submit');
  assert.deepEqual(await submissions(), [], 'nothing is submitted before confirmation');
  await page.click('#uimConfirmGo');
  assert.doesNotMatch(await message(), /Selections changed/);
  const sent = await submissions();
  assert.equal(sent.length, 1, 'one explicit confirmation submits once');
  assert.equal(sent[0].status, 'approved');
  assert.equal(sent[0]._token, 'synthetic-csrf');
  assert.equal(sent[0].actor_password, 'synthetic-proof');
  assert.equal(JSON.parse(sent[0]._uim_form_context).path, '/member/committee-requests/1/decide', 'recovery context still travels with the POST');
  await page.close();
});

test('changing the decision after the review opens still requires another review', async () => {
  const { page, submissions, message } = await openFixture();
  await startDecision(page);
  await page.evaluate(() => { document.querySelector('#decision').value = 'declined'; });
  await page.click('#uimConfirmGo');
  assert.deepEqual(await submissions(), [], 'a changed decision is not dispatched');
  assert.match(await message(), /^Selections changed\. Review them before continuing\./);
  assert.equal(await page.locator('#uimConfirmTitle').textContent(), 'Decline committee request?');
  await page.click('#uimConfirmGo');
  const sent = await submissions();
  assert.equal(sent.length, 1);
  assert.equal(sent[0].status, 'declined');
  await page.close();
});

for (const [label, change] of [
  ['a hidden request identifier', () => { document.querySelector('[name="request_id"]').value = '2'; }],
  ['the form action', () => { document.querySelector('#decide').setAttribute('action', '/member/committee-requests/2/decide'); }],
  ['an added field', () => { const input = Object.assign(document.createElement('input'), { type: 'hidden', name: 'override', value: '1' }); document.querySelector('#decide').append(input); }],
]) {
  test(`changing ${label} after the review opens still requires another review`, async () => {
    const { page, submissions, message } = await openFixture();
    await startDecision(page);
    await page.evaluate(change);
    await page.click('#uimConfirmGo');
    assert.deepEqual(await submissions(), []);
    assert.match(await message(), /^Selections changed\./);
    await page.close();
  });
}

test('cancel submits nothing, restores focus and leaves a fresh review usable', async () => {
  const { page, submissions, message } = await openFixture();
  await startDecision(page);
  const modalText = await page.locator('#uimConfirmModal').textContent();
  assert.equal(modalText.includes('synthetic-proof') || modalText.includes('_uim_form_context'), false, 'proof and recovery context are never displayed');
  await page.click('#uimConfirmCancel');
  await page.locator('#uimConfirmModal').waitFor({ state: 'hidden' });
  await page.waitForFunction(() => document.activeElement?.id === 'record');
  assert.deepEqual(await submissions(), []);
  await startDecision(page);
  assert.equal(await page.locator('#uimConfirmTitle').textContent(), 'Approve committee request?');
  await page.click('#uimConfirmGo');
  assert.doesNotMatch(await message(), /Selections changed/);
  assert.equal((await submissions()).length, 1);
  await page.close();
});
