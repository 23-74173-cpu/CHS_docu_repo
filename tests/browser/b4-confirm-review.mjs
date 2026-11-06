// Actual confirmation/submit runtime; synthetic forms and zero network writes.
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { chromium } from 'playwright';
const read = path => readFileSync(new URL(`../../${path}`, import.meta.url), 'utf8');
const shell = `<div id="uimConfirmModal" class="uim-modal" hidden><div class="uim-modal-panel"><span id="uimConfirmEyebrow"></span><h2 id="uimConfirmTitle"></h2><p id="uimConfirmMessage"></p><span id="uimConfirmContext"></span><button id="uimConfirmCancel" data-close-modal>Cancel</button><button id="uimConfirmGo"><span id="uimConfirmGoLabel"></span><span id="uimConfirmGoArrow"></span></button></div></div>`;
const browser = await chromium.launch({ headless: true });
try {
  const page = await browser.newPage();
  let requests = 0;
  await page.route('**/*', route => { requests++; return route.abort(); });
  await page.setContent(`<form id="f" action="/grant" method="post" data-confirm data-confirm-review="grant" data-confirm-record="DR-17 / CFIM"><input name="_token" value="synthetic" type="hidden"><input name="actor_password" type="password" value="never display proof"><input name="days" value="7"><button id="extend" name="action" value="extend" type="submit">Extend</button><button id="revoke" name="action" value="revoke" type="submit">Revoke</button></form>${shell}`);
  await page.addScriptTag({ content: read('public/js/uim-confirm.js') });
  await page.addScriptTag({ type: 'module', content: read('public/js/ui.js') });
  await page.waitForFunction(() => !!window.UIMPage);
  await page.evaluate(() => {
    document.dispatchEvent(new Event('DOMContentLoaded'));
    window.submissions = [];
    document.addEventListener('submit', event => {
      if (event.defaultPrevented) return;
      window.submissions.push(Object.fromEntries(new FormData(event.target, event.submitter)));
      event.preventDefault();
    });
    document.querySelector('#f').requestSubmit(document.querySelector('#revoke'));
  });
  assert.equal(await page.locator('#uimConfirmTitle').textContent(), 'Revoke document access?');
  assert.match(await page.locator('#uimConfirmMessage').textContent(), /DR-17/);
  assert.equal(await page.locator('#uimConfirmModal').textContent().then(text => text.includes('never display proof')), false);
  await page.click('#uimConfirmCancel');
  assert.equal(await page.evaluate(() => window.submissions.length), 0);
  await page.evaluate(() => document.querySelector('#f').requestSubmit(document.querySelector('#extend')));
  assert.equal(await page.locator('#uimConfirmTitle').textContent(), 'Change access expiry?');
  await page.evaluate(() => document.querySelector('[name="days"]').value = '10');
  await page.click('#uimConfirmGo');
  assert.equal(await page.evaluate(() => window.submissions.length), 0, 'changed choices require another review, not dispatch');
  assert.match(await page.locator('#uimConfirmMessage').textContent(), /10 days/);
  await page.click('#uimConfirmGo');
  assert.equal(await page.evaluate(() => window.submissions.length), 1);
  assert.deepEqual(await page.evaluate(() => window.submissions[0]), { _token: 'synthetic', actor_password: 'never display proof', days: '10', action: 'extend' });
  assert.equal(requests, 0);
  await page.close();

  const admin = await browser.newPage();
  await admin.route('**/*', route => route.abort());
  await admin.setContent(`<form id="scope" data-confirm data-confirm-review="scope" data-confirm-risk="high" data-confirm-record="Ari Admin"><select name="admin_role"><option value="adviser" selected>Adviser</option><option value="executive">Executive</option></select><select name="admin_position"><option value="">None</option></select><input name="actor_password" type="password" value="secret-proof"><button type="submit">Save scope</button></form>${shell}`);
  await admin.addScriptTag({ content: read('public/js/uim-confirm.js') });
  await admin.evaluate(() => {
    document.dispatchEvent(new Event('DOMContentLoaded'));
    document.querySelector('form').dataset.confirmRecord = '<img src=x onerror=alert(1)> Ari';
    document.querySelector('form').requestSubmit();
  });
  assert.equal(await admin.locator('#uimConfirmTitle').textContent(), 'Revoke this account’s session?');
  assert.match(await admin.locator('#uimConfirmMessage').textContent(), /Scope is unchanged/);
  assert.match(await admin.locator('#uimConfirmMessage').textContent(), /Ari/);
  assert.equal(await admin.locator('#uimConfirmMessage img').count(), 0);
  assert.equal(await admin.locator('#uimConfirmModal').textContent().then(text => text.includes('secret-proof')), false);
  await admin.waitForFunction(() => document.activeElement.id === 'uimConfirmCancel');
  await admin.close();

  const member = await browser.newPage();
  await member.route('**/*', route => route.abort());
  await member.setContent(`<form id="member" method="post" action="/members/2" data-member-editor data-confirm-if-changed="member" data-confirm-review="member" data-confirm-email="ari@example.test" data-confirm-record="Ari"><div id="memberAssignments" data-confirm-original='[{"committee_key":"cfim","position":"Member"}]' data-assignment-template=""><div data-assignment-row data-assignment-persisted="true" data-assignment-index="0"><select id="a-0-committee" name="assignments[0][committee_key]"><option value="cfim" selected>CFIM</option></select><select data-position-preset name="assignments[0][position_preset]"><option value="Member" selected>Member</option><option value="Other">Other</option></select><span data-position-other hidden><input name="assignments[0][position_other]"></span><button type="button" data-remove-assignment>Remove</button><p data-assignment-removal-status hidden></p></div></div><button id="addMemberAssignment" type="button">Add assignment</button><input name="email" value="ari@example.test"><input name="password" type="password"><button type="submit">Save changes</button></form>${shell}`);
  await member.addScriptTag({ content: read('public/js/uim-confirm.js') });
  await member.addScriptTag({ content: read('public/js/pages/member-editor.js') });
  await member.evaluate(() => {
    document.dispatchEvent(new Event('DOMContentLoaded'));
    window.submissions = [];
    document.addEventListener('submit', event => {
      if (event.defaultPrevented) return;
      window.submissions.push(1);
      event.preventDefault();
    });
    document.querySelector('#member').requestSubmit();
  });
  assert.equal(await member.locator('#uimConfirmModal').isVisible(), false, 'unchanged member save is routine');
  assert.equal(await member.evaluate(() => window.submissions.length), 1);
  await member.click('[data-remove-assignment]');
  assert.equal(await member.locator('[data-assignment-removal-status]').textContent(), 'Pending removal — save changes to apply. Choose Undo removal to keep it.');
  await member.evaluate(() => document.querySelector('#member').requestSubmit());
  assert.equal(await member.locator('#uimConfirmTitle').textContent(), 'Save member access changes?');
  assert.match(await member.locator('#uimConfirmMessage').textContent(), /Assignments removed: cfim \/ Member\./);
  await member.click('#uimConfirmCancel');
  assert.equal(await member.evaluate(() => window.submissions.length), 1);
  await member.evaluate(() => document.querySelector('#member').requestSubmit());
  await member.click('#uimConfirmGo');
  assert.equal(await member.evaluate(() => window.submissions.length), 2);
  await member.close();

  const share = await browser.newPage();
  await share.route('**/*', route => route.abort());
  await share.setContent(`<form id="share" method="post" action="/share" data-confirm data-confirm-review="fields" data-confirm-title="Share document?" data-confirm-action="Share document"><select multiple name="committees[]"><option value="cfim">CFIM</option></select><select name="document_ids[]"><option value="">None</option></select>${shell}</form>`);
  await share.addScriptTag({ content: read('public/js/uim-confirm.js') });
  await share.evaluate(() => {
    document.dispatchEvent(new Event('DOMContentLoaded'));
    document.querySelector('#share').requestSubmit();
  });
  assert.equal(await share.locator('#uimConfirmTitle').textContent(), 'Share document?');
  assert.match(await share.locator('#uimConfirmMessage').textContent(), /0 selected/);
  assert.equal(await share.locator('#uimConfirmGo').isHidden(), true, 'zero permitted recipients cannot dispatch');
  await share.click('#uimConfirmCancel');
  await share.close();
  console.log('PASS: submitter-specific grant review, stale-choice reconfirmation, delta-only member review with local removal status, named no-op scope warning, H Cancel focus, zero-recipient dispatch block and native payload/proof retention; no network');
} finally { await browser.close(); }
