<?php

namespace Tests\Unit;

use App\Services\ProfilePhotoChange;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\UploadedFile;
use PHPUnit\Framework\TestCase;

final class ProfilePhotoChangeTest extends TestCase
{
    private array $files = ['uim/profiles/old.png' => true];

    private bool $failWrite = false;

    private bool $failDelete = false;

    private function change(?string $old = '/storage/uim/profiles/old.png'): ProfilePhotoChange
    {
        $this->assertTrue(class_exists(ProfilePhotoChange::class), 'Safe photo lifecycle is missing.');
        $disk = $this->createMock(FilesystemAdapter::class);
        $disk->method('url')->willReturnCallback(fn ($path) => '/storage/'.ltrim($path, '/'));
        $disk->method('exists')->willReturnCallback(fn ($path) => isset($this->files[$path]));
        $disk->method('putFileAs')->willReturnCallback(function ($directory, $file, $name) {
            $this->files[$directory.'/'.$name] = true;
            if ($this->failWrite) {
                throw new \RuntimeException('Synthetic write failure after partial creation');
            }

            return $directory.'/'.$name;
        });
        $disk->method('delete')->willReturnCallback(function ($path) {
            if ($this->failDelete) {
                return false;
            }
            unset($this->files[$path]);

            return true;
        });

        return new ProfilePhotoChange($disk, $old);
    }

    private function upload(): UploadedFile
    {
        $file = $this->createMock(UploadedFile::class);
        $file->method('hashName')->willReturn('candidate.png');

        return $file;
    }

    public function test_replacement_retains_old_file_until_explicit_post_commit_cleanup(): void
    {
        $change = $this->change();
        $this->assertTrue($change->requiresVerification());
        $this->assertSame('/storage/uim/profiles/candidate.png', $change->stage($this->upload()));
        $this->assertArrayHasKey('uim/profiles/old.png', $this->files);
        $this->assertTrue($change->commit());
        $this->assertArrayNotHasKey('uim/profiles/old.png', $this->files);
        $this->assertArrayHasKey('uim/profiles/candidate.png', $this->files);
    }

    public function test_database_rollback_discards_only_new_file_and_preserves_old(): void
    {
        $change = $this->change();
        $change->requiresVerification();
        $change->stage($this->upload());
        $this->assertTrue($change->rollback());
        $this->assertSame(['uim/profiles/old.png' => true], $this->files);
    }

    public function test_partial_write_failure_has_a_known_candidate_for_rollback_cleanup(): void
    {
        $change = $this->change();
        $change->requiresVerification();
        $this->failWrite = true;
        try {
            $change->stage($this->upload());
            $this->fail('Write failure was ignored.');
        } catch (\RuntimeException) {
            $this->assertTrue($change->rollback());
            $this->assertSame(['uim/profiles/old.png' => true], $this->files);
        }
    }

    public function test_cleanup_failure_keeps_replacement_and_cannot_roll_it_back_after_commit(): void
    {
        $change = $this->change();
        $change->requiresVerification();
        $change->stage($this->upload());
        $this->failDelete = true;
        $this->assertFalse($change->commit());
        $this->assertCount(2, $this->files);
        $this->expectException(\LogicException::class);
        $change->rollback();
    }

    public function test_missing_or_external_old_file_does_not_require_destructive_step_up(): void
    {
        $this->assertFalse($this->change('/storage/uim/profiles/missing.png')->requiresVerification());
        $change = $this->change('https://external.invalid/avatar.png');
        $this->assertFalse($change->requiresVerification());
        $this->assertTrue($change->commit());
        $this->assertArrayHasKey('uim/profiles/old.png', $this->files);
    }

    public function test_candidate_collision_does_not_delete_someone_elses_file(): void
    {
        $change = $this->change();
        $change->requiresVerification();
        $this->files['uim/profiles/candidate.png'] = true;
        try {
            $change->stage($this->upload());
            $this->fail('Collision accepted.');
        } catch (\RuntimeException) {
            $this->assertTrue($change->rollback());
            $this->assertCount(2, $this->files);
        }
    }

    public function test_managed_paths_reject_traversal_and_unrelated_public_content(): void
    {
        $this->assertTrue(class_exists(ProfilePhotoChange::class));
        foreach (['/storage/uim/profiles/../old.png', '/storage/uim/profiles/%2e%2e.png', '/storage/uim/branding/logo.png', '/storage/uim/profiles/a.png?x=1', 'https://other.invalid/storage/uim/profiles/a.png'] as $path) {
            $this->assertNull(ProfilePhotoChange::managedPath($path, 'https://uim.example.invalid/storage'));
        }
        $this->assertSame('uim/profiles/a.png', ProfilePhotoChange::managedPath('https://uim.example.invalid/storage/uim/profiles/a.png', 'https://uim.example.invalid/storage'));
    }

    public function test_uninspected_photo_state_cannot_start_cleanup(): void
    {
        $change = $this->change();
        $this->expectException(\LogicException::class);
        $change->commit();
    }

    public function test_rollback_cleanup_failure_is_explicit_and_preserves_existing_photo(): void
    {
        $change = $this->change();
        $change->requiresVerification();
        $change->stage($this->upload());
        $this->failDelete = true;
        $this->assertFalse($change->rollback());
        $this->assertArrayHasKey('uim/profiles/old.png', $this->files);
    }
}
