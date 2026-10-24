// Render fictional authorized pages inside rollback transactions, then exercise
// the real Blade/CSS/modal/page modules offline. No migration, seed, live login,
// or production/local data writes; server authorization is covered by PHPUnit.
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
        if (url.pathname.endsWith('/committee-requests')) return route.fulfill({ contentType: 'text/html', body: html });
        const file = path.resolve(repo, 'public', '.' + url.pathname);
        if (!file.startsWith(path.join(repo, 'public') + path.sep) || !existsSync(file)) return route.fulfill({ status: 200, body: '' });
        const type = file.endsWith('.js') ? 'application/javascript' : file.endsWith('.css') ? 'text/css' : file.endsWith('.png') ? 'image/png' : file.endsWith('.woff2') ? 'font/woff2' : 'application/octet-stream';
        return route.fulfill({ contentType: type, body: readFileSync(file) });
      });
      const prefix = role === 'admin' ? 'admin' : 'member';
      await page.goto(`http://localhost/${prefix}/committee-requests`, { waitUntil: 'networkidle' });
      await page.waitForFunction(() => !!window.UIMModal);
      // Give ui.js dynamic imports an observable ready point.
      await page.waitForFunction(() => document.documentElement.dataset.requestDetailsReady === 'true');
      await page.evaluate(() => document.querySelector('[data-qa-root]')?.remove());
      check(await page.locator('.cr-card details').count() === 0, `${role}/${width}: cards never expand`);
      check(requests.length === 0, `${role}/${width}: hidden dialogs load no previews`);
      const opener = page.getByRole('button', { name: /^View details for/ }).first();
      await page.screenshot({ path: `${artifacts}/${role}-${width}-cards.png` });
      await opener.click();
      const modal = page.locator('[data-request-details-modal].is-open');
      await modal.waitFor();
      await modal.locator('[data-file-content] iframe').waitFor();
      check(requests.length === 1, `${role}/${width}: only the selected file loads`);
      check(await modal.getByRole('tab').count() === 4, `${role}/${width}: all supporting references have tabs`);
      check(await modal.getByText('Fixture Project', { exact: true }).count() === 1, `${role}/${width}: mapped answers displayed`);
      check(await page.evaluate(() => document.documentElement.scrollWidth <= document.documentElement.clientWidth + 1), `${role}/${width}: no page overflow`);
      const box = await modal.locator('.cr-modal-panel').boundingBox();
      check(box.x >= 0 && box.x + box.width <= width + 1 && box.y >= 0 && box.y + box.height <= 901, `${role}/${width}: modal fits viewport`);
      check(await modal.locator('[data-file-zoom], [data-file-open], [data-file-download]').count() === 0, `${role}/${width}: no zoom/open/download controls`);
      const first = modal.getByRole('tab').first();
      await first.focus();
      await page.keyboard.press('ArrowRight');
      check(await modal.getByRole('tab').nth(1).getAttribute('aria-selected') === 'true', `${role}/${width}: keyboard tab selection`);
      check((await modal.locator('[data-file-message]').textContent()).includes('Preview is not available'), `${role}/${width}: unsupported file fallback`);
      await modal.getByRole('tab').nth(2).click();
      await modal.locator('[data-file-content] img').waitFor();
      check(true, `${role}/${width}: image preview renders`);
      await modal.getByRole('tab').nth(3).click();
      check((await modal.locator('[data-file-message]').textContent()).includes('Supporting reference: file-c'), `${role}/${width}: missing attachment reference preserved`);
      if (role === 'reviewer' || role === 'approver') {
        const action = role === 'reviewer' ? modal.getByRole('button', { name: 'Claim and start review' }) : modal.getByRole('button', { name: 'Record final decision' });
        if (role === 'approver') await modal.locator('select[name=status]').selectOption('approved');
        await action.click();
        await page.locator('#uimConfirmModal.is-open').waitFor();
        await page.keyboard.press('Escape');
        check(await modal.isVisible(), `${role}/${width}: cancel confirmation preserves request dialog`);
      }
      await page.keyboard.press('Escape');
      await page.waitForFunction(() => !document.body.classList.contains('uim-locked'));
      check(await page.locator('[data-request-details-modal].is-open').count() === 0, `${role}/${width}: Escape closes request`);
      check(await page.evaluate(() => !document.body.classList.contains('uim-locked') && !document.querySelector('.layout').inert), `${role}/${width}: no stale lock or inert background`);
      check(await opener.evaluate(el => el === document.activeElement), `${role}/${width}: focus restored`);
      for (let i = 0; i < 2; i++) {
        await opener.click();
        await modal.getByRole('button', { name: 'Close request details', exact: true }).click();
      }
      await opener.click();
      await modal.locator('[data-file-content] iframe').waitFor();
      check(await modal.getByRole('tab').first().getAttribute('aria-selected') === 'true', `${role}/${width}: reopening resets selected file`);
      await modal.locator('.cr-modal-body').evaluate(el => { el.scrollTop = 0; });
      await page.screenshot({ path: `${artifacts}/${role}-${width}.png` });
      if (role === 'reviewer') {
        await modal.getByRole('button', { name: 'Claim and start review' }).click();
        await page.locator('#uimConfirmModal.is-open').waitFor();
      }
      // Replacing results while open must release the shared modal ownership.
      await page.evaluate(html => {
        const old = document.querySelector('[data-committee-request-results]');
        const replacement = new DOMParser().parseFromString(html, 'text/html').querySelector('[data-committee-request-results]');
        old.replaceWith(replacement);
        document.dispatchEvent(new CustomEvent('uim:results-updated', { detail: { region: replacement } }));
      }, html);
      check(await page.evaluate(() => !document.body.classList.contains('uim-locked') && !document.querySelector('.layout').inert), `${role}/${width}: async replacement clears overlay ownership`);
      check(await page.locator('#uimConfirmModal.is-open').count() === 0, `${role}/${width}: no detached confirmation action survives replacement`);
      await opener.click();
      await page.locator('[data-request-details-modal].is-open [data-file-content] iframe').waitFor();
      // A missing server file must not show a blank viewer or stale previous file.
      failPreview = true;
      await page.locator('[data-request-details-modal].is-open [data-request-file-tab]').nth(2).click();
      await page.getByText('This file could not be loaded.', { exact: false }).waitFor();
      check(await page.locator('[data-request-details-modal].is-open [data-file-content]').textContent() === '', `${role}/${width}: failed preview clears old file and offers recovery`);
      failPreview = false;
      await page.locator('[data-request-details-modal].is-open .uim-modal-backdrop').click({ position: { x: 1, y: 1 } });
      check(await page.locator('[data-request-details-modal].is-open').count() === 0, `${role}/${width}: backdrop closes after replacement`);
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
