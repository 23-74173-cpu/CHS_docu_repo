<?php

namespace Tests\Unit;

use App\Services\DocumentOrphanInspection;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Collection;
use Illuminate\Support\LazyCollection;
use League\Flysystem\DirectoryListing;
use League\Flysystem\FileAttributes;
use League\Flysystem\FilesystemOperator;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/** Synthetic DB/listing adapters only; never boots Laravel or opens a database/file. */
final class DocumentOrphanInspectionTest extends TestCase
{
    private function connection(array $references = [], array $payloads = [], ?string $failedTable = null): Connection
    {
        $connection = $this->createMock(Connection::class);
        $connection->method('transactionLevel')->willReturn(0);
        $connection->method('table')->willReturnCallback(function (string $table) use ($references, $payloads, $failedTable): Builder {
            if ($table === $failedTable) {
                throw new RuntimeException('Synthetic unavailable reference table.');
            }
            $query = $this->createMock(Builder::class);
            $query->method('whereIn')->willReturnSelf();
            $query->method('select')->willReturnSelf();
            $query->method('pluck')->with('stored_path')->willReturn(new Collection($references[$table] ?? []));
            $query->method('cursor')->willReturn(new LazyCollection(array_map(fn ($payload) => (object) ['payload' => $payload], $payloads)));

            return $query;
        });

        return $connection;
    }

    private function disk(array $files, bool $fallback = false): FilesystemAdapter
    {
        $operator = $this->createMock(FilesystemOperator::class);
        if ($fallback) {
            $operator->method('listContents')->willThrowException(new RuntimeException('Synthetic list unavailable.'));
        } else {
            $operator->method('listContents')->willReturn(new DirectoryListing(array_map(
                fn ($path, $mtime) => new FileAttributes($path, lastModified: $mtime), array_keys($files), array_values($files),
            )));
        }
        $disk = $this->createMock(FilesystemAdapter::class);
        $disk->method('getDriver')->willReturn($operator);
        $disk->method('allFiles')->willReturn(array_keys($files));
        $disk->method('lastModified')->willReturnCallback(function (string $path) use ($files): int {
            if ($files[$path] === null) {
                throw new RuntimeException('Synthetic missing timestamp.');
            }

            return $files[$path];
        });
        $disk->expects($this->never())->method('delete');

        return $disk;
    }

    public function test_all_authoritative_owners_and_shared_references_are_retained(): void
    {
        $references = [
            'documents' => ['current.pdf', 'archived.pdf', 'shared.pdf'],
            'document_versions' => ['old-approved.pdf', 'shared.pdf', 'shared.pdf'],
            'guest_request_attachments' => ['historical-guest.pdf', 'shared.pdf'],
        ];
        $payloads = [json_encode(['attachment' => ['path' => 'legacy-cr.pdf'], 'attachments' => [['path' => 'imported-cr.pdf'], ['path' => 'shared.pdf']]])];
        $files = array_fill_keys(['current.pdf', 'archived.pdf', 'shared.pdf', 'old-approved.pdf', 'historical-guest.pdf', 'legacy-cr.pdf', 'imported-cr.pdf', 'orphan.pdf'], 100);
        $result = (new DocumentOrphanInspection($this->connection($references, $payloads)))->inspect($this->disk($files), 86400, 2);
        $this->assertSame(['candidates' => 8, 'referenced' => 7, 'unreferenced' => 1, 'unknown_age' => 0], $result);
    }

    public function test_unreferenced_incomplete_transaction_bytes_are_only_reported_never_deleted(): void
    {
        $result = (new DocumentOrphanInspection($this->connection()))->inspect($this->disk(['old-in-flight.pdf' => 100, 'real-orphan.pdf' => 100]), 86400, 10);
        $this->assertSame(2, $result['unreferenced']);
        // No visible row cannot distinguish an orphan from another transaction's pending write.
    }

    public function test_fallback_applies_the_same_age_guard_and_preserves_unknown_metadata(): void
    {
        $result = (new DocumentOrphanInspection($this->connection()))->inspect($this->disk([
            'old.pdf' => 100, 'new.pdf' => time(), 'unknown.pdf' => null,
        ], true), 86400, 10);
        $this->assertSame(['candidates' => 1, 'referenced' => 0, 'unreferenced' => 1, 'unknown_age' => 1], $result);
    }

    public function test_missing_listing_timestamp_does_not_make_a_candidate(): void
    {
        $result = (new DocumentOrphanInspection($this->connection()))->inspect($this->disk(['unknown.pdf' => null]), 86400, 10);
        $this->assertSame(0, $result['candidates']);
        $this->assertSame(1, $result['unknown_age']);
    }

    public function test_reference_failure_aborts_inspection_without_a_success_summary(): void
    {
        $this->expectException(RuntimeException::class);
        (new DocumentOrphanInspection($this->connection(failedTable: 'document_versions')))->inspect($this->disk(['old.pdf' => 100]), 86400, 10);
    }

    public function test_malformed_request_payload_aborts_instead_of_claiming_no_references(): void
    {
        $this->expectException(\JsonException::class);
        (new DocumentOrphanInspection($this->connection(payloads: ['{invalid'])))->inspect($this->disk(['old.pdf' => 100]), 86400, 10);
    }

    public function test_malformed_attachment_shape_aborts(): void
    {
        $this->expectException(RuntimeException::class);
        (new DocumentOrphanInspection($this->connection(payloads: ['{"attachments":"unknown"}'])))->inspect($this->disk(['old.pdf' => 100]), 86400, 10);
    }

    public function test_missing_attachment_path_cannot_be_assumed_unreferenced(): void
    {
        $this->expectException(RuntimeException::class);
        (new DocumentOrphanInspection($this->connection(payloads: ['{"attachment":{"name":"lost-reference.pdf"}}'])))->inspect($this->disk(['old.pdf' => 100]), 86400, 10);
    }

    public function test_unavailable_external_attachment_without_private_bytes_is_not_a_private_reference(): void
    {
        $result = (new DocumentOrphanInspection($this->connection(payloads: ['{"attachments":[{"status":"unavailable","name":"external.pdf"}]}'])))->inspect($this->disk(['old.pdf' => 100]), 86400, 10);
        $this->assertSame(1, $result['unreferenced']);
    }

    public function test_lazy_listing_failure_aborts_instead_of_returning_a_partial_report(): void
    {
        $operator = $this->createMock(FilesystemOperator::class);
        $operator->method('listContents')->willReturn(new DirectoryListing((function () {
            yield new FileAttributes('first.pdf', lastModified: 100);
            throw new RuntimeException('Synthetic interrupted listing.');
        })()));
        $disk = $this->createMock(FilesystemAdapter::class);
        $disk->method('getDriver')->willReturn($operator);
        $disk->expects($this->never())->method('delete');
        $this->expectException(RuntimeException::class);
        (new DocumentOrphanInspection($this->connection()))->inspect($disk, 86400, 1);
    }

    public function test_ambiguous_relative_path_aborts(): void
    {
        $this->expectException(RuntimeException::class);
        (new DocumentOrphanInspection($this->connection()))->inspect($this->disk(['../foreign.pdf' => 100]), 86400, 10);
    }

    public function test_active_local_transaction_refuses_even_reported_orphan_certainty(): void
    {
        $connection = $this->createMock(Connection::class);
        $connection->method('transactionLevel')->willReturn(1);
        $connection->expects($this->never())->method('table');
        $this->expectException(RuntimeException::class);
        (new DocumentOrphanInspection($connection))->inspect($this->disk(['old.pdf' => 100]), 86400, 10);
    }
}
