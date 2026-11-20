<?php

namespace App\Console\Commands;

use App\Models\CommitteeImportReceipt;
use App\Models\CommitteeRequest;
use App\Models\CommitteeRequestActivity;
use App\Models\CommitteeWorkflowAuthority;
use App\Models\CouncilRosterEntry;
use App\Models\Document;
use App\Models\DocumentActivity;
use App\Models\DocumentRequest;
use App\Models\DocumentShare;
use App\Models\DocumentStatusHistory;
use App\Models\DocumentVersion;
use App\Models\Folder;
use App\Models\FolderActivity;
use App\Models\FolderGrant;
use App\Models\GuestDeliveryAttempt;
use App\Models\GuestDeliveryGrant;
use App\Models\GuestRequest;
use App\Models\GuestRequestActivity;
use App\Models\GuestRequestAttachment;
use App\Models\SiteContent;
use App\Models\User;
use App\Models\UserCommitteeAssignment;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use LogicException;

#[Signature('demo:remove {--force : Delete demo records without confirmation}')]
#[Description('Delete only the records listed in the local demo manifest (localhost only).')]
class DemoRemove extends Command
{
    public function handle(): int
    {
        DemoDataSeeder::ensureDemoEnvironment();

        $path = (string) config('demo.manifest_path');
        if (! is_file($path)) {
            $this->error('No demo manifest found at '.$path.'. Nothing to remove.');

            return self::FAILURE;
        }
        /** @var array<string, array<int|string>> $manifest */
        $manifest = json_decode((string) file_get_contents($path), true) ?? [];
        if ($manifest === [] || ($manifest['_format'] ?? null) !== 2
            || ($manifest['_database'] ?? null) !== DB::connection()->getDatabaseName()) {
            $this->error('The demo manifest is empty. Nothing to remove.');

            return self::FAILURE;
        }

        $counts = array_map(fn ($ids): int => is_array($ids) ? count($ids) : 0,
            array_filter($manifest, fn (string $table): bool => ! str_starts_with($table, '_'), ARRAY_FILTER_USE_KEY));
        $this->table(['Record type', 'Rows'], collect($counts)->map(fn (int $count, string $table): array => [$table, $count])->values()->all());
        if (! $this->option('force') && ! $this->confirm('Delete exactly these demo records? Existing data is never touched.')) {
            $this->line('Aborted. No changes made.');

            return self::SUCCESS;
        }

        DB::transaction(function () use ($manifest): void {
            // Keys are used verbatim: integer-keyed tables carry ints, while
            // UUID-keyed tables (guest_delivery_grants) carry strings. Casting
            // to int corrupts UUIDs and breaks strict-SQL comparisons.
            $ids = fn (string $table): array => array_values($manifest[$table] ?? []);
            $model = fn (string $class, string $table): int => $class::whereKey($ids($table))->delete();

            $model(GuestDeliveryAttempt::class, 'guest_delivery_attempts');
            $model(GuestDeliveryGrant::class, 'guest_delivery_grants');
            $model(GuestRequestAttachment::class, 'guest_request_attachments');
            $model(GuestRequestActivity::class, 'guest_request_activities');
            $model(GuestRequest::class, 'guest_requests');
            $model(CommitteeImportReceipt::class, 'committee_import_receipts');
            $model(CommitteeRequestActivity::class, 'committee_request_activities');
            $model(CommitteeRequest::class, 'committee_requests');
            $model(DocumentShare::class, 'document_shares');
            $model(DocumentVersion::class, 'document_versions');
            $model(DocumentStatusHistory::class, 'document_status_histories');
            $model(DocumentActivity::class, 'document_activities');
            $model(DocumentRequest::class, 'document_requests');
            $model(FolderActivity::class, 'folder_activities');
            $model(FolderGrant::class, 'folder_grants');
            $model(SiteContent::class, 'site_contents');
            $model(Document::class, 'documents');
            $model(Folder::class, 'folders');
            $model(CouncilRosterEntry::class, 'council_roster_entries');
            $model(CommitteeWorkflowAuthority::class, 'committee_workflow_authorities');
            $model(UserCommitteeAssignment::class, 'user_committee_assignments');
            $model(User::class, 'users');

            // Notifications addressed to removed demo users or about removed
            // demo requests; mail was never sent (local log driver).
            DB::table('notifications')
                ->whereIn('notifiable_id', $ids('users'))
                ->where('notifiable_type', User::class)
                ->delete();
            foreach ($ids('committee_requests') as $requestId) {
                DB::table('notifications')->whereJsonContains('data->committee_request_id', $requestId)->delete();
            }
            foreach ($ids('guest_requests') as $requestId) {
                DB::table('notifications')->whereJsonContains('data->guest_request_id', $requestId)->delete();
            }
            // Documents soft-delete: remove demo rows permanently so a later
            // re-seed starts from clean, untrashed fixtures.
            Document::withTrashed()->whereKey($ids('documents'))->forceDelete();
        });

        foreach ($manifest['demo_files'] ?? [] as $file) {
            if (is_string($file)) {
                Storage::disk('documents')->delete($file);
            }
        }

        $remaining = array_filter($manifest, fn ($ids, string $table): bool => ! str_starts_with($table, '_') && $table !== 'demo_files' && $this->remainingCount($table, $ids) > 0, ARRAY_FILTER_USE_BOTH);
        if ($remaining !== []) {
            throw new LogicException('Some demo rows could not be removed (foreign key references from non-demo data?). Remove referencing rows first.');
        }

        @unlink($path);
        $this->info('Demo records removed. Legitimate data was not touched.');

        return self::SUCCESS;
    }

    /** @param array<int|string> $ids */
    private function remainingCount(string $table, array $ids): int
    {
        $keys = array_values($ids);
        if ($keys === []) {
            return 0;
        }
        $models = [
            'users' => User::class,
            'user_committee_assignments' => UserCommitteeAssignment::class,
            'committee_workflow_authorities' => CommitteeWorkflowAuthority::class,
            'council_roster_entries' => CouncilRosterEntry::class,
            'committee_requests' => CommitteeRequest::class,
            'committee_request_activities' => CommitteeRequestActivity::class,
            'committee_import_receipts' => CommitteeImportReceipt::class,
            'guest_requests' => GuestRequest::class,
            'guest_request_activities' => GuestRequestActivity::class,
            'guest_request_attachments' => GuestRequestAttachment::class,
            'guest_delivery_grants' => GuestDeliveryGrant::class,
            'guest_delivery_attempts' => GuestDeliveryAttempt::class,
            'documents' => Document::class,
            'document_versions' => DocumentVersion::class,
            'document_requests' => DocumentRequest::class,
            'document_activities' => DocumentActivity::class,
            'document_status_histories' => DocumentStatusHistory::class,
            'document_shares' => DocumentShare::class,
            'folders' => Folder::class,
            'folder_grants' => FolderGrant::class,
            'folder_activities' => FolderActivity::class,
            'site_contents' => SiteContent::class,
        ];

        if ($table === 'documents') {
            return Document::withTrashed()->whereKey($keys)->count();
        }

        return isset($models[$table]) ? $models[$table]::whereKey($keys)->count() : 0;
    }
}
