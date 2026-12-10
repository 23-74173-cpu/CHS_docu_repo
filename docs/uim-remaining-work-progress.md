# UIM remaining-work consolidated progress

## January 2027 usability continuation — 10 December 2026

- **RN-10 implemented:** the document upload dialog now explains the next workflow
  stages and makes clear that upload alone neither approves the document nor grants
  access. This helps new members understand what to expect while preserving the
  Project Head → assigned Committee Member → Facilitating Officer workflow.
- **File changed:** `resources/views/documents/_upload-modal.blade.php`.
- **Verification:** H4 source guard 5/5; synthetic offline upload-selection fixture
  passed with zero network requests; vendor-only Blade compile/`TOKEN_PARSE` passed;
  targeted `git diff --check` passed. Authenticated rendering and workflow behavior
  remain NOT VERIFIED. No database, app-booting browser, or live operation was run.

### H4 C1 — Character counters in member request dialogs

- **H4 C1 implemented:** member document-request creation dialogs now show character
  counts for every length-limited text field. This helps members stay within limits
  while writing a request; the existing native limits and server validation remain
  authoritative.
- **Files changed:** `resources/views/member/requests.blade.php` and
  `resources/views/member/my-requests.blade.php`.
- **Verification:** offline convenience fixture passed across 320/390/768/1440px,
  including counter/reset, reduced motion, accessibility scan and lifecycle checks,
  with zero network requests. Request-workspace source fixture passed at six widths
  (320–1280px). Source integration check confirmed all six capped request fields opt
  into counters. Vendor-only Blade parse passed for both views; targeted
  `git diff --check` passed. Authenticated rendering remains NOT VERIFIED; no database,
  app-booting browser, or live operation was run.

### H4 C2 — Committee Request discussion comment counters

- **H4 C2 implemented:** the 5,000-character discussion comment field now shows a
  character count in both member and admin Committee Request views. This helps people
  see remaining space while writing a comment; native length limits and server-side
  validation remain unchanged.
- **Files changed:** `resources/views/member/committee-requests/show.blade.php` and
  `resources/views/admin/committee-requests/show.blade.php`.
- **Helper initialization:** both views render the field directly in the page. The
  shared `ui.js` detects `[data-character-count]`, loads `convenience.js` once, and
  initializes the shared helper; no view-specific initialization was added.
- **Verification:** the existing convenience browser fixture passed typing/counter,
  reset, lifecycle, reduced-motion and axe checks at 320/390/768/1440px, with zero
  network requests. Committee Request source guard passed 17/17. A focused source
  assertion confirmed both fields retain `maxlength="5000"`, opt into the counter,
  and match the shared loader. Vendor-only Blade parse passed for both views and
  targeted `git diff --check` passed. Authenticated rendering remains NOT VERIFIED;
  no database, app-booting browser, or live operation was run.

### H4 C3 — counters on document-request action fields

- **H4 C3 implemented:** capped title, response-note, clarification and recovery-reason
  fields in the shared document-request action partial now show character counts.
  This helps request participants understand the available writing space; native
  limits and server-side validation are unchanged.
- **File changed:** `resources/views/requests/_workspace-actions.blade.php`.
- **Helper initialization:** the existing shared `ui.js` loader detects the field
  opt-ins and initializes `convenience.js`; no page-specific boot logic was added.
- **Verification:** the offline convenience browser fixture passed typing/counter,
  reset, reduced-motion, axe and lifecycle checks at 320/390/768/1440px, with zero
  network requests. A focused source assertion confirmed all six capped fields retain
  their existing limits and opt into the helper. Vendor-only Blade parse and targeted
  `git diff --check` passed. The first assertion draft mishandled `>` inside Blade's
  `$req->id`; the corrected line-based check passed. Authenticated rendering remains
  NOT VERIFIED; no database, app-booting browser, or live operation was run.

### H4 loading feedback — direct Committee Request comments and clarifications

- **Confirmed gap:** direct comment/clarification forms already received the shared
  loading spinner, `aria-busy`, and duplicate-submit guard, but their button wording
  stayed unchanged while pending. This gave users no action-specific text feedback.
- **Implemented:** selected comment and clarification submit buttons now switch to
  “Posting comment…” or “Sending clarification…” while submitting. The shared handler
  restores the original label only when the form owner emits its existing
  `uim:submit-safe-to-retry` event. Confirmation-owned actions and form submission
  semantics are unchanged.
- **Files changed:** `public/js/ui.js`,
  `resources/views/committee-requests/_actions.blade.php`,
  `resources/views/member/committee-requests/show.blade.php`,
  `resources/views/admin/committee-requests/show.blade.php`, and
  `tests/browser/b1-submit-runtime.mjs`.
- **Verification:** offline B1 submit fixture passed, including pending label,
  duplicate blocking, submitter value/CSRF preservation, native validation and label
  restoration on owner-declared safe retry (zero network requests). Focused source
  contract passed; `node --check public/js/ui.js`, vendor-only Blade parsing for the
  three modified views, and targeted `git diff --check` passed.
- **Limitations:** authenticated rendering, actual server-response timing and live
  comment/clarification behavior remain NOT VERIFIED. No database, app-booting browser,
  or live operation was run.

### H4 D4 — Council Shared folder grant expiry clarity

- **Confirmed gap:** authorized administrators could see a folder grant's raw expiry
  date, but the listing omitted the time zone and whether the grant was expired or how
  soon it would expire. This made date interpretation less clear for people managing
  Council Shared access.
- **Implemented:** the admin-only Council Shared grant list now reuses the existing
  `x-ui.expiry` component. It presents the stored expiry in PHT with relative
  expired/expiry wording, and identifies grants with no expiry date. Grant scopes,
  access rules, and stored values are unchanged.
- **File changed:** `resources/views/documents/_folder-browser.blade.php`.
- **Verification:** existing pure expiry-component test passed, including PHT
  formatting, relative expired/expiry wording, no-expiry handling, and preservation
  of the source timezone. Vendor-only Blade compile/`TOKEN_PARSE` and targeted
  `git diff --check` passed. Authenticated rendering and live grant behavior remain
  NOT VERIFIED; no database or app-booting browser was used.

### H4 — Safe folder access-denial guidance

- **Confirmed gap:** folder browsing intentionally returns a concealed 404 when the
  folder is missing or the current user cannot view it. The shared 404 copy said only
  that the page or file may have moved or been deleted, which did not explain the
  access-restricted case or give users a reasonable next step.
- **Implemented:** the generic 404 explanation now says the item may be unavailable
  to the current account and advises users who believe they should have access to
  contact an administrator. It does not confirm that a private folder exists, reveal
  its name, or identify a failed permission. The existing role-aware portal link and
  404 status are unchanged.
- **File changed:** `bootstrap/app.php`.
- **Verification:** B2 error-status source guard passed; `php -l bootstrap/app.php`
  and targeted `git diff --check` passed. Authenticated rendering and live folder
  access behavior remain NOT VERIFIED; no database or app-booting browser was used.

## E2 closure and Hostinger transition preparation — 20 November 2026

See [one consolidated report](E2_HOSTINGER_TRANSITION_REPORT.md) for the exact proposed
owner recovery sequence and H1 checklist. Recovery fingerprint re-measures unchanged
at `34bc5ecf45be87db57d7fc6bc6cd06f656af9c0c82a528376386e43f8ed5fb42`;
focused offline checks passed (17 Python, 15 PHP/117 assertions, 19 source guards).
No live status/recovery/acceptance, account access, source integration or commit ran.
Case 01 closure and explicit E2 retirement must be accepted before H0 integration;
the two dirty worktrees were only inventoried. Recommended integration anchor is
`docu_repo_main` commit `b80c5df64e55a0295b709b87a9d15a2ce4131243`, not yet a release
baseline. All Hostinger account capabilities remain pending evidence. E4/A-8 disposal,
H2–H7 implementation and production remain unapproved; NO-GO is unchanged.

## Hostinger production replan — 20 November 2026 (documentation only)

Hostinger Premium is the final production target. Remaining work is consolidated in
[H0–H7 implementation plan](HOSTINGER_IMPLEMENTATION_PLAN.md), based on the
[compatibility audit](hostinger-premium-compatibility-audit.md). PHP 8.5/MariaDB,
private local files (provider permission pending), file cache, DB sessions/queues,
bounded cron workers and off-host backups replace Oracle/VPS/Appwrite production work.
MariaDB migration/driver compatibility and bounded folder ZIP generation need changes.
Application safeguards and workflows stay; audit logging may have application-only
tamper resistance. No new implementation, tests or live operations occurred.

Worktrees differ: the latest E2 report/source are in `/home/joed/docu_repo_main`.
Its last documented Case 01 remains created/active, ledger/journal generation 1;
fresh source acceptance and separately authorized failed-revoked recovery are pending.
No retry, state-init, E3, disposal or live execution is authorized by this replan.
Do not copy pending source or historical PASS claims between worktrees implicitly.

Phase 8.10/target QA and Phase 9/recovery/client acceptance remain pending. Preserve
earlier evidence below; the plan explicitly reconciles the five-file QA-CHECK-001
report against the later three-disposition/241-pass entry, missing manual case IDs,
stale pre-arming checks, BFCache/manual accessibility and contract-free event gaps.
`deployment_append_only` and 30 event-completeness cases remain **NOT VERIFIED**.


### Phase 8.10 — post-A-7 consolidation, 18 November 2026

- **A-7 preserved** — `UIM-QA-A7-20261118-01` PASS remains the accepted state; no stage was
  rerun. Evidence and the accepted source-v5 `8ae88a…cbb4` are unchanged.
- **`max_id` finding** — the incorrect `max_id=8` guard was in the ephemeral
  `/tmp/opencode/a7-live.sh`, not in executable repository code. The repository witness and
  recomputation code already use `max_id == last id` and `count == row count`. An offline
  regression test now covers the A-7 non-contiguous shape (`[1,3,5,7,8,9,10,14]`; count 8,
  max 14) and refuses a forged `max_id = count`; `Qa3316AuditWitnessTest` passes 9/9 with 124
  assertions.
- **Dependency answer** — Batch D does **not** need the Batch A `test_uim_qa3316_audit`
  schema or ledger before A-8. It reuses only the isolated 3316 container and creates its own
  `test_uim_qa3316_batchd_cNN` schemas and accounts. A-8 and Batch D are independent; A-8 can
  be folded into the Batch D cleanup/disposal window instead of taking a separate live
  approval.
- **E0 offline preparation complete** — the 51-case manifest, per-case isolation, grant
  lifecycle, retry rules, runner/witness split and arming patch were reviewed offline. The
  arming patch applies cleanly but remains unapplied; `ARMED = false`. The manifest is
  [`phase8-10-batch-d-case-manifest.tsv`](phase8-10-batch-d-case-manifest.tsv). The Q-9
  instance-lock patch is applied and its 17 targeted lock tests pass. Final pre-arming source
  fingerprint is
  `dc630e44a46082f5b43d232389c21509c0d80b63c98e1d3deeddc87087caf2b6`; it supersedes
  `084d81aa…254c` after the 19 November custody/preservation apply-mode dispatcher
  correction, which itself superseded `6e8e702a…069d` after the independent-review
  correction of the case 12/42 event contracts. It is not a retroactive replacement for
  A-6/A-7 source-v5.
- **E0 preparation artifacts** — R-E0-1: 52-path baseline manifest and owner acceptance
  checklist. R-E0-2: `pdoQuery(PDO)` witness adapter plus private
  [witness-window](phase8-10-batch-d-witness-window.md) procedure; `connect()` still refuses.
  R-E0-4: owner-only `preserve-batch-d-witness.sh` with `SHA256SUMS`/`manifest.json`, not
  applied. Q-15: event contracts for the 21 positive-event cases; the other 30 are
  **NOT VERIFIED** for completeness.
- **E0 final independent review** — PASS on 19 November after correcting the prepared case 12
  and case 42 event contracts (missing committed `effect.completed`; case 42 also undercounted
  three pre-proof controller validation denials). Case 43 was verified unchanged because its
  first invalid request is rejected before `protect`. The 55 targeted Batch D/lock Node tests
  pass, including exact case 12/42/43 contract assertions.
- **E0 owner gates** — Q-6/Q-9/Q-10/Q-12/Q-14/Q-15 are owner accepted (18 November). The
  separate owner UID/custody directories are not created: this host has no non-interactive
  root and only the runner UID. The exact root action is
  `sudo /bin/bash -p scripts/qa/prepare-batch-d-custody.sh --apply`; preservation is
  `sudo /bin/bash -p scripts/qa/preserve-batch-d-witness.sh --source-dir <runtime> --apply`.
  Witness collection remains disabled; clean cases cannot close until a separate credential
  and window are approved. The consolidated package and E1–E3 plan are in
  [`phase8-10-e0-readiness.md`](phase8-10-e0-readiness.md).
- **Next batch** — after E0 sign-off, request **E1 + E2 + E3** as one consolidated live
  authorization with bounded case blocks; keep **E4** as a separate destructive disposal
  approval. A-8 is deferred to E4. No live database, Docker, arming, A-8, push or deployment
  occurred. `deployment_append_only` remains **NOT VERIFIED**.

### Phase 8.10 — A-6 and A-7 PASS, 18 November 2026

- **A-6 `-02` PASS** — `UIM-QA-A6-20261118-02` on source-v5
  `8ae88a6b17e967f958801b139797fef31f91350cc35c1a67030fb32a6cb5cbb4` at `75e3926`:
  53 migrations, 15 CHECK constraints, 8 ledger rows, 20 fixture users; 22 tests / 115
  assertions, 0 failures/errors/skips. Evidence:
  `/home/joed/uim-qa-evidence/UIM-QA-A6-20261118-02`.
- **A-7 `-01` PASS** — `UIM-QA-A7-20261118-01` under the owner authorization, bound to the
  same source-v5, pre-run baseline `85e571ea…1090d4`, migration `bb7c42…68c2e`, and the A-4
  handoffs. Stage-2 reduced the runner to `USAGE` plus `SELECT, INSERT, UPDATE, DELETE`;
  the witness remains `USAGE` plus `SELECT, SHOW VIEW`. The post-run digest
  `7ac151393699153bd53fa2fa7a51bee6cd83d9c868e94952368d4d4fa8370e3e` was independently
  recomputed and approved; `verify-existing` passed 22 tests / 115 assertions with 0
  failures/errors/skips and `CREATE/ALTER/DROP` false. `witness-post-verify` shows 16 ledger
  rows (max 28) with the earlier 8 rows (max 14) unchanged and growth only. Evidence:
  `/home/joed/uim-qa-evidence/UIM-QA-A7-20261118-01`; `SHA256SUMS` verified.
- **First attempt interruption** — the first A-7 attempt applied stage-2, read root
  `SHOW GRANTS`, and collected the post-run witness; its offline recompute exited 0 and
  produced the approved digest. The script's acceptance guard then incorrectly required
  `ledger.max_id=8`; the witness has 8 rows with IDs 1,3,5,7,8,9,10,14, so the guard exited
  1. The failure record is preserved as `a7-failure.txt`. The continuation independently
  recomputed and approved the digest, then ran `verify-existing` and `witness-post-verify`
  under the same window; stage-2 and the post-run witness were not retried
  (`a7-continuation.txt`).
- **Boundary** — documentation commit `c2950e8` is excluded from the measured source
  manifest; the fingerprint remained `8ae88a…cbb4`. No reset, disposal, A-6 rerun, Batch D
  arming, production database change, push or deployment occurred. `deployment_append_only`
  remains **NOT VERIFIED**.

### Phase 8.10 — A-8 recovery complete; A-6 fourth attempt refused at utf8mb4 CHECK introducer, 17 November 2026

- **A-8 recovery** — under the owner's bounded recovery authorization,
  `UIM-QA-A8-20261117-01` verified the exact container
  `812961ac3191b18beda66f991d1f1089275daf7cb32d800927d97c6514595981`, volume
  `uim-mysql-qa-3316-20261111-data`, network `uim-mysql-qa-3316-20261111-net`, image
  `mysql:8.0.45@sha256:4af1f8815716546f5b12410f7621f37f93db8dd11a184706ef59111930b8c2ff`
  and server UUID `ce0ac410-ddaf-11f1-b0a3-d6b545af897c`, then logically dropped only
  `test_uim_qa3316_audit` and its two audit accounts. The container, volume, network,
  image and browser/phpunit schemas/accounts were preserved. No broad prune occurred.
- **A-3/A-4/A-5** — A-3 `-03`/`-04` partial failures were disposed and recorded;
  `UIM-QA-A3-20261117-05` completed (1,354-byte receipt, all contracts PASS).
  `UIM-QA-A4-20261117-01` revalidated the existing handoffs (runner `4de6…`, witness
  `03ead…`). `UIM-QA-A5-20261117-04` produced a fresh 52-migration/no-ledger baseline
  and witness; the fresh recomputation
  `85e571ea4210ec5784f535a2c05170ed1e0a215601fea3092948e0d8e61090d4` was approved.
- **A-6 `-04` refused** — `UIM-QA-A6-20261117-04` used accepted source-v3
  `a99a6b315081c4708297a70f2025706bcb8c356392542a155f97cee4c193dde5` and one
  `apply-and-test` run. The fresh baseline passed and the sole ledger migration committed
  (53 migrations, 37 tables, ledger 0 rows), then the runner exited `2` at
  `assertChecks()`: MySQL 8.0.45 renders the approved literals as `_utf8mb4\'…\'`, while
  the accepted tokenizer accepted only `_latin1\'…\'`. No `testing.json`, `result.json` or
  `junit.xml` exists; 0 tests ran. Evidence:
  `/home/joed/uim-qa-evidence/UIM-QA-A6-20261117-04` (`a6-failure.json`,
  `a6-ledger-schema.txt`, `a6-post-run-invariants.txt`, `SHA256SUMS`).
- **Corrected source-v4 candidate** — `normalizeCheck()` now accepts only the explicitly
  observed `_latin1` and `_utf8mb4` introducers. Escaped literals require exactly one
  backslash; doubled/bare/mixed/unbalanced quoting and unsupported introducers fail closed;
  literal/grouping/operator checks remain strict. All 15 captured `CHECK_CLAUSE` rows were
  replayed from `a6-ledger-schema.txt` through `assertChecks()`: 15/15 pass under `_utf8mb4`
  and the `_latin1` representation. The post-`assertChecks()` path was reviewed through
  PHPUnit dispatch, JUnit/evidence summarization and post-run invariants; JUnit summarization
  now counts `testcase` nodes and verifies published totals. `security-audit-qa-source`
  passes 111/111; `php -l` and Pint pass. Candidate digest
  `714acf4c17c4a18ce8934ffcf4a47c32fbb3185379b8175aba8784ecb798a6a2` at commit `4adbdce`
  — **PENDING OWNER ACCEPTANCE; NOT EXECUTED**. It supersedes the unaccepted
  `257819df…`/`9defa54` candidate.
- **No A-7/Batch D** — A-7 is not authorized because A-6 has not passed. The `-04` ledger
  remains; a future A-6 requires a fresh A-8, fresh A-3/A-4/A-5, a new approval id/window
  and accepted corrected source-v4. No Batch D arming, push or deployment occurred.
  `deployment_append_only` remains **NOT VERIFIED**.

### Phase 8.10 — A-6 third approval blocked by the existing ledger, 17 November 2026

- **Source accepted** — the owner accepted source-v3
  `a99a6b315081c4708297a70f2025706bcb8c356392542a155f97cee4c193dde5` and issued
  `UIM-QA-A6-20261117-03`. The fingerprint was independently recomputed from the clean
  checkout at commit `6e96a3f` and matched. `UIM-QA-A6-20261117-01` and `-02` evidence
  checksums still verify; the A-5 witness recomputes to
  `85e571ea4210ec5784f535a2c05170ed1e0a215601fea3092948e0d8e61090d4`.
- **No A-6 run** — `SecurityAuditQa::baseline()` requires `security_audit_events` to be
  **absent** for `apply-and-test`. The `-02` attempt committed the sole ledger migration, so a
  fresh `apply-and-test` would refuse at the baseline assertion before any test. The runner
  has no resume mode and re-running the migration is not supported.
- **No destructive recovery** — the isolated container remains exited
  (`812961ac…5981`), its volume `uim-mysql-qa-3316-20261111-data` is preserved, and no
  database reset, ledger drop, migration replay, test execution, A-7 execution, Batch D
  arming, push or deployment occurred. `deployment_append_only` remains **NOT VERIFIED**.
- **Evidence** — `/home/joed/uim-qa-evidence/UIM-QA-A6-20261117-03`
  (`a6-preparation-blocker.json`, `SHA256SUMS`). Recovery requires either the separately
  approved A-7 `verify-existing` path after a separately approved post-run fingerprint, or
  the separately approved A-8 controlled disposal/reset and re-provisioning. Neither was
  authorized by that record; the owner-authorized recovery is the newer top entry.

### Phase 8.10 — A-6 second attempt refused at CHECK validation; parser correction, 17 November 2026

- **A-6 `UIM-QA-A6-20261117-02` executed once and refused** (exit 2). Evidence is preserved at
  `/home/joed/uim-qa-evidence/UIM-QA-A6-20261117-02`; `baseline.json` exists and its
  fingerprint matches the approved `85e571ea4210ec5784f535a2c05170ed1e0a215601fea3092948e0d8e61090d4`.
  `a6-result.json` is empty, `a6-runner.stderr` contains only
  `Isolated QA bootstrap refused; no retry or cleanup attempted.`, and no `testing.json`,
  `result.json`, `tests.out`, `tests.err` or `junit.xml` exists. The runtime is
  `/tmp/opencode/security-audit-qa-zm23qcf_`.
- **Root cause — post-baseline CHECK validation, not the migration.** The baseline succeeded,
  the sole ledger migration committed, and `test_uim_qa3316_audit.security_audit_events`
  exists. `SecurityAuditQa::ledgerSchema()` then refused at `assertChecks()`: MySQL 8.0.45's
  `information_schema.CHECK_CONSTRAINTS.CHECK_CLAUSE` renders the approved clauses with
  redundant parentheses and `_latin1\\'…\\'` escaped literals, and rewrites
  `NOT (A AND B)` as `A <> … OR B <> …`. The old lexical comparator treated that harmless
  rendering as a token mismatch. A disposable MySQL 8.0.45 reproduction confirmed all 24
  columns, 9 indexes, 15 `ENFORCED` checks and zero foreign keys matched the migration; only
  `assertChecks()` failed.
- **Correction (source-v3, historical)** — at that time `normalizeCheck()` tokenized and
  parsed the limited expression grammar, discarded redundant parentheses, accepted only
  `_latin1` escaped literals (one or two backslashes), and normalized De Morgan/comparison
  negation. Unsupported introducers, unknown functions/subqueries, comments, escapes,
  changed literals, changed operators and meaningful regrouping still failed closed. This
  was superseded by the corrected source-v4 above.
- **Coverage (historical)** — the live fixture and `security-audit-qa-source` passed 101/101
  at that time, including a tampered-live-literal rejection;
  `SecurityAuditGeneratedDataTest` passed 1/1 (6 assertions); `php -l` and Pint passed. The
  earlier generated-cache correction remains in place.
- **Source** — new source-v3
  `a99a6b315081c4708297a70f2025706bcb8c356392542a155f97cee4c193dde5` was **accepted by the
  owner on 17 November 2026** (see the top entry). The A-6 `-02` approval is consumed; no
  retry, cleanup, A-7 execution or Batch D activation occurred. A fresh approval id/window is
  required; the `-03` preparation is blocked by the existing ledger.
- **Limits** — the ledger exists only because the isolated migration committed; PHPUnit did
  not run. `deployment_append_only` remains **NOT VERIFIED**. The target was not reset or
  cleaned up by this correction.

### Phase 8.10 — A-6 first attempt refused; generated-cache correction, 17 November 2026

- **A-6 `UIM-QA-A6-20261117-01` executed once and refused** (exit 2). Evidence is preserved at
  `/home/joed/uim-qa-evidence/UIM-QA-A6-20261117-01`; `a6-result.json` is empty,
  `a6-runner.stderr` contains the two refusal lines, and the runtime is
  `/tmp/opencode/security-audit-qa-6nglea5y`.
- **Root cause** — Laravel generated the runtime `packages.php` and `services.php` with mode
  `0700` under the runner's `0077` umask. `SecurityAuditRuntime::assertGeneratedData()`
  requires owner-only `0600`. `SecurityAuditQa::application()` reached
  `verifyIncluded()` after `Kernel::bootstrap()` and refused; the shutdown guard repeated
  the check and printed the second line.
- **Database state** — no `baseline.json`, `testing.json`, `result.json` or `junit.xml` was
  written. The ledger migration and PHPUnit dispatch occur only after the baseline write, so
  the ledger migration was not applied and no test executed. The A-5 baseline was not written
  by this attempt; direct live DB confirmation was not performed because it would require
  credential access. The A-5 pre-run witness remains the authoritative evidence.
- **Correction** — `SecurityAuditQa::normalizeGeneratedData()` chmods only the two known
  generated caches to `0600` and revalidates their literal-array content. `application()`
  calls it after bootstrap and before `verifyIncluded()`, with a best-effort call on bootstrap
  failure so the shutdown check does not mask the original error.
- **Coverage** — `SecurityAuditGeneratedDataTest` 1/1 (6 assertions) reproduces Laravel's
  `Filesystem::replace()` mode under `umask(0077)`, proves the unnormalized guard refuses,
  then proves normalization yields `0600`; `security-audit-qa-source` 100/100 includes the
  order guard. A one-off offline `application()` boot (synthetic runtime and schema lock,
  dummy DB password, no connection) generated the caches as `0700`, normalized them to
  `0600`, and returned `environment=testing`. No database, Docker, credential or runner
  execution occurred.
- **Source** — source-v3
  `4492606ef9e7d17746be958757c56c1a1cc50100647c4b21bd4c47cc83881c15` was owner-accepted
  for A-6 `UIM-QA-A6-20261117-02`; that attempt then refused at CHECK validation. The current
  correction is `a99a6b315081c4708297a70f2025706bcb8c356392542a155f97cee4c193dde5` (see the
  top entry). The old A-6 approvals are consumed; no retry is implied.
- **Credential policy (owner-authorized, narrow)** — invoking an already-approved isolated
  QA runner that opens and consumes its own private handoff internally is permitted; direct
  reading, copying, printing, hashing, grepping, logging or exposing the handoff or its values
  remains prohibited. Database identity checks, instance locks, source integrity and
  destructive-operation gates are unchanged.

### Phase 8.10 — A-5 COMPLETE, A-6 authorized, 17 November 2026

- **A-5 COMPLETE** under `UIM-QA-A5-20261117-03`, one baseline + pre-run witness. Evidence:
  `/home/joed/uim-qa-evidence/UIM-QA-A5-20261117-03` (`a5-baseline-receipt.json`,
  `a5-witness-pre-run.json`). Receipt: `baseline-loaded`, source
  `e614510c48765a4bfa7ec7d900b64ccd616ae1688126505951c3e2972b1800b3`, 52 migrations, no
  ledger, 0 users, 4 council contacts, 4 folders. Witness: `pre-run`,
  `for_mode=apply-and-test`, schema `test_uim_qa3316_audit`, witness account
  `uim_qa3316_audit_ro@%`.
- **Fingerprint verified** — the offline recomputation
  (`python3 -I scripts/qa/qa3316-witness-recompute.py a5-witness-pre-run.json`) returned
  `85e571ea4210ec5784f535a2c05170ed1e0a215601fea3092948e0d8e61090d4`, byte-for-byte equal to
  the witness field and the owner's independent value. The witness itself remains labelled
  `NOT APPROVED`; approval is the owner's separate act.
- **Owner approval** — `85e571ea4210ec5784f535a2c05170ed1e0a215601fea3092948e0d8e61090d4` is
  approved as `UIM_QA_APPROVED_BASELINE_SHA256` for the A-6 `apply-and-test` mode.
- **A-6 authorized** — one bounded `apply-and-test` invocation under
  `UIM-QA-A6-20261117-01` (≤60-minute owner window, existing runtime safeguards). The runner
  consumes the private A-4 handoff internally; the agent may invoke it under that approval,
  while direct credential access remains prohibited. Expected: the sole ledger migration plus
  exactly 22 tests, 0 failures/errors/skips; `deployment_append_only: NOT VERIFIED`. The first
  attempt refused before baseline; the `-02` retry passed baseline and migrated the ledger but
  refused at CHECK validation. The `-03` preparation is blocked by that ledger; see the top
  entry. No retry and no schema reset.
- **A-7 prerequisites** — after A-6 PASS: stage-2 REVOKE of
  `CREATE, ALTER, DROP, INDEX, REFERENCES, CREATE TEMPORARY TABLES` from
  `uim_qa3316_audit@%`; root `SHOW GRANTS`; `witness-post-run`; offline recompute; a separate
  owner approval of the post-run fingerprint; then `verify-existing` with
  `UIM_QA_ALLOW_MIGRATIONS=0`, `witness-post-verify`, and the `--previous` prefix proof.
  A-7 is not authorized by the A-6 approval.

### Phase 8.10 — A-5 runtime correction, 17 November 2026

- **A-5 first attempt refused inside PHP** — `UIM-QA-A5-20261117-01` was accepted by the
  launcher (both `launch.json` files exist), so the owner handoff digest was not the failure.
  The baseline booted a full Application and passed it to `IsolatedQaContactProvider`, which
  requires the exact bare `Illuminate\Container\Container`; the booted testing config also kept
  `committees.allow_demo=true` (the provider requires false, and the folders migration would
  create 11 roots instead of 4). Evidence is retained; the approval id and evidence directory
  are consumed.
- **Correction** — `Qa3316A5Baseline::isolatedContainer()` now follows the existing
  `LocalQaDatabase` bare-container pattern: explicit `env=testing`, the exact 3316 connection
  profile, an array cache, facade application, Eloquent resolver, and `committees.allow_demo`
  forced false. No Application or console boot. A-7 witness paths are PDO-only and unchanged.
- **Regression evidence** — PHPUnit `Qa3316A5BaselineTest` 16/16 (167 assertions) including a
  real container/provider scope test, `FreshQaBaselineSourceTest` 33/33 (356); node
  `a5-baseline-source` 8/8, `qa-instance-lock` 11/11, `batch-d-preparation-source` 5/5.
- **Source-v3** — corrected value
  `e614510c48765a4bfa7ec7d900b64ccd616ae1688126505951c3e2972b1800b3` (11,063 paths) supersedes
  `7814ad…bdd8`; the owner accepted it and the successful `UIM-QA-A5-20261117-03` run records
  that exact source.
- **Recovery** — the fresh A-5 run succeeded with 52 migrations, no ledger, 0 users, 4 council
  contacts and 4 folders, so no schema recovery remains. The failed `UIM-QA-A5-20261117-01`
  evidence is retained and that approval id remains consumed. No live operation was run by the
  agent.

### Phase 8.10 — A-4 COMPLETE, F-1 corrected, A-5 armed, 17 November 2026

- **A-4 COMPLETE** — the owner prepared the two private handoffs manually: the 14-field runner
  `credentials.env` and the 2-field witness `witness.env`, `0600` in `0700` directories outside
  the checkout, from the A-3 runner secret and the unchanged witness secret. Both SHA-256
  digests are recorded privately by the owner and are not reproduced here; no secret value
  entered the repo, chat or evidence. See the
  [A-4 procedure §8](phase8-10-a4-handoff-procedure.md).
- **F-1 corrected** — the Q-8 instance-lock verification now runs after the integrity gate and
  before the handoff is selected or read, using `inherited['UIM_QA_EXPECTED_PORT']`; the
  `DB_PORT` equality check is preserved. The new scratch-copy regression test fails on the
  original patch and passes on the corrected one. PHPUnit 15/15; node 124/124; both patches
  apply together. The activation also fixed the stale `fields['DB_PORT']` guard in
  `qa-instance-lock-coverage` and updated the armed-state guards. R-1…R-3 unchanged. See
  [review package §8.3](phase8-10-a5-review-package.md). Agent review PASS (§8.4); the
  owner waived the independent gate and activation is recorded in §8.5.
- **Source-v3 accepted** — activation commit `a2ec2d7`; source-v3
  `7814ad0130bb9a63d0dc0c4d0663218233013b8a142eb69be60f604ba3cebdd8` (11,063 paths) was
  accepted by the owner on 17 November 2026 for A-5…A-7. The QA target is up
  (`uim-mysql-qa-3316-20261111`, `127.0.0.1:3316`). A-5 is blocked at the owner-only
  `UIM_QA_APPROVED_HANDOFF_SHA256` (A-4 runner handoff digest), which is not in the agent
  environment and must not be read from the handoff; the owner runs the prepared single
  window. No baseline/witness evidence exists yet; A-6/A-7 and Batch D remain unarmed.

### Phase 8.10 — A-3 COMPLETE (live), 17 November 2026

- **A-3 COMPLETE** under `UIM-QA-A3-20261117-02`, one run, no retry. Window
  `2026-11-17T01:53:03Z`–`02:53:03Z`; statements ran `01:53:40Z`–`01:53:45Z`. The earlier
  `-01` attempt refused before any write and its evidence is preserved.
- Target: `uim-mysql-qa-3316-20261111` (`812961ac…5981`), `mysql:8.0.45@sha256:4af1f881…c2ff`,
  sole `127.0.0.1:3316`; server uuid `ce0ac410…897c`, `8.0.45`, `partial_revokes = 0`.
- Created `test_uim_qa3316_audit` (empty) and both `@%` accounts with the reviewed grants:
  runner `USAGE` + the ten stage-1 privileges, witness `USAGE` + `SELECT, SHOW VIEW`.
- Route (Q-1) verified for both: `USER()` `…@172.19.0.1`, `CURRENT_USER()` `…@%`.
- Evidence `/home/joed/uim-qa-evidence/UIM-QA-A3-20261117-02`: receipt bytes
  `c44f3a76…da6d`, `SHA256SUMS` `51c5f775…4ff7` (24 payloads). Offline re-check
  (`verify-a3-evidence.sh`, `/home/joed/uim-qa-tooling/UIM-QA-A3-20261117-02/`) passes
  `SHA256SUMS`, `assertFreshPreflight`/`assertPostState`/`assertReceipt` and the secret scan.
- A-4 is the owner's file step only ([procedure](phase8-10-a4-handoff-procedure.md)); agents do
  not create or read the real handoffs. Synthetic shape rehearsal PASS.
- Independent A-5/A-7 review scope now includes the Q-8 instance-lock patch
  ([package §8](phase8-10-a5-review-package.md)). A-5/A-6/A-7 and Batch D remain unarmed; no
  activation patch, credential, commit beyond docs or push was involved.

### Phase 8.10 — Batch A source completion, 17 November 2026 (later)

- Same-agent (not independent) review of A-5 fixed R-1 (the witness could never bind to the
  baseline run), R-2 (no directory fsync) and R-3 (credential read before the expiry check):
  `a3ba951`. A-7 `witness-post-run` and `witness-post-verify` were added unarmed (`a3ba951`,
  `72bcc36`). Q-8: the patch is compatible but unapplied; the A-6 runner checks no instance
  window until it is applied.
- One [Batch A execution plan](phase8-10-batch-a-execution-plan.md) covers A-3 … A-8.
- Source-v3 `b34074831f32e13bcab4483c0adcc90f70fd8ba20aed91c6d859ff0a73b11d19` (11,063 paths),
  **PENDING OWNER ACCEPTANCE**. No live action.

### Phase 8.10 — blocker resolution (source only), 17 November 2026

- Owner planning directions recorded (Q-1 `'%'`, Q-5/Q-7 source-only A-5, Q-8 prepare the lock
  patch, Q-11/Q-13 private durable evidence, ≥ 90 days or until sign-off). No live approval.
- Fingerprint reproducibility: the inactive Phase 8.9 collector and its tests were inside the
  source-v3 roots but untracked; now tracked byte-for-byte (`927b852`). Every non-vendor manifest
  path is tracked; `vendor/` and the two generated `bootstrap/cache` files derive from `composer.lock`.
- A-5: unarmed baseline runner + pre-run witness integration (`1c35e14`); see the
  [A-5 review package](phase8-10-a5-review-package.md). It fixed a latent session time-zone refusal.
  The [A-3 readiness](phase8-10-a3-execution-readiness.md) §7 is the single A-3 live checklist.
- Source-v3 `a0e5d1cf4515944b463d5d18bbc8b5dabd0676a700ea0d6a5a0bd98b216474b0` (11,063 paths) —
  **PENDING OWNER ACCEPTANCE**. Accepted `0001be4b…22e02` unchanged as the record.
- No database, Docker, credential, lock, provisioning, Batch D or push action.

### Phase 8.10 — offline completion pass, 16 November 2026

- Two confirmed manual-UAT accessibility defects fixed in source (offline only):
  `x-actor-password` now sets `aria-invalid` and links its error by id through
  `aria-describedby` (SR-4/K-7), and the shared portal shell starts with a
  "Skip to main content" link to a focusable `#main` (K-2, WCAG 2.4.1). Guards:
  `protected-actions-source.test.mjs`, `v26-source-contracts.test.mjs` (both fail
  without the change). Human checks SR-4, K-2 and K-7 remain **NOT VERIFIED**.
- Source-v3 after this change: `b83db69cb41a14ce65d41ae2812cec8ad0cf2febdc41a2d852ffad65f9dc357a`
  (11,059 paths) — **PENDING OWNER ACCEPTANCE**; supersedes the unaccepted
  `0cc24f95…3de73`. Accepted `0001be4b…22e02` is unchanged as the baseline record.
- No database, Docker, credential, runner, migration, lock or Batch D action.
  Consolidated status: `/home/joed/uim-phase8-10-completion-report.md`.

### Phase 8.10 — A-3 offline readiness consolidated, 16 November 2026

- Accepted state: Phase 8.9 COMPLETE, Phase 8.10 PENDING, A-1 PASS, A-2 COMPLETE
  (applied at `9969807`, helper port allowlist admits only `3316`; verified by source
  read, not re-executed here). Batch D remains unarmed (`Qa3316BatchDArming::ARMED =
  false`, Feature preboot refusal intact); the arming, evidence-vault and instance-lock
  patches remain unapplied and still pass `git apply --check`.
- The accepted A-3 host-coupling correction (`scripts/qa/qa3316-account-check.php`,
  SHA-256 `48677b9f…7d5ec`) is committed alone as `7c5b516`; the owner-accepted
  source-v3 `0001be4b…22e02` (11,057 paths) was re-measured before and after that
  commit and is byte-identical.
- New preparation: [A-3 execution readiness](phase8-10-a3-execution-readiness.md) and
  the pure `Qa3316A3Provision` contract module plus
  `tests/Unit/Qa3316A3ProvisionTest.php` (13 tests/101 assertions) covering the
  exclusive instance-lock identity, fresh-target/schema/account/session collision
  refusal, the source-adopted account host, the five exact stage-1 statements, two
  separate private handoff contracts, empty exact post-state and a durable
  hash-bound receipt with failure preservation and no cleanup.
- Offline verification: 67 focused PHPUnit tests/852 assertions and 162 Node
  source/offline checks PASS; no database, Docker, credential, runner, migration or
  seed action. Q-1 (host) and Q-3 (image retention) remain **PROPOSED, PENDING**;
  witness routing for the four planned QA identities is **NOT VERIFIED** (only the
  existing PHPUnit account's `172.19.0.1` source is measured).
- New source inventory 11,059 paths; source-v3
  `0cc24f95eb1e3dcd27db7fd488f7c5f977540deabea8217e17a3645b7593de73` is **PENDING
  OWNER ACCEPTANCE** (two added paths only; no content change to the accepted
  baseline). A-3 live provisioning is not authorized.

### Phase 8.10 — A-1 v5 PASS; A-2 proposed only, 14 November 2026 (PHT)

- Joed's `UIM-QA-A1-20261114-03` authorized one unchanged A-1 v5 execution
  (script revision 6): commit `9edae4cb2f632648c7da0ea615beb41d5871df2d`, script SHA-256
  `831d2bfbf2788dae490fa78a4995a00ce91b4516a60c909414908991a34cdaee`.
  Approval date 14 November; expiry `2026-11-15T12:00:00Z`; authorization now consumed.
- Actual execution `2026-11-13T17:16:24.998649Z` (14 November PHT): **PASS, exit 0,
  one attempt**, normal foreground completion and verified `checks-passed` receipt.
  Exact container/configuration matched; initially stopped, conditionally started after
  identity checks and reverified. Left running. No A-2 or Batch D operation occurred.
- V-1: `USER()=uim_qa_phpunit@172.19.0.1`, `CURRENT_USER()=uim_qa_phpunit@%`,
  `skip_name_resolve=1`; shared preflight passed and only its own schema was visible.
  V-2: three recorded unlocked/unexpired accounts. V-3: own-schema grants only.
  V-4: partial_revokes=0, skip_name_resolve=1, local_infile=0, event_scheduler=ON.
  V-5: zero QA sessions. V-6: four system plus three recorded QA schemas. Expected
  server UUID, MySQL 8.0.45, InnoDB and UTC offset zero all matched.
- Evidence `/home/joed/.local/share/uim-qa/a1-20261113T171625Z/`; log SHA-256
  `b5edbf3fdfde89c778479dc9e4038ecd6653da0997fe8db5bf08a1a1d051b176` verified against
  the receipt. Permanent `INCOMPLETE` marker retained by design; exit 0 plus verified
  receipt settle this run. The two earlier attempts remain **REFUSED**, with original
  digests, markers and receipt states preserved, not superseded as successful attempts.
- Q-1/Q-3 are **PROPOSED — awaiting owner approval**, not approved changes. See
  [owner decisions](phase8-10-owner-decisions.md). The proposed host pin requires
  dedicated-gateway stability and confirmation that intended QA clients remain reachable.
- [A-2 proposal](phase8-10-a2-port-authorization.md): existing helper port patch plus
  a test-state companion requiring explicit review; **NOT APPLIED / NOT AUTHORIZED**. No new
  live checks, broad test run or implementation in this documentation task.
  **Phase 8.10 PENDING; Batch A beyond completed A-1 and Batch D remain disabled.**

### Phase 8.10 — V-1 PHPUnit-role binding correction, 13 November 2026

- Approval `UIM-QA-A1-20261113-02` was consumed by the single `13:12:29Z` A-1 attempt:
  **REFUSED**, exit 2, finalized `refused` receipt. Root identity and V-2 … V-6 passed;
  V-1 failed on unset `DB_DATABASE` before shared preflight/PDO, not on authentication.
- Its log digest `4415aee4ef9d5d7fdab8be5f59e5313aae52b3f2d2d03f308c392d972f12ab8e`,
  receipt and permanent `INCOMPLETE` marker remain preserved at
  `/home/joed/.local/share/uim-qa/a1-20261113T131229Z/`; the older refusal also remains.
- Revision 6 maps the existing PHPUnit role fields inside V-1, rejects missing/empty
  values and pins the exact schema before connection. Shared preflight/evaluator,
  stage-2 guard and recorder are unchanged. Synthetic handoff/mocked connection tests
  cover the omission; no live A-1, Docker/MySQL or credential access during this correction.
- Offline checks: 8 V-1 + 14 host + 16 recorder tests, 27 Node contracts and 8 pure PHP
  tests / 113 assertions pass; targeted syntax/diff checks pass. No runtime acceptance.
- [Authorization §3.0](phase8-10-a1-preflight-authorization.md) and
  [owner review §3.0.2](phase8-10-a1-owner-review.md) record scope and evidence boundaries.
  New review and fresh exact-source approval required; neither prior approval is reusable.
  **Phase 8.10 PENDING; Batch A and Batch D disabled. No automatic retry.**

### Phase 8.10 — A1-05 recorder correction, 13 November 2026

- A-1 revision 4 replaces unchecked `tee` process substitution with a foreground embedded
  recorder: private exclusive storage, both streams, checked writes/syncs/readback/close,
  child status and a verified digest receipt before terminal success. Partial files and
  a permanent `INCOMPLETE` marker survive failures; a receipt alone never proves completion.
- V-1 now explicitly exits on handoff-source/preflight failure even in its caller's OR-list.
  Target/commit/script checks and credential ordering remain intact. Details:
  [`A-1 authorization §3.1`](phase8-10-a1-preflight-authorization.md) and
  [`owner review §3.0`](phase8-10-a1-owner-review.md).
- Focused offline evidence: 16 Python recorder tests, 12 A-1 Node source/fixture tests
  (27 with existing target/Batch A guards) and 8 pure PHP tests / 113 assertions pass;
  final independent A1-05 review pending. No Docker/MySQL, credentials or live A-1 access.
- **Phase 8.10 PENDING; A-1 NOT AUTHORIZED, NOT EXECUTED; Batch A / Batch D disabled.**
  Approval fields remain unsigned; all four activation patches remain unapplied. Prior
  A1-01 … A1-04 source-review passes remain distinct from live acceptance.

### Phase 8.10 — ready for owner decisions and the A-1 request, 13 November 2026

Log: W-ACC.1. Documents only; nothing connected or executed.

- Owner decisions Q-1 … Q-15: [`phase8-10-owner-decisions.md`](phase8-10-owner-decisions.md).
  All PENDING. Q-1 and Q-3 need A-1 observations; the rest can be decided now.
- A-1 read-only preflight and its authorization request:
  [`phase8-10-a1-preflight-authorization.md`](phase8-10-a1-preflight-authorization.md).
  NOT APPROVED, NOT EXECUTED. A-2 … A-8 and D-0 … D-4 are not requested.
- Batch A and Batch D remain **disabled**; Phase 8.10 **PENDING**; Phase 9 **NOT STARTED**.

### Phase 8.10 — bundle-v3 review findings V3-01 and V3-02, 12 November 2026

Log: W-SEC.7; package §15 (dispositions and §15.1 "what remains, by kind").

- V3-01: revocation needs the post-revoke runner probe plus the witness observation; the
  claim is scoped to the matched runner account. **NOT VERIFIED live.**
- V3-02: witness evidence separates collection consistency, baseline integrity and event
  completeness; completeness is NOT VERIFIED without an event contract (Q-15, none exists).
- `Qa3316BatchDWitnessTest` 11/11 (316); focused set 108/108 (1,619); node 37/37.
- Offline security preparation is complete. Remaining: independent review, owner decisions
  Q-1 … Q-15, live verification (A-1 … A-8, D-0 … D-4, V-1 … V-8) and manual accessibility.
- Batch A and Batch D remain **BLOCKED**; Phase 8.10 **PENDING**; Phase 9 **NOT STARTED**.

### Phase 8.10 — bundle-v2 review findings V2-01 … V2-03, 12 November 2026

Log: W-SEC.6; package §14; plan: retarget plan revision 3 §0; custody revision 2.

- V2-01 separate-owner head custody enforced by validator and wrapper
  (`Qa3316BatchDHeadCustodyTest` 13/13, 137; `Qa3316BatchDArmingTest` 14/14, 156). The owner
  account itself is **not created** (owner action, Q-10).
- V2-02 Batch D witness evidence and revocation observation, prepared and **disabled**
  (`Qa3316BatchDWitnessTest` 7/7, 131; `Qa3316BatchDLifecycleTest` 5/5, 54). New owner
  question Q-14 (observation grants).
- V2-03 Batch D responsibilities documented; contradictory text labelled superseded.
- Batch A and Batch D remain **BLOCKED**; independent review **NOT STARTED**; Phase 8.10
  **PENDING**; Phase 9 **NOT STARTED**.

### Phase 8.10 — SR-01 … SR-05 source-review corrections, 12 November 2026

Log: W-SEC.5; package §13; custody requirements C-1 … C-8.

- SR-01 ledger-mutation SQL boundary (`Qa3316BatchDStatementBoundaryTest` 8/8, 188).
- SR-02 lifecycle contracts and runner handoffs, prepared-unreachable
  (`Qa3316BatchDLifecycleTest` 5/5, 54; `Qa3316BatchDBaselineTest` 6/6, 44;
  `batch-d-runner-source.test.mjs` 9/9).
- SR-03 / SR-05 review bundle v2 (missing dependencies; corrected README name).
- SR-04 owner custody requirements, documented only: no host account was changed.
- Batch A and Batch D remain **BLOCKED**; independent review **NOT STARTED**; Phase 8.10
  **PENDING**.

### Phase 8.10 — R3-01 … R3-05 security preparation, 12 November 2026

Log: [`phase8-10-autonomous-execution.md`](phase8-10-autonomous-execution.md) (W-SEC.4);
package: [`phase8-10-independent-security-review-package.md`](phase8-10-independent-security-review-package.md)
(revision 4, §12); custody: [`phase8-10-batch-d-head-custody.md`](phase8-10-batch-d-head-custody.md).

- **Implemented + offline-tested (not reviewed, not live):**
  - R3-01 durable evidence vault and file-only `verify`/`preserve` CLI
    (`QaAuditEvidenceVaultTest` 16/16, 137 assertions;
    `audit-evidence-vault-source.test.mjs` 9/9);
  - R3-02 owner head-custody journal, required by `authorize()`
    (`Qa3316BatchDHeadCustodyTest` 10/10, 80 assertions;
    `Qa3316BatchDArmingTest` 14/14, 154 assertions);
  - R3-03 baseline contract and statement-boundary review
    (`Qa3316BatchDBaselineTest` 5/5, 39; `Qa3316BatchDStatementBoundaryTest` 7/7, 173);
  - R3-04 lock-coverage inventory (`qa-instance-lock-coverage.test.mjs` 6/6).
- **Prepared, unreachable:** `scripts/qa/test-batch-d.sh` and
  `scripts/qa/qa3316-batch-d-run.php` refuse at an unconditional `ARMED` probe before any
  argument, environment value, lock or file; `batch-d-runner-source.test.mjs` 8/8.
  The runner grant cannot create schemas, so the per-case baseline is the owner's separate
  D-3 receipt step.
- **Prepared, unapplied:** the Batch A evidence-vault patch (R3-01) and the extended
  instance-lock patch (R3-04 now covers `provision.sh` exclusively). The regenerated Batch D
  arming patch (D-1) still passes `git apply --check`; none is applied.
- **Disabled:** Batch D remains unarmed (`ARMED = false`); the witness collector still has no
  entry point; `connect()` still throws.
- **Not implemented:** live witness/rollback capture, durable Batch A evidence integration,
  separate-account/removable-medium head custody, baseline/launch receipt writers,
  encryption/retention policy. `Q-8`, `Q-10`, `Q-11`, `Q-12` and `Q-13` remain open.
- **Not established:** no runner, database, Docker resource, account, grant or baseline was
  exercised; `R-14` is narrowed but not closed; nothing is independently reviewed. Batch A and
  Batch D stay BLOCKED and Phase 8.10 stays **PENDING**.

### Phase 8.10 — Batch A/D author corrections for review findings F2-01 … F2-06, 12 November 2026

Log: [`phase8-10-autonomous-execution.md`](phase8-10-autonomous-execution.md) (W-SEC.2);
package: [`phase8-10-independent-security-review-package.md`](phase8-10-independent-security-review-package.md) (revision 3, §0A, §11);
procedure: [`phase8-10-account-host-verification.md`](phase8-10-account-host-verification.md).
- Applied locally, unarmed or inert, with offline tests only:
  - `e308617` (F2-01): an exact 3316 target pin in both Batch A guards;
  - `c2a83ec` (F2-02): a persistent Batch D ledger;
  - `8b31567` (F2-03): the instance-lock tool;
  - `d8ccf42` (F2-04): the witness collector and recompute tool;
  - `7cc1dd5` (F2-05): the Batch D arming path, `ARMED = false`;
  - `693aff1` (F2-06): the account checks;
  - `f450012`: the A-2 patch update.
- **Re-verified 12 November at `2751294`** (log W-SEC.3): every offline suite reproduced its
  recorded count and the three patches still pass `git apply --check`; no source change, no
  execution, and no patch applied.
- **Unapplied:**
  - the A-2 port patch;
  - the Batch D arming patch (D-1);
  - the instance-lock runner patch (Q-8).
- **New risk R-13:** a reboot cleared `/tmp/opencode`, so Batch A runtime evidence there does not
  survive a reboot.
- **Not independently reviewed.** Batch A and Batch D stay BLOCKED. Phase 8.10 stays **PENDING**.

### Phase 8.10 — Batch A/D author corrections for review findings F-01 … F-08, 12 November 2026

Log: [`phase8-10-autonomous-execution.md`](phase8-10-autonomous-execution.md) (W-SEC.1);
package: [`phase8-10-independent-security-review-package.md`](phase8-10-independent-security-review-package.md) (revision 2, §0).
- Applied locally and unarmed, with offline tests only:
  - `c8d9dc9`: reset and browser schema denial, digest-pinned image;
  - `7f7f412`: Batch A 3316 profile and loader;
  - `162e360`: Batch D 3316 profile.
- The Batch A port allowlist still refuses 3316; the patch is prepared, not applied.
- F-01, F-07 and F-08 remain open decisions or designs. **Not independently reviewed.** Batch A
  and Batch D stay BLOCKED. Phase 8.10 stays **PENDING**.

### Phase 8.10 — QA-8.10-13 resolved (owner verified); Batch A/D safety review packet, 12 November 2026

Log: [`phase8-10-autonomous-execution.md`](phase8-10-autonomous-execution.md) (W-O.1, W-PREP.2).
- **QA-8.10-13 RESOLVED.** The owner verified `artifacts/ui-ux-review/` is clean, and the
  agent confirmed read-only. The destructive legacy UI review script is not to be re-run.
- **Batch A/D:** an author pre-review and authorization packet:
  [`phase8-10-batch-a-d-safety-review-packet.md`](phase8-10-batch-a-d-safety-review-packet.md).
  The Batch D grant model was corrected to one visible schema per case. The independent review
  is **NOT STARTED**, and both batches stay **BLOCKED** without separate approval.
- Phase 8.10 stays **PENDING**.

### Phase 8.10 — fixture teardown measured; Batch A/D and manual accessibility prepared, 12 November 2026

Log: [`phase8-10-autonomous-execution.md`](phase8-10-autonomous-execution.md) (W-T.1, W-PREP.1).
- **Fixture teardown kept.** The second truncation is not redundant: without it, 3 users
  leaked into the next `RefreshDatabase` class (9 failures). There was no measurable time
  saving. No fixture change.
- **Batch A (A1) prepared, not executed:**
  [`phase8-10-batch-a-3316-preparation.md`](phase8-10-batch-a-3316-preparation.md). New
  blockers: the digest-pinned image check, and no reviewed 3316 baseline driver.
- **Batch D retarget prepared, not executed:**
  [`phase8-10-batch-d-retarget-plan.md`](phase8-10-batch-d-retarget-plan.md).
- **Manual accessibility checklist prepared; all checks NOT VERIFIED:**
  [`phase8-10-manual-accessibility-checklist.md`](phase8-10-manual-accessibility-checklist.md).
- Phase 8.10 stays **PENDING**.

### Phase 8.10 — regression complete; QA-8.10-06/09/17 resolved, 12 November 2026

Log: [`phase8-10-autonomous-execution.md`](phase8-10-autonomous-execution.md) (W-FM.1, W-Q.1,
W-K.7, W-K.8, W-G.2). Authorization package:
[`phase8-10-batch-a-d-authorization-request.md`](phase8-10-batch-a-d-authorization-request.md).
- **File-manager browser acceptance:** all five scripts pass (`7700947`).
- **Full Feature regression:** 726 tests / 7,339 assertions. After targeted fixes, **717 pass**.
  The remaining 9:
  - 6 environment-limited by design: `ContactTest` ×3 (synthetic contacts under unified QA),
    `BackupWriteGuardIntegrationTest` ×3 (needs its own SQLite configuration);
  - 2 owner-deferred: `DemoDataSeederTest`;
  - 1 intended skip.
- **QA-8.10-06, 09 and 17 resolved.** QA-8.10-17 was a production defect: unpinned document
  shares could never be revoked (`5f937cc`).
- **Accessibility:** the automated axe audit passes at all 8 viewports. Screen reader, real
  devices and 400% zoom remain manual and unverified.
- **Blocked:** Batch A (target, accounts, allowlist) and Batch D (the 51-case plan is bound to
  superseded Option B and needs a reviewed retarget, plus an armed harness).
- Phase 8.10 stays **PENDING**.

### Phase 8.10 — automated accessibility audit passing, 12 November 2026

Log: [`phase8-10-autonomous-execution.md`](phase8-10-autonomous-execution.md) (W-G.1).
- **QA-8.10-15 fixed:** narrow-screen location search was inert behind the Locations drawer.
- **QA-8.10-16 fixed:** WCAG contrast, ARIA and label-in-name findings.
- The hosted axe audit passes at 320–1440 px, including the 200% reflow, with no
  critical/serious violations.
- Still manual: screen reader, real devices, 400% zoom.
- Phase 8.10 stays **PENDING**.

### Phase 8.10 — QA-8.10-11 fixed, QA-8.10-12 closed, request workflows passing, 12 November 2026

Log: [`phase8-10-autonomous-execution.md`](phase8-10-autonomous-execution.md) (W-P.1–W-P.3).
- **QA-8.10-11 RESOLVED.** Dialogs opened from the quick-actions dial now return focus on
  Escape (`uim-confirm.js`; regression `dial-focus-return.test.mjs`).
- **QA-8.10-12 closed as test drift.** "New folder" is a visible `menuitem` in the Location
  actions menu.
- **Live results:**
  - `committee-requests` 31/31;
  - `all-committee-workflow` 166/166 (all 10 committees, approved workflow, focus restore);
  - `uat-roles` 272/272.
- **Not complete:** file-manager script drift remains in five scripts, and the axe audit is not
  verified.
- Phase 8.10 stays **PENDING**.

### Phase 8.10 autonomous execution — checkpoint, 12 November 2026

Full log: [`phase8-10-autonomous-execution.md`](phase8-10-autonomous-execution.md).
- **Phase 8.10 stays PENDING**: it is not technically ready for acceptance. Phase 8.9 stays
  COMPLETE.
- Commits: `1cb383a`, `a0f41c7`, `2e2cacc`, `cc45c42`, plus the browser-test commit after this
  entry. Nothing pushed.
- **Resolved:**
  - QA-8.10-01 (spurious "Selections changed" review);
  - 02 (seeded document storage);
  - 04 (stale dialog dirty flag);
  - 05 (B3 fixture);
  - 07 (member dashboard HTTP 500);
  - 08 (proof label);
  - 10 (login-throttle-hostile test);
  - 14 (UAT password passed as a command argument);
  - QA-8.9-05 protected-action fixtures;
  - the PasswordPolicyTest session-isolation gap.
- **Open:** QA-8.10-11 (focus return), QA-8.10-12 (New folder exposure), two workflow-script
  gaps, and the axe audit (not verified).
- **Deferred (owner/UI):** QA-8.10-06 (UI drift) and QA-8.10-09 (superseded two-stage workflow
  tests).
- **Blocked:** Batch A and Batch D.
- ~~**Owner action:** a test run deleted 394 tracked files under `artifacts/ui-ux-review`
  (QA-8.10-13).~~ **Resolved: owner verified the tracked tree is clean, 12 November** (log W-O.1).

### Phase 8.10 — QA-8.10-01 RESOLVED and verified live, 12 November 2026

Detailed log: [`phase8-10-autonomous-execution.md`](phase8-10-autonomous-execution.md) (W-01).
- **The fix:** `uim-confirm.js` leaves the internal `_uim_form_context` recovery field out of
  its confirmation fingerprint. `uat-roles.mjs` now requires one confirmation to submit; its
  second-confirmation fallback is removed. The new offline regression
  `confirm-form-context.test.mjs` fails on the old script.
- **Guarded reset and seed:** PASS.
- **Guarded `uat-roles`: 268 passed, 0 failed.** `firstOutcome=submitted`, the decide POST
  returned 302, and the rendered badge read Approved.
- **Database:** request 1 approved by `uat.cads.member@example.test` at 22:11:03 UTC, with one
  `status_changed` activity.
- **Cleanup:** PASS.

QA-8.10-01 is **RESOLVED**; its earlier entries stay as recorded. Phase 8.10 stays
**PENDING**.

### Phase 8.10 evidence — first database-backed rendered-browser smoke test PASS, 11 November 2026

**One smoke test passed; this is not Phase 8.10 acceptance.** Phase 8.9 stays **COMPLETE — QA
ENVIRONMENT READY**; Phase 8.10 stays **PENDING**. Each run below was a single owner-approved
invocation of `scripts/qa/test-browser.sh tests/browser/uat-roles.mjs` on 3316
(`test_uim_qa3316_browser_write`, `uim_qa_browser_write@%`, server UUID
`ce0ac410-ddaf-11f1-b0a3-d6b545af897c`), with no retries. Credentials were loaded only in a
temporary subshell, and the logs were redacted.

Earlier runs, kept as recorded at the time (each followed by an offline-only correction):
1. **FAIL:** six dashboard heading checks expected `/UAT/` (the pages read "Member workspace"
   or "Admin workspace"), and the CADS "View details" locator didn't exist. Afterwards
   `artisan serve` stopped but its `php -S` worker was orphaned, and that one confirmed PID
   was stopped by hand. **Fix:** current headings, the seeded request card's own
   "Open details for" button, and owned process-group server cleanup (`startOwnedProcessGroup`).
2. **FAIL:** the decision field stayed hidden. It sits in the dialog's Workflow tab panel.
   **Fix:** select that tab first.
3. **Exit 0, but a FALSE POSITIVE.** "Approved" matched static page text, while the database
   still showed the request as pending. Cause: **QA-8.10-01** (below). **Fix:** wait for this
   request's own decide POST, handle the review explicitly, and assert the status badge on the
   seeded card.
4. **FAIL:** `workflowPanel.locator('form', { has: decision })` timed out, because a `has:`
   locator resolves inside each candidate form and an already-scoped field never matches.
   The database stayed pending. **Fix:** a shared `tests/browser/lib/request-dialog.mjs`
   uses `decision.locator('xpath=ancestor::form[1]')`. New checks require exactly one
   containing form posting to the opened request's own decide endpoint. A new offline
   Chromium fixture test (`uat-roles-locator-fixture.test.mjs`, 2/2) covers the same locator
   code, and the offline source suite passed 266/266.

**Run 5 — PASS** (21:50:08–21:52:49 UTC):
- Pre-run guards matched:
  - container, database identity, schema and account;
  - the grant limited to its own schema;
  - request 1 pending at the approval stage;
  - 10 UAT accounts;
  - no conflicting server, Chromium or `DATABASE_URL`/`DB_URL`/`DB_SOCKET` overrides.
- Runner exit 0; **268 passed, 0 failed**; nothing needed redacting.
- **What was verified:**
  - All 10 synthetic accounts logged in, and 75 HTTP status checks passed.
  - Dashboards; committee-scoped document visibility, including CHEAR's shared document.
  - Direct document access on the admin dashboards; requests limited to authorized committees.
  - Admin-route 403 denials for member and non-adviser accounts.
  - Multi-committee selection and switching.
- **The CADS decision:**
  - The seeded card's dialog opened, its Workflow tab was selected, and the decision field had
    one containing form posting to `/member/committee-requests/1/decide`.
  - QA-8.10-01 appeared as expected: the review still showed "Decision: Approve.", and the
    second confirmation submitted the form.
  - The decide POST returned **302**, and the seeded card then showed the server-rendered
    **Approved** badge.
- **Read-only persistence check (agrees with the browser):**
  - Exactly one row: id 1, CADS.
  - Status `approved`, workflow stage now null.
  - `decided_at` 2026-11-11 21:52:48, decided by `uat.cads.member@example.test`.
  - Activity: `submitted` (13:04:15, CFIM member), then `status_changed` (21:52:48, CADS member).
- **Cleanup: PASS.**
  - No `artisan serve`, `php -S` or headless Chromium remained.
  - The set of listening ports was the same before and after, and the per-run scratch storage
    was removed.
  - 12 screenshots are kept privately (0700) outside the repository.

**Fixture state:** request 1 is now approved. Another `uat-roles` run needs a separately
authorized reset and reseed first.

Open findings:
- **QA-8.10-01 — OPEN.** `uim-confirm.js` fingerprints the form when confirmation opens. Later,
  `form-errors.js` adds a hidden `_uim_form_context`. So the first confirmation re-opens as
  "Selections changed. Review them before continuing." with the same decision, and users must
  confirm twice. The test handles this review; the application is **not** fixed.
- Guarded serving for the persistent browser schema — outstanding.
- Seeded document storage versus serve-storage mismatch (document downloads) — outstanding.
- Batch A append-only runtime evidence on 3316 — outstanding.
- Batch D preparation — outstanding.
- QA-8.9-05 — OPEN.
- PasswordPolicyTest session-isolation assertion gap — outstanding.

### Phase 8.10 preparation — guarded browser-write UAT seeding added, 11 November 2026

**Source and offline verification only; seeding not yet run.** Phase 8.9 stays **COMPLETE — QA
ENVIRONMENT READY**; Phase 8.10 stays **PENDING**.

Earlier on 11 November (live, not recorded until now):
- The synthetic UAT credential (`UAT_PASSWORD` = `UIM_QA_SEED_PASSWORD`) was added atomically to
  the private 3316 handoff. Database credentials were unchanged.
- `prepare-browser-write.sh` migrated `test_uim_qa3316_browser_write` once: preflight PASS,
  54 steps, no reset.
- The planned `uat-roles.mjs` smoke test was **STOPPED before invocation**. In unified mode it
  doesn't seed, and that schema had no UAT accounts.

What changed:
- **`scripts/qa/prepare-browser-write.sh`:**
  - New flag `UIM_QA_ALLOW_BROWSER_WRITE_SEED=1`. It requires `UIM_QA_ALLOW_BROWSER_WRITE_RESET=1`,
    so seeding always follows `migrate:fresh`: the seeder upserts its own rows but can't undo
    browser-run state.
  - It also requires an allowlisted disposable target that isn't the persistent-browser,
    PHPUnit or protected schema; `UAT_PASSWORD` of at least 16 characters, equal to
    `UIM_QA_SEED_PASSWORD`; and a 0700 owner-controlled `UIM_QA_SECRET_DIR`.
  - All of these are checked before preflight. The existing role, fixture, migration and
    endpoint guards and the preflight still apply.
  - It then runs the existing `UatTestSeeder` (whose browser-write gate still re-checks
    everything) on private 0700 `browser-write-storage`, and verifies 10 accounts.
  - Without the flag, behaviour is unchanged.
- **`tests/browser/uat-roles.mjs`:** screenshots go to a private per-run `mkdtemp` directory
  instead of the shared `/tmp/uim-uat`. Assertions are unchanged.
- **New `tests/browser/browser-write-seed-source.test.mjs`:** 6 tests that run a copy of the
  script against a fake preflight and a fake `php`, so they can't reach MySQL.
- Offline source suite **256/256**; mutation checks 6/6 caught.

Lifecycle checked against the source: the smoke run through `test-browser.sh` with
`UIM_QA_ALLOW_BROWSER_RESET=1` does **not** migrate, reset, truncate, reseed or delete accounts.
- `test-browser.sh` only runs preflight and then `node`.
- The unified `bootApp()` path only checks that the schema is already migrated; it never runs
  `migrate:fresh` or `SiteContentSeeder`.
- `uat-roles.mjs` seeds only outside unified mode. It logs in with `UAT_PASSWORD` as the same 10
  seeded accounts, and its fixture names match the seeder's.
- That run must also set `UIM_QA_ALLOW_BROWSER_FIXTURES=1`, which browser-write preflight
  requires.
- Its own writes (one committee-request decision, login session markers) stay in the disposable
  schema. Repeating it needs a fresh reset-and-seed first.

**Pending:**
1. One live guarded seeding run.
2. The first Playwright run, `uat-roles.mjs` (browser-write role).
3. Everything else as listed in the harness entry below.

### Phase 8.10 preparation — unified browser harness runtime corrected, 11 November 2026

**Test infrastructure only; offline-verified, not yet run live.** Phase 8.9 stays **COMPLETE —
QA ENVIRONMENT READY**; Phase 8.10 stays **PENDING**. The owner approved the 3316 instance as
the intended Phase 8.10 target.

What changed, for unified-QA browser runs only (`UIM_UNIFIED_QA=1`, in
`tests/browser/lib/app-server.mjs`):
- A file-backed cache, so proof-protected actions can work: `ActorStepUp` rejects the array store.
- A fixed synthetic `SECURITY_AUDIT_ORIGIN_UUID`, so audit writes are accepted.
- A private per-run Laravel storage tree inside the 0700 `mkdtemp` scratch directory. This
  includes UAT-login runs, which no longer use `storage/uat`. The tree is removed by `stop()` and
  on process exit.
- Unchanged: the legacy and Phase 2 branches, and all database, loopback, role, schema,
  server-UUID and no-reset guards.

`scripts/qa/prepare-browser-persistent.sh` now uses the same file cache and origin.

The new `tests/browser/browser-harness-runtime-source.test.mjs` adds 5 checks. Among them is a
database-free check that the file store meets `ActorStepUp`'s store and lock requirements.
The full offline source suite passes **250/250**. Mutation checks: 6 deliberate reverts, all caught.

**Still pending, in order:**
1. **Live verification:** no served or Playwright run has been made yet.
2. **UAT credential:** the 3316 handoff has no `UAT_PASSWORD`/`UIM_QA_SEED_PASSWORD`, because
   `provision.sh` create mode doesn't write them.
3. **Browser-write preparation** of `test_uim_qa3316_browser_write`.
4. **Open storage mismatch:** document bytes seeded by `prepare-browser-persistent.sh` live in its
   private storage, which the per-run serve storage doesn't use. Document-download tests against
   the persistent fixtures need a separate decision.
5. **Also pending:**
   - a guarded serve procedure for the persistent schema;
   - Batch A append-only evidence on 3316, using a separately reviewed restricted-grant setup;
   - Batch D (deferred);
   - QA-8.9-05 (deferred);
   - the password-policy session-isolation assertion gap (deferred).

### PasswordPolicyTest corrected — 7/7 PASS on the 3316 QA environment, 11 November 2026

**Test-only corrections in `tests/Feature/PasswordPolicyTest.php`, each run under its own owner
approval.** No production code, configuration, `phpunit.xml`, `TestCase`, QA script or security
check was changed. Phase 8.9 stays **COMPLETE — QA ENVIRONMENT READY**; Phase 8.10 stays
**PENDING**.

Each run was a single invocation of `scripts/qa/test-phpunit.sh tests/Feature/PasswordPolicyTest.php`.
All four ran against `127.0.0.1:3316` / `test_uim_qa3316_phpunit` / `uim_qa_phpunit@%`, MySQL 8.0.45,
server UUID `ce0ac410-ddaf-11f1-b0a3-d6b545af897c`. In every run the preflight, the `TestCase`
guards and `migrate:fresh` (54 migrations) passed, and temporary storage was removed.

| Run (UTC) | Test change before the run | PHPUnit |
|---|---|---|
| 1. 09:15 | None (original file) | **FAIL, 2/7**, 16 assertions (recorded below; unchanged) |
| 2. 11:58 | `DatabaseTruncation`, synthetic origin, session binding, wording | **FAIL, 5/7**, 25 assertions: 2 × 503 from `ActorStepUp` (array cache rejected) |
| 3. 12:17 | Private per-test file-backed cache | **FAIL, 6/7**, 32 assertions: Google-only empty form got a 302 validation redirect, not 403 |
| 4. 12:26 | Valid Google-only payload; two added assertions | **PASS, 7/7**, 34 assertions, runner exit 0 |

#### QA finding status

| ID | Finding | Status |
|---|---|---|
| QA-8.9-01 | `RefreshDatabase` transaction vs protected-action transaction ownership | **Resolved**: `DatabaseTruncation`, limited to the schema `TestCase` pins (confirmed in run 2) |
| QA-8.9-02 | No test-only security-audit origin | **Resolved**: synthetic `security-audit.origin_uuid` in `setUp()` (run 2) |
| QA-8.9-03 | No active-session binding | **Resolved**: `signIn()` binds `active_session_id` and sends that session's cookie (run 2) |
| QA-8.9-04 | Case-sensitive wording assertion | **Resolved**: asserts `must be at least 12 characters` (run 2) |
| QA-8.9-05 | About 20 other Feature files likely affected the same way | **OPEN**: not changed or executed |
| QA-8.9-06 | `ActorStepUp` rejects the array cache; it needs a durable, lock-capable store | **Resolved**: private per-test `FileStore`, Batch D pattern, removed on teardown (run 3) |
| QA-8.9-07 | Since 6 November the controller validates before the Google-only refusal | **Resolved (owner chose the test fix)**: the test submits a payload that passes validation, still expects 403, and asserts the password stays null. Production validation-first order kept (run 4) |
| Session-isolation gap | The password-change test doesn't assert that unrelated sessions stay unchanged; the fixtures have no second session | **OPEN**: not asserted, not claimed |

Also added in run 4: a wrong current password leaves the stored password unchanged.

Owner-approved truncation, including `security_audit_events`, is limited to the disposable
`test_uim_qa3316_phpunit` schema. Batch A and Batch D keep their non-reset, append-only rules
and are unchanged.

### Phase 8.9 COMPLETE — QA ENVIRONMENT READY, 11 November 2026

**Owner decision (11 November 2026):** Phase 8.9 is formally complete under its original
eight replacement acceptance criteria, all met and evidenced in the entry below; the criteria
are unchanged. **Completion means the fresh 3316 QA environment is operational and verified.
It does not mean application tests passed.** The first database-backed run stays recorded as
**PHPUnit FAIL: 2 passed, 5 failed** (`tests/Feature/PasswordPolicyTest.php`).
Option B: **SUPERSEDED — NOT VERIFIED**, untouched. Phase 8.10: **PENDING**.

#### Outstanding QA findings — unresolved test-harness/application issues

> Status as recorded at Phase 8.9 completion. For the later resolutions (01–04, 06, 07) and the
> items still open (05, session-isolation gap), see the PasswordPolicyTest entry above.

| ID | Finding | Scope |
|---|---|---|
| QA-8.9-01 | Four protected-action tests fail with HTTP 503: `RefreshDatabase`'s per-test transaction conflicts with `ProtectedCommand`/`SecurityAudit`, which must own a top-level transaction (`transactionLevel() === 0`) | `PasswordPolicyTest` (4 tests) |
| QA-8.9-02 | No test-only `security-audit.origin_uuid` (from `SECURITY_AUDIT_ORIGIN_UUID`, unset in QA); audit inserts require a valid matching origin | Same tests; expected next failure once 01 is fixed |
| QA-8.9-03 | Protected-route setup doesn't bind `active_session_id` to the request session, which `ProtectedCommand` requires | Same tests; expected next failure |
| QA-8.9-04 | Profile assertion `At least 12 characters` is case-sensitively wrong; the page says "must be at least 12 characters…" and does meet the policy | 1 test |
| QA-8.9-05 | About 20 other Feature files use `RefreshDatabase` on protected routes without an origin, so 01–03 are likely there too | Static scan only; **not executed** |

None of these is an environment or safety failure. Production transaction, audit and session
checks must not be relaxed to resolve them.

#### Next correction task — prepared, NOT implemented, NOT authorized

Proposed minimal change, confined to `tests/Feature/PasswordPolicyTest.php`:

1. **Replace `RefreshDatabase` with `DatabaseTruncation`**, the existing pattern in
   `DirectDocumentShareMigrationTest`, so each protected command opens its own top-level
   transaction. To evaluate in review:
   - Truncation runs on the default connection, which `TestCase` has already pinned and verified
     before any test. That means the disposable `test_uim_qa3316_phpunit` schema, a scoped
     account and grants on that schema only, so it cannot reach other schemas.
   - Laravel's trait may run `migrate:fresh` on its first test, against that same guarded
     schema.
   - It truncates `security_audit_events` between tests. That is acceptable only in this
     disposable schema and needs explicit owner approval. Batch A and Batch D keep their
     non-reset, append-only evidence rules and are not changed.
2. **Set a fixed synthetic origin** in `setUp()`, as `SecurityAuditTest` and
   `BatchDProtectedActionsTest` do: `config(['security-audit.origin_uuid' => '<synthetic UUID>'])`.
3. **Bind the session:** before `actingAs()`, set the actor's `active_session_id` to the test
   session ID, following the Batch D pattern
   (`forceFill(['active_session_id' => $this->app['session']->driver()->getId()])`). The bound
   session must be the one the request uses.
4. **Correct the wording assertion** to the actual policy text, for example
   `at least 12 characters`. Do not change the page.

Acceptance for that later task:
- an offline review of the diff;
- separate owner approval for one guarded rerun of this file only;
- the result recorded exactly as reported.

The wider QA-8.9-05 files need their own decision.

### Phase 8.9 evidence — fresh 3316 environment provisioned, preflight PASS, first database-backed run executed (PHPUnit FAIL), 11 November 2026

**Phase 8.9 replacement acceptance criteria 1–8: MET (see the assessment below). Completion is
recommended but awaits owner sign-off. The PHPUnit result is FAIL (2 passed, 5 failed) and is not
recorded as a pass. Phase 8.10 is PENDING.** Each step ran once, under its own owner approval,
with no retries.

| Step (UTC) | Result | Evidence |
|---|---|---|
| Pre-checks | PASS | Branch `dev/continue` at `56d1ac5`; `provision.sh` identical to the commit; no listener or container reservation on 3316; container, volume, network and secret directory all absent; image reference equals the verified digest |
| Provisioning, 09:10:55–09:11:17 | **PASS** (exit 0) | Created exactly 1 volume, 1 bridge network, 1 container, 3 schemas, 3 accounts and the private handoff |
| Docker identity | PASS | See the identity list below |
| Server, schemas, grants | PASS | MySQL **8.0.45**; server UUID **`ce0ac410-ddaf-11f1-b0a3-d6b545af897c`**; schemas `test_uim_qa3316_{phpunit,browser,browser_write}` (0 tables at creation); each `uim_qa_*@%` account holds only `USAGE ON *.*` plus `ALL` on its own schema; no other non-system accounts or schemas |
| PHPUnit-role preflight | **PASS** | `UIM QA preflight passed (secrets omitted).`; see the preflight checks below |
| Guarded run, 09:15:26–09:17:08 | Runner exit 1 | Lock and repeated preflight PASS; `TestCase` connection, identity and grant guards PASS for every test; **`migrate:fresh` 54 steps DONE** on `test_uim_qa3316_phpunit` only (including the audit-ledger migration); folder provisioning done; temporary storage removed |
| `tests/Feature/PasswordPolicyTest.php` | **FAIL: 2 passed, 5 failed** (7 tests, 16 assertions) | Passed: `test_admin_created_member_passwords_use_the_same_policy`, `test_admin_create_command_uses_the_same_policy`. Four failed with HTTP 503 and one with a wording assertion (root causes below) |

Docker identity, checked from metadata only:
- Container `uim-mysql-qa-3316-20261111`, ID `812961ac3191b18beda66f991d1f1089275daf7cb32d800927d97c6514595981`, running, 0 restarts, restart policy `no`.
- Image `mysql:8.0.45@sha256:4af1f881…2c8ff`, kept exactly as given.
- Limits: 768 MiB memory, 1 CPU, 256 processes.
- Two mounts: the new volume and the read-only root secret.
- Configured and active publication only `127.0.0.1:3316 → 3306/tcp`; 33060 not published; the only host listener is `127.0.0.1:3316`.
- Network `uim-mysql-qa-3316-20261111-net`, ID `6365c799…36d6`: a non-internal local bridge whose only member is this container, attached by network ID.

The preflight verified:
- testing mode, MySQL driver and host `127.0.0.1`;
- the PHPUnit role, schema and account;
- port 3316 equal to the expected QA port;
- a `test_uim_*` schema, with protected and browser schemas rejected;
- no URL or socket override and no cached configuration;
- the live `DATABASE()`, `CURRENT_USER()` = `uim_qa_phpunit@%`, version and UUID;
- exactly one visible application schema.

The handoff's identity fields matched the approved configuration in all 10 comparisons; only yes/no was printed.

The log contained no credentials: a scan found and redacted 0 occurrences.
Option B remained `exited` and untouched throughout and is still **SUPERSEDED — NOT VERIFIED**.
Nothing was committed.

**Environment readiness versus application correctness.** Every environment, safety and isolation
check passed, and migrations completed. All five failures happen after those guards, inside
application and test code. They are application/test-harness failures, not environment failures.

**Acceptance criteria assessment** (criteria as recorded in the decision entry below):

| Criterion | Status |
|---|---|
| 1. Owner acceptance of A–F and the runbook | Met (`56d1ac5` accepted) |
| 2. Provisioning authorized | Met |
| 3. Resources created | Met |
| 4. Identity, isolation, grant and disposable-schema checks | Met |
| 5. PHPUnit-role preflight | Met |
| 6. Targeted execution authorized | Met |
| 7. `PasswordPolicyTest` runs through the guarded runner | Met: executed, result FAIL |
| 8. Result and evidence recorded | Met by this entry |

The criteria require execution, not passing assertions, and the owner accepted this run as the
required execution. The criteria are unchanged.

**Root causes (read-only investigation; no code changed, no rerun):**
1. **Four HTTP 503s: `RefreshDatabase` conflicts with the protected-action layer.**
   - `RefreshDatabase` migrates once, then opens a database transaction around each test.
   - `ProtectedCommand::run()` refuses unless `transactionLevel() === 0`, so it can own the commit;
     two tests fail there.
   - `SecurityAudit::appendObservation()` requires the same, so the denial audit is independent of
     the request; `AuditProtectedDenials` turns that refusal into a 503; two more tests fail there.
   - The protected-action layer arrived on 6 November. `PasswordPolicyTest` was last changed on
     3 November and was never adapted.
   - Two more prerequisites would fail next once the transaction issue is fixed:
     - **a test origin UUID**: `security-audit.origin_uuid` comes from
       `SECURITY_AUDIT_ORIGIN_UUID`, which is unset in QA. Audit inserts require a valid UUID that
       matches the event. `SecurityAuditTest` and `BatchDProtectedActionsTest` set it with
       `config([...])` in `setUp()`; this test doesn't.
     - **a bound session**: `ProtectedCommand` requires `active_session_id` to equal the request's
       session ID. Batch D sets it with `forceFill(...)` before `actingAs()`; this test doesn't.
2. **One wording assertion: an incorrect test assertion since the test was written.**
   - The test asserts `At least 12 characters`, but the page says "New passwords must be at least
     12 characters and must not appear in known compromised-password lists."
   - `assertSee` is case-sensitive.
   - Both strings were introduced together in `95f23f3` (3 November) and have never matched.
   - The page still states the 12-character and compromised-list policy, so the assertion is wrong,
     not the interface.

**Scope of the incompatibility:** a static scan found about 20 Feature files that use
`RefreshDatabase`, call protected routes and don't set the origin. These include
`AdministratorSafeguardsTest`, `DocumentWorkflowTest`, `DocumentsTest`, `Phase7ClosureSecurityTest`,
`ProfilePhotoTest`, `RequestsTest`, `GuestDeliveryTest` and `MemberAccountsTest`. They are expected
to fail the same way. This was not executed.

**Recommended minimal fixes. These are proposals, not authorized, not implemented, and need
review. Production code and guards stay unchanged.**
- (a) In `PasswordPolicyTest` only:
  - replace `RefreshDatabase` with the repository's existing non-transactional strategy,
    `DatabaseTruncation` as used by `DirectDocumentShareMigrationTest`, so each command owns its
    top-level transaction. The runner's `migrate:fresh` still provides a pristine schema per run;
  - set a fixed synthetic `security-audit.origin_uuid` in `setUp()`, following the existing tests;
  - bind `active_session_id` to the session before `actingAs()`, as Batch D does;
  - correct the assertion to the actual policy text, for example `at least 12 characters`.
- (b) Owner decision: truncating `security_audit_events` between tests is a disposable-schema
  convenience. Batch A and Batch D must keep their non-reset, append-only evidence rules, so their
  harnesses are not changed.
- (c) Owner decision: a later, shared approach for the other about 20 files. Do not change the
  transaction rule in `ProtectedCommand`/`SecurityAudit` to suit tests.

**Remaining owner approvals:**
1. Sign off Phase 8.9 completion on the criteria above.
2. Separately, approve and review the `PasswordPolicyTest` fixes and any rerun.
3. Separately, decide whether to fix the wider protected-route Feature tests.
4. Separately, make the Phase 8.10 target decisions (a)–(d) in the decision entry below.

### Phase 8.9 owner decision — Option B approach superseded; fresh 3316 QA environment active, 11 November 2026

**Owner decision (11 November 2026):** the original Phase 8.9 Option B startup/testing
approach is formally replaced by a new, isolated, disposable MySQL 8.0.45 QA environment
on `127.0.0.1:3316`. This changes the testing strategy; it does not waive any database
isolation or safety requirement. **Documentation only: nothing was provisioned, started,
connected or executed for this decision.**

| Item | Status |
|---|---|
| Original Option B approach | **SUPERSEDED — NOT VERIFIED** |
| Fresh disposable QA approach | **ACTIVE — READY FOR PROVISIONING APPROVAL** |
| Phase 8.9 | **IN PROGRESS** |
| Phase 8.10 | **PENDING** |
| Provisioning | **NOT YET AUTHORIZED** |

> Status at the time of this decision. Later the same day, provisioning, preflight and the first
> database-backed run were authorized and executed; see the evidence entry above.

**Option B disposition.**
- The container `uim-mysql-local-b4d-20261106`
  (`264d81d1…13cd`), its volume, network, secrets and all historical evidence stay
  untouched and stopped. Nothing is deleted.
- Its startup-safety checks were **never completed or passed**. The 7 November table
  below stays as recorded: effective configuration UNVERIFIED, bind-source STOP/UNVERIFIED.
  The administrator marker check and the pre-start bind-source comparison were not run to a
  PASS. No earlier failure or unverified result is to be read or rewritten as a success.
- The effective-configuration collector is preserved but **inactive**, and is no longer a
  Phase 8.9 dependency:
  - files: `scripts/qa/effective-config-collector.py` and its synthetic tests
    (uncommitted at writing);
  - its last review (a same-agent re-review, not independent) returned **CHANGES REQUIRED**,
    with three open findings, none fixed:
    1. an option-file line-splitting false PASS;
    2. tar early termination failing open;
    3. root's passwd HOME not being checked.
  - It was never approved and never run.
- These Option B procedures are no longer on the active path:
  - `docs/phase8-9-pre-startup-procedures.md` (all sections);
  - `docs/phase8-option-b-local-qa.md` Stage 2/3 startup.

  They remain as history and are not authority to start, relay to or reuse that container.

**Active approach — Fresh Disposable MySQL 8.0.45 QA Environment.** The configuration and
runbook are in [`QA_UNIFIED_ENVIRONMENT.md`](QA_UNIFIED_ENVIRONMENT.md) ("Fresh disposable
instance on port 3316"):
- container `uim-mysql-qa-3316-20261111`;
- volume `uim-mysql-qa-3316-20261111-data`;
- dedicated bridge `uim-mysql-qa-3316-20261111-net`;
- `127.0.0.1:3316` only;
- image `mysql:8.0.45@sha256:4af1f8815716546f5b12410f7621f37f93db8dd11a184706ef59111930b8c2ff`
  (linux/amd64 manifest `sha256:bcfecfdd…08a05`);
- schemas `test_uim_qa3316_phpunit`, `test_uim_qa3316_browser`, `test_uim_qa3316_browser_write`;
- the existing separate `uim_qa_phpunit`, `uim_qa_browser` and `uim_qa_browser_write` roles,
  each granted only on its own schema, with newly generated passwords;
- a private secret directory outside the repository.

The 11 November read-only pre-provisioning checks found port 3316 free, on host listeners
and on every container including stopped ones, and found the three names unused. Those were
a point-in-time snapshot. `provision.sh` re-checks port, name and network conflicts itself,
immediately before creating anything, and refuses on any conflict or unanswerable check.

Supporting preparation changes A–F, all uncommitted:
- `scripts/qa/provision.sh`;
- `scripts/qa/test-provision.sh`;
- `tests/TestCase.php` (3316 added; the Batch A helper still excludes it);
- `tests/browser/security-audit-qa-source.test.mjs`;
- the runbook.

Offline results: the contract test passes, focused source tests 102/102, the full source
suite 245/245, and a 21/21 provisioner mutation check. These are preparation evidence, not
an authorization.

**Replacement Phase 8.9 acceptance criteria.** Phase 8.9 may be marked COMPLETE only after
all of these hold:
1. The owner accepts preparation changes A–F and the updated QA runbook.
2. The owner explicitly authorizes provisioning.
3. `provision.sh create` creates the new container, network, volume, three schemas and
   three accounts. Any refusal or partial state is handled only through a separately
   approved `--resume`, never by deleting or recreating.
4. The environment passes its identity, isolation, account-grant and disposable-schema checks:
   - the provisioner's post-run checks of container ID, exact loopback publication, and the
     dedicated bridge with the container as sole member;
   - the MySQL 8.0.45 version and server UUID;
   - `TestCase`'s live grant and schema checks.
5. The PHPUnit-role `scripts/qa/preflight.sh` passes.
6. The owner authorizes one targeted database-backed PHPUnit execution.
7. `tests/Feature/PasswordPolicyTest.php` runs through `scripts/qa/test-phpunit.sh`.
8. The result, schema, server UUID and relevant verification evidence are recorded here,
   without secrets.

A refusal from the provisioner, preflight or `TestCase` guards is an **environment
safety/provisioning failure**. An assertion failure inside `PasswordPolicyTest` after those
guards pass is an **application test failure**. Record which occurred. A PASS is claimed
only if PHPUnit reports the test passing.

**Phase 8.10 implications.** Nothing is changed in Phase 8.10: its criteria, rendered-browser
SQA/UAT requirements and owner sign-off stay as written. Phase 8.10 depends on:
- the rendered-portal checklist in `phase8-b4-implementation-results.md`;
- the B9 checklist below;
- Option B §4 (isolated application, synthetic portal population, a separately reviewed
  `127.0.0.1:8002` server);
- Batch D per-case schemas;
- runtime ledger/append-only grant evidence.

The 3316 environment can support part of this: its browser and browser-write schemas, the
guarded browser runners, and database-backed Feature selections. Owner decisions are needed
**before** using it for Phase 8.10:
- (a) whether Phase 8.10 rendered acceptance may target this instance instead of the Option B
  setup;
- (b) Batch A audit-ledger tests (`test-security-audit.sh`) are pinned to the Batch A port
  allowlist, which excludes 3316, so ledger/append-only evidence needs either a reviewed
  amendment or another accepted target;
- (c) `provision.sh` creates single schemas only, not Batch D's `_c01`…`_c51` per-case
  schemas, whose harness is also still unarmed;
- (d) seeding the synthetic portal population and serving the application each need their
  own review and approval.

**Remaining owner approvals, in order:**
1. Accept changes A–F, the runbook and the image digest.
2. Authorize provisioning.
3. Authorize preflight.
4. Authorize the single `PasswordPolicyTest` run, with the throwaway test `APP_KEY`.
5. Approve any `--resume` or disposal separately, if needed.

**Next step readiness:** ready for the provisioning approval request. Not authorized.

### Phase 8.9 effective-configuration collector — review corrections implemented offline, 11 November 2026

> **Superseded 11 November 2026 (owner decision, top of this file):** no longer on the active Phase 8.9 path. Content kept as historical evidence; results stay exactly as recorded and were never passed.

**Corrected and synthetically tested only. Not re-reviewed, not approved, not run against the real
daemon, image, container, volume or environment; no approval record created. Phase 8.9 remains
blocked; Phase 8.10 pending.** The read-only review of `5875d808…f620` returned CHANGES REQUIRED
(H1–H5, M1–M5, L1–L3). Corrected collector SHA-256 `753e1a47…8772f86` (tests `9c2ab1fa…6599b3ef8`):
command-line allowlist (no abbreviations, short options, positionals or loose/skip forms);
option-file prefix-ambiguity STOP; PATH pinned and unique-real-path resolution for the entrypoint,
gosu and mysqld; symlink/non-directory ancestor STOP in layer reconstruction; hardlink-to-later and
same-layer whiteout-ancestor STOP; strict multi-member gzip; image-wide my.cnf/.my.cnf/
mysqld-auto.cnf scan instead of SYSCONFDIR guesses; HOME/user gate; owner-controlled, time-bounded
(**not single-use**) approval record replacing the source flag; `startup_authorized: false` and
fixed companion checks in every result; range-checked, `\Z`-anchored output. Results: 43 test
methods OK; all 13 reproduced false-PASS counterexamples now STOP with fixed categories; mutation
check 46/46 new + 11/11 earlier safeguards detected; source suite 245/245, `fresh_qa_launcher_test.py`
(14) and `local_qa_test.py` (27) OK. Self-verified only — independent re-review is required. Inspect
template support and `REVIEWED_PATH` / command allowlist against the real container remain
unverified. Details: `docs/phase8-9-pre-startup-procedures.md` §4.

### Phase 8.9 effective-configuration collector — implemented offline, 11 November 2026

> **Superseded 11 November 2026 (owner decision, top of this file):** no longer on the active Phase 8.9 path. Content kept as historical evidence; results stay exactly as recorded and were never passed.

**Implemented and synthetically tested only. Not independently reviewed, not approved, not run
against the real daemon, image, container, volume or environment. Phase 8.9 remains blocked;
Phase 8.10 pending.** Collector `scripts/qa/effective-config-collector.py` (SHA-256
`5875d808…f620`), tests `tests/Unit/effective_config_collector_test.py` (27 test groups, OK),
disabled by `APPROVED = False` / no reviewed entrypoint hash (`STOP not_approved`, no process).
Authoritative behaviour was checked against the MySQL 8.0 manual (option-file order, includes,
`mysqld-auto.cnf`, world-writable files) and the OCI image spec (whiteouts, DiffIDs, layout); the
undocumented `docker save` format, image-ID meaning and SYSCONFDIR are STOP-guarded, not assumed.
Mutation check: 11/11 deliberately disabled safeguards were detected by the suite. Regressions:
source suite 245/245, `fresh_qa_launcher_test.py` and `local_qa_test.py` OK. Details and review
gates: `docs/phase8-9-pre-startup-procedures.md` §4.

### Phase 8.9 pre-startup preparation — 11 November 2026 (later)

> **Superseded 11 November 2026 (owner decision, top of this file):** no longer on the active Phase 8.9 path. Content kept as historical evidence; results stay exactly as recorded and were never passed.

**Phase 8.9 incomplete; startup NOT authorized; Phase 8.10 pending.** No container start,
SQL, migration, seeder, Feature test, secret read, privileged command or `.env` was used.

- **Evidence classification.** Packet-permitted and accepted as observations: selected-field
  `docker inspect` lifecycle/limits/mounts/network/command line, `docker diff`, listener and
  route checks, sanitized bind-source `stat`. **Preliminary only:** the `docker cp`-derived
  option-file/include/hook observations (the packet forbids that method), so the **reviewed
  allowlist-only collector is still required**. A clean exit-0 prior run does not prove the
  volume is initialized; the marker stays unverified. The entry below was corrected
  accordingly (init-hook and bind-source-cause wording, start-writes caveat).
- **Storage isolation fixed.** `scripts/qa/test-phpunit.sh` now refuses unless the mktemp
  path is a real `/tmp/uim-qa-uat.*` directory *before* installing its `rm -rf` trap, builds
  the same Laravel tree as `prepare-browser-persistent.sh`, and exports
  `LARAVEL_STORAGE_PATH` and `VIEW_COMPILED_PATH` before the first `artisan`/`phpunit`
  process. Guard `tests/browser/qa-runner-storage-source.test.mjs` (3 tests) checks ordering
  and runs the storage block alone in a bash sandbox: tree 0700, exports correct, trap
  removes only that tree, checkout `storage/` untouched, refusal for the checkout path and
  bare `/tmp`. The DB runner itself was not executed.
- **Procedures prepared** in `docs/phase8-9-pre-startup-procedures.md`: (1) administrator
  marker check, extending the 6 November script with volume-root metadata, expected owner
  999:999 and metadata-only `ibdata1`/`mysql.ibd` corroboration — run unprivileged here:
  `target_identity` **PASS** (exact ID, exited, sole volume user), all four filesystem
  stages `errno 13`, overall **STOP** (administrator run still required); (2) diagnosable
  owner-run bind-source comparison with per-predicate stages and `pre-start`/`post-start`
  modes — compiles; refuses safely without a TTY before any input or Docker call.
- **Verification:** source suite 245/245 (242 + 3 new); `fresh_qa_launcher_test.py`,
  `local_qa_test.py` OK; `bash -n` and `git diff --check` clean.

### Phase 8.9 resumed — read-only startup-safety evidence, 11 November 2026

> **Superseded 11 November 2026 (owner decision, top of this file):** no longer on the active Phase 8.9 path. Content kept as historical evidence; results stay exactly as recorded and were never passed.

**Phase 8.9 remains incomplete; startup-safety acceptance remains blocked; Phase 8.10
pending.** No container/service start, SQL, migration, seeder, baseline, Feature test,
secret read or `.env` was used. Target: Option B `uim-mysql-local-b4d-20261106`
(`264d81d1…613cd`), image `mysql:8.0.45` (`sha256:4af1f88…`, linux/amd64), Docker daemon
`e56c273e-6898-425b-94c9-b6493afa0c67`.

**Method disclosure.** Selected-field `docker inspect`/`image inspect`/`volume
inspect`/`network inspect`/`diff`, `ss -ltn`, `ip route get`, `systemctl --user
is-active` and sanitized `stat` were used as the packet allows. **Deviation:** image-baked
files (`/etc/my.cnf`, `/etc/mysql/`, `/docker-entrypoint-initdb.d/`, the upstream
`docker-entrypoint.sh`) were read from the *stopped* container with `docker cp`, which
the packet asked not to substitute for a reviewed collector. The writable layer holds
only `/run`, `/run/secrets`, `/run/secrets/mysql_root_password` (`docker diff`), so those
files are the public upstream image's; no volume, environment, log or secret content was
read and the container stayed `exited`. The owner decides whether this evidence is
acceptable or the reviewed collector is still required.

**Lifecycle (new observation, supersedes "created/never-started"):** created
2026-11-06T02:23:57Z, started 2026-11-06T09:03:58Z, finished 2026-11-07T03:04:11Z,
exit 0, restarts 0, OOMKilled false, `State.Error` empty, restart policy `no`.
Memory/MemorySwap 805306368, NanoCpus 1000000000, PidsLimit 256; label
`chs-uim.local-qa=option-b-20261106`; network `…-net` internal bridge 172.30.90.0/28,
no attached containers while stopped, host route via `br-a4498be70c36` src 172.30.90.1;
HostConfig publication 127.0.0.1:3315 only; exactly two mounts (named volume `…-data` rw
at `/var/lib/mysql`, read-only bind at `/run/secrets/mysql_root_password`); the volume's
sole user is this container; no 3313/3314/3315 listener; relay unit
`uim-option-b-3315.service` inactive; socat present.

**Row 1 — effective datadir / option-file precedence: PRELIMINARY only.** The packet
forbids substituting raw `docker cp` for the reviewed allowlist-only collector, so the file
observations below are preliminary and **the reviewed collector is still required** before
this row can pass; the `docker inspect` command-line facts are packet-permitted. Command line is `mysqld` plus seven explicit options
(`--default-time-zone=+00:00`, InnoDB, the six-mode `--sql-mode`, `--partial-revokes=OFF`,
`--event-scheduler=OFF`, `--local-infile=OFF`, `--mysqlx=OFF`) and **no**
`--datadir`/`--defaults-file`/`--defaults-extra-file`. `/etc/my.cnf` sets
`datadir=/var/lib/mysql`, socket, `secure-file-priv`, `user=mysql` and
`!includedir /etc/mysql/conf.d/`; that directory has **0 entries**; `/etc/mysql/my.cnf`
and `/etc/mysql/mysql.conf.d` are absent. The entrypoint derives `DATADIR` from
`mysqld --verbose --help` with the same arguments, so it honours the full chain; with the
chain above the effective datadir is `/var/lib/mysql` (the named volume). Residual
unknown: a user-level option file in the `mysql` process's home would also be read; the
volume contents were not inspected (host `lstat` of the volume mountpoint and `mysql`
marker returns EACCES for uid 1000, unchanged).

**Init hooks: classified.** `/docker-entrypoint-initdb.d/` exists with **0 entries**, and
the inspected entrypoint processes it only inside the `[ -z "$DATABASE_ALREADY_EXISTS" ]`
branch (first initialization). Whether a start takes that branch depends only on the
`$DATADIR/mysql` marker, which is **unverified**. A clean exit-0 prior run does not prove
the volume is initialized or intact, so hook/initialization reachability stays UNVERIFIED
until the administrator marker check passes.

**Row 2 — private bind-source identity: structurally consistent; exact equality still
owner-only.** Without printing the path: configured source is absolute, basename
`mysql-root-password`, under `$HOME`, not under the checkout or `/tmp`; host entry
present, regular file (not a symlink), mode 0600, uid 1000, one link; parent 0700 uid
1000 — matching the Option B expectations and `local-qa.py`'s expected layout. Exact
equality with the owner's independently approved expected path was not inferred.
**Cause of the 7 November STOP: undetermined.** The reviewed command was never committed
(the tracker only lists its predicates) and its attempt time was not recorded. Its
predicates include `running`, and Docker shows the container `exited` since
2026-11-07T03:04Z — but the owner also reported observing it running, so a stopped
container is one possibility, not a confirmed cause. Path mismatch, hidden-input/TTY
failure, Docker inspection failure and other predicate mismatches remain equally open.

**Isolation review (source):** PHPUnit path uses `SESSION_DRIVER=array`,
`CACHE_STORE=array`, `QUEUE_CONNECTION=sync`, `MAIL_MAILER=array`,
`BROADCAST_CONNECTION=null`; no worker/scheduler is started by any QA script; every
Feature test that writes the `documents` disk calls `Storage::fake`; `UatTestSeeder`
honours `UIM_QA_UAT_STORAGE_PATH`; `tests/TestCase.php` refuses without
`UIM_TEST_DISPOSABLE_DB` and rejects `chs_uim`/`chs_uim_test`, so a bare `phpunit` run
(phpunit.xml defaults 127.0.0.1:3306/`chs_uim_test`) cannot reach the native MariaDB
(active on 0.0.0.0:3306, datadir `/var/lib/mysql` 0700 mysql). Option B grants are
schema-scoped (`uim_local_b4d@172.30.90.1`, USAGE + one schema; verified by
`local-qa-database.php`); schema/account not yet created. **Storage gap: fixed later this
day** (see the pre-startup preparation entry above). A start cannot reach non-QA data —
the container mounts only its own volume and the read-only secret, sits on an internal
bridge, and binds neither the host datadir nor 3306 — but it **does write its own
volume** (see the pre-startup entry above); that is not a no-change operation. Shared-host note: unrelated `hilom-*` containers publish 0.0.0.0:3307/3308.

**Still blocked / owner actions:** (1) accept or reject the `docker cp`-derived option
evidence, or approve the reviewed collector; (2) administrator `lstat` of the volume root
and `mysql` marker (EACCES for uid 1000; prepared procedure below); (3) owner-only
comparison of the bind source against the approved expected path with the container
running, or acceptance of the structural evidence; (4) separate approval to start the
exact container ID again with the bounded readiness wait and the single identity/
settings query; (5) Stage 3 schema/account bootstrap; (6) Batch D remains unarmed.
Guards after this entry: `local-qa-source`, `security-audit-qa-source`,
`batch-d-preparation-source` 108/108; `fresh_qa_launcher_test.py`, `local_qa_test.py` OK.

### UI batch closeout — 11 November 2026 (offline evidence only)

The 10–11 November UI/UX batch (entries below, down to "Mobile result-toolbar Grid/List
alignment") is **source- and offline-verified, not accepted**: source 242/242, 17 offline
Chromium guards PASS, `FormRecoveryTest` 6/6, 0 of 143 compiled views fail `php -l`,
JS syntax and `git diff --check` clean. Not run: database Feature tests (including the
updated `RequestsTest` / `CommitteeRequestsTest` empty-state assertions), live-app browser
suites (`phase8-completion.mjs`, `b8-public-accessibility.mjs`, `v26-visual-parity.mjs`),
authenticated rendering. Two regressions this batch caused were found only in the live
portal by the owner (Committee Requests 500, Document Requests stuck loading) and are
fixed. Phase 8.9 remains blocked; Phase 8.10 remains pending.

### Create actions in a page-scoped quick-action dial — 11 November 2026

Owner request: Requests' New request / New offer and Committee Requests' Start a
request leave the search row / header and live in the existing `<x-quick-actions>`
dial, mounted **only on those two member pages** (app shell stays FAB-free; the
v26 source contract still holds). Items keep their gates (`createRequest`,
`createOffer`, `create` CommitteeRequest) and open the existing dialogs via
`data-open-modal`; with no permitted item the dial stays hidden (runtime behaviour).
The member layout's global "New request" item now also skips Committee Requests.
CSS re-reserves the `html.qa-on` lane (workspace layer) and hides the dial under the
filter and help sheets. `phase8-completion.mjs` (live, not run) exempts exactly those
two paths from its no-FAB check. New `quick-actions-dial.mjs` PASS 320–1280 (real
quick-actions.js + uim-confirm.js); other guards updated; source 242/242; 0 of 143
compiled views fail `php -l`. Members/Roster keep header actions.

### Regression fix: Document Requests stuck on "Loading requests…" — 11 November 2026

Inside `.results-panel` the `x-ui.lazy-section` wrapper is `display:contents` (no box),
so `ui.js`'s IntersectionObserver never reported it and the server-rendered list stayed
hidden. It was masked until the `.ui-lazy-body:not([hidden])` fix, and the earlier guard
hid it by scrolling and calling `hydrate()` manually. `observeLazySections` now hydrates
boxless sections immediately (4 lines). `search-actions-toolbar.mjs` waits for ui.js's
own reveal with no scroll or manual call: TimeoutError without the fix, PASS with it.
Source 242/242; 0 compiled-view parse failures.

### Requests actions back in the search row — 11 November 2026

Owner request: New offer / New request sit beside the search inside the tabbed results
container (Tabs → Search + actions + toolbar → results), same `createOffer` /
`createRequest` gates, no header copy. Members, Roster and Committee Requests keep header
actions. Guards updated (`search-actions-toolbar`, `request-workspace-cards`,
`mobile-analytics-filter-sheet`); source 242/242; all 143 compiled views pass `php -l`.

### Regression fix: Committee Requests HTTP 500 — 11 November 2026

`GET member/committee-requests` returned 500 (refs c366a225b6a1, 433c074bbe98,
2da445bc32db): "syntax error, unexpected end of file" in
`committee-requests/_results.blade.php`. Cause: this session's empty-state edit put
`@if(...)<x-slot:action>…</x-slot:action>@endif` on one line; Blade compiles it into PHP
that does not parse. `view:cache` only compiles, so earlier "Blade compile OK" checks
missed it. Fixed by splitting the directive and slot across lines; all 143 compiled
views now pass `php -l`. New guard `blade-inline-slot-source.test.mjs` rejects the
pattern (verified against the original line); source suite 242/242. Lesson: after Blade
edits, lint compiled views (`php artisan view:cache` then `php -l` each file), not just
compile them.

### Header actions everywhere; lazy list loading state — 11 November 2026

Source/offline only; Phase 8.9 blocked, 8.10 pending. No authorization/workflow change.

- **Actions:** Members (Add member) and Roster (Add or update roster entry) moved from
  the search container to the page header, same `@can('manageMembers', User)` gates and
  modal triggers, no duplicates. All four list pages now share one pattern: title-row
  action on desktop, full-width row under the subtitle on phones; the results container
  holds only search/filters/records/pagination. Committee Requests' Start a request stays
  gated by `@can('create', CommitteeRequest)`.
- **Lazy lists:** cause was `minHeight="12rem"` (inline on `.ui-lazy-skel`) plus an
  unlabeled bar skeleton. `x-ui.lazy-section` gained an opt-in `loading-label`: a centred
  "Loading requests…" row and the same text in its `role=status`, which `ui.js` already
  clears on hydrate. Request lists use `minHeight="10rem"` (≈ compact empty state, minimal
  shift). Server-rendered results/empty states stay in the hidden body until hydration.
  **Fixed:** inside `.results-panel` the `display:contents` rule overrode
  `.ui-lazy-body[hidden]`, so unhydrated results could show beside the placeholder; now
  `:not([hidden])`.
- **Guard:** `search-actions-toolbar.mjs` rewritten for the header contract (all four
  pages) and the loading row, including real `ui.js` (module) hydration; PASS 320–1280.
  Other guards and source suite 241/241 PASS.

### Request workspace refinement: cards, header actions, empty states, help sheet — 11 November 2026

Source/offline only; Phase 8.9 blocked, 8.10 pending. No query, policy or workflow change.

- **Header actions:** the standalone "New submission / Start a request" card is gone;
  the button sits in the Committee Requests title row, gated by
  `@can('create', CommitteeRequest)` (the card itself had no gate; the removed quick
  action used this one). Requests' New offer / New request moved from the search row
  to the title row with unchanged `createOffer` / `createRequest` gates. Phones: title
  + ⓘ, subtitle, then a full-width action row. Members/Roster keep actions in the
  search container (owner request, 10 November).
- **Request cards:** committee and document cards show reference · committee (or
  direction) · status on top, title + kind line ("Funds request · Imported", requested
  item), then a borderless metadata row (requester, submitted/draft saved, waiting
  on/assigned), then updated time + 44px Open details. Removed duplicate Committee /
  Category / Source / Direction cells; no data or labels used by Feature tests lost.
- **Empty states:** per state — No matching requests (+ Clear filters), No incoming
  requests, No outgoing requests (+ New request only with `createRequest`), No offers
  (+ New offer only with `createOffer`); committee: No matching submissions / No
  submissions yet; My Requests: No matching requests / No submissions yet; Members and
  Roster distinguish filtered vs none yet (filtered Roster copy kept for live tests).
  **Fixed bug:** the Requests empty state offered New request with no permission check
  and on the Offers tab. `RequestsTest` / `CommitteeRequestsTest` empty-state
  assertions updated to the new copy (DB-gated, not executed here).
- **My Requests:** count reads "N requests · Newest first" (no sort control there).
- **Help:** `info-popover.js` opens as the shared bottom sheet below 640px (grip, title,
  44px close, backdrop, Escape, Tab kept inside, focus return, scroll lock); desktop
  keeps the anchored popover.
- **Guard:** `request-workspace-cards.mjs` PASS at 320/375/390/430/768/1280 plus
  sheet/popover behaviour; `search-actions-toolbar.mjs` and
  `mobile-analytics-filter-sheet.mjs` updated to the header placement; source 241/241.
- **Remaining:** lazy-section skeleton keeps its inline 12rem min-height before
  hydration (inline style; the workspace layer forbids `!important`).

### Unified results layout and help disclosures — 11 November 2026

Source/offline only; Phase 8.9 blocked, 8.10 pending. No query, policy or workflow change.

- **Layout:** `.results-panel` (`workspace-reference.css`) orders Search + toolbar
  (count, sort select, Grid/List, actions) on one row → active filters ("Filtered by")
  → results → pagination. The sort-only context line is hidden because the toolbar
  carries the sort control; active filters stay. Intermediate wrappers flatten with
  `display:contents`; `async-filter.js` focuses the result count when the region
  cannot take focus. Applied to Committee Requests (member/admin), Document Requests
  (admin), Guest Requests, Members, Roster; tabbed Requests and My Requests use
  `results-panel--embedded` on `x-ui.tab-panels`, so Tabs → Search → toolbar → results
  inside the existing connected container.
- **Help:** `x-request-workflow-help` (one `x-ui.info-popover`, label prop + optional
  page slot) sits beside the page title via the new `x-page-header` `titleAside` slot
  on six request pages. Member Requests' "About — How request tabs work" card and its
  two paragraphs moved into "About requests" (Offers wording matches the query:
  offers visible to you, sent or received).
- **Kept visible:** "Grant metadata only…" privacy notice, "What happens next" lines
  in request/document detail modals and the committee request form, form
  instructions, validation, warnings, status and next actions.
- **Other fixes:** analytics "document activities" pill removed; item modals reopen on
  their tab after a save round trip (`uim-confirm.js`); labelled info control no
  longer covered by the V26 circle.
- **Guards:** `results-panel.mjs` (5 non-tabbed + tabbed fixture at 320–1280),
  `modal-reopen-after-save.mjs`; source suite 241/241.
- **Not done:** Search (grouped result cards, different pattern) and Documents
  (explorer shell) were not converted; result-card simplification (brief §5) and a
  mobile bottom-sheet presentation for info popovers were not implemented.

### QA-CHECK-001 resolved; Documents cards; short analytics series — 11 November 2026

Source/offline only. Phase 8.9 remains blocked; Phase 8.10 pending.

- **QA-CHECK-001 (all three resolved; `node --test tests/browser/*.test.mjs` 241/241):**
  - `b2-error-status-source` — **real gap.** The three-stage reviewer `<select
    name="assigned_reviewer_id">` was never added to `RestoreFormContext::FIELDS`,
    so a failed submit dropped the chosen reviewer. Added; display-only recovery,
    the server still validates eligibility (`CommitteeRequests::submitForReview`).
    `FormRecoveryTest` 6/6 (pure, `--no-configuration`).
  - `b5-public-contact-source` — **stale assertion plus a copy regression.**
    `e9d9c77` changed the form to save a draft (Project Head submits later), so
    `Saving…` is correct; the same commit dropped the duplicate-save warning.
    Restored as "Save once; if you are unsure whether it was saved, check Committee
    Requests before saving again." and the assertion now pins the draft contract.
  - `modal-reference-source` — **wording mismatch.** The single sentence was split
    into stage-specific copy; "approval is not completion" now shows on approved
    requests. The assertion pins that branch instead of the retired sentence.
- **Documents cards** (`workspace-reference.css`, `folder-card.blade.php` adds
  presentational `docs-card--shared` / `docs-card--demo` from `isShared()` /
  `CommitteeRegistry::isDemo()`): folders are icon tile + name + scope · count;
  Council Shared gold tile, DEMO / UNVERIFIED dashed and never truncated; file
  cards drop the fixed 190px floor, tint the type tile by kind, pin status to the
  foot; one column below 640px; 52px reserved for the 44px actions control. V2
  geometry in `documents-workspace-v2.css` untouched. Guard:
  `documents-cards-offline.mjs` PASS at 320/375/390/430/768/1280.
- **Analytics:** `x-ui.metric-chart` renders `columns` with ≤3 items through its
  existing horizontal list branch (month | bar | exact value, scaled to the largest
  returned count); the table is unchanged. Covered in
  `mobile-analytics-filter-sheet.mjs` (values 7/2, ratio 2/7, one-line rows).
- **Checked, no defect:** all nine `.page-search-source` blocks are consistently
  inline (none half-hoisted); the landing drawer lives outside `.site-header`, so
  inerting the header is safe, with close button/Escape/backdrop dismissal and
  focus return (source-verified; the public a11y runner needs a live app).
- **Not done / gaps:** the "oversized Documents header" from the owner screenshot
  was not identified (screenshot unavailable here; the grid's own headings are
  14px). Document-access and guest request modals have no "next step" line;
  adding one needs owner-approved per-status lifecycle copy.

### Mobile Stage A corrections: charts, period strip, filter sheet, FAB lane — 10 November 2026

Client screenshots (Requests filter popover, Analytics on a phone) drove four
targeted fixes; no business logic, workflow, policy or analytics values changed.

- **Column charts** (`.metric-chart-columns`, `workspace-reference.css` ≤767px):
  the desktop `min-height:11rem` / 7.5rem tracks / 1.8rem bars had no mobile
  override. Now the canvas follows the data: one point renders as a single
  centred 64×72px bar, two as a tight pair (84px columns, 20px gap), more share
  the row with `minmax(28px,1fr)` columns and ≤56px bars; labels/values sit 4px
  from the bar. Desktop tracks remain 120px. Values and the table are untouched.
- **Period summary** (`.analytics-period-row` ≤767px): one bordered white strip,
  the date range `white-space:nowrap`, the activity chip beneath instead of
  pushed right by `margin-left:auto`.
- **Filter sheet** (`mobile-bottom-sheets.css` + `filter-toggle.js`): below 640px
  the navbar filter panel is a bottom sheet (90dvh cap, grip, backdrop, sticky
  header and Reset/Apply, scrolling fields, 44px controls, body scroll lock, FAB
  hidden). Escape/backdrop/close preserve values. Sheet rules out-specify base,
  so `[data-collapsed]` and `[hidden]` are re-declared; this was found by
  screenshot, not by the first assertions.
- **FAB lane**: base's `html.qa-on .wrap{padding-bottom}` was overridden by the
  more specific `.wrap` padding in `v26.css`/`workspace-reference.css`, so the
  `+` covered the last card. Re-reserved at 112px desktop / 94px mobile plus
  `env(safe-area-inset-bottom)`.

Verification: new zero-network `tests/browser/mobile-analytics-filter-sheet.mjs`
**PASS** at 320/375/390/430 (sheet) and 768/1280 (popover, desktop chart canvas
unchanged); `mobile-bottom-sheets.mjs` PASS; `workspace-reference-source.test.mjs`
7/7. `workspace-reference-offline.mjs` is **flaky** on unchanged code (PASS, then
FAIL `admin-analytics: shared unboxed heading` on the next run): it reads computed
style right after a className swap, and Chromium applies media/selector-dependent
styles a frame late — the same lag the new guard settles for. The four
`node --test` failures (`b2-error-status`, `b5-public-contact`, `modal-reference`,
`v26-source-contracts`) are the pre-existing QA-CHECK-001 set in files not touched
here; their assertions are now known: `committee-requests/_actions:
assigned_reviewer_id must be recoverable`, missing
`data-confirm-pending="Submitting…"`, missing "Approved requests remain open until
the work is marked complete" copy, and `app-shell` mounting `<x-quick-actions>`.
No authenticated rendering or Phase 8.10 acceptance.

### Mobile result-toolbar Grid/List alignment — 10 November 2026

`mobile-bottom-sheets.css` below 640px previously aligned `.document-list-head`
on `baseline`. The real `x-ui.list-view-toggle` buttons are icon-only, so their
synthesised baseline is the icon's bottom edge and the toggle rendered 4px below
the count's centre in every toolbar shape. `align-items:center` alone was not
enough either: when the tools wrap (Members at 320px, toggle + Add member) the
count centred on the whole two-row tools box, 26px off.

Correction: `.document-list-tools` is `display:contents` on mobile, so the count
and toggle are items of one wrapping flex line (`align-items:center`,
`justify-content:flex-end`, count `flex:1 1 auto`); the toggle keeps `order:0`
and the other tools `order:1`, so sort/primary actions follow the toggle and wrap
beneath it. No JS reads `.document-list-tools`; desktop rules are untouched.

The offline fixture now renders icon-only `<svg class="icon">` buttons with the
component's `data-list-view-button`/`aria-label`/`title` attributes instead of
text labels, which is what exposed the gap. `node tests/browser/mobile-bottom-sheets.mjs`
**PASS**: 40 sheet layouts and four toolbar shapes (roster, requests with sort,
members with primary action, My Requests toggle outside tools) at 320/375/390/430,
0px centre delta measured in all cases, zero network. Chromium launched normally
on the owner's desktop; the earlier sandbox fatal was environment-specific.
No authenticated rendering, Phase 8.10 acceptance or QA-environment change.

### New Member reference composition — 7 November 2026

The approved New-Member reference required a create-only composition rather than
the shared member geometry. `member-modal.blade.php` now switches `panel-class`
to `member-editor-modal member-create-reference` for create only, uses the
reference caution copy, adds create-only required markers and the create photo icon.

`modal-reference.css` supplies a 960px/32px-radius ivory panel with
`public/assets/new-member-corners.svg`, 64px header icon, 38px title, 54px section
icons inside rounded cards, 44px controls, a 148×134 dashed photo preview,
eye/eye-off visibility icons and centered 158px/260px footer actions. The repeated
assignment group label is visually hidden but stays for assistive tech, and the
pending-removal state keeps a readable "Undo removal" label.

V26 already targets `#memberModal` with width 750px/radius 16px, so every create
rule uses `.uim-modal#memberModal .uim-modal-panel.member-create-reference`
(specificity tie resolved by `modal-reference.css` loading after V26). The offline
fixture now renders the real create markup, `_assignment-row` and inline picker
structure with workspace/V26 rules and asserts panel width, section icon sizes,
card radius, preview geometry, remove-control size, required markers, footer group
centering and proportions, hidden descendants and password toggling at
1440/768/390/320px. Focused source checks **4/4 PASS**; modal fixture, B3
folder-info and B4 confirmation fixtures **PASS**; dirty Pint **PASS**. No
Laravel/DB, live request, authenticated rendering or B9 acceptance.

Regression note: the create-only required markers initially wrote `Name@if(...)`
directly after a word character. Blade leaves that opener literal but still
compiles the `@endif`, so `admin/members` failed with an unmatched-endif parse
error. Markers now use `Name @if(...)` spacing; the source guard rejects any
directive glued to a word character and `php artisan view:cache` compiles all
Blade templates.

### Edit Member danger-zone layout fix — 7 November 2026

The rendered Edit Member dialog squeezed the danger copy to a character-per-line
column and stretched the panel. `.member-danger-section` was a flex row whose
second item is the delete form; the actor-password component's percentage-width
input made that form's max-content wider than the panel, leaving the copy cell at
0px. The section is now a bounded two-column grid
(`minmax(0,1fr) minmax(0,340px)`, stacked below 760px) with a grid delete form
(`min-width:0;max-width:100%`), a compact visible danger card and a full-width
delete action. No proof, confirmation, route or validation change.

Edit mode also now shares the approved section rhythm: `#memberModal`-scoped rules
beat V26's stacked section heads so edit shows icon-beside-heading cards at the
portal width (56px icons desktop, 46px mobile) instead of the old stacked layout.

Edit is measured on a second offline page that keeps the real `#memberModal` id
(and therefore V26 geometry). It renders the edit form, actor-password structure,
footer and danger zone and asserts the two-column non-overlapping layout, copy
width, bounded form, compact card height, section-head display/icon size,
create-only marker absence and scroll-reachable delete action at
1440/768/390/320px. Source checks **5/5 PASS**; modal fixture **PASS**; dirty Pint
**PASS**. No Laravel/DB, live request, authenticated rendering or B9 acceptance.

### Modal layout parity correction — 7 November 2026

Client screenshots showed the first modal pass was insufficient: the separate
Document Request and Folder Information layouts still inherited compact gray
headers/tables, and the member layout did not match the centered reference.
Reworked `modal-reference.css` geometry rather than applying artwork alone:

- Member panel maximum 980px; centered 68px icon/large heading and caution,
  rounded sections with 56px icons, larger typography/48px inputs, aligned
  assignment controls, portrait picker and centered footer actions. Visibility
  buttons reuse existing `profile-password.js`; no password values are rendered.
- Document Request preserves its actual fields/policies/recovery tab state but
  moves its title/status once into a custom header and uses larger icon tabs
  and individual summary cards. Committee Request remains a separate dossier.
- Folder Information retains all dynamic hooks, authorized actions and its
  hidden/disabled deletion/proof form, with centered heading, eight readable
  metadata cards and separate activity/action sections. No new info endpoint.
- Neutral blurred backdrop; readable shared type; hidden descendants stay hidden
  despite authored display rules. Metadata labels are 15px, values 17px.

The offline fixture now includes the real member header, Document Request header,
Folder Information inner markup, representative assignment/picker widgets, and
legacy plus workspace CSS; prior dossier-only evidence did not cover these
separate layouts. New checks cover typography, card geometry, hidden descendants,
password visibility and scroll-reachable footer alongside existing tab/focus checks.
Focused source/security checks **19/19 PASS**, expanded offline modal fixture,
existing B3 folder-info and B4 confirmation runtime fixtures **PASS**, and dirty
Pint **PASS**. Modal widths cover 1440/768/390/320px. Desktop member preview uses 1400px
height for reference comparison; shorter windows retain bounded scrolling.
Screenshots inspected at `/tmp/opencode/modal-reference-{member,document-request,folder}-*.png`.
No Laravel/DB, live requests, real writes, authenticated rendering or B9 acceptance.

### Shared modal and confirmation reference — 7 November 2026

Applied the supplied modal visual language through new last-loaded,
filemtime-versioned `public/css/modal-reference.css` and local
`public/assets/modal-corners.svg`. Shared UIM dialogs/confirmations use ivory
surfaces, green/gold corner sweeps, sage icon badges, outlined secondary actions
and green/red primary actions. Member editor gets a named/icon header and bordered
sections; Committee Request dossier retains all existing fields with icon tabs,
two-column summary groups and framed import metadata. Workspace navigation geometry
is excluded. Existing custom public overlay submission/focus ownership is unchanged.

Updated base and landing stylesheet links, member and committee-request markup,
and added four decorative icons. No routes, backend, proof, policies, modal/tab
runtime, submission or notification-result behavior changed. Existing permission
warnings (positions never grant admin privileges), unknown-outcome retry cautions,
H-risk Cancel-first order/focus and logout-only primary-first order remain.
The screenshot's generic retry/success copy is not substituted for real outcomes.

Verification: **14 focused source checks PASS**, new offline modal fixture **PASS**
at 1440/768/390/320px, existing B4 review/runtime fixture **PASS**, dirty Pint **PASS**.
The new fixture exercises actual shared confirmation/tab owners with synthetic
member/dossier records, including inactive-tab hiding, scroll-reachable form
footer, bounded panels, 44px confirmation targets, Escape and H-risk Cancel focus.
Desktop/mobile screenshots inspected under `/tmp/opencode/modal-reference-*.png`.
Allowlisted local SVG responses only; no Laravel/DB, live network, real form
submissions, authenticated portal or B9 acceptance. Full live visual acceptance
remains pending; existing success/error toast ownership is not converted to dialogs.

### Dashboard workload simplification — 7 November 2026

Removed the dashboard Committee Workload table view, show-all toggle and
committee-hiding checkboxes. All rows in the existing server-authorized dashboard
scope now render visibly, including committees with zero work. Historical saved
table/hidden settings are ignored; date filters, accessible signal summaries,
disjoint open totals and module teardown remain. Analytics and backend scope are
unchanged. Updated dashboard/partial, workload module, B3 synthetic fixture and
the existing AdminAnalyticsTest presentation expectations; added
`dashboard-workload-source.test.mjs`.

Focused source checks **5/5 PASS**, B3 offline navigation/runtime fixture **PASS**,
dirty Pint **PASS**. Database-backed AdminAnalyticsTest was not executed (separate
authorization remains required). No app/DB, authenticated browser or B9 acceptance
run; runtime acceptance remains pending.

### Login replacement reference — 7 November 2026

Replaced the former green glass-panel login treatment with the supplied ivory
split-card composition, green/gold outer waves, architectural campus watermark,
green heading accents and icon-only password visibility control. Mobile hides
the decorative aside and keeps the form within an ivory card with bottom waves.
Existing POST action, CSRF, errors, autocomplete, Google redirect, password-toggle
script and local/testing-only demo-account gate remain unchanged.

Changed `resources/views/auth/login.blade.php`, the login-scoped rules in
`public/css/selected-reworks.css`, added `public/assets/login-{waves,campus}.svg`,
updated `selected-reworks-source.test.mjs` and added `login-reference-offline.mjs`.
Source checks **7/7 PASS**; offline browser fixture **PASS** at
1440/1024/768/390/320px, including 44px controls, keyboard order, visibility state,
white input backgrounds and empty-form invalidity. Inspected desktop/mobile
screenshots at `/tmp/opencode/login-redesign-{1440,390}.png`. No Laravel/DB boot,
live network, authentication, OAuth/demo submissions or B9 execution. Campus art
is authored SVG, not the reference's campus photograph; live visual acceptance
and authentication acceptance remain pending.

### Leadership screenshot-fidelity follow-up — 7 November 2026

Reworked Advisers and Higher Executives with the shared illustrated sage canvas,
shaded campus/foliage artwork, ivory/green framed portraits, adviser ribbon,
dimensional role badges and Contact controls. Removed the bare header wireframe
and separated the introduction from the artwork. Existing published-data renderer
and recipient hooks remain unchanged. Fixed inherited absolute Contact positioning
that obscured roles and corrected mobile executive-row selector specificity.

Focused leadership/committee source guards **8/8 PASS**. Offline leadership browser
fixture **PASS** at 1440/1024/768/390/320px, including contact/role non-overlap,
44px targets and no page overflow. Desktop and mobile screenshots inspected at
`/tmp/opencode/leadership-landing-{1440,390}.png`; fixtures use committed public
images with allowlisted in-memory responses only. No app/DB boot, live network,
submissions or B9 execution; published-content visual acceptance remains pending.

### Committee screenshot fidelity follow-up — 7 November 2026

Second correction replaces the bare building outline with authored local SVG
artwork: layered sage waves, shaded campus/foliage, document illustration and
head-card foliage/sweeps. Shared styling applies to CFIM/CHEAR/CADS, preserves
existing identities/contact/request hooks, and softens portrait edges without
editing source photographs. Fixed the legacy mobile Contact grid-column rule
creating an unintended second column inside member details. Added explicit
single-column/card-bound checks and artwork-reuse checks for all three panels.
Focused source tests **7/7 PASS**; offline browser fixture **PASS** at
1440/1024/768/390/320px with allowlisted committed assets and no live network,
Laravel, database or submissions. Desktop/mobile screenshots were inspected;
this remains synthetic visual evidence, not published-content or B9 acceptance.

Updated only `public/css/landing-reference.css` to bring all featured committee
panels closer to the latest supplied screenshot: wider overview/request column,
larger committee logos, sans-serif head names, framed head portrait, illustrated
green request banner and taller three-column member cards. Existing responsive
stacking, published identities and contact/request owners remain unchanged.
Other landing regions and existing uncommitted work were preserved. No checks or
rendered browser runs in this small CSS-only follow-up; visual acceptance remains
pending. This does not authorize or complete B9 execution.

## Landing leadership and committee reference refresh — 7 November 2026

**IMPLEMENTED — PENDING RENDERED VISUAL ACCEPTANCE.** The supplied adviser/exec
and committee references now lead the two corresponding landing-page regions.

- Leadership uses a large serif section title, subtle campus line-art/wave canvas,
  one featured adviser card with portrait ribbon and prominent Contact action, and
  separate higher-executive portrait/role/contact cards. At desktop the adviser is
  the wide first card; tablet/mobile layouts adapt without horizontal overflow.
- Featured committees use the open overview + head composition, a prominent green
  request banner before the member directory, full member cards, and restrained
  campus/wave accents. Existing published committee/leader records, stable image
  handling, request destinations, `data-contact` recipient IDs and contact-modal
  ownership are unchanged; no identities or image assets were invented.
- Focused source guards passed **6/6**. `committee-landing.mjs` and the new
  `leadership-landing.mjs` passed with synthetic published data at
  1440/1024/768/390/320px, including identity/contact checks, no page overflow,
  contact target bounds and no JavaScript errors/network. Existing anonymous B8,
  login-reference and B5 contact-visual browser regressions passed again.
  Screenshots were inspected at `/tmp/opencode/leadership-landing-{1440,390}.png`
  and `/tmp/opencode/committee-landing-{1440,390}.png`.
- These are synthetic/anonymous visual fixtures; current published-content imagery,
  actual contact interactions, authenticated SQA/UAT and complete Phase 8 acceptance
  remain pending. No backend, routes, roles, storage, policy, database, contact
  submission, credential, deployment, commit or push changes.

Changed for this continuation: `resources/views/uim-alternative.blade.php`,
`public/css/landing-reference.css`, `tests/browser/committee-landing-source.test.mjs`,
`tests/browser/committee-landing.mjs`, new `tests/browser/leadership-landing-source.test.mjs`,
new `tests/browser/leadership-landing.mjs`, and this tracker.

## B9 acceptance readiness — 7 November 2026

**ACCEPTANCE PREPARATION COMPLETE — EXECUTION PENDING APPROVAL.** No B9 runtime,
authenticated, database, storage, service or migration operation was performed.

Current implementation states remain: B1a/B1b through B7 implemented pending full
SQA/UAT; B8's approved accessibility scope implemented pending full SQA/UAT; the
landing/login/contact/committee visual work is implemented pending rendered
acceptance; the shared-template HTTP 500 is fixed. Other B8 proposals are deferred.
B9 has not started. This section does not accept Phase 8 or production readiness.

### Acceptance checklist (runtime evidence pending)

**Frontend and UI/UX**

- [ ] Login, password visibility/validation, session-expiry and logout with synthetic
  roles; OAuth/provider behavior only in the approved sandbox.
- [ ] Published landing content, committee identity/rosters, request/contact links and
  draft-versus-published separation at approved widths; no private draft leakage.
- [ ] Contact modal focus/inert/keyboard/viewport behavior, one POST, linked 422
  recovery, queued acknowledgement, and unknown-outcome no-replay with a mail sink.
- [ ] Member/admin navigation, role-appropriate surfaces, committee switching,
  notifications, partial/full navigation, Back/Forward and surviving focus.
- [ ] Document/folder create, upload, search/filter/sort, grid/list, properties,
  versioning, shares, archive/restore and policy-denial behavior in both portals.
- [ ] Forms, submitter values, confirmations, pending/loading state, validation
  recovery, committed-pending and unknown outcomes, including safe secret/file handling.
- [ ] Portal layout/accessibility at 320/360/390/768/899/900/901/1024/1440px; 44px
  controls, contrast/forced colors, zoom/reflow, keyboard and screen reader, reduced
  motion, no clipping or page overflow.
- [ ] Real browser Back/Forward and persisted BFCache restoration; distinguish a
  `pageshow.persisted` return from reload. Confirm no protected POST replay or stale
  proof after restoration.

**Backend and security**

- [ ] Authenticated role/policy matrix, active-session changes, cross-committee and
  object-ID denial, CSRF and safe 403/404 behavior.
- [ ] Document/CMS upload bytes, private storage, validation and effect ordering;
  rollback preserves old/referenced bytes, while committed cleanup failures warn and
  never invite replay. Include the B7 published-image-retention scenario.
- [ ] Duplicate submissions and uncertain outcomes: one active dispatch, no automatic
  replay, and deliberate second creation remains distinct.
- [ ] Database-backed Feature tests on an accepted isolated MySQL target; verify actual
  transaction, audit/history, constraints, permissions and per-case isolation.
- [ ] Workflow, grants, notifications and queued mail semantics; queue acknowledgement
  is not delivery, and fakes are not real provider acceptance.
- [ ] Error status/copy, validation, rollback and storage-fault behavior for known
  noncommit, committed-pending and ambiguous outcomes.

### Existing safe evidence and QA readiness

- Source/offline checks in this readiness pass: **113 Node checks**, **14 isolated
  Python launcher tests**, and **33 pure PHP source tests / 356 assertions** passed.
  They did not boot Laravel, open PDO, read private inputs or launch infrastructure.
- The immediately preceding Phase 8 checkpoint also ran the B1–B8 synthetic browser
  fixtures, the anonymous login/landing checks, **18 pure PHP tests / 78 assertions**,
  PHP/JS syntax, scoped Pint, `git diff --check` and the frontend build. These are
  source/synthetic evidence, not authenticated portal or persistence acceptance.
  `b1-history-integration.mjs` was **INCONCLUSIVE**: it observed reload, not BFCache.
- Safe to run without special infrastructure: existing `node --test` source guards,
  explicitly pure PHPUnit/Python tests in their documented isolated modes, zero-network
  synthetic browser fixtures and the frontend build. Avoid rerunning passing batches
  without a scoped reason.
- Gated: every Feature/HTTP/DB test; `scripts/qa/local-qa.sh` runtime modes; all default
  PHPUnit/browser suites; authenticated member/admin browsers; UAT seed/serve/reset;
  storage-fault injection; migrations; and real mail/queue effects. `test-phpunit.sh`
  performs `migrate:fresh` and fixture setup. Browser smoke/full suites include
  database setup/reset. The responsive UAT audit requires an existing guarded server
  and private synthetic-role login material; it was not run.
- `BatchDProtectedActionsTest.php` remains **unarmed**: its `createApplication()` always
  refuses before app boot. The current per-case schema/application harness is not
  integrated into the runner. The source inventory is 27 methods / 51 intended cases,
  not executed test evidence. Never bypass the refusal, add it to the Batch A runner or
  use a default/reset suite.

### Concrete prerequisites and next execution order

> **11 November 2026 owner decision (top of this file):** items 1–3 (Option B startup-safety, existing-target start and 3315 relay) are superseded and were never passed; the fresh 3316 environment replaces them for Phase 8.9. Items 4–7 remain as written; using the 3316 environment for them needs the Phase 8.10 owner decisions listed there.

1. **Stage N startup-safety/readiness is blocked.** The latest consolidated evidence
   records the selected local QA container as stopped; host `lstat` of the candidate
   MySQL data marker returned EACCES. Effective datadir/includes and image/baked init
   hooks remain unverified. No startup, relay, DB connection or private-state access
   is authorized here. A marker-only administrator check has been prepared but is not
   sufficient by itself to clear effective-config/hooks safety.
2. Obtain a separately approved, independently reviewed, metadata-only method for an
   already-authorized operator to establish the target/volume marker, effective
   MySQL option-file chain and init-hook presence without reading private contents,
   secrets or logs. If that cannot be established safely, Stage N remains blocked.
3. Only after that evidence, request separate exact approval for any existing-target
   startup and fixed 3315 transport/readiness/isolation verification. The prior probe
   success is not a standing relay approval; no SQL/authentication is implied.
4. Then separately review/authorize the exact schema/account/grant setup, reviewed
   52-migration baseline, and audit-ledger migration. The narrow fresh launcher currently
   refuses `apply-baseline` because no external approval verifier/issuer is integrated.
5. Independently review and integrate the per-case Batch D application/schema harness
   while preserving its preboot refusal. Only then request one exact Feature selection:
   `tests/Feature/BatchDProtectedActionsTest.php` (27 methods / 51 intended cases) on
   the accepted target, with isolated storage, fixtures, grants, lock and rollback plan.
6. After database evidence, run separately approved Phase 8 Feature selections,
   including the Phase8 workspace selection and focused B6 `DocumentWorkflowTest`, B7
   `PublishingTest`, B5 `ContactTest`, and error/load-state checks. `PublishingTest`
   has image/draft coverage but no dedicated Feature assertion of a published old
   image remaining readable across draft replace/remove and rollback; include that
   acceptance case in the reviewed test plan.
7. Finally request separate approval for the synthetic role-based portal/browser matrix
   (including `tests/browser/accessibility-responsive.mjs` and Documents/workflow cases),
   storage fault injection, real BFCache capture, and owner sign-off. Do not use the
   historical 3313 acceptance commands as current authority or invoke broad reset
   scripts.

**Precise next approval requested:** none is assumed by this preparation. The next
bounded proposal should be for the reviewed administrator-assisted metadata-only
startup-safety observation in item 2—not a container start, relay, credential access,
SQL, migration, Feature run or authenticated browser. That observation must not be
represented as complete transport/database acceptance. Each later mutation and test
category needs its own exact target, selection, expected effects, rollback and approval.

### Phase 8.9 final startup-safety checks — owner-reported STOP, 7 November 2026

> **Superseded 11 November 2026 (owner decision, top of this file):** no longer on the active Phase 8.9 path. Content kept as historical evidence; results stay exactly as recorded and were never passed.

| Check | Current status | Evidence / limitation |
| --- | --- | --- |
| 1. Effective MySQL datadir and option-file precedence | **UNVERIFIED** | No reviewed effective-configuration collector or new effective-config evidence. Configured candidate paths and empty include directories do not establish the full precedence chain. |
| 2. Private bind-source identity | **STOP / UNVERIFIED** | Owner reports manually executing the previously reviewed comparison command and receiving exactly `STOP: bind-source verification unavailable or mismatched.` No specific failing condition or numeric exit status was supplied. |

**Evidence attribution:** the owner previously reported the existing QA container
running, matching container/network/volume identities, a present nonsymlink MySQL
initialization marker, no unexpected writable-layer changes, and zero entries in
the configuration-include and entrypoint-init directories. These are owner-reported
observations, not independently revalidated here. They do not resolve either remaining
check or supersede historical snapshots with a new agent runtime observation.

**What the STOP establishes:** the comparison did not produce a PASS. The reviewed
command deliberately maps input/TTY exceptions, Docker failure/timeout, metadata
parsing failures and any predicate mismatch to the same message. Its predicates
include exact container ID, running state, two mounts, expected named data volume,
one read-only secret bind and exact source-path equality. Thus STOP is not evidence
that the private source path specifically mismatched, that a secret was invalid,
or that the container stopped. Hidden-input unavailability/invalid input, inspection
failure, metadata/state/mount mismatch and source-path mismatch remain possibilities,
not diagnosed causes. No failing branch can be identified from this message alone.

**Existing documentation can clarify expectations, not the result:** the master
runbook's handoff and Option B creation documentation establish intended resource
identities and private-input handling. The startup-safety packet explicitly says
the marker procedure does not pin the second bind source; historical mount counts,
read-only flags and resource matches do not independently prove source equality.
Historical running/stopped snapshots also cannot establish state at the manual
attempt. No reviewed evidence identifies which branch failed. The comparison checks
configured source-path equality, not inode identity, secret contents or mounted bytes.

**Smallest next action:** owner-only review of the already-approved creation record
and whether an independently documented expected source was available and entered
as requested, without disclosing the path or contents. Do not infer the expected
source from current inspection. If that review cannot clarify the result, retain
STOP and request separate owner approval to prepare/review a bounded, stage-labelled,
boolean-only diagnostic replacement; execution would require separate explicit
approval. Do not rerun the opaque command, expose raw diagnostics, repair anything,
or expand into effective-config/runtime investigation under this documentation task.

Only this tracker was updated. No Docker/MySQL/privileged commands, verification
rerun, private-path/content inspection, service/container changes, SQL, migrations,
QA runners or other diagnostics were performed. **Phase 8.9 remains incomplete;
startup-safety acceptance remains blocked.** Historical evidence below is preserved.

### Phase 8.9 startup-safety packet — prepared, not authorized

> **Superseded 11 November 2026 (owner decision, top of this file):** no longer on the active Phase 8.9 path. Content kept as historical evidence; results stay exactly as recorded and were never passed.

**Historical state reconciliation:** the fresh-QA plan's “created/never-started” and
the master handoff's “last reported running” refer to earlier snapshots. The progress
tracker records a later approved start/relay feasibility observation where the exact
container was running, then a subsequent selected-field inspection on 6 November where
that same target was `exited`, `running=false`, restart count 0, exit code 0 and
`OOMKilled=false`. The relay was stopped after its bounded probe. These are time-bound
historical observations only; there is **no current container-state observation** from
this B9 preparation. Do not repeat “running” or “stopped” as a fact about the present.

**Evidence already available:** the stopped container's command and `/etc/my.cnf` were
previously inspected read-only; the entrypoint checks `[ -d "$DATADIR/mysql" ]` and
then runs initialization and `/docker-entrypoint-initdb.d/*` when that directory is
absent. The inspected config sets `/var/lib/mysql` and includes `/etc/mysql/conf.d`,
but the effective include chain was not established. Later `docker diff` showed no
selected writable-layer changes in config/hook paths, but cannot reveal image-baked
files. Nonrecursive host `lstat` of the volume root and candidate `mysql` marker
returned EACCES. The prior relay experiment's resource equality is historical; it did
not authenticate MySQL or establish current isolation.

**Proposed commands for independent review (not executed):** use the exact immutable
container/network IDs and volume name already recorded in this tracker. Do not replace
the ID with a name lookup or print `.Config.Env`, mount source paths, process environment,
logs, or file contents. Every Docker call is bounded and read-only:

```bash
set -euo pipefail
C='264d81d10e5243c62ca74e4167389039e126dfde24fd95b069fb9f1205a613cd'
V='uim-mysql-local-b4d-20261106-data'
N='a4498be70c367c1dcd09f607d2721d63d45b246ff7044c56329525c1139ab4cf'
D=(/usr/bin/timeout 10s /usr/bin/docker --host unix:///var/run/docker.sock)

"${D[@]}" info --format '{{json .ID}}'
"${D[@]}" container inspect --format \
'{"id":{{json .Id}},"name":{{json .Name}},"status":{{json .State.Status}},"running":{{json .State.Running}},"restarts":{{json .RestartCount}},"started_at":{{json .State.StartedAt}},"finished_at":{{json .State.FinishedAt}},"exit_code":{{json .State.ExitCode}},"oom":{{json .State.OOMKilled}},"configured_image":{{json .Config.Image}},"image_id":{{json .Image}},"entrypoint":{{json .Config.Entrypoint}},"command":{{json .Config.Cmd}},"labels":{{json .Config.Labels}},"network_mode":{{json .HostConfig.NetworkMode}},"privileged":{{json .HostConfig.Privileged}},"restart_policy":{{json .HostConfig.RestartPolicy}},"memory":{{json .HostConfig.Memory}},"memory_swap":{{json .HostConfig.MemorySwap}},"nano_cpus":{{json .HostConfig.NanoCpus}},"pids_limit":{{json .HostConfig.PidsLimit}},"requested_ports":{{json .HostConfig.PortBindings}},"runtime_ports":{{json .NetworkSettings.Ports}},"mounts":[{{range $i,$m := .Mounts}}{{if $i}},{{end}}{"type":{{json $m.Type}},"name":{{json $m.Name}},"destination":{{json $m.Destination}},"rw":{{json $m.RW}}}{{end}}],"networks":{{json .NetworkSettings.Networks}}}' \
"$C"
I=$("${D[@]}" container inspect --format '{{.Image}}' "$C")
"${D[@]}" image inspect --format \
'{"id":{{json .Id}},"repo_digests":{{json .RepoDigests}},"os":{{json .Os}},"architecture":{{json .Architecture}}}' \
"$I"
"${D[@]}" volume inspect --format \
'{"name":{{json .Name}},"driver":{{json .Driver}},"created_at":{{json .CreatedAt}},"labels":{{json .Labels}}}' "$V"
"${D[@]}" network inspect --format \
'{"id":{{json .Id}},"name":{{json .Name}},"driver":{{json .Driver}},"internal":{{json .Internal}},"ipv6":{{json .EnableIPv6}},"ipam":{{json .IPAM.Config}},"labels":{{json .Labels}},"containers":{{json .Containers}}}' \
"$N"
"${D[@]}" container ls --all --filter "volume=$V" --format '{{.ID}} {{.Names}} {{.State}}'
/usr/bin/ss -H -ltn 'sport = :3315'
/usr/bin/ip -j -4 route get 172.30.90.2
"${D[@]}" container diff "$C" | /usr/bin/awk \
'$2 ~ /^\/(etc\/my\.cnf|etc\/mysql|docker-entrypoint-initdb\.d|usr\/local\/bin\/docker-entrypoint\.sh)(\/|$)/ {found=1} END {print "selected_config_or_hook_diff=" (found ? "present" : "none")}'
```

Expected selected outputs: recorded daemon and exact container ID/name/image digest and
observed lifecycle state (do not assume it is still `exited`); configured ports versus
runtime ports; only the approved mount destinations/types/modes; exact internal
network identity/subnet and attached endpoints; the exact volume name/driver/creation
metadata and sole container user; no unexpected 3315 listener; route source and selected
config/hook writable-layer diff boolean. The existing bounded Python `lstat` procedure
under “Administrator-assisted startup safety — procedure prepared” later in this tracker
checks the exact volume root and candidate marker, emitting only type/containment/UID/GID/
mode or sanitized refusal. Any identity/configuration drift,
additional mount/volume user, external network attachment, listener, route mismatch,
marker symlink/absence/EACCES, or command failure is STOP; do not retry or repair.
For the read-only root-secret bind, verify its source against the independently approved
private expected path in-memory and report only a match boolean; never print the source
or read the file. The existing marker procedure checks the data-volume source but does
not pin this second bind source. If a sanitized comparison method/expected value is not
available without private-state access, STOP rather than infer it from mount count.

These metadata commands do **not** reveal effective option-file precedence or image-baked
hook contents. There is no existing independently reviewed, allowlist-only collector for
those. Do not substitute raw `docker cp`, `docker export`, `cat`, `docker exec`, or a
helper container: they may expose private config/data or alter the environment. Before
the packet can pass startup safety, an independent reviewer must approve a narrowly
scoped method that derives only `datadir`, include-chain, startup-init directives and
hook-presence/effect status without emitting unrelated values or reading DB contents.
If a verified marker makes the exact inspected entrypoint's initialization branch
unreachable, record that condition; otherwise hook effects require separate review.

**Minimum read-only administrator observations, in this order:**

1. Revalidate the exact recorded container and volume identities, lifecycle, image,
   labels, sole volume use, mount source/target and mount count. Read only selected
   Docker metadata; never inspect process environments or logs.
2. Establish effective datadir and option-file include/precedence using a reviewed
   allowlist-only method. Report only relevant nonsecret directives and source-file
   metadata; do not dump config files or values outside the allowlist. If the effective
   datadir cannot be established, STOP before inspecting a guessed marker path.
3. With existing authorized host access, `lstat` the exact volume root and the
   effective datadir's `mysql` marker without following symlinks. Return only type,
   containment, owner/mode metadata and sanitized error class. Require a real directory
   at the expected contained path; absent, symlinked, inaccessible or mismatched state
   is STOP.
4. Establish whether the exact image/container has entrypoint init hooks and classify
   their startup condition from the inspected entrypoint: if the verified marker makes
   the initialization branch unreachable, record that; otherwise hook effects must be
   safely reviewed before any start. Also check for effective-config startup hooks.
   Use metadata-only inventory first. If relevant effects cannot be established without
   reading unapproved content, STOP; do not infer safety from `docker diff` alone.
5. Recheck selected network/resource facts: exact internal network and membership,
   configured versus native port publication, mounts, sole volume user, resource and
   privilege settings, and current relevant host listener/route observations. Do not
   infer a live relay or use a historical snapshot as a current PASS.

The existing tracker procedure provides a bounded selected-field Docker/`lstat`
candidate for container/volume identity and the configured marker path; it is **not**
a complete effective-config/hook verifier, and its prior `lstat` failed with EACCES.
No existing safe method was established for items 2 and 4. Do not execute the candidate,
read private volume/config contents, use a helper container, change permissions,
start/stop/recreate resources, run SQL, launch a service, or retry an ambiguous
observation under this packet.

**Approval boundary:** before any administrator runs even this read-only packet, obtain
separate owner authorization naming the exact existing target, the administrator's
already-authorized access method, the reviewed nonsecret config/hook metadata method,
bounded output, and stop conditions. This is not authorization for startup or relay.
If safe effective-config/hook evidence cannot be obtained, remain blocked. Only after
all observations pass may a new, separate owner approval request cover one exact
startup/readiness/Stage N transport operation; DB/bootstrap/migration/Feature/browser
approvals remain later independent gates.

## B8 accessibility scope — 7 November 2026

**B8 ACCESSIBILITY SCOPE — IMPLEMENTED, PENDING FULL SQA/UAT.** This completion
covers only the owner-approved touch-target, actual contrast, and 320px/common-mobile
overflow checks. It does not resolve the other originally proposed B8 items.

- Fixed reproduced landing-page targets: the visible brand and focused skip link,
  mobile drawer brand/email links, carousel slide controls, committee Contact
  buttons, and Back to Top now expose at least 44×44px hit areas. Carousel dots
  wrap on tablet/mobile so their enlarged targets do not create page overflow.
- No text contrast failures or page-level horizontal overflow were found in the
  tested public landing/login pages. No landing, login, contact-modal or committee
  visual redesign was replaced; adjustments are limited to hit-area geometry.
- Focused browser regression `b8-public-accessibility.mjs` passed at 320/360/390px
  for anonymous `/` and `/login`: visible landing controls and opened drawer meet
  44×44px, axe `color-contrast` reports no violations, no page overflow, no JS
  errors, and zero non-GET requests. External GETs were blocked. Existing
  `login-reference.mjs`, `committee-landing.mjs`, and `b5-contact-visual.mjs`
  regressions also passed (login 320/390/768/1024/1448, committee 320/390/768/
  1024/1440, contact 320/375/768/1280). JS syntax and scoped `git diff --check`
  passed.
- The responsive checks are anonymous/synthetic; no authenticated member/admin
  portal content was inspected. Authenticated SQA/UAT, device/screen-reader and
  forced-colors acceptance remain separate. Database-backed tests, B7 storage
  fault testing, and actual BFCache verification also remain separate pending QA.
- Deferred by the approved scope: Folder ZIP/data handling, timeout values, no-JS
  alternatives, search autofocus, and broad optional polish. No backend, schema,
  migration, Docker, deployment, credentials, commit or push changes.

Changed for B8: `resources/views/uim-alternative.blade.php`,
`public/css/landing-reference.css`, `tests/browser/b8-public-accessibility.mjs`
and this tracker. B6 and B7 completion entries remain intact below.

## B7 completion — 7 November 2026

**B7 — IMPLEMENTED, PENDING FULL SQA/UAT.** The approved scope from updated
UXC-016/022 is implemented without roster identity remapping or unrelated CMS
publication behavior changes.

- Replacing/removing a draft image now checks every saved draft and published
  content payload before deleting the old `uim/` file. Shared assets, including
  images still used by the live publication, remain intact. Cleanup exceptions
  no longer turn an already-saved draft change into an unqualified failed action;
  the response warns that the previous file could not be cleaned up and says not
  to repeat the change. Upload/remove copy distinguishes draft updates from
  publication. No new migration, media backfill, or storage redesign.
- CMS committee-member and navigation row add/remove/reorder now marks the
  owning form dirty, participates in the existing leave warning, and keeps the
  dirty flag through submit until navigation rather than clearing it before the
  server response. Structural removals expose an inline Undo that restores the
  unsaved row and focus. Notifications identify changes as unsaved; they do not
  claim persistence. Existing committee identity/photo-slot binding is unchanged.
- Focused checks: `b7-cms-source.test.mjs` passed **3/3**; the isolated
  `UimContentTest::test_media_reference_search_keeps_nested_draft_or_published_assets`
  passed **1 test / 5 assertions**. PHP syntax, JS syntax, targeted Pint and
  scoped `git diff --check` passed. Running the whole `UimContentTest.php` in
  isolation passed 4 tests but 3 existing default-content tests refused through
  `IsolatedQaContactProvider`; no application/DB tests were run.
- Authenticated CMS SQA/UAT, actual storage and failure/rollback behavior,
  published URL comparison, database-backed Feature coverage, and actual
  BFCache verification remain separately pending. No concrete source blocker is
  known; cleanup behavior under live storage/database faults remains an
  acceptance gate, not a verified pass.

Changed for B7: `app/Http/Controllers/Admin/ImageController.php`,
`app/Services/UimContent.php`, `public/js/ui.js`,
`public/js/pages/committee-rows.js`, `public/js/pages/navigation-rows.js`,
`tests/Unit/UimContentTest.php`, `tests/browser/b7-cms-source.test.mjs` and this
tracker. Existing landing, login, contact-modal and committee landing redesigns
were not modified.

## Landing committee-section reference — 7 November 2026

**IMPLEMENTED — PENDING RENDERED VISUAL ACCEPTANCE.** The three featured landing
committee panels now follow the supplied CFIM reference while the separate
directory and request/contact workflows remain unchanged.

- Replaced the three-person preview plus collapsed “View committee” disclosure
  with a direct overview/head layout, complete visible roster grid and existing
  request action. Panels show the committee mark/name/blurb/fact chips, a styled
  head identity/contact card, a member-section heading/count, and portrait/name/
  position/contact cards for every published member. The responsive roster falls
  from three to two to one column with narrow-screen fitting at 320px.
- Reused existing published committee/member/head data, contact recipient IDs,
  contact-open hooks and `internalRequestTarget()` links. No placeholder identities,
  backend/route/auth changes, form regeneration, external assets or dependencies.
  Added only inline decorative SVG/icon markup and scoped landing CSS.
- `committee-landing-source.test.mjs` passed **3/3**. New zero-network
  `committee-landing.mjs` exercised the production renderer and stylesheet with
  synthetic data at 1440/1024/768/390/320px: complete roster count, no disclosure,
  valid recipient IDs/request route, escaped identity text and no horizontal page
  overflow or JS errors. Screenshots inspected in `/tmp/opencode/committee-landing-*.png`.
  Rendered published-data acceptance remains pending.

## Contact modal recheck with current landing skin — 6 November 2026

**Contact modal visual redesign — IMPLEMENTED — PENDING FULL SQA/UAT.**
Overall B5 completion status is unchanged. The requested ivory panel, envelope/
plane illustration, icon-labelled responsive fields, 5,000-character counter,
delivery notice, Cancel/Send controls and reduced-motion treatment already exist;
no production or backend rewrite was needed on this continuation.

- Updated `tests/browser/b5-contact-visual.mjs` to load the later
  `landing-reference.css` in production cascade order, and assert mobile internal
  scrolling, Cancel with zero POSTs, focus return and dynamic person/council
  recipient selection. Added a matching cascade source guard in
  `tests/browser/b5-public-contact-source.test.mjs`.
- **7/7 focused B5 source checks passed**, as did `b5-public-contact.mjs` and
  `b5-contact-visual.mjs` at 1280/768/375/320px, with zero real network requests.
  Coverage includes linked errors/help, mocked success, keyboard viewport sizing,
  trap/inert/Escape/return, pending duplicate blocking, unknown-outcome no replay,
  and normal/reduced-motion screenshots. Blade/PHP compilation, JS syntax and
  scoped whitespace checks passed. No real contact submission or mail delivery,
  device keyboard, authenticated SQA/UAT or broader landing acceptance is claimed.
- Only the two test files and this tracker changed in this pass. No implementation
  blockers; no B6, migration, Docker/deployment, credential, commit or push work.

## Login image-reference redesign — 6 November 2026

**IMPLEMENTED — PENDING FULL SQA/UAT.** The supplied login image supersedes the
older gallery's Institutional skin, not authentication or any other page design.

- `auth/login.blade.php` and the existing login-only selectors in
  `public/css/selected-reworks.css` now render a centered, rounded ivory/green
  split card, soft canvas arcs, larger typography, icon-prefixed white inputs,
  pill Show/Hide control, green login action, outlined Google action and a static
  CSS glass-workspace illustration. The approved seal remains unchanged.
- Mobile stacks the form before the green panel; the decorative glass card
  hides on narrow phones. No fixed-height clipping or new external asset/library.
  POST action/CSRF, old email, error and other-device notices, required fields,
  Google route and password-toggle semantics are unchanged. Local test accounts
  remain in a separate panel below, only in local/testing with the existing
  `demo.shortcuts === true` guard; no password or sample account is prefilled.
- Seven `selected-reworks-source.test.mjs` checks passed. New anonymous,
  GET-only `tests/browser/login-reference.mjs` passed at 1448/1024/768/390/320px:
  HTTP 200, layout bounds/stacking, 44px controls, keyboard order, Show/Hide/ARIA,
  white password-field background and native invalid-form recovery; no JS errors
  or login submissions. Normal/reduced-motion screenshots were inspected in
  `/tmp/opencode/login-reference-*.png`. Blade/PHP syntax, both browser-script
  syntax checks and scoped whitespace checks passed.
- The existing gated `selected-reworks.mjs` retains its approval/auth boundaries;
  only its obsolete login-gallery comparisons were replaced with the new card,
  background and white-field assertions. That authenticated audit was not run.
  Real credentials, OAuth, demo sign-in and authenticated SQA/UAT remain untested.
  No backend, database, deployment, migration, credential, commit or push changes.

## HTTP 500 fix and contact visual refresh — 6 November 2026

**Contact modal visual redesign — IMPLEMENTED — PENDING FULL SQA/UAT.**
Overall B5 remains **IMPLEMENTED, PENDING FULL SQA/UAT**. This work does not
start or change B6, and does not extend any backend/QA authorization.

### Shared-template HTTP 500

- Latest Laravel error at 12:19:52 identified `components/toast.blade.php`:
  unexpected end of file, expecting `elseif`, `else` or `endif`. Mixing an inline
  `@php(...)` before a later block `@php` confused Blade's raw-PHP extraction and
  produced invalid compiled PHP in the shared layout component.
- The fix only consolidates the toast's three initial values into one block
  before markup. Persistent committed-pending warnings, complete field errors,
  recovery metadata and dismissal controls remain intact. No configuration,
  cache clearing, security middleware or backend workflow was changed.
- Pure `ToastBladeTest` reproduced the parse error before the fix and now tests
  no-flash rendering, persistent pending warnings and all error/recovery output.
  It uses vendor autoload/`--no-configuration`, no app boot or database.

### Contact presentation

- The public contact modal now follows the supplied reference: centered 24px
  rounded ivory shell, neutral dark backdrop, bold heading, green eyebrow,
  decorative inline SVG envelope/plane, white rounded form panel, icon labels,
  pale-green queued-delivery information and right-aligned Cancel/Send actions.
- Desktop fields use two columns; mobile stacks labels and full-width buttons.
  The illustration hides below 768px. Internal scrolling, 44px close control,
  visible focus rings and lightweight opacity/transform transitions are scoped
  to `#contactModal`; reduced motion removes translation. Closed/fading-out
  contact content is inert immediately. Request overlay presentation is unchanged.
- The counter and field help use the actual backend message limit of **5,000**
  characters (minimum 10), not the illustration's 2,000. Existing recipient-ID
  selection and readonly recipient display remain dynamic. Described-by help
  survives linked validation errors and their cleanup; success resets the counter.
- Contact sizing now follows visualViewport height and offset, including a
  230px simulated keyboard viewport; it no longer imposes a 240px minimum that
  can exceed the available space. Tab trapping, background inert, Escape priority,
  opener focus, scroll restoration, pending/duplicate guards, CSRF header, one POST,
  known-failure recovery and uncertain-outcome no-replay behavior are retained.
  No backend, endpoint, mail semantics or browser storage was added or changed.

### Verification and boundaries

- **214/214 source tests passed**; pure `ToastBladeTest` + `FormRecoveryTest`
  **9 tests / 27 assertions passed**. Scoped Pint, PHP syntax, three changed
  Blade/PHP compilation checks (without component rendering), inline B5 JavaScript
  parse, new fixture syntax and scoped whitespace checks passed.
- Existing zero-network `b1-submit-runtime`, `b1-drawer-focus`,
  `b2-error-persistence`, `b2-form-recovery`, `b3-navigation-runtime`,
  `b4-confirm-review` and `b5-public-contact` passed. New
  `b5-contact-visual.mjs` exercises authored markup/CSS and the real B5 owner at
  1280/768/375/320px: scrolling, counter, focus trap/return, error/help links,
  synthetic success, keyboard viewport, close controls and reduced motion.
- Existing local port 8000: anonymous `/` and `/login` returned **HTTP 200**;
  `/member/dashboard` and `/admin/dashboard` returned expected **302** redirects.
  Actual public contact opening/closing passed at 1280px and 320px with no JS
  errors. The public browser check hydrated authored deferred sections through
  `UIMLazy`, blocked all non-GET requests and performed no authentication or form
  submission. Screenshots were inspected in `/tmp/opencode/contact-*.png`.
- Authenticated portal pages, real contact POST/mail/session effects, database
  Feature tests, real device keyboard behavior and actual BFCache remain unverified,
  separately gated acceptance work—not implementation blockers. No migration,
  dependency, Docker, deployment, credential, commit or push operation occurred.

Changed files: `resources/views/components/toast.blade.php`,
`resources/views/components/icon.blade.php`, `resources/views/uim-alternative.blade.php`,
`tests/Unit/ToastBladeTest.php`, `tests/browser/b5-contact-visual.mjs`,
`tests/browser/b5-public-contact-source.test.mjs`, `AGENTS.md`,
`docs/FRONTEND-CONVENTIONS.md`, `docs/agents/frontend.md` and this tracker.

## B6 completion — 6 November 2026

**B6 — IMPLEMENTED, PENDING FULL SQA/UAT.** Updated-plan UXC-023/028 document
effect-order scope is implemented; account provisioning reconciliation remains
deferred by the unresolved A5 policy, and DR/contact create changes were not
separately approved. No operation-key migration or general idempotency contract
was added.

- New-draft-from-rejected uploads now re-read the source under the upload
  transaction, recheck `copyFromRejected` and same-committee eligibility, and
  only then store file bytes. The `copied` activity/status-history link is
  written in the same transaction as the draft, initial version and upload
  activity. Failed/partial storage candidates are tracked before the write.
  Cleanup requires a callback failure and confirmed rollback on the original
  inactive PDO. Commit/rollback/connection-inspection uncertainty preserves bytes;
  cleanup failure asks for attention and a Documents check, never blind replay.
  Nested rollback candidates require owning-caller reconciliation. Crashes and
  uncertain outcomes can leave candidates: no DB/filesystem atomicity or universal
  orphan-free guarantee is claimed.
- The copy notification waits for the outermost commit and is best-effort: queue,
  notification and exception-reporting failures cannot turn a committed draft
  into an apparent failure or trigger file deletion. No delivery guarantee is
  claimed. The previous separate `recordCopy()` path is gone.
- The member create-account form now tells operators to refresh Members before
  retrying a lost response because the account may already exist. Account
  provisioning itself remains multi-step pending A5; no provisioning policy or
  controller transaction was changed.
- Ordinary draft/copy duplicate UI dispatch stays covered by B1/B1b. Intentional
  second creation remains distinct from an uncertain retry; no body-hash
  deduplication, operation-key table or migration was introduced.
- No new image assets or decorative motion were specified for B6, so none were
  added. No other backend workflow, schema, Docker, deployment or credential
  change was made.

Verification (offline/source only): all **212 source tests** passed, including
`b6-effect-order-source.test.mjs` and the updated `upload-copy-order.test.mjs`.
Pure `DocumentUploadFailureTest` plus existing `FormRecoveryTest` passed
**14 tests / 63 assertions**, with no app boot, SQL or real storage. Synthetic
failure coverage includes partial-write rollback, rollback failure, changed/active
PDO, inspection failure, nested ownership and cleanup false/exception outcomes.
The source guards and partial-write/cleanup tests were observed failing before
their corresponding safety fixes. Prepared Feature coverage in
`DocumentWorkflowTest.php` includes provenance/version/file assertions,
cross-committee/non-rejected denials, stale-source recheck and distinct intentional
second creation; it was not executed. Seven zero-network runtime fixtures passed:
`b1-submit-runtime`, `b1-drawer-focus`, `b1-upload-confirm-integration`,
`b2-form-recovery`, `b3-navigation-runtime`, `b4-confirm-review` and
`b5-public-contact`. Scoped Pint, four PHP syntax checks, member-modal Blade/PHP
syntax without component rendering, and `git diff --check` passed. No build or
live browser run was needed for this backend-effect-order batch.
Authenticated SQA/UAT, real HTTP/session/storage effects, actual
fault/race/notification delivery acceptance and persisted BFCache remain
separately gated. B7 completion is recorded at the start of this tracker.

Changed files for B6: `app/Services/DocumentWorkflow.php`,
`app/Http/Controllers/Member/DocumentController.php`,
`resources/views/admin/member-modal.blade.php`,
`tests/Feature/DocumentWorkflowTest.php`, `tests/Unit/DocumentUploadFailureTest.php`,
`tests/browser/b6-effect-order-source.test.mjs`,
`tests/browser/upload-copy-order.test.mjs`, `AGENTS.md`,
`docs/FRONTEND-CONVENTIONS.md`, `docs/agents/security-and-gotchas.md` and this tracker.
The existing `StoreDocumentRequest` extension/MIME/size and source-ID validation
remain unchanged; authorization and the locked source recheck are not delegated
to its existence rule. No new invariant is enforced solely by documentation.

## B5 completion — 6 November 2026

**B5 — IMPLEMENTED, PENDING FULL SQA/UAT.** Updated-plan UXC-013/014 and the
dormant UXC-015 copy are implemented; this does not start B6 or assert Phase 8
or backend B4/security completion.

- The public contact overlay now has bounded modal ownership: Tab/Shift+Tab stay
  inside the active panel, the background is inert, Escape closes only the top
  owner (a shared confirmation above it is left untouched), focus returns to the
  actual contact opener, and the document scroll lock is restored. The panel
  tracks `visualViewport` height so the fields and submit button stay reachable
  above a virtual keyboard. A stable visually-hidden dialog label names the
  dialog in both form and success states; the success heading receives focus.
- Contact submission now has one async owner and one POST. The known-failure path
  (4xx) releases the shared B1 busy guard through `uim:submit-safe-to-retry`;
  422 responses preserve all values, render linked field errors, set
  `aria-invalid`/`aria-describedby` and focus the first invalid field. A pending,
  duplicate or already-unknown attempt cannot dispatch another request. Network,
  timeout, parse and 5xx outcomes are treated as uncertain: the page shows a
  reload-first message, keeps the guard closed and never auto-retries. No values
  are written to browser storage.
- The server acknowledgement and success copy say the message is **queued for
  delivery**, not delivered or answered. The expired-session preset no longer
  promises retained entries: it says entries were not saved and files must be
  re-attached. Dormant generated request fields keep associated labels, but no
  request-overlay opener was added or revived.
- The member committee-request form now states **Nothing was saved** on validation
  failure, links each server field error, keeps the existing submission key for a
  corrected retry, and its confirmation asks for one submission and points to
  Committee Requests before retrying an uncertain save.
- No new image assets or decorative motion were specified for B5, so none were
  added. No backend workflow, policy, route, schema, Docker, deployment or
  credential change was made. UXC-024 (no-JS/blocked-module full alternatives)
  remains a separate P2 degradation decision; this batch does not add routes or
  native contact POST behaviour.

Verification (offline/source only): the full **208-test** source suite passed;
`b5-public-contact.mjs` passed the extracted real runtime block for trap/inert/
return, nested-confirmation Escape, 422 preservation/focus, duplicate blocking,
queued success and unknown-outcome reload-first behaviour with zero writes.
Existing `b1-submit-runtime`, `b1-drawer-focus`, `b2-form-recovery`,
`b3-navigation-runtime` and `b4-confirm-review` fixtures passed. Blade compile for
both changed views, inline landing JS syntax check, `php -l`, scoped Pint and
tracked diff checks passed. The `ContactTest` acknowledgement expectation and the
opt-in live `contact-flow.mjs` mock were updated to the queued copy; neither was
executed because database-backed Feature tests and live SQA remain separately
gated. Authenticated SQA/UAT, real HTTP/session/storage effects, database-backed
Feature tests and persisted BFCache remain separately gated.

## B4 completion — 6 November 2026

**B4 — IMPLEMENTED, PENDING FULL SQA/UAT.** Updated-plan UXC-008/009/010/012/027
are implemented; this does not assert Phase 8 or backend B4/security completion.

- The shared confirmation owner now reviews the exact current target/record,
  selected action/destination, permitted recipient count and expiry, keeps
  native submitter/CSRF/method/proof semantics, re-reviews a changed payload
  instead of dispatching stale choices, and never renders secret/proof values.
  High-risk actions start on Cancel; `data-confirm-pending` labels the confirmed
  action. A detached/stale form cannot submit through the review.
- Administrator scope, workflow authorities, member edit/create/delete and roster
  add/update/deactivate show named consequences. The no-op administrator save
  explicitly warns that the current session is still revoked; that behavior is
  unchanged. Personal-folder archive/delete disclose placement-removal and that
  restoration is currently unavailable; no restore or fake Undo was added.
- Document archive is named **Archive** in card, list and detail; the destructive
  warning, proof and history-retention copy remain. Share/grant/workflow dialogs
  name the target, count and expiry and state that approval, delivery and receipt
  are separate. Guest retry copy distinguishes a failed attempt from an uncertain
  submission.
- Routine reversible actions no longer interrupt with a modal: folder creation,
  personal rename, CMS draft save, metadata-only document edits (a restriction
  change still confirms), comments/clarification, due date, secretariat remarks,
  member profile metadata and same-DOM tab switches. Assignment removal stays
  local with Undo before Save; after Save the server rechecks persisted state.
- No backend policy/service/migration, Docker, deployment or credential change
  was made. The only controller edits expose an existing personal-folder flag for
  copy and shorten an archive flash message.

Verification (offline/source only): **all available offline Chromium fixtures**
(B1/B2/B3/B4 and protected-action controls) ran; B1 history remains
`INCONCLUSIVE` because real BFCache was restored by reload. `b4-confirm-review.mjs`
covers submitter-specific review, stale-choice reconfirmation, delta-only member
save and reciprocal focus; `b4-copy-source.test.mjs` and the full **204-test**
source suite passed; `FormRecoveryTest` (6 tests/17 assertions), JS/PHP syntax,
Blade compile, scoped Pint and tracked diff checks passed. Authenticated SQA/UAT,
real HTTP/storage/session effects and persisted BFCache remain separately gated.

## B3 completion — 6 November 2026

**B3 — IMPLEMENTED, PENDING FULL SQA/UAT.** Updated-plan UXC-007/011/026 are
implemented; this does not start UI/UX B4 or assert Phase 8 completion.

- Direct and same-shell partial entry now initialize the member assignment editor,
  dashboard/analytics workloads and embedded Committee Request dossiers through
  the existing scoped registry. Existing assignment Add/Remove/Undo, monotonic
  indices, disabled controls and server persisted comparison are preserved.
  Repeated initialization is idempotent; parsed scripts are never executed.
- Portal replacement disposes owned resources first, then uses the existing
  results-updated event for detached modal cleanup. Workload external listeners
  abort on disposal; dossier reads abort and blobs revoke on switch/close/detach.
  Late detached/stale responses cannot update the new content. Full shell-boundary
  navigation and B2-established field focus remain intact.
- Folder Information resets metadata/actions/proof/targets before reads and after
  failures/close, sequences responses and cancels detached owners. Clipboard denial
  and unavailability have visible feedback. Delete uses a static server-rendered
  shared proof form, CSRF and the existing native confirmed submission path, enabled
  only for the current authorized target. Menu/JSON affordances now mirror the
  controller's existing `manage` authority and the service's non-root constraint.
  No policy/service or mutation workflow was changed.
- The authorized roster toolbar exposes **Add or update roster entry** for both
  empty and populated lists. The existing upsert/deactivation form is unchanged;
  empty-state guidance no longer depends on the unmounted Quick Actions/FAB.

Verification: **14 focused offline Chromium fixtures passed** (4 new B3, 6 B1,
3 B2 and the existing protected-action controls fixture); **41 focused source/
fake-XHR tests**, **6 B2 pure PHP Unit tests / 17 assertions**, scoped Pint and
the Vite build passed. Sixteen JS syntax checks, PHP controller syntax and scoped
tracked-file diff checks passed. The roster fixture covers keyboard open/Cancel/focus
return at 320/768/1440 in empty/table/card states (9 cases) with zero writes. The navigation fixture
covers direct vs partial entry and two away/back rounds for each module. Dossier
and folder fixtures use controlled read promises to exercise stale/close/detach,
blob revocation, clipboard errors and required proof serialization.

Existing source guards were retargeted to the extracted editor without removing
their assertions. The obsolete folder `delete`-policy assertion now enforces the
actual `manage` plus non-root gate. Build has the optional `fontaine` notice only;
no dependency was added. Authenticated portal rendering, real HTTP/proof/storage
effects, backend database tests, full SQA/UAT and actual persisted BFCache remain
unverified and separately gated. These are acceptance work, not identified B3
implementation blockers. No live QA, schema, Docker, credentials, deployment,
commit or push operations were performed. No B4 work was started.

Exact changed-file inventory: [B3 implementation work](b3-implementation-work.md).

## B2 completion — 6 November 2026

**IMPLEMENTED — PENDING FULL SQA/UAT.** This supersedes the historical B2 partial
entry below. The four remaining implementation requirements are now covered:

- Record/form-scoped recovery for Document, Folder, Document Request, Committee
  Request and Guest Request dialogs and the member profile. The web middleware
  verifies the submitted context against the request; the existing page module
  pattern matches exactly one rendered record/operation. Only allowlisted safe
  values and selections return. Existing modal/tab owners reopen the form and its
  error tab. Hidden persisted state, proof/passwords, tokens and files are not
  restored; file reselection is explicit. Upload metadata no longer borrows another
  document form's unscoped old input; approve/decline recovery is operation-scoped.
- Complete persistent summaries now link to invalid controls, with `aria-invalid`,
  retained inline descriptions and first-invalid focus. The single summary moves
  inside its owning modal; explicit dismissal also works after content replacement.
- All five existing pending-effects redirect paths use the owning service result
  to render persistent **Saved — cleanup needs attention. Do not repeat this change.**
  warnings, rather than generic success toasts or failures. No text inference of
  commit status or changes to protected transactions/services.
- Safe status-specific 409/413 HTML/JSON; conservative write-side 503 copy and
  safe numeric Retry-After preservation. Support references and escaped messages
  remain. Documents non-OK/missing-fragment responses retain the prior results with
  one explicit unavailable/stale alert, never fabricated empty-folder success.

Verification: **6 pure PHP Unit tests / 17 assertions**, **3 B2 real-script offline
Chromium fixtures**, **6 existing B1 offline Chromium fixtures**, **38 focused
source/fake-XHR regressions**, scoped Pint, 11 JS/7 PHP syntax checks and the Vite
build passed. Build emitted only the optional `fontaine` fallback notice; no
dependency was installed. The obsolete fabricated-empty Documents source assertion
was replaced by server-fragment-only/fail-closed assertions and behavioral coverage.
The new `ErrorPagesTest` HTML/JSON cases are prepared but **not run**: that Feature
file uses RefreshDatabase and requires separately authorized QA infrastructure.

No identified B2 implementation blocker remains. Authenticated HTTP/session/storage,
rendered portal SQA/UAT and actual persisted BFCache remain unverified; these are
acceptance work, not a reason to label this implementation partial. B1 guards,
unknown-upload no-replay and proof boundaries remain intact. Generic unused timer
compatibility limitations remain unchanged. No B3, live QA, schema, Docker,
credentials, deployment, commit or push work was performed. Exact changed-file
inventory and scoped work notes: [B2 implementation work](b2-implementation-work.md).

## B2 durable error summary — partial

**PARTIAL — B2 remains incomplete.** Existing server validation summaries retain
their full error list and no longer migrate into truncated timed notifications or
auto-dismiss. Their existing explicit dismiss control remains. The real-script
offline Chromium fixture `tests/browser/b2-error-persistence.mjs` failed before
the change and passes with a long multi-error summary after 12 seconds. This is
not authenticated portal or accessibility acceptance.

Still required by B2: record-scoped old-input/dialog/tab restoration without proof
or file restoration; field links, associations and first-error focus; explicit
committed-pending warning classification; status-specific safe 409/413/503
HTML/JSON and unavailable Documents states. These require owning-form and
error-boundary integration; the current change does not assert them implemented.
Do not proceed to B3. Authenticated browser, HTTP/storage and full SQA/UAT remain
pending. Existing B1 upload no-replay and proof boundaries were not changed.

## B1a/B1b upload safety correction

**IMPLEMENTED FOR IDENTIFIED ACTIVE PATHS — PENDING FULL SQA/UAT.** Member
`copy_from` lookup, existing policy authorization and same-committee check now
precede `uploadDraft`; the copy audit still follows draft creation. The upload
controller and `DocumentWorkflow::uploadDraft()` were reviewed: folder-related
422 checks occur before storage/create, and no explicit 422 after creation was
found in the inspected copy-audit method. Other failures after a committed draft
remain possible and must not be interpreted as no write. No server-side atomicity
or idempotency is claimed.

The uploader treats **all 422 responses as unknown**, since no explicit no-write
response contract is established. It blocks replay and asks the user to check
Documents. Only locally established pre-send setup failure restores controls.
Offline source ordering and fake-XHR regressions passed; the real-script Chromium
fixture verified pre-send recovery and unknown 422 blocking. Six other B1 fixtures
and six selected-reworks source guards passed. The GET-only history fixture again
reloaded rather than restoring BFCache, so actual BFCache is **unverified**.

A focused database-backed cross-committee Feature regression is prepared in
`tests/Feature/DocumentWorkflowTest.php` but **not run**: a separately authorized
QA target and runner preflight are required. PHP syntax and scoped Pint checks
passed. Authenticated browser, real HTTP/storage and full SQA/UAT remain pending.
Generic confirmed-link and synchronous callback timers remain documented unused
compatibility limitations, not claimed removed. Do not proceed to B2 automatically.

## B1a/B1b implementation closure review — blocked

**INCOMPLETE — active upload safety defect identified; do not proceed to B2.**
`public/js/pages/upload.js` treats every HTTP 422 as a definitive no-write failure,
emits safe-to-retry and restores controls. However the active member upload path
in `app/Http/Controllers/Member/DocumentController.php:349-359` calls
`DocumentWorkflow::uploadDraft()` before the `copy_from` committee check, which
can abort with 422. `app/Services/DocumentWorkflow.php:34-68` creates the draft in
its transaction and returns after it; there is no encompassing transaction shown
in that controller method. Thus status 422 alone does not establish no write, and
a manual retry after that response can create a duplicate draft. This is a source
finding, not an executed reproduction or a claim that a particular account can
reach the cross-committee case. The active copy-from UI is in
`resources/views/documents/_detail-modal.blade.php` and `_upload-modal.blade.php`.
The current synthetic 422 recovery test does not distinguish pre-write validation
from a post-write 422. Remediation requires a separately scoped implementation;
do not infer authorization to change backend workflow from this closure review.

Offline verification: six B1 synthetic Chromium fixtures passed, as did seven
upload no-replay cases and six selected-reworks source guards. JavaScript syntax
checks passed. The GET-only real-history fixture returned by reload, not persisted
BFCache: actual BFCache is **unverified**, not passed or failed. No authenticated
portal, real HTTP/storage, database or full SQA/UAT acceptance is established.
Retain the generic confirmed-link/synchronous-callback timer compatibility
limitations documented below; no active caller was identified in the scoped search.
No Phase 8 completion is claimed.

## B1a referenced forms continuation

Referenced `data-confirm-form` controls now use the same attempt-scoped native
form dispatch as `data-confirm` forms, including invalid-event handling, pending
and duplicate guards and owner settlement. An associated submit/image trigger is
passed to `requestSubmit()`; other triggers retain no-submitter semantics. The
offline real-script `b1-referenced-form.mjs` checks validation, external submitter
serialization, pending dismissal, duplicate prevention, matching settlement and
stale-token refusal; the pending test failed before this change and passed after.

Timer-path inventory, scoped to `resources/views` and `public/js`: the only
`UIMConfirm.open` caller is the active local-only editor-tabs switch, which reports
`local-complete`; no actual `data-confirm-form` or `<a ... data-confirm>` usage
was found. Referenced forms remain supported compatibility behavior. Confirmed
links and unspecified synchronous callbacks retain the existing generic timer as
unused compatibility paths; keep pending explicit compatibility review rather
than silently remove or describe navigation as success. Dynamically constructed
or external callers outside this search are not ruled out.

The GET-only history fixture again navigated and returned by reload, not persisted
BFCache; actual BFCache remains **unverified**. Synthetic Chromium tests do not
establish authenticated portal, server, storage or SQA/UAT acceptance. B1a/B1b
is not claimed fully implemented: generic compatibility paths and full runtime
acceptance remain open. Do not proceed to B2.

## B1a timer and history continuation

**PARTIAL — not fully implemented or accepted.** The editor-tabs owner explicitly
returns `local-complete` after its synchronous local tab switch; confirmation now
closes on that signal instead of its generic timer. This does not indicate server
success. Generic synchronous callbacks have no completion contract. Confirmed
links hand navigation to the browser, not a verifiable server outcome, and the
`data-confirm-form` referenced-form branch still uses a timer; no current Blade
use was found. Safely replacing that branch requires routing it through the same
attempt-scoped form lifecycle, including its target's submitter/validation and
owner settlement, not assuming `requestSubmit()` means success.

`b1-history-integration.mjs` performed real Chromium navigation and Back using a
loopback GET-only fixture; it observed a history reload, not a persisted BFCache
restoration, so BFCache assertions are **inconclusive**. No authenticated or
production write was made. Existing B1 fixtures, seven upload regressions and six
selected-reworks source guards passed; the explicit local-completion regression
failed before the change and passed after. Synthetic persisted-event coverage is
not actual BFCache acceptance. Authenticated portal/HTTP/SQA/UAT remain unverified.

## B1a/B1b attempt-scoped recovery

**PARTIAL — not fully implemented or accepted.** The shared UI guard and native
confirmation now use the same per-submission object for owner-reported safe
settlement. The owner captures `form._uimSubmitAttempt` during submission and
supplies it as `detail.attempt` on the bubbling safe-to-retry event. Wrong-form,
missing and stale tokens do not clear a newer guard. Matching settlement clears
both guards, including after a BFCache return, without replay. Upload setup/422
recovery passes its captured attempt; unknown upload outcomes remain guarded.
The Chromium fixture exercises matching, foreign-form, stale and post-BFCache
settlement using real scripts; its matching case failed before implementation.
Referenced-form and non-form synchronous callback timer paths remain unchanged;
they have no owner completion signal. Actual browser navigation/BFCache and
authenticated HTTP/SQA/UAT remain unverified. Do not proceed to B2.

## B1a/B1b owner recovery continuation

**PARTIAL — not implemented or accepted.** `ui.js` records original busy/loading
state for the submit controls it changes, including external associated controls.
The upload owner emits `uim:submit-safe-to-retry` on pre-send setup failure or a
422 response; the guard then restores those controls without enabling controls
that were originally disabled. Unknown upload outcomes do not emit the event or
clear the shared busy guard. No automatic replay is added. The real-script upload
fixture exposed an external control left disabled on 422 before the fix and passes
afterward. Existing B1 Chromium fixtures, seven upload cases and six selected
source guards passed offline; these are not authenticated portal acceptance.

Remaining: the event does not settle the native confirmation's pending guard;
owner-reported native cancellation/failure and its integration tests are not yet
implemented. Referenced-form and synchronous callback timer paths remain. The
editor-tabs `UIMConfirm.open` caller performs a synchronous local tab switch, not
an HTTP write; upload is the identified promise-owning confirmed XHR path.
Actual navigation/BFCache and authenticated HTTP/SQA/UAT remain unverified.

## B1a native pending guard continuation

**PARTIAL — not implemented or accepted.** Ordinary `data-confirm` forms now
retain the confirmation and block repeat submission after the confirmed attempt,
instead of closing on the generic timer. Native constraint failure still closes
the confirmation; the upload XHR promise retains its existing owner contract.
On persisted `pageshow`, the native dialog reports an unknown result and can be
closed, but the form remains guarded; no write is replayed. Neither the attempted
submission nor BFCache is evidence of browser handoff or server success.

The new zero-network synthetic Chromium fixture `b1-native-integration.mjs` loads
the actual confirmation and UI scripts and checks pre-dispatch cancellation,
invalid revalidation, external submitter data, a prevented submission of unknown
ownership, pending dismissal/duplicate protection and synthetic persisted
`pageshow`. Its pending assertion failed before the change and passed afterward.
This is not actual navigation or authenticated acceptance.

**Remaining:** there is no owner-facing definitive cancellation/failure contract
or safe native-form control restoration, and no actual navigation or BFCache
integration evidence. An unreported prevented submission remains pending; after
BFCache its form remains unavailable in that document. Referenced-form/non-form
callbacks retain their separate timer path. Authenticated browser, HTTP and full
SQA/UAT remain required; do not proceed to B2.

## B1a native validation continuation

**PARTIAL — B1a/B1b is not implemented or accepted.** For a confirmed form,
`uim-confirm.js` now observes native `invalid` events during the repeated
`requestSubmit()` and closes the confirmation immediately on that definitive
validation failure, rather than waiting for its generic dispatch timer. The
existing one-shot confirmation flag is still cleared. The synthetic Chromium
regression in `b1-confirm-pending.mjs` failed before this change and passes
afterward. This does not establish navigation or server success.

Native navigation handoff, unreported asynchronous owners, definitive owner
cancellation, shared control recovery and BFCache remain unresolved. In
particular a synthetic `pageshow` following a prevented submission is not proof
that an unknown write did not happen; it must not unlock that operation. The
generic timer remains for native forms and other synchronous callbacks. No new
native integration fixture or authenticated SQA/UAT is claimed.

## B1a/B1b native integration trace — still incomplete

The browser owns ordinary confirmed form navigation: `uim-confirm.js` calls
`requestSubmit()` with the original submitter, and `ui.js` marks associated
controls busy during capture. Neither the return from `requestSubmit()` nor an
unannotated prevented submit establishes a successful navigation, server success,
or cancellation. `upload.js` owns the separate XHR path and exposes its promise;
`image-picker.js` only updates preview/progress on submit. The generic referenced
form branch also calls `requestSubmit()`, but no `data-confirm-form` use was found
in `resources/views`. Filter/search submit handlers exist separately; their overlap
with every dynamically rendered confirmed form has not been established.

No native lifecycle change was made in this trace: the generic confirmation timer
and shared busy-control recovery still need an explicit, tested owner contract,
including validation, prevented events, page lifecycle and BFCache. No conclusion
that backend work is necessary is implied. The existing four B1 Chromium fixtures,
seven upload no-replay cases and six selected-reworks source guards passed offline;
syntax and scoped tracked-file diff checks passed. No new native integration test
was added. These are not authenticated portal or server-side acceptance evidence.

## B1a/B1b continuation — upload owner integration

**PARTIAL — not implemented or accepted.** The upload XHR owner now exposes its
operation to the confirmed-form callback: confirmation remains open while the XHR
is pending, 422 or setup failure returns to the form, and an unknown outcome warns
and blocks further upload dispatch in the current page. A 2xx response initiates
the existing navigation; it is not independent storage verification. No automatic
replay was added. Native navigation and other submit owners still use the legacy
timer and lack a reliable handoff/cancellation contract; general restoration and
native integration coverage remain outstanding. An unannotated prevented submit
must not be treated as cancellation or proof that no write occurred.

`tests/browser/b1-upload-confirm-integration.mjs` runs the actual confirmation,
form UI and upload scripts in synthetic Chromium with fake XHR and intercepted
network. Its pending assertion failed before integration and passed afterward;
it also checks 422 recovery and unknown-outcome replay blocking. The existing
confirmation, submitter, drawer and seven upload no-replay tests passed in this
continuation. These results do not establish authenticated browser, real HTTP,
storage or SQA/UAT acceptance. No database, backend or deployment work is authorized
by this source-only evidence. Do not proceed to B2.

## B1a continuation — validation-blocked confirmation bypass

**PARTIAL — batch remains incomplete.** `public/js/uim-confirm.js` now clears
the one-shot `data-confirmed` flag in a `finally` block after each confirmed
`requestSubmit()` attempt, including the referenced-form path. Previously,
constraint validation could prevent the submit event and leave the flag set,
allowing a later valid submit to bypass confirmation. This continuation does not
alter native submitter selection, CSRF, authorization or the existing upload and
drawer fixes. `tests/browser/b1-confirm-pending.mjs` adds an offline synthetic
Chromium regression: the invalid revalidation case failed before the change and
passes afterward. No server or real HTTP write is involved.

**Still unresolved:** native form and upload confirmation callbacks do not report
their lifecycle to the dialog; their fixed timer still closes it regardless of
outcome. Shared controls are not generally restored after prevented/failed async
submissions. Browser-native form navigation does not expose server outcome to the
originating document; an async owner must explicitly signal its own dispatch and
settlement, while native handoff must not be described as confirmed success. An
unannotated `preventDefault()` is insufficient evidence of either cancellation or
an in-flight upload, so blanket control restoration could permit duplicate writes.
The necessary owner-specific integration and complete runtime tests have not been
implemented here; no backend change is asserted necessary. Do not mark B1a/B1b
implemented or proceed to B2. Authenticated browser/integration and persistence
acceptance remain separately gated. Phase 8.9 remains blocked.

## B1a continuation — promise-returning confirmation callbacks only

**PARTIAL — B1a/B1b remains incomplete.** `public/js/uim-confirm.js` now keeps
the shared confirmation open and prevents dismissal while a callback-returned
promise is pending. A fulfilled promise closes it; rejection or a synchronous
exception shows an unknown-result warning and does not replay the callback.
This is a contract for callbacks that actually return a promise, **not** native
form or existing upload completion integration. Native form/navigation callbacks
still return no completion signal and retain the fixed timer; upload XHR still
does not signal its result to the confirmation runtime. This change therefore
does not close UXC-002 or establish the overall batch as implemented.

`tests/browser/b1-confirm-pending.mjs` runs the real modal JS in an offline
synthetic Chromium document. The pending test failed before the change and now
passes, including Escape refusal, fulfillment, rejection warning and no automatic
retry. Also reran `b1-submit-runtime.mjs`, `b1-drawer-focus.mjs`, and the seven
`upload-no-replay.test.mjs` cases: all passed. These are synthetic, not authenticated
portal, actual HTTP, database, storage or full SQA/UAT evidence. Existing upload,
submitter and drawer work was not rewritten. Files changed in this continuation:
`public/js/uim-confirm.js`, new `tests/browser/b1-confirm-pending.mjs`, and this
tracker. No backend, security, QA guard, Docker, DB or deployment changes.

**Still required:** integrate actual form and XHR dispatch/settlement without
mistaking a prevented event for a completed operation; remove native timer-driven
closure only when safe lifecycle handling is available; restore associated controls
and original disabled states after validation/prevented/definitive failure; cover
unknown outcomes and no replay across actual owning handlers, BFCache and focus.
Do not proceed to B2 or claim full implementation. Phase 8.9 remains blocked.

## B1a continuation — partial submitter and drawer corrections

**PARTIAL — B1a/B1b remains incomplete.** `public/js/ui.js` now leaves the
selected submit control enabled for native serialization, while marking it busy,
and disables other enabled associated submit controls, including external ones;
the existing form busy guard still prevents a second native submission.
`public/js/sidebar.js` defers keyboard handling while the shared modal owns focus,
so one Escape does not also close the underlying drawer. Existing upload source
and its regression test were preserved unchanged in this continuation.

New zero-network synthetic Chromium fixtures: `tests/browser/b1-submit-runtime.mjs`
checks internal/external named submitters, a synthetic CSRF field, duplicate
submission, native required validation and Enter; `tests/browser/b1-drawer-focus.mjs`
checks Escape and opener focus restoration. Both passed; their pages are synthetic,
not a rendered/authenticated application or backend acceptance. The submit fixture
manually resets controls between cases: it does **not** establish real failure or
BFCache recovery. Earlier upload-only verification remains recorded below.

Unresolved: `public/js/uim-confirm.js` still uses its fixed close timer; pending
dismissal/unknown-outcome signaling, asynchronous completion and native
validation-blocked confirmation remain uncorrected. Shared form controls can
remain disabled after a prevented or failed async submission; initially disabled
control preservation during recovery and full native action override semantics
need explicit implementation and coverage. Upload status can still be obscured by
the confirmation lifecycle. Do not label the batch implemented or proceed to B2
until those contracts and their zero-network tests are complete. Browser/SQA,
database and protected-action acceptance remain separately gated. Phase 8.9
Stage 2 remains blocked; no recovery or infrastructure action was performed.

Continuation files: `public/js/ui.js`, `public/js/sidebar.js`, the two new
synthetic test files above, `docs/FRONTEND-CONVENTIONS.md`, `AGENTS.md` and this
tracker. Other existing changes were not reverted.

## Phase 8 UI/UX B1a/B1b — partial upload safety, 6 November 2026

**PARTIAL — NOT IMPLEMENTED / NOT ACCEPTED as a complete batch.** The upload XHR
no longer automatically submits again after error, timeout, abort or an ambiguous
HTTP response. It gives an unknown-outcome warning to check Documents before an
intentional retry, distinguishes setup failure before `send()`, guards concurrent
XHRs, and labels transfer completion as waiting for the server. Existing server
authorization, CSRF fields, validation and routes were not changed; this is not
server idempotency or proof of persistence. The existing 422 path remains inline.

Files changed in this partial continuation: `public/js/pages/upload.js`,
`tests/browser/upload-no-replay.test.mjs` (new),
`tests/Feature/LoadingEffectsTest.php` (unsafe fallback assertion replaced),
`docs/FRONTEND-CONVENTIONS.md`, `AGENTS.md`, and this progress report. Other
pre-existing work, including the original audit reports and prior tracker content,
is preserved.

Verification: `node --test tests/browser/upload-no-replay.test.mjs` passed **7/7**
zero-network synthetic-DOM tests; initial tests reproduced automatic replay before
the change. `node --check public/js/pages/upload.js`, `php -n -l
tests/Feature/LoadingEffectsTest.php`, and scoped `git diff --check` passed. The
PHP Feature test was not executed: its guarded database/app boot remains separately
authorized. Synthetic event/XHR fixtures are not browser, HTTP, database or real
upload acceptance.

**Remaining B1a/B1b:** confirmation still closes by timer; shared submitter payload,
external controls, native constraint-validation and duplicate/unknown-outcome
lifecycle remain unresolved. Drawer/modal focus coordination and pending/error
accessibility still require implementation and focused real-runtime coverage. The
upload-specific guard does not solve those shared issues; current recovery does not
provide a dedicated check-Documents link and a user can retry intentionally. A real
browser must verify progress/status, CSRF/native event order, focus, 422/419/5xx,
interrupted responses and check-before-retry behavior under a separately approved
isolated fixture; HTTP/DB/storage acceptance requires independent authorization.
Do not mark the audit or batch complete. Finish B1a/B1b before proposing B2 durable
errors/status as the next UI/UX batch. Phase 8.9 Stage 2 recovery remains **BLOCKED**;
no Docker, relay, database, migration, browser-write, deployment, commit or push was
performed in this continuation.

Updated: 6 November 2026. Authority: `../UIM_OPENCODE_COMPLETE_REMAINING_WORK_MASTER.md`, read in full (484 lines, including Appendix A). This report is not an execution approval.

## Current checkpoint

**Stage 2 — BLOCKED; initialization marker inaccessible.** The owner authorized a bounded metadata-only investigation. The existing container's entrypoint checks `[ -d "$DATADIR/mysql" ]`; its `/etc/my.cnf` sets `/var/lib/mysql`, with an included configuration directory. Host metadata checks of the recorded volume path and its `mysql` marker both returned permission denied. Initialization cannot be ruled out; effective config/includes and custom image hook contents are not fully established. **No start, relay, SQL or credential access.** No resource damage inferred; no Stage 3 authority.

Repository: branch `main`, HEAD `cdb461e` (`feat(landing): add standalone council website concepts`). Extensive pre-existing tracked/untracked work is preserved. Historical handoff branch/revision and stopped-container statements are not current evidence.

## Dependency checklist

| Stage | Status | Evidence / next gate |
|---|---|---|
| Runbook and agent instructions | PASS | Entire master and Appendix A read; root AGENTS and current QA/handoff references inspected. |
| Prior Stage 2 SQL settings | PASS (prior approved observation) | One corrected local-socket SELECT passed on MySQL 8.0.45; UUID `11189543-d98b-11f1-97a2-7615e3afc9c6`; six SQL modes, UTC, InnoDB and security settings matched. No new SELECT. |
| N: guards/options/proposal | PASS (source scope) | Exact transport amendment implemented; 27 Python / 4 Node / 43 pure PHP checks pass; independent re-review READY. Historical experiment failure preserved. |
| N: live reachability/isolation | BLOCKED | Historical exact-container lifecycle mismatch confirmed. Controlled recovery preflight at 08:40:30 UTC failed to collect selected configuration fields; zero starts. Configuration/startup/isolation checks require a separately approved read-only retry before any recovery or Stage 2 activation. |
| DB: schema/accounts/grants | NOT STARTED | Depends on N; exact SQL/preflight and separate approval required. |
| DB: 52-migration baseline | NOT STARTED | Source plan exists; reconcile manifest and obtain separate execution approval. |
| DB: audit ledger | NOT STARTED | Separate migration/grants/acceptance approval; no inferred append-only runtime enforcement. |
| D: 27 methods / 51 cases | PARTIAL | Source-only finite case plan exists; bootstrap/provisioning/review and runtime results pending. Both preboot refusals remain. |
| U: synthetic role/portal acceptance | NOT STARTED | Separate isolated app/storage/population and serving/browser-write approvals needed. |
| A: independent master audit | NOT STARTED | After prerequisite stages; read-only A–K plus 12/20/20 matrices; stop at report before remediation. |
| R: approved remediation | BLOCKED | Requires audit report and distinct owner approval. |
| F: readiness handoff/sign-off | BLOCKED | Runtime evidence, independent audit, closure and owner acceptance pending; no deployment authority. |

## Source findings so far

- `scripts/qa/local-qa.py:20–29,63–78,152–192`: fixed loopback 3315/schema/user; sole internal network and DB container; exact Docker runtime publication required. A host relay alone is rejected by the unchanged runner. No silent metadata substitution is permissible.
- `scripts/qa/local-qa-database.php:36–52,64–101,143–181`: TCP loopback 3315, exact schema/UUID/version and `uim_local_b4d@172.30.90.1`; exactly USAGE plus ten schema-scoped privileges. No socket/URL transport option or wildcard account fallback.
- `scripts/qa/local-qa-batch-d.php:24–55,73–104`: finite `_c01`–`_c51` data-only plan, inherited TCP tuple and unconditional application refusal. Per-case schemas are not yet accepted by the runner/grants.
- `tests/TestCase.php:32–39,68–101,103–127,135–151`: approved-port/disposable-schema checks require uncached testing MySQL at literal `127.0.0.1`; URL/socket overrides refuse. Normal boot also provisions folders. Direct Feature invocation is not a transport experiment or safe fallback.
- Graph query ran against the existing explicit graph path without regeneration. Its broad/truncated result did not establish the QA-script contracts; direct source inspection is authoritative here.
- `docs/phase8-option-b-local-qa.md` still describes pre-startup status. Preserve its historical procedures; this consolidated report carries current-stage evidence instead of multiplying status documents.

## Changes and verification log

- This execution has created only this report; no product, test, runner, migration or security guard edits.
- Read-only discovery: `git status --short --untracked-files=normal`, `git log -1 --format='%h %s'`, `git branch --show-current` (all exit 0); explicit graph query (exit 0, truncated results); targeted file/contract reads.
- Prior observed networking: exact running container, requested loopback mapping but null runtime ports, no host 3315 listener, internal-only bridge without runtime gateway. Fresh scoped observation and option comparison follow below.
- `/usr/bin/python3 -I -B tests/Unit/local_qa_test.py`: **13 tests PASS**, exit 0. Expected refusal messages are negative-test output; no live runner operation occurs.
- `node --test tests/browser/local-qa-source.test.mjs`: **3 tests PASS**, exit 0. Text-only checks preserve strict-launcher separation, baseline guards and both Batch D refusals. No Feature discovery/app boot.
- Text-only recount: 27 Batch D test methods and original unconditional preboot refusal present. The source plan still specifies 51 cases; no runtime discovery/execution. Manifest contains 52 source entries; content/hash reconciliation remains a Stage DB preflight, not established by the count.
- Final report validation: whitespace PASS, four proposed Bash blocks pass `bash -n`, embedded probe passes Python AST parsing, manifest entry count 52 confirmed (exit 0). These are syntax/static checks only; none of the proposed relay/probe commands ran.

## Fresh Stage N configuration observations

Read-only observation on 6 November 2026; all listed Docker/host inspection commands exited 0. No credential content, TCP connection, SQL, startup/restart or networking change.

| Check | Observed |
|---|---|
| Local Docker daemon | `unix:///var/run/docker.sock`; ID `e56c273e-6898-425b-94c9-b6493afa0c67`; Engine 29.9.1; iptables backend; userland proxy enabled |
| Exact running container | `264d81d10e5243c62ca74e4167389039e126dfde24fd95b069fb9f1205a613cd`; approved name/label/image index; restart count 0 |
| Sole internal network | `a4498be70c367c1dcd09f607d2721d63d45b246ff7044c56329525c1139ab4cf`; bridge; Internal=true; IPv6=false; no driver options; only approved DB container |
| IP/runtime gateway | `172.30.90.2/28`; runtime Gateway empty. IPAM bridge address `.1` is not a container default route. |
| Requested/runtime ports | HostConfig requests only `127.0.0.1:3315 -> 3306`; runtime `3306/tcp` and `33060/tcp` both null |
| Actual host listener | `ss -H -ltnp 'sport = :3315'`: empty |
| Host route | `172.30.90.2` via `br-a4498be70c36`, source `172.30.90.1`; bridge UP with `.1/28` |
| Storage/resources | Exact sole-use local named volume, creation `2026-11-06T10:23:57+08:00`, approved label; two expected mounts, root secret read-only; 768 MiB memory/swap total, 1 CPU, 256 PIDs, restart=no, not privileged, exact server flags |
| Relay prerequisites | UID 1000; installed socat 1.8.1.3; help documents TCP4, bind/range/fork/max-children/connect-timeout; user systemd manager running; proposed unit LoadState=not-found |

Root cause is the internal-only/default-gateway publication limitation, consistent with the earlier approved diagnostic and [Moby maintainer explanation](https://github.com/moby/moby/discussions/53256#discussioncomment-19241747). No additional reproduction container was created. Earlier firewall read attempts were permission-denied; **firewall rules and actual relay reachability remain NOT VERIFIED**. A host route alone is not proof of reachability. No sudo/capability escalation is proposed.

### Four transport options

| Option | Compatibility and risks | Disposition |
|---|---|---|
| A. UID-1000 host loopback TCP relay | Preserves PHP endpoint, schema/user and upstream source `.1` intent; no Docker change/default route/new network. Current native-publication assertion still refuses. Requires separately reviewed explicit relay contract and listener/process/upstream identity checks. Any local process could attempt MySQL authentication; existing localhost trust/credential restrictions still matter. | **Selected for a 120-second, non-authenticating feasibility experiment only.** |
| B. Additional gateway-capable Docker network | Could enable native publication, but expands egress, network membership and possibly source host; violates current sole-network checks. Existing internal-network identity cannot simply be redefined as non-internal. | Reject for this bounded proposal; greater isolation change, no automatic network connect/restart. |
| C. Separate internal runner/app container | No host DB port needed, but new reviewed PHP/browser image, mounts/storage/keys, network member and different TCP/grant identities; existing host harness and sole-container guard need changes. | Possible later architecture, not the minimum change; no image/dependency/container provision now. |
| D. Unix socket / docker exec | Root socket already verified server settings but is not an approved application transport. Tests explicitly reject sockets; mounting/exporting a socket or running app tooling inside the DB image expands access and changes identity/runtime assumptions. | Not a shortcut for Feature/portal acceptance; keep only separately approved bootstrap use. |

### Guard-contract disposition — no source changes yet

Old invariant: exact native `NetworkSettings.Ports` mapping plus sole internal DB network. Docker does not realize this combination here. A successful relay probe does **not** satisfy that invariant.

Proposed future invariant, only after explicit architectural disposition and source review: require the native mappings to remain exactly unbound (and HostConfig to retain the exact original request), plus independently verify a specific UID-1000 supervised unit/executable/arguments, sole IPv4 loopback listener, exact upstream IP/source binding, unchanged DB/container/network/volume/limits, and later authenticated UUID/schema/user/grants under the shared lock. No `native OR anything-listening` fallback; no env flag to select arbitrary transport. Preserve fixed loopback 3315 and all PHP target/grant/TTY/source/lock checks. Guard adoption needs negative tests for wrong host/port/schema/user/network/container/unit/owner/executable/upstream, extra listeners, shared resources, expired/stopped relay and native-publication drift. Do not launch the runner with patched/mock metadata or bypass it for the experiment.

## Exact next approval packet: Stage N relay feasibility only

**Historical approved packet — one launch executed, then stopped; no greeting probe executed.** The owner separately approved this exact experiment. That permission does not authorize a relaunch, permanent transport or a schema stage. The commands below preserve the reviewed proposal; actual results and the next boundary are recorded at the end.

Targets:

- Existing exact DB container/network IDs above, unchanged; upstream `172.30.90.2:3306`, explicit source `172.30.90.1`.
- New transient user unit `uim-option-b-3315-probe.service`, UID 1000, bound only to `127.0.0.1:3315`, maximum lifetime 120 seconds. No enablement/autostart/restart, credentials, root privileges, persistent unit file, Docker proxy/container or external endpoint.

### Preflight (read-only, immediately before launch)

Recheck exact daemon, container/image/running state, all mounts/limits/flags, sole labelled internal network/IP, exclusive volume identity, empty listener state, route source `.1`, UID and absent unit. Reject collisions/drift; do not replace an existing unit/process or reuse another endpoint. Representative bounded commands (the complete resource comparison above remains mandatory):

```bash
/usr/bin/id -u
/usr/bin/docker --host unix:///var/run/docker.sock container inspect --format '{{.Id}} {{.State.Running}} {{json .HostConfig.PortBindings}} {{json .NetworkSettings.Ports}} {{json .NetworkSettings.Networks}}' 264d81d10e5243c62ca74e4167389039e126dfde24fd95b069fb9f1205a613cd
/usr/bin/docker --host unix:///var/run/docker.sock network inspect --format '{{.Id}} {{.Internal}} {{json .Containers}} {{json .IPAM.Config}}' a4498be70c367c1dcd09f607d2721d63d45b246ff7044c56329525c1139ab4cf
/usr/bin/ss -H -ltnp 'sport = :3315'
/usr/bin/ip -j -4 route get 172.30.90.2
/usr/bin/env -i PATH=/usr/bin:/bin XDG_RUNTIME_DIR=/run/user/1000 /usr/bin/systemctl --user show uim-option-b-3315-probe.service --property=LoadState --value
```

### One proposed launch

```bash
/usr/bin/env -i PATH=/usr/bin:/bin XDG_RUNTIME_DIR=/run/user/1000 \
  /usr/bin/systemd-run --user --unit=uim-option-b-3315-probe.service \
  --property=Type=exec --property=RuntimeMaxSec=120s \
  --property=Restart=no --property=KillMode=control-group \
  --property=TimeoutStopSec=5s --property=NoNewPrivileges=yes \
  --property=UMask=0077 --property=TasksMax=8 \
  --property=StandardInput=null --property=StandardOutput=null \
  --property=StandardError=null \
  /usr/bin/env -i PATH=/usr/bin:/bin LANG=C.UTF-8 \
  /usr/bin/socat -T 10 \
  TCP4-LISTEN:3315,bind=127.0.0.1,range=127.0.0.1/32,reuseaddr,fork,max-children=2 \
  TCP4:172.30.90.2:3306,bind=172.30.90.1,connect-timeout=3
```

No payload logging flags (`-v`, `-x`, `-r`, `-R`) or shell subprocess addresses. Unit definition/property checks and launch return code are recorded below; complete listener/process acceptance did not finish. If any property is unsupported, fail closed without stripping it or relaunching. Unit error state may be inspected via exit-code properties; no raw application/startup logs.

### Acceptance checks included in the requested experiment

1. Within 10 seconds require the exact new unit active, UID 1000, expected ExecStart, cgroup/main process and lifecycle properties. Use only selected `systemctl --user show` properties and `ss`; do not print process environments. Verify exactly one IPv4 127.0.0.1:3315 listener, no wildcard/IPv6/other-interface 3315 listener. No inference from the command text alone.
2. Make exactly one AF_INET TCP connection to loopback 3315, timeout 3 seconds per I/O and 15-second outer bound. Read at most a 4-byte header plus 4096-byte initial packet; require protocol 10 and version `8.0.45`. Print only a boolean/version, never the packet (it contains an authentication challenge). Send **no bytes**, no username/password/auth response, no SQL; close afterwards. This verifies transport/greeting, not authenticated UUID or application grants. Briefly hold the connection for a concurrent `ss` check of the relay upstream source `.1` and destination `.2:3306`.
3. Recompare exact Docker/network/volume/resource metadata; native Ports must remain null, no new network/default gateway/DNS configuration. Read-only routing metadata may be inspected; do not probe external destinations or claim a complete egress/firewall penetration test.
4. Terminate only this newly created, identity-verified unit (or let its 120-second lifetime expire); verify no listener and no relay descendants. Never stop an unrelated pre-existing unit. Explicit cleanup command, after ownership/ExecStart verification:

```bash
/usr/bin/env -i PATH=/usr/bin:/bin XDG_RUNTIME_DIR=/run/user/1000 \
  /usr/bin/systemctl --user stop uim-option-b-3315-probe.service
```

Exact proposed read-only observation and one-connection probe commands, **not run** (the probe is allowed only after all preflight/unit/listener checks pass):

```bash
/usr/bin/env -i PATH=/usr/bin:/bin XDG_RUNTIME_DIR=/run/user/1000 \
  /usr/bin/systemctl --user show uim-option-b-3315-probe.service \
  --property=ActiveState,SubState,MainPID,ControlGroup,ExecStart,Restart,RuntimeMaxUSec,KillMode,TimeoutStopUSec,NoNewPrivileges,TasksMax,ExecMainCode,ExecMainStatus
/usr/bin/ss -H -ltnp 'sport = :3315'
/usr/bin/timeout 15s /usr/bin/python3 -I -B - <<'PY'
import json
import socket
import subprocess

def receive(connection, size):
    data = bytearray()
    while len(data) < size:
        chunk = connection.recv(size - len(data))
        if not chunk:
            raise RuntimeError('Incomplete greeting')
        data.extend(chunk)
    return bytes(data)

try:
    with socket.socket(socket.AF_INET, socket.SOCK_STREAM) as connection:
        connection.settimeout(3)
        connection.connect(('127.0.0.1', 3315))  # Exactly one connect; sends no data.
        header = receive(connection, 4)
        length = int.from_bytes(header[:3], 'little')
        if header[3] != 0 or not 6 <= length <= 4096:
            raise RuntimeError('Unexpected greeting header')
        packet = receive(connection, length)
        end = packet.find(b'\0', 1)
        if packet[0] != 10 or end == -1 or packet[1:end] != b'8.0.45':
            raise RuntimeError('Unexpected protocol/version')
        result = subprocess.run(
            ['/usr/bin/ss', '-H', '-tnp', 'dst', '172.30.90.2', 'dport', '=', ':3306'],
            capture_output=True, text=True, timeout=3,
            env={'PATH': '/usr/bin:/bin', 'LANG': 'C.UTF-8'}, check=True)
        lines = result.stdout.splitlines()
        if len(lines) != 1 or '172.30.90.1:' not in lines[0] or '172.30.90.2:3306' not in lines[0]:
            raise RuntimeError('Upstream endpoint observation mismatch')
        print(json.dumps({'transport_greeting': 'PASS', 'protocol': 10,
                          'version': '8.0.45', 'upstream_socket': lines[0],
                          'authentication_or_sql': False}))
except (OSError, RuntimeError, subprocess.SubprocessError) as error:
    print(json.dumps({'transport_greeting': 'FAIL', 'error_type': type(error).__name__,
                      'raw_packet_disclosed': False, 'automatic_retry': False}))
    raise SystemExit(2)
PY
```

Observe relay process ownership through the unit's systemd cgroup/MainPID and selected `ps -o pid=,uid=,comm= -p <verified-MainPID>` metadata, not `/proc/*/environ`. Recheck listener absence and exact resource comparisons after stopping. Probe header/version does not prove server UUID; authenticated downstream identity remains a separately approved future check.

The service manager's control-group stop covers listener children, with TERM then the configured 5-second kill bound. There is no unit/file/resource deletion, reset-failed, lingering enablement, database rollback or Docker cleanup.

### Expected effects, risks and failure behavior

Opens one host-loopback listener temporarily; the single greeting probe can increment MySQL connection/aborted-connection counters or create a normal server diagnostic entry, but performs no authentication or SQL/schema/account/data mutation. No secret file is consumed. A relay forwards MySQL protocol, not authentication or authorization; same-host access remains a trusted-host limitation. Host firewall may prevent the upstream connection despite the observed route. No firewall changes, sudo, retries, alternative address, recreation or default-network fallback are authorized by this proposal.

On a launch/probe/identity mismatch, stop verification, terminate only the newly created relay if its identity is proven, preserve DB/container/network/volume and report the bounded failure. If unit identity is ambiguous, do not kill a guessed process; report and rely on its configured lifetime where established. Never blindly replay.

Even a successful experiment leaves **Stage 2 PARTIAL** until the explicit relay contract is reviewed, fail-closed source/negative tests are complete, and a separately approved supervised runtime is accepted. Do not use an expired probe listener for Stage DB. Subsequent schema/account/grant initialization, baseline, ledger, Batch D and portal operations each keep their own approval boundaries.

## Approval boundary

The two experiment, source-amendment and latest transport-only approvals have been consumed; **no relaunch, authentication or Stage 3 operation is authorized by this work**. The latest transport-only run stopped at preflight; next proposed approval is the narrow metadata diagnostic at the end of this report. Full independent master audit and four readiness verdicts remain pending; this report is progress tracking, not that audit.

## Stage N approved experiment — actual result, 6 November 2026

Owner approval: “Stage N: Loopback Relay Feasibility Test Only,” one supervised UID-1000 relay for no more than 120 seconds, at most one greeting, termination of only that new relay, no authentication/SQL or Docker changes.

| Check | Result / actual evidence |
|---|---|
| Immediate preflight | **PASS.** UID 1000; exact root-owned local Docker socket/daemon ID; exact running container/image/labels/flags/limits/mounts; sole approved internal network/IP; sole-use volume/creation timestamp; empty 3315 listener; route source `.1`; proposed unit absent. |
| Relay creation | **PASS for launch command only:** exactly one documented `systemd-run` invocation, exit 0. No property removed or command fallback. |
| Unit definition/lifecycle | Checked expected transient ExecStart, Restart=no, RuntimeMaxSec=120s, KillMode=control-group, stop grace 5s, NoNewPrivileges=yes, TasksMax=8, active/running state. |
| Listener/process acceptance | **FAIL / NOT ACCEPTED.** A listener appeared, but the combined MainPID owner/executable check refused before the listener-address/PID acceptance check and before sanitized PID/address evidence was emitted. Requested bind was `127.0.0.1:3315`; do not describe that configured address as a verified runtime result. Runtime listener UID/address acceptance remains unestablished. |
| Single greeting / upstream | **NOT RUN:** zero probe invocations and zero authentication/SQL. No transport-feasibility PASS. |
| Failure handling | **PASS.** Stopped only the new transient unit after revalidating its exact definition and InvocationID. Stop exit 0; no retry or guessed process kill. |
| Bounded termination | **PASS.** No 3315 listener; unit MainPID=0; service cgroup absent or contains no processes. Entire failed experiment plus final Docker comparison took **0.332 seconds**. |
| Docker isolation after stop | **PASS.** Exact selected container/network/volume snapshot equals preflight, including unchanged running/start/restart state, image/labels, memberships/IP/gateway, native/configured publication, DNS/extra-host settings, mounts, resources and sole volume users. MySQL remains running, restart count 0. |
| Independent post-stop observation | `systemctl --user show`: LoadState=loaded, ActiveState=failed, SubState=failed, MainPID=0; `ss` on 3315 empty; both read commands exit 0. The failed transient unit record was deliberately retained; no reset-failed, deletion or relaunch. |

The experiment's orchestrator exited **2**, not a passing connectivity result. Its reason was `Relay process owner/executable mismatch`; the probe was never reached. No credentials, private data or handshake/authentication challenge were read, printed, hashed or copied. No database DDL/DML, migration, Feature test, browser, application server, Docker mutation, Git publication or deployment occurred. A plain relay listener was briefly opened and then terminated as authorized.

### Confirmed verifier defect and evidence limits

Read-only installed-path metadata after termination shows:

```text
/usr/bin/socat -> socat1
canonical executable: /usr/bin/socat1
canonical owner: UID 0
canonical mode: 0755
```

The ad-hoc verifier compared the resolved `/proc/<MainPID>/exe` path against literal `/usr/bin/socat`. That literal-path assumption is wrong on this installation: the approved launcher path is a symlink. No executable contents or hashes were read. The compound check did not emit its individual UID/executable observations, so do not fabricate that missing per-process evidence or claim the relay's runtime ownership was fully accepted. This is a verifier compatibility defect, **not evidence of MySQL unreachability**, and not proof of connectivity either.

Smallest proposed correction for a separately approved experiment: before launching, pin the installed launcher link and root-owned non-writable canonical `/usr/bin/socat1` identity; compare the running executable's canonical path **and device/inode** against that pinned file, while still requiring runtime UID 1000 and the exact unit/argv/listener/cgroup. Emit each metadata verdict separately before refusal. Do not accept arbitrary basenames/paths or remove executable validation. No application code or QA isolation guard has been changed.

### Proposed permanent QA transport contract — not adopted

Retain literal loopback `127.0.0.1:3315`, upstream `172.30.90.2:3306`, source `172.30.90.1`, exact existing container/network/volume identities and sole internal membership. Use a specifically reviewed UID-1000 user service with a separately approved finite lifetime, no restart/autostart, exact canonical executable/arguments and no payload logging. Require the relay present for the full later approved operation; its disappearance must refuse new runner work. Retain all private-input/TTY/source/grant/shared-lock checks, then independently verify the exact UUID/schema/account/grants through that transport under separate database approval.

Native Docker ports must remain exactly null; a relay is not a native mapping. Replacing the native-publication requirement needs an explicit reviewed transport invariant with independent unit/listener/upstream observations, **not** an OR fallback, forged metadata, environment bypass or generic listening-port check. Broader firewall/egress assurances, actual grant-host behavior, session handling and continued supervised operation remain unverified. The trusted-host limitation includes same-user/root/Docker administrators and other local MySQL clients.

Required fail-closed tests before permanent adoption:

- Approved root-owned launcher symlink resolves to the pinned canonical file; reject wrong UID, canonical target/device/inode, writable/untrusted launcher/target and executable replacement.
- Reject wrong/stale/inactive/expired service, changed InvocationID, executable/argv/upstream/source binding, cgroup or ownership; missing/multiple/foreign listener processes refuse.
- Reject wildcard, IPv6, alternate-address/port or additional 3315 listeners; reject unintended native mappings and network/IP/DNS/gateway drift.
- Preserve wrong host/port/schema/user/UUID/grant rejection, shared volume/network refusal, non-TTY/unsafe private inputs and lock contention behavior; no arbitrary schemas or Batch D arming.
- Exercise isolated offline negatives first; reviewed live observation must still prove the real listener/upstream and exact process identity. Synthetic checks cannot grant runtime acceptance.

### Historical second-experiment approval packet — now executed once

**Do not adopt the permanent contract or advance to Stage 3.** The original probe unit now has a retained failed record, so the original absent-unit preflight cannot simply be replayed. No reset-failed or reuse is authorized.

Request separate approval only for the verifier's canonical-file/UID metadata correction and **one** new 120-second experiment under fresh unit name `uim-option-b-3315-probe-02.service`. All earlier targets, socat arguments, service properties and the one greeting command stay identical; only the transient unit name changes in the preflight/show/launch/stop commands. Require this new name absent before launch, preserve the first unit record, and never reset/reuse either on failure. The proposed launch is exactly:

```bash
/usr/bin/env -i PATH=/usr/bin:/bin XDG_RUNTIME_DIR=/run/user/1000 \
  /usr/bin/systemd-run --user --unit=uim-option-b-3315-probe-02.service \
  --property=Type=exec --property=RuntimeMaxSec=120s \
  --property=Restart=no --property=KillMode=control-group \
  --property=TimeoutStopSec=5s --property=NoNewPrivileges=yes \
  --property=UMask=0077 --property=TasksMax=8 \
  --property=StandardInput=null --property=StandardOutput=null \
  --property=StandardError=null \
  /usr/bin/env -i PATH=/usr/bin:/bin LANG=C.UTF-8 \
  /usr/bin/socat -T 10 \
  TCP4-LISTEN:3315,bind=127.0.0.1,range=127.0.0.1/32,reuseaddr,fork,max-children=2 \
  TCP4:172.30.90.2:3306,bind=172.30.90.1,connect-timeout=3
```

Its only proposed termination is:

```bash
/usr/bin/env -i PATH=/usr/bin:/bin XDG_RUNTIME_DIR=/run/user/1000 \
  /usr/bin/systemctl --user stop uim-option-b-3315-probe-02.service
```

The corrected observation check must validate each process identity component and record the actual listener address/UID before the sole greeting probe. Stop on any mismatch; no additional launch/authentication/SQL, security-guard edit or persistent service. This packet was subsequently explicitly approved and executed once, as recorded next. Expected effects/risks, exact DB/network/volume targets, no-secret handling, bounded termination and no-repair failure behavior were unchanged from the original packet.

## Stage N corrected experiment — PASS for feasibility only, 6 November 2026

Owner approval: “Stage N: Corrected Relay Feasibility Experiment,” exactly one new `uim-option-b-3315-probe-02.service` launch, corrected canonical/device/inode/UID observation, one greeting only after pre-probe checks, and termination. No permanent adoption, authentication, SQL, tests or QA-guard changes.

| Required check | Result / actual evidence |
|---|---|
| Fresh resource preflight | **PASS.** Exact approved daemon/container/image/labels; MySQL running, restart count 0; sole approved internal network/IP; exclusive volume, exact mounts/resources/server flags; free 3315, expected bridge route source `.1`, new unit absent. |
| Executable pin before launch | **PASS.** `/usr/bin/socat` resolves to `/usr/bin/socat1`; root-owned mode 0755 canonical regular executable; device **32**, inode **3123319**. Launcher/target ancestors checked root-owned and not group/world-writable; executable bytes/hashes not read. |
| Exactly one launch | **PASS**, exit **0**. Exact approved unit name/properties/socat arguments; no fallback, dropped property, restart or relaunch. |
| Runtime UID | **PASS.** MainPID **95290**, observed UID **1000**; real/effective/saved/filesystem UIDs all 1000. |
| Canonical executable path | **PASS.** Running `/proc/95290/exe` resolves to pinned `/usr/bin/socat1`; checked separately from UID. |
| Device/inode identity | **PASS.** Running executable device **32**, inode **3123319**, equal to prelaunch pin. Launcher/canonical-file metadata unchanged; checked separately from path. |
| Unit/arguments/ownership | **PASS.** Exact runtime argv including upstream/source binding; process belongs to `/user.slice/user-1000.slice/user@1000.service/app.slice/uim-option-b-3315-probe-02.service`. InvocationID **2bf2462c9d324f28a48c59483f19a402**; transient, no restart, 120-second maximum runtime, 5-second stop grace, control-group kill, NoNewPrivileges and TasksMax=8 verified. |
| Loopback listener | **PASS.** Exactly one observed 3315 listener at **127.0.0.1:3315**, owned by verified socat MainPID 95290 / UID 1000; no wildcard/IPv6/other-interface 3315 listener in host socket inspection. |
| Docker before greeting | **PASS.** Selected resource snapshot equal to preflight after process/listener checks and before opening the sole connection. |
| Upstream connectivity | **PASS.** During the greeting connection, `ss` observed `ESTAB 172.30.90.1:43097 -> 172.30.90.2:3306`, socat child PID **95377**, fd 5. No alternate destination or source fallback. |
| One MySQL greeting | **PASS**, probe exit **0**. Exactly one AF_INET connection; protocol **10**, version **8.0.45**, bounded header/packet receive. Probe sent **zero application bytes**; no username/password/authentication response or SQL. Raw greeting/authentication challenge was not disclosed or retained. |
| Docker during/after | **PASS.** Exact selected container/network/volume snapshots equal before/during/after: no restart/start-time change, image/label/mount/resource/volume-use drift, network membership/IP/default-gateway/DNS changes or publication change. Native ports remain null; MySQL remains running, restart count 0. |
| Termination | **PASS.** Stopped only the new definition/InvocationID-verified unit; stop exit **0**. No service cgroup processes remain; 3315 listener absent. Final unit state loaded/failed/failed, MainPID=0; failed transient record retained, not reset/reused/deleted. |

The orchestrator exited **0**. Duration from launch through the in-experiment checks was **0.228 seconds**; total including preflight, stop and final resource comparison was **0.571 seconds**, below the 120-second maximum. This proves explicit stop and process/port release, **not a 120-second expiry/failure-injection test**.

Only the ad-hoc process verifier was corrected in this execution; no application, runner, QA isolation guard, migration or test source changed. This consolidated report is the only project file updated. No tests were executed, no credentials/private data were accessed or exposed, and no SQL/schema/account/grant/ledger change, Docker mutation, application server, browser, deployment, Git staging/commit/push or automatic retry occurred. The greeting can increment normal server connection counters or produce an aborted-connection diagnostic; it is not schema/application-data DML.

### Remaining blockers / limits

- Feasibility is now demonstrated; **permanent transport and Stage 2 isolation acceptance are not**. No relay is currently listening; the unchanged runner still rejects absent native Docker publication.
- The greeting identifies a protocol/version, not authenticated server UUID/schema/account/grants. Earlier socket SQL settings remain prior evidence, not a new downstream authentication test.
- Continued supervision, timer-expiry behavior, operation-duration sizing, listener-loss during an operation and adversarial negative cases require reviewed source/test work and later bounded runtime approval.
- No complete firewall/egress security audit, hostile local-user/root/Docker-admin protection, real grant-host acceptance, database/Feature/portal result or production-readiness claim follows from this probe. Same-host trust limitations remain.
- Preserve both probe unit records and all existing Docker resources. No permission to reset/relaunch either probe, install a lasting service or advance to Stage 3.

### Historical source-only amendment approval scope — now completed

Request separate approval to adopt **the proposed invariant in source only**, not a running relay: amend only the Option B transport guard to require exact null native ports plus independently verified fixed-endpoint UID-1000 supervised relay identity/canonical file/device/inode/argv/cgroup/listener/upstream, retaining all existing container/network/volume/resource, fixed host/port/schema/user, source/private-input/TTY/shared-lock and later authenticated UUID/grant checks. Do not add an environment override, arbitrary transport selector, generic listening-port acceptance or native/relay fallback.

Proposed bounded files: `scripts/qa/local-qa.py`, `tests/Unit/local_qa_test.py`, `tests/browser/local-qa-source.test.mjs`, this consolidated report, and the affected contract references in `AGENTS.md`, `docs/agents/qa-and-commands.md`, `docs/phase8-option-b-local-qa.md`. No strict-launcher/source-v3/Batch A/default TestCase/Feature preboot or PHP database-grant guard changes. Add the fail-closed cases already listed in this report and perform focused **offline** checks, then independent source review before requesting any lasting-runtime approval. Resolve a concrete finite service identity/lifetime in that review, not by reusing a short-lived probe as an accepted production-style service.

That source approval authorized **no live service, credential access, authentication, SQL, schema/account/grant/baseline/ledger/Feature/browser/Stage 3 operation**. The owner subsequently explicitly approved only the source amendments, offline tests and independent source review recorded next.

## Option B transport source amendment — 6 November 2026

Owner-approved scope: source-only fixed relay transport and negative tests, plus independent source review. No product/audit remediation, runtime operations, additional dependencies or protected runner changes.

### Files modified (exact seven-file scope)

1. `scripts/qa/local-qa.py`: closed relay pin/observation/collector contract, explicit null native ports plus unchanged requested binding, stricter exact bridge/IP/DNS observations, fresh relay checks before and after the unchanged bounded PHP subprocess.
2. `tests/Unit/local_qa_test.py`: 27 offline tests, including exact valid synthetic observation and negative identity/service/listener/resource/lifetime cases; mocked executable metadata and second-observation drift; refusal before PHP dispatch and pre/post-child wiring. Existing consent/private inputs/resource tests preserved under the new sole-transport contract.
3. `tests/browser/local-qa-source.test.mjs`: four text-only guards; no browser/HTTP/bootstrap. Preserves unarmed Feature/Batch D gates and asserts fixed service, null ports, termination properties and dispatch integration.
4. `AGENTS.md`: records new transport invariant and independent/runtime limits.
5. `docs/agents/qa-and-commands.md`: current contract and source-only execution boundary.
6. `docs/phase8-option-b-local-qa.md`: current contract/private pin shape preceding historical procedures; no blanket operational authority.
7. This consolidated report: evidence, findings/reconciliation and next approval packet. Earlier evidence is preserved, not silently relabelled as current runtime results.

No change to PHP database helper/config/grant parsing, strict launcher/source-v3/Batch A infrastructure, `tests/TestCase.php`, prepared Feature preboot refusal, baseline manifest, migrations, production configuration or unrelated worktree files. The nine named protected source files snapshotted during this continuation are rechecked separately; no secret file/hash was involved.

### Adopted source invariant (not a running service)

- Only `uim-option-b-3315.service`, UID 1000, transient **600 seconds**, no restart, `KillMode=control-group`, `SendSIGKILL=yes`, five-second stop bound, NoNewPrivileges=yes, TasksMax=8, null streams and umask 0077.
- Private state now requires exact relay unit/invocation/PID/start ticks/canonical `/usr/bin/socat1` device/inode. Old state or unknown/extra relay fields refuse. The fixed `env -i ... /usr/bin/socat` argv is checked both in unit metadata and the process. No auto-discovery can refresh private pins.
- Root-owned non-group/world-writable launcher/ancestors and canonical executable, no set-ID executable; actual UID set, canonical path/device/inode, exact cgroup and sole process checked. Metadata collection is read-only and repeated to reject replacement during observation. No service launcher or TCP/probe code was added to the runner.
- Exactly one host TCP 3315 listener, IPv4 literal loopback, owned by the pinned MainPID; wildcard/IPv6/extra/missing/foreign listener refuses. Idle collector verifies fixed upstream/source **argv**, not a live upstream socket. Authenticated target identity remains the PHP guard's job under separate approval; no implicit greeting/SQL probe.
- Native ports must both be null, original configured loopback request exact; sole internal network, exact subnet/IP, no default gateway/IPv6/DNS/host overrides, exact two mounts, exclusive volume, labels/resource/server flags continue to be required.
- Require **>330 seconds remaining** before a maximum-300-second PHP child, including its owner prompt; revalidate after the child without demanding a new 330-second budget. Loss/drift refuses; a post-child failure is ambiguous and cannot authorize replay/rollback. These are snapshots, not a continuous service/DB atomicity guarantee.
- Existing fixed schema/user/UUID/grants, private-state ownership, real TTY consent, no unattended mode, source selection and shared nonblocking lock remain unchanged. Batch D and portal remain unarmed.

### Independent source review and finding closure

Fresh independent reviewer session `ses_e511fbf9affebhhcWYb2K3Ds5V` used read-only source inspection only; no tests/services/database/credentials. It first returned **CHANGES REQUIRED** for incomplete termination-property validation and collector/dispatch coverage. Review was scoped, not another full master audit.

| Finding | Evidence / resolution |
|---|---|
| N-S1, P2: runtime timer did not require cgroup/forced termination | Three synthetic subcases reproduced acceptance of KillMode=none/process and SendSIGKILL=no. Added exact properties to the collector/validator and negative tests; all three now refuse. |
| N-S2, coverage gap: pure observation tests did not exercise collectors/dispatch | Added mocked wrong-owner/writable/set-ID/FIFO executable checks, valid collector metadata, second-read service/file/process drift, pre-PHP refusal and pre/post-dispatch tests. No actual installed executable/private input/Docker access in tests. |

Targeted independent re-review returned **READY — source acceptance only**, no remaining source blocker identified within reviewed Python/Node files and trusted-local-OS/same-principal boundary. It explicitly did not execute/confirm tests or grant runtime acceptance; the parent-owned execution evidence follows. Runtime expiry, actual transport/grants and unreviewed modules remain outside that verdict.

### Offline verification and exact results

Red-before-green:

- Initial two regressions failed before implementation: native publication was still accepted; relay validator was absent (2 failures, exit 1).
- Independent-review regressions failed before correction for KillMode=none, KillMode=process and SendSIGKILL=no (three failing subcases, exit 1).

Final target-code checks ran in an OS-enforced bubblewrap sandbox: network/PID/user/etc. namespaces isolated (`--unshare-all`), empty allowlisted environment, checkout/toolchain read-only, `.env` hidden with `/dev/null`, storage/bootstrap-cache/Git hidden by tmpfs, no Docker socket/home/credentials mounted, writable scratch only on bounded 64-MiB `/tmp`, wall/CPU/address-space/process/file-size/fd limits. Initial RLIMIT_NPROC=512 attempt failed creating its namespace **before code ran**; using ceiling 2048 succeeded. No unrestricted fallback or live test was used for final checks. The first pre-review 21 Python / 3 Node pass preceded that sandbox change and is not the final evidence.

Reproducible final sandbox prefix (run only the approved offline selection; example commands below are historical verification evidence, not runtime authority):

```bash
sandbox() {
  /usr/bin/timeout 60s /usr/bin/prlimit --as=4294967296 --cpu=45 --nproc=2048 --nofile=256 --fsize=16777216 -- \
    /usr/bin/bwrap --unshare-all --new-session --die-with-parent \
    --ro-bind /usr /usr --symlink usr/bin /bin --symlink usr/lib /lib --symlink usr/lib /lib64 \
    --proc /proc --dev /dev --size 67108864 --tmpfs /tmp --dir /tmp/opencode \
    --ro-bind /home/joed/docu_repo /work --ro-bind /dev/null /work/.env \
    --tmpfs /work/storage --tmpfs /work/bootstrap/cache --tmpfs /work/.git --chdir /work \
    --clearenv --setenv PATH /usr/bin:/bin --setenv LANG C.UTF-8 --setenv HOME /tmp \
    --setenv TMPDIR /tmp/opencode -- "$@"
}
sandbox /usr/bin/python3 -I -B tests/Unit/local_qa_test.py
sandbox /usr/bin/node --test tests/browser/local-qa-source.test.mjs
sandbox /usr/bin/php -d sys_temp_dir=/tmp/opencode vendor/bin/phpunit --no-configuration \
  --bootstrap vendor/autoload.php --do-not-cache-result --display-phpunit-notices \
  tests/Unit/LocalQaDatabaseTest.php tests/Unit/FreshQaBaselineSourceTest.php
```

Actual per-command ceilings were 45 seconds/CPU30/2 GiB for Python, 45 seconds/CPU30/4 GiB for Node and 60 seconds/CPU45/2 GiB for PHP; nproc2048/fd256/file16MiB/scratch64MiB for all. No dependency installation, app boot, PDO connection, migration inclusion/execution, browser or build. Final results:

| Selection | Result |
|---|---|
| Offline Python | **27 tests PASS**, exit 0; expected refusal text comes from negative cases. |
| Node source checks | **4 tests PASS**, exit 0. |
| Pure PHP LocalQaDatabaseTest + FreshQaBaselineSourceTest | **43 tests / 516 assertions PASS**, exit 0; **one PHPUnit notice** at unchanged `LocalQaDatabaseTest.php:62`: four mocks have no configured expectations. Rerun with `--display-phpunit-notices` confirmed this non-failing test-quality notice; not suppressed/fixed outside scope. |

Final static validation (exit 0): Python AST on both changed Python files, Node syntax on the changed source guard, `php -n -l` on both unchanged Option B PHP helpers, seven-file whitespace checks, and Bash syntax on all ten report command blocks **PASS**. Syntax checks did not execute the documented live commands. Tracked-scope `git diff --check` **PASS**; SHA-256 comparison of nine named protected public source files against the continuation snapshot confirms byte-identical content. No credential/private input was read or hashed. No Pint write needed: no PHP source was modified. Passing source/offline checks do not demonstrate live expiry, runtime MySQL grants, Feature/portal or production readiness.

### Historical unexecuted proposal — privileged query superseded by later owner limits

**NOT EXECUTED and NOT the current approval request.** The later continuation explicitly prohibited privileged substitution when the restricted account is absent/unverified. Its ensuing owner approval was transport-only, with no credential access/authentication/SQL. Preserve the earlier command text as history, never execute its root query from that transport approval. The latest transport-only operation and failure boundary are recorded at the end.

Preflight: exact daemon/container/network/volume/image/resources/route tuple from the earlier packets; UID 1000; canonical executable root-owned safe metadata pin; 3315 listener absent; `uim-option-b-3315.service` LoadState=not-found. Preserve both historical probe records. Reject collisions/drift/unsupported properties without reset/retry. Read-only selected unit/process/listener/resource metadata only; never inspect process environments or raw logs. New service identity has not yet been observed or privately pinned; no existing runner may be launched with a fabricated state.

Exact proposed service launch:

```bash
/usr/bin/env -i PATH=/usr/bin:/bin XDG_RUNTIME_DIR=/run/user/1000 \
  /usr/bin/systemd-run --user --unit=uim-option-b-3315.service \
  --property=Type=exec --property=RuntimeMaxSec=600s --property=Restart=no \
  --property=KillMode=control-group --property=SendSIGKILL=yes --property=TimeoutStopSec=5s \
  --property=NoNewPrivileges=yes --property=UMask=0077 --property=TasksMax=8 \
  --property=StandardInput=null --property=StandardOutput=null --property=StandardError=null \
  /usr/bin/env -i PATH=/usr/bin:/bin LANG=C.UTF-8 \
  /usr/bin/socat -T 10 \
  TCP4-LISTEN:3315,bind=127.0.0.1,range=127.0.0.1/32,reuseaddr,fork,max-children=2 \
  TCP4:172.30.90.2:3306,bind=172.30.90.1,connect-timeout=3
```

Observe fixed service properties/actual UID/canonical/device/inode/start-tick/cgroup/argv/listener; match reviewed contract before any root-socket query. Do not run the Option B runner: its actual private state and restricted account do not exist yet. Public process pins may be recorded as sanitized metadata only; no private state file or runner password consumed.

The proposed authenticated query intentionally uses **root@localhost via the container Unix socket**, not remote root through the relay. Its new purpose is UUID/account/schema-inventory prerequisite evidence, not repeating the already-passed full configuration query. Password bytes are consumed only inside the verified container and never printed, hashed, put in host argv or copied. One 15-second bounded invocation, with no authentication retries:

```bash
/usr/bin/timeout 15s /usr/bin/docker --host unix:///var/run/docker.sock exec --interactive \
  264d81d10e5243c62ca74e4167389039e126dfde24fd95b069fb9f1205a613cd \
  /usr/bin/env -i PATH=/usr/bin:/bin HOME=/nonexistent/chs-uim-client-diagnostic \
  MYSQL_TEST_LOGIN_FILE=/dev/null MYSQL_HISTFILE=/dev/null \
  /bin/sh -ec 'set +x; MYSQL_PWD="$(cat /run/secrets/mysql_root_password)"; export MYSQL_PWD; exec mysql --no-defaults --protocol=SOCKET --socket=/var/run/mysqld/mysqld.sock --user=root --batch --raw --skip-column-names --connect-timeout=5' <<'SQL'
SELECT VERSION(), @@server_uuid, CURRENT_USER(), CURRENT_ROLE(),
       (SELECT COUNT(*) FROM information_schema.SCHEMATA
        WHERE SCHEMA_NAME NOT IN ('information_schema','mysql','performance_schema','sys')),
       (SELECT COUNT(*) FROM mysql.user
        WHERE User NOT IN ('root','mysql.infoschema','mysql.session','mysql.sys')),
       (SELECT COUNT(*) FROM mysql.user WHERE User='root' AND Host <> 'localhost');
SQL
```

Acceptance: one row only; version8.0.45, UUID `11189543-d98b-11f1-97a2-7615e3afc9c6`, root@localhost, role NONE, all three counts zero. Query only aggregate account/schema inventory, not auth strings/password fields, schema contents or real-user data. Capture sanitized matched values/exit only; suppress raw error output. Counts or UUID mismatch means STOP, preserve resources, no repair or retry. This approved inventory, if later run, does not prove restricted grants that have not been created.

Finally recompare exact Docker/host metadata and stop **only** the new verified invocation:

```bash
/usr/bin/env -i PATH=/usr/bin:/bin XDG_RUNTIME_DIR=/run/user/1000 \
  /usr/bin/systemctl --user stop uim-option-b-3315.service
/usr/bin/ss -H -ltnp 'sport = :3315'
```

Verify MainPID=0/no cgroup processes/no listener; preserve any failed unit record and all MySQL resources. No reset-failed, deletion, restart, additional probe, dummy authentication or remote-root grant. Runtime timer-expiry and loss-during-operation cases remain separate later acceptance: explicit stop is not proof of timer expiry. On ambiguous unit identity never stop a guessed foreign process; report and rely only on the established finite lifetime.

**Important downstream-authentication boundary:** no `uim_local_b4d@172.30.90.1` account/schema exists. Authenticated SQL **through the relay** cannot be honestly proposed as the next read-only check without separately approved account provisioning, and root must not be broadened to make it work. This packet therefore establishes only supervised activation + authenticated socket target observation. Restricted downstream identity/grants need a separate Stage 3 proposal/approval; no claim of full transport/DB acceptance should conceal that remaining gate. Stop after this packet if approved; do not execute Stage 3 from its result.

## GitHub checkpoint preparation — synchronization only, 6 November 2026

Owner requested repository synchronization, explicit file review/staging, and a stop
before commit or push. No application changes, infrastructure activation or release
is part of this operation.

- Branch `main`, upstream `origin/main`, HEAD/observed remote tip
  `cdb461e23f1a6c657da252b5b41ae22d6c8b0364`. Fresh `git ls-remote` matched;
  local ahead/behind 0/0, no unmerged paths, merge/rebase/cherry-pick/revert markers,
  index lock or active local hooks. No fetch/merge/rebase/reset/history rewrite.
- Verified fetch/push URL `https://github.com/23-74173-cpu/CHS_docu_repo.git`, no embedded
  credential/query. GitHub authenticated login `23-74173-cpu`; repository owner matches,
  private/not archived, admin/push permissions true. Effective GitHub credential
  helper is GitHub CLI; no credential-store file or token was read/printed.
- GitHub reports one active workflow, `.github/workflows/tests.yml`: tests, static
  analysis, browser smoke and Docker **build**, triggered by push/PR; no deployment
  step. Pages=false and repository webhooks empty. Those observations are not a
  complete inventory of external GitHub App/provider auto-deploy integrations; owner
  confirmation of no such main-branch deployment integration is needed before push.
- Starting index empty. 43 tracked modified paths and 757 untracked paths inventoried;
  no tracked deletion. Proposed explicit checkpoint: **133 files**: 43 security/runtime/
  ledger source, 20 Blade UI/forms, 14 QA scripts, 28 tests, 28 instructions/reports/
  manual analysis documents. This includes the additive ledger migration **source**,
  prepared/unarmed Feature tests and current transport amendment; committing them
  does not execute them or confer runtime acceptance.
- Exclude and preserve: 611 generated `graphify-analysis/graphify-out/` files,
  43 `uim-landing-assets/previews/` artifacts, 11 local `.opencode/` files, and
  `UIM_UIUX_CONFIRMATION_LOADING_AUDIT.md` plus
  `UIM_UIUX_CONFIRMATION_LOADING_AUDIT_UPDATED.md` (newer audit documents whose
  inclusion is not confirmed). No excluded file is deleted/edited. Private secrets,
  `.env`, SQL dumps, runtime logs/storage and private QA state are not candidates.
- All 135 non-generated candidate files were scanned without printing potential
  secret values. No private-key/provider-token/JWT/credential-URL signatures or
  sensitive runtime filenames found. Thirteen literal-assignment locations were
  reviewed as synthetic test fixtures, documentation placeholders or environment
  references. This is a bounded secret-pattern/content review, not a guarantee that
  arbitrary undisclosed secrets cannot exist. Tracked code/UI diffs and untracked
  source declarations/document titles were reviewed for checkpoint relevance.
- Existing verification remains source-only: 27 Python tests, 4 Node guards,
  43 pure PHP tests/516 assertions; one unchanged PHPUnit mock-expectation notice;
  independent relay-source review READY. No full-suite, current-commit CI, live
  baseline/ledger/Batch D, Phase 8.10 portal, complete independent master audit or
  production/staging readiness claim. Push-triggered CI may fail: default discovery
  encounters deliberately unarmed Feature gates. Do not weaken them for a checkpoint.
- Proposed message: `chore: checkpoint UIM security, QA and UI audit progress`.
  Proposed destination: `origin`, `refs/heads/main:refs/heads/main`, ordinary
  fast-forward only. No tag/release/force/rebase/deployment workflow dispatch.

Explicit staging completed: **133 reviewed files**, no pre-existing staged work altered.
Staged secret-signature scan found no hits; selected working content matched the index.
`git diff --cached --check` returned **2** for six pre-existing two-space Markdown
line breaks only: lines 3–5 of `UIM_MASTER_SECURITY_PRODUCTION_READINESS_AUDIT_OPENCODE.md`
and lines 130–132 of the master runbook. These source-authored/verbatim audit texts
were preserved, not automatically reformatted. No application code was changed by
this Git preparation. Proposed scope is approximately 21,100 added lines across the
accumulated checkpoint, not just the seven-file latest relay amendment.

**STOP for owner approval of the commit and push**, including confirmation about
external auto-deploy integrations. No commit or push has occurred in this preparation.

## Latest approved Stage 2 transport-only operation — preflight failure

**6 November 2026; owner-approved single fixed-service operation, not general recovery.**
Repository at operation start: `main`, commit
`052d3b7e0b2b3b4363b3f4eb55e6ee1b60fbf570`; tracked tree/index clean. The earlier
133-file checkpoint was subsequently committed and pushed under separate approval;
the preceding Git preparation section is historical. No commit/push occurs in this
transport operation. Local UI/UX audit files and other excluded artifacts remain
untouched.

Authorized sequence: reverify the exact recorded Docker resources, UID/executable/
free-port/absent-service preflight; one `uim-option-b-3315.service` activation with
RuntimeMaxSec=600s, Restart=no and the reviewed security properties; process/listener/
isolation checks; one unauthenticated greeting; identity-verified stop and termination
checks. **No root or restricted authentication, SQL, private state or credential access.**

### Timestamped execution evidence (UTC)

| Time | Event / result |
|---|---|
| `2026-11-06T08:28:25.519612+00:00` | Operation began; definitions-only import of reviewed `local-qa.py`, not its runner/main or private-state/DB entry. |
| Before failure | UID 1000, root-owned local Docker socket and daemon ID `e56c273e-6898-425b-94c9-b6493afa0c67` checks passed. Read-only selected container/network/volume/sole-volume-user metadata was collected. |
| `2026-11-06T08:28:25.785970+00:00` | **Preflight FAIL:** `Container identity/lifecycle mismatch`. Activation attempted=false; greeting attempts=0. |
| `2026-11-06T08:28:25.854934+00:00` | Read-only final-resource collection/validation could not pass the same target gate; comparison outcome **UNVERIFIED**, not an unchanged-isolation PASS. No mutation or recovery command issued. |
| `2026-11-06T08:28:25.855008+00:00` | Operation ended **FAIL/BLOCKED**, orchestrator exit **2**, total **0.335410 seconds**; activations=0, greetings=0. Credentials accessed=false; authentication/SQL=false; no Stage 3/Phase 8.9 completion. |

The refused condition required all of:

```text
container ID = 264d81d10e5243c62ca74e4167389039e126dfde24fd95b069fb9f1205a613cd
name = /uim-mysql-local-b4d-20261106
State.Running = true
State.Status = running
RestartCount = 0
```

The failure event did not emit the individual observed fields, so the precise changed
field and cause are **not established**. Do not infer that the container was stopped,
restarted, substituted or broken; do not relax the restart/identity requirement.
The expected full ID was used for inspection, not a name-based replacement search.
No additional diagnostic was launched after this refused operation.

### Requested outcome breakdown

| Check | Result |
|---|---|
| Preflight | **FAIL** — combined container identity/lifecycle gate. |
| Service activation | **NOT RUN** — zero `systemd-run` invocations. |
| Process/listener/isolation verification | **NOT RUN / UNVERIFIED** beyond initial selected metadata; no accepted current resource snapshot. |
| Greeting probe | **NOT RUN** — zero TCP probe connections. |
| Termination/cleanup | **NOT APPLICABLE** — no service created; no stop/reset/delete/guessed process kill. Current 3315 listener state was not reached/verified and must not be claimed free. |
| Docker/database/credential mutation | None issued; no authenticated connection, SQL, migration, secret read/hash/copy, runner, Feature/browser activity or application/security-guard edit. |

This report is the only project file changed. Existing application and QA source,
Docker resources, both historical probe records, credentials and unrelated work are
preserved. Because runtime identity acceptance failed, “no mutation issued” must not
be misreported as “current resources verified unchanged.”

### Remaining Stage 2 gaps

1. Establish the actual lifecycle/identity mismatch from selected read-only fields.
2. If recovery is needed, obtain a separately reviewed exact recovery approval; never
   restart, recreate or repin an unexpected resource as an error handler.
3. Fresh full resource/executable/free-port/absent-service preflight, followed only by
   a newly approved fixed-service operation. This activation permission is not reusable.
4. Fixed-service process/listener/isolation, actual greeting and stop/termination
   acceptance remain unexecuted for this operation; earlier short probe success is
   not a substitute.
5. Timer-expiry/loss-during-operation cases, restricted-account/schema/grants/private
   state and authenticated target acceptance remain separately gated. No privileged
   authentication workaround; no Stage 3, Batch D or Phase 8.9 completion claim.

### Historical approved lifecycle diagnostic packet — executed once below

The owner subsequently approved **one bounded read-only Docker inspection** of the
same full ID, using only the following non-secret fields to identify which preflight
requirement failed. It was executed once; actual results follow this historical packet.

```bash
/usr/bin/timeout 10s /usr/bin/docker --host unix:///var/run/docker.sock \
  container inspect --format \
  '{"id":{{json .Id}},"name":{{json .Name}},"status":{{json .State.Status}},"running":{{json .State.Running}},"restart_count":{{json .RestartCount}},"started_at":{{json .State.StartedAt}},"finished_at":{{json .State.FinishedAt}},"exit_code":{{json .State.ExitCode}},"oom_killed":{{json .State.OOMKilled}}}' \
  264d81d10e5243c62ca74e4167389039e126dfde24fd95b069fb9f1205a613cd
```

Expected effect: metadata read only, no authentication, service lifecycle change,
credential/config/env/log reads or application/database connection. Verify command
exit and report only those fields; suppress raw error diagnostics if inspection
fails. No alternative target, retry, start/stop/reset/delete/repair, relay launch,
pin change, Docker event/log search or Stage 3 activity is included. Stop after the
diagnostic and obtain fresh approval for any necessary recovery.

## Stage 2 read-only lifecycle diagnostic — 6 November 2026

Owner approval: one exact documented `timeout 10s docker ... container inspect`, no
additional diagnostics, service changes, authentication or recovery. The command was
reviewed as metadata-only before execution, then invoked once via a capture wrapper
that suppresses raw failure output. No configuration/environment/log/credential fields
were requested.

- Start UTC: `2026-11-06T08:31:43.297697+00:00`.
- Finish UTC: `2026-11-06T08:31:43.317079+00:00`.
- Inspection **PASS**, exit **0**; no timeout or retry.

| Returned field | Observed | Recorded expectation / comparison |
|---|---|---|
| Container ID | `264d81d10e5243c62ca74e4167389039e126dfde24fd95b069fb9f1205a613cd` | Exact match to Stage N/Stage 2 target. |
| Name | `/uim-mysql-local-b4d-20261106` | Exact match. |
| Status | **`exited`** | Expected **`running`** — mismatch. |
| Running | **`false`** | Expected **`true`** — mismatch. |
| Restart count | `0` | Expected `0` — match. |
| StartedAt | `2026-11-06T02:37:53.025225001Z` | Lifecycle timestamp observation; not a newly authorized start. |
| FinishedAt | `2026-11-06T03:48:24.075052954Z` | Termination timestamp; prior running-target expectation no longer holds. |
| Exit code | `0` | Observed zero exit, not proof of why termination occurred or DB/filesystem integrity. |
| OOMKilled | `false` | No Docker OOM marker in this observation; not a complete host/resource-history diagnosis. |

Expectation provenance: the immediately preceding transport-only run's exact
`validate_resources()` condition is recorded in this report under “Latest approved
Stage 2 transport-only operation — preflight failure”; it required the exact ID/name,
running=true/status=running/restart count0. Earlier successful relay observations also
recorded a running container with restart count0. The diagnostic establishes a
**lifecycle change**, not an identity mismatch. It explains the failed running-state
gate but does not establish whether termination was owner-requested, host/daemon-related
or due to a MySQL/entrypoint action. No logs/events or other target were inspected.

No service/container start, stop, restart, removal, network/configuration change, relay,
SQL/authentication, private input, credential read/hash, migration, app/security-guard
edit, Git stage/commit/push or deployment. Only this tracker is updated; existing work
and historical evidence are preserved. Stage 2 transport remains BLOCKED; no automatic
retry or fresh acceptance follows from exit code0.

### Historical owner-disposition / event-diagnostic proposal — now executed once

First ask the owner whether this stop was intentional; no command is needed for that
answer. If termination intent is unknown, propose a **separately approved single bounded
read-only container-event metadata query** around the observed finish time, not restart.
Exact proposed command, subsequently approved and executed once as recorded below:

```bash
/usr/bin/timeout 10s /usr/bin/docker --host unix:///var/run/docker.sock events \
  --since '2026-11-06T03:47:24Z' --until '2026-11-06T03:49:24Z' \
  --filter type=container \
  --filter container=264d81d10e5243c62ca74e4167389039e126dfde24fd95b069fb9f1205a613cd \
  --format '{"time_nano":{{json .TimeNano}},"action":{{json .Action}}}'
```

Scope would be timestamp/action metadata only from the local daemon and exact container
filter; no actor attributes, environment, secrets, logs or other container output.
The two-minute historical window and 10-second process bound prevent an ongoing event
watch. Event history is limited/volatile; empty/unavailable events do **not** prove no
stop/kill/daemon action occurred. No automatic expansion, alternative target, retry,
restart or repair. Record evidence and stop for an explicit recovery decision. If the
owner instead confirms an intentional stop and requests recovery, prepare a fresh exact
resource/preflight/start approval packet; neither this diagnostic nor that confirmation
alone authorizes a start or Stage 2 retry.

## Approved container exit event diagnostic — 6 November 2026

The owner stated they did not intentionally stop this container, to the best of their
knowledge, and approved exactly one 10-second bounded read-only query in the documented
termination window. That statement does not identify another actor or establish a cause.

The exact command above was reviewed and executed once, unchanged: local Docker socket,
`type=container`, full recorded container ID, `2026-11-06T03:47:24Z` through
`2026-11-06T03:49:24Z`, projecting only `time_nano` and `action`.

| Evidence | Result |
|---|---|
| Diagnostic start UTC | `2026-11-06T08:34:52.758507+00:00` |
| Diagnostic finish UTC | `2026-11-06T08:34:52.773696+00:00` |
| Command result | **PASS for execution**, exit **0**, within 10 seconds. |
| Returned events | **0**, empty event stream. |
| Stop / die / kill / restart / destroy events | None returned in this exact container/window query; not proof none occurred. |
| Event timestamps and types | No records/timestamps to report; the query was filtered to container events. |
| Event exit-code attributes / actor metadata | No events available. In addition, the exact approved command's projection selects only timestamp/action, not attributes; no expanded query was made. |
| Initiator / termination cause | **UNRESOLVED**; no actor attribution supported by this result. |

Docker historical event availability is limited/volatile. This empty successful query
cannot distinguish no retained matching records from other history/retention gaps;
it does not establish a daemon restart, user stop, MySQL failure or host shutdown.
The earlier **container inspect** exit code0/OOMKilled=false remains a separate lifecycle
observation, not an event attribute recovered here or proof of database integrity.

No retries, wider windows, additional diagnostics, raw logs/actor attributes, credentials,
authentication/SQL, service/container lifecycle changes, Docker/network changes,
migrations, Batch D/browser UAT, application/guard changes, Git stage/commit/push or
deployment. Only this progress tracker was updated; unrelated work preserved.

**STOP:** evidence is inconclusive about why/who. Stage 2 remains blocked. No recovery
is proposed or authorized by this diagnostic; await further owner instructions.

## Controlled recovery approval — preflight observation failure, no start

**6 November 2026.** The owner separately authorized one conditional start of the exact
existing stopped QA container, only after every identity/configuration/isolation/startup
check passed. No creation, replacement, reconfiguration, relay, greeting, authentication,
SQL or provisioning was authorized. Historical exit investigation was not continued.

The authoritative resource/configuration observations above and the existing public
`local-qa.py` target/resource checks were read. No private state, environment or
credential contents were read. The recovery preflight used a capture wrapper with
allowlisted `PATH=/usr/bin:/bin`, `LANG=C.UTF-8`, a 10-second `/usr/bin/timeout` for each
Docker command and an 11-second parent subprocess ceiling. It was launched once.

### Exact attempted Docker commands

The first command returned the expected daemon ID, exit0:

```bash
/usr/bin/timeout 10s /usr/bin/docker --host unix:///var/run/docker.sock \
  info --format '{{.ID}}'
```

The second command returned nonzero. Its exact selected-field template is retained
below for reproducibility, **not as an approved retry command**. No full container
inspection, environment dump, raw logs or credential projection was requested.

```bash
/usr/bin/timeout 10s /usr/bin/docker --host unix:///var/run/docker.sock \
  container inspect --format \
  '{"id":{{json .Id}},"name":{{json .Name}},"created":{{json .Created}},"image_name":{{json .Config.Image}},"image":{{json .Image}},"entrypoint":{{json .Config.Entrypoint}},"command":{{json .Config.Cmd}},"path":{{json .Path}},"args":{{json .Args}},"user":{{json .Config.User}},"healthcheck_absent":{{json (not .Config.Healthcheck)}},"working_dir":{{json .Config.WorkingDir}},"state_running":{{json .State.Running}},"status":{{json .State.Status}},"started_at":{{json .State.StartedAt}},"finished_at":{{json .State.FinishedAt}},"exit_code":{{json .State.ExitCode}},"oom":{{json .State.OOMKilled}},"paused":{{json .State.Paused}},"restarting":{{json .State.Restarting}},"restarts":{{json .RestartCount}},"labels":{{json .Config.Labels}},"privileged":{{json .HostConfig.Privileged}},"cap_add":{{json .HostConfig.CapAdd}},"cap_drop":{{json .HostConfig.CapDrop}},"security_opt":{{json .HostConfig.SecurityOpt}},"devices":{{json .HostConfig.Devices}},"pid_mode":{{json .HostConfig.PidMode}},"ipc_mode":{{json .HostConfig.IpcMode}},"uts_mode":{{json .HostConfig.UTSMode}},"userns_mode":{{json .HostConfig.UsernsMode}},"readonly_rootfs":{{json .HostConfig.ReadonlyRootfs}},"network_mode":{{json .HostConfig.NetworkMode}},"networks":{{json .NetworkSettings.Networks}},"configured_ports":{{json .HostConfig.PortBindings}},"runtime_ports":{{json .NetworkSettings.Ports}},"publish_all":{{json .HostConfig.PublishAllPorts}},"mounts":{{json .Mounts}},"binds":{{json .HostConfig.Binds}},"tmpfs":{{json .HostConfig.Tmpfs}},"volumes_from":{{json .HostConfig.VolumesFrom}},"memory":{{json .HostConfig.Memory}},"swap":{{json .HostConfig.MemorySwap}},"cpus":{{json .HostConfig.NanoCpus}},"pids":{{json .HostConfig.PidsLimit}},"restart":{{json .HostConfig.RestartPolicy}},"dns":{{json .HostConfig.Dns}},"dns_search":{{json .HostConfig.DnsSearch}},"dns_options":{{json .HostConfig.DnsOptions}},"extra_hosts":{{json .HostConfig.ExtraHosts}}}' \
  264d81d10e5243c62ca74e4167389039e126dfde24fd95b069fb9f1205a613cd
```

### Observed result and limitations

| Check | Result |
|---|---|
| Preflight began UTC | `2026-11-06T08:40:30.032514+00:00`; completion timestamp was not emitted. |
| Local Docker daemon | **PASS**, ID `e56c273e-6898-425b-94c9-b6493afa0c67`. |
| Selected container configuration inspection | **FAIL to observe**, nonzero command return. Wrapper raised `RuntimeError`, suppressed raw diagnostics, and exited **2**; the underlying Docker/timeout exit number was not retained in emitted evidence. Do not equate wrapper exit2 with a Docker exit code. |
| Container identity / stopped state / lifecycle timestamps | **NOT FRESHLY VERIFIED** in this attempt; prior 08:31:43 UTC observations remain historical only. |
| Image / mounts / privileges / restart policy | **UNVERIFIED**; no accepted configuration object available. |
| Network / persistent volume / exclusive QA ownership | **UNVERIFIED**; planned inspections were not reached after the container-inspection failure. |
| Startup behavior / initialized-data branch / custom hooks | **UNVERIFIED**; no proof that startup would avoid initialization/provisioning. |
| Host exposure / runtime ports / expected IP | **UNVERIFIED**; no current listener/publication acceptance. |
| Container start | **NOT RUN**, zero attempts; no start command/exit status exists. |
| MySQL readiness / post-start verification | **NOT RUN / NOT VERIFIED**; no process/socket check, authentication or greeting. |
| Other Docker resources | No mutation commands issued; global unchanged-resource state was not measured and is not claimed. |

The observation failure alone does **not** establish a configuration or integrity
change, a missing container, or a security incident. The exact failure cause (including
possible inspection-template compatibility) is unresolved because raw diagnostics were
suppressed. No inference or historical-exit investigation follows from it.

No retry, start/stop/restart/delete, image pull/build, network/volume change, relay,
Stage 2 greeting, credentials/authentication/SQL, migrations, Batch D/browser/UI work,
application/security-guard edit or Git stage/commit/push occurred. Only this tracker
was edited. All earlier failure evidence remains preserved.

### Next approval boundary

**Stage 2 preflight must not be retried automatically.** Request separate approval
for one corrected, selected-field **read-only recovery preflight**, retaining the exact
container/network/volume/image identities and all original acceptance requirements,
with numeric command status and sanitized error classification retained on failure.
It must establish startup behavior without reading credentials/private data and stop
if that cannot be established. This is not approval to start the container; any later
start or fixed-service/greeting operation requires renewed explicit authorization.

**STOPPED after failed recovery preflight.** No start permission carried forward or
automatic recovery/replay assumed.

## Renewed bounded recovery attempt — 6 November 2026

The owner authorized multiple bounded read-only diagnostic corrections and a single
conditional start, with all mandatory startup-safety checks passing first. No relay,
SQL, credentials, migrations, provisioning, app changes or Git publication authorized.

At `08:45:01 UTC` the suspected `{{json (not .Config.Healthcheck)}}` expression
independently returned exit **0**. At `08:45:08 UTC` the exact previous recorded format
and target were rerun read-only, returned exit **0**, empty stderr; output was not
disclosed. This does **not** explain the prior nonzero result: its exit and stderr
were not retained. A template syntax error is not established. Identity and startup
selected-field inspections also exited 0 with empty stderr.

At `08:45:23 UTC`, separate 10-second bounded inspections for container, network,
volume, volume users and image each returned exit **0**, empty stderr. Observations:

- Full container ID/name match the recorded target; status `exited`, restart count 0.
- Image reference `mysql:8.0.45`, recorded image index
  `sha256:4af1f8815716546f5b12410f7621f37f93db8dd11a184706ef59111930b8c2ff`
  and linux/amd64 manifest
  `sha256:bcfecfdd2f8c2988c0db7335dfeed0dc336defe7007e98c5308f58168d808a05`
  match the prior recorded resource snapshot.
- Network full ID/name, QA label, bridge, internal=true, IPv6=false and subnet/gateway
  match; the stopped container is configured for `172.30.90.2` but has no live endpoint,
  so runtime IP/connectivity is not asserted.
- The named local QA volume and creation instant/label match, with the exact target as
  its sole Docker volume user. The two mounts target `/var/lib/mysql` and the read-only
  secret mount; no contents of either were read.
- Privileged=false, cap-add/security options null, restart=no, publish-all=false;
  stopped runtime ports are empty and HostConfig retains only the recorded request
  `127.0.0.1:3315 -> 3306`. This is not a fresh host-wide listener audit nor a guarantee
  about publication after start.
- Entrypoint is `docker-entrypoint.sh` with the recorded MySQL server flags. The
  historically successful MySQL session suggests prior initialization, but does not
  prove the current contents of the persistent volume or the entrypoint's current
  branch. No independent attestation of present initialization state was available.

**Mandatory preflight BLOCKED:** owner required confirmation that startup would not
invoke unapproved initialization/provisioning or alter application data; the present
data-directory state and effective startup branch were not established. Project safety
instructions prohibit reading private storage, and this approval did not override that
restriction. No start attempted. This is an evidence gap, not proof of tampering, missing
data or unsafe startup. Network/volume metadata matched; data integrity is unverified.

No start command or post-start/readiness check ran; no relay, greeting, SQL, secret
access, resource mutation or other excluded activity occurred. No application or QA
guard changed; only this tracker changed. The previous incident and failed diagnostic
are preserved above.

**Next Stage 2 action:** only after the owner resolves the startup-safety evidence
boundary and separately authorizes recovery, complete preflight and the conditional
start; then separately authorize the fixed-relay transport-only Stage 2 operation.
No Stage 2 activation or automatic retry is authorized by this attempt.

## Startup-safety investigation — metadata-only authorization

Owner authorized a narrowly scoped read-only examination of the entrypoint and exact
initialization-marker metadata, explicitly excluding starts, temporary helper containers,
SQL, credential access and contents of database/private files. No such excluded operation
was performed. The project guide's prohibition on reading private storage remains in
force; only `lstat` metadata was attempted, and the host denied it.

- A bounded `docker cp` streamed only the stopped target's
  `/usr/local/bin/docker-entrypoint.sh` to memory (exit **0**, empty stderr; one
  regular archive member). No entrypoint was executed. The inspected configured
  command is `docker-entrypoint.sh mysqld` plus the previously recorded server flags.
- Its `docker_setup_env` obtains `DATADIR` through
  `mysql_get_config 'datadir' "$@"`, then checks exactly
  `if [ -d "$DATADIR/mysql" ]; then DATABASE_ALREADY_EXISTS='true'; fi`.
  For the MySQL server path, `_main` runs initialization when
  `[ -z "$DATABASE_ALREADY_EXISTS" ]`: directory initialization, temporary server,
  database/account setup and `/docker-entrypoint-initdb.d/*` processing. A shell
  `-d` test follows symlinks; mere symlink existence would not establish containment.
- The stopped container's `/etc/my.cnf` was streamed separately read-only, exit **0**;
  it contains `datadir=/var/lib/mysql` and `!includedir /etc/mysql/conf.d/`. The
  recorded command contains no datadir override, and the named volume is mounted at
  `/var/lib/mysql`. Effective included configuration was not established; therefore
  `/var/lib/mysql/mysql` is the **configured candidate**, not a proven effective path.
  `/etc/mysql/my.cnf` copy returned exit **1** (unavailable). No environment values
  or database contents were inspected.
- Earlier selected mount inspection found only the named data volume and the read-only
  root-secret bind; no custom init-script mount was configured. The image/container's
  init-script directory and included config contents were not enumerated, so absence of
  baked-in or writable-layer scripts/config overrides is **not established**.
- Nonrecursive host `lstat` of the recorded volume's `_data` path and its `_data/mysql`
  marker each returned **EACCES (errno 13)**. Existence, type, owner, permissions and
  containment of the marker are **unknown**. No file contents, symlink targets, logs,
  credentials or directory listings were accessed; no permissions were changed.

**Evaluation: evidence insufficient.** Initialization is not ruled out and the data
directory's health is not established. Startup can also perform normal MySQL writes,
recovery, ownership/directory handling and any effective configuration behavior; this
investigation does not certify those effects. A controlled start cannot be recommended
as satisfying the existing no-unapproved-initialization gate on current evidence.

Least invasive next option: have the owner or an independently authorized administrator
perform a narrowly scoped, nonrecursive metadata-only `lstat`/containment check of the
exact candidate marker using their existing access, plus establish effective included
config and whether custom initialization hooks exist without exposing contents/secrets.
No privilege escalation, helper container, mount modification or automatic start is
authorized by this report. A further owner decision and separate start authorization
remain necessary; no Stage 2 relay approval is implied.

## Administrator-assisted startup safety — procedure prepared

The current user's prior nonrecursive `lstat` calls returned EACCES; no automatic
elevation, Docker-privilege workaround or helper container was attempted. This is a
procedure, **not executed evidence**. The owner authorized preparation only. No
current marker, effective configuration or hook result is asserted.

An authorized administrator with existing access may first run the following single
read-only command on the Docker host, without starting the container. It queries only
selected non-secret metadata for the exact container and volume, verifies their IDs,
name, stopped state, label, named mount and volume identity, then performs nonrecursive
`lstat` on the volume root and candidate marker. It prints only status/type/containment,
numeric exit codes and sanitized error classifications. It never opens a database
file, lists private directories or follows a marker to read its contents. A symlink
marker is reported and refused: no attempt is made to resolve it.

```bash
/usr/bin/python3 -I -B - <<'PY'
import json, os, stat, subprocess, sys
C = '264d81d10e5243c62ca74e4167389039e126dfde24fd95b069fb9f1205a613cd'
V = 'uim-mysql-local-b4d-20261106-data'
D = ['/usr/bin/timeout', '10s', '/usr/bin/docker', '--host', 'unix:///var/run/docker.sock']
def inspect(label, args):
    try:
        p = subprocess.run(D + args, capture_output=True, text=True, timeout=11,
                           env={'PATH': '/usr/bin:/bin', 'LANG': 'C.UTF-8'})
    except (OSError, subprocess.TimeoutExpired) as e:
        print(json.dumps({'check': label, 'exit': None, 'error_type': type(e).__name__}))
        raise SystemExit(2)
    print(json.dumps({'check': label, 'exit': p.returncode,
                      'error': 'docker inspection failed; raw stderr suppressed' if p.returncode else None}))
    if p.returncode:
        raise SystemExit(2)
    try:
        return json.loads(p.stdout)
    except ValueError:
        print(json.dumps({'check': label, 'error': 'invalid JSON'}))
        raise SystemExit(2)
fmt = ('{"id":{{json .Id}},"name":{{json .Name}},"running":{{json .State.Running}},'
       '"status":{{json .State.Status}},"labels":{{json .Config.Labels}},'
       '"mounts":{{json .Mounts}}}')
c = inspect('container', ['container', 'inspect', '--format', fmt, C])
v = inspect('volume', ['volume', 'inspect', '--format',
    '{"name":{{json .Name}},"driver":{{json .Driver}},"created":{{json .CreatedAt}},'
    '"labels":{{json .Labels}},"mountpoint":{{json .Mountpoint}}}', V])
expected = '/var/lib/docker/volumes/' + V + '/_data'
mounts = c.get('mounts', [])
data = [m for m in mounts if m.get('Destination') == '/var/lib/mysql']
valid = (c.get('id') == C and c.get('name') == '/uim-mysql-local-b4d-20261106'
         and c.get('running') is False and c.get('status') == 'exited'
         and c.get('labels', {}).get('chs-uim.local-qa') == 'option-b-20261106'
         and v.get('name') == V and v.get('driver') == 'local'
         and v.get('created') == '2026-11-06T10:23:57+08:00'
         and v.get('labels', {}).get('chs-uim.local-qa') == 'option-b-20261106'
         and v.get('mountpoint') == expected and len(data) == 1
         and data[0].get('Type') == 'volume' and data[0].get('Name') == V
         and data[0].get('Source') == expected and len(mounts) == 2)
print(json.dumps({'check': 'target_identity', 'result': 'PASS' if valid else 'FAIL'}))
if not valid:
    raise SystemExit(2)
try:
    root = os.lstat(expected)
    marker = os.lstat(expected + '/mysql')
except OSError as e:
    print(json.dumps({'check': 'marker', 'result': 'UNAVAILABLE', 'errno': e.errno,
                      'error_type': type(e).__name__}))
    raise SystemExit(2)
kind = 'symlink' if stat.S_ISLNK(marker.st_mode) else ('directory' if stat.S_ISDIR(marker.st_mode) else 'other')
root_real = os.path.realpath(expected)
safe_root = stat.S_ISDIR(root.st_mode) and root_real == expected
contained = safe_root and kind == 'directory' and os.path.realpath(expected + '/mysql') == expected + '/mysql'
print(json.dumps({'check': 'marker', 'type': kind, 'root_is_real_directory': safe_root,
                  'contained_in_expected_volume': contained,
                  'uid': marker.st_uid, 'gid': marker.st_gid,
                  'mode': oct(stat.S_IMODE(marker.st_mode))}))
raise SystemExit(0 if contained else 2)
PY
```

**Limitations and additional administrator work:** This candidate-marker check is not
an effective `DATADIR` determination, an integrity test, or proof that startup is safe.
An administrator must separately establish the effective option-file include chain and
precedence, without printing unrelated values, and determine whether the container
root filesystem's `/docker-entrypoint-initdb.d` contains custom hook entries using a
genuinely read-only, non-secret metadata method. A stopped container's merged rootfs
may not be mounted; do not mount it, create a helper container, execute `mysqld` or
read arbitrary config/hook contents as a workaround under this procedure. If those
observations cannot be made safely with existing access, report **UNVERIFIED** and
request a separately reviewed method. Presence of hooks matters only if the verified
entrypoint takes its initialization branch; their absence alone does not prove safety.

The marker must be rechecked immediately before any separately approved start; Docker
metadata and filesystem checks are not atomic against a privileged concurrent actor.
Do not share secrets or unsanitized diagnostics. No start, relay, database operation,
SQL, application change or Git publication is authorized. Stage 2 remains blocked.

## Recovery decision — administrator boundary remains

On 6 November 2026 at `08:50:22 UTC`, a fresh bounded selected-field container
inspection exited **0**: exact ID/name, `exited`, recorded entrypoint/command and two
configured mounts match. At `08:50:23 UTC`, `docker diff` exited **0**; filtered
metadata showed no changed paths under `/etc/my.cnf`, `/etc/mysql`,
`/docker-entrypoint-initdb.d`, or the recorded entrypoint path. This writable-layer
observation does **not** enumerate image-baked config/hooks, establish effective option
precedence or attest volume contents. No database contents or secrets were read.

The preceding administrator command is **not executed** and is a candidate marker-only
check, not a complete startup-safety verifier. It requires administrator filesystem
access because the host user's nonrecursive `lstat` returned EACCES. Docker metadata and
previously inspected entrypoint/config were accessible without elevation. Effective
option-file chain and hook directory metadata remain unverified. No tested method was
established that covers all remaining checks without potentially reading secrets or
launching/mounting something. Do not present the marker-only check as sufficient.

**Decision:** prefer preservation, but do not start yet. Exact QA container and volume
identities previously matched; that is not evidence of damage. An authorized
administrator may run the marker command above and share sanitized output. Its safe
output requires `target_identity=PASS`, `type=directory`,
`root_is_real_directory=true`, `contained_in_expected_volume=true`, exit0. Even that
does not establish effective configuration, hooks, data health or eliminate ordinary
MySQL recovery writes. Separately reviewed safe methods and start authorization remain
necessary.

A disposable rebuild may be considered only after the owner explicitly decides current
data may be discarded and approves a precise plan: independently identify exact QA
container/network/volume and every consumer; verify synthetic-only data, no production
or staging links, retention/backup requirements and restoration needs; document exact
new resources/isolated network, credentials handling, startup/provisioning/migrations,
and rollback/acceptance; obtain separate approval for any removal or replacement. No
deletion, replacement, start, relay, SQL or provisioning is authorized by this report.
