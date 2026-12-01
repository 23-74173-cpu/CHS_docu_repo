import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';
const read = path => readFileSync(new URL(`../../${path}`, import.meta.url), 'utf8');

test('archive names agree in document card/list/detail and retain proof', () => {
  for (const file of ['_card', '_list-row', '_detail-modal']) {
    const view = read(`resources/views/documents/${file}.blade.php`);
    assert.match(view, /data-confirm-title="Archive document\?"/);
    assert.doesNotMatch(view, /Delete document\?/);
    assert.match(view, /<x-actor-password/);
    assert.match(view, /name="archive"/);
  }
});

test('sensitive administrative forms opt into named consequence and delta review', () => {
  assert.match(read('resources/views/admin/administrators.blade.php'), /data-confirm-review="scope"/);
  assert.match(read('resources/views/admin/committee-workflow-authorities.blade.php'), /data-confirm-review="authorities"/);
  const member = read('resources/views/admin/member-modal.blade.php');
  assert.match(member, /data-confirm-if-changed="member"/);
  assert.match(member, /data-confirm-original=/);
  assert.match(member, /personal folders and placements/);
  assert.match(member, /data-confirm-risk="high"/);
});

test('routine local/draft/comment/date actions no longer depend on confirmation', () => {
  const folders = read('resources/views/documents/_folder-modals.blade.php');
  const create = folders.slice(folders.indexOf('<form'), folders.indexOf('@csrf'));
  assert.doesNotMatch(create, /\bdata-confirm(?:\s|$)/);
  assert.match(folders, /@unless\(\$personalMode\) data-confirm @endunless/);
  const detail = read('resources/views/documents/_detail-modal.blade.php');
  assert.match(detail, /@if\(\$prefix === 'admin'\) data-confirm-if-changed="restricted" data-confirm-review="restriction" @endif/);
  const actions = read('resources/views/committee-requests/_actions.blade.php');
  for (const title of ['Update due date?', 'Post comment?', 'Save secretariat remarks?']) assert.ok(!actions.includes(`data-confirm-title="${title}"`));
  assert.doesNotMatch(read('public/js/pages/editor-tabs.js'), /requestActivate[\s\S]*?if \(root\.hasAttribute\('data-warn-dirty'\) && hasUnsavedChanges\(\)\)/);
});

test('personal folder copy discloses irreversible placement loss and unavailable restore', () => {
  for (const file of ['resources/views/components/documents/folder-menu.blade.php', 'resources/views/documents/_folder-browser.blade.php']) {
    const view = read(file);
    assert.match(view, /personal document placements/);
    assert.match(view, /organization cannot be restored/);
  }
  assert.match(read('resources/views/documents/_folder-browser.blade.php'), /Personal-folder restoration is not currently available/);
  assert.match(read('public/js/pages/document-filter.js'), /organization cannot be restored/);
  assert.match(read('resources/views/documents/_folder-info-modal.blade.php'), /data-confirm-risk="high"/);
});

test('pending labels and decision targets stay explicit', () => {
  assert.match(read('resources/views/documents/_card.blade.php'), /data-confirm-pending="Archiving…"/);
  assert.match(read('resources/views/documents/_list-row.blade.php'), /data-confirm-pending="Archiving…"/);
  assert.match(read('resources/views/documents/_detail-modal.blade.php'), /data-confirm-pending="Archiving…"/);
  assert.match(read('resources/views/admin/administrators.blade.php'), /data-confirm-pending="Saving scope…"/);
  const actions = read('resources/views/committee-requests/_actions.blade.php');
  assert.equal((actions.match(/data-confirm-review="decision"/g) || []).length, 2);
  const guest = read('resources/views/guest-requests/_workspace-actions.blade.php');
  assert.match(guest, /not approved or delivered by this action/);
  assert.match(guest, /Queuing is not delivery or receipt confirmation/);
  assert.match(guest, /this is not a retry of an uncertain submission/);
  assert.match(read('resources/views/guest-requests/roster.blade.php'), /data-roster-entry/);
  assert.match(read('public/js/pages/member-editor.js'), /Pending removal — save changes to apply/);
});
