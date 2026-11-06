import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';
const source = path => readFileSync(new URL(`../../${path}`, import.meta.url), 'utf8');

test('roster exposes its authorized ordinary opener before empty/populated branches, never a FAB', () => {
  const view = source('resources/views/guest-requests/roster.blade.php');
  const opener = view.indexOf('data-open-modal="councilRosterModal"');
  assert.ok(opener > 0 && opener < view.indexOf('@if($entries->count())'));
  assert.match(view.slice(0, opener), /@can\('manageMembers', \\App\\Models\\User::class\)/);
  assert.match(view, /Add or update roster entry/);
  assert.doesNotMatch(view, /use Quick actions to add/);
});

test('folder affordances use existing manage authority and a static shared-proof form', () => {
  const menu = source('resources/views/components/documents/folder-menu.blade.php');
  assert.match(menu, /@can\('manage', \$folder\)/);
  assert.match(menu, /!\$folder->isRoot\(\)/);
  assert.doesNotMatch(menu, /@can\('delete'/);
  const info = source('resources/views/documents/_folder-info-modal.blade.php');
  assert.match(info, /data-folder-info-delete/);
  assert.match(info, /<fieldset disabled>/);
  assert.match(info, /<x-actor-password\s*\/>/);
  assert.match(info, /@csrf @method\('DELETE'\)/);
  assert.match(source('app/Http/Controllers/Member/DocumentController.php'), /'delete' => \$request->user\(\)->can\('manage', \$folder\) && ! \$folder->isRoot\(\)/);
});

test('new scoped module owners retain full shell navigation and never execute parsed scripts', () => {
  const ui = source('public/js/ui.js');
  for (const api of ['UIMMemberEditor', 'UIMDashboardWorkload', 'UIMAnalyticsWorkload', 'UIMCommitteeRequestDetails']) assert.match(ui, new RegExp(api));
  const nav = source('public/js/portal-nav.js');
  assert.match(nav, /shellOf\(parsed\) !== shellOf\(document\)/);
  assert.ok(nav.indexOf('window.UIMPage.destroy(live)') < nav.indexOf('live.replaceWith(next)'));
  assert.doesNotMatch(nav, /\beval\(|new Function\(|createElement\(['"]script/);
  assert.doesNotMatch(source('resources/views/admin/member-modal.blade.php'), /<script/);
  assert.doesNotMatch(source('resources/views/admin/dashboard.blade.php'), /<script[^>]*dashboard-workload/);
  assert.doesNotMatch(source('resources/views/admin/analytics.blade.php'), /<script[^>]*analytics-workload/);
});
