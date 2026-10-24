# Regression Results — Phase 2–3

Date: 2026-10-24  
Repository HEAD: `d01c4da` (all Phase 2–3 work remains uncommitted).  
Environment: guarded testing only.

## PHPUnit

Command: `php artisan test`  
Log: `logs/phpunit.log`

- Tests: **591**
- Passed: **589**
- Skipped: **2**
- Assertions: **5,652**
- Failures: **0**
- Exit: passed

The two skips are existing GD-dependent image fixtures in `PublishingTest`; they are
not folder tests and are skipped by design when GD is unavailable.

Focused suites:

| Command | Result | Log |
| --- | --- | --- |
| `php artisan test tests/Feature/FolderDmsTest.php` | 24 tests, 208 assertions, 0 failures | `logs/folder-dms-phpunit.log` |
| `php artisan test tests/Feature/UatEnvironmentTest.php` | 21 tests, 42 assertions, 0 failures | `logs/uat-environment-phpunit.log` |

## Formatting and frontend build

| Command | Result | Log |
| --- | --- | --- |
| `vendor/bin/pint --dirty` | PASS | `logs/pint.log` |
| `npm run build` | PASS | `logs/build.log` |

Build output includes the Vite manifest, fonts, `app-Dl5eBkbE.css`, and
`app-BvRk9kiK.js`. The build completed without errors.

## Browser regressions

Final aggregate: **926 checks, 0 failures** across:

- folder-dms: 32
- document-workflow: 43
- all-committee-workflow: 155
- uat-roles: 261
- layout-audit: 288
- portal-nav-smoke: 13
- sidebar-breakpoint: 59
- loading-errors: 75

See `UI_PLAYWRIGHT_RESULTS.md` and `logs/`.

## Migration rehearsal

See `SCHEMA_MIGRATION_RECONCILIATION.md` and `logs/migration-rehearsal.log`.

- Fresh: 11 roots, 3 documents, 2 shares.
- Roll back `folder_id`: documents/shares/hashes preserved.
- Forward: known documents re-filed, unknown remains unfiled.
- Roll back both folder migrations: documents/shares/hashes preserved; folder
  metadata removed.
- Forward both: roots restored, known documents re-filed.
- Hash aggregate unchanged throughout:
  `2827140f85700139c5c96782da8c5ab2916061ba928398ab8bceb26ecd0ec992`.

## Guarded UAT restore

After destructive browser/migration work:

1. `APP_ENV=testing php artisan migrate:fresh --force`
2. `php scripts/uat.php seed`

Read-only final counts:

- users: 43
- assignments: 39
- workflow authorities: 22
- documents: 1
- root folders: 11
- unfiled documents: 0

UAT server `http://127.0.0.1:8001/up` returned HTTP 200 after reseeding. The generated
UAT password was not read, printed, or recorded.

## Data isolation statement

- All destructive tests and migrations ran against MySQL `chs_uim_test`.
- No production or staging database was contacted.
- `.env`, `.env.testing`, and `.env.uat` values were not printed. Browser commands
  sourced `.env.testing` without echoing it.
- No real documents, accounts, credentials, or private storage were modified.
- Nothing was committed, pushed, deployed, or sent by email.
- Existing worktree changes outside Phase 2–3 were preserved.

## Verification gaps

- `accessibility-responsive.mjs` and `responsive-layout.mjs` were blocked by the
  unavailable `UAT_PASSWORD` (see `UI_PLAYWRIGHT_RESULTS.md`).
- No true multi-process concurrency stress test; transaction rollback and stale-writer
  paths are covered.
- Production shared-area semantics and real council onboarding remain pending
  sign-off.
