<?php

namespace Tests\Unit;

use App\Models\User;
use App\Services\DocumentWorkflow;
use Illuminate\Container\Container;
use Illuminate\Database\Connection;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use PDO;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;
use Throwable;

/** No app boot, PDO constructor, SQL, or real storage. Faults are synthetic. */
final class DocumentUploadFailureTest extends TestCase
{
    private array $files = [];

    private mixed $previousApplication;

    protected function setUp(): void
    {
        parent::setUp();
        $this->previousApplication = Facade::getFacadeApplication();
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication(new Container);
    }

    protected function tearDown(): void
    {
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($this->previousApplication);
        parent::tearDown();
    }

    private function failUpload(string $fault = 'rollback'): Throwable
    {
        $failure = new RuntimeException('Synthetic partial write failure.');
        $boundaryFailure = new RuntimeException('Synthetic rollback failure.');
        $pdo = $this->createMock(PDO::class);
        if ($fault === 'inspection-failure') {
            $pdo->method('inTransaction')->willThrowException(new RuntimeException('Synthetic inspection failure.'));
        } else {
            $pdo->method('inTransaction')->willReturn($fault === 'active-pdo');
        }
        $connection = $this->createMock(Connection::class);
        $connection->method('getPdo')->willReturn($pdo);
        $connection->method('getRawPdo')->willReturn($fault === 'reconnected' ? $this->createMock(PDO::class) : $pdo);
        $connection->method('transactionLevel')->willReturn($fault === 'nested' ? 1 : 0);
        $connection->expects($this->once())->method('transaction')->willReturnCallback(function ($callback, $attempts = 1) use ($fault, $failure, $boundaryFailure) {
            $this->assertSame(1, $attempts, 'Uploads must not retry automatically.');
            try {
                $callback();
            } catch (Throwable $caught) {
                $this->assertSame($failure, $caught);
                throw $fault === 'rollback-failure' ? $boundaryFailure : $caught;
            }
            $this->fail('The partial storage write must fail.');
        });
        DB::swap(new class($connection)
        {
            public function __construct(private Connection $connection) {}

            public function connection(): Connection
            {
                return $this->connection;
            }

            public function transaction($callback, $attempts = 1): mixed
            {
                return $this->connection->transaction($callback, $attempts);
            }
        });
        Gate::swap(new class
        {
            public function forUser($actor): self
            {
                return $this;
            }

            public function authorize(...$arguments): void {}
        });
        $disk = $this->createMock(FilesystemAdapter::class);
        $disk->method('delete')->willReturnCallback(function ($path) use ($fault) {
            if ($fault === 'cleanup-throw') {
                throw new RuntimeException('Synthetic delete failure.');
            }
            if ($fault === 'cleanup-failure') {
                return false;
            }
            unset($this->files[$path]);

            return true;
        });
        Storage::swap(new class($disk)
        {
            public function __construct(private FilesystemAdapter $disk) {}

            public function disk($name): FilesystemAdapter
            {
                return $this->disk;
            }
        });
        $file = $this->createMock(UploadedFile::class);
        $file->method('getClientOriginalExtension')->willReturn('pdf');
        $file->method('storeAs')->willReturnCallback(function ($directory, $name, $disk) use ($failure) {
            $this->assertSame('documents', $disk);
            $this->files[$name] = true;
            throw $failure;
        });
        $actor = $this->createMock(User::class);
        $actor->method('fresh')->willReturnSelf();

        try {
            DocumentWorkflow::uploadDraft($actor, 'cfim', $file, ['title' => 'Synthetic upload']);
        } catch (Throwable $caught) {
            return $caught;
        }
        $this->fail('The upload unexpectedly succeeded.');
    }

    public function test_confirmed_rollback_cleans_partial_candidate(): void
    {
        $this->assertInstanceOf(RuntimeException::class, $this->failUpload());
        $this->assertSame([], $this->files);
    }

    public function test_rollback_failure_preserves_candidate(): void
    {
        $this->assertSame('Synthetic rollback failure.', $this->failUpload('rollback-failure')->getMessage());
        $this->assertCount(1, $this->files);
    }

    public function test_reconnected_pdo_cannot_authorize_cleanup(): void
    {
        $this->failUpload('reconnected');
        $this->assertCount(1, $this->files);
    }

    public function test_outer_transaction_keeps_candidate_for_owner_reconciliation(): void
    {
        $this->failUpload('nested');
        $this->assertCount(1, $this->files);
    }

    public function test_active_pdo_cannot_authorize_cleanup(): void
    {
        $this->failUpload('active-pdo');
        $this->assertCount(1, $this->files);
    }

    public function test_connection_inspection_failure_preserves_candidate(): void
    {
        $this->failUpload('inspection-failure');
        $this->assertCount(1, $this->files);
    }

    public function test_cleanup_failure_reports_attention_without_replay_advice(): void
    {
        $failure = $this->failUpload('cleanup-failure');
        $this->assertInstanceOf(ServiceUnavailableHttpException::class, $failure);
        $this->assertStringContainsString('Reload Documents', $failure->getMessage());
        $this->assertCount(1, $this->files);
    }

    public function test_cleanup_exception_reports_attention_without_masking_outcome(): void
    {
        $failure = $this->failUpload('cleanup-throw');
        $this->assertInstanceOf(ServiceUnavailableHttpException::class, $failure);
        $this->assertStringContainsString('Reload Documents', $failure->getMessage());
        $this->assertCount(1, $this->files);
    }
}
