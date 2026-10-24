<?php

use Dotenv\Dotenv;
use Symfony\Component\Process\Process;

require dirname(__DIR__).'/vendor/autoload.php';

$root = dirname(__DIR__);
$action = $argv[1] ?? 'check';
if (! in_array($action, ['check', 'seed', 'serve'], true) || ! is_file($root.'/.env.testing')) {
    fwrite(STDERR, "Usage: php scripts/uat.php [check|seed|serve]; .env.testing is required.\n");
    exit(1);
}

// Never fall back to the development environment or its cached configuration.
$environment = Dotenv::parse(file_get_contents($root.'/.env.testing'));
if (! is_file($root.'/.env.uat')) {
    $handle = fopen($root.'/.env.uat', 'x');
    if ($handle === false) {
        throw new RuntimeException('Cannot create the private UAT credential file.');
    }
    chmod($root.'/.env.uat', 0600);
    fwrite($handle, 'UAT_PASSWORD='.bin2hex(random_bytes(24)).PHP_EOL);
    fclose($handle);
}
$credentials = Dotenv::parse(file_get_contents($root.'/.env.uat'));
$storage = $root.'/storage/uat';
foreach (['framework/cache/data', 'framework/cache/locks', 'framework/sessions', 'framework/views', 'logs', 'app/private/documents', 'app/public'] as $directory) {
    if (! is_dir($storage.'/'.$directory)) {
        mkdir($storage.'/'.$directory, 0700, true);
    }
}
$environment = array_replace($environment, [
    'APP_ENV' => 'testing',
    'APP_DEBUG' => 'false',
    'APP_URL' => 'http://127.0.0.1:8001',
    'DB_CONNECTION' => 'mysql',
    'DB_DATABASE' => 'chs_uim_test',
    'DB_URL' => '',
    'SESSION_DRIVER' => 'database',
    'SESSION_CONNECTION' => 'mysql',
    'SESSION_COOKIE' => 'chs_uim_uat_session',
    'SESSION_DOMAIN' => '',
    'SESSION_SECURE_COOKIE' => 'false',
    'CACHE_STORE' => 'file',
    'CACHE_PREFIX' => 'chs_uim_uat_',
    'LARAVEL_STORAGE_PATH' => $storage,
    'APP_CONFIG_CACHE' => $storage.'/framework/config.php',
    'APP_ROUTES_CACHE' => $storage.'/framework/routes.php',
    'APP_EVENTS_CACHE' => $storage.'/framework/events.php',
    'APP_SERVICES_CACHE' => $storage.'/framework/services.php',
    'APP_PACKAGES_CACHE' => $storage.'/framework/packages.php',
    'VIEW_COMPILED_PATH' => $storage.'/framework/views',
    'DOCUMENTS_DISK' => 'local',
    'MAIL_MAILER' => 'array',
    'QUEUE_CONNECTION' => 'sync',
    'UIM_BROWSER_CHECK_ROUTES' => 'true',
    'UAT_PASSWORD' => $credentials['UAT_PASSWORD'] ?? '',
    'UIM_ALLOW_DEMO_COMMITTEES' => 'true',
]);

$check = new Process([PHP_BINARY, 'artisan', 'uat:check', '--no-interaction'], $root, $environment);
$check->setTimeout(30);
$check->run(fn (string $type, string $output) => fwrite($type === Process::ERR ? STDERR : STDOUT, $output));
if (! $check->isSuccessful() || $action === 'check') {
    exit($check->getExitCode());
}

if ($action === 'seed') {
    foreach (['UatTestSeeder', 'DemoCommitteeSeeder'] as $seeder) {
        $seed = new Process([PHP_BINARY, 'artisan', 'db:seed', '--class='.$seeder, '--no-interaction'], $root, $environment);
        $seed->setTimeout(null);
        $code = $seed->run(fn (string $type, string $output) => fwrite($type === Process::ERR ? STDERR : STDOUT, $output));
        if ($code !== 0) {
            exit($code);
        }
    }

    exit(0);
}

$process = new Process([PHP_BINARY, 'artisan', 'serve', '--host=127.0.0.1', '--port=8001', '--tries=1', '--no-reload', '--no-interaction'], $root, $environment);
$process->setTimeout(null);
exit($process->run(fn (string $type, string $output) => fwrite($type === Process::ERR ? STDERR : STDOUT, $output)));
