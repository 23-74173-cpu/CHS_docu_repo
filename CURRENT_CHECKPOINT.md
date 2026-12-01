# CURRENT_CHECKPOINT — H0 Source Reconciliation

## H5 closeout / Git reconciliation — 22 November 2026

Named H5 automated acceptance CLOSED: U01–U18 18 PASS / 0 FAIL; selected MariaDB
batch 59 tests / 379 assertions PASS. Final evidence remains outside Git at
`/tmp/opencode/h5-uat-contpijjatx0`. Current/intended release branch: `main`, a
descendant of preserved H0 checkpoint `7da2f63`; other worktrees remain untouched.
Only reviewed H5 source/harness/tests and closeout docs are selected for commit;
unrelated UI, experimental QA, generated graphs and private evidence stay separate.
Live origin lookup timed out; cached tracking alone does not prove remote freshness.
See `docs/h5-git-closeout.md` for ancestry, exclusions and conditional push command.
No source changed during reconciliation; no acceptance rerun, push or deployment.
H6 staging is next and separately gated; production remains NO-GO.

## Latest — H5 U01–U18 automated acceptance PASS (22 November 2026)

One approved U17-only attempt PASS: 24 group assertions / 36 including 12 setup,
two synthetic login actors, no retries. Complete retained/current matrix: 18 PASS.
All 17 prior group objects/evidence remain unchanged. Browser/app stopped; exact
H5 container exited/0; ports 3317/8017 closed; volume/network retained. Evidence:
`/tmp/opencode/h5-uat-contpijjatx0`; detailed matrix/provenance and limits in
`docs/h5-authenticated-uat-results.md`. Named automated H5 acceptance can close;
manual/device/other-engine and Hostinger/production acceptance are separate.
Production remains NO-GO. U17 one-shot intent consumed; no further live approval.
The earlier OPEN/preparation entries below are historical.

## Latest H5 final-three verification — 22 November 2026

U17 harness-only correction is now source-prepared: stable navbar toggle hook and
exact `--groups U17`, with two login actors and all 17 PASS results preserved.
Offline checks pass; no new Docker/SQL/browser execution. Fresh approval is required.
Prepared command/setup scope: `docs/h5-authenticated-uat-results.md`.

**H5 automated acceptance remains OPEN: U17 FAIL.** One approved exact U14/U15/U17
attempt completed: U14 PASS (77), U15 PASS (22), U17 partial (17 assertions, initial
Cancel focus PASS; stale `/filters/i` mobile-trigger locator timed out after a successful
200/load). 166 assertions including 50 setup; combined retained matrix 17 PASS/1 FAIL.
No retry or post-failure source repair. Exact H5 container exited/0; browser/app stopped;
ports 8017/3317 closed; volume/network/evidence retained. Evidence:
`/tmp/opencode/h5-uat-contpszd4k4m`. Prior PASS evidence unchanged. See the latest
`docs/h5-authenticated-uat-results.md` for counts/provenance and precise causes.
The final-three intent is consumed; correction and execution require fresh approval.
The U04-first-run entries below are historical, superseded only by this named evidence.

## H5 authenticated UAT — U04 CSRF defect corrected, U04 continuation source complete; U05–U18 acceptance OPEN (22 November 2026)

One explicitly approved batch implemented a separate H5 bootstrap and used the retained
container/schema with a new DML-only browser account and 11 synthetic role fixtures.
U01–U03 PASS: resource/schema/grants/TCP preflight, anonymous/invalid auth and all 11
normal logins. U04: session takeover checks passed; logout preparation is now covered
by `authenticatedFormPost()` reading real same-origin form `_token` inputs (no meta
element, token values never logged). Logout execution itself remains unverified — the
browser batch has not been re-run. U05–U18 BLOCKED/NOT RUN. Actual Playwright execution
from the prior run: 3 groups started, 2 PASS/1 FAIL, 59 completed assertions; no retries
or after-failure repair. Browser/app/container stopped; fixtures, account, volume/network
and evidence retained. Evidence: `/tmp/opencode/h5-uat-kf7jft8o`.
Detailed results: `docs/h5-authenticated-uat-results.md`. Existing MariaDB 59-test/379-assertion
acceptance evidence unchanged. No migrations/reset/disposal/MySQL QA/Batch D/production/
Hostinger, commit/push/deploy. First-run intent/account collision must not be cleared or
bypassed for a retry.

## Source fixes applied (no execution)

- `tests/browser/h5-authenticated-uat.mjs`: logout POST uses `authenticatedFormPost`
  (form `_token`, same-origin only); `continuation && ['U02', 'U03'].includes(id)` guard
  skips already-passed groups on U04 continuation; `authenticatedFormPost` never logs
  tokens and refuses inconsistent/foreign targets before dispatch.
- `tests/browser/lib/h5-form-csrf.mjs`: unchanged, 4/4 Node regression tests PASS.
- `scripts/qa/h5-browser-app.php`: added `SiteContent` import and `resume(array $input)`:
  rotates existing user passwords (no `User::create`, no `delete(`), idempotently
  recreates synthetic SiteContent directory fixtures for `committees`/`council`/`leaders`
  (`draft === payload && published === payload` short-circuit).
- `scripts/qa/h5-browser-uat.py`: added `continue` subcommand refusing with
  `Continuation deadline expired` before any Docker access (`docker.assert_not_called()`);
  fresh run path unchanged (`run --approved`, creates browser account); intent JSON
  carries `"resumeFrom": "U04"` and writes `h5-browser-uat-u04-continuation-intent.json`;
  continuation path rotates password via `ALTER USER 'uim_h5_simple_browser'@'%'`.

## Focused verification results

- Python: `tests/Unit/h5_browser_uat_test.py` — **5/5 PASS** (was 3/5; 2 previously
  failing due to missing continuation/resume source).
- Node: `tests/browser/h5-form-csrf.test.mjs` — **4/4 PASS** (form CSRF extraction,
  same-origin enforcement, no token logging, refusal before dispatch).
- PHP syntax: `scripts/qa/h5-browser-app.php` clean. Python/Bash/Node syntax clean.
- `git diff --check` clean. No Docker, database, browser or migration execution.

## H5 retained MariaDB database batch PASS (22 November 2026)

Explicitly authorized retained-only runner executed once: **59 tests / 379 assertions /
0 failures / 0 errors / 0 skips**, exit 0. SecurityAuditTest, FolderDmsTest and
PersonalFolderTest PASS. Both non-object and oversize JSON rejected with exact MariaDB
CHECK code 4025; the target test completed 2 assertions. Live identity/grant/migration-list
and running loopback/TCP guards passed. No migrations/recreation/disposal/retries.
Same container independently confirmed stopped; volume/network and prior evidence
retained. New safe evidence: `/tmp/opencode/h5-simple-k3mlyssc/sanitized-acceptance.json`.
Selected MariaDB database compatibility batch PASS; authenticated role/committee/browser
UAT and full H5/Hostinger acceptance remain separate. No further execution authorized.
Details: `docs/h5-simple-mariadb-qa.md`.

## H5 CHECK assertion correction — source prepared, rerun pending (22 November 2026)

SecurityAuditTest's two-payload rejection loop now uses exact driver-specific CHECK
codes (MySQL 3819 / MariaDB 4025; unsupported driver fails closed), retaining real
inserts, failure-on-acceptance and strict assertions for non-object and oversize JSON.
Nine focused offline guards, PHP syntax and targeted Pint PASS; no Docker/DB/Feature
PHPUnit execution in this task. Retained-only rerun entry is prepared and pinned to
`4bdc3f4e…a5c3ec`; no provisioning/deletion/migrations. It requires new approval,
including internally rotating only the synthetic PHPUnit account password (previous
value was memory-only), scoped fixture truncations and final stop. Previous evidence
is preserved. Full exact boundary: `docs/h5-simple-mariadb-qa.md`.
MariaDB database acceptance remains pending the real corrected batch; no automatic rerun.

## H5 authorized replacement QA — migrations PASS, PHPUnit FAIL (22 November 2026)

Exact old H5 ownership/attachments/consumers/stopped-state were verified; only the
approved old container/network/volume were removed, without force. Previous evidence
was preserved. Corrected runner invoked once: exact effective loopback binding and host
TCP PASS, conventional bridge `internal=false`, MariaDB 13.0.2 Laravel identity guard
PASS, **54 migrations applied**. Fixed three-file PHPUnit batch: **59 tests / 378
assertions / 1 failure / 0 errors / 0 skips**. Failure is the known CHECK error assertion:
MariaDB **4025**, test expects MySQL **3819**. No repair/retry followed.
Replacement container `4bdc3f4e…a5c3ec` independently observed stopped/exited (exit 0);
its volume/network and `/tmp/opencode/h5-simple-g4fhy2al` evidence are retained.
Full sanitized results and next approval boundaries: `docs/h5-simple-mariadb-qa.md`.
No browser, old H5 framework/MySQL QA/Batch D/production/Hostinger changes, commit,
push or deployment. H5 acceptance remains open; no further live operation authorized.

## H5 loopback publication fix — source prepared (22 November 2026)

Authorized transport diagnosis found effective running ports `3306/tcp: null` and
host loopback ECONNREFUSED (111), while direct host-to-container TCP succeeded with
greeting `13.0.2-MariaDB-ubu2604`. The same container was stopped; resources retained.
Simplified runner now creates a conventional bridge (no `--internal`) and requires
exact running loopback publication plus host TCP readiness before database effects.
Focused offline guards: 7 PASS (4 new regressions first failed). No live operations
in this source-fix task. Exact old-resource ownership/removal procedure and one pending
60-minute replacement/migration/three-file PHPUnit approval are in
`docs/h5-simple-mariadb-qa.md`. Do not rerun over retained collisions or reapply TestCase
patch. Old H5 framework, existing MySQL QA, Batch D and production remain untouched.

## H5 simplified QA first authorized attempt — FAILED, stopped (22 November 2026)

Scoped TestCase patch reviewed/applied; one authorized standalone runner invocation
provisioned only the dedicated H5 resources, then failed at Laravel's initial connection:
`Illuminate\Database\QueryException` code `2002`, migration child exit 2. No Laravel
migration completion/version result; PHPUnit not started (0 tests run). New container
independently observed stopped/exited; its volume, internal network and private evidence
are retained. No retry/restart/disposal/browser or existing QA/production operations.
Actual server version and specific transport cause remain NOT VERIFIED. Results and
exact resource/evidence identities: `docs/h5-simple-mariadb-qa.md`. Further live diagnosis
or execution requires new approval; the one-shot runner must not be blindly rerun.

## H5 conventional MariaDB preparation — 22 November 2026

Owner requested a simpler actual migration/PHPUnit path, not more six-phase-runner
development. Separate preparation is in `docs/h5-simple-mariadb-qa.md`: two standalone
scripts, three offline guards and an **unapplied** TestCase integration patch.
Existing H5 framework, MySQL QA and Batch D are unchanged. The integration exception
and one bounded provisioning/migration/test attempt require explicit owner approval.
No Docker/DB/credential provisioning or real PHPUnit/browser execution occurred.

## H5 local QA simplification — owner decision (22 November 2026)

### Final verification results (22 November 2026, 01:30 UTC)

- **All tests PASS:** `tests/Unit/h5_local_qa_test.py` — **36/36 PASS** (0 failures, 0 errors, 0 skips);
  `tests/browser/h5-local-qa-source.test.mjs` — **5/5 PASS**.
- **Test totals across all H5 tests:** **328 PASS** = 36 local QA + 46 Stage B + 246 focus checks
  via `python3 -B -m unittest discover -s tests/Unit -p 'h5_*test.py' -q`.
- **Execution adapter mock tests:** 4/4 PASS (unsafe target refusal, incorrect grants refusal, partial failure refusal, credential substitution detection).
- **CLI gate tests:** 3/3 PASS (dispatch disabled refusal, missing approval file refusal, missing `dispatch=approved` refusal).
- **Credential delivery tests:** 4/4 PASS (protected file, FD, handle placeholder, missing source refusal).
- **Execution remediation tests:** 3/3 PASS (plaintext secret refusal, ambiguous container refusal, network attachment mismatch refusal).
- **Source guards:** all pass (`h5_local_qa.py` and `h5_local_exec.py` bounded adapter, no live execution primitives, `runtime_verified: False` preserved).
- **Syntax:** Python 3.12, Node 20+, Bash syntax all pass; `git diff --check` clean.
- **H5 execution remains NO-GO.** Source-only, unarmed, no live Docker/SQL/process adapter.

- **H5 execution remains NO-GO.** Switched proposed H5 execution plan to reduced-assurance
  local QA using the existing development computer and disposable synthetic MariaDB resources.
  No separate computer, VPS, independent signer or privileged-custodian infrastructure.
- **Trust model:** Development computer/host is the single trusted authority for QA scope,
  container lifecycle and evidence. Disposable synthetic MariaDB container on `127.0.0.1:3317`
  with dedicated volume `uim-h5-mariadb-20261121-data`, internal bridge network
  `uim-h5-mariadb-20261121-net`, three synthetic schemas and four least-privilege accounts
  (`uim_h5_migrator`, `uim_h5_phpunit`, `uim_h5_browser`, `uim_h5_browser_write`).
- **Preserved:** Existing high-assurance Stage A/B contracts remain as an optional, inactive
  path — `scripts/qa/h5-mariadb.py`, `scripts/qa/h5_trust_contracts.py`, all H5 tests,
  `main()` refusal, `H5_MARIADB_EXECUTE` unarmed, MySQL QA, Batch D, production/Hostinger
  all unchanged.
- **Safeguards retained:** exact database identity (version 13.0.2-MariaDB-ubu2604, schema,
  account, host, port, InnoDB, strict SQL mode, UTC, check_constraint_checks=1);
  least-privilege accounts; source/image digests (index/manifest/config); isolation
  (dedicated container/volume/network on loopback 3317, no 3315/3316 reuse); locking
  (nonblocking exclusive lock on 3317.lock, mode-700 private dirs, offline state marker,
  ordered journal with fsync acknowledgements); sanitized evidence (allowlist
  `{ok,connection_id,selection,tests,failures,errors,skipped,manifest_digest}` with step-specific
  `EVIDENCE_REQUIRED` sets); clear fail-closed stop conditions.
- **Test coverage reuse:** Initial bounded selection `SecurityAuditTest`, `FolderDmsTest`,
  `PersonalFolderTest` via existing `provision-h5-mariadb.sh`/`test-h5-mariadb.sh` wrappers;
  Playwright H5 wrapper source tests preserved; no fixture seeding, Batch D or authenticated
  browser execution.
- **Simple local QA runner proposal:** six-phase sequence (create → preflight → initialize → migrate → test → finalize) orchestrating existing `h5-mariadb.py` infrastructure via `scripts/qa/h5_local_qa.py`; unarmed, no `--yes`/env flags/unattended mode; owner approval required before any execution; sanitized evidence preserved under `$HOME/.local/share/uim-qa/`; container/volume/network stopped after finalize.
- **Implementation results:** `scripts/qa/h5_local_qa.py` (library-only orchestration over `h5-mariadb.py` contracts: `OfflineAdapter`, `journal_step`, `resource_preflight`, `evidence_summary`, `private_directory`, `locked`, `record`, `ordered_journal`, `require`) maps `PHASES = ('create','preflight','initialize','migrate','test','finalize')` to `PHASE_STEPS_MAP` with per-step `journal_step`/`make_check`/`make_effect`/`make_verify` closures; `validate_approval()` rejects wrong target/port/image/grants/window; `STEP_REQUIRED` binds each of the eight journal steps to `TRUST.sanitize_evidence()` allowlist per step. `main()` only allows `status`; all operational phases refuse.
  Wrapper `scripts/qa/local-h5-qa.sh` (`#!/bin/bash -p set -eu`) delegates to
  `python3 -I -B h5_local_qa.py "$@"`. All operations exit 2; status reports preparation
  only. No live Docker/SQL/process execution; synthetic journal records only; all reports
  carry `runtime_verified: False`.
- **Execution integration (source-only, initially disabled gate):** `scripts/qa/h5_local_exec.py`
  adds the bounded `LocalExecutionAdapter` and `LocalCredentialProvider`; `h5_local_qa.py` adds
  an explicit `EXECUTION_DISPATCH_ENABLED = False` gate behind the CLI `run` command
  (`main(['run', '<approval-file>'])`), which refuses before any approval read or adapter
  construction when disabled. Approval replay refusal via `used-<nonce>` receipt inside the
  private state directory; credential delivery resolves opaque handles/sources (protected
  files or FDs) with mode-600/single-link validation and no plaintext persistence.
- **Test coverage:** `tests/Unit/h5_local_qa_test.py` — 36 PASS (CLI, execution-gate refusal,
  approval validation, runner gate refusing live adapters/bad phases/paths/digests, source guards
  for both `h5_local_qa.py` and `h5_local_exec.py`, mock-based execution adapter tests, credential
  delivery tests, execution-remediation tests: credential-plaintext-secret refusal, ambiguous container
  cleanup refusal, network-attachment-mismatch cleanup refusal). `tests/browser/h5-local-qa-source.test.mjs` — 5 PASS (wrapper structure, CLI
  status/operational-refusal, source guards, evidence sanitization reuse,
  `STEP_REQUIRED`/`TRUST` binding). All 328 H5 unit tests pass (36 new local QA + 46 Stage B +
  246 focus checks) via `python3 -B -m unittest discover -s tests/Unit -p 'h5_*test.py' -q`.
- **Execution-readiness remediation (source-only, unarmed):**
  1. **runtime_verified semantics** — `run_local_qa_execution` and finalize manifest now report `runtime_verified: False`; no independent verification is claimed before it occurs.
  2. **Before-snapshot drift validation** — `run_local_qa_execution` reuses `_validate_snapshot` before and after each effect (previously missing in the execution path).
  3. **Execution source guards** — `h5_local_exec.py` now has offline source guards: CLI `__main__` refusal, `runtime_verified: False`, bounded adapter type check, and `validate_snapshot` reuse.
  4. **Credential input contract** — approval credentials must not contain plaintext secrets; owner-controlled inputs are validated but never generated or read from live secrets.
  5. **Fail-closed cleanup** — `stop_container` now verifies exact container ID, ownership labels, network attachments, and state before removing; ambiguous/changed resources are refused.
- **Bounded owner-approval package:** one provisioning window + one initial MariaDB test batch;
  image `mariadb:13.0.2@sha256:54f493ea...`, Linux/amd64 manifest
  `sha256:4817c4f8...`, port 3317, schemas `test_uim_h5_mariadb_phpunit/_browser/_browser_write`;
  grants schema-local only; private handoff under mode-700/600 private directory; exact command
  sequence documented (shown, not executed); bounded approval text covers
  SecurityAudit/FolderDms/PersonalFolder initial tests only.
- **Source-only, unarmed:** added `h5_local_qa.py`, `local-h5-qa.sh`, and their offline tests;
  no Docker operations, database connections, migrations or fixture seeding; no operational
  runner enabled (CLI refuses all non-status commands) and no security enforcement weakened;
  existing h5-mariadb.py and h5_trust_contracts.py preserved untouched; MySQL QA preserved;
  no commits/push/deployment.
- **Approval-file single-read fix (22 November 2026):** `_cli_run` defect resolved — the
  initial unprotected `open()`/`json.load()` of the approval file was removed; the approval is
  now read and parsed exactly once through the protected `O_NOFOLLOW`/`private_fd` mechanism;
  `dispatch == "approved"` validation moved after the protected read. Symlink, unsafe-permissions
  and malformed-JSON negative tests added via `H5LocalQaApprovalReadTest`.
  See `docs/phase8-h5-mariadb-preflight.md` for full details.

## H5 Stage B — offline integration correction (22 November 2026)

- **GO for offline source review only. H5 execution stays NO-GO.** Final offline
  integration correction; no live adapter, credential provisioning or dispatch.
- **Test totals: 152 PASS (0 failures/errors/skips)** = 55 Stage A + 12 B1 + 37 B2 +
  36 B3 + 12 B4 (was 147; +5 focused negative tests).
- **Evidence integration decision**: `assess_offline()` is a pre-dispatch reservation
  that produces no evidence, so evidence sanitization/completeness belong to the
  offline rehearsal path. Added `EVIDENCE_ALLOWED`/`EVIDENCE_REQUIRED` constants and an
  optional `required` argument to `sanitize_evidence` so the rehearsal path can reuse
  the shared allowlist and enforce step-required exact evidence. Assessment does not
  consume evidence (architectural boundary, not a gap).
- **Semantic review**: Docker/MariaDB observation, drift, lock, replay and restart are
  equivalent (same LEGACY functions / synthetic providers). Release is enforced via
  policy source binding. **PARTIAL — recovery `original_approval` is not bound to an
  external expected digest** in the assessment bundle (only presence/hex + custody/
  independent head are checked); the standalone `verify_recovery_authorization` adds
  that equality when a known digest is supplied.
- New focused negative tests: missing required evidence, extra fields, premature
  success refusal, mismatched observation host. Python syntax and `git diff --check`
  PASS. No Docker/DB/migrations/browser/Batch D, dispatch, commit, push or deployment.
  See `docs/phase8-h5-mariadb-preflight.md` for the full Stage B disposition.

## H5 Stage B — offline integration complete (22 November 2026)

- **GO for offline source review only. H5 execution stays NO-GO.** Stage B source
  implementation complete; no live adapter, credential provisioning or operational
  dispatch was added.
- **Test totals: 147 PASS (0 failures/errors/skips)** = 55 Stage A + 12 B1 interfaces +
  37 B2 release/observation + 36 B3 recovery/evidence/credential + 7 B4 integration.
  All B1–B4 tests are offline-only, synthetic fixtures. No live providers configured.
- **Integrated vs standalone**: B2/B3 pure functions mirror checks already enforced
  inline by `assess_offline()` (release, Docker, MariaDB, lock, nonce, custody, recovery)
  but are not called from the integrated assessment path. `sanitize_evidence` and
  `verify_evidence_completeness` have no assessment-path integration coverage yet.
- **Independent trust dependencies still OPEN/PARTIAL**: issuer/key custody (OPEN),
  loaded-source/time attestation (OPEN), protected replay/lock/journal custody
  (PARTIAL — process-local fsync only), trusted Docker/MariaDB collectors (OPEN),
  durable cross-process recovery (PARTIAL).
- Python/Node/Bash syntax and `git diff --check` PASS. No Docker/DB/migrations/browser/
  Batch D, dispatch, commit, push or deployment. See
  `docs/phase8-h5-mariadb-preflight.md` for the full Stage B disposition.

## H5 Stage A — corrected completion (22 November 2026)

- **GO recommendation for independent Stage A source review only. H5 execution stays
  NO-GO; durable recovery remains PARTIAL. Stage B has not started.** This completion
  addresses all three confirmed source findings, not the independent trust blockers.
- Clock checks now compare consecutive UTC/boottime samples with a single original
  deadline. Every admitted database-dependent recovery inspection, including
  `audit-prefix`, requires the complete scoped owning-connection/identity/grant gate.
- Revalidate original state/lock/anchor before each reservation; check expected
  snapshots within each synthetic reservation mutex and verify only the computed own
  head advance plus retained acknowledgements before assessment success. Late loss
  refuses/quarantines without recycling consumed intent, including marker failure.
- Restart coverage now rebinds the ticket/anchor/head/sequence to isolate the specific
  uncertainty refusal and includes a positive original-state control. Original review
  probes are permanent regressions alongside deadline, DB-inspection and custody-
  boundary failure matrices. Existing assertions/security requirements are retained.
- Verification: **195 Python PASS** = 140 preserved H5 + **55 Stage A** (38 initial +
  17 added), **9 Node PASS**, **0 final failures/errors/skips**. Python/Node/Bash
  syntax and `git diff --check` PASS. Initial red selection: 4 failures / 1 pass,
  0 errors; all resolved. Exact evidence: `docs/phase8-h5-mariadb-preflight.md`.
- Changes are limited to Stage A source/tests and related documentation. V1,
  wrappers/dispatch, MySQL QA, `tests/TestCase.php` and Batch D are unchanged.
  No live adapter, Docker/DB/provisioning/migration/operational credentials/browser,
  commit, push or deployment. Real issuer/source/clock/state/lock/independent-anchor
  custody still requires owner decisions, separate authorization and review.

## H5 Stage A — initial offline trust contracts (22 November 2026)

- **H5 execution remains NO-GO; durable recovery stays PARTIAL.** Added standalone
  `scripts/qa/h5_trust_contracts.py` and `tests/Unit/h5_trust_test.py`; v1 helper,
  journals, wrappers, CLI, MySQL QA and Batch D are unchanged.
- Canonical domain-separated Ed25519 v2 binds issuer/revocation epoch/sequence,
  source+release/policy digests, exact launch/target/account/resource/operation/test
  inventory, expiry and state/recovery heads. Default source/clock/state/anchor/
  observation interfaces deny; only explicit synthetic assessments are supported.
- Independent synthetic intent retention precedes local reservation; rollback,
  replay, lost/missing state, lock substitution and modeled sync/marker failures
  refuse. Post-reservation source/clock/observation drift quarantines consumed intent.
  Read-only recovery cannot grant writes or clear uncertainty. Docker IDs and actual
  synthetic owning handles/observed DB numbers are bound, not string assertions alone.
- Results always say `execution_authorized=false` and `durable_recovery_verified=false`.
  `authorize_live()` and direct module invocation refuse; no installed provider,
  protected paths, operational keys/credentials/accounts, service or adapter exists.
- Verification: **178 Python PASS** (140 unchanged regressions + 38 Stage A),
  **9 Node PASS**, **0 final failures/errors/skips**. Python/Node/Bash syntax and
  `git diff --check` PASS. Initial red cases and exact scope are documented in
  `docs/phase8-h5-mariadb-preflight.md`; prior four review probes were not rerun.
- Ready for targeted Stage A source review. Stage B source implementation remains
  conditional on owner privilege/key/source/clock/state/independent-anchor/account/
  recovery decisions and separate scope authorization; this is not execution approval.
  No Docker/DB/migration/browser/Batch D, dispatch changes, commit, push or deployment.

## H5 trusted authorization/state/recovery design (22 November 2026)

- **Design only; H5 execution remains NO-GO.** Recommended minimum: an owner-invoked,
  root-owned one-shot custodian outside the checkout, separate administrative signer
  and unprivileged workload. No always-on service or new database service is required.
  Agent sudo/Docker/root-equivalent access would invalidate local independent custody;
  privilege separation is a hard, independently verified prerequisite, not assumed.
- Proposed v2 signed approval binds fresh launch challenge/session, issuer sequence/
  epoch, reviewed revision + complete release manifest, exact effects/test arguments,
  target/resources/account/path policy, UTC window and bounded monotonic deadlines.
  Existing v1 authorization and offline/CLI refusals stay unchanged.
- Fixed protected replay/lock/journal/evidence custody reuses descriptor/create-only/
  fsync/ordered-step patterns. An independent owner-retained intent/evidence seal and
  issuer unresolved-session register are required for recovery; local signatures/
  hash chains cannot prove completeness after storage rollback or fsync uncertainty.
  Restart is read-only/recovery-only; no disk-receipt adoption, silent replay or
  reconstruction of process-local acknowledgements. Durable recovery remains PARTIAL.
- Docker/OCI/resource observations must come from the trusted custodian; PHP must
  check the actual owning MariaDB connection and distinct scoped credentials. Root
  never runs agent-writable PHP; no raw secret/grant-authentication output is evidence.
- Sequence: **A** offline contracts → **B** separately approved unarmed adapter-source
  implementation/review → **C** independently authorized trust installation and exact
  runtime selection. None is authorized by this design. Owner decisions include
  identities/key custody, source boundary, clock/storage/lock policy, independent
  seals, account scope, timeouts and recovery/retirement review ownership.
- Targeted re-review evidence carried forward: **140 Python + 9 Node + 4 additional
  probes PASS**, not rerun here. Only this checkpoint and
  `docs/phase8-h5-mariadb-preflight.md` changed for this task; no code, keys, credentials,
  approvals, services, Docker/DB/migrations, dispatch, Batch D, commit/push/deploy work.

## H5 post-review corrections (22 November 2026)

- **Journal integrity/recovery: PARTIAL.** Committed receipts now require current-
  process acknowledgements issued only after file and directory fsync succeed,
  bound to PID/directory/step/file identity/bytes. Ambiguous terminal writes cannot
  be promoted from file presence, even when recovery-marker creation also fails.
  Existing journals block new operations/finalization when acknowledgements are absent.
- This is fail-closed mitigation, **not independent durable recovery**: fresh
  interpreter/fork identities do not adopt disk-only receipts, even previously
  successful ones. Multi-operation rehearsal can succeed only in the same process.
  No recovery-clear/adoption/retry/cleanup path exists. Trusted durable custody,
  crash/power-loss/rollback and same-UID tampering remain OPEN; execution stays NO-GO.
- **Container/network join: FIXED offline.** Attachment `NetworkID` must be present,
  well-typed and equal to the observed network ID; the existing prior network-receipt
  binding also rejects matching-but-substituted IDs. Live collector trust is not established.
- Verification: **140 Python PASS** (78 existing + 46 Part 2 + 16 new regressions),
  **9 Node PASS**, **0 final failures/errors/skips**. Initial two new regressions
  failed before fixes. Python/Node/Bash syntax and `git diff --check` PASS.
  Positive receipt fixtures now use successful fsynced writes; existing assertions
  are preserved. Fault injection covers pending/commit syncs, interrupted/partial
  writes, recovery-marker failure, absent/changed acknowledgements and finalization.
- `consume()`, `main()`, wrappers, `tests/TestCase.php`, MySQL QA and Batch D are
  unchanged. No live adapter/provisioning, Docker/DB/migration/browser/infrastructure
  cleanup, commit, push or deployment. Ready for targeted independent offline
  re-review, not execution approval. Details: `docs/phase8-h5-mariadb-preflight.md`.

## H5 security safeguards — Part 2 (22 November 2026)

- **Live execution remains NO-GO.** Independent issuer/key custody, loaded-source/time
  attestation, protected replay/lock/journal custody, trusted Docker/grant baselines,
  credentials and live observations remain OPEN. No live adapter or H5 app boot is enabled.
- `scripts/qa/h5-mariadb.py:rehearse()` now integrates Part 1 authorization, four
  distinct private directories, nonblocking lock, Docker/image/platform identity,
  collision/resource checks, exact read-only MariaDB preflight and ordered durable
  journals over a fixed `OfflineAdapter`. No arbitrary effect callbacks are accepted.
- Operations: network → volume → container; root initialization → symbolic handoff;
  separate migrator → exact PHPUnit selection → evidence finalization. Each step
  reserves before checks/effect, rechecks source/window/identities and verifies the
  synthetic owning connection. Migration emptiness is required before, not after.
- Pending/failed/recovery/out-of-order journals block new operations and retries.
  Finalization writes its manifest before committing, so evidence-write failure
  becomes recovery-required. All reports state offline mode and no runtime verification;
  simulated receipts cannot silently adopt unlabelled journals.
- Finding disposition: H1/H2 FIXED (Part 1); H3/H4 PARTIAL (offline wiring complete,
  independent authorization/live dispatch unavailable); H5 and M1–M7 FIXED for the
  offline integration scope only at that handoff. Post-review M4–M6 limitations
  and the bounded corrections above supersede that journal classification.
- Verification: **124 Python PASS** (78 preserved + 46 new), **9 Node PASS**;
  **0 final failures/errors/skips**. Python/Node/Bash syntax and `git diff --check`
  PASS. Initial red regressions and the stale Node/source-harness failures are
  recorded in `docs/phase8-h5-mariadb-preflight.md`; all resolved in the final run.
- `main()` and wrappers are unchanged: every non-status command remains disabled,
  including under execution flags. MySQL QA, Batch D, `tests/TestCase.php` and unrelated
  changes are untouched. No Docker, DB, migrations, seeding, browser, cleanup,
  production, commit, push or deployment occurred. **Stop after Part 2**; no Part 3
  work or execution-approval request.

## H5 MariaDB authorization fixes — Part 1 (22 November 2026)

- **Execution remains NO-GO.** No independently configured issuer/public-key custody,
  clean-source/time attestation or protected replay-store adapter exists. Helper
  tests do not establish those trust roots. At the Part 1 handoff, Part 2 had not
  started; its subsequent offline-only integration is recorded above.
- Fixed `consume()` scope comparison: string `create`, `initialize`, `migrate`,
  `finalize`; tests require exactly `['test', *TESTS]`, including order. Bare `test`,
  partial/extra selections and mismatched operations are rejected. Historical claim
  that *every* scope failed was too broad: the original exact test list was accepted.
- Added explicit malformed-field/revision/nonce/time refusals, private replay-directory
  descriptor checks and named replay refusal. Create-only nonce receipts remain
  single-use across scopes, with file then directory fsync; sync failures never accept
  or release a nonce. Same-UID deletion/rollback and directory substitution remain
  external custody risks, not solved by modes or signatures.
- Real ephemeral Ed25519 signatures exercise valid scopes and forged/wrong-key/domain,
  tampered, expired/future, replayed and mismatched source/target/scope approvals.
  Offline competing consumers, reopened/incomplete/symlink receipts, fsync failures,
  CLI refusal under execution flags and exact shell forwarding are covered.
- Verification: `python3 -B -m unittest discover -s tests/Unit -p h5_mariadb_test.py -q`
  **78 tests PASS**; affected Python/Bash syntax and `git diff --check` PASS.
  Initial regression run: 54 tests, 3 failures / 1 error reproducing masked scope bug;
  all corrected tests now pass. No Node/browser/PHP/full suite/build was run.
- `main()` is unchanged: only two preparation-status forms succeed; all operational
  commands return 2. Wrappers cannot dispatch Docker/SQL; H5 app boot refusal,
  MySQL QA, Batch D and unrelated worktree changes are preserved. No Docker, database,
  migration, seeding, browser, commit, push or deployment occurred.
- Details and remaining Part 2 review gates: `docs/phase8-h5-mariadb-preflight.md`.

### Historical wrapper preparation (21 November 2026; corrected above)

- Added separate, unarmed H5 wrappers: `scripts/qa/provision-h5-mariadb.sh`,
  `scripts/qa/test-h5-mariadb.sh` and `scripts/qa/h5-mariadb.py`. Existing MySQL
  3315/3316 runners were not changed.
- `tests/TestCase.php` currently refuses H5 before application boot, including when
  `UIM_H5_MARIADB` is present. Earlier wording describing a MariaDB execution branch
  was inaccurate; no MariaDB app boot or database identity check ran.
- **Historical finding, fixed in Part 1**: scope comparison defect —
  `scope in (['create'], ['initialize'], ['migrate'], ['test', *TESTS], ['finalize'])`
  rejected scalar operation strings, masking window/nonce/replay checks in the old
  scalar-only tests (the exact test list was not affected).
- Historical offline results: `tests/browser/h5-mariadb-wrapper-source.test.mjs`
  **7/7 PASS** and `tests/Unit/h5_mariadb_test.py` **54/54 PASS** with mocked Docker
  responses. Bash/Python wrapper syntax and `php -l tests/TestCase.php` pass.
- No Docker, database connection, migration, seeding, protected test, browser,
  Batch D, push or deployment operation occurred. Wrappers are ready for independent
  review, not H5 execution approval. Runtime MariaDB grants, image pull/platform,
  migration, transaction, evidence and recovery behavior remain unverified.

## Active task — bounded H4 Batch E verification (21 November)

- Finished the prior Batch E offline run (34/36). Both failing files were caused by
  fixture/harness defects, not application regressions: the help renderer lacked
  Blade loop state and still used the superseded `<details>` interaction/heading;
  `results-panel.mjs` still expected the retired roster table.
- Scoped axe also exposed one real defect: the help topic grid used `role="list"`
  with button children. It is now `role="group"`.
- Complete offline Batch E suite now passes 36/36 (previously 34/36). Affected source
  guards pass 10/10; PHP/JS syntax, `git diff --check` and `npm run build` pass with
  the existing optional `fontaine` warning.
- The three live UAT fixtures now use the established `.roster-directory-card`
  contract instead of `.roster-table`; they were not executed without the authorized
  UAT database/session.
- H5, manual AT, authenticated rendering, Batch D runner, database, push and deploy
  remain pending. Disposition: [docs/h4-batch-e-disposition.md](docs/h4-batch-e-disposition.md).

## Active task — bounded H4 Batch D permission-sensitive usability (21 November)

- Retained existing authorized document/version/sharing, request workflow,
  dashboard-responsibility and notification-state owners.
- Added explicit folder-versus-document access and unsupported-preview guidance,
  plus authoritative pending duration on pending request cards.
- Source, responsive card/modal, Blade syntax and asset-build checks pass. Authenticated
  permission matrices, real archived/revoked data, manual AT and H5 acceptance remain
  pending. The security/QA Batch D runner remains unarmed; Batch E was subsequently
  completed as a separate verification task.
- Disposition: [docs/h4-batch-d-disposition.md](docs/h4-batch-d-disposition.md).

## Active task — bounded H4 Batch C interactive usability (21 November)

- Existing A/B owners were retained for async filters, loading/retry/stale-response
  handling, tabs, modal round trips, safe validation recovery and offline guidance.
- Added only non-sensitive portal history-state scroll restoration for Back/Forward;
  new portal pushes intentionally reset to the top.
- Synthetic navigation, recovery, lifecycle and responsive fixtures remain the only
  evidence. Authenticated rendering, manual AT/device checks and H5 acceptance remain
  pending. Batch D, schema, push and deploy remain unapproved.
- Disposition: [docs/h4-batch-c-disposition.md](docs/h4-batch-c-disposition.md).

## Active task — bounded H4 A/B integration corrections (21 November)

### H4 frontend baseline review

- Confirmed the latest Member Accounts and Council Roster card-only directories,
  plus compact mobile / table desktop Administrator Access presentation.
- Verified direct responsive layout, multi-assignment, source and asset-build checks.
- Corrected the New Member create title-size regression to 30px. The document-request
  metadata failure was caused by the more-specific generic modal body-text rule
  overriding the intended 17px value; the CSS and superseded fixture assumptions are
  corrected. The modal fixture now passes at 1440/768/390/320px. Authenticated
  rendering, manual AT and H5 acceptance remain pending.
- No Batch C/D implementation, backend behavior, database operation, push or deploy.

- Administrator scope editing moved from inline table rows into shared `x-modal`
  dialogs. Existing PUT route, CSRF, admin fields, actor-password proof,
  confirmation review and server-side authorization remain unchanged.
- Administrative identities and committee directory tables received bounded desktop
  columns, compact actions and responsive long-content handling.
- `async-filter.js` now exposes scoped `destroy()` cleanup for submit/change/search,
  document-click, popstate and in-flight fetch owners. Portal navigation can tear down
  and reinitialize without duplicate listeners.
- Verification: six-width admin modal/table fixture with axe, async-filter lifecycle
  fixture, affected results/mobile fixtures, source guards, Blade/JS syntax, targeted
  Pint and production build passed. No live DB/app/role execution.
- Report: [docs/h4-ab-integration-report.md](docs/h4-ab-integration-report.md).
- Remaining: authenticated scope submission/session revocation, slow-network failure
  timing, manual AT/zoom/mobile keyboard and H5 acceptance. Batch C/D, schema, push
  and deploy remain unapproved.

### Committee directory layout correction

- Root cause fixed: the prior `.admin-committees>.card` 1280px centered cap created
  large empty desktop margins. The card now uses the aligned admin canvas.
- Added readable 14px table values, flexible full-name/description space, 44px logos,
  authoritative committee count, balanced action/request-form columns and mobile
  flex-overflow protection. Committee data/routes/status semantics are unchanged.
- `h4-committee-directory.mjs` passes at 320/390/768/1024/1280/1440/1920px with
  overflow, stacked-row and scoped axe checks.

## Active task — bounded expanded H4 Batch A review / Batch B (21 November)

- Corrected overstated assistance/print/handover/Caps Lock claims; retained the
  existing watermark, dashboard parity and unrelated working-tree artifacts.
- Shared help dialog contains member/admin/executive guides, glossary and a printable
  handover/transition checklist. Branded contextual loaders and reusable form,
  Caps Lock, clipboard, expiry, full-filename and print conveniences are implemented.
- Exact capability scope, fresh verification, failure history and limitations:
  [docs/H4-BATCH-AB-DISPOSITION.md](docs/H4-BATCH-AB-DISPOSITION.md).
- No recovery expansion or backend policy/workflow/storage/session change. No
  authenticated H5, manual AT acceptance, DB operation, C–E work, push or deploy.
- The owner separately authorized a selective local A/B checkpoint. Include only
  this task's application/tests/docs; leave prior dashboard parity and other work unstaged.
- Next: owner source/presentation review; independently authorize H5 rendering and
  real mobile/AT/printing acceptance. C/D dependencies remain deferred, not approved.

## Active task — final H4 usability audit (21 November 2026)

### Dashboard card parity / consolidated help correction

- Owner confirmed one help icon for the entire admin dashboard, including KPI explanations.
- Workload/audit cards now share equal-width/stretch desktop grid cells; optional expiring shares get a separate row. Mobile cards retain natural stacked heights. Audit pagination and backend scopes unchanged.
- One header help panel retains role-aware KPI definitions, workload/date caveats and operational-audit explanation. Only dashboard stat cards opt out of their individual info icons; other pages keep the shared default.
- Verification PASS: equal desktop dimensions with/without expiring shares and natural mobile stacking; nine-width consolidated-help interaction/layout fixture; 4 focused source guards; offline Blade syntax; Pint. Initial parity and single-help regressions failed before changes. Authenticated rendering remains pending; no live application/database work or full build run.

### Targeted acceptance refinements (U01–U05 accepted)

- Scope: resolve U06 via the existing shared inert/modal stack; extend scroll guidance only to bounded workload help, workflow previews and desktop Files. Preserve completed findings; no comprehensive re-audit or DB/HTTP/H5 work.
- Plan: [done] scoped owner/placement review (graph unavailable again); [done] targeted failing fixtures and implementation; [done] browser/accessibility fixtures + external/no-dotenv asset build; [done] final syntax/report/status review and scoped commit (`fix(ui): share sheet isolation and refine scroll placement`; see Git history). Not pushed or deployed.
- Use one shared overlay stack, including externally styled sheets. Preserve its original inert snapshots and scroll lock under stacked dialogs; no second global inert manager.
- Fresh passes: new U06 shared-stack/production-CSS fixture + scoped axe; bounded Files/preview/help fixture + scoped axe; 2 placement/ownership source guards; affected shared scroll/40-layout modal regressions only. External build `/tmp/opencode/h4-targeted-build` PASS (existing optional fontaine warning). No accepted findings re-audited, DB/app HTTP, H5, push or deploy.
- Remaining H5: manual NVDA/VoiceOver, authenticated partial navigation/role rendering, real touch/keyboard/zoom, Files menus/pagination clearance and PDF-browser behavior. See consolidated audit for exact limits.

### Dashboard screenshot follow-up

- Workload explanations moved into the existing info-popover owner; other cards keep their approved inline guidance.
- Admin attention KPI tiles use 3 columns on ordinary desktops, 5 only at 1500px+, 2 below 1001px and 1 through 360px; phone labels span below icon/value instead of being squeezed beside them.
- Dashboard operational audit trail now has six-entry server pages, stable timestamp/source/id ordering, `activity_page`, preserved query filters and an audit-card anchor. Existing executive personal-request scope/admin committee-request + document-event scopes retained; security audit ledger is not exposed.
- Verification PASS: offline SQL compilation/pagination metadata (3 tests / 23 assertions, PDO hard-refusal), 12 source guards, nine-width zero-network layout/info interaction, existing 14-layout workspace fixture, Pint and Blade compilation. Real MariaDB/query/hydration and authenticated page-through acceptance remain NOT EXECUTED; no app/DB/HTTP operations occurred.

- Scope: shared-component-first source audit; bounded frontend fixes and reusable scroll discovery; consolidated report in `docs/H4-USABILITY-AUDIT.md`; reviewed task-only commit.
- Current worktree/branch: `/home/joed/docu_repo`, `main` (historical H0 worktree metadata below is not this task's branch).
- Preserve existing untracked task brief, `docs/presentation/`, and graph output. No DB/app HTTP, H5 acceptance, infrastructure, push or deploy.
- Plan: [done] inspect current shared owners and representative role views; [done] test-first scroll guidance / confirmed fixes; [done] zero-network interaction and responsive checks + external/no-dotenv build; [done] report/status, diff review and task-only commit (`feat(ui): refine H4 usability and accessible scroll discovery`; see Git history). Not pushed or deployed.
- Design: preserve current typography/palette/modal geometry; in-flow 44px labeled chevron rail outside the scroller, short one-shot motion, reduced-motion support. No blanket page indicators or new dependencies.
- Evidence limitation: required graph query attempted; `graphify-analysis/graphify-out/graph.json` absent. Use scoped source inspection; do not regenerate.
- Implemented: shared modal scroll rail with lifecycle teardown; mobile filter focus entry/Tab wrap; restored Documents pagination; native upload-input focus outline; named close control for dormant public request overlay (no new opener).
- Fresh passes: seven-width scroll interactions + scoped axe; filter keyboard; public-close keyboard; ten-family/40-layout mobile sheets with guidance; contact lifecycle/visual; mobile analytics/filter sheet; 38 focused source checks. Production build PASS via `/tmp/opencode/h4-audit.vite.config.mjs` (external output, no project dotenv); existing optional fontaine warning only. Pint PASS.
- Test history: initial scroll/filter/public-close/pagination regressions failed as expected before implementation. Extended axe run initially needed explicit `browser.newContext()`; fixture corrected and rerun PASS. No live check attempted.
- Deferred: filter-sheet assistive-technology background isolation needs cross-overlay ownership review and manual AT acceptance; authenticated/multi-page runtime, full contrast, 200% zoom and H5 remain NOT EXECUTED. See the single report/register for exact coverage.
- Earlier H0 checkpoint below is historical and preserved.

**Date:** 20 November 2026  
**Worktree:** /home/joed/docu_repo_hostinger  
**Branch:** integration/hostinger-h0-20261120  
**Anchor:** b80c5df64e55a0295b709b87a9d15a2ce4131243 (`docu_repo_main` dev/continue)  
**Status:** Committing reconciled H0 baseline; not pushed or deployed.

## Origin state

- `docu_repo_main` (`dev/continue`, HEAD b80c5df): 13 tracked modifications + 7 untracked — E2 owner helper recovery source (QA scripts, unit tests, source guards).
- `docu_repo` (`ui/request-workspace-batch`, HEAD 2604112): 27 tracked modifications + ~77 untracked — UI batch, Hostinger documentation, docs cleanup archive. Most UI commits are patch-equivalent to main and are not blindly merged (per E2 report reconciliation note).
- Integration branch already existed at b80c5df (clean anchor). E2 recovery source applied as working-tree changes; authoritative docs copied in.

## Changes integrated into H0 baseline

1. **E2 recovery source** (preserved, not re-executed): scripts/qa Batch D owner helper + head-append/bootstrap/run/state/witness CLI, Unit tests (Qa3316BatchDStateTest, batch_d_owner_helper_test), browser source guards (owner-helper-source, runner-source, a1-preflight-source). Finalized as `failed-revoked` under E2-RECOVERY-C01-20261120-01; not retried.
2. **Authoritative documentation** (new, committed): docs/PROJECT_STATUS.md, docs/HOSTINGER_IMPLEMENTATION_PLAN.md, docs/E2_HOSTINGER_TRANSITION_REPORT.md, docs/H1-HOSTINGER-ACCOUNT-CHECKLIST.md.
3. **Documentation cleanup archive** (moved, preserved): docs/archive/{oracle-vps,hosting,stale-results,historical-docs}.
4. **AGENTS.md**: updated to reference PROJECT_STATUS.md/H1 checklist/H0 anchor; archives excluded from routine agent context loading.

## Not integrated (avoid blind merge / duplicates)
- UI batch UI improvement commits already patch-equivalent in main (per E2 report). Not re-merged.
- Generated graph/landing-preview assets — excluded.
- Private QA evidence — excluded.

## Next after commit
- Update PROJECT_STATUS.md H0 status to "reconciled, uncommitted".
- Run targeted offline regression checks.
- H1 account verification remains pending and does not block H0.
