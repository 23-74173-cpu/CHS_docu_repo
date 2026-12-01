# P0-1 Validation Report — Configuration Contract

**Date:** 24 November 2026
**Scope:** P0-1 only (audit C-2, C-3, H-1, M-1, H-2). Source review, non-mutating validation,
then one owner-authorized guarded Feature run on the disposable 3316 QA environment.
**Verdict:** **SOURCE VALIDATED AND FEATURE-TESTED — P0-1 REMAINS OPEN.** Production stays **NO-GO**.

The first pass performed no database operation and changed no Docker state. The owner then
authorized one single-use guarded run, recorded in §4: the existing stopped container was
identity-checked, started, preflighted, used only for the two approved Feature files, and
returned to its stopped state. No Hostinger, production, credential, grant, migration-content
or application code change was made. No commit, push, stash, reset or clean was run. No `.env`
or handoff contents were printed or copied; the cached-config check used a throwaway copy
under `/tmp/opencode/p01-cached` (no `.env`, outside Git).

---

## 1. Checks

| # | Check | Method | Result |
|---|-------|--------|--------|
| 1 | Complete diff review | `git diff` on every changed path; key-set comparison of both example env files | **PASS** — only intended edits; env key delta is additions only (`SECURITY_AUDIT_ORIGIN_UUID`; `TRUSTED_PROXIES=` uncommented in the Railway template) |
| 2 | Guard, uncached | `php artisan` probes with explicit env | **PASS** — missing origin UUID, `TRUSTED_PROXIES` unset/`*`, `SESSION_SECURE_COOKIE=false` and `DB_CONNECTION=mysql` each refused with the matching message; safe values boot Laravel 13.37.0 |
| 3 | Guard, cached configuration | Temp copy: `config:cache`, then boot with the env vars removed; reflection inspection | **PASS** — `config_cached=true`, `env=production`, `session.secure=true`, `database.default=mariadb`, proxies `["203.0.113.0/24","198.51.100.10"]`, origin UUID valid |
| 4 | Tampered cached configuration | Rewrite cached array, boot without env | **PASS (fails closed)** — `*`, `0.0.0.0/0` and `mysql` each refused from the cached values |
| 5 | Cached-config recovery | Delete `bootstrap/cache/config.php`, rebuild | **PASS** — recovery requires deleting the generated cache file; `config:clear` cannot boot while the cache is unsafe. Documented in `docs/DEPLOYMENT.md` and checklist §1 |
| 6 | Local compatibility | Boot with the repository's local env | **PASS** — `env=local`, `database.default=mysql`, `session.secure=false`, proxies `*` (previous permissive default preserved); explicit `TRUSTED_PROXIES` is honoured |
| 7 | Disposable QA compatibility | `phpunit.xml`, browser harness, guarded runner inspection; `APP_ENV=testing` boot | **PASS** — tests stay `APP_ENV=testing` / `DB_CONNECTION=mysql`; the runner still requires loopback MySQL; guard inactive in testing |
| 8 | Composer/PHP consistency | `composer validate`, `composer check-platform-reqs`, lock scan | **PASS** — declared `^8.4.1`, `config.platform.php=8.5.0`, lock `platform.php=^8.4.1`, 17 Symfony packages require `>=8.4.1`, Nette ranges include 8.5, `php 8.5.11 success` |
| 9 | Offline regression tests | `vendor/bin/phpunit --no-configuration --bootstrap vendor/autoload.php` | **PASS** — 21 tests / 84 assertions (`ProductionConfigurationTest`, `DatabaseCompatibilityTest`) |
| 10 | Node source guards | `node --test` on the five guards that read `bootstrap/app.php`/config | **PASS** — 25 tests |
| 11 | Formatting / whitespace | Pint on changed PHP paths; `git diff --check` | **PASS** |
| 12 | `TrustedProxyTest`, `DeploymentConfigTest` | Owner-authorized guarded disposable run (see §4) | **PASS** — 6 tests / 52 assertions, 0 failures/errors/skips |
| 13 | Target/provider behaviour | Hostinger/H6 | **NOT VERIFIED** — no account, panel, PHP binary, MariaDB server or proxy inspected |

**Failed:** none. **Executed:** the two Feature files in §4, 6/6 tests passed. **Unverified:**
everything in §3 and any provider/runtime claim.

### Changes reviewed

- `app/Support/ProductionConfiguration.php` (new), `app/Providers/ProductionConfigurationGuard.php` (new).
- `bootstrap/app.php`, `bootstrap/providers.php`; `config/app.php`, `config/session.php`, `config/security-audit.php`.
- `app/Support/DatabaseCompatibility.php` (`driverMatchesServer` + engine check).
- `.env.example`, `deploy/railway.env.example`; `composer.json`, `composer.lock`.
- `tests/Unit/ProductionConfigurationTest.php` (new), `tests/Unit/DatabaseCompatibilityTest.php`, `tests/Feature/TrustedProxyTest.php`.
- Documentation: `docs/DEPLOYMENT.md`, `docs/OPERATIONS.md`, `docs/agents/security-and-gotchas.md`,
  `docs/production-readiness/{DEPLOYMENT_CHECKLIST,REMEDIATION_PLAN,HOSTING_COMPATIBILITY,SECURITY_FINDINGS}.md`.

No existing environment key was removed from either example file. The only pre-existing test
edit is `TrustedProxyTest`'s source assertion, moved from `Env::get('TRUSTED_PROXIES')` in
`bootstrap/app.php` to the config/provider location; its behavioural tests are unchanged.

The worktree already contained unrelated uncommitted work (131 changed files at validation
time). It was not reviewed for this task and was not modified. `docs/agents/security-and-gotchas.md`
carries pre-existing edits outside the P0-1 hunk; only the `TRUSTED_PROXIES` paragraph was changed here.

---

## 2. Regression risks and trade-offs

1. **Production is pinned to MariaDB.** A production `DB_CONNECTION=mysql` refuses boot
   (C-2). Owner-approved for the Hostinger target; a future MySQL 8 production needs a
   deliberate guard change. Non-production MySQL is unaffected.
2. **`config.platform.php=8.5.0` can mask an old host during `composer install`.** Composer
   resolves as PHP 8.5 and the generated platform check fails at runtime on PHP 8.3. The
   checklist now makes PHP ≥ 8.4.1 (target 8.5) a precondition; provider PHP 8.5 remains
   unverified (owner decision 6).
3. **Unsafe cached config locks artisan.** The guard runs on every boot, so an unsafe
   `bootstrap/cache/config.php` prevents `config:clear` from running. Recovery is: correct
   the env, delete that generated file, rebuild. Documented; no automatic deletion added.
4. **Proxy application moved from middleware configuration to provider boot.** Verified for
   the console kernel and cached config; the HTTP path uses the same static `TrustProxies::at()`
   state set before the middleware handles a request. Long-running workers/Octane are not used
   by this deployment. Non-production `*` default was preserved.
5. **Proxy validation is intentionally narrow.** Hostnames are rejected (Symfony expects
   IP/CIDR) and `/0` is rejected as equivalent to `*`. The operator must supply numeric edge
   ranges; none were invented.
6. **`.env.example` now targets MariaDB.** Local MySQL developers must set
   `DB_CONNECTION=mysql` explicitly (the repository's local env already resolves to mysql).
7. **Boot-time origin UUID requirement.** A production environment without a valid UUID
   cannot run any artisan command (intended fail-fast), not only protected mutations.

---

## 3. Hostinger values requiring owner confirmation

| Value | Status | Note |
|-------|--------|------|
| PHP 8.5 CLI + FPM absolute paths, extensions | **Unconfirmed** | Provider capability capture (H1) not done; floor is 8.4.1, target 8.5 |
| MariaDB version (≥ 10.6) and strict SQL mode | **Unconfirmed** | Required by the MariaDB ledger migration |
| Edge proxy IPs/CIDRs for `TRUSTED_PROXIES` | **Unknown** | Must come from the provider; do not invent |
| `SECURITY_AUDIT_ORIGIN_UUID` value | **Not generated** | Operator generates once per dataset; no value was created or stored |
| Database name, user, grants | **Unconfirmed** | Least-privilege account expected |
| `APP_URL` / HTTPS / cookie domain | **Unconfirmed** | Secure cookie requires HTTPS |
| Mail, cron, private storage path | **Unconfirmed** | H3/H6 work; outside P0-1 validation |

---

## 4. Guarded execution record (single-use, 24 November 2026)

### Container recovery and identity

Read-only `docker inspect` before starting, checked against `docs/QA_UNIFIED_ENVIRONMENT.md`:

| Item | Observed | Expected | Result |
|------|----------|----------|--------|
| Container | `/uim-mysql-qa-3316-20261111`, id `812961ac…5981`, created `2026-11-11T09:10:56Z` | named instance | MATCH |
| Image | `mysql:8.0.45@sha256:4af1f881…c2ff` | owner-verified index digest | MATCH |
| Volume | `uim-mysql-qa-3316-20261111-data` at `/var/lib/mysql`, created `2026-11-11T17:10:56+08:00` | dedicated volume | MATCH |
| Volume users | this container only | exclusive | MATCH |
| Network | `uim-mysql-qa-3316-20261111-net` | dedicated bridge | MATCH |
| Publication | `127.0.0.1:3316 → 3306/tcp` only | loopback only | MATCH |
| Restart policy | `no` | none | MATCH |
| Pre-start listener | none on 3316 | free | MATCH |

The container was started with `docker start` (no recreation). TCP accepted on
`127.0.0.1:3316` within 1 s; the container was the sole network member and the listener was
loopback-only. The existing volume was reused; no volume or grant change was made.

### Preflight and test result

`scripts/qa/preflight.sh` passed (`UIM QA preflight passed (secrets omitted)`) with the
handoff sourced inside the subshell. The runner then applied its disposable schema
preparation (56 migration steps reported `DONE`) and ran exactly:

```bash
(
set -a; . "$HOME/.local/share/uim-qa/uim-mysql-qa-3316-20261111/credentials.env"; set +a
export UIM_UNIFIED_QA=1
export UIM_QA_ROLE=phpunit
export UIM_QA_PORT="$DB_PORT"
export UIM_QA_EXPECTED_CURRENT_USER="${UIM_QA_PHPUNIT_USERNAME}@%"
export DB_DATABASE="$UIM_QA_PHPUNIT_DB"
export DB_USERNAME="$UIM_QA_PHPUNIT_USERNAME"
export DB_PASSWORD="$UIM_QA_PHPUNIT_PASSWORD"
export UIM_TEST_DISPOSABLE_DB="$DB_DATABASE"
export APP_KEY="base64:$(openssl rand -base64 32)"
UIM_QA_ALLOW_MIGRATIONS=1 UIM_QA_ALLOW_TESTS=1 \
  scripts/qa/test-phpunit.sh \
    tests/Feature/TrustedProxyTest.php \
    tests/Feature/DeploymentConfigTest.php
)
```

| File | Tests | Result |
|------|-------|--------|
| `tests/Feature/TrustedProxyTest.php` | 3 | PASS |
| `tests/Feature/DeploymentConfigTest.php` | 3 | PASS |
| **Total** | **6** | **6 passed, 52 assertions, 0 failures/errors/skips, 192 ms, exit 0** |

The run reset only the runner's disposable `test_uim_qa3316_phpunit` schema per its
documented contract. No other schema, grant, credential or volume was changed by this task.

### Post-run state

The container was returned to `exited`; the data volume remains present. No
`bootstrap/cache/config.php` or `storage/qa/phpunit-config.php` was left in the repository,
and no tracked file changed as a result of the run. The full log is outside Git at
`/tmp/opencode/p01-run/feature-tests.log`.

### Regression findings

None. The previously unexecuted `TrustedProxyTest` config/provider assertion passes, and
`DeploymentConfigTest` confirms the example-env edits did not disturb the documented guest
intake keys. This is runtime evidence for the two files only, not a general acceptance run.

---

## 5. Close decision and next action

**P0-1 cannot be closed.** Source remediation and the two Feature files are now validated,
but:

- no Hostinger/H6 capability or staging evidence exists;
- the provider proxy ranges and production UUID do not exist yet;
- PHP 8.5 and the MariaDB version on the target are unverified;
- no production deploy rehearsal has run.

**H1 capability verification can proceed** independently, subject to provider access
authorization; this run says nothing about Hostinger behaviour. Recommended next authorized
action: H1 capability capture (PHP 8.5 CLI/FPM, extensions, MariaDB version/strict mode, edge
proxy ranges, DB grants), followed by H6 staging. P0-2 and later remediation items were not
started, and production remains **NO-GO**. Passing these tests does not close P0-1 or make
production ready.
