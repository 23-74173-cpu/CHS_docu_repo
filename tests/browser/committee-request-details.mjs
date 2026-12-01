// Render fictional authorized list/workspace pages with the owning Feature fixture,
// then exercise overview navigation and private-file preview modules offline.
import assert from 'node:assert/strict';
import { spawnSync } from 'node:child_process';
import { mkdtempSync, readFileSync, existsSync } from 'node:fs';
import path from 'node:path';
import { chromium } from 'playwright';

const repo = path.resolve(import.meta.dirname, '../..');
const artifacts = mkdtempSync('/tmp/opencode/request-ui-');
const rendered = spawnSync('php', ['artisan', 'test', '--compact', 'tests/Feature/CommitteeRequestDetailsTest.php', '--filter=test_browser_fixture_pages'], {
  cwd: repo, env: { ...process.env, UIM_TEST_EXISTING_SCHEMA: '1', UIM_REQUEST_UI_ARTIFACTS: artifacts }, encoding: 'utf8',
});
assert.equal(rendered.status, 0, `Fixture rendering failed: ${rendered.stdout.slice(-1500)} ${rendered.stderr.slice(-500)}`);
const browser = await chromium.launch();
let checks = 0;
const check = (condition, label) => { assert.ok(condition, label); checks++; console.log(`ok: ${label}`); };
const png = Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aN1cAAAAASUVORK5CYII=', 'base64');
function fixturePdf() {
  const stream = 'BT /F1 16 Tf 40 180 Td (TEST ONLY - Supporting document fixture) Tj ET';
  const objects = ['<< /Type /Catalog /Pages 2 0 R >>', '<< /Type /Pages /Kids [3 0 R] /Count 1 >>', '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 420 260] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>', '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>', `<< /Length ${stream.length} >>\nstream\n${stream}\nendstream`];
  let body = '%PDF-1.4\n';
  const offsets = [0];
  objects.forEach((object, index) => { offsets.push(body.length); body += `${index + 1} 0 obj\n${object}\nendobj\n`; });
  const xref = body.length;
  body += `xref\n0 6\n0000000000 65535 f \n${offsets.slice(1).map(offset => String(offset).padStart(10, '0') + ' 00000 n ').join('\n')}\ntrailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n${xref}\n%%EOF`;
  return Buffer.from(body);
}
const pdf = fixturePdf();

try {
  for (const role of ['member', 'reviewer', 'admin', 'approver']) {
    for (const width of [1280, 768, 375]) {
      const page = await browser.newPage({ viewport: { width, height: 900 }, reducedMotion: role === 'member' && width === 1280 ? 'no-preference' : 'reduce' });
      const errors = [];
      const requests = [];
      let failPreview = false;
      const html = readFileSync(`${artifacts}/${role}.html`, 'utf8');
      const listHtml = readFileSync(`${artifacts}/${role}-list.html`, 'utf8');
      const requestId = html.match(/data-request-id="(\d+)"/)?.[1];
      assert.ok(requestId, `${role}: rendered workspace exposes its request id`);
      const prefix = role === 'admin' ? 'admin' : 'member';
      page.on('pageerror', error => errors.push(error.message));
      page.on('console', message => { if (message.type() === 'error' && !(failPreview && message.text().includes('404'))) errors.push(message.text()); });
      await page.context().route('**/*', async route => {
        const url = new URL(route.request().url());
        if (url.protocol === 'blob:') return route.continue();
        if (url.hostname !== 'localhost') return route.fulfill({ status: 200, body: '', contentType: 'text/css' });
        if (url.pathname.includes('/attachments/')) {
          requests.push(url.pathname);
          if (failPreview) return route.fulfill({ status: 404, contentType: 'text/plain', body: 'Not found' });
          if (url.searchParams.has('download')) return route.fulfill({ contentType: 'text/plain', headers: { 'Content-Disposition': 'attachment; filename="fixture.txt"' }, body: 'Fixture text' });
          if (url.pathname.endsWith('/0')) return route.fulfill({ contentType: 'application/pdf', body: pdf });
          if (url.pathname.endsWith('/1')) return route.fulfill({ contentType: 'text/plain', body: 'Fixture text' });
          return route.fulfill({ contentType: 'image/png', body: png });
        }
        if (url.pathname === `/${prefix}/committee-requests`) return route.fulfill({ contentType: 'text/html', body: listHtml });
        if (url.pathname === `/${prefix}/committee-requests/${requestId}`) return route.fulfill({ contentType: 'text/html', body: html });
        const file = path.resolve(repo, 'public', '.' + url.pathname);
        if (!file.startsWith(path.join(repo, 'public') + path.sep) || !existsSync(file)) return route.fulfill({ status: 200, body: '' });
        const type = file.endsWith('.js') ? 'application/javascript' : file.endsWith('.css') ? 'text/css' : file.endsWith('.png') ? 'image/png' : file.endsWith('.woff2') ? 'font/woff2' : 'application/octet-stream';
        return route.fulfill({ contentType: type, body: readFileSync(file) });
      });
      await page.goto(`http://localhost/${prefix}/committee-requests`, { waitUntil: 'networkidle' });
      await page.waitForFunction(() => !!window.UIMModal);
      await page.waitForFunction(() => document.documentElement.dataset.requestOverviewReady === 'true');
      await page.evaluate(() => document.querySelector('[data-qa-root]')?.remove());
      check(await page.locator('.cr-card details').count() === 0, `${role}/${width}: cards never expand`);
      check(requests.length === 0, `${role}/${width}: hidden dialogs load no previews`);
      const opener = page.locator('.cr-card-title button').first();
      await page.screenshot({ path: `${artifacts}/${role}-${width}-cards.png` });
      await opener.click();
      const overview = page.locator('[data-request-overview-modal].is-open');
      await overview.waitFor();
      check(await overview.locator('form,[role="tablist"],iframe,[data-request-viewer]').count() === 0, `${role}/${width}: overview is read-only`);
      check(requests.length === 0, `${role}/${width}: overview does not load private files`);
      const overviewBox = await overview.locator('.uim-modal-panel').boundingBox();
      check(overviewBox.width <= 600 && overviewBox.x >= 0 && overviewBox.x + overviewBox.width <= width + 1, `${role}/${width}: compact overview fits viewport`);
      await overview.getByRole('link', { name: /View full details/ }).click();
      await page.waitForURL(url => url.pathname === `/${prefix}/committee-requests/${requestId}`);
      const workspace = page.locator('.cr-workspace');
      await workspace.waitFor();
      await page.waitForFunction(() => document.documentElement.dataset.requestDetailsReady === 'true');
      const viewer = workspace.locator('[data-request-viewer]');
      const fileTabs = viewer.locator('[data-request-file-tab]');
      check(await fileTabs.count() === 4, `${role}/${width}: all supporting references are available on the workspace`);
      await fileTabs.nth(0).click();
      await viewer.locator('[data-file-content] iframe').waitFor();
      check(requests.length === 1, `${role}/${width}: only the selected file loads`);
      check(await workspace.getByText('Fixture Project', { exact: true }).count() === 1, `${role}/${width}: mapped answers displayed`);
      check(await page.evaluate(() => document.documentElement.scrollWidth <= document.documentElement.clientWidth + 1), `${role}/${width}: no page overflow`);
      check(await page.locator('[data-request-overview-modal].is-open').count() === 0, `${role}/${width}: View details navigates without leaving overview open`);
      check(await viewer.locator('[data-file-zoom], [data-file-open], [data-file-download]').count() === 0, `${role}/${width}: no unauthorized binary controls`);
      const first = fileTabs.first();
      await first.focus();
      await page.keyboard.press('ArrowRight');
      check(await fileTabs.nth(1).getAttribute('aria-selected') === 'true', `${role}/${width}: keyboard file selection`);
      check((await viewer.locator('[data-file-message]').textContent()).includes('Preview is not available'), `${role}/${width}: unsupported file fallback`);
      await fileTabs.nth(2).click();
      await viewer.locator('[data-file-content] img').waitFor();
      check(true, `${role}/${width}: image preview renders`);
      await fileTabs.nth(3).click();
      check((await viewer.locator('[data-file-message]').textContent()).includes('Supporting reference: file-c'), `${role}/${width}: missing attachment reference preserved`);
      if (role === 'reviewer' || role === 'approver') {
        const action = role === 'reviewer' ? workspace.getByRole('button', { name: 'Claim and start review' }) : workspace.getByRole('button', { name: 'Record final decision' });
        if (role === 'approver') await workspace.locator('select[name=status]').selectOption('approved');
        await action.click();
        await page.locator('#uimConfirmModal.is-open').waitFor();
        await page.keyboard.press('Escape');
        check(await workspace.isVisible(), `${role}/${width}: cancel confirmation leaves the full workspace available`);
      }
      await viewer.locator('[data-file-scroll]').evaluate(el => { el.scrollTop = 0; });
      await page.screenshot({ path: `${artifacts}/${role}-${width}.png` });
      if (role === 'reviewer') {
        await workspace.getByRole('button', { name: 'Claim and start review' }).click();
        await page.locator('#uimConfirmModal.is-open').waitFor();
      }
      // A missing server file must not show a blank viewer or stale previous file.
      failPreview = true;
      await fileTabs.nth(2).click();
      await page.getByText('This file could not be loaded.', { exact: false }).waitFor();
      check(await viewer.locator('[data-file-content]').textContent() === '', `${role}/${width}: failed preview clears old file and offers recovery`);
      failPreview = false;
      check(await page.locator('#uimConfirmModal.is-open').count() === 0, `${role}/${width}: no modal owner remains on the workspace`);
      if (role !== 'admin') {
        await page.getByRole('button', { name: 'Start a request', exact: true }).click();
        const picker = page.locator('#committeePickerModal.is-open');
        await picker.waitFor();
        check(await picker.getByRole('link').count() === 10, `${role}/${width}: picker offers all ten committees`);
        for (const committee of ['cfim', 'chear', 'cads', 'demo-cams', 'demo-caress', 'demo-cast', 'demo-ccape', 'demo-cdrrm', 'demo-core', 'demo-csdg']) {
          const link = picker.locator(`a[href$="/member/committee-requests/${committee}/create"]`);
          check(await link.count() === 1, `${role}/${width}: picker links to ${committee} form`);
        }
        await page.keyboard.press('Escape');
        check(await page.locator('#committeePickerModal.is-open').count() === 0, `${role}/${width}: picker closes cleanly`);
      }
      check(errors.length === 0, `${role}/${width}: no console errors or uncaught exceptions: ${errors.join('; ')}`);
      await page.close();
    }
  }
  console.log(`${checks} request-details browser checks passed. Fictional snapshots: ${artifacts}`);
} finally {
  await browser.close();
}
