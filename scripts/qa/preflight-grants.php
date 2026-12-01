<?php

declare(strict_types=1);

/**
 * Accept only the QA account's global USAGE grant and one ALL grant on its
 * exact disposable schema. No application bootstrap or database access.
 *
 * @param  list<string>  $grantRows
 */
function uimQaPreflightGrantsMatch(array $grantRows, string $schema, string $expectedAccount): bool
{
    if (! preg_match('/^test_uim_[a-z0-9_]{1,48}$/D', $schema)) {
        return false;
    }

    $account = explode('@', $expectedAccount);
    if (count($account) !== 2 || $account[0] === '' || $account[1] === '') {
        return false;
    }

    $normalize = static fn (string $grant): string => strtolower(preg_replace(
        '/\s+/',
        ' ',
        str_replace(['\\_', '`', "'"], ['_', '', ''], trim($grant)),
    ));
    $target = 'to '.$account[0].'@'.$account[1];
    $expected = [
        'grant usage on *.* '.$target,
        'grant all privileges on '.$schema.'.* '.$target,
    ];
    $actual = array_map($normalize, $grantRows);
    sort($expected);
    sort($actual);

    return $actual === $expected;
}
