# Batch A1 QA preparation — 23 November 2026

**BLOCKED for browser execution.** Source preparation is not authenticated acceptance.
No migration, reset, seeding, browser launch or application change was performed.

## Bounded read-only observation

One connection under `qa-instance-lock.py acquire shared 3316`, using the documented
private handoff internally, verified:

- MySQL `8.0.45`, UUID `ce0ac410-ddaf-11f1-b0a3-d6b545af897c`.
- `DATABASE() = test_uim_qa3316_browser`, `CURRENT_USER() = uim_qa_browser@%`.
- `SHOW GRANTS FOR CURRENT_USER`: global `USAGE`, `ALL PRIVILEGES` only on
  `test_uim_qa3316_browser.*`; no grant option or role grants reported.
- Active roles `NONE`, mandatory roles empty, `partial_revokes = 0`.
- Only `test_uim_qa3316_browser` is visible outside the four system schemas.

These grants confer no direct modification privileges on other application schemas.
They are not append-only ledger grants: the account has broad rights inside its own
schema. No deployment/security-audit privilege acceptance is implied.

A fixed metadata query found **none** of: `migrations`, `users`,
`user_committee_assignments`, `committee_requests`, `committee_request_activities`,
`committee_workflow_authorities`, `security_audit_events`. This proves missing
prerequisites, not that every possible table is absent. No user/password records
were queried. No subsequent database calls were made.

## Source preparation and retained coverage

- `tests/browser/committee-requests.mjs` now uses
  `tests/browser/lib/request-workspace.mjs`, not title clicks/Workflow modal tabs.
- The helper checks exact named card uniqueness, portal/request ID, same-origin
  destination and preserved query, then follows the real link to one continuous
  Member/Admin workspace. Saved list text/badge are captured before navigation;
  a detached card locator is never read on the detail page.
- Existing create/required-field, committee switch, Project Head submission,
  assigned Committee Member review, Facilitating Officer decision, confirmation
  and saved-state assertions remain. Confirmations match the owning POST endpoint
  and require its accepted 302 response. Added Member-to-Admin denial, creator
  control restrictions, responsive detail-page checks, and Admin saved-result parity.
- `--a1-workspace-only` excludes only the original unrelated account-management
  operation. Its assertions remain in the broader mode; no A5/provisioning policy
  acceptance is implied. Unknown command-line selections refuse.
- `tests/browser/request-workspace-navigation.test.mjs` exercises navigation with
  mocked locators only, including identity/query/duplicate/denial failures and
  source contracts for the retained assertions. It never imports the live test.
- `uat-roles.mjs` was already adapted to A1 in the previous task; it is broader
  than this selection and is not selected here.

Reviewed but **excluded**, not silently accepted or weakened:

- `all-committee-workflow.mjs`: broader ten-slot/demo workflow, still assumes modal
  opening and closing. It needs separate source preparation and approval.
- `committee-request-details.mjs`: legacy attachment-dialog/browser snapshot suite;
  it directly invokes database-backed `CommitteeRequestDetailsTest` fixture
  rendering. Rollback does not make it zero-network or authorize execution.
  Its modal/focus/preview checks must be retained when separately adapted.
- `committee-workflow.mjs`: synthetic modal styling/axe browser fixture, not an A1
  workspace acceptance test. Not executed or selected.

## Exact proposed acceptance selection (NOT authorized to run)

The verified persistent `browser` target is **not** the mutable fixture target.
The focused script refuses unless Unified QA uses `browser-write` and explicit
fixture authorization; boot creates its synthetic actors and the script writes
requests, review decisions, activities and notifications.

Proposed disposable target, requiring its **own** independent verification:

- Same documented instance/UUID/MySQL, `127.0.0.1:3316`.
- Schema `test_uim_qa3316_browser_write`, role `browser-write`, account
  `uim_qa_browser_write@%` (documented, **not live-verified in this task**).
- DB and BROWSER endpoint/schema/account/password settings must agree, from the
  owner-controlled handoff; `UIM_TEST_DISPOSABLE_DB` must equal that exact schema.
- `APP_ENV=testing`, `DB_CONNECTION=mysql`, `UIM_UNIFIED_QA=1`,
  `UIM_QA_ROLE=browser-write`, `UIM_QA_ALLOW_BROWSER_FIXTURES=1`,
  `UIM_QA_ALLOW_BROWSER_RESET=1` (existing wrapper admission flag; the harness does
  not reset), exact expected port/version/UUID/current account, empty URL/socket
  overrides and absent cached configuration. Require testing-only mail handling
  (`MAIL_MAILER=array`), with no real external delivery. No changes applied now.

Only after separate preparation and execution approvals, from the repository root:

```sh
scripts/qa/test-browser.sh tests/browser/committee-requests.mjs --a1-workspace-only
```

No bare Node, default npm suite, additional browser file, automatic installer,
preflight bypass, target substitution or automatic retry. Verify PHP/Node/installed
Playwright/Chromium prerequisites before any approved execution. The wrapper acquires
and verifies the shared instance lock and performs its standard identity preflight;
boot requires an already-migrated schema. A refusal ends the attempt.

### Expected synthetic actors and data

The existing harness creates these five actors; passwords remain test-only source
fixtures and are not reproduced here:

| Actor | Synthetic email | Required role/assignment |
|---|---|---|
| Submitter | `browser.cfim@g.batstate-u.edu.ph` | Member; CFIM Auditor + CHEAR Member |
| Final approver | `browser.cads@g.batstate-u.edu.ph` | Member; CADS Facilitating Officer |
| Project Head | `browser.cads.projecthead@g.batstate-u.edu.ph` | Member; CADS Project Head |
| Reviewer | `browser.cads.reviewer@g.batstate-u.edu.ph` | Member; CADS Member |
| Admin | `browser.admin@g.batstate-u.edu.ph` | Existing synthetic legacy-admin fixture (`admin_role=null`) |

Two CADS workflow-authority rows are created for the Project Head and approver.
Eight drafts are created at widths 320/375/430/768/1024/1280/1440/1920 with subjects
`Browser request <width>`; the 1280 request proceeds through review and approval.
No UAT document download/private binary fixture is required for this selection.
No `UatTestSeeder` execution is needed by the focused script itself. Fresh fixture
uniqueness is required: existing emails/subjects must not be overwritten or deleted
to make an attempt pass. Use a separately approved preparation decision if collisions
exist. Legacy-admin coverage is not Adviser/executive-role acceptance.

## Next approval boundaries

1. Approve one read-only verification of the exact proposed browser-write target:
   identity, effective grants/roles, visible schemas, migration/table readiness,
   and synthetic fixture collision checks (no password selection).
2. The earlier recommendation to use default migration-only preparation is
   superseded by the bounded `--a1-noop-migration` mode described below. The default
   path deliberately takes a shared lock and is not compatible with the requested
   exclusive window. Do not wrap that default path in an exclusive lock or bypass
   its shared verification. Fresh execution approval is required for the new mode.
3. After independently accepted preparation, approve the single browser command
   above, including its five actor/authority fixtures and request workflow writes,
   exact source selection, evidence handling and stop-on-failure boundary.

**Reset necessity: not established.** The verified browser schema needs migrations
before use but must not be reset for this write test. The proposed browser-write
schema has not been inspected. Do not infer reset permission from the wrapper flag
or use a failed/colliding run as permission to reset. No existing retained resource
may be replaced or disposed of without separate approval.

## Offline verification

Focused navigation/contract/safeguard run: **48 tests PASS**, no failures/skips.
Expanded related offline regression selection: **77 tests PASS**, no failures/skips
(the earlier 64 plus 13 new mocked navigation/source cases).
Changed JavaScript syntax and `git diff --check`: PASS. Navigation tests are mocked,
source checks do not prove rendered UI or server workflow behavior. No browser
acceptance or real test-fixture writes occurred.

## Exclusive single-migration preparation — source-only correction

The F2-03 integration intentionally assigns ordinary runners shared instance
locks, excluding exclusive security windows while allowing ordinary runs to
coexist. The helper correctly refuses both nested acquisition and shared/exclusive
conversion. Neither `qa-instance-lock.py` nor the historical integration patch is
changed. Globally changing the default runner's mode would unnecessarily change
existing preparation contracts; an external exclusive wrapper would refuse.

`scripts/qa/prepare-browser-write.sh --a1-noop-migration` is now a separate,
exclusive branch inside the existing runner. It retains common admission guards,
requires `UIM_QA_ALLOW_A1_NOOP_MIGRATION=1`, pins the exact 3316 schema/account/
version/UUID, refuses reset/seeding/nonstandard preflight flags, and rejects all
other arguments. An A1 approval flag without the explicit mode also refuses rather
than falling through to general preparation. No permission is conferred by a flag.

The branch acquires once or verifies its inherited **exclusive** descriptor,
performs standard preflight, then execs `scripts/qa/a1-noop-migration.php` and
cannot fall through to the default migrate/reset/seed branch. The child verifies
that same descriptor through the unmodified lock helper before any connection
and again immediately before dispatch.

The child reuses the repository's bare-container Laravel Migrator pattern. It
does not boot the application, load environment files/providers, install a migration
repository, invoke Artisan's database-creation/schema-dump path, seed, or accept an
arbitrary path. It requires an existing migration history and all nine prerequisite
tables; the full repository/history difference must be exactly
`2026_11_05_220000_create_security_audit_events_mariadb`. Source bytes are pinned to
`4bd8d1daca60a15a431d74055481a3ea2bd2275a380385c554ddc8e30487cf0f`;
on the fixed MySQL driver this reviewed migration returns without DDL. Changed
bytes, extra pending migrations, replay of an already-recorded migration, or
unknown historical migration names refuse.

Live identity, observed grants/roles and visible schema inventory are checked
before and after the fixed dispatch. Before/after observations require exactly
one new migration row with preserved prior history and next batch, identical
table definitions (excluding only `migrations` AUTO_INCREMENT), and unchanged
non-migration table row counts. These are **not** full row-value comparisons or
independent custody evidence. Account rights remain broad inside the schema,
not append-only ledger privileges. Pinning observed grants/visibility is not
general grant hardening: with `partial_revokes=0`, underscores in database grant
patterns need separate literal-scope review; no privilege changes are made here.
The child itself fixes every connection and migration selection to the named QA
schema, independently of the privilege pattern.

Lost connections refuse replay. Any dispatch/post-check failure preserves the
database for independent inspection; never retry, reset, roll back, or repair
history automatically. Only cooperating processes using the same instance-lock
namespace are excluded by the flock; it is not a database-wide lock on arbitrary
clients. Full runtime behavior remains unverified.

### Proposed later invocation (NOT executed or approved by this source work)

After fresh owner approval, trusted private environment injection must supply all
the exact target settings and matching DB/BROWSER credentials from the readiness
record. DB_URL and DB_SOCKET must be explicitly empty; DATABASE_URL must be absent
or empty. Cached configuration and the nonstandard audit-preflight branch refuse.

```sh
UIM_QA_ALLOW_A1_NOOP_MIGRATION=1 \
UIM_QA_ALLOW_BROWSER_WRITE_MIGRATION=1 \
UIM_QA_ALLOW_BROWSER_FIXTURES=1 \
UIM_QA_ALLOW_BROWSER_WRITE_RESET=0 \
UIM_QA_ALLOW_BROWSER_WRITE_SEED=0 \
scripts/qa/prepare-browser-write.sh --a1-noop-migration
```

The existing fixture-admission flag remains required by the runner/preflight;
this mode never creates fixtures. Do not invoke the child directly, substitute
targets, acquire a nested lock, or supply migration/Artisan arguments. The pending
MariaDB-only no-op may only be recorded through the approved fixed selection.
The MySQL ledger migration and every production migration remain unchanged.

### Offline evidence and remaining gate

**83 focused QA tests PASS**, 0 failures/skips: 30 new bounded-mode cases plus
existing browser-write, harness-safety and instance-lock regressions. Positives
exercise inherited descriptors from shell through the PHP child; negatives cover
shared/competing/forged locks, wrong targets/accounts/UUIDs, missing approval,
arbitrary paths, source drift, pending-list/history mismatches, altered post-state,
reset/seeding flags, preflight failures, child failures and no fallback/retry.
New shell integration tests use the real lock algorithm in a sandbox-only storage
namespace and fake PHP/preflight dispatches; pure PHP guards do not load Laravel
or connect to a database. Shell syntax passed; the Python lock helper is unchanged.
No formatter, live SQL, migration, Docker operation or browser was run.

Required next gate: independent source review and a **new single-use execution
approval** for precisely this mode and its expected migration-history insertion,
including the stated observation limits. Prior blocked execution approval is not
reused. Authenticated A1 acceptance still needs a separate later approval.
