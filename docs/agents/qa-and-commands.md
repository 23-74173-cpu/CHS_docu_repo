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

- `tests/browser/README.md` describes the temporary SQLite/loopback harness; it
  does not use the development database or `.env`.
- Host requirements are Node 18+ and `pdo_sqlite`; `Dockerfile.browser` adds
  PHP 8.5, GD, SQLite, MySQL, Node 25, and Chromium.
- Use `npm run test:browser`, `npm run test:responsive`, or an individual
  `node tests/browser/<name>.mjs`. Run `php artisan up` if maintenance is left on.
- The shared `bootApp()` currently uses `migrate:fresh`; do not run it when
  destructive migrations are prohibited. For Google Forms public navigation,
  `node tests/browser/google-forms-local-smoke.mjs` starts a read-only local
  HTTP smoke server, without migrations, seeds, or real Google submissions.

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
