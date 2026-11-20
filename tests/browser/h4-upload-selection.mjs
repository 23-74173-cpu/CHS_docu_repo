// Authored dropzone and real upload owner; no submit, HTTP, app or database.
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { chromium } from 'playwright';
const read = p => readFileSync(new URL(`../../${p}`, import.meta.url), 'utf8');
const source = read('resources/views/documents/_upload-modal.blade.php');
const zone = source.slice(source.indexOf('<div class="dropzone"'), source.indexOf('<p class="muted" id="fileHint"'))
  .replace(/data-max-kb="[^"]*"/, 'data-max-kb="1"')
  .replace(/\{\{[\s\S]*?\}\}/g, '').replace(/<x-icon[^>]*\/>/g, '<span aria-hidden="true">↑</span>');
const browser = await chromium.launch({ headless: true });
try {
  const page = await browser.newPage();
  let requests = 0;
  await page.route('**/*', route => { requests++; return route.abort(); });
  await page.setContent(`<form><label for="up-file">File</label>${zone}<p id="fileHint" role="status"></p><button type="submit" id="uploadSubmit">Upload</button></form>`);
  await page.addScriptTag({ content: read('public/js/pages/upload.js') });
  await page.locator('#up-file').setInputFiles({ name: 'report.pdf', mimeType: 'application/pdf', buffer: Buffer.from('fixture') });
  assert.match(await page.locator('#dropzoneText').textContent(), /1 file selected: report.pdf/);
  assert.equal(await page.locator('#uploadSubmit').isEnabled(), true);
  await page.locator('#up-file').setInputFiles({ name: 'oversize.pdf', mimeType: 'application/pdf', buffer: Buffer.alloc(2048) });
  assert.match(await page.locator('#fileHint').textContent(), /Too large/);
  assert.equal(await page.locator('#uploadSubmit').isDisabled(), true);
  await page.locator('#dropzone').evaluate(el => {
    const data = new DataTransfer();
    data.items.add(new File(['one'], 'one.pdf'));
    data.items.add(new File(['two'], 'two.pdf'));
    el.dispatchEvent(new DragEvent('drop', { bubbles: true, dataTransfer: data }));
  });
  assert.match(await page.locator('#dropzoneText').textContent(), /2 files selected/);
  assert.match(await page.locator('#fileHint').textContent(), /accepts one file/);
  assert.equal(await page.locator('#uploadSubmit').isDisabled(), true);
  await page.locator('#up-file').setInputFiles([]);
  assert.match(await page.locator('#dropzoneText').textContent(), /choose/);
  assert.equal(requests, 0);
  console.log('PASS upload selection: authored chooser, filename/count, oversized rejection, multiple-drop guidance and clear; no submit/network');
} finally { await browser.close(); }
