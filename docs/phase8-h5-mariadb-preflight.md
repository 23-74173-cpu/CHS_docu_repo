# H5 MariaDB Offline Preflight

**Updated:** 22 November 2026 — Stage A correction/verification complete; no live implementation  
**Status:** preparation only; no database connection, provisioning, migration,
seeding, authenticated browser session, runner arming, production change, push or
deployment was performed.

## Reduced-assurance local QA path (owner decision, 22 November 2026)

**Change:** Switched proposed H5 execution plan to reduced-assurance local QA using the
existing development computer and disposable synthetic MariaDB resources. No separate
computer, VPS, independent signer or privileged-custodian infrastructure.

**Trust model:** The development computer and its host are the single trusted authority
for QA scope, container lifecycle and evidence handling. The MariaDB instance runs as a
disposable synthetic container on `127.0.0.1:3317` with dedicated volume
`uim-h5-mariadb-20261121-data`, internal bridge network `uim-h5-mariadb-20261121-net`,
and three synthetic schemas (`test_uim_h5_mariadb_phpunit`,
`test_uim_h5_mariadb_browser`, `test_uim_h5_mariadb_browser_write`). Four least-privilege
accounts (`uim_h5_migrator`, `uim_h5_phpunit`, `uim_h5_browser`,
`uim_h5_browser_write`) have schema-local grants only; root bootstrap is separate.
All source/image/identity/version/grant/schema checks are exact and enforced; no
wildcard/fallback tolerances. Evidence is sanitized and synthetic, scoped to the
allowlist `EVIDENCE_ALLOWED = {ok, connection_id, selection, tests, failures, errors,
skipped, manifest_digest}` with step-specific `required` sets via `EVIDENCE_REQUIRED`.
The high-assurance Stage A/B contracts (trusted custodian, independent signer, privilege
separation) remain as an **optional, inactive path**: source, tests and documentation
are preserved untouched; `main()` refusal, `H5_MARIADB_EXECUTE` unarmed, MySQL QA,
Batch D and production/Hostinger remain unchanged.

**Limitations:** Not independent trust — host compromise affects QA scope; dev-computer
trust assumption; no durable cross-process recovery; no live adapter/dispatch; synthetic/sanitized
evidence only; reduced assurance vs. full H5 execution gate. Owner retains all trust
decisions; separate review required for any future authorization.

**Status:** Documentation and planning only. No runner enabled. `main()` refusal unchanged.
`H5_MARIADB_EXECUTE` unarmed. Existing Stage A/B contracts preserved untouched. Batch D,
MySQL QA, production, Hostinger unchanged.

### Minimal isolated MariaDB QA setup (loopback port 3317)

| Item | Value |
|---|---|
| Image | `mariadb:13.0.2@sha256:54f493ea0d60b621a5bff84e5b20100f8b86b6efa6b79158e04756c5194a5e4d` (provisional) |
| Container | `uim-h5-mariadb-20261121` |
| Volume | `uim-h5-mariadb-20261121-data` |
| Network | `uim-h5-mariadb-20261121-net`, dedicated internal bridge, loopback-only |
| Port | `127.0.0.1:3317 -> 3306/tcp`; no `33060`, wildcard, IPv6 or alternate |
| Schemas | `test_uim_h5_mariadb_phpunit`, `test_uim_h5_mariadb_browser`, `test_uim_h5_mariadb_browser_write` |
| Accounts | `uim_h5_migrator` (ALL on phpunit schema only), `uim_h5_phpunit` (SELECT,INSERT,UPDATE,DELETE,CREATE TEMPORARY on phpunit), `uim_h5_browser` (SELECT only on persistent browser), `uim_h5_browser_write` (SELECT,INSERT,UPDATE,DELETE on browser-write) |
| Root bootstrap | `root@localhost`, independently baselined for pinned image |
| Stop conditions | Any identity/version/grant/schema/network mismatch; stale/missing approval; unexpected existing resource; migration error; failed constraint; failed rollback; ambiguous result; source drift; evidence failure; lock loss; privacy/auth/data-loss finding |
| Evidence | Sanitized case results bound to target identity, source revision, schema/account role, engine/version and authorization ID; no private evidence copied into Git |
| Cleanup | Owner-authorized disposal only, after evidence preservation and independent confirmation; no automatic teardown |
| Stop on | Digest/platform/version/engine/SQL-mode/grant/schema/network mismatch; stale or missing approval; unexpected existing resource; migration error; failed constraint; failed rollback; ambiguous result; source drift; evidence failure; lock loss; any privacy, authorization, disclosure or data-loss finding |

### Safeguards retained in reduced-assurance path

- **Exact database identity**: version `13.0.2-MariaDB-ubu2604`, schema, account, host, port, engine InnoDB, SQL mode `{STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION,NO_ZERO_DATE,NO_ZERO_IN_DATE,ONLY_FULL_GROUP_BY}`, timezone `+00:00`, `check_constraint_checks=1`, `CURRENT_ROLE()=NULL`.
- **Least-privilege accounts**: migrator ALL on phpunit schema only; phpunit SELECT/INSERT/UPDATE/DELETE/CREATE TEMPORARY on phpunit schema; browser SELECT only; browser_write SELECT/INSERT/UPDATE/DELETE only.
- **Source/image checks**: exact index/manifest/config digests, platform linux/amd64, image ID, MARIADB_VERSION=1:13.0.2 env var, InnoDB, strict mode, UTC.
- **Isolation**: dedicated container/volume/network on loopback 3317; no 3315/3316 reuse; no production data; sole database service attachment verified independently.
- **Locking**: nonblocking exclusive lock on `3317.lock`, private directories (mode 700), offline state marker, ordered journal with create-only receipts, fsync acknowledgements, committed digest before effect.
- **Clear stop conditions**: digest/platform/version/engine/SQL-mode/grant/schema/network mismatch; stale approval; unexpected resource; migration error; failed constraint; failed rollback; ambiguous result; source drift; evidence failure; lock loss; privacy/auth/data-loss finding — fail-closed.
- **Sanitized evidence**: allowlist only `{ok, connection_id, selection, tests, failures, errors, skipped, manifest_digest}`; step-specific required sets via `EVIDENCE_REQUIRED`; no raw SQL/credentials/proof values; assessment `assess_offline()` is pre-dispatch reservation-only and produces no evidence (architectural boundary).

### Simple local QA runner proposal (instead of independent-custodian architecture)

**Design:** Extend the existing `scripts/qa/provision-h5-mariadb.sh` and
`scripts/qa/test-h5-mariadb.sh` wrappers with a minimal local-QA command that
orchestrates the five-phase rehearsal sequence using only the existing
`h5-mariadb.py` infrastructure, without any independent custodian/signer/daemon.

**Runner interface (planned, unarmed — no flags enable it yet):**

```bash
# Phase 1: Provision isolated MariaDB on 127.0.0.1:3317
scripts/qa/provision-h5-mariadb.sh create      # digest/platform/container/volume/network check + create
scripts/qa/provision-h5-mariadb.sh preflight   # read-only root-password file, loopback 3317 sole publication
scripts/qa/provision-h5-mariadb.sh initialize  # create schemas/accounts, record sanitized identity evidence

# Phase 2: Run initial bounded tests
scripts/qa/test-h5-mariadb.sh migrate           # reviewed migration via migrator account
scripts/qa/test-h5-mariadb.sh test              # SecurityAuditTest + FolderDmsTest + PersonalFolderTest only

# Phase 3: Finalize and preserve evidence
scripts/qa/test-h5-mariadb.sh finalize          # stop container, preserve sanitized JUnit/results, no seeding/browser
```

**Key properties:**
- Uses existing `h5-mariadb.py` `provision/test` commands (no new Docker/PHP execution).
- Each step is independently verified and stop-closed; failed steps halt the sequence.
- No fixture seeding, Batch D, authenticated browser, or live adapter effects.
- `main()` refusal unchanged; `H5_MARIADB_EXECUTE` has no effect; owner approval required before any execution path.
- Sanitized evidence preserved under `$HOME/.local/share/uim-qa/`; container/volume/network stopped after finalize.
- **Not armed**: no `--yes`, no env flags, no unattended mode. Owner must explicitly invoke each command after separate review. No commitment, push, or deployment.

### Bounded owner-approval package (local QA, reduced-assurance)

This package covers one provisioning window and one initial MariaDB test batch only.
It does not arm Batch D, seed fixtures, start a web server, run authenticated browser tests,
or touch Hostinger.

**Target identity and provenance:**

| Item | Approval value |
|---|---|
| Image index | `mariadb:13.0.2@sha256:54f493ea0d60b621a5bff84e5b20100f8b86b6efa6b79158e04756c5194a5e4d` |
| Linux/amd64 manifest | `sha256:4817c4f8ac0c9141f6fe42337ec256b7a88dc9461e37be725528688066567e9d` |
| Engine metadata | `architecture=amd64`, `os=linux`, `MARIADB_VERSION=1:13.0.2+maria~ubu2604` |
| Provenance | Docker Registry v2 `library/mariadb` tag, resolved immediately before provisioning |
| Container | `uim-h5-mariadb-20261121` |
| Volume | `uim-h5-mariadb-20261121-data` |
| Network | `uim-h5-mariadb-20261121-net`, dedicated local bridge, no other attachments |
| Port | `127.0.0.1:3317 -> 3306/tcp`; no `33060`, wildcard, IPv6 or alternate |
| Schemas | `test_uim_h5_mariadb_phpunit`, `test_uim_h5_mariadb_browser`, `test_uim_h5_mariadb_browser_write` |
| Accounts | `uim_h5_migrator`, `uim_h5_phpunit`, `uim_h5_browser`, `uim_h5_browser_write` |

The 3317 port and all names are proposed and must pass an independent collision and
protected-resource check. They are not existing QA identities.

**Version suitability:** 13.0.2 is provisional; repository evidence previously exercised
MariaDB 13.0.2; H2 compatibility contract requires 10.6+. Not evidence of Hostinger
compatibility; H1 must obtain that version before release acceptance; H5 results on 13.0.2
must be labelled provisional.

**Grants and private state (reduced-assurance scope):**
- `uim_h5_migrator`: schema-local `ALL PRIVILEGES` only on `test_uim_h5_mariadb_phpunit`; no global grants, GRANT OPTION, proxy or root use after initialization.
- `uim_h5_phpunit`: `SELECT, INSERT, UPDATE, DELETE, CREATE TEMPORARY TABLES` only on phpunit schema for the first batch.
- `uim_h5_browser`: `SELECT` only on the persistent browser schema; unused in this batch.
- `uim_h5_browser_write`: `SELECT, INSERT, UPDATE, DELETE` only on the browser-write schema; unused in this batch.
- Store root and account handoff under `$HOME/.local/share/uim-qa/uim-h5-mariadb-20261121/`,
  directory mode `700`, files mode `600`, outside the checkout. Do not place passwords in argv, SQL logs, Git, screenshots or reports.

**Exact command sequence (operator-only after approval):**

The following is a command sequence for a **new reduced-assurance local-QA wrapper**;
the existing MySQL-only `scripts/qa/provision.sh`, `preflight.sh`,
`test-phpunit.sh` and Batch D runners must not be invoked for it. The commands below
are deliberately shown, not executed. Each step stops for owner approval; no `--yes`,
pipes, env approval flags or unattended mode.

```bash
# 0. Operator records approval ID, source revision, and independently verifies both
#    the registry index and linux/amd64 manifest. Stop if either digest differs.
export H5_APPROVAL_ID='<owner-issued-single-use-id>'
export H5_IMAGE='mariadb:13.0.2@sha256:54f493ea0d60b621a5bff84e5b20100f8b86b6efa6b79158e04756c5194a5e4d'
export H5_CONTAINER='uim-h5-mariadb-20261121'
export H5_VOLUME='uim-h5-mariadb-20261121-data'
export H5_NETWORK='uim-h5-mariadb-20261121-net'
export H5_PORT=3317
export H5_SECRET_DIR="$HOME/.local/share/uim-qa/uim-h5-mariadb-20261121"
export H5_EVIDENCE_DIR="$HOME/.local/share/uim-qa/evidence/$H5_APPROVAL_ID"

# 1. Reviewed wrapper performs: exact digest/platform check; container/volume/network
#    name absence; port/listener collision check; protected-schema exclusion; lock
#    acquisition; then creates mode-700/600 private state.
scripts/qa/provision-h5-mariadb.sh create

# 2. Wrapper starts only the pinned image with a read-only root-password file,
#    loopback-only 3317 publication and sole dedicated-network attachment.
scripts/qa/provision-h5-mariadb.sh preflight

# 3. Wrapper creates the three schemas/accounts and exact grants above, then records
#    sanitized identity, version, InnoDB, SQL mode, UTC timezone and grants evidence.
scripts/qa/provision-h5-mariadb.sh initialize

# 4. Apply the reviewed MariaDB fresh-install migration set once, using the separate
#    migrator account. No migrate:fresh, reset, dump import, or manual migration row.
scripts/qa/test-h5-mariadb.sh migrate

# 5. Run only the initial runtime acceptance selection against the existing schema:
#    ledger DDL/checks, folder generated-key behavior and owning-transaction audit /
#    rollback tests. The wrapper binds the exact MariaDB target and private evidence.
scripts/qa/test-h5-mariadb.sh test \
  tests/Feature/SecurityAuditTest.php \
  tests/Feature/FolderDmsTest.php \
  tests/Feature/PersonalFolderTest.php

# 6. Wrapper records sanitized JUnit/results and post-test schema/ledger counts,
#    then stops the container. It does not seed UAT or launch Chromium.
scripts/qa/test-h5-mariadb.sh finalize
```
### Reduced-assurance local QA runner: implementation results (22 November 2026)

Two files were created to enable offline synthetic QA without live Docker/SQL/process adapters, plus an execution-integration layer.

- **`scripts/qa/h5_local_qa.py`**: Library-only orchestration over `h5-mariadb.py` contracts (`OfflineAdapter`, `journal_step`, `resource_preflight`, `evidence_summary`, `private_directory`, `locked`, `record`, `ordered_journal`, `require`) and `h5_trust_contracts.py` (`TRUST.sanitize_evidence`). Maps `PHASES = ('create','preflight','initialize','migrate','test','finalize')` to `PHASE_STEPS_MAP` with per-step `journal_step`/`make_check`/`make_effect`/`make_verify` closures. Enforces ordered phase prefix starting with `create`, `validate_approval()` rejecting wrong target/port/image/grants/window, and the `ordered_journal` guard immediately after `LEGACY.offline_state()`. `STEP_REQUIRED` binds each of the eight journal steps (`network`, `volume`, `container`, `initialize`, `publish-handoff`, `migrate`, `test`, `finalize`) to the trust evidence allowlist; `make_effect`/`make_verify` bind `connection_id` and `credential_id` for `initialize`/`migrate`/`test`, require positive test counts with zero failures/errors/skips, and return `LEGACY.resource_digest` for the three create steps (custom SHA-256 otherwise). `main()` only allows `status`; all operational phases refuse.

- **`scripts/qa/local-h5-qa.sh`**: Thin `#!/bin/bash -p set -eu` wrapper that delegates to `python3 -I -B h5_local_qa.py "$@"` — follows the same pattern as `provision-h5-mariadb.sh` and `test-h5-mariadb.sh`.

- **`scripts/qa/h5_local_exec.py`**: Bounded `LocalExecutionAdapter` and `LocalCredentialProvider` for the owner-approved local execution path. Adapter enforces exact resource identities, loopback-only port, least-privilege grants, snapshot validation (before/after via `validate_snapshot`), fail-closed cleanup, and `runtime_verified: False` throughout. Credential provider resolves opaque handles/sources (protected files or file descriptors) and never logs/persists plaintext credentials. Execution requires explicit `dispatch=True` and approval `dispatch=='approved'`.

All operational commands exit 2 with `Refusing local H5 MariaDB operation: no live Docker/SQL/process adapter; owner approval and offline review required.` Status reports preparation only.

- **`tests/Unit/h5_local_qa_test.py`**: 36 tests covering CLI (`main` incl. execution-gate refusal), approval validation (`validate_approval`), runner gate (`run_local_qa_offline`) refusing live adapters/bad phases/paths/digests, source-level guards (no live execution primitives, only fixed `LocalOfflineAdapter`, `'runtime_verified': False`, `STEP_REQUIRED` mapping), mock-based execution adapter tests for unsafe targets, incorrect grants, partial-failure retry prevention, credential-substitution refusal, resource drift, journal gap, six-phase synthetic success, plus focused execution-gate tests (activation refusal, approval replay, credential delivery).

- **`tests/browser/h5-local-qa-source.test.mjs`**: 5 Node assertions verifying wrapper script structure, CLI status/operational-refusal, source guards (no subprocess/socket/pymysql/docker, fixed adapter, evidence sanitization reuse, `STEP_REQUIRED` and `TRUST` binding). All pass.

No live Docker/SQL/process execution occurs. All effects are synthetic journal records under exclusive nonblocking locks, with `runtime_verified: False` in every report. No `--yes`, env flags, or unattended mode is supported. The execution gate (`EXECUTION_DISPATCH_ENABLED = False`) keeps live dispatch disabled by default; enabling requires an explicit source change plus owner-approved single-use approval.

### Final verification results (22 November 2026, 01:30 UTC)

**All tests PASS. H5 execution remains NO-GO.**

| Check | Result |
|---|---|
| `python3 -B -m unittest tests/Unit/h5_local_qa_test.py -v` | **44/44 PASS; 0 failures/errors/skips** — CLI gate, approval validation, runner gate, source guards, mock-based execution adapter, credential delivery, execution remediation, journal integrity, synthetic six-phase flow, execution gate, approval replay, protected single-read approval (symlink/unsafe-permissions/malformed-JSON refusal) |
| `node --test tests/browser/h5-local-qa-source.test.mjs` | **5/5 PASS** — wrapper structure, CLI status/operational-refusal, source guards, evidence sanitization reuse, `STEP_REQUIRED`/`TRUST` binding |
| Full H5 unit suite (`h5_*test.py`) | **336 PASS** = 44 local QA + 46 Stage B + 246 focus checks |
| Python 3.12 syntax (`compile`) on helper + test files | **PASS**; no bytecode generated |
| Node/Bash syntax checks | **PASS** |
| `git diff --check` | **PASS** — no whitespace errors |

**Execution adapter mock test coverage (4 tests):**
- Unsafe target refusal (container name mismatch rejected at approval validation)
- Incorrect grants refusal (credential passed through to adapter, refusal at verify stage)
- Partial failure refusal (step state 'already executed' prevents retry of any step)
- Credential substitution refusal (connection/credential ID mismatch detected)

**CLI gate test coverage (3 tests):**
- Dispatch disabled by default (`EXECUTION_DISPATCH_ENABLED = False`)
- Missing approval file refused
- Missing `dispatch=approved` in approval refused

**Credential delivery test coverage (4 tests):**
- Protected file source (`('path', path)` with mode-600)
- File descriptor source (`('fd', fd)`)
- Opaque handle placeholder (`('handle', 'handle')` source-only)
- Missing credential source fail-closed refusal

**Execution remediation test coverage (3 tests):**
- Plaintext secret refusal (credential value containing special chars)
- Ambiguous container refusal (ID mismatch at stop_container)
- Network attachment mismatch refusal (NetworkID mismatch at stop_container)

**Source guards verify:**
- No `import subprocess`, `import socket`, `import pymysql`, `import docker`, `os.system`, `os.exec`, `os.spawn`, `os.popen`
- Fixed `LocalOfflineAdapter` type check only
- `'runtime_verified': False` in every report
- `STEP_REQUIRED` mapping covers all 8 journal steps
- `h5_local_exec.py` has bounded `LocalExecutionAdapter` type check, CLI `__main__` refusal, `validate_snapshot` reuse, and plaintext-secret rejection message

**H5 execution remains NO-GO.** Source-only, unarmed, no live Docker/SQL/process adapter.

### Verification results (22 November 2026)

| Check | Result |
|---|---|
| `python3 -B -m unittest discover -s tests/Unit -p 'h5_*test.py' -q` | **336 PASS; 0 failures/errors/skips** — 289 existing + 44 local QA (+ 8 new execution-gate/credential/replay/approval-read tests, +11 net vs. prior) |
| `python3 -B -m unittest discover -s tests/Unit -p h5_local_qa_test.py -q` | **44 PASS; 0 failures/errors/skips** — all local-QA, execution-adapter, source-guard, gate, replay, credential-delivery and protected approval-read tests |
| `node --test tests/browser/h5-local-qa-source.test.mjs` | **5 PASS; 0 failures/skips** — wrapper source guards |
| Python `compile(..., 'exec')` on helper and all three H5 Python test files | **PASS**; no bytecode generated |
| Node wrapper-test and both Bash wrapper syntax checks | **PASS** |
| `git diff --check` | **PASS** |

### Minimal local QA runner invocation example (owner only, offline review)

```bash
export H5_APPROVAL_ID='<owner-issued-single-use-id>'
export H5_IMAGE='mariadb:13.0.2@sha256:54f493ea0d60b621a5bff84e5b20100f8b86b6efa6b79158e04756c5194a5e4d'
export H5_CONTAINER='uim-h5-mariadb-20261121'
export H5_VOLUME='uim-h5-mariadb-20261121-data'
export H5_NETWORK='uim-h5-mariadb-20261121-net'
export H5_PORT=3317
export H5_SECRET_DIR="$HOME/.local/share/uim-qa/uim-h5-mariadb-20261121"
export H5_EVIDENCE_DIR="$HOME/.local/share/uim-qa/evidence/$H5_APPROVAL_ID"
scripts/qa/local-h5-qa.sh status
```

**Approval text (bounded, local QA):**

> Authorize one reduced-assurance H5 MariaDB preparation-and-initial-test window for
> the exact current source revision and the independently re-verified official
> `mariadb:13.0.2` index and Linux/amd64 manifest digests recorded in this document.
> Authorize only the named container, volume, dedicated network, loopback port 3317,
> three synthetic schemas, four named accounts, migration, and the listed
> SecurityAudit/FolderDms/PersonalFolder initial tests through the reviewed
> MariaDB-specific wrappers. Allow only the documented schema-local writes and
> private evidence paths. Do not authorize fixture seeding, Batch D, authenticated
> browser tests, application data access, MySQL 3315/3316 reuse, Hostinger/production
> changes, push, deployment, or disposal except through a later explicit cleanup
> decision. Stop on any identity, digest, platform, version, grant, source, lock,
> migration, rollback, ambiguity, privacy or evidence failure and preserve the target
> for owner-directed recovery.

---

Now update CURRENT_CHECKPOINT.md with a new section summarizing this simplification decision.

**H5 execution remains NO-GO.** `scripts/qa/h5_trust_contracts.py` is a separate
library-only contract module; `tests/Unit/h5_trust_test.py` uses ephemeral test keys
and in-memory synthetic providers. No operational keys/accounts, privileged paths,
signing service, trust installation or live adapter were created. Existing v1
source, journals, wrappers, CLI refusal, MySQL QA and Batch D are unchanged.

### Consolidated Stage A completion — review corrections

**Recommendation: GO for independent Stage A source review only.** This is not an
independent review pass, Stage B authorization or H5 execution acceptance. The three
confirmed offline-contract findings are **FIXED in source with regressions**:

| Finding | Correction and enforcing evidence |
|---|---|
| Intermediate clock regression accepted | Each trusted UTC/boottime reading is compared with its immediate predecessor. The deadline is computed once from the original reading/window/operation budget and never rolled forward. Tests cover UTC `1500 → 1505 → 1501`, boottime regression, exact original-deadline refusal and a valid three-reading sequence. |
| `audit-prefix` recovery bypassed DB binding | One closed inspection-to-database-phase map drives both the recovery allowlist and observation checks. Both `audit-prefix` and `database-identity` require the scoped owning test connection and full existing identity/account/grant/endpoint/container/connection-number predicates. Valid read-only and each substituted identity/handle are exercised. |
| Custody/lock observations stale before reservation | Re-read and compare original lock/state/anchor snapshots immediately before independent intent reservation and again before local reservation. Each synthetic reservation checks its expected current snapshot under its own mutex. Post-reservation checks accept only the computed own head/sequence advance, require both nonce/intent acknowledgements and recheck custody before returning. Lost or changed custody refuses; consumed intent is retained and local uncertainty latched. |

The restart test now binds a fresh signed ticket/nonce/issuer sequence and independent
anchor to the restarted state, asserts the specific restart-uncertainty refusal,
then proves the same ticket is valid against the original healthy state. It no
longer passes merely because an old head or sequence mismatches.

There are **55 Stage A tests** (38 initial + 17 completion regressions). Coverage
includes changes during preflight, at each reservation boundary and after local
reservation; independent intent/local acknowledgement loss; and recovery-marker
failure during a late refusal. Snapshot matching also preserves JSON types rather
than accepting Python's boolean/integer equality for lock identity.

The initial five-case red run reproduced **4 failures, 1 pass, 0 errors**: all four
independent-review probes failed as expected, while the strengthened restart test
already isolated its existing denial correctly. All final focused checks pass below;
no assertion or security requirement was weakened. No unrelated audit was repeated.

These are synthetic memory snapshots/mutexes, not an atomic distributed custody
transaction or independently protected live store. `audit-prefix` models a binding
requirement, not a new audit-reading endpoint. Default/live refusals remain in force;
durable recovery is still PARTIAL and owner trust decisions remain unresolved.

### Canonical v2 schema and assessment boundary

The signed message is `UIM/H5/v2\0` followed by exact canonical JSON bytes: sorted
keys, compact separators, ASCII strings and integer-only numbers within the exact
JSON integer range. Wire input is bounded to 65,536 bytes. Duplicate/unknown fields,
whitespace/reordered encodings, floating-point/NaN values and malformed types refuse.
Only Ed25519 and an explicitly allowlisted, nonrevoked fixture issuer/key epoch pass.

| Claim group | Bound values |
|---|---|
| Identity | `version`, `algorithm`, `key_id`, `policy_epoch`, `approval_id`, `nonce`, `issuer_sequence`, `policy_digest` |
| Source | Exact 40-hex `revision`, 64-hex `release_manifest`; matching sealed synthetic source identity before/after assessment |
| Launch/target | Host/daemon, boot, launch challenge/session; pinned H5 target/image tuple, three schemas, root/four account tuples, custody-policy digest and absent-or-exact resource-binding digest |
| Plan | Exact ordered `operations` with fixed substeps, effects, argv and bounded timeout; exact test paths and unique case inventory |
| Time | Integer `issued_at`, `not_before`, `expires_at`; one-hour ceiling, explicit fixture authority/offset/age policy, boot identity, UTC regression/expiry and monotonic budget checks |
| State/recovery | Signed custody ID/head/sequence; recovery mode additionally binds original approval, resource and custody/independent heads with a finite inspection-only plan |

`assess_offline()` accepts an explicit `SyntheticTrust` bundle and returns only
`mode=offline-contract`, `execution_authorized=false` and
`durable_recovery_verified=false`, plus public assessment/reservation digests.
Success is an assessed synthetic intent, **not** completion of any operation and
not a receipt that may be adopted into v1 journals. Direct module invocation exits
2. `authorize_live()` always refuses, including when a caller supplies a synthetic
bundle or sets execution/trust environment flags.

Source, clock, protected-state, independent-anchor, Docker and MariaDB interfaces
deny by default. No independently trusted provider can currently be configured.
Synthetic confidence/sealed/lock fields exercise predicates; they do not attest OS
privileges, provider provenance, clock synchronization or filesystem durability.

### State, recovery and observations

- Order: canonical/signature/policy verification → source/time → state/independent
  head/lock checks → observations → source/time/custody recheck → guarded independent
  intent reservation → custody recheck → guarded local reservation/sync model →
  reservation/observation/source/consecutive-time/custody rechecks. Every clock check
  retains the original deadline. Any post-reservation uncertainty latches refusal.
- The independent intent register retains issuer sequence/nonce usage before the
  local reservation, so restoring only local state cannot replay an old ticket even
  before a new local head has been independently sealed. The assessor **never copies
  the local head into the independent anchor**. Successful output explicitly requires
  an independent anchor update before a subsequent matching state context can pass.
- Missing/divergent state or anchor, lost lock/changed owner, restart or ambiguous
  reservation refuses execution-mode assessment. Simulated file/directory-sync and
  recovery-marker failures retain the consumed intent and uncertain state; they are
  not a new filesystem implementation. Existing actual-I/O regressions remain in
  the 140-test baseline. Loss/rollback of both memory models is not durable protection.
- Read-only recovery accepts only separately signed, exactly bound finite inspection
  names; no shell, migration/test, disposal, write effect or clear operation. It still
  consumes synthetic custody intent, never clears uncertainty or reconstructs commit
  acknowledgements, and performs no actual inspection. Missing integrity/anchor
  information remains a refusal, not a recovery bypass or automatic resumption.
- Docker observations bind host/daemon, executable identity, image/platform, container,
  volume and attachment NetworkID to the approved resource digest; create-only
  profiles require absence/collision checks. MariaDB observations reuse existing exact
  identity/grant/SQL-mode/engine/UTC/CHECK predicates. Distinct synthetic credential
  IDs, opaque owning handles and observed connection numbers are required; equal
  string IDs or reconnect/substitution are not equivalent to the owning connection.
  Only allowlisted read-only probe strings are modeled. No actual Docker/SQL access,
  credential loading, OCI-content verification or source-file measurement is performed.

### Stage A results and next gate

| Check | Result |
|---|---|
| `python3 -B -m unittest discover -s tests/Unit -p 'h5_*test.py' -q` | **195 PASS; 0 failures/errors/skips** — 140 preserved + 55 Stage A tests |
| `python3 -B -m unittest discover -s tests/Unit -p h5_trust_test.py -q` | **55 PASS; 0 failures/errors/skips** |
| `node --test tests/browser/h5-mariadb-wrapper-source.test.mjs` | **9 PASS; 0 failures/skips** |
| Python `compile(..., 'exec')` on both H5 modules and four Python test files | **PASS**; no bytecode generated |
| Node wrapper-test and both Bash wrapper syntax checks | **PASS** |
| `git diff --check` | **PASS** |
| Stage B3 recovery/evidence/credential contracts | **36/36 PASS** — all fail-closed contracts verified offline; new test file `tests/Unit/h5_stage_b_recovery_evidence_test.py` |

## Stage B — offline integration results (22 November)

**H5 execution remains NO-GO.** Stage B source preparation complete; no live adapter,
credential provisioning or operational dispatch was added. All B1–B4 contracts and
tests are offline-only, synthetic fixtures.

| Stage | Scope | Tests | Result |
|---|---|---|---|
| B1 | Trusted-adapter interfaces (Custodian/Authorization/Release/Observation providers) | 12 | **12/12 PASS** — all fail-closed by default |
| B2 | Release manifest, Docker & MariaDB observation, drift contracts | 37 | **37/37 PASS** — canonical release, observation validation |
| B3 | Credential identity, lock/replay, restart/ambiguous-commit recovery, evidence sanitization/completeness | 36 | **36/36 PASS** — standalone pure contracts |
| B4 | Integration through `TrustedAdapter` + `assess_offline()` path | 12 | **12/12 PASS** — substitution/absence/lock/nonce/recovery/evidence refusal |

**Total affected offline suite: 152 tests (55 Stage A + 12 B1 + 37 B2 + 36 B3 + 12 B4) — ALL PASS.**

### Integrated vs. standalone safeguards (semantic review)

`assess_offline()` is a **pre-dispatch synthetic-intent reservation**; it returns
`execution_authorized=false` and produces no evidence. Evidence sanitization/completeness
therefore belong to the offline **execution/rehearsal** path (`h5-mariadb.py:rehearse()`),
where simulated effects and journal steps exist. The table records how each inline check
relates to its standalone contract.

| Contract | Integrated-path enforcement | Standalone B2/B3 function | Semantic relation |
|---|---|---|---|
| Release manifest | `_approval()` policy source binding + `_source()` sealed check | `verify_release_manifest`, `verify_release_unchanged` | Equivalent: policy digest binds `release_manifest`; standalone verifies canonical manifest form |
| Docker observation | `_observations()` → LEGACY `image_identity`/`resource_preflight` | `verify_docker_observation` | Equivalent: same LEGACY functions |
| MariaDB observation | `_observations()` → LEGACY `database_preflight` | `verify_mariadb_observation` | Equivalent: same LEGACY functions |
| Drift | pre/post `_source`/`_observations`/`_clock` rechecks | `verify_drift` | Equivalent: pre/post snapshots compared |
| Credential separation | `_observations()` `len(set)==3` | `verify_credential_identities` | Standalone adds role/endpoint per-phase checks; integrated enforces count + owning connection |
| Lock ownership | `_state()` boot/challenge/lock compare | `verify_lock_ownership` | Equivalent |
| Replay protection | `reserve_intent`/`reserve` nonce+sequence | `verify_replay_protection` | Equivalent |
| Restart/ambiguous commit | `SyntheticState.restart`/`quarantine` | `verify_restart_recovery`, `verify_ambiguous_commit` | Equivalent |
| Recovery authorization | `_approval()` read-only branch + `_state()` recovery-head check | `verify_recovery_authorization` | **PARTIAL** — integrated path validates recovery field presence/hex and custody/independent head; standalone additionally binds `original_approval` to an external expected digest (no such reference exists in the assessment bundle) |
| Evidence sanitization | `rehearse()` inline exact-set allowlist (step-specific) | `sanitize_evidence(evidence, required=…)` | Rehearsal requires exact per-step fields; standalone adds generic subset filter + step-required constants |
| Evidence completeness | `evidence_summary()` (rehearsal) | `verify_evidence_completeness` | Both report recovery/partial/failure; never `success` |

**Correction (22 November): EVIDENCE_REQUIRED / EVIDENCE_ALLOWED constants + optional
`required` parameter added to `sanitize_evidence`** so the rehearsal path can reuse the
shared allowlist and enforce step-specific required evidence sets. Assessment remains
pre-dispatch and does not consume evidence; that is an architectural boundary, not a gap.

### Independent trust/custody dependencies still OPEN

| Dependency | Status |
|---|---|
| Independently configured issuer/key custody (Ed25519, root-owned) | **OPEN** — synthetic keys only |
| Loaded-source/time attestation (immutable release + clock authority) | **OPEN** — synthetic values only |
| Protected replay/lock/journal custody (separate failure domain) | **PARTIAL** — process-local fsync acknowledgement only |
| Trusted Docker/OCI collector | **OPEN** — synthetic observations only |
| Trusted owning MariaDB connection / credential custody | **OPEN** — synthetic connections only |
| Durable recovery (independent anchor, cross-process) | **PARTIAL** — offline contracts only |
| Recovery `original_approval` binding to prior approval | **PARTIAL** — no external reference in bundle |

### Stage B offline source disposition

| Disposition | Rationale |
|---|---|
| **GO for offline source review** | All 152 synthetic tests pass; contracts are fail-closed; no live adapters/credentials |
| **NO-GO for Stage C / runtime** | No independent issuer, durable custody, trusted collectors, or owner authorization |

### H5 execution: **NO-GO** — Stage B does not enable live execution.

Red runs confirmed the missing module (1 failure), local rollback replay without
independent intent retention (1 failure), and missing direct-invocation refusal /
distinct observed-connection enforcement (2 failures), before implementation.
The prior four independent review probes are historical evidence, not rerun here.

**Corrected Stage A is ready for independent source review. Stage B source work is
conditional, not authorized or runtime-ready.** Before Stage B acceptance, settle
the owner decisions below on identities/root-equivalence, real issuer/key/revocation
custody, complete release manifest, time authority/bounds, protected state/lock paths,
separate-failure-domain seals, account scope and recovery/retirement ownership.
This prototype fixes the full existing H5 target/account profile; any narrower
initialization package requires a separately reviewed schema/policy change. The
synthetic provider bundle is not a drop-in live provider registration mechanism.
The implementation has no issuer, immutable release installer, durable independent
register, trusted collector, actual owning-PHP connection harness or effect adapter.
Durable recovery remains PARTIAL; actual trusted-provider integration and any runtime
operation require their separate gates. No dispatch, test-policy, migration or
permission boundary was loosened.

## Proposed minimum trust architecture — design only (22 November)

**H5 execution remains NO-GO.** The targeted re-review passed 140 Python tests,
9 Node contracts and 4 additional probes (double failure, actual fork, fresh
interpreter and acknowledgement loss). These are prior verification results, not
new tests in this documentation task. Offline source is accepted only for bounded
synthetic rehearsal; durable recovery remains PARTIAL. The architecture below is
a recommendation, not installed infrastructure, an approval or an enabled adapter.

### 1. Recommended trust boundary and issuer

Use a **manually invoked, root-owned one-shot custodian**, outside the checkout,
and a **separate owner-controlled signing identity**. No always-on broker, cloud
service, new database service or mandatory HSM is needed. Assume the kernel, host
administrator, Docker daemon and approved storage/time authorities are trusted;
do not claim resistance to a compromised administrator or malicious storage.

- The agent/development UID must have no custodian/signing-account access, Docker
  socket/group access, passwordless privilege escalation or write access to trusted
  code/configuration/state. Docker access is effectively host-root authority.
  **TODO: verify** these conditions independently; same-UID mode-700 directories
  do not satisfy this boundary. If separation is impossible, remain NO-GO or move
  the whole custodian/daemon boundary to an owner-controlled host, not just the key.
- Recommended local issuer: a separate administrative login, unavailable to the
  agent, holding an Ed25519 private key and issuance register in administrator-
  protected storage. Signing is an explicit owner action in a trusted session,
  displaying the full source/target/operation/effect/window summary. There is no
  unattended signing endpoint or agent-invokable generic privileged command.
  The issuer reserves its sequence/target session durably before releasing a signed
  ticket; ambiguous issuer-register writes block further issuance, not just execution.
  An owner-held offline device/removable signer is the alternative when this local
  login cannot be isolated; its availability is **TODO: verify**. Generate nothing now.
- The custodian uses a fixed, administrator-installed public-key allowlist and
  revocation/policy epoch. Pin fingerprints through an independent owner check.
  Key rotation/revocation requires a separately reviewed administrative installation,
  never a key in an approval, environment variable, workspace file or CLI override.
- Proposed separate locations: root-owned trust/config under `/etc/uim-h5-qa`,
  immutable reviewed release under `/opt/uim-h5-qa`, private custody under
  `/var/lib/uim-h5-qa`. These paths/users are **not provisioned or approved**. Root
  runs only the small vetted custodian, never PHP/tests from a writable checkout.
  A dedicated unprivileged workload identity receives no signer/state/Docker access.

### 2. Approval, source and time binding

Design a new domain-separated, strictly canonical **v2 approval**; existing v1
`consume()` remains unchanged and offline-only. Reject unknown/duplicate fields,
noncanonical encodings, unsupported algorithms and untrusted key IDs. Signing covers:

- Policy/key epoch, unique approval ID/nonce, issuer sequence, host/daemon target,
  fresh custodian launch challenge and session ID; exact not-before/expiry (at most
  the existing one-hour ceiling), per-step timeouts and permitted effects.
  The custodian generates the launch challenge from kernel cryptographic randomness;
  it is neither chosen by the caller nor reconstructed from a prior ticket.
- Reviewed revision **and** SHA-256 release-manifest digest: complete executable
  source, dependencies/autoloaders, migration/test files, bootstrap/configuration,
  executable/extension pins and required artifacts. Exclude secrets, private state
  and generated evidence. The owner approves the measured manifest; neither HEAD
  nor a self-computed unsigned digest is authority. Dirty source needs an explicitly
  reviewed content manifest or a later authorized commit, not an inferred approval.
- Canonical operation/substep sequence and exact three test paths/arguments, reset
  prohibition and expected case inventory; image index/platform/config digests,
  names, loopback endpoint, schemas, account/host tuples, custody-path policy and
  evidence/recovery/disposal exclusions. No wildcard operation or extra test option.
  Create approvals bind absent resources; observed created IDs are sealed before
  later operations, which explicitly reference that resource-binding digest.

The custodian measures and executes the same administrator-owned read-only release,
using pinned absolute binaries, sanitized environment and bounded arguments. No
workspace includes, config-cache/URL/socket fallback or privileged execution of
agent-writable code. Unprivileged PHP needs a separately reviewed MariaDB harness;
the existing H5 preboot refusal and MySQL QA are not relaxed by this design.

Time comes from actual host clock reads plus an independently approved host time
authority, not supplied timestamps or a bare “synchronized” flag. Owner policy must
set maximum offset and observation age; the issuer's fresh signed launch time must
agree within that bound. Use boot identity and suspend-aware monotonic deadlines
alongside UTC; recheck immediately before each dispatch, after lengthy preflights.
Clock regression, lost confidence, expiry or timeout stops new effects. A new boot
or launch challenge invalidates old execution tickets. Never extend a window through
an environment flag, clock adjustment or recovery decision. **TODO: verify** the
available clock authority and bounds before implementation is accepted.

### 3. Protected reservations, ownership and evidence

The custodian alone owns the fixed state/replay/evidence directories (0700) and
private files (0600), descriptor-opened with no symlink following or inherited
workload descriptors. The signer independently records issued sequences, target
sessions and unresolved outcomes. An old signed approval is not reusable on a new
launch challenge, even if a local replay directory is missing or restored.

1. Take a nonblocking exclusive lock on a fixed protected inode for the exact H5
   host/daemon/engine/endpoint/schema namespace. Record boot ID, PID/start identity,
   executable digest and bounded child ownership; a PID file is not a lock.
   Keep the descriptor until all children are accounted for. Do not unlink a lock,
   kill a purported owner or infer safe recovery merely because its flock expired.
2. Verify signature/source/time/target, reserve the nonce and substep intent using
   create-only records, and fsync file plus parent before any effect. Reservation
   failure means no dispatch. Never recreate missing custody or initialize an empty
   ledger as “fresh” without an independently authorized new target/session.
3. Bind each intent/result to approval, release, resource IDs, sequence and previous
   record digest. Preserve the current process-local acknowledgement requirement;
   hash chains and root ownership are not proof against storage rollback or fsync
   uncertainty. Before effects, the owner retains the authorized session/intent seal
   independently of the custodian's filesystem. Afterward retain terminal/evidence
   seals as well. A signature alone cannot prove that a state history is complete.
4. Evidence is a sanitized allowlist (identities, case results, receipts and manifest
   digests), never credentials, authentication clauses, proof values or raw command/
   SQL output. Persist and verify evidence before terminal classification. Missing
   evidence is pending/recovery, not success. Export only sanitized copies; an
   owner-held independent copy/head is required before recovery can trust a history.

For storage-failure recovery, “independent” requires a separate failure domain, such
as owner-controlled removable storage or another owner device—not another directory
or permission change on the same disk. Availability and retention are **TODO: verify**.
Without that anchor, retain the fail-stop/no-resume limitation rather than adding
an automatic recovery service or claiming durable recovery is solved.

Owner approval must also establish an exclusive H5 maintenance window on the shared
daemon: uncoordinated privileged writers can defeat collision-check timing. Reuse
the verified lock/descriptor/inventory patterns, not old MySQL approvals or resources.
No existing MySQL lock, runner or 3315/3316 resource is changed by this proposal.

### 4. Recovery is a separate decision, not replay

| Event | Required behavior |
|---|---|
| Failure before a durable intent | No effect; preserve failure. A nonce/reservation, if created, is never recycled. |
| Crash, restart/fork of an existing target session, lock-owner loss or missing acknowledgement | Block all execution and finalization; do not adopt disk-only receipts. A new launcher for that session is read-only/recovery-only until separately reviewed. |
| DB disconnect/timeout or uncertain commit | Preserve the original target and bytes; do not rerun the operation/test/migration or claim rollback from an exception. Reconcile on a new explicitly authorized read-only connection against audit/schema/resource observations and the independently retained intent. |
| Directory/file fsync failure, recovery-marker failure or evidence loss | Stop effects even if a complete receipt is visible. Keep in-memory refusal while alive; a fresh launch is denied by its new challenge and the signer's unresolved-session register. Never rely on a second write to the failing store. |
| Missing/divergent issuer register, custody history or independent seal | State integrity is unknown: NO-GO. An empty directory, plausible hash chain or signed “clear” cannot establish no prior effects. |

Recovery authorization must bind a fresh challenge, original approval/resource/release
identities, observed heads and a finite **read-only** inspection plan. The custodian
has no generic recovery shell, retry endpoint or quarantine-clear flag. Reconciliation
can record an observed outcome, but does not reconstruct process-local execution
acknowledgements or resume execution. Any later permitted effect needs a distinct
reviewed approval and proof it does not repeat an uncertain effect. If that cannot
be established, leave the session unresolved; separately authorized preservation/
retirement of the disposable target may be safer than retry. Disposal is never implicit.

This does **not** promise automatic durable cross-process recovery. Protection from
agent writes is achievable with OS privilege separation; proving history after
storage uncertainty requires an independent retained anchor and trustworthy
observations. If those are unavailable, recovery remains PARTIAL/NO-GO indefinitely.
Do not add a second file on the same failing disk and call it independent custody.

### 5. Trusted observation and credential boundaries

- The custodian opens/verifies the pinned Docker executable and fixed local daemon
  endpoint (no context, remote host or environment override), then binds execution
  to that verified executable. Independently validate OCI index/manifest/config
  content digests and platform, not echoed tag strings. Collect complete running/
  stopped container inventories, listeners and requested/effective port bindings;
  validate exact container, network attachment NetworkID, local volume identity,
  sole attachments and absence of extra mounts before/after effects. Names/hostname
  alone are not identities. Persist resulting ID bindings before subsequent steps.
- Initialization root credentials stay in custodian custody and are usable only
  for the approved initialization phase. Migrator and PHPUnit receive separate
  narrowly scoped credentials through private, narrowly inherited handles or the
  reviewed private handoff—not argv, general environment, Git, transcripts or logs.
  The workload cannot read root/signing/state material. No credential is generated,
  inspected or provisioned in this design task.
- Check root `root@localhost` over the approved owning container socket; migrator
  `uim_h5_migrator@%` and PHPUnit `uim_h5_phpunit@%` use the pinned loopback target,
  exact PHPUnit schema and their distinct connections. The current proposed `%`
  account host is not a network-isolation guarantee; approve/verify its containment
  or separately review a tighter tuple. Preserve the documented schema-local grants,
  no extra roles/global grants/proxy/grant option, exact version, engine, strict SQL
  mode, UTC and CHECK enforcement. Browser credentials remain unused; creating
  their accounts/grants requires explicit scope or a separately narrowed package.
- Preflight runs on the **actual owning authenticated connection** inside the
  reviewed PHP execution boundary, checking transport/resource binding, account,
  schema and connection ID before effects and afterward where observable. A Python
  probe followed by a fresh PHP connection, or caller-supplied connection ID, is not
  equivalent. Migration emptiness is pre-only; no reset/fresh migration fallback.
  Per-file/case results must come from the exact bounded process, not its exit code
  or self-reported selection alone. Version-specific grant parsing must reject extra
  privileges while avoiding emission/hashing of authentication material in responses.

### 6. Minimum implementation sequence and owner decisions

| Stage | Scope and required gate |
|---|---|
| **A — offline contracts** | Specify v2 canonical claims, signer/custodian protocols and default-denied recovery states. Add tests for substitution/replay, stale/revoked keys, source TOCTOU, clock drift/deadlines, lock identity, restored/lost state, double durability failure, connection substitution and exact result completeness. Retain the 140/9 regressions, read-only review probes and unchanged v1/CLI refusal. Synthetic fixtures only; no operational accounts, keys, approvals or services created. |
| **B — trusted-adapter source implementation** | Only after design/privilege decisions and separate implementation scope approval: prepare the small custodian, immutable-release verifier, bounded observation/credential/PHP boundary and evidence/recovery protocol. Keep operational entry points unarmed; use fakes/fault injection. Independent source review must confirm no arbitrary command/path/key/state override and no privilege leakage. Source preparation does not authorize installation, key generation or daemon/DB access. |
| **C — owner-authorized runtime** | Separate exact permission is required for trust installation/key custody, target preparation and each finite live selection. Independently verify host privilege/time/storage/daemon/grant baselines, pinned release, fresh signed launch/operation package, replay/lock state and preserved evidence. A prior review pass or historical MySQL approval supplies none of these permissions. No automatic arming, reset, seeding, browser, stop/disposal, Batch D, production, push or deployment. |

**Owner decisions still required:** isolated administrator/signer/workload identities
and removal of agent root-equivalence; issuer location/revocation custodian; reviewed
release/manifest boundary; clock authority/skew/freshness and child timeout limits;
fixed custody/lock paths and storage/independent-seal retention; full-versus-narrowed
initialization account scope; read-only recovery reviewer and retirement policy.
All operational trust choices remain proposed, **TODO: verify/approve**, not
established facts. Stage A now supplies the offline tests described above; the
installation/runtime review gates remain unimplemented. The historical design-only
update performed no code changes or tests; Stage A results are recorded separately.

## Post-review corrections — bounded follow-up (22 November)

**H5 execution stays NO-GO.** Only the two confirmed contract defects were addressed;
no live adapter, credential provisioning or operational dispatch was added. These
results supersede earlier journal-success claims, not independent trust blockers.

| Defect | Current disposition |
|---|---|
| Ambiguous terminal write misclassified after commit-directory fsync and recovery-marker failures | **PARTIAL** — fail-closed offline mitigation verified; independent durable recovery remains OPEN |
| Container attachment not joined to independently observed/receipt-bound network ID | **FIXED — offline contract**; live observation provenance remains unavailable |

### Journal mitigation and explicit durable-recovery blocker

`record()` publishes a process-local committed-write acknowledgement only after
file flush, file fsync and directory fsync return successfully. The acknowledgement
binds PID, directory device/inode, step, receipt identity/metadata and exact bytes.
`step_state()` cannot infer acknowledged success from a visible, well-formed file:
an unacknowledged or altered terminal receipt is `recovery-required`. Interruptions
invalidate acknowledgement before best-effort recovery-marker persistence. Missing
acknowledgement itself blocks continuation, so safety does not depend solely on a
second write succeeding in the failing directory.

- `ordered_journal()`, `committed_digest()` and `evidence_summary()` refuse or report
  recovery for unacknowledged commits; new approvals do not make them replayable.
- Pending-sync failures prevent dispatch. Partial bytes and ambiguous committed
  receipts are preserved. Test/finalization terminal failures block further effects;
  an already-written finalization manifest remains `awaiting-finalization-commit`.
- The acknowledgement is **not durable authorization or an external witness**.
  A fresh interpreter refuses even apparently valid previously committed receipts;
  PID binding also prevents inherited acknowledgements from proving success in a
  forked process. There is no receipt-adoption, acknowledgement reconstruction,
  quarantine-clear, automatic retry or cleanup path.
- This intentionally limits successful multi-operation rehearsal to one process.
  Restart/resume and independent durable recovery are **NOT IMPLEMENTED**. Same-UID
  tampering, rollback/deletion, media dishonesty/power loss and trusted state custody
  remain unresolved. No local marker arrangement can establish those guarantees
  while the only storage authority is the same potentially failing filesystem.
  Do not label journaling/recovery/finalization production-ready or fully FIXED.

Positive receipt fixtures now call the actual fsynced writer rather than merely
placing bytes on disk; their existing success assertions are retained. New negative
tests explicitly reject disk-only receipts. No existing test assertion was removed
or weakened to obtain passing results.

### Network identity correction

`resource_preflight()` requires a string container attachment `NetworkID` equal to
the validated observed network ID. `rehearse()` still compares that observed network
with the previously committed network receipt, so changing both supplied IDs to a
matching substitute does not bypass the receipt binding. Missing, empty, malformed
or inconsistent IDs refuse; a post-dispatch mismatch becomes recovery-required.
Positive fixtures now include actual attachment IDs. This is consistency checking
over synthetic observations, not proof of a trusted Docker collector.

### Verification results

| Check | Confirmed result |
|---|---|
| `python3 -B -m unittest discover -s tests/Unit -p 'h5_*test.py' -q` | **140 PASS; 0 failures/errors/skips** — 78 existing contract + 46 Part 2 integration + 16 post-review tests |
| `node --test tests/browser/h5-mariadb-wrapper-source.test.mjs` | **9 PASS; 0 failures/skips** — no browser |
| Python `compile(..., 'exec')` on helper and all three H5 Python test files | **PASS**; no bytecode generated |
| `node --check tests/browser/h5-mariadb-wrapper-source.test.mjs` | **PASS** |
| `bash -n scripts/qa/provision-h5-mariadb.sh scripts/qa/test-h5-mariadb.sh` | **PASS** |
| `git diff --check` | **PASS** |

The initial two regression tests failed (2 failures, 0 errors), reproducing both
review findings before implementation. New tests inject pending/terminal file and
directory fsync failures, commit interruption/partial writes, recovery-marker
creation failure, changed/missing acknowledgements and test/finalization continuation.
Fresh-module loading and a changed PID simulate lost/inherited process-local state;
they are not real power-loss/fork/OS-crash acceptance tests.

**Ready for targeted independent re-review of these offline changes only.** Journal
durability remains PARTIAL. Issuer/key custody, source/time attestation, fixed durable
replay/lock/state custody and trusted observation/credential adapters remain OPEN.
`consume()`, `main()`, shell wrappers, `tests/TestCase.php`, MySQL QA and Batch D are
unchanged. No Docker/SQL, migration, seeding, live browser, infrastructure cleanup,
commit, push or deployment occurred. Do not request execution approval.

## Part 2 — safeguard integration results (22 November)

- [x] Inspect current H5 source, checkpoint, tests and unrelated worktree changes.
- [x] Integrate fixed simulation adapter and ordered safeguard coordinator; no live callbacks.
- [x] Exercise positive, refusal, partial/recovery and evidence contracts offline.
- [x] Run affected Python/Node and syntax checks; record actual results and blockers.

**NO-GO for operational execution.** `rehearse()` is a library-only coordinator,
not a live command. It accepts only the fixed `OfflineAdapter`, not an arbitrary
driver or effect callbacks. The adapter copies synthetic fixture observations and
results; it cannot launch Docker, connect to MariaDB, run migrations/PHPUnit, read
credentials or publish a real handoff. `main()` and both shell wrappers are unchanged.
All non-status commands, including preflight/validate, remain disabled under flags.

### Integrated order and operation matrix

All rehearsals: validate four distinct private directory descriptors (state, replay,
evidence, handoff) → nonblocking state lock → explicit offline-state marker → Part 1
signature/scope/nonce consumption → ordered journal review → pending reservation →
prechecks → simulated effect → postchecks → committed digest. Missing data refuses;
there is no permissive fallback. Each step rechecks synthetic source/window, trusted
Docker descriptor/digest and image/index/platform pins. Existing resource identities
are rebound to prior committed digests, not accepted by name alone.

| Operation | Step-specific prerequisites and observations |
|---|---|
| `create` | Network → volume → container. Complete supplied container inventory (including stopped port bindings), listener/name collisions before each creation; previously committed resources alone may exist. Validate bridge identity/attachments, local volume identity, exact container/image/loopback/mount binding; reject extra mounts. |
| `initialize` | All creation receipts committed; root socket identity and independently supplied exact bootstrap grants; no unexpected preexisting schemas/accounts. Post-observation requires exact schema/account manifest plus migrator/PHPUnit identity/grants. Separate journalled symbolic handoff checks both roles; no credential file is read or written. |
| `migrate` | Initialization/handoff committed; separate migrator role/credential and connection IDs; exact schema-local grants and initially empty tables/routines/events. Postcheck repeats identity/grants on the same synthetic connection without incorrectly requiring the migrated schema to remain empty. |
| `test` | Migration committed; separate PHPUnit role/credential/connection; exact version/schema/host/port/InnoDB/strict mode/UTC/checks/no active role and least grants. Result must name the exact three-file selection, contain a positive test count and zero failures/errors/skips. |
| `finalize` | Every preceding step committed in order; no pending/failed/recovery/hole may be bypassed. Recheck resource identities and both database roles. Persist a sanitized manifest before final journal commit; bind its digest into that commit. Manifest alone says `awaiting-finalization-commit`, not success. Rehearsal reports `mode=offline-simulation`, `runtime_verified=false`, never live acceptance. |

Synthetic credential/connection IDs are not passwords or proof of actual credential
custody. Database observations use an exact read-only SQL allowlist, not a permissive
`SELECT` prefix. There is no actual migration, test process, container stop or cleanup
in the finalization rehearsal. The historical operator sequence below is not an
implemented live adapter or permission to execute.

### Failure, recovery and evidence

- New simulated effects require a contiguous committed journal prefix. Any pending,
  failed, recovery-required or out-of-order receipt blocks all new operations.
- Reservations are create-only and fsynced before dispatch. Precheck failures record
  `failed`; effect exceptions, invalid results, identity drift or evidence-write
  failures record `recovery-required`. Fresh approvals do not authorize replaying
  an existing reservation; no automatic retry/rollback/cleanup path exists.
- Evidence finalization was moved inside journal verification after a red regression
  proved an evidence-write failure could otherwise leave finalization committed.
  Unknown/raw result fields are rejected; receipts contain sanitized digests only.
- An offline-state marker prevents accidental adoption of unlabelled journals. It
  does **not** prove tamper resistance: a same-UID writer can alter/delete receipts.
  Power-loss durability and recovery when the filesystem cannot persist any marker
  remain unverified. Pending/recovery files and exceptions must be preserved, not
  treated as proof that no effect occurred.

### Part 2 verification — final results

| Command | Result |
|---|---|
| `python3 -B -m unittest discover -s tests/Unit -p 'h5_*test.py' -q` | **124 PASS; 0 failures/errors/skips** (78 Part 1 + 46 new integration tests) |
| `node --test tests/browser/h5-mariadb-wrapper-source.test.mjs` | **9 PASS; 0 failures/skips**; source/disabled-wrapper subprocesses only, no browser |
| Python `compile(..., 'exec')` on helper and both H5 test files | **PASS**; no bytecode generated |
| `node --check tests/browser/h5-mariadb-wrapper-source.test.mjs` | **PASS** |
| `bash -n scripts/qa/provision-h5-mariadb.sh scripts/qa/test-h5-mariadb.sh` | **PASS** |
| `git diff --check` | **PASS** |

Red runs intentionally exposed missing coordinator (1 error), evidence/initialization/
offline-state gaps (2 failures, 1 error), an overly permissive read-only probe (1
failure), and out-of-order/unresolved journals (2 failures). Node initially failed
its stale Part 1 source guard (0/1); the expanded run then passed 8/9 because a new
guard matched the words “live adapter.” in refusal copy rather than a function call.
The guard now checks calls; the final 9/9 pass is not runtime acceptance.

### Remaining blockers — not solved or authorized by Part 2

Independent issuer/public-key custody, trusted clean loaded-source/UTC-clock
attestation, fixed tamper-resistant replay/lock/journal custody, Docker descriptor
and digest provenance, bootstrap-grant baseline, private credential loading and
authentic resource/owning-connection observations remain **OPEN**. Synthetic IDs,
manifests and supplied observations do not establish any of them. The signed target
still does not enumerate the full browser-account/path/resource-ID package. No live
adapter, process bounds, trusted evidence witness or MariaDB app harness is enabled.
Browser-account *names* are checked, not their live grants or credential provisioning.
Part 1 `consume()` is unchanged. MySQL QA, `tests/TestCase.php`, Batch D and unrelated
work are preserved. No Docker, database, migration, seeding, authenticated browser,
production, cleanup, commit, push or deployment operation occurred. Stop at Part 2;
do not begin Part 3 or request execution approval.

## Part 1 — confirmed authorization results (22 November)

**Execution remains NO-GO. Ready for separately directed Part 2 source integration
review, not runtime execution.** No operational adapter or issuer configuration was
added; `main()` remains unchanged and refuses every non-status command.

- Fixed the scalar/list scope comparison in `consume()`. Canonical scopes are string
  `create`, `initialize`, `migrate`, `finalize`, or exactly `['test', *TESTS]`.
  Bare `test`, altered selections/order and scope mismatch are rejected. The original
  defect affected scalar strings, not the existing exact test list; earlier claims
  that all scopes failed / replay was universally unreachable were inaccurate.
- Exact signed claim fields, source revision, every target component, operation and
  test selection are checked. Time requires integer seconds, `start <= now < end`,
  with at most 3,600 seconds per window. Malformed revision/nonce/field/time inputs
  now receive explicit refusals rather than accidental type errors.
- Replay consumption requires a current-UID mode-700 directory descriptor. Nonce
  receipts use `O_EXCL|O_NOFOLLOW`, mode 600, file flush/fsync then directory fsync.
  Duplicate, incomplete or symlink reservations refuse; a nonce cannot be reused
  under another scope. Failed sync propagates failure and preserves the reservation;
  it must never authorize an effect or encourage automatic retry.
- Real ephemeral Ed25519 signatures verify positive scopes and reject wrong issuer,
  forged/cross-domain signatures, tampering, expired/future windows and mismatched
  source/target/scope. Tests use synthetic claims/time/revisions and temporary local
  receipts only, never real approvals, keys, credentials or private handoffs.
- Offline checks cover replay after reopening the directory, eight competing
  consumers (one acceptance), incomplete/symlink receipts, both fsync failure stages,
  all operational `main()` command families with execution flags set, and exact
  shell-wrapper forwarding. These are helper/dispatch contracts, not a live workflow.

### Part 1 verification

| Command | Confirmed result |
|---|---|
| `python3 -B -m unittest discover -s tests/Unit -p h5_mariadb_test.py -q` | **78 tests PASS; 0 failures/errors** |
| Python `compile(..., 'exec')` for the helper and affected test file (no bytecode files) | **PASS** |
| `bash -n scripts/qa/provision-h5-mariadb.sh scripts/qa/test-h5-mariadb.sh` | **PASS** |
| `git diff --check` | **PASS** |

Initial corrected-regression run: **54 tests, 3 failures / 1 error**, reproducing
the scope bug rather than accepting it as expected behavior. Later focused red runs
confirmed missing type/private-directory/refusal behavior before its correction.
No Node/browser/PHP suite, build, Docker or database command was run in Part 1.

### Remaining authorization trust limitations / Part 2 gates

1. **Issuer trust is an external precondition, not configured or independently
   verified.** `consume()` receives a verifier key from its caller; it cannot prove
   who supplied it. Approval fields cannot select a key. Signature tests prove
   rejection under a fixed test trust root, not operational key custody, rotation,
   revocation or resistance to a caller supplying its own key/verifier.
2. **Source/time provenance is not implemented.** A matching 40-hex revision is
   checked, not a clean worktree/loaded-source measurement. `now` must come from a
   trusted UTC clock, with window checks repeated before effects in any future
   adapter. No trusted launcher, source attestation or expiry-at-dispatch exists.
3. **Replay durability is bounded to the supplied filesystem directory.** Atomic
   reservation/fsync are tested locally; crash/power-loss, hostile directory
   replacement, deletion, rollback and same-UID writer resistance are not established.
   Independent fixed custody, retention and locking must prevent alternate/cleared
   stores across invocations. Existing reservations must never be recycled.
4. **Target and scope are helper constants, not live observations.** TARGET binds
   the proposed PHPUnit resources/image digests; the wider browser-schema/account,
   secret/evidence-path, cleanup and resource-ID package is not fully represented in
   signed claims. No live identity/grant/effect binding is implemented. Extend/review
   the exact approval contract before any future operation needs those permissions.
5. **No live runtime integration.** Part 2 connects the helpers in offline rehearsal
   only; authorization, locks, journal, image/SQL identity and effect ordering remain
   disconnected from operational dispatch. That was deliberate for Part 1,
   not an authorization bypass. There is no Docker/SQL/process execution adapter;
   `tests/TestCase.php` still refuses H5 before application boot. MySQL QA and Batch D
   remain untouched. Part 2 must remain a separately scoped review, not execution
   permission; do not use historical approvals or environment flags to arm anything.

## Offline verification

| Check | Result |
|---|---:|
| `DatabaseCompatibilityTest.php` with vendor autoload and `--no-configuration` | **PASS — 10 tests, 14 assertions** |
| `uat-roles-locator-fixture.test.mjs` | **PASS — 2 tests** |
| `security-audit-qa-source.test.mjs` | **PASS — 112 tests** |
| `batch-d-preparation-source.test.mjs` | **PASS — 5 tests** |

These checks are source/pure/offline evidence only. They do not accept MariaDB
migrations, HTTP authorization, storage, concurrency, or rendered portal behavior.

## Existing runner findings

The existing `scripts/qa/provision.sh` and `scripts/qa/preflight.sh` are not a
MariaDB runner: they require `mysql:8.0.45`, `DB_CONNECTION=mysql`, MySQL 8.0
version matching, and MySQL-specific identity/grant checks. They must not be
repurposed by changing environment variables. The documented 3316 target is also
MySQL 8.0.45 and is not an H5 MariaDB target.

## Wrapper implementation status

Dedicated wrappers now exist at `scripts/qa/provision-h5-mariadb.sh` and
`scripts/qa/test-h5-mariadb.sh`, backed by `scripts/qa/h5-mariadb.py`. They have
separate wrapper identities and offline helper contracts for exact image/platform/
schema/account constants, private paths, revision, locks, collisions and identity.
These are not runtime safeguards. `H5_MARIADB_EXECUTE=1` does not enable anything.
`tests/TestCase.php` explicitly refuses H5 before boot when the H5 variable is
present, connection is `mariadb` or port is 3317; the existing MySQL path is preserved.

Part 1 results above supersede historical test totals. Offline helper observations
are synthetic; neither wrapper offers an operational validation/execution mode.
Independent trust configuration and runtime source review remain prerequisites.

## Minimal target specification — not allocated

Provision only after independent review and explicit owner authorization.

| Item | Required specification |
|---|---|
| Engine | MariaDB/InnoDB, exact supported version recorded before migration; strict SQL mode and UTC session timezone verified |
| Target | New disposable instance or explicitly identified isolated server; no production/staging data; no reuse of 3315/3316 MySQL resources |
| Network | Dedicated local network; database published only on an owner-approved loopback port; no alternate/X protocol exposure; sole database service attachment verified independently |
| Schemas | Separate synthetic schemas for PHPUnit, persistent read-only browser/UAT, and disposable browser-write, each with unique names and no protected-schema collision |
| Accounts | Separate least-privilege accounts per role; runtime account limited to its schema; migration/admin account separate; no root credentials passed in argv or reports |
| Secrets | Mode-700 directory outside every checkout; mode-600 private handoff files; secrets never read, printed, hashed, logged or committed by the agent |
| Fixtures | Existing guarded synthetic UAT fixture contract only; explicit fixture-seeding authorization; no real users, documents, mailboxes or generated passwords in evidence |
| Evidence | Sanitized case results outside the repository, bound to target identity, source revision, schema/account role, engine/version and authorization ID; no private evidence copied into Git |
| Stop conditions | Any identity/version/grant/schema/network mismatch; stale or missing approval; unexpected schema/account; migration failure; ambiguous write; authorization/privacy/data-loss/replay defect; missing evidence; runner or source drift |
| Cleanup | Owner-authorized disposal only, after evidence preservation and independent confirmation; no automatic teardown or destructive cleanup in this preparation |

The target must additionally prove MariaDB ledger DDL/constraints, serialized-byte
limits, owning-transaction audit behavior, rollback/observation separation, folder
generated-key behavior, and exact grants before broader H5 cases.

## Retired E2 inventory mapping

The 51 MySQL/3316 cases remain coverage inputs, not passes. Equivalent MariaDB
scenarios should reuse the existing application tests below; the prepared Batch D
assertions remain unexecuted and must not be treated as substitutes.

| E2 cases | MariaDB scenario owner | Current disposition |
|---|---|---|
| 1–3 | `BatchDProtectedActionsTest`, `ProtectedDenialTest`, `ActorStepUpTest` | Prepared/source-only; live proof matrix open |
| 4, 38, 42–47 | `DocumentWorkflowTest`, `RequestsTest`, `DocumentFulfillmentTest`, protected-action preparation | Existing domain coverage; parent binding/proof/transaction acceptance open |
| 5–7 | `UatAuthorizationTest`, `SingleSessionTest`, CSRF/workflow tests | Existing tests; MariaDB/HTTP execution open |
| 8–11 | `SecurityAuditTest`, `ProtectedCommandLifecycleTest`, photo/effect source guards | Pure/source coverage exists; real rollback/filesystem-failure behavior open |
| 12–14 | `Phase7ClosureSecurityTest`, `SingleSessionTest`, roster/protected-action preparation | Existing session/isolation tests; deletion/roster live coverage open |
| 15, 18–19, 26, 33 | `FolderDmsTest`, `PersonalFolderTest` | Domain coverage exists; MariaDB generated-key/grant runtime open |
| 16–37 | `GuestDeliveryTest`, `GuestReviewTest`, `GuestImportTest`, prepared guest matrix | 22 guest-handler rows are prepared; authenticated MariaDB execution open |
| 39–41 | `DocumentWorkflowTest`, `DocumentsTest`, `FolderDmsTest` | Archive/private-byte/share expiry scenarios exist; runtime storage acceptance open |
| 48 | `AllCommitteeActivationTest`, `FolderDmsTest`, `Phase7ClosureSecurityTest` | Isolation coverage exists; MariaDB execution open |
| 49–51 | `SecurityAuditTest`, `ProtectedCommandLifecycleTest`, actor-failure source tests | Transaction/failure-history contracts exist; live sink/rollback/concurrency acceptance open |

Remaining explicit gaps include `deployment_append_only`, all 30 event-
completeness claims, real MariaDB migration/constraints, concurrent lock behavior,
media/provider faults, SMTP/OAuth, bounded queue/cron/process behavior, backup
restore, BFCache, authenticated rendering and manual accessibility.

## Required owner authorization

The authorization must name the exact current source revision and target, MariaDB
version, container/server/network/loopback identity, schemas and account roles,
private secret/evidence locations, migration and fixture permissions, exact PHPUnit
and browser selections, permitted write effects, lock/timeout window, stop/recovery
procedure, evidence-preservation owner, and cleanup/disposal decision. It must state
that H5 is nonproduction synthetic acceptance only and does not authorize Hostinger,
production, push, deployment, or reuse of historical MySQL approvals.

## Single owner-approval package: first MariaDB batch

This package is **not approved or executed**. It defines one provisioning window and
one initial database batch only. It does not arm Batch D, seed fixtures, start a web
server, run authenticated browser tests, or touch Hostinger.

### Target identity and provenance

| Item | Approval value |
|---|---|
| Image index | `mariadb:13.0.2@sha256:54f493ea0d60b621a5bff84e5b20100f8b86b6efa6b79158e04756c5194a5e4d` |
| Linux/amd64 manifest | `sha256:4817c4f8ac0c9141f6fe42337ec256b7a88dc9461e37be725528688066567e9d` |
| Engine metadata | `architecture=amd64`, `os=linux`, `MARIADB_VERSION=1:13.0.2+maria~ubu2604`; expected server family `13.0.2-MariaDB` |
| Provenance | Docker Registry v2 `library/mariadb` tag manifest, resolved 21 November 2026; official image metadata: `https://hub.docker.com/_/mariadb` |
| Digest status | Registry-verified during this preparation. The owner must re-resolve and record the same index and platform manifest immediately before provisioning; any change is a stop. |
| Container | `uim-h5-mariadb-20261121` |
| Volume | `uim-h5-mariadb-20261121-data` |
| Network | `uim-h5-mariadb-20261121-net`, dedicated local bridge, no other attachments |
| Port | `127.0.0.1:3317 -> 3306/tcp`; no `33060`, wildcard, IPv6 or alternate publication |
| Schemas | `test_uim_h5_mariadb_phpunit`, `test_uim_h5_mariadb_browser`, `test_uim_h5_mariadb_browser_write` |
| Accounts | `uim_h5_migrator`, `uim_h5_phpunit`, `uim_h5_browser`, `uim_h5_browser_write` |

The 3317 port and all names are proposed and must pass an independent collision and
protected-resource check. They are not existing QA identities.

### Version suitability

13.0.2 is a reasonable **provisional isolated test version** because repository
evidence previously exercised MariaDB 13.0.2 and the H2 compatibility contract
requires MariaDB 10.6+ strict mode. It is not evidence of Hostinger compatibility:
the actual Hostinger MariaDB version is unknown. H1 must obtain that version before
release acceptance; H5 results on 13.0.2 must be labelled provisional if the provider
reports another version. A later target-version run or explicit owner risk acceptance
is required.

### Grants and private state

- `uim_h5_migrator`: schema-local `ALL PRIVILEGES` only on
  `test_uim_h5_mariadb_phpunit`; no global grants, `GRANT OPTION`, proxy or root use
  after initialization.
- `uim_h5_phpunit`: `SELECT, INSERT, UPDATE, DELETE, CREATE TEMPORARY TABLES` only
  on the PHPUnit schema for the first batch.
- `uim_h5_browser`: `SELECT` only on the persistent browser schema; unused in this
  batch.
- `uim_h5_browser_write`: `SELECT, INSERT, UPDATE, DELETE` only on the browser-write
  schema; unused in this batch.
- Store the root and account handoff under
  `$HOME/.local/share/uim-qa/uim-h5-mariadb-20261121/`, directory mode `700`, files
  mode `600`, outside the checkout. Do not place passwords in argv, SQL logs, Git,
  screenshots or reports.

### Exact command sequence (operator-only after approval)

The following is a command sequence for a **new MariaDB-specific reviewed wrapper**;
the existing MySQL-only `scripts/qa/provision.sh`, `preflight.sh`,
`test-phpunit.sh` and Batch D runners must not be invoked for it. The commands below
are deliberately shown, not executed.

```bash
# 0. Operator records approval ID, source revision, and independently verifies both
#    the registry index and linux/amd64 manifest. Stop if either digest differs.
export H5_APPROVAL_ID='<owner-issued-single-use-id>'
export H5_IMAGE='mariadb:13.0.2@sha256:54f493ea0d60b621a5bff84e5b20100f8b86b6efa6b79158e04756c5194a5e4d'
export H5_CONTAINER='uim-h5-mariadb-20261121'
export H5_VOLUME='uim-h5-mariadb-20261121-data'
export H5_NETWORK='uim-h5-mariadb-20261121-net'
export H5_PORT=3317
export H5_SECRET_DIR="$HOME/.local/share/uim-qa/uim-h5-mariadb-20261121"
export H5_EVIDENCE_DIR="$HOME/.local/share/uim-qa/evidence/$H5_APPROVAL_ID"

# 1. Reviewed wrapper performs: exact digest/platform check; container/volume/network
#    name absence; port/listener collision check; protected-schema exclusion; lock
#    acquisition; then creates mode-700/600 private state.
scripts/qa/provision-h5-mariadb.sh create

# 2. Wrapper starts only the pinned image with a read-only root-password file,
#    loopback-only 3317 publication and sole dedicated-network attachment.
scripts/qa/provision-h5-mariadb.sh preflight

# 3. Wrapper creates the three schemas/accounts and exact grants above, then records
#    sanitized identity, version, InnoDB, SQL mode, UTC timezone and grants evidence.
scripts/qa/provision-h5-mariadb.sh initialize

# 4. Apply the reviewed MariaDB fresh-install migration set once, using the separate
#    migrator account. No migrate:fresh, reset, dump import, or manual migration row.
scripts/qa/test-h5-mariadb.sh migrate

# 5. Run only the initial runtime acceptance selection against the existing schema:
#    ledger DDL/checks, folder generated-key behavior and owning-transaction audit /
#    rollback tests. The wrapper binds the exact MariaDB target and private evidence.
scripts/qa/test-h5-mariadb.sh test \
  tests/Feature/SecurityAuditTest.php \
  tests/Feature/FolderDmsTest.php \
  tests/Feature/PersonalFolderTest.php

# 6. Wrapper records sanitized JUnit/results and post-test schema/ledger counts,
#    then stops the container. It does not seed UAT or launch Chromium.
scripts/qa/test-h5-mariadb.sh finalize
```

These wrappers are not permission to execute. They must pass independent source review
and a separately issued owner authorization before any runtime path is invoked. Do
not translate the sequence into raw Docker/PHP commands or use the MySQL wrappers.

### Security findings classification — H5 MariaDB remediation

Original findings (5 HIGH, 7 MEDIUM) were not preserved in git history; the historical
classification is retained below, with Part 1 corrections. Missing runtime wiring
is a readiness blocker, not a demonstrated exploitable bypass: dispatch is disabled.
Unchanged line ranges below refer to the original preparation source; function names
are authoritative after Part 1 additions.

### HIGH findings

| # | Finding | Evidence (file:line) | Classification |
|---|---------|----------------------|----------------|
| H1 | List-valued allowlist rejected scalar operation scopes; original exact test list was accepted. | `h5-mariadb.py:consume()` | **FIXED OFFLINE — Part 1**; all five canonical scopes tested |
| H2 | Scalar scope failure masked window/nonce/replay coverage in old tests. | `h5-mariadb.py:consume()` | **FIXED OFFLINE — Part 1**; real-signature positive/replay/window tests; external custody still blocked |
| H3 | Approval consumption and independent issuer/custody integration. | `consume()`, `rehearse()` | **PARTIAL** — consumed under lock in rehearsal; independent trust infrastructure **OPEN** |
| H4 | Coherent operation dispatch with live execution disabled. | `OPERATIONS`, `rehearse()`, `main()` | **PARTIAL** — all five operation flows integrated/tested offline; operational dispatch intentionally disabled |
| H5 | Owning MariaDB identity/version/strict mode/engine/exact grants preflight. | `session_preflight()`, `database_preflight()` | **FIXED — offline integration**; live identities, credentials and grants **NOT VERIFIED** |

### MEDIUM findings

| # | Finding | Evidence (file:line) | Classification |
|---|---------|----------------------|----------------|
| M1 | Private directory integration. | `rehearse()` → `private_directory()` | **FIXED — offline**; four distinct private descriptors |
| M2 | Private file integration. | `locked()`, `offline_state()`, `committed_digest()` | **FIXED — offline**; lock/marker/receipt validation |
| M3 | Nonblocking exclusive lock integration. | `rehearse()` → `locked()` | **FIXED — offline**; precedes nonce consumption and observations |
| M4 | Durable reservation/terminal/recovery journals. | `rehearse()` → `journal_step()` | **PARTIAL** — post-review acknowledgement mitigation; independent durable recovery OPEN |
| M5 | State/order detection integration. | `ordered_journal()`, `step_state()` | **PARTIAL** — unacknowledged receipts refuse; restart/adoption deliberately unavailable |
| M6 | Accurate evidence finalization integration. | `verify()`, `evidence_summary()` | **PARTIAL** — evidence-before-commit retained; journal durability remains an external blocker |
| M7 | Collision check integration. | `rehearse()` → `pre_create()` | **FIXED — offline**; complete supplied inventory, stopped bindings and names |

“FIXED — offline” closes only the missing library-integration/contract finding.
No row claims operational acceptance or independent trust; those remain blocked.

### Safeguards integrated in Part 2 rehearsal, not operational dispatch

The following helpers are invoked through `rehearse()` with synthetic observations;
none is invoked by `main()`:

- `consume()` — signature/nonce/window/replay validation (H3/H2)
- `private_directory()` — guarded path descent with O_NOFOLLOW and ownership/mode checks (M1)
- `private_fd()` — regular-file/uid/mode validation for private files (M2)
- `locked()` — nonblocking exclusive lock on `3317.lock` with private_fd precondition (M3)
- `journal_step()` — create-only per-step reservation with pending/failed/committed/recovery receipts (M4)
- `step_state()` — step-state detection from journal receipts (M5)
- `evidence_summary()` — aggregate journal status classification (M6)
- `pre_create()` — port and resource collision checks before container creation (M7)
- `running_identity()` — container/image/network/volume pin verification (not tabled)
- `docker_identity()` — Docker binary digest and ownership verification (not tabled)
- `database_preflight()` — MariaDB version, SQL mode, timezone, grant verification (H5)

The `main()` dispatch only handles `provision/status` and `test/status` and refuses
everything else. This is the intentional live boundary, not a bypass. The integrated
offline path tests order/refusal/recovery without making any operation executable.

### Historical offline verification (21 November; not rerun in Part 1)

| Check | Result |
|---|---|
| `tests/Unit/h5_mariadb_test.py` (Python unit, vendor-style assertions) | **PASS — 54 tests** |
| `tests/browser/h5-mariadb-wrapper-source.test.mjs` (Node source contract) | **PASS — 7 tests** |
| `python3 -m py_compile scripts/qa/h5-mariadb.py` | **PASS** |
| `bash -n scripts/qa/provision-h5-mariadb.sh` | **PASS** |
| `bash -n scripts/qa/test-h5-mariadb.sh` | **PASS** |
| `php -l tests/TestCase.php` | **PASS — no syntax errors** |
| `git diff --check` | **PASS — no whitespace errors** |

### Offline contracts vs. runtime security validation

Passing offline contract checks verify source-level consistency (syntax, naming, refusal behavior, correct constant values, absence of forbidden fallbacks). They do **not** constitute runtime security validation:

- No Docker container was started, pulled, or inspected.
- No MariaDB instance was provisioned; no identity/version/grant/engine check ran against a live database.
- No migration, seeding, or PHPUnit execution occurred.
- No `consume()` approval submission was exercised against a real issuer/key/nonce directory.
- Part 2 exercised journal/lock/private-directory/evidence flows end-to-end only
  against synthetic temporary fixtures, never real infrastructure/private state.
- Part 1 exercised operational command arguments only against the disabled `main()`
  dispatch; every one refused without invoking an operation.

### Smallest set of changes before another independent review

1. **H1 fixed in Part 1** — retain the canonical scalar scopes and exact test-list scope.
2. **Part 2 offline integration complete:** keep operational dispatch disabled;
   independent custody and live adapter/harness work remain outside this task.
3. Future authorization must run before privileged effects using independently
   trusted key, clean source, clock and fixed durable replay storage.
4. Future database checks must use the owning authenticated connection; none is
   connected in Part 1. Main's unconditional operational refusal stays in place.

### Required owner authorization

H1 is fixed offline; no execution authorization should be issued while independent
trust configuration and runtime safeguard integration remain absent. A future,
separately reviewed approval must name the exact source revision, image/platform
manifest digests, container/volume/network names, port 3317, schemas, accounts, private
secret/evidence locations, permitted writes, lock/timeout window, stop/recovery
procedure, and cleanup/disposal decision. H5 remains nonproduction synthetic only.

### Current execution-readiness finding

**NO-GO for H5 execution approval.** H1 and the masked H2 helper coverage are fixed
offline. Independent issuer/source/time/replay custody remains absent and no security
helper is integrated into `main()`, so no operational path exists. H5 application
boot is explicitly refused in `tests/TestCase.php`; existing MySQL wrappers must not
be reused. A separately reviewed MariaDB-specific harness and trust adapter remain
necessary. Part 2 integrates an offline-only rehearsal, not live dispatch or acceptance.

Stop conditions: digest/platform/version/engine/SQL-mode/grant/schema/network mismatch; stale or missing approval; unexpected existing resource; migration error; failed constraint; failed rollback; ambiguous result; source drift; evidence failure; lock loss; or any privacy, authorization, disclosure or data-loss finding.

- explicit `mariadb` connection/default and 3317 target binding;
- exact database/current-user/version/engine/strict-mode/UTC checks;
- MariaDB-compatible schema/grant parsing and a lock namespace including engine,
  endpoint and schema;
- no URL/socket/config-cache fallback, protected-schema exclusion, or browser-schema
  selection;
- separate migration-account handling, immutable source/target evidence and private
  storage; and
- fail-closed behavior before any migration or PHPUnit process if any identity,
  grant, digest, platform or source check differs.

### Expected effects, evidence and recovery

Expected writes are limited to the new container, volume, dedicated network, three
synthetic schemas, four accounts, migration tables, test rows and sanitized evidence
under the private evidence directory. No application data, `chs_uim`, `chs_uim_test`,
3315/3316 resource, UAT storage, fixtures, mail, queue or browser state may change.

Stop immediately on digest/platform/version/engine/SQL-mode/grant/schema/network
mismatch, unexpected existing resource, migration error, failed constraint, failed
rollback, ambiguous result, source drift, evidence failure, lock loss or any privacy,
authorization, disclosure or data-loss finding. Preserve the private logs and current
container state; do not retry an ambiguous write. The owner decides whether a reviewed
read-only inspection or controlled disposal is next.

Cleanup is a separate owner-approved action: preserve and seal evidence first, stop
the container, independently verify no dependent process, then remove only the named
H5 container/volume/network and private handoff. Never remove historical QA resources,
application data or production services.

## Bounded authorization text

No execution authorization should be issued yet. Once the MariaDB-specific wrapper,
test-target binding and independent review are complete, the single bounded approval
must read substantially as follows:

> Authorize one H5 MariaDB preparation-and-initial-test window for the exact current
> source revision and the independently re-verified official `mariadb:13.0.2` index
> and Linux/amd64 manifest digests recorded in this document. Authorize only the
> named container, volume, dedicated network, loopback port 3317, three synthetic
> schemas, four named accounts, migration, and the listed SecurityAudit/FolderDms/
> PersonalFolder initial tests through the reviewed MariaDB-specific wrappers. Allow
> only the documented schema-local writes and private evidence paths. Do not authorize
> fixture seeding, Batch D, authenticated browser tests, application data access,
> MySQL 3315/3316 reuse, Hostinger/production changes, push, deployment, or disposal
> except through a later explicit cleanup decision. Stop on any identity, digest,
> platform, version, grant, source, lock, migration, rollback, ambiguity, privacy or
> evidence failure and preserve the target for owner-directed recovery.
