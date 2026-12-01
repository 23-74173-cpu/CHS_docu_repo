<?php

namespace Tests\Unit;

use App\Models\Document;
use App\Models\DocumentShare;
use App\Models\DocumentVersion;
use App\Models\User;
use App\Services\DocumentVersions;
use App\Services\ZipService;
use Illuminate\Container\Container;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Storage;
use Mockery;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use ZipArchive;

/** Vendor-autoload only: synthetic relations/storage; no application, SQL or private files. */
final class FolderZipAuthorizationTest extends TestCase
{
    private ?int $reportedSize = null;

    private bool $readFails = false;

    private int $versionId = 0;

    private mixed $previousApplication;

    private string $tempDirectory;

    private array $bytes = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->previousApplication = Facade::getFacadeApplication();
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication(new Container);
        $this->tempDirectory = '/tmp/opencode/fc03-'.bin2hex(random_bytes(8));
        mkdir($this->tempDirectory, 0700);
        $disk = $this->createMock(FilesystemAdapter::class);
        $disk->method('exists')->willReturnCallback(fn ($path) => isset($this->bytes[$path]));
        $disk->method('size')->willReturnCallback(fn ($path) => $this->reportedSize ?? strlen($this->bytes[$path]));
        $disk->method('get')->willReturnCallback(function ($path) {
            if ($this->readFails) {
                throw new RuntimeException('Synthetic storage read failure.');
            }

            return $this->bytes[$path];
        });
        Storage::swap(new class($disk)
        {
            public function __construct(private FilesystemAdapter $disk) {}

            public function disk(string $name): FilesystemAdapter
            {
                TestCase::assertSame('documents', $name);

                return $this->disk;
            }
        });
    }

    protected function tearDown(): void
    {
        foreach (glob($this->tempDirectory.'/*') as $path) {
            unlink($path);
        }
        rmdir($this->tempDirectory);
        Mockery::close();
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($this->previousApplication);
        parent::tearDown();
    }

    private function version(int $documentId, string $path, string $name = 'report.pdf', bool $approved = true): DocumentVersion
    {
        $version = new DocumentVersion;
        $version->setDateFormat('Y-m-d H:i:s');
        $version->setRawAttributes(['id' => ++$this->versionId, 'document_id' => $documentId,
            'stored_path' => $path, 'original_name' => $name, 'approved_at' => $approved ? '2026-01-01 00:00:00' : null]);

        return $version;
    }

    private function actor(bool $allowed = true, bool $bypass = false, bool $executive = false, bool $ownCommittee = false): User
    {
        $actor = $this->getMockBuilder(User::class)->onlyMethods(['can', 'canBypassCommitteeScope', 'isExecutiveAdmin', 'isMember', 'belongsToCommittee', 'committeeKeys'])->getMock();
        $actor->method('can')->willReturn($allowed);
        $actor->method('canBypassCommitteeScope')->willReturn($bypass);
        $actor->method('isExecutiveAdmin')->willReturn($executive);
        $actor->method('isMember')->willReturn(! $executive);
        $actor->method('belongsToCommittee')->willReturn($ownCommittee);
        $actor->method('committeeKeys')->willReturn(['chear']);
        $actor->setRawAttributes(['id' => 50]);

        return $actor;
    }

    private function document(int $id, DocumentVersion $current, ?DocumentVersion $pinned, bool $active = true): Document
    {
        $document = $this->getMockBuilder(Document::class)->onlyMethods(['currentVersion', 'shares'])->getMock();
        $document->setDateFormat('Y-m-d H:i:s');
        $document->setRawAttributes(['id' => $id, 'uploaded_by' => 99, 'committee_key' => 'cfim']);
        $document->setRelation('currentVersion', $current);
        $relation = Mockery::mock(HasOne::class);
        $relation->shouldReceive('first')->andReturn($current);
        $document->method('currentVersion')->willReturn($relation);
        $share = null;
        if ($pinned !== null) {
            $share = $this->getMockBuilder(DocumentShare::class)->onlyMethods(['isActive'])->getMock();
            $share->setRawAttributes(['document_version_id' => $pinned->id]);
            $share->setRelation('version', $pinned);
            $share->method('isActive')->willReturn($active);
        }
        $shares = Mockery::mock(HasMany::class);
        $shares->shouldReceive('active', 'with', 'whereIn', 'where')->andReturnSelf();
        $shares->shouldReceive('first')->andReturn($share);
        $document->method('shares')->willReturn($shares);

        return $document;
    }

    private function archive(array $documents, User $actor, array $options = []): array
    {
        $path = (new ZipService)->create($documents, 'folder.zip', $actor, $options + ['temp_dir' => $this->tempDirectory]);
        $archive = new ZipArchive;
        self::assertTrue($archive->open($path));
        $entries = [];
        for ($i = 0; $i < $archive->numFiles; $i++) {
            $entries[$archive->getNameIndex($i)] = $archive->getFromIndex($i);
        }
        $archive->close();

        return $entries;
    }

    public function test_recipient_zip_matches_individual_pinned_download_not_current_draft_or_later_approval(): void
    {
        foreach ([false, true] as $approved) {
            $old = $this->version(1, 'v1');
            $current = $this->version(1, 'v2', approved: $approved);
            $document = $this->document(1, $current, $old);
            $actor = $this->actor();
            $this->bytes = ['v1' => 'approved first version', 'v2' => 'must not leak'];
            $allowed = DocumentVersions::downloadVersionFor($document, $actor);
            $entries = $this->archive([$document], $actor);
            self::assertSame(['report.pdf' => $this->bytes[$allowed->stored_path]], $entries);
            self::assertSame(hash('sha256', $this->bytes['v1']), hash('sha256', $entries['report.pdf']));
        }
    }

    public function test_mixed_folder_omits_denied_absent_expired_wrong_parent_and_missing_pinned_bytes(): void
    {
        $good = $this->document(1, $this->version(1, 'current'), $this->version(1, 'good'));
        $denied = $this->document(2, $this->version(2, 'private'), null);
        $expired = $this->document(3, $this->version(3, 'private'), $this->version(3, 'private'), false);
        $wrongParent = $this->document(4, $this->version(4, 'private'), $this->version(900, 'private'));
        $missing = $this->document(5, $this->version(5, 'private'), $this->version(5, 'missing'));
        $this->bytes = ['good' => 'allowed', 'private' => 'secret', 'current' => 'secret'];
        self::assertSame(['report.pdf' => 'allowed'], $this->archive([$good, $denied, $expired, $wrongParent, $missing], $this->actor()));
    }

    public function test_policy_denial_never_resolves_or_reads_a_version(): void
    {
        $denied = $this->createMock(Document::class);
        $denied->expects($this->never())->method('currentVersion');
        $this->expectExceptionMessage('No downloadable files');
        $this->archive([$denied], $this->actor(false));
    }

    public function test_admin_and_direct_executive_use_the_same_selection_as_individual_downloads(): void
    {
        $document = $this->document(1, $this->version(1, 'current'), $this->version(1, 'pinned'));
        $this->bytes = ['current' => 'admin bytes', 'pinned' => 'executive grant bytes'];
        self::assertSame(['report.pdf' => 'admin bytes'], $this->archive([$document], $this->actor(bypass: true)));
        self::assertSame(['report.pdf' => 'admin bytes'], $this->archive([$document], $this->actor(ownCommittee: true)));
        self::assertSame(['report.pdf' => 'executive grant bytes'], $this->archive([$document], $this->actor(executive: true)));
    }

    public function test_duplicate_documents_and_unsafe_colliding_names_do_not_overwrite_entries(): void
    {
        $one = $this->document(1, $this->version(1, 'one'), $this->version(1, 'one', '../../report.pdf'));
        $two = $this->document(2, $this->version(2, 'two'), $this->version(2, 'two', '..\\report.pdf'));
        $this->bytes = ['one' => 'first', 'two' => 'second'];
        $entries = $this->archive([$one, $one, $two], $this->actor());
        self::assertCount(2, $entries);
        self::assertSame(['first', 'second'], array_values($entries));
        foreach (array_keys($entries) as $name) {
            self::assertDoesNotMatchRegularExpression('/[\\\\\\/\x00-\x1f:]/', $name);
            self::assertNotContains($name, ['.', '..']);
        }
    }

    public function test_missing_entries_do_not_consume_the_file_cap(): void
    {
        $good = $this->document(1, $this->version(1, 'good'), $this->version(1, 'good'));
        $missing = $this->document(2, $this->version(2, 'missing'), $this->version(2, 'missing'));
        $this->bytes = ['good' => 'ok'];
        self::assertSame(['report.pdf' => 'ok'], $this->archive([$good, $missing], $this->actor(), ['max_files' => 1, 'max_bytes' => 2]));
    }

    public function test_file_and_byte_bounds_remove_partial_archives(): void
    {
        $one = $this->document(1, $this->version(1, 'one'), $this->version(1, 'one'));
        $two = $this->document(2, $this->version(2, 'two'), $this->version(2, 'two'));
        $this->bytes = ['one' => '123', 'two' => '456'];
        foreach ([['max_files' => 1], ['max_bytes' => 5]] as $options) {
            try {
                $this->archive([$one, $two], $this->actor(), $options);
                self::fail('Bounds must reject the archive.');
            } catch (RuntimeException $exception) {
                self::assertStringContainsString('limit exceeded', $exception->getMessage());
                self::assertSame([], glob($this->tempDirectory.'/*'));
            }
        }
    }

    public function test_unapproved_pinned_version_never_falls_back_to_current_bytes(): void
    {
        $document = $this->document(1, $this->version(1, 'current'), $this->version(1, 'unapproved', approved: false));
        $this->bytes = ['current' => 'secret', 'unapproved' => 'also secret'];
        $this->expectExceptionMessage('No downloadable files');
        $this->archive([$document], $this->actor());
    }

    public function test_archived_document_is_omitted_even_for_bypass_actor(): void
    {
        $document = $this->document(1, $this->version(1, 'current'), null);
        $document->setRawAttributes($document->getAttributes() + ['deleted_at' => '2026-01-01 00:00:00']);
        $this->bytes = ['current' => 'secret'];
        $this->expectExceptionMessage('No downloadable files');
        $this->archive([$document], $this->actor(bypass: true));
    }

    public function test_actual_bytes_cannot_bypass_the_limit_with_an_inaccurate_storage_size(): void
    {
        $document = $this->document(1, $this->version(1, 'current'), $this->version(1, 'pinned'));
        $this->bytes = ['pinned' => '123456'];
        $this->reportedSize = 1;
        try {
            $this->archive([$document], $this->actor(), ['max_bytes' => 5]);
            self::fail('Actual bytes must be bounded.');
        } catch (\OverflowException $exception) {
            self::assertStringContainsString('size limit exceeded', $exception->getMessage());
            self::assertSame([], glob($this->tempDirectory.'/*'));
        }
    }

    public function test_read_failure_removes_the_partial_archive(): void
    {
        $document = $this->document(1, $this->version(1, 'current'), $this->version(1, 'pinned'));
        $this->bytes = ['pinned' => '123456'];
        $this->readFails = true;
        try {
            $this->archive([$document], $this->actor());
            self::fail('Read failure must abort generation.');
        } catch (RuntimeException $exception) {
            self::assertSame('Synthetic storage read failure.', $exception->getMessage());
            self::assertSame([], glob($this->tempDirectory.'/*'));
        }
    }
}
