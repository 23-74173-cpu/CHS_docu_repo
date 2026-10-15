<?php

namespace Tests\Feature;

use App\Models\CommitteeRequest;
use App\Models\CommitteeWorkflowAuthority;
use App\Models\User;
use App\Models\UserCommitteeAssignment;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class Phase3BConcurrencyTest extends TestCase
{
    use DatabaseMigrations;

    /**
     * DatabaseMigrations rolls back the last batch after each test. The
     * shared test database is migrated as a single batch, so without this
     * the schema would be left empty for every suite running after this
     * class in the same process (RefreshDatabase migrates only once per
     * process and would cascade into missing-table errors).
     *
     * This runs in a subprocess because the test application is already
     * torn down when after-class hooks run: in-process Artisan calls can no
     * longer resolve console commands here.
     */
    public static function tearDownAfterClass(): void
    {
        try {
            $process = new Process(
                [PHP_BINARY, 'artisan', 'migrate', '--force', '--no-interaction'],
                base_path()
            );
            $process->setTimeout(120);
            $process->mustRun();
        } finally {
            parent::tearDownAfterClass();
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
        $this->assertDatabaseCount('committee_request_activities', 1);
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
        $processes = array_map(function (string $code): Process {
            $process = new Process(['php', 'artisan', 'tinker', '--execute', $code], base_path());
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
        return '$app=app(); '.$statement;
    }

    private function submittedRequest(User $submitter): CommitteeRequest
    {
        return CommitteeRequest::create([
            'committee_key' => 'cfim',
            'kind' => CommitteeRequest::KIND_FUNDS,
            'submission_key' => (string) Str::uuid(),
            'created_by' => $submitter->id,
            'subject' => 'Concurrent claim',
            'payload' => ['description' => 'Concurrency test'],
            'status' => CommitteeRequest::STATUS_PENDING,
            'workflow_stage' => CommitteeRequest::STAGE_SUBMITTED,
        ]);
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
}
