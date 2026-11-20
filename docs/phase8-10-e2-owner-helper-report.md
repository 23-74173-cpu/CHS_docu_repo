# Phase 8.10 E2 — Batch D owner helper report

Status: **E2 PILOT CASE 01 INTERRUPTED — RECOVERY PREPARED, NOT EXECUTED** (20 November 2026 PHT).

E1 completed and `state-init` succeeded. Pilot Case 01 reached `created` and then stopped at
`validate-runner-granted`, before any baseline, runner, witness, probe or terminal step. The case
is still `created` and active; its schema exists with zero tables. The reported "ledger head did
not advance" was a misread of the initialization anchor `state-head.json` (generation 0). The live
ledger is generation 1 and the custody journal agrees with it.

The source corrections in this report are measured, not accepted. They add raw MySQL output,
read-only ledger inspection, the supported `recover()` path, journal-tail resume, failed-case
resume and terminal-token handling. Recovery closes Case 01 as `failed-revoked`; it does not retry
the case. This report does not authorize a retry, E3, reset, disposal, push or deploy.

`deployment_append_only` remains **NOT VERIFIED**. Event completeness for the 30 cases without
contracts remains **NOT VERIFIED**.

## What happened

1. E1 started the existing `uim-mysql-qa-3316-20261111` container and waited for MySQL. The
   container, volume, network and loopback publication were not recreated.
2. `state-init` initialized the ledger at generation 0 and wrote the owner state-head at
   generation 0. The custody journal was empty.
3. Pilot Case 01 performed `created`:
   - the ledger advanced to generation 1 with entry `test_uim_qa3316_batchd_c01:created`;
   - the active run became `44bea9d4-6256-46fd-a54e-ef88363cc317`;
   - the owner journal appended sequence 0 with the matching generation-1 head.
4. The helper applied the Case 01 runner/witness grants and then called the owner validator
   `validate-runner-granted`. The validator refused. The helper reported:

   ```
   Refusing Batch D owner helper: owner validation refused (exit 2): Batch D owner validation refused: stop and preserve the run. No retry.. Stop and preserve the run.
   ```

5. The helper stopped before the baseline loader, launch file, runner PHPUnit case, witness
   window, probe, observation and terminal transition. No retry was attempted.

The Case 01 schema was created by the reviewed grant step and remains empty. The runtime
directory `/tmp/opencode/batch-d-qa-c01a0_2d3043b8c6e4` remains empty: there is no `launch.json`,
`baseline.json`, `result.json` or `witness-handoff.json`. The owner-only witness inbox remains in
place and was not read or modified by this review.

## Root cause

`admin_sql()` ran the MySQL client as:

```
mysql -uroot --connect-timeout=3 -N -B
```

`-B` (batch) makes the client escape special characters in result values. The schema identifiers
returned by `SHOW GRANTS` contain escaped underscores (`test\_uim\_qa3316\_batchd\_c01`). Batch mode
doubles each backslash, so the helper received `test\\_uim\\_qa3316\\_batchd\\_c01`. Both
`Qa3316BatchD::assertRunnerGrants()` and `Qa3316BatchDWitness::assertGrants()` compare the exact
grant text and expect one backslash, so the first runner validation refused. The witness
validation would have refused next for the same reason.

Offline reproduction confirmed that the escaped form fails both assertions and the raw form
passes both. The correction adds `-r` (`--raw`) to the admin client invocation. `-r` changes only
result escaping; it does not change the SQL sent or the privileges applied.

The `state-head.json` value was not the live ledger head. `state-init` records generation 0 as an
initialization anchor; subsequent transitions are authoritative in the append-only custody
journal and the ledger it names. The helper now reads the journal tail and opens the ledger at
that head. It no longer reuses the generation-0 anchor for a resumed pilot.

## Evidence inventory (read-only)

| Item | Observed value |
| --- | --- |
| Container | `uim-mysql-qa-3316-20261111`, running, `mysql:8.0.45@sha256:4af1f8815716546f5b12410f7621f37f93db8dd11a184706ef59111930b8c2ff`, only `127.0.0.1:3316`, server UUID `ce0ac410-ddaf-11f1-b0a3-d6b545af897c` |
| Runner account | `uim_qa3316_batchd` valid, unlocked, `caching_sha2_password`; `USAGE` plus `SELECT, INSERT, UPDATE, DELETE, CREATE, DROP, REFERENCES, INDEX, ALTER, CREATE TEMPORARY TABLES` on Case 01 |
| Witness account | `uim_qa3316_batchd_ro` valid, unlocked; `PROCESS`, `SELECT, SHOW VIEW` on Case 01, and read-only `mysql` metadata tables |
| Sessions | Zero runner sessions and zero witness sessions |
| Case schema | `test_uim_qa3316_batchd_c01` exists with zero tables; no baseline ran |
| Ledger | `ledger_id=9128d5ed5d243c6db23c208c13768950`, generation 1, digest `c6c0b4e55c9638dc891468837685f8e4db467edfeee94e3c0a85afc9e3c8074a`, entry `test_uim_qa3316_batchd_c01:created`, active run `44bea9d4-6256-46fd-a54e-ef88363cc317` |
| Custody journal | Sequence 0, head `9128d5ed5d243c6db23c208c13768950:1:c6c0b4e55c9638dc891468837685f8e4db467edfeee94e3c0a85afc9e3c8074a`, line digest `0f19db2f0a8ba1d967c1d0f5f968a802179f090949983c5521dc11078973e081` |
| State-head anchor | Generation 0, digest `0f4181723e8ab932dd884963366634e4e28f8a25f526d84d0b4bf17241e73948`; initialization anchor only |
| Runtime | `/tmp/opencode/batch-d-qa-c01a0_2d3043b8c6e4` exists and is empty; no launch, baseline, result or witness handoff |
| Interrupted write | No `ledger.json.next`; no other Case schemas; no other Batch D runtime directories |
| Accepted source | Old record `8eb994f59c7fcc3017ca3e216e6491f47ddb9b6dd5c0e338df5718bd851d9daf`; the new fingerprint below is not yet accepted |
| Owner-only evidence | Witness inbox, approvals and state-head remain under `/var/lib/uim-qa/private`; this review did not read or alter them |

## Source corrections

| File | Change |
| --- | --- |
| `scripts/qa/qa3316-batch-d-owner-helper.py` | `admin_sql()` now requests raw output (`-N -B -r`). Adds read-only `state_inspect()`, `recovery_preflight()`, `recover_case()` and the `recover-case` command. Resumes a clean pilot from the journal tail, resumes a failed-case recovery by adopting the active run UUID, and skips an already-revoked runner or witness grant. `status` reports the live ledger state and entries. Bounds the owner validation label in errors. |
| `scripts/qa/qa3316-batch-d-state-cli.php` | Adds read-only `inspect` and the supported `recover` action. Terminal transitions (`revoked`, `failed-revoked`) now expect the `TERMINAL` token kind. |
| `scripts/qa/qa3316-batch-d-head-append.php` | Terminal transitions now expect the `TERMINAL` token kind. Accepts inherited token descriptors above 9. |
| `scripts/qa/qa3316-batch-d-owner-cli.php` | Prints a bounded exception class and message instead of only the generic refusal. |
| `scripts/qa/qa3316-batch-d-bootstrap.php`, `qa3316-batch-d-run.php`, `qa3316-batch-d-witness-cli.php` | Accept inherited token descriptors above 9. |
| `tests/Unit/batch_d_owner_helper_test.py` | Covers raw admin output, read-only inspection, created-case recovery, resume after the first journal append, journal-tail pilot resume and active-case refusal. |
| `tests/Unit/Qa3316BatchDStateTest.php` | Covers a created case recovered only to `failed-revoked` and a new recovery approval taking over an interrupted recovery. |
| `tests/browser/batch-d-owner-helper-source.test.mjs` | Guards raw output, inspection, recovery, resume, grant-skip, terminal kinds and token descriptors above 9. |

The recovery path uses the existing authoritative `Qa3316BatchDState::recover()` transition and an
append-only custody-journal line. It does not drop the schema, delete runtime or inbox evidence,
write a case record, reset the ledger or retry Case 01.

## New source fingerprint

The current working tree measures:

```
34bc5ecf45be87db57d7fc6bc6cd06f656af9c0c82a528376386e43f8ed5fb42
```

This supersedes `8eb994f59c7fcc3017ca3e216e6491f47ddb9b6dd5c0e338df5718bd851d9daf` and the
post-arming value `ff1a1ed214d37ebbe4ba178144c535c7fdca1d352f5410182ac790a0023188ce` for the
working tree. It is **measured, not yet accepted**. Existing accepted-source records are preserved;
the new acceptance is appended.

The digest is `SecurityAuditRuntime::fingerprint()` over `app`, `bootstrap`, `config`, `database`,
`resources`, `routes`, `scripts/qa`, `tests` and `vendor`. It was measured after removing generated
`__pycache__` and `.phpunit.result.cache` artifacts. If the owner's `status` shows a different
fingerprint, stop and report the difference; do not accept a mismatched digest.

## Verification performed (offline only)

| Check | Result |
| --- | --- |
| `tests/Unit/Qa3316BatchDStateTest.php` | 15 tests, 117 assertions, pass |
| `tests/Unit/Qa3316BatchDOwnerTokenTest.php` | 11 tests, 67 assertions, pass |
| Pure Batch D Unit set: `Arming`, `Baseline`, `HeadCustody`, `Lifecycle`, `OwnerToken`, `StatementBoundary`, `State`, `Witness` | 83 tests, 1,080 assertions, pass |
| `tests/Unit/batch_d_owner_helper_test.py` | 17 tests, pass |
| `tests/browser/batch-d-owner-helper-source.test.mjs` | 14 tests, pass |
| `tests/browser/batch-d-preparation-source.test.mjs` | 5 tests, pass |
| `php -l` on every touched PHP file | pass |
| Python syntax check | pass |
| `git diff --check` | pass |
| Read-only live `state-cli --action=inspect` | succeeded against the actual ledger; returned `created` and the active run |
| Live `recover-case`, Pilot, E3, reset, disposal, push or deploy | **not performed** |

Known pre-existing staleness: `tests/browser/batch-d-runner-source.test.mjs` and
`tests/browser/a1-preflight-source.test.mjs` still assert the pre-arming `ARMED = false` state.
`tests/Unit/Qa3316BatchDTest.php::test_every_arming_path_still_refuses_by_default` still expects the
pre-arming `createApplication()` body. They fail after the approved arming commit and are not part
of this helper change. They were not modified or weakened here; update them under a separate
review before using them as acceptance evidence.

## Exact owner recovery sequence

Run from a trusted root shell. Use the privileged entry point; do not substitute a plain `bash`, a
login shell or an environment variable.

```bash
cd /home/joed/docu_repo_main

# 1. Read-only status. Confirm the target, source, ledger and journal before accepting anything.
sudo /bin/bash -p scripts/qa/qa3316-batch-d-owner-helper.sh status

# 2. Accept the measured source. This appends one owner-only record; the old record is preserved.
sudo /bin/bash -p scripts/qa/qa3316-batch-d-owner-helper.sh accept-source \
  --sha=34bc5ecf45be87db57d7fc6bc6cd06f656af9c0c82a528376386e43f8ed5fb42 \
  --authorization=E2-RECOVERY-C01-20261119-01 --apply

# 3. Require accepted_source_matches=yes and the expected created/active ledger state.
sudo /bin/bash -p scripts/qa/qa3316-batch-d-owner-helper.sh status

# 4. Close the interrupted Case 01 as failed-revoked. This is a recovery, not a retry.
sudo /bin/bash -p scripts/qa/qa3316-batch-d-owner-helper.sh recover-case \
  --case=1 --attempt=0 \
  --runtime=/tmp/opencode/batch-d-qa-c01a0_2d3043b8c6e4 \
  --inbox=/var/lib/uim-qa/private/witness-inbox/case-01-20261119T115205Z-eadcf66d \
  --authorization=E2-RECOVERY-C01-20261119-01 --apply

# 5. Verify the terminal state and stop.
sudo /bin/bash -p scripts/qa/qa3316-batch-d-owner-helper.sh status
```

After step 5, require all of the following:

- `accepted_source_matches=yes`;
- `ledger_entries=test_uim_qa3316_batchd_c01:failed-revoked`;
- `active=none`;
- the ledger head and journal tail are generation 3 with the same head;
- the `recover-case` output contains `state=failed-revoked` and `journal_tail_sequence=2`.

Then stop. Do not run Pilot 01–03, E3, `state-init`, a reset, disposal, push or deploy. Case 01 is
not retried by this sequence. A retry would require a new `c01r1` schema and a separate approval,
and is not authorized here.

## Recovery behavior and interruption boundaries

The recovery command performs these steps in order:

1. Read-only target/source/custody preflight.
2. Read the journal tail and open the ledger at that exact head; require the active run and schema
   to match the journal, and require the case schemas to match the ledger entries.
3. Require the runner grant to be either the expected Case 01 grant or already `USAGE`-only, and
   the witness grant to be either the expected Case 01 grant or already observer-only. This is the
   only place an already-revoked account is skipped.
4. Mint a single-use `TRANSITION` recovery token and call `recover()` with a new run UUID. The
   ledger moves to `failed`; append the matching owner journal line.
5. Revoke the runner, require `USAGE` only, mint a `TERMINAL` token, call `advance()` to
   `failed-revoked`, and append the matching owner journal line.
6. Revoke the witness and require the observer grant.

The supported resume path applies only after the first `failed` journal append. It adopts the
existing active run UUID, does not call `recover()` again, and skips an already-revoked runner or
witness. It does not retry the case or replay a baseline.

Stop and preserve the ledger, journal, approvals, runtime and inbox on any of these boundaries:

- failure before the `recover()` ledger write: no recovery transition occurred;
- failure after `recover()` but before the `failed` journal append: ledger and journal disagree;
- failure after the `failed` journal append but before terminal: a reviewed resume may be possible,
  but it is not authorized automatically by this sequence;
- failure after the terminal journal append but before witness revoke: the case is terminal while
  the witness may still hold Case 01 grants; do not rerun `recover-case` without a separate review;
- any source/fingerprint mismatch, unexpected grant, unexpected schema, session, lock or custody
  discrepancy.

Do not manually edit the ledger or journal, do not drop the schema, do not revoke the witness early,
and do not re-run `state-init`.

## Stop conditions

Stop immediately and preserve the runtime, ledger, head journal and inbox on the first:

- unexpected exit status, failed guard or source/fingerprint mismatch;
- a nonzero PHPUnit case result in any later authorized pilot: it is recorded as a failed case, its
  terminal `failed-revoked` state and evidence are completed, then the pilot stops before the next
  case;
- witness or custody discrepancy;
- lingering runner session or lock;
- any request to retry Case 01, reuse a schema or replay a committed/pending effect.

There is no automatic retry. A retry is a new, separately approved attempt with its own schema
suffix. Do not drop a schema, revoke the witness early, initialize the ledger twice, append a
custody line outside the owner path or run E4 disposal.

## Remaining unverified

- `deployment_append_only`: **NOT VERIFIED**.
- Event completeness for the 30 cases without contracts: **NOT VERIFIED**.
- Live acceptance of the observer-grant `SHOW GRANTS` form: exercised only if recovery reaches the
  final witness validation; otherwise **NOT VERIFIED**.
- E3 rendered-portal verification: blocked on E2 completion.
- Case 01 retry (`c01r1`) and the remaining E2 cases: not authorized.
- No production/staging change, push or deploy.
