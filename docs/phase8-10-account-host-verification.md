# CHS SC · UIM — Phase 8.10 F2-06: 3316 account host and privilege verification (procedure)

| | |
|---|---|
| Date | 12 November 2026 |
| Prepared by | The coding agent. **Not independently reviewed** |
| Status | **PREPARED. Nothing executed.** No connection opened, no account created, no grant changed, no credential read |
| Source | `scripts/qa/qa3316-account-check.php` (statement text + pure checks), `tests/Unit/Qa3316AccountCheckTest.php` (6/6 offline) |

Every step below is read-only, and each one still needs the owner's separate authorization. The
admin steps use the privileged credential, so they belong to **A-1** (and to **D-2 / D-3** for
Batch D). The source measurement uses an existing QA credential, so it also needs an explicit
measurement approval. Record only the outputs listed. Never record passwords, `authentication_string`
or handoff contents.

## 1. What must be measured, and why

| ID | Question | Why it matters | Statement (exact text: `Qa3316AccountCheck::measurementSql()`) |
|---|---|---|---|
| V-1 | Where does MySQL see a host client connecting from? | Decides `%` versus a pinned host (F-07, Q-1). Topology suggests the bridge gateway `172.19.0.1`, but this is **not measured** | As an existing unprivileged account over `127.0.0.1:3316`: `SELECT USER(), CURRENT_USER(), @@GLOBAL.skip_name_resolve` |
| V-2 | Which accounts exist, and are they locked or expired? | No unexpected `uim_qa%` account; no reused name | Admin: `SELECT user, host, account_locked, password_expired, plugin FROM mysql.user WHERE user LIKE 'uim\_qa%'` |
| V-3 | What do the existing accounts really hold? | R-3: `provision.sh:165-170` granted **unescaped** names, where `_` is a wildcard | Admin: `SHOW GRANTS FOR '<account>'@'%'` for the 3 existing accounts and (after creation) the 4 new ones |
| V-4 | Do the server settings support exact grants and IP pinning? | `partial_revokes` must be 0 (escaped literals). A pinned IP host is exact only with `skip_name_resolve` ON | Admin: `SELECT @@GLOBAL.partial_revokes, @@GLOBAL.skip_name_resolve, @@GLOBAL.local_infile, @@GLOBAL.event_scheduler` |
| V-5 | Are QA sessions open? | Before any grant change, and before a revoke counts (R-7) | Admin: `SELECT USER, HOST, DB, COMMAND FROM information_schema.PROCESSLIST WHERE USER LIKE 'uim\_qa%'` |
| V-6 | Which schemas exist? | No planned name already exists | Admin: `SELECT SCHEMA_NAME FROM information_schema.SCHEMATA` |
| V-7 | Did a revoke take effect? | Per case in Batch D (D-3) | New runner connection: `SHOW GRANTS FOR CURRENT_USER()`; admin: `SELECT COUNT(*) FROM information_schema.PROCESSLIST WHERE USER = 'uim_qa3316_batchd'`. **Since V3-01** the new runner connection runs the three read-only statements of `Qa3316BatchDWitness::probeRunner()` (identity with role, proxy, `mandatory_roles` and `partial_revokes`; `SHOW GRANTS FOR CURRENT_USER()`; visible schemas), and the witness session takes the session count afterwards |

All 14 statements pass the witness read-only allowlist (`Qa3316AuditWitness::assertReadOnly`) in
the offline test. None reads `authentication_string`.

## 2. Evaluating the outputs (pure checks)

- **V-1:** `Qa3316AccountCheck::connectionSource()` accepts only `USER()` = `<account>@172.19.0.1`
  with `CURRENT_USER()` = `<account>@<account host>`. It refuses other sources such as
  `127.0.0.1`, `localhost` (socket) or another bridge address, resolved host names, a mismatched
  matched account, and a pinned host without `skip_name_resolve` ON. On refusal, **stop**: the
  host decision returns to the owner.
- **V-3 (R-3):** `assertNoExistingExposure()` requires each existing account to hold exactly
  USAGE plus `ALL PRIVILEGES` on its own schema. Using MySQL pattern semantics
  (`wildcardExposure()`: `_` = one character, `%` = any run, `\` escapes), it also requires that
  scope to reach **none** of the 511 planned names: the audit schema plus
  `test_uim_qa3316_batchd_c01` … `_c51r9`.
  - **Offline result:** the grants exactly as `provision.sh` writes them reach no planned schema.
    `` `test_uim_qa3316_phpunit` `` matches only 23-character names of that shape, for example
    `testXuimXqa3316Xphpunit`, and no planned name has that shape.
  - **Still open:** the live `SHOW GRANTS` must confirm the grants are what `provision.sh`
    wrote. Pattern grants, grants on other schemas and global grants all refuse in the test.
- **V-7 (R-7):** `assertRevokeEffective()` counts a revoke only when **no** runner session
  exists and a new connection shows USAGE only.

## 3. Revocation on open sessions (R-7): verified against the MySQL manual

The MySQL 8.0 Reference Manual, *When Privilege Changes Take Effect*
(<https://dev.mysql.com/doc/refman/8.0/en/privilege-changes.html>), says:
- Database-level privilege changes reach a connected client only at its next `USE db_name`, and
  the client may cache the database name.
- Static global privileges change only for new sessions.

So a schema-level `REVOKE` does **not** remove privileges from a runner session that is still
open. The Batch D per-case order is therefore:

1. The runner process has exited.
2. **V-5:** no `uim_qa3316_batchd` session is open.
3. `REVOKE …`.
4. **V-7** on a **new** connection.
5. **V-5** again.
6. Only then does the ledger record `revoked` or `failed-revoked`.

If a session is still open, the operator does not proceed, and the owner decides whether the admin
may `KILL` it. That decision is not part of any current approval.

## 4. Decision record: `'%'` or a measured, pinned host (Q-1)

| | `'%'` (as the existing 3316 accounts) | Pinned `'…'@'172.19.0.1'` |
|---|---|---|
| Accepts | Any source that reaches the server, including `docker exec` clients inside the container namespace and any future network attached to the container | Only clients the server sees as the gateway: host processes through the published port |
| Fails closed if | — | Docker recreates the network with another subnet, or the proxy mode changes the source address |
| Needs | Nothing extra | V-1 measured and accepted; V-4 `skip_name_resolve` ON; then change `ACCOUNT_HOST` in `Qa3316AuditProfile` and `Qa3316BatchD`, the F2-01 pin `uim_qa3316_audit@%` in both Batch A guards, the witness identity, and their tests, **together** (the F2-01 cross-check test fails if they diverge) |
| Does not protect against | A malicious process running as the operator, which could also read the private handoff | The same |

**Author's recommendation (not a decision):** pin the measured host, but only if V-1 returns
exactly `172.19.0.1` and V-4 shows `skip_name_resolve` ON. If either fails, keep `'%'` and rely on
the loopback-only publication and the sole-member bridge. **Owner decision: NOT MADE.**

## 5. Boundaries

- No `CREATE USER`, `GRANT`, `REVOKE`, `KILL` or `FLUSH` appears here; the account and grant
  text stays in the profiles' review-only generators (§6.1 and §6.5 of the review package).
- No step uses the privileged credential without the owner's separate authorization.
- Each step's output is recorded once, secret-free, in the execution log, together with the
  approval id.
