# QA Workflows and Commands

Part of the [agent guide](../../AGENTS.md) (§9 QA Workflows, §10 Commands).
Read [AGENTS.md](../../AGENTS.md) first.

## QA workflows

PHP tests:

- `phpunit.xml` declares `tests/Unit` and `tests/Feature` suites.
- Feature tests use MySQL `chs_uim_test` unless a browser helper creates its
  own environment.
- Start with `php artisan test --compact tests/Feature/<RelevantTest>.php`.
- If schema resets are prohibited, use `UIM_TEST_EXISTING_SCHEMA=1` against an
  already provisioned, empty `chs_uim_test` schema. `tests/TestCase.php` skips
  RefreshDatabase migrations and rejects migration/wipe commands in this mode;
  tests still use rollback transactions. Do not use DatabaseMigrations suites.
- Authorization changes should include the policy, route boundary, and UAT
  fixture tests; `UatAuthorizationTest` is the role/scope matrix.
- `DocumentWorkflowTest` covers the approval workflow and sharing guards;
  `tests/browser/document-workflow.mjs` covers the rendered flow.
- `FrontendConventionsTest` guards Blade image, lazy-section, and font rules.

Browser tests:

- `tests/browser/README.md` describes the loopback harness; the shared
  `bootApp()` targets MySQL `chs_uim_test` with a *destructive* `migrate:fresh`.
  Run it only against an **isolated** MySQL (the MySQL 8.0 container, overriding
  `BROWSER_DB_HOST`/`BROWSER_DB_PORT`/`BROWSER_DB_USERNAME`/`BROWSER_DB_PASSWORD`),
  never the shared `chs_uim_test` used by the PHP suite. It does not use `.env`.
- Host requirements are Node 18+ and Chromium (Playwright); `Dockerfile.browser`
  adds PHP 8.5, GD, MySQL, Node 25, and Chromium.
- Use `npm run test:browser`, `npm run test:responsive`, or an individual
  `node tests/browser/<name>.mjs`. Run `php artisan up` if maintenance is left on.
- Do not run the stock browser scripts when destructive migrations are
  prohibited. For Google Forms public navigation,
  `node tests/browser/google-forms-local-smoke.mjs` starts a read-only local
  HTTP smoke server, without migrations, seeds, or real Google submissions.
- `tests/browser/accessibility-responsive.mjs` audits representative public,
  member, and admin pages at 360/768/1440 px, accessible names, image `alt`,
  keyboard focus visibility, and `prefers-reduced-motion`; see
  [QA_ACCESSIBILITY.md](../QA_ACCESSIBILITY.md) for the run command and the
  manual screen-reader/zoom checklist.

Smoke scripts (non-destructive; refuse production):

```sh
bash scripts/smoke/documents-storage.sh          # cross-process documents disk
DOCUMENTS_DISK=s3 bash scripts/smoke/documents-storage.sh
bash scripts/smoke/async-mail.sh                 # enqueue -> real queue:work -> assert
```

`scripts/smoke/async-mail.sh` and `scripts/test-disposable.sh` create and drop an
allowlisted `test_uim_*` schema; they never touch `chs_uim` or `chs_uim_test`.
For real SMTP, worker, race, and concurrent-user verification, follow
[STAGING_VERIFICATION_RUNBOOK.md](../STAGING_VERIFICATION_RUNBOOK.md) (no
authorized staging target exists in this repository, so those remain NOT
VERIFIED).

UAT:

- Use `php scripts/uat.php check`, then `seed`, then `serve` (testing,
  `chs_uim_test`, isolated sessions/cache/storage, fictional seeder accounts).
- Never document the generated password. Reseed and clear sessions/cache afterward.

## Commands

Initial setup:

```sh
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --force
npm install
npm run build
```

Daily verification:

```sh
composer test
php artisan test --compact
vendor/bin/pint --dirty --format agent
npm run build
php artisan route:list --except-vendor
php artisan config:show app.name
composer show --direct
```

Development/browser:

```sh
composer run dev
npm run dev
npm run test:browser
npm run test:responsive
docker build -f Dockerfile.browser --tag docu-repo-browser .
docker run --rm docu-repo-browser
```

Verified custom commands:

```sh
php artisan google:check
php artisan admin:create <email> --name=<name> --admin-role=<adviser|executive> --admin-position=<president|vp_internal|vp_external>
php artisan documents:prune-orphans --dry-run
# Prune is batched (--chunk=1000) and only considers files last modified at
# least --older-than days ago (default 1); pass --older-than=0 to allow
# just-written files. Always dry-run first.
php artisan shares:expire
php artisan uat:check
php scripts/uat.php check
php scripts/uat.php seed
php scripts/uat.php serve
php artisan db:seed --class=DemoDataSeeder --no-interaction
php artisan demo:remove --force
```

Demo data is localhost-dev only: it needs `DEMO_PASSWORD` (min 8 chars) in
local `.env` (see `DEMO_WALKTHROUGH.md`), refuses other environments and
databases, never modifies existing rows, and tracks created rows in a
gitignored manifest for `demo:remove`.

Use `--help` before destructive or environment-specific commands. Never run
UAT seed/reset behavior against the development database.
