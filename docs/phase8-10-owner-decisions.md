# CHS SC · UIM — Phase 8.10 owner decisions Q-1 … Q-15

| | |
|---|---|
| Date | Updated 14 November 2026 (PHT); execution timestamps below are UTC |
| Prepared by | The coding agent. Recommendations only; **no recommendation is an approval** |
| Source | Original security bundle `a983615`; A-1 v5 observations from approved commit `9edae4cb2f632648c7da0ea615beb41d5871df2d` |
| Status | Q-1, Q-5, Q-7, Q-8, Q-11 and Q-13 carry **owner planning directions** (17 November); Q-6, Q-9, Q-10, Q-12, Q-14 and Q-15 are **owner accepted** (18 November); Q-2, Q-3 and Q-4 remain PENDING. Nothing here authorizes a database, Docker, patch or host step except the specifically approved Q-9 source patch |
| Review status | The owner relayed that the independent review of bundle v4 accepted the V3-01 and V3-02 source corrections. The author did not mark any checklist item reviewed |
| Related | [A-1 preflight and authorization request](phase8-10-a1-preflight-authorization.md); [review package](phase8-10-independent-security-review-package.md) §8.1, §11.3, §14, §15; [E0 readiness and consolidated Batch D decision package](phase8-10-e0-readiness.md) §3 |

Phase 8.10 is **PENDING**. Batch A and Batch D are **disabled**. Phase 9 has not begun.

## 1. Summary

"Measurement" means a read-only observation of the 3316 instance. "A-1" is the Batch A
read-only preflight (V-1 … V-6). It passed once at `2026-11-13T17:16:24.998649Z` under
consumed approval `UIM-QA-A1-20261114-03`; this does not authorize another run or later steps.

| ID | Recommendation (not a decision) | Read-only measurement needed | Owner can decide now | Final owner decision |
|---|---|---|---|---|
| Q-1 | **PROPOSED — awaiting owner approval:** pin the intended PHPUnit-account host to `172.19.0.1`, conditional on the dedicated gateway and intended-client reachability | V-1/V-4 measured in A-1 PASS | Yes, with stated conditions | OWNER DIRECTED 17 Nov (planning): retain `'%'`; guards unchanged |
| Q-2 | Keep the named denials and the exact-target pin already on the Batch A path; no further shared-guard change | No | Yes | PENDING |
| Q-3 | **PROPOSED — awaiting owner approval:** retain the existing exact digest-pinned image; A-1 identity matched | Container image measured in A-1 PASS | Yes | PENDING |
| Q-4 | Run Batch A with `deployment_append_only` recorded NOT VERIFIED | No | Yes | PENDING |
| Q-5 | Use the existing `Qa3316AuditProfile::baseline()`; no new loader. A launcher that calls it does not exist yet | No | Loader: yes. Launcher: before A-5 | OWNER DIRECTED 17 Nov: source-only launcher implemented, unarmed (`1c35e14`) |
| Q-6 | One runner account with one escaped per-case grant at a time | Confirmed per case: V-3, V-7 (D-2/D-3) | Yes | **OWNER ACCEPTED 18 Nov:** one runner account with escaped, isolated per-case grants |
| Q-7 | Use the existing witness collectors and `qa3316-witness-recompute.py` | First use: A-5 | Yes | OWNER DIRECTED 17 Nov: witness integration source-only, unarmed (`1c35e14`) |
| Q-8 | Review the instance-lock patch and apply it before any write window (A-3 onward) | No | Yes | OWNER DIRECTED 17 Nov: prepare for controlled integration; applied 18 Nov under Q-9 |
| Q-9 | Yes: provisioning takes the instance lock exclusively | No | Yes | **OWNER ACCEPTED 18 Nov:** apply the reviewed instance-lock patch |
| Q-10 | Create a separate owner OS account and head directory (C-1 … C-8) | No (host action) | Yes | **OWNER ACCEPTED 18 Nov:** `uimqahead` UID and `/var/lib/uim-qa/batch-d-heads` |
| Q-11 | A durable private state directory outside the checkout and tmpfs | No | Yes | OWNER DIRECTED 17 Nov: private, outside repo and disposable DB |
| Q-12 | Never kill a lingering runner session; stop and wait | No | Yes | **OWNER ACCEPTED 18 Nov:** never automatically terminate; stop and preserve evidence |
| Q-13 | A durable private Batch A evidence directory with a stated retention period | No | Yes | OWNER DIRECTED 17 Nov: ≥ 90 days or until 8.10 sign-off, whichever later |
| Q-14 | Accept the least-privilege witness grants plus the runner self-probe | First use: D-2/D-3 | Yes, conditional on first use | **OWNER ACCEPTED 18 Nov:** documented restricted grants, excluding `mysql.user` |
| Q-15 | Require an approved event contract wherever completeness is an acceptance criterion; otherwise record NOT VERIFIED | No | Yes | **OWNER ACCEPTED 18 Nov:** contracts where completeness is an acceptance criterion; otherwise NOT VERIFIED |

- **Other existing decisions ready now (12):** Q-2, Q-4, Q-5 (loader), Q-6, Q-7, Q-8, Q-9, Q-10, Q-11, Q-12,
  Q-13, Q-15.
- **A-1 observations now available (2):** Q-1 (V-1/V-4 and dedicated gateway) and
  Q-3 (exact container image). Both remain proposals, not owner-approved decisions.
- **Decidable now, confirmed at first live use (3):** Q-6, Q-7, Q-14.

### 1.1 Owner decision record — 18 November 2026

The owner accepted the following six decisions. They are recorded here as the durable owner
record; the [E0 readiness report](phase8-10-e0-readiness.md) and the
[E1–E3 authorization package](phase8-10-e1-e3-authorization-package.md) reference this section.
They do not by themselves authorize E1–E4 or any live database, Docker, disposal, push or
deployment step.

```text
Q-6  ACCEPT one runner account with escaped, isolated per-case grants.
Q-9  ACCEPT application of the reviewed instance-lock patch.
Q-10 ACCEPT the separate uimqahead owner UID and /var/lib/uim-qa/batch-d-heads custody directory.
Q-12 ACCEPT never automatically terminate lingering runner sessions; stop and preserve evidence.
Q-14 ACCEPT the documented restricted witness grants, excluding mysql.user access.
Q-15 ACCEPT event contracts wherever event completeness is an acceptance criterion; otherwise
      explicitly record NOT VERIFIED.
```

### 1.2 Owner approval — Batch D event-completeness contracts (29 November 2026)

The owner approved source contracts and corresponding assertions for cases
`7, 8, 14, 16–37, 46, 48–51`. This approves explicit closed zero-event contracts for
pre-handler/rollback cases and reason-coded contracts for cases 46 and 51; it retains
all 21 previously closed contracts and all 51 distinct case executions. It authorizes
no Batch D arming, live database operation, witness collection, migration, grant or
resource action. Batch D remains unarmed and runtime event completeness remains
**NOT VERIFIED** pending independent review and separate execution authorization.

## 2. Decisions

### Q-1 — Account host

- **Decision required:** create the Batch A and Batch D accounts as `'…'@'%'`, or pinned to
  the address MySQL sees host clients from.
- **Alternatives:** `%` (as the three existing 3316 accounts); pinned `172.19.0.1`.
- **Proposal status:** **PROPOSED — awaiting owner approval**.
- **Recommendation:** pin the PHPUnit-account host for the intended host-side QA client
  path to `172.19.0.1`, conditional on the verified dedicated Docker gateway remaining
  stable and the owner confirming that intended QA clients remain reachable. Do not
  infer that this measurement covers container-internal/socket or other client paths.
- **Security implications:** `%` also admits clients inside the container namespace and any
  network later attached to the container. A pinned host fails closed if Docker changes the
  subnet. Pinning changes `ACCOUNT_HOST` in two profiles, the F2-01 pins, the witness identities
  and their tests together, which is a source change and a new review.
- **Measurement:** A-1 PASS: `USER()=uim_qa_phpunit@172.19.0.1`,
  `CURRENT_USER()=uim_qa_phpunit@%`, `skip_name_resolve=1`. The separately recorded
  identity checks verified gateway `172.19.0.1` on the dedicated
  `uim-mysql-qa-3316-20261111-net` (`172.19.0.0/16`, sole recorded container member).
  Thus the source address is measured, not merely inferred. The existing account
  remains matched at `%`; no account, grant or network was changed by this proposal.
- **Boundary:** the existing plan's security-account pins still use `%`. Owner approval
  must resolve the intended account/client scope before any separate host-binding source
  or account work. A-2 is port-only and must not alter those pins or existing accounts.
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
- **Proposal status:** **PROPOSED — awaiting owner approval**.
- **Recommendation:** retain exact equality with
  `mysql:8.0.45@sha256:4af1f8815716546f5b12410f7621f37f93db8dd11a184706ef59111930b8c2ff`.
- **Security implications:** a tag alone can move; do not relax to tag-only matching.
- **Measurement:** the authorized A-1 v5 identity checks matched this exact running
  `Config.Image`; MySQL 8.0.45 and the expected server UUID also matched. These are
  observations from that execution, not fresh Docker/MySQL checks in this documentation task.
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
- **Final owner decision:** **ACCEPTED 18 November 2026** — one runner account with escaped,
  isolated per-case grants. Each case still proves USAGE-only before the next grant and after
  the revoke; a failed revoke stops the batch.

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
- **Final owner decision:** OWNER DIRECTED 17 November 2026 — prepare the instance-lock patch for controlled integration. The same patch was applied on 18 November under Q-9; the ordinary runners and provisioning now take the exclusive instance lock. This does not authorize a live window.

### Q-9 — Provisioning lock

- **Decision required:** should `provision.sh` take the instance lock exclusively?
- **Alternatives:** yes (already in the unapplied patch); no.
- **Recommendation:** yes.
- **Security implications:** provisioning creates databases, schemas and accounts; it must not
  overlap a security window.
- **Measurement:** none.
- **Final owner decision:** **ACCEPTED 18 November 2026** — apply the reviewed
  `docs/patches/phase8-10-instance-lock-runners.patch`. **Applied 18 November 2026** to
  `prepare-browser-persistent.sh`, `prepare-browser-write.sh`, `test-browser.sh`,
  `test-phpunit.sh` and `provision.sh`; the `test-security-audit.sh` hunk was already present.
  Targeted lock tests and shell syntax checks pass. The applied source fingerprint must be
  measured and accepted before E1 provisioning; the arming patch remains separate and
  unapplied.

### Q-10 — Ledger-head custody

- **Decision required:** where the owner keeps the approved Batch D ledger heads.
- **Alternatives:** a separate owner OS account and directory (C-1 … C-8); removable medium
  (not designed).
- **Recommendation:** the separate owner account. The validator and wrapper already require
  it and refuse a runner-owned journal.
- **Security implications:** until the account exists, no armed run can pass custody. Creating
  it is a host change only the owner can make.
- **Measurement:** none.
- **Final owner decision:** **ACCEPTED 18 November 2026** — separate `uimqahead` owner UID and
  `/var/lib/uim-qa/batch-d-heads` custody directory, with
  `/var/lib/uim-qa/batch-d-accepted-digests` for the independent digest copy. The same
  dry-run-first helper creates the owner-only `batch-d-witness-evidence` and `private`
  directories used by R-E0-2/R-E0-4. The owner must run the custody helper with `sudo` before
  E2.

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
- **Final owner decision:** **ACCEPTED 18 November 2026** — never automatically terminate a
  lingering runner session. Stop, preserve the evidence and return to the owner.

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
- **Final owner decision:** **ACCEPTED 18 November 2026** — the documented restricted witness
  grants (`PROCESS` plus `SELECT` on the seven listed `mysql` privilege tables, and the per-case
  `SELECT, SHOW VIEW` grant), explicitly excluding `mysql.user`. The runner self-probe remains
  authoritative; the witness tables are corroboration only.

### Q-15 — Event contracts

- **Decision required:** are per-case event contracts required, and who writes and approves
  them?
- **Alternatives:** required for every case; required only where completeness is an
  acceptance criterion; none.
- **Recommendation:** require an owner-approved contract wherever audit-event completeness is
  an acceptance criterion. For other cases record completeness **NOT VERIFIED**.
- **Security implications:** without a contract, a missing event is not detected by the
  witness. The prepared contract manifest and generator identify the cases with positive
  audit-event acceptance assertions; the remaining cases explicitly record completeness
  **NOT VERIFIED**.
- **Measurement:** none.
- **Final owner decision:** **ACCEPTED 18 November 2026** — require an event contract wherever
  event completeness is an acceptance criterion; otherwise record **NOT VERIFIED**. The owner
  approves each generated contract before witness collection.

## 3. Recording a decision

The owner writes the decision, date and name in the last line of each section. A decision is
not an authorization to execute: each live step still needs its own single-use approval in
the review package §9.
