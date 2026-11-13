# CHS SC · UIM — Phase 8.10 owner decisions Q-1 … Q-15

| | |
|---|---|
| Date | 13 November 2026 |
| Prepared by | The coding agent. Recommendations only; **no recommendation is an approval** |
| Source commit | `a983615` (security bundle v4) |
| Status | **Every final decision is PENDING.** Nothing here authorizes a database, Docker, patch or host step |
| Review status | The owner relayed that the independent review of bundle v4 accepted the V3-01 and V3-02 source corrections. The author did not mark any checklist item reviewed |
| Related | [A-1 preflight and authorization request](phase8-10-a1-preflight-authorization.md); [review package](phase8-10-independent-security-review-package.md) §8.1, §11.3, §14, §15 |

Phase 8.10 is **PENDING**. Batch A and Batch D are **disabled**. Phase 9 has not begun.

## 1. Summary

"Measurement" means a read-only observation of the 3316 instance. "A-1" is the Batch A
read-only preflight (V-1 … V-6); it is not authorized yet.

| ID | Recommendation (not a decision) | Read-only measurement needed | Owner can decide now | Final owner decision |
|---|---|---|---|---|
| Q-1 | Decide after measuring; pin `172.19.0.1` only if V-1 and V-4 both support it, otherwise keep `%` | **Yes: V-1, V-4 (A-1)** | No | PENDING |
| Q-2 | Keep the named denials and the exact-target pin already on the Batch A path; no further shared-guard change | No | Yes | PENDING |
| Q-3 | Keep exact digest equality; confirm the live `Config.Image` | **Yes: container identity (A-1)** | Yes, conditional on A-1 | PENDING |
| Q-4 | Run Batch A with `deployment_append_only` recorded NOT VERIFIED | No | Yes | PENDING |
| Q-5 | Use the existing `Qa3316AuditProfile::baseline()`; no new loader. A launcher that calls it does not exist yet | No | Loader: yes. Launcher: before A-5 | PENDING |
| Q-6 | One runner account with one escaped per-case grant at a time | Confirmed per case: V-3, V-7 (D-2/D-3) | Yes | PENDING |
| Q-7 | Use the existing witness collectors and `qa3316-witness-recompute.py` | First use: A-5 | Yes | PENDING |
| Q-8 | Review the instance-lock patch and apply it before any write window (A-3 onward) | No | Yes | PENDING |
| Q-9 | Yes: provisioning takes the instance lock exclusively | No | Yes | PENDING |
| Q-10 | Create a separate owner OS account and head directory (C-1 … C-8) | No (host action) | Yes | PENDING |
| Q-11 | A durable private state directory outside the checkout and tmpfs | No | Yes | PENDING |
| Q-12 | Never kill a lingering runner session; stop and wait | No | Yes | PENDING |
| Q-13 | A durable private Batch A evidence directory with a stated retention period | No | Yes | PENDING |
| Q-14 | Accept the least-privilege witness grants plus the runner self-probe | First use: D-2/D-3 | Yes, conditional on first use | PENDING |
| Q-15 | Require an approved event contract wherever completeness is an acceptance criterion; otherwise record NOT VERIFIED | No | Yes | PENDING |

- **Can be decided now (12):** Q-2, Q-4, Q-5 (loader), Q-6, Q-7, Q-8, Q-9, Q-10, Q-11, Q-12,
  Q-13, Q-15.
- **Need A-1 observations (2):** Q-1 (V-1, V-4) and Q-3 (live container image identity).
- **Decidable now, confirmed at first live use (3):** Q-6, Q-7, Q-14.

## 2. Decisions

### Q-1 — Account host

- **Decision required:** create the Batch A and Batch D accounts as `'…'@'%'`, or pinned to
  the address MySQL sees host clients from.
- **Alternatives:** `%` (as the three existing 3316 accounts); pinned `172.19.0.1`.
- **Recommendation:** decide after A-1. Pin only if V-1 returns exactly `172.19.0.1` and V-4
  shows `skip_name_resolve` ON; otherwise keep `%`.
- **Security implications:** `%` also admits clients inside the container namespace and any
  network later attached to the container. A pinned host fails closed if Docker changes the
  subnet. Pinning changes `ACCOUNT_HOST` in two profiles, the F2-01 pins, the witness identities
  and their tests together, which is a source change and a new review.
- **Measurement:** V-1 and V-4. The gateway is inferred from topology, not measured.
- **Final owner decision:** PENDING

### Q-2 — Schema allowlist

- **Decision required:** is the named reset/browser schema denial adequate, or must the shared
  guards also carry a positive allowlist?
- **Alternatives:** named denials only; named denials plus an explicit allowlist.
- **Recommendation:** keep what exists. The Batch A execution path already accepts only the
  exact target `test_uim_qa3316_audit` on 3316 (F2-01, `e308617`), alongside the named
  denials. Do not change the shared guards used by the ordinary runners.
- **Security implications:** the exact-target pin is the allowlist for the security path.
  Changing shared guards would touch the ordinary runners for no demonstrated gain.
- **Measurement:** none.
- **Final owner decision:** PENDING

### Q-3 — Image digest predicate

- **Decision required:** is the digest predicate narrow enough with `Config.Image` equality?
- **Alternatives:** keep exact equality with the full digest reference; relax to tag match.
- **Recommendation:** keep exact equality. Confirm in A-1 that the live container's
  `Config.Image` is the recorded `mysql:8.0.45@sha256:4af1f881…c2ff`.
- **Security implications:** a tag alone can move; the digest cannot. The live value has not
  been re-read since the host reboots of 12 and 13 November.
- **Measurement:** container identity in A-1 (`docker inspect`, read-only).
- **Final owner decision:** PENDING

### Q-4 — `deployment_append_only`

- **Decision required:** may Batch A run while database-enforced append-only storage is
  unproven?
- **Alternatives:** run and record NOT VERIFIED; build and review a table-level grant probe
  first.
- **Recommendation:** run with the claim recorded **NOT VERIFIED**. Do not report it as met.
- **Security implications:** Batch A then proves application behaviour, not storage
  immutability. A grant probe is future work outside Batch A.
- **Measurement:** none.
- **Final owner decision:** PENDING

### Q-5 — Baseline loader and launcher

- **Decision required:** which loader prepares the Batch A baseline, and what calls it.
- **Alternatives:** the existing `Qa3316AuditProfile::baseline()` (52 frozen paths); a new
  loader.
- **Recommendation:** the existing loader; no new one. **Gap to note:** no launcher calls it
  outside the tests. A small reviewed launcher is a prerequisite of A-5, not of A-1.
- **Security implications:** the loader never self-approves; the fingerprint is approved from
  witness evidence recomputed independently.
- **Measurement:** none.
- **Final owner decision:** PENDING

### Q-6 — Batch D account model

- **Decision required:** one reused runner account with per-case grants, or one account per
  case.
- **Alternatives:** one account, one escaped grant at a time, revoked after each case; 51
  accounts.
- **Recommendation:** one runner account with strictly per-case grants. The harness is built
  for this model.
- **Security implications:** it depends on each revoke being effective. The runner probe
  (V-7) and the witness observation check that per case; a failed check stops the batch.
- **Measurement:** V-3 at D-2 and V-7 per case. Not needed to decide.
- **Final owner decision:** PENDING

### Q-7 — Witness and recomputation tools

- **Decision required:** which read-only witness and fingerprint recomputation are accepted.
- **Alternatives:** the existing `qa3316-audit-witness.php`, `qa3316-witness-recompute.py` and
  `qa3316-batch-d-witness.php`; an external tool.
- **Recommendation:** the existing tools. Collection stays disabled until its own approval.
- **Security implications:** the recompute tool is an independent implementation; the owner
  approves only a recomputed value.
- **Measurement:** parity is first observed at A-5 (V-8).
- **Final owner decision:** PENDING

### Q-8 — Instance lock for ordinary runners

- **Decision required:** apply `phase8-10-instance-lock-runners.patch` before any window?
- **Alternatives:** apply after review; rely on the operator confirming no other QA process.
- **Recommendation:** review it, then apply before the first write step (A-3). For A-1, which
  is read-only, the operator's process check is enough.
- **Security implications:** without it, an ordinary runner could reset a schema during a
  security window (R-6). The lock is cooperative and same-user only.
- **Measurement:** none.
- **Final owner decision:** PENDING

### Q-9 — Provisioning lock

- **Decision required:** should `provision.sh` take the instance lock exclusively?
- **Alternatives:** yes (already in the unapplied patch); no.
- **Recommendation:** yes.
- **Security implications:** provisioning creates databases, schemas and accounts; it must not
  overlap a security window.
- **Measurement:** none.
- **Final owner decision:** PENDING

### Q-10 — Ledger-head custody

- **Decision required:** where the owner keeps the approved Batch D ledger heads.
- **Alternatives:** a separate owner OS account and directory (C-1 … C-8); removable medium
  (not designed).
- **Recommendation:** the separate owner account. The validator and wrapper already require
  it and refuse a runner-owned journal.
- **Security implications:** until the account exists, no armed run can pass custody. Creating
  it is a host change only the owner can make.
- **Measurement:** none.
- **Final owner decision:** PENDING

### Q-11 — Batch D state directory

- **Decision required:** the durable location of the Batch D state ledger.
- **Alternatives:** any private `0700` directory outside the checkout and tmpfs.
- **Recommendation:** a dedicated directory under the operator's `$HOME/.local/share/uim-qa/`,
  mode `0700`.
- **Security implications:** tmpfs loses recovery state at reboot, which happened three times on 12
  and 13 November. The harness already refuses volatile locations.
- **Measurement:** none.
- **Final owner decision:** PENDING

### Q-12 — Lingering runner sessions

- **Decision required:** may the admin `KILL` a runner session that is still open before a
  revoke?
- **Alternatives:** never, stop and wait; kill with a per-incident owner approval.
- **Recommendation:** never automatically. Stop, preserve evidence and return to the owner.
- **Security implications:** a schema revoke does not reach an open session (R-7). Killing a
  session mid-transaction would also alter the evidence.
- **Measurement:** none.
- **Final owner decision:** PENDING

### Q-13 — Batch A evidence storage

- **Decision required:** durable location and retention of Batch A evidence.
- **Alternatives:** a private directory outside `/tmp` and the checkout, with a retention
  period the owner states.
- **Recommendation:** a dedicated `0700` directory under `$HOME/.local/share/uim-qa/`, kept
  until Phase 8.10 acceptance is signed, then disposed of under A-8.
- **Security implications:** evidence under `/tmp` is lost at reboot (R-13). Encryption and
  off-host copies are not implemented. The vault patch is unapplied.
- **Measurement:** none.
- **Final owner decision:** PENDING

### Q-14 — Witness observation grants

- **Decision required:** are the Batch D witness grants acceptable?
- **Alternatives:** `PROCESS` plus `SELECT` on seven `mysql` privilege tables, with the runner
  self-probe; wider `mysql` access (not recommended).
- **Recommendation:** accept the least-privilege set. The runner self-probe carries the
  authoritative grant evidence, so the witness needs nothing more.
- **Security implications:** `PROCESS` shows other sessions' statements on this isolated QA
  server. `mysql.user` stays unreadable, so no password hash is exposed.
- **Measurement:** whether the grants return the expected rows is first seen at D-2/D-3.
- **Final owner decision:** PENDING

### Q-15 — Event contracts

- **Decision required:** are per-case event contracts required, and who writes and approves
  them?
- **Alternatives:** required for every case; required only where completeness is an
  acceptance criterion; none.
- **Recommendation:** require an owner-approved contract wherever audit-event completeness is
  an acceptance criterion. For other cases record completeness **NOT VERIFIED**.
- **Security implications:** without a contract, a missing event is not detected by the
  witness. No contract exists for any of the 51 cases today.
- **Measurement:** none.
- **Final owner decision:** PENDING

## 3. Recording a decision

The owner writes the decision, date and name in the last line of each section. A decision is
not an authorization to execute: each live step still needs its own single-use approval in
the review package §9.
