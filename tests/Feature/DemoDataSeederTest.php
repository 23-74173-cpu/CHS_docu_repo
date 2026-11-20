<?php

namespace Tests\Feature;

use App\Console\Commands\DemoRemove;
use App\Models\CommitteeRequest;
use App\Models\Document;
use App\Models\DocumentRequest;
use App\Models\GuestRequest;
use App\Models\User;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DemoDataSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('documents');
        config([
            'demo.password' => 'demo-test-password-16',
            'demo.manifest_path' => tempnam(sys_get_temp_dir(), 'demo-manifest-').'.json',
        ]);
    }

    public function test_demo_is_allowed_only_on_local_and_test_databases(): void
    {
        $this->assertFalse(DemoDataSeeder::allowedEnvironment('local', 'chs_uim'));
        $this->assertTrue(DemoDataSeeder::allowedEnvironment('testing', 'chs_uim_test'));
        $this->assertFalse(DemoDataSeeder::allowedEnvironment('production', 'chs_uim'));
        $this->assertFalse(DemoDataSeeder::allowedEnvironment('staging', 'chs_uim'));
        $this->assertFalse(DemoDataSeeder::allowedEnvironment('local', 'customer_prod'));
    }

    public function test_seeder_refuses_a_weak_password(): void
    {
        config(['demo.password' => 'short']);
        $this->expectException(\LogicException::class);
        (new DemoDataSeeder)->run();
    }

    public function test_seeding_twice_does_not_duplicate_records(): void
    {
        (new DemoDataSeeder)->run();
        $first = $this->counts();
        (new DemoDataSeeder)->run();
        $this->assertSame($first, $this->counts());

        $this->assertSame(15, User::where('email', 'like', 'demo.%@example.test')->count());
        $this->assertSame(16, CommitteeRequest::where('subject', 'like', '[DEMO]%')->count());
        $this->assertSame(1, CommitteeRequest::where('source', CommitteeRequest::SOURCE_IMPORTED)
            ->where('external_form_id', 'demo-seed-form')->count());
    }

    public function test_remove_deletes_only_demo_records(): void
    {
        $keeper = User::factory()->create(['email' => 'keeper@example.test']);
        (new DemoDataSeeder)->run();

        Artisan::call('demo:remove', ['--force' => true, '--no-interaction' => true]);

        $this->assertSame(0, User::where('email', 'like', 'demo.%@example.test')->count());
        $this->assertSame(0, CommitteeRequest::where('subject', 'like', '[DEMO]%')->count());
        $this->assertTrue($keeper->fresh()->exists());
        $this->assertFileDoesNotExist((string) config('demo.manifest_path'));
    }

    public function test_remove_refuses_without_a_manifest(): void
    {
        config(['demo.manifest_path' => sys_get_temp_dir().'/demo-manifest-missing-'.uniqid().'.json']);
        $status = Artisan::call('demo:remove', ['--force' => true, '--no-interaction' => true]);
        $this->assertSame(DemoRemove::FAILURE, $status);
    }

    /** @return array<string, int> */
    private function counts(): array
    {
        return [
            'users' => User::count(),
            'committee_requests' => CommitteeRequest::count(),
            'guest_requests' => GuestRequest::count(),
            'documents' => Document::count(),
            'document_requests' => DocumentRequest::count(),
        ];
    }
}
