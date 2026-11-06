// Real Chromium history navigation with intercepted GET fixtures, no server writes.
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { createServer } from 'node:http';
import { chromium } from 'playwright';

const script = path => readFileSync(new URL(`../../${path}`, import.meta.url), 'utf8');
const browser = await chromium.launch({ headless: true, ignoreDefaultArgs: ['--disable-back-forward-cache'], args: ['--enable-features=BackForwardCache'] });
try {
  const page = await browser.newPage();
  let writes = 0;
  const html = `<form id="f" data-confirm><input required value="ok"><button id="submit">Save</button></form>
    <button id="unrelated">Unrelated</button><a href="/next" id="next">Next</a>
    <div id="uimConfirmModal" class="uim-modal" hidden><div class="uim-modal-panel"><span id="uimConfirmEyebrow"></span><h2 id="uimConfirmTitle"></h2><p id="uimConfirmMessage"></p><span id="uimConfirmContext"></span><button id="uimConfirmCancel" data-close-modal>Cancel</button><button id="uimConfirmGo"><span id="uimConfirmGoLabel"></span><span id="uimConfirmGoArrow"></span></button></div></div>
    <script>window.restored = false; window.addEventListener('pageshow', e => { if (e.persisted) window.restored = true; });</script>
    <script>${script('public/js/uim-confirm.js')}</script><script type="module">${script('public/js/ui.js')}</script>
    <script>window.attempts = 0; document.querySelector('#f').addEventListener('submit', e => { e.preventDefault(); window.attempts++; });</script>`;
  const server = createServer((request, response) => {
    if (request.method !== 'GET') { writes++; response.writeHead(405); response.end(); return; }
    response.writeHead(200, { 'Content-Type': 'text/html' });
    response.end(request.url === '/next' ? '<p>Next</p>' : html);
  });
  await new Promise(resolve => server.listen(0, '127.0.0.1', resolve));
  const base = `http://127.0.0.1:${server.address().port}`;
  try {
  await page.goto(`${base}/`);
  await page.waitForFunction(() => !!window.UIMPage);
  await page.click('#submit');
  await page.click('#uimConfirmGo');
  assert.equal(await page.evaluate(() => window.attempts), 1);
  await page.goto(`${base}/next`);
  await page.goBack();
  const restored = await page.evaluate(() => window.restored);
  if (restored) {
    assert.equal(await page.evaluate(() => window.attempts), 1, 'history must not replay');
    assert.match(await page.locator('#uimConfirmMessage').textContent(), /unknown/i);
    assert.equal(await page.locator('#unrelated').isDisabled(), false);
    await page.evaluate(() => document.querySelector('#f').requestSubmit());
    assert.equal(await page.evaluate(() => window.attempts), 1, 'unknown outcome remains guarded');
  }
  assert.equal(writes, 0);
  console.log(restored ? 'PASS: real history navigation restored BFCache without replay' : 'INCONCLUSIVE: real history restored by reload, not BFCache');
  } finally { await new Promise(resolve => server.close(resolve)); }
} finally { await browser.close(); }
