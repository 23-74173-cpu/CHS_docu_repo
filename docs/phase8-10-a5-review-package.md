# CHS SC · UIM — Phase 8.10 A-5 independent-review package

| | |
|---|---|
| Date | 17 November 2026 |
| Status | **SOURCE-ONLY, UNARMED, NOT REVIEWED, NOT EXECUTED.** Phase 8.10 PENDING |
| Commit | `1c35e14` (local `dev/continue`) |
| Source-v3 | `a0e5d1cf4515944b463d5d18bbc8b5dabd0676a700ea0d6a5a0bd98b216474b0`, 11,063 paths — **PENDING OWNER ACCEPTANCE** |
| Owner direction | Q-5/Q-7: source-only implementation and review preparation; no live execution |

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

**Unchanged** (asserted by the Node guard): `test-security-audit.sh`, `security-audit-php.sh`,
`security-audit-bootstrap.php`, `security-audit-console.php`, `qa3316-audit-profile.php`,
`qa3316-audit-witness.php`, the migrations and the A-3 contract module.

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

## 5. Reviewer questions (open)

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
