import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';
const read = path => readFileSync(new URL(`../../${path}`, import.meta.url), 'utf8');
test('public request overlay exposes the existing dismissal path through a named close button', () => {
  const source = read('resources/views/uim-alternative.blade.php');
  const request = source.slice(source.indexOf('<!-- Request modal -->'), source.indexOf('<!-- Request modal -->') + 1800);
  assert.match(request, /<button[^>]*type="button"[^>]*class="request-close"[^>]*data-close[^>]*aria-label="Close request dialog"/);
  assert.match(read('public/css/landing-reference.css'), /#requestModal \.request-close[\s\S]*?min-width:44px[\s\S]*?min-height:44px/);
});
