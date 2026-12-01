import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync, existsSync } from 'node:fs';

const read = path => readFileSync(new URL(`../../${path}`, import.meta.url), 'utf8');

test('protected resource mutations lock and authorize before proof and effects', () => {
  assert.ok(existsSync('app/Services/ProtectedAction.php'), 'Protected-action coordinator is missing');
  const source = read('app/Services/ProtectedAction.php');
  assert.ok(source.indexOf("authorize($ability") < source.indexOf('->verify($request)'));
  assert.ok(source.indexOf('->verify($request)') < source.indexOf('$mutation($actor, $locked)'));
  assert.ok(source.indexOf('$mutation($actor, $locked)') < source.indexOf('appendRequiredSuccess'));
  assert.match(source, /active_session_id/);
  assert.match(source, /lockForUpdate/);
  assert.match(source, /transaction\(/);
});

test('secret field is excluded from trimming and error flashing', () => {
  const source = read('bootstrap/app.php');
  assert.match(source, /trimStrings\(except: \[[^\]]*'actor_password'/);
  assert.match(source, /dontFlash\(\['actor_password', 'current_password', 'password', 'password_confirmation', 'token'\]\)/);
});

test('a rejected actor proof is announced and linked to its own field', () => {
  const source = read('resources/views/components/actor-password.blade.php');
  assert.match(source, /@if\(\$errors->has\('actor_password'\)\) aria-invalid="true" aria-describedby="\{\{ \$passwordHelpId \}\} \{\{ \$passwordId \}\}-error"/);
  assert.match(source, /@error\('actor_password'\)<p class="muted" id="\{\{ \$passwordId \}\}-error" role="alert">/);
  assert.doesNotMatch(source, /value=/);
});

test('folder delete and archive enter the protected coordinator after existing lookup', () => {
  const source = read('app/Http/Controllers/FolderController.php');
  assert.match(source, /SecurityAuditAction::FolderArchived/);
  assert.match(source, /SecurityAuditAction::FolderDeleted/);
  assert.match(source, /ProtectedAction::class/);
});

test('both document archive handlers opt in without introducing permanent deletion', () => {
  for (const role of ['Admin', 'Member']) {
    const source = read(`app/Http/Controllers/${role}/DocumentController.php`);
    assert.match(source, /SecurityAuditAction::DocumentArchived/);
    assert.match(source, /ProtectedAction::class/);
    assert.doesNotMatch(source, /->forceDelete\(/);
  }
});

test('member saves compare locked persisted assignments and audit within their transaction', () => {
  assert.ok(existsSync('app/Services/MemberAccountChanges.php'), 'Member command service is missing');
  const source = read('app/Services/MemberAccountChanges.php');
  assert.ok(source.includes('MemberAssignmentDelta::compare'));
  assert.ok(source.includes('lockForUpdate'));
  assert.ok(source.includes('appendRequiredSuccess'));
  assert.ok(source.indexOf('->verify($request)') < source.indexOf('$member->save()'));
  assert.ok(source.includes('SecurityAuditAction::MembershipChanged'));
});

test('remove-all and pending removals survive validation without trusting client flags', () => {
  const modal = read('resources/views/admin/member-modal.blade.php');
  assert.ok(modal.includes('name="assignments_present"'));
  assert.ok(modal.includes("old('assignments', [])"));
  assert.ok(modal.includes("'removed' =>"));
  assert.ok(modal.includes('data-member-editor'));
  assert.ok(read('public/js/pages/member-editor.js').includes('nextAssignmentIndex++'));
  const row = read('resources/views/admin/_assignment-row.blade.php');
  assert.ok(row.includes('data-assignment-removed='));
  assert.ok(row.includes('Undo removal'));
});

test('admin document revocations and expiry deltas share the guarded service', () => {
  const controller = read('app/Http/Controllers/Admin/DocumentController.php');
  assert.ok(controller.includes('ProtectedDocumentShares::class'));
  assert.ok(existsSync('app/Services/ProtectedDocumentShares.php'));
  const service = read('app/Services/ProtectedDocumentShares.php');
  assert.ok(service.includes('SecurityAuditAction::DocumentGrantRevoked'));
  assert.ok(service.includes('SecurityAuditAction::DocumentGrantChanged'));
  assert.ok(service.includes('lockForUpdate'));
});

test('request-issued shares and explicit guest revocation cannot use the old unguarded path', () => {
  assert.ok(read('app/Http/Controllers/Member/RequestController.php').includes('->manageRequest($request'));
  const guest = read('app/Http/Controllers/GuestRequestController.php');
  assert.ok(guest.includes('SecurityAuditAction::GuestDeliveryRevoked'));
  assert.ok(guest.includes('ProtectedAction::class'));
});
