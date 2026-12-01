<?php

namespace Tests\Feature;

use App\Models\CommitteeRequest;
use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\GuestRequestAttachment;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PruneDocumentOrphansTest extends TestCase
{
    // The inspector refuses a partial transaction snapshot; use the runner's disposable schema.
    use DatabaseTruncation;

    protected function tearDown(): void
    {
        try {
            $this->truncateTablesForAllConnections();
        } finally {
            parent::tearDown();
        }
    }

    private function document(string $path): Document
    {
        return Document::create([
            'committee_key' => 'cfim',
            'title' => 'Doc '.$path,
            'original_name' => basename($path),
            'stored_path' => $path,
            'mime_type' => 'application/pdf',
            'size' => 10,
            'hash' => hash('sha256', $path),
        ]);
    }

    public function test_dry_run_reports_orphans_without_deleting_and_spares_known_files(): void
    {
        Storage::fake('documents');
        $disk = Storage::disk('documents');
        $disk->put('known/kept.pdf', 'kept');
        $disk->put('orphan/one.pdf', 'orphan');
        $disk->put('orphan/two.pdf', 'orphan');

        $this->document('known/kept.pdf');

        // A soft-deleted row still owns its file.
        $this->document('known/trashed.pdf')->delete();
        $disk->put('known/trashed.pdf', 'kept');

        $this->artisan('documents:prune-orphans', ['--dry-run' => true, '--older-than' => 0])
            ->expectsOutputToContain('Found 2 unreferenced candidate file(s)')
            ->assertExitCode(0);

        $disk->assertExists('known/kept.pdf');
        $disk->assertExists('known/trashed.pdf');
        $disk->assertExists('orphan/one.pdf');
        $disk->assertExists('orphan/two.pdf');
    }

    public function test_apply_preserves_even_unreferenced_files_without_writer_coordination(): void
    {
        Storage::fake('documents');
        $disk = Storage::disk('documents');
        $disk->put('known/kept.pdf', 'kept');
        $disk->put('orphan/gone.pdf', 'orphan');

        $this->document('known/kept.pdf');

        $this->artisan('documents:prune-orphans', ['--older-than' => 0])
            ->expectsOutputToContain('No files removed: safe pruning requires writer coordination.')
            ->assertExitCode(1);

        $disk->assertExists('known/kept.pdf');
        $disk->assertExists('orphan/gone.pdf');
    }

    public function test_age_guard_skips_recent_files_by_default(): void
    {
        Storage::fake('documents');
        $disk = Storage::disk('documents');
        $disk->put('orphan/recent.pdf', 'orphan');

        // Age cannot prove a transaction has finished; even aged candidates remain report-only.
        $this->artisan('documents:prune-orphans', ['--dry-run' => true])
            ->expectsOutputToContain('Found 0 unreferenced candidate file(s) among 0 candidate file(s)')
            ->assertExitCode(0);
        $disk->assertExists('orphan/recent.pdf');

        // Backdating the file makes it eligible again.
        touch($disk->path('orphan/recent.pdf'), time() - (3 * 86400));

        $this->artisan('documents:prune-orphans', ['--dry-run' => true])
            ->expectsOutputToContain('Found 1 unreferenced candidate file(s)')
            ->assertExitCode(0);
        $disk->assertExists('orphan/recent.pdf');
    }

    public function test_batched_enumeration_finds_every_orphan_across_chunks(): void
    {
        Storage::fake('documents');
        $disk = Storage::disk('documents');

        // A synthetic set larger than the chunk size, mixing owned and orphan
        // files, proves batched database resolution still finds every orphan
        // without holding the whole listing in memory.
        $total = 2500;
        $owned = 0;

        for ($i = 0; $i < $total; $i++) {
            $path = 'bulk/file-'.$i.'.pdf';
            $disk->put($path, 'x');

            if ($i % 5 === 0) {
                $this->document($path);
                $owned++;
            }
        }

        $this->artisan('documents:prune-orphans', ['--dry-run' => true, '--older-than' => 0, '--chunk' => 500])
            ->expectsOutputToContain('Found '.($total - $owned).' unreferenced candidate file(s) among '.$total.' candidate file(s)')
            ->assertExitCode(0);
    }

    public function test_historical_versions_guest_and_committee_attachments_and_shared_paths_are_referenced(): void
    {
        Storage::fake('documents');
        $disk = Storage::disk('documents');
        $document = $this->document('current.pdf');
        DocumentVersion::create([
            'document_id' => $document->id, 'version_number' => 1, 'original_name' => 'history.pdf',
            'stored_path' => 'history.pdf', 'mime_type' => 'application/pdf', 'size' => 10,
            'hash' => hash('sha256', 'history'), 'approved_at' => now(),
        ]);
        $document->delete();
        GuestRequestAttachment::factory()->create(['stored_path' => 'guest.pdf', 'status' => 'available']);
        GuestRequestAttachment::factory()->create(['stored_path' => 'history.pdf', 'status' => 'available']);
        CommitteeRequest::factory()->create(['payload' => [
            'attachment' => ['path' => 'legacy.pdf'],
            'attachments' => [['path' => 'imported.pdf'], ['path' => 'history.pdf']],
        ]]);
        $paths = ['current.pdf', 'history.pdf', 'guest.pdf', 'legacy.pdf', 'imported.pdf', 'orphan.pdf'];
        foreach ($paths as $path) {
            $disk->put($path, 'retained fixture');
        }
        $this->artisan('documents:prune-orphans', ['--dry-run' => true, '--older-than' => 0])
            ->expectsOutputToContain('Found 1 unreferenced candidate file(s) among 6 candidate file(s)')
            ->assertExitCode(0);
        $this->artisan('system:storage-housekeeping', ['--dry-run' => true, '--older-than' => 0])
            ->expectsOutputToContain('Found 1 unreferenced candidate file(s) among 6 candidate file(s)')
            ->assertExitCode(0);
        foreach ($paths as $path) {
            $disk->assertExists($path);
        }
        $this->assertDatabaseHas('document_versions', ['stored_path' => 'history.pdf']);
    }
}
