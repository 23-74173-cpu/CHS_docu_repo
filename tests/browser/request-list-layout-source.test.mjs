import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

const read = path => readFileSync(new URL(`../../${path}`, import.meta.url), 'utf8');

for (const [view, key] of [
  ['member/requests', 'member-requests'],
  ['admin/requests', 'admin-requests'],
  ['member/committee-requests', 'member-committee-requests'],
  ['admin/committee-requests', 'admin-committee-requests'],
  ['guest-requests/index', 'guest-requests'],
  ['member/my-requests', 'member-my-requests'],
]) {
  const source = read(`resources/views/${view}.blade.php`);
  const search = source.indexOf('data-page-search-source');
  const formEnd = source.indexOf('</form>', search);
  const toggle = source.indexOf(`controls="${key}"`, search);
  assert.ok(toggle > formEnd, `${view}: Grid/List control follows the search form`);
}

for (const view of [
  'resources/views/requests/_results.blade.php',
  'resources/views/committee-requests/_results.blade.php',
  'resources/views/guest-requests/_results.blade.php',
  'resources/views/member/my-requests.blade.php',
]) {
  const source = read(view);
  assert.match(source, /class="document-list-footer"[\s\S]*class="list-count"/, `${view}: total count uses the footer`);
}

const css = read('public/css/workspace-reference.css');
assert.match(css, /results-panel>\.page-search-source \{ order:-1; grid-column:1\/-1;/);
assert.match(css, /document-list-footer \{ order:2; grid-column:1\/-1;/);
console.log('PASS: request list controls and totals layout source contract');
