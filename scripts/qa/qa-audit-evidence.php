#!/usr/bin/env php
<?php

/**
 * Phase 8.10 R3-01: owner-facing, file-only helper for a durable Batch A evidence directory.
 * PREPARATION ONLY. It never connects to a database, Docker or the network, never writes
 * evidence and never approves a run.
 *
 *   /usr/bin/php -n qa-audit-evidence.php verify <absolute-durable-directory>
 *   /usr/bin/php -n qa-audit-evidence.php preserve <directory> --approval <id> \
 *       --leftover .partial-baseline-<16hex>=<sha256> [...]
 *
 * `verify` prints the observed state (`complete`, `incomplete`, `interrupted`,
 * `inconsistent`) and never converts it into an approval. `preserve` retains interrupted
 * temporary files under their exact approved SHA-256; the run stays interrupted.
 *
 * It refuses inside an approval-bearing runner context: the witness of its own evidence
 * cannot launder a partial run into a complete one.
 */

require_once __DIR__.'/qa-audit-evidence-vault.php';

function fail(string $message, int $code = 2): never
{
    fwrite(STDERR, $message."\n");
    exit($code);
}

foreach (['UIM_QA_ALLOW_SECURITY_AUDIT_NON_RESET', 'UIM_QA_APPROVED_BASELINE_SHA256', 'UIM_QA_ALLOW_MIGRATIONS', 'UIM_QA_SECURITY_AUDIT_RUNTIME_DIR'] as $key) {
    if (! in_array(getenv($key), [false, ''], true)) {
        fail('Refusing: this helper is an owner action, not part of a runner window.');
    }
}

$arguments = array_values(array_slice($argv, 1));
$command = array_shift($arguments);
$directory = array_shift($arguments);
if (! in_array($command, ['verify', 'preserve'], true) || ! is_string($directory) || ! str_starts_with($directory, '/')) {
    fail('Usage: verify <dir> | preserve <dir> --approval <id> --leftover <name>=<sha256> [...]');
}

try {
    if ($command === 'verify') {
        if ($arguments !== []) {
            fail('verify accepts exactly one directory.');
        }
        echo json_encode(QaAuditEvidenceVault::verify($directory), JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES), "\n";
        exit(0);
    }

    $options = ['--approval' => null, '--leftover' => []];
    for ($index = 0; $index < count($arguments); $index += 2) {
        $key = $arguments[$index];
        $value = $arguments[$index + 1] ?? null;
        if (! is_string($value) || ! array_key_exists($key, $options)) {
            fail('preserve takes --approval <id> and one --leftover <name>=<sha256> per file.');
        }
        if ($key === '--approval') {
            $options['--approval'] = $value;
        } else {
            [$name, $sha] = array_pad(explode('=', $value, 2), 2, '');
            $options['--leftover'][$name] = $sha;
        }
    }
    if (! is_string($options['--approval']) || $options['--leftover'] === []) {
        fail('preserve needs an approval id and at least one approved leftover.');
    }
    QaAuditEvidenceVault::preserveInterrupted($directory, $options['--approval'], $options['--leftover']);
    echo json_encode(QaAuditEvidenceVault::verify($directory), JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES), "\n";
} catch (Throwable) {
    fail('Refusing: the evidence directory is missing, corrupted, incomplete or not privately held (details withheld).');
}
