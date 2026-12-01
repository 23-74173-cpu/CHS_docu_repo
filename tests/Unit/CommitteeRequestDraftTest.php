<?php

namespace Tests\Unit;

use App\Models\CommitteeRequest;
use App\Models\User;
use App\Policies\CommitteeRequestPolicy;
use App\Services\CommitteeRequests;
use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use Illuminate\Support\Facades\Facade;
use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\Translator;
use Illuminate\Validation\Factory;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/** Pure models/validation only: vendor autoload, no Application, dotenv, DB or storage. */
final class CommitteeRequestDraftTest extends TestCase
{
    private Container $previousContainer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->previousContainer = Container::getInstance();
        $container = new Container;
        Container::setInstance($container);
        $container->instance('config', new Repository(['committees' => ['allow_demo' => false, 'operational' => [
            'cfim' => ['abbr' => 'CFIM', 'name' => 'Synthetic funds', 'kind' => 'funds'],
            'chear' => ['abbr' => 'CHEAR', 'name' => 'Synthetic assistance', 'kind' => 'assistance'],
            'cads' => ['abbr' => 'CADS', 'name' => 'Synthetic tracking', 'kind' => 'tracking'],
        ]]]));
        $container->instance('validator', new Factory(new Translator(new ArrayLoader, 'en'), $container));
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($container);
    }

    protected function tearDown(): void
    {
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication(null);
        Container::setInstance($this->previousContainer);
        parent::tearDown();
    }

    private function draft(array $attributes = []): CommitteeRequest
    {
        $request = new CommitteeRequest;
        $request->setDateFormat('Y-m-d H:i:s');
        $request->setRawAttributes($attributes + [
            'id' => 12, 'created_by' => 7, 'source' => 'internal', 'committee_key' => 'cfim', 'kind' => 'funds',
            'status' => 'pending', 'workflow_stage' => 'draft', 'subject' => 'Fund request',
            'updated_at' => '2026-11-23 12:00:00',
            'payload' => json_encode(['org' => 'Original', 'request_type' => 'Fund request', 'description' => 'Original purpose', 'amount' => null, 'attachment' => ['path' => 'synthetic-only.pdf'], 'consent' => ['recorded' => true], 'requesting_officer' => 'Original requester']),
        ], true);

        return $request;
    }

    private function input(CommitteeRequest $draft): array
    {
        return ['draft_revision' => CommitteeRequests::draftRevision($draft), 'kind' => 'funds', 'org' => 'Changed', 'request_type' => 'Fund request', 'description' => 'Updated purpose', 'amount' => null];
    }

    public function test_only_creator_can_edit_internal_unprogressed_draft_without_admin_bypass(): void
    {
        $policy = new CommitteeRequestPolicy;
        $actor = new User;
        $actor->setRawAttributes(['id' => 7, 'role' => 'member']);
        $this->assertTrue($policy->editDraft($actor, $this->draft()));
        foreach ([['created_by' => 8], ['source' => 'imported'], ['workflow_stage' => 'submitted'], ['workflow_stage' => 'review'], ['workflow_stage' => 'committee_review'], ['workflow_stage' => 'approval'], ['status' => 'approved'], ['status' => 'declined'], ['status' => 'cancelled'], ['completed_at' => '2026-11-23 12:00:00'], ['reviewed_by' => 8], ['assigned_to' => 8], ['decided_by' => 8], ['committee_key' => 'unknown'], ['kind' => 'tracking']] as $attributes) {
            $this->assertFalse($policy->editDraft($actor, $this->draft($attributes)), json_encode($attributes));
        }
        $actor->role = 'admin';
        $this->assertTrue($policy->editDraft($actor, $this->draft()));
        $this->assertFalse($policy->editDraft($actor, $this->draft(['created_by' => 8])));
    }

    public function test_edit_changes_only_original_fields_and_preserves_attachment_consent_and_requester(): void
    {
        $draft = $this->draft();
        $changes = CommitteeRequests::draftChanges($draft, $this->input($draft));
        $this->assertSame('Changed', $changes['payload']['org']);
        foreach (['attachment', 'consent', 'requesting_officer'] as $key) {
            $this->assertSame($draft->payload[$key], $changes['payload'][$key]);
        }
        $this->assertSame(['org', 'description'], $changes['changed_fields']);
        $this->assertSame(['subject', 'payload', 'changed_fields'], array_keys($changes));
        $this->assertSame('pending', $draft->status);
        $this->assertSame('draft', $draft->workflow_stage);
    }

    public function test_no_op_has_no_changed_fields(): void
    {
        $draft = $this->draft();
        $input = array_replace($this->input($draft), ['org' => 'Original', 'description' => 'Original purpose']);
        $this->assertSame([], CommitteeRequests::draftChanges($draft, $input)['changed_fields']);
    }

    public function test_revision_detects_content_change_even_with_the_same_timestamp(): void
    {
        $first = $this->draft();
        $second = $this->draft(['subject' => 'Changed title']);
        $this->assertNotSame(CommitteeRequests::draftRevision($first), CommitteeRequests::draftRevision($second));
        $this->expectException(ConflictHttpException::class);
        CommitteeRequests::draftChanges($second, $this->input($first));
    }

    public function test_stale_workflow_state_is_refused_before_changes(): void
    {
        $draft = $this->draft();
        $this->expectException(ConflictHttpException::class);
        CommitteeRequests::draftChanges($this->draft(['workflow_stage' => 'approval']), $this->input($draft));
    }

    public function test_validation_rejects_type_changes_protected_payload_and_invalid_funds(): void
    {
        $draft = $this->draft();
        foreach ([['org' => ''], ['description' => ''], ['amount' => -1], ['amount' => 1000000000], ['kind' => 'tracking'], ['committee_key' => 'cads'], ['payload' => ['attachment' => []]], ['attachment' => 'replacement'], ['consent' => false], ['status' => 'approved'], ['request_type' => 'Other']] as $invalid) {
            try {
                CommitteeRequests::draftChanges($draft, array_replace($this->input($draft), $invalid));
                $this->fail('Accepted invalid fields: '.json_encode($invalid));
            } catch (ValidationException $exception) {
                $this->assertNotEmpty($exception->errors());
            }
        }
    }

    public function test_assistance_and_tracking_keep_their_own_requirements(): void
    {
        foreach ([
            ['committee_key' => 'chear', 'kind' => 'assistance', 'fields' => ['org' => 'Council', 'assistance_type' => 'Setup', 'event_date' => '25 November', 'details' => 'Venue assistance']],
            ['committee_key' => 'cads', 'kind' => 'tracking', 'fields' => ['document_type' => 'Minutes', 'document_link' => 'https://example.test/document', 'project_title' => 'Meeting', 'position_category' => 'Officer', 'specified_position' => 'Secretary', 'finalization_status' => 'Draft']],
        ] as $case) {
            $draft = $this->draft(['committee_key' => $case['committee_key'], 'kind' => $case['kind']]);
            $input = $case['fields'] + ['kind' => $case['kind'], 'draft_revision' => CommitteeRequests::draftRevision($draft)];
            $this->assertNotEmpty(CommitteeRequests::draftChanges($draft, $input)['changed_fields']);
            foreach (array_keys($case['fields']) as $field) {
                try {
                    CommitteeRequests::draftChanges($draft, array_replace($input, [$field => '']));
                    $this->fail('Accepted missing '.$field);
                } catch (ValidationException $exception) {
                    $this->assertArrayHasKey($field, $exception->errors());
                }
            }
        }
    }

    public function test_withdrawal_keeps_existing_owner_pending_rule_and_force_delete_stays_denied(): void
    {
        $policy = new CommitteeRequestPolicy;
        $owner = new User;
        $owner->setRawAttributes(['id' => 7, 'role' => 'member']);
        foreach (['draft', 'submitted', 'committee_review', 'review', 'approval'] as $stage) {
            $this->assertTrue($policy->cancel($owner, $this->draft(['workflow_stage' => $stage])));
        }
        foreach (['approved', 'declined', 'cancelled'] as $status) {
            $this->assertFalse($policy->cancel($owner, $this->draft(['status' => $status])));
        }
        $this->assertFalse($policy->cancel($owner, $this->draft(['created_by' => 8])));
        $this->assertFalse($policy->forceDelete($owner, $this->draft()));
        $this->assertFalse($policy->restore($owner, $this->draft()));
    }
}
