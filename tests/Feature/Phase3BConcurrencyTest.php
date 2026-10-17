<?php

namespace Tests\Feature;

use App\Models\CommitteeRequest;
use App\Models\CommitteeWorkflowAuthority;
use App\Models\User;
use App\Models\UserCommitteeAssignment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class Phase3BConcurrencyTest extends TestCase
{
    /**
     * This class deliberately commits rows so that concurrently spawned
     * artisan processes can contend for real MySQL row locks, so it cannot
     * use RefreshDatabase (transactional) or DatabaseMigrations (whose
     * rollback calls intentionally non-reversible fulfillment down()
     * methods). Instead it records every fixture it creates and deletes
     * only those rows here, so it is safe to run inside the transaction-only
     * existing-schema suite without leaking rows into later classes.
     *
     * @var array<int, int>
     */
    private array $createdUserIds = [];

    /** @var array<int, int> */
    private array $createdRequestIds = [];

    protected function tearDown(): void
    {
        try {
            $this->purgeFixtures();
        } finally {
            parent::tearDown();
        }
    }

    public function test_simultaneous_reviewer_claims_allow_only_one_winner_on_mysql(): void
    {
        $this->requireMySql();
        $submitter = $this->member('concurrent-submit@example.test', 'Member');
        $firstReviewer = $this->member('concurrent-reviewer-one@example.test', 'Project Head');
        $secondReviewer = $this->member('concurrent-reviewer-two@example.test', 'Project Head');
        $this->authority('cfim', CommitteeWorkflowAuthority::STAGE_REVIEW, $firstReviewer);
        $this->authority('cfim', CommitteeWorkflowAuthority::STAGE_REVIEW, $secondReviewer);
        $request = $this->submittedRequest($submitter);

        $results = $this->runConcurrentClaims($request, $firstReviewer, $secondReviewer);

        $this->assertCount(1, array_filter($results, fn (array $result): bool => $result['exitCode'] === 0));
        $this->assertSame(CommitteeRequest::STAGE_REVIEW, $request->refresh()->workflow_stage);
        $this->assertContains((int) $request->assigned_to, [$firstReviewer->id, $secondReviewer->id]);
        // Scoped to this request: the committed shared schema may legitimately
        // hold activities from other concurrently committed fixtures.
        $this->assertSame(1, DB::table('committee_request_activities')
            ->where('committee_request_id', $request->id)
            ->count(), 'Exactly one reviewer claim activity should be recorded.');
    }

    public function test_simultaneous_final_decisions_allow_only_one_winner_on_mysql(): void
    {
        $this->requireMySql();
        $submitter = $this->member('concurrent-decision-submit@example.test', 'Member');
        $approver = $this->member('concurrent-decision-approver@example.test', 'Facilitating Officer');
        $request = CommitteeRequest::create([
            'committee_key' => 'cfim',
            'kind' => CommitteeRequest::KIND_FUNDS,
            'submission_key' => (string) Str::uuid(),
            'created_by' => $submitter->id,
            'subject' => 'Concurrent final decision',
            'payload' => ['description' => 'Concurrency test'],
            'status' => CommitteeRequest::STATUS_PENDING,
            'workflow_stage' => CommitteeRequest::STAGE_APPROVAL,
            'approval_assignee_id' => $approver->id,
            'approval_assignment_id' => $approver->committeeAssignments()->where('committee_key', 'cfim')->value('id'),
            'approval_position_snapshot' => 'Facilitating Officer',
        ]);
        $this->createdRequestIds[] = (int) $request->id;
        $this->authority('cfim', CommitteeWorkflowAuthority::STAGE_APPROVAL, $approver);

        $results = $this->runConcurrentDecisions($request, $approver);

        $this->assertCount(1, array_filter($results, fn (array $result): bool => $result['exitCode'] === 0));
        $this->assertSame(CommitteeRequest::STATUS_APPROVED, $request->refresh()->status);
        $this->assertNull($request->workflow_stage);
    }

    /** @return array<int, array{exitCode: int, output: string}> */
    private function runConcurrentClaims(CommitteeRequest $request, User $first, User $second): array
    {
        return $this->runConcurrentProcesses([
            $this->tinkerCode("App\\Services\\CommitteeRequests::claimReview(App\\Models\\CommitteeRequest::findOrFail({$request->id}), App\\Models\\User::findOrFail({$first->id}));"),
            $this->tinkerCode("App\\Services\\CommitteeRequests::claimReview(App\\Models\\CommitteeRequest::findOrFail({$request->id}), App\\Models\\User::findOrFail({$second->id}));"),
        ]);
    }

    /** @return array<int, array{exitCode: int, output: string}> */
    private function runConcurrentDecisions(CommitteeRequest $request, User $approver): array
    {
        return $this->runConcurrentProcesses([
            $this->tinkerCode("App\\Services\\CommitteeRequests::recordFinalDecision(App\\Models\\CommitteeRequest::findOrFail({$request->id}), App\\Models\\User::findOrFail({$approver->id}), 'approved');"),
            $this->tinkerCode("App\\Services\\CommitteeRequests::recordFinalDecision(App\\Models\\CommitteeRequest::findOrFail({$request->id}), App\\Models\\User::findOrFail({$approver->id}), 'approved');"),
        ]);
    }

    /** @param array<int, string> $codes @return array<int, array{exitCode: int, output: string}> */
    private function runConcurrentProcesses(array $codes): array
    {
        // Pin the children to the same database the parent connected to and
        // never let an inherited DB_DATABASE (chs_uim / chs_uim_test) leak in
        // when this class runs under a disposable schema.
        $environment = [
            'APP_ENV' => 'testing',
            'DB_DATABASE' => DB::connection()->getDatabaseName(),
        ];

        $processes = array_map(function (string $code) use ($environment): Process {
            $process = new Process(['php', 'artisan', 'tinker', '--execute', $code], base_path(), $environment);
            $process->setTimeout(30);
            $process->start();

            return $process;
        }, $codes);

        return array_map(function (Process $process): array {
            $process->wait();

            return ['exitCode' => $process->getExitCode() ?? 1, 'output' => $process->getOutput().$process->getErrorOutput()];
        }, $processes);
    }

    private function tinkerCode(string $statement): string
    {
        // In-process guard: a child must never open a protected schema.
        $guard = '$db=app("db")->connection()->getDatabaseName();'
            .' if(!preg_match("#^(?:chs_uim_test|test_uim_[a-z0-9_]+)$#",$db)){fwrite(STDERR,"refusing database ".$db);exit(3);} ';

        return $guard.'$app=app(); '.$statement;
    }

    private function submittedRequest(User $submitter): CommitteeRequest
    {
        $request = CommitteeRequest::create([
            'committee_key' => 'cfim',
            'kind' => CommitteeRequest::KIND_FUNDS,
            'submission_key' => (string) Str::uuid(),
            'created_by' => $submitter->id,
            'subject' => 'Concurrent claim',
            'payload' => ['description' => 'Concurrency test'],
            'status' => CommitteeRequest::STATUS_PENDING,
            'workflow_stage' => CommitteeRequest::STAGE_SUBMITTED,
        ]);
        $this->createdRequestIds[] = (int) $request->id;

        return $request;
    }

    private function authority(string $committee, string $stage, User $user): void
    {
        CommitteeWorkflowAuthority::create([
            'committee_key' => $committee,
            'stage' => $stage,
            'user_id' => $user->id,
            'active' => true,
        ]);
    }

    private function member(string $email, string $position): User
    {
        $user = User::factory()->create([
            'email' => $email,
            'role' => User::ROLE_MEMBER,
            'committee_key' => 'cfim',
            'position' => $position,
        ]);
        $this->createdUserIds[] = (int) $user->id;
        UserCommitteeAssignment::create([
            'user_id' => $user->id,
            'committee_key' => 'cfim',
            'position' => $position,
            'active' => true,
        ]);

        return $user;
    }

    private function requireMySql(): void
    {
        if (DB::connection()->getDriverName() !== 'mysql') {
            $this->markTestSkipped('Phase 3B process contention tests require MySQL row-lock semantics.');
        }
    }

    /**
     * Remove every row this class committed, in foreign-key-safe order. Uses
     * a fixed email suffix as a backstop so an abandoned run cannot poison
     * later classes with orphaned fixtures.
     */
    private function purgeFixtures(): void
    {
        $userIds = $this->createdUserIds;
        if (Schema::hasTable('users')) {
            $userIds = array_merge($userIds, DB::table('users')
                ->where('email', 'like', 'concurrent-%@example.test')
                ->pluck('id')
                ->map(fn ($id): int => (int) $id)
                ->all());
        }
        $userIds = array_values(array_unique(array_filter($userIds)));

        $requestIds = $this->createdRequestIds;
        if ($userIds !== []) {
            $requestIds = array_merge($requestIds, DB::table('committee_requests')
                ->whereIn('created_by', $userIds)
                ->pluck('id')
                ->map(fn ($id): int => (int) $id)
                ->all());
        }
        $requestIds = array_values(array_unique(array_filter($requestIds)));

        if ($requestIds !== []) {
            DB::table('committee_request_activities')->whereIn('committee_request_id', $requestIds)->delete();
            if (Schema::hasTable('committee_import_receipts')) {
                DB::table('committee_import_receipts')->whereIn('committee_request_id', $requestIds)->delete();
            }
            DB::table('committee_requests')->whereIn('id', $requestIds)->delete();
        }

        if ($userIds !== []) {
            DB::table('notifications')->whereIn('notifiable_id', $userIds)->delete();
            DB::table('committee_request_activities')->whereIn('user_id', $userIds)->delete();
            DB::table('committee_workflow_authority_events')
                ->where(fn ($query) => $query->whereIn('actor_id', $userIds)->orWhereIn('target_user_id', $userIds))
                ->delete();
            DB::table('committee_workflow_authorities')->whereIn('user_id', $userIds)->delete();
            DB::table('user_committee_assignments')->whereIn('user_id', $userIds)->delete();
            DB::table('users')->whereIn('id', $userIds)->delete();
        }
    }
}
