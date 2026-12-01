import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

const read = path => readFileSync(new URL(`../../${path}`, import.meta.url), 'utf8');

test('administrator scope editing is moved to shared modals without changing the protected form contract', () => {
  const view = read('resources/views/admin/administrators.blade.php');
  assert.match(view, /<x-modal id="adminScopeModal-\{\{ \$administrator->id \}\}"/);
  assert.match(view, /route\('admin\.administrators\.scope\.update', \$administrator\)/);
  assert.match(view, /@method\('PUT'\)/);
  assert.match(view, /name="admin_role"/);
  assert.match(view, /name="admin_position"/);
  assert.match(view, /<x-actor-password :required="false" \/>/);
  assert.match(view, /data-confirm-review="scope"/);
  assert.doesNotMatch(view, /<details class="admin-access-details"/);
});

test('administrative table and committee directory have bounded responsive presentation contracts', () => {
  const css = read('public/css/workspace-reference.css');
  assert.match(css, /admin-identities-table/);
  assert.match(css, /admin-committees>\.card \{ width:100%; max-width:none/);
  assert.match(css, /\.committee-table \{ table-layout:fixed; font-size:14px/);
  assert.match(read('resources/views/admin/committees.blade.php'), /committee-directory-count/);
  assert.match(read('resources/views/admin/committees.blade.php'), /class="committee-table"/);
});

test('async filtering has scoped lifecycle teardown and loading owners remain real', () => {
  const asyncFilter = read('public/js/pages/async-filter.js');
  assert.match(asyncFilter, /window\.UIMAsyncFilter = \{ init: init, destroy: destroy \}/);
  assert.match(asyncFilter, /removeEventListener\('click', onDocumentClick\)/);
  assert.match(asyncFilter, /AbortController/);
  assert.match(read('resources/views/components/ui/lazy-section.blade.php'), /data-lazy-section/);
  assert.match(read('public/js/ui.js'), /data-lazy-section/);
  assert.match(read('public/js/portal-nav.js'), /is-swapping/);
});

test('new and existing standard modals share the approved modal chrome', () => {
  const css = read('public/css/modal-reference.css');
  assert.match(css, /uim-modal-panel:not\(\.workspace-nav-panel\) \.uim-modal-head/);
  assert.match(css, /uim-modal-panel:not\(\.workspace-nav-panel\) \.uim-modal-foot/);
  assert.match(read('resources/views/admin/administrators.blade.php'), /panel-class="admin-scope-modal"/);
  assert.match(read('resources/views/components/modal.blade.php'), /uim-modal-panel uim-modal-size-/);
});
