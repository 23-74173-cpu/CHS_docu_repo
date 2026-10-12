# UIM UAT Environment Guide

## Environments

- Development: `http://localhost:8000`, `APP_ENV=local`, database `chs_uim`.
- UAT: `http://localhost:8001`, `APP_ENV=testing`, database `chs_uim_test`.
- UAT sessions use a distinct database session store and cookie; file cache and document storage are rooted under `storage/uat`.
- UAT mail uses the array mailer and queues run synchronously. No external notifications are sent.

## Safe Commands

Run from the repository root:

```bash
php scripts/uat.php check
php scripts/uat.php seed
php scripts/uat.php serve
```

The wrapper refuses to continue unless the actual database is `chs_uim_test`, the environment is `testing`, and isolated storage/session/cache settings are active. It creates the ignored `.env.uat` credential file on first use. Never run UAT reset or seed commands against `chs_uim`.

## Fictional Accounts

The seeder creates Adviser, President, VP Internal, VP External, CFIM, CHEAR, CADS, CADS Secretariat, multi-committee, and unassigned accounts. Credentials are kept outside tracked source in `.env.uat`; inspect the local file rather than recording the password in documentation or logs.

## Verification

Run focused authorization tests with:

```bash
php artisan test --compact tests/Feature/UatAuthorizationTest.php tests/Feature/UatEnvironmentTest.php tests/Feature/RequestsTest.php
```

The current automated suite passes with 225 tests, 223 passed, and 2 skipped. Authenticated Chromium verification remains a separate gate and must establish real browser sessions on port 8001 before UAT is declared ready.

## Troubleshooting

- If UAT users are missing, run `php scripts/uat.php check` followed by `php scripts/uat.php seed`.
- If downloads return 404, verify the server was started through `scripts/uat.php serve`; this applies the isolated `LARAVEL_STORAGE_PATH`.
- If login loops, verify the UAT server uses the distinct session cookie and database session driver. Do not disable CSRF or active-session middleware.
- If a document ID differs from a previous run, use the current document link from the UAT Documents page; test resets recreate fictional rows.

## Current Limitation

Leadership Authorization and UAT browser verification remain in progress. The development database is not a valid source for UAT account checks.
