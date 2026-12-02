# CHS SC / UIM Agent Guide

## Honesty, Transparency and Critical Thinking

- Lead findings and completion reports with blockers, failures and unresolved risks before successful outcomes. State uncomfortable truths without hiding, minimizing or sugarcoating problems.
- Challenge assumptions and decisions that are incorrect, impractical, unsafe or unnecessarily complicated. Do not agree merely to satisfy the owner.
- Prioritize correctness, security, maintainability, usability and practical constraints over pleasing the owner.
- Clearly distinguish verified facts, assumptions, recommendations and unverified claims. Support conclusions with concrete evidence, not confidence or speculation; mark unverifiable facts `TODO: verify`. Passing source checks are not proof of successful runtime behavior.
- Never report a task as complete while required work remains unfinished. Disclose failed tests, unresolved defects, regressions, skipped checks, technical debt and known limitations, including verification omitted under the tiers below.
- Explain compromises and their consequences, especially for security, reliability and production readiness. Recommend simpler or better approaches when available and explain their trade-offs; do not manufacture problems, exaggerate risks or introduce unnecessary complexity.
- Admit mistakes immediately and correct them rather than defending previous decisions.

Be direct, constructive and concise. The objective is a reliable system, not reassurance that every owner decision is correct.

## Efficiency

- Do the minimum needed; keep replies brief and say what changed and where.
- Do not run builds, full suites, or linters unless the task tier requires them or the user says `verify`. `skip checks` disables checks.
- Do not refactor unrelated code. Read only requested files and direct imports; use targeted grep/glob, not broad sibling/directory scans. Activate a skill only when clearly needed.

### Verification tiers

- **Small** (UI/CSS/copy, single-component fixes, config): make the change and stop. No Pint, tests, browser checks, or builds; at most a cheap syntax/type check on the changed file.
- **Medium** (new logic, backend changes, multi-file edits): `vendor/bin/pint --dirty` and only related tests (file path or `--filter`). No full suite or build.
- **Large** (new features, migrations, auth/permission changes, or user-requested full verification): Pint, focused tests, browser check, and `npm run build`.

## Project

For email notifications, first read `docs/EMAIL_NOTIFICATION_IMPLEMENTATION.md`.
Member email is native Laravel: `MemberEmails::queue()` writes a deduplicated intent
row inside the owning transaction and `SendMemberEmail` delivers after commit on the
existing `notifications` database queue. Email is disabled by default
(`UIM_EMAIL_NOTIFICATIONS_ENABLED`). Approved workflow producers reuse existing
recipient selection; keep in-app notifications database-only and do not add guest
email, preference screens or provider services. Guards: `MemberEmailTest`,
`member-email-source.test.mjs`. No migration/DB/mail acceptance exists; H0–H7 remain
gated and production is NO-GO.

Supported test entry points: `composer test` uses the guarded PHPUnit runner;
`npm run test:browser` is offline/source-only; app-booting browser scripts use
`scripts/qa/test-browser.sh` with one explicit selection and the existing prepared
target. `scripts/test-disposable.sh` and standalone async-mail smoke commands are
deprecated refusal stubs. Preserve all preflight/grant/lock/reset boundaries.
The Phase 10A focused PHPUnit runner is `scripts/qa/run-phase-10a-focused.sh`
with the owner-approved source identity as its sole argument; a vendored source
inventory checker verifies the exact current identity before the runner consumes
the private handoff or dispatches the fixed 20-file selection after read-only
preflight. The approved identity is not stored in the repository or runner.
Implementation checks do not authorize a run. Handoff parsing and child allowlists
remain fixed; unconsumed handoff fields do not enter either child environment.

Functional-completion batch (1 December 2026): all audited BROKEN/MISSING units now have
connected source; matrix is 0 verified / 114 unverified / 2 partial / 0 broken / 0 missing
/ 6 blocked / 2 N/A. No DB/HTTP/browser/worker/mail acceptance ran. Read
`docs/FULL_FUNCTIONAL_COMPLETION_REPORT.md`, `docs/REMAINING_BLOCKERS.md` and
`docs/IMPLEMENTATION_CHECKPOINT.md` before release work. New anonymous intake is closed
by default; legacy delivery stays enabled for existing obligations pending the owner
cutover decision.

Current source (2 December): HEAD `1ca896a25db9331a47e040f4fb1e330db2c66cf4` on
`main`/`origin/main`; the current implementation runtime/test/CI identity is
recorded in `docs/QA_AUTHORIZATION_REQUEST.md`. The Phase 10A runner requires the
owner-approved source identity as its first command-line argument; no approved
identity is stored in the repository or runner. Prior execution approvals do not
authorize the current source. The 1 December continuation results were recorded on
the prior identity
`2da7de528f1f74bd53711e59a0197b6db4ac686d9572164719d3311c27592e26`: selected pure
PHPUnit 51/271, offline `npm run test:browser` 667/667, focused Pint/PHP/Blade
syntax checks and the external-output Vite build passed with the optional
`fontaine` warning. Those counts have **not** been rerun on the current source.
Repository-wide Pint still has six unchanged baseline violations.
No DB/Feature, authenticated browser/UAT, queue worker, SMTP, production or deploy run
was performed. H0 remains 29 unresolved and unattributed; the current QA launcher has
no H0 candidate launch mode. See `docs/FINAL_RUNTIME_ACCEPTANCE_REPORT.md`,
`docs/QA_AUTHORIZATION_REQUEST.md`, `docs/H0_FAILURE_TRIAGE.md` and
`docs/RELEASE_READINESS_CHECKLIST.md`. These references grant no execution authority.

Documentation navigation is in `docs/README.md`; root-document relocations are mapped
in `docs/reports/repository-organization-2026-11-22.md`. Use those paths rather than
recreating root reports. Before future moves, review script/test/CI/deployment path
references and validate affected links. Keep H5 source and evidence identities intact;
historical prompts and reports are references, not new execution authorization.

Hostinger Premium is the final production target. Read
`docs/HOSTINGER_IMPLEMENTATION_PLAN.md` and `docs/E2_HOSTINGER_TRANSITION_REPORT.md`
for H0–H7 work. This integration worktree preserves the original MySQL QA controls;
they are not production prerequisites. Case 01's failed-revoked terminal state is
independently inspected; owner-only post-recovery observations and conditional
retirement acceptance must remain explicit. H0 integration/commit is authorized;
H2–H7, live tests, disposal, push and deploy are not. Keep private evidence and
generated assets outside the integration commit. Production remains NO-GO.
For current release status, `docs/RELEASE_READINESS_CHECKLIST.md` is authoritative;
the functional matrix is its feature-level appendix. The three proposed gates group
the retained H0–H7 criteria without waiving any unresolved blocker. `OPERATIONS.md`
and the Hostinger plan describe the target profile; VPS/Railway/container deployment
documents are historical/alternative only.

For website changes, consult the relevant installed OpenCode skill in
`/home/joed/.config/opencode/skills/<skill>/SKILL.md` before implementation
(for example, `ui-ux-pro-max` for UI work, `tailwind-theme-builder` for Tailwind,
`laravel-expert` for Laravel, or `web-performance-optimization` for performance).
Apply its relevant guidance alongside this repository's project and safety rules.

Laravel 13 / PHP 8.5, MySQL, Blade + Vite, Tailwind 4. Public CMS landing page, member portal, admin portal; one `web` session guard (`App\Models\User`), one browser session per account, Google sign-in via Socialite. Deep references: `docs/agents/` (`directory-and-behavior.md`, `roles-and-policies.md`, `frontend.md`, `qa-and-commands.md`, `security-and-gotchas.md`).

For Phase 8 continuation, read [the current handoff](docs/phase8-ui-progress.md) before implementation or QA. It records verified scope, remaining gaps, Oracle staging/production blockers and the next approval boundaries; component contracts remain in `docs/FRONTEND-CONVENTIONS.md` §12.
Client visual corrections and their remaining password/assignment gates are recorded in `docs/phase8-client-corrections-report.md`; do not treat presentation verification as backend security acceptance.
Latest completion work is in `docs/reports/PHASE8_IMPLEMENTATION_RESULTS.md`: metric chart/table switching, Committee Request dialogs, assignment pending-removal/Undo and now B3 persisted-comparison source integration. `phase8-completion-source.test.mjs` and `protected-actions-source.test.mjs` guard these contracts; B3 persistence and B4 database acceptance remain pending, not completed by UI checks.

B4 Batch A/B reusable source and partial C existing-handler integration now exist; migration and guarded DB tests have **not** run. `docs/phase8-b4-implementation-results.md` records exact coverage/gaps. Required success uses the exact owning MySQL transaction/resource; observations require a post-rollback transaction. ActorStepUp verifies current-actor body proof each submission, never target credentials or session freshness. Preserve early sensitive-value capture, no-trim/no-flash and cleanup. Only exact file/Redis/Memcached failure-counter stores are supported (DB counters would roll back); shared 5/actor + 30/IP failure limits survive success. Member edits compare locked persisted tuples/legacy/expiry, not removal flags. Mixed media saves refuse before effects pending cleanup integration; A1/P1/P2/R1/G5/I2/M1 remain unfinished. Do not add recovery/read/proof endpoints or execute the ledger migration/infer runtime append-only grants. Pure Unit tests use vendor autoload/`--no-configuration`, no app boot; `protected-actions-ui.mjs` is offline synthetic DOM only. Feature tests remain independently gated. Ledger `down()` refuses disposal.

## Safety — preserve these invariants

For private-file cleanup, folder ZIPs or recovery diagnostics, read
`docs/PHASE_2_CRITICAL_REMEDIATION_REPORT.md` and the Phase 2 section of
`docs/agents/security-and-gotchas.md`. Both cleanup commands are report-only:
apply fails before DB/storage access pending writer coordination. Pure/source
regressions do not authorize destructive pruning or close DB/HTTP acceptance.

H5 closeout (22 November): named automated acceptance CLOSED, U01–U18 18 PASS /
0 FAIL; selected MariaDB batch 59 tests / 379 assertions PASS. Final evidence remains
outside Git at `/tmp/opencode/h5-uat-contpijjatx0`; prior evidence/resources and
source identity are retained. All one-shot intents remain consumed. H6 Hostinger
staging is next but separately gated; manual/provider/deployment acceptance remains
unverified and production stays NO-GO. Read `docs/h5-authenticated-uat-results.md`
and `docs/h5-git-closeout.md` before release work. Conventional QA guards:
`simple_mariadb_qa_test.py`, `h5_browser_uat_test.py`, `h5-form-csrf.test.mjs`,
`h5-failure-isolation-source.test.mjs`, `h5-final-three-source.test.mjs`,
`h5-u17-source.test.mjs`. No live rerun, disposal, push or deploy authorized.

Conventional H5 preparation (22 November): `docs/h5-simple-mariadb-qa.md` proposes a
separate disposable 3317 path using Laravel Migrator and three existing Feature files.
Its scoped TestCase integration was owner-approved/applied for one attempt, which failed
at the initial Laravel connection (QueryException 2002); PHPUnit never started. The new
container is stopped and resources/evidence retained. No retry/restart/disposal without
new approval. Existing H5 runners/MySQL/Batch D controls remain unchanged. Offline guard:
`tests/Unit/simple_mariadb_qa_test.py`. No H5 runtime acceptance.
Transport diagnosis subsequently confirmed missing effective host publication; direct
container TCP greeted `13.0.2-MariaDB-ubu2604`. A source-only fix uses a conventional
bridge and requires exact running loopback bindings plus host TCP before DB effects,
enforced by the same focused guard. The documented old-resource replacement procedure
still needs explicit approval; no silent removal/reuse or automatic retry is permitted.
The approved replacement subsequently applied 54 migrations and ran 59 tests/378
assertions with one MySQL-code assertion failure. That test now expects exact driver
codes (3819/4025). The separately approved retained-only `rerun-simple-mariadb-qa.py`
attempt passed 59 tests/379 assertions, 0 failures/errors/skips, including both exact
4025 JSON rejection assertions. No migrations/recreation/disposal; container stopped,
resources and evidence retained. This accepts only the selected MariaDB database batch,
not full H5/role/browser/deployment acceptance. No further live operation is authorized.
See the current H5 report and `/tmp/opencode/h5-simple-k3mlyssc/sanitized-acceptance.json`.
Authenticated H5 UAT subsequently ran once: U01–U03 PASS, U04 FAIL on the harness's
absent CSRF-meta locator, U05–U18 BLOCKED; 3 browser groups/59 completed assertions.
Browser/app/container stopped; new browser account/11 fixtures/evidence retained at
`/tmp/opencode/h5-uat-kf7jft8o`. No automatic retry or post-failure repair. See
`docs/h5-authenticated-uat-results.md`; first-run account/intent collisions must not be
cleared/bypassed. New approval is required for harness correction/retained continuation.

Latest H5 final-three attempt (22 November) completed: U14/U15 PASS; U17's Cancel
focus PASS but later mobile-filter locator timeout leaves the combined retained matrix
17 PASS/1 FAIL. H5 remains OPEN. Browser/app/exact container stopped; evidence and
resources retained at `/tmp/opencode/h5-uat-contpszd4k4m`. Read the latest H5 report
before continuation work. The fixed final-three intent is consumed; preserve it.
New correction/execution requires owner approval; no automatic retry. Exact-selection
and diagnostic contracts are guarded by `h5-final-three-source.test.mjs` and
`h5_browser_uat_test.py`; prior PASS objects/evidence must remain unchanged.
U17-only correction is source-prepared, unexecuted: existing navbar toggle hook,
two login actors, exact `--groups U17`, all 17 other PASS groups preserved and a
separate one-shot intent. See the report before requesting fresh execution approval;
`h5-u17-source.test.mjs` guards this preparation. The consumed intent stays untouched.

Subsequent approved U17-only execution PASS (22 November): 24 group assertions,
36 with setup, two actors; retained/current U01–U18 matrix 18 PASS. Named H5
automated acceptance can close, not manual/device/engine or deployment acceptance.
Browser/app/exact container stopped; all prior PASS evidence and resources retained.
Latest evidence: `/tmp/opencode/h5-uat-contpijjatx0`; see the H5 report's final section.
U17 intent is now consumed too; no further live operation or retry authorized.
Production remains NO-GO. Earlier OPEN/preparation paragraphs above are historical.

H5 MariaDB Part 2 is offline-only: `scripts/qa/h5-mariadb.py:rehearse()` accepts the
fixed `OfflineAdapter`, never live drivers/callbacks. Its four-directory/lock/approval/
ordered-journal/identity flow uses synthetic observations; reports never attest runtime
success. Keep `main()` and both H5 wrappers operationally disabled, preserve Part 1
authorization and MySQL/Batch D gates. Guards: `tests/Unit/h5_runtime_test.py`,
`tests/Unit/h5_mariadb_test.py`, `tests/browser/h5-mariadb-wrapper-source.test.mjs`.
See `docs/phase8-h5-mariadb-preflight.md`; independent trust/custody and live acceptance
remain OPEN. This preparation is not Part 3 or permission to execute.

H5 post-review correction: committed-journal success requires process-local
file/directory-fsync acknowledgements bound to unchanged receipts; never reconstruct
them from disk or allow restart/fork adoption. Unacknowledged commits block operations
and finalization even if recovery-marker persistence fails. Durable recovery remains
PARTIAL/OPEN, not solved by the local witness. Container attachment NetworkID must
equal the observed network ID and retain prior-receipt binding. Regression owner:
`tests/Unit/h5_post_review_test.py`; H5 execution remains NO-GO.

H5 Stage A v2 contracts live in `scripts/qa/h5_trust_contracts.py`, guarded by
`tests/Unit/h5_trust_test.py`. Assessments are synthetic and always deny execution
authority; live authorization/direct invocation refuse. Preserve v1 and CLI refusal.
For v2 source, provider or recovery work, read the Stage A section of
`docs/phase8-h5-mariadb-preflight.md`; independent custody and durable recovery remain
unimplemented. Synthetic intent/head bookkeeping is not runtime evidence or permission
to register live providers, issue approvals or begin Stage B.
Stage A completion guards retain the original deadline across consecutive clock
checks, declare every recovery inspection's DB dependencies, and verify guarded
pre/post-reservation custody snapshots/acknowledgements in `h5_trust_test.py`.

Latest 6 November Batch C continuation supersedes the historical partial/mixed-photo
block above: approved A1/P1/P2/R1/G5/I2/M1 operations now have source integration (22
existing routes total). `docs/phase8-b4-implementation-results.md` is authoritative for
exact scope/exclusions. ProtectedCommand/Scope require locked actor/session/policy,
persisted delta, fresh proof and owning-transaction audit; effects are post-commit,
one-shot and causally audited. ProfilePhotoChange stages replacements first, preserves
old bytes on rollback and cleans only after commit; ambiguous results preserve files.
Cleanup/log failures warn committed/pending, never advise replay. Session revocation
uses non-null revoked markers and authoritative DB reads, not stale cache/legacy-null.
Allowlisted policy/validation denials omit targets/bodies; cloned requests share a
duplicate receipt. No full pre-observer auth/CSRF coverage or DB/filesystem atomicity
claim. A5/new direct-share/CMS/remapping/recovery remain separate/deferred decisions.
Pure/source/offline results are not runtime acceptance. Only the separately approved narrow
Batch D functional PHPUnit mode below is in scope; it does not authorize legacy Batch D or
E1–E3 witness/custody execution.

Bounded acceptance-preparation review fixed R-D1: post-commit connection inspection
failure reports pending effects without cleanup/retry/rollback. The legacy Batch D
arming path remains disabled. Owner-approved functional acceptance for the same
`tests/Feature/BatchDProtectedActionsTest.php` selection is available only through
`scripts/qa/test-phpunit.sh`, which issues its test-specific marker after locks,
identity preflight and disposable-schema reset. This narrower run is not full Batch D:
it provides no per-case grant revocation, external witness/custody or
`deployment_append_only` evidence. Never set the marker directly, bypass the runner,
or extend the fixed Batch A runner.
`batch-d-preparation-source.test.mjs` guards preparation by reading text only; the
operator gates/target/commands/recovery are in
`docs/phase8-b4-batch-d-operator-handoff.md`, which is not an approval. E0 offline
preparation is consolidated in `docs/phase8-10-e0-readiness.md`: the 51-case manifest,
grant/retry/witness contracts and unapplied arming patch were reviewed; Q-6/Q-9/Q-10/Q-12/
Q-14/Q-15 are owner accepted (18 November) and the reviewed Q-9 instance-lock patch is
applied. A later owner-approved source amendment adds contracts for the 30 previously uncovered
cases and allowlisted reason-code evidence; the measured source fingerprint is
`d415205190db2e78b70ce7c95a67e1769f925229fc9873da9f5186a9c13058d9`. Independent review and
owner acceptance of this fingerprint are pending. The dry-run-first root helper is
`scripts/qa/prepare-batch-d-custody.sh`; it was not applied. Witness collection is prepared
through `pdoQuery(PDO)` and `docs/phase8-10-batch-d-witness-window.md`, but `connect()`
remains disabled. Durable preservation is prepared in
`scripts/qa/preserve-batch-d-witness.sh`; contracts are source-prepared for all cases, but
runtime event completeness remains **NOT VERIFIED** and Batch D remains unarmed. The
narrow `scripts/qa/fresh-qa-launch.sh`/`fresh-qa-launcher.py` entry has source-check
mode only: `apply-baseline` unconditionally refuses because no external approval
verifier/issuer exists. Valid-looking claims, env flags, self-computed digests and the
shared flock cannot mint authorization. Current B4 results contain review findings,
remaining gated coverage and the Phase 8.10 rendered-portal checklist. A5 provisioning/
new direct-admin share creation remain unresolved policy extensions. No live acceptance.

- Never read, print, copy, hash, grep, log, commit, or paste `.env`, credentials, private storage, database dumps, or generated UAT passwords. **Permitted exception:** invoking an already-approved isolated QA runner (for example `scripts/qa/test-security-audit.sh` or `scripts/qa/qa3316-a5-launch.sh`) that opens and consumes its own private handoff internally. The runner must enforce its approval id/window, handoff digest, mode, source/target identity, instance lock and destructive-operation gates; do not inspect or reproduce the handoff contents.
- Document upload XHRs must not automatically replay after an uncertain outcome; HTTP 422 alone is not proof of no write and remains guarded. The offline `tests/browser/upload-no-replay.test.mjs` guards this behavior. This is not server-side idempotency or runtime acceptance.
- Native form submission must retain the selected submitter's value; `tests/browser/b1-submit-runtime.mjs` exercises synthetic native form events offline. B1/B2 implementation evidence and remaining authenticated acceptance are in `docs/uim-remaining-work-progress.md`.
- Documents use private `documents` storage and policy-checked streaming, never public URLs; only `approved` documents may be shared.
- The browser harness has no legacy destructive path. `bootApp()` refuses before any
  database work unless `UIM_UNIFIED_QA=1` (via `scripts/qa/test-browser.sh`) or the exact
  authorized Phase 2 target is configured; both require an already-migrated target.
  Destructive artisan commands accept only disposable `test_uim_*` schemas — `chs_uim`
  and `chs_uim_test` are protected regardless of credentials, ports, usernames or reset
  flags. Guard: `tests/browser/harness-safety-source.test.mjs`.
  Unified QA resets are refused by the JavaScript helper too; only the existing,
  separately authorized `prepare-browser-write.sh` lock/preflight path may reset.
  Batch A1 browser preparation is in `docs/reports/batch-a1-qa-preparation.md`:
  the focused `--a1-workspace-only` selection requires browser-write preparation
  and new execution approval; `request-workspace-navigation.test.mjs` guards scope.
  Bounded no-op reconciliation is separately source-prepared in the same report:
  `prepare-browser-write.sh --a1-noop-migration` uses an exclusive lock and a
  source-pinned, exact pending migration; default shared preparation stays intact.
  `a1-noop-migration-source.test.mjs` guards no-reset/no-seed/no-fallback contracts.
  No live invocation is authorized by this source preparation or its env flags.
- Migrations are additive; never edit an applied migration. Never weaken/delete tests, policies, validation, throttles, or security checks. Authorization is enforced by policies / `@can`; sidebar visibility is not authorization.
- Do not use `git reset --hard`, `git checkout --`, or destructive cleanup. Preserve existing worktree changes. Do not add dependencies or top-level directories without approval.
- Unknown or missing committee keys fail closed. If a request conflicts with policy, migration, test, or security invariants, stop and ask.

## Conventions

- The 23 November shared modal redesign supersedes older decorative/member-size
  contracts below: no corner-art backgrounds; shared white 16px-radius panels,
  compact type and 440/600/840px tiers. See `docs/agents/frontend.md` and
  `docs/reports/shared-modal-option-a-redesign.md`. Preserve runtime hooks, proof,
  high-risk Cancel focus/order, logout order and mobile sheet ownership.

- Committee Request Option A workspace contracts and the offline guard are in
  `docs/agents/frontend.md`; see `docs/reports/committee-request-option-a-parity.md`
  for visual verification limits. Sidebar `_actions` presentation remains opt-in.
  Both portals register the related-request
  `fulfillment` route (same policy, no new permission) and the draft `edit`/`draft.update`
  routes.

- Committee, Document Request/Offer and committee-scoped Guest Request cards use the
  presentation-only `x-request.overview`; “View full details” links to an existing or
  policy-scoped show page. Keep each family’s visibility scope and action gates separate.
  Executive Guest Request oversight stays identity-free and read-only; public intake,
  signed receipt and delivery capability routes are not authenticated detail workspaces.
  `request-overview.js` delegates card clicks to `UIMModal` and ignores nested controls.
  Source/offline guard: `tests/browser/request-sections-unified-source.test.mjs`.
  Rendered/authenticated acceptance remains unverified.

- Committee Request `_management-actions` exposes creator
  `editDraft` (dedicated edit page, locked and revision-checked save, `draft_updated`
  activity) and existing `cancel` withdrawal only. No delete route, soft-delete or
  retention change exists; permanent draft deletion needs an owner decision. Guards:
  `tests/Unit/CommitteeRequestDraftTest.php`, `request-management-source.test.mjs`,
  `request-overview-offline.mjs`. Do not infer runtime acceptance from source guards.

- Expanded H4 A/B assistance and convenience contracts are in `docs/agents/frontend.md`
  and `docs/H4-BATCH-AB-DISPOSITION.md`: one shared help dialog; opt-in nonpersistent
  counters/file summaries; modifier-state Caps Lock warnings; escaped reference copying;
  curated print targets excluding forms/proofs/signed links. Preserve existing modal,
  recovery and upload/replay owners. Source, pure-Unit and zero-network browser guards
  are listed there; none establishes authenticated H5 or manual AT acceptance.

- For shared sheet isolation, scroll-discovery rails, mobile filter keyboard containment, Files pagination or
  native upload focus, read `docs/agents/frontend.md`'s H4 section and preserve its
  focused offline guards. The H4 audit is not H5/runtime or manual AT acceptance.

- B6 upload/copy effect ordering is recorded in `docs/uim-remaining-work-progress.md`
  and `docs/agents/security-and-gotchas.md`. Recheck a rejected source under lock
  before storage; copy provenance belongs in the upload transaction. Candidate
  cleanup requires confirmed rollback on the original PDO; uncertain outcomes
  preserve bytes. Copy notifications wait for the outermost commit and cannot
  turn committed uploads into failures. Enforce with `DocumentUploadFailureTest`
  (vendor-autoload/`--no-configuration` only) and `b6-effect-order-source.test.mjs`.
  No general idempotency, A5 provisioning or DR/contact extension is implied.

- For page-module initialization/teardown, folder-info targets and roster discovery,
  use the B3 contract and focused offline guards in `docs/agents/frontend.md`.
  Dashboard Committee Workload is now bars-only and always displays every scoped
  committee, including zero-work rows; no table or visibility toggles. Preserve
  date filters, accessible signal summaries and lifecycle teardown. Enforced by
  `dashboard-workload-source.test.mjs` and `b3-navigation-runtime.mjs` offline;
  this presentation correction does not broaden authorization or change Analytics.

- For validation recovery, pending-effect warnings and HTTP error presentation,
  use the B2 contract in `docs/agents/frontend.md`; its offline tests enforce scoped
  nonsecret restoration without authorizing or settling a write.
  `ToastBladeTest` (vendor-autoload/`--no-configuration` only) guards shared-toast
  compilation, persistent pending warnings and complete errors/recovery output.
  Keep its PHP initialization in one block before markup.

- For confirmations, use the existing `uim-confirm.js` attributes and the B4
  N/I/C/H policy in `docs/agents/frontend.md`. Name the target/action/count/expiry
  for C actions; keep H actions' named consequences and initial Cancel focus;
  keep proof independent and never render its value. Review is presentation-only
  and must not add unapproved challenges or advertise unsupported Undo.
  `b4-confirm-review.mjs` and `b4-copy-source.test.mjs` are offline guards.
  The approved 7 November shared modal skin loads `modal-reference.css` last
  (also on public confirmations): ivory panels, green/gold corners, sage icons
  and bordered member/dossier sections. Workspace navigation is excluded.
  Preserve high-risk Cancel focus/order, logout primary-first order, all proof,
  retry/outcome copy and existing toast/dialog ownership. Source/offline guards:
  `modal-reference-source.test.mjs` and `modal-reference.mjs`; no runtime acceptance.
  The later client correction requires actual layout parity, not just corner art:
  centered member header, larger sections/controls and centered actions;
  Document Request (separate from Committee Request) and Folder Information get
  readable individual metadata cards. Preserve dynamic folder hooks/hidden proof
  forms. Member visibility controls reuse `profile-password.js` without password
  restoration. The expanded offline guards cover all four dialog families.
  The approved New-Member composition is create-only (`member-create-reference`):
  960px panel with `new-member-corners.svg`, 64px header icon, 54px section icons,
  44px controls, 148×134 photo preview and centered 158px/260px footer actions.
  V26 sets `#memberModal` geometry, so create rules must keep the higher-specificity
  `.uim-modal#memberModal .uim-modal-panel.member-create-reference` selector and
  load after V26. Edit mode shares the section rhythm (icon beside heading, rounded
  cards) at the portal width; its `.member-danger-section` must stay a bounded
  two-column grid because the actor-password form's percentage-width input
  collapsed the danger copy when both were flex siblings. Every other dialog stays
  unchanged.

- For public overlays and async contact/request forms, follow the B5 contract in
  `docs/agents/frontend.md`: bounded trap/inert/return, Escape yields to a shared
  confirmation, one request owner, known-4xx safe-to-retry, unknown outcomes stay
  guarded with reload-first copy, and 422 preserves values with linked field
  errors. Copy may say queued, never delivered. `b5-public-contact.mjs` and
  `b5-public-contact-source.test.mjs` are offline guards. The approved contact
  visual refresh stays `#contactModal`-scoped; retain its backend-aligned 5,000
  counter, linked help, closed-state inertness and visualViewport offset/height.
  `b5-contact-visual.mjs` covers authored markup/CSS offline, not real mail delivery.

- For backend changes, identify the route family/auth boundary in `routes/web.php`; put reusable validation in Form Requests, enforce authorization in policies, and scope before `findOrFail` when 404 behavior is expected.
- Keep controllers thin: multi-write transitions, locks, notifications, storage cleanup, and activity belong in the owning service. Update model fillable/casts/relations and factories as needed.
- Validate upload extension, detected MIME, and size; store privately and retain policy-checked streaming. Prefer existing Blade primitives; add `public/js/pages/*.js` only when server HTML cannot provide the interaction; pass config via `data-*`.
- Create Laravel files with `php artisan make:* --no-interaction` (`make:class` for generic classes). Prefer named routes, factories (most tests are Feature), explicit PHP types, curly braces, constructor property promotion, and PHPDoc array shapes.
- Confirm package versions and consult version-specific docs before relying on unfamiliar APIs. Use read-only Boost DB queries, not destructive Tinker. If `.ai/rules/` exists, read its index and matching rules before editing.

## Repo-specific notes

- Committee identity comes from `config/committees.php` through `App\Services\CommitteeRegistry`: three stable keys (`cfim`, `chear`, `cads`) and seven synthetic `demo-*` slots. Demo entries load only when `committees.allow_demo` is true (local/testing default, false in production) and must stay labelled `DEMO / UNVERIFIED`. Unknown or demo-disabled keys fail closed.
- `AllCommitteeActivationTest` and `tests/browser/all-committee-workflow.mjs` cover all ten slots. Internal document and committee-request flows use Project Head submission → explicitly assigned active Committee Member review → configured Facilitating Officer decision; existing pending and imported records retain their recorded paths. The browser harness wipes `chs_uim_test`; reseed UAT with `php scripts/uat.php seed`, which runs both UAT seeders. Never run `DemoCommitteeSeeder` outside guarded testing.
- Folders are virtual `folders` rows; `documents.folder_id` is only an organizational pointer. Committee roots are private, Council Shared needs an explicit unexpired grant, and folder grants never imply document access. Moves are same-scope and change only `folder_id` plus move audit; owner, status, shares, binary path/hash, and history must not change. `FolderDmsTest` and `tests/browser/folder-dms.mjs` guard this.
- Sibling uniqueness is database-enforced by `folders_sibling_key_unique` on virtual `folders.sibling_key` (SHA-256 of scope, committee key|'', root owner key|0, parent id|0, name; NULL for archived rows), added by migration `2026_10_30_001000`. `FolderService::assertUniqueSibling` mirrors it (archived siblings allow name reuse; restore validates conflicts). Guarded by `PersonalFolderTest` + raw-SQL probes. Archived personal folders cannot be restored under current `FolderAccess::canManage` policy (client decision pending).
- Guest timestamps render `Asia/Manila`/PHT; persistence and `config('app.timezone')` remain UTC.
- The public landing reference skin is isolated in `public/css/landing-reference.css`, loaded by `uim-alternative.blade.php`. Keep published identities and existing contact/request owners; featured committee panels show their complete roster and request links directly. See `docs/agents/frontend.md`; rendered visual acceptance remains pending.
- The approved authenticated workspace layer is `public/css/workspace-reference.css`, loaded after portal/Document styles and before modal-reference. It provides cream/forest surfaces and unboxed desktop headers across sections, mobile stacked dashboard totals, responsive attention tiles and a viewport-fixed council-mark fallback on `.layout > .main::before` in both portal/Files shells. Since 10 November it also owns the minimal navbar filter panel (`.topbar-contextual>.ui-filter-card`): one eyebrow line (FILTERS · count · borderless close via `display:contents` heading in a 3-column grid), flat hairline 40px controls (44px below 768px), sort as another field, text Reset and one filled Apply; the dashboard workload popover is not in scope and the `filter-toggle.js` hooks are unchanged. No new data lookups or scroll handlers. Preserve Documents V2 geometry/handlers, opaque content cards, modal ownership and the 1024px navigation boundary. Guards: `workspace-reference-source.test.mjs` and zero-network `workspace-reference-offline.mjs`; these do not change Phase 8.9 status or establish live acceptance. See `docs/agents/frontend.md`.
- Documents grid cards (11 November) are refined in `workspace-reference.css` over the untouched V2 geometry: folder icon tile + name + `scope · count`, `docs-card--shared` (gold tile) and `docs-card--demo` (dashed; the DEMO / UNVERIFIED scope must wrap, never truncate) set in `folder-card.blade.php` from `isShared()`/`CommitteeRegistry::isDemo()`, kind-tinted file tiles, status pinned to the foot, single column below 640px and 52px right padding for the 44px actions control. `x-ui.metric-chart` routes `columns` with ≤3 items to its horizontal list branch. Guards: `documents-cards-offline.mjs`, `mobile-analytics-filter-sheet.mjs`.
- Mobile system modals use `public/css/mobile-bottom-sheets.css` below 640px: fixed 90dvh-capped sheets, 44×28px grab-to-dismiss controls with 38×4px visible grips, fixed headers/tab strips, active-panel scrolling, sticky actions, compact confirmations and visual-viewport keyboard fitting. Handle taps/drags use the shared focus and dirty-form close path; verify with zero-network `tests/browser/mobile-bottom-sheets.mjs`. The same breakpoint makes the portal result toolbar (`document-list-head`) one wrapping flex line with `align-items:center`: `document-list-tools` is `display:contents`, the count keeps natural width (`flex:1 1 auto`), the icon-only `list-view-toggle` is `order:0` and the other tools (sort, primary action) `order:1`, so they follow the toggle and wrap beneath it. Request/member list pages instead place Grid/List after the search field with `:controls="<list key>"` (`data-list-view-control`), resolved by `list-view.js`; keep that binding and do not duplicate the toggle into the head. Do not use `align-items:baseline` here: icon-only buttons synthesise their baseline from the icon's bottom edge and sat 4px low. The test's toggle fixture must stay icon-only like `x-ui.list-view-toggle`. Below 640px the navbar filter panel (`.topbar-contextual>.ui-filter-card`) is the same sheet: `filter-toggle.js` clears its popover inline geometry and toggles `html.uim-filter-sheet-open` (body scroll lock); the backdrop is the card's `::before`, the grip the panel's `::before`, header cells and Reset/Apply are sticky, Escape/backdrop/close keep form values. Sheet rules out-specify base, so `[data-collapsed]` and `[hidden]` are re-declared there. The portal shell does not mount `<x-quick-actions>`; only member Requests and Committee Requests mount it page-scoped for their gated create actions (11 November), with the `html.qa-on` lane reserved in `workspace-reference.css` and the dial hidden under filter/help sheets (`quick-actions-dial.mjs`). Members/Roster put primary actions in the page header via `x-page-header`'s `titleAside` slot; request-type help is an `x-ui.info-popover` beside the title (bottom sheet below 640px). Lint compiled views (`php -l`) after Blade edits; `blade-inline-slot-source.test.mjs` forbids a directive and `<x-slot>` on one line. `workspace-reference.css` also groups the analytics period strip and sizes column charts to their data below 768px. Guard: `tests/browser/mobile-analytics-filter-sheet.mjs` (settle a frame after `setViewportSize`; Chromium applies media-dependent styles late). Rendered authenticated-portal acceptance remains separate.
- Shared tokens are in `public/css/ui.css` and `layouts/base.blade.php`; portal-only `public/css/v26.css` loads after the legacy inline rules and is filemtime-versioned. It is excluded from Documents. Reuse `x-page-header`, `x-ui.card`, `x-ui.filter-card`, `x-ui.stat-grid`, `x-ui.stat-card`, `x-ui.info-popover`, `x-ui.status-badge`, `x-ui.empty-state`, `x-modal`, `x-avatar`, and `x-app-shell`. The user explicitly approved V26 connected responsive KPI grids and visible mobile icons, superseding the earlier one-row contract. Keep an info explanation per metric; render chart/card explanations inline below section titles, without section-header buttons. `v26-visual-parity.mjs` and `metrics-popovers.mjs` enforce the new layout.
- The selected-three reference supersedes portal headers with Editorial Stack (`x-page-header`, configurable crumbs/icon and optional inline info), login with Institutional, and logout only with Focused. Page titles have no info button; explicit page guidance appears inline below the subtitle. Metric and card-level chart explanations retain their existing info controls. Subsequent client corrections require neutral charcoal modal backdrops, white autofilled login fields and test-user buttons only in local/testing with `demo.shortcuts === true` (never production). `public/css/selected-reworks.css` loads last except for Documents V2; `uim-confirm.js` retains native CSRF form submission and owns focus/ESC. Documents keeps its header/workspace. `selected-reworks-source.test.mjs` and opt-in `selected-reworks.mjs` enforce this; see `docs/selected-three-reworks-report.md` for verification limits.
- The latest supplied login image supersedes only the old Institutional skin:
  centered rounded ivory/green card, icon inputs and static glass illustration.
  Keep white autofill, neutral focus, existing authentication and gated local
  shortcuts. `login-reference.mjs` is anonymous local GET-only presentation QA;
  it never authorizes login/OAuth/demo submissions. Details are in the progress tracker.
- Latest header correction removes portal breadcrumbs and decorative corner icons: keep title/subtitle/help, not a fixed-height empty stack. Member/roster card views use shared person-card styling, two columns above 720px and one below; table view/actions stay intact. Workload controls align right; the duplicate workload date pill was removed, with the period still in help and filters. Source guards live in `selected-reworks-source.test.mjs`.
- Request workflow explanations are exposed as info actions in the floating Quick Actions dial on applicable request pages; keep the workflow classification copy out of page headers. The FAB remains excluded from Documents routes.
- Text uses `overflow-wrap:break-word`; `anywhere` is reserved for unbreakable tokens (`.document-mime`, filenames, `.cr-token`, mail/contact links); `FrontendConventionsTest` enforces this.
- Portal surfaces stay neutral (no brown/tan). `public/js/uim-confirm.js` owns modal focus/ESC/trap/scroll-lock; `public/js/pages/editor-tabs.js` owns ARIA tabs. Honor reduced motion; targets ≥44px.
- Documents pages only use the workspace shell: its UIM navigation dialog and the portal sidebar both render `x-sidebar-content` with role-filtered layout sections and shared `public/css/sidebar.css`; the modal runtime still owns drawer focus/ESC. This sidebar reuse is navigation-only; Documents V2 owns file-manager presentation. `portal-nav.js` forces full navigation across shell boundaries. Folder Locations collapses below 900px, distinct from the 1024px portal sidebar boundary. See `docs/agents/frontend.md`.
- V26 uses top-navbar-only page filters outside Documents. Documents is excluded from V26. The approved full V2 redesign supersedes the Quiet Elevation rollback: load only `public/css/documents-workspace-v2.css` on Documents/folder routes, after shared styles. Preserve Files sidebar/search, the bordered search/address bar with real breadcrumbs and attached location ellipsis, and far-right Grid/List. The latest correction puts an icon-only filter trigger immediately before the topbar bell; it opens the existing View options/filter form, anchored to that trigger. Use `x-documents.file-icon`, `x-documents.folder-card`, `x-documents.folder-menu`; `document-filter.js` owns selection, fitted menus and navigation. Keep separate Folder Information and Document Information. No Quick Actions/FAB or introductory hero. `tests/browser/documents-workspace-source.test.mjs` guards the contracts without a database; implementation and verification limits are in `docs/phase8-documents-v2-report.md`.
- Documents presentation is isolated by `layout--workspace` / `workspace-wrap`, `documents-page` and `docs-*` content/card/list classes. Do not reapply portal `admin-redesign`, `document-card`, `document-list`, `explorer-entries` or `document-list-shell` geometry to these views. Preserve `data-*` interaction hooks. The folder main pane is the desktop scroller; `docs-content` does not scroll/flex-shrink. Shared With Us reuses the existing folder-browser shared-results branch to keep Files navigation; Queue menus load the same module without a filter form. Primary Files order is Home, Recent, Starred, Network / Shared, Trash. Recent/Starred remain explicitly unavailable; Network reuses member Shared With Us or the accessible admin Council Shared root; Trash reuses admin archived documents and is unavailable for members. Sidebar-authored destinations must not inherit stale Shared/Trash URL state. Source/live guards are in the Documents workspace tests. `docs/phase8-documents-style-audit.md` records live rendering evidence; `documents-style-audit.mjs` is opt-in, local/read-only and requires a fresh personal-root preflight before member GETs.
- No `pdo_sqlite`; browser work uses UAT Chromium (`php scripts/uat.php check/seed/serve`, port 8001). Check route/config commands when framework behavior is relevant.
- Database-backed PHPUnit requires a separately authorized exact selection, fresh independent target/grant/configuration preflight and exclusive nonblocking shared flock. Default suites retain runner-level reset through `scripts/qa/test-phpunit.sh`. The only non-reset alternative is the explicit Batch A `/bin/bash -p scripts/qa/test-security-audit.sh` path from a trusted clean OS launcher (fixed migration/two files, protected handoff, independent baseline/source/migration digests, short-lived approval). The agent may invoke that runner when a current approval exists; the runner, not the agent, reads and consumes the private handoff. Its absolute isolated Python and `security-audit-php.sh`/`security-audit-bootstrap.php` no-ini integrity-only gate precede handoff access; lock acquisition still precedes live target/baseline checks. All regular source-root files, including required extensionless `vendor/phpunit/phpunit/phpunit`, are hashed; full-map revalidation precedes migration/child dispatch/PHPUnit include. Included-file checks and actual partial_revokes grant semantics remain mandatory. Old bare bash/direct helper invocations and old source hashes are invalid. Source/static checks only unless a current exact approval exists; no generic setup bypass or implicit baseline creation. Migration down always refuses disposal. `tests/browser/security-audit-qa-source.test.mjs` guards these contracts; see `docs/phase8-b4-implementation-results.md`. Historical passes/browser-login approval do not authorize a run.
- Current verified Batch A status (18 November 2026): fresh A-8 `UIM-QA-A8-20261118-01`, A-3 `UIM-QA-A3-20261118-01`, A-4 `UIM-QA-A4-20261118-01`, A-5 `UIM-QA-A5-20261118-01`, and A-6 `UIM-QA-A6-20261118-02` PASS on source-v5 `8ae88a6b17e967f958801b139797fef31f91350cc35c1a67030fb32a6cb5cbb4` at commit `75e3926`, with fresh baseline `85e571ea4210ec5784f535a2c05170ed1e0a215601fea3092948e0d8e61090d4`. A-6 applied 53 migrations, 15 CHECK constraints, 8 ledger rows and 20 fixture users; 22 tests / 115 assertions passed with 0 failures/errors/skips. Evidence: `/home/joed/uim-qa-evidence/UIM-QA-A6-20261118-02`. A-7 `UIM-QA-A7-20261118-01` PASS on the same source-v5: stage-2 runner grants `SELECT, INSERT, UPDATE, DELETE`; post-run digest `7ac151393699153bd53fa2fa7a51bee6cd83d9c868e94952368d4d4fa8370e3e`; `verify-existing` 22 tests / 115 assertions, 0 failures/errors/skips; post-verify ledger prefix unchanged, growth only; evidence `/home/joed/uim-qa-evidence/UIM-QA-A7-20261118-01`. The first A-7 attempt stopped at a preparation acceptance guard after stage-2 and witness-post-run succeeded; the recompute was valid and the continuation completed without retrying them. The incorrect `max_id=8` guard was ephemeral, not repository code; repository witness/recompute code distinguishes `max_id` (last id) from `count`, and `Qa3316AuditWitnessTest` now guards non-contiguous ids and a forged `max_id=count`. Batch D does not need the Batch A `test_uim_qa3316_audit` schema/ledger before A-8; it uses its own `test_uim_qa3316_batchd_cNN` schemas/accounts on the same 3316 container, so A-8 and Batch D are independent. Batch D remains unarmed; `deployment_append_only` remains **NOT VERIFIED**.

## Maintenance

Option B owner-local QA is now separately source-prepared in
`docs/phase8-option-b-local-qa.md`. `scripts/qa/local-qa.sh` targets only the new
`test_uim_local_b4d_20261106` / `uim_local_b4d` resources on loopback 3315, with typed
TTY consent/private inputs/resource and SQL checks/shared exclusive lock; it does not
use or bypass external authorization. Strict launcher/source-v3/Batch A/migrations
remain unchanged. Source/offline checks only are authorized. Batch D/portal remain
unarmed: finite per-case schema/app/provisioning integration and separate review are
still required; preserve the original Feature preboot refusal. No live operation,
secret generation or disposal is authorized by the guide or this source work.

Option B transport amendment (6 November) replaces the unrealizable native-publication
invariant only: native MySQL/X ports must remain null, while the original HostConfig
loopback request remains exact. A fixed `uim-option-b-3315.service` relay must be
independently observed at 127.0.0.1:3315, forwarding only to 172.30.90.2:3306 from
172.30.90.1. Private state pins invocation/PID/start ticks/canonical executable device
and inode; UID 1000, exact argv/cgroup, no extra listeners/processes and a 600-second
service lifetime are required, with >330 seconds remaining before a bounded PHP child.
Probe units are not accepted. Existing resource, consent, lock and SQL/grant guards
remain. No service launch, private-state creation, authentication or Stage 3 approval
is conferred by source changes; current results/approval boundaries are consolidated
in `docs/uim-remaining-work-progress.md`. Offline guards are `local_qa_test.py` and
`local-qa-source.test.mjs`; live expiry/identity/grant behavior needs separate acceptance.

**Active Phase 8.9 path (owner decision, 11 November 2026):** the fresh disposable MySQL
8.0.45 environment on `127.0.0.1:3316` (`docs/QA_UNIFIED_ENVIRONMENT.md`). Option B
startup and its effective-configuration collector are SUPERSEDED — NOT VERIFIED: preserved,
inactive, never passed. Keep that container and its resources untouched. On 11 November 2026
it was provisioned, passed preflight and ran the first guarded `PasswordPolicyTest`: PHPUnit FAIL,
2/7. Protected-route Feature tests using `RefreshDatabase` conflict with `ProtectedCommand`/`SecurityAudit`,
which require a top-level transaction (`transactionLevel() === 0`). They also need a test origin UUID
and a bound `active_session_id`. Never relax those production checks to suit tests. Every further
run, fix or reset needs its own owner approval. Evidence, acceptance assessment and Phase 8.10
decisions are in `docs/uim-remaining-work-progress.md`. **Phase 8.9 is COMPLETE — QA ENVIRONMENT
READY** (owner decision, 11 November 2026). That is environment readiness, not passing tests; open
findings QA-8.9-01 to 05 are tracked there. Phase 8.10 A-7 passed on 18 November 2026; Batch D remains unarmed. The paragraph below is historical.

Historical: Phase 8.9 selected QA path was fresh-instance preparation in
`docs/phase8-b4-fresh-qa-environment-plan.md`; historical recovery packets are superseded,
not permission to start/update/reuse old QA or 3314. Exact port 3315 is now added to
helper/TestCase finite allowlists under source-only approval; independent amendment
review PASS is historical; its measured source-v3 digest is superseded by the 6 November
scoped-contact/direct-Migrator source in `docs/phase8-b4-fresh-qa-readiness-evidence.md`.
Migration bytes/production contacts stay unchanged. IsolatedQaContactProvider permits
only a minimal bare-container scope and never real fallback; Application containers
cannot opt in. The exact 52-file baseline library refuses dumps/loaders/source drift;
it has no execution-token issuer. The narrow launcher is source-check-only and refuses
`apply-baseline` before files, locks, credentials or PDO; its lock/intent/observation
helpers are unit-tested offline but are not a live execution path.
`tests/Unit/FreshQaBaselineSourceTest.php` and `tests/Unit/fresh_qa_launcher_test.py`
are vendor-autoload/--no-configuration only (no app boot/DB). Independent remediation
review, renewed source-v3/runtime attestation and trusted minimal bootstrap/lock/target/
approval integration remain required; never bypass the sealed initialization contract.
No provisioning, credentials, services, baseline or runner execution is
authorized by the plan. Preserve existing guards and historical resources.

Update this guide and relevant `docs/agents/` references when routes, roles, policy boundaries, workflow states, storage rules, frontend contracts, test commands, or deployment assumptions change. Every new invariant needs an enforcing mechanism (test, type check, migration guard, or review gate). Refresh verification metadata when re-verifying this guide.

## graphify

The current code-only graph is at `graphify-analysis/graphify-out/2026-11-11/graph.json`; scope and limitations are in `graphify-analysis/ANALYSIS.md`. There is no root-level graph. Use the installed CLI's explicit output/path options rather than creating another graph directory.

Before invoking any graphify query, verify that `graphify-analysis/graphify-out/2026-11-11/graph.json` exists. If it does not exist, skip Graphify entirely and use `rg`, `find`, or direct source inspection instead. Do not regenerate the graph automatically; regenerate only when explicitly requested and necessary. Do not search repeatedly for the same missing graph file within a session.

When the user types `/graphify`, use the installed graphify skill or instructions before doing anything else.

Rules:
- For codebase questions, only run `graphify query "<question>" --graph graphify-analysis/graphify-out/2026-11-11/graph.json` after confirming the graph file exists; include this rule in any approved exploration delegation. Use the same `--graph` path with `path` and `explain`. Inspect source for missing/dynamic relationships: Blade component-tag edges and CSS behavior are not fully modeled.
- Do not refresh or regenerate the graph unless explicitly requested. When authorized, run `GRAPHIFY_OUT="$PWD/graphify-analysis/graphify-out" graphify update .` then `GRAPHIFY_OUT="$PWD/graphify-analysis/graphify-out" graphify cluster-only . --graph graphify-analysis/graphify-out/2026-11-11/graph.json --no-label`. Preserve `.graphifyignore` and `.graphify_build.json` exclusions. Explicit task restrictions against regeneration take precedence.
- Generated graph files may be rewritten whole. Preserve manual `graphify-analysis/ANALYSIS.md` commentary and unrelated artifacts; inspect/backup existing outputs before refresh. The installed OpenCode plugin currently detects only a root-level graph, so follow these explicit paths even if its reminder is absent.

## Graphify Usage

- Graphify is optional, not mandatory for every task.
- Never assume a fixed graph.json location.
- Resolve the configured Graphify output path and confirm the file exists before querying.
- If the graph is absent or stale, use direct source inspection (`rg`, `find`, etc.).
- Do not regenerate Graphify automatically or repeatedly retry a missing graph.
- Run Graphify only when dependency analysis materially improves the task.
- Prefer targeted source inspection for small fixes and documentation changes.
- Keep Graphify output concise to avoid unnecessary token consumption.
