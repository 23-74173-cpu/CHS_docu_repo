<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

if (is_file(__DIR__.'/../../scripts/qa/preflight-grants.php')) {
    require_once __DIR__.'/../../scripts/qa/preflight-grants.php';
}

/** Pure grant-shape checks; no framework boot, database, handoff or credentials. */
final class QaPreflightGrantContractTest extends TestCase
{
    /** @param list<string> $grants */
    private function grantContractMatches(array $grants, string $schema, string $account): bool
    {
        if (! function_exists('uimQaPreflightGrantsMatch')) {
            $this->fail('The isolated preflight grant contract is not implemented.');

            return false;
        }

        return uimQaPreflightGrantsMatch($grants, $schema, $account);
    }

    public function test_accepts_only_the_usage_and_exact_schema_all_privileges_grants(): void
    {
        $this->assertTrue($this->grantContractMatches([
            'GRANT USAGE ON *.* TO `uim_qa_phpunit`@`%`',
            'GRANT ALL PRIVILEGES ON `test\_uim\_qa3316\_phpunit`.* TO `uim_qa_phpunit`@`%`',
        ], 'test_uim_qa3316_phpunit', 'uim_qa_phpunit@%'));
    }

    public function test_rejects_global_extra_wrong_schema_or_grant_option_privileges(): void
    {
        $valid = [
            'GRANT USAGE ON *.* TO `uim_qa_phpunit`@`%`',
            'GRANT ALL PRIVILEGES ON `test_uim_qa3316_phpunit`.* TO `uim_qa_phpunit`@`%`',
        ];

        foreach ([
            [...$valid, 'GRANT SELECT ON *.* TO `uim_qa_phpunit`@`%`'],
            ['GRANT ALL PRIVILEGES ON *.* TO `uim_qa_phpunit`@`%`', $valid[0]],
            [$valid[0], 'GRANT ALL PRIVILEGES ON `test_uim_other`.* TO `uim_qa_phpunit`@`%`'],
            [$valid[0], $valid[1].' WITH GRANT OPTION'],
            [$valid[0]],
        ] as $grants) {
            $this->assertFalse($this->grantContractMatches($grants, 'test_uim_qa3316_phpunit', 'uim_qa_phpunit@%'));
        }
    }
}
