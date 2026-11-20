<?php

require_once __DIR__.'/qa3316-batch-d.php';
require_once __DIR__.'/qa3316-batch-d-state.php';
require_once __DIR__.'/qa3316-batch-d-owner-token.php';

/**
 * Phase 8.10 E2: runner-context ledger transitions for the owner execution helper.
 *
 * This CLI runs as the runner (the state directory owner), never as root or the custody
 * owner. Every owner-only transition requires an inherited owner-token descriptor. The
 * runner can therefore not mint an approval, mark a case witnessed/revoked, or close a case
 * it did not run. It cannot append the owner head journal either; that is a separate
 * owner-only CLI.
 */
final class Qa3316BatchDStateCli
{
    public static function main(array $arguments): int
    {
        try {
            $options = self::arguments($arguments);
            $ownerUid = self::ownerUid();
            self::require(posix_geteuid() !== 0 && posix_geteuid() !== $ownerUid);
            $state = $options['state-dir'];
            self::require(self::isPrivateDirectory($state));
            $action = $options['action'];
            if ($action === 'inspect') {
                $ledger = Qa3316BatchDState::open($state, $options['expected-head']);
                self::emit(['head' => $ledger->head(), 'entries' => $ledger->entries(), 'active' => $ledger->active()]);

                return 0;
            }
            $token = Qa3316BatchDOwnerToken::read(
                (int) $options['token-fd'], $ownerUid, $options['approval-id'], $options['expires-at'],
                self::expectation($action, $options), time(),
            );
            if ($action === 'initialize') {
                $ledger = Qa3316BatchDState::initialize($state, $token['approval_id']);
                self::emit(['head' => $ledger->head(), 'generation' => 0]);

                return 0;
            }
            $ledger = Qa3316BatchDState::open($state, $options['expected-head']);
            if ($action === 'recover') {
                $ledger->recover($token['schema'], $token['approval_id'], $token['run_uuid']);
                self::emit(['head' => $ledger->head(), 'schema' => $token['schema'], 'state' => 'failed']);

                return 0;
            }
            if ($action === 'begin') {
                $schema = $ledger->begin($token['case'], $token['attempt'], null, self::grants($options['grants-stdin']), $token['run_uuid']);
                self::emit(['head' => $ledger->head(), 'schema' => $schema]);

                return 0;
            }
            $grants = in_array($token['transition'], ['revoked', 'failed-revoked'], true) ? self::grants($options['grants-stdin']) : null;
            $ledger->advance($token['schema'], $token['transition'], $token['run_uuid'], $grants);
            self::emit(['head' => $ledger->head(), 'schema' => $token['schema'], 'state' => $token['transition']]);

            return 0;
        } catch (Throwable) {
            fwrite(STDERR, "Batch D state transition refused: preserve the ledger and stop. No retry.\n");

            return 2;
        }
    }

    /** @param list<string> $arguments @return array<string, string> */
    private static function arguments(array $arguments): array
    {
        $values = [];
        foreach ($arguments as $argument) {
            if (preg_match('/\A--(action|state-dir|approval-id|expires-at|token-fd|expected-head|grants-stdin|transition)=(.*)\z/D', $argument, $match) !== 1) {
                throw new InvalidArgumentException('Unknown state argument.');
            }
            if (isset($values[$match[1]])) {
                throw new InvalidArgumentException('Duplicate state argument.');
            }
            $values[$match[1]] = $match[2];
        }
        self::require(isset($values['action']) && in_array($values['action'], ['initialize', 'inspect', 'recover', 'begin', 'advance'], true));
        $required = $values['action'] === 'inspect'
            ? ['action', 'state-dir', 'expected-head']
            : ['action', 'state-dir', 'approval-id', 'expires-at', 'token-fd'];
        foreach ($required as $key) {
            self::require(isset($values[$key]) && $values[$key] !== '');
        }
        if (isset($values['token-fd'])) {
            self::require(preg_match('/\A(?:[3-9]|[1-9][0-9]{1,5})\z/D', $values['token-fd']) === 1);
        }
        self::require(str_starts_with($values['state-dir'], '/') && ! str_contains($values['state-dir'], "\0"));
        if (! in_array($values['action'], ['initialize', 'inspect'], true)) {
            self::require(isset($values['expected-head']) && $values['expected-head'] !== '');
        }
        if ($values['action'] === 'begin' || isset($values['grants-stdin'])) {
            self::require(($values['grants-stdin'] ?? '') === '1');
        }
        if ($values['action'] === 'advance') {
            self::require(isset($values['transition']) && $values['transition'] !== '');
            $values['grants-stdin'] = ($values['grants-stdin'] ?? '') === '1' ? '1' : '0';
        }

        return $values;
    }

    /** @param array<string, string> $options @return array<string, mixed> */
    private static function expectation(string $action, array $options): array
    {
        if ($action === 'initialize') {
            return ['kind' => 'STATE_INIT', 'transition' => 'initialize'];
        }
        $expectedHead = $options['expected-head'];
        self::require(preg_match('/\A([a-f0-9]{32}):([0-9]{1,9}):([a-f0-9]{64})\z/D', $expectedHead, $match) === 1);
        if ($action === 'recover') {
            return ['kind' => 'TRANSITION', 'transition' => 'failed'];
        }
        if ($action === 'begin') {
            return ['kind' => 'TRANSITION', 'transition' => 'created'];
        }
        // The owner helper never asks the runner CLI to write the runner-owned `ran`/`failed`
        // transitions. Those are written by the runner itself after PHPUnit. Terminal
        // transitions use the separate TERMINAL approval kind minted by the owner helper.
        self::require(in_array($options['transition'] ?? '', ['granted', 'running', 'witnessed', 'revoked', 'failed-revoked'], true));
        if (in_array($options['transition'], ['revoked', 'failed-revoked'], true)) {
            return ['kind' => 'TERMINAL', 'transition' => $options['transition']];
        }

        return ['kind' => 'TRANSITION', 'transition' => $options['transition']];
    }

    /** @return list<string> */
    private static function grants(string $flag): array
    {
        self::require($flag === '1');
        $bytes = stream_get_contents(STDIN);
        self::require(is_string($bytes) && strlen($bytes) > 0 && strlen($bytes) <= 65536);
        $grants = json_decode($bytes, true, 8, JSON_THROW_ON_ERROR);
        self::require(is_array($grants) && array_is_list($grants) && $grants !== []);
        foreach ($grants as $grant) {
            self::require(is_string($grant) && $grant !== '' && ! str_contains($grant, "\0") && strlen($grant) <= 2048);
        }

        return array_values($grants);
    }

    private static function ownerUid(): int
    {
        $value = getenv('UIM_QA_BATCHD_OWNER_UID');
        self::require(is_string($value) && preg_match('/\A[1-9][0-9]{0,9}\z/D', $value) === 1);

        return (int) $value;
    }

    private static function isPrivateDirectory(string $directory): bool
    {
        clearstatcache(true, $directory);
        if (! str_starts_with($directory, '/') || $directory === '/' || str_contains($directory, "\0") || is_link($directory)
            || realpath($directory) !== $directory || ! is_dir($directory)) {
            return false;
        }
        $stat = lstat($directory);

        return $stat !== false && $stat['uid'] === posix_geteuid() && ($stat['mode'] & 0777) === 0700;
    }

    /** @param array<string, mixed> $document */
    private static function emit(array $document): void
    {
        fwrite(STDOUT, json_encode($document, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES)."\n");
    }

    private static function require(bool $condition): void
    {
        if (! $condition) {
            throw new RuntimeException('Batch D state CLI refused.');
        }
    }
}

if (PHP_SAPI !== 'cli' || realpath($_SERVER['SCRIPT_FILENAME'] ?? '') !== __FILE__) {
    fwrite(STDERR, "Refusing: the Batch D state CLI is a CLI-only tool.\n");
    exit(2);
}

exit(Qa3316BatchDStateCli::main(array_values(array_slice($argv, 1))));
