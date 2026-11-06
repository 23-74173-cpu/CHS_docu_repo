# Phase 8 B4 — implementation status ledger

6 November 2026. **Approved Batch C operation integrations implemented at source level.
No database/runtime acceptance or release approval.**

## Latest — Batch C completion continuation (source only)

### Subsequent bounded source-security review and Batch D preparation

6 November 2026. Fresh, bounded inspection of the **22 existing protected routes**,
their actual controller/FormRequest/policy boundaries, ActorStepUp, both transaction
coordinators, event factory/writer, denial middleware, revocation and photo lifecycle.
This is an agent source review, **not an external reviewer/operator attestation** or
source-v3 approval. Completed B/B3/C functionality was not reimplemented; no QA
infrastructure, manifest, baseline/provider or launcher redesign was undertaken.

| Review area | Source result |
|---|---|
| 22 routes | Existing auth/role/active-session and web/CSRF families retained; no new route or scope expansion; scoped parent binding and policy rechecks traced |
| Actor proof | Current locked actor, supported hash verification, body-only per submission, shared failure counters, no proof window; unusable local/Google-only fail closed; password not a single-use token |
| Required audit | Closed DTO and exact owning MySQL connection/resource/transaction checks retained; audited mutations roll back on required writer failure; observations separate, unknown results not labelled confirmed rollback |
| Denials | Route allowlist, null denied target, no target lookup/error/body/credential payload; clone receipt and rendered-exception behavior traced; pre-observer auth/CSRF/binding events remain runtime/coverage limits |
| Session revocation | Non-null revoked markers and authoritative DB reads retained; missing-user denial retained; concurrent login/logout remains runtime acceptance |
| Photos/effects | Stage before pointer save, old bytes after commit, confirmed rollback candidate-only cleanup, ambiguity retains files, causal effect results; crash reconciliation and real provider failures remain runtime acceptance |
| Confirmed finding R-D1 | **Fixed**: post-commit connection inspection failure could escape as generic save error rather than committed/pending-effect feedback |

R-D1: ProtectedCommandScope::finish(true) called assertOutsideTransaction() before
reporting its result. A getPdo()/reconnection exception after the owning transaction
had returned successfully escaped the post-commit path. New pure regression reproduced
this. Now a non-contract connection inspection failure returns pending once, never
runs cleanup, never retries effects and never permits later rollback. Actual active-
transaction/LogicException violations still refuse. Prior protections/tests preserved.
No other confirmed policy bypass was identified in this bounded inspection; this is
not proof of race freedom, deployment configuration, distributed cache lease behavior,
DB grants, filesystem atomicity or universal logging/tracer redaction.

#### Prepared Feature tests — NOT executed

`tests/Feature/BatchDProtectedActionsTest.php`: **18 test methods / 42 proposed cases**
(missing/wrong/target-password dataset of three, a 22-route guest dataset and a
two-family document-archive dataset). Preparation covers authenticated assignment
rejection and successful remove-all audit, N no-op/Undo versus a fresh protected
resubmission, Google-only N versus email denial, policy denial/null-target events, real
CSRF rejection, required audit outage with DB+ candidate rollback, successful media
causal effects, old-file cleanup failure with committed pointer/pending warning,
account deletion attribution, roster delta, self password no-flash, stale-cache session
revocation, Council Shared grant create/change/no-op/revoke persisted deltas, member and
admin document archive with retained private bytes/versions/history, existing document
share expiry change/no-op/revoke without binary change, and shared actor-failure history
across routes surviving rollback. IDs/contacts are synthetic; fixture strings are not
deployed credentials. Ledger assertions are actor-scoped; no previous evidence is
truncated/deleted or assumed absent. The shared-root fixture uses the existing
FolderProvisioner; it is not authorization for the unresolved new-share endpoint.

The class has an **unconditional createApplication() refusal before parent/application
boot**, no environment-only bypass and no reset/transaction trait. Bodies are prepared
assertions, not an executable acceptance command. A separately approved Batch D test
application/harness must be reviewed before replacing that gate; do not simply remove
it. Existing Batch A runner's sole migration/two-file allowlist is unchanged and does
not accept this class. Parent TestCase otherwise performs DB checks/provisioning; no
parent boot, dataset discovery, PHPUnit Feature run/listing or fixture creation occurred.
Only PHP syntax/Pint and text-based Node guards touched the prepared file.

The draft uses an isolated file-cache fixture (not array), synthetic sessions, fake
public storage, explicit HTTP fakes/no stray outbound calls, and the actual Laravel 13
PreventRequestForgery with only its **unit-test bypass disabled**. Real origin/token
logic is retained. GD/image-fixture support and the configured session/storage isolation
must be confirmed before execution. Assertions/source are **unrun and may require
fixture corrections**, never report their intended case count as passes.

Prepared authenticated coverage now also includes administrator scope with last-Adviser
and executive-position uniqueness, workflow authority eligibility/chunked persisted
deltas, existing direct-share revocation binding, request-grant parent/extend/revoke and
missing-binary refusal, guest-grant parent/eligible-authority/competing-actor behavior,
cross-committee document/folder isolation, nested owning-transaction refusal and an
audit-sink outage rollback. These remain **unexecuted source assertions**; true parallel
proof/session/mutation races, lost-commit/provider-outage processes, live target/grants/
lock acceptance, the 52-migration baseline and rendered-portal acceptance still require
the isolated environment. Existing relevant Feature files remain intact, not weakened;
their old ungated-success fixtures need exact authorized adaptation. The 22 guest cases
are **not** substitutes for authenticated per-policy coverage or a complete permission
matrix. The exact operator gates, target, commands, expected effects and recovery are in
[`docs/phase8-b4-batch-d-operator-handoff.md`](phase8-b4-batch-d-operator-handoff.md);
that handoff is not an approval and does not authorize a run.

#### Safe checks run in this review

- **164 pure PHPUnit tests / 864 assertions PASS** (vendor-autoload/--no-configuration
  only; no Feature file selected, app boot or actual PDO/database connection).
- **178 Node source/synthetic checks PASS** (the Batch D guards read the Feature file as
  text; they do not include/discover/execute it).
- **10 offline launcher unit tests PASS** (`tests/Unit/fresh_qa_launcher_test.py`) for
  fail-closed authorization, wrong/extra targets and claims, environment injection,
  observed identity/grants, lock identity/exclusivity/release/symlink/permissions. No
  credential, Docker, database or live QA-lock access.
- Existing `FreshQaBaselineSourceTest` already covers changed/missing/extra/symlinked
  migrations, directory selection, schema-dump directories and loaded schema loaders;
  no duplicate test was added.
- Scoped Pint and PHP syntax for `ProtectedCommandScope.php`, its pure lifecycle test,
  the prepared Feature file and the source-check child; Bash/Python syntax; frontend
  build; `git diff --check`.
- No new build/browser/live portal pass is claimed. Existing 21 offline Chromium and
  previous frontend build evidence below are historical and remain source/UI-only.

#### Phase 8.10 rendered-portal acceptance checklist (all PENDING)

Use an approved isolated **synthetic** fixture population and existing role mappings:
member, another committee member, Legacy Admin, Adviser/Super Admin, executive and
Google-only/dual-method actors. Record actor role, route, viewport, action, expected/
actual outcome and sanitized evidence; never capture typed passwords, tokens or real
contact data. Do not create a new audit-reader route to test ledger access.

- [ ] **22-route inventory:** authenticated forbidden/allowed scenarios; CSRF missing/
  wrong token, stale session and forged scope/parent IDs; preserve intended 403 versus
  concealed 404. Correct password never overrides policy.
- [ ] **Fresh proof UX:** native labelled current-password fields, password bytes/
  whitespace, no old-input values, missing/wrong/unusable/Google-only messages, 429
  and Retry-After, cross-route throttles, cancel/ESC/page-restore clearing, no stale
  proof after failed submission, method spoofing and native no-JS submission.
- [ ] **B3 editor:** tuple/legacy/expiry server deltas; pending remove-all and Undo,
  unsaved-row removal, custom position and monotonic indices; safe state restored on
  validation/proof errors; committed synchronization/audit verified separately.
- [ ] **Account/scope/authorities/roster:** last-Adviser, uniqueness, eligible positions,
  no-op scope session behavior, correct N versus sensitive prompts, target attribution.
- [ ] **Documents/grants:** member/admin grid/list/detail actions, archive not purge,
  history/bytes preserved, parent/request/recipient binding, grant/expiry no-op and
  real deltas; folder grants never confer document access; guest receipt invalidation.
- [ ] **Media:** first upload N, managed replacement/removal S, external avatar/path
  safety, invalid extension/MIME/size; successful save versus rollback versus pending
  cleanup messages. New image remains after cleanup/log failure; old image remains
  after DB failure. Do not replay a committed save on warning.
- [ ] **Rendered layout/accessibility:** 320/390/768/900/1024/1440 widths, long labels,
  zoom 200%, keyboard-only focus order/trap/return, ESC/cancel, screen-reader labels/
  error association/status announcements, visible focus, 44px targets, neutral dialogs,
  reduced motion, no overflow/clipping; forms never nested; no missing/off-screen proof
  controls in grid/list/popover/image-picker variants.
- [ ] **Navigation/regressions:** Documents isolated shell and filter/address/sidebar,
  header/profile/admin forms, back/forward/error redirect, retained safe non-sensitive
  rename/move/restore/unpin/placement/workflow/logout behavior. Public landing deferred.
- [ ] **Runtime security evidence:** MySQL append-only grants/constraints, required
  transaction rollback, post-rollback observations, concurrent/replayed submissions,
  cache/proxy attribution/outages, session races and external effects/crash reconciliation.
- [ ] **Owner acceptance:** explicit visual/functional/security results and unresolved
  items approved; no final sign-off inferred from code or screenshots.

#### Run boundary / acceptance decision

**Safe now:** scoped PHP/Pint/JS/Blade syntax without app boot; exact pure Unit file
selection with vendor autoload/--no-configuration; existing Node source checks;
offline `protected-actions-ui.mjs` with zero network; frontend build with external
empty envDir/output if needed. These cannot establish rendered authenticated portals.

**Separately authorized isolated QA only:** every Feature/HTTP/DB test above, real
authenticated portal browser navigation (even GET may touch sessions or provision
personal roots), CSRF submissions, storage mutation/failure injection, concurrency,
login/session acceptance and any harness invoking bootApp/UAT/reset. No live endpoint,
DB, migration, seed/reset, container, credential, runner/preflight or approval-issuer
operation occurred. Existing infrastructure gates remain deferred, not redesigned.

**Unresolved policy:** A5 new-account provisioning and direct-admin document-share
creation remain explicit extensions. No classification, implementation or acceptance
is inferred. CMS/remapping/recovery/landing remain excluded. **Batch D prepared in part;
Phase 8.10 checklist prepared; runtime and final acceptance PENDING.**

Exact changes in this review/preparation task:
`app/Services/ProtectedCommandScope.php`, `tests/Unit/ProtectedCommandLifecycleTest.php`,
`tests/Feature/BatchDProtectedActionsTest.php`, `tests/browser/batch-d-preparation-source.test.mjs`,
`AGENTS.md`, `PHASE8_IMPLEMENTATION_RESULTS.md`, `docs/phase8-b4-implementation-results.md`,
`docs/phase8-ui-progress.md`, `docs/agents/qa-and-commands.md`. No existing test/policy/
schema/route/runner relaxed; no Git staging/commit/push/deployment.

### Historical — Batch C completion evidence

The remaining approved A1/P1/P2/R1/G5/I2/M1 handlers now use owning protected services.
The prior 13 routes remain integrated; nine additional existing named routes bring
the implemented scope to **22 routes**. No new role, route, recovery/proof/reader
endpoint, ledger schema, append-only rule or retention policy was introduced.

| Operation | Source status |
|---|---|
| Account deletion | Integrated: locked actor/member, manageMembers/non-admin restriction, proof; existing personal-folder/user deletion and required account/media audits in owning transaction |
| Administrator scope | Integrated: persisted delta; locked admin rows; uniqueness/last-Adviser/role-position guards; proof/audit on actual changes; no-op session revocation retained |
| Workflow authorities | Integrated: Super Admin authorization, locked users/authorities, actual delta; existing eligibility/minimum guards repeated; 32-entry stage audit chunks and post-write desired-state check |
| Roster deactivation | Integrated: exact normalized email+committee locked lookup; only existing active→inactive protected; no identity remapping; new-row collision cannot silently become an unprotected update |
| Council Shared grant create/change | Integrated: parent policy/lock, capability/expiry delta, exact new/existing grant audit; existing no-op domain activity retained without proof |
| Self name/email | Integrated: member/self policy; email delta protected/audited, name-only remains N |
| Self password | Integrated: current_password through shared ActorStepUp and actor lock; no second actor_password; no-local-password denial retained; required credential audit |
| Self/member media | Integrated: existing managed-byte removal/replacement determines proof; staged upload, post-commit cleanup and causal effect observations |
| Early denial/validation audit | Closed route allowlist; null denied target, no body/errors/credentials/state; shared request-clone receipt prevents duplicate observations |

New integrations: `admin.members.destroy`, `admin.administrators.scope.update`,
`admin.committee-workflow-authorities.update`, `council-roster.store`,
`admin.folders.grants.store`, `member.profile.update`, `member.profile.password.update`,
`member.profile.photo.update`, `member.profile.photo.destroy`.

**Scope decisions unchanged:** A5 account provisioning/new direct-admin document share
creation still need explicit matrix extension decisions, not inferred from "grant
creation". CMS M2/C1/C2, roster identity remapping, public landing, recovery and genuine
document purge remain excluded. No permanent-document-delete endpoint was introduced.

### Transaction, audit and media contracts

ProtectedCommand/Scope own one MySQL transaction; lock/re-read actor/session, then
domain authorization precedes fresh proof/effects. Every protected committed delta
uses the unchanged Batch A writer on the exact owning resource/connection. Authority
events are bounded; their before rows are real existing rows, not invented inactive
records. No automatic command retry or reusable success token exists. Observations
are independent and post-rollback. Connection/commit ambiguity preserves both files
and reports uncertainty, never fabricated success or rollback.

ProfilePhotoChange preserves the public disk/UIM profile convention. Only approved
managed profile/legacy paths may be deleted; remote/traversal/query/unrelated paths
are excluded. It inspects old-file existence before proof, then writes a fresh hash-
name candidate and verifies it present **before** saving the pointer. Old bytes remain
throughout the transaction. Confirmed rollback removes only this submission's known
candidate, including partial writes; collisions never become owned/deleted candidates.
The database and filesystem are **not atomically transactional**.

Only after commit, old bytes are deleted and causally linked EffectCompleted/EffectFailed
observations attempted. Required DB media intent records cleanup_pending. Delete/log
failure returns explicit "saved, cleanup/outcome logging needs attention; do not repeat"
feedback; it never rolls back the committed replacement or advises replay. Failed
candidate cleanup is explicit. Crashes/ambiguous commits can leave retained candidates
or old files; no outbox/sweeper/automatic destructive retry/recovery endpoint was added.
Operational reconciliation remains an acceptance requirement, not zero-orphan proof.
First uploads/pointer changes affecting no managed bytes remain N. Scope effects require
a committed verified resource-matched intent, refuse inside transactions and finish
only once. Post-commit errors cannot enter the mutation rollback path.

Account deletion moves database session revocation into the owning audit transaction;
file/cache cleanup runs after commit. Related defect fixed: null active_session_id
means legacy/untracked to EnsureActiveSession, so revoke now writes a distinct revoked:
marker. Session validation reads authoritative DB state (missing users also deny), not
stale cached IDs. No-op scope submissions retain prior session-revocation behavior.
Concurrent login/logout/delete and distributed cache behavior still need acceptance.

AuditProtectedDenials observes only the closed approved-route list, not a global error
logger. It handles thrown policy/validation exceptions, 403 responses and original
exceptions on Laravel Pipeline-rendered validation redirects. No denied target lookup
or ID, submitted errors, password, tokens or PII enters the event. Route labels describe
attempts, not a committed sensitive delta. 404 concealment is preserved. Rejection
before this middleware (auth/CSRF/binding order) is not claimed as complete admission
coverage; HTTP ordering still needs verification. Audit outage never admits a denied
mutation. Request clones share a nonsecret receipt to avoid duplicate observations.

### Verification and remaining acceptance

- **143 pure PHPUnit / 802 assertions PASS**: prior 117/680 plus 26 new cases/122
  assertions; vendor autoload, --no-configuration, --do-not-cache-result; no app boot,
  actual PDO connection or migration. Fake PDO/query/storage boundaries do not prove
  real MySQL/storage atomicity. Regression failures were observed before fixes.
- **136 Node source/synthetic checks PASS**, including eight new completion guards;
  all prior 128 retained. No schema/writer/policy/test guard weakened or disabled.
- **21 offline Chromium checks PASS**, 320/768/1440 and zero network requests: existing
  B3 removal/Undo/custom inputs/indices and secret clearing preserved. This is synthetic
  DOM/actual JS, NOT rendered portal, upload or accessibility acceptance.
- Scoped Pint/PHP syntax for **26 PHP files**; **7 changed Blade directive compilation/
  PHP syntax checks** without component resolution/rendering; Node syntax, git diff
  --check. Native actor fields opt in; image-picker defaults stay off for CMS/public.
- Frontend build PASS: `npm run build -- --config /tmp/opencode/b4-functional-vite.config.mjs --outDir /tmp/opencode/b4c-vite-output`.
  Existing config imported, empty external envDir, external cache/output; no project
  dotenv/public asset replacement. Existing optional-fontaine/outDir notices only.

New tests cover staged/partial-write failure, confirmed rollback, old/candidate cleanup
failure, collision/path rejection; effect timing/one-shot lifecycle/unverified refusal;
session marker; authority chunks; real DTO/writer denial construction against mock
connection/query boundaries, audit outage, request clones, deferred exclusions and
Pipeline-rendered validation redirects. No database acceptance tests ran.

**Batch C operation integration is source-complete within approved classifications;
runtime acceptance is not complete.** Independent security review and gated Feature
fixture adaptation/extension remain before execution (existing ungated-success tests
were not weakened or run). HTTP/CSRF/redirects, FK/append-only/SQL rollback/concurrency,
real provider failures, process-crash reconciliation, rendered forms/responsive/a11y
and owner acceptance remain PENDING. Phase 8.10 is prepared for separately authorized
review, **not accepted/release-ready**. No DB/container/credentials/QA infrastructure/
runner/preflight/migration/seed/reset/stage/commit/push/deployment work occurred.

### Exact task files (34 source/view/test + 8 existing documentation = 42)

```text
app/Http/Controllers/Admin/AdministratorController.php
app/Http/Controllers/Admin/CommitteeWorkflowAuthorityController.php
app/Http/Controllers/Admin/MemberAccountController.php
app/Http/Controllers/CouncilRosterController.php
app/Http/Controllers/FolderController.php
app/Http/Controllers/Member/ProfileController.php
app/Http/Middleware/AuditProtectedDenials.php
app/Services/AccountSession.php
app/Services/MemberAccountChanges.php
app/Services/ProfilePhotoChange.php
app/Services/ProtectedAccessChanges.php
app/Services/ProtectedAction.php
app/Services/ProtectedActionEvents.php
app/Services/ProtectedAdministration.php
app/Services/ProtectedCommand.php
app/Services/ProtectedCommandScope.php
app/Services/ProtectedProfileChanges.php
app/Support/AuthorityDelta.php
app/Support/ProtectedAttempt.php
app/Support/ProtectedRouteActions.php
bootstrap/app.php
resources/views/admin/administrators.blade.php
resources/views/admin/committee-workflow-authorities.blade.php
resources/views/admin/member-modal.blade.php
resources/views/components/image-picker.blade.php
resources/views/documents/_folder-browser.blade.php
resources/views/guest-requests/roster.blade.php
resources/views/member/profile.blade.php
tests/Unit/AuthorityDeltaTest.php
tests/Unit/BatchCStateTest.php
tests/Unit/ProfilePhotoChangeTest.php
tests/Unit/ProtectedCommandLifecycleTest.php
tests/Unit/ProtectedDenialTest.php
tests/browser/b4c-completion-source.test.mjs
AGENTS.md
PHASE8_IMPLEMENTATION_RESULTS.md
docs/agents/qa-and-commands.md
docs/agents/security-and-gotchas.md
docs/phase8-b4-action-matrix-proposal.md
docs/phase8-b4-implementation-results.md
docs/phase8-destructive-password-scope.md
docs/phase8-ui-progress.md
```

## Previous — partial Batch C continuation (historical revision)

## Latest — functional continuation: Batch B, partial C and B3

| Area | Current status |
|---|---|
| Batch B | **Complete — reusable source mechanism**; HTTP/runtime acceptance pending |
| Batch C | **Partial** — exact coverage and unfinished source work below |
| B3 assignment removal | **Source verified** — pure comparison/source guards/offline JS, not persistence |
| Phase 8.9 functional QA | **Passed checks / remaining issues** |
| Phase 8.10 | **Pending** — unfinished source, real portal/database review and owner acceptance |
| Database acceptance | **Deferred / blocked** under existing isolated-QA gates |
| Git publication | **Not authorized**; no stage/commit/push/deployment |

### Batch B implementation

ActorStepUp verifies the currently authenticated Request actor with Laravel's configured
Hasher, never a supplied target User or the target's new password. Every invocation
needs body proof: no session freshness window or successful-proof token. Google-linked
actors with usable known local credentials work; null/empty/unsupported hashes and
missing/invalid credentials fail closed. No recovery/enrollment bypass was added.
Passwords preserve whitespace; a repeated consumed request cannot reuse success.
A password itself is not single-use: a new submission still has to verify it again.

CaptureActorPassword removes the custom secret from ordinary input before business
validation/exception handling and wraps it transiently in PHP SensitiveParameterValue.
Form Request cloning preserves that envelope; verification consumes it and finally
cleanup removes it. No secret is copied to validated mutation data, audit DTOs, counters
or flash input. Explicit no-trim/no-flash exclusions remain defense in depth. No new
request-body logging/tracing is enabled; external debug/tracer configuration still
needs deployment review, not a claim of universal diagnostic redaction.

Limits: **5 failed proofs/actor/minute across routes, 30/IP/minute across actors**.
Fixed IP→actor atomic locks protect checks/failed increments; success does not clear
history. Exact FileStore/RedisStore/MemcachedStore drivers only; database counters
could roll back with the owning mutation and array/null/failover cannot provide the
required durability/coordination. Counter/timer write-read checks fail closed. Shared
multi-instance topology, trusted-proxy attribution and live lease/outage behavior remain
runtime acceptance. The pure tests use an isolated temporary FileStore, not app storage.

### Batch C — exact implemented source coverage

All existing web CSRF/auth/role/session boundaries and initial scoped lookups/policies
remain. Services lock/re-read actor/session/target, reauthorize, verify before mutation,
and require the Batch A success append in the exact owning MySQL transaction. Missing
origin/sink/connection refuses or rolls back; no unaudited-success fallback. Supported
failure/denial observations happen only after rollback; uncertain commits are labelled
result_unknown, never fabricated success or guaranteed rollback. No route, ledger
reader or global proof/audit-error hook was added.

| Matrix | Existing named handlers integrated (13 routes) |
|---|---|
| F1/F2 | member/admin folders.destroy and folders.archive |
| D1 | member/admin documents.destroy: archive only, never binary purge |
| G1 | admin documents.shares.destroy and documents.shares.user.destroy |
| G2/G3 | member requests.grants revoke/extend; admin documents.shares.extend |
| G4 | admin folders.grants.destroy |
| G6 | guest-requests.revoke, including linked receipt-invalidation facts |
| A2/A3/I1 | admin members.update assignment/expiry/access, email and credential deltas; media excluded below |

Grant auditing projects IDs/version/recipient/access/expiry, not names, notes, tokens
or credential data. Parent bindings/policies repeat under locks. Persisted no-op expiry
changes and already-revoked grants do not write or invent success events. Existing
domain activities, document bytes/history and request delivery checks are retained.
Policy denials occurring before an operation context exists (initial controller/Form
Request) still lack comprehensive ledger admission coverage; do not claim otherwise.

### B3 source integration

MemberAccountChanges owns the member/assignment transaction. It compares locked rows,
legacy fallback only when no assignment rows exist, active tuples and the existing
expiry-reset effect. Add/reactivate/remove-all/position/access-duration changes require
proof; no-op/Undo/name-only edits do not touch the ledger or require proof. Unknown
active committees fail closed; inactive history is retained. Synchronization and
required audit appends share the owning transaction. Custom text is compared privately
but audited only as a closed descriptor/change flag; expiry-only changes do not falsely
claim a custom-text change.

Update validation now has an owning Form Request. assignments_present distinguishes
an explicit empty desired list from missing input, not authority to skip server checks.
Remove-all validation retries never restore legacy membership. Omitted persisted tuples
are reconstructed server-side as disabled pending rows with Undo, using tuple identity
rather than committee alone. Unsaved removal, custom inputs and monotonic indices stay
intact. Native actor fields work without JS, never use old input, have unique help IDs,
and clear on dismissal/page restoration. The existing confirmation engine stays sole
modal owner; no public landing/CMS consumer was opted in.

### Unfinished source work — not merely QA infrastructure blockers

- **A1 account deletion, P1 administrator scopes, P2 workflow authorities, R1 roster
  deactivation, G5 Council Shared grant creation/change, I2 self email/password and
  M1 standalone photo handlers remain unfinished.** Original authorization/current-
  password rules remain, but these paths are NOT newly step-up/ledger protected.
- Mixed member upload/remove saves now deliberately **fail closed before effects**.
  The old handler deleted managed bytes before its transaction; a proper post-commit
  cleanup/effect owner is still needed. This temporarily unavailable functionality is
  stated in the editor. No unsupported filesystem/session atomicity is claimed.
- Existing database Feature fixtures that expect ungated success need targeted
  adaptation/extension, without weakened assertions, before acceptance execution.
  Real HTTP/CSRF/redirect/duplicate/conflict/concurrency/rollback/append-only and
  external-effect tests are mandatory and unrun. Initial policy-denial audit coverage
  also remains incomplete. Do not release this partial integration.
- A5 account provisioning/new direct-share creation remain explicit matrix extension
  decisions. CMS/landing, roster identity remapping and recovery remain deferred.
  No genuine permanent-document-delete endpoint was found or invented.

### Verification and Phase 8.10

Regression-first failures were observed for missing components/integrations and the
custom-position expiry-only audit case. Final source-only evidence:

- **117 pure PHPUnit / 680 assertions PASS**: 27 new cases / 147 assertions plus the
  prior 90 pure cases / 533 assertions; vendor autoload, --no-configuration,
  --do-not-cache-result, no app boot, PDO connection or migration execution.
- **128 Node source/synthetic checks PASS**: protected actions, Phase 8 completion,
  ledger/runner, Documents and selected-reworks. No test was disabled. The Batch A
  bootstrap guard permits exactly two mandatory, positively asserted secret-hygiene
  statements; its ban on all other global proof/error wiring and ledger routes remains.
  Ledger migration/writer/policy/append-only guards were not relaxed.
- **21 offline Chromium checks PASS** at 320/768/1440, zero network requests, using
  actual editor/secret-clearing JS and synthetic DOM. Covers pending/remove-all, Undo,
  custom-input disabling, monotonic indices and clearing. NOT real Blade rendering,
  portal responsive/accessibility or persistence acceptance. An initial harness nonce-
  attribute script-extraction bug was fixed; browser errors are now asserted absent.
- Scoped Pint/PHP syntax: **21 task PHP files**. **10 Blade directive compilations +
  PHP lint**, without component resolution/rendering. JS syntax and git diff --check.
- Frontend build PASS: `npm run build -- --config /tmp/opencode/b4-functional-vite.config.mjs --outDir /tmp/opencode/b4-functional-vite-output`.
  Temporary override imports the existing config, sets an empty external envDir
  (no project dotenv reads) and external cache/output. Optional-fontaine/external-output
  notices occurred; no dependencies or public build assets were changed.

Phase 8.10 is **Pending**: finish source gaps, then separately authorize database/real
portal and owner acceptance. Existing QA infrastructure blockers remain documented,
not reopened. No containers/services/credentials/DB/migrations/seeds/resets/runner/
preflight/staging/Git publication/deployment. Phase 8.7 landing files are untouched.

### Exact files changed in this functional continuation

Earlier baseline remediation/unrelated dirty files are excluded (42 files):

```text
app/Exceptions/ActorVerificationException.php
app/Http/Controllers/Admin/DocumentController.php
app/Http/Controllers/Admin/MemberAccountController.php
app/Http/Controllers/FolderController.php
app/Http/Controllers/GuestRequestController.php
app/Http/Controllers/Member/DocumentController.php
app/Http/Controllers/Member/RequestController.php
app/Http/Middleware/CaptureActorPassword.php
app/Http/Requests/UpdateMemberAccountRequest.php
app/Services/ActorStepUp.php
app/Services/MemberAccountChanges.php
app/Services/ProtectedAction.php
app/Services/ProtectedActionEvents.php
app/Services/ProtectedDocumentShares.php
app/Support/MemberAssignmentDelta.php
app/Support/ProtectedGrantState.php
bootstrap/app.php
resources/views/admin/_assignment-row.blade.php
resources/views/admin/member-modal.blade.php
resources/views/components/actor-password.blade.php
resources/views/components/documents/folder-menu.blade.php
resources/views/documents/_card.blade.php
resources/views/documents/_detail-modal.blade.php
resources/views/documents/_folder-browser.blade.php
resources/views/documents/_list-row.blade.php
resources/views/guest-requests/_details.blade.php
resources/views/requests/_detail-modal.blade.php
tests/Unit/ActorStepUpTest.php
tests/Unit/MemberAssignmentDeltaTest.php
tests/Unit/ProtectedActionEventsTest.php
tests/Unit/ProtectedGrantStateTest.php
tests/browser/protected-actions-source.test.mjs
tests/browser/protected-actions-ui.mjs
tests/browser/security-audit-source.test.mjs
AGENTS.md
PHASE8_IMPLEMENTATION_RESULTS.md
docs/agents/qa-and-commands.md
docs/agents/security-and-gotchas.md
docs/phase8-b4-action-matrix-proposal.md
docs/phase8-b4-implementation-results.md
docs/phase8-destructive-password-scope.md
docs/phase8-ui-progress.md
```

## Previous — scoped synthetic contacts and direct-Migrator source implemented

6 November 2026. Owner-approved source-only remediation is recorded in
[readiness evidence](phase8-b4-fresh-qa-readiness-evidence.md). Historical migration
calls ContactDirectory::sync() at :23; all migration bytes and normal production
literal/upsert behavior remain unchanged. A narrowly scoped bare-container provider
supplies only four deterministic synthetic/contactable records with reserved-domain
addresses. Application subclasses cannot activate it; isolated processes fail closed
on missing scope or later real-directory fallback, including exceptions/container swaps.

New definitions-only `scripts/qa/fresh-qa-baseline.php` pins all 52 paths/content hashes
in its JSON manifest, rejects dumps/schema-loading state/unapproved or changed paths
before repository writes, and uses the direct native Migrator without application
events. Minimal DB/facade/Eloquent/cache/target wiring is checked. No CLI dispatcher or
execution-authorization issuer exists; source review and trusted launcher integration
remain required, not a generic setup bypass. No historical runner/guard was modified.

Fresh checks: **90 pure PHPUnit / 533 assertions** (27 new / 217 plus 63 existing /
316), **101 Node source/synthetic checks PASS**. Regression-first failures observed;
no application/migration/PDO boot, browser or live execution. Scoped Pint and syntax/
preservation/link checks cover only task scope. The prior source-v3 measurement is
**superseded** by source/test changes; renewed measurement and independent external
runtime/source attestation remain mandatory. Baseline migration digest stays unchanged.

**Fresh QA provisioning NOT ready for execution authorization:** independent review,
minimal launcher/approval/lock integration, concrete private/bootstrap/collector tooling,
image/network facts and staged approvals remain. No containers/DB/credentials/data/
runner/migrations/commits/pushes/deployment. Exact file list and limitations are in the
readiness record and final task report.

## Previous — port review PASS, source digest measured; baseline readiness FINDINGS

5 November 2026. [Non-secret readiness evidence](phase8-b4-fresh-qa-readiness-evidence.md)
records independent PASS for the two-line 3315 amendment, preserved safeguards,
measured source-v3 digest (PHP/Python match, 10,898 files/28 required) and explicit
external reviewer/operator attestation still **PENDING**. This task created no approval
export and changed no source/test/migration. Fresh offline checks: **101 Node; 63 pure
PHPUnit cases / 316 assertions pass**.

All 52 non-ledger migrations were source-reviewed, including relevant direct helpers.
**Baseline FINDINGS:** contact-table creation invokes ContactDirectory::sync(), which
inserts real directory/contact data into an empty schema; this contradicts required
synthetic-only provenance. No data values copied into evidence. A future baseline
driver must also prevent MigrateCommand's automatic schema-dump load despite explicit
paths, isolate cache and disable demo roots. No skipped/applied/edited migrations.

Ordered proposed resource/create/start/local-admin commands with safe placeholders
are documented, but there is a mandatory baseline STOP and missing concrete reviewed
bootstrap/secret/baseline/collector tools. Fresh configuration **FINDINGS**, provisioning
manifest **BLOCKED**. Next approvals: narrow synthetic-data/tool disposition; independent
digest/runtime attestation; exact image/network/private inputs and separately staged
resource/start/account/baseline/handoff/read-only/Batch A authority. No live execution,
historical/3314 access, secrets, runner/preflight, commit/push or deployment.

## Previous — exact port 3315 amendment implemented; source re-review pending

5 November 2026. Authorized source-only change adds **3315**, preserving existing
3306/3311/3312/3313/3314, in exactly two source lines:
`scripts/qa/security-audit-console.php:112` and `tests/TestCase.php:32`. No wildcard,
port range, target override, relaxed host/identity/disposable/handoff/grant/lock/source-v3
or selection guard. Launcher/bootstrap/preflight/reset runner/phpunit.xml unchanged;
no default target change. Prior source-v3 review is not an approval of the amendment;
new source approval/digest and independent re-review required.

`tests/browser/security-audit-qa-source.test.mjs` adds six synthetic regressions. The
initial red run rejected 3315 in both actual helper regex and reflected TestCase list;
the final focused selection passes **101 Node checks (95 preserved + six added)**.
Port acceptance alone never authorizes connection. Cases cover existing ports,
unapproved/noncanonical ports, non-loopback/multiple publication, missing/mismatched
container/expected identity, and static independent endpoint/schema/account/UUID/
handoff/integrity guards. No full guarded context or DB boot was executed.

Pure PHPUnit selection passes **63 cases / 316 assertions** (59 SecurityAuditEventData
plus four DisposableDatabaseGuard cases), explicit no-ini modules, --no-configuration,
vendor autoload, --do-not-cache-result. Two PHP/four shell syntax checks, embedded
Python AST, scoped Pint/Pint --test and git diff --check passed. Exact edited files:
the two PHP files, Node regression file, fresh QA plan, this ledger, Phase 8 progress,
AGENTS.md and docs/agents/qa-and-commands.md. The latter two only refresh the obsolete
port-blocker instructions. Exact-source diff/preservation review confirms no other
implementation change. No old test was weakened, removed or retargeted.

Port compatibility **IMPLEMENTED**; safeguards **PRESERVED**; checks **PASS**; source
review readiness **READY**. Fresh provisioning **STILL NOT AUTHORIZED**. No container,
network, historical/3314 environment, credential/handoff, MySQL, migration, seed, reset,
DB test, runner/preflight, commit/push or deployment operation occurred.

## Previous — fresh QA selected; documentation preparation only

5 November 2026 owner decision supersedes historical recovery without deleting its
evidence or authorizing changes to historical QA. [Fresh QA plan](phase8-b4-fresh-qa-environment-plan.md)
proposes dedicated new container/volume/network/schema/accounts, loopback 3315,
768 MiB/1 CPU/256 pids, pinned mysql:8.0.45 bytes, exact 14-field handoff without UAT
keys, literal escaped grants and separate provisioning/baseline/runner approvals.
No live resources/secrets created and no database operation performed.

**Compatibility finding:** 3315 has no listener at preparation but is rejected by
both helper and TestCase finite allowlists. No source change/bypass made. Separately
approve exact-port source amendment/regressions and independent re-review/new digest
before provisioning. Baseline must include all 52 existing non-ledger migration files,
not a minimal custom schema; manifest/tool/full up()-effects review remains pending.
Fresh design **FINDINGS**, runner **CHANGES REQUIRED**, provisioning **BLOCKED** for
execution; handoff specification **READY**. Database execution **NOT AUTHORIZED**.
Historical resources and 3314 are untouched; old recovery packet is superseded.

## Previous — conditional operator packet; handoff verification blocked

5 November 2026. [Read-only evidence plan](phase8-b4-readonly-environment-evidence-plan.md)
created from existing evidence, without repeat source review or environment discovery.
Presence-only check confirms UIM_QA_SECRET_DIR and approved handoff digest unavailable;
that verification portion stopped without private path access. Operator must privately
select the existing directory, supply independent provenance/identity and arrange
authorized redacted shape/integrity attestation. Actual handoff schema **UNKNOWN**.

The plan gives historical/required/security-impact/minimum-correction comparisons,
exact proposed full-ID resource update/start, fixed read-only SQL/metadata templates,
account/identity placeholders, private evidence/redaction and independent approval
stages. No verified SELECT-only account or collector implementation is claimed.
Resource compatibility **CHANGES REQUIRED**; collector **BLOCKED** pending private
facts and concrete implementation review. Source-v3 independent PASS unchanged;
guarded MySQL execution **STILL NOT AUTHORIZED**. Only three documentation files
changed. No private reads, service/DB operation, runner/preflight, correction, 3314
access or publication occurred.

## Previous — existing-environment reconciliation refreshed after source PASS

5 November 2026. [Recovery report](phase8-b4-existing-qa-environment-recovery.md)
refreshed in place. Selected Docker/volume/hand-off metadata, listener and process-name
inspection confirms the existing historical 3313 target and volume remain present,
matching the recorded ID; service stopped, no listener, no required resource limits.
Existing handoff FOUND by owner/mode/type metadata only, not content/provenance-
validated. All 18 operator/evidence fields, handoff override and disposable marker
remain absent here. Lock directory/file absent; no lock acquired or created.

Source-v3 independent review is **PASS**, not pending; F1 resolved in source.
Compatibility remains **CHANGES REQUIRED** (confirmed resource-limit mismatch,
possible handoff-key/grant incompatibilities). No replacement/substitution approved.
Next: privately select/attest the existing target/handoff, separately approve mismatch
disposition/service start and an exact read-only evidence collector. No QA runner or
preflight can collect missing evidence. DB baseline/grants/UUID/account remain
unverified. Guarded MySQL execution **STILL NOT AUTHORIZED**. Only three docs changed;
no runtime/scripts, services, credentials or database state changed.

## Previous — final source-v3 independent review PASS; environment gates remain

5 November 2026. [Final independent source review](phase8-b4-qa-runner-independent-review.md)
re-inspected current startup, grant parsing, full source-v3 closure and pre-migration/
PHPUnit ordering. **Startup PASS; grants PASS; fingerprint PASS; runner source safety
PASS** within the declared trusted clean OS/runtime/immutable-source boundary. The
actual extensionless PHPUnit entry is required/hashed before mutation/loading; F1
is closed in source. Independent Python/PHP calculations matched 10,898 file hashes,
28 required paths and the deterministic fingerprint formula; no approval was issued.

Fresh unchanged checks: **95 Node checks; 59 pure PHPUnit / 310 assertions pass**;
five PHP/four shell syntax checks and embedded-Python AST passed. Implementation/tests
were not modified; restrictive down() is unchanged. Remaining dynamic-include/OS trust,
whole-chain startup/lock/FD/timeout/handoff/expiry coverage and live MySQL assumptions
are explicit in the review, not acceptance from offline tests.

Recommendation: **READY FOR ENVIRONMENT VERIFICATION**, meaning ready to request an
exact separately approved read-only collector/private operator-evidence workflow,
not ready to launch a stopped service or runner. The recovery report's service/resource
mismatch, possible handoff-shape incompatibility, unvalidated protected handoff and
missing live target/baseline/grant evidence remain. Protected handoff **BLOCKED**;
guarded MySQL execution **NOT AUTHORIZED**. No runner/wrapper/preflight, application/
database boot, Docker/secret access or DB operation occurred. Only three review/status
documents changed. Do not substitute the 3314 service or create a replacement.

## Previous — existing QA environment rediscovered; recovery requires approval

5 November 2026. [Recovery/reconciliation report](phase8-b4-existing-qa-environment-recovery.md):
historical `uim-mysql-unified-qa` and volume FOUND with the documented exact ID and
configured 127.0.0.1:3313 binding. It is stopped; no 3313 listener. Mount-derived
handoff FOUND by owner/mode/type metadata only; no credential contents or private
location disclosed. Operator selector and 17 other required operator/evidence fields
are absent. Live schema/account/UUID/grants/baseline remain UNVERIFIED.

Old/new compatibility **CHANGES REQUIRED**: historical container lacks Batch A's
required resource limits; resume provisioning can emit UAT keys rejected by the
strict handoff parser; actual handoff keys/grants are uninspected. A stopped 3314
container has matching resource limits but is not an authorized substitute. No
replacement, start/update, runner/preflight or DB access performed. Source-v3 F1
correction is present; independent review **PENDING**. Next: private operator target/
handoff selection, independent source review and separately approved mismatch
disposition/service-start/read-only evidence collection. Guarded execution remains
**NOT AUTHORIZED**. Only the recovery report and two status documents changed.

## Previous — PHPUnit executable gap remediated; independent review pending

5 November 2026. **Source remediation only: ready for independent review, not guarded
MySQL execution.** This overlay supersedes the open F1 implementation status below;
it is not an independent acceptance of its own correction. The prior review remains
the historical evidence for the defect.

### Root cause and correction

The Composer proxy `vendor/bin/phpunit:122` includes the extensionless executable
`vendor/phpunit/phpunit/phpunit`. Direct inspection and a pre-edit pure probe confirmed
proxy_hashed=true, entry_hashed=false under source-v2. Extension filtering omitted the
entry and post-load checking could only reject it after execution, potentially after
the ledger migration. No real vendor file was modified to reproduce the defect.

`scripts/qa/security-audit-bootstrap.php` now explicitly requires that actual entry in
addition to the proxy and artisan. Its **source-v3** inventory hashes **every regular
file** under the existing approved roots (app, bootstrap, config, database, resources,
routes, scripts/qa, tests, vendor), without filename-extension or execute-bit filtering.
Composer/autoload files, vendor entrypoints, extensionless package files and arbitrary
extensions are all covered. The inspected current inventory is **10,898 files with
28 required files**. No new dependency or top-level directory was added.

Missing required entries, redirected paths, symlinks (including parent directories),
noncanonical roots, unsupported special files and unreadable/failed hashes refuse
the operation. Stat/realpath caches are cleared on revalidation. Misplaced private
input names (.env variants, credentials.env variants, .auth or storage paths) are
refused before reading, not silently excluded or hashed. Private storage and the
protected handoff remain outside the source roots. Delimiter control characters in
inventory paths are rejected. Synthetic tests use only empty/inert temporary fixtures.

Contract: SHA-256 over `uim-qa-source-v3\n`, then bytewise sorted relative path, NUL,
content SHA-256 and newline for each entry. **All v2/older approvals are obsolete.**
`assertSourceSnapshot()` requires exact current path/content equality with the pinned
approved map; additions, removals and changes fail. A changed cache/asset under these
roots also invalidates approval deliberately: prepare a reviewed immutable tree first,
not new exclusion rules. The generated runtime packages/services literal-data exception
and included-file monitor are retained unchanged.

### Pre-migration and pre-executable ordering

1. The externally trusted clean launcher starts privileged Bash and absolute isolated
   Python; inherited interpreter controls and conflicting options are refused.
2. After validating approval-field syntax, Python runs the fixed no-ini PHP wrapper's
   new **integrity-only** dispatch with a minimal explicit environment, suppressed
   output and a 60-second timeout. It checks startup and the approved full source-v3
   digest, then exits **before Composer/Laravel/PDO, handoff access or lock/runtime
   creation**. Failure/timeout refuses the outer launch. It is not a prerequisite
   collector, approval generator or DB-preflight bypass.
3. Existing protected handoff checks/data-only parsing and independent identity-field
   comparisons remain in place. The shared exclusive nonblocking QA lock is acquired
   before the helper and **before any live target/baseline check**, not moved later
   to follow the user's numbered inspection list.
4. The ordinary isolated helper bootstrap independently rechecks startup and source
   before Composer; locked context, target/container/configuration, effective grants
   and the reviewed existing baseline are checked under that lock as before.
5. Immediately before constructing/dispatching the sole migration, the helper calls
   `verifySources()` to revalidate the **whole** approved map and included sources.
   A missing/changed executable cannot be deferred to the test phase.
6. Child-command dispatch also revalidates the full map. The fixed PHPUnit child has
   its own pre-autoload approval gate and repeats full verification immediately before
   requiring its Composer proxy. Both proxy and actual executable bytes were already
   required/hashed; arbitrary test paths/CLI options remain unavailable.

Thus the known entry is checked before mutation and before loading, not merely by a
shutdown monitor. No target, baseline, grant, lock, fixed migration/two-file/22-case,
non-reset or migration-down guard was removed. Both modes still write synthetic test
rows; verify-existing is not read-only. Restrictive down() remains byte-identical.

### Regression and source-only verification evidence

**95 Node checks pass (78 preserved + 17 new).** The first nine selected regressions
failed against the old implementation: unchanged fingerprints after executable edits,
missing/redirected entry accepted, unfamiliar executable omissions, absent full-map
revalidation and ordering gates, and the actual include-closure rejection. Subsequent
full runs pass. No previous test assertion was weakened or removed.

The new tests independently name the actual entry rather than deriving the closure
only from REQUIRED. They cover changed bytes, removal, path relocation, identical-byte
symlink/parent redirection, other extensionless/unfamiliar-extension files, additions
against approval, refusal before a synthetic include/effect, deterministic creation/
map order, real proxy+entry membership without executing either, other required
entrypoint removal, unchanged snapshots, FIFO/private-input refusal and ordinary PHP
drift. Source-order assertions cover the pre-handoff integrity-only exit, lock-before-
helper order, baseline-before-revalidation-before-migrate and verification-before-
PHPUnit include. These are offline evidence, not a launched full-chain runtime proof.
Existing CHECK-comparator, grant-parser and startup regressions remain passing.

**59 pure PHPUnit tests / 310 assertions pass** under the explicit no-ini/module
profile with --no-configuration, vendor autoload and --do-not-cache-result. Only
`tests/Unit/SecurityAuditEventDataTest.php` ran; no application, PDO or Feature boot.
Two PHP syntax checks, four shell syntax checks, embedded-Python AST, scoped Pint
and Pint --test passed. The complete ten-file scoped diff was inspected. Final checks
confirmed ten intended edits, ten unchanged snapshotted source/test/vendor files,
unchanged grant/CHECK/context and handoff/lock blocks, five documents / 50 local links,
whitespace and git diff --check.

### Exact remediation files

- `scripts/qa/security-audit-bootstrap.php`
- `scripts/qa/security-audit-console.php`
- `scripts/qa/security-audit-php.sh`
- `scripts/qa/test-security-audit.sh`
- `tests/browser/security-audit-qa-source.test.mjs`
- `docs/phase8-b4-qa-runner-independent-review.md`
- `docs/phase8-b4-implementation-results.md`
- `docs/phase8-ui-progress.md`
- `AGENTS.md` and `docs/agents/qa-and-commands.md` (source-v3 contract references).

### Remaining trust assumptions and approval boundary

All regular source bytes in these roots are now pinned, including other vendor/bin
tools (not invoked by this runner). Host Bash/Python/PHP, compiled/native extensions,
shared libraries and external utilities/Docker remain outside this repository hash
and need independent trusted-runtime evidence. Early bootstrap/wrapper code necessarily
relies on that trusted initial launcher/immutable installation before self-validation.
This is not a PHP include/eval sandbox: unreviewed dynamic code and same-UID/root races
are not made safe by repeated hashes; included-file checks remain post-load defense.
Immutable reviewed source and absence of competing source writers are mandatory.

No runner, wrapper dispatch, integrity-only subprocess, preflight, protected handoff
read, DB connection, migration/reset/seed, Feature test, privilege/credential change,
Batch B/C, commit/push or deployment occurred. The new dispatch was inspected, not
launched. Existing pure tests and generic synthetic probes are the only execution.

Next: independent source review of this revised boundary and ordering. Protected
handoff, immutable runtime/source, exact target, approved synthetic baseline/effective
grants/partial_revokes/CHECK rendering, live lock/FD/timeout/recovery evidence and a
separately approved read-only collection method remain unverified. Only after those
gates may a fresh exact-target short-lived runner approval be considered. **Guarded
MySQL execution is STILL BLOCKED. Stop after source remediation and verification.**

## Previous — final remediation review: startup/grants PASS; fingerprint FINDINGS

5 November 2026. The fresh [independent review](phase8-b4-qa-runner-independent-review.md)
supersedes the earlier source-remediation readiness assessment below. **Further source
fixes are required before protected environment verification.** Startup isolation and
restricted literal-schema grant parsing pass within their documented OS/runtime and
server-mode trust boundaries. Fingerprint coverage and runner source safety have a
blocking finding: the extensionless `vendor/phpunit/phpunit/phpunit` is omitted by
`SecurityAuditRuntime::sourceManifest()`, although the hashed Composer proxy includes it.

Pure probes confirmed the current manifest omits the actual entry and assertIncluded
rejects it. An inert temporary tree showed entry modification/removal do not change
the digest. Post-load checking cannot attest that entry before execution; a legitimate
test child will be refused, potentially after the ledger migration has committed.
No source/test fix or bypass was made. Next approval: targeted closure/required-entry
remediation and permanent regressions, then another independent source review.

Fresh evidence: **78 Node checks pass; 59 pure PHPUnit cases / 310 assertions pass**;
12 extra synthetic adversarial grants rejected; five PHP/four shell syntax checks and
embedded-Python AST passed. These passing tests miss the proxy's extensionless target;
they do not establish full runner acceptance. Fourteen snapshotted source/test/guide
files, including migration down(), remain byte-identical. Only the three requested
review/status documents changed. No runner, preflight, app boot, handoff access, DB,
migration, seed or privilege operation occurred. Protected handoff **BLOCKED**;
guarded MySQL execution **NOT AUTHORIZED**. Source fixes must precede separately
approved read-only environment verification; neither runner mode is a read-only collector.

## Previous — R1/R2/R3 remediation implemented; source review only

5 November 2026. **All three reported findings are remediated in source for the
supported QA launch contract; ready for another independent source review, NOT a
guarded MySQL run.** No runner, preflight, application bootstrap, MySQL, handoff read,
migration, seed, privilege change or protected-route integration was executed.

| Finding | Source result | Remaining boundary |
|---|---|---|
| A. Interpreter startup isolation | **FIXED** for the supported privileged/isolated entry chain | OS loader, binaries, libraries and the initial trusted launcher must be independently pinned; application code cannot undo earlier hostile loader execution. |
| B. MySQL grant parsing | **FIXED** | Actual grants and partial_revokes value/representation remain unverified; no privileges changed. |
| C. Source fingerprint coverage | **FIXED** for the declared source inventory plus explicit included-file boundary | Not an execution sandbox; native runtime and same-UID/root compromise remain outside the source hash. |
| D. Regression checks | **PASS** | Database-independent evidence only. |
| E. Independent source review readiness | **READY** | New source/profile and fingerprint contract require independent approval. |
| F. Guarded MySQL execution | **STILL BLOCKED** | Protected handoff, independent identity/baseline/grant/rendering/lock/transaction evidence and exact execution approval remain absent or unverified. |

### R1 — root cause, correction and startup order

Earlier bootstrap used inherited PATH/Python startup settings before sanitizing the
PHP child. Raw PHP also inherited system ini configuration in the helper/preflight/
PHPUnit chain. An application-level ini_set cannot stop auto-prepend or extension
initialization that has already happened.

The supported entry is now **/bin/bash -p** (also the shebang); ordinary bash entry
is refused, not silently re-executed. ROOT uses builtins, PATH is fixed, Python is
absolute `/usr/bin/python3 -I`, and interpreter/loader-control environment names are
rejected before the protected handoff is accessed. The allowlisted child environment
is retained. BASH_ENV/exported-function startup is ignored by privileged Bash;
Python's isolated mode ignores user module paths and user-site startup.

Every QA PHP process uses `scripts/qa/security-audit-php.sh`, whose only dispatches
are helper plus one literal mode, preflight, or tests. It allows no user -c/-d/-z
options. `/usr/bin/php -n` ignores loaded/scanned ini files; fixed startup options
clear auto-prepend/append and disable CLI opcache/JIT. Explicit system bcmath, curl,
iconv, intl and pdo_mysql modules retain required functionality. The profile validates
the compiled-extension set observed on this PHP 8.5.11 host plus these modules; it
does not hide a missing PDO driver to obtain a pass. No PHP configuration was edited.

`scripts/qa/security-audit-bootstrap.php` checks startup and the approved source-v2
digest **before Composer, Laravel or PHPUnit loads**. It verifies included sources
after autoload, after application boot, through the test query hook and at shutdown.
The PHPUnit entry itself is required only after this gate. Direct helper CLI entry
is refused. The preflight script retains every original shell/config/target check;
only the explicit Batch A branch delegates to this stronger isolated identity/grant
verifier. The default reset runner and default preflight path are unchanged.

### R2 — exact literal database-grant interpretation

The parser no longer removes backslashes/backticks globally. The live identity check
requires SELECT @@GLOBAL.partial_revokes to be exactly 0 or 1 before interpretation:

- OFF: accept only the exact backtick-quoted schema with **every underscore escaped**.
  Unescaped/partly escaped underscores and any percent pattern are refused.
- ON: accept only the exact unescaped literal schema, quoted or legal unquoted;
  ambiguous backslash forms are refused rather than guessed equivalent.
- Unsupported quoting/escapes, account syntax, privileges, duplicate privileges,
  mixed ALL representations, role/global/other-schema grants and GRANT OPTION fail
  closed. Global USAGE remains the only accepted global grant.

The old positive fixture was corrected to use an escaped literal schema; its complete
capability assertions and negative checks remain. The generic Tests\\TestCase grant
guard was not weakened/changed; this branch additionally requires the strict verifier.
Schema-owner capabilities still do not establish deployment append-only restrictions.

### R3 — source fingerprint v2 and dynamically loaded dependencies

The selected-file hash is replaced by a deterministic content inventory across app,
bootstrap, config, database, resources, routes, scripts/qa, tests and vendor. It covers
PHP/PHAR/inc/stub source, dependency JSON, QA shell/Python/JS and vendor entry scripts.
Composer metadata/autoload maps and executable archives are included, not merely
composer.lock. Twenty-seven required entry/boot/configuration files and all required
roots must exist; symlinks are rejected. The current inventory contains **10,275 files**.

Contract: SHA-256 over `uim-qa-source-v2\n`, followed by bytewise sorted relative path,
NUL, content SHA-256, newline for every entry. Added/removed/modified inventory files
change the digest. Runtime checks refuse any included file outside the approved
inventory or whose bytes changed; PHAR members bind to their hashed backing archive.
Unexpected unsupported dependency paths are rejected, not silently excluded.

Only the fresh private runtime's packages.php/services.php are derived PHP exceptions:
they must be owned mode-600 regular files containing **literal returned array data**,
not executable PHP. Existing derived manifests are inspected before app boot; included
manifests are checked again. No ordinary .env, private storage, credential or database
dump is read or fingerprinted. Review must approve this source-v2 trust boundary and
the new bootstrap/wrapper; all earlier source digests are obsolete.

This is inventory/integrity verification, not interception of arbitrary PHP require,
eval or raw PDO. An unexpected include can be detected after loading, not magically
undone. Independently reviewed immutable source and trusted input/OS boundaries are
still mandatory. Root/same-user replacement races and malicious system interpreters,
native extensions/shared libraries or compiled code are not solved by a PHP hash.

### Exact files changed in this remediation

1. `scripts/qa/test-security-audit.sh`
2. `scripts/qa/security-audit-php.sh` — new fixed isolated PHP wrapper.
3. `scripts/qa/security-audit-bootstrap.php` — new pre-autoload/runtime/source gate.
4. `scripts/qa/security-audit-console.php`
5. `scripts/qa/preflight.sh` — explicit Batch A branch only.
6. `tests/browser/security-audit-qa-source.test.mjs`
7. `docs/phase8-b4-qa-runner-independent-review.md`
8. `docs/phase8-b4-implementation-results.md`
9. `docs/phase8-ui-progress.md`
10. `AGENTS.md`
11. `docs/agents/qa-and-commands.md`

### Verification and preserved controls

Database-independent tests pass **78 Node checks (48 previous + 30 added)** and
**59 pure PHPUnit cases / 310 assertions**. New regressions cover 18 unsafe startup
environment names, generic privileged-Bash/isolated-Python startup probes, synthetic
ini/prepend/append/extension injection, an extra loaded extension, 19 grant forms,
invalid modes/privileges, changed/missing/added boot dependencies, unexpected/modified
included sources, full current inventory and executable generated-manifest rejection.
All previous CHECK comparator cases pass unchanged. A development-only JS assertion
syntax typo was corrected before the first combined passing run; no assertion was
removed or relaxed to accept unsafe behavior.

Commands: the existing focused Node selection; PHP -n -l on both changed PHP files;
bash -n on the main runner, new PHP wrapper, preflight and unchanged reset runner;
embedded-Python ast.parse; scoped Pint/Pint --test on both PHP files; git diff --check.
The pure PHPUnit selection used `--no-configuration --bootstrap vendor/autoload.php
tests/Unit/SecurityAuditEventDataTest.php` under the explicit -n/module profile, not
the QA runner. Only inert temporary startup/source fixtures were created and removed
under /tmp/opencode. No QA launcher/runner/preflight or DB-backed test was executed.

Handoff provenance/permissions, target identity/configuration, disposable marker,
schema baseline, strict CHECK comparison, shared-lock namespace/FD protocol, sole
migration/two-Feature-file allowlists, existing default setup and migration down
remain enforced. No credentials, privileges, ledger/Feature source or reset runner
were changed. Real MySQL grant rendering/mode, CHECK rendering, migration behavior,
full-chain FD inheritance, runtime budgets and DML/schema-refusal acceptance remain
NOT RUN. Failures retain evidence; no automatic retry, setup, cleanup or disposal.

Final preservation review confirms nine intended existing-file edits plus the two
new QA files. The reset runner, TestCase, both Feature files and ledger migration
remain byte-identical; removing the new opt-in branch leaves preflight byte-identical,
and the entire CHECK comparator block is unchanged. The complete six-file QA/test
diff was inspected. Five changed documents / 46 local links, whitespace and
git diff --check passed. Scoped Pint --test and final 78-case Node rerun passed.

### Future entry contract — not execution authority

After another independent source review, protected handoff and fresh independent
target/baseline/source/grant/runtime evidence, separately approve one exact invocation:

```sh
UIM_QA_ALLOW_SECURITY_AUDIT_NON_RESET=1 \
UIM_QA_ALLOW_MIGRATIONS=1 UIM_QA_ALLOW_TESTS=1 \
/bin/bash -p scripts/qa/test-security-audit.sh apply-and-test
```

Verification-only requires its own already-applied-baseline approval and uses the same
privileged entry with verify-existing and no migration flag. It is **not read-only**.
Historical bare bash/direct PHP helper examples are superseded; do not use them.
The OS supervisor must provide a trusted clean launch before Bash/Python/PHP start:
dynamic-loader variables can act before any script guard, and an unsafe outer shell
may already have processed BASH_ENV. No wrapper can retroactively repair that.
The fixed host PHP binary/module profile and immutable checkout must be reviewed;
other distributions/extension layouts fail closed rather than accepting guessed paths.

**Stop after source remediation. Guarded MySQL execution remains blocked.**

## Previous — independent corrected-runner review: comparator PASS; runner FINDINGS

See [the independent review](phase8-b4-qa-runner-independent-review.md). Current
source was re-inspected without implementation/test changes. The fixed-expression
CHECK comparator passes its narrow source review; unchanged guards pass 48 checks,
and 13 additional synthetic adversarial inputs were rejected without app/DB boot.

Runner review identifies conditional medium findings: inherited interpreter/startup
environment precedes child isolation; grant normalization conflates escaped and
wildcard schema underscores (both forms accepted in a pure probe); selected-file
source fingerprint omits some boot-loaded PHP. These need reviewed disposition,
not assumptions or bypasses. No host compromise or actual excessive grant was shown.
Handoff/target/baseline/grants/rendering/live-lock/transaction evidence remains
unverified. **Not ready for guarded execution approval.** No runner/preflight/DB
operation, credential read, source/test change or execution-approval request.
Verification: five PHP syntax checks, three shell syntax checks and embedded-Python
parse passed; 17 reviewed source/test/boot files remain byte-identical. Three review/
status documents / 37 local links, required report sections and git diff --check pass.

## Previous — Phase 8.9 CHECK comparator corrected; independent review still required

5 November 2026. Narrow source correction only. **The reported comparator defect
is fixed in source and ready for another independent source review, not execution.**
Protected handoff, independent target/baseline/grant evidence and end-to-end shared-lock
verification remain blocked/unverified as recorded in the pre-execution review.
No runner, preflight, app boot, handoff/credential read or database operation occurred.

### Root cause and exact correction

The old normalizeCheck removed literal suffixes, all parentheses and whitespace,
then lowercased the whole expression. It could conflate different values and AND/OR
groupings. The regression was reproduced on current source before implementation:
both previously distinct expression pairs compared equal and the new guard failed.

`scripts/qa/security-audit-console.php` now compares bounded lexical token sequences
against **only the 15 approved migration CHECK expressions by exact constraint name**:

- Literal bytes/case/suffixes, numeric spelling, operators, token boundaries and every
  parenthesis remain intact. No expression rewriting or SQL-equivalence inference.
- Only whitespace between tokens, recognized keyword/builtin-function case and optional
  backticks around the known lowercase column identifiers are normalized. Quoted
  literals are never processed as identifiers or keywords.
- Unknown identifiers/functions, comments, escapes, charset introducers, collations,
  statement delimiters, malformed/unbalanced input and unapproved expression sequences
  fail closed. Input bytes/token count/nesting are bounded. This is a lexical matcher
  for fixed approved source, not a general-purpose SQL parser or algebra evaluator.
- assertChecks requires the exact full name set and exact approved token sequence for
  every clause; missing/extra/renamed/non-string clauses fail. Expected source and live
  metadata reject duplicate names before map assignment. The existing ENFORCED=YES
  gate remains, and ledgerSchema calls this same tested pure comparison.

All handoff/identity/grants/shared-lock/disposable-marker/baseline checks, migration/test
allowlists, reset runner, Feature setup and restrictive migration down are unchanged.

### Exact files changed

1. `scripts/qa/security-audit-console.php` — approved-expression comparison and its
   expected-source/live-metadata call sites only.
2. `tests/browser/security-audit-qa-source.test.mjs` — 33 added comparator/source
   regression tests; existing assertions preserved.
3. `docs/phase8-b4-implementation-results.md` — this correction/evidence record.
4. `docs/phase8-ui-progress.md` — continuation/readiness status.
5. `docs/phase8-b4-preexecution-review.md` — correction overlay; original finding kept.
6. `PHASE8_IMPLEMENTATION_RESULTS.md` — current Phase 8 status pointer.

### Regression and verification record

Added coverage accepts the complete approved nested expressions, reversed name-map
order, whitespace/newline/tab changes, recognized keyword/function case and optional
identifier backticks. Negative coverage includes both prior collision patterns, real
approved-clause AND/OR regroupings, nested/extra parentheses, changed strings/case/
suffixes/numbers/bounds/operators, token splitting, missing/extra/renamed clauses,
unsupported SQL, and malformed/empty/incomplete input. The schema-call-site guard
ensures ENFORCED validation still precedes the pure exact-set comparator.

Commands (database independent):

```sh
node --test --test-name-pattern='original regressions' tests/browser/security-audit-qa-source.test.mjs
node --test tests/browser/security-audit-qa-source.test.mjs tests/browser/security-audit-source.test.mjs
php -l scripts/qa/security-audit-console.php
vendor/bin/pint scripts/qa/security-audit-console.php
vendor/bin/pint --test scripts/qa/security-audit-console.php
bash -n scripts/qa/test-security-audit.sh
bash -n scripts/qa/preflight.sh
bash -n scripts/qa/test-phpunit.sh
git diff --check
```

The focused regression failed before the fix (both collisions true); the corrected
combined selection passes **48 tests: 33 new + 15 existing**. PHP syntax and scoped
Pint pass; three shell syntax checks and embedded-Python AST parsing pass without
executing script bodies. Full scoped source diff inspected. Earlier pure PHPUnit
59/310 results are historical and were not rerun for this isolated comparator change.
Preservation checks confirm exactly the six listed files changed; seven guarded
runner/setup/migration files and all helper code outside CHECK extraction/comparison/
call site remain byte-identical. Every original source-test line/assertion remains
in order. Four documentation files / 49 local links and git diff --check pass.

### Remaining limits and next boundary

This matcher deliberately rejects unverified renderings, including charset introducers,
operator aliases and added/removed parentheses even if someone suspects equivalence.
Actual MySQL CHECK_CLAUSE rendering has **not** been observed in this task. A legitimate
server-rendered clause may fail closed; obtain exact-version evidence and a separately
reviewed, semantics-preserving explicit rendering allowance rather than loosening the
matcher or bypassing schema checks. No live schema acceptance is claimed.

Source changes invalidate any prior source-fingerprint approval; an independent
review must bind the new helper/test source. Handoff identity/provenance, disposable
isolation, approved existing baseline and migration history, effective grants, actual
shared-lock inheritance and separate execution approval remain unverified. No new
read-only collector, SQL query, Feature run, migration, B/C work or publication is
authorized. **Source-ready for independent review only; database execution BLOCKED.**

## Previous — Phase 8.9 independent pre-execution review BLOCKED

The [pre-execution review](phase8-b4-preexecution-review.md) supersedes conditional
runner readiness below for execution approval. Current presence-only inspection
found the protected selector and all 25 selected independent target/approval/config
fields absent. No handoff search/read, preflight, Docker/app/DB operation or runner
launch occurred. Effective identity, baseline, grants and lock behavior remain unverified.

Independent source review also reproduced two CHECK-normalization collisions in
security-audit-console.php:307–311 without app boot/DB access: quoted-value suffixes
and logical grouping are discarded, so different constraints compare equal.
**Runner safety is BLOCKED pending separately authorized source correction/review**;
no Batch A implementation was modified. Exact future templates, write/residue scope,
read-only-versus-DB boundaries and A–I decisions are in the review. No database
execution approval is requested while these blockers remain.

Fresh offline checks: 15 Node source/helper checks, six PHP syntax checks, three
shell syntax checks and embedded-Python AST parsing passed. Two synthetic normalizer
collisions reproduced. Ten reviewed implementation files remain byte-identical;
four review/status documents / 46 local links and git diff --check passed. Earlier
59/310 pure PHPUnit results were not rerun in this inspection. No credentials read.

## Previous — guarded non-reset runner implemented; source validation only

5 November 2026. The user approved the proposal's exact six-file source scope,
database-independent checks and associated documentation. **Ready for separately
authorized guarded first execution once the protected handoff and independent
operator approvals below exist. NOT a live QA pass or Batch A security acceptance.**
The runner was not launched, even in refusal mode. No database, Docker inspection,
preflight connection, migration, reset, seed, credential or grant operation ran.

### Exact changes in this pass

Source (six files):

1. `scripts/qa/test-security-audit.sh` (new): explicit apply-and-test/verify-existing
   dispatch; parse private handoff as data, reject conflicts, verify provenance,
   isolate child environment, acquire the existing runner's shared nonblocking lock.
2. `scripts/qa/security-audit-console.php` (new): constrained QA helper; validate
   inherited lock/approval/source and migration digests, read-only container/live
   identity/grants/baseline checks, exact migration, fixed two-file PHPUnit command,
   schema/count postflight and private evidence. Include-only pure functions do not
   boot the application or connect; only guarded CLI dispatch may execute the path.
3. `tests/TestCase.php`: for exactly the two approved classes, validated opt-in,
   inherited lock and testing-phase state, boot without project environment files
   and skip only FolderProvisioner. Initialize framework trait bookkeeping and reject
   reset/migration/cached-state/outer-transaction traits. All existing config, target,
   live identity and grant checks and other suites' default folder setup remain.
   New auditUser helper creates run-unique synthetic fixtures and tracks their IDs.
4. `tests/Feature/SecurityAuditTest.php`: retain original eight cases; add six cases
   covering two-event commit/joint rollback, no-transaction refusal, failed domain
   write rollback, prohibited-payload rollback, bounded JSON/UTC microsecond round
   trip and indexed EXPLAIN, and direct down refusal with no SQL/schema/marker change.
5. `tests/Feature/SecurityAuditPolicyTest.php`: add external executive VP and actual
   committee-officer title cases; keep canonical/Legacy/member/stale-demotion/guest
   coverage. Uses only newly created fixtures, no assignment provisioning.
6. `tests/browser/security-audit-qa-source.test.mjs` (new): no-DB source and pure-helper
   positive/negative guards. It never launches the runner/CLI, boots Laravel, reads
   handoff credentials or invokes Feature tests.

Documentation (seven files): this report; `docs/phase8-b4-non-reset-qa-proposal.md`;
`docs/phase8-ui-progress.md`; `PHASE8_IMPLEMENTATION_RESULTS.md`; `AGENTS.md`;
`docs/QA_UNIFIED_ENVIRONMENT.md`; `docs/agents/qa-and-commands.md`.
Unrelated dirty work is preserved. Existing reset runner, preflight, phpunit.xml,
ledger migration/down, policies, writer and application routes are unchanged.

### Preserved and added gates

- Same mysql/loopback/port/schema SHA-256 lock namespace, owner/mode/link checks,
  no-follow openat traversal, inherited FD through every child and independent
  contention probe; no lock unlink or retries. All children/evidence remain locked.
- Handoff directory 700/file 600, no symlinks or pending provisioning, stable read,
  independently approved file SHA-256, strict raw key=value parser, no shell sourcing,
  no xtrace/password arguments/Docker environment output. Browser passwords are not
  imported. Missing or conflicting inherited settings fail closed.
- Fresh private runtime/cache/view/log paths, array cache/session/mail, disabled
  telemetry/browser-check routes; no ordinary .env or project phpunit.xml fallback.
- Existing unchanged preflight plus exact Docker ID/image/volume/binding/resources,
  CURRENT_USER/schema/version/UUID/current-role/strict-mode/UTC/schema-visibility and
  schema-only grants. Reports capability booleans, not raw grant statements.
- Independent approved existing-baseline digest, every local migration already
  recorded except the one allowed pending ledger migration; InnoDB tables, no
  triggers/events, required Users columns and nonempty repository. Never bootstrap
  an empty/missing baseline. Verify-existing requires matching ledger and marker.
- Sole migration allowed; afterwards require exactly one new marker and ledger
  table, all previous markers and unrelated schema/counts unchanged. Verify exact
  ledger columns, nullability/defaults/collations, indexes and enforced CHECKs.
- Test query boundary permits new run-namespaced Users, tracked-ID-only User
  updates/deletion, ledger inserts and reads; refuses unrelated writes, ledger
  UPDATE/DELETE and DDL. No outer test transaction or cleanup. Fixed selection
  expects 22 future cases with both approved classes, no failures/errors/skips.
- Console/SQL failures stay in mode-600 evidence inside a mode-700 runtime; stdout
  exposes only summary counts/capabilities. Stop on partial failure; never repair,
  down, retry, switch modes or delete evidence automatically.

### Source-only validation

The initial new-file existence guard failed as expected before implementation.
Static assertion corrections during development distinguished forbidden fixture
execution from explicit flag rejection, and a fixed migration constant from its
derived filename. Source review also corrected the expected one-row migrations
bookkeeping delta. Final checks and preservation results are recorded below.

Commands used (not execution permission):

```sh
node --test tests/browser/security-audit-qa-source.test.mjs tests/browser/security-audit-source.test.mjs
vendor/bin/phpunit --no-configuration --bootstrap vendor/autoload.php tests/Unit/SecurityAuditEventDataTest.php
vendor/bin/pint scripts/qa/security-audit-console.php tests/TestCase.php tests/Feature/SecurityAuditTest.php tests/Feature/SecurityAuditPolicyTest.php
vendor/bin/pint --test scripts/qa/security-audit-console.php tests/TestCase.php tests/Feature/SecurityAuditTest.php tests/Feature/SecurityAuditPolicyTest.php
```

Also PHP -l on the four changed PHP files and unchanged migration, bash -n on
the new/existing runner and preflight, Python AST parsing of the embedded launcher
(no execution), full scoped diff review, documentation links and git diff --check.
No build, browser, DB-backed PHPUnit or full suite was run.

Final results: **59 pure PHPUnit cases / 310 assertions; 15 Node checks (10 new,
5 existing); 5 PHP syntax checks; 3 shell syntax checks; embedded Python syntax;
scoped Pint --test; 7 documents / 56 local links; git diff --check — PASS.**
External preservation baseline: **777 of 787 files unchanged**; the other ten are
the three existing test files and seven approved documentation files. Three new
source files complete the 13-file change manifest. Full six-file source diff was
reviewed; no unrelated baseline changes were found. These are source-only results.

### Required protected handoff and separate execution approval

Use the proposal's handoff fields and privately supplied UIM_QA_SECRET_DIR. This
implementation additionally requires independently reviewed environment fields:

- UIM_QA_EXPECTED_CONTAINER_ID, UIM_QA_EXPECTED_IMAGE, UIM_QA_EXPECTED_VOLUME,
  UIM_QA_EXPECTED_CURRENT_USER, UIM_QA_EXPECTED_PORT, UIM_QA_EXPECTED_SERVER_UUID,
  UIM_QA_EXPECTED_MYSQL_VERSION, UIM_QA_EXPECTED_PHPUNIT_DB and
  UIM_QA_EXPECTED_PHPUNIT_USERNAME. Image must equal mysql:<exact handoff version>;
  current expected environment remains mysql:8.0.45, not a newly provisioned service.
- UIM_QA_APPROVED_HANDOFF_SHA256, UIM_QA_APPROVED_BASELINE_SHA256,
  UIM_QA_APPROVED_MIGRATION_SHA256 and UIM_QA_APPROVED_SOURCE_SHA256. Approval must
  come from independent review, not accepting whatever this target reports.
  sourceFingerprint hashes sorted relative file paths, NUL, file SHA-256, newline;
  baselineFingerprint hashes ordered JSON_UNESCAPED_SLASHES schema definitions
  (excluding AUTO_INCREMENT counters), table counts and full migration bookkeeping
  rows from snapshot(). Baseline collection itself needs separate read-only authority;
  this pass did not gather it. Schema provenance/synthetic-only review is mandatory.
- UIM_QA_BASELINE_SYNTHETIC_ONLY=1, UIM_QA_NO_COMPETING_WRITERS=1,
  UIM_QA_APPROVAL_ID (8–80 alphanumeric/underscore/hyphen characters) and
  UIM_QA_APPROVAL_EXPIRES_AT (exact UTC YYYY-MM-DDTHH:MM:SSZ, future, at most one hour).
  These attestations are not evidence by themselves. No competing writers must be
  independently established; cooperative flock cannot control an unrelated service.

After handoff/provenance/target/baseline review and separate approval for **one**
invocation including retained synthetic Users, audit inserts and migration marker:

```sh
UIM_QA_ALLOW_SECURITY_AUDIT_NON_RESET=1 \
UIM_QA_ALLOW_MIGRATIONS=1 UIM_QA_ALLOW_TESTS=1 \
bash scripts/qa/test-security-audit.sh apply-and-test
```

Only with a separately approved already-applied exact baseline:

```sh
UIM_QA_ALLOW_SECURITY_AUDIT_NON_RESET=1 UIM_QA_ALLOW_TESTS=1 \
bash scripts/qa/test-security-audit.sh verify-existing
```

Neither command was executed. Do not run standalone helper/Artisan or broaden
arguments. Failure requires review and fresh approval, not an automatic repeat.

### Limits and acceptance

**Conditional source readiness only.** End-to-end launcher/FD inheritance, actual
handoff compatibility, Docker metadata, MySQL metadata/CHECK normalization and all
22 Feature cases remain NOT RUN. Static guards do not replace guarded execution.
No real handoff/target/grants/baseline were inspected or certified here. Test residue
and auto-increment gaps are retained; no schema disposal is authorized. Counts and
scoped query hooks are not global DML tracing or a defense against arbitrary raw PDO
or a compromised writer. Concurrency is NOT TESTED and needs separate worker approval.
QA schema-owner ALL privileges cannot establish deployment append-only grants.
Batch A database acceptance remains BLOCKED; Batch B/C, protected/read endpoints,
recovery, privileges, retention/disposal, publication and deployment remain gated.

## Historical — non-reset QA execution path proposed, not installed

Source/document-only investigation produced
[the guarded non-reset QA proposal](phase8-b4-non-reset-qa-proposal.md). It records
required handoff fields, exact future operator commands, guard/setup changes,
write/test scope, DML-versus-schema rollback acceptance and separate approval gates.
**Current QA environment and Batch A database/security acceptance remain BLOCKED.**
No script/test/runtime/migration/guard patch has been applied or verification path run.

Additional source finding: Tests\\TestCase::setUp independently provisions folder
roots before every Feature test; skipping shell migrate:fresh/Tinker alone would
not prevent unrelated setup. Both ledger Feature files have no reset/transaction
trait and can retain their synthetic Users/audit evidence without clearing tables,
but require a narrowly gated no-folder-fixture/isolated-boot branch first. Every
existing target/config/live identity/grant check must remain; a generic skip flag or
direct PHPUnit existing-schema workaround is not proposed. Default suites stay unchanged.

Laravel v13.37.0 migrate supports a single PHP-file path, but prepares its migration
repository/schema state before applying it. Proposed execution therefore requires
an already provisioned, reviewed nonempty baseline/migration repository and no
pending unrelated migrations. Missing prerequisites must stop, not trigger imports,
setup, schema creation, reset or substitution. Only the ledger table and its one
migration-bookkeeping row may be added by migration execution after separate approval.

Recommended future mode is a new dedicated guarded runner, not a change to the
default reset runner: `bash scripts/qa/test-security-audit.sh apply-and-test`, with
explicit migration/test/non-reset consent and protected operator handoff. Its fixed
selection is exactly SecurityAuditTest.php and SecurityAuditPolicyTest.php; a later
verify-existing invocation needs its own approval. The document's dispatch diff is
**design-level, not a complete runnable patch**: handoff/lock/baseline/helper and
test-setup implementation plus no-DB guard tests must be reviewed before execution.
It reuses the same lock namespace/FD protocol, unchanged preflight.sh, independent
container/live identity/grants/config checks and immediate contention probe.

The ledger down remains unconditionally refusing disposal; acceptance should test
LogicException plus unchanged schema/evidence, not schema removal. Data mutation/
audit rollback is a separate real-transaction acceptance matrix. QA schema-owner
grants must not be represented as deployment append-only grants; no privilege changes.

Changes in this investigation: new proposal document and status overlays in this
file, docs/phase8-ui-progress.md and PHASE8_IMPLEMENTATION_RESULTS.md only. Source,
QA scripts, TestCase, foundation tests/migration and current safety instructions
remain unchanged. No secrets/handoff directory accessed; no environment identity
reverification or database command, preflight connection, tests, reset, migration,
seeding, grants, Batch B/C, commit/push or deployment. Static checks only: four
documents/40 local links, whitespace and full diff --check passed; bash -n accepted
the proposed dispatch text and existing two QA scripts without executing them.
External 786-file baseline confirms **783 unchanged files**, including all QA/runtime/
foundation source; only three existing status docs and the new proposal differ.
Proposed executable runner/helper remain absent. Stop for exact source-patch and subsequent
target/invocation approval; the proposal does not itself grant a new execution path.

## Latest — isolated MySQL verification BLOCKED before database connection

5 November 2026. The user authorized **Batch A-only** migration/tests in a verified
disposable QA environment, explicitly excluding reset, migrate:fresh, db:wipe,
unrelated migrations/seeding, privilege changes and Batch B/C. That conditional
authorization was not executable under the current prerequisite gates. **No database
operation was attempted**, including identity queries, SHOW GRANTS or preflight.sh's
PDO connection. This is a blocked attempt, not a failed MySQL test or server outage.

### Preconnection evidence and exact blockers

Read the eight requested documents, all 13 foundation files, `config/database.php`,
User's canonical predicate, `tests/TestCase.php`, `scripts/qa/preflight.sh`,
`scripts/qa/test-phpunit.sh`, relevant provisioning selector declarations,
[unified QA documentation](QA_UNIFIED_ENVIRONMENT.md) and the current handoff's QA
safety section. Graphify was queried using its explicit existing graph path; it
predates the new foundation, so actual source establishes these findings. No refresh.

A Python **environment-key presence only** probe found every following required
selector absent in this process; it printed names/presence, no values or secrets:

| Gate | Missing / unverified |
|---|---|
| Protected handoff | UIM_QA_SECRET_DIR absent. No authorized directory can be selected; directory mode 700, handoff mode 600, owner, symlink safety and provenance **not verified**. No directory search or credentials.env/.env read. |
| Role and disposable marker | UIM_UNIFIED_QA, UIM_QA_ROLE, UIM_TEST_DISPOSABLE_DB absent. |
| QA endpoint and target | DB_CONNECTION, DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME, UIM_QA_PORT, UIM_QA_EXPECTED_PORT, UIM_QA_PHPUNIT_DB, UIM_QA_PHPUNIT_USERNAME absent. |
| Credential handoff presence | DB_PASSWORD and UIM_QA_PHPUNIT_PASSWORD keys absent; no credential value read, fabricated, sourced from ordinary config or printed. |
| Expected independent identity | UIM_QA_EXPECTED_CURRENT_USER, UIM_QA_MYSQL_VERSION, UIM_QA_SERVER_UUID absent. |
| Config/lock/container | APP_CONFIG_CACHE selector absent; no resolved QA config/approved cache path, live container/binding/UUID, schema inventory, effective grants, competing-writer or exclusive-flock contention evidence obtained. |

The repository identifies the intended disposable PHPUnit target and expected
mysql:8.0.45 service in `docs/phase8-ui-progress.md` §QA Safety and Approval
Boundaries. This is historical **expected identity**, not current verification.
The exact QA account must come from the approved private handoff, not a guessed
username or `config/database.php` defaults. Actual database version/connection
isolation: **NOT VERIFIED**. No development/staging/production/shared account was used.

Independent authorization blocker: `scripts/qa/test-phpunit.sh:49–50` unconditionally
runs `php artisan migrate:fresh --force --no-interaction` and then
`FolderProvisioner::ensureAll()` before PHPUnit, even for a two-file selection.
It has no approved non-reset mode or migration-path limiter. Its reset would run
unrelated migrations; passing only the Batch A test paths does not restrict setup.
Current handoff/AGENTS require this runner and fresh independent preflight/flock;
direct PHPUnit/Artisan against a manually chosen existing schema is not an allowed
substitute. The older existing-schema advice in `docs/agents/qa-and-commands.md`
does not match current `tests/TestCase.php` or unified QA rules and was **not used**.
No guard/runner changes or new shortcut harness were made.

### Migration/transaction/policy findings — source only

- The exact approved DDL remains unchanged; five source guards pass. No schema was
  created, parsed by MySQL or inspected. Keys/index plans, JSON binary size/CHECKs,
  required/null fields, microsecond/UTC round trips and historical retention are
  still unverified on a server. Invalid actions are rejected by the PHP enum/DTO;
  the approved SQL has no complete action-taxonomy/secret-key allowlist. Raw SQL is
  outside those DTO safeguards; do not claim the DB itself prevents secret insertion.
- The approved migration `down()` at lines 96–98 **always throws LogicException**
  and removes no schema objects. The current request's schema-removing rollback
  expectation conflicts with the approved evidence-preserving design. No down/rollback
  command was run and no migration was rewritten. Acceptance should test **refusal
  without deletion**, unless a separately approved architecture/disposal change is intended.
- Writer checks exact connection/table/key and active Laravel/PDO transaction; errors
  propagate and the owning caller must not swallow them and commit. Scenario A commit,
  B mutation rollback, C audit-failure rollback, D savepoints, E out-of-transaction
  refusal and F duplicate enforcement: **all actual-MySQL scenarios NOT RUN**.
  Multiple-event commits, safe concurrency, connection-failure injection, exact
  binary-size boundaries and query-plan coverage likewise remain untested here.
- Source confirms `User::isSuperAdmin()` means role=admin AND admin_role=adviser.
  SecurityAuditPolicy re-reads persisted identity and uses that predicate, not titles
  or manageMembers; edits/deletes are denied. Pure tests exercise mapping/discovery
  with mocked I/O, but persisted reader/committee-officer/member/guest/demotion
  acceptance is **NOT RUN**. No audit endpoint was added to test it.
- Model/bulk Eloquent mutation restrictions have source/pure coverage only. No effective
  QA or web-runtime grants inspected; INSERT/SELECT/UPDATE/DELETE/ALTER/DROP privileges
  are each **NOT VERIFIED**. A schema-owner QA success would not establish restricted
  deployment-runtime grants. No privilege changes or destructive privilege probes.
- No database bug or runtime fix established; none guessed from blocked execution.
  Existing guarded test source was inspected but not expanded or executed after the
  prerequisite stop. Its current coverage is not the entire requested acceptance
  matrix; extend narrowly after the safe execution path is approved. Filesystem,
  session/cache revocation and account-history retention remain later integration gates.

### Commands and checks actually executed

Read-only `git status --short`, explicit Graphify query, source/document reads,
environment-key presence probe and an external checksum-baseline script only for
preflight investigation. Neither `scripts/qa/preflight.sh` nor the guarded PHPUnit
runner was invoked; no Artisan/bootstrap/PDO/MySQL/client/container commands used.

```sh
graphify query "SecurityAudit User isSuperAdmin MySQL transaction QA test runner" --graph graphify-analysis/graphify-out/graph.json --budget 900
vendor/bin/phpunit --no-configuration --bootstrap vendor/autoload.php --do-not-cache-result tests/Unit/SecurityAuditEventDataTest.php
node --test tests/browser/security-audit-source.test.mjs
bash -n scripts/qa/preflight.sh scripts/qa/test-phpunit.sh
git status --short
git diff --check
```

Additionally, `php -l` on each of the exact manifest's 12 PHP files and
`vendor/bin/pint --dirty --test` followed by only those same 12 paths (no formatting
write). **Fresh source-only results: 59 pure PHPUnit cases / 310 assertions, five
Node source guards, 12 PHP syntax checks, scoped Pint and QA shell syntax passed.**
Database test count: **0 executed; assertions N/A**, not a passing zero-test run.
Only plain PHPUnit/vendor autoload was run; no project phpunit.xml or Tests\\TestCase
boot, real PDO connection or DB query. Final documentation/diff/preservation results
passed: three requested documentation files, 37 local link references, whitespace
and full-worktree `git diff --check`. Fresh 764-file source/document/QA checksum
baseline confirms **761 files unchanged**, including all 13 foundation files and
QA scripts; only this file, `docs/phase8-ui-progress.md` and
`PHASE8_IMPLEMENTATION_RESULTS.md` changed in this attempt. Scoped diff/status
review preserves earlier dirty work; nothing staged, reset or published. These
checks do not establish database acceptance.

### Requested acceptance outcomes / next approval boundary

| Outcome | Result |
|---|---|
| A. QA environment | **BLOCKED** — missing authenticated handoff/selectors/marker and incompatible reset-only runner. |
| B. Migration | **NOT RUN**. |
| C. MySQL persistence | **NOT RUN**. |
| D. Transaction guarantees | **NOT RUN** against MySQL; only pure contract checks passed. |
| E. Reader authorization | **NOT RUN** against persisted MySQL identity; source mapping/pure checks passed only. |
| F. Database append-only enforcement | **NOT VERIFIED** — no effective grants evidence. |
| G. Batch A database/security acceptance | **BLOCKED**, not acceptable/conditional acceptance based on source tests. |

**H. Outstanding items:** provide the protected QA handoff to the execution session
without pasting credentials; independently validate its permissions, exact approved
target/account/container/version/UUID/grants/configuration and exclusive lock. Then
resolve the runner scope: approve a reviewed **non-reset guarded path** retaining all
identity/grant/config/flock gates and limiting migration/setup/test writes to Batch A,
or separately authorize exactly the existing runner's reset/unrelated setup and named
test selection. Neither broader permission is inferred from this request. Reconcile
rollback acceptance with the existing refusing down before testing removal. Complete
the missing MySQL coverage and distinguish QA grants from deployment append-only evidence.

**I. Recommendation:** unblock and verify Batch A before relying on it. Batch B
**source-only** work could be separately authorized without calling Batch A accepted,
but is not started or authorized by this task; no B/C enforcement should be enabled.
Retention/privacy/holds, effects/session/account-history and support-procedure gates
are preserved. No database reset/migration/seed, grants, new endpoint/recovery, public
landing change, commit/push or deployment. Existing source/tests/QA guards unchanged.

## Latest — authorized Batch A source implementation

The user's explicit authorization covered only [final architecture review §12](phase8-b4-audit-ledger-final-architecture-review.md#12-exact-files-to-create-or-modify-after-approval)'s
13-file source manifest and supporting documentation. **Stop after Batch A.** The
following older design-only/pending-A sections are historical. No Batch B/C/D,
migration execution, guarded test reset/run, grant change, publication or deployment
is authorized by this work.

### Exact foundation files created (13)

| Path | Implemented source responsibility |
|---|---|
| `database/migrations/2026_11_05_230000_create_security_audit_events_table.php` | Exact approved CREATE TABLE, 24 columns/15 CHECKs/9 indexes, no FKs; MySQL/version/strict-mode preflight; unconditional refusing down. **Not executed.** |
| `app/Models/SecurityAuditEvent.php` | Guarded read model, immutable date/JSON/enum casts, explicit UsePolicy, save/update/delete/forceDelete/touch/increment/decrement and bulk Eloquent guards. |
| `app/Enums/SecurityAuditAction.php` | Closed 23-action taxonomy, resource bindings, per-action state/context descriptors. |
| `app/Enums/SecurityAuditOutcome.php` | success/denied/failure only. |
| `app/Support/SecurityAuditEventData.php` | Immutable canonical JSON projection, fixed schema/depth/size/list limits, validated attribution/UUIDs/reason/proof/phase; no raw request/free text. |
| `app/Services/SecurityAudit.php` | One INSERT on owning connection; required success verifies transaction/resource; independent observation transaction; failures propagate. |
| `app/Services/SecurityAuditContext.php` | Explicit per-command origin/operation/request UUIDs and copied actor snapshot; no proof cache or caller-array reference retention. |
| `app/Policies/SecurityAuditPolicy.php` | Requery persisted admin/adviser identity for viewAny/view/export; deny app create/update/delete/forceDelete/restore and bulk deletion. |
| `config/security-audit.php` | Only nonsecret SECURITY_AUDIT_ORIGIN_UUID selector; no env-file change, bypass/retention/reader override or new DB connection. |
| `tests/Unit/SecurityAuditEventDataTest.php` | Plain PHPUnit, vendor autoload only: DTO/registry/context/model/policy/writer contract tests, mocked I/O boundaries, no application/DB boot. |
| `tests/Feature/SecurityAuditTest.php` | Guarded MySQL test source: commit/outer rollback, duplicate UUID/ordinal rollback, post-rollback denial, deletion attribution, JSON CHECKs/engine/no FKs. **Not run.** |
| `tests/Feature/SecurityAuditPolicyTest.php` | Guarded persisted role/Gate discovery/demotion/read-only matrix. **Not run.** |
| `tests/browser/security-audit-source.test.mjs` | Node-only source checks: exact approved DDL, explicit policy binding, writer/config/no-endpoint contracts; no browser launch. |

### Implemented contracts and limits

- `SecurityAudit::appendRequiredSuccess(Connection $connection, SecurityAuditEventData
  $event, Model $resource): string` requires a mutation-success/database_commit DTO,
  exact matching resource connection/table/key, active Laravel transaction depth and
  PDO transaction. It inserts once and returns the event UUID; no own commit or new
  connection. **Caller must let errors escape its transaction**; a caller that catches
  an error and commits would violate the contract. No existing caller was modified.
- `appendObservation(Connection $connection, SecurityAuditEventData $event): string`
  rejects mutation success and active Laravel/PDO transactions, then owns one short
  transaction with one attempt. It cannot masquerade as atomic mutation success.
- Writer fails on missing/mismatched origin and rechecks all committee references
  against the existing demo-gated CommitteeRegistry. No hardcoded shared origin is
  provisioned; an operator must independently approve/provision it before live use.
- Four JSON objects are encoded canonically with throwing JSON errors, maximum depth
  6 and total 16,384 encoded bytes. SQL independently checks binary JSON size. Lists
  have at most 32 entries, assignments at most 20 per state; no silent truncation or
  unknown nested keys. Canonical decimal IDs remain strings with BIGINT UNSIGNED
  bound; float/int-to-string and ordinal coercion are explicitly rejected.
- Real source uses review/approval stage codes, guest_delivery_grants UUID keys and
  normalized fixed assignment-position codes. Unknown/free-text/custom positions
  cannot enter ledger payload; use custom_position_changed boolean. User/system/
  anonymous identities are distinct and no live user/resource relation/FK rewrites
  attribution. Actor scope scalars are copied to sever caller-owned PHP references.
- Policy discovery uses the verified Laravel UsePolicy attribute. Reads requery
  persisted id/role/admin_role, not dirty role fields, display titles, Legacy Admin
  management abilities or password/Google state. There is **no new read endpoint**;
  any future endpoint still needs its authorization/scope/no-store/read-audit checks.
- DTO verification flags are trusted internal facts only, not a credential verifier,
  public proof endpoint or reusable authority. Batch B proof and Batch C integration
  are absent. No claim that existing actions now write mandatory ledger events.

### Permitted verification and exact invocations

Pure test command (no project phpunit.xml, Tests\\TestCase or Laravel application boot):

```sh
vendor/bin/phpunit --no-configuration --bootstrap vendor/autoload.php --do-not-cache-result tests/Unit/SecurityAuditEventDataTest.php
node --test tests/browser/security-audit-source.test.mjs
```

PHP syntax: `php -l` individually on the 12 newly created PHP files in the manifest.
Pint invoked as `vendor/bin/pint --dirty` followed by **only those 12 exact file paths**,
not an unrestricted dirty-worktree format. Source scaffolded through Artisan make
commands using an external wrapper that redirects environment-file lookup away from
project .env files, uses an absent external config-cache path and an unusable DB
connection selector. No SQL or private environment inspection. No database-backed
tests, browser action, build or broader suite run. Graphify query returned existing
candidate classes and was source-checked; generated graph refresh remains Batch D.

Test-first checks caught missing DTO behavior, real authority-stage/guest-ID mismatches,
recipient-type mismatch, PHP ID/ordinal coercion and reference-retaining actor snapshots;
these have regression coverage. Connection/PDO/query mocks prove only call contracts,
**not real transactions, persistence, current grants or MySQL compatibility**.

Final permitted results: **59 pure PHPUnit cases / 310 assertions passed**, five Node
source checks passed, all 12 manifest PHP files passed `php -l`, and scoped
`vendor/bin/pint --dirty --test <the 12 manifest PHP paths>` passed after a scoped
format pass. Nine documentation files/79 local link references and whitespace passed;
scoped `git diff --check` passed. The exact 13-file manifest is present. All **739
unrelated baseline files** remain byte-identical to this pass's external 748-file
source/document checksum baseline (nine documentation changes allowed). Pre-existing
dirty user edits remain preserved; new files are unstaged, no Git publication.

### Supporting documentation modified (9)

`docs/phase8-b4-audit-ledger-final-architecture-review.md`,
`docs/phase8-b4-security-audit-ledger-design.md`,
`docs/phase8-b4-stage2-implementation-plan.md`,
`docs/phase8-b4-action-matrix-proposal.md`,
`docs/phase8-b4-implementation-results.md`, `docs/phase8-ui-progress.md`,
`PHASE8_IMPLEMENTATION_RESULTS.md`, `AGENTS.md`,
`docs/agents/security-and-gotchas.md`. Preserve all earlier user edits in those files.
No existing runtime/test/policy/routes, domain migrations/history or Phase 8.7 assets
changed by Batch A. No dependency/top-level directory added; temporary scaffold/plan/
preservation evidence stays outside the repository under /tmp/opencode.

### Readiness and remaining approvals

**Ready to request separate isolated MySQL verification of Batch A source**, not a
production/security-acceptance claim or authorization to execute anything. Proposed
selection for later approval is exactly `tests/Feature/SecurityAuditTest.php` plus
`tests/Feature/SecurityAuditPolicyTest.php` via the existing guarded runner, using
fresh independent disposable-target/grant/configuration preflight and exclusive
nonblocking flock. Runner reset is destructive and still requires explicit exact
invocation/target authority; it has not been invoked here.

Must verify actual MySQL version/parser/CHECKs/binary JSON boundaries/engine/indexes,
owning-connection atomic rollback/nested transactions/duplicates, attribution after
deletion and persisted-role behavior. Source checks do not prove runtime SELECT/INSERT-
only grants: the isolated schema-owner test identity is not the deployment identity.
Separate DBA/operator approval/evidence must establish ledger UPDATE/DELETE/DDL denial,
origin provisioning, least-privilege roles, durability, backup/recovery and custody.

Institutional retention/privacy/notice/holds/disposal (12 months still provisional),
account-history retention, session NULL/cache revocation, external-effect intent protocol,
denial-volume/outage handling, exact provisioning/direct-grant integration and Google-
only support channel/verified recovery remain later gates. No purge, recovery, outbox,
automatic enrollment or Google bypass. Existing S/C/N/G approvals and CMS/roster-remapping
deferrals unchanged; B3 persistence, B4 enforcement and Phase 8 sign-off remain unaccepted.

## Historical — final architecture review awaiting Batch A approval

Created [the final review](phase8-b4-audit-ledger-final-architecture-review.md) with
exact MySQL DDL inside Markdown only, a proposed future migration filename, JSON
constraints, index/volume/storage analysis, privilege matrix and the A–D boundary.
No active migration, schema, model, policy, writer, runtime binding or test created.

Confirmed source: config/database.php defines a default MySQL connection without
separate audit/migration/reader principals; engine is unspecified, strict mode is
configured. Local cache/session/queue defaults are file/file/sync, while the
production Compose recipe selects database stores. Queue after_commit=false means
transactional effects cannot rely on queue defaults. Effective runtime credentials,
grants, engines and deployed version were not read or tested. Composer lock versions:
Laravel v13.37.0, Socialite v5.31.0. MySQL reference consulted for static CHECK analysis;
no SQL executed or server syntax/compatibility test claimed.

Resolved a foundation wiring issue during review: conventional discovery would look
for SecurityAuditEventPolicy, not the proposed SecurityAuditPolicy. Installed Laravel
Gate/UsePolicy source supports an explicit UsePolicy attribute on the new model;
the final manifest requires it and a discovery regression test. Correlation context
is explicitly created once per command with supplied IDs, not regenerated by repeated
container resolution. No provider/runtime file change is needed for that A contract.

Reader population remains approved: canonical UIM Super Admin/Adviser only; server
policy for every future list/detail/export/API, no ledger modification/deletion.
No new reader endpoint in A. Required successful database events use the exact owning
connection/transaction; failure closes the mutation. DB append-only enforcement still
needs DBA-reviewed table privileges because broad schema/global grants defeat it.

Readiness: **ready to request Batch A source authorization, not authorized to start**.
Batch A source approval would not authorize running its migration/tests, changing DB
grants, enabling routes, Batch B/C/D, Git publication or deployment. Account-history
retention, session/external effects, provisional 12-month privacy/holds/disposal and
support-channel/recovery decisions remain gates for the relevant later rollout.

Exact documentation changed in this final-review pass:

1. `docs/phase8-b4-audit-ledger-final-architecture-review.md` — new approval package.
2. `docs/phase8-b4-security-audit-ledger-design.md` — final-review technical overlay.
3. `docs/phase8-b4-stage2-implementation-plan.md` — A–D order/manifest overlay.
4. `docs/phase8-b4-implementation-results.md` — this status.
5. `docs/phase8-ui-progress.md` — current approval boundary.
6. `PHASE8_IMPLEMENTATION_RESULTS.md` — appended review outcome.

Only source/Graphify/documentation/schema-static/Git checks are permitted/performed;
no database queries, app bootstrap, tests, builds, browser actions, migrations,
seeds/resets, grant changes, staging/commit/push or deployment. Existing domain audit,
runtime/test/landing assets and generated graph outputs remain untouched. B3/B4
security acceptance and Phase 8 completion remain ungranted.

Final design checks passed: six documentation files/62 local link references, all
15 required review sections, whitespace and scoped git diff --check. Non-executing
DDL text inspection found 24 distinct columns, 15 uniquely named checks and nine
indexes including primary; this is **not MySQL parser/runtime verification**. Proposed
active migration path is absent. All 15 unrelated source/test/other-document files
in this pass's external checksum baseline remained unchanged. Scoped status/diff
inspection preserves the existing dirty worktree; nothing staged or published.

## Latest — dedicated audit ledger design, proposed only

**Subsequent approved reader decision:** UIM Super Admin and Adviser only.
Source inspected: User::isSuperAdmin requires role=admin AND admin_role=adviser;
there is no separate Adviser predicate/classification. UserPolicy::manageMembers
also admits Legacy Admin and must not serve as audit authorization. Administrative
titles/positions alone do not identify an approved reader or confer Super Admin powers.
The dedicated proposed policy must enforce list/detail/export/API access server-side,
with no application edit/delete/bulk/force-delete privilege for either reader persona.
The design approval checklist marks this population decision approved, not implemented.
If a separate non-Super-Admin Adviser is intended, trusted role mapping remains needed.
Append-only, atomic-success and minimization guarantees remain unchanged proposals.
No ledger, migration, endpoint or runtime policy created; all other deferrals preserved.

Created [the security audit ledger design](phase8-b4-security-audit-ledger-design.md)
after fresh source/Graphify inspection. It covers schema/indexes/taxonomy, account
provisioning and deletion, access/identity/credential/media/authority/grant events,
same-connection atomic database audit, denied/failure events, external-effect
limitations, restricted reading, append-only controls and planned regression tests.

The design recommends immutable **non-FK** actor/target snapshots rather than
ON DELETE SET NULL, which would rewrite ledger rows. Existing domain events remain
separate and untouched. A **12-calendar-month retention period is proposed for
institutional review only**, not approval to purge. No schema, migration, model,
event writer, trigger, grant, runtime protection, outbox, reader or purge job exists
as a result of this task. All described runtime guarantees require implementation
and separately authorized verification; B3/B4 security acceptance remains blocked.

Fresh findings: member provision/delete/credential and roster paths lack dedicated
durable events; direct admin share revoke has a transaction gap; account deletion
explicitly deletes personal-folder activity history. Session/cache revocation and
storage effects are not atomic with DB changes; EnsureActiveSession's NULL-ID
behavior needs reviewed consistency tests before dependent release. None changed.

Unresolved approvals: design/schema/privileges/read enforcement, account-history retention,
12-month/privacy/hold/disposal policy, denial-volume/outage handling and external-effect/
session protocol. Provisioning/new-grant operations are now explicitly included in
**design scope**, not runtime step-up authorization. Support remains UIM Super Admin
with unresolved cases escalated to the college's authorized IT administrator;
exact channel and verified recovery remain pending, with no bypass.

Changes in this design task only:

1. `docs/phase8-b4-security-audit-ledger-design.md` — new design for approval.
2. `docs/phase8-b4-implementation-results.md` — this status update.
3. `docs/phase8-ui-progress.md` — current design/approval boundary.
4. `PHASE8_IMPLEMENTATION_RESULTS.md` — appended current design status.

Verification is restricted to source inspection, Graphify queries, document
consistency/local-link/whitespace checks, scoped Git diff/status and diff --check.
No database queries, runtime tests/builds, browser actions, migrations/seeds/resets,
domain-record edits, staging/commit/push or deployment. No Graphify refresh for
documentation-only edits; existing graph outputs/source/test/landing work preserved.
Explicit approval is required before ledger or B4 runtime implementation.

## Decisions recorded

The user approved core S/C gates; actual assignment/privilege/expiry/scope/authority
deltas; R1 active→inactive only; I1/I2 identity and M1 profile-media effects; N
exclusions; Google-only fail-closed behavior; per-submission actor_password,
server-side comparisons, shared throttling and secure secret handling.

CMS M2/C1/C2 enforcement and roster identity remapping are explicitly deferred.
Institutional support owner is now the **UIM Super Admin**; unresolved cases escalate
to the **college's authorized IT administrator**. The exact contact channel and
verified recovery procedure remain unspecified. This grants no new application
permissions or authority to bypass verification. No automatic enrollment,
Google reauth bypass or new recovery endpoint is approved. A durable audit design
is proposed, **not approved schema implementation**; retention changes remain blocked.

## Work actually performed

- Read the Stage 1 matrix and Phase 8 report; preserved previous implementation/test evidence.
- Queried the existing Graphify graph for audit dependencies and checked candidate
  models, event migrations, services, handlers, logging and UI inputs against source.
- Found typed document/folder/guest/authority event stores, ordinary member/scope
  logs, and explicit personal-folder activity deletion in member account deletion.
  Reviewed later nullable-document audit migrations rather than assuming the original
  cascade remains authoritative. No live schema/durability assertion is made.
- Wrote [the Stage 2 plan](phase8-b4-stage2-implementation-plan.md): exact prospective
  file/route manifest, gate/limiter/delta/UI design, durable audit proposal, blocked
  dependencies, test selections, phased implementation and rollback constraints.
- Recorded the approved/deferred decisions in the matrix, scope note, Phase 8 report
  and current handoff, without replacing historical results.

## Implementation / verification status

| Area | Status |
|---|---|
| Decision/implementation-plan documentation | Written; documentation structure/whitespace review only |
| ActorStepUp, delta comparison, limiter, no-flash/no-trim | Planned, no runtime files created/changed |
| Core archive/delete/revoke integration | Approved behavior; planned, not implemented or security-tested |
| Account/credential/scope/roster audit | Proposed durable design; implementation blocked pending audit approval/schema authority |
| Existing domain/authority events | Source-inspected; no audit contract/retention changed |
| Google-only fail-closed | Approved, planned; normal sign-in unchanged; no new denial gate implemented yet |
| Support/recovery | Owner/escalation designated; exact channel and verified recovery remain blocked; no endpoint/contact details invented |
| B3 pending/Undo UI | Previous UI evidence only; persisted/security acceptance unverified |
| CMS M2/C1/C2 and roster identity-remapping | Deferred, coverage gap remains |
| Guarded backend tests / browser mutation tests | Not run; separate exact environment/command approval required |

No build, Pint, runtime test, database connection/reset/migration/seed, staging,
commit, push or deployment in this pass. No new successful B3/B4 security claim.
No graph refresh: documentation-only edits are outside the code-only graph.

## Exact files changed in this planning pass

1. `docs/phase8-b4-stage2-implementation-plan.md` — new plan.
2. `docs/phase8-b4-implementation-results.md` — this new status ledger.
3. `docs/phase8-b4-action-matrix-proposal.md` — approved/deferred decision overlay.
4. `docs/phase8-destructive-password-scope.md` — point to superseding decisions.
5. `PHASE8_IMPLEMENTATION_RESULTS.md` — append current planning status.
6. `docs/phase8-ui-progress.md` — continuation/approval boundaries.

These are not a staged or approved publication scope. Earlier dirty application,
test and documentation changes and untracked prompts/tooling/graph/previews remain
separate. Git publication remains blocked pending implementation dependencies,
separate verification authority and exact final diff/target approval.
