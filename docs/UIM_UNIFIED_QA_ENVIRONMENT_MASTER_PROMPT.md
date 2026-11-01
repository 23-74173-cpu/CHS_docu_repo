# CHS SC · UIM — Unified Project-Wide Testing Environment

## Role and objective

Act as a senior Laravel infrastructure, QA automation, MySQL, and security engineer. Work in `repository root`.

Design and implement **one reusable, project-wide UIM QA environment** that supports all current and future phases, rather than creating a new Docker server per phase. Use a dedicated MySQL instance with **separate purpose-specific schemas/fixtures** for destructive PHPUnit tests and persistent Playwright/browser UAT. Preserve production, development, and prior QA evidence.

**Important:** Reuse the existing Phase 4–6 resources where safe, but do not rename, delete, overwrite, or silently repurpose existing schemas, volume, accounts, or fixtures. Treat environment conversion as a controlled migration with explicit checkpoints.

## Existing environment to investigate

- Docker container: `Phase 4–6 QA container`
- Volume: `Phase 4–6 QA data volume`
- Image: `mysql:8.0.45`
- Loopback binding: `loopback-only configured MySQL endpoint`
- Verified historical server UUID: `historical server UUID (redacted)`
- Existing disposable schema: `legacy Phase 4–6 QA schema`
- Existing scoped account: `scoped Phase 4–6 account`
- Private handoff: restricted local file outside the repository; path omitted
- Existing fail-closed runner: `scripts/test-phase46-phpunit.sh`
- Retained Phase 2 container and volume: `retained Phase 2 QA container`, `retained Phase 2 QA data volume` (do not touch)

These details are **prior reported state**, not permission to assume live identities. Reverify all values and report discrepancies before making changes.

## Step 1 — Read-only audit and architecture proposal

1. Inspect Git status, current `.env`/`phpunit.xml` configuration without printing secrets, `tests/TestCase.php`, test traits, scripts, Docker configuration, migrations, seeders, Playwright configuration, and previous QA documentation.
2. Inventory every existing relevant Docker container, port, volume, MySQL schema, and test runner using non-destructive commands.
3. Identify which tests use `RefreshDatabase`, migrations, transactions, seeded fixtures, filesystem storage, queues, mail, cache, sessions, and browser authentication.
4. Locate all database safety guards, schema allowlists, and any code that might implicitly connect to protected databases.
5. Draft a concrete architecture: **one QA MySQL server**, with at minimum:
   - a **disposable, resettable PHPUnit schema** for isolated automated test runs;
   - a **persistent browser/UAT fixture schema** that PHPUnit must never refresh;
   - optional separate schemas only where genuinely necessary for concurrency or destructive test isolation.
6. Define separate least-privilege accounts and strong allowlists for each schema, plus safe fixture generation and reproducibility.
7. Decide whether the current `legacy Phase 4–6 QA schema` should remain as a legacy disposable schema until Phase 4–6 acceptance is complete, or can be adopted safely; **do not discard its evidence**.
8. Propose naming, documentation, backup/recovery, and cleanup conventions that work across future phases without phase-specific Docker containers.

## Step 2 — Non-negotiable safety controls

- Never modify `chs_uim`, `chs_uim_test`, retained Phase 1 fixtures, or any Phase 2 schema/container/volume.
- Never run destructive tests against the browser/UAT fixture schema.
- Never grant wildcard database permissions or use root credentials in application test runners.
- Bind the QA database only to `127.0.0.1` on a dedicated port.
- Pin and verify MySQL server UUID, endpoint, expected schema, and `CURRENT_USER()` before every destructive action.
- Refuse to run if an unsafe `DATABASE_URL`, socket, cached Laravel configuration, or unexpected environment override is present.
- Use explicit `APP_ENV=testing`, exact disposable schema allowlists, and a named approval flag for destructive operations.
- Keep **all** secrets outside Git, hide them from stdout/logs, enforce permission-restricted files, and avoid passing passwords in publicly visible command arguments.
- Do not copy existing passwords to a permanent location before checking the security of that location; use an approved private store and restricted permissions.
- Prevent concurrent PHPUnit/Playwright work from sharing a writable schema; use a lock or separate schemas.
- Ensure destructive migrations, refresh, truncation, seeding, or cleanup are **impossible** against protected schemas.
- Keep the existing Phase 4–6 acceptance evidence and UI/UX redesign intact.

## Step 3 — Implementation, subject to safety checkpoint

Implement only after the audit verifies that the current dedicated Phase 4–6 container is the authorized QA instance and that required schema/account operations are safe. If that cannot be verified, **stop and request exact authorization rather than improvising recovery**.

1. Prefer retaining `Phase 4–6 QA container` and its named volume in place; add clearly named, independent schema/account pairs for unified PHPUnit and browser testing **without removing existing Phase 4–6 resources**.
2. Add a project-wide configuration and reproducible shell scripts (for example, `scripts/qa/preflight.sh`, `scripts/qa/test-phpunit.sh`, `scripts/qa/test-browser.sh`), reusing and strengthening existing guards rather than duplicating inconsistent checks.
3. Create a guarded provisioning process that is idempotent, does not overwrite existing objects, and verifies exact identities and grants.
4. Configure isolated test storage, mail/queue/cache/session behavior, test-only app URLs, and browser fixtures as required. No live emails or external production integrations.
5. Make PHPUnit and Playwright usable for the **whole repository**, including targeted suites, all-feature regressions, and later Phase 7 integration testing.
6. Document how to start/stop the QA server, run preflight, seed/rebuild **only the disposable schema**, prepare persistent UAT fixtures, execute targeted and full tests, inspect results, and recover from failure.
7. Add a secure credential/backups strategy that persists beyond `/tmp` cleanup, with operator-readable recovery instructions and no secrets committed.
8. Add checks for portability, restart behavior, DB isolation, schema lifecycle, and consistent use across future phases.
9. Maintain compatibility with the existing `scripts/test-phase46-phpunit.sh` until Phase 4–6 acceptance is completed and any migration to unified runner is verified.

## Step 4 — Verification

- Run static/syntax checks and fail-closed preflight first.
- Negative-test rejection of wrong UUID, endpoint, schema, account, missing approval flags, cached Laravel config, and protected schema names **without making database changes**.
- Verify schema-scoped grants and that the PHPUnit account cannot access the persistent browser schema or protected databases.
- Demonstrate that browser fixture and PHPUnit operations are isolated.
- Run a safe, limited smoke test only on the newly authorized disposable PHPUnit schema, after preflight; do not run full destructive suites or Phase 4–6 acceptance testing unless separately authorized.
- Capture exact commands, results, limitations, and changed files; redact credentials.
- Preserve all existing resources and provide a concise rollback/stop procedure.

## Deliverables

1. `docs/QA_UNIFIED_ENVIRONMENT.md`: architecture, schema lifecycle, security, commands, backup/recovery, and onboarding.
2. Reusable scripts/configs for project-wide preflight, PHPUnit, browser UAT, and explicit provisioning.
3. `qa-audit/QA_UNIFIED_ENVIRONMENT_VERIFICATION.md`: identity/grants/isolation checks, negative cases, smoke results, and known limitations.
4. A migration/compatibility note for the existing Phase 4–6 runner and retained Phase 2 assets.
5. A clear final **READY / PARTIAL / BLOCKED** verdict, exact next authorizations needed, and an execution plan for Phase 4–6 acceptance.

## Restrictions and authorization boundaries

This prompt authorizes auditing, documenting, and implementing **only new project-wide QA infrastructure and schema-scoped resources** after identity safeguards pass. It does **not** authorize deleting or resetting any pre-existing schema, modifying protected or retained fixtures, running full PHPUnit/Playwright acceptance suites, committing, pushing, deploying, or beginning Phase 7. If provisioning a new schema/account or any required write operation is not clearly covered by the operator's permissions and verified identity, report the exact operation and request confirmation before proceeding.

**Success criterion:** One maintainable UIM QA environment with independently protected disposable PHPUnit and persistent browser databases, safe shared infrastructure, reproducible tooling, and no per-phase Docker proliferation.
