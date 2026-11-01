<?php

namespace Tests\Feature;

use App\Enums\DocumentStatus;
use App\Exceptions\DocumentTransitionException;
use App\Models\CommitteeRequest;
use App\Models\CommitteeRequestActivity;
use App\Models\CommitteeWorkflowAuthority;
use App\Models\Document;
use App\Models\DocumentActivity;
use App\Models\DocumentStatusHistory;
use App\Models\DocumentVersion;
use App\Models\User;
use App\Models\UserCommitteeAssignment;
use App\Services\DocumentVersions;
use App\Services\DocumentWorkflow;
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

    /** @var array<int, int> */
    private array $createdDocumentIds = [];

    /** @var array<int, string> */
    private array $raceDirectories = [];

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
        $this->assertSame(1, CommitteeRequestActivity::query()
            ->where('committee_request_id', $request->id)
            ->where('action', CommitteeRequestActivity::ACTION_STATUS_CHANGED)
            ->count());
    }

    public function test_simultaneous_document_approvals_allow_one_transition_and_one_rejection(): void
    {
        $this->requireMySql();
        [$document, $firstApprover, $secondApprover] = $this->pendingApprovalDocument();

        $results = $this->runSynchronizedDocumentTransitions($document, [
            ['actor' => $firstApprover, 'target' => DocumentStatus::Approved],
            ['actor' => $secondApprover, 'target' => DocumentStatus::Approved],
        ]);

        $this->assertCount(1, array_filter($results, fn (array $result): bool => $result['result'] === 'success'));
        $this->assertCount(1, array_filter($results, fn (array $result): bool => $result['result'] === 'rejected'));
        $this->assertSame(DocumentStatus::Approved->value, $document->fresh()->status);
        $this->assertSame(1, DocumentStatusHistory::query()->where('document_id', $document->id)->count());
        $this->assertSame(1, DocumentActivity::query()
            ->where('document_id', $document->id)
            ->where('action', DocumentActivity::APPROVED)
            ->count());
        $this->assertSame(1, DocumentVersion::query()
            ->where('document_id', $document->id)
            ->whereNotNull('approved_at')
            ->count());

        fwrite(STDOUT, 'PHASE7_DOCUMENT_RACE '.json_encode([
            'kind' => 'simultaneous_duplicate_approval',
            'results' => $results,
            'final_status' => $document->fresh()->status,
            'history_rows' => 1,
            'approved_audit_rows' => 1,
        ], JSON_THROW_ON_ERROR).PHP_EOL);
    }

    public function test_stale_competing_document_decisions_persist_only_the_winning_transition(): void
    {
        $this->requireMySql();
        [$document, $firstApprover, $secondApprover] = $this->pendingApprovalDocument();

        $results = $this->runSynchronizedDocumentTransitions($document, [
            ['actor' => $firstApprover, 'target' => DocumentStatus::Approved],
            ['actor' => $secondApprover, 'target' => DocumentStatus::Rejected, 'feedback' => 'Synthetic race rejection'],
        ]);

        $this->assertCount(1, array_filter($results, fn (array $result): bool => $result['result'] === 'success'));
        $this->assertCount(1, array_filter($results, fn (array $result): bool => $result['result'] === 'rejected'));
        $finalStatus = $document->fresh()->status;
        $this->assertContains($finalStatus, [DocumentStatus::Approved->value, DocumentStatus::Rejected->value]);
        $this->assertSame(1, DocumentStatusHistory::query()->where('document_id', $document->id)->count());
        $this->assertSame(1, DocumentActivity::query()
            ->where('document_id', $document->id)
            ->whereIn('action', [DocumentActivity::APPROVED, DocumentActivity::REJECTED])
            ->count());

        fwrite(STDOUT, 'PHASE7_DOCUMENT_RACE '.json_encode([
            'kind' => 'stale_competing_approval_rejection',
            'results' => $results,
            'final_status' => $finalStatus,
            'history_rows' => 1,
        ], JSON_THROW_ON_ERROR).PHP_EOL);
    }

    public function test_replayed_document_approval_is_rejected_without_duplicate_audit_or_state_changes(): void
    {
        $this->requireMySql();
        [$document, $firstApprover, $secondApprover] = $this->pendingApprovalDocument();
        DocumentWorkflow::approve($firstApprover, $document);
        $beforeReplay = $this->documentIntegritySnapshot($document);

        try {
            DocumentWorkflow::approve($secondApprover, $document->fresh());
            $this->fail('A replayed approval must be rejected after the document is terminal.');
        } catch (DocumentTransitionException $exception) {
            $this->assertSame('This document is already in that state.', $exception->getMessage());
        }

        $this->assertSame($beforeReplay, $this->documentIntegritySnapshot($document));
    }

    public function test_document_workflow_retries_once_after_a_real_lock_timeout_and_surfaces_exhausted_retries(): void
    {
        $this->requireMySql();
        [$document, $approver] = $this->pendingApprovalDocument();

        $initialHistoryCount = DocumentStatusHistory::query()->where('document_id', $document->id)->count();
        $initialActivityCount = DocumentActivity::query()->where('document_id', $document->id)->count();
        $firstWaitStats = $this->innodbRowLockStats();
        $retryObservation = $this->runWithDocumentLock($document, $approver, 1.35, false);
        $retryWaitStats = $this->innodbRowLockStats();

        $this->assertSame('success', $retryObservation['result']);
        $this->assertGreaterThanOrEqual(1000, $retryObservation['elapsed_ms']);
        $this->assertGreaterThanOrEqual(1, $retryWaitStats['waits'] - $firstWaitStats['waits']);
        $this->assertSame(DocumentStatus::Approved->value, $document->fresh()->status);
        $this->assertSame($initialHistoryCount + 1, DocumentStatusHistory::query()->where('document_id', $document->id)->count());
        $this->assertSame($initialActivityCount + 1, DocumentActivity::query()->where('document_id', $document->id)->count());

        $secondDocument = $this->pendingApprovalDocument($approver)[0];
        $beforeTimeout = $this->documentIntegritySnapshot($secondDocument);
        $timeoutStartStats = $this->innodbRowLockStats();
        $timeoutObservation = $this->runWithDocumentLock($secondDocument, $approver, 3.6, true);
        $timeoutEndStats = $this->innodbRowLockStats();
        $waitDelta = $timeoutEndStats['waits'] - $timeoutStartStats['waits'];

        $this->assertSame('timeout', $timeoutObservation['result']);
        $this->assertSame('HY000', $timeoutObservation['sqlstate']);
        $this->assertSame(1205, $timeoutObservation['driver_code']);
        $this->assertGreaterThanOrEqual(3, $waitDelta);
        $this->assertSame($beforeTimeout, $this->documentIntegritySnapshot($secondDocument));

        fwrite(STDOUT, 'PHASE7_DOCUMENT_LOCKS '.json_encode([
            'released_lock' => $retryObservation,
            'released_lock_wait_delta' => $retryWaitStats['waits'] - $firstWaitStats['waits'],
            'exhausted_retry_timeout' => $timeoutObservation,
            'timeout_wait_delta' => $waitDelta,
            'timeout_state_preserved' => true,
        ], JSON_THROW_ON_ERROR).PHP_EOL);
    }

    /** @return array<int, array{exitCode: int, output: string}> */
    private function runConcurrentClaims(CommitteeRequest $request, User $first, User $second): array
    {
        return $this->runConcurrentProcesses([
            $this->childDatabaseGuard()."App\\Services\\CommitteeRequests::claimReview(App\\Models\\CommitteeRequest::findOrFail({$request->id}), App\\Models\\User::findOrFail({$first->id}));",
            $this->childDatabaseGuard()."App\\Services\\CommitteeRequests::claimReview(App\\Models\\CommitteeRequest::findOrFail({$request->id}), App\\Models\\User::findOrFail({$second->id}));",
        ]);
    }

    /** @return array<int, array{exitCode: int, output: string}> */
    private function runConcurrentDecisions(CommitteeRequest $request, User $approver): array
    {
        return $this->runConcurrentProcesses([
            $this->childDatabaseGuard()."App\\Services\\CommitteeRequests::recordFinalDecision(App\\Models\\CommitteeRequest::findOrFail({$request->id}), App\\Models\\User::findOrFail({$approver->id}), 'approved');",
            $this->childDatabaseGuard()."App\\Services\\CommitteeRequests::recordFinalDecision(App\\Models\\CommitteeRequest::findOrFail({$request->id}), App\\Models\\User::findOrFail({$approver->id}), 'approved');",
        ]);
    }

    /** @param array<int, string> $codes @return array<int, array{exitCode: int, output: string}> */
    private function runConcurrentProcesses(array $codes): array
    {
        $environment = $this->childDatabaseEnvironment();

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

    /**
     * @param  array<int, array{actor: User, target: DocumentStatus, feedback?: string}>  $operations
     * @return array<int, array{result: string, elapsed_ms: float, exit_code: int}>
     */
    private function runSynchronizedDocumentTransitions(Document $document, array $operations): array
    {
        $directory = sys_get_temp_dir().'/uim-document-race-'.Str::uuid();
        if (! mkdir($directory, 0700)) {
            throw new \RuntimeException('Unable to create the isolated document race barrier.');
        }
        $this->raceDirectories[] = $directory;
        $releasePath = $directory.'/release';
        $processes = [];

        try {
            foreach ($operations as $index => $operation) {
                $readyPath = $directory.'/ready-'.$index;
                $code = $this->documentTransitionCode(
                    (int) $document->id,
                    (int) $operation['actor']->id,
                    $operation['target'],
                    $operation['feedback'] ?? null,
                    $readyPath,
                    $releasePath,
                );
                $process = new Process(
                    ['php', 'artisan', 'tinker', '--execute', $code],
                    base_path(),
                    $this->childDatabaseEnvironment(['UIM_RACE_READY_PATH' => $readyPath, 'UIM_RACE_RELEASE_PATH' => $releasePath]),
                );
                $process->setTimeout(30);
                $process->start();
                $processes[] = $process;
            }

            $deadline = microtime(true) + 15;
            do {
                $readyCount = count(array_filter(
                    glob($directory.'/ready-*') ?: [],
                    fn (string $path): bool => is_file($path),
                ));
                if ($readyCount === count($operations)) {
                    break;
                }
                if (microtime(true) >= $deadline) {
                    throw new \RuntimeException('Document transition workers did not reach the race barrier.');
                }
                usleep(10_000);
            } while (true);

            file_put_contents($releasePath, 'go', LOCK_EX);

            $results = [];
            foreach ($processes as $process) {
                $process->wait();
                $output = $process->getOutput().$process->getErrorOutput();
                preg_match('/PHASE7_TRANSITION_RESULT (\{[^\r\n]+\})/', $output, $matches);
                if ($process->getExitCode() !== 0 || ! isset($matches[1])) {
                    throw new \RuntimeException('Document transition worker failed: '.$output);
                }
                $result = json_decode($matches[1], true, flags: JSON_THROW_ON_ERROR);
                $result['exit_code'] = $process->getExitCode();
                $results[] = $result;
            }

            return $results;
        } finally {
            if (! is_file($releasePath)) {
                file_put_contents($releasePath, 'stop', LOCK_EX);
            }
            foreach ($processes as $process) {
                if ($process->isRunning()) {
                    $process->stop(1);
                }
            }
            foreach (glob($directory.'/*') ?: [] as $path) {
                if (is_file($path)) {
                    unlink($path);
                }
            }
            rmdir($directory);
            $this->raceDirectories = array_values(array_filter(
                $this->raceDirectories,
                fn (string $path): bool => $path !== $directory,
            ));
        }
    }

    /** @return array{result: string, elapsed_ms: float, sqlstate?: string, driver_code?: int} */
    private function runWithDocumentLock(Document $document, User $approver, float $lockSeconds, bool $expectTimeout): array
    {
        $directory = sys_get_temp_dir().'/uim-document-lock-'.Str::uuid();
        if (! mkdir($directory, 0700)) {
            throw new \RuntimeException('Unable to create the isolated document lock marker.');
        }
        $this->raceDirectories[] = $directory;
        $readyPath = $directory.'/attempting';
        $code = $this->lockContendedTransitionCode(
            (int) $document->id,
            (int) $approver->id,
            $readyPath,
            $expectTimeout,
        );
        $process = new Process(
            ['php', 'artisan', 'tinker', '--execute', $code],
            base_path(),
            $this->childDatabaseEnvironment(),
        );
        $process->setTimeout(30);

        DB::connection()->beginTransaction();
        try {
            DB::table('documents')->where('id', $document->id)->lockForUpdate()->first();
            $process->start();
            $deadline = microtime(true) + 15;
            while (! is_file($readyPath)) {
                if (! $process->isRunning()) {
                    throw new \RuntimeException('Lock contender exited before attempting the document transition.');
                }
                if (microtime(true) >= $deadline) {
                    throw new \RuntimeException('Lock contender did not reach the locked transition.');
                }
                usleep(10_000);
            }

            usleep((int) round($lockSeconds * 1_000_000));
            DB::connection()->commit();
            $process->wait();
            $output = $process->getOutput().$process->getErrorOutput();
            preg_match('/PHASE7_LOCK_RESULT (\{[^\r\n]+\})/', $output, $matches);
            if ($process->getExitCode() !== 0 || ! isset($matches[1])) {
                throw new \RuntimeException('Lock contender failed: '.$output);
            }

            return json_decode($matches[1], true, flags: JSON_THROW_ON_ERROR);
        } finally {
            if (DB::connection()->transactionLevel() > 0) {
                DB::connection()->rollBack();
            }
            if ($process->isRunning()) {
                $process->stop(1);
            }
            if (is_file($readyPath)) {
                unlink($readyPath);
            }
            rmdir($directory);
            $this->raceDirectories = array_values(array_filter(
                $this->raceDirectories,
                fn (string $path): bool => $path !== $directory,
            ));
        }
    }

    private function documentTransitionCode(
        int $documentId,
        int $actorId,
        DocumentStatus $target,
        ?string $feedback,
        string $readyPath,
        string $releasePath,
    ): string {
        $feedbackCode = $feedback === null ? 'null' : var_export($feedback, true);

        return $this->childDatabaseGuard()
            .'file_put_contents(getenv("UIM_RACE_READY_PATH"), "ready", LOCK_EX);'
            .'$deadline=microtime(true)+15;'
            .'while(!is_file(getenv("UIM_RACE_RELEASE_PATH"))&&microtime(true)<$deadline){usleep(1000);}'
            .'if(!is_file(getenv("UIM_RACE_RELEASE_PATH"))){fwrite(STDERR,"race barrier timeout");exit(4);}'
            .'$started=hrtime(true);'
            .'try{App\\Services\\DocumentWorkflow::transition('
            .'App\\Models\\User::findOrFail('.$actorId.'),'
            .'App\\Models\\Document::findOrFail('.$documentId.'),'
            .'App\\Enums\\DocumentStatus::from('.var_export($target->value, true).'),'
            .$feedbackCode.',false);'
            .'$result=["result"=>"success","elapsed_ms"=>round((hrtime(true)-$started)/1000000,2)];'
            .'}catch(App\\Exceptions\\DocumentTransitionException $exception){'
            .'$result=["result"=>"rejected","elapsed_ms"=>round((hrtime(true)-$started)/1000000,2)];}'
            .'echo "PHASE7_TRANSITION_RESULT ".json_encode($result,JSON_THROW_ON_ERROR);';
    }

    private function lockContendedTransitionCode(int $documentId, int $actorId, string $readyPath, bool $expectTimeout): string
    {
        return $this->childDatabaseGuard()
            .'DB::statement("SET SESSION innodb_lock_wait_timeout = 1");'
            .'$readWaits=function(){foreach(DB::select("SHOW GLOBAL STATUS WHERE Variable_name = \'Innodb_row_lock_waits\'") as $row){return (int)$row->Value;}return 0;};'
            .'$statsBefore=$readWaits();'
            .'file_put_contents('.var_export($readyPath, true).',"attempting",LOCK_EX);'
            .'$started=hrtime(true);'
            .'try{App\\Services\\DocumentWorkflow::approve('
            .'App\\Models\\User::findOrFail('.$actorId.'),App\\Models\\Document::findOrFail('.$documentId.'));'
            .'$result=["result"=>"success","elapsed_ms"=>round((hrtime(true)-$started)/1000000,2),'
            .'"lock_waits"=>$readWaits()-$statsBefore];'
            .'}catch(Throwable $exception){'
            .'$result=["result"=>"timeout","elapsed_ms"=>round((hrtime(true)-$started)/1000000,2),'
            .'"sqlstate"=>$exception instanceof Illuminate\\Database\\QueryException ? ($exception->errorInfo[0]??null) : null,'
            .'"driver_code"=>(int)($exception->errorInfo[1]??0),'
            .'"lock_waits"=>$readWaits()-$statsBefore];}'
            .'echo "PHASE7_LOCK_RESULT ".json_encode($result,JSON_THROW_ON_ERROR);';
    }

    private function childDatabaseGuard(): string
    {
        return '$database=app("db")->connection()->getDatabaseName();'
            .'if($database!==getenv("UIM_TEST_DISPOSABLE_DB")||getenv("UIM_QA_ROLE")!=="phpunit"){fwrite(STDERR,"refusing child database identity");exit(3);}';
    }

    /** @param array<string, string> $extra */
    private function childDatabaseEnvironment(array $extra = []): array
    {
        $connection = config('database.connections.mysql');
        $database = DB::connection()->getDatabaseName();

        return array_merge([
            'APP_ENV' => 'testing',
            'DB_CONNECTION' => 'mysql',
            'DB_HOST' => $connection['host'],
            'DB_PORT' => (string) $connection['port'],
            'DB_DATABASE' => $database,
            'DB_USERNAME' => $connection['username'],
            'DB_PASSWORD' => $connection['password'],
            'UIM_TEST_DISPOSABLE_DB' => $database,
            'UIM_QA_ROLE' => 'phpunit',
            'UIM_QA_ALLOW_TESTS' => '1',
            'UIM_QA_ALLOW_MIGRATIONS' => '1',
            'DATABASE_URL' => '',
            'DB_URL' => '',
            'DB_SOCKET' => '',
        ], $extra);
    }

    /** @return array{0: Document, 1: User, 2: User} */
    private function pendingApprovalDocument(?User $reuseApprover = null): array
    {
        $fixtureKey = (string) Str::uuid();
        $uploader = $this->member('concurrent-doc-uploader-'.$fixtureKey.'@example.test', 'Member');
        $firstApprover = $reuseApprover ?? $this->member('concurrent-doc-approver-one-'.$fixtureKey.'@example.test', 'Facilitating Officer');
        $secondApprover = $reuseApprover ?? $this->member('concurrent-doc-approver-two-'.$fixtureKey.'@example.test', 'Facilitating Officer');
        foreach (array_unique([$firstApprover->id, $secondApprover->id]) as $userId) {
            CommitteeWorkflowAuthority::updateOrCreate(
                [
                    'committee_key' => 'cfim',
                    'stage' => CommitteeWorkflowAuthority::STAGE_APPROVAL,
                    'user_id' => $userId,
                ],
                ['active' => true],
            );
        }
        $document = Document::create([
            'committee_key' => 'cfim',
            'uploaded_by' => $uploader->id,
            'title' => 'Synthetic concurrent document '.$fixtureKey,
            'description' => 'Isolated row-lock verification fixture.',
            'original_name' => 'concurrent.pdf',
            'stored_path' => 'phase7/concurrent.pdf',
            'mime_type' => 'application/pdf',
            'size' => 128,
            'hash' => hash('sha256', (string) Str::uuid()),
            'status' => DocumentStatus::PendingApproval->value,
        ]);
        $this->createdDocumentIds[] = (int) $document->id;
        DocumentVersions::createInitial($document, $uploader);

        return [$document, $firstApprover, $secondApprover];
    }

    /** @return array<string, mixed> */
    private function documentIntegritySnapshot(Document $document): array
    {
        return [
            'document' => $document->fresh()->getAttributes(),
            'versions' => DocumentVersion::query()->where('document_id', $document->id)->orderBy('id')->get()->toArray(),
            'history' => DocumentStatusHistory::query()->where('document_id', $document->id)->orderBy('id')->get()->toArray(),
            'activities' => DocumentActivity::query()->where('document_id', $document->id)->orderBy('id')->get()->toArray(),
        ];
    }

    private function innodbRowLockStats(): array
    {
        $stats = DB::select("SHOW GLOBAL STATUS WHERE Variable_name IN ('Innodb_row_lock_waits', 'Innodb_row_lock_time')");
        $values = collect($stats)->mapWithKeys(fn (object $row): array => [
            strtolower($row->Variable_name) => (int) $row->Value,
        ]);

        return [
            'waits' => (int) $values->get('innodb_row_lock_waits', 0),
            'time_ms' => (int) $values->get('innodb_row_lock_time', 0),
        ];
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

        $documentIds = $this->createdDocumentIds;
        if ($documentIds !== []) {
            DB::table('document_status_histories')->whereIn('document_id', $documentIds)->delete();
            DB::table('document_activities')->whereIn('document_id', $documentIds)->delete();
            DB::table('document_versions')->whereIn('document_id', $documentIds)->delete();
            DB::table('document_shares')->whereIn('document_id', $documentIds)->delete();
            DB::table('documents')->whereIn('id', $documentIds)->delete();
        }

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

        foreach ($this->raceDirectories as $directory) {
            if (! is_dir($directory)) {
                continue;
            }
            foreach (glob($directory.'/*') ?: [] as $path) {
                if (is_file($path)) {
                    unlink($path);
                }
            }
            rmdir($directory);
        }
    }
}
