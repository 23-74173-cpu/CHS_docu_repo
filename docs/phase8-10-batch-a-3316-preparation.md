# Phase 8.10 — Batch A on 3316: prepared design (NOT EXECUTED)

Prepared 12 November 2026 for owner review. **Nothing here has been executed.** No schema,
account, grant, port, allowlist or security gate was changed. Every SQL statement and
source edit below is a proposal; each step needs its own explicit owner approval.

**Revision 2 (12 November):** superseded in detail by [`phase8-10-independent-security-review-package.md`](phase8-10-independent-security-review-package.md), §3. What changed:
- **[APPLIED `c8d9dc9`]** §5's reset-schema deny and the §5b image predicate are now in the
  source, in narrowed form. The port allowlist (§5a) is **still unapplied**; it is
  `docs/patches/phase8-10-batch-a-3316-port-allowlist.patch` (owner step A-2).
- **[APPLIED `7f7f412`]** The §6 step 5 baseline loader exists as
  `Qa3316AuditProfile::baseline()`. It is unarmed, with no entry point.
- **F-07 host:** see package §3.1.
- **F-08 instance lock:** see package §3.9.
- **F-05 / C-1:** step 10 below needs its own separately approved post-run fingerprint.

Status: **PREPARED — NOT EXECUTED — NOT VERIFIED.** Companion to
[`phase8-10-batch-a-d-authorization-request.md`](phase8-10-batch-a-d-authorization-request.md)
(option A1).

## 1. What was inspected (read-only)

| Source | Relevant behaviour |
|---|---|
| `scripts/qa/test-security-audit.sh` | `/bin/bash -p` only; exactly one mode, `apply-and-test` or `verify-existing`. It checks the approval and witness environment, then the pure source-integrity gate (`security-audit-php.sh integrity`). It reads `credentials.env` from a private selector directory (0700 / 0600, no symlinks, no `*.pending` or `provision.sql`), checks the handoff SHA-256 and parses 14 required fields. It derives `DB_DATABASE` = `UIM_QA_PHPUNIT_DB`, takes the shared per-(port, schema) flock, creates a 0700 runtime under `/tmp/opencode`, then execs the helper. |
| `scripts/qa/security-audit-console.php` | `assertLockedContext()` (lines 96–150): port allowlist at **line 112**; the schema must be `test_uim_*`, not a browser schema, and equal to the declared PHPUnit, expected and disposable names; the approval window must be ≤ 1 h. `validateContainer()`: exact image, volume and id; 805306368 memory / 1e9 NanoCpus / 256 pids; the sole loopback binding. `identity()`: CURRENT_ROLE NONE, UTC, strict mode, **the runner sees exactly one schema**, and `grantCapabilities()` needs SELECT, INSERT, UPDATE and DELETE at literal schema scope. `snapshot()`: InnoDB base tables only, no triggers or events. `baseline()`: the exact migration inventory minus the ledger, and the approved fingerprint. `apply-and-test` also needs CREATE and migrates **only** the ledger path. `assertTestQuery()`: only SELECT/SHOW/EXPLAIN, INSERT into `users` or `security_audit_events`, and UPDATE/DELETE of fixture `users` rows. |
| `tests/TestCase.php` | 3316 is already in `APPROVED_TEST_PORTS`; every grant must be on the disposable schema or `USAGE`. |
| `database/migrations/2026_11_05_230000_create_security_audit_events_table.php` | SHA-256 `bb7c42169630902479db23453c02ae06c0bfe7f240e361d379afff71d1768c2e` (matches the pinned digest). `down()` throws. |
| `scripts/qa/provision.sh` | The 3316 accounts were created as `'<name>'@'%'`. Their grants are `GRANT ALL PRIVILEGES ON \`test_uim_qa3316_<role>\`.*`, with **unescaped** underscores. |
| `docker inspect uim-mysql-qa-3316-20261111` (selected fields only, no env) | Running. Image `mysql:8.0.45@sha256:4af1f881…c2ff`. Limits 805306368 / 1000000000 / 256. Ports `3306/tcp → 127.0.0.1:3316`, `33060/tcp` unbound. `mysqld` uses default args. |

Test scope: the sole ledger migration, then `SecurityAuditTest` (14 tests) and
`SecurityAuditPolicyTest` (3 tests). The fixed inventory recorded earlier is 22 cases with datasets.

## 2. Findings that change the A1 design

1. **Image check blocks A1 as written.** `test-security-audit.sh:162` requires
   `UIM_QA_EXPECTED_IMAGE == 'mysql:' + version`, so the value must be exactly `mysql:8.0.45`.
   `validateContainer()` then requires Docker's `Config.Image` to equal that value. The 3316
   container was created from the digest-pinned reference
   `mysql:8.0.45@sha256:4af1f8815716546f5b12410f7621f37f93db8dd11a184706ef59111930b8c2ff`.
   So the runner would refuse 3316 even with the port allowlisted. A1 therefore needs **two**
   reviewed source changes, not one (see §5).
2. **Existing 3316 grants use unescaped underscores.** With `partial_revokes` OFF, an `_` in a
   schema-level grant is a single-character wildcard. The proposed name
   `test_uim_qa3316_audit` does not match `test?uim?qa3316?phpunit`, `…?browser` or
   `…?browser?write`, so the existing accounts gain no access. The new grants below escape
   every underscore, as `grantCapabilities()` requires when partial_revokes is OFF.
3. **The runner accepts only schema-level grants** (`ON <schema>.* TO …`). Table-level
   restrictions, such as denying UPDATE/DELETE on `security_audit_events` only, would be
   refused by the parser. Append-only is therefore evidenced by:
   - the query boundary (only INSERT reaches the ledger);
   - `down()` refusal;
   - a reduced-DDL second stage (§4, stage 2);
   - witness checksums proving that earlier rows never change between runs.

   A database-enforced UPDATE/DELETE denial on the ledger table is **outside this runner**.
   It stays a residual gap unless the owner approves a separate runner change.
4. **No 3316 baseline driver exists.** The reviewed baseline driver is Option B's
   `LocalQaDatabase::baseline()`, which uses `FreshQaBaseline::review()` and
   `IsolatedQaContactProvider`. It is bound to port 3315 and its account. Batch A needs the
   52-migration non-ledger baseline in the empty audit schema, built without `migrate:fresh`,
   seeders, `FolderProvisioner` or the ledger. §6 step 5 proposes a reviewed 3316 profile that
   reuses those classes. Until it is reviewed, **the baseline step is blocked.**
5. **The runner must see exactly one schema.** That is satisfied by a dedicated account granted
   only on `test_uim_qa3316_audit`. Never reuse `uim_qa_phpunit`: its grant covers the reset
   schema.
6. **The shared lock is per (port, schema).** The audit lock is therefore distinct from the
   reset PHPUnit lock, and the lock alone does not exclude `test-phpunit.sh` or browser runs
   on the same instance. `UIM_QA_NO_COMPETING_WRITERS=1` must be backed by an operator
   check (§6 step 1) and no other QA runs during the window. Schema-scoped grants keep other
   runners out of the audit schema regardless.

## 3. Proposed SQL — bootstrap admin (root via the mounted secret), NOT EXECUTED

Run read-only first and stop unless every value matches:

```sql
SELECT @@server_uuid, VERSION(), @@GLOBAL.partial_revokes, @@GLOBAL.event_scheduler,
       @@GLOBAL.local_infile, @@GLOBAL.time_zone, @@default_storage_engine;
-- expect ce0ac410-ddaf-11f1-b0a3-d6b545af897c, 8.0.45, 0, (record), (record), (record), InnoDB
SELECT SCHEMA_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME LIKE 'test\_uim\_qa3316\_%';
-- expect exactly the three existing schemas; test_uim_qa3316_audit must NOT exist
SELECT User, Host FROM mysql.user WHERE User IN ('uim_qa3316_audit', 'uim_qa3316_audit_ro');
-- expect zero rows
```

If `partial_revokes` is not `0`, **stop**. The escaped-grant form and the runner's parser
expectations differ under partial_revokes ON, so the design must be re-reviewed.

Stage 1 (schema + accounts; one transaction-free script, run once):

```sql
CREATE DATABASE `test_uim_qa3316_audit` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE USER 'uim_qa3316_audit'@'%' IDENTIFIED BY '<generated 64-hex, written only to the private handoff>'
  PASSWORD EXPIRE NEVER FAILED_LOGIN_ATTEMPTS 5 PASSWORD_LOCK_TIME 1;
CREATE USER 'uim_qa3316_audit_ro'@'%' IDENTIFIED BY '<generated 64-hex, private witness file only>'
  PASSWORD EXPIRE NEVER FAILED_LOGIN_ATTEMPTS 5 PASSWORD_LOCK_TIME 1;

-- Runner, stage 1: DML + the DDL the 52-path baseline and the ledger migration need.
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, DROP, INDEX, REFERENCES,
      CREATE TEMPORARY TABLES
  ON `test\_uim\_qa3316\_audit`.* TO 'uim_qa3316_audit'@'%';

-- Witness: read-only, same schema only.
GRANT SELECT, SHOW VIEW ON `test\_uim\_qa3316\_audit`.* TO 'uim_qa3316_audit_ro'@'%';
```

The host is `'%'`, matching how the 3316 accounts were provisioned: the published port is
loopback-only and the container is the sole member of its bridge. If the owner prefers a
fixed host, measure it first with root's `SELECT USER(), CURRENT_USER()` from a real loopback
connection. Never guess it, and never widen it on an authentication failure.
`UIM_QA_EXPECTED_CURRENT_USER` must equal the rendered `CURRENT_USER()` exactly
(`uim_qa3316_audit@%`).

No `FLUSH PRIVILEGES` (not needed after CREATE USER / GRANT). No GRANT OPTION, no roles, no
global privileges beyond `USAGE`, no TRIGGER, EVENT, ROUTINE or VIEW creation rights
(`snapshot()` requires no triggers or events).

Expected `SHOW GRANTS FOR 'uim_qa3316_audit'@'%'` (verify the exact rendering before use;
any other rendering stops):

```text
GRANT USAGE ON *.* TO `uim_qa3316_audit`@`%`
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, DROP, REFERENCES, INDEX, ALTER, CREATE TEMPORARY TABLES ON `test\_uim\_qa3316\_audit`.* TO `uim_qa3316_audit`@`%`
```

## 4. Stage 2 — reduced runner grant before `verify-existing` (append-only evidence)

After `apply-and-test` succeeds and the witness evidence is preserved, remove the DDL. Run 2
then proves the retained ledger keeps working with no rights to alter or drop it:

```sql
REVOKE CREATE, ALTER, DROP, INDEX, REFERENCES, CREATE TEMPORARY TABLES
  ON `test\_uim\_qa3316\_audit`.* FROM 'uim_qa3316_audit'@'%';
-- expected remaining schema grant: SELECT, INSERT, UPDATE, DELETE (the runner's minimum)
```

The witness then shows that every ledger row with `id <= max_id_before_run_2` is unchanged.
Use a per-row SHA-256 of the canonical column list, compared as aggregate digests only, never
dumped.

## 5. Proposed source changes (NOT APPLIED) — safety review

**5a. Port allowlist, one line** (`scripts/qa/security-audit-console.php:112`):

```diff
-        self::require(preg_match('/\A(?:3306|3311|3312|3313|3314|3315)\z/D', self::env('DB_PORT')) === 1);
+        self::require(preg_match('/\A(?:3306|3311|3312|3313|3314|3315|3316)\z/D', self::env('DB_PORT')) === 1);
```

Safety review:
- The change only widens the finite literal set. It keeps the anchors `\A…\z`, the `D`
  modifier and the exact-equality checks on line 113: port = expected = `UIM_QA_PORT`.
- Every other gate is unchanged: container id, volume and image, the server UUID, the exact
  schema and account, the handoff digest, the source digest, the approval window, the lock,
  the query boundary and the baseline fingerprint.
- Widening the port does **not** let the runner reach the reset schema, because
  `DB_DATABASE` must equal the handoff's `UIM_QA_PHPUNIT_DB`, the account sees one schema,
  and the reset account's grants stay unchanged.
- Risk to manage: an operator pointing a Batch A handoff at `test_uim_qa3316_phpunit`. Block it
  with an explicit deny of that name next to the existing browser deny-list (lines 106/107
  of the console and line 155 of the shell guard), as part of the same reviewed change.

Source-contract update (`tests/browser/security-audit-qa-source.test.mjs:608–633`):
- move `3316` from the `denied` list into `approvedQaPorts`;
- replace the "Batch A helper must not accept the fresh port" assertion with one that it is
  accepted;
- keep the non-canonical spellings denied, and add `'03316'`, `'33160'`, `' 3316'` and
  `'3316\n'`;
- assert that the 3316 reset schema is denied.

**5b. Digest-pinned image, required by finding 1** (`scripts/qa/test-security-audit.sh:162`):

```diff
-    require(inherited['UIM_QA_EXPECTED_IMAGE'] == 'mysql:' + fields['UIM_QA_MYSQL_VERSION'])
+    require(re.fullmatch(re.escape('mysql:' + fields['UIM_QA_MYSQL_VERSION']) + r'(?:@sha256:[a-f0-9]{64})?',
+                         inherited['UIM_QA_EXPECTED_IMAGE']) is not None)
```

`validateContainer()` keeps exact equality with Docker's `Config.Image`, so the operator must
pin the full digest reference. The tag-only form stays valid for the other ports. The source
test asserts the exact regex, plus refusals for a different version, a short or uppercase
digest, and a trailing suffix.

Both edits change the source manifest, so `UIM_QA_APPROVED_SOURCE_SHA256` must be
re-measured and independently approved after review. The old digest must not be reused.

## 6. Proposed one-hour execution procedure (each step its own approval)

Preparation (before the window; no database change):
1. **Read-only pre-checks:**
   - container id, image digest, volume, limits and sole loopback binding (the §1 inspect);
   - no host listener other than docker-proxy on 3316;
   - no running `test-phpunit.sh`, `test-browser.sh`, `prepare-browser-write.sh`, `php artisan
     serve` or Playwright process for this checkout;
   - `git status` clean for the source-manifest paths;
   - `/tmp/opencode` exists, is owned by the operator and is not group- or world-writable
     (`test-security-audit.sh:213-216`). Checked 12 November: `drwxr-xr-x joed`;
   - with root, read-only: `SELECT TIMEDIFF(NOW(), UTC_TIMESTAMP())` = `00:00:00`
     (`identity()` requires it; the runner's raw PDO session does not set a time zone).
2. Land the reviewed §5 changes, run the offline source tests, and re-measure the source digest.
3. Bootstrap admin runs the §3 pre-check SQL, then stage 1. Record the redacted output and the
   exact `SHOW GRANTS` for both accounts.
4. Write a **new** private handoff directory, for example
   `$HOME/.local/share/uim-qa/uim-mysql-qa-3316-20261111-audit/` (0700), containing
   `credentials.env` (0600) with exactly the 14 allowed fields:
   - `UIM_QA_PHPUNIT_DB=test_uim_qa3316_audit` and `UIM_QA_PHPUNIT_USERNAME=uim_qa3316_audit`;
   - the browser names set to the two existing browser schema **names** only, with no browser
     passwords.

   Record only its SHA-256 as `UIM_QA_APPROVED_HANDOFF_SHA256`. The witness password goes in a
   **separate** private directory (0700, file 0600), for example `…-audit-witness/`, so the
   runner's selector directory never holds a second credential. The runner tolerates extra
   files (`private_directory()` checks only modes and owners), but separating them keeps the
   handoff digest's scope obvious.
5. **Baseline (blocked until a 3316 profile is reviewed).** A reviewed driver modelled on
   `LocalQaDatabase::baseline()`:
   - asserts an empty schema;
   - creates the migrations repository;
   - applies exactly the frozen 52 non-ledger paths (`FreshQaBaseline::review()`) inside
     `IsolatedQaContactProvider::scope()`;
   - asserts `users`/`site_contents` = 0, the four synthetic council contacts and four folders.

   It runs as the runner account, with no `.env`, seeder or ledger. The witness then collects
   the snapshot, and the owner independently approves `UIM_QA_APPROVED_BASELINE_SHA256`. The
   driver never self-approves the digest it just observed.

Window (≤ 60 minutes from the approval timestamp):

6. Export the approval:
   - `UIM_QA_APPROVAL_ID` (8–80 characters);
   - `UIM_QA_APPROVAL_EXPIRES_AT` (UTC `YYYY-MM-DDTHH:MM:SSZ`, ≤ now + 3600);
   - the 15 expected values, `UIM_QA_BASELINE_SYNTHETIC_ONLY=1`, `UIM_QA_NO_COMPETING_WRITERS=1`,
     `UIM_QA_ALLOW_SECURITY_AUDIT_NON_RESET=1`, `UIM_QA_ALLOW_TESTS=1` and
     `UIM_QA_ALLOW_MIGRATIONS=1`.

   Do this inside one `bash --noprofile --norc` subshell with no `DB_*` or URL variables.
7. Run once: `/bin/bash -p scripts/qa/test-security-audit.sh apply-and-test`. Expected: the
   ledger migration (one migrations row), then the 2 files / 17 methods pass. Any refusal or
   failure: **stop**, keep everything, no retry.
8. Witness evidence (SELECT only):
   - `SHOW GRANTS` for both accounts;
   - the table inventory and `SHOW CREATE TABLE security_audit_events`;
   - CHECK constraint metadata (`information_schema.CHECK_CONSTRAINTS`);
   - ledger row count, min/max id and the aggregate digest.

   No row dumps.
9. Stage 2 REVOKE (§4); re-record `SHOW GRANTS`.
10. Optional, still inside the window. **First (correction C-1 / F-05):** the witness collects
    the post-run snapshot (it now includes the ledger and its rows), a reviewer recomputes the
    fingerprint, and the owner approves it **separately** as `UIM_QA_APPROVED_BASELINE_SHA256`
    for this mode. The pre-run value cannot be reused (`security-audit-console.php:503-515`).
    Then run `/bin/bash -p scripts/qa/test-security-audit.sh
    verify-existing` with `UIM_QA_ALLOW_MIGRATIONS=0` (no migration, tests only). Then the
    witness re-checks that rows with `id <= previous max` keep the same aggregate digest, and
    that the count only grew.

## 7. Isolation, cleanup and rollback checks

Isolation, checked before and after the window:
- `SHOW GRANTS` for `uim_qa_phpunit`, `uim_qa_browser` and `uim_qa_browser_write` is
  byte-identical to before.
- Table counts and `CHECKSUM TABLE` for the three existing schemas are unchanged by the window.
  Root reads it, read-only; no reset runner runs between the two measurements.
- `information_schema.SCHEMATA` as seen by the runner = `[test_uim_qa3316_audit]` only.
- No new files inside the checkout: `git status` unchanged. The runtime lives under
  `/tmp/opencode/security-audit-qa-*`.

Cleanup:
- None during the window. The ledger is append-only and `down()` refuses.
- After the evidence is reviewed, controlled disposal is a **separate** approval:

  ```sql
  DROP USER 'uim_qa3316_audit'@'%', 'uim_qa3316_audit_ro'@'%';
  DROP DATABASE `test_uim_qa3316_audit`;
  ```

  Then remove the private audit handoff directory. Leave the runtime directories under
  `/tmp/opencode` for the owner to remove after the review.

Rollback:
- Database: no in-place rollback of the ledger. "Rollback" of the setup means the disposal
  above. It never touches the three existing schemas or accounts.
- Source: revert the two §5 lines and their tests with a normal reviewed commit. The previous
  source digest becomes valid again only after re-measurement.
- On any unexpected result at any step: stop, preserve the schema, runtime and redacted logs,
  and report. Never re-run automatically, and never widen grants or hosts.
