# Phase 8 — current OpenCode session handoff

Updated 2026-11-06. Resume here before implementing or running QA. This document
supersedes earlier Phase 8 runtime-pending statements only for the named scope.

## Phase 8.9 — approved Batch C source integrated; runtime pending

### Latest — bounded review, Batch D preparation and Phase 8.10 checklist

6 November 2026. [B4 results](phase8-b4-implementation-results.md) now contain a fresh
22-route/source-security review and an explicit rendered-portal acceptance checklist.
One confirmed R-D1 issue fixed: connection inspection failure after commit now returns
pending effects, without cleanup/retry/candidate rollback, instead of a generic save
error. No policy expansion, B/B3/C reimplementation or QA infrastructure work.

`tests/Feature/BatchDProtectedActionsTest.php` contains **27 prepared methods / 51
proposed cases**, including a guest matrix of 22 method+URL pairs, fresh actor/target
password rejection, assignment deltas, CSRF, audit rollback, media failures/causation,
roster, self credentials, stale-cache session rejection, Council Shared grant
create/change/no-op/revoke, member+admin document archive and existing share
expiry/revoke, direct-share binding, request-grant parent/extend/revoke and missing-binary
refusal, guest-grant parent/eligible-authority/competing-actor behavior, administrator
scope with last-Adviser/uniqueness, workflow authority eligibility/deltas,
cross-committee isolation, nested-transaction refusal, audit-sink outage rollback and
shared actor-failure history. **NOT EXECUTED**: unconditional preboot gate remains
unarmed, no environment flag bypass; existing Batch A runner does not allow this class.
Only text guards/Pint/PHP lint used the Feature file. True parallel races, lost-commit/
provider-outage processes, live target/grants/lock/baseline acceptance and rendered-
portal acceptance still require the isolated environment and separate authorization; see
[`docs/phase8-b4-batch-d-operator-handoff.md`](phase8-b4-batch-d-operator-handoff.md),
which is a handoff, not an approval.

QA bootstrap: the narrow `scripts/qa/fresh-qa-launch.sh`/`fresh-qa-launcher.py` entry has
`source-check` only. `apply-baseline` refuses before source reads, locks, private inputs
or PDO because no external approval verifier/issuer exists. Intent/observation/lock
helpers are offline-tested; no live target, credential, migration or lock run occurred.

Fresh source-only checks: **164 pure PHPUnit / 864 assertions, 178 Node checks, 10
offline launcher tests PASS**; scoped PHP/Bash/Python syntax, Pint, frontend build and
diff whitespace. No new live/browser acceptance claim.
Safe now: exact pure tests, static checks, zero-network synthetic Chromium and external-
output/no-dotenv build as needed. All Feature/HTTP/rendered authenticated portal/storage/
concurrency tests require separate isolated-QA authorization. GETs are not presumed
write-free. Checklist includes role/route/viewport/error/focus/secret/media/session
states and explicit owner sign-off; **Phase 8.10 Pending**. A5 account provisioning
and new direct-admin share creation remain unresolved policy extensions, untouched.

[Current B4 results](phase8-b4-implementation-results.md) record exact 42 task files.
A1/P1/P2/R1/G5/I2/M1 are integrated; prior 13 routes preserved, 22 total. Owning command
services use persisted deltas, locked actor/session/policy, fresh proof and exact-
transaction ledger success. Mixed photos stage before pointer save and clean old bytes
only after commit; failures warn committed/pending, never claim rollback or advise replay.
Session revocation uses non-null DB markers and authoritative checks. Early policy/
validation denials are allowlisted/null-target, including rendered redirects; clones
share a duplicate receipt. No full pre-observer auth/CSRF/binding coverage claim.
A5/new direct-share/CMS/remapping/recovery decisions are not broadened.

**143 pure PHPUnit / 802 assertions, 136 Node, 21 offline Chromium PASS**; 26 PHP/Pint,
7 non-rendering Blade syntax and external-output/no-project-dotenv build PASS. Next:
independent security/source review, gated Feature fixture adaptation/extension, then
separately authorized DB/HTTP/CSRF/concurrency/media-failure/real-portal acceptance.
Phase 8.10 prepared for review, **Pending**, not release-ready. No QA infrastructure,
DB/container/credential/migration/runner/preflight/Git/deployment operations.

## Previous — Batch B source complete; C partial; B3 source integration verified

[Current B4 results](phase8-b4-implementation-results.md) contain exact files, 13
named-route coverage, evidence and unfinished source integrations. ActorStepUp checks
body-only current-actor proof per submission, with shared 5/actor + 30/IP failed-proof
limits, no reusable success/recovery and early native sensitive-value capture.
No-trim/no-flash, consumption and finally cleanup remain mandatory. Failure counters
must survive business rollback: database/array stores refuse. Owning DB commands
lock/recheck actor/session/target/policy and require the exact-transaction ledger.

Covered: folder delete/archive; document archive; committee/direct/request share
revoke/expiry; Council Shared grant revoke; guest revoke; member assignment/email/
credential deltas. B3 remove-all/legacy/expiry comparison, transactional sync/audit and
retry pending/Undo are source verified. Mixed member-media saves fail closed before
effects pending proper cleanup handling. Still unfinished: account deletion, admin
scope/authorities, roster deactivation, G5 and self identity/password/media, plus
comprehensive early-denial audit coverage. These need implementation, not routine new
policy approvals. A5/new direct-share extensions remain separate matrix decisions.

**117 pure PHPUnit / 680 assertions; 128 Node; 21 offline Chromium checks PASS**;
21 scoped PHP syntax/Pint, 10 non-rendering Blade syntax checks and external-output,
no-project-dotenv frontend build PASS. Real portal layout/accessibility, HTTP/CSRF,
concurrency/rollback/grants and persistence remain pending. Phase 8.10 **Pending**.
No QA infrastructure restart, DB/container/credentials/runner/preflight or Git/deploy.

## Previous — Phase 8.9 synthetic-provider/direct-Migrator source; launcher still blocked

6 November 2026. [Readiness evidence](phase8-b4-fresh-qa-readiness-evidence.md) records
approved source-only B1/B2 remediation. Migrations and production contact literal/
upsert are unchanged. Synthetic scope is bare-container-only; isolated processes
cannot fall back to real contacts. A definitions-only direct-Migrator component pins
52 source paths/hashes and refuses dumps/loaders/selection drift before writes.
No execution token issuer/CLI bootstrap exists; independent review and trusted minimal
launcher/target/grant/empty-schema/shared-lock/approval integration remain blocked.

**90 pure PHPUnit / 533 assertions; 101 Node checks PASS.** Historical source-v3 digest
is superseded by these source/test changes; renewed measurement and external runtime/
source attestation required. Image/network/tooling and staged approvals still pending;
fresh provisioning is NOT ready for execution authorization. No live operations,
credentials, application/migration boot, runner/preflight, commit/push/deploy occurred.

## Previous — Phase 8.9 port review PASS; provisioning blocked by baseline findings

[Readiness evidence](phase8-b4-fresh-qa-readiness-evidence.md) records independent
source PASS for the exact 3315 addition, no other source changes, source-v3 digest
generated/cross-checked and external operator/reviewer attestation **PENDING**.
Fresh unchanged checks: **101 Node; 63 pure PHPUnit / 316 assertions pass**.

All 52 non-ledger migrations reviewed: **FINDINGS**, because ContactDirectory::sync()
unconditionally populates real directory/contact data during fresh migration. A
synthetic-only disposition requires separate narrow source/tool approval; never skip,
fake a marker or edit an applied migration. Future driver must suppress schema-dump
auto-loading, use isolated cache/demo-off config and acquire the shared QA lock.
Exact conditional Docker/create/start/local-admin commands are documented but complete
provisioning manifest **BLOCKED** at baseline/tool/identity gates. No live database,
container, secret, migration, runner/preflight or historical/3314 action performed.

## Previous — Phase 8.9 port 3315 source amendment complete; review before provisioning

Owner-authorized exact-port addition is implemented in
`scripts/qa/security-audit-console.php` and `tests/TestCase.php`, one line each. All
prior ports retained, finite lists only; no launcher/bootstrap/preflight/default-target,
handoff/source-v3/grant/identity/disposable/lock/selection guard changed. Six added
synthetic regressions first reproduced the two old rejections; **101 Node checks and
63 pure PHPUnit cases / 316 assertions pass**. Syntax/scoped formatting checks passed.

See [fresh QA plan](phase8-b4-fresh-qa-environment-plan.md) and
[results](phase8-b4-implementation-results.md) for the exact eight-file change record
and verification limits. **READY for independent source review**, not a source-review
PASS or provisioning approval. New source-v3 digest/approval needed; no reuse of an
older digest. Bootstrap/tool/network/image/52-migration baseline review gates remain.
Fresh QA is still selected; historical/3314 environments untouched. **Provisioning,
services, credentials and database execution STILL NOT AUTHORIZED.** No runner/preflight
or DB-backed tests ran. Stop after amendment and source-only verification.

## Previous — Phase 8.9 fresh isolated QA is the selected path; preparation only

Owner selected [fresh QA provisioning preparation](phase8-b4-fresh-qa-environment-plan.md),
superseding (not deleting) historical recovery/3313 approval packets. Historical
containers/volumes/credentials and 3314 remain untouched; no resource/DB operation
or live secret generation is authorized. Dedicated new names/schema/accounts,
loopback 3315, exact resource limits, pinned image bytes, protected exact-shape handoff
and separate schema/baseline/read-only/Batch A approval stages are documented.

New blocker: port 3315 has no current listener but helper/TestCase reject it. Separate
exact finite-allowlist amendment, focused regressions and independent re-review are
required; no code changed. Existing source-v3 PASS does not approve future changes.
Baseline is all 52 non-ledger migrations, with full effects/tool review still required.
Design **FINDINGS**, runner **CHANGES REQUIRED**, provisioning **BLOCKED**; handoff
design **READY**. Database execution **NOT AUTHORIZED**. No tests/services/DB touched.

## Previous — Phase 8.9 recovery refreshed: existing 3313 environment found, not ready

[Recovery/reconciliation report](phase8-b4-existing-qa-environment-recovery.md) now
reflects completed independent source-v3 **PASS**. Fresh selected metadata confirms
historical target/volume and matching container ID remain; service stopped/no 3313
listener, required resource limits absent. Protected handoff exists with matching
owner/700/600/single-link metadata, but contents/provenance/operator selection remain
unverified. No private path/secret disclosed. All 18 operator/evidence fields and
disposable marker remain absent; lock paths absent, not acquired/created.

Old/new compatibility **CHANGES REQUIRED**: resource mismatch and potential handoff/
grant incompatibility need disposition without weakening safeguards. No replacement
or 3314 substitution approved. Source PASS permits proposing an exact separately
approved read-only collector; it does not authorize service start or DB access.
Next: private operator target/handoff selection and separate mismatch/start/collector
approvals. Guarded MySQL execution **STILL NOT AUTHORIZED**. Only three documentation
files refreshed; no runner/preflight/tests, DB operation or service change occurred.

## Previous — Phase 8.9 final independent source-v3 review PASS; environment not accepted

[Final independent review](phase8-b4-qa-runner-independent-review.md): startup, grant
parsing, source-v3 fingerprint and runner source safety **PASS** within documented
trusted OS/runtime/immutable-source assumptions. F1 extensionless executable omission
closed in source; actual entry required/hashed and full revalidation precedes migration
and PHPUnit include. Independent inventory/formula matched 10,898 files/28 required
paths. **95 Node; 59 pure PHPUnit / 310 assertions pass**, source/tests unchanged.

Recommendation **READY FOR ENVIRONMENT VERIFICATION** is a source-review outcome,
not environment acceptance or authority to execute any command against MySQL. Next:
separately approve an exact read-only evidence collector and private operator handoff/
target selection. Existing service start/resource mismatch disposition and possible
handoff-field remediation require separate authority. Prior recovery findings remain;
they were not freshly checked. Protected handoff **BLOCKED**; guarded execution
**NOT AUTHORIZED**. No runner/wrapper/preflight/DB/app boot, Docker/secret operation
or implementation/test edit. Only three review/status docs updated; no Batch B/C.

## Previous — Phase 8.9 existing QA environment found, stopped; recovery separately gated

[Existing-environment recovery report](phase8-b4-existing-qa-environment-recovery.md)
records the matching historical unified container ID, existing data volume and
configured loopback 3313 binding. Container stopped/no listener; existing protected
handoff found via relevant mount-derived metadata only (owner/700/600/single-link),
not content-validated or operator-selected. No private paths or secrets disclosed.
UIM_QA_SECRET_DIR and all 17 other operator/evidence fields are absent here.

Compatibility **CHANGES REQUIRED**: historical container lacks the new exact resource
limits; provisioning's resume-template UAT keys may be incompatible with Batch A's
strict parser. Actual grants/baseline/live identity unknown. Do not substitute the
separate stopped 3314 environment. Source-v3 correction present; independent review
**PENDING**, not acceptance. Next: operator selection, source re-review and explicit
approval for any mismatch remediation/existing-service start and read-only collector.
No runner/preflight/DB/container changes occurred; only three docs changed. Guarded
MySQL execution **STILL NOT AUTHORIZED**; no replacement environment approved.

## Previous — Phase 8.9 F1 executable-integrity remediation ready for independent review

The [F1 correction record](phase8-b4-implementation-results.md) supersedes the open
implementation status below, not the need for independent review. The actual
`vendor/phpunit/phpunit/phpunit` entry is now required/hashed. Source-v3 covers every
regular file in approved roots regardless of extension; drift, removals, new paths,
symlinks and unsupported files fail closed. An integrity-only startup/source gate
precedes handoff access; full snapshot checks precede migration and PHPUnit include.
The shared lock still precedes live target/baseline checks. Old source approvals
are invalid; do not calculate approval from a run or use the runner to gather evidence.

Verification: **95 Node checks; 59 pure PHPUnit / 310 assertions pass**, plus PHP/shell/
Python syntax and scoped formatting. Existing CHECK/grant/startup cases preserved.
Only QA source/tests and the five contract/review documents changed; real vendor
executables, migration down(), Feature files and reset/default preflight paths stay
unchanged. No runner/wrapper/preflight/app boot, protected handoff/credential access,
DB/migration/privilege operation or publication. The integrity-only dispatch was not
launched. Source is **READY FOR INDEPENDENT REVIEW**; protected handoff/environment
evidence remains **BLOCKED**, guarded MySQL execution **STILL BLOCKED**. External
runtime trust, immutable source and separately approved read-only evidence collection
remain mandatory. No Batch B/C or implicit execution authority.

## Previous — Phase 8.9 final remediation source review: further fixes required

The [final independent review](phase8-b4-qa-runner-independent-review.md) supersedes
the earlier readiness statements below. Startup isolation **PASS** within trusted
OS/runtime assumptions; grant parsing **PASS** for the strict literal-schema subset;
fingerprint coverage and runner source safety **FINDINGS**. The required extensionless
`vendor/phpunit/phpunit/phpunit` entry is omitted from the manifest despite being
included by vendor/bin/phpunit. Pure probes confirmed omission, included-path refusal
and unchanged fingerprints after synthetic entry modification/removal. This can fail
the legitimate test chain after committed DDL; do not launch it to diagnose the issue.

Fresh unchanged tests: **78 Node; 59 pure PHPUnit / 310 assertions pass**. The test
fixtures miss this extensionless dependency; passing tests do not close the finding.
No implementation/tests changed. Fourteen source/test/guide hashes remained unchanged;
only the three requested review/status documents changed. No runner/preflight/app boot,
handoff/credential access or DB operation. Protected QA handoff **BLOCKED**, guarded
MySQL execution **NOT AUTHORIZED**. Next approval: narrow source/test correction of
the dependency closure plus independent re-review. Protected environment verification
and any later exact-target runner invocation remain separately gated. No Batch B/C.

## Previous — Phase 8.9 R1/R2/R3 source remediation ready for independent review

See [the remediation record](phase8-b4-implementation-results.md) for the exact
eleven-file scope and preserved boundaries. Startup now uses privileged Bash,
absolute isolated Python and fixed no-ini PHP before Composer/app/test entry;
grant parsing preserves escapes and requires actual partial_revokes semantics;
source-v2 hashing covers boot/config/application/test/vendor source and validates
included dependencies. The two new QA files are `scripts/qa/security-audit-php.sh`
and `scripts/qa/security-audit-bootstrap.php`. Old source fingerprints are obsolete.

Checks: **78 Node; 59 pure PHPUnit / 310 assertions pass**. No QA runner, launcher,
preflight, Laravel/DB boot, handoff/credential access, migration or privileges operation.
The original [independent review](phase8-b4-qa-runner-independent-review.md) remains
historical until a fresh review assesses these fixes. **Ready for source review,
not guarded execution approval.** Handoff/independent target/baseline/grants/MySQL
rendering/live locks/transaction evidence remain unverified. Supported future entry
is `/bin/bash -p scripts/qa/test-security-audit.sh <approved-mode>` from an independently
trusted clean OS launcher; no ordinary bash/direct helper fallback.

## Previous — Phase 8.9 independent review complete; execution still BLOCKED

[Independent runner review](phase8-b4-qa-runner-independent-review.md): comparator
**PASS** for its strict fixed-expression contract; runner **FINDINGS**. Review
dispositions are needed for bootstrap environment isolation, schema-grant wildcard
interpretation and incomplete boot-source fingerprint coverage. No active host/DB
compromise demonstrated. Existing 48 checks pass; 13 additional synthetic comparator
inputs rejected. Implementation/tests remain unchanged.

Next gate: review/dispose findings and supply independent protected handoff/identity/
baseline/grant/rendering/lock evidence. Do not request guarded execution approval yet.
No runner, preflight, application/DB boot, credential access, B/C or publication.

## Previous — Phase 8.9 CHECK comparator correction ready for independent source review

`scripts/qa/security-audit-console.php` now strictly compares the exact 15 approved
CHECK name/token sequences, preserving literals, numeric values, operators and every
parenthesis. Only inter-token whitespace, known keyword/function case and optional
backticks around approved lowercase identifiers are normalized. Unsupported/unverified
SQL renderings fail closed; actual MySQL metadata compatibility is NOT VERIFIED.

`tests/browser/security-audit-qa-source.test.mjs` adds 33 regressions; combined new and
existing source/helper checks pass 48 cases. The original collision guard failed before
the correction. Details/files/commands/limits: [B4 results](phase8-b4-implementation-results.md).
No runner/app/DB operation or credential read. Handoff, independent target/baseline/
grant evidence, actual lock behavior and execution approval remain blocked; previous
source digest approval cannot be reused. **Another independent source review is the
next gate, not execution approval.**

## Previous — Phase 8.9 independent Batch A pre-execution review BLOCKED

Read [the pre-execution review](phase8-b4-preexecution-review.md) before any next step.
Protected selector/25 selected target and approval fields are absent in the current
process; no handoff search/read, runner, preflight, Docker/app/DB operation occurred.
Baseline/grants/isolation remain unverified. A pure source probe additionally shows
lossy CHECK normalization can treat distinct constraints as equal. No implementation
change authorized/made; resolve through separate source-only approval/review.
This supersedes earlier conditional runner readiness for execution approval. Do not
request migration/test execution until handoff/evidence and runner blocker resolve.

## Previous — B4 Batch A non-reset QA source implemented; execution gated

The user authorized the exact six-file runner/helper/TestCase/two-Feature/source-guard
manifest and database-independent validation. Source now exists; no runner launch,
preflight connection, Docker inspection or database operation occurred. See
[the implementation report](phase8-b4-implementation-results.md) for exact changed
files, preserved guards, checks, additional independent approval/digest fields and
future commands. The original proposal below is historical where it says no patch.

**Conditional source readiness for separately approved first guarded execution;
not Batch A database/security acceptance.** Fresh protected handoff, independently
reviewed existing synthetic baseline/source/migration identities, short-lived exact
invocation approval and no-competing-writer attestation remain required. Migration
down remains unconditionally refusing. B/C and all protected/read routes remain gated.

## Historical — B4 Batch A non-reset QA design approval package

[Proposed guarded execution path](phase8-b4-non-reset-qa-proposal.md) documents a
separate explicit runner, protected handoff/independent identity checks, the same
safe shared lock, unchanged preflight and fixed migration/two-test selection.
**No executable patch applied or execution authorized.** Existing AGENTS/QA rules
still control; database/security acceptance remains BLOCKED.

Two setup dependencies must be addressed before using it: Tests\\TestCase provisions
folder roots per test even without the reset runner, and Laravel migrate --path can
prepare a migration repository/schema baseline. Require an existing reviewed QA
baseline and narrowly approved isolated-boot/no-folder-fixture test branch preserving
all safety checks; never auto-bootstrap an empty target or introduce generic bypasses.
Down still refuses schema disposal. Test DML rollback independently from down refusal.

Next gate: review/authorize the proposal's exact guard/test-source manifest, then
separately supply protected handoff and approve one exact locked apply-and-test or
verify-existing invocation on the approved disposable target. No environment checks,
DB operations, tests, credentials, guards, B/C or publication changes in this design pass.

## B4 Batch A isolated MySQL attempt — BLOCKED, no database operation

The latest user authorized Batch A migration/tests only on verified disposable QA,
**not migrate:fresh/reset/wipe/unrelated migration/seed or guard bypasses**. Preconnection
checks found no UIM_QA_SECRET_DIR/private-handoff selector, QA identity/role settings,
DB target/account handoff or UIM_TEST_DISPOSABLE_DB marker in this process. Handoff
modes/ownership, live isolation/version/grants/config and lock are unverified. No
private-file search/read, ordinary-connection fallback, preflight PDO connection,
Artisan, MySQL query or guarded test was attempted. Historical QA identity is not
fresh evidence that the current environment is safe.

The mandatory `scripts/qa/test-phpunit.sh:49–50` always performs migrate:fresh and
FolderProvisioner setup, including unrelated migrations. There is no approved no-reset
mode; passing only Batch A test files does not restrict that setup. Do not use the
older existing-schema advice or direct PHPUnit as a bypass, and do not modify guards.
The approved migration down always refuses disposal; test refusal, not automatic
schema removal, unless a separate architecture/disposal change is approved.

Current outcomes: **QA BLOCKED; migration/persistence/real transactions/persisted reader
tests NOT RUN; DB append-only NOT VERIFIED; Batch A security acceptance BLOCKED**.
Fresh source-only checks still pass: 59 pure tests/310 assertions, five source guards,
12 syntax checks, scoped Pint and QA shell syntax. No runtime/test source changes.
See [the detailed blocker/evidence record](phase8-b4-implementation-results.md).

Next: supply approved protected handoff and resolve runner authorization (reviewed
non-reset gated path, or separately approved exact reset/setup invocation). Obtain
fresh independent isolation/grants/configuration/flock preflight before any DB work.
Batch B source may only be considered through separate authorization; **B/C not begun**.

## B4 Batch A — source implemented; stop before database verification

User explicitly authorized the final review's **exact 13-file foundation source**
manifest. Migration source, read-only model, closed enums/DTO, immutable context,
transaction-aware writer, canonical Super Admin/Adviser read policy/config and tests
now exist. No existing runtime file, policy or route changed; no audit endpoints,
actor verification, recovery, external effects or retention implemented. The migration
has **not run** and DB-level append-only/atomicity/CHECK acceptance is unverified.

Current details/commands: [B4 implementation results](phase8-b4-implementation-results.md).
Batch A permitted checks: 59 pure PHPUnit cases/310 assertions, five Node source
checks, 12 PHP syntax checks, scoped Pint and documentation/diff/preservation checks
passed; 739 unrelated baseline files byte-identical. These are not DB security acceptance.
Pure tests run with vendor autoload and --no-configuration only, without app/DB boot;
guarded Feature files are **authored, not executed**. No DB queries, reset/seed,
migration, privilege change, browser writes, build, commit/push or deployment. Source
is ready for separately authorized exact isolated MySQL verification, not production.
Old stop-before-A/design-only wording below is historical; **do not start B/C/D**.
DBA grants/durability, institutional retention/privacy/holds, account-history/session/
effect protocol and support procedure remain relevant later approval boundaries.

## B4 final architecture review — stop before Batch A

[The final approval package](phase8-b4-audit-ledger-final-architecture-review.md)
specifies exact proposed DDL, payload limits/indexes, storage scenarios, source-known
connection architecture and realistic DB privilege separation. A–D now means ledger
foundation → actor verification → protected integration → separately authorized
security acceptance. **Batch A is ready to request source approval only, not approved
or implemented**. No active migration, runtime files, route/reader UI, DB grant or
data change. Effective grants/engines/version remain unverified; no DB queries/tests.
Approved reader mapping and no-edit/delete restrictions remain; CMS/roster-remapping
deferrals and Google-only fail-closed/support ownership remain intact. Twelve-month
retention remains provisional; no purge schedule. See B4 results for remaining gates.

## B4 security audit ledger — design awaiting approval

Reader population is now approved: **UIM Super Admin and Adviser**, read-only.
Current User model maps both canonical labels to role=admin/admin_role=adviser;
do not infer access from names, descriptive positions or general administrator
permissions (manageMembers also admits Legacy Admin). Dedicated server policy is
required on every future audit list/detail/export/API; neither reader can modify
or delete ledger entries. A distinct non-Super-Admin Adviser identity would need
an explicit trusted mapping. Documentation only; foundation implementation,
database privileges, retention and remaining gates are still unapproved.

[The dedicated ledger design](phase8-b4-security-audit-ledger-design.md) is proposed,
not implemented. It refines earlier nullable-FK proposals to immutable non-FK
attribution, keeps domain records separate, and requires same-transaction success
audit for protected DB mutations. Account-history deletion, external effects and
cached/NULL-ID session revocation remain explicit release dependencies, not fixed.
**12-month retention is an institutional review proposal only**, no purge schedule.
Provisioning/new-grant paths are covered by the design, not new runtime authorization.
Support owner/escalation is UIM Super Admin → college's authorized IT administrator;
contact channel/recovery remains pending. No ledger schema/runtime/grant/retention
implementation or B3/B4 security acceptance. See [B4 results](phase8-b4-implementation-results.md).
Stop for explicit design/implementation approval; guarded tests, migrations, Git
publication and deployment each still need separate authority. CMS/8.7 untouched.

## Completion-playbook continuation — partial, not release acceptance

B4 latest: policy classifications/per-submission proof/Google-only fail-closed are
approved for Stage 2 planning; no runtime protection implemented by that planning
pass. See [the Stage 2 plan](phase8-b4-stage2-implementation-plan.md) and
[B4 ledger](phase8-b4-implementation-results.md). Account/credential/privilege audit
design/schema remain blocked. Support owner is UIM Super Admin; unresolved cases
escalate to the college's authorized IT administrator. Exact contact channel and
verified recovery procedure remain pending, with no bypass authority. CMS enforcement
and roster identity remapping are deferred; do not reopen approved N exclusions or
invent recovery. No separate database-test/reset/migration or publication approval.

See [implementation results](reports/PHASE8_IMPLEMENTATION_RESULTS.md) for the exact
pending diff and evidence. Metric chart native table mode now replaces its visual;
Committee Request dialogs are outside the card-only wrapper so table actions can
open them. Member assignment editor uses unique increasing indices and visible
pending removal/Undo. No removal was saved and no new server password gate exists:
B3 persistence/security acceptance and B4 remain blocked. No guarded tests, resets,
migrations, seeds, deployment or commit/push in this completion round. Public
landing 8.7 untouched; 8.10 sign-off pending. Earlier /tmp browser evidence was lost
on environment resume; use fresh evidence listed in the results, not stale paths.

## Documents full redesign V2 — latest

Files sidebar restoration: Home, Recent, Starred, Network / Shared and Trash are
restored in that order above committee folders. Recent/Starred have no supporting
listing and remain clearly unavailable. Network reuses member Shared With Us or
the accessible admin Council Shared root; Trash reuses admin archived documents
(unavailable for members). Member Shared With Us now reuses the existing browser's
shared-results branch to retain Files/navigation. No backend/routes/policies changed.
See the newest section of the shared-style audit for scope and fresh verification.

Latest toolbar correction restores the bordered search/address bar, moves the
icon-only filter trigger beside the notification bell (same real View options/form),
and reduces document-icon strokes to 1.35px. Search/filter Escape behavior and menu
anchoring remain owned by document-filter.js. Portal styling stays unchanged.

Final narrow refinement: card padding is now 12px, folder/file minimum heights
118/172px with natural expansion for real metadata. Three-dot triggers share
Documents-only transparent/green/open/focus states with pointer-gated hover to
avoid sticky touch backgrounds. See the latest section of the shared-style audit
for reproduction, fresh checks and remaining verification limits.

The subsequent [shared-style audit](phase8-documents-style-audit.md) supersedes
fixture-only verification below. Documents now uses an explicit app-shell variant
and independent `docs-*` card/content/list classes, not shared portal card geometry.
The legacy CSS remains unchanged for other consumers. See that audit for actual
authenticated local admin/member/reference rendering and verification boundaries.
Latest checks: 27 source tests, 28 live Documents Grid/List views, four empty
Shared/Queue views and eight portal regression views. Populated Shared/Queue
menus, content-changing workflows and security acceptance remain unverified.

The user's full V2 brief supersedes the Quiet Elevation rollback below. Documents
now loads `public/css/documents-workspace-v2.css` only, preserves Files/search,
breadcrumb/location ellipsis and far-right Grid/List/settings, and uses shared
file-icon/folder-card/folder-menu components. Existing server authorization,
routes, record scopes, actions and distinct information dialogs remain authoritative.
25 source tests and 32 isolated Chromium fixture combinations pass; there was no
live authenticated/data-changing QA. See [the V2 report](phase8-documents-v2-report.md)
for files, action inventory, screenshots and remaining verification boundaries.

## Selected three reworks — current header/login/logout checkpoint

Editorial Stack portal headers, Institutional login without demo UI, and logout-only
Focused confirmation supersede earlier presentation choices for those three surfaces.
Documents' workspace/header, auth/routes/policies and navbar filter ownership remain
outside those three surfaces; the later Documents skin restyles only the workspace.
See [the scoped report](selected-three-reworks-report.md) for exact files, 17 source
tests, 28 responsive views/380 selected style matches and related 434-property V26
regression evidence. Real-password/Google authentication, server logout invalidation
and guarded PHPUnit remain unverified; no database reset or security acceptance.

## Documents workspace skin — 4 November 2026

**Superseded by the user's rollback:** Quiet Elevation is no longer loaded.
Documents uses the earlier explorer CSS, sidebar search and View options filters.
The Files brand tag, new captions, section headings and card type line were removed.
The separate workspace, routes, records, actions and the `_results.blade.php`
compilation fix remain. See the rollback note in the report below.

Documents now uses a dedicated, route-scoped `public/css/documents-workspace.css`
skin over the existing explorer controls, routes, policies and records. The Files
rail, toolbar, real search/filter disclosures, Folders/Documents sections and
responsive cards changed; V26 remains excluded from Documents. See
[the Documents report](phase8-documents-workspace-report.md) for files, preserved
data hooks and 23 passing source tests. Authenticated browser, database-backed
PHPUnit, build and device/screen-reader verification were not run.

## KPI, chart help and global dropdowns — 4 November 2026

**Superseding V26 fidelity approval:** the user explicitly chose V26 responsive
connected KPI grids with visible mobile icons instead of the earlier one-row
contract. Current source/cascade ownership and rendered comparison evidence are in
[the fidelity report](v26-visual-fidelity-report.md). Documents remains excluded;
no guarded database reset or security acceptance is implied.

Subsequent V26 adoption is recorded in [the scoped V26 report](v26-implementation-report.md).
The user's subsequent Documents rollback excludes Documents from V26; its original
workspace options, styles and behavior are retained. Elsewhere the report supersedes
earlier presentation rules for navbar-only filters, excluded Quick Actions/FAB and V26 neutral surfaces.
Workflows, KPI one-row contract and Documents architecture remain. No guarded
database test/reset or backend security acceptance is implied.

`x-ui.stat-grid` + `x-ui.stat-card` are now the one-row KPI standard across
member/admin dashboards, Analytics and Workflow Authorities; mobile hides only
the icon, and each card carries an info popover. Chart explanations moved into
`x-ui.card` info/help while legends, periods and data tables remain visible.
`public/js/ui.js` owns the shared outside-click/exclusive menu boundary across
full and partial navigation. Implementation, 11-role/82-page/seven-width
read-only Chromium evidence and limits are in
[the scoped progress note](phase8-kpi-dropdown-progress.md). A 320px spot check
also passed. B3/B4 remain separate pending requirements.

## Latest approved designs — 4 November 2026

Only original prototype Design 2 request cards and Concept 3 confirmation Action
Sheet were subsequently approved. Implementation map, fresh browser/static evidence
and limits are in [the scoped report](phase8-approved-designs-report.md). Previous
Phase 8 changes remain; no rejected V2/detail/showcase designs or backend changes
were made. B3/B4 remain separate pending requirements. No guarded reset authorized.

## Subsequent client correction round — 3 November 2026

The client subsequently authorized scoped visual corrections. Read
[the correction report](phase8-client-corrections-report.md) and
[execution notes](phase8-client-corrections-plan.md) before resuming. Headers,
request presentation, Documents drawers/details and member profile changes are
uncommitted with fresh local Chromium/static evidence. Assignment removal and
server-enforced destructive-password verification remain incomplete; no guarded
PHPUnit reset, migrations, fixture writes or deployment were performed. Historical
Priority 2 approval restrictions below are superseded only for the named client
correction scope. Overall Phase 8 and production acceptance remain ungranted.

## Current State Summary

- Branch `redesign`; HEAD `ff20852617d3955aa8100358fb6faf0767309da3`.
  Subsequent shared UI, request workspace, notification corrections and Documents
  CSS fixes remain uncommitted. Preserve all existing dirty/untracked work.
- Priority 1 is locally implemented and focused-verified. Priority 2–5 are not
  approved for implementation. This is Blade architecture refinement, not a
  framework rewrite; component contracts and migration map live in
  [FRONTEND-CONVENTIONS §12](FRONTEND-CONVENTIONS.md#12-shared-blade-architecture-and-incremental-migration).
- Overall Phase 8 is partial, not whole-release acceptance. Earlier 2 November
  broad local passes predate these edits. Production remains **NO-GO**, and
  Oracle staging remains **BLOCKED**; see the operational section below.
- This handoff refresh performed no PHPUnit, database, server, cache-clearing,
  Git publication or deployment operations. The 4 November UI round did run a
  local `npm run build` and read-only Chromium checks; see its scoped note.

## Important Context

### Decisions Made and Critical Files

- New `resources/views/components/ui/button.blade.php` and
  `resources/views/components/ui/icon-button.blade.php` preserve native controls,
  merged classes, names/values, ARIA/data hooks and existing CSS. Three request
  card leaf actions and two topbar navigation toggles consume them. Existing
  cards, status badges, empty states, shell, avatar, header, modal and tabs remain.
- Shared runtime owners stay in `public/js/`: `ui.js` initializes scoped modules;
  `portal-nav.js` preserves shell boundaries; `uim-confirm.js` owns modal focus,
  stacks and scroll lock; `public/js/pages/document-filter.js` owns Documents navigation;
  `public/js/pages/editor-tabs.js` owns tab interaction. Vite rebuilding is not required to
  publish changes to these direct public assets; unversioned-asset caching still
  merits separate release review.
- `resources/views/layouts/base.blade.php` now scopes the fixed two-column rule
  to **min-width:901px**; the existing `public/css/ui.css` single-column rule
  applies through **900px**. Drawer CSS and JS activate through **899px**;
  exactly **900px** retains inline Locations. These are distinct boundaries.
- The later desktop correction makes `.folder-locations` the only Locations
  scroll container (`min-height:0; overflow-y:auto; overscroll-behavior:contain`).
  Its `.folder-sidebar` is static, auto-height and overflow-visible. File-pane
  CSS and mobile rules did not change in that fix.
- Locations contains roots, personal locations and member pins, not an expanded
  recursive tree. `_folder-browser.blade.php` still supplies `folderTree => []`.
  Recursive-tree wiring is a separate feature decision. Member `shared`/`queue`
  tabs bypass the folder workspace; do not confuse them with missing UI assets.
- Preserve `PortalIndicators::forgetNotifications` user-specific memo/cache
  invalidation; guest `/notifications` redirects to `/`, member/admin protected
  paths to `/login`. My Requests combines owned AND visible committee/document
  requests, not guest-email identity or offers. Document receipts, committee
  acknowledgments and historical guest workflows remain distinct.

## Verified Targeted Regressions

These are five successful final selections, **not a claim that only five runner
invocations occurred historically**. Every invocation/reset had separate approval.

| Selection | Methods | Assertions | Result |
| --- | ---: | ---: | --- |
| `UiPrimitivesTest` | 8 | 32 | Pass |
| `Phase8WorkspaceUiTest` post-extraction | 9 | 66 | Pass |
| `MyRequestsTest` exact two-method filter in §12 | 2 | 20 | Pass after fixture correction |
| `GuestReviewTest::test_index_filter_bar_and_scannable_cards` | 1 | 23 | Pass |
| `DocumentsWorkspaceShellTest::test_workspace_shell_contract_keeps_navigation_bound_to_existing_sections` | 1 | 7 | Pass; source-contract assertions only |
| **Total** | **21** | **148** | **0 failures/skips in these successful selections; exit 0** |

Failure history: the earlier My Requests pair executed two methods, one passed
and one errored (9 assertions, exit 2) before rendering because a 190-character
fixture exceeded `subject` VARCHAR(160). Only the repeat count changed, yielding
150 characters; helper and assertions remained intact. A separately authorized
rerun then passed. Earlier Phase8WorkspaceUiTest failures exposed mixed Blade PHP
initialization, an incorrect guest redirect expectation, and notification memo
invalidation; their corrections passed before and after extraction. None of this
proves whole-suite or remote CI success.

## Authenticated Browser Evidence

- Existing `http://127.0.0.1:8000` served this checkout. Chromium 151, isolated
  contexts, existing local demo login buttons; only normal auth/session writes
  were approved. Existing personal roots were checked before member navigation.
  No accounts, documents, requests, approvals, shares or uploads were created.
- Member, Facilitating Officer, Adviser and Legacy Admin: **28 role/width
  combinations** at 390/768/899/900/901/1024/1440px passed column and Locations
  state checks without page horizontal overflow. President login succeeded but
  admin Documents returned policy-expected 403; that is not a UI regression.
- Drawer close/Escape/backdrop and focus/scroll cleanup passed after correcting
  an initial automation click outside the usable page. Resize 899→900→901
  released locks/overlays. Hidden action-menu locator failures were automation
  limitations; keyboard Enter subsequently opened existing document dialogs,
  and Escape restored focus for all four accessible roles.
- Search/menu toggling, workspace navigation dialog, bell preview/history
  filters, profile navigation and confirmation cancellation passed for those
  four roles. Member document/committee request dialogs and committee tabs passed.
  Repeated member status navigation preserved the page runtime and one workspace;
  exhaustive listener counting, focus cycling and interaction stress remain open.
- Desktop rail fix: Member and Legacy Admin passed 901/1024/1440×500 and
  390×844/900×700 regressions. Officer/Adviser spot-checks passed 901×500.
  Member Locations: clientHeight 392px, scrollHeight 558px, wheel scrollTop 166px.
  Admin: 440px / 843px / 403px. Lower locations became reachable; inner sidebar
  had no competing scroller. Old-rule browser-only replay reproduced the prior
  clipping. File dialogs remained operable; mobile close/focus/unlock and 900px
  disclosure collapse/expand passed. No application page exceptions were found.
- Evidence is external and ephemeral, not committed or reusable authentication:
  `/tmp/opencode/uim-auth-acceptance-gEu95D/`,
  `/tmp/opencode/uim-member-followup-6HSnw6/`,
  `/tmp/opencode/uim-role-followup-be2uCQ/`,
  `/tmp/opencode/uim-rail-fix-recheck-Ehr80d/`,
  `/tmp/opencode/uim-rail-mobile-recheck-PC7Ege/`.
  Verify availability before citing screenshots in another environment.

## Immediate Next Steps

1. Review the dirty/untracked inventory and propose a scoped Git cleanup/staging
   plan, without staging or committing. Preserve unrelated `GuestDeliveryTest`,
   agent/configuration and analysis work. Keep private evidence, credentials,
   Terraform state and generated runtime caches out of Git.
2. Seek separate approval for large-dataset file-pane scrolling, very long
   filenames (current measured names only reached 27 characters), exhaustive
   keyboard/focus/resize/partial-navigation tests, and remaining broader coverage
   in [the acceptance inventory](phase8-ui-acceptance.md). The local browser did
   not exercise Firefox/WebKit, physical devices, full screen-reader/zoom/forced
   colors or external font/provider acceptance.
3. Priority 2 may be proposed, not implemented: existing header/breadcrumb and
   account-menu presentation consistency, with a small reviewed consumer batch.
   Retain existing names/JS owners; do not build duplicate layout components.
4. Resolve unsupported Recent/Starred/Network/Trash contracts, admin self-edit,
   archived personal-folder restore and optional approval-to-folder automation
   only through separate decisions. Phase 1B retirement and CADS lifecycle work
   remain unapproved; preserve existing imported history and security controls.

## QA Safety and Approval Boundaries

- For any database-backed PHPUnit selection obtain new explicit approval for
  exactly one named invocation and its runner-level reset. Use only
  `scripts/qa/test-phpunit.sh` and the separately approved disposable target
  `127.0.0.1:3313/test_uim_qa_phpunit`; never direct `artisan test`/PHPUnit.
- Independently reverify container `uim-mysql-unified-qa`, expected image
  `mysql:8.0.45`, live UUID/account/schema, loopback binding, private handoff
  permissions, schema-only grants, uncached resolved Laravel configuration,
  absence of competing writers, and mandatory exclusive nonblocking flock with
  contention probe immediately before each invocation. The expected container ID
  from prior runs is `09cd26b629372803018bedb3d8788d574464fcba69e3e795618c0b256151eba7`;
  it is a check, not permission to substitute a replacement. Never expose secrets
  or the private handoff location. Stop on failure; no automatic retry or repair.
- Browser approval is separate: login changes account/session state, and opening
  member Documents may create a missing personal root. Revalidate fixtures and
  exact authorized writes before navigation. Historical development-login approval
  is not standing authorization for the next session. Do not invoke seed/reset
  harnesses or start servers without separate approval.

## CI, Oracle Staging and Production Blockers

- Latest local changes remain uncommitted and have no fresh remote CI result.
  The last audited GitHub runs had PHPUnit/Larastan/browser failures. Existing CI
  still used direct `artisan test` rather than the locked QA runner; provider
  trigger/approval/wait-for-CI and rollback wiring remain unverified. Do not merge
  or publish based on this focused local pass; do not change CI/providers here.
- Last recorded Oracle status: Singapore `VM.Standard.A1.Flex` provisioning
  failed for insufficient capacity; Resource Manager stack exists, staging VM
  `chs-uim-staging-01` absent. This task did not recheck OCI. Capacity, cost,
  region/shape alternatives and paid resources need the owner's decision.
- Manual operator workflow: confirm institutional owner, tenancy/compartment,
  quota, approved region/shape/image/storage/network and budget first; the owner
  reviews/provisions through OCI Console/Resource Manager only after explicit
  approval. Do not auto-retry, change shape/region, buy resources or infer that a
  stack means a running VM. Store keys, stack exports and identifiers privately.
- After the owner confirms an actual approved host, use the existing
  [Oracle staging checklist](archive/historical-docs/UIM_OPENCODE_OVERNIGHT_PHASE7_GATE_PHASE8_UIUX.md#oci-arm64-staging-handoff--only-after-chs-uim-staging-01-exists).
  It gates host identity/ARM64, runtime choice (Nginx/PHP-FPM versus existing
  FrankenPHP container), network/MySQL/private storage, approved release and
  additive migrations, workers/scheduler, HTTPS, sandbox OAuth/mail, monitoring,
  recovery and council/operations sign-off. This is preparation, not deployment.
- Staging and production must have separate approved identities/configuration,
  database/schema credentials, storage, session/queue/cache namespaces, keys and
  integration callbacks/sandbox delivery. Use synthetic staging data; no reuse of
  production secrets/data or development/retained QA targets. Shared capacity, if
  ever proposed, needs an explicit isolation/resource review rather than assumed
  safety. Production authorization is separate even after staging passes.
- Independent off-host backup/key custody, UIM-shaped restore, full writer
  quiescence, approved recovery objectives and release/rollback evidence remain
  blockers. See [the operational audit](hosting/UIM_MASTER_REPOSITORY_AUDIT_2026-11-01.md#superseding-phase-8-and-oracle-staging-status--2-november-2026)
  and [backup handoff](hosting/UIM_PHASE_7_6_4_HANDOFF.md). No live backup or
  production operation is authorized.

## Graphify Continuity

Use [the existing analysis](../graphify-analysis/ANALYSIS.md) and
`graphify-analysis/graphify-out/graph.json`, not a new root-level graph.
The 3 November code-only refresh and community-sidecar synchronization index
both primitives and current Documents files. AST relationships are incomplete
for component tags and CSS, so use the source-backed map in that analysis for
those seams. Documentation/test exclusions remain intentional; the graph does
not encode this handoff's QA evidence. Follow `AGENTS.md` for exact query/refresh
commands. No cloud/API extraction or API token cost was incurred.

## Historical Initial Implementation Log

The entries below describe the original implementation checkpoint, before the
subsequent authorized test runs and browser work above; their pending/not-run
wording is historical, not current status.

- Captured starting worktree status and file metadata outside private storage.
- No tests, browser, servers, database operations or publication performed.
- Source map recorded in findings.
- A implemented locally: persistent notification history; role-consistent account
  menu; live shell indicator replacement; compact confirmation styling/action
  icons; focus-entry comparison corrected; active-filter counter separated from
  sort/view defaults and labelled inside Options.
- B implemented locally: member profile sections; shared breadcrumbs; read-only
  admin self-profile; request tabs reuse the existing engine; private file viewer
  remains route-authorized and loads only when its tab is opened.
- C implemented locally: same Locations DOM reused in the existing modal runtime
  as a narrow-screen drawer; desktop rail unchanged; compact toolbars/dialogs;
  Home context preservation and honest unavailable shortcut labels.
- D: Recent/Starred/Network/Trash contracts remain blocked; source-backed
  acceptance inventory and exact proposed test selections are recorded in
  `phase8-ui-acceptance.md`.
- Patch-context attempt on committee details matched no lines and changed no
  file; reapplied using the exact header-slot boundary.
- Final static checks passed: scoped Pint; four PHP source syntax checks; five
  JavaScript syntax checks; 14 Blade templates compiled in memory and their
  compiled PHP syntax checked; same-origin-link helper cases; CSS/hidden-drawer/
  account/confirmation selector checks; `git diff --check`.
- File metadata reconciliation matched exactly the 28 documented task paths;
  unrelated starting files were unchanged. Earlier My Requests/cards, test
  corrections and other dirty/untracked work remain present.
- Proposed eight guarded selections statically reconciled to 30 method names,
  including nine new tests. None executed. No database environment revalidation,
  reset, migration, browser, server, transport, cache clearing or publication.
