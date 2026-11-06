// Real folder-info and modal scripts; fake read responses, no app/DB/writes.
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { chromium } from 'playwright';
const source = path => readFileSync(new URL(`../../${path}`, import.meta.url), 'utf8');
const browser = await chromium.launch({ headless: true });
try {
  const page = await browser.newPage();
  const errors = [];
  page.on('pageerror', error => errors.push(error.message));
  await page.route('**/*', route => route.abort());
  await page.route('http://uim.test/fixture', route => route.fulfill({ contentType: 'text/html', body: '<!doctype html><title>Offline</title>' }));
  await page.goto('http://uim.test/fixture');
  await page.setContent(`<div data-folder-workspace><button id="A" data-folder-info="true" data-info-url="/info/A">Info A</button><button id="B" data-folder-info="true" data-info-url="/info/B">Info B</button></div>
    <div id="folderInfoModal" class="uim-modal" hidden><div class="uim-modal-panel"><button data-close-modal>Close</button><div data-folder-info-modal><h2 data-folder-info-name>Folder information</h2><p data-folder-info-path></p><dl data-folder-info-details></dl><div data-folder-info-activity></div><div data-folder-info-actions></div><p data-folder-info-copy-status role="status"></p><button data-folder-info-retry hidden>Retry</button><form data-folder-info-delete hidden method="post" data-confirm><fieldset disabled><input name="_token" type="hidden" value="synthetic"><input name="_method" type="hidden" value="DELETE"><input type="password" name="actor_password" data-actor-password required><button type="submit">Delete folder</button></fieldset></form></div></div></div>`);
  await page.evaluate(() => {
    window.pending = [];
    window.fetch = (url, options) => new Promise((resolve, reject) => window.pending.push({ url, signal: options.signal, resolve, reject }));
  });
  await page.addScriptTag({ content: source('public/js/uim-confirm.js') });
  await page.addScriptTag({ content: source('public/js/pages/document-filter.js') });
  const open = id => page.evaluate(id => document.getElementById(id).click(), id);
  const reply = (index, name, canDelete = true) => page.evaluate(({ index, name, canDelete }) => {
    window.pending[index].resolve({ ok: true, json: async () => ({ name, path: name, files: 0, folders: 0, activity: [], actions: { open: `/folders/${name}`, delete: canDelete ? `/folders/${name}` : null } }) });
  }, { index, name, canDelete });
  await open('A'); await reply(0, 'A');
  await page.waitForFunction(() => document.querySelector('[data-folder-info-name]').textContent === 'A');
  assert.equal(await page.locator('[data-folder-info-delete]').isVisible(), true, 'authorized delete uses the static proof form');
  await page.locator('[data-actor-password]').fill('synthetic proof');
  await open('B');
  assert.equal(await page.locator('[data-folder-info-actions] a').count(), 0, 'old folder actions cleared immediately');
  assert.match(await page.locator('[data-folder-info-name]').textContent(), /Loading/);
  assert.equal(await page.locator('[data-folder-info-details] div').count(), 0);
  assert.equal(await page.locator('[data-folder-info-delete]').isHidden(), true);
  assert.equal(await page.locator('[data-actor-password]').inputValue(), '');
  await page.evaluate(() => window.pending[1].reject(new Error('synthetic denied response')));
  await page.waitForFunction(() => !document.querySelector('[data-folder-info-retry]').hidden);
  assert.match(await page.locator('[data-folder-info-activity]').textContent(), /Folder information couldn.t be loaded/);
  assert.equal(await page.locator('[data-folder-info-actions] a').count(), 0);
  await page.locator('[data-folder-info-retry]').click();
  assert.equal(await page.evaluate(() => window.pending.at(-1).url), '/info/B');
  await reply(2, 'B');
  await page.waitForFunction(() => document.querySelector('[data-folder-info-name]').textContent === 'B');
  assert.equal(await page.locator('[data-folder-info-delete]').getAttribute('action'), '/folders/B');
  assert.equal(await page.locator('[data-actor-password]').isEnabled(), true);
  assert.equal(await page.locator('[data-folder-info-delete]').evaluate(form => form.checkValidity()), false, 'proof is required');
  await page.locator('[data-actor-password]').fill('synthetic proof');
  assert.deepEqual(await page.locator('[data-folder-info-delete]').evaluate(form => Object.fromEntries(new FormData(form))), { _token: 'synthetic', _method: 'DELETE', actor_password: 'synthetic proof' });

  for (const clipboard of ['unavailable', 'denied']) {
    await page.evaluate(mode => Object.defineProperty(navigator, 'clipboard', { configurable: true, value: mode === 'unavailable' ? undefined : { writeText: async () => { throw new Error('Denied'); } } }), clipboard);
    await page.getByRole('button', { name: 'Copy link', exact: true }).click();
    await page.waitForFunction(() => document.querySelector('[data-folder-info-copy-status]').textContent.includes('could not be copied'));
  }
  await open('A'); await open('B');
  await reply(4, 'B', false);
  await page.waitForFunction(() => document.querySelector('[data-folder-info-name]').textContent === 'B');
  await reply(3, 'A');
  await page.evaluate(() => Promise.resolve());
  assert.equal(await page.locator('[data-folder-info-name]').textContent(), 'B', 'late A cannot overwrite B');
  assert.equal(await page.locator('[data-folder-info-delete]').isHidden(), true, 'revoked manage permission removes delete affordance');
  await open('A');
  await page.locator('[data-close-modal]').click();
  assert.equal(await page.evaluate(() => window.pending[5].signal.aborted), true, 'close aborts read');
  await reply(5, 'A');
  await page.evaluate(() => Promise.resolve());
  assert.notEqual(await page.locator('[data-folder-info-name]').textContent(), 'A');
  await open('B');
  await page.evaluate(() => {
    window.UIMDocumentFilter.destroy(document);
    document.querySelector('[data-folder-workspace]').remove();
  });
  assert.equal(await page.evaluate(() => window.pending[6].signal.aborted), true, 'owner disposal aborts read');
  await reply(6, 'B');
  await page.evaluate(() => Promise.resolve());
  assert.equal(await page.locator('[data-folder-info-actions] a').count(), 0);
  assert.deepEqual(errors, []);
  console.log('PASS: folder info clears stale targets/proof, sequences reads, handles clipboard denial, requires serialized proof and cancels on close/disposal; no writes');
} finally { await browser.close(); }
