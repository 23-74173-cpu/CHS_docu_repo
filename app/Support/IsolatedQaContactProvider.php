<?php

namespace App\Support;

use Closure;
use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use RuntimeException;

/** Process-local data source for a minimal QA container, never a Laravel application. */
final class IsolatedQaContactProvider
{
    private static ?Container $owner = null;

    private static bool $isolatedProcess = false;

    public static function scope(Container $container, Closure $operation): mixed
    {
        self::require(self::$owner === null);
        self::assertContainer($container);
        self::$isolatedProcess = true;
        self::$owner = $container;

        try {
            return $operation();
        } finally {
            self::$owner = null;
        }
    }

    /**
     * Null means the ordinary application keeps its original authoritative records.
     * An isolated bare container is never allowed to fall back to those records.
     *
     * @return list<array{key: string, name: string, email: string, status: string, verification_note: string, assignments: list<array{committee: ?string, position: string}>}>|null
     */
    public static function current(): ?array
    {
        $container = Container::getInstance();
        if (self::$owner === null) {
            self::require(! self::$isolatedProcess && $container::class !== Container::class);

            return null;
        }

        self::require($container === self::$owner);
        self::assertContainer($container);
        $records = [];
        foreach (['council', 'cfim', 'chear', 'cads'] as $key) {
            $records[] = [
                'key' => $key === 'council' ? 'council' : 'qa-'.$key,
                'name' => 'SYNTHETIC QA '.$key,
                'email' => 'qa-'.$key.'@example.invalid',
                'status' => 'verified',
                'verification_note' => 'SYNTHETIC QA ONLY — not a real contact.',
                'assignments' => [[
                    'committee' => $key === 'council' ? null : $key,
                    'position' => $key === 'council' ? 'General contact' : 'Member',
                ]],
            ];
        }

        return $records;
    }

    private static function assertContainer(Container $container): void
    {
        self::require(PHP_SAPI === 'cli');
        // Application subclasses (including production, staging and ordinary UAT)
        // cannot opt in through config, environment, a binding or an argument.
        self::require($container::class === Container::class && Container::getInstance() === $container);
        self::require($container->bound('env') && $container->get('env') === 'testing');
        self::require($container->bound('config'));
        $config = $container->get('config');
        self::require($config instanceof Repository);
        self::require($config->get('app.env') === 'testing');
        self::require($config->get('cache.default') === 'array');
        self::require($config->get('committees.allow_demo') === false);
    }

    private static function require(bool $condition): void
    {
        if (! $condition) {
            throw new RuntimeException('Isolated QA contact source refused.');
        }
    }
}
