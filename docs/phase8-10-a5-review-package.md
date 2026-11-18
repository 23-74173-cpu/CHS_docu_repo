# CHS SC · UIM — Phase 8.10 A-5 independent-review package

| | |
|---|---|
| Date | 18 November 2026 |
| Status | **A-5 COMPLETE** (`UIM-QA-A5-20261117-03`, fresh `UIM-QA-A5-20261117-04`, and fresh `UIM-QA-A5-20261118-01` after the 18 November A-8); baseline fingerprint approved for A-6. **A-6 `-02` PASS** on 18 November 2026 (`UIM-QA-A6-20261118-02`): 53 migrations, 15 CHECK constraints, 8 ledger rows, 20 fixture users, 22 tests / 115 assertions, 0 failures/errors/skips. Historical A-6 `-01`, `-02`, `-03` and `-04` refusals remain preserved. **A-7 PASS** on 18 November 2026 (`UIM-QA-A7-20261118-01`): stage-2 grants reduced to `SELECT, INSERT, UPDATE, DELETE`; post-run digest `7ac151393699153bd53fa2fa7a51bee6cd83d9c868e94952368d4d4fa8370e3e` approved after independent recomputation; `verify-existing` 22 tests / 115 assertions, 0 failures/errors/skips; post-verify ledger prefix unchanged, growth only; evidence `/home/joed/uim-qa-evidence/UIM-QA-A7-20261118-01`; `deployment_append_only` **NOT VERIFIED**. Phase 8.10 A-7 complete; Batch D unarmed |
| Commits | `1c35e14` (A-5), `a3ba951` (review fixes, A-7 post-run witness), `72bcc36` (A-7 post-verify re-check), `5ba5167` (blocker docs), `9defa54` (superseded source-v4 candidate, not accepted), `4adbdce` (corrected source-v4 candidate, used for A-6 `-01`), `75e3926` (source-v5 qualified-update guard, used for A-6 `-02` PASS), local `dev/continue` |
| Source-v5 | **ACCEPTED and used for A-6 `-02` PASS**: `8ae88a6b17e967f958801b139797fef31f91350cc35c1a67030fb32a6cb5cbb4` at commit `75e3926` (Laravel 13 table-qualified update guard; offline 112/112). Supersedes source-v4 `714acf4c17c4a18ce8934ffcf4a47c32fbb3185379b8175aba8784ecb798a6a2`. |
| Source-v3 | A-5 accepted `e614510c48765a4bfa7ec7d900b64ccd616ae1688126505951c3e2972b1800b3`; A-6 `-02` accepted `4492606ef9e7d17746be958757c56c1a1cc50100647c4b21bd4c47cc83881c15`; CHECK-parser correction `a99a6b315081c4708297a70f2025706bcb8c356392542a155f97cee4c193dde5` — **ACCEPTED and used for A-6 `-04`, which refused at CHECK validation**. Source-v4 candidate `257819df1200b356c47328a1776f6874d0a47f737b3f317749427ebb375007c9` (superseded); corrected source-v4 `714acf4c17c4a18ce8934ffcf4a47c32fbb3185379b8175aba8784ecb798a6a2` at commit `4adbdce` — used for A-6 `-01`; superseded by source-v5 |
| Owner direction | Q-5/Q-7: source-only implementation and review preparation; live execution only under the recorded approvals |

This package covers one change: the missing A-5 caller for the reviewed baseline loader and the
pre-run witness. Nothing else in Batch A was changed, and it supersedes no earlier record.

## 1. What changed

| File | Role |
|---|---|
| `scripts/qa/qa3316-a5-baseline.php` (`Qa3316A5Baseline`) | Contracts, plus the disarmed `dispatch()` for `baseline` and `witness-pre-run` |
| `scripts/qa/qa3316-a5-launch.sh` | Trusted-launcher body (handoff, lock, runtime, exec). Its first statement refuses unconditionally |
| `docs/patches/phase8-10-a5-arming.patch` | The **only** arming route. Unapplied |
| `tests/Unit/Qa3316A5BaselineTest.php` | 11 tests / 120 assertions, pure (vendor autoload, `--no-configuration`) |
| `tests/browser/a5-baseline-source.test.mjs` | 5 source/offline tests; applies the arming patch on a scratch copy only |

**Unchanged by the A-5 change** (asserted by the Node guard): `test-security-audit.sh`,
`security-audit-php.sh`, `security-audit-bootstrap.php`, `security-audit-console.php`,
`qa3316-audit-profile.php`, `qa3316-audit-witness.php`, the migrations and the A-3 contract
module. The later corrected source-v4 candidate (§8.14) changes only the CHECK tokenizer and its
fixtures; it is not part of this A-5 change.

## 2. Execution path once armed (both steps in one exclusive window)

```text
qa-instance-lock.py acquire exclusive 3316 -- <operator shell>
  /bin/bash -p scripts/qa/qa3316-a5-launch.sh baseline
    python3 -I: env hygiene → refuse approval/test/migration/DB_* vars → evidence dir policy
      → qa-instance-lock.py verify exclusive 3316 → security-audit-php.sh integrity (source-v3)
      → read A-4 credentials.env (digest-pinned, 0600/0700, outside checkout) → audit schema lock
      → private /tmp/opencode/a5-baseline-qa-* runtime + launch.json
    security-audit-php.sh a5 baseline → bootstrap (startup + source approval) → Qa3316A5Baseline::dispatch
      authorize (≤1 h window, source digest) → evidence location → held instance + schema locks
      → runner env → boot app, replace DB config with the exact runner profile
      → Qa3316AuditProfile::baseline()  [assertSession, assertServer, assertEmpty, 52 frozen paths]
      → write a5-baseline-receipt.json (or a5-baseline-failure.json), once, 0600, fsync
  /bin/bash -p scripts/qa/qa3316-a5-launch.sh witness-pre-run
    reads only witness.env (2 fields) → php with the wrapper's exact pinned options (no runner gate)
      → dispatch: witness env (no runner secret/lock/gate) → this run's receipt, no failure, no earlier witness
      → PDO as uim_qa3316_audit_ro → Qa3316AuditWitness::collect('pre-run') → a5-witness-pre-run.json
reviewer: python3 -I scripts/qa/qa3316-witness-recompute.py a5-witness-pre-run.json
owner: approves UIM_QA_APPROVED_BASELINE_SHA256 for A-6 from the recomputed value only
```

## 3. Safeguards to confirm

| Safeguard | Where | Offline evidence |
|---|---|---|
| Disarmed three ways | `ARMED = false`; launcher `A5_LAUNCH_ARMED=0` refusal is its first statement; no `a5` dispatch in the wrapper/bootstrap | Unit: dispatch refuses for every mode before `getenv`; direct CLI exits 2. Node: launcher exits 2 with armed-looking env |
| Exact target | `Qa3316AuditProfile::assertTarget` (runner env), `connectionProfile()` (whole replacement, `+00:00`, strict, one connection, no URL/socket) | 16 runner-env refusals; profile shape test |
| Least privilege, separate identities | Runner env refuses witness fields; witness env refuses `DB_*` runner secret, schema lock and wrapper gate; launcher reads one handoff per mode | 8 witness-env refusals; Node mode-isolation test |
| Lock ownership | Verify-only: `qa-instance-lock.py verify exclusive 3316`, `assertHeldLock` (exclusive holder is this inherited fd); schema lock in the reviewed namespace; no `LOCK_UN`, never removed | Unit lock tests; Node helper and namespace equality with `test-security-audit.sh` |
| Trusted baseline | Only `Qa3316AuditProfile::baseline()` (frozen 52-path manifest, ledger digest, empty schema); `verifySources()` before and after | Unit: one loader call, no `migrate` command |
| No self-approval | Receipt has no fingerprint; witness evidence is `NOT APPROVED`; the approved-baseline variable is refused in both processes | Unit receipt test |
| Private durable evidence | A-3 `assertEvidenceDirectory` policy; `writeOnce` (`x` mode, `0600`, fsync); no unlink/rename/truncate | Unit write-once and source tests |
| Fail closed, no replay or cleanup | Failure record (`cleanup: false`, `owner-review`, replay words refused); `baseline()` refuses a non-empty schema or existing repository; witness refuses after a failure or an earlier witness | Unit failure and ordering tests; 4/4 mutations detected |

## 4. Defect found and fixed during integration

The application's default `mysql` connection sets no session `timezone`.
`FreshQaBaseline::assertSession()`, called first inside `baseline()`, requires `+00:00`, so a
naive boot would refuse on every run. It would fail closed, but A-5 would be unusable. The A-5
boot therefore replaces `database` whole with the exact runner profile, as the Batch D case
profile does, and verifies it.

## 5. Reviewer questions (answered in §7)

1. The witness uses the wrapper's PHP options directly so that it does not carry the runner gate
   that `collect()` refuses. Is the option-for-option equality guard sufficient?
2. Evidence durability: file `fsync` only. PHP cannot `fsync` a directory. Is that acceptable for
   Q-13, or should the operator add a directory sync?
3. The approval expiry is enforced in PHP, after the launcher has read the runner handoff (as in
   the existing Batch A runner). Should the launcher also refuse an expired window first?
4. `qa-instance-lock-coverage.test.mjs` does not list the A-5 launcher, because it verifies an
   inherited window and never acquires one. Confirm that the verify-only classification is
   correct.

## 6. Arming (after review, a separate owner step)

Apply `docs/patches/phase8-10-a5-arming.patch`. It changes exactly two lines (`ARMED` and the
launcher switch) and adds one wrapper case and one bootstrap branch. It applies cleanly with or
without the instance-lock patch. Then re-run the two offline suites, re-measure source-v3, and
have the owner accept the new digest. Arming authorizes nothing by itself: A-5 still needs A-3
and A-4 complete and its own approval window.

## 7. Same-agent review, 17 November 2026 (not independent)

The implementing agent reviewed `1c35e14`. **This is not an independent approval.** Defects found
and fixed in `a3ba951` (each has a regression test that fails without the fix):

| ID | Defect | Fix |
|---|---|---|
| R-1 | Each launcher run minted a new `run_uuid`, but the witness requires the baseline receipt's run id, so `witness-pre-run` could never pass (fail-closed, but A-5 was unusable) | Witness modes take the run id from the private receipt (`0600`, `O_NOFOLLOW`, bounded) before any credential read; PHP still rechecks the binding |
| R-2 | Evidence files were fsynced but their directory entries were not. §5 Q2 assumed PHP cannot fsync a directory; it can (`QaAuditEvidenceVault` does) | `writeOnce()` fsyncs the directory after each file |
| R-3 | The launcher read the runner handoff before checking the approval window | It refuses an expired or over-one-hour window before the lock check and any credential read |

Answers to §5:
1. **Witness PHP options:** sufficient. The environment is built explicitly (no inherited keys),
   the options are guarded option-for-option against the wrapper, and the bootstrap re-runs
   `assertStartup()`: no ini, the exact extension set, and the PHP binary.
2. **Directory sync:** fixed (R-2).
3. **Early expiry:** fixed (R-3).
4. **Lock classification:** verify-only is correct. A-5 and A-7 never acquire the instance lock.
   The only lock they create is the audit schema lock (baseline mode only), the same file the A-6
   runner takes. Without Q-8, `test-security-audit.sh` checks **no** instance window, so the Q-8
   runner section is a hard prerequisite of A-6 (guarded in `a5-baseline-source.test.mjs`).

Also checked, no defect: runner and witness process separation; the exact target, accounts and
grants (`assertTarget`, `assertServer`, witness `assertGrants` = `SELECT, SHOW VIEW`); the source
digest bound in launch and receipt; `verifySources()` around the loader; the UTC session
(`connectionProfile`); write-once with no unlink, rename or truncate; the failure record with no
replay advice; no fingerprint in the runner receipt.

**A-7 post-run witness (`a3ba951`):** `witness-post-run` runs as the witness only, in its own
approval window, bound to this A-5 run. It needs the pre-run evidence, runs once, and refuses
unless the post-run snapshot is exactly the pre-run schema plus `security_audit_events` and its
single migration row. Only the `users` and ledger counts may change.
`witness-post-verify` (`72bcc36`) runs after `verify-existing`, once. It requires the same
schema and migrations as post-run, every earlier ledger row digest unchanged, and growth only.

**For the independent reviewer:**
- `git diff 5cdf991..72bcc36 -- scripts/qa tests docs/patches` together with `git show 1c35e14`, plus §2–§4 above;
- run `php vendor/bin/phpunit --no-configuration --do-not-cache-result --bootstrap vendor/autoload.php tests/Unit/Qa3316A5BaselineTest.php`
  and `node --test tests/browser/a5-baseline-source.test.mjs`;
- confirm R-1 to R-3 independently, and record PASS / CHANGES REQUIRED here with the reviewer's
  name and date.

Not covered by any offline test: real PDO types, live grants and the effect of fsync on the real
filesystem. Those are first observed at A-5 and A-7.

## 8. Independent review scope, prepared 17 November 2026

The independent reviewer must cover the three commits **and** the Q-8 instance-lock patch
together, so that the remaining activation changes are judged as one set.

| Object | Exact reference | Why it is in scope |
|---|---|---|
| A-5 runner + witness | `1c35e14` | Baseline/pre-run integration, launcher, disarmed dispatch |
| R-1…R-3 fixes + A-7 post-run | `a3ba951` | Witness binding, directory fsync, credential read order, `witness-post-run` |
| A-7 post-verify | `72bcc36` | `witness-post-verify` prefix-unchanged/growth-only check |
| A-5 arming patch | `docs/patches/phase8-10-a5-arming.patch` | The only route from unarmed to runnable; must be reviewed unapplied |
| Q-8 runner section | `docs/patches/phase8-10-instance-lock-runners.patch` | Gives `test-security-audit.sh` the instance-window check A-6/A-7 need |

Review commands (read-only; no live target):

```bash
git show --stat 1c35e14 a3ba951 72bcc36
git diff 5cdf991..72bcc36 -- scripts/qa tests docs/patches
git apply --check docs/patches/phase8-10-a5-arming.patch
git apply --check docs/patches/phase8-10-instance-lock-runners.patch
php vendor/bin/phpunit --no-configuration --do-not-cache-result \
  --bootstrap vendor/autoload.php tests/Unit/Qa3316A5BaselineTest.php
node --test tests/browser/a5-baseline-source.test.mjs tests/browser/security-audit-qa-source.test.mjs
```

Reviewer must confirm, independently:

1. The unarmed state is real in all three routes (`ARMED = false`, launcher first-statement
   refusal, no `a5` dispatch in wrapper/bootstrap) and the arming patch only flips that switch.
2. The runner and witness environments are disjoint; the witness file cannot carry a runner
   secret and the runner file cannot carry a witness secret.
3. The instance lock is verify-only in A-5/A-7 and the schema lock is acquired in the reviewed
   namespace; neither is ever removed.
4. Evidence is write-once, fsynced, outside the checkout, and a failure record cannot be read as
   a success or advise a replay.
5. The Q-8 runner section checks the same inherited exclusive window the A-5 launcher verifies,
   and refuses a missing/contended/wrong-port lock **before** any credential or PDO access.
6. The witness binds to the baseline receipt's run id (R-1), not a freshly minted one.
7. `witness-post-run` and `witness-post-verify` refuse on any schema drift, earlier-row change or
   reordering, and run once.
8. Nothing in the set adds a recovery, read, proof or retry endpoint; nothing self-approves a
   digest.

### 8.1 Review result — 17 November 2026

- Reviewer: OpenCode agent session, model `opencode/deepseek-v4.1-flash-free`, at the owner's
  request. This is an agent review of the source and offline guards, not the third-party
  sign-off §0/§4 requires; the reviewer also authored parts of this package.
- Reviewed: `1c35e14`, `a3ba951`, `72bcc36`; `docs/patches/phase8-10-a5-arming.patch`;
  `docs/patches/phase8-10-instance-lock-runners.patch` (both unapplied, `git apply --check`
  clean on the current tree).
- Tests: PHPUnit `tests/Unit/Qa3316A5BaselineTest.php` 15/15 (152 assertions); `node --test`
  `tests/browser/a5-baseline-source.test.mjs` (7/7) and `tests/browser/security-audit-qa-source.test.mjs`
  (106 tests total, 0 failed). No DB, Docker, credential, lock or live operation.
- Requirements 1–4 and 6–8: PASS. Requirement 5: FAIL (F-1).
- **Verdict: CHANGES REQUIRED.**

**F-1 (Medium) — Q-8 verifies the instance window after the handoff read.**
`docs/patches/phase8-10-instance-lock-runners.patch`, hunk `@@ -203,6 +203,15 @@` for
`scripts/qa/test-security-audit.sh`. In the patched file `credentials.env` is opened at line 109
and parsed into `fields` at 122, while `instance_fd = int(inherited['UIM_QA_INSTANCE_LOCK_FD'])`
and the `verify exclusive` call sit at 209–213. Requirement 5 requires the refusal **before** any
credential access; this is the same class as R-3. Impact: with Q-8 applied, A-6/A-7 reads and
digest-checks the runner credential before confirming the inherited exclusive 3316 window. The
window is still verified before PDO/app boot, so no database effect can occur without the lock,
but the documented control is not met.
Minimal correction: move the six added lines to immediately after the integrity gate (after the
`subprocess.run([... 'integrity'] ...)` block, before `selector = inherited['UIM_QA_SECRET_DIR']`)
and pass `inherited['UIM_QA_EXPECTED_PORT']` — required present at lines 77–85, equality-checked
with `DB_PORT` at 142 and port-validated by `qa-instance-lock.py` — instead of `fields['DB_PORT']`.
Add an ordering assertion to `tests/browser/a5-baseline-source.test.mjs` over the scratch copy
after Q-8: `indexOf("'verify', 'exclusive'") < indexOf("credentials.env")`.

**Observations (non-blocking).**
O-1: `Qa3316A5Baseline::assertHeldLock` and `qa-instance-lock.py verify` probe contention and then
re-`flock` the inherited descriptor; the narrow TOCTOU can only make this process take the
exclusive lock itself, never permit concurrent access.
O-2: witness JSON carries no `run_uuid`; R-1 is met by the launcher's receipt-derived `run_uuid`
plus the write-once evidence directory. Recording the run id in the witness document would make
the binding explicit.
O-3: `readLaunch()` checks owner, mode and size but not `nlink === 1` (unlike `readEvidence()`);
low risk inside the 0700 runtime.

A-5 remains unarmed; this result authorizes no activation, patch application or live run.

### 8.2 Final review result — 17 November 2026

- Reviewer: OpenCode agent session, `opencode/deepseek-v4.1-flash-free`; same independence
  caveat as §8.1.
- Reviewed: `30d4468` (HEAD), `1c35e14`, `a3ba951`, `72bcc36`; Q-8 patch blob `fd05c63`
  (sha256 `3f6e2965…`), arming patch sha256 `15f15cdc…`.
- **F-1 correction: not present.** `git diff HEAD -- scripts tests docs/patches` is empty and the
  Q-8 patch still carries hunk `@@ -203,6 +203,15 @@` with `fields['DB_PORT']`. On a scratch
  copy with Q-8 and the arming patch applied together, `credentials.env` opens at line 109 and
  the instance `verify exclusive` runs at 210 (`ordering_ok: false`).
- **Regression test: none added.** `tests/browser/a5-baseline-source.test.mjs` line 112 still
  matches `fields['DB_PORT']`; no test compares the instance verify position to the handoff read.
  The current suite therefore passes on the defective patch (PHPUnit 15/15, 152 assertions;
  node 106/106), so it cannot detect F-1.
- The recommended assertion (lock index before credential index) fails on the current patch and
  passes on the corrected placement; a scratch edit that moves the block after the integrity gate
  with `inherited['UIM_QA_EXPECTED_PORT']` compiles (`py_compile` rc 0) and yields
  `ordering_ok: true`.
- R-1…R-3 remain intact: no source, test or patch change since `72bcc36`; launcher lines
  121/135/163 and baseline PHP 207–210 are unchanged.
- Both patches still apply together cleanly on a scratch copy.
- Requirements 1–4 and 6–8: PASS. Requirement 5: FAIL (F-1).
- **Verdict: CHANGES REQUIRED.**

The correction must be committed (patch hunk moved before `selector = inherited['UIM_QA_SECRET_DIR']`,
port taken from `inherited['UIM_QA_EXPECTED_PORT']`) with the ordering assertion, then re-reviewed.

### 8.3 F-1 correction implemented — 17 November 2026

The Q-8 patch now verifies the inherited exclusive instance window immediately after the
integrity gate and before `selector = inherited['UIM_QA_SECRET_DIR']` and the `credentials.env`
open, using `inherited['UIM_QA_EXPECTED_PORT']` (required present by `expected_keys`); the
`('DB_PORT', 'UIM_QA_EXPECTED_PORT')` equality check is unchanged.

`tests/browser/a5-baseline-source.test.mjs` now asserts the corrected ordering on a scratch copy
with the patch applied, and includes a negative control that moves the block back to the original
post-handoff position and requires the same predicate to reject it. Running the new test against
the original patch (HEAD before the correction) fails at
"verify before selector and credentials.env"; against the corrected patch it passes.

Verification: PHPUnit `Qa3316A5BaselineTest` 15/15 (152 assertions); node
`a5-baseline-source` 8/8 and `security-audit-qa-source` 107/107 total; both patches apply
together on a scratch copy. R-1…R-3 are untouched (no `scripts/qa` change since `72bcc36`).
Correction commit: the `fix(qa): …` commit on `dev/continue` (this change).

This supersedes the §8.2 F-1 finding for the corrected patch; independent re-review remains the
activation gate and A-5 stays unarmed.

### 8.4 Final agent review — 17 November 2026

- Reviewer: OpenCode agent session, `opencode/deepseek-v4.1-flash-free`. **Not independent**:
  the same agent authored §8 and the F-1 correction. This does not satisfy the §0/§8
  independent-review gate.
- Reviewed: `3ba9107` (HEAD), `1c35e14`, `a3ba951`, `72bcc36`; corrected Q-8 and arming patches.
- F-1 corrected: the patched runner verifies the instance window at line 104, before
  `selector` (109) and `credentials.env` (118); the port comes from
  `inherited['UIM_QA_EXPECTED_PORT']`; the `('DB_PORT', 'UIM_QA_EXPECTED_PORT')` equality check
  at 151 is unchanged.
- The regression test detects the original defect: against `30d4468` it fails 2 of 8
  (ordering false, old port source); against `3ba9107` it passes 8/8.
- R-1…R-3 intact: no `scripts/qa` change since `72bcc36`.
- Requirements 1–8: PASS on the corrected set.
- Both patches apply together on a scratch copy; `bash -n` clean.
- Tests: PHPUnit `Qa3316A5BaselineTest` 15/15 (152 assertions); node `a5-baseline-source` +
  `security-audit-qa-source` 107/107.
- **Verdict: PASS (agent review). Activation withheld:** the documented independent review has
  not happened, so the patches are not applied and source-v3 is not re-measured.

### 8.5 Owner waiver and activation — 17 November 2026

The owner explicitly waived the independent-review gate and authorized activation
("Record owner waiver; activate now"). This is the recorded substitute for the §0.1 / §8
independent reviewer PASS; the review of record remains the agent review in §8.4, which is
not third-party independent.

- Applied in one local commit: the A-5 arming patch and the Q-8 `test-security-audit.sh`
  section of the instance-lock patch, plus the F-1 propagation fix in
  `qa-instance-lock-coverage.test.mjs` and the armed-state guards in
  `a5-baseline-source.test.mjs`, `qa-instance-lock.test.mjs` and `Qa3316A5BaselineTest`.
- Focused tests: PHPUnit `Qa3316A5BaselineTest` 15/15 (152 assertions); node
  `a5-baseline-source` 8/8, `qa-instance-lock` 11/11, `qa-instance-lock-coverage` 6/6
  and `security-audit-qa-source` 99/99 (124 total).
- Batch D remains unarmed. No live A-5/A-6/A-7 run, credential, database or Docker access.
- Source-v3 `7814ad0130bb9a63d0dc0c4d0663218233013b8a142eb69be60f604ba3cebdd8`
  (11,063 paths) — **ACCEPTED by the owner on 17 November 2026** for A-5…A-7.

### 8.6 Runtime integration correction — 17 November 2026

The first armed A-5 attempt (`UIM-QA-A5-20261117-01`) passed the launcher's hidden handoff
check (both `launch.json` files exist) but refused inside PHP. Source inspection found two
coupled defects in the A-5 caller:

1. `Qa3316A5Baseline::application()` booted the full console kernel and passed the
   `Illuminate\Foundation\Application` to `Qa3316AuditProfile::baseline()`. The provider
   requires the exact bare `Illuminate\Container\Container`, so an Application can never
   satisfy `Container::getInstance() === $container`.
2. The booted testing configuration kept `committees.allow_demo = true`. The provider requires
   `false`, and the folders migration would create demo roots (11 folders instead of the
   expected 4).

The correction uses the existing `LocalQaDatabase` isolated-container pattern. A-5 now builds
a bare Container with `env=testing`, the exact 3316 connection profile, an array cache, the
facade application, and the Eloquent connection resolver. Its config is built from
`config/committees.php` with `allow_demo` forced to `false`; there is no Application or console
boot. `Qa3316AuditProfile::baseline()` is unchanged. A-7's post-run/post-verify paths use PDO
only and never instantiate the provider, so they need no correction.

Focused offline evidence:

- PHPUnit `Qa3316A5BaselineTest` 16/16 (167 assertions), including a real container build and
  `IsolatedQaContactProvider::scope()`/`current()` integration test with no DB connection;
  `FreshQaBaselineSourceTest` 33/33 (356 assertions).
- Node `a5-baseline-source` 8/8, `qa-instance-lock` 11/11 and
  `batch-d-preparation-source` 5/5.
- The new source-v3 is
  `e614510c48765a4bfa7ec7d900b64ccd616ae1688126505951c3e2972b1800b3` (11,063 paths). It
  supersedes `7814ad…bdd8` for A-5…A-7 and must be the owner's
  `UIM_QA_APPROVED_SOURCE_SHA256`.

The failed attempt's evidence is retained and `UIM-QA-A5-20261117-01` is consumed. If the
owner's read-only schema check shows exactly one empty `migrations` table and no other
objects, the minimum recovery is an explicitly authorized `DROP TABLE migrations` in
`test_uim_qa3316_audit`; any other state is not replayed. A fresh approval id, expiry and
evidence directory are required. No live execution, cleanup or schema change was performed by
this correction.

### 8.7 A-5 completion and baseline approval — 17 November 2026

The fresh owner window `UIM-QA-A5-20261117-03` completed both A-5 steps in one run:

- `a5-baseline-receipt.json`: `operation=a5-baseline`, `outcome=baseline-loaded`, source
  `e614510c48765a4bfa7ec7d900b64ccd616ae1688126505951c3e2972b1800b3`, 52 migrations, no
  ledger, 0 users, 4 council contacts, 4 folders.
- `a5-witness-pre-run.json`: `phase=pre-run`, `for_mode=apply-and-test`, schema
  `test_uim_qa3316_audit`, witness `uim_qa3316_audit_ro@%`, and the witness remains
  labelled `NOT APPROVED`.

The runner-independent recomputation

```text
python3 -I scripts/qa/qa3316-witness-recompute.py \
  /home/joed/uim-qa-evidence/UIM-QA-A5-20261117-03/a5-witness-pre-run.json
```

returned `85e571ea4210ec5784f535a2c05170ed1e0a215601fea3092948e0d8e61090d4`, byte-for-byte
equal to the witness field and the owner's independent value. The owner approved that value as
`UIM_QA_APPROVED_BASELINE_SHA256` for the A-6 `apply-and-test` mode.

A-6 is separately authorized as one bounded `apply-and-test` under
`UIM-QA-A6-20261117-01`; the runner consumes the private A-4 handoff internally, so the
agent may invoke it under that approval while direct credential access remains prohibited.
The first attempt refused before baseline; see §8.8. A-6 later passed and A-7 completed as
`UIM-QA-A7-20261118-01`; the post-run fingerprint was separately approved for
`verify-existing` (execution plan §3b).

### 8.8 A-6 first attempt: generated-cache mode correction — 17 November 2026

The owner's single `UIM-QA-A6-20261117-01` run exited `2`. Evidence is preserved at
`/home/joed/uim-qa-evidence/UIM-QA-A6-20261117-01`; `a6-result.json` is empty and the stderr
contains only the bootstrap/dependency refusal. The runtime is
`/tmp/opencode/security-audit-qa-6nglea5y`.

The failure was in `SecurityAuditQa::application()` after `Kernel::bootstrap()`:
Laravel's generated `packages.php` and `services.php` were mode `0700` because the runner
uses `umask(0077)`; `SecurityAuditRuntime::assertGeneratedData()` requires `0600`. The
shutdown guard repeated the included-file check and printed the second line. No
`baseline.json`, `testing.json`, `result.json` or `junit.xml` exists, so the ledger migration
and PHPUnit dispatch (both after the baseline write) did not run. The A-5 baseline was not
written by this attempt; no live DB read was performed.

The correction adds `SecurityAuditQa::normalizeGeneratedData()`, which chmods only those two
known caches to `0600` and revalidates their literal-array content. `application()` calls it
after bootstrap and before `verifyIncluded()`, with a best-effort call on bootstrap failure.
Coverage: `tests/Unit/SecurityAuditGeneratedDataTest.php` (1 test / 6 assertions) and the
`security-audit-qa-source` order guard (100/100). A one-off offline `application()` boot
(synthetic runtime/lock, dummy DB password, no connection) also returned
`environment=testing` with both caches at `0600`. New source-v3
`4492606ef9e7d17746be958757c56c1a1cc50100647c4b21bd4c47cc83881c15` was **accepted by the
owner for `UIM-QA-A6-20261117-02`**. The old approval id is consumed; a retry needs a fresh
id/window and the corrected source digest. The owner-authorized policy permits the agent to
invoke an approved runner that consumes its own private handoff; direct credential access
remains prohibited.

### 8.9 A-6 second attempt: MySQL CHECK rendering correction — 17 November 2026

`UIM-QA-A6-20261117-02` executed once under the fresh approval and exited `2`. Evidence is
preserved at `/home/joed/uim-qa-evidence/UIM-QA-A6-20261117-02`; `baseline.json` exists and
matches `85e571ea4210ec5784f535a2c05170ed1e0a215601fea3092948e0d8e61090d4`. The stderr
contains only `Isolated QA bootstrap refused; no retry or cleanup attempted.`; no
`testing.json`, `result.json`, `tests.out`, `tests.err` or `junit.xml` exists. The runtime is
`/tmp/opencode/security-audit-qa-zm23qcf_`.

The baseline and the sole ledger migration succeeded: the isolated
`test_uim_qa3316_audit.security_audit_events` table exists. `ledgerSchema()` then refused at
`assertChecks()`. MySQL 8.0.45 returns `CHECK_CLAUSE` values with redundant parentheses and
`_latin1\\'…\\'` escaped literals, and rewrites `NOT (A AND B)` to `A <> … OR B <> …`. The old
lexical comparator rejected this harmless rendering. A disposable MySQL 8.0.45 reproduction
confirmed the 24 columns, 9 indexes, 15 `ENFORCED` checks and zero foreign keys matched the
migration; only the comparator failed. PHPUnit did not run.

`SecurityAuditQa::normalizeCheck()` now parses the limited expression grammar, discards
redundant parentheses, accepts only `_latin1` escaped literals (one or two backslashes), and
normalizes De Morgan/comparison negation. Unsupported introducers, unknown
functions/subqueries, comments, escapes, changed literals/operators and meaningful regrouping
still fail closed. The new live fixture `tests/browser/security-audit-live-checks.json` covers
the exact MySQL rendering; `security-audit-qa-source` passed 101/101 at that time (including
a tampered live-literal rejection), and `SecurityAuditGeneratedDataTest` passed 1/1 (6
assertions). The correction source-v3 is
`a99a6b315081c4708297a70f2025706bcb8c356392542a155f97cee4c193dde5`; the owner **accepted**
it on 17 November 2026. The `-02` approval is consumed; no retry, cleanup, A-7 execution or
Batch D activation occurred. `deployment_append_only` remains **NOT VERIFIED**.

### 8.10 A-6 third approval: blocked by the existing ledger — 17 November 2026

The owner accepted source-v3
`a99a6b315081c4708297a70f2025706bcb8c356392542a155f97cee4c193dde5` and issued
`UIM-QA-A6-20261117-03`. The fingerprint was independently recomputed from the clean checkout
at commit `6e96a3f` and matched. Prior evidence checksums still verify, and the A-5 witness
recomputes to `85e571ea4210ec5784f535a2c05170ed1e0a215601fea3092948e0d8e61090d4`.

No A-6 run was attempted. `SecurityAuditQa::baseline()` requires
`security_audit_events` to be **absent** for `apply-and-test`; the `-02` attempt already
committed that sole migration. The runner has no resume mode, and re-running the migration is
not supported. A fresh `apply-and-test` would refuse at the baseline assertion before any
test. The isolated container remains exited and its volume is preserved.

Evidence: `/home/joed/uim-qa-evidence/UIM-QA-A6-20261117-03` (`a6-preparation-blocker.json`,
`SHA256SUMS`). No database reset, ledger drop, migration replay, test execution, A-7
execution, Batch D arming, push or deployment occurred. Recovery requires either the
separately approved A-7 `verify-existing` path (with a separately approved post-run
fingerprint) or the separately approved A-8 controlled disposal/reset and re-provisioning.
Neither is authorized by this record; the owner-authorized recovery is recorded in §8.11.

### 8.11 A-8 recovery and fresh A-5 baseline — 17 November 2026

The owner authorized the bounded A-8 → A-3 → A-4 → A-5 → A-6 recovery. The A-8 record is
`/home/joed/uim-qa-evidence/UIM-QA-A8-20261117-01`. It verified the exact container
`812961ac3191b18beda66f991d1f1089275daf7cb32d800927d97c6514595981`, volume
`uim-mysql-qa-3316-20261111-data`, network `uim-mysql-qa-3316-20261111-net`, image
`mysql:8.0.45@sha256:4af1f8815716546f5b12410f7621f37f93db8dd11a184706ef59111930b8c2ff`
and server UUID `ce0ac410-ddaf-11f1-b0a3-d6b545af897c`, then logically dropped only
`test_uim_qa3316_audit` and its two audit accounts. The container, volume, network, image
and browser/phpunit schemas/accounts were preserved; no broad prune was used.

A-3 `-03` refused at `lock-verify-refused` (the Python subprocess closed the inherited lock
descriptor) and `-04` refused after stage one (the post-state query returned `N` instead of
`0` for `account_locked`/`password_expired`); both partial states were disposed and recorded.
`UIM-QA-A3-20261117-05` then completed with a 1,354-byte receipt and all A-3 contracts PASS.
A-4 was revalidated as `UIM-QA-A4-20261117-01`: runner handoff
`4de6d2751b0cf3ec52dfbef5c46e02b99cda15ff09aa44b22db16d3b809b4213`, witness handoff
`03ead99953a06ebf1e2354fc1637c95008605c5e0cf47c52b700ce29acbfc588`; passwords match the
A-3 secrets and the witness digest matches the A-3 record.

`UIM-QA-A5-20261117-04` completed a fresh baseline + pre-run witness: 52 migrations, ledger
absent, run UUID `cb76cd62-0b31-4687-9d19-303325326738`. The fresh recomputation
`85e571ea4210ec5784f535a2c05170ed1e0a215601fea3092948e0d8e61090d4` was approved as the
fresh `UIM_QA_APPROVED_BASELINE_SHA256`; it was not copied from `-03`.

### 8.12 A-6 fourth attempt refused at CHECK introducer — 17 November 2026

`UIM-QA-A6-20261117-04` used accepted source-v3
`a99a6b315081c4708297a70f2025706bcb8c356392542a155f97cee4c193dde5` and one
`apply-and-test` run. It passed the fresh baseline and applied the sole ledger migration:
53 migrations, 37 tables, `security_audit_events` present with 0 rows. It then exited `2`
without `testing.json`, `result.json` or `junit.xml`; 0 tests ran.

The root cause is the live CHECK rendering: MySQL 8.0.45
`information_schema.CHECK_CLAUSE` returns `_utf8mb4\'…\'` introducers (for example
`_utf8mb4\'anonymous\'`), while the accepted `normalizeCheck()` tokenizer accepted only
`_latin1\'…\'`; the source-v3 live fixture also used `_latin1`. The runner refused at
`assertChecks()` before PHPUnit dispatch. No cleanup, destructive retry, A-7 execution,
Batch D arming, push or deployment occurred. Evidence:
`/home/joed/uim-qa-evidence/UIM-QA-A6-20261117-04` (`a6-failure.json`,
`a6-ledger-schema.txt`, `a6-post-run-invariants.txt`, `SHA256SUMS`).

### 8.13 Superseded source-v4 candidate — 17 November 2026

This candidate accepted any `_[a-z0-9]+` charset introducer with one or two escaped quotes.
It was **not accepted and is superseded by §8.14**; the broader introducer/quoting acceptance
was removed. Its digest was
`257819df1200b356c47328a1776f6874d0a47f737b3f317749427ebb375007c9` at commit
`9defa54d00cbd214e0ff96d0ce342c27faf1d5fa`; it was not executed. The `-04` ledger remains.

### 8.14 Corrected source-v4 candidate — 17 November 2026

`normalizeCheck()` now accepts only the explicitly observed `_latin1` and `_utf8mb4`
introducers. Escaped literals require exactly one backslash; doubled escapes, bare escaped
literals, mixed quoting and unsupported introducers fail closed. Literal values, operators
and meaningful grouping remain strict. All 15 `CHECK_CLAUSE` rows were extracted verbatim
from `a6-ledger-schema.txt` into `tests/browser/security-audit-a6-ledger-checks.txt`; the
same `assertChecks()` comparator accepts 15/15 under `_utf8mb4` and the `_latin1`
representation. The extracted fixture checksum is
`3fffc35aa4bbf694779af7c144d7d46754171bd70dfa24283ac4389a8986cd6f`; the source evidence
checksum is `27bcf09a781086cc8b892d4ba1e96425835a65d6a5471f4dc74669ab4f84719f`.
Negative regressions cover changed literals/operators/grouping, unsupported introducers,
doubled/bare/mixed/unbalanced quoting, and missing/additional constraints.

The post-`assertChecks()` path was reviewed through PHPUnit dispatch, JUnit/evidence
summarization and post-run invariants. JUnit summarization was hardened to count `testcase`
nodes and verify published totals, so a nested or split report cannot be read as only the
first suite. No other deterministic blocker was found offline. `security-audit-qa-source`
passes 111/111; `php -l` and Pint pass. The corrected candidate digest is
`714acf4c17c4a18ce8934ffcf4a47c32fbb3185379b8175aba8784ecb798a6a2` at commit `4adbdce`.
It was used for A-6 `-01`, which passed the fresh baseline and ledger, then ran 22 tests
with 5 errors and 1 failure because Laravel 13 emitted table-qualified `users.updated_at` in
an allowed update. That run is preserved and was not retried. Source-v5 (§8.15) corrects
only that query guard. `deployment_append_only` remains **NOT VERIFIED**.

### 8.15 A-6 PASS after source-v5 guard correction — 18 November 2026

The owner-authorized fresh A-8 → A-3 → A-4 → A-5 → A-6 sequence completed. No A-7,
Batch D, production database, push or deployment was touched in that sequence; A-7 was
subsequently completed as `UIM-QA-A7-20261118-01` (execution plan §3b).

- **A-8:** `UIM-QA-A8-20261118-01` logically dropped only the audit schema and its two
  accounts; the container, volume, network, image and browser/phpunit resources were
  preserved.
- **A-3/A-4:** `UIM-QA-A3-20261118-01` recreated the stage-1 schema/accounts with receipt
  `c7f2938f68c46f4125efc3a21c436d35dd1b30cdc1beccb5e1c0a8d4b8539f12`; the receipt-order
  correction was recorded without SQL replay. `UIM-QA-A4-20261118-01` revalidated the
  existing handoffs (`4de6d275…b4213` runner, `03ead999…c588` witness); no secret values
  were recorded.
- **A-5:** `UIM-QA-A5-20261118-01` loaded 52 migrations with no ledger and collected a
  fresh pre-run witness. Independent recomputation produced
  `85e571ea4210ec5784f535a2c05170ed1e0a215601fea3092948e0d8e61090d4`, matching the witness
  and approved for A-6.
- **A-6:** `UIM-QA-A6-20261118-02` used source-v5
  `8ae88a6b17e967f958801b139797fef31f91350cc35c1a67030fb32a6cb5cbb4` at `75e3926` and
  migration `bb7c42169630902479db23453c02ae06c0bfe7f240e361d379afff71d1768c2e`. One
  `apply-and-test` run exited `0`.
- **Verified:** 53 migrations; `security_audit_events` present with 15 CHECK constraints and
  8 rows; 20 fixture users; 37 tables; no triggers, events, routines, foreign keys or
  lingering QA sessions. JUnit and `result.json` agree on 22 tests / 115 assertions /
  0 failures / 0 errors / 0 skips.
- **Evidence:** `/home/joed/uim-qa-evidence/UIM-QA-A6-20261118-02`; `SHA256SUMS` verified;
  `deployment_append_only` remains **NOT VERIFIED**.

A-7 was subsequently authorized and completed as `UIM-QA-A7-20261118-01`: stage-2 REVOKE,
separately approved post-run digest, `verify-existing`, and the post-verify prefix proof
(execution plan §3b). Batch D remains unarmed; a future disposal is a separate A-8 decision.
