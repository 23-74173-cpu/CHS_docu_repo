// Authored upload dropzone and styles, no upload or application/network access.
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { chromium } from 'playwright';
const source = readFileSync(new URL('../../resources/views/documents/_upload-modal.blade.php', import.meta.url), 'utf8');
const css = source.match(/<style>([\s\S]*?)<\/style>/)[1];
const zone = source.slice(source.indexOf('<div class="dropzone"'), source.indexOf('<p class="muted" id="fileHint"'))
  .replace(/\{\{[\s\S]*?\}\}/g, '').replace(/<x-icon[^>]*\/>/g, '<span aria-hidden="true">↑</span>');
const browser = await chromium.launch({ headless: true });
try {
  const page = await browser.newPage();
  let requests = 0;
  await page.route('**/*', route => { requests++; return route.abort(); });
  await page.setContent(`<style>:root{--pine:#1e4e3c;--line:#7e8984;--ink-soft:#4c5752;--paper-2:#efe8d7}${css}</style><label for="up-file">File</label>${zone}`);
  await page.locator('#up-file').focus();
  assert.equal(await page.locator('#dropzone').evaluate(el => getComputedStyle(el).outlineStyle), 'solid', 'the transparent native file input must show focus on its visible dropzone');
  assert.equal(requests, 0);
  console.log('PASS H4 upload focus: authored native input visibly outlines its dropzone; zero network');
} finally { await browser.close(); }
