<?php

namespace Tests\Feature;

use App\Models\Document;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PruneDocumentOrphansTest extends TestCase
{
    use RefreshDatabase;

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
            ->expectsOutputToContain('Found 2 orphaned document file(s)')
            ->assertExitCode(0);

        $disk->assertExists('known/kept.pdf');
        $disk->assertExists('known/trashed.pdf');
        $disk->assertExists('orphan/one.pdf');
        $disk->assertExists('orphan/two.pdf');
    }

    public function test_apply_deletes_only_orphans(): void
    {
        Storage::fake('documents');
        $disk = Storage::disk('documents');
        $disk->put('known/kept.pdf', 'kept');
        $disk->put('orphan/gone.pdf', 'orphan');

        $this->document('known/kept.pdf');

        $this->artisan('documents:prune-orphans', ['--older-than' => 0])
            ->expectsOutputToContain('Removed 1 orphaned document file(s)')
            ->assertExitCode(0);

        $disk->assertExists('known/kept.pdf');
        $disk->assertMissing('orphan/gone.pdf');
    }

    public function test_age_guard_skips_recent_files_by_default(): void
    {
        Storage::fake('documents');
        $disk = Storage::disk('documents');
        $disk->put('orphan/recent.pdf', 'orphan');

        // The default one-day guard makes a just-written file ineligible, which
        // closes the upload-versus-row-commit race window.
        $this->artisan('documents:prune-orphans', ['--dry-run' => true])
            ->expectsOutputToContain('Found 0 orphaned document file(s) among 0 candidate file(s)')
            ->assertExitCode(0);
        $disk->assertExists('orphan/recent.pdf');

        // Backdating the file makes it eligible again.
        touch($disk->path('orphan/recent.pdf'), time() - (3 * 86400));

        $this->artisan('documents:prune-orphans', ['--dry-run' => true])
            ->expectsOutputToContain('Found 1 orphaned document file(s)')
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
            ->expectsOutputToContain('Found '.($total - $owned).' orphaned document file(s) among '.$total.' candidate file(s)')
            ->assertExitCode(0);
    }
}
