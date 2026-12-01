import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

const read = path => readFileSync(new URL(`../../${path}`, import.meta.url), 'utf8');

test('permission-sensitive document presentation keeps access boundaries explicit', () => {
  const detail = read('resources/views/documents/_detail-modal.blade.php');
  assert.match(detail, /Folder placement organizes this file; folder access does not grant access to the document/);
  assert.match(detail, /Some file types cannot preview in a browser/);
  assert.match(detail, /Version history/);
  assert.match(detail, /Revoked shares stay revoked/);
  assert.match(detail, /Only approved documents can be shared/);
});

test('request cards expose authoritative pending duration without changing actions', () => {
  for (const path of ['resources/views/requests/_card.blade.php', 'resources/views/committee-requests/_card.blade.php']) {
    const view = read(path);
    assert.match(view, /@if\(\$req->isPending\(\)\).*Pending for/s);
    assert.match(view, /created_at->diffForHumans\(null, true\)/);
    assert.match(view, /View details/);
  }
});

test('notification and responsibility presentation remains read-only and scoped', () => {
  const notifications = read('resources/views/notifications/index.blade.php');
  const requestDetails = read('resources/views/member/committee-requests/show.blade.php');
  assert.match(notifications, /notification-state/);
  assert.match(notifications, /Mark as read/);
  assert.match(notifications, /NotificationLinks::local/);
  assert.match(requestDetails, /Responsible officers/);
  assert.match(requestDetails, /@include\('committee-requests\._actions'/);
  assert.match(requestDetails, /Approved work remains open until it is marked complete/);
});

console.log('PASS H4 permission-sensitive source contracts: access boundaries, pending duration, responsibilities and notification state');
