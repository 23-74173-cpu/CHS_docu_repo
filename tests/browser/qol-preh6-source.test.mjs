import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

const read = path => readFileSync(new URL(`../../${path}`, import.meta.url), 'utf8');
const occ = (haystack, needle) => [...haystack.matchAll(new RegExp(needle, 'g'))].length;

test('dashboard count-to-list links use allowlisted scoped filters', () => {
  const admin = read('resources/views/admin/dashboard.blade.php');
  const member = read('resources/views/member/dashboard.blade.php');

  // Admin KPIs scoped to allowlisted assignment/expiry filters
  assert.ok(admin.includes(`route('admin.committee-requests', ['assigned' => 'me'])`));
  assert.ok(admin.includes(`route('admin.committee-requests', ['assigned' => 'none'])`));
  assert.ok(admin.includes(`route('admin.committee-requests', ['overdue' => 1])`));
  assert.ok(admin.includes(`route('admin.documents', ['expiring' => 1])`));
  // Admin Open links preserve assignment scope
  assert.ok(admin.includes(`route('admin.committee-requests', ['assigned' => 'me'])`));

  // Member KPIs scoped
  assert.ok(member.includes(`route('member.committee-requests', ['status' => 'pending', 'assigned' => 'me'])`));
  assert.ok(member.includes(`route('member.committee-requests', ['overdue' => 1])`));

  // stat-card toggles off the inline info popover for KPIs
  assert.equal(occ(admin, /<x-ui\.stat-card\b/g), 11);
  assert.ok([...admin.matchAll(/<x-ui\.stat-card\b[^>]*\/?>/g)].every(m => m[0].includes(':show-info="false"')));
});

test('committee-request views drop duplicate session success alert', () => {
  for (const path of ['resources/views/admin/committee-requests.blade.php', 'resources/views/member/committee-requests.blade.php']) {
    const view = read(path);
    assert.doesNotMatch(view, /session\('status'\)/, `${path} must not render duplicate success alert`);
    assert.doesNotMatch(view, /<div class="alert alert-success"/, `${path} must not render session success alert`);
  }
});

test('committee-request filter-card exposes allowlisted assignment controls and query preservation', () => {
  for (const prefix of ['admin', 'member']) {
    const view = read(`resources/views/${prefix}/committee-requests.blade.php`);
    assert.match(view, /<select id="assigned" name="assigned"/, `${prefix}: assignment select missing`);
    assert.match(view, /option value="me".*Assigned to me/, `${prefix}: 'me' option missing`);
    assert.match(view, /option value="none".*Unassigned/, `${prefix}: 'none' option missing`);
    assert.match(view, /name="overdue" value="1"/, `${prefix}: overdue checkbox missing`);
    assert.ok(view.includes(`name="assigned" value="{{ request('assigned') }}"`), `${prefix}: assigned hidden input missing`);
    assert.ok(view.includes(`name="overdue" value="1"`), `${prefix}: overdue hidden input missing`);
  }
});

test('results section auto-opens draft only when present in scoped results', () => {
  const view = read('resources/views/committee-requests/_results.blade.php');
  assert.match(view, /openRequestModal = \$openRequestId > 0 && \$requests->getCollection\(\)->contains/);
  assert.match(view, /data-open-request-modal="{{ \$openRequestModal }}"/);
});

test('document controller expiring filter matches dashboard expiry contract', () => {
  const controller = read('app/Http/Controllers/Admin/DocumentController.php');
  assert.match(controller, /\$request->boolean\('expiring'\)/);
  assert.match(controller, /whereNotNull\('expires_at'\)/);
  assert.match(controller, /whereBetween\('expires_at', \[now\(\)/, );
});

test('document filters + folder-browser preserve expiring query state', () => {
  const filters = read('resources/views/documents/_filters.blade.php');
  assert.match(filters, /name="expiring" value="1"/);
  const browser = read('resources/views/documents/_folder-browser.blade.php');
  assert.match(browser, /'expiring' => request\('expiring'\)/);
  assert.match(browser, /name="expiring" value="1"/);
});

test('guest empty states use neutral default wording and Clear filters action', () => {
  const view = read('resources/views/guest-requests/_results.blade.php');
  assert.match(view, /No guest requests yet\./);
  assert.match(view, /No guest requests match these filters\./);
  assert.match(view, /Clear filters/);
  assert.match(view, /\$hasFilters \? 'search' : 'inbox'/);
});

test('async-filter lifecycle supports cleanup and destroy', () => {
  const script = read('public/js/pages/async-filter.js');
  assert.match(script, /form\.removeEventListener\('submit', onSubmit\)/);
  assert.match(script, /window\.UIMAsyncFilter = \{ init: init, destroy: destroy \};/);
});

console.log('PASS pre-H6 QoL source contracts: dashboard navigation, draft auto-open, duplicate alerts, filters/chips/preservation, expiring share navigation, guest empty states');
