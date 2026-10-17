<?php

namespace Tests\Feature;

use Tests\TestCase;

class DeploymentConfigTest extends TestCase
{
    /** @return array<int, string> */
    private function guestConfigKeys(): array
    {
        $keys = [];
        foreach (glob(base_path('config/*.php')) ?: [] as $file) {
            preg_match_all("/env\('(GUEST_[A-Z0-9_]+)'/", (string) file_get_contents($file), $matches);
            $keys = array_merge($keys, $matches[1]);
        }

        $keys = array_values(array_unique($keys));
        sort($keys);

        return $keys;
    }

    /** @return array<string, string> */
    private function parseIniFile(string $relativePath): array
    {
        $settings = [];
        foreach (file(base_path($relativePath), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
            if (str_starts_with(trim($line), ';')) {
                continue;
            }
            if (preg_match('/^\s*([A-Za-z_][A-Za-z0-9_]*)\s*=\s*(.+?)\s*$/', $line, $matches)) {
                $settings[strtolower($matches[1])] = trim($matches[2]);
            }
        }

        return $settings;
    }

    private function toBytes(string $value): int
    {
        $value = trim($value);
        $number = (int) $value;

        return match (strtolower(substr($value, -1))) {
            'g' => $number * 1024 ** 3,
            'm' => $number * 1024 ** 2,
            'k' => $number * 1024,
            default => $number,
        };
    }

    public function test_document_upload_php_limits_exceed_the_business_limit(): void
    {
        $ini = $this->parseIniFile('docker/php.ini');

        $this->assertArrayHasKey('upload_max_filesize', $ini);
        $this->assertArrayHasKey('post_max_size', $ini);

        $businessBytes = ((int) config('documents.max_kb')) * 1024;
        $upload = $this->toBytes($ini['upload_max_filesize']);
        $post = $this->toBytes($ini['post_max_size']);

        $this->assertGreaterThanOrEqual($businessBytes, $upload, 'upload_max_filesize must reach the document business limit.');
        $this->assertGreaterThan($upload, $post, 'post_max_size must exceed upload_max_filesize for multipart overhead.');

        // The image must actually install the override.
        $dockerfile = (string) file_get_contents(base_path('Dockerfile'));
        $this->assertStringContainsString('docker/php.ini', $dockerfile);
        $this->assertStringContainsString('/usr/local/etc/php/conf.d/', $dockerfile);
    }

    public function test_database_queue_retry_after_exceeds_the_worker_timeout(): void
    {
        $worker = (string) file_get_contents(base_path('docker/start-worker.sh'));
        $this->assertSame(1, preg_match('/--timeout=(\d+)/', $worker, $matches));
        $timeout = (int) $matches[1];

        $this->assertGreaterThan(
            $timeout,
            (int) config('queue.connections.database.retry_after'),
            'queue.connections.database.retry_after must exceed the queue:work --timeout.'
        );

        // The shipped default (independent of any local .env) must be safe too.
        $queue = (string) file_get_contents(base_path('config/queue.php'));
        $this->assertSame(1, preg_match("/'retry_after' => \(int\) env\('DB_QUEUE_RETRY_AFTER', (\d+)\)/", $queue, $matches));
        $this->assertGreaterThan($timeout, (int) $matches[1]);
    }

    public function test_env_examples_document_the_guest_intake_keys(): void
    {
        $guestKeys = $this->guestConfigKeys();
        $this->assertNotEmpty($guestKeys);

        foreach (['.env.example', 'deploy/railway.env.example'] as $path) {
            $contents = (string) file_get_contents(base_path($path));
            foreach ($guestKeys as $key) {
                $this->assertStringContainsString($key, $contents, "{$path} must document {$key}.");
            }
            $this->assertStringContainsString('MAIL_MAILER', $contents, "{$path} must document the mail transport.");
        }

        $railway = (string) file_get_contents(base_path('deploy/railway.env.example'));
        $this->assertStringContainsString('DB_QUEUE_RETRY_AFTER', $railway);
    }
}
