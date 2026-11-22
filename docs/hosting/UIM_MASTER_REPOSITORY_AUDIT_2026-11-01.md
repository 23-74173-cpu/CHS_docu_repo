# CHS SC · UIM — Master Repository Audit and Production Readiness

**Initial assessment:** 1 November 2026
**Post-audit remediation update:** 2 November 2026
**Verdict: NO-GO for production deployment or live backups.**
**Scope:** Read-only repository/backlog reconciliation, source review of runtime and backup controls, and safe focused verification. No application or service changes were made.

This report is new evidence for this audit; it does not replace the historical phase reports. Production readiness requires operational evidence that is unavailable locally and is explicitly absent from the hosting and disaster-recovery records.

## Executive decision

The repository has substantial accepted application capability for all ten guarded synthetic committee slots, secure folders, Phases 4–6 governance/search/export and the frozen Phase 7 security/regression scope. This is not equivalent to real committee onboarding, staging acceptance, deployment, write quiescence, or recoverability.

Current source declares `pcntl`, PHP upload/memory overrides, persistent storage and separate web/worker/scheduler services. No running UIM application container was available to prove the image's actual PHP extensions. The only named UIM container visible was the existing `uim-mysql-unified-qa`; it was not modified. Host swap had only about 110 MiB free, so no image build or container start was attempted. No deployment host, production identity, remote backup destination, credentials, RPO/RTO, or authorized restoration target is established.

The production backup script accepts only `--dry-run`; its coordinator reports shutdown, live database export, real storage capture, off-host transfer and restoration as blocked. Keep that fail-closed posture. The HTTP marker rejects all new HTTP methods while active, but does not drain requests or quiesce queue, scheduler, CLI, or external writers. **Do not run live backup orchestration or claim a consistent snapshot.**

## Phase and backlog reconciliation

| Phase / area | Status | Reconciled evidence and remaining work |
|---|---|---|
| 0 — Operational truth and committee mapping | **COMPLETE** for guarded synthetic/UAT capability; real rollout **BLOCKED** | `qa-audit/PROJECT_PHASE_STATUS.md` and `qa-audit/implementation/phase-01/` document three stable keys, seven `DEMO / UNVERIFIED` slots and fail-closed unknown keys. Official identities, real rosters and authorities still need council verification. |
| 1 — Ten-committee workflows | **COMPLETE** for guarded synthetic/UAT capability; real onboarding **BLOCKED** | Historical phase evidence reports focused PHPUnit, ten-committee browser workflows, role separation, IDOR probes and responsive checks. Do not treat synthetic identities as approved. |
| 2–3 — Secure folders and organization | **COMPLETE** for documented guarded-UAT scope | `qa-audit/implementation/phase-02-03/CLIENT_ACCEPTANCE.md` reports folder authorization, private roots, explicit Council Shared grant, movement preservation, archive/restore and browser evidence. Council Shared policy, real onboarding, production migration evidence and manual screen-reader review remain open. |
| 4–6 — Versions, search/tasks, exports | **COMPLETE** for technical acceptance; formal client acceptance **PARTIAL/BLOCKED** | `qa-audit/implementation/phase-04-06/TEST_RESULTS.md` reports 10 tests/109 assertions and 318 repeatable browser checks. Retention/purge policy and wider revision/share/version browser assertions need decisions or further evidence. `CLIENT_ACCEPTANCE.md` explicitly withholds formal council acceptance. |
| 7 — Security/performance/regression | **COMPLETE** for frozen technical criteria; production security acceptance **PARTIAL** | `qa-audit/PROJECT_PHASE_STATUS.md`, `PHASE_07_READINESS_CHECKLIST.md` and `docs/UIM_RECORD_LEVEL_ACCESS_CONTROL_MATRIX.md` record guarded PHPUnit 636 tests (635 passed, 1 intentional skip, 0 failures/errors, 6,293 assertions), focused 81 tests/673 assertions, responsive browser acceptance and bounded synthetic evidence. This audit did not rerun those database-backed suites. No live staging, external integrations, formal SLOs, council approval, or production topology is verified. |
| 7.5 — Backup foundation | **PARTIAL** | Synthetic export/restore, local encrypted Restic, SHA-256 manifest and cleanup evidence are documented. No actual UIM database/storage snapshot or production backup. |
| 7.6.1 — Runtime | **PARTIAL / BLOCKED** | Dockerfile declares `gd pdo_mysql zip pcntl`; actual built/running app image and loaded modules are **NOT VERIFIED**. Rebuild/runtime probe blocked by low free swap and lack of a disposable app container authorization. |
| 7.6.2 — Write isolation | **PARTIAL / BLOCKED** | HTTP admission barrier exists and its isolated tests passed here. No in-flight request drain, active-job completion proof, scheduler-child drain, or independent writer exclusion. |
| 7.6.3 — Backup orchestration | **PARTIAL** | Offline validation, synthetic evidence-backed Restic restore, manifest and dry-run coordinator exist. Live sequence and synchronized DB/file capture are not implemented or verified. |
| 7.6.4 — Remote storage | **PARTIAL / BLOCKED** | Policy and candidate backend types documented; no provider, account, repository, key custody, retention execution, remote snapshot, or remote restore. No provider selected and none was selected by this audit. |
| 7.6.5 — Recovery preparation | **PARTIAL** | Runbook/checklist describe recovery, APP_KEY, files, permissions and role/workflow checks. A full UIM application recovery has not occurred. |
| 7.6.6 — Readiness | **BLOCKED** | Multiple P0 operational prerequisites remain. Existing `UIM_PHASE_7_6_FINAL_READINESS.md` accurately says NO-GO; this assessment agrees. |
| 8 — Comprehensive UI/UX | **DEFERRED BY DESIGN** | Existing Documents Workspace subphases and responsive evidence are scoped work, not comprehensive master Phase 8 acceptance. No redesign brief is authorized; no change warranted. |
| 9 — Staging, UAT, production and closure | **NOT STARTED / BLOCKED** | No verified staging topology, named release owner, real council UAT, external integration acceptance, migration rehearsal, or production authorization. |

### Prioritized remaining backlog

1. **P0 — Establish an authorized, isolated staging/recovery target and deployment identity.** Keep protected databases, QA containers, retained files, and unrelated projects untouched. Dependency: named hosting owner and approved resource/safety boundary.
2. **P0 — Prove write quiescence before any backup.** Implement/test external admission block, in-flight HTTP drain, scheduler admission and child-process drain, graceful worker shutdown with active-job completion evidence, and exclusion of all other writers. Restore prior service states on success and failure; abort if any writer cannot be excluded. Dependency: actual hosting topology and representative disposable environment.
3. **P0 — Verify final app image/runtime.** Build only after explicit approval and resource preflight; verify PHP modules (`pcntl` included), entrypoints, PHP limits, storage ownership/mounts, health checks and signals by running a disposable image. Current declaration is not runtime proof.
4. **P0 — Verify consistent capture and recovery with disposable UIM-shaped data.** MySQL logical export plus both required storage trees in one established write-free window; manifest, encrypted snapshot, integrity check, isolated restore, app boot, authorization, ten committee assignments, requests/history, files and queue/scheduler checks. Clearly record that this is synthetic until a real authorized recovery is separately performed.
5. **P0 — Choose and provision independent off-host storage only with owner/spending/data approval.** Establish secret/key recovery outside Git, access restrictions, monitoring and alerting; test remote restore before enabling live jobs.
6. **P1 — Obtain RPO/RTO, backup frequency/retention, recovery operator, escalation and council/client acceptance.** Required before production backup/deployment.
7. **P1 — Execute Phase 9 staging acceptance:** migration/release rehearsal, TLS/DNS/proxy, auth and committee-scoped regression, SMTP/OAuth sandbox, queue/scheduler, health checks, performance targets, browser viewports and named sign-off.
8. **P2 — Phase 8 only after an approved brief:** complete screen-reader/zoom/forced-colors/real-device checks and apply only evidenced UX fixes. No redesign was needed or made in this audit.

## Runtime, Compose and maintenance findings

- `Dockerfile:9-13` installs `gd pdo_mysql zip pcntl` and copies `docker/php.ini`; the ini declares 25M upload, 30M post and 256M memory limits. Source declaration only; no image build or runtime `php -m` was performed.
- Worker timeout is 120 seconds; `config/queue.php` database `retry_after` defaults to 180 seconds. This supersedes stale P1-03 claims in the historical 17 October pending-task audit. Worker and scheduler entrypoints `exec` the Laravel processes; Compose declares 150-second grace periods for both, 60 seconds for web and 120 seconds for MySQL.
- `compose.production.yml` is explicitly not approved for live use. It defines persistent `uim_storage` and `uim_mysql`, database-backed session/cache/queue, restart policies, and a MySQL health check. It has no Compose health check for web/worker/scheduler; `/up` exists but external/application health monitoring is still an operator task. No TLS, remote storage, secrets custody or actual deployment is configured here.
- `BackupWriteGuard` is prepended globally and returns 503 for every request when `storage/framework/backup-write-gate` is present. `BackupWriteGuardTest` covers GET/HEAD/OPTIONS and write methods; unlike stale wording in the older 7.6.2 handoff, it does **not** block only unsafe methods. It cannot drain already-admitted requests or non-HTTP writers.
- `maintenance-readiness.py` correctly labels source readiness PASS and operational readiness NO-GO. Its source scan is not an operational test. No Docker service was stopped, started, or changed.
- Storage inventory requirements in current docs include `storage/app/private/documents` and `storage/app/public`; manifest tooling checks both paths and hashes files. Manifest integrity alone does not prove snapshot consistency or authenticity.

## Backup and disaster-recovery readiness

**Verified in this audit:** `scripts/backup/test-evidence-backed-snapshot.sh` produced a disposable local encrypted Restic snapshot, passed `restic check --read-data`, restored three synthetic payload files plus manifest, validated SHA-256 content and rejected a tampered file. It accessed no MySQL, Laravel, Docker, production, or QA services. This is a synthetic storage/manifest rehearsal, **not** a UIM application/database restore.

**Not verified:** live MySQL dump consistency, live storage capture, queue/scheduler/request drain, deployment identity, service-state restoration, actual UIM schema/data restore, document-to-record reconciliation on restored app, authentication/authorization after restore, off-host snapshot/restore, APP_KEY recovery, TLS/DNS, timed RPO/RTO or operational alerting. `UIM_DISASTER_RECOVERY_RUNBOOK.md` and checklist remain preparation-only and not executed against a real deployment.

## Security, functional, UI/UX and accessibility

- Existing Phase 7 evidence supports its stated committee-scoped application acceptance. The access-control matrix expressly limits claims to frozen test scope and recognizes MySQL application-level authorization rather than PostgreSQL-native RLS. No new auth bypass or regression was reproduced in this focused audit; this is **not** a fresh exhaustive route-by-route audit.
- Phase 0–1, folder and Phase 4–6 evidence covers all ten synthetic committee slots and respective security/workflow/browser scopes. Real committee identities and authorities remain unverified. Real Google OAuth, SMTP, and production asynchronous queue behavior are not verified.
- Prior authenticated responsive checks cover 320, 390, 768, 1024 and 1440px, with keyboard/navigation/focus evidence for named suites. The backup guard changes do not touch UI. Full manual screen-reader, 400% zoom, forced-colors and real-device acceptance remain outstanding; comprehensive Phase 8 remains deferred.
- The repository contains old phase reports with different test totals and states. Treat their dated checkpoints as historical. The latest Phase 7 totals in `PROJECT_PHASE_STATUS.md` supersede older checkpoints. The older pending-task audit's upload limit, retry-after and pcntl findings are stale against current source declarations; runtime `pcntl` remains unverified.

## Verification executed in this assessment

| Exact command | Environment/target | Result |
|---|---|---|
| `vendor/bin/phpunit tests/Unit/BackupWriteGuardTest.php` | PHPUnit unit-only; synthetic temp marker; no database | **PASS:** 5 tests, 20 assertions. |
| `env APP_ENV=testing DB_CONNECTION=sqlite DB_DATABASE=:memory: vendor/bin/phpunit tests/Feature/BackupWriteGuardIntegrationTest.php` | Explicit in-memory SQLite; test asserts these exact values; no shared/QA schema | **PASS:** 3 tests, 13 assertions. |
| `bash -n docker/start-web.sh docker/start-worker.sh docker/start-scheduler.sh scripts/backup/uim-production-backup.sh scripts/backup/uim-backup-coordinator.sh scripts/backup/test-evidence-backed-snapshot.sh scripts/backup/test-synthetic-recovery.sh` | Syntax-only | **PASS:** no output/errors. |
| `php -l app/Http/Middleware/BackupWriteGuard.php && php -l bootstrap/app.php && php -l tests/Unit/BackupWriteGuardTest.php && php -l tests/Feature/BackupWriteGuardIntegrationTest.php` | Syntax-only | **PASS:** all four files valid. |
| `python3 scripts/backup/maintenance-readiness.py` | Source-only; no Docker, app mode, database or filesystem control | **PASS** source assertions; script reports nine operational items pending and **NO-GO**. |
| `scripts/backup/test-evidence-backed-snapshot.sh` | Disposable synthetic payload and local temporary Restic repo; script confirms no MySQL/Laravel/Docker services | **PASS:** manifest, encrypted snapshot, repository data check, restore and tamper detection. |
| `free -h`, `df -h / /tmp`, `docker --version`, `docker compose version`, `docker ps --filter 'name=uim' ...`, `docker image ls ...` | Read-only host/runtime inventory | Host has about 110 MiB free swap; existing `uim-mysql-unified-qa` left untouched; local app image metadata is not runtime capability proof. |

**Not run:** database-backed PHPUnit/full suite, Playwright/UAT/browser harness, migrations, build, Pint, Compose interpolation/config output, Docker container lifecycle/recovery rehearsal, live/off-host backup, service shutdown, or deployment. The approved PHPUnit runner requires exact disposable-schema/account/port preflight and can run `migrate:fresh`; target identity/authorization was not independently established for this session. The browser harness may reset UAT data. No `.env`, credentials, APP_KEY, QA database contents or private storage were read or printed.

## Worktree and changes

At the initial assessment, the worktree had pre-existing modifications/untracked work in `Dockerfile`, `bootstrap/app.php`, `BackupWriteGuard.php`, production Compose, backup scripts, hosting docs, and the two guard tests. That audit preserved them and changed only this report. The 2 November remediation also changed `.gitignore` and `BackupWriteGuard.php`, added `BackupMaintenanceGate.php` and focused tests, updated the Compose health check and static guard, and corrected paused-service state capture. No commit, push, merge, deployment, database mutation, migration, container modification, or production backup occurred.

## Final readiness verdict and execution order

**NO-GO.** Application-level technical acceptance is strong for its documented synthetic and frozen test scopes, but the prerequisites for a safe production deployment are not verified: actual runtime image, authorized staging/production topology, complete write quiescence, synchronized UIM DB/files capture, independent encrypted off-host backup, isolated full-app recovery, security/integration acceptance in staging and named operational/council approval.

Proceed in the prioritized backlog order. Do not enable live backup execution, rebuild/start services under current resource and authorization conditions, provision a paid provider, run tests against ambiguous schemas, or deploy until the relevant owner has approved the target and evidence gates pass.

---

## Post-audit P0 remediation update — 2 November 2026

The source-only remediation resolved a bounded part of two P0 items and corrected one service-state inventory defect. It does not change the NO-GO verdict.

### Changes made

- `app/Services/BackupMaintenanceGate.php` adds exclusive marker activation/deactivation and shared HTTP admission locks. Activation waits for requests holding shared locks; a timeout leaves the gate marker unchanged. Duplicate activation will not overwrite the existing marker, and deactivation refuses non-regular marker paths.
- `app/Http/Middleware/BackupWriteGuard.php` now holds a shared advisory lock across the complete request and fails closed with 503 if it cannot acquire a safe lock. The gate lifecycle and middleware must use a filesystem with correct shared `flock` semantics and a common path across every web process. This is not a cross-host/shared-storage verification and does not quiesce workers, scheduler commands, CLI or external writers.
- `compose.production.yml` adds a web `/up` health check with bounded timeout/retries and startup grace. It is a declared check; it has not been exercised in a running image. Worker/scheduler health and job-drain proof remain outstanding.
- `scripts/backup/capture-service-state.py` now accepts Docker's paused application-service state when `Running`/`Paused` fields agree. It continues to reject a paused MySQL service. This prevents state capture from failing to represent a paused service and allows the existing recovery planner to preserve it for review.
- `scripts/backup/verify-compose-guard.py` now guards the web health-check declaration, PHP extensions and limits, worker `exec` behavior, and DB retry interval greater than worker timeout.
- `.gitignore` excludes the runtime admission lock file so it is not accidentally treated as source or staged with the application.
- Added regression coverage in `tests/Unit/BackupMaintenanceGateTest.php` and `scripts/backup/test_capture_service_state.py`; expanded `tests/Unit/BackupWriteGuardTest.php` for lock lifetime/fail-closed behavior and ensured HTTP test lock files are cleaned up.

The backup coordinator was **not** given a live execution path. `uim-backup-coordinator.sh` only implements preflight, and `uim-production-backup.sh` remains `--dry-run` only. There is no authorized deployment identity or operational mechanism to enumerate/drain non-HTTP writers, stop and restore services safely, or capture database and storage atomically. Implementing a purported execution workflow without those verified adapters would create unsafe, untestable production behavior rather than strengthen failure handling.

During final read-only inspection, an existing local `php artisan serve --host=0.0.0.0 --port=8000` process was found. It was not started, stopped, sent requests, or otherwise modified for this task. The runtime lock file under `storage/framework/` is preserved; do not remove it while a server may be using it. This local process is not evidence of a production runtime or image.

### Focused verification

| Exact command | Result |
|---|---|
| `vendor/bin/phpunit tests/Unit/BackupWriteGuardTest.php tests/Unit/BackupMaintenanceGateTest.php` | PASS — 11 tests, 34 assertions. Includes observed RED before middleware implementation; the final focused run is green. |
| `env APP_ENV=testing DB_CONNECTION=sqlite DB_DATABASE=:memory: LARAVEL_STORAGE_PATH=/tmp/opencode/uim-feature-storage vendor/bin/phpunit tests/Feature/BackupWriteGuardIntegrationTest.php` | PASS — 3 tests, 21 assertions; in-memory SQLite and isolated temporary storage path, no shared schema. |
| `python3 scripts/backup/test_capture_service_state.py` | PASS — 2 tests; paused application state retained and paused MySQL rejected. |
| `python3 scripts/backup/verify-compose-guard.py compose.production.yml` | PASS — static Compose/runtime contract checks. |
| `ruby -e 'require "yaml"; YAML.load_file("compose.production.yml", aliases: true); puts "PASS: production Compose parses as YAML"'` | PASS — YAML syntax. |

No build, Compose interpolation, container start/stop, database-backed suite, live backup, or deployment was run. The available host reported only 2.6 MiB free swap at this assessment, so runtime image verification remains blocked.

### Updated disposition of the eight backlog items

1. **Authorized staging/recovery target and identity — BLOCKED, infrastructure/owner required.**
2. **Write quiescence — PARTIAL.** HTTP admission now drains already-admitted requests on a shared lock filesystem; external edge admission, workers/jobs, scheduler children, other writers, cross-process production exercise, and service-state restoration remain unverified.
3. **Final image/runtime — PARTIAL/BLOCKED.** Source contracts and web health-check declaration are guarded; actual image `pcntl`, extension loading, signals, health response and mounted storage require an authorized image runtime and sufficient resources.
4. **Consistent disposable UIM capture/recovery — BLOCKED.** Existing synthetic Restic evidence remains valid only for its limited payload scope; a UIM-shaped MySQL+storage restore and application/auth/queue checks need an isolated disposable environment with adequate resources.
5. **Independent off-host storage — BLOCKED, external approval/spending/credentials required.** No provider selected or configured.
6. **RPO/RTO/retention/ownership/sign-off — BLOCKED, council/operations decisions required.**
7. **Phase 9 staging acceptance — NOT STARTED/BLOCKED** until items 1–6 and named release authorization.
8. **Phase 8 UI/UX — DEFERRED BY DESIGN** pending an approved brief; no redesign work performed.

**Revised recommendation: NO-GO.** The local HTTP drain is an implementation improvement, not proof of application-wide write quiescence. Do not enable live backups or deploy.

---

## Superseding Phase 8 and Oracle staging status — 2 November 2026

This dated reconciliation supersedes the Phase 8 and Phase 9 statements above
only; the backup, runtime, and production NO-GO findings remain in force.

- **Phase 8 is PASS for its authorized local automated UI/UX scope.** The
  authenticated role matrix passed 115/115 route checks across 10 synthetic
  roles; six guarded browser-write suites passed 374 checks; the final
  responsive matrix passed 120 page/viewport records across 15 routes and 8
  widths; final axe scans recorded zero violations; and focused PHPUnit passed
  92 tests / 625 assertions. Detailed evidence and limitations are in the
  master Phase 7/8 report. These results are not full WCAG or cross-browser
  certification.
- Remaining Phase 8 acceptance is **MANUAL** for NVDA/JAWS/VoiceOver, physical
  mobile/tablet devices, true 400% browser zoom, forced-colors/high-contrast
  review on supported platforms, and human screenshot review. Firefox, WebKit,
  and the real Google OAuth provider round-trip were **NOT RUN**. Keep these
  separate from the automated pass.
- Phase 9 remains **BLOCKED / NOT STARTED**. The current Oracle Cloud
  `VM.Standard.A1.Flex` attempt in Singapore failed provisioning due to
  insufficient host capacity. A Terraform Resource Manager stack exists, but
  no VM was created. No alternate region/shape, paid capacity, additional
  resource, DNS change, deployment, or live backup is authorized by this
  update.
- The repository diff review found no confirmed live credentials or private
  keys in the changed/untracked repository text. Scanner-like matches were
  synthetic browser fixture values or placeholders. Generated Python
  `__pycache__` artifacts are present under `scripts/backup/`; keep them out of
  any future staging/commit. The OCI stack/key material is outside the
  repository and was not copied into it.
- Guarded repeatability remains explicit: PHPUnit runs only through
  `scripts/qa/test-phpunit.sh` with the role, disposable PHPUnit schema, port,
  and migration/test approvals; write-heavy browser runs require the isolated
  browser-write role and explicit fixture/migration/reset approvals; the
  persistent-browser prep rejects a nonempty schema and does not reset it.
  The audit did not rerun these suites.

**Current decision remains NO-GO for production.** The staging VM absence
prevents runtime, network, HTTPS, worker/scheduler, migration, mail/OAuth,
monitoring, and end-to-end recovery acceptance. The consolidated next-stage
checklist and evidence ownership are recorded in
[`UIM_OPENCODE_OVERNIGHT_PHASE7_GATE_PHASE8_UIUX.md`](../archive/historical-docs/UIM_OPENCODE_OVERNIGHT_PHASE7_GATE_PHASE8_UIUX.md).
