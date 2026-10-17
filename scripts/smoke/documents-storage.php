<?php

declare(strict_types=1);
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Storage;

/*
|------------------------------------------------------------------------------
| Cross-process private-documents storage probe
|------------------------------------------------------------------------------
|
| Boots the application in a bare PHP process (no HTTP request, no registered
| Artisan command) and performs exactly one action against the configured
| `documents` disk. `scripts/smoke/documents-storage.sh` invokes it three times
| as three separate OS processes (write -> read -> delete), so the result
| reflects the real web / worker / scheduler process split.
|
| Contract proven: a file written by one application process is readable by a
| different application process using the same configuration. This holds when
| the processes either share a filesystem path (single host, shared volume) or
| point at the same object-storage bucket (`DOCUMENTS_DISK=s3`). It does NOT
| hold when each service has its own private container filesystem, which is why
| the deployment notes require `DOCUMENTS_DISK=s3` as soon as a second process
| must read document bytes (e.g. more than one web replica).
*/

$root = rtrim((string) (getenv('UIM_SMOKE_ROOT') ?: dirname(__DIR__, 2)), '/');
$action = $argv[1] ?? '';
$key = (string) getenv('UIM_SMOKE_KEY');
$payload = (string) getenv('UIM_SMOKE_PAYLOAD');

if ($action === '' || $key === '' || $payload === '') {
    fwrite(STDERR, "usage: UIM_SMOKE_KEY=... UIM_SMOKE_PAYLOAD=... php documents-storage.php <describe|write|read|delete>\n");

    exit(2);
}

if (! is_file($root.'/vendor/autoload.php')) {
    fwrite(STDERR, "Composer dependencies are missing at {$root}/vendor. Run `composer install` first.\n");

    exit(2);
}

require $root.'/vendor/autoload.php';

$app = require $root.'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if ($app->environment('production')) {
    fwrite(STDERR, "Refusing to run the storage smoke test with APP_ENV=production.\n");

    exit(2);
}

$disk = Storage::disk('documents');
$config = (array) config('filesystems.disks.documents', []);

try {
    switch ($action) {
        case 'describe':
            printf(
                "disk=documents driver=%s\n",
                (string) ($config['driver'] ?? 'unknown'),
            );
            if (isset($config['root'])) {
                printf("root=%s\n", (string) $config['root']);
            }
            if (isset($config['bucket'])) {
                printf("bucket=%s\n", (string) $config['bucket']);
            }
            printf("environment=%s\n", (string) $app->environment());

            break;

        case 'write':
            if (! $disk->put($key, $payload)) {
                fwrite(STDERR, "Write failed for {$key}.\n");

                exit(1);
            }
            if (! $disk->exists($key)) {
                fwrite(STDERR, "File {$key} is not visible immediately after writing.\n");

                exit(1);
            }
            echo "wrote {$key} (".strlen($payload)." bytes)\n";

            break;

        case 'read':
            if (! $disk->exists($key)) {
                fwrite(STDERR, "Cross-process read failed: {$key} was not found by this process.\n");

                exit(1);
            }
            $read = (string) $disk->get($key);
            if ($read !== $payload) {
                fwrite(STDERR, "Cross-process read returned different bytes for {$key}.\n");

                exit(1);
            }
            echo "read {$key} from a separate process (".strlen($read)." bytes)\n";

            break;

        case 'delete':
            $disk->delete($key);
            echo "deleted {$key}\n";

            break;

        default:
            fwrite(STDERR, "Unknown action: {$action}\n");

            exit(2);
    }
} catch (Throwable $e) {
    fwrite(STDERR, sprintf("Storage smoke action %s failed: %s\n", $action, $e->getMessage()));

    exit(1);
}
