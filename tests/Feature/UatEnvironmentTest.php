<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\User;
use App\Services\FolderAccess;
use Database\Seeders\UatTestSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class UatEnvironmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_check_accepts_only_the_isolated_persistent_uat_configuration(): void
    {
        if (env('UIM_QA_ROLE') === 'phpunit') {
            $this->markTestSkipped('Persistent UAT configuration is not the PHPUnit QA target.');
        }

        $this->configureUat();

        $this->artisan('uat:check')->expectsOutputToContain('UAT verified')->assertSuccessful();
    }

    #[DataProvider('unsafeConfiguration')]
    public function test_check_rejects_unsafe_configuration(string $key, mixed $value): void
    {
        $this->configureUat();
        config([$key => $value]);

        $this->artisan('uat:check')->assertFailed();
    }

    public static function unsafeConfiguration(): array
    {
        return [
            'non-persistent sessions' => ['session.driver', 'array'],
            'shared cookies' => ['session.cookie', 'laravel-session'],
            'shared cache' => ['cache.prefix', 'laravel-cache-'],
            'remote document storage' => ['filesystems.disks.documents.driver', 's3'],
            'development document root' => ['filesystems.disks.documents.root', '/development/documents'],
            'missing credential' => ['uat.password', null],
            'development database' => ['database.connections.mysql.database', 'chs_uim'],
        ];
    }

    public function test_check_rejects_shared_storage(): void
    {
        $this->configureUat();
        app()->useStoragePath(base_path('storage'));

        $this->artisan('uat:check')->assertFailed();
    }

    public function test_bootstrap_honors_inherited_storage_path_without_environment_superglobals(): void
    {
        $process = new Process([
            PHP_BINARY,
            '-r',
            'require "vendor/autoload.php"; unset($_ENV["LARAVEL_STORAGE_PATH"], $_SERVER["LARAVEL_STORAGE_PATH"]); $app = require "bootstrap/app.php"; echo $app->storagePath();',
        ], base_path(), ['LARAVEL_STORAGE_PATH' => base_path('storage/uat')]);
        $process->mustRun();

        $this->assertSame(base_path('storage/uat'), $process->getOutput());
    }

    #[DataProvider('invalidCredentials')]
    public function test_seeder_rejects_invalid_credentials_before_writing_data(mixed $password): void
    {
        $this->configureUat();
        config(['uat.password' => $password]);
        Storage::fake('documents');

        try {
            $this->seed(UatTestSeeder::class);
            $this->fail('Seeding must reject an invalid UAT credential.');
        } catch (\LogicException $exception) {
            $this->assertStringContainsString('private UAT_PASSWORD', $exception->getMessage());
        }

        $this->assertDatabaseCount('users', 0);
        Storage::disk('documents')->assertDirectoryEmpty('/');
    }

    public static function invalidCredentials(): array
    {
        return [
            'missing' => [null],
            'empty' => [''],
            'too short' => [Str::random(15)],
            'not a string' => [1234567890123456],
        ];
    }

    #[DataProvider('unsafeSeederStorage')]
    public function test_seeder_rejects_unsafe_storage_even_in_testing(string $key, mixed $value): void
    {
        $this->configureUat();
        Storage::fake('documents');
        if ($key === 'storage') {
            app()->useStoragePath(base_path('storage'));
        } elseif ($value !== null) {
            config([$key => $value]);
        }

        try {
            $this->seed(UatTestSeeder::class);
            $this->fail('Seeding must reject unsafe UAT storage.');
        } catch (\LogicException $exception) {
            $this->assertStringContainsString('isolated local storage', $exception->getMessage());
        }

        $this->assertDatabaseCount('users', 0);
        Storage::disk('documents')->assertDirectoryEmpty('/');
    }

    public static function unsafeSeederStorage(): array
    {
        return [
            'shared application storage' => ['storage', null],
            'remote driver' => ['filesystems.disks.documents.driver', 's3'],
            'shared documents root' => ['filesystems.disks.documents.root', '/development/documents'],
            'resolved disk differs from configuration' => ['resolved disk', null],
        ];
    }

    public function test_seeder_rejects_non_testing_environment_before_writing_data(): void
    {
        $this->configureUat();
        app()->instance('env', 'local');

        $this->expectException(\LogicException::class);
        $this->seed(UatTestSeeder::class);
    }

    public function test_seeder_rejects_a_configured_database_mismatch_before_writing_data(): void
    {
        $this->configureUat();
        config(['database.connections.mysql.database' => 'chs_uim']);
        Storage::fake('documents');

        try {
            $this->seed(UatTestSeeder::class);
            $this->fail('Seeding must reject a configured database mismatch.');
        } catch (\LogicException $exception) {
            $this->assertStringContainsString('explicitly authorized QA schema', $exception->getMessage());
        }

        $this->assertDatabaseCount('users', 0);
        Storage::disk('documents')->assertDirectoryEmpty('/');
    }

    public function test_seeded_password_comes_from_private_configuration(): void
    {
        $this->configureUat();
        $password = Str::random(16);
        config(['uat.password' => $password]);

        $this->seed(UatTestSeeder::class);

        $this->assertTrue(Hash::check($password, User::where('email', 'uat.adviser@example.test')->firstOrFail()->password));
        Storage::disk('documents')->assertExists('uat/uat-cfim-budget.txt');

        $document = Document::query()->where('hash', hash('sha256', 'uat-cfim-document'))->firstOrFail();
        $this->assertSame(FolderAccess::committeeRoot('cfim')?->id, $document->folder_id);
    }

    private function configureUat(): void
    {
        app()->useStoragePath(getenv('UIM_QA_UAT_STORAGE_PATH') ?: base_path('storage/uat'));
        config([
            'session.driver' => 'database',
            'session.connection' => 'mysql',
            'session.cookie' => 'chs_uim_uat_session',
            'cache.default' => 'file',
            'cache.prefix' => 'chs_uim_uat_',
            'filesystems.disks.documents.driver' => 'local',
            'filesystems.disks.documents.root' => storage_path('app/private/documents'),
            'uat.password' => Str::random(48),
        ]);
        Storage::forgetDisk('documents');
    }
}
