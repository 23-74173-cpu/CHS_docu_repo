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
use App\Models\GuestDeliveryAttempt;
use App\Models\GuestRequest;
use App\Models\GuestRequestActivity;
use App\Models\User;
use App\Models\UserCommitteeAssignment;
use App\Notifications\RequestReceived;
use App\Services\CommitteeImports;
use App\Services\CommitteeRequests;
use App\Services\DocumentRequests;
use App\Services\DocumentWorkflow;
use App\Services\GuestDeliveries;
use App\Services\GuestRequests;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use LogicException;

/**
 * Local-only demonstration dataset (localhost + isolated test runs).
 *
 * - Refuses every environment except local/testing and every database
 *   except the local chs_uim / chs_uim_test databases.
 * - Idempotent: every row is keyed (updateOrCreate / firstOrCreate) and
 *   workflow transitions only advance when the current state allows them,
 *   so re-running never duplicates rows or corrupts states.
 * - Additive only: existing users and records are never modified or
 *   deleted. Every created row id is recorded in a local manifest for
 *   `demo:remove`.
 * - All content is fictional (reserved .test addresses, [DEMO] subjects).
 *   The simulated import uses a demo form id and is never sent anywhere.
 */
class DemoDataSeeder extends Seeder
{
    /** @var array<string, array<int>> */
    private array $manifest = [];

    public function run(): void
    {
        self::ensureDemoEnvironment();

        $password = (string) config('demo.password');
        if (strlen($password) < 8) {
            throw new LogicException('Set a DEMO_PASSWORD of at least 8 characters in your local .env before seeding demo data.');
        }

        DB::transaction(function () use ($password): void {
            $users = $this->seedUsers($password);
            $this->seedAuthorities($users);
            $this->seedCommitteeRequests($users);
            $this->seedSimulatedImport();
            $this->seedDocuments($users);
            $this->seedDocumentRequests($users);
            $this->seedGuestRequests($users);
        });

        $this->writeManifest();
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

        return in_array($environment, ['local', 'testing'], true)
            && ($unifiedPhpunit || in_array($database, ['chs_uim', 'chs_uim_test'], true));
    }

    public static function ensureDemoEnvironment(): void
    {
        $database = (string) DB::connection()->getDatabaseName();

        if (! self::allowedEnvironment((string) app()->environment(), $database)
            || $database !== config('database.connections.mysql.database')
            || DB::selectOne('SELECT DATABASE() AS name')->name !== $database) {
            throw new LogicException('Demo data may only be seeded on localhost or a guarded disposable test schema.');
        }
    }

    private function email(string $local): string
    {
        return $local.'@'.config('demo.email_domain', 'example.test');
    }

    private function track(string $table, int|string $id): void
    {
        // Keep the raw key. Casting a UUID to int mangles it (PHP parses the
        // leading digits as scientific notation, yielding PHP_INT_MAX), which
        // then breaks the strict-SQL delete in `demo:remove`.
        $this->manifest[$table][] = $id;
        $this->manifest[$table] = array_values(array_unique($this->manifest[$table]));
    }

    private function writeManifest(): void
    {
        $path = (string) config('demo.manifest_path');
        $existing = is_file($path) ? json_decode((string) file_get_contents($path), true) ?? [] : [];
        foreach ($this->manifest as $table => $ids) {
            $existing[$table] = array_values(array_unique(array_merge($existing[$table] ?? [], $ids)));
        }
        if (file_put_contents($path, json_encode($existing, JSON_PRETTY_PRINT)) === false) {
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
            $definitions[$committee.'.head'] = ['Demo '.strtoupper($committee).' Project Head', $this->email("demo.{$committee}.head"), User::ROLE_MEMBER, null, null, [[$committee, 'Project Head']]];
            $definitions[$committee.'.officer'] = ['Demo '.strtoupper($committee).' Facilitating Officer', $this->email("demo.{$committee}.officer"), User::ROLE_MEMBER, null, null, [[$committee, 'Facilitating Officer']]];
        }
        $definitions['cross'] = ['Demo Cross-Committee Member', $this->email('demo.cross'), User::ROLE_MEMBER, null, null, [['cfim', 'Member'], ['chear', 'Member']]];

        $users = [];
        foreach ($definitions as $key => [$name, $email, $role, $adminRole, $adminPosition, $assignments]) {
            $user = User::updateOrCreate(['email' => $email], [
                'name' => $name,
                'password' => Hash::make($password),
                'role' => $role,
                'admin_role' => $adminRole,
                'admin_position' => $adminPosition,
                'committee_key' => $assignments[0][0] ?? null,
                'position' => $assignments[0][1] ?? null,
            ]);
            $this->track('users', $user->id);
            foreach ($assignments as [$committeeKey, $position]) {
                $assignment = UserCommitteeAssignment::updateOrCreate(
                    ['user_id' => $user->id, 'committee_key' => $committeeKey, 'position' => $position],
                    ['active' => true],
                );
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
            $review = CommitteeWorkflowAuthority::updateOrCreate(
                ['committee_key' => $committee, 'stage' => CommitteeWorkflowAuthority::STAGE_REVIEW, 'user_id' => $users[$committee.'.head']->id],
                ['active' => true],
            );
            $approval = CommitteeWorkflowAuthority::updateOrCreate(
                ['committee_key' => $committee, 'stage' => CommitteeWorkflowAuthority::STAGE_APPROVAL, 'user_id' => $users[$committee.'.officer']->id],
                ['active' => true],
            );
            $this->track('committee_workflow_authorities', $review->id);
            $this->track('committee_workflow_authorities', $approval->id);
        }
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
            'fresh' => 'Demo {abbr} request awaiting review',
            'review' => 'Demo {abbr} request under Project Head review',
            'approval' => 'Demo {abbr} request awaiting final decision',
            'approved' => 'Demo {abbr} approved request',
            'declined' => 'Demo {abbr} declined request',
        ];

        foreach (['cfim', 'chear', 'cads'] as $committee) {
            [$kind, $payload] = $kinds[$committee];
            $member = $users[$committee.'.member'];
            $head = $users[$committee.'.head'];
            $officer = $users[$committee.'.officer'];
            foreach (array_keys($subjects) as $index => $state) {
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
                        'workflow_stage' => CommitteeRequest::STAGE_SUBMITTED,
                    ],
                );
                $this->track('committee_requests', $request->id);
                CommitteeRequestActivity::firstOrCreate(
                    ['committee_request_id' => $request->id, 'action' => CommitteeRequestActivity::ACTION_SUBMITTED],
                    ['user_id' => $member->id, 'meta' => ['source' => 'demo-seed']],
                );

                $request = $request->fresh();
                if (in_array($state, ['review', 'approval', 'approved', 'declined'], true) && $request->isInStage(CommitteeRequest::STAGE_SUBMITTED) && $request->assigned_to === null) {
                    CommitteeRequests::claimReview($request, $head);
                    $request = $request->fresh();
                }
                if (in_array($state, ['approval', 'approved', 'declined'], true) && $request->isInStage(CommitteeRequest::STAGE_REVIEW)) {
                    CommitteeRequests::completeReview($request, $head, $officer->id, 'Demo review: the submission is complete and eligible.', $state === 'declined' ? 'decline' : 'approve');
                    $request = $request->fresh();
                }
                if ($state === 'approved' && $request->isInStage(CommitteeRequest::STAGE_APPROVAL)) {
                    CommitteeRequests::recordFinalDecision($request, $officer, CommitteeRequest::STATUS_APPROVED, 'Demo decision: approved for demonstration.');
                }
                if ($state === 'declined' && $request->isInStage(CommitteeRequest::STAGE_APPROVAL)) {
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
                Storage::disk('documents')->put($path, $file['body']);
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
        $this->track('committee_requests', $request->id);
        if ($receipt = CommitteeImportReceipt::where('committee_request_id', $request->id)->first()) {
            $this->track('committee_import_receipts', $receipt->id);
        }
        if (! str_starts_with((string) $request->subject, '[DEMO]')) {
            $request->update(['subject' => '[DEMO] Simulated Google Forms import — CFIM']);
        }
    }

    /** @param array<string, User> $users */
    private function seedDocuments(array $users): void
    {
        $specs = [
            ['cfim', 'DEMO CFIM Budget Plan 2026', 'demo-budget-plan.txt', 'text/plain', "Fictional CFIM budget plan for demonstration only.\n", 'approved'],
            ['chear', 'DEMO CHEAR Event Proposal', 'demo-event-proposal.png', 'image/png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aN1cAAAAASUVORK5CYII='), 'approved'],
            ['cads', 'DEMO CADS Tracker Export', 'demo-tracker-export.csv', 'text/csv', "title,status\nDemo documentation drive,draft\n", 'approved'],
            ['cfim', 'DEMO CFIM Restricted Ledger', 'demo-restricted-ledger.txt', 'text/plain', "Fictional restricted ledger. Admin sharing only.\n", 'approved', true],
            ['chear', 'DEMO CHEAR Draft Guidelines', 'demo-draft-guidelines.txt', 'text/plain', "Fictional draft awaiting Project Head review.\n", 'pending_review'],
            ['cads', 'DEMO CADS Working Notes', 'demo-working-notes.txt', 'text/plain', "Fictional working notes (draft).\n", 'draft'],
        ];

        foreach ($specs as $spec) {
            [$committee, $title, $filename, $mime, $body, $target] = $spec;
            $restricted = $spec[6] ?? false;
            $uploader = $users[$committee.'.member'];
            $hash = hash('sha256', 'demo-document-'.$committee.'-'.$filename);
            $document = Document::withTrashed()->firstOrCreate(['hash' => $hash], [
                'committee_key' => $committee,
                'uploaded_by' => $uploader->id,
                'title' => $title,
                'description' => 'Fictional demonstration document. No real council data.',
                'original_name' => $filename,
                'stored_path' => 'demo/'.$filename,
                'mime_type' => $mime,
                'size' => strlen($body),
                'restricted' => $restricted,
                'status' => DocumentStatus::Draft->value,
            ]);
            $this->track('documents', $document->id);
            if (! Storage::disk('documents')->exists($document->stored_path)) {
                Storage::disk('documents')->put($document->stored_path, $body);
            }
            $this->manifest['demo_files'][] = $document->stored_path;

            $document = $document->fresh();
            $head = $users[$committee.'.head'];
            $officer = $users[$committee.'.officer'];
            $status = $document->statusEnum();
            if (in_array($target, ['pending_review', 'approved'], true) && $status === DocumentStatus::Draft) {
                DocumentWorkflow::submit($uploader, $document);
                $document = $document->fresh();
            }
            if ($target === 'approved' && $document->statusEnum() === DocumentStatus::PendingReview) {
                DocumentWorkflow::forwardToApproval($head, $document, 'Demo review: ready for final approval.');
                $document = $document->fresh();
            }
            if ($target === 'approved' && $document->statusEnum() === DocumentStatus::PendingApproval) {
                DocumentWorkflow::approve($officer, $document, 'Demo approval for demonstration.');
            }
        }

        // Expired share example on a pair no request flow grants: visible in
        // history, grants nothing. Looked up exactly like grantShare does.
        $proposal = Document::where('hash', hash('sha256', 'demo-document-chear-demo-event-proposal.png'))->firstOrFail();
        $expired = DocumentShare::firstOrCreate(
            ['document_id' => $proposal->id, 'committee_key' => 'cads'],
            ['shared_by' => $users['adviser']->id, 'note' => 'Demo expired share', 'source' => DocumentShare::SOURCE_ADMIN, 'request_id' => null, 'expires_at' => now()->subDay()],
        );
        $this->track('document_shares', $expired->id);
    }

    /** @param array<string, User> $users */
    private function seedDocumentRequests(array $users): void
    {
        $budget = Document::where('hash', hash('sha256', 'demo-document-cfim-demo-budget-plan.txt'))->firstOrFail();

        // Filed through the same fields DocumentRequests::createRequest uses
        // (that service needs an HTTP session, unavailable to seeders).
        $pending = DocumentRequest::firstOrCreate(
            ['subject' => '[DEMO] CHEAR requests the CFIM budget plan', 'kind' => DocumentRequest::KIND_REQUEST, 'from_committee_key' => 'chear', 'to_committee_key' => 'cfim'],
            ['type' => DocumentRequest::TYPE_DOCUMENT_ACCESS, 'requested_item' => 'DEMO CFIM Budget Plan 2026', 'created_by' => $users['chear.member']->id, 'purpose' => 'Demo: coordinate the joint orientation budget.', 'status' => DocumentRequest::STATUS_PENDING],
        );
        $this->track('document_requests', $pending->id);
        $this->recordFilingActivity($pending, null);
        if ($pending->wasRecentlyCreated) {
            DocumentRequests::notifyCommittee('cfim', new RequestReceived($pending->id, 'CHEAR', $pending->subject, $pending->requestedItemLabel()));
        }

        $approved = DocumentRequest::firstOrCreate(
            ['subject' => '[DEMO] CHEAR requests CFIM templates', 'kind' => DocumentRequest::KIND_REQUEST, 'from_committee_key' => 'chear', 'to_committee_key' => 'cfim'],
            ['type' => DocumentRequest::TYPE_DOCUMENT_ACCESS, 'requested_item' => 'DEMO CFIM Budget Plan 2026', 'created_by' => $users['cross']->id, 'purpose' => 'Demo: reuse the approved template for CHEAR planning.', 'status' => DocumentRequest::STATUS_PENDING],
        );
        $this->track('document_requests', $approved->id);
        $this->recordFilingActivity($approved, null);
        if ($approved->isPending()) {
            DocumentRequests::approve($users['cfim.head'], $approved->fresh(), [$budget->id], 'Demo approval: template shared for demonstration.');
        }

        $declined = DocumentRequest::firstOrCreate(
            ['subject' => '[DEMO] CADS requests the CFIM budget plan', 'kind' => DocumentRequest::KIND_REQUEST, 'from_committee_key' => 'cads', 'to_committee_key' => 'cfim'],
            ['type' => DocumentRequest::TYPE_DOCUMENT_ACCESS, 'requested_item' => 'DEMO CFIM Budget Plan 2026', 'created_by' => $users['cads.member']->id, 'purpose' => 'Demo: curiosity about another committee ledger.', 'status' => DocumentRequest::STATUS_PENDING],
        );
        $this->track('document_requests', $declined->id);
        $this->recordFilingActivity($declined, null);
        if ($declined->isPending()) {
            DocumentRequests::decline($users['cfim.head'], $declined->fresh(), 'Demo decline: ledgers stay with the owning committee for this demo.');
        }

        $offer = DocumentRequest::firstOrCreate(
            ['subject' => '[DEMO] CFIM offers the budget plan to CHEAR', 'kind' => DocumentRequest::KIND_OFFER, 'from_committee_key' => 'cfim', 'to_committee_key' => 'chear'],
            ['type' => DocumentRequest::TYPE_DOCUMENT_ACCESS, 'created_by' => $users['cfim.member']->id, 'purpose' => 'Demo: CFIM proactively shares its template.', 'document_id' => $budget->id, 'status' => DocumentRequest::STATUS_PENDING],
        );
        $this->track('document_requests', $offer->id);
        $this->recordFilingActivity($offer, $budget->id);
        if ($offer->isPending()) {
            DocumentRequests::acceptOffer($users['chear.head'], $offer->fresh(), 'Demo accept: useful for CHEAR planning.');
        }

        foreach (DocumentShare::whereIn('request_id', [$approved->id, $offer->id])->pluck('id') as $shareId) {
            $this->track('document_shares', $shareId);
        }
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

    /** @param array<string, User> $users */
    private function seedGuestRequests(array $users): void
    {
        $service = app(GuestRequests::class);
        $deliveries = app(GuestDeliveries::class);

        $pending = GuestRequest::firstOrCreate(
            ['google_response_id' => 'demo-seed-guest-chear-pending'],
            ['form_id' => 'demo-seed-form', 'committee_key' => 'chear', 'requester_name' => 'Demo Guest Visitor', 'requester_email' => 'demo.guest.pending@example.test', 'email_verified' => false, 'eligibility_status' => 'unverified', 'request_type' => 'assistance', 'details' => 'Demo guest request awaiting officer review.', 'submitted_at' => now()->subHours(5), 'raw_payload' => ['demo_seed' => true], 'source' => 'Demo seeder', 'status' => GuestRequest::PENDING_REVIEW],
        );
        $this->track('guest_requests', $pending->id);
        GuestRequestActivity::firstOrCreate(
            ['guest_request_id' => $pending->id, 'action' => 'submitted'],
            ['actor_id' => null, 'from_status' => GuestRequest::PENDING_REVIEW, 'to_status' => GuestRequest::PENDING_REVIEW, 'notes' => 'Demo seed submission.'],
        );

        $roster = CouncilRosterEntry::updateOrCreate(
            ['email' => 'demo.guest.approved@example.test', 'committee_key' => 'chear'],
            ['name' => 'Demo Verified Guest', 'active' => true],
        );
        $this->track('council_roster_entries', $roster->id);
        $approved = GuestRequest::firstOrCreate(
            ['google_response_id' => 'demo-seed-guest-chear-approved'],
            ['form_id' => 'demo-seed-form', 'committee_key' => 'chear', 'requester_name' => 'Demo Verified Guest', 'requester_email' => 'demo.guest.approved@example.test', 'email_verified' => true, 'eligibility_status' => 'verified', 'request_type' => 'document', 'details' => 'Demo verified guest requesting the CHEAR event proposal.', 'submitted_at' => now()->subDays(2), 'raw_payload' => ['demo_seed' => true], 'source' => 'Demo seeder', 'status' => GuestRequest::PENDING_REVIEW],
        );
        $this->track('guest_requests', $approved->id);
        $approved = $approved->fresh();
        if ((int) $approved->roster_entry_id !== (int) $roster->id) {
            $approved->update(['roster_entry_id' => $roster->id, 'eligibility_status' => 'verified']);
            $approved = $approved->fresh();
        }
        $head = $users['chear.head'];
        $officer = $users['chear.officer'];
        if ($approved->status === GuestRequest::PENDING_REVIEW && $approved->reviewer_id === null) {
            $service->transition($approved, $head, ['action' => 'claim', 'notes' => 'Demo: claimed for review.']);
            $approved = $approved->fresh();
        }
        if ($approved->status === GuestRequest::PENDING_REVIEW) {
            $service->transition($approved, $head, ['action' => 'forward', 'approval_assignee_id' => $officer->id, 'notes' => 'Demo: forwarded for final approval.']);
            $approved = $approved->fresh();
        }
        if ($approved->status === GuestRequest::PENDING_APPROVAL) {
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

        $rejected = GuestRequest::firstOrCreate(
            ['google_response_id' => 'demo-seed-guest-cads-rejected'],
            ['form_id' => 'demo-seed-form', 'committee_key' => 'cads', 'requester_name' => 'Demo CADS Guest', 'requester_email' => 'demo.guest.rejected@example.test', 'email_verified' => false, 'eligibility_status' => 'unverified', 'request_type' => 'document', 'details' => 'Demo guest request that will be rejected for demonstration.', 'submitted_at' => now()->subDays(3), 'raw_payload' => ['demo_seed' => true], 'source' => 'Demo seeder', 'status' => GuestRequest::PENDING_REVIEW],
        );
        $this->track('guest_requests', $rejected->id);
        $rejected = $rejected->fresh();
        if ($rejected->status === GuestRequest::PENDING_REVIEW && $rejected->reviewer_id === null) {
            $service->transition($rejected, $users['cads.head'], ['action' => 'claim', 'notes' => 'Demo: claimed for review.']);
            $rejected = $rejected->fresh();
        }
        if ($rejected->status === GuestRequest::PENDING_REVIEW) {
            $service->transition($rejected, $users['cads.head'], ['action' => 'reject', 'notes' => 'Demo: rejected because the demo request lacks details.']);
        }
    }
}
