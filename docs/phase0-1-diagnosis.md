# Phase 0.1 — Read-only diagnosis

Date: 2026-11-02

No tests, seeders, migrations, or environment changes were run. This report is the only file created for this request. Password values are intentionally omitted.

## 1. PHPUnit MySQL grant guard

**File:** `tests/TestCase.php:87–105` (the exception is thrown at lines 99–100).

Exact check:

```php
if (preg_match($schemaGrant, $normalizedGrant)) {
    $hasSchemaGrant = true;
} elseif (! preg_match($usageGrant, $grant)) {
    throw new RuntimeException('MySQL test account has grants outside the disposable schema.');
}

if (! $hasSchemaGrant) {
    throw new RuntimeException('MySQL test account has no grant scoped to the disposable schema.');
}
```

The schema-grant regex is built at `tests/TestCase.php:92–95` from the exact `UIM_TEST_DISPOSABLE_DB` value; the only tolerated non-schema grant is `GRANT USAGE ON *.*`. A passing account must therefore have at least one grant scoped to `<disposable-schema>.*` and no other grants besides global `USAGE` (for example, no global `ALL PRIVILEGES`).

Other target checks in `tests/TestCase.php:15–35, 56–85, 118–153` require:

- `UIM_TEST_DISPOSABLE_DB` matches `/^test_uim_[a-z0-9_]{1,48}$/`, is not protected/retained/reserved, and equals Laravel's configured database.
- App environment `testing`, default and connection driver `mysql`, no cached Laravel config, host `127.0.0.1`, and port one of `3306`, `3311`, `3312`, `3313`, `3314`.
- No database URL or socket overrides; Laravel and live MySQL report the same schema; `CURRENT_USER()` starts with the configured username plus `@`.
- The matched MySQL account has the disposable-schema grant described above.

## 2. DB configuration sources (names only)

### (a) PHPUnit

- Environment file used by Laravel: `.env.testing`; DB-related names present: `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` (password value omitted).
- PHPUnit overrides in `phpunit.xml:26–31`: `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_URL`.
- Laravel config keys: `database.default`; `database.connections.mysql.driver`, `host`, `port`, `database`, `username`, `password`, `url`, `unix_socket` in `config/database.php:20,35–44`.
- The disposable target is additionally named by `UIM_TEST_DISPOSABLE_DB`; unified QA adds `UIM_QA_PHPUNIT_DB`, `UIM_QA_PHPUNIT_USERNAME`, `DB_PORT`, `UIM_QA_PORT`, `UIM_QA_EXPECTED_PORT`, and the associated role/authorization flags.

### (b) Browser / Playwright

- Database target and endpoint are supplied as process environment to the browser harness, not by a separate browser `.env` file: `BROWSER_DB_DATABASE`, `BROWSER_DB_HOST`, `BROWSER_DB_PORT`, `BROWSER_DB_USERNAME`, `BROWSER_DB_PASSWORD`; values are propagated into Laravel `DB_DATABASE`, `DB_HOST`, `DB_PORT`, `DB_USERNAME`, `DB_PASSWORD` by `tests/browser/lib/app-server.mjs:178, 252–270`.
- Standard fallback is `BROWSER_DB_DATABASE` or `chs_uim_test`; host, port and username fall back through `BROWSER_DB_HOST`/`BROWSER_DB_PORT`/`BROWSER_DB_USERNAME`, then the corresponding `DB_*` environment/config values (`app-server.mjs:178, 252–270`).
- Unified QA identity names include `UIM_UNIFIED_QA`, `UIM_QA_ROLE`, `UIM_TEST_DISPOSABLE_DB`, `UIM_QA_BROWSER_DB` or `UIM_QA_BROWSER_WRITE_DB`, the matching `UIM_QA_*_USERNAME`, `UIM_QA_EXPECTED_PORT`, `UIM_QA_PORT`, `UIM_QA_EXPECTED_CURRENT_USER`, `UIM_QA_MYSQL_VERSION`, `UIM_QA_SERVER_UUID`, and browser reset/fixture authorization flags.
- Browser-related Laravel keys remain `database.default` and `database.connections.mysql.{host,port,database,username,password,url,unix_socket}`.

### (c) Persistent UAT database (`chs_uim_test`)

- `scripts/uat.php:10,15–16,33–59` reads `.env.testing`, then explicitly sets `DB_CONNECTION` and `DB_DATABASE`; DB host, port, and username are inherited from `.env.testing`. The script sets its UAT runtime overrides in memory; it does not rely on a separate committed UAT DB env file.
- Laravel connection keys: `database.connections.mysql.{host,port,database,username}` and `database.default`.
- `.env.uat` is the private UAT authentication credential source, not the DB target source; its contents are not included here.

## 3. Browser reset fallback and isolated QA handoff

### Destructive fallback

`tests/browser/lib/app-server.mjs:178–205` chooses `chs_uim_test` when no unified QA target is selected and explicitly refuses a different non-unified target. At `app-server.mjs:301`, the non-unified path runs:

```js
artisan(['migrate:fresh', '--force', '--no-interaction'], serveEnv);
```

The harness's destructive-command guard and target check are at `app-server.mjs:24–25, 60–62`.

The repo's `docs/agents/qa-and-commands.md` says: “the shared `bootApp()` targets MySQL `chs_uim_test` with a *destructive* `migrate:fresh`.” It also warns to run only against an isolated MySQL, not the shared database. `tests/browser/README.md` still describes a scratch SQLite DB; that description is stale relative to the current `app-server.mjs` implementation and QA guide.

### Isolated QA handoff

`docs/QA_UNIFIED_ENVIRONMENT.md:24–39` defines the private handoff as machine-specific details kept outside the repository with restricted permissions; it supplies exact schema/account identifiers, endpoint information, and server identity. Lines 81–103 say database-dependent commands require that handoff and that it must not be copied into shell history or reports. Lines 107–117 define the guarded browser path: unified QA role, `test_uim_*` schema, loopback binding, supplied server UUID, explicit reset authorization; persistent browser runs preserve schema, while write-heavy browser tests use a separate disposable browser-write target.

The handoff was meant to provide non-repository secrets and exact QA identity values (host/port, schema, username/password, expected MySQL account/version, server UUID), so guarded scripts can target the isolated PHPUnit/browser schemas and distinguish the persistent browser schema from the disposable browser-write schema. `scripts/qa/preflight.sh:7–39` validates those values. The private handoff path itself is intentionally not present in this report.

## 4. DemoDataSeeder database guard

**File:** `database/seeders/DemoDataSeeder.php:74–96`.

The exact rule is:

```php
return in_array($environment, ['local', 'testing'], true)
    && ($unifiedPhpunit || in_array($database, ['chs_uim', 'chs_uim_test'], true));
```

`$unifiedPhpunit` is true only when the environment is testing and all required QA flags identify the PHPUnit role, authorize tests/migrations/demo fixtures, and the database exactly equals both `UIM_QA_PHPUNIT_DB` and `UIM_TEST_DISPOSABLE_DB` (`DemoDataSeeder.php:76–82`). `ensureDemoEnvironment()` additionally checks the live and configured MySQL database names match (`:88–96`).

Thus the direct approved database list is **`chs_uim` and `chs_uim_test`**, with the separately guarded unified-PHPUnit exception described above. To permit `chs_uim_visual`, the allow rule in `DemoDataSeeder::allowedEnvironment()` at `database/seeders/DemoDataSeeder.php:84–85` would need an explicit approval for that database (or a distinct narrowly gated visual-review branch). The DB identity checks in `ensureDemoEnvironment()` must remain. Any associated command/config documentation or tests that assert the allowlist would also need updating. No such change was made.

## 5. Commands/variables for the requested targets

**Important:** the three requested schema names do not all satisfy the current guards. `chs_uim_phpunit` and `chs_uim_browser` do **not** match the required `test_uim_*` schema pattern; `chs_uim_visual` is not in DemoDataSeeder's direct allowlist. The commands below are templates for after the named schemas/accounts are provisioned in the private QA environment and the applicable guards are deliberately updated. They were not run.

### PHPUnit on `chs_uim_phpunit`

Current status: **not runnable under the current guard**. `tests/TestCase.php:35,148–153`, `scripts/qa/preflight.sh:13`, and `scripts/qa/test-phpunit.sh:11–14` require an approved `test_uim_*` schema and matching handoff identifiers. To use the requested `chs_uim_phpunit`, those guards would need an explicit safe exception; the disposable account still needs grants only on that schema and global `USAGE`.

After provisioning and guard updates, the intended command shape is:

```bash
source "$PRIVATE_QA_HANDOFF"
export UIM_UNIFIED_QA=1 UIM_QA_ROLE=phpunit
export UIM_QA_ALLOW_MIGRATIONS=1 UIM_QA_ALLOW_TESTS=1
export UIM_QA_PHPUNIT_DB=chs_uim_phpunit UIM_TEST_DISPOSABLE_DB=chs_uim_phpunit
export DB_CONNECTION=mysql DB_HOST=127.0.0.1 DB_PORT="$UIM_QA_EXPECTED_PORT"
export UIM_QA_PORT="$DB_PORT" DB_DATABASE="$UIM_QA_PHPUNIT_DB"
export DB_USERNAME="$UIM_QA_PHPUNIT_USERNAME" DB_PASSWORD="$UIM_QA_PHPUNIT_PASSWORD"
scripts/qa/test-phpunit.sh
```

Required private handoff names include `UIM_QA_PHPUNIT_USERNAME`, `UIM_QA_PHPUNIT_PASSWORD`, `UIM_QA_EXPECTED_PORT`, `UIM_QA_EXPECTED_CURRENT_USER`, `UIM_QA_MYSQL_VERSION`, and `UIM_QA_SERVER_UUID`. The wrapper itself creates isolated temporary fixture storage and resets only its configured PHPUnit schema.

### Browser suite on `chs_uim_browser`

Current status: **not runnable under the current guard**. `scripts/qa/preflight.sh:13–17` and `tests/browser/lib/app-server.mjs:191–205` require `test_uim_*`; a persistent `browser` role must match `UIM_QA_BROWSER_DB`, while `browser-write` must match `UIM_QA_BROWSER_WRITE_DB`. Full-suite fixtures that write data require the separate browser-write authorization path; it must not target the persistent browser schema.

After provisioning and guard updates, for the full suite on the disposable browser-write schema:

```bash
source "$PRIVATE_QA_HANDOFF"
export UIM_UNIFIED_QA=1 UIM_QA_ROLE=browser-write
export UIM_QA_ALLOW_BROWSER_RESET=1 UIM_QA_ALLOW_BROWSER_FIXTURES=1
export UIM_QA_BROWSER_WRITE_DB=chs_uim_browser
export BROWSER_DB_DATABASE=chs_uim_browser DB_DATABASE=chs_uim_browser
export DB_CONNECTION=mysql DB_HOST=127.0.0.1 BROWSER_DB_HOST=127.0.0.1
export DB_PORT="$UIM_QA_EXPECTED_PORT" BROWSER_DB_PORT="$UIM_QA_EXPECTED_PORT"
export DB_USERNAME="$UIM_QA_BROWSER_WRITE_USERNAME" BROWSER_DB_USERNAME="$UIM_QA_BROWSER_WRITE_USERNAME"
export DB_PASSWORD="$UIM_QA_BROWSER_WRITE_PASSWORD" BROWSER_DB_PASSWORD="$UIM_QA_BROWSER_WRITE_PASSWORD"
export UIM_TEST_DISPOSABLE_DB="$BROWSER_DB_DATABASE"
scripts/qa/preflight.sh
npm run test:browser:full
```

The private handoff must also provide `UIM_QA_EXPECTED_CURRENT_USER`, `UIM_QA_EXPECTED_PORT`, `UIM_QA_MYSQL_VERSION`, and `UIM_QA_SERVER_UUID`. Browser scripts need the exact browser-write schema/account registration expected by the guards. `scripts/qa/test-browser.sh` directly wraps the smoke command (`npm run test:browser`); for the package's full suite, use the validated environment and preflight before `npm run test:browser:full`.

### Local app on `chs_uim_visual` and a separate port

At the Laravel connection layer, set `APP_ENV=local`, `DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE=chs_uim_visual`, `DB_USERNAME`, and `DB_PASSWORD`; set `APP_URL` to the chosen loopback port and start Artisan Serve with the same port. For example, once the schema/account is provisioned and migrations have separately been authorized:

```bash
APP_ENV=local APP_CONFIG_CACHE=/tmp/opencode/uim-visual-config.php \
DB_CONNECTION=mysql DB_HOST=127.0.0.1 DB_PORT="$MYSQL_PORT" \
DB_DATABASE=chs_uim_visual DB_USERNAME="$VISUAL_DB_USERNAME" DB_PASSWORD="$VISUAL_DB_PASSWORD" \
DB_URL= DB_SOCKET= DATABASE_URL= \
APP_URL=http://127.0.0.1:8002 \
php artisan serve --host=127.0.0.1 --port=8002
```

The connection values resolve through `config/database.php:35–44` (`database.connections.mysql.{host,port,database,username,password}` and `url`) and `database.default`. The example does not itself provision or migrate the database. `DemoDataSeeder` would also refuse this schema until its allow rule is intentionally updated as described in section 4.
