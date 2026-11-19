# Phase 8.10 E1 execution record — Batch D 3316

| | |
|---|---|
| Date | 19 November 2026 (PHT) |
| Status | **COMPLETE — PASS** |
| Target | `uim-mysql-qa-3316-20261111` |
| Pre-arming source fingerprint | `dc630e44a46082f5b43d232389c21509c0d80b63c98e1d3deeddc87087caf2b6` |
| `deployment_append_only` | **NOT VERIFIED** |

This record covers E1 only. It does not authorize E2, approve a post-arming fingerprint, or
claim any case execution.

## 1. Custody

| Item | Result |
|---|---|
| Owner account | `uimqahead` uid/gid **955**, non-root, distinct from runner `joed` (1000) |
| `/var/lib/uim-qa` | `root:root 755` |
| `batch-d-heads` | `uimqahead:uimqahead 755` |
| `batch-d-accepted-digests` | `uimqahead:uimqahead 700` |
| `batch-d-witness-evidence` | `uimqahead:uimqahead 700` |
| `private` | `uimqahead:uimqahead 700` |
| `heads.jsonl` | `uimqahead:uimqahead 644`, empty |
| Runner boundary | Can read head dir/journal; cannot write either; cannot read witness or private dirs |

## 2. Target and server

| Item | Measured |
|---|---|
| Container | `uim-mysql-qa-3316-20261111`, started from the existing volume (not reset) |
| Image | `mysql:8.0.45@sha256:4af1f8815716546f5b12410f7621f37f93db8dd11a184706ef59111930b8c2ff` |
| Publication | Only `127.0.0.1:3316` |
| Version | `8.0.45` |
| Server UUID | `ce0ac410-ddaf-11f1-b0a3-d6b545af897c` (matches the reviewed profile) |
| `partial_revokes` | `0` |
| `local_infile` | `0` |
| `utc_offset` | `00:00:00` |
| Default engine | `InnoDB` |
| `CURRENT_ROLE` | `NONE` |
| Strict mode | `ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION` |
| Case schemas | `0` |
| Routines/triggers/events | `0` / `0` / `0` |

Accepted-target observations: `event_scheduler=ON` and `time_zone=SYSTEM` match the accepted
A-1/A-6/A-7 3316 baseline (A-1 V-4 recorded `event_scheduler=ON`); the reviewed 3316 profile
requires the measured `utc_offset=00:00:00`, which passes. `collation_server=utf8mb4_0900_ai_ci`
is the accepted target default; each case schema is created explicitly with
`utf8mb4_unicode_ci`. No server variable was changed.

## 3. Accounts and grants

| Account | Plugin | Locked | Expired | Grants |
|---|---|---|---|---|
| `uim_qa3316_batchd@%` | `caching_sha2_password` | N | N | `GRANT USAGE ON *.* TO \`uim_qa3316_batchd\`@\`%\`` |
| `uim_qa3316_batchd_ro@%` | `caching_sha2_password` | N | N | `GRANT USAGE ON *.* TO \`uim_qa3316_batchd_ro\`@\`%\`` |

`uim_qa_sessions=0`. No `test_uim_qa3316_batchd_c*` schema exists.

## 4. Private handoff

The owner ran `sudo /bin/bash -p /tmp/opencode/e1-private-handoff.sh`. It persisted the two
handoff files first, then created the accounts as `joed` under the shared exclusive 3316
instance lock. The runner cannot read either file: `/var/lib/uim-qa/private` is `0700
uimqahead` and both `stat` attempts return `Permission denied`. This is the intended custody
boundary.

| File | Expected custody |
|---|---|
| `/var/lib/uim-qa/private/batch-d-runner.json` | `uimqahead:uimqahead 0600` |
| `/var/lib/uim-qa/private/batch-d-witness.json` | `uimqahead:uimqahead 0600` |

The script printed the file metadata and SHA-256 digests to the owner; those digest values are
owner-recorded and are not re-readable by the runner. They are not reproduced here because the
runner cannot independently read the files.

## 5. Result

All runner-verifiable E1 acceptance criteria pass: target identity and image/UUID match;
publication is loopback-only; both accounts exist with `USAGE` only; no case schema exists;
the private handoff is owner-only; the shared lock was acquired without contention; no
credential appears in argv, environment, a report or Git. E1 is **COMPLETE — PASS**.

E2 remains blocked until the reviewed arming patch is applied, the post-arming fingerprint is
measured and accepted by the owner, and the per-case approvals/witness windows are issued.

## 6. Post-arming preparation (pending owner acceptance)

The reviewed patch `docs/patches/phase8-10-batch-d-arming.patch` was applied after E1 passed.
`Qa3316BatchDArming::ARMED` is now `true`; `application()` still refuses without the reviewed
runner's private launch state and both inherited locks.

| Item | Value |
|---|---|
| Post-arming source fingerprint | `ff1a1ed214d37ebbe4ba178144c535c7fdca1d352f5410182ac790a0023188ce` |
| `tests/browser/batch-d-preparation-source.test.mjs` | 5/5 pass |
| `tests/Unit/Qa3316BatchDArmingTest.php` (`--no-configuration`) | 14 tests / 155 assertions pass |
| `git diff --check` | pass |

This fingerprint is measured, not yet accepted. E2 case 01 may not start until the owner
accepts it.
