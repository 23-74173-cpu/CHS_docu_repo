// Offline only: real editor/secret-clearing JS against synthetic DOM. No app/server/DB.
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { chromium } from 'playwright';

const read = path => readFileSync(new URL(`../../${path}`, import.meta.url), 'utf8');
const editor = read('resources/views/admin/member-modal.blade.php').match(/<script[^\n]*>\n([\s\S]*?)<\/script>/)[1];
const clearing = read('resources/views/components/actor-password.blade.php').match(/<script[^\n]*>\n([\s\S]*?)<\/script>/)[1];
const row = (index, persisted) => `<div data-assignment-row data-assignment-index="${index}" data-assignment-persisted="${persisted}" data-assignment-removed="false">
  <select id="assignment-${index}-committee" name="assignments[${index}][committee_key]"><option value="cfim">Synthetic committee</option></select>
  <select name="assignments[${index}][position_preset]" data-position-preset><option>Member</option><option>Other</option></select>
  <div data-position-other hidden><input name="assignments[${index}][position_other]" disabled></div>
  <button type="button" data-remove-assignment>Remove</button><p data-assignment-removal-status hidden>Pending removal</p></div>`;
const browser = await chromium.launch({ headless: true });
let checks = 0;
let requests = 0;
try {
  const page = await browser.newPage();
  const errors = [];
  page.on('pageerror', error => errors.push(error.message));
  await page.route('**/*', route => { requests++; return route.abort(); });
  for (const width of [320, 768, 1440]) {
    await page.setViewportSize({ width, height: 900 });
    const template = Buffer.from(row('__INDEX__', false)).toString('base64');
    await page.setContent(`<form id="memberModalForm"><input type="hidden" name="assignments_present" value="1"><div id="memberAssignments" data-assignment-template="${template}">${row(0, true)}</div><button id="addMemberAssignment" type="button">Add assignment</button><label>Your current UIM password<input data-actor-password name="actor_password" type="password" autocomplete="current-password"></label></form>`);
    await page.addScriptTag({ content: editor });
    await page.addScriptTag({ content: clearing });
    const first = page.locator('[data-assignment-row]').first();
    await first.locator('[data-remove-assignment]').click();
    assert.equal(await first.getAttribute('data-assignment-removed'), 'true'); checks++;
    assert.equal(await page.evaluate(() => [...new FormData(document.querySelector('form')).keys()].some(key => key.startsWith('assignments['))), false); checks++;
    await first.locator('[data-remove-assignment]').click();
    assert.equal(await first.locator('select').first().isEnabled(), true); checks++;
    assert.equal(await first.locator('[data-position-other] input').isDisabled(), true); checks++;
    await page.locator('#addMemberAssignment').click();
    await page.locator('[data-assignment-row]').last().locator('[data-remove-assignment]').click();
    await page.locator('#addMemberAssignment').click();
    assert.equal(await page.locator('[data-assignment-row]').last().getAttribute('data-assignment-index'), '2'); checks++;
    await page.locator('[data-actor-password]').fill('synthetic fixture proof');
    await page.evaluate(() => document.dispatchEvent(new CustomEvent('uim:modal-close')));
    assert.equal(await page.locator('[data-actor-password]').inputValue(), ''); checks++;
    await page.locator('[data-actor-password]').fill('synthetic fixture proof');
    await page.evaluate(() => window.dispatchEvent(new Event('pageshow')));
    assert.equal(await page.locator('[data-actor-password]').inputValue(), ''); checks++;
  }
  assert.equal(requests, 0);
  assert.deepEqual(errors, []);
  console.log(JSON.stringify({ result: 'passed', checks, viewports: [320, 768, 1440], networkRequests: requests, scope: 'offline synthetic controls only; not Blade rendering, portal layout or database acceptance' }));
} finally {
  await browser.close();
}
