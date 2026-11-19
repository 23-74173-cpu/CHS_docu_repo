import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

const source = path => readFileSync(path, 'utf8');

test('armed Batch D class boots only through the reviewed 3316 arming path, without an environment bypass', () => {
  const text = source('tests/Feature/BatchDProtectedActionsTest.php');
  const gate = text.match(/public function createApplication\(\): Application\s*\{([^}]+)\}/)?.[1];
  assert.ok(gate);
  assert.match(gate, /return \\Qa3316BatchDArming::application\(\);/);
  assert.doesNotMatch(gate, /parent::|getenv|env\(|LocalQa|local-qa/);
  assert.match(source('scripts/qa/qa3316-batch-d-arming.php'), /public static function application\(\): Application\s*\{\s*self::require\(self::ARMED\);/);
  assert.doesNotMatch(text, /use (RefreshDatabase|DatabaseTransactions|DatabaseMigrations);/);
  assert.match(text, /protected function runningUnitTests\(\): bool\s*\{\s*return false;/);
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
