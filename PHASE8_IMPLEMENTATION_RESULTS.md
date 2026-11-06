# Phase 8 implementation results

## Executive status

Latest bounded acceptance-preparation review, 6 November 2026: 22 protected routes
and their existing source security boundaries re-inspected; one confirmed post-commit
connection-error reporting defect corrected (pending effects, no cleanup/replay).
**164 pure PHPUnit / 864 assertions, 178 Node checks, 10 offline launcher tests PASS**.
Batch D has 27 prepared Feature methods/51 intended cases but is **unarmed and
unexecuted**, not a pass result or addition to the fixed Batch A runner. The narrow
`scripts/qa/fresh-qa-launch.sh`/`fresh-qa-launcher.py` entry is source-check-only;
`apply-baseline` refuses because no external approval verifier/issuer exists.
[B4 results](docs/phase8-b4-implementation-results.md) contain review findings,
remaining coverage, exact task files and the Phase 8.10 rendered-portal checklist/
safe-now versus isolated-QA-only boundary. The
[Batch D operator handoff](docs/phase8-b4-batch-d-operator-handoff.md) holds the
reviewer/target/provisioning/commands/effects/recovery placeholders; it is not an
approval. Runtime/owner acceptance remains Pending.
A5 provisioning and direct-admin new-share creation are unresolved policy extensions.
No QA redesign, database/infrastructure/Git/deployment.

### Previous — Batch C completion implementation

Latest Batch C continuation, 6 November 2026: **approved operation source integrations
complete, not runtime-accepted**. A1/P1/P2/R1/G5/I2/M1 join the prior 13 routes (22 total).
Mixed photos stage replacements before DB saves and clean old bytes only after commit,
with explicit pending-effect warnings. Session revocation uses authoritative DB markers.
Allowlisted early policy/validation denials have null targets, including Pipeline-rendered
redirects. [Current B4 results](docs/phase8-b4-implementation-results.md) contain exact
42 task files, exclusions, contracts and limits. **143 pure PHPUnit / 802 assertions;
136 Node; 21 offline Chromium; 26 PHP/Pint, 7 non-rendering Blade checks and build PASS**.
Independent security review, gated Feature updates/tests and real portal/owner acceptance
remain Pending. Phase 8.10 prepared for review, not accepted/release-ready. No live
DB/container/credentials/QA provisioning, landing edits or Git/deployment.

### Previous — partial Batch C revision

6 November 2026: **Batch B reusable source complete; Batch C partial; B3 comparison/
editor source verified, not persistence acceptance.** [Current B4 results](docs/phase8-b4-implementation-results.md)
record exact route coverage, the 42-file task manifest and unfinished source work.
Fresh safe checks: **117 pure PHPUnit / 680 assertions, 128 Node checks, 21 offline
Chromium checks, scoped Pint/PHP/Blade syntax and frontend build PASS**. Synthetic
controls do not establish real portal responsiveness or database security.

Remaining integrations: account deletion, admin scopes/authorities, roster
deactivation, Council Shared grant changes and self identity/password/media. Mixed
member-photo saves fail closed pending post-commit cleanup/effect audit. Phase 8.10
and database/owner acceptance remain PENDING; no full B4 completion claim. No QA
provisioning, database operations, public landing edits or Git publication. Earlier
statuses below are historical for their revisions, not proof of complete coverage.

Latest Phase 8.9 correction: `scripts/qa/security-audit-console.php` now preserves
CHECK literals/grouping and compares only the exact approved expressions. The
regressions in `tests/browser/security-audit-qa-source.test.mjs` plus existing guards
pass 48 cases. See [B4 results](docs/phase8-b4-implementation-results.md) for the source-only
correction and rendering limitations. Ready for another independent source review,
**not execution**: protected handoff, independent baseline/isolation/grants and live
lock evidence remain unverified. No database operation or runner launch occurred.

Earlier Phase 8.9: [independent Batch A pre-execution review](docs/phase8-b4-preexecution-review.md)
is **BLOCKED** by missing protected selector/target/approval evidence and a reproduced
lossy CHECK-normalization source defect. No implementation change or DB operation.
Earlier conditional runner readiness below is superseded for execution approval;
do not request a migration/test run until these blockers are resolved.

Latest B4 update: the approved six-file guarded non-reset QA path is implemented
and database-independent validation is recorded in
[B4 implementation results](docs/phase8-b4-implementation-results.md). Source is
conditionally ready for a separately approved first guarded run after protected
handoff and independent baseline/identity approvals. **Runner NOT LAUNCHED; no DB
operation; Batch A database/security acceptance remains BLOCKED.** Older proposal-only
status below is historical. No Batch B/C, landing changes, commit/push or deployment.

Partial implementation, 5 November 2026. Following the five prompts in
`OPENCODE_UIM_PHASE8_COMPLETION_PLAYBOOK.md` sequentially. **8.7 is excluded entirely;
8.10 remains pending user sign-off.** No claim of full Phase 8 acceptance.

Latest B4 decision overlay and Stage 2 planning status are appended at the end.
Earlier policy-pending statements and Git scope are historical, not a claim that
the newly approved behaviors are implemented or that new documentation is staged.

## Baseline and safeguards

- Actual starting branch: `main`; starting commit: `cdb461e`.
- Remote: `origin`, `https://github.com/23-74173-cpu/CHS_docu_repo.git`.
- Pre-existing untracked work: `.opencode/`, the supplied playbook,
  `graphify-analysis/graphify-out/`, `uim-landing-assets/previews/`.
- Existing landing concepts/assets are out of scope: no edits or checks for 8.7.
- No reset, migration, seed, guarded database-backed tests, force push or deployment.
- New explicit client choices remain authoritative: Documents filter next to bell,
  centered/wrapping search bar, no breadcrumb-ellipsis hover, compact cards; portal
  headers omit decorative breadcrumbs/corner icons despite older playbook language.
- Git publication requires review/approval of the final exact paths and target.

## Ordered execution checklist

- [x] Prompt 1 — 8.5 Documents workspace (read-only UI acceptance; mutation/security limits below).
- [x] Prompt 2 — 8.2/8.3/8.4/8.6 private-page inspection and narrow fixes; final aggregate QA below.
- [ ] Prompt 3 — 8.8 shared conflicts.
- [x] Prompt 4 — permitted QA and B3/B4 investigation; security/persistence acceptance blocked.
- [x] Prompt 5 — Graphify refresh and Git scope prepared; no publication authorized/permitted yet.

Evidence, failures, fixes and blockers will be recorded below as obtained, not inferred
from historical passes. Database/security acceptance remains distinct from UI rendering.

## Prompt 1 — Phase 8.5 Documents

Baseline: compact isolated V2 already implemented in commits through `cdb461e`.
No rebuild was needed. Source trace: Documents route/controller → role view →
app-shell/workspace → folder-browser/navigation/results/card → scoped V2 CSS and
document-filter.js. Old generic portal card geometry no longer matches these cards.
Graphify queried successfully but reports stale function locations (e.g. initExplorer
L94 versus current L158); CSS/Blade behavior was checked against actual source.

| Destination | Member | Admin | Existing behavior |
|---|---|---|---|
| Home | Functional | Functional | Existing scoped workspace |
| Recent | Intentionally unavailable | Intentionally unavailable | No accessed/modified listing |
| Starred | Intentionally unavailable | Intentionally unavailable | Pins are not favorites |
| Network / Shared | Functional | Functional | Shared With Us / accessible Council Shared root |
| Trash | Intentionally unavailable | Functional | Existing admin archive/recovery view |

Fresh verification: 29 related Node source tests pass. Existing local app, read-only
browser audit passes **32 Grid/List cases** (admin/member × 320/390/768/900/901/1024/
1440/2048). Real GET search/filter, view switching, folder traversal/info, document
information, mobile drawer, selection, active/unavailable states, back/forward and
Shared/Trash→Home are exercised. Added 1024px screenshots and selection-bar child
containment checks at 390/768/1024/1440; inspected actual 390px selection and 1024px
grid images. No overflow/clipping found in these cases.

Evidence: `/tmp/opencode/documents-live-style-8xhzIW/results.json` and screenshots
in that directory. Member personal-root existence confirmed read-only before GETs.
Only test harness changed in this phase: `tests/browser/documents-style-audit.mjs`.
Existing upload/export/archive/menu commands remain source-guarded. No upload,
download-stream, clipboard-success, restore/delete or share transition was executed.
Populated Shared and broader document permission matrix remain unverified; this is
not security acceptance. No Bootstrap asset observed in this Documents layout.

## Prompt 2 — Private-page acceptance (8.2/8.3/8.4/8.6)

The new opt-in `tests/browser/phase8-completion.mjs` visits existing local test
accounts only; GET/HEAD and `/demo-login` POST are allowlisted, all other content
writes and external/public-landing requests are blocked. It records each role,
route, viewport, HTTP outcome and individual check in an external JSON matrix.

Baseline run: `/tmp/opencode/phase8-private-jlFhfI/results.json`, **156 cases** across
Legacy Admin, Adviser, President, CFIM Member and Facilitating Officer at
1440/1024/768/390. Nine observed failures were Analytics chart/table exclusivity;
later cases loaded the fix during the run, so this is a mixed baseline, not a final
regression pass. No page exceptions or attempted content writes. Four Legacy Admin
Workflow Authorities 403 responses match `UserPolicy::manageWorkflowAuthorities`
requiring `isSuperAdmin`; no authorization bypass was added.

Confirmed 8.4 root cause: `x-ui.metric-chart` opened an equivalent native details
table but left the sibling visual rendered. Fix at the owning base metric rules:
`:has(>.metric-chart-table[open])` hides only that chart's visual while the table is
open. Reversible summary text reads View as table / View as chart. Real metric
calculations, table values, chart help and policies are unchanged. Source test was
observed failing before implementation, then passed (30 combined focused tests).
Files: `resources/views/components/ui/metric-chart.blade.php`,
`resources/views/layouts/base.blade.php`, the new source/browser acceptance scripts.

Expanded run `/tmp/opencode/phase8-private-tSrbDt/results.json` confirms the chart
fix, but exposed eight Committee Request dialog failures in Legacy Admin/Adviser
table mode. A targeted four-width reproduction still timed out with actual dialog
`committee-request-admin-34`, excluding a simple animation-wait explanation.
Root cause: `_card` included the shared dialog inside `.request-list`, which list
view hides in table mode. The table button targeted that hidden descendant.
Fix: result lists render dialogs once after both representations; standalone card
consumers (My Requests) retain default inline dialog inclusion. Details now derive
their own ID/status/committee labels from the same record. No policies or request
actions changed. New source regression observed failing then passing.
Additional files: `resources/views/committee-requests/{_card,_results,_details}.blade.php`.

Targeted Committee Requests rerun passes **12 role/viewport cases**, zero page errors
or writes: `/tmp/opencode/phase8-private-1KMAh9/results.json`. Inspected table-mode
request page plus corrected Analytics table and Institutional login desktop/mobile
images. Login has one CSRF form, two columns at 1440/1024 and one at 768/390 with no
overflow. Password/OAuth authentication was not submitted. Local-only shortcut UI
remains gated by environment and demo.shortcuts; no production configuration changed.
Focused logout was opened and cancelled only; no logout POST was executed.

## Prompt 3 — 8.8 shared conflict register

| Symptom | Owning selector/component and root cause | Solution / affected consumers | Regression evidence |
|---|---|---|---|
| Analytics chart and table visible together | x-ui.metric-chart; details disclosed table without replacing visual | Native open/:has state in owning base CSS; metric summary text; all metric-chart consumers | Source red→green; rendered Analytics table/restore checks |
| Committee Request table actions open invisible dialogs | _card embedded details in display:none request-list | Render a single shared dialog after both view wrappers; My Requests keeps inline default | Four-width reproduction; 12 targeted cases pass |
| Documents inherits portal card/flex geometry | Historical legacy document-card/explorer-entries rules; current docs-* isolation verified | Existing explicit shell/card variants retained; no new override layer | 32 live Documents cases incl. selection containment |
| Three-dot hover persistence / wrong backgrounds | Legacy summary/icon-button hover versus workspace ownership | Existing pointer-gated scoped item hover; breadcrumb no-hover contract retained | Source guards, live pointer/focus checks; no !important added |
| Filter duplication/clipping | app-shell mounts one navbar control; filter runtime fits against anchor | Existing owner retained; Documents proxy anchors its own real disclosure | Private-page one-filter/bounds/Escape matrix; Documents checks |
| Wrong header reference | Old prototype had breadcrumbs/corner icon, latest client removed them | Latest simplified Editorial Stack retained; no stale redesign copied | Actual headers show no decorative breadcrumbs; source/live checks |

Asset order is source-checked: base shared ui.css + inline component rules + sidebar
and selected-reworks; portal V26 excluded from Documents; Documents V2 loads last
and only for its route family. Lucide is inline SVG, not a newly loaded library.
No Bootstrap asset observed. No new global event owner, duplicate menu, dependency
or public-landing change was introduced. Modal focus/ESC/scroll locks remain with
uim-confirm.js; request/body tabs remain with editor-tabs.js; data visibility and
status transitions remain server-owned. Suspected issues are not counted as fixes.

## Prompt 4 — 8.9 B3/B4 and safe QA

### B3 — UI corrected; persistence/security acceptance blocked

Confirmed the existing issue in `docs/phase8-client-corrections-report.md` and
traced `admin.members.update` → manageMembers policy → validatedAssignments →
transactional syncAssignments. Omitted assignments are deactivated by the existing
backend; no records are newly deleted by this change. No backend code changed.

Root causes: removal ignored the final row, and row count reused indices after
add/remove/add. The editor now maintains a monotonically increasing index. Unsaved
rows can be removed locally, including the last row; keyboard focus returns to an
adjacent removal control or Add. Persisted rows remain visible as pending removal
with a status message and Undo. Disabled fields exclude pending rows from form data;
Undo restores enabled fields and the conditional Other-position input state.
Persisted classification is presentation only; it is **not** a server security gate.
Source regression failed before implementation, then passed.

Files: `resources/views/admin/{member-modal,_assignment-row}.blade.php`, owning
assignment-row rules in `resources/views/layouts/base.blade.php`, source/live tests.
No Save/DELETE was submitted. Persistence refresh, validation-error round trips,
audit integrity and protected removal remain unverified until B4 and authorized
isolated backend tests are complete. Do not accept B3 as fully closed yet.

### B4 — not implemented; high-priority acceptance/publication blocker

Fresh source trace confirms the existing gap: member update/destroy and folder
delete/archive call authorized mutation paths without fresh actor-password
validation. Both document DELETE handlers actually call DocumentVersions::archive;
they validate only archive_reason and retain file/history, so HTTP verb alone does
not classify destruction. Existing profile-password checks are unrelated and do
not protect these operations. This is an unmet requested security requirement,
not evidence of an unauthenticated authorization bypass.

The existing scope note still marks these decisions pending: reversible archive,
organizational placement removal, administrator scope reduction, nested content
removals and Google-only/unusable-password recovery. No policy/business rule was
changed to guess these answers. Required next approval: settle the action matrix
and no-password recovery policy, then implement a reusable server-side actor gate,
conditional persisted-assignment comparison, per-submission verification,
no-flash/no-log password handling and shared modal integration. Missing/wrong/
correct password, unauthorized actor, Google-only, no-mutation, replay/duplicate
submission and audit tests require separately authorized exact isolated runner
selection. **No guarded PHPUnit/reset/migration was run. No push is permitted with
this unresolved high-priority requirement under the supplied playbook.**

### Evidence retention and fresh verification

The resumed environment no longer contained the earlier `/tmp/opencode` evidence
or server. Earlier results above are historical session observations, not currently
retained artifacts. Restarted only the local serving process (no reset/seed) and
confirmed existing member personal roots read-only before member browser GETs.
Fresh final matrix and screenshot paths are recorded below after completion.

- `vendor/bin/pint --dirty`: passed (no PHP backend change).
- `npm run build`: passed; optional fontaine fallback warning, no dependency added.
- Seven changed Blade templates compile and pass PHP syntax checks using the
  external `check-blade.php`; templates were not executed as mutation requests.
- Focused source tests: 32 passed before final browser additions; final rerun below.

### Fresh QA matrix and limitations

Retained aggregate evidence: `/tmp/opencode/phase8-private-kBekWf/results.json`.
156 cases: **148 passed**, **4 expected policy denials**, **4 fixture-selection
errors**. Errors were all assignment-editor checks: the first member in the list
had no persisted assignment. The harness now searches for the existing Demo CFIM
Member (read-only count confirmed one active assignment), rather than assuming
every member is assigned. Focused rerun: `/tmp/opencode/phase8-private-T5oLbb/results.json`,
**4/4 passed**, zero page exceptions or attempted content writes. This is aggregate
plus focused evidence, **not** a new all-green 156-case single run.

Each named page below was visited at 1440/1024/768/390. Checks include actual filter
open/bounds/Escape/focus where available, header help, single navbar filter,
card/table button states, available dialog open/Tab containment/Escape/focus,
notification bell, 390px sidebar, logout open/cancel, and no page overflow.

| QA ID | Routes / roles | Expected → actual | Status / severity |
|---|---|---|---|
| NAV | Dashboard/profile/notifications: Legacy Admin, Adviser, President, Member, Facilitating Officer | Role pages and scoped controls → rendered; focus/ESC and overflow checks passed | UI pass |
| AUTH | Login: guest | Single CSRF form; 2 columns desktop, 1 tablet/mobile → observed at all four widths | UI pass; password/OAuth not submitted |
| AN | admin/analytics: Legacy Admin, Adviser, President | Tab panels exclusive, chart/table replace/restore → passed | Fixed/UI pass |
| DR | admin/requests and member/requests: all five applicable role contexts | Existing filters/list/dialogs → passed available controls | UI pass; decisions not executed |
| CR | admin/committee-requests and member/committee-requests | Table controls open visible dialogs → passed on available data | Fixed/UI pass |
| MR | member/my-requests, member/tasks (ordinary member) | Existing read-only views → rendered | UI pass; status updates not executed |
| MG | admin/members, council-roster, administrators: Legacy Admin/Adviser | Existing management UI and view controls → passed | UI pass; create/update not submitted |
| GR | member/guest-requests: Legacy Admin | Authorized legacy queue → rendered | UI pass; grants/revokes not executed |
| WA | admin/committee-workflow-authorities: Legacy Admin | Super-admin-only → HTTP 403 at all widths | Expected denial; no privileged edit tested |
| B3 | admin/members editor: Legacy Admin | Pending/Undo, disabled form fields, add/remove/add indices, remove-all local → 4 targeted passes | UI fixed; persisted acceptance blocked |
| B4 | Destructive and conditional-access removals | Fresh server actor-password gate → absent in reviewed paths | **Blocked / high-priority requirement** |
| DB | Guarded PHPUnit / mutations | Only separately approved exact runner/reset → not approved, not run | Blocked; no security acceptance |

32 focused Node source tests pass on the latest implementation; both browser
scripts pass `node --check`. Changed Blade templates parse. Inspected fresh mobile
Analytics table and desktop Committee Request table screenshots, plus assignment
pending-removal screenshots from the focused rerun. Normal reduced-motion browser
contexts were used. One Tab containment check is **not** exhaustive focus-trap or
screen-reader acceptance; contrast ratios, physical touch, error/loading round trips,
production-only login, actual uploads/versions/shares and all permission-negative
mutation cases remain untested. No WCAG compliance claim is made.

Fresh final Documents regression: **32/32 Grid/List cases passed** across two
roles and eight widths, including 1024px and selection containment at four widths.
Retained evidence: `/tmp/opencode/documents-live-style-fGz7z5/results.json` and
screenshots in that directory. Inspected fresh admin 1024px grid and member 390px
selection images: compact cards, restored navigation and selection actions remain
within their containers. This rerun replaces the lost historical artifact paths
for this named regression scope; content-changing workflows remain unexecuted.

## Prompt 5 — Graphify and publication gate

Refreshed the existing code-only graph after inspecting supported CLI commands and
preserving its complete prior output in `/tmp/opencode/phase8-graph-before`.
Commands: `GRAPHIFY_OUT="$PWD/graphify-analysis/graphify-out" graphify update .`,
then the same override with `graphify cluster-only . --graph
graphify-analysis/graphify-out/graph.json --no-label`. Update and synchronization
both succeeded: **3,011 nodes, 6,935 edges, 341 communities**, 449 files considered,
352 cached, 97 re-extracted, 104 yielded no symbols. No APIs/LLM tokens used (cost 0).
Post-build diagnose: zero dangling/missing endpoints or exact duplicates, **17
self-loops**; simple-graph diagnostics cannot prove raw producer relation fidelity.
Ignore/build-config SHA-256 values match their pre-update values. Follow-up query
succeeds; CSS/Blade dynamic limitations remain. Updated the manual
`graphify-analysis/ANALYSIS.md` without removing historical findings; generated
graph/cache/HTML/report outputs remain excluded from proposed publication.

### Exact proposed Git scope (not staged)

Proposed message: `fix(ui): refine phase 8 views and assignment removal states`.
Baseline branch `main`, remote `origin` =
`https://github.com/23-74173-cpu/CHS_docu_repo.git`, destination `main`.
Final branch/remote confirmation recorded below. No commit or push has occurred.

1. `AGENTS.md`
2. `docs/agents/frontend.md`
3. `graphify-analysis/ANALYSIS.md`
4. `PHASE8_IMPLEMENTATION_RESULTS.md`
5. `resources/views/admin/_assignment-row.blade.php`
6. `resources/views/admin/member-modal.blade.php`
7. `resources/views/committee-requests/_card.blade.php`
8. `resources/views/committee-requests/_details.blade.php`
9. `resources/views/committee-requests/_results.blade.php`
10. `resources/views/components/ui/metric-chart.blade.php`
11. `resources/views/layouts/base.blade.php`
12. `tests/browser/documents-style-audit.mjs`
13. `tests/browser/phase8-completion-source.test.mjs`
14. `tests/browser/phase8-completion.mjs`
15. `docs/phase8-ui-progress.md`

Excluded: pre-existing `.opencode/`, supplied playbook, generated
`graphify-analysis/graphify-out/`, landing previews and all existing landing assets;
also ignored build output and external screenshots. No unrelated files removed.
`git diff --check` passed. Scoped heuristic private-key/token scan passed (not a
comprehensive secret audit). No backend routes, policies, migrations or validation
changed. The final diff still needs explicit user approval; B4 must be resolved
before pushing. This report is **not** a request to bypass that security blocker.
Final target rechecked: branch `main`, origin fetch/push both the URL above;
index is empty. Tracked diff: 12 files, 107 insertions/15 deletions; plus the three
explicitly proposed new report/test files. All 15 scoped files passed the final
heuristic token check; new files passed whitespace checks. Inline member-editor
JavaScript passes Node syntax checking. The first ad-hoc extraction mistakenly
matched `>` inside Blade's `->` nonce expression; corrected extraction passed,
so that failure was the temporary checker, not executed application JavaScript.

## Remaining approvals / acceptance

1. Approve B4 action classifications and Google-only recovery policy in
   `docs/phase8-destructive-password-scope.md`; implement and review the actual gate.
2. Separately authorize exact guarded isolated test selection/runner/reset after
   implementation and independent database/grant/configuration/lock preflight.
3. After blockers are resolved, approve the exact final diff, commit scope and
   origin/main target; recheck scope then stage/commit/push without force.
4. 8.7 remains intentionally deferred; 8.10 remains pending user sign-off.

## B4 Stage 2 planning update — 5 November 2026

The user has approved the matrix's core protections and actual access/privilege/
assignment/expiry/scope/authority deltas, I1/I2/M1, R1 active→inactive, N exclusions,
Google-only fail-closed and the server per-submission proof/delta/throttle/secret
model. Earlier unresolved classification statements above are superseded by these
decisions, not silently by code. CMS M2/C1/C2 and roster identity remapping remain
explicitly deferred; no Google reauth bypass, automatic enrollment or recovery
endpoint is authorized. Support owner/channel remains pending.

Prepared [the Stage 2 implementation plan](docs/phase8-b4-stage2-implementation-plan.md)
with exact prospective file/route coverage, shared security components, audit design,
tests, rollout/rollback and blocked batches. Existing audit infrastructure was
inspected: document/folder/guest/authority domain tables exist, member assignment/
admin-scope operations use ordinary logs, and account deletion explicitly removes
personal-folder activity history. No general durable account/credential audit store
was established. A dedicated minimal security ledger is **proposed, not created**;
schema/retention changes need separate approval. Do not treat Log::info as sufficient
durability or overload nullable document events with account mutations by assumption.

**Implemented this pass:** documentation/decision records only. Existing approved
independent gates can be implemented in later scoped batches; account/credential/
scope/roster batches remain dependent on the audit design. Support-dependent recovery
and contact UI remain blocked; neutral safe denial needs no invented contact.
**Unverified:** all runtime B4 protections, limiter/secret behavior and B3 persistence.
**Deferred coverage gap:** CMS image/nested-content/publish enforcement is not part
of B4 completion here; no comprehensive all-delete security acceptance is claimed.

Actual changed paths and evidence are in
[docs/phase8-b4-implementation-results.md](docs/phase8-b4-implementation-results.md).
No new runtime tests, build, database connection/reset/migration/seed, browser login,
staging, commit, push or deployment occurred in this planning pass. Graphify was
queried and source checked; no refresh for documentation-only changes. The earlier
15-file Git proposal is not expanded/approved by implication. Separate audit/schema,
guarded exact-runner verification and final Git diff/target approvals are still needed.

### Institutional support designation

The user designated the **UIM Super Admin** as support owner for Google-only accounts,
with unresolved cases escalated to the **college's authorized IT administrator**.
This supersedes the owner-pending statements above, not the recovery/security gates.
The exact contact channel and verified recovery procedure remain pending. No new
application role/permission, credential delegation, recovery endpoint, password reset,
enrollment or step-up bypass is authorized by this support designation. Protected
mutations remain subject to the approved fail-closed policy. Documentation only;
no runtime behavior or audit schema/retention changed.

## B4 security audit ledger design — proposed, not implemented

Created [docs/phase8-b4-security-audit-ledger-design.md](docs/phase8-b4-security-audit-ledger-design.md)
with the requested schema/indexes, taxonomy, stable attribution, access controls,
atomic database audit/failure semantics, external-effect limitations, privacy/
retention review, implementation manifest, test matrix and approval checklist.
The latest task explicitly includes account provisioning and new grant changes in
**design** coverage, not authorization to add runtime gates or new audit readers.

Fresh source inspection confirms durable-event gaps in account/credential/scope/
roster paths, separate direct-share revoke/activity writes, and explicit deletion
of personal-folder history during account deletion. The design intentionally uses
non-FK historical actor/target IDs: nullable ON DELETE SET NULL references would
modify an append-only row. No existing audit record, table or retention changed.
External storage/cache effects and EnsureActiveSession's NULL-ID behavior require
reviewed consistency handling before their dependent integrations can be accepted.

Initial proposed retention is **12 calendar months for institutional review**,
not approved purging or indefinite retention. Legal/privacy/hold/backup/disposal,
reader/grant policy, audit availability and external-effect approvals remain open.
Google-only protected mutations remain subject to the approved fail-closed policy;
UIM Super Admin owns support, college authorized IT handles escalation, exact channel/
verified recovery still pending. No ordinary Google-login step-up shortcut/enrollment.

Design and status documentation only; no runtime files, migrations, triggers,
grants, outbox or retention job created. No DB queries/tests/resets/migrations/seeds,
browser changes, builds, staging, commit, push or deployment. Graphify queried/source
checked but not regenerated for documentation. Verification limited to non-mutating
inspection and documentation/Git checks; detailed status in
[the B4 implementation ledger](docs/phase8-b4-implementation-results.md).
**Stop for explicit approval before implementing the audit ledger or B4 protections.**
B3/B4 security acceptance, full Phase 8 completion and 8.10 sign-off remain ungranted.

### Approved audit-reader population — documentation update only

The user approved ledger read access exclusively for **UIM Super Admin and Adviser**,
with dedicated server policy enforcement on every list/detail/export/API endpoint
and no application mutation/deletion authority for either reader. Source inspection
confirms User::isSuperAdmin currently aliases the canonical Adviser classification
(role=admin, admin_role=adviser), not all administrators or people with an Adviser
title. manageMembers is broader because Legacy Admin is included. No new role split
or Super Admin privilege was inferred; a distinct non-Super-Admin Adviser requires
an approved trusted identity mapping if intended.

Updated ledger design/access test plan/approval checklist, B4 matrix, Stage 2 plan,
B4 results and current handoff. Reader population is **approved, not implemented**;
schema/indexes, DB append-only grants, audit failure/volume semantics, privacy/
retention and exact foundation implementation still require approval. No ledger,
runtime policy, migration, test/database/browser action or Git publication occurred.
Transactional success guarantees, data minimization, CMS/roster deferrals and
Google-only recovery restrictions remain unchanged.

## B4 final architecture review — Batch A authorization package

Created [the final architecture review](docs/phase8-b4-audit-ledger-final-architecture-review.md)
with exact proposed MySQL ledger DDL (Markdown only), model/writer/policy/DTO/test-source
manifest, privilege matrix, JSON/text/binary bounds, index/storage scenarios, explicit
failure/external-effect/session limitations and A–D implementation/acceptance gates.
Static source inspection confirmed MySQL config and source package versions plus
local defaults versus database-backed production recipe; no runtime grants, credentials,
table engines or actual deployed version inspected. No executable migration created.

**Outcome: ready to request explicit Batch A source implementation authorization,
not authorized to implement or execute migrations.** Database-enforced append-only
and live collection require DBA/grant/durability/retention decisions and later evidence.
Approved canonical UIM Super Admin/Adviser read access remains server-policy-only,
with no edit/delete ability. No public audit endpoints or route/proof integration in A.
Account-history retention, external-effect/session protocol, provisional 12-month
privacy/holds/disposal and exact support-channel/recovery remain relevant later blockers.
CMS/roster identity remapping and Phase 8.7 remain deferred; no B3/B4 acceptance claim.

Updated proposal/plan overlays, B4 results and current progress. Verification restricted
to read-only source/Graphify, static schema analysis/document checks and scoped Git
inspection. No DB queries, app bootstrap, tests/builds, browser mutations, migrations/
resets/seeds, grant changes, staging/commit/push or deployment. Await explicit Batch A
approval; its eventual source approval does not authorize B/C/D or migration execution.

## B4 Batch A — authorized foundation source implementation

Implemented only the [final review](docs/phase8-b4-audit-ledger-final-architecture-review.md)
§12's exact 13-file source/test/config manifest. New migration source reproduces the
approved DDL and has a refusing down; no migration was executed. Added immutable
attribution, fixed bounded action/payload contracts, same-connection transactional
writer guards and dedicated persisted canonical Super Admin/Adviser read policy.
There are no audit reader routes/dashboard/export endpoints, protected mutation
gates, new recovery, provider/middleware wiring, purge, DB grants or external effects.

Database-independent PHPUnit and source guards were run without Laravel app bootstrap
or project PHPUnit configuration; Feature tests were authored but not executed.
Artisan was used only for file scaffolding with environment-file lookup redirected
away from project .env files, a missing external config cache and an unusable DB
connection selector. No SQL/private environment inspection occurred. Full exact-file,
command/result, limitations and readiness records are in
[B4 results](docs/phase8-b4-implementation-results.md).

Permitted checks passed: 59 database-independent PHPUnit cases/310 assertions, five
Node source guards, all 12 PHP syntax checks, scoped Pint, nine documentation files/
79 local link references and scoped git diff --check. Preservation baseline confirms
739 unrelated source/document files unchanged; none staged or published. No real
database/privilege/transaction acceptance is inferred from mocked writer contracts.

**Ready to request separate isolated database verification**, not security/release
acceptance. Actual schema compatibility/CHECKs, atomic rollback/duplicates, effective
runtime grants and production durability remain unverified. B–D need separate scope/
execution approval. Account-history retention, session/effect consistency, provisional
12-month privacy/holds/disposal and Google-only recovery/support contact remain
unresolved where applicable. Existing S/C/N/G decisions and CMS/roster-remapping
deferrals preserved; no B3 persistence or B4 protected-route acceptance claim.

Existing dirty UI/tests/domain history/Phase 8.7 assets preserved. No migration/reset/
seed/guarded DB tests, grants, browser mutations, build, staging/commit/push or deployment.

## B4 Batch A isolated MySQL verification — blocked at preconnection gates

5 November 2026. The user authorized Batch A-only disposable-QA migration/tests but
explicitly prohibited full reset/migrate:fresh/wipe/unrelated migrations/seeding.
This process has no QA secret-directory/handoff selector, role-specific target/account/
identity settings or disposable-database marker. No authenticated QA connection,
handoff permissions, actual MySQL version, isolation, grants, cache configuration or
exclusive lock could be verified. No secret path was searched or credential file
read, and no ordinary application credentials/connection were substituted.

Independently, the required `scripts/qa/test-phpunit.sh:49–50` unconditionally runs
migrate:fresh and FolderProvisioner setup before even an exact Batch A selection;
there is no approved non-reset option. Current safety rules prohibit a direct-PHPUnit
existing-schema workaround. Therefore no preflight PDO connection, query, grant
inspection, migration, fixture mutation or guarded test was attempted. Actual MySQL
test results/assertions are **NOT RUN / N/A**, not failures or passes.

The current approved ledger down unconditionally refuses schema disposal. This
differs from the request's schema-removing rollback expectation; no architecture or
migration change was made. Acceptance must check safe refusal unless a separately
reviewed disposal change is authorized. No effective QA/runtime INSERT/SELECT/UPDATE/
DELETE/ALTER/DROP capability is asserted without grant evidence.

Fresh non-DB checks passed: **59 pure cases/310 assertions, five Node source guards,
12 PHP syntax checks, scoped Pint and QA shell syntax**. The exact 13-file foundation
and requested docs/QA safety sources were inspected; no source/test/guard edits.
[B4 results](docs/phase8-b4-implementation-results.md) records commands, missing
selectors, source-versus-DB limitations, outcome matrix and required next approvals.

**Acceptance BLOCKED:** QA environment BLOCKED; migration, persistence, real transaction
and persisted reader-policy tests NOT RUN; database append-only NOT VERIFIED.
Next action is approved protected handoff plus an approved guarded execution path
compatible with no-reset scope (or separate exact reset/setup authorization), then
fresh independent preflight/lock and Batch A-only tests. Batch B source could be
separately authorized but is not begun or justified as Batch A acceptance. B/C, public
landing, existing histories/policies, grants and all publication/deployment remain untouched.

## B4 Batch A QA blocker resolution — non-reset design only

Created [the guarded non-reset execution proposal](docs/phase8-b4-non-reset-qa-proposal.md),
with exact future runner/migration/test commands, handoff fields, same-lock/preflight/
identity/grant/config requirements, narrow patch scope and separate execution approvals.
No executable QA script or test patch applied; no database or preflight connection.

Confirmed two reasons the old command cannot simply be shortened: the runner always
resets/provisions folders before passing test arguments, and Tests\\TestCase::setUp
also provisions folders for each test. Laravel's path-limited migrate can initialize
its repository/schema state, so a reviewed already-provisioned QA baseline is mandatory.
The proposal neither creates that baseline nor weakens identity/target/grant guards.

All eight existing ledger database methods plus policy cases can use new disposable
fixtures without clearing unrelated tables after the narrow setup/boot change.
Additional coverage remains a source-approval/test step. Commit/rollback tests must
keep real transaction boundaries; ledger down must remain evidence-preserving refusal,
not an implicit DROP. No architecture/disposal or database privilege change is proposed.

Only the new proposal and three status documents changed. QA/database acceptance stays
BLOCKED pending source review, protected operator handoff, baseline evidence and exact
locked invocation approval. Batch B/C, migrations/resets/seeds, credentials/grants,
commits/pushes and deployment remain untouched. Verification is static documentation/
proposed-shell-grammar/diff/preservation only, not an execution-readiness safety pass.
