# CHS SC · UIM — Current Project Phase Status

> **Historical snapshot (1 November 2026).** This copied Phase 7 package is
> retained as dated evidence and is not the current Phase 8/9 status. See
> [`qa-audit/PROJECT_PHASE_STATUS.md`](../qa-audit/PROJECT_PHASE_STATUS.md) and
> the consolidated Phase 8/9 handoff at the repository root.

**Assessment date:** 1 November 2026
**Repository revision:** `34edc82b2fb2e9d6569c72bc5a67161670c07bd3` (`main`, existing uncommitted UI/UX work preserved)
**Method:** Earlier acceptance evidence used the guarded unified-QA schemas.
The closure follow-up used the guarded PHPUnit runner and disposable schema.
The separately reported direct Artisan run has no recorded database identity;
this status does not certify that it avoided the protected schema. No commits,
pushes, or deployments were performed.

## Current verdict

**Master Phase 7 — TECHNICAL PASS.** The QA container was restarted and the
previous connection-refused condition was resolved. In one local guarded
shell, the private handoff owner/mode, container image/state, endpoint,
disposable schema/account, MySQL UUID/version, schema inventory, config-cache
safeguard, and schema-scoped grants were verified; `scripts/qa/preflight.sh`
passed. The six affected feature suites passed **81 tests and 673 assertions**.
The complete guarded PHPUnit regression passed **636 tests: 635 passed, one
intentional skip, zero failures, zero errors, and 6,293 assertions**. The four
frozen closure categories—committee-request audit events, blocked delivery,
denied revision preservation, and cross-account isolation—have focused
executable coverage in that passing run. PHP syntax, targeted Pint, and
`git diff --check` passed. No application defect was confirmed; the changes
were tests and evidence documentation only.

**Phase 4–6 technical acceptance is PASS in the isolated unified QA
environment.** The three focused PHPUnit suites passed with 10 tests and 109
assertions. All ten persistent synthetic accounts authenticated read-only.
Repeatable browser suites passed in the disposable browser-write schema:
261 UAT-role checks, 40 document-workflow checks, 7 portal-navigation checks,
and 10 focused Phase 4–6 checks. Formal council/client sign-off and retention
policy approval remain separate. Master Phase 7 is now **TECHNICAL PASS**.
The final guarded PHPUnit regression passed 636 tests (635 passed, one
intentional skip, zero failures/errors, 6,293 assertions). The six affected
focused suites passed 81 tests and 673 assertions. The prior authenticated
responsive-browser acceptance passed 100 checks across member and admin
routes at 320, 390, 768, 1024, and 1440 pixels. Document races,
lock/retry/timeout observations, query profiles, and bounded performance
measurements have executable evidence. The latest guarded regression also
verified committee-request event attribution, blocked-delivery state and audit
behavior, denied-revision state preservation, and paired cross-account
search/count/direct-ID/download isolation.

**Remaining limitations:** The historical direct Artisan invocation remains
unverified because its database target was not recorded. Retention and
permanent-purge policy, severity/performance thresholds, formal council/client
acceptance, and production deployment authorization remain separate
organizational decisions and are not represented as passing technical tests.
The guarded runs used only the approved disposable PHPUnit schema; no
protected database, persistent browser fixture, or retained Phase 2 resource
was targeted.

The Phase 7 coverage plan and current evidence are recorded in
[`PHASE_07_READINESS_CHECKLIST.md`](PHASE_07_READINESS_CHECKLIST.md). It
tracks the MySQL-compatible record-level authorization audit, cross-user
security testing, performance baselines, execution controls, and open decision
owners. The frozen mandatory technical criteria are closed with the current
guarded regression and focused evidence above. Historical partial checkpoints
below document the state at their respective dates only; they do not describe
the current Phase 7 verdict.

### Historical Phase 7 closure checkpoint — 1 November 2026 (superseded)

The historical 4-test/18-assertion closure run was superseded by an expanded
guarded suite with **8 tests and 49 assertions**. At that checkpoint, the full
guarded PHPUnit regression passed **622 tests, 621 passed, 1 intentional skip, zero
failures/errors, and 6,059 assertions**. It includes the expanded closure
tests and a synthetic performance measurement test (1 test, 55 assertions).
The standalone measurement captured six portal routes with seven samples
each and three 5,000-row export samples; exact values and limitations are in
[`PHASE_07_SECURITY_PERFORMANCE_VERIFICATION.md`](PHASE_07_SECURITY_PERFORMANCE_VERIFICATION.md).

The earlier direct `php artisan test` result (3 tests/12 assertions) is
**unverified**: its schema identity is not recorded. `phpunit.xml` defaults to
`chs_uim_test`, and the tested class uses `RefreshDatabase`; therefore this
record cannot certify that the prior direct run avoided the protected schema.
The test harness now rejects test runs without an explicit disposable-schema
setting; the former existing-schema exception has been removed. The prior
guarded execution used only `disposable PHPUnit schema`; it did not target the
persistent browser schema. See
[`PHASE_07_SECURITY_PERFORMANCE_VERIFICATION.md`](PHASE_07_SECURITY_PERFORMANCE_VERIFICATION.md)
for classifications and exact results.

At this historical checkpoint Phase 7 remained **PARTIAL**. Its open gaps
were subsequently closed for the frozen technical scope, as recorded in the
current verdict above and the final Phase 7 acceptance report. No claim is
made that the historical unguarded invocation left protected data unchanged.

### Prior guarded test and performance snapshot (superseded)

At this checkpoint, the handoff file passed owner and restrictive-mode checks;
the read-only QA preflight and guarded runner preflight both passed. The runner
reset only the disposable PHPUnit schema. The safety guard remained active.

The measured dataset contained 5,000 synthetic `cfim` documents and two
synthetic accounts. The query-plan probe selected
`documents_committee_key_index` (`ref`, estimated 5,000 rows, `Using where`).
The 5,000-row CSV was 705,138 bytes, completed in 350.10 ms median across
three samples, and showed a maximum 10 MiB peak allocated-memory delta in the
test process. Route-level medians ranged from 16.24 ms (member My Tasks) to
102.54 ms (admin Documents Workspace), with seven samples per route. These
are bounded Laravel test-client measurements, not browser or production
performance claims. That checkpoint's browser evidence was 314 checks plus
7 separate navigation checks; the later authenticated timing run passed 76
checks and is recorded above.

Documents Workspace Subphases 1 and 2 are completed work under the broader UI/UX modernization track. They do not replace, complete, or advance the master Phase 4–6 governance/productivity gate, and their tests must not be used as evidence for unrelated master phases.

## Status vocabulary

- **PASS:** The stated scope has current, attributable acceptance evidence.
- **PARTIAL:** Some implementation or evidence exists, but the phase gate is incomplete.
- **BLOCKED:** Work cannot safely proceed until a named prerequisite, environment, or decision is resolved.
- **NOT STARTED:** No current execution or acceptance evidence exists for the phase gate.

## Master Phase 0–9 status

| Master phase | Status | Verified position and evidence | Outstanding acceptance / dependency | Next authorized action |
|---|---|---|---|---|
| **0 — Council decisions and operational truth** | **PASS** for guarded synthetic/UAT capability; real rollout remains **BLOCKED** | The committee registry supports three stable keys plus seven clearly labelled `DEMO / UNVERIFIED` slots. Guarded tests and the Phase 0–1 evidence package cover the platform capability and fail-closed unknown/disabled-key behavior. | Official names/keys, real rosters, authorities, mail/OAuth, and client/staging sign-off are not verified. Synthetic identities are not operational approval. | Preserve demo guards. Obtain validated council identity, roster, authority, and workflow decisions before production onboarding. |
| **1 — Ten-committee operational vertical slices** | **PASS** for guarded synthetic/UAT capability; real committee onboarding remains **BLOCKED** | Historical Phase 0–1 reports record ten-committee workflow, role, responsive, and negative-path evidence, including the distinction between demo support and real council approval. | Real rosters and named eligible reviewers/approvers, supervised client UAT, and production activation remain outstanding. | Keep synthetic coverage intact; perform client-approved real identity/authority reconciliation before rollout. |
| **2 — Folder authorization and data foundation** | **PASS** for guarded-UAT scope | Phase 2–3 implementation and acceptance reports cover stable-ID folders, scoped policies, private roots, explicit Council Shared grants, migration/backfill safeguards, and preservation of document authority and binaries. | Council Shared policy sign-off, real onboarding, production migration/rollback evidence, and broader accessibility/manual verification remain open. | Preserve the accepted guarded-UAT boundary; resolve shared-area policy before operational use. |
| **3 — Folder MVP browse and safe organization** | **PASS** for guarded-UAT scope | Folder DMS evidence and tests cover browse/navigation, folder organization, same-scope movement, archive/restore, audit behavior, direct-ID denial, stale tabs, cycle/depth, and transaction protections. | No claim is made for production readiness, real council acceptance, or every manual assistive-technology scenario. | Use Phase 2–3 evidence as the folder foundation for later governance verification; do not broaden permissions without approval. |
| **4 — Retention and immutable document versions** | **PASS for technical acceptance** | Focused `PhaseFourVersioningTest` passed; isolated browser workflow and safe version-download checks passed. | Retention/permanent-purge policy and additional binary/hash reconciliation remain unapproved or deferred. | Obtain council retention/purge decisions; do not invent policy. |
| **5 — Permission-aware unified search and My Tasks** | **PASS for technical acceptance** | Focused `PhaseFiveSearchTasksTest`, 261 UAT role checks, focused search/My Tasks checks, and navigation checks passed. | Persistent workflow fixtures remain intentionally non-resettable; broader revocation/expiry direct-link browser scenarios remain deferred. | Preserve the isolated browser-write target for future focused scenarios. |
| **6 — Governance, reporting, and optional enhancements** | **PASS for technical acceptance** | Focused `PhaseSixExportTest` and focused browser CSV authorization/content/formula checks passed. | Full audit-row browser inspection and optional enhancements remain deferred. | Keep export authorization and formula protection unchanged; defer optional scope. |
| **7 — Full system integration, security, and regression audit** | **TECHNICAL PASS** | Latest guarded PHPUnit: 636 tests, 635 passed, 1 intentional skip, zero failures/errors, 6,293 assertions. Six affected focused suites: 81 tests/673 assertions. The four finite closure categories (committee-request events, blocked delivery, denied revision preservation, cross-account isolation) passed; prior 100-check responsive browser acceptance, MySQL worker races/lock evidence, and bounded performance evidence remain applicable because no application code changed. | Historical direct 3-test invocation remains unverified. Retention/purge policy, severity/performance thresholds, council/client sign-off, and production authorization remain pending organizational decisions. | Phase 7 technical work is closed. Do not start Phase 8/9 or deployment without separate authorization. |
| **8 — Comprehensive UI/UX redesign** | **NOT STARTED** as the master acceptance phase | Existing UI audits and Documents Workspace Subphases 1–2 are modernization work, not evidence that the planned comprehensive master redesign was executed or accepted. | A Phase 7 baseline, approved redesign brief, accessibility evidence, responsive/device evidence, and Phase 8 acceptance report are absent. Manual screen reader, 400% zoom, forced-colors, and real-device checks remain unverified. | Defer until Phase 7 findings justify scope. Obtain an explicit redesign brief and acceptance criteria before implementation. |
| **9 — Staging verification, council UAT, and production readiness** | **NOT STARTED** | `docs/STAGING_VERIFICATION_RUNBOOK.md` remains NOT VERIFIED. Historical readiness material is conditional and not a current sign-off. | Current staging topology, migrations, workers/retries, sandbox mail/OAuth, signed URLs, proxy identity, race/load behavior, real council UAT, and named production-readiness approval are absent. | Run only after Phase 7 and any remediation; complete the staging checklist and obtain named council/operations sign-off. |

## Documents Workspace modernization track

These are separate UI/UX redesign subphases and must remain distinct from the master Phase 0–9 gates:

| Documents Workspace subphase | Status | Verified evidence |
|---|---|---|
| **Subphase 1 — shared workspace shell and folder navigation** | **PASS** for its stated scope | [`UIM_DOCUMENTS_WORKSPACE_PHASE1_HANDOFF.md`](../../../reports/UIM_DOCUMENTS_WORKSPACE_PHASE1_HANDOFF.md) records the completed shell, navigation, responsive behavior, guarded browser checks, and isolated regression evidence. It explicitly limits the result to the workspace scope and does not claim general security or WCAG certification. |
| **Subphase 2 — explorer presentation and interaction refinement** | **PASS** for its implemented and tested scope | [`UIM_DOCUMENTS_WORKSPACE_PHASE2_HANDOFF.md`](../../../reports/UIM_DOCUMENTS_WORKSPACE_PHASE2_HANDOFF.md) and [`UIM_DOCUMENTS_WORKSPACE_PHASE2_QA_REPORT.md`](../../../reports/UIM_DOCUMENTS_WORKSPACE_PHASE2_QA_REPORT.md) record Playwright **95/95**, PHPUnit **108/108 tests and 891 assertions**, fresh authenticated Shared/Queue checks, database isolation, and fixture preservation. |

Subphase 2 limitations remain explicit: drag/drop movement and pin persistence were not independently exercised; browser authorization-denial scenarios were not part of the saved run; bulk operations, a bespoke generic context menu, and metadata editing/new Properties endpoints are deferred or not implemented. These limitations do not change the Subphase 2 PASS, but they must not be promoted to master-phase acceptance evidence.

## Evidence reconciliation

- The latest committed baseline remains [`34edc82`](https://github.com/23-74173-cpu/CHS_docu_repo/commit/34edc82b2fb2e9d6569c72bc5a67161670c07bd3); the current worktree also contains uncommitted UI/UX redesign changes that were preserved.
- The Documents Workspace PHPUnit and Playwright results are valid for their isolated Subphase 2 scope. They do not establish acceptance for master Phase 4 versioning, Phase 5 search/tasks, Phase 6 governance/export, Phase 7 security/regression, Phase 8 comprehensive redesign, or Phase 9 production readiness.
- The current Phase 4–6 assessment is technically **PASS** in the isolated
  unified QA environment. The evidence package records 10 PHPUnit tests/109
  assertions, 261 UAT-role checks, 40 document-workflow checks, 7 portal-nav
  checks, and 10 focused Phase 4–6 browser checks. Formal council/client
  sign-off remains separate.
- Historical Phase 0–3 reports remain bounded by synthetic/guarded-UAT limitations. They do not prove real council identities, production infrastructure, live integrations, or final accessibility certification.
- No credentials, database dumps, private QA artifacts, protected databases, retained fixtures, or backups are part of this roadmap update.

## Actionable development sequence

### 1. Maintain the master Phase 4–6 acceptance evidence

Use the reusable browser-write schema and the repository's fail-closed
safeguards for future repeatable checks. Do not reuse protected or retained QA
data.

1. Run `tests/Feature/PhaseFourVersioningTest.php`.
2. Run `tests/Feature/PhaseFiveSearchTasksTest.php`.
3. Run `tests/Feature/PhaseSixExportTest.php`.
4. Reconcile all Phase 4 migrations/backfills: row counts, version/blob hashes, document-to-version links, share/guest grant pinning, archive/restore state, and audit records.
5. Capture exact commands, results, skips, environment identity, limitations, and defects.
6. Keep retention/purge and other council decisions explicitly unapproved
   until signed off.

### 2. Start master Phase 7 only after Phase 4–6 acceptance

Create a current `qa-audit/prelaunch/` package covering integrated PHPUnit/browser regression, authorization/IDOR/security checks, migration/storage integrity, queue/notification behavior, accessibility limitations, performance risks, findings ownership, remediation, and sign-off. Do not use Subphase 1–2 results as substitutes for this audit.

### 3. Decide and scope master Phase 8

Use Phase 7 findings to identify justified UI/UX work. Obtain explicit approval for redesign goals, responsive/accessibility criteria, supported devices, and acceptance evidence. The completed Documents Workspace subphases may be reused as a baseline, but are not a blanket Phase 8 acceptance.

### 4. Execute master Phase 9 after Phase 7 and approved remediation

Run the staging verification checklist against the current release candidate, including migration rehearsal/rollback, private storage and signed delivery, workers/retries, sandbox email/OAuth, proxy/session identity, race/load checks, real council UAT, and named production-readiness approval.

## Explicit approvals required before future implementation

Before any work beyond the next acceptance task, obtain explicit decisions for:

- Retention duration, purge authorization, and immutable-version/reapproval semantics.
- Formal Phase 4–6 client/council acceptance and Phase 7 entry authority.
- Whether Phase 6 needs templates, saved filters, ownership transfer, bulk organization, or other optional governance features.
- Council Shared policy and real committee/authority onboarding.
- Agent-tool identity, scope, read/write approval, and audit requirements.
- Phase 7 performance data volumes, latency thresholds, and remediation SLAs.
- Phase 7 security, accessibility, performance, and sign-off scope.
- Phase 8 redesign brief and accessibility/device acceptance criteria.
- Phase 9 staging topology, real identities/authorities, external integrations, and production release authority.

**No new feature phase is authorized by this roadmap update. Master Phase 7 is technically closed; any subsequent phase, deployment, or operational work requires separate authorization.**
## Unified QA environment

The reusable project-wide QA design is documented in
[`docs/QA_UNIFIED_ENVIRONMENT.md`](../docs/QA_UNIFIED_ENVIRONMENT.md) with
verification in
[`qa-audit/QA_UNIFIED_ENVIRONMENT_VERIFICATION.md`](QA_UNIFIED_ENVIRONMENT_VERIFICATION.md).
The unified environment is provisioned and verified as **READY for reusable
isolated QA**. It uses a dedicated loopback-only QA MySQL service with separate
disposable PHPUnit, persistent browser, and disposable browser-write schemas
plus scoped accounts. Identity, UUID,
grants, isolation, protected-schema denial, and negative preflight checks
passed. The former Phase 4–6 resources and retained Phase 2 resources were not
modified.

Future resets or migrations must name the disposable target and test suites;
this environment does not authorize protected databases, Phase 2 assets, or
Phase 7.
