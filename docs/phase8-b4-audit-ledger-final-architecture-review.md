# Phase 8 B4 — final audit architecture review

5 November 2026 · **Batch A source authorized and implemented; migration and DB verification NOT executed.**

### Batch A implementation overlay — source only

The user explicitly authorized the exact 13-file §12 foundation manifest. Those
files now exist; the original review below remains the preimplementation design
record except for its approval checkbox. Current source/check results and complete
changed-file record are in [B4 implementation results](phase8-b4-implementation-results.md).
Any older “not authorized/not created/stop before A” statement below is historical,
not a new instruction to undo approved source. **Stop after A; B–D remain unapproved.**

The migration contains the exact §2 SQL, rejects incompatible drivers/old MySQL/
non-strict SQL mode, and refuses down unconditionally. It has not been applied or
server-parsed. No endpoint, middleware/provider binding, proof gate, recovery,
grant/retention operation, outbox or existing-domain change was introduced.

Implemented internal APIs: `appendRequiredSuccess(Connection, SecurityAuditEventData,
Model)` and `appendObservation(Connection, SecurityAuditEventData)`, each returning
the inserted event UUID. Required success checks exact resource connection/table/key,
Laravel transaction depth and PDO transaction state; the caller owns rollback.
Observation refuses any active Laravel/PDO transaction, then uses one short DB
transaction. There is no second writer connection, catch-and-continue, queue or
success commit in the service. Actual atomicity still needs isolated InnoDB tests.

Context is explicitly created once with server-issued correlation IDs and normalized
actor scope. Its scalar projection breaks PHP caller-array references. DTOs capture
server UTC occurrence time, keep canonical encoded JSON snapshots, reject scalar ID/
ordinal coercion and unknown/free-text/nested payloads, and enforce fixed schema 1,
depth 6, 16-KiB encoded total, 20 assignments/state and 32 references/authority tuples.
Writer rechecks committee references through the existing demo-gated CommitteeRegistry.
Injected DTO committee keys are server data, not input-validation authority.

Source alignment: authority stage codes are `review`/`approval`; grant table is
`guest_delivery_grants` with UUID keys. Assignment positions are normalized fixed
codes (member/officer/auditor/project_head/facilitating_officer/secretary_general/
secretariat/custom), not display/free-form values. Custom changes use a boolean.
Expiry format is strict UTC `YYYY-MM-DDTHH:MM:SS.uuuuuuZ`. Domain-reference stores
are document_activity/folder_activity/guest_request_activity/
committee_workflow_authority_event. Follow-up system actors are limited to
security_effects/security_reconciliation. These declarations authorize no worker.

Proof/policy denials use phase admission with no state; failures of mutation actions
use observation with no state; successful mutation actions cannot be relabelled as
effects. Read/annotation/effect actions have explicit non-password outcome/phase/
reason combinations. Unused proposed reason vocabulary (such as effect_pending)
does not create a generic annotation/free-text escape; add combinations only through
a reviewed registry/test change. Counts or IDs cannot stand in for secret contents.

SecurityAuditPolicy explicitly binds through UsePolicy and re-reads only persisted
id/role/admin_role; canonical admin/adviser reads are independent of Google/local
password state. It denies every declared app mutation/bulk deletion ability. There
are no reader routes; every future endpoint still needs its server policy call,
scope, no-store, bounded query/export and required read-audit integration. Model and
Eloquent bulk guards can be bypassed via raw/base SQL: DB privilege enforcement is
still an operational acceptance gate, not a claim from source-only tests.

## 1. Executive decision summary

**Verdict: ready to request narrowly scoped Batch A source implementation approval;
not ready for migration execution, production enablement or B3/B4 acceptance.**

Recommend the exact schema and foundation contract below. Resolve technical choices
as recommendations for approval, not as claims that the institution has approved
retention, grants or new route behavior. Batch A must not change live mutation routes.

| Architecture decision | Recommendation / status |
|---|---|
| Ledger | Dedicated InnoDB `security_audit_events`, normal mutation connection, no domain-table reuse. |
| Identity | BIGINT clustered primary key plus unique application-generated UUIDv7; immutable non-FK actor/target IDs qualified by origin. |
| JSON | Four nullable JSON objects; strict per-action DTO projection; both encoded and stored JSON totals at most 16,384 bytes; no secrets/PII dumps. |
| Immutability | Narrow append service + model defenses + runtime table SELECT/INSERT only; no broad database/schema modification grants. No claim of perfect protection from DBA or compromised INSERT writer. |
| Success contract | Same connection/owning transaction as mutation; required event insert failure rolls back DB mutation. No success-after-commit queue. |
| Reader | **Approved:** UIM Super Admin / Adviser canonical identity only (`role=admin`, `admin_role=adviser`), dedicated server policy on every read surface; no ledger edits/deletes for either. |
| Policy wiring | New model explicitly binds SecurityAuditPolicy through Laravel's UsePolicy attribute; convention alone would guess SecurityAuditEventPolicy. |
| External effects | Not atomic with DB. Durable intent/reconciliation and reviewed revoked-session semantics remain Batch C blockers, not part of Batch A. |
| Retention | 12 calendar months proposed for review only; no purge, hold registry, export UI or indefinite-retention default implemented. |
| Sequence | A foundation → B actor verification → C explicit protected integrations → D separately authorized acceptance. |

### Authority and contradictions

Reviewed [AGENTS.md](../AGENTS.md), [Phase 8 results](reports/PHASE8_IMPLEMENTATION_RESULTS.md),
[ledger proposal](phase8-b4-security-audit-ledger-design.md),
[Stage 2 plan](phase8-b4-stage2-implementation-plan.md),
[action matrix](phase8-b4-action-matrix-proposal.md),
[B4 results](phase8-b4-implementation-results.md),
[scope history](phase8-destructive-password-scope.md) and
[handoff](phase8-ui-progress.md). Latest explicit user approvals remain authoritative.

This review refines technical details and replaces the older interleaved batch order
with A–D. It does not reopen approved N exclusions or reader identity. Old nullable
live-FK suggestions are superseded by non-FK attribution; old “reader approval pending”
means implementation/grant review, not reader population. Account provisioning and
direct share creation remain covered in design but need explicit Batch C runtime
scope confirmation. CMS M2/C1/C2 and roster identity remapping remain deferred.

## 2. Exact proposed schema and migration specification

**Proposed future filename:**
`database/migrations/2026_11_05_230000_create_security_audit_events_table.php`.
No file with this name or any active ledger migration is created by this review.
If implementation is approved on another date or the filename conflicts, confirm
the generated timestamp/path before creating it; SQL semantics below are fixed.

### Exact `up()` contract

Future migration must reject non-MySQL drivers and MySQL older than 8.0.16 before
DDL; require the approved schema connection and strict SQL mode. Use one explicit
CREATE TABLE statement equivalent to this **non-executed migration definition**:

```sql
CREATE TABLE `security_audit_events` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `event_uuid` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `origin_uuid` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `operation_uuid` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `event_ordinal` SMALLINT UNSIGNED NOT NULL,
  `request_uuid` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `causation_event_uuid` CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NULL,
  `actor_kind` VARCHAR(16) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `actor_key` VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NULL,
  `actor_scope` JSON NULL,
  `action` VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `resource_type` VARCHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `resource_key` VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NULL,
  `outcome` VARCHAR(8) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `phase` VARCHAR(24) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `reason_code` VARCHAR(48) CHARACTER SET ascii COLLATE ascii_bin NULL,
  `verification` VARCHAR(16) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `verification_method` VARCHAR(24) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `occurred_at` DATETIME(6) NOT NULL,
  `recorded_at` DATETIME(6) NOT NULL,
  `before_state` JSON NULL,
  `after_state` JSON NULL,
  `context` JSON NULL,
  `schema_version` SMALLINT UNSIGNED NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sae_event_uq` (`event_uuid`),
  UNIQUE KEY `sae_operation_uq` (`origin_uuid`, `operation_uuid`, `event_ordinal`),
  KEY `sae_time_idx` (`occurred_at`, `id`),
  KEY `sae_actor_idx` (`origin_uuid`, `actor_kind`, `actor_key`, `occurred_at`, `id`),
  KEY `sae_resource_idx` (`origin_uuid`, `resource_type`, `resource_key`, `occurred_at`, `id`),
  KEY `sae_action_idx` (`action`, `outcome`, `occurred_at`, `id`),
  KEY `sae_request_idx` (`request_uuid`, `id`),
  KEY `sae_causation_idx` (`causation_event_uuid`, `id`),
  CONSTRAINT `sae_actor_kind_ck` CHECK (`actor_kind` IN ('user', 'system', 'anonymous')),
  CONSTRAINT `sae_actor_key_ck` CHECK (
    (`actor_kind` = 'anonymous' AND `actor_key` IS NULL) OR
    (`actor_kind` IN ('user', 'system') AND `actor_key` IS NOT NULL AND CHAR_LENGTH(`actor_key`) > 0)
  ),
  CONSTRAINT `sae_outcome_ck` CHECK (`outcome` IN ('success', 'denied', 'failure')),
  CONSTRAINT `sae_phase_ck` CHECK (
    `phase` IN ('database_commit', 'admission', 'external_effect', 'observation', 'audit_access')
  ),
  CONSTRAINT `sae_verification_ck` CHECK (
    `verification` IN ('passed', 'failed', 'unavailable', 'not_attempted', 'not_required')
  ),
  CONSTRAINT `sae_method_ck` CHECK (`verification_method` IN ('local_password', 'none')),
  CONSTRAINT `sae_ordinal_ck` CHECK (`event_ordinal` > 0),
  CONSTRAINT `sae_version_ck` CHECK (`schema_version` > 0),
  CONSTRAINT `sae_denied_state_ck` CHECK (
    `outcome` <> 'denied' OR (`before_state` IS NULL AND `after_state` IS NULL)
  ),
  CONSTRAINT `sae_protected_success_ck` CHECK (
    NOT (`outcome` = 'success' AND `phase` = 'database_commit') OR
    (`actor_kind` = 'user' AND `verification` = 'passed' AND
     `verification_method` = 'local_password' AND `resource_key` IS NOT NULL)
  ),
  CONSTRAINT `sae_scope_object_ck` CHECK (`actor_scope` IS NULL OR JSON_TYPE(`actor_scope`) = 'OBJECT'),
  CONSTRAINT `sae_before_object_ck` CHECK (`before_state` IS NULL OR JSON_TYPE(`before_state`) = 'OBJECT'),
  CONSTRAINT `sae_after_object_ck` CHECK (`after_state` IS NULL OR JSON_TYPE(`after_state`) = 'OBJECT'),
  CONSTRAINT `sae_context_object_ck` CHECK (`context` IS NULL OR JSON_TYPE(`context`) = 'OBJECT'),
  CONSTRAINT `sae_json_size_ck` CHECK (
    COALESCE(JSON_STORAGE_SIZE(`actor_scope`), 0) +
    COALESCE(JSON_STORAGE_SIZE(`before_state`), 0) +
    COALESCE(JSON_STORAGE_SIZE(`after_state`), 0) +
    COALESCE(JSON_STORAGE_SIZE(`context`), 0) <= 16384
  )
) ENGINE=InnoDB ROW_FORMAT=DYNAMIC
  DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

No foreign keys, mutable status, updated_at/deleted_at, expiry field, triggers,
generated payload columns, separate identity table or companion effect table in
Batch A. Set both timestamps explicitly in UTC at service invocation/insertion;
no client time or default that implies exact COMMIT time. `id`/UUID order is not
commit order. Model uses `$timestamps=false`; writer controls recorded_at.

The protected-success constraint deliberately describes human protected database
commands only. System effect/read/annotation events use their registry-defined
external_effect/observation/audit_access phase, not a fake passed password.
No infrastructure caller may relabel a protected mutation to evade this contract.

### Exact application validation contract (also required)

DDL does not validate taxonomy, UUID version or secrets. A typed registry/DTO must:

- Accept only schema version 1; UUIDv7 for event_uuid, valid server-issued UUIDs for
  correlation/origin; user actor_key is the canonical decimal User ID (max 20 digits),
  system keys are fixed registered ASCII codes; never client-provided actor identity.
- Allow only the taxonomy/resource/reason/phase combinations in the ledger design
  §4. Initial reason-code allowlist: NULL, policy_denied, proof_invalid, proof_missing,
  local_proof_unavailable, throttled, conflict, mutation_failed, result_unknown,
  no_change, audit_unavailable, payload_invalid, effect_pending, effect_failed,
  reconciled, validation_failed, unauthenticated, session_invalid. Registry pairs
  each reason with its allowed outcome/phase; no caller-defined free-text reason.
- Project JSON to action-specific objects with fixed keys. Actor scope has only
  role/admin_role/admin_position codes. State may contain approved committee/position
  codes, active/capability bits, expiry, bounded IDs/counts and changed booleans.
  Custom position text becomes a change flag, not a free-text snapshot.
- Reject unknown keys, resources, malformed UTF-8, floats for identifiers, arbitrary
  objects/classes, raw exceptions and unbounded nesting. Maximum JSON nesting depth
  6; maximum 32 entries per reference/chunk array; at most 20 assignment tuples
  **per before/after state**, matching current member input bound. No silent truncation.
- Sum UTF-8 byte lengths of canonical encoded four objects, using JSON_THROW_ON_ERROR,
  and reject totals over 16,384. The DB independently limits binary JSON storage to
  16,384; these encodings differ, so a DTO below its text limit may still fail the
  DB check. Treat that as audit payload failure and roll back, never drop the event.
- Split large authority/grant summaries into deterministic bounded event chunks in
  the same transaction. Registry ordinals 1–65535 identify rows within one operation;
  Batch C must bound request/chunk count before enabling currently unbounded authority
  lists. Large deltas cannot be shortened to a count if that loses required evidence.
- Denied events have no resource snapshots; policy/scoped-lookup denials also have
  resource_key=NULL, without resolving an otherwise inaccessible target for logging.
- Never include passwords/hashes, authentication proofs/tokens/CSRF/cookies/session
  identifiers, raw headers/body/query, paths/filenames/bytes, emails, display names,
  document titles or unrestricted notes. No secret-derived fingerprints.

Fix schema_version=1 and the shape/size limits in the versioned registry/DTO;
configuration must not weaken the SQL contract. `config/security-audit.php` supplies
only the nonsecret active origin UUID (proposed environment selector
SECURITY_AUDIT_ORIGIN_UUID, no .env edit now). Missing/invalid origin fails closed
when the writer is called; no hardcoded shared origin, bypass/enabled toggle or
configurable reader-role override. Tests inject a synthetic origin without app boot.

### `down()` and compatibility

Recommend an unconditionally refusing `down()` throwing LogicException: audit
removal is not an automatic application rollback. A separately approved controlled
schema-removal/disposal procedure is required even if the developer believes the
table is empty. No rollback may silently delete populated evidence. This deliberate
non-destructive behavior needs approval alongside the migration.

Syntax floor: MySQL **8.0.16** (enforced CHECK). JSON utility functions are available
in MySQL 8.0; the CHECK expression uses deterministic built-ins/columns only, no
AUTO_INCREMENT references, subqueries, SQL variables or NOW(). Native JSON enforces
JSON syntax, while object/byte checks add shape/bounds. No JSON default expression
dependency. ASCII indexes are well below InnoDB's standard 3072-byte key limit;
largest listed string prefix is 132 bytes for the resource key components, plus
timestamps/PK. Strict SQL mode must prevent silent coercion/truncation.

This is **static compatibility analysis, not server parsing or migration test**.
The handoff records MySQL 8.0.45 for isolated QA; that server/version/grants are not
reverified now. Production recipe uses floating mysql:8.0, not proof of a patched
or compatible deployed server. Confirm an approved pinned release/engine/charset/
CHECK enforcement before execution. Do not treat MariaDB or other configured drivers
as compatible substitutes for this MySQL specification.

Reference consulted: [MySQL 8.0 CHECK constraints](https://dev.mysql.com/doc/refman/8.0/en/create-table-check-constraints.html)
describes enforcement since 8.0.16, deterministic-function restrictions and SQL-mode
effects. Every CHECK is mandatory: no NOT ENFORCED/IGNORE fallback. Migration should
fail, not silently create a weaker table. JSON_STORAGE_SIZE behavior must be included
in the separately authorized exact-version schema test before rollout.

## 3. Index, query and storage assessment

Nine B-trees: clustered PK, two unique indexes and six nonunique indexes. The actor
index adds actor_kind to the earlier proposal to avoid system/user key collisions.
The operation unique index is an event-deduplication constraint, not a command receipt.

| Investigation | Index / constraints |
|---|---|
| Time-ordered review | occurred_at,id keyset pagination, fixed time window; no unbounded SELECT *. |
| Account activity | origin+actor_kind+actor_key equality then time/id. |
| Affected resource | origin+resource_type+resource_key equality then time/id. |
| Action/result | action+outcome+time/id. Outcome-only queries use bounded time scan; no false claim this index optimizes outcome alone. |
| Request/operation/effect chain | request index, operation unique prefix, causation index. No JSON scan needed for ordinary correlation. |

Recommend page size at most 100, mandatory bounded date filter (proposed maximum
31 days per interactive query), approved IDs/actions only, no wildcard identity
search. Larger investigations/export need separate authorized chunking review;
no initial export endpoint. These query limits are proposed implementation settings,
not measured production requirements.

No actual user/event counts or private logs were queried. Planning scenarios, not
forecasts: 300 protected commands/day × 2.5 summary rows + 200 denied attempts +
50 read/effect observations ≈ **1,000 events/day**. Also model 10,000/day and
100,000/day for administrative batches or denial storms. One command may emit
multiple categories, and reader events count too.

| Events/day | Rows in 365-day planning year | At 8 KiB/row | At 64 KiB/row stress allowance |
|---:|---:|---:|---:|
| 1,000 | 365,000 | 2.8 GiB | 22.3 GiB |
| 10,000 | 3,650,000 | 27.8 GiB | 222.8 GiB |
| 100,000 | 36,500,000 | 278.5 GiB | 2,227.8 GiB |

These are **capacity allowances, not measured average rows or hard physical maxima**.
They include rough row/index/page allowance but exclude binlogs, replicas, backups,
off-host copies and temporary sort/maintenance space. Four JSON columns can allocate
off-page storage; 16 KiB JSON is not a 16 KiB physical-row ceiling. No assumed compression.
Use 365 days only for this arithmetic, not the 12-calendar-month retention boundary.
Require synthetic size/EXPLAIN tests after approval and alert on disk growth, insert
latency, audit failures and denial rate. No partitioning/hash chain/extra JSON indexes
until measurements justify their write cost. Retention must not become a disk-full
incident response shortcut that deletes evidence without authority.

## 4. Actor and target attribution

Keep origin-qualified immutable IDs, not live FK relationships. SET NULL rewrites
history; CASCADE destroys it; RESTRICT would block legitimate account deletion by
tying it to a permanent ledger. Validate references when the command is authorized;
interpret them as historical snapshots thereafter. Never use them as current access grants.

Capture current authenticated actor and event-time role codes on the server. Account
deletion events identify the deleting actor and target separately. Role/email/name
changes must not rewrite historical attribution. Display account IDs/event-time scope,
not a current display name presented as historical identity. No domain-history backfill
fabricated from logs. Corrections append a causally linked constrained annotation.

An actor key is pseudonymous personal data and may no longer identify a human once
the institution deletes the account mapping. If continued human reidentification is
required, approve a separate institutional mapping/retention process; this foundation
does not create one. Do not recycle IDs; restored/cloned active environments get a
new origin UUID, while restored historical events keep the original one. Actual origin
UUID provisioning and incident restore lineage are operator tasks, not hardcoded secrets.

## 5. Database privilege matrix and connection reality

### Verified source architecture, not deployed identity/grants

- `config/database.php:20,35–53`: default mysql; one named MySQL config, strict=true,
  engine=null, env/DB_URL-controlled credentials; **no separate audit/migration/read
  principal or read/write split configured**. Relevant models have no connection override.
  A root username fallback in source is not proof that deployed root is used.
- `compose.production.yml:36–44,81–89,110–118,130`: recipe uses MySQL and database
  session/cache/queue; mysql:8.0 image tag. `config/cache.php`, `session.php` and
  `queue.php` local defaults instead select file/file/sync. Do not repeat old comments
  claiming production Redis as evidence of effective runtime settings.
- DB session/cache/queue selectors can reference other connections. Even database-
  backed infrastructure is not automatically part of the domain transaction.
  queue.php's database and Redis after_commit values are false; default sync can
  execute effects immediately. Never rely on an unspecified queue default for audit.
- No .env/resolved credentials, live SHOW GRANTS, DB engine/flush settings or data
  inspected. DB connection architecture is source-known; effective privileges are not.

| Principal | Ledger permissions | Other permissions / separation |
|---|---|---|
| Web/application and approved mutation workers | SELECT, INSERT only on ledger; no UPDATE/DELETE/REPLACE, ALTER/DROP/TRIGGER/GRANT | Ordinary required domain/session/cache/job-table CRUD enumerated **by table**, no runtime schema/global ALL or UPDATE/DELETE/DDL covering ledger. Same connection for success mutation+event. |
| Approved audit-review tooling DB reader, if introduced | SELECT only | Separately authorized institutional identity, not automatically college IT and not a second success-writer connection. No new reader credential in web config by default. |
| Migration operator | Time-bound CREATE/ALTER/INDEX and required schema checks on approved objects | Separate deployment identity; not web/worker credentials. Ledger removal is not routine migration rollback. |
| Backup/restore operator | Reviewed backup/restore permissions | Controlled off-host custody; restoration writes are privileged maintenance, not ordinary application edits. Restore isolated first, preserve origin/lineage and approved holds/dispositions. |
| Retention/disposition operator | No routine grant now; later narrowly authorized deletion privilege/process only | Separate from runtime and readers; approval/holds/disposal manifest required. Not available through application role or UI. |
| DBA/emergency administrator | Elevated operational capability | Can technically bypass restrictions; monitored break-glass/separation of duties required. No perfect append-only claim. |

MySQL privileges are additive: a table-level restriction cannot undo a schema/global
grant covering the ledger. **DBA/deployment work is required** to replace excessive
runtime grants with a reviewed per-table allowlist, provision operator separation,
and verify effective roles/global grants. New table migrations must also get reviewed
runtime grants; do not leave a global wildcard as a convenience. No GRANT/REVOKE or
credential/Compose change is executed by this design or implicitly by Batch A approval.

Do not “solve” privileges by putting ledger inserts on another connection/database:
two PDO transactions are not one atomic domain transaction. If table-level separation
cannot be delivered, code development may proceed after authorization but database-
enforced append-only acceptance and production activation remain blocked. Triggers
can be considered additional defense but are not the chosen Batch A substitute for
proper grants; an unrestricted DDL principal could remove them anyway.

Migration grant preflight, database durability (including flush/binlog/backup policy),
least-privilege probes and approved recovery rehearsal are future operator gates.
Use redacted evidence; no private credentials/grant exports in committed documents.

## 6. Reader authorization policy

Approved readers are **UIM Super Admin and Adviser via the verified canonical mapping**:
`User::isSuperAdmin()` → role=admin AND admin_role=adviser. `UserPolicy::manageMembers`
also admits Legacy Admin and is unsuitable. No descriptive Adviser title, general
admin role, executive position or institutional support designation confers access.
The current repository has no separate Adviser code; do not invent a new role or
grant additional Super Admin capabilities. A future distinct Adviser needs an approved
trusted mapping, not a string-title check.

Batch A creates only SecurityAuditPolicy, not list/detail/export/API routes. It must
bind the new model explicitly using
`#[\Illuminate\Database\Eloquent\Attributes\UsePolicy(\App\Policies\SecurityAuditPolicy::class)]`.
Installed Laravel 13 Gate::getPolicyFor reads that attribute before convention;
convention guesses SecurityAuditEventPolicy and would not discover the proposed
shorter name. This is a corrected technical dependency, not permission to skip a
policy-discovery regression test. The policy must
define viewAny/view/export for the approved persisted identity and deny application
create/update/delete/force-delete/restore abilities. The trusted internal append
service does not expose user-facing create permissions. Future read endpoints must
authorize server-side before list query or event/data release, enforce event scope,
recheck role changes, paginate, use no-store and record a bounded audit-access event.
Export permission does not authorize bulk mutation, public storage links or PII dumps.
Neither reader may edit/delete ledger rows through application functionality, and
no blanket Super Admin Gate bypass may override that prohibition.

Super Admin Google-only actors may perform otherwise authorized audit **reads**;
reading is not a protected domain mutation or fresh-password proof. Actor-password
unavailability blocks protected mutations, not normal sign-in or approved N behavior.
Read-audit writes are a controlled internal observation with not_required/none proof,
never a fake passed-password result. An unavailable required read-audit denies that
application read; operational read-only DBA review is separately governed.

## 7. Append-only guarantees and limitations

- Model disallows update/delete/touch/increment/upsert/soft delete and uses no automatic
  timestamp mutation; writer accepts typed event data only. Bulk SQL bypasses model
  hooks, therefore DB privileges are mandatory for the stronger acceptance claim.
- Use INSERT, not INSERT IGNORE, REPLACE or ON DUPLICATE KEY UPDATE. A duplicate UUID/
  ordinal with identical known server event data can be recognized as the same
  attempted event only by an explicit caller contract; unexpected conflicts abort,
  not silently overwrite or skip the required audit.
- No in-app correction UPDATE; append annotation with approved code/cause. No routine
  purge/edit endpoint, even for approved readers. Future retention disposal is an
  exceptional operator process requiring separate authority, not a hidden model bypass.
- A compromised app writer can fabricate new inserts; a privileged DBA can alter
  history. This is not WORM, trusted timestamping or proof of human intent. Optional
  independent immutable custody/signing/anchors need separate institutional design.

## 8. Transaction and failure behavior

### Foundation writer contract

Proposed public internal methods: appendRequiredSuccess(connection,event) and
appendObservation(connection,event). Typed event context contains no Request or
credential; method names are design contracts, not implemented API signatures.

Required success must receive the **exact owning Illuminate connection object**,
with an active transaction and matching resource-model connection. No writer-owned
commit, new connection, default-connection fallback, after-commit callback, queue
or swallowed exception. The outer service owns its mutation/locks/commit. Writer
failure propagates to roll back the whole command; savepoint success is not a final
commit. Tests must cover outer transaction rollback and any nested use.

AppendObservation starts a short transaction only when no owning failed transaction
is active; after rollback it appends admission/failure/read/effect observations.
It must not label a mutation successful without the required same-transaction method.
Each later observation/worker gets a new operation UUID, links to a committed event
or related_operation_uuid, and retains request correlation; no ordinal collisions.

Batch A records server-assessed verification facts from trusted future integration
code, not proof evaluation. Its DTO must not become a public “verified=true” API.
Batch B implements credential verification; Batch C makes required audit unavoidable
at the actual owning mutation boundary. Batch A alone protects no existing route.

| Condition | Required result |
|---|---|
| Authorized protected DB change | Locked actual before/after + domain event(s) + required ledger rows commit together. Any required insert/payload error aborts all. |
| Wrong/missing/unusable password | No mutation/storage/session effect. Preserve field secrecy; append denied after any rollback. Google-only unavailable proof never falls back to ordinary Google sign-in. |
| Policy/scoped lookup denial | Preserve current 403/404 and policy-first order. No extra privileged target query, before/after, exposed correlation detail or success record. |
| Ledger insert denied/full/down, CHECK failure | Roll back protected DB mutation, controlled unavailable/error response; never continue with Log::info-only fallback. |
| Entire DB unavailable | No protected mutation. Durable event cannot be guaranteed in the same unavailable sole store; bounded sanitized operational alarm, no recursive logging. Preserve original denial semantics where applicable. |
| Domain failure after insert | Roll back success rows with mutation; append sanitized failure only after rollback known. Do not log SQL/exception values or raw parameters. |
| HTTP duplicate | Reauthorize and require proof for any protected re-execution; existing lock/uniqueness/no-op/conflict semantics apply. Event uniqueness is not global exactly-once command handling. |
| Deadlock/retry | Stable server operation/event identities allocated outside retry closure; no external effects in retried code; committed summaries reflect locked actual state. |
| Permission/credential changed concurrently | Lock/re-read actor and target; reauthorize/verify current credential before effect or reject stale intent. Never use a stale session/menu role snapshot as authority. |
| Commit acknowledgement/response lost | Result uncertain until checked by operation ID; no blind retry, fabricated rollback or postcommit rewriting. Append reconciled observation later. |
| No-op command | Do not emit a false changed-state success. Preserve existing domain no-op semantics and, when useful, append bounded observation reason no_change with no new step-up requirement for N actions. |

For Batch B, failed-proof rate accounting must survive business rollback. If using
database cache, its limiter operations cannot be accidentally part of the same
rolled-back business connection transaction. Require an approved shared atomic cache/
separate limiter transaction and consistent keys; file/array per-host defaults are
not sufficient distributed enforcement. Recheck actor under mutation locks; do not
hold resource locks while waiting on unbounded external verification services.

### Volume/failure policy recommended for approval

Record each admitted proof/policy denial that reaches the registered integration.
For repeated already-throttled requests, propose one minimal throttled observation
per actor/action/minute plus bounded operational counts for suppressed repeats;
unauthenticated abuse requires an approved ingress cap/aggregation policy. This is
not complete per-network-request forensic capture. No event is silently dropped
for a **successful mutation**. Sampling thresholds/secondary sink are Batch B/rollout
decisions; they do not need a purge facility or change the Batch A writer contract.

## 9. External effects and session consistency

Current source: MemberAccountController deletes/replaces photos before its update
transaction and revokes session/deletes photo before account delete transaction;
AccountSession::revoke writes User then evicts cache. EnsureActiveSession permits
NULL active_session_id. These observations do **not** establish effective live-session
revocation, safe media rollback or durable cleanup; do not claim they are fixed.

Batch C must separate DB desired-state success from external effects. Recommended
durable effect intent/outbox is a separately approved companion schema/worker, not
part of the ledger foundation. Commit intent + DB change + ledger first; only then
perform idempotent managed-file cleanup and append completed/failed/observed events.
No credential/token/session identifier in ledger or job payload; managed storage
reference stays private in controlled operational state, not audit JSON.

A crash after file deletion before completion recording remains a gap: retry can
establish “object absent” but not the original deletion timestamp. Do not promise
full erasure on pointer-change success. If institution requires impossible filesystem/
DB atomicity, keep those operations blocked rather than claiming rollback guarantees.
Stage replacement before deleting old bytes; abandoned uploads need an approved
bounded cleanup policy. A queued job with after_commit=false/sync is not an outbox.

Session/capability revocation cannot be a best-effort delayed cleanup when it is
required to block an authenticated actor. Before affected Batch C routes are enabled,
review a database-authoritative revoked-session/version check, cache invalidation and
recovery semantics with the single-session invariant. Existing NULL-ID behavior and
cache staleness must be covered in isolated tests; do not silently change current
session policy in Batch A/B. Required security revocation must fail closed during
cache uncertainty, not leave an old authorized session operational because an intent
will eventually retry. Exact session protocol remains a separately approved dependency.

Account deletion's explicit personal-folder activity removal is another institutional
retention blocker. This review neither removes nor expands that deletion. A new ledger
summary cannot replace history whose retention has not been decided. New ledger has
no user/resource FK and is never included in account cleanup.

## 10. Retention, privacy, holds and exports

**Twelve calendar months remains a provisional institutional review proposal.**
No automatic purge, held flag on ledger rows, hold schema or retention command in A–C.
Before live collection, approve a retention/notice/custody policy or a bounded pilot;
missing a purge job must not become accidental indefinite collection.

Institutional/privacy/legal review must settle lawful purpose, access/notice,
subject requests and pseudonymous ID reidentification needs; applicable legal/public-
records obligations; calendar-month boundaries per category; investigations/holds
and who may release them; external-effect causation-chain preservation; encrypted
backups/replicas/exports and restoration of previously disposed data. This document
does not supply a legal conclusion or an approved deletion schedule.

Hold/disposal controls belong outside immutable event payloads and need separate
approval. A controlled disposal manifest records authorization, policy/range/counts
without copying evidence contents; any exceptional erasure changes the threat model
and requires independent operator review. Do not purge old domain records as part
of ledger rollout or put maintenance credentials in the web process.

No export endpoint in Batch A. Later approved exports must enforce export policy
and event scope, use explicit minimal columns/bounded chunks, CSV formula safeguards
if CSV is chosen, no-store/private transport and a read/export observation before
release; no public file URL or unreviewed persistent artifact. Retention of exported
copies, approved recipient/custodian and deletion evidence must be defined separately.

## 11. Proposed implementation batches and authorization boundaries

| Batch | Included | Not included / required gate |
|---|---|---|
| **A — ledger foundation** | Migration source, immutable model, enums/DTO/registry, append service/request-scoped context, read policy, infrastructure test source and configuration. Transaction contract demonstrable using synthetic test resources. | **Await explicit Batch A authorization.** No active route wiring, actor_password flow, middleware error interception, public readers/exports, effects/outbox, purge or domain audit edits. Creating migration source after approval does not authorize executing it. |
| **B — actor verification** | Fresh current-actor proof, sensitive-delta comparison, shared failure limit, no-flash/no-trim secret handling, Google-only fail-closed; pure/source tests. | Separately scoped implementation approval; no dummy enrollment/recovery or Google reauth workaround. Support UIM Super Admin → college authorized IT, channel/procedure still pending. |
| **C — route integration** | Approved account/assignment/archive/grant/scope/authority/R1/identity/profile-media paths, required same-transaction ledger + existing domain events, native/modal errors and B3 round trips. | Separate scope approval, audit-retention/session/effect safeguards for dependent routes; provisioning/direct-grant creation step-up must be explicitly confirmed. CMS and identity remapping deferred; N workflows unchanged. |
| **D — security acceptance** | Exact guarded isolated backend selection, B3 persistence/Undo, B4 positive/negative/role matrix, responsive/a11y regression, Graphify backup/refresh, exact scoped Git review. | Fresh disposable target/grants/configuration/flock preflight and separate invocation/reset/browser-write approval. No direct test/reset shortcut; Git publication and deployment still separately authorized. |

Batch A code authorization can proceed independently of missing support contacts,
future export UI or the final purge policy **provided there is no live data collection
or route enablement**. Production foundation acceptance requires actual compatible
schema/grants/durability verification; those operational changes are not authorized
now. A doesn't silently authorize B/C/D or migration execution.

## 12. Exact files to create or modify after approval

### Batch A — complete scoped manifest

New files (proposed only):

1. `database/migrations/2026_11_05_230000_create_security_audit_events_table.php`
2. `app/Models/SecurityAuditEvent.php`
3. `app/Enums/SecurityAuditAction.php`
4. `app/Enums/SecurityAuditOutcome.php`
5. `app/Support/SecurityAuditEventData.php`
6. `app/Services/SecurityAudit.php`
7. `app/Services/SecurityAuditContext.php`
8. `app/Policies/SecurityAuditPolicy.php`
9. `config/security-audit.php`
10. `tests/Unit/SecurityAuditEventDataTest.php`
11. `tests/Feature/SecurityAuditTest.php`
12. `tests/Feature/SecurityAuditPolicyTest.php`
13. `tests/browser/security-audit-source.test.mjs`

No existing runtime file modification in A is required: the **new model** binds its
policy through the verified UsePolicy attribute. The append service can be container-
resolved, but SecurityAuditContext is an immutable value object with **explicitly
supplied IDs**, created once by the outer command boundary and passed to each event;
it must not generate new correlation IDs on repeated container resolution. No
static/singleton proof or request state. Batch C will supply request/worker context;
Batch A tests pass synthetic context directly. If any provider binding is later
needed, present its exact change before broadening the manifest. No middleware,
observer, global model listener, reader
controller, view, route, new dependency or top-level directory in Batch A.

Future unit tests must be database-free plain PHPUnit TestCase if run outside the
guarded backend selection. Infrastructure/policy feature tests are authored but not
executed without the exact isolated-runner authority. Do not create a fixture table
or alter real Users to demonstrate atomicity outside that guarded environment.

### B–D: exact prospective touchpoints, not Batch A scope

- B new: `app/Services/ActorStepUp.php`, `app/Services/SensitiveMutationDelta.php`,
  `config/actor-step-up.php`, `tests/Unit/ActorStepUpTest.php`,
  `tests/Unit/SensitiveMutationDeltaTest.php`, `tests/Feature/ActorStepUpTest.php`,
  `tests/browser/actor-step-up-source.test.mjs`. B modify: `bootstrap/app.php`
  for secure actor_password treatment; no new recovery/auth routes.
- C new owning services: `app/Services/MemberAccountMutations.php`,
  `AdministratorScopeMutations.php`, `ProfileMutations.php`,
  `CouncilRosterMutations.php`, `DocumentShareMutations.php` under that same directory.
  Controllers/services/Form Requests/native/modal consumers are **exactly listed
  in Stage 2 §4's route manifest**, plus provisioning/direct grant creation only
  after explicit confirmation. Preserve the matrix's actual archive semantics.
- C dependent proposed effect files: timestamp-approved
  `create_security_effect_intents_table` migration, `app/Models/SecurityEffectIntent.php`,
  `app/Services/SecurityEffects.php`, `app/Jobs/ProcessSecurityEffect.php`.
  Session review touchpoints: `app/Services/AccountSession.php`,
  `app/Http/Middleware/EnsureActiveSession.php`. None implicitly approved with A.
- D prospective tests: `tests/Feature/SecurityAuditCoverageTest.php`,
  `tests/Feature/SecurityEffectsTest.php` if effect protocol approved,
  `tests/browser/actor-step-up.mjs`; extend the relevant existing Feature tests
  named in the ledger design §13 without weakening them. Existing locked runner
  `scripts/qa/test-phpunit.sh` is a reference, not a proposed edit.
- Status documents after each batch: this review, B4 results, Phase 8 progress/report;
  relevant agent conventions when actual runtime invariants change. All other dirty
  source/test/landing assets remain outside the scoped batch.

DBA grant/credential/backup procedures require a separately reviewed operator plan;
no guessed private configuration paths or executable GRANT script in this manifest.
No config/database.php, Compose, retention scheduler or deployed connection changes
are authorized by the foundation source approval.

## 13. Security test matrix (design only — not run)

| Batch / ID | Required acceptance |
|---|---|
| A01 Schema | Exact DDL, enforced CHECKs, native JSON object/byte limits, strict-mode rejection, UUID/ordinal uniqueness, no FK/timestamps mutation. Target MySQL version verified independently. |
| A02 Payload | Every taxonomy has a typed allowlist; UTF-8/depth/array/20-tuple/16-KiB text and binary boundaries, multibyte keys, custom position minimization and no silent truncation; unknown/secret keys rejected. |
| A03 Transaction | Required success outside transaction or mismatched connection rejected; success + synthetic mutation roll back together on payload/insert failure; outer rollback removes rows despite nested savepoint success; no writer commit/queue. |
| A04 Immutability | Model writes/updates/touch/upsert/delete rejected; actual runtime principal bulk UPDATE/DELETE/REPLACE/DDL denied; schema-owner tests alone do not prove runtime restrictions. |
| A05 Identity/policy | Gate::getPolicyFor(SecurityAuditEvent) resolves SecurityAuditPolicy via UsePolicy. Canonical admin/adviser passes viewAny/view/export; Legacy Admin, executive, member titled Adviser, unknown, guest denied. Both approved reader personas denied app modifications/deletion. Test current persisted role, not a stale client label. |
| A06 Attribution | Deleted/renamed actor/target leaves ledger byte-identical; origin-qualified identity and causal references survive; no live FK mutation or historical display-name invention. |
| A07 Retries | Stable operation/event IDs across deadlocks, unexpected duplicate insert aborts, no mutation exactly-once claim; result_unknown reconciliation appends, never rewrites. |
| B01 Proof | Missing/wrong/correct current actor, reject target/new password, NULL/malformed hash/Google-only fail closed; dual-method works; self current_password and whitespace preserved. |
| B02 Limits/secrets | Atomic cross-route limiter survives business rollback; DB cache transaction isolation/shared backend verified; no-flash/no-trim/no-log/no-URL; denial-volume policy visible, not hidden dropped success. |
| C01 Coverage | Each approved route and alternate POST/expiry/revoke path; actual deltas under locks; no sensitive action hidden behind name-only edit, including expiry reset/position activation. |
| C02 Audit failure | Fail required ledger/domain event mid-command: no domain state/success redirect/storage/session effect; denied/failure recorded only after rollback; store outage has safe bounded alarm, not bypass. |
| C03 Domain history | Document bytes/versions/shares unchanged on archive; FolderActivity and guest/authority events preserved/correlated; no historical audit rewrite. Account-history deletion unresolved means account delete acceptance blocked. |
| C04 Effects/sessions | Crash before/after effect intent/cleanup, observed-absence event, no false full-erasure success; cache-stale/NULL-ID revocation tested; required revocation is not merely eventual. |
| C05 B3/concurrency | Remove-last/all, add/remove/add, Undo, validation/proof-error round trips, legacy membership, expiry, concurrent role/credential/scope/authority changes, last Adviser and uniqueness. |
| D01 Reader surfaces | Every future list/detail/export/API authorizes server-side and data scope; direct URLs/API/menu tampering denied, no edit/delete/bulk bypass; bounded no-store exports/read-audit failure behavior. No such endpoint exists just from A. |
| D02 Broader regression | 390/768/1024/1440, keyboard/focus/ESC/reduced motion, normal Google sign-in and N workflows intact; CMS/landing/remapping unchanged. |
| D03 Operations | Real schema/engine/flush/grants, source-only vs actual privilege probes, backup/isolation/recovery lineage and approved retention/holds; no unattended purge. |

Authoring tests is not permission to run database tests. Each guarded selection/reset
and browser write needs current exact approval/preflight; no tests, servers, migrations,
seeds, reset or grant probes were executed for this review.

## 14. Risks, unresolved institutional decisions and readiness

**Technically resolved recommendations ready for Batch A approval:** DDL/types/indexes,
two payload bounds, non-FK snapshots, read policy mapping, exact connection/transaction
writer, no initial endpoints/outbox/purge, model+DB append-only controls and A manifest.

**Still needs institutional/operator decisions before the relevant rollout:**

- Runtime principal separation/grants and pinned compatible MySQL/engine/durability;
  proof from reviewed source config is insufficient. No current DB-level append-only claim.
- Privacy/collection notice, lawful purpose/subject rights, 12-month retention/holds,
  backups/exports/disposal and independent custody; no automatic policy from this review.
- Account-deletion domain-history treatment, external-effect intent protocol and
  database-authoritative session revocation before affected Batch C integrations.
- Acceptable denial/outage telemetry loss/volume, shared limiter settings and any
  resilient secondary alarm sink; cannot guarantee writes to an unavailable store.
- Exact protected scope for provisioning/new direct grants at Batch C; approved
  existing-assignment activation and G1–G6 protection are not reopened.
- Google-only support channel and verified recovery procedure remain pending. Ownership
  is settled: UIM Super Admin, escalation to college authorized IT. Neither can bypass
  the proof requirement through title, dummy password or automatic enrollment.

High-priority residual risks: privileged DB/app compromise can forge/delete beyond
the documented trust boundary; source account/media/session paths still have consistency
gaps; ordinary logs are not durable evidence; unmeasured denial volume can exhaust
storage. Mitigate by staged enablement, real privilege/durability evidence, minimized
payloads and alarms—not weakening gates or silently deleting records.

**Batch A readiness:** conditionally **ready for explicit source implementation
authorization**, not execution/deployment or security acceptance. Missing support
contact/Batch C effects do not prevent isolated foundation code authoring. Actual
DB-level enforcement and live collection remain blocked on the respective approvals.
No Batch A code/migration file has been created in this review.

## 15. Final approval checklist and verification record

- [x] Preserve approved reader identity: canonical UIM Super Admin/Adviser only;
  no ledger edit/delete through app, no all-admin/title-based access.
- [x] Preserve N exclusions, CMS/roster-remapping deferrals, Google-only fail-closed
  and approved support ownership; no recovery workflow or landing changes.
- [x] **Explicitly authorize Batch A source only:** exact §2 schema/down behavior, §12 A
  manifest, append service/DTO/policy/config/test-source creation. No route integration.
- [ ] Separately approve exact migration execution/isolated test invocation and its
  disposable environment/reset/preflight. Source authorization does not include these.
- [ ] DBA/deployment approval of effective runtime grant matrix and operator separation;
  compatibility/engine/durability evidence before enablement.
- [ ] Institutional collection/retention/privacy/holds/custody decisions before live use;
  12 months is provisional, no purge authority.
- [ ] Approve B/C separately, including domain-history retention/session/effect
  decisions and explicit additional-handler coverage where needed.
- [ ] Approve D exact guarded/backend/browser scope, Graphify refresh and final Git
  diff/target separately; publication/deployment are not part of architecture approval.

Review verification: requested docs inspected, installed Laravel v13.37.0 and Socialite
v5.31.0 confirmed from composer.lock, Graphify queried and candidates source checked,
config/model/policy/transaction/session/queue source inspected, and MySQL reference
consulted for static compatibility. Installed Laravel Gate/UsePolicy and transaction-
level implementations were also inspected. No effective env/grants/schema or private data read.
No SQL executed, no migration/artisan bootstrap, runtime/security test, browser action,
build, dependency install, commit/push or deployment. Documentation/link/whitespace,
scoped diff/status and preservation checks are the only final checks; results recorded
in B4 implementation documentation. No graph regeneration for documentation-only changes.

**STOP HERE. Await explicit Batch A approval; do not start implementation.**
