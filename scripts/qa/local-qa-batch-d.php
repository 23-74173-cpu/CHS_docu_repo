<?php

use Illuminate\Foundation\Application;

/** Preparation only. No Feature inclusion, application boot or database execution. */
final class LocalQaBatchD
{
    /** @return array{selection: string, methods: int, cases: int, isolation: string, schema: string} */
    public static function plan(): array
    {
        $cases = self::cases();

        return [
            'selection' => 'tests/Feature/BatchDProtectedActionsTest.php',
            'methods' => 27,
            'cases' => count($cases),
            // Real commits are required; an enclosing rollback transaction is invalid.
            // Retain each case's physical schema/ledger; never truncate audit evidence.
            'isolation' => 'fresh-physical-schema-per-case',
            'schema' => LocalQaDatabase::DATABASE,
        ];
    }

    /**
     * Fixed source-only case inventory. Does not require/discover the Feature class.
     * These extra schemas are a review plan, NOT accepted by the current local runner.
     *
     * @return list<array{method: string, dataset: ?string, schema: string}>
     */
    public static function cases(): array
    {
        $source = file_get_contents(dirname(__DIR__, 2).'/tests/Feature/BatchDProtectedActionsTest.php');
        if (! is_string($source) || preg_match_all("/(?:#\\[DataProvider\\('([^']+)'\\)\\]\\s*)?public function (test_[a-z0-9_]+)\\(/", $source, $methods, PREG_SET_ORDER) !== 27) {
            throw new RuntimeException('Batch D prepared selection changed; review the case inventory.');
        }
        $cases = [];
        foreach ($methods as $method) {
            $datasets = [null];
            if ($method[1] !== '') {
                if (! in_array($method[1], ['rejectedProofs', 'archiveFamilies', 'protectedRoutes'], true)
                    || preg_match('/public static function '.preg_quote($method[1], '/').'\\(\\): array\\s*\\{(.*?)\\n    \\}/s', $source, $body) !== 1) {
                    throw new RuntimeException('Unexpected Batch D data provider.');
                }
                preg_match_all("/'([^']+)'\\s*=>\\s*\\[/", $body[1], $matches);
                $datasets = $matches[1];
            }
            foreach ($datasets as $dataset) {
                $cases[] = ['method' => $method[2], 'dataset' => $dataset, 'schema' => LocalQaDatabase::DATABASE.'_c'.sprintf('%02d', count($cases) + 1)];
            }
        }
        if (count($cases) !== 51) {
            throw new RuntimeException('Batch D must retain its exact 51 intended cases.');
        }

        return $cases;
    }

    /** @return array{method: string, dataset: ?string, schema: string} */
    public static function casePlan(int $index): array
    {
        $cases = self::cases();
        if (! array_key_exists($index, $cases)) {
            throw new RuntimeException('Only the exact prepared Batch D cases are permitted.');
        }

        return $cases[$index];
    }

    /** Data-only profile for the later reviewed bootstrap; never installs or boots it.
     *
     * @return array<string, mixed>
     */
    public static function configurationForCase(
        int $index,
        #[SensitiveParameter] string $password,
        #[SensitiveParameter] string $appKey,
        string $runtime,
    ): array {
        if (! str_starts_with($runtime, '/') || str_contains($runtime, '..') || str_contains($runtime, "\0")
            || str_starts_with($runtime, dirname(__DIR__, 2).'/')
            || ! str_starts_with($appKey, 'base64:') || strlen(base64_decode(substr($appKey, 7), true) ?: '') !== 32) {
            throw new RuntimeException('An isolated runtime and new QA application key are required.');
        }
        $case = self::casePlan($index);
        $config = LocalQaDatabase::configuration($password);
        $config['database']['connections']['mysql']['database'] = $case['schema'];
        $config['app']['key'] = $appKey;
        $config['app']['url'] = 'http://127.0.0.1:8002';
        $config['cache'] = ['default' => 'file', 'stores' => ['file' => ['driver' => 'file', 'path' => $runtime.'/cache', 'lock_path' => $runtime.'/cache']]];
        $config['session'] = ['driver' => 'array'];
        $config['mail'] = ['default' => 'array', 'mailers' => ['array' => ['transport' => 'array']]];
        $config['queue'] = ['default' => 'sync', 'connections' => ['sync' => ['driver' => 'sync']]];
        $config['services'] = [];
        $config['filesystems'] = ['default' => 'documents', 'disks' => [
            'documents' => ['driver' => 'local', 'root' => $runtime.'/documents', 'visibility' => 'private', 'throw' => true],
            'public' => ['driver' => 'local', 'root' => $runtime.'/public', 'url' => '/storage', 'visibility' => 'public', 'throw' => true],
        ]];

        return $config;
    }

    public static function application(): Application
    {
        throw new RuntimeException('Option B Batch D harness is unarmed pending separate source review and exact per-case schema/application integration. No environment flag can arm it.');
    }
}
