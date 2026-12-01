// Source-only guard for the cross-family request overview/detail contract.
// No Laravel boot, database, browser, network, or authenticated request.
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';

const read = (file) => readFileSync(new URL(`../../${file}`, import.meta.url), 'utf8');

test('the shared overview is presentation-only and renders compact request facts plus a detail link', () => {
  const overview = read('resources/views/components/request/overview.blade.php');

  for (const prop of ['id', 'title', 'reference', 'status', 'statusLabel', 'requester', 'submitted', 'detailsUrl']) {
    assert.match(overview, new RegExp(`'${prop}'`));
  }
  assert.match(overview, /data-request-overview-modal/);
  assert.match(overview, /View full details/);
  assert.doesNotMatch(overview, /@can\(|auth\(\)|route\(/);
  assert.doesNotMatch(overview, /<form|role="tab|data-doc-tabs|data-request-file-tab|ui-history|activity history/i);
});

test('request cards open overview and their View Details anchors navigate directly to show routes', () => {
  const contracts = [
    ['resources/views/committee-requests/_card.blade.php', 'committee-request-'],
    ['resources/views/requests/_card.blade.php', 'reqModal-'],
    ['resources/views/guest-requests/_card.blade.php', 'guest-request-'],
  ];

  for (const [file, idPrefix] of contracts) {
    const card = read(file);
    assert.match(card, /data-request-card=/, `${file} must identify its overview modal for card clicks`);
    assert.match(card, /data-open-modal=/, `${file} must expose a keyboard-operable modal trigger`);
    assert.match(card, /View details/i, `${file} must expose a separate details link`);
    assert.match(card, new RegExp(idPrefix));
  }
});

test('shared card click behavior excludes nested controls and uses the existing modal owner', () => {
  const runtime = read('public/js/pages/request-overview.js');
  const loader = read('public/js/ui.js');

  assert.match(runtime, /event\.target\.closest\('\[data-request-card\]'\)/);
  assert.match(runtime, /event\.target\.closest\(interactiveTarget\)/);
  assert.match(runtime, /window\.UIMModal\?\.open/);
  assert.match(runtime, /data-request-overview-modal/);
  assert.match(loader, /request-overview\.js/);
});

test('Document Request and Guest Request lists mount overview partials, not workflow dialogs', () => {
  const documentResults = read('resources/views/requests/_results.blade.php');
  const guestResults = read('resources/views/guest-requests/_results.blade.php');
  assert.match(documentResults, /requests\._overview/);
  assert.doesNotMatch(documentResults, /requests\._detail-modal/);
  assert.match(guestResults, /guest-requests\._overview/);
  assert.doesNotMatch(guestResults, /guest-requests\._details|<x-modal/);
});

test('document request and guest request details have dedicated policy-scoped page routes', () => {
  const routes = read('routes/web.php');
  const memberRequest = read('app/Http/Controllers/Member/RequestController.php');
  const adminRequest = read('app/Http/Controllers/Admin/RequestController.php');
  const guest = read('app/Http/Controllers/GuestRequestController.php');

  const showRoutes = routes.match(/Route::get\('\/requests\/\{docRequest\}', \[[^\n]+\]\)[^\n]*->name\('requests\.show'\);/g) ?? [];
  assert.equal(showRoutes.length, 2, 'Member and Admin each expose the existing-policy detail route');
  assert.match(routes, /Route::get\('\/member\/guest-requests\/{guestRequest}'[\s\S]*?name\('guest-requests\.show'\)/);
  for (const controller of [memberRequest, adminRequest]) {
    assert.match(controller, /function show\(/);
    assert.match(controller, /visibleTo\(/);
    assert.match(controller, /authorize\('view'/);
    assert.match(controller, /view\('requests\.show'/);
  }
  assert.match(read('resources/views/requests/show.blade.php'), /x-request\.progress/);
  assert.match(read('resources/views/requests/show.blade.php'), /requests\._workspace-actions/);
  assert.match(guest, /function show\(/);
  assert.match(guest, /GuestRequest::visibleTo\(/);
  assert.match(guest, /authorize\('view'/);
  assert.match(guest, /view\('guest-requests\.show'/);
  assert.match(read('resources/views/guest-requests/show.blade.php'), /x-request\.progress/);
  assert.match(read('resources/views/guest-requests/show.blade.php'), /guest-requests\._workspace-actions/);
});

test('executive guest oversight stays identity-free and has no full-detail link', () => {
  const controller = read('app/Http/Controllers/GuestRequestController.php');
  const oversight = read('resources/views/guest-requests/oversight.blade.php');

  assert.match(controller, /isExecutiveAdmin\(\)[\s\S]*?guest-requests\.oversight/);
  assert.match(oversight, /Read-only queue metadata/);
  assert.doesNotMatch(oversight, /requester_name|requester_email|guest-requests\.show|View details/i);
});

test('mixed My Requests keeps owner-only scope and uses overview plus direct detail navigation', () => {
  const view = read('resources/views/member/my-requests.blade.php');
  const controller = read('app/Http/Controllers/Member/MyRequestsController.php');

  assert.match(controller, /MyRequests/);
  assert.match(view, /requests\._overview/);
  assert.match(view, /member\.requests\.show/);
  assert.match(view, /member\.committee-requests\.show/);
  assert.doesNotMatch(view, /requests\._detail-modal/);
});
