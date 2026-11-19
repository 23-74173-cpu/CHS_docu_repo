# Phase 8.10 E2 — Batch D owner helper report

Status: **PREPARED, NOT EXECUTED**. This report does not authorize a live case, ledger
initialization, schema creation, privilege grant, witness window or custody-journal append.
The owner must accept the new source fingerprint and issue the single-use approvals first.

## What was built

One reviewed owner-side path replaces the ad hoc privileged `/tmp` scripts:

| File | Role |
| --- | --- |
| `scripts/qa/qa3316-batch-d-owner-helper.sh` | `/bin/bash -p` entry point; clean `PATH`; executes the Python helper with `-I`. |
| `scripts/qa/qa3316-batch-d-owner-helper.py` | Owner orchestration: preflight, accepted source, state initialization, per-case flow, witness window, preservation and stop-on-first-failure. Supports `--dry-run` for every live subcommand. |
| `scripts/qa/qa3316-batch-d-owner-token.php` | Reads an inherited owner-token descriptor; owner UID, `0600`, single-use content, one-hour maximum window. Never mints or approves. |
| `scripts/qa/qa3316-batch-d-state-cli.php` | Runner-context ledger transitions; refuses root and the owner; requires an inherited owner token. |
| `scripts/qa/qa3316-batch-d-head-append.php` | Owner-only append-only head-journal writer with digest copy. |
| `scripts/qa/qa3316-batch-d-bootstrap.php` | D-3 baseline loader using `FreshQaBaseline::review()` plus the ledger migration; exact 53-migration acceptance; schema lock. |
| `scripts/qa/qa3316-batch-d-witness-cli.php` | Owner-window witness collect/probe/observe; runs as `uimqahead`; never prints credentials. |
| `scripts/qa/qa3316-batch-d-owner-cli.php` | Read-only owner validation, SQL rendering, fingerprint and journal tail. |

The helper mints one owner token per transition just in time. The runner receives only the
open descriptor; it cannot read the token path, mint a token, write the owner journal or
approve its own evidence. Every live action is preceded by the target/source/custody
preflight and stops on the first unexpected result.

`event_completeness` is read from witness evidence `claims.event_completeness`; it is
`VERIFIED AGAINST CONTRACT` only when a contract exists, otherwise `NOT VERIFIED`.
`deployment_append_only` remains **NOT VERIFIED**.

## New source fingerprint

The committed helper changes produce:

```
eee4e321235577685c532eedfe667fb52a9a031e12d8ffbafa16d126c259c947
```

This supersedes the post-arming value
`ff1a1ed214d37ebbe4ba178144c535c7fdca1d352f5410182ac790a0023188ce` for the working tree.
It is **measured, not yet accepted**. E2 may not start until the owner accepts it with
`accept-source`.

The digest is `SecurityAuditRuntime::fingerprint()` over the reviewed source roots
(`app`, `bootstrap`, `config`, `database`, `resources`, `routes`, `scripts/qa`, `tests`,
`vendor`). No PHPUnit cache or Python bytecode is present in those roots.

## Verification performed (offline only)

| Check | Result |
| --- | --- |
| `tests/Unit/Qa3316BatchDOwnerTokenTest.php` | 11 tests, 67 assertions, pass |
| `tests/Unit/batch_d_owner_helper_test.py` | 9 tests, pass (fake runner, real temp FS, actual dispatch) |
| `tests/browser/batch-d-owner-helper-source.test.mjs` | 11 tests, pass |
| `tests/browser/batch-d-preparation-source.test.mjs` | 5 tests, pass |
| Existing pure Batch D Unit files (`Witness`, `Baseline`, `StatementBoundary`, `Lifecycle`, `Arming`) | 44 tests, 759 assertions, pass |
| `php -l` on every touched/new PHP file | pass |
| `python3 -I -m py_compile` on the helper and Python test | pass |
| `git diff --check` | pass |

No MySQL, Docker, PHPUnit Feature case, lock, schema, grant, witness window or custody
journal was touched.

Known pre-existing staleness: `tests/browser/batch-d-runner-source.test.mjs` and
`tests/browser/a1-preflight-source.test.mjs` still assert the pre-arming
`ARMED = false` state. They fail after the approved `6a41d02` arming commit and are not
part of this helper change. They were not modified or weakened here; update them under a
separate review before using them as acceptance evidence.

## Exact owner command sequence

Run from a trusted root shell. Do not substitute a plain `bash`, a login shell or an
environment variable for the privileged entry point.

```bash
cd /home/joed/docu_repo_main

# 1. Read-only status: target, source, custody, state and journal.
/bin/bash -p scripts/qa/qa3316-batch-d-owner-helper.sh status

# 2. Accept the new measured source. This writes one owner-only record.
/bin/bash -p scripts/qa/qa3316-batch-d-owner-helper.sh accept-source \
  --sha=eee4e321235577685c532eedfe667fb52a9a031e12d8ffbafa16d126c259c947 \
  --authorization=E2-PILOT-01-03 --apply

# 3. Initialize the ledger and owner state head under a just-in-time STATE_INIT token.
/bin/bash -p scripts/qa/qa3316-batch-d-owner-helper.sh state-init \
  --authorization=E2-PILOT-01-03 --apply

# 4. Pilot cases 01-03. Per-case approvals are minted just in time; the Q-14 observer
#    grant is applied once if the witness is still USAGE-only.
/bin/bash -p scripts/qa/qa3316-batch-d-owner-helper.sh pilot \
  --cases=1-3 --authorization=E2-PILOT-01-03 --apply
```

Do not run `preflight --apply` before `state-init`; it requires the ledger. The helper's
`pilot` performs the ledger-aware preflight itself.

## Stop conditions

Stop immediately and preserve the runtime, ledger, head journal and inbox on the first:

- unexpected exit status, failed guard or source/fingerprint mismatch;
- a nonzero PHPUnit case result: it is recorded as a failed case, its terminal
  `failed-revoked` state and evidence are completed, then the pilot stops before the next
  case;
- witness or custody discrepancy;
- lingering runner session or lock;
- any request to retry, reuse a schema or replay a committed/pending effect.

There is no automatic retry. A retry is a new, separately approved attempt with its own
schema suffix. Do not drop a schema, revoke the witness early, initialize the ledger twice,
append a custody line outside the owner path or run E4 disposal.

## Remaining unverified

- `deployment_append_only`: **NOT VERIFIED**.
- Event completeness for the 30 cases without contracts: **NOT VERIFIED**.
- Live acceptance of the observer-grant `SHOW GRANTS` form: **NOT VERIFIED**.
- E3 rendered-portal verification: blocked on E2 completion.
- No production/staging change, push or deploy.
