import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync, existsSync } from 'node:fs';
const source = file => readFileSync(file, 'utf8');

test('remaining commands use locked actor, session, policy and required ledger scope', () => {
  assert.ok(existsSync('app/Services/ProtectedCommand.php'));
  const command = source('app/Services/ProtectedCommand.php');
  assert.ok(command.includes('lockForUpdate'));
  assert.ok(command.includes('active_session_id'));
  assert.ok(command.includes('afterCommit'));
  const scope = source('app/Services/ProtectedCommandScope.php');
  assert.ok(scope.includes('appendRequiredSuccess'));
  assert.ok(scope.includes('->verify('));
});

test('account deletion and scopes delegate to owning protected service, not pre-transaction effects', () => {
  assert.ok(source('app/Http/Controllers/Admin/MemberAccountController.php').includes('ProtectedAdministration::class'));
  assert.ok(source('app/Http/Controllers/Admin/AdministratorController.php').includes('ProtectedAdministration::class'));
});

test('roster and new folder grants have persisted conditional guards', () => {
  assert.ok(source('app/Http/Controllers/CouncilRosterController.php').includes('ProtectedAccessChanges::class'));
  assert.ok(source('app/Http/Controllers/FolderController.php').includes('ProtectedAccessChanges::class'));
});

test('authority configuration protects actual changes and retains eligibility validation', () => {
  assert.ok(source('app/Http/Controllers/Admin/CommitteeWorkflowAuthorityController.php').includes('ProtectedAccessChanges::class'));
  const service = source('app/Services/ProtectedAccessChanges.php');
  assert.ok(service.includes('CommitteeWorkflowAuthorities::configure'));
  assert.ok(service.includes('lockForUpdate'));
});

test('self changes preserve current_password and route through protected profile service', () => {
  assert.ok(source('app/Http/Controllers/Member/ProfileController.php').includes('ProtectedProfileChanges::class'));
  const service = source('app/Services/ProtectedProfileChanges.php');
  assert.ok(service.includes("'current_password'"));
  assert.ok(service.includes('CredentialPasswordChanged'));
});

test('mixed photos are staged before pointer save and cleaned only outside transaction', () => {
  const sourceText = source('app/Services/MemberAccountChanges.php');
  assert.ok(!sourceText.includes('Profile-media changes are unavailable'));
  assert.ok(sourceText.includes('ProfilePhotoChange'));
  assert.ok(sourceText.indexOf('->stage(') < sourceText.indexOf('$member->save()'));
  assert.ok(sourceText.includes('->commit()'));
  assert.ok(sourceText.includes('->rollback()'));
});

test('policy-denial audit is route-allowlisted and never discloses target keys', () => {
  assert.ok(existsSync('app/Http/Middleware/AuditProtectedDenials.php'));
  const denial = source('app/Http/Middleware/AuditProtectedDenials.php');
  assert.ok(denial.includes('policy_denied'));
  assert.ok(denial.includes('appendObservation'));
  assert.ok(denial.includes('null'));
  assert.ok(!denial.includes('route()->parameters'));
});

test('native password inputs cover new forms without opting CMS into protection', () => {
  for (const file of ['resources/views/admin/administrators.blade.php', 'resources/views/admin/committee-workflow-authorities.blade.php', 'resources/views/guest-requests/roster.blade.php', 'resources/views/member/profile.blade.php']) {
    assert.ok(source(file).includes('<x-actor-password :required="false" />'), file);
  }
  const picker = source('resources/views/components/image-picker.blade.php');
  assert.ok(picker.includes("'actorVerification' => false"));
  assert.equal((picker.match(/@if\(\$actorVerification\)<x-actor-password/g) || []).length, 4);
  assert.ok(source('resources/views/member/profile.blade.php').includes(':actor-verification="true"'));
  assert.ok(source('resources/views/admin/member-modal.blade.php').includes('do not repeat a committed save'));
});
