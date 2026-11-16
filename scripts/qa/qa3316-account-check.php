<?php

require_once __DIR__.'/qa3316-audit-profile.php';
require_once __DIR__.'/qa3316-batch-d.php';

/**
 * Phase 8.10 F2-06 / F-07: read-only account host and privilege verification for 3316.
 * PREPARATION ONLY.
 *
 * Review text for the read-only statements the owner may authorize (A-1, D-2, each D-3), plus
 * pure checks that evaluate their captured, secret-free output. Nothing here connects, creates
 * an account, changes a grant or reads a credential; there is no entry point.
 */
final class Qa3316AccountCheck
{
    /** Observed bridge gateway (docker network inspect, 12 Nov 2026); not yet measured as USER(). */
    public const GATEWAY = '172.19.0.1';

    /** Recorded existing-account host; independent of proposed Batch A / Batch D hosts. */
    public const EXISTING_ACCOUNT_HOST = '%';

    /** Existing 3316 accounts and their schemas (scripts/qa/provision.sh:165-170). */
    public const EXISTING = [
        'uim_qa_phpunit' => 'test_uim_qa3316_phpunit',
        'uim_qa_browser' => 'test_uim_qa3316_browser',
        'uim_qa_browser_write' => 'test_uim_qa3316_browser_write',
    ];

    /**
     * Read-only statements, grouped by who runs them. None changes state; the admin group needs
     * the owner's separate authorization because it uses the privileged credential.
     *
     * @return array<string, list<string>>
     */
    public static function measurementSql(): array
    {
        $accounts = [
            ...array_fill_keys(array_keys(self::EXISTING), self::EXISTING_ACCOUNT_HOST),
            Qa3316AuditProfile::RUNNER => Qa3316AuditProfile::ACCOUNT_HOST,
            Qa3316AuditProfile::WITNESS => Qa3316AuditProfile::ACCOUNT_HOST,
            Qa3316BatchD::RUNNER => Qa3316BatchD::ACCOUNT_HOST,
            Qa3316BatchD::WITNESS => Qa3316BatchD::ACCOUNT_HOST,
        ];
        $show = array_map(fn ($a, $host) => "SHOW GRANTS FOR '".$a."'@'".$host."'", array_keys($accounts), array_values($accounts));

        return [
            // An existing unprivileged account over the published port: where MySQL sees the client.
            'unprivileged-source' => ['SELECT USER() AS session_user, CURRENT_USER() AS matched_account, @@GLOBAL.skip_name_resolve AS skip_name_resolve'],
            // Bootstrap admin, read-only (A-1): accounts, effective grants, settings, sessions.
            'admin-read-only' => [
                "SELECT user, host, account_locked, password_expired, plugin FROM mysql.user WHERE user LIKE 'uim\\_qa%' ORDER BY user, host",
                ...$show,
                'SELECT @@GLOBAL.partial_revokes AS partial_revokes, @@GLOBAL.skip_name_resolve AS skip_name_resolve, @@GLOBAL.local_infile AS local_infile, @@GLOBAL.event_scheduler AS event_scheduler',
                "SELECT USER, HOST, DB, COMMAND FROM information_schema.PROCESSLIST WHERE USER LIKE 'uim\\_qa%' ORDER BY USER, HOST",
                'SELECT SCHEMA_NAME FROM information_schema.SCHEMATA ORDER BY SCHEMA_NAME',
            ],
            // After every Batch D revoke (D-3): a NEW runner connection, then the admin session view.
            'post-revoke' => [
                'SHOW GRANTS FOR CURRENT_USER()',
                "SELECT COUNT(*) AS sessions FROM information_schema.PROCESSLIST WHERE USER = '".Qa3316BatchD::RUNNER."'",
            ],
        ];
    }

    /**
     * Evaluates `SELECT USER(), CURRENT_USER()` from one connection. Returns the measured client
     * host. With a pinned host, the matched account must be exactly that host; with '%', the
     * session must still come from the observed gateway, or the decision returns to the owner.
     */
    public static function connectionSource(string $sessionUser, string $matchedAccount, string $username, string $accountHost, string|int $skipNameResolve): string
    {
        self::require(preg_match('/\A([a-z][a-z0-9_]{0,31})@([0-9.]{7,15})\z/D', $sessionUser, $session) === 1);
        self::require($session[1] === $username && $matchedAccount === $username.'@'.$accountHost);
        self::require(filter_var($session[2], FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) === $session[2]);
        // A pinned IP host is only exact when the server never matches by resolved name.
        self::require(in_array($skipNameResolve, [1, '1', 'ON'], true) || $accountHost === '%');
        self::require($session[2] === self::GATEWAY);
        self::require($accountHost === '%' || $accountHost === $session[2]);

        return $session[2];
    }

    /**
     * Which candidate schemas an existing schema-level grant scope would also cover. With
     * partial_revokes OFF, `_` and `%` in a scope are wildcards and `\` escapes them.
     *
     * @param  list<string>  $scopes  backtick-quoted scopes exactly as SHOW GRANTS prints them
     * @param  list<string>  $schemas
     * @return array<string, list<string>> scope => covered candidate schemas
     */
    public static function wildcardExposure(array $scopes, array $schemas): array
    {
        $exposure = [];
        foreach ($scopes as $scope) {
            self::require(preg_match('/\A`([A-Za-z0-9_%\\\\]+)`\z/D', $scope, $match) === 1);
            $pattern = '';
            $characters = str_split($match[1]);
            for ($i = 0; $i < count($characters); $i++) {
                $character = $characters[$i];
                if ($character === '\\') {
                    self::require(isset($characters[$i + 1]) && in_array($characters[$i + 1], ['_', '%'], true));
                    $pattern .= preg_quote($characters[++$i], '/');
                } else {
                    $pattern .= match ($character) { '_' => '.', '%' => '.*', default => preg_quote($character, '/') };
                }
            }
            $exposure[$scope] = array_values(array_filter($schemas, fn ($schema) => preg_match('/\A'.$pattern.'\z/Ds', $schema) === 1));
        }

        return $exposure;
    }

    /** @return list<string> every schema name the Batch A and Batch D profiles can ever use */
    public static function plannedSchemas(): array
    {
        $schemas = [Qa3316AuditProfile::SCHEMA];
        for ($case = 1; $case <= Qa3316BatchD::CASES; $case++) {
            for ($attempt = 0; $attempt <= Qa3316BatchD::MAX_ATTEMPT; $attempt++) {
                $schemas[] = Qa3316BatchD::schemaFor($case, $attempt);
            }
        }

        return $schemas;
    }

    /**
     * R-3: no existing grant may reach a planned schema, and each existing account must hold
     * exactly USAGE plus its own schema grant.
     *
     * @param  array<string, list<string>>  $grantsByAccount  SHOW GRANTS output per existing account
     */
    public static function assertNoExistingExposure(array $grantsByAccount): void
    {
        self::require(array_keys($grantsByAccount) === array_keys(self::EXISTING));
        foreach ($grantsByAccount as $account => $grants) {
            $subject = ' TO `'.$account.'`@`'.self::EXISTING_ACCOUNT_HOST.'`';
            self::require(count($grants) === 2 && $grants[0] === 'GRANT USAGE ON *.*'.$subject);
            self::require(preg_match('/\AGRANT ALL PRIVILEGES ON (`[A-Za-z0-9_%\\\\]+`)\.\* TO `'.preg_quote($account, '/').'`@`%`\z/D', $grants[1], $match) === 1);
            self::require(self::wildcardExposure([$match[1]], [self::EXISTING[$account]])[$match[1]] === [self::EXISTING[$account]]);
            self::require(self::wildcardExposure([$match[1]], self::plannedSchemas())[$match[1]] === []);
        }
    }

    /**
     * R-7: a schema-level REVOKE reaches an open session only after it runs USE (MySQL 8.0
     * manual, "When Privilege Changes Take Effect"). A revoke counts only when no runner session
     * exists and a new connection sees USAGE only.
     */
    public static function assertRevokeEffective(array $newConnectionGrants, int|string $runnerSessions): void
    {
        self::require(in_array($runnerSessions, [0, '0'], true));
        Qa3316BatchD::assertRevoked($newConnectionGrants);
    }

    private static function require(bool $condition): void
    {
        if (! $condition) {
            throw new RuntimeException('3316 account verification refused. Stop; the decision returns to the owner.');
        }
    }
}

if (PHP_SAPI === 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    fwrite(STDERR, "3316 account verification has no entry point: review text and pure checks only.\n");
    exit(2);
}
