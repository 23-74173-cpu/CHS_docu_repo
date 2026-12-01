import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

const source = path => readFileSync(path, 'utf8');

test('legacy Batch D remains armed-only by default; functional acceptance has a separate exact gate', () => {
  const text = source('tests/Feature/BatchDProtectedActionsTest.php');
  const start = text.indexOf('public function createApplication(): Application');
  const end = text.indexOf('\n    protected function setUp', start);
  const gate = text.slice(start, end);
  assert.ok(start >= 0 && end > start);
  assert.match(gate, /return \\Qa3316BatchDArming::application\(\);/);
  assert.match(gate, /UIM_QA_BATCHD_FUNCTIONAL/);
  assert.match(gate, /assertFunctionalAcceptanceRunner/);
  assert.match(gate, /parent::createApplication\(\)/);
  assert.match(text, /UIM_QA_BATCHD_FUNCTIONAL/);
  assert.match(text, /test_uim_qa3316_phpunit/);
  assert.match(text, /DatabaseTruncation/);
  for (const required of ['UIM_QA_ROLE', 'UIM_QA_ALLOW_MIGRATIONS', 'UIM_QA_ALLOW_TESTS',
    'UIM_QA_LOCK_FD', 'UIM_QA_INSTANCE_LOCK_FD', 'UIM_QA_SERVER_UUID', 'MAIL_MAILER',
    'UIM_EMAIL_NOTIFICATIONS_ENABLED']) {
    assert.ok(text.includes(required), `functional mode must require ${required}`);
  }
  assert.match(text, /\$auditNonReset !== false && \$auditNonReset !== ''/,
    'allow an unset or empty non-reset mode exactly as the locked QA preflight does');
  assert.doesNotMatch(text, /use (RefreshDatabase|DatabaseTransactions|DatabaseMigrations);/);
  assert.match(source('scripts/qa/qa3316-batch-d-arming.php'), /public static function application\(\): Application\s*\{\s*self::require\(self::ARMED\);/);
  assert.match(text, /protected function runningUnitTests\(\): bool\s*\{\s*return false;/);
});

test('the standard PHPUnit runner issues functional mode only after locks and preflight for the exact file', () => {
  const runner = source('scripts/qa/test-phpunit.sh');
  assert.match(runner, /UIM_QA_BATCHD_FUNCTIONAL.*issued only by the locked exact-file selection/);
  assert.match(runner, /tests\/Feature\/BatchDProtectedActionsTest\.php/);
  assert.match(runner, /UIM_QA_ALLOW_MIGRATIONS/);
  assert.match(runner, /UIM_QA_ALLOW_TESTS/);
  assert.ok(runner.indexOf('flock --exclusive --nonblock') < runner.indexOf('UIM_QA_BATCHD_FUNCTIONAL=1'));
  assert.ok(runner.indexOf('scripts/qa/preflight.sh') < runner.indexOf('UIM_QA_BATCHD_FUNCTIONAL=1'));
  assert.ok(runner.indexOf('php artisan migrate:fresh') < runner.indexOf('UIM_QA_BATCHD_FUNCTIONAL=1'));
  assert.match(runner, /phpunit --no-configuration --bootstrap vendor\/autoload\.php "\$@"/);
  assert.match(runner, /export SESSION_DRIVER=array CACHE_STORE=array/);
  assert.match(runner, /UIM_QA_BATCHD_FUNCTIONAL:-.*fail/);
});

test('runner context diagnostics use the exact offline test after preflight and skip migrations', () => {
  const runner = source('scripts/qa/test-phpunit.sh');
  assert.match(runner, /tests\/Unit\/BatchDFunctionalAcceptanceContextTest\.php/);
  assert.match(runner, /UIM_QA_BATCHD_CONTEXT_DIAGNOSTIC.*BatchDFunctionalAcceptanceContextTest\.php/);
  const contextOnly = runner.slice(runner.indexOf('tests/Unit/BatchDFunctionalAcceptanceContextTest.php'), runner.indexOf('UIM_QA_UAT_STORAGE_PATH'));
  assert.match(contextOnly, /scripts\/qa\/preflight\.sh/);
  assert.match(contextOnly, /vendor\/bin\/phpunit/);
  assert.doesNotMatch(contextOnly, /migrate:fresh|artisan/);
});

test('prepared guest matrix has one dataset row for each of the 22 existing protected routes', () => {
  const text = source('tests/Feature/BatchDProtectedActionsTest.php');
  const dataset = text.split('public static function protectedRoutes(): array')[1].split('\n}\n')[0];
  const rows = [...dataset.matchAll(/=> \['(POST|PUT|DELETE)', '([^']+)'\]/g)].map(match => `${match[1]} ${match[2]}`);
  assert.equal(rows.length, 22);
  assert.equal(new Set(rows).size, 22);
  assert.ok(!rows.includes('POST /admin/members'));
  assert.ok(!rows.includes('POST /admin/documents/999999/shares'));
  assert.doesNotMatch(dataset, /images|publish|content/);
});

test('prepared assertions preserve append-only evidence and contain no execution or infrastructure setup', () => {
  const text = source('tests/Feature/BatchDProtectedActionsTest.php');
  assert.match(text, /where\('actor_key', \$this->actorKey\)/);
  assert.match(text, /assertStatus\(419\)/);
  assert.match(text, /assertStatus\(503\)/);
  assert.match(text, /assertSessionMissing\('_old_input.actor_password'\)/);
  assert.match(text, /causation_event_uuid/);
  assert.doesNotMatch(text, /migrate:|Schema::|DB::statement|truncate\(|->forceDelete\(|proc_open|shell_exec|docker|uat\.php/);
});

test('prepared grant, archive, share and shared-failure coverage remains present', () => {
  const text = source('tests/Feature/BatchDProtectedActionsTest.php');
  for (const name of [
    'test_council_shared_grant_create_modify_no_op_and_revoke_obey_persisted_deltas',
    'test_document_archive_retains_private_bytes_versions_and_history',
    'test_existing_document_share_expiry_and_revocation_require_proof_without_changing_binary',
    'test_existing_direct_share_revocation_is_bound_to_the_document_and_requires_proof',
    'test_request_grant_management_is_bound_to_its_request_and_requires_proof',
    'test_request_grant_extend_refuses_missing_approved_binary_without_mutation',
    'test_guest_delivery_grant_revocation_is_bound_to_its_request_and_requires_eligible_authority',
    'test_actor_failure_history_is_shared_across_protected_routes_and_survives_rollbacks',
  ]) {
    assert.match(text, new RegExp(`public function ${name}\\(`));
  }
  assert.match(text, /public static function archiveFamilies\(\)/);
  assert.match(text, /FolderProvisioner::ensureSharedRoot\(\$actor\)/);
});

test('prepared authority, scope, isolation and concurrency-boundary coverage remains present', () => {
  const text = source('tests/Feature/BatchDProtectedActionsTest.php');
  for (const name of [
    'test_administrator_scope_enforces_last_adviser_and_position_uniqueness_before_proof',
    'test_workflow_authority_eligibility_and_persisted_delta_require_fresh_proof',
    'test_cross_committee_member_cannot_observe_or_mutate_other_committee_resources',
    'test_nested_owning_transaction_is_refused_before_any_scope_mutation',
    'test_workflow_authority_change_rolls_back_when_the_audit_sink_is_unavailable',
  ]) {
    assert.match(text, new RegExp(`public function ${name}\\(`));
  }
  assert.match(text, /assertSessionHasErrors\(\['reviewer_ids\.0', 'approver_ids\.0'\]\)/);
  assert.match(text, /CommitteeWorkflowAuthority::STAGE_REVIEW/);
  assert.match(text, /assertNotFound\(\)/);
  assert.match(text, /DB::beginTransaction\(\)/);
  assert.match(text, /Synthetic audit sink outage/);
});
