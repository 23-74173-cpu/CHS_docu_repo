<?php

namespace Database\Seeders;

use App\Enums\DocumentStatus;
use App\Models\CommitteeImportReceipt;
use App\Models\CommitteeRequest;
use App\Models\CommitteeRequestActivity;
use App\Models\CommitteeWorkflowAuthority;
use App\Models\CouncilRosterEntry;
use App\Models\Document;
use App\Models\DocumentActivity;
use App\Models\DocumentRequest;
use App\Models\DocumentShare;
use App\Models\Folder;
use App\Models\FolderActivity;
use App\Models\FolderGrant;
use App\Models\GuestDeliveryAttempt;
use App\Models\GuestRequest;
use App\Models\GuestRequestActivity;
use App\Models\SiteContent;
use App\Models\User;
use App\Models\UserCommitteeAssignment;
use App\Notifications\RequestReceived;
use App\Services\CommitteeImports;
use App\Services\CommitteeRequests;
use App\Services\DocumentRequests;
use App\Services\DocumentVersions;
use App\Services\DocumentWorkflow;
use App\Services\FolderAccess;
use App\Services\FolderProvisioner;
use App\Services\FolderService;
use App\Services\GuestDeliveries;
use App\Services\GuestRequests;
use App\Services\UimContent;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use LogicException;

/**
 * Local-only demonstration dataset (localhost + isolated test runs).
 *
 * - Refuses every environment except local/testing and every database
 *   except local chs_uim / chs_uim_test, approved unified QA, or the exact
 *   client-demo target after ClientDemoSeeder validates its services.
 * - Deterministic fixture keys allow reruns; matching rows must be listed in
 *   the format 2 manifest before workflow transitions can advance them.
 * - The manifest is a local review aid, not a transactional ownership ledger;
 *   some workflow activity/history rows are not individually tracked.
 * - All content is fictional (reserved .test addresses, [DEMO] subjects).
 *   The simulated import uses a demo form id and is never sent anywhere.
 */
class DemoDataSeeder extends Seeder
{
    /** @var array<string, array<int>> */
    private array $manifest = [];

    /** @var array<string, array<int|string>> */
    private array $ownedManifest = [];

    private Carbon $historyAnchor;

    public function run(): void
    {
        self::ensureDemoEnvironment();

        $manifestPath = (string) config('demo.manifest_path');
        if (is_file($manifestPath)) {
            $decoded = json_decode((string) file_get_contents($manifestPath), true);
            if (! is_array($decoded) || ($decoded['_format'] ?? null) !== 2
                || ($decoded['_database'] ?? null) !== DB::connection()->getDatabaseName()) {
                throw new LogicException('The existing demo manifest is unreadable or predates ownership checks; refusing to seed or replace it.');
            }
            $this->ownedManifest = $decoded;
        }

        $password = (string) config('demo.password');
        if (strlen($password) < 8) {
            throw new LogicException('Set a DEMO_PASSWORD of at least 8 characters in your local .env before seeding demo data.');
        }

        $testNow = Carbon::getTestNow();
        Carbon::setTestNow();
        $this->historyAnchor = Carbon::now();

        $originalMail = config('mail.default');
        $originalQueue = config('queue.default');
        try {
            // Guest delivery transitions create delivery grants. Keep their
            // after-commit jobs local and their mail sink non-delivering even
            // when this seeder is invoked outside ClientDemoSeeder.
            config(['mail.default' => 'log', 'queue.default' => 'sync']);
            DB::transaction(function () use ($password): void {
                $users = $this->seedUsers($password);
                $this->seedAuthorities($users);
                $this->seedCommitteeRequests($users);
                $this->seedSimulatedImport();
                $folders = $this->seedFolders($users);
                $this->seedDocuments($users, $folders);
                $this->seedDocumentRequests($users);
                $this->seedSharedDocumentGrant($users);
                $this->seedGuestRequests($users);
                $this->seedCms($users['adviser']);
            });

            $this->writeManifest();
        } finally {
            config(['mail.default' => $originalMail, 'queue.default' => $originalQueue]);
            Carbon::setTestNow($testNow);
        }
    }

    public static function allowedEnvironment(string $environment, string $database): bool
    {
        $unifiedPhpunit = env('UIM_UNIFIED_QA') === '1'
            && env('UIM_QA_ROLE') === 'phpunit'
            && env('UIM_QA_ALLOW_TESTS') === '1'
            && env('UIM_QA_ALLOW_MIGRATIONS') === '1'
            && env('UIM_QA_ALLOW_DEMO_FIXTURES') === '1'
            && $database === env('UIM_QA_PHPUNIT_DB')
            && $database === env('UIM_TEST_DISPOSABLE_DB');

        $approvedExistingLocalTarget = $environment === 'local'
            && $database === 'chs_uim'
            && config('demo.existing_target_approval_validated') === true;

        return in_array($environment, ['local', 'testing'], true)
            && ($unifiedPhpunit || $database === 'chs_uim_test' || $approvedExistingLocalTarget);
    }

    public static function ensureDemoEnvironment(): void
    {
        $database = (string) DB::connection()->getDatabaseName();

        $clientDemoTarget = app()->environment('testing')
            && $database === 'uim_client_demo_disposable'
            && config('demo.client_entry_validated') === true;

        if ((! self::allowedEnvironment((string) app()->environment(), $database) && ! $clientDemoTarget)
            || $database !== config('database.connections.mysql.database')
            || DB::selectOne('SELECT DATABASE() AS name')->name !== $database) {
            throw new LogicException('Demo data may only be seeded on localhost or a guarded disposable test schema.');
        }
    }

    private function email(string $local): string
    {
        return $local.'@'.config('demo.email_domain', 'example.test');
    }

    private function historyAt(int $monthsAgo, int $dayOffset = 0): Carbon
    {
        return $this->historyAnchor->copy()->subMonths($monthsAgo)->startOfMonth()->addDays($dayOffset);
    }

    private function track(string $table, int|string $id): void
    {
        // Keep the raw key. Casting a UUID to int mangles it (PHP parses the
        // leading digits as scientific notation, yielding PHP_INT_MAX), which
        // then breaks the strict-SQL delete in `demo:remove`.
        $this->manifest[$table][] = $id;
        $this->manifest[$table] = array_values(array_unique($this->manifest[$table]));
    }

    /** Refuse deterministic-key collisions unless a prior manifest proves ownership. */
    private function assertOwned(string $table, int|string $id): void
    {
        if (! in_array($id, $this->ownedManifest[$table] ?? [], true)) {
            throw new LogicException("Demo fixture collision in {$table}; the matching row is not owned by this demo manifest.");
        }
    }

    private function fileIsOwned(string $path): bool
    {
        return in_array($path, $this->ownedManifest['demo_files'] ?? [], true);
    }

    private function writeManifest(): void
    {
        $path = (string) config('demo.manifest_path');
        $existing = $this->ownedManifest;
        foreach ($this->manifest as $table => $ids) {
            $existing[$table] = array_values(array_unique(array_merge($existing[$table] ?? [], $ids)));
        }
        $existing['_format'] = 2;
        $existing['_database'] = (string) DB::connection()->getDatabaseName();
        $temporary = $path.'.'.bin2hex(random_bytes(8)).'.tmp';
        if (file_put_contents($temporary, json_encode($existing, JSON_PRETTY_PRINT), LOCK_EX) === false
            || ! rename($temporary, $path)) {
            @unlink($temporary);
            throw new LogicException('Unable to write the demo manifest at '.$path.'.');
        }
    }

    /** @return array<string, User> */
    private function seedUsers(string $password): array
    {
        $definitions = [
            'adviser' => ['Demo Adviser', $this->email('demo.adviser'), User::ROLE_ADMIN, User::ADMIN_ROLE_ADVISER, null, []],
            'president' => ['Demo President', $this->email('demo.president'), User::ROLE_ADMIN, User::ADMIN_ROLE_EXECUTIVE, User::ADMIN_POSITION_PRESIDENT, []],
            'vp_internal' => ['Demo VP Internal', $this->email('demo.vp.internal'), User::ROLE_ADMIN, User::ADMIN_ROLE_EXECUTIVE, User::ADMIN_POSITION_VP_INTERNAL, []],
            'vp_external' => ['Demo VP External', $this->email('demo.vp.external'), User::ROLE_ADMIN, User::ADMIN_ROLE_EXECUTIVE, User::ADMIN_POSITION_VP_EXTERNAL, []],
            'legacy' => ['Demo Legacy Admin', $this->email('demo.legacy'), User::ROLE_ADMIN, null, null, []],
        ];
        foreach (['cfim', 'chear', 'cads'] as $committee) {
            $definitions[$committee.'.member'] = ['Demo '.strtoupper($committee).' Member', $this->email("demo.{$committee}.member"), User::ROLE_MEMBER, null, null, [[$committee, 'Member']]];
            $definitions[$committee.'.reviewer'] = ['Demo '.strtoupper($committee).' Committee Reviewer', $this->email("demo.{$committee}.reviewer"), User::ROLE_MEMBER, null, null, [[$committee, 'Member']]];
            $definitions[$committee.'.head'] = ['Demo '.strtoupper($committee).' Project Head', $this->email("demo.{$committee}.head"), User::ROLE_MEMBER, null, null, [[$committee, 'Project Head']]];
            $definitions[$committee.'.officer'] = ['Demo '.strtoupper($committee).' Facilitating Officer', $this->email("demo.{$committee}.officer"), User::ROLE_MEMBER, null, null, [[$committee, 'Facilitating Officer']]];
        }
        $definitions['cross'] = ['Demo Cross-Committee Member', $this->email('demo.cross'), User::ROLE_MEMBER, null, null, [['cfim', 'Member'], ['chear', 'Member']]];

        $users = [];
        foreach ($definitions as $key => [$name, $email, $role, $adminRole, $adminPosition, $assignments]) {
            $existingUser = User::query()->where('email', $email)->first();
            if ($existingUser !== null) {
                $this->assertOwned('users', $existingUser->id);
                $user = $existingUser;
            } else {
                $user = new User;
                $user->email = $email;
            }
            $user->fill([
                'name' => $name,
                'password' => Hash::make($password),
                'role' => $role,
                'admin_role' => $adminRole,
                'admin_position' => $adminPosition,
                'committee_key' => $assignments[0][0] ?? null,
                'position' => $assignments[0][1] ?? null,
            ]);
            $user->save();
            $this->track('users', $user->id);
            foreach ($assignments as [$committeeKey, $position]) {
                $assignment = UserCommitteeAssignment::query()->where('user_id', $user->id)
                    ->where('committee_key', $committeeKey)->where('position', $position)->first();
                if ($assignment !== null) {
                    $this->assertOwned('user_committee_assignments', $assignment->id);
                } else {
                    $assignment = new UserCommitteeAssignment(['user_id' => $user->id, 'committee_key' => $committeeKey, 'position' => $position, 'active' => true]);
                    $assignment->save();
                }
                $this->track('user_committee_assignments', $assignment->id);
            }
            $users[$key] = $user->fresh();
        }

        return $users;
    }

    /** @param array<string, User> $users */
    private function seedAuthorities(array $users): void
    {
        foreach (['cfim', 'chear', 'cads'] as $committee) {
            $review = $this->ownedAuthority($committee, CommitteeWorkflowAuthority::STAGE_REVIEW, $users[$committee.'.head']->id);
            $approval = $this->ownedAuthority($committee, CommitteeWorkflowAuthority::STAGE_APPROVAL, $users[$committee.'.officer']->id);
            $this->track('committee_workflow_authorities', $review->id);
            $this->track('committee_workflow_authorities', $approval->id);
        }
    }

    private function ownedAuthority(string $committee, string $stage, int $userId): CommitteeWorkflowAuthority
    {
        $authority = CommitteeWorkflowAuthority::query()->where('committee_key', $committee)
            ->where('stage', $stage)->where('user_id', $userId)->first();
        if ($authority !== null) {
            $this->assertOwned('committee_workflow_authorities', $authority->id);
        } else {
            $authority = CommitteeWorkflowAuthority::create([
                'committee_key' => $committee, 'stage' => $stage, 'user_id' => $userId, 'active' => true,
            ]);
        }

        return $authority;
    }

    /** @param array<string, User> $users */
    private function seedCommitteeRequests(array $users): void
    {
        $kinds = [
            'cfim' => [CommitteeRequest::KIND_FUNDS, ['requesting_officer' => '', 'org' => 'Demo Student Organization', 'request_type' => 'Fund request', 'amount' => 2500.00, 'description' => 'Demo budget request for the council acquaintance event.']],
            'chear' => [CommitteeRequest::KIND_ASSISTANCE, ['requesting_officer' => '', 'org' => 'Demo Student Organization', 'assistance_type' => 'Event support', 'event_date' => 'First week of next month', 'details' => 'Demo request for ushers and technical support during the cultural showcase.']],
            'cads' => [CommitteeRequest::KIND_TRACKING, ['requesting_officer' => '', 'document_type' => 'Accomplishment report', 'document_link' => 'https://example.test/demo-report', 'project_title' => 'Demo documentation drive', 'position_category' => 'Student organization', 'specified_position' => 'Records officer', 'finalization_status' => 'Draft']],
        ];

        $subjects = [
            'fresh' => 'Demo {abbr} request awaiting Project Head submission',
            'review' => 'Demo {abbr} request under Committee Member review',
            'approval' => 'Demo {abbr} request awaiting final decision',
            'approved' => 'Demo {abbr} approved request',
            'declined' => 'Demo {abbr} declined request',
        ];

        foreach (['cfim', 'chear', 'cads'] as $committee) {
            [$kind, $payload] = $kinds[$committee];
            $member = $users[$committee.'.member'];
            $head = $users[$committee.'.head'];
            $reviewer = $users[$committee.'.reviewer'];
            $officer = $users[$committee.'.officer'];
            foreach (array_keys($subjects) as $index => $state) {
                Carbon::setTestNow($this->historyAt(5 - $index, array_search($committee, ['cfim', 'chear', 'cads'], true) + 1));
                $subject = str_replace('{abbr}', strtoupper($committee), '[DEMO] '.$subjects[$state]);
                $request = CommitteeRequest::firstOrCreate(
                    ['submission_key' => sprintf('de000000-0000-4000-8000-%012d', (array_search($committee, ['cfim', 'chear', 'cads'], true) * 10) + $index + 1)],
                    [
                        'committee_key' => $committee,
                        'kind' => $kind,
                        'source' => CommitteeRequest::SOURCE_INTERNAL,
                        'created_by' => $member->id,
                        'subject' => $subject,
                        'payload' => array_merge($payload, ['requesting_officer' => $member->name]),
                        'status' => CommitteeRequest::STATUS_PENDING,
                        'workflow_stage' => CommitteeRequest::STAGE_DRAFT,
                    ],
                );
                if (! $request->wasRecentlyCreated) {
                    $this->assertOwned('committee_requests', $request->id);
                }
                $this->track('committee_requests', $request->id);
                if (! $request->activities()->exists()) {
                    CommitteeRequestActivity::create([
                        'committee_request_id' => $request->id,
                        'user_id' => $member->id,
                        'action' => CommitteeRequestActivity::ACTION_DRAFT_CREATED,
                        'meta' => ['source' => 'demo-seed', 'workflow_stage' => CommitteeRequest::STAGE_DRAFT],
                    ]);
                }

                $request = $request->fresh();
                if (in_array($state, ['review', 'approval', 'approved', 'declined'], true) && $request->isInStage(CommitteeRequest::STAGE_DRAFT)) {
                    Carbon::setTestNow($this->historyAt(5 - $index, array_search($committee, ['cfim', 'chear', 'cads'], true) + 2));
                    CommitteeRequests::submitForReview($request, $head, (int) $reviewer->id);
                    $request = $request->fresh();
                }
                if (in_array($state, ['approval', 'approved', 'declined'], true) && $request->isInStage(CommitteeRequest::STAGE_COMMITTEE_REVIEW)) {
                    Carbon::setTestNow($this->historyAt(5 - $index, array_search($committee, ['cfim', 'chear', 'cads'], true) + 3));
                    CommitteeRequests::completeReview($request, $reviewer, $officer->id, 'Demo review: the submission is complete and eligible.', $state === 'declined' ? 'decline' : 'approve');
                    $request = $request->fresh();
                }
                if ($state === 'approved' && $request->isInStage(CommitteeRequest::STAGE_APPROVAL)) {
                    Carbon::setTestNow($this->historyAt(5 - $index, array_search($committee, ['cfim', 'chear', 'cads'], true) + 4));
                    CommitteeRequests::recordFinalDecision($request, $officer, CommitteeRequest::STATUS_APPROVED, 'Demo decision: approved for demonstration.');
                }
                if ($state === 'declined' && $request->isInStage(CommitteeRequest::STAGE_APPROVAL)) {
                    Carbon::setTestNow($this->historyAt(5 - $index, array_search($committee, ['cfim', 'chear', 'cads'], true) + 4));
                    CommitteeRequests::recordFinalDecision($request, $officer, CommitteeRequest::STATUS_DECLINED, 'Demo decision: declined because the demo budget line is fictional.');
                }
            }
        }

        // Attachments on one CFIM request so the tabbed viewer has content.
        $withFiles = CommitteeRequest::where('submission_key', 'de000000-0000-4000-8000-000000000001')->first();
        if ($withFiles && empty($withFiles->payload['attachments'] ?? [])) {
            $files = [
                ['name' => 'demo-budget.txt', 'mime' => 'text/plain', 'body' => "Demo budget breakdown (fictional).\nVenue: 1000\nSnacks: 1500\n"],
                ['name' => 'demo-receipt.png', 'mime' => 'image/png', 'body' => base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aN1cAAAAASUVORK5CYII=')],
            ];
            $attachments = [];
            foreach ($files as $file) {
                $path = 'demo/'.$withFiles->id.'/'.$file['name'];
                if (Storage::disk('documents')->exists($path) && ! $this->fileIsOwned($path)) {
                    throw new LogicException('Demo attachment path collision; refusing to overwrite private storage.');
                }
                if (! Storage::disk('documents')->exists($path)) {
                    Storage::disk('documents')->put($path, $file['body']);
                }
                $this->manifest['demo_files'][] = $path;
                $attachments[] = ['path' => $path, 'name' => $file['name'], 'mime' => $file['mime'], 'size' => strlen($file['body'])];
            }
            $payload = $withFiles->payload;
            $payload['attachments'] = $attachments;
            $payload['attachment'] = $attachments[0];
            $withFiles->update(['payload' => $payload]);
        }
    }

    private function seedSimulatedImport(): void
    {
        $identity = [
            'id' => 'demo-seed-form',
            'committee_key' => 'cfim',
            'verified_email' => false,
            'pipeline' => 'committee',
            'signature_hash' => hash('sha256', 'demo-seed-form.demo-seed-signature'),
            'signed_at' => time(),
        ];
        $request = app(CommitteeImports::class)->import([
            'google_response_id' => 'demo-seed-response-cfim-1',
            'requester_name' => 'Demo Imported Requester',
            'requester_email' => 'demo.imported@example.test',
            'email_verified' => false,
            'request_type' => 'Fund request',
            'details' => 'Simulated import created by the local demo seeder. Not a genuine Google Forms submission.',
            'submitted_at' => now()->subDay()->toIso8601String(),
        ], $identity);
        if (! $request->wasRecentlyCreated) {
            $this->assertOwned('committee_requests', $request->id);
        }
        $this->track('committee_requests', $request->id);
        if ($receipt = CommitteeImportReceipt::where('committee_request_id', $request->id)->first()) {
            $this->track('committee_import_receipts', $receipt->id);
        }
        if (! str_starts_with((string) $request->subject, '[DEMO]')) {
            $request->update(['subject' => '[DEMO] Simulated Google Forms import — CFIM']);
        }
    }

    /** @param array<string, User> $users
     * @return array<string, array<string, Folder>>
     */
    private function seedFolders(array $users): array
    {
        Carbon::setTestNow($this->historyAnchor);
        $folders = [];
        foreach (['cfim', 'chear', 'cads'] as $committee) {
            $root = FolderAccess::committeeRoot($committee)
                ?? FolderProvisioner::ensureCommitteeRoot($committee, $users['adviser']);
            if ($root === null) {
                throw new LogicException('A known committee root is required for demo folders.');
            }

            foreach ([
                'approved' => 'DEMO — Approved Records',
                'review' => 'DEMO — Review Queue',
                'working' => 'DEMO — Working Drafts',
            ] as $key => $name) {
                $folders[$committee][$key] = $this->demoFolder($users['adviser'], $root, $name);
            }
        }

        $sharedRoot = FolderAccess::sharedRoot() ?? FolderProvisioner::ensureSharedRoot($users['adviser']);
        $this->demoFolder($users['adviser'], $sharedRoot, 'DEMO — Joint Resource Library');

        $existingGrant = FolderGrant::query()
            ->where('folder_id', $sharedRoot->id)
            ->whereNull('user_id')
            ->where('committee_key', 'chear')
            ->first();
        if ($existingGrant === null) {
            $grant = FolderService::grant(
                $users['adviser'],
                $sharedRoot,
                'committee',
                'chear',
                false,
                $this->historyAnchor->copy()->addMonths(4),
            );
            $this->track('folder_grants', $grant->id);
            $activity = FolderActivity::query()->where('folder_id', $sharedRoot->id)->latest('id')->first();
            if ($activity !== null) {
                $this->track('folder_activities', $activity->id);
            }
        }

        return $folders;
    }

    private function demoFolder(User $actor, Folder $parent, string $name): Folder
    {
        $normalized = FolderProvisioner::normalizeName($name);
        $folder = Folder::query()
            ->where('parent_id', $parent->id)
            ->where('name_normalized', $normalized)
            ->whereNull('archived_at')
            ->first();
        if ($folder !== null) {
            $this->assertOwned('folders', $folder->id);

            return $folder;
        }

        $folder = FolderService::create($actor, $parent, $name);
        $this->track('folders', $folder->id);
        $activity = FolderActivity::query()->where('folder_id', $folder->id)->latest('id')->first();
        if ($activity !== null) {
            $this->track('folder_activities', $activity->id);
        }

        return $folder;
    }

    /** @param array<string, User> $users
     * @param  array<string, array<string, Folder>>  $folders
     */
    private function seedDocuments(array $users, array $folders): void
    {
        $specs = [
            ['cfim', 'DEMO CFIM Budget Plan 2026', 'demo-budget-plan.txt', "Fictional CFIM budget plan for demonstration only.\n", 'approved'],
            ['chear', 'DEMO CHEAR Event Proposal', 'demo-event-proposal.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aN1cAAAAASUVORK5CYII='), 'approved'],
            ['cads', 'DEMO CADS Tracker Export', 'demo-tracker-export.csv', "title,status\nDemo documentation drive,draft\n", 'approved'],
            ['cfim', 'DEMO CFIM Restricted Ledger', 'demo-restricted-ledger.txt', "Fictional restricted ledger. Admin sharing only.\n", 'approved', true],
            ['chear', 'DEMO CHEAR Draft Guidelines', 'demo-draft-guidelines.txt', "Fictional draft awaiting Committee Member review.\n", 'pending_review'],
            ['cads', 'DEMO CADS Working Notes', 'demo-working-notes.txt', "Fictional working notes (draft).\n", 'draft'],
        ];

        $targets = ['approved', 'approved', 'pending_review', 'pending_approval', 'draft', 'revision_required', 'rejected', 'approved', 'pending_review', 'revision_cycle'];
        foreach (['cfim', 'chear', 'cads'] as $committee) {
            foreach ($targets as $index => $target) {
                $number = str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT);
                $filename = "demo-{$committee}-presentation-{$number}.txt";
                $title = 'DEMO '.strtoupper($committee).' '.ucfirst(str_replace('_', ' ', $target))." File {$number}";
                $body = "DEMO / FICTIONAL — {$title}\n\nPrepared for the synthetic client presentation only.\n";
                if ($index % 2 === 1) {
                    $filename = "demo-{$committee}-presentation-{$number}.csv";
                    $body = "item,state,note\n{$title},demo,synthetic presentation record\n";
                }
                $specs[] = [$committee, $title, $filename, $body, $target];
            }
        }

        foreach ($specs as $index => $spec) {
            [$committee, $title, $filename, $body, $target] = $spec;
            $restricted = $spec[5] ?? false;
            $uploader = $users[$committee.'.member'];
            $hash = hash('sha256', 'demo-document-'.$committee.'-'.$filename);
            $monthsAgo = 6 - intdiv($index, 6);
            Carbon::setTestNow($this->historyAt($monthsAgo, $index % 5));
            $folderKey = $target === 'draft' ? 'working' : (in_array($target, ['approved', 'revision_cycle'], true) ? 'approved' : 'review');
            $folder = $folders[$committee][$folderKey];
            $document = Document::withTrashed()->firstOrCreate(['hash' => $hash], [
                'committee_key' => $committee,
                'folder_id' => $folder->id,
                'uploaded_by' => $uploader->id,
                'title' => $title,
                'description' => 'DEMO / FICTIONAL presentation document. No real council data.',
                'original_name' => $filename,
                'stored_path' => 'demo/'.$filename,
                'mime_type' => str_ends_with($filename, '.csv') ? 'text/csv' : (str_ends_with($filename, '.png') ? 'image/png' : 'text/plain'),
                'size' => strlen($body),
                'restricted' => $restricted,
                'status' => DocumentStatus::Draft->value,
            ]);
            if (! $document->wasRecentlyCreated) {
                $this->assertOwned('documents', $document->id);
            }
            $this->track('documents', $document->id);
            if ($document->folder_id === null) {
                $document->update(['folder_id' => $folder->id]);
            }
            if (Storage::disk('documents')->exists($document->stored_path) && ! $this->fileIsOwned($document->stored_path)) {
                throw new LogicException('Demo document storage path collision; refusing to reuse an unowned private file.');
            }
            if (! Storage::disk('documents')->exists($document->stored_path)) {
                Storage::disk('documents')->put($document->stored_path, $body);
            }
            $this->manifest['demo_files'][] = $document->stored_path;

            $document = $document->fresh();
            if (! $document->currentVersion()->exists()) {
                $version = DocumentVersions::createInitial($document, $uploader);
                $this->track('document_versions', $version->id);
            }

            $head = $users[$committee.'.head'];
            $reviewer = $users[$committee.'.reviewer'];
            $officer = $users[$committee.'.officer'];
            if ($document->statusEnum() === DocumentStatus::Draft && in_array($target, ['pending_review', 'pending_approval', 'approved', 'revision_required', 'rejected', 'revision_cycle'], true)) {
                Carbon::setTestNow($this->historyAt($monthsAgo, ($index % 5) + 1));
                DocumentWorkflow::submit($head, $document, (int) $reviewer->id);
                $document = $document->fresh();
            }
            if ($document->statusEnum() === DocumentStatus::PendingReview && in_array($target, ['pending_approval', 'approved', 'rejected', 'revision_cycle'], true)) {
                Carbon::setTestNow($this->historyAt($monthsAgo, ($index % 5) + 2));
                DocumentWorkflow::forwardToApproval($reviewer, $document, 'DEMO review: synthetic handoff for presentation.');
                $document = $document->fresh();
            }
            if ($document->statusEnum() === DocumentStatus::PendingReview && $target === 'revision_required') {
                Carbon::setTestNow($this->historyAt($monthsAgo, ($index % 5) + 2));
                DocumentWorkflow::returnForRevision($reviewer, $document, 'DEMO: add the fictional event timeline before resubmission.');
                $document = $document->fresh();
            }
            if ($document->statusEnum() === DocumentStatus::PendingApproval && in_array($target, ['approved', 'revision_cycle'], true)) {
                Carbon::setTestNow($this->historyAt($monthsAgo, ($index % 5) + 3));
                DocumentWorkflow::approve($officer, $document, 'DEMO approval: synthetic workflow transition only.');
                $document = $document->fresh();
            }
            if ($document->statusEnum() === DocumentStatus::PendingApproval && $target === 'rejected') {
                Carbon::setTestNow($this->historyAt($monthsAgo, ($index % 5) + 3));
                DocumentWorkflow::reject($officer, $document, 'DEMO: fictional submission is incomplete.');
                $document = $document->fresh();
            }

            if ($target === 'revision_cycle' && $document->isApproved() && $document->versions()->count() === 1) {
                Carbon::setTestNow($this->historyAt($monthsAgo, ($index % 5) + 4));
                $revision = UploadedFile::fake()->createWithContent($filename, $body."Revision 2 — DEMO / FICTIONAL.\n");
                $document = DocumentVersions::createRevision($uploader, $document, $revision, 'DEMO revision 2 for version-history presentation.');
                $version = $document->currentVersion()->firstOrFail();
                $this->track('document_versions', $version->id);
                $this->manifest['demo_files'][] = $version->stored_path;
                Carbon::setTestNow($this->historyAt($monthsAgo, ($index % 5) + 5));
                DocumentWorkflow::resubmit($head, $document, (int) $reviewer->id);
                $document = $document->fresh();
                Carbon::setTestNow($this->historyAt($monthsAgo, ($index % 5) + 6));
                DocumentWorkflow::forwardToApproval($reviewer, $document, 'DEMO review of synthetic revision 2.');
                $document = $document->fresh();
                Carbon::setTestNow($this->historyAt($monthsAgo, ($index % 5) + 7));
                DocumentWorkflow::approve($officer, $document, 'DEMO approval of synthetic revision 2.');
            }
        }

        $proposal = Document::where('hash', hash('sha256', 'demo-document-chear-demo-event-proposal.png'))->firstOrFail();
        $expired = DocumentShare::firstOrCreate(
            ['document_id' => $proposal->id, 'committee_key' => 'cads'],
            ['shared_by' => $users['adviser']->id, 'note' => 'DEMO expired share; grants no current access.', 'source' => DocumentShare::SOURCE_ADMIN, 'request_id' => null, 'expires_at' => $this->historyAnchor->copy()->subDay()],
        );
        if (! $expired->wasRecentlyCreated) {
            $this->assertOwned('document_shares', $expired->id);
        }
        $this->track('document_shares', $expired->id);
    }

    /** @param array<string, User> $users */
    private function seedDocumentRequests(array $users): void
    {
        $budget = Document::where('hash', hash('sha256', 'demo-document-cfim-demo-budget-plan.txt'))->firstOrFail();

        // Filed through the same fields DocumentRequests::createRequest uses
        // (that service needs an HTTP session, unavailable to seeders).
        Carbon::setTestNow($this->historyAt(5, 2));
        $pending = DocumentRequest::firstOrCreate(
            ['subject' => '[DEMO] CHEAR requests the CFIM budget plan', 'kind' => DocumentRequest::KIND_REQUEST, 'from_committee_key' => 'chear', 'to_committee_key' => 'cfim'],
            ['type' => DocumentRequest::TYPE_DOCUMENT_ACCESS, 'requested_item' => 'DEMO CFIM Budget Plan 2026', 'created_by' => $users['chear.member']->id, 'purpose' => 'Demo: coordinate the joint orientation budget.', 'status' => DocumentRequest::STATUS_PENDING],
        );
        if (! $pending->wasRecentlyCreated) {
            $this->assertOwned('document_requests', $pending->id);
        }
        $this->track('document_requests', $pending->id);
        $this->recordFilingActivity($pending, null);
        if ($pending->wasRecentlyCreated) {
            DocumentRequests::notifyCommittee('cfim', new RequestReceived($pending->id, 'CHEAR', $pending->subject, $pending->requestedItemLabel()));
        }

        Carbon::setTestNow($this->historyAt(4, 2));
        $approved = DocumentRequest::firstOrCreate(
            ['subject' => '[DEMO] CHEAR requests CFIM templates', 'kind' => DocumentRequest::KIND_REQUEST, 'from_committee_key' => 'chear', 'to_committee_key' => 'cfim'],
            ['type' => DocumentRequest::TYPE_DOCUMENT_ACCESS, 'requested_item' => 'DEMO CFIM Budget Plan 2026', 'created_by' => $users['cross']->id, 'purpose' => 'Demo: reuse the approved template for CHEAR planning.', 'status' => DocumentRequest::STATUS_PENDING],
        );
        if (! $approved->wasRecentlyCreated) {
            $this->assertOwned('document_requests', $approved->id);
        }
        $this->track('document_requests', $approved->id);
        $this->recordFilingActivity($approved, null);
        if ($approved->isPending()) {
            Carbon::setTestNow($this->historyAt(4, 4));
            DocumentRequests::approve($users['cfim.head'], $approved->fresh(), [$budget->id], 'Demo approval: template shared for demonstration.');
        }

        Carbon::setTestNow($this->historyAt(3, 2));
        $declined = DocumentRequest::firstOrCreate(
            ['subject' => '[DEMO] CADS requests the CFIM budget plan', 'kind' => DocumentRequest::KIND_REQUEST, 'from_committee_key' => 'cads', 'to_committee_key' => 'cfim'],
            ['type' => DocumentRequest::TYPE_DOCUMENT_ACCESS, 'requested_item' => 'DEMO CFIM Budget Plan 2026', 'created_by' => $users['cads.member']->id, 'purpose' => 'Demo: curiosity about another committee ledger.', 'status' => DocumentRequest::STATUS_PENDING],
        );
        if (! $declined->wasRecentlyCreated) {
            $this->assertOwned('document_requests', $declined->id);
        }
        $this->track('document_requests', $declined->id);
        $this->recordFilingActivity($declined, null);
        if ($declined->isPending()) {
            Carbon::setTestNow($this->historyAt(3, 4));
            DocumentRequests::decline($users['cfim.head'], $declined->fresh(), 'Demo decline: ledgers stay with the owning committee for this demo.');
        }

        Carbon::setTestNow($this->historyAt(2, 2));
        $offer = DocumentRequest::firstOrCreate(
            ['subject' => '[DEMO] CFIM offers the budget plan to CHEAR', 'kind' => DocumentRequest::KIND_OFFER, 'from_committee_key' => 'cfim', 'to_committee_key' => 'chear'],
            ['type' => DocumentRequest::TYPE_DOCUMENT_ACCESS, 'created_by' => $users['cfim.member']->id, 'purpose' => 'Demo: CFIM proactively shares its template.', 'document_id' => $budget->id, 'status' => DocumentRequest::STATUS_PENDING],
        );
        if (! $offer->wasRecentlyCreated) {
            $this->assertOwned('document_requests', $offer->id);
        }
        $this->track('document_requests', $offer->id);
        $this->recordFilingActivity($offer, $budget->id);
        if ($offer->isPending()) {
            Carbon::setTestNow($this->historyAt(2, 4));
            DocumentRequests::acceptOffer($users['chear.head'], $offer->fresh(), 'Demo accept: useful for CHEAR planning.');
        }

        foreach (DocumentShare::whereIn('request_id', [$approved->id, $offer->id])->pluck('id') as $shareId) {
            $this->track('document_shares', $shareId);
        }
    }

    /** @param array<string, User> $users */
    private function seedSharedDocumentGrant(array $users): void
    {
        $document = Document::query()
            ->where('hash', hash('sha256', 'demo-document-cfim-demo-cfim-presentation-01.txt'))
            ->first();
        if ($document === null || ! $document->isApproved()) {
            return;
        }

        $existing = DocumentShare::query()
            ->where('document_id', $document->id)
            ->where('committee_key', 'cads')
            ->first();
        if ($existing !== null) {
            return;
        }

        Carbon::setTestNow($this->historyAnchor);
        $share = DocumentRequests::grantShare($document, 'cads', (int) $users['adviser']->id, [
            'source' => DocumentShare::SOURCE_ADMIN,
            'note' => 'DEMO / FICTIONAL document grant. Expires automatically.',
            'expires_at' => $this->historyAnchor->copy()->addMonths(4),
        ]);
        $this->track('document_shares', $share->id);
        $activity = DocumentActivity::create([
            'document_id' => $document->id,
            'user_id' => $users['adviser']->id,
            'action' => DocumentActivity::SHARED,
            'meta' => ['source' => 'client-demo-seed', 'share_id' => $share->id, 'committee_key' => 'cads'],
        ]);
        $this->track('document_activities', $activity->id);
    }

    private function recordFilingActivity(DocumentRequest $request, ?int $documentId): void
    {
        $exists = DocumentActivity::where('action', DocumentActivity::REQUESTED)
            ->where(function ($query) use ($request, $documentId): void {
                $query->where('document_id', $documentId)->orWhereJsonContains('meta->request_id', $request->id);
            })->exists();
        if (! $exists) {
            DocumentActivity::create([
                'document_id' => $documentId,
                'user_id' => $request->created_by,
                'action' => DocumentActivity::REQUESTED,
                'meta' => ['request_id' => $request->id, 'to' => $request->to_committee_key, 'source' => 'demo-seed'],
            ]);
        }
    }

    private function seedCms(User $editor): void
    {
        Carbon::setTestNow($this->historyAt(4, 10));
        $committees = array_values(array_filter(
            UimContent::defaultCommittees(),
            fn (array $committee): bool => in_array($committee['id'] ?? null, ['cfim', 'chear', 'cads'], true),
        ));
        foreach ($committees as &$committee) {
            $committee['name'] = 'DEMO / FICTIONAL '.strtoupper($committee['id']).' presentation committee';
            $committee['blurb'] = 'Synthetic public information for the client presentation.';
            $committee['google_form_url'] = null;
            $committee['head'] = array_merge($committee['head'] ?? [], [
                'name' => 'Demo '.strtoupper($committee['id']).' Project Head',
                'position' => 'Project Head',
                'photo' => '',
            ]);
            unset($committee['head']['contact_key']);
            foreach ($committee['members'] as $index => &$member) {
                $member['name'] = 'Demo '.strtoupper($committee['id']).' Member '.($index + 1);
                $member['photo'] = '';
                unset($member['contact_key']);
            }
            unset($member);
        }
        unset($committee);

        $payloads = [
            UimContent::KEY_COUNCIL => [
                'shortName' => 'DEMO CHS SC · UIM',
                'welcome' => 'DEMO / FICTIONAL public presentation content.',
                'title' => 'Synthetic Council Presentation',
                'tagline' => 'Fictional content for demonstration only',
                'email' => 'uim-demo@example.invalid',
                'address' => 'Fictional presentation setting',
                'heroBackground' => '',
                'logo' => '',
            ],
            UimContent::KEY_LEADERS => [
                ['role' => 'Adviser', 'name' => 'Demo Adviser', 'photo' => ''],
                ['role' => 'President', 'name' => 'Demo President', 'photo' => ''],
                ['role' => 'VP Internal Affairs', 'name' => 'Demo VP Internal', 'photo' => ''],
                ['role' => 'VP External Affairs', 'name' => 'Demo VP External', 'photo' => ''],
            ],
            UimContent::KEY_COMMITTEES => $committees,
            UimContent::KEY_FOOTER => ['note' => 'DEMO / FICTIONAL — synthetic public content for presentation.'],
            UimContent::KEY_NAVIGATION => [
                ['label' => 'DEMO Committees', 'href' => '#committees'],
                ['label' => 'DEMO Leadership', 'href' => '#leadership'],
                ['label' => 'DEMO Contact', 'href' => '#contact'],
            ],
        ];

        foreach ($payloads as $key => $published) {
            $draft = $published;
            if ($key === UimContent::KEY_FOOTER) {
                $draft = ['note' => 'DEMO DRAFT — fictional content awaiting presentation review.'];
            }

            $row = SiteContent::firstOrCreate(['key' => $key], [
                'draft' => $draft,
                'published' => $published,
                'updated_by' => $editor->id,
                'published_by' => $editor->id,
                'published_at' => now(),
            ]);
            if ($row->wasRecentlyCreated) {
                $this->track('site_contents', $row->id);
            }
        }
    }

    /** @param array<string, User> $users */
    private function seedGuestRequests(array $users): void
    {
        $service = app(GuestRequests::class);
        $deliveries = app(GuestDeliveries::class);

        Carbon::setTestNow($this->historyAt(5, 2));
        $pending = GuestRequest::firstOrCreate(
            ['google_response_id' => 'demo-seed-guest-chear-pending'],
            ['form_id' => 'demo-seed-form', 'committee_key' => 'chear', 'requester_name' => 'Demo Guest Visitor', 'requester_email' => 'demo.guest.pending@example.test', 'email_verified' => false, 'eligibility_status' => 'unverified', 'request_type' => 'assistance', 'details' => 'Demo guest request awaiting officer review.', 'submitted_at' => now()->subHours(5), 'raw_payload' => ['demo_seed' => true], 'source' => 'Demo seeder', 'status' => GuestRequest::PENDING_REVIEW],
        );
        if (! $pending->wasRecentlyCreated) {
            $this->assertOwned('guest_requests', $pending->id);
        }
        $this->track('guest_requests', $pending->id);
        GuestRequestActivity::firstOrCreate(
            ['guest_request_id' => $pending->id, 'action' => 'submitted'],
            ['actor_id' => null, 'from_status' => GuestRequest::PENDING_REVIEW, 'to_status' => GuestRequest::PENDING_REVIEW, 'notes' => 'Demo seed submission.'],
        );

        Carbon::setTestNow($this->historyAt(4, 2));
        $roster = CouncilRosterEntry::query()->where('email', 'demo.guest.approved@example.test')
            ->where('committee_key', 'chear')->first();
        if ($roster !== null) {
            $this->assertOwned('council_roster_entries', $roster->id);
        } else {
            $roster = CouncilRosterEntry::create(['email' => 'demo.guest.approved@example.test', 'committee_key' => 'chear', 'name' => 'Demo Verified Guest', 'active' => true]);
        }
        $this->track('council_roster_entries', $roster->id);
        $approved = GuestRequest::firstOrCreate(
            ['google_response_id' => 'demo-seed-guest-chear-approved'],
            ['form_id' => 'demo-seed-form', 'committee_key' => 'chear', 'requester_name' => 'Demo Verified Guest', 'requester_email' => 'demo.guest.approved@example.test', 'email_verified' => true, 'eligibility_status' => 'verified', 'request_type' => 'document', 'details' => 'Demo verified guest requesting the CHEAR event proposal.', 'submitted_at' => now()->subDays(2), 'raw_payload' => ['demo_seed' => true], 'source' => 'Demo seeder', 'status' => GuestRequest::PENDING_REVIEW],
        );
        if (! $approved->wasRecentlyCreated) {
            $this->assertOwned('guest_requests', $approved->id);
        }
        $this->track('guest_requests', $approved->id);
        $approved = $approved->fresh();
        if ((int) $approved->roster_entry_id !== (int) $roster->id) {
            $approved->update(['roster_entry_id' => $roster->id, 'eligibility_status' => 'verified']);
            $approved = $approved->fresh();
        }
        $head = $users['chear.head'];
        $officer = $users['chear.officer'];
        if ($approved->status === GuestRequest::PENDING_REVIEW && $approved->reviewer_id === null) {
            Carbon::setTestNow($this->historyAt(4, 3));
            $service->transition($approved, $head, ['action' => 'claim', 'notes' => 'Demo: claimed for review.']);
            $approved = $approved->fresh();
        }
        if ($approved->status === GuestRequest::PENDING_REVIEW) {
            Carbon::setTestNow($this->historyAt(4, 4));
            $service->transition($approved, $head, ['action' => 'forward', 'approval_assignee_id' => $officer->id, 'notes' => 'Demo: forwarded for final approval.']);
            $approved = $approved->fresh();
        }
        if ($approved->status === GuestRequest::PENDING_APPROVAL) {
            Carbon::setTestNow($this->historyAt(4, 5));
            $service->transition($approved, $officer, ['action' => 'approve', 'notes' => 'Demo: approved for demonstration.']);
            $approved = $approved->fresh();
        }
        if ($approved->status === GuestRequest::APPROVED && $approved->deliveryGrants()->count() === 0) {
            $proposal = Document::where('hash', hash('sha256', 'demo-document-chear-demo-event-proposal.png'))->firstOrFail();
            $deliveries->queue($approved, $officer, $proposal->id);
        }
        foreach ($approved->deliveryGrants()->pluck('id') as $grantId) {
            $this->track('guest_delivery_grants', $grantId);
        }
        foreach (GuestDeliveryAttempt::whereIn('guest_delivery_grant_id', $approved->deliveryGrants()->pluck('id'))->pluck('id') as $attemptId) {
            $this->track('guest_delivery_attempts', $attemptId);
        }

        Carbon::setTestNow($this->historyAt(3, 2));
        $rejected = GuestRequest::firstOrCreate(
            ['google_response_id' => 'demo-seed-guest-cads-rejected'],
            ['form_id' => 'demo-seed-form', 'committee_key' => 'cads', 'requester_name' => 'Demo CADS Guest', 'requester_email' => 'demo.guest.rejected@example.test', 'email_verified' => false, 'eligibility_status' => 'unverified', 'request_type' => 'document', 'details' => 'Demo guest request that will be rejected for demonstration.', 'submitted_at' => now()->subDays(3), 'raw_payload' => ['demo_seed' => true], 'source' => 'Demo seeder', 'status' => GuestRequest::PENDING_REVIEW],
        );
        if (! $rejected->wasRecentlyCreated) {
            $this->assertOwned('guest_requests', $rejected->id);
        }
        $this->track('guest_requests', $rejected->id);
        $rejected = $rejected->fresh();
        if ($rejected->status === GuestRequest::PENDING_REVIEW && $rejected->reviewer_id === null) {
            Carbon::setTestNow($this->historyAt(3, 3));
            $service->transition($rejected, $users['cads.head'], ['action' => 'claim', 'notes' => 'Demo: claimed for review.']);
            $rejected = $rejected->fresh();
        }
        if ($rejected->status === GuestRequest::PENDING_REVIEW) {
            Carbon::setTestNow($this->historyAt(3, 4));
            $service->transition($rejected, $users['cads.head'], ['action' => 'reject', 'notes' => 'Demo: rejected because the demo request lacks details.']);
        }
    }
}
