<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\DocumentActivity;
use App\Models\User;
use App\Models\UserCommitteeAssignment;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Phase7PerformanceEvidenceTest extends TestCase
{
    use RefreshDatabase;

    private const DOCUMENT_COUNT = 5000;

    private const LATENCY_SAMPLES = 7;

    public function test_synthetic_portal_and_large_export_performance_is_measured(): void
    {
        $member = User::factory()->create([
            'name' => 'Phase 7 Synthetic Member',
            'email' => 'phase7-performance-member@example.test',
            'role' => User::ROLE_MEMBER,
            'committee_key' => 'cfim',
            'position' => 'Member',
        ]);
        UserCommitteeAssignment::create([
            'user_id' => $member->id,
            'committee_key' => 'cfim',
            'position' => 'Member',
            'active' => true,
        ]);
        $admin = User::factory()->create([
            'name' => 'Phase 7 Synthetic Administrator',
            'email' => 'phase7-performance-admin@example.test',
            'role' => User::ROLE_ADMIN,
            'admin_role' => null,
        ]);
        $this->insertDocuments($member, self::DOCUMENT_COUNT);
        $plan = DB::selectOne(
            'EXPLAIN SELECT id FROM documents WHERE committee_key = ? AND status = ? LIMIT 20',
            ['cfim', 'approved'],
        );
        $this->assertNotNull($plan);

        $countQueries = false;
        $queryCount = 0;
        $measurementName = '';
        $queryProfiles = [];
        DB::listen(function (QueryExecuted $query) use (&$countQueries, &$queryCount, &$measurementName, &$queryProfiles): void {
            if ($countQueries) {
                $queryCount++;
                $fingerprint = preg_replace('/\s+/', ' ', trim($query->sql));
                $profileKey = $measurementName."\0".$fingerprint;
                $queryProfiles[$profileKey] ??= [
                    'measurement' => $measurementName,
                    'sql' => $fingerprint,
                    'count' => 0,
                    'total_ms' => 0.0,
                    'max_ms' => 0.0,
                ];
                $queryProfiles[$profileKey]['count']++;
                $queryProfiles[$profileKey]['total_ms'] += $query->time;
                $queryProfiles[$profileKey]['max_ms'] = max($queryProfiles[$profileKey]['max_ms'], $query->time);
            }
        });

        $routes = [
            'member_dashboard' => [$member, '/member/dashboard'],
            'member_documents' => [$member, '/member/documents'],
            'member_search' => [$member, '/member/search?q=synthetic'],
            'member_tasks' => [$member, '/member/tasks'],
            'admin_dashboard' => [$admin, '/admin/dashboard'],
            'admin_documents' => [$admin, '/admin/documents'],
        ];
        $measurementName = 'warmup';

        foreach ($routes as [$actor, $uri]) {
            $this->actingAs($actor)->get($uri)->assertOk();
        }

        $requestSamples = [];
        foreach ($routes as $name => [$actor, $uri]) {
            $requestSamples[$name] = [];
            $measurementName = $name;
            for ($sample = 0; $sample < self::LATENCY_SAMPLES; $sample++) {
                $queryCount = 0;
                $countQueries = true;
                $startedAt = hrtime(true);
                $response = $this->actingAs($actor)->get($uri);
                $response->assertOk();
                $elapsedMilliseconds = (hrtime(true) - $startedAt) / 1_000_000;
                $countQueries = false;

                $requestSamples[$name][] = [
                    'milliseconds' => round($elapsedMilliseconds, 2),
                    'queries' => $queryCount,
                ];
            }
        }

        $exportSamples = [];
        $exportRows = 0;
        $exportBytes = 0;
        $exportPeakDelta = 0;
        $measurementName = 'admin_export';
        for ($sample = 0; $sample < 3; $sample++) {
            $baselineMemory = memory_get_usage(true);
            memory_reset_peak_usage();
            $queryCount = 0;
            $countQueries = true;
            $startedAt = hrtime(true);
            $response = $this->actingAs($admin)->get('/admin/documents/export?committee=cfim');
            $response->assertOk();
            $csv = $response->streamedContent();
            $elapsedMilliseconds = (hrtime(true) - $startedAt) / 1_000_000;
            $countQueries = false;

            $exportRows = substr_count($csv, "\n") - 1;
            $exportBytes = strlen($csv);
            $samplePeakDelta = memory_get_peak_usage(true) - $baselineMemory;
            $exportPeakDelta = max($exportPeakDelta, $samplePeakDelta);
            $exportSamples[] = [
                'milliseconds' => round($elapsedMilliseconds, 2),
                'queries' => $queryCount,
                'rows' => $exportRows,
                'bytes' => $exportBytes,
                'peak_memory_delta_bytes' => $samplePeakDelta,
            ];
            unset($csv, $response);
        }

        $this->assertSame(self::DOCUMENT_COUNT, $exportRows);
        $this->assertGreaterThan(100_000, $exportBytes);
        $this->assertSame(3, DocumentActivity::query()->where('action', DocumentActivity::EXPORTED)->count());

        $result = [
            'environment' => [
                'app_env' => app()->environment(),
                'php_version' => PHP_VERSION,
                'mysql_version' => DB::selectOne('SELECT VERSION() AS version')->version,
                'mysql_host' => config('database.connections.mysql.host'),
                'mysql_port' => config('database.connections.mysql.port'),
                'php_memory_limit' => ini_get('memory_limit'),
            ],
            'dataset' => [
                'synthetic_documents' => self::DOCUMENT_COUNT,
                'member_accounts' => 1,
                'admin_accounts' => 1,
                'committee' => 'cfim',
            ],
            'warmup_requests_per_route' => 1,
            'request_sample_count' => self::LATENCY_SAMPLES,
            'requests' => array_map(fn (array $samples): array => [
                'median_ms' => $this->percentile(array_column($samples, 'milliseconds'), 0.50),
                'p95_ms' => $this->percentile(array_column($samples, 'milliseconds'), 0.95),
                'samples' => $samples,
            ], $requestSamples),
            'query_plan' => [
                'query' => 'documents by committee_key and status, selecting id',
                'type' => $plan->type,
                'key' => $plan->key,
                'estimated_rows' => (int) $plan->rows,
                'extra' => $plan->Extra,
            ],
            'export_sample_count' => count($exportSamples),
            'export' => [
                'rows_excluding_header' => $exportRows,
                'bytes' => $exportBytes,
                'median_ms' => $this->percentile(array_column($exportSamples, 'milliseconds'), 0.50),
                'p95_ms' => $this->percentile(array_column($exportSamples, 'milliseconds'), 0.95),
                'samples' => $exportSamples,
                'peak_memory_delta_bytes' => $exportPeakDelta,
            ],
            'query_profiles' => collect($queryProfiles)
                ->groupBy('measurement')
                ->map(fn ($profiles, string $measurement): array => [
                    'samples' => $measurement === 'admin_export' ? 3 : self::LATENCY_SAMPLES,
                    'top_fingerprints' => $profiles
                        ->sortByDesc('count')
                        ->take(8)
                        ->map(fn (array $profile): array => [
                            'sql' => $profile['sql'],
                            'executions_per_request' => round($profile['count'] / ($measurement === 'admin_export' ? 3 : self::LATENCY_SAMPLES), 2),
                            'cumulative_query_ms' => round($profile['total_ms'], 2),
                            'max_query_ms' => round($profile['max_ms'], 2),
                        ])->values()->all(),
                ])->all(),
        ];

        fwrite(STDOUT, 'PHASE7_PERF_JSON '.json_encode($result, JSON_THROW_ON_ERROR).PHP_EOL);
    }

    private function insertDocuments(User $uploader, int $count): void
    {
        $timestamp = now()->toDateTimeString();

        foreach (array_chunk(range(1, $count), 500) as $chunk) {
            $rows = [];
            foreach ($chunk as $number) {
                $rows[] = [
                    'committee_key' => 'cfim',
                    'folder_id' => null,
                    'uploaded_by' => $uploader->id,
                    'title' => sprintf('Phase 7 Synthetic Document %05d', $number),
                    'description' => 'Synthetic performance measurement fixture.',
                    'original_name' => sprintf('phase7-synthetic-%05d.pdf', $number),
                    'stored_path' => sprintf('phase7/synthetic/%05d.pdf', $number),
                    'mime_type' => 'application/pdf',
                    'size' => 1024,
                    'hash' => hash('sha256', 'phase7-synthetic-'.$number),
                    'restricted' => false,
                    'archived_by' => null,
                    'archive_reason' => null,
                    'status' => 'approved',
                    'created_at' => $timestamp,
                    'updated_at' => $timestamp,
                    'deleted_at' => null,
                ];
            }

            Document::query()->insert($rows);
        }
    }

    /** @param  array<int, float>  $samples */
    private function percentile(array $samples, float $percentile): float
    {
        sort($samples);
        $index = (int) ceil($percentile * count($samples)) - 1;

        return round($samples[max(0, $index)], 2);
    }
}
