<?php

/**
 * Phase 8.10 E0: generate one owner-approved Batch D event contract from the reviewed
 * manifest. OFFLINE ONLY. It never connects to a database, Docker or the application and it
 * never approves itself.
 *
 * The manifest contains the expected (action, outcome, count) set for the cases whose
 * acceptance criteria require event completeness. Cases without a manifest entry have no
 * contract and must be recorded as `event_completeness: NOT VERIFIED` by the witness.
 *
 * Usage:
 *   php -n scripts/qa/qa3316-batch-d-contract.php \
 *     --case=1 --attempt=c01 --schema=test_uim_qa3316_batchd_c01 \
 *     --source-sha256=<64 hex> --approval-id=<owner approval id> [--out=<file>]
 *
 * The owner reviews and approves the emitted document before it is used. `--out` is
 * write-once (O_EXCL, mode 0600); an existing file is never overwritten.
 */
require_once __DIR__.'/qa3316-batch-d-witness.php';

if (PHP_SAPI !== 'cli' || realpath($_SERVER['SCRIPT_FILENAME'] ?? '') !== __FILE__) {
    fwrite(STDERR, "Refusing: this contract generator is a CLI-only offline tool.\n");
    exit(2);
}

/**
 * @param  list<string>  $arguments
 * @return array<string, string>
 */
function qa3316_batchd_contract_arguments(array $arguments): array
{
    $values = [];
    foreach ($arguments as $argument) {
        if (preg_match('/\A--(case|attempt|schema|source-sha256|approval-id|out)=(.*)\z/D', $argument, $match) !== 1) {
            throw new InvalidArgumentException('Unknown argument. Use only --case, --attempt, --schema, --source-sha256, --approval-id and optional --out.');
        }
        if (isset($values[$match[1]])) {
            throw new InvalidArgumentException('Duplicate argument: --'.$match[1]);
        }
        $values[$match[1]] = $match[2];
    }

    return $values;
}

try {
    $values = qa3316_batchd_contract_arguments(array_slice($argv, 1));
    foreach (['case', 'attempt', 'schema', 'source-sha256', 'approval-id'] as $required) {
        if (! isset($values[$required]) || $values[$required] === '') {
            throw new InvalidArgumentException('Missing required argument: --'.$required);
        }
    }
    if (preg_match('/\A(?:[1-9]|[1-4][0-9]|5[01])\z/D', $values['case']) !== 1) {
        throw new InvalidArgumentException('The case must be an integer from 1 through 51.');
    }
    $case = (int) $values['case'];
    if (preg_match('/\Ac(?:0[1-9]|[1-4][0-9]|5[01])(?:r[1-9])?\z/D', $values['attempt']) !== 1) {
        throw new InvalidArgumentException('The attempt must be cNN or cNNrK with the same case number.');
    }
    $attemptCase = (int) substr($values['attempt'], 1, 2);
    if ($attemptCase !== $case) {
        throw new InvalidArgumentException('The attempt does not belong to the selected case.');
    }
    $attemptNumber = Qa3316BatchDWitness::attemptNumber($values['attempt'], $case);
    $retry = str_contains($values['attempt'], 'r') ? 'r'.substr($values['attempt'], strpos($values['attempt'], 'r') + 1) : '';
    $schema = 'test_uim_qa3316_batchd_c'.str_pad((string) $case, 2, '0', STR_PAD_LEFT).$retry;
    if ($values['schema'] !== $schema) {
        throw new InvalidArgumentException('The schema does not belong to the selected case and attempt; expected '.$schema.'.');
    }
    if (preg_match('/\A[a-f0-9]{64}\z/D', $values['source-sha256']) !== 1) {
        throw new InvalidArgumentException('The source digest must be 64 lowercase hexadecimal characters.');
    }
    if (preg_match('/\A[a-zA-Z0-9_-]{8,80}\z/D', $values['approval-id']) !== 1) {
        throw new InvalidArgumentException('The approval ID must be 8-80 letters, digits, underscores or hyphens.');
    }

    $manifestPath = __DIR__.'/qa3316-batch-d-event-contracts.json';
    $manifest = json_decode(file_get_contents($manifestPath), true, 512, JSON_THROW_ON_ERROR);
    if (! is_array($manifest) || ($manifest['format'] ?? null) !== 'uim-qa3316-batchd-event-contract-manifest-v1'
        || ! is_array($manifest['cases'] ?? null)) {
        throw new RuntimeException('The reviewed event-contract manifest is not in the expected format.');
    }
    $entry = $manifest['cases'][(string) $case] ?? null;
    if (! is_array($entry)) {
        throw new RuntimeException('No event contract is prepared for case '.$case.'; record event completeness as NOT VERIFIED.');
    }
    if (array_keys($entry) !== ['method', 'closed', 'basis', 'events'] || ! is_string($entry['method'])
        || ! is_bool($entry['closed']) || ! is_string($entry['basis']) || ! is_array($entry['events']) || ! array_is_list($entry['events'])) {
        throw new RuntimeException('The manifest entry for case '.$case.' is malformed.');
    }

    $contract = [
        'format' => Qa3316BatchDWitness::CONTRACT_FORMAT,
        'case' => $case,
        'attempt' => $values['attempt'],
        'schema' => $schema,
        'source_sha256' => $values['source-sha256'],
        'approval_id' => $values['approval-id'],
        'closed' => $entry['closed'],
        'events' => $entry['events'],
    ];
    // Reuse the witness's exact contract validator. The synthetic result supplies only the
    // four binding fields assertContract() reads; no database or application boot occurs.
    Qa3316BatchDWitness::assertContract($contract, [
        'case' => $case,
        'attempt' => $attemptNumber,
        'schema' => $schema,
        'source_sha256' => $values['source-sha256'],
    ]);
    $encoded = Qa3316BatchDWitness::encode($contract)."\n";
    if (isset($values['out'])) {
        if ($values['out'] === '' || str_contains($values['out'], "\0")) {
            throw new InvalidArgumentException('The output path is empty or invalid.');
        }
        $handle = fopen($values['out'], 'x');
        if ($handle === false) {
            throw new RuntimeException('Refusing to overwrite an existing contract file: '.$values['out']);
        }
        try {
            if (fwrite($handle, $encoded) !== strlen($encoded) || ! fflush($handle)) {
                throw new RuntimeException('The contract file could not be written completely.');
            }
            @chmod($values['out'], 0600);
        } finally {
            fclose($handle);
        }
        fwrite(STDOUT, "Wrote case {$case} contract to {$values['out']}\n");
    } else {
        fwrite(STDOUT, $encoded);
    }
} catch (Throwable $error) {
    fwrite(STDERR, 'Refusing: '.$error->getMessage()."\n");
    exit(2);
}
