<?php

namespace Database\Seeders;

use App\Enums\DocumentStatus;
use App\Models\CommitteeRequest;
use App\Models\CouncilRosterEntry;
use App\Models\Document;
use App\Models\DocumentRequest;
use App\Models\DocumentShare;
use App\Models\GuestRequest;
use App\Models\User;
use App\Models\UserCommitteeAssignment;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use LogicException;

/**
 * Opt-in, local-only synthetic data for reviewing UIM visual treatments.
 * This seeder is intentionally not registered in DatabaseSeeder.
 */
class VisualReviewSeeder extends Seeder
{
    private const COMMITTEES = ['cfim', 'chear', 'cads'];

    /** @var array<string, User> */
    private array $members = [];

    /** @var array<string, Document> */
    private array $documents = [];

    public function run(): void
    {
        $this->assertApprovedTarget();

        Notification::fake();
        Mail::fake();

        DB::transaction(function (): void {
            $this->seedAccounts();
            $this->seedDocuments();
            $this->seedCommitteeRequests();
            $this->seedDocumentRequests();
            $this->seedRosterAndGuestRequests();
        });

        $this->command?->info('VisualReviewSeeder defines 45 documents, 25 committee requests, 21 document access requests/offers, 18 guest requests, 16 member accounts, and 12 council roster entries.');
    }

    private function assertApprovedTarget(): void
    {
        $explicitOptIn = getenv('UIM_LOCAL_REVIEW_DB');

        if (! app()->environment('local')
            || config('database.default') !== 'mysql'
            || config('database.connections.mysql.host') !== '127.0.0.1'
            || config('database.connections.mysql.url')
            || config('database.connections.mysql.unix_socket')
            || ! is_string($explicitOptIn)
            || $explicitOptIn === ''
        ) {
            throw new LogicException('VisualReviewSeeder requires local MySQL at 127.0.0.1 and an exact UIM_LOCAL_REVIEW_DB opt-in for a non-test database.');
        }

        $connection = DB::connection();
        $databaseName = $connection->getDatabaseName();
        $liveDatabaseName = DB::selectOne('SELECT DATABASE() AS database_name')?->database_name;

        if ($connection->getDriverName() !== 'mysql'
            || $explicitOptIn !== $databaseName
            || $liveDatabaseName !== $databaseName
            || $databaseName === 'chs_uim_test'
            || str_starts_with($databaseName, 'test_uim_')) {
            throw new LogicException('VisualReviewSeeder requires local MySQL at 127.0.0.1 and an exact UIM_LOCAL_REVIEW_DB opt-in for a non-test database.');
        }
    }

    private function seedAccounts(): void
    {
        $definitions = [
            ['cfim-01', 'CFIM', 'Project Head'],
            ['cfim-02', 'CFIM', 'Facilitating Officer'],
            ['cfim-03', 'CFIM', 'Secretariat'],
            ['cfim-04', 'CFIM', 'Member'],
            ['chear-01', 'CHEAR', 'Project Head'],
            ['chear-02', 'CHEAR', 'Facilitating Officer'],
            ['chear-03', 'CHEAR', 'Secretariat'],
            ['chear-04', 'CHEAR', 'Member'],
            ['cads-01', 'CADS', 'Project Head'],
            ['cads-02', 'CADS', 'Facilitating Officer'],
            ['cads-03', 'CADS', 'Secretariat'],
            ['cads-04', 'CADS', 'Member'],
            ['multi-01', 'CFIM', 'Member'],
            ['unassigned-01', null, null],
            ['unassigned-02', null, null],
            ['unassigned-03', null, null],
        ];

        foreach ($definitions as [$key, $committee, $position]) {
            $email = "visual.{$key}@example.test";
            $name = '[Visual] '.Str::of($key)->replace('-', ' ')->title();
            $existing = User::query()->where('email', $email)->first();

            if ($existing && ! str_starts_with($existing->name, '[Visual] ')) {
                throw new LogicException('A visual-review account identifier is already owned by a non-visual account.');
            }

            $member = $existing ?? User::query()->create([
                'name' => (string) $name,
                'email' => $email,
                'password' => Hash::make(Str::random(64)),
                'role' => User::ROLE_MEMBER,
                'committee_key' => $committee ? strtolower($committee) : null,
                'position' => $position,
            ]);

            if ($committee !== null && $position !== null) {
                UserCommitteeAssignment::query()->firstOrCreate([
                    'user_id' => $member->id,
                    'committee_key' => strtolower($committee),
                    'position' => $position,
                ], ['active' => true]);

                if ($key === 'multi-01') {
                    UserCommitteeAssignment::query()->firstOrCreate([
                        'user_id' => $member->id,
                        'committee_key' => 'chear',
                        'position' => 'Member',
                    ], ['active' => true]);
                }
            }

            $this->members[$key] = $member;
        }
    }

    private function seedDocuments(): void
    {
        $statuses = DocumentStatus::cases();
        $extensions = [
            ['pdf', 'application/pdf'],
            ['txt', 'text/plain'],
            ['csv', 'text/csv'],
        ];

        for ($index = 1; $index <= 45; $index++) {
            $committee = self::COMMITTEES[($index - 1) % count(self::COMMITTEES)];
            $status = $statuses[($index - 1) % count($statuses)];
            [$extension, $mimeType] = $extensions[($index - 1) % count($extensions)];
            $filename = sprintf('visual-document-%02d.%s', $index, $extension);
            $path = 'visual-review/'.$filename;
            $contents = "[Visual] Fictional review fixture {$index}\n".str_repeat('Synthetic review content. ', $index * 12);
            $hash = hash('sha256', $contents);

            $disk = Storage::disk('documents');
            if ($disk->exists($path)) {
                if (! hash_equals($hash, hash('sha256', $disk->get($path)))) {
                    throw new LogicException('A visual-review storage path already contains different data.');
                }
            } elseif (! $disk->put($path, $contents)) {
                throw new LogicException('Could not write a synthetic visual-review document to private storage.');
            }

            $title = sprintf('[Visual] %s planning record %02d', strtoupper($committee), $index);
            $existing = Document::withTrashed()->where('hash', $hash)->first();
            if ($existing && $existing->title !== $title) {
                throw new LogicException('A visual-review document fingerprint is already owned by another record.');
            }

            $document = $existing ?? Document::query()->create([
                'committee_key' => $committee,
                'uploaded_by' => $this->memberFor($committee, 'Member')->id,
                'title' => $title,
                'description' => 'Fictional [Visual] review data; contains no real council information.',
                'original_name' => $filename,
                'stored_path' => $path,
                'mime_type' => $mimeType,
                'size' => strlen($contents),
                'hash' => $hash,
                'restricted' => $index % 11 === 0,
                'status' => $status->value,
            ]);

            $this->documents[$index] = $document;
        }

        $this->seedDocumentShares();
    }

    private function seedDocumentShares(): void
    {
        $shareSpecs = [
            [5, 'cads', null], [11, 'cfim', now()->addDays(5)], [17, 'chear', null],
            [23, 'cads', now()->addDays(2)], [29, 'cfim', now()->subDay()],
            [35, 'cfim', now()->subDays(4)], [41, 'cads', now()->subDays(12)],
            [5, 'chear', now()->addDays(3)],
        ];

        foreach ($shareSpecs as $offset => [$documentIndex, $committee, $expiresAt]) {
            $document = $this->documents[$documentIndex];
            $existing = DocumentShare::query()
                ->where('document_id', $document->id)
                ->where('committee_key', $committee)
                ->first();

            if ($existing) {
                if (! str_starts_with((string) $existing->note, '[Visual]')) {
                    throw new LogicException('A visual-review share key is already used by a non-visual share.');
                }

                continue;
            }

            DocumentShare::query()->create([
                'document_id' => $document->id,
                'committee_key' => $committee,
                'shared_by' => $this->members['cfim-02']->id,
                'note' => '[Visual] Synthetic review share '.($offset + 1),
                'expires_at' => $expiresAt,
                'source' => DocumentShare::SOURCE_ADMIN,
            ]);
        }
    }

    private function seedCommitteeRequests(): void
    {
        $items = [
            ['pending', CommitteeRequest::STAGE_SUBMITTED, 5],
            ['pending', CommitteeRequest::STAGE_REVIEW, 5],
            ['pending', CommitteeRequest::STAGE_APPROVAL, 4],
            ['approved', null, 6],
            ['declined', null, 3],
            ['cancelled', null, 2],
        ];
        $index = 0;

        foreach ($items as [$status, $stage, $count]) {
            for ($withinStatus = 0; $withinStatus < $count; $withinStatus++) {
                $index++;
                $committee = self::COMMITTEES[($index - 1) % count(self::COMMITTEES)];
                $member = $this->memberFor($committee, 'Member');
                $head = $this->memberFor($committee, 'Project Head');
                $officer = $this->memberFor($committee, 'Facilitating Officer');
                $approved = $status === CommitteeRequest::STATUS_APPROVED;
                $completed = $approved && $withinStatus >= 3;
                $overdue = $status === CommitteeRequest::STATUS_PENDING && in_array($index, [3, 7, 14], true);
                $createdAt = now()->subDays(($index * 13) % 365);
                $submissionKey = sprintf('visual-review-%03d', $index);
                $payload = [
                    'requesting_officer' => $member->name,
                    'org' => '[Visual] Synthetic Student Organization',
                    'request_type' => 'Visual review fixture',
                    'amount' => 1200 + ($index * 125),
                    'description' => '[Visual] Fictional committee request for UI review.',
                ];
                $values = [
                    'committee_key' => $committee,
                    'kind' => CommitteeRequest::KIND_FUNDS,
                    'source' => CommitteeRequest::SOURCE_INTERNAL,
                    'created_by' => $member->id,
                    'subject' => sprintf('[Visual] %s request %02d', strtoupper($committee), $index),
                    'payload' => $payload,
                    'status' => $status,
                    'workflow_stage' => $stage,
                    'assigned_to' => $stage === CommitteeRequest::STAGE_REVIEW ? $head->id : null,
                    'reviewed_by' => $stage === CommitteeRequest::STAGE_APPROVAL ? $head->id : null,
                    'reviewed_at' => $stage === CommitteeRequest::STAGE_APPROVAL ? $createdAt->copy()->addDay() : null,
                    'approval_assignee_id' => $stage === CommitteeRequest::STAGE_APPROVAL ? $officer->id : null,
                    'approval_position_snapshot' => $stage === CommitteeRequest::STAGE_APPROVAL ? 'Facilitating Officer' : null,
                    'decided_by' => in_array($status, ['approved', 'declined'], true) ? $officer->id : null,
                    'decided_at' => in_array($status, ['approved', 'declined'], true) ? $createdAt->copy()->addDays(2) : null,
                    'response_note' => in_array($status, ['approved', 'declined'], true) ? '[Visual] Fictional decision note.' : null,
                    'due_at' => $overdue ? now()->subDays(2) : now()->addDays(14),
                    'completed_at' => $completed ? $createdAt->copy()->addDays(4) : null,
                    'resolution_notes' => $completed ? '[Visual] Synthetic completion record.' : null,
                    'created_at' => $createdAt,
                    'updated_at' => $createdAt,
                ];

                $request = CommitteeRequest::query()->firstOrCreate(['submission_key' => $submissionKey], $values);
                if ($request->wasRecentlyCreated) {
                    $request->created_at = $createdAt;
                    $request->updated_at = $createdAt;
                    $request->saveQuietly();
                }
            }
        }
    }

    private function seedDocumentRequests(): void
    {
        $statuses = [
            DocumentRequest::STATUS_PENDING,
            DocumentRequest::STATUS_APPROVED,
            DocumentRequest::STATUS_DECLINED,
            DocumentRequest::STATUS_CANCELLED,
        ];

        for ($index = 1; $index <= 21; $index++) {
            $status = $statuses[($index - 1) % count($statuses)];
            $from = self::COMMITTEES[($index - 1) % count(self::COMMITTEES)];
            $to = self::COMMITTEES[$index % count(self::COMMITTEES)];
            $member = $this->memberFor($from, 'Member');
            $kind = $index % 2 === 0 ? DocumentRequest::KIND_OFFER : DocumentRequest::KIND_REQUEST;
            $approvedDocumentIndexes = [5, 11, 17, 23, 29, 35, 41];
            $document = $this->documents[$approvedDocumentIndexes[($index - 1) % count($approvedDocumentIndexes)]];
            $subject = sprintf('[Visual] %s %s %02d', strtoupper($from), $kind === 'offer' ? 'offers a record' : 'requests a record', $index);
            $createdAt = now()->subDays(($index * 17) % 365);
            $values = [
                'kind' => $kind,
                'type' => DocumentRequest::TYPE_DOCUMENT_ACCESS,
                'requested_item' => '[Visual] Synthetic planning record',
                'from_committee_key' => $from,
                'to_committee_key' => $to,
                'created_by' => $member->id,
                'subject' => $subject,
                'purpose' => '[Visual] Fictional cross-committee access example.',
                'reference_no' => sprintf('VIS-%03d', $index),
                'document_id' => $kind === DocumentRequest::KIND_OFFER ? $document->id : null,
                'status' => $status,
                'decided_by' => $status === DocumentRequest::STATUS_PENDING ? null : $this->memberFor($to, 'Project Head')->id,
                'decided_at' => $status === DocumentRequest::STATUS_PENDING ? null : $createdAt->copy()->addDay(),
                'response_note' => $status === DocumentRequest::STATUS_PENDING ? null : '[Visual] Synthetic decision.',
                'due_at' => $index % 6 === 0 ? now()->addDays(3) : null,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ];

            $request = DocumentRequest::query()->firstOrCreate(['subject' => $subject], $values);
            if ($request->wasRecentlyCreated) {
                $request->created_at = $createdAt;
                $request->updated_at = $createdAt;
                $request->saveQuietly();
            }

            if ($status === DocumentRequest::STATUS_APPROVED) {
                $shareCommittee = $kind === DocumentRequest::KIND_OFFER ? $to : $from;
                $shareExpiry = $index % 8 === 0 ? now()->addDays(4) : null;
                $existingShare = DocumentShare::query()
                    ->where('document_id', $document->id)
                    ->where('committee_key', $shareCommittee)
                    ->first();

                if (! $existingShare) {
                    DocumentShare::query()->create([
                        'document_id' => $document->id,
                        'committee_key' => $shareCommittee,
                        'shared_by' => $this->memberFor($to, 'Project Head')->id,
                        'note' => '[Visual] Grant for request '.$request->id,
                        'expires_at' => $shareExpiry,
                        'source' => $kind === DocumentRequest::KIND_OFFER ? DocumentShare::SOURCE_OFFER : DocumentShare::SOURCE_REQUEST,
                        'request_id' => $request->id,
                    ]);
                } elseif (! str_starts_with((string) $existingShare->note, '[Visual]')) {
                    throw new LogicException('A visual-review grant key is already used by a non-visual share.');
                }
            }
        }
    }

    private function seedRosterAndGuestRequests(): void
    {
        $roster = [];
        foreach (self::COMMITTEES as $committee) {
            for ($number = 1; $number <= 4; $number++) {
                $email = sprintf('visual.roster.%s.%02d@example.test', $committee, $number);
                $roster[$committee][] = CouncilRosterEntry::query()->firstOrCreate(
                    ['email' => $email, 'committee_key' => $committee],
                    ['name' => sprintf('[Visual] %s Roster Member %02d', strtoupper($committee), $number), 'active' => true],
                );
            }
        }

        $statuses = [
            GuestRequest::PENDING_REVIEW => 4,
            GuestRequest::PENDING_APPROVAL => 4,
            GuestRequest::CORRECTIONS_REQUESTED => 3,
            GuestRequest::APPROVED => 4,
            GuestRequest::REJECTED => 3,
        ];
        $index = 0;

        foreach ($statuses as $status => $count) {
            for ($withinStatus = 0; $withinStatus < $count; $withinStatus++) {
                $index++;
                $committee = self::COMMITTEES[($index - 1) % count(self::COMMITTEES)];
                $member = $this->memberFor($committee, 'Member');
                $createdAt = now()->subDays(($index * 19) % 365);
                $isCads = $committee === 'cads';
                $request = [
                    'form_id' => 'visual-review-form',
                    'google_response_id' => sprintf('visual-review-response-%03d', $index),
                    'committee_key' => $committee,
                    'requester_name' => sprintf('[Visual] Guest Requester %02d', $index),
                    'requester_email' => sprintf('visual.guest.%03d@example.test', $index),
                    'email_verified' => false,
                    'eligibility_status' => 'unverified',
                    'roster_entry_id' => null,
                    'request_type' => $isCads ? 'tracking' : 'assistance',
                    'details' => '[Visual] Fictional guest request for interface review.',
                    'submitted_at' => $createdAt,
                    'raw_payload' => ['visual_review_seed' => true, 'marker' => sprintf('[Visual] guest %03d', $index)],
                    'source' => 'Visual review seed',
                    'status' => $status,
                    'reviewer_id' => $status === GuestRequest::PENDING_APPROVAL ? $this->memberFor($committee, 'Project Head')->id : null,
                    'review_claimed_at' => $status === GuestRequest::PENDING_APPROVAL ? $createdAt->copy()->addHours(2) : null,
                    'reviewed_at' => $status === GuestRequest::PENDING_APPROVAL ? $createdAt->copy()->addHours(5) : null,
                    'approval_assignee_id' => $status === GuestRequest::PENDING_APPROVAL ? $this->memberFor($committee, 'Facilitating Officer')->id : null,
                    'decided_by' => in_array($status, [GuestRequest::APPROVED, GuestRequest::REJECTED], true) ? $this->memberFor($committee, 'Facilitating Officer')->id : null,
                    'decided_at' => in_array($status, [GuestRequest::APPROVED, GuestRequest::REJECTED], true) ? $createdAt->copy()->addDay() : null,
                ];

                if ($status === GuestRequest::APPROVED) {
                    $rosterEntry = $roster[$committee][$withinStatus % count($roster[$committee])];
                    $request['roster_entry_id'] = $rosterEntry->id;
                    $request['requester_name'] = $rosterEntry->name;
                    $request['requester_email'] = $rosterEntry->email;
                    $request['email_verified'] = true;
                    $request['eligibility_status'] = 'verified';
                }

                if ($isCads && $status === GuestRequest::APPROVED) {
                    $request['tracking_number'] = sprintf('VIS-CADS-%03d', $index);
                    $request['tracking_assigned_by'] = $this->memberFor('cads', 'Facilitating Officer')->id;
                    $request['tracking_assigned_at'] = $createdAt->copy()->addDays(2);
                    $request['tracking_assignment_note'] = '[Visual] Synthetic CADS tracking record.';
                }

                if ($status === GuestRequest::APPROVED && $withinStatus === 3) {
                    $request['delivered_at'] = $createdAt->copy()->addDays(3);
                    $request['fulfilled_at'] = $createdAt->copy()->addDays(5);
                }

                $guestRequest = GuestRequest::query()->firstOrCreate([
                    'form_id' => $request['form_id'],
                    'google_response_id' => $request['google_response_id'],
                ], $request + ['created_at' => $createdAt, 'updated_at' => $createdAt]);
                if ($guestRequest->wasRecentlyCreated) {
                    $guestRequest->created_at = $createdAt;
                    $guestRequest->updated_at = $createdAt;
                    $guestRequest->saveQuietly();
                }
            }
        }
    }

    private function memberFor(string $committee, string $position): User
    {
        foreach ($this->members as $key => $member) {
            if (str_starts_with($key, $committee.'-') && str_ends_with($key, match ($position) {
                'Project Head' => '01',
                'Facilitating Officer' => '02',
                'Secretariat' => '03',
                default => '04',
            })) {
                return $member;
            }
        }

        return $this->members['multi-01'];
    }
}
