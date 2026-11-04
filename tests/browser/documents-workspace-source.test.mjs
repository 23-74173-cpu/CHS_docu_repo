import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';

const source = path => readFileSync(new URL(`../../${path}`, import.meta.url), 'utf8');

test('Documents workspace loads one dedicated route-scoped skin after shared styles', () => {
  const layout = source('resources/views/layouts/base.blade.php');
  assert.match(
    layout,
    /selected-reworks\.css[\s\S]*@if\(request\(\)->routeIs\('member\.documents\*', 'member\.folders\*', 'admin\.documents\*', 'admin\.folders\*'\)\)\s*<link[^>]*css\/documents-workspace\.css/,
  );
  assert.match(layout, /filemtime\(public_path\('css\/documents-workspace\.css'\)\)/);
  assert.doesNotMatch(source('public/css/v26.css'), /documents-workspace/);
});

test('Documents toolbar keeps one real search and one real filter disclosure', () => {
  const view = source('resources/views/documents/_folder-browser.blade.php');
  const filters = source('resources/views/documents/_filters.blade.php');
  assert.equal((view.match(/data-open-document-search/g) || []).length, 1);
  assert.equal((view.match(/data-filter-menu/g) || []).length, 1);
  assert.equal((view.match(/aria-label="View options"/g) || []).length, 1);
  assert.match(view, /@include\('documents\._filters'/);
  assert.match(filters, /data-document-filter/);
  for (const field of ['q', 'committee', 'type', 'uploader', 'status', 'sort', 'dir', 'view']) {
    assert.match(filters, new RegExp(`name="${field}"`), `filter form keeps ${field}`);
  }
  assert.doesNotMatch(view, /OpenCode|prototype|static documents workspace/i);
});

test('Folders and Documents are separated without replacing explorer hooks', () => {
  const results = source('resources/views/documents/_results.blade.php');
  assert.match(results, /document-list-section[\s\S]*Folders/);
  assert.match(results, /document-list-section[\s\S]*Documents/);
  assert.match(results, /data-document-grid/);
  assert.match(results, /data-explorer-items/);
  assert.match(results, /data-explorer-entry/);
  assert.match(results, /@include\('documents\._card'/);
  assert.match(results, /@include\('documents\._list-row'/);
});

test('Documents skin keeps responsive, touch and reduced-motion contracts', () => {
  const css = source('public/css/documents-workspace.css');
  assert.match(css, /html\[data-uim-shell="workspace"\] body/);
  assert.match(css, /min-height:\s*44px/);
  assert.match(css, /repeat\(2, minmax\(0, 1fr\)\)/);
  assert.match(css, /prefers-reduced-motion:\s*reduce/);
  assert.match(css, /overflow-wrap:\s*break-word/);
  assert.doesNotMatch(css, /overflow-wrap:\s*anywhere/);
});
