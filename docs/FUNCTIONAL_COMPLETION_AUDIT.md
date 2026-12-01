# CHS SC · UIM — Functional completion audit

**Assessment: 1 December 2026. Verdict: NOT FUNCTIONALLY COMPLETE; NOT READY FOR FEATURE FREEZE.**

## Phase 2 update — implemented source containment, acceptance pending

The owner subsequently authorized correction areas A/B/C. [Phase 2 results](PHASE_2_CRITICAL_REMEDIATION_REPORT.md) record FC-01/02/03/06/30 source changes, **40 pure tests / 232 assertions PASS**, **7 source checks PASS**, scoped syntax/Pint PASS and external/no-dotenv build PASS (existing optional-fontaine warning). At that time global check-only Pint found two dirty request controllers; the final acceptance continuation formatted those two and now finds six unchanged baseline files. Latest offline evidence and protected-runtime limits are in [the final report](FINAL_RUNTIME_ACCEPTANCE_REPORT.md). New Feature/HTTP/DB acceptance was not executed or authorized for an exact target/selection.

Both cleanup commands now refuse destructive apply before DB/storage access; read-only inspection covers all known references and handles unknown/incomplete state conservatively. Safe disposal/temp/log maintenance remains suspended pending writer coordination. ZIPs now resolve each actor's exact authorized version; recovery reporting/error metadata is redacted before raw exception reporting. These are source fixes/containment, **not final runtime security acceptance**. The frozen H0 candidate and its inventory remain untouched.

Current matrix counts after the functional-completion batch: **0 complete and verified; 114 implemented but unverified; 2 partial; 0 broken; 0 missing; 6 blocked; 2 not applicable — 124 total.** Sanitized H0 per-test evidence was sought again and remains unavailable: all 29 outcomes remain unresolved. The batch is recorded in [the completion report](FULL_FUNCTIONAL_COMPLETION_REPORT.md); next is review plus exact isolated acceptance approval and the operator-reviewed failure export. No feature freeze.

The original read-only audit narrative/findings below is preserved as the **pre-remediation snapshot**, except the summary totals/next action updated for Phase 2. Its old source line references and statements that no application code/tests were changed describe the original audit, not Phase 2. Original-versus-current counts are retained in the Phase 2 report; current classifications are in the matrix.

This is an independent, repository-wide **static functional assessment**, not final acceptance or a fresh runtime certification. Source-confirmed data-loss and version-disclosure paths, workflow defects and disconnected UI behavior remain. Individual triage of the reported 29 unsuccessful H0 outcomes is **BLOCKED by missing sanitized per-test evidence**; those outcomes have not been explained away or marked fixed.

Companions: [feature inventory](FUNCTIONAL_COMPLETION_MATRIX.md) · [remediation and acceptance plan](FUNCTIONAL_REMEDIATION_ROADMAP.md).

## 1. Executive assessment

- The application contains substantial implemented functionality, but route/controller existence and historical passes do not establish current end-to-end completeness.
- **P0:** both scheduled orphan cleaners recognize current document paths only. Historical versions, share-pinned binaries, committee-request attachments and guest attachments can be mistaken for orphans. This directly conflicts with preservation requirements. See FC-01.
- **P0:** folder ZIP authorization checks the document, then archives its **current** version rather than the version authorized for the recipient. A shared-folder recipient with an old approved-version grant can receive a later unapproved revision. See FC-03.
- **P1:** approval-stage reassignment can corrupt the CM-review return path; recovery-token URLs enter generic error logs; navigation/history can discard unsaved input or corrupt the current URL; member provisioning can partially persist.
- **No-guest transition is partial.** Public request links lead to authenticated creation, and My Requests uses account ownership. However, HMAC intake can still create unauthenticated operational records, and legacy guest actions/mail remain implemented. Historical data, private attachments and existing capabilities must remain intact.
- **Email is implemented, not comprehensively accepted.** Reported local SMTP and five focused Feature passes are useful but do not prove all producers, recipients, retries, queue behavior, rollback and disable/re-enable behavior. Offer email intent creation violates the documented owning-transaction contract.
- Google OAuth is deferred and **not a feature-freeze blocker**. Hostinger/H0–H7 deployment acceptance is not used as a substitute for application remediation, nor is it required to investigate these source defects. Existing execution safeguards remain binding.

### Quantitative interpretation

The companion matrix defines **124 feature-level assessment units**, not a weighted requirements baseline or every individual button. Its generated status totals are authoritative for this audit. No completion percentage is appropriate: broad units have different sizes, runtime coverage is incomplete, and current-source acceptance identity is not established. **Zero units are promoted to COMPLETE AND VERIFIED** under the current-source end-to-end criterion; that does not mean the application has no working features. Historical and owner-reported passes are retained separately below.

| Assessment status | Features |
|---|---:|
| COMPLETE AND VERIFIED | 0 |
| IMPLEMENTED BUT UNVERIFIED | 90 |
| PARTIALLY IMPLEMENTED | 12 |
| BROKEN | 13 |
| MISSING | 1 |
| BLOCKED | 6 |
| NOT APPLICABLE | 2 |
| **Total** | **124** |

Thus **14 current feature units are broken or missing** (19 at the original audit), not 14 distinct root causes. There are 30 finding IDs, with overlapping impacts and evidence/decision blockers; neither number is the 29 unsuccessful H0 outcomes.

## 2. Scope, identity and methods

### Audited identity

- Working directory: `/home/joed/docu_repo`; branch `main`; observed HEAD `f69316a` (`docs(request-redesign): reconcile implementation status`, 23 November 2026).
- The actual audit subject is **HEAD plus the existing dirty/untracked working tree**, including email, recovery, workflow, request workspaces, assets and QA changes. It is not byte-identical to an approved release artifact.
- `git status --short`, branch and recent history were inspected without reset, staging, commit, fetch or push. Existing work was preserved.
- History includes `bf769b6` request-list controls, `314c215` H5 closeout, `316ea63` H5 harness corrections and `0fc84b1` focus/contrast/binary restoration. These explain provenance, not current acceptance.
- `docs/h5-git-closeout.md:53–72` explicitly warns that the selectively committed tree did not equal all rendered dirty-tree bytes. `docs/ARCHITECTURE.md:3` is tied to 17 October and is historical, not a current schema/role/runtime authority.
- The separately assembled H0 candidate under `/tmp/opencode/chs-uim-h0-candidate-f69316a64` is a **different source composition**. Its public assembly report restores external requester decision mail and omits the new guest detail route; the current tree removes that mail and includes the route. Do not transfer a candidate failure or pass to this tree without an exact source comparison.

### Work performed

Read routes, middleware, policies, controllers, owning services, models, selected migrations, Blade/JS integration, test source and existing sanitized documentation. Parallel specialist reviews covered auth/email, committee administration/workflow, and frontend/public functionality. Documents/folders were traced directly and with specialist support. Two specialist tasks hit a tool usage limit; the primary review continued guest/source and H0 evidence discovery directly.

The configured graph `graphify-analysis/graphify-out/2026-11-11/graph.json` was absent. Graphify was not queried or regenerated. No root graph was created. Installed audit/Graphify guidance was consulted.

**Only these three requested reports were authored.** No source, tests, migrations, existing reports, deployment state or historical evidence were changed. No application boot, Artisan, DB query, migration, browser, SMTP, queue worker, container operation, build or application test was run. A standalone PHP `method_exists` probe, without Laravel/vendor/application loading, confirmed `SplFileInfo::getAbsolutePath` does not exist; this verifies the API defect, not the housekeeping command as a whole. Report-only structural validation is separate from functional testing.

No `.env`, credentials, production services, private application storage, dumps or generated UAT passwords were inspected. Only the public H0 assembly report and nonsecret runner/test source were read outside the repository; private JUnit/runtime output was not opened.

### Evidence standard

| Label | Meaning |
|---|---|
| Source-confirmed | A concrete reachable code path or missing connection was inspected; runtime reproduction may still be pending. |
| Historical recorded PASS | A dated repository report records bounded acceptance; not a fresh pass against all current modified files. |
| Owner-reported PASS | Repository documentation attributes the result to the owner; private evidence was not independently reopened. |
| Unverified | Source exists, but current end-to-end, failure-path or identity-matched acceptance is unavailable. |
| BLOCKED | Specific missing evidence, execution approval or policy decision prevents the required assessment. |

Test filenames in the matrix identify regression ownership or source assertions, **not an assertion that those tests passed here**. Findings are independent of the reported H0 failure count. No newly found defect is assigned to an unnamed failed test by guesswork.

## 3. Architecture and vertical traces

Laravel 13, Blade/JS, one `web` session guard, MySQL/MariaDB support, private document storage and database-backed queue. `composer.json` currently requires PHP `^8.4.1` and pins Composer platform PHP 8.5. Source stack facts supersede the older architecture document's version/count statements.

| Module | Inspected vertical path and acceptance boundary |
|---|---|
| Public/CMS | `routes/web.php:42,64,184–192` → Landing/Contact/Content/Publish controllers → `UimContent`/site-content persistence → `uim-alternative.blade.php` and editor modules → `PublishingTest`, `ContactTest`. Several editor values never reach public rendering (FC-13/14). |
| Authentication/accounts | `/login`, portal groups and `active.session` → LoginRequest/LoginController → `AccountSession`, User/UserPolicy → profile/member editor → AuthPortals/SingleSession/MemberAccounts/PasswordPolicy tests. Provisioning is not atomic (FC-11). |
| Verification/recovery | `web.php:72–75,99–103,199` → dedicated controllers → `PasswordRecovery`, `ProtectedAdministration`, native broker/notification → reset-token/users/audit migrations → profile/reset views → MemberEmailWorkflow/PasswordRecovery tests. Token error-path redaction is missing (FC-06). |
| Committee administration | member/account and authority routes → controller policy → `MemberAccountChanges`/`ProtectedAccessChanges` → assignments/authority rows and audit → admin member/authority forms. CMS committee identity is not account provisioning. |
| Committee requests | `web.php:156–175,241–257` → scoped controllers/Form Requests → CommitteeRequestPolicy → locked `CommitteeRequests` transitions → request/activity/authority/assignment rows → full workspaces/actions → CommitteeRequests/Phase3B/AllCommittee/management tests. FC-04/05/12/16 remain. |
| Documents | `web.php:118–131,204–223` → scoped DocumentController/Form Requests/AllowedDocument → DocumentPolicy → `DocumentWorkflow`/`DocumentVersions` → document/version/history/activity/share rows → Files/detail/confirmation modules → Documents/DocumentWorkflow/PhaseFourVersioning tests. ZIP is an inconsistent second download path (FC-03). |
| Folders/Council Shared | folder routes → FolderController → FolderPolicy/FolderAccess → locked FolderService/ProtectedAccessChanges → folders/grants/placements/pins/sibling key → folder browser/menu → FolderDms/PersonalFolder tests. Folder grants deliberately do not grant documents. Personal ZIP and restore limitations remain (FC-17/27). |
| Document requests/offers | `web.php:142–151,236–240` → Request controllers/Form Requests → DocumentRequestPolicy → locked `DocumentRequests` → request/share/activity rows → request workspaces → Requests/DocumentFulfillment/FulfillmentUi tests. Offer mail intent has a postcommit gap (FC-07). |
| Notifications | producers → MemberEmails → unique notification intent + aftercommit job → SendMemberEmail → mail-only native notification; in-app channel remains database-only. Five reported Feature cases are not the full producer/worker matrix. |
| Search/dashboard | portal controllers → DashboardMetrics/UnifiedSearch/MyRequests → scoped aggregate/list queries → dashboard/search/results and async modules → dashboard/analytics/search/MyRequests tests. Search truncation and history/filter ownership gaps remain. |
| Legacy guests | `api.php:7–8` HMAC → imports → historical request/receipt/attachment rows → authenticated officer policies → delivery jobs/grants → signed download/receipt → expiry scheduler. Intake is not member authentication; preservation is not retirement. |
| Integrity/audit | protected routes → capture/step-up → ProtectedCommand/Scope or ProtectedAction → exact owning transaction/resource → required security ledger; postrollback observation and postcommit effects → protected-action tests. No general DB/filesystem atomicity or true-race acceptance is claimed. |

Application settings are distributed across the existing CMS, committee/authority and administrator-scope forms and server configuration. No separate generic Settings feature is promised by the inspected navigation; the absence of such a page is not classified as missing. Shared filter Apply is JS-owned (`components/ui/filter-card.blade.php:30`, `type="button"`), so select-only filtering lacks an ordinary native submit fallback when JS fails; the approved no-JS requirement and actual recovery behavior need acceptance rather than an invented new settings/UI feature.

## 4. Prioritized source findings

Full root-cause/correction/acceptance cards are in the roadmap. Priorities describe application impact, not provider readiness.

| Finding | Priority | Source-confirmed problem / evidence |
|---|---|---|
| FC-01 | P0 | `PruneDocumentOrphans.php:114–125` and `StorageHousekeeping.php:143–156` only protect `documents.stored_path`. `DocumentVersions.php:110–136` retains old paths in version rows, `:284–298` serves pinned versions; guest/committee attachments also live on this disk. Scheduled daily at `routes/console.php:22–25`. Data-loss path, not proof deletion has occurred. |
| FC-02 | P0/P1 | Housekeeping recursively treats `sys_get_temp_dir()` and `storage/app/private` as temp ownership (`StorageHousekeeping.php:169–218`). It also calls nonexistent `SplFileInfo::getAbsolutePath()` at `:216`, causing an Error on the first eligible unskipped file, even in dry-run. The invalid method currently interrupts this phase; fixing it alone would activate an overbroad deletion path. |
| FC-03 | P0 | `FolderController.php:40–55` checks `can('download', document)` but `ZipService.php:69–82` unconditionally reads `currentVersion`. Single downloads correctly resolve recipient-approved versions (`Member/DocumentController.php:510–520`, `DocumentVersions.php:244–246`). Shared-folder placement is supported (`FolderDmsTest.php:532–550`), making the mismatch relevant. |
| FC-04 | P1 | Member/admin assignment controllers authorize `manageWorkflow`, broader than UI `assignReviewer`; `CommitteeRequests.php:648–677` enforces Adviser-only assignment only at CM review. During approval, ordinary destination members can replace the reviewer with PH/null; clarification returns to CM review at `:744–758`, potentially stranded. |
| FC-05 | P1 | Discussion text is stored in activity `meta.body` (`CommitteeRequests.php:733–769`) but both workspace activity loops omit it (`member/committee-requests/show.blade.php:316–329`, admin equivalent `:314–327`). Clarification instructions cannot be read there. |
| FC-06 | P1 | Reset POST embeds bearer token in path (`web.php:75`); error handler logs and returns full request path (`bootstrap/app.php:121–145`). No path redaction. A failed reset before token consumption can expose a still-valid token in logs. |
| FC-07 | P2 | Offer notification is deferred until after commit (`DocumentRequests.php:119–125`), then creates the member-email intent inside `notifyCommittee` (`:608–629`). An effect failure leaves a saved offer without intent; owning-transaction mail guarantee does not hold. |
| FC-08 | P2 | Disabled/live-mailer-refused member-email jobs return successfully (`SendMemberEmail.php:48–55`); dedupe row survives (`MemberEmails.php:58–67`). Re-enable does not redispatch. Discard vs pause semantics unresolved. |
| FC-09 | P1 | Back/Forward portal navigation replaces content without the click-path dirty/modal guard (`portal-nav.js:279–293`); editor tabs create history (`editor-tabs.js:75–82`). Unsaved editor input can be discarded. |
| FC-10 | P1 | Topbar filter form is outside destroyed `.wrap` (`app-shell.blade.php:90–93`; `portal-nav.js:208`). Async cleanup misses it (`async-filter.js:248–252`); stale response can push an old list URL over a new page (`:147–160`). |
| FC-11 | P1 | Account insertion precedes assignment sync/photo effects without owning transaction (`Admin/MemberAccountController.php:112–125`). Failure can leave a persisted account while the request reports failure. |
| FC-12 | P1 | CADS remarks policy uses globally aggregated Secretariat status (`CommitteeRequestPolicy.php:135–139`; `User.php:181–204`), not CADS-specific Secretariat assignment. A CADS ordinary member with Secretariat elsewhere qualifies. Confirm intended CADS policy before narrow correction. |
| FC-13 | P2 | CMS welcome/heading/footer/nav edits save (`ContentController.php:75–78`; admin content `:99–179`) but public hero/nav/footer remain hardcoded (`uim-alternative.blade.php:525–558,587–588,704–707`). |
| FC-14 | P2 | CMS council-logo upload (`admin/content.blade.php:265–283`) is not supplied to public `<x-brand-logo>` (`uim-alternative.blade.php:522,549`; component `:7–9`). |
| FC-15 | P2 | Exact `Member` reviewer eligibility conflicts with standard UAT `CHEAR Member`, absent CADS CM, incomplete authorities and retained expiry (`UatTestSeeder.php:99–108,130–135,169–220`; WorkflowAuthorities `:188–195`). PH/FO-only readiness can falsely imply a usable CM (`:70–83`). |
| FC-16 | P2 | Member remarks endpoint exists, but shared editor renders only under admin prefix (`_actions.blade.php:142–149`). Legitimate CADS Secretariat member has no normal UI. |
| FC-17 | P2 | Folder ZIP queries only `documents.folder_id` (`FolderController.php:40–45`); personal browsing uses `folder_placements` (`FolderService.php:465–481`). Placed personal files are omitted from ZIP. |
| FC-18 | P1 | New HMAC operational intake is still implemented without member session (`api.php:7–8`; GoogleFormImportController `:16–26`; GuestImports `:34–49`; CommitteeImports `:31–45`). Conflicts with authenticated-only target when configured. Effective live configuration was not inspected. |
| FC-19 | P2 | Legacy guest decisions/tracking/delivery jobs remain outside the new member-email flag (`GuestRequests.php:61–74`; SendGuestDelivery `:46–60`). Cutover and in-flight obligations require explicit disposition, not blanket deletion. |
| FC-20 | P2 | Clear-filters URL sync skips hidden query controls (`async-filter.js:64–74`); header search is one-way (`header-search.js:26–30`). Old q/overdue state can return on next Apply. |
| FC-21 | P2 | Sort selected option points to opposite direction, but handler is change-only (`requests/_results.blade.php:23–25`; CR equivalent `:27–29`; filter-toggle `:235–237`). Selecting the same option does not reverse direction. |
| FC-22 | P2 | UnifiedSearch caps groups at eight while UI shows full totals without continuation (`UnifiedSearch.php:81–85,126–138,201–205`; member search `:33–57`). Further matches are inaccessible through this results set. |
| FC-23 | P2 | Analytics hidden tab/preset links retain initial tab (`admin/analytics.blade.php:13–18,100`) despite client tab history changes (`editor-tabs.js:75–82`). Date filtering reverts the active tab. |
| FC-24 | P2 | Committee Add/Remove/Reorder looks for ancestor form (`committee-rows.js:39–42`), but editor uses empty external form (`committee-edit.blade.php:16–24,165`). Structural changes miss dirty protection. |
| FC-25 | P2 | SMTP timeout is null (`config/mail.php:48`); 30-second job property is not a demonstrated wall-clock bound under PCNTL-free worker. SMTP holds intent transaction (`SendMemberEmail.php:58–76`). Application timeout/retry/ambiguity acceptance remains open. |
| FC-26 | P1 evidence | No sanitized per-test H0 failure ledger was found; public assembly report predates the user-reported run. All 29 outcomes remain unclassified beyond UNRESOLVED, not 29 proven defects. |
| FC-27 | P2 decision | Archived personal folders cannot pass `canManage` (`FolderAccess.php:113–118`) before restore (`FolderController.php:146–149`). Existing documented policy decision, not permission to widen access. |
| FC-28 | P3 | Portal progress bar lacks successful-swap completion (ui `:124–147`; portal-nav `:207–253`); standalone error Go back lacks csp-dom handler (errors/layout `:85`); public roster calls undefined `refreshScroll` (landing `:1111–1120`). |
| FC-29 | P1 acceptance | Current dirty source has no single identity-matched full role/workflow/UI/failure acceptance baseline. H5 and focused local passes cover narrower/different source. |
| FC-30 | P2 | Both orphan enumeration fallbacks skip age filtering (`PruneDocumentOrphans.php:59–66`; StorageHousekeeping `:87–94`); unknown lastModified also passes. Fresh upload bytes can be considered for deletion. |

No production loss, exploit, orphan population, actual race or unauthorized download was observed. FC-01/03 are nevertheless critical because the inspected mechanisms contradict retained-version integrity and permission requirements.

### 4a. Source-correction status (1 December 2026)

Status below is **connected source plus focused pure/source regression**, never runtime acceptance. Evidence details are in the [completion report](FULL_FUNCTIONAL_COMPLETION_REPORT.md); blockers are in [remaining blockers](REMAINING_BLOCKERS.md).

| Finding | Source status | Correction and remaining acceptance |
|---|---|---|
| FC-01/02/30 | CONTAINED | Shared inspector covers documents (including soft-deleted), versions, guest attachments, both committee-request payload shapes and shared paths; both commands refuse apply before DB/storage. DB preservation and a coordinated writer protocol remain open. |
| FC-03 | CORRECTED IN SOURCE | ZIP resolves each actor's exact authorized version; no fallback to current bytes. HTTP/DB acceptance unrun. |
| FC-04 | CORRECTED IN SOURCE | Approval-stage assignment is refused, legacy review keeps its reviewer, controllers use `assignReviewer`, and the assignment form hides at approval. DB/HTTP acceptance unrun. |
| FC-05 | CORRECTED IN SOURCE | Escaped comment/clarification `meta.body` is rendered in both histories. Browser acceptance unrun. |
| FC-06 | CORRECTED IN SOURCE | Recovery redaction precedes exception-owned reporting; proof values are not mutated. Host/APM acceptance unrun. |
| FC-07 | CORRECTED IN SOURCE | Offer recipient email intents persist inside the owning transaction; only in-app notification is deferred. DB rollback acceptance authored, unrun. |
| FC-08 | CORRECTED IN SOURCE | Disabled jobs release instead of being consumed; a non-production live mailer fails visibly. Worker lifecycle acceptance unrun. |
| FC-09/24 | CORRECTED IN SOURCE | `popstate` honors the shared discard confirmation; committee structural edits resolve the external owning form. Browser acceptance unrun. |
| FC-10/20 | CORRECTED IN SOURCE | Region-aware async teardown, stale-response/path guards, hidden query sync and two-way header search. Browser acceptance unrun. |
| FC-11 | CORRECTED IN SOURCE | Provisioning and assignment sync share one transaction; a staged photo is deleted on failure. DB acceptance unrun. |
| FC-12 | CORRECTED IN SOURCE | Secretariat authority is committee-scoped (`isSecretariatFor('cads')`), with a pure mixed-assignment negative test. Policy acceptance unrun. |
| FC-13/14 | CORRECTED IN SOURCE | Published navigation, welcome/heading, footer note and council logo reach the landing page with scheme-safe URLs. Visual acceptance unrun. |
| FC-15 | CORRECTED IN SOURCE | Exact `Member` reviewers for CFIM/CHEAR/CADS, complete authorities, expiry reset, and a CM readiness gate before internal submission. UAT acceptance unrun. |
| FC-16 | CORRECTED IN SOURCE | Shared remarks editor is gated by `updateRemarks`, so scoped member Secretariat sees it. Member UI acceptance unrun. |
| FC-17 | CORRECTED IN SOURCE | Personal ZIP includes the owner's `folder_placements` set and deduplicates. HTTP/ZIP acceptance unrun. |
| FC-18 | CORRECTED IN SOURCE | Default-off intake gate returns 410 before any write; legacy positive tests opt in explicitly. DB acceptance unrun. |
| FC-19 | PREPARED, NOT CUT OVER | New intake is closed; a default-on `legacy_delivery_enabled` gate stops only new grants while existing obligations complete. Archive/open-case/queue disposition still needs owner approval. |
| FC-21/22/23/25/28 | CORRECTED IN SOURCE | Explicit four sort directions; search continuation links and uncapped folders; tab/date sync; finite SMTP timeout; progress completion, error back handler, undefined roster call removed. Browser/worker acceptance unrun. |
| FC-26 | BLOCKED | No sanitized per-test H0 ledger; all 29 outcomes remain UNRESOLVED. |
| FC-27 | DECISION PENDING | Archived personal-folder restore policy still awaits the client decision. |
| FC-29 | BLOCKED | No identity-matched full role/workflow/UI/failure acceptance baseline for current dirty source. |

The inventory remains 124 units: 0 COMPLETE AND VERIFIED, 114 IMPLEMENTED BUT UNVERIFIED, 2 PARTIALLY IMPLEMENTED, 0 BROKEN, 0 MISSING, 6 BLOCKED, 2 NOT APPLICABLE.

## 5. Actual role and committee functionality matrix

`User.php:20–85` defines account roles `admin` and `member`; PH/CM/FO are assignment positions plus configured authorities, not independent login roles. Eligibility must use active, unexpired assignments for the target committee. Unknown or disabled committee keys fail closed. The same enforcement logic applies to **CFIM, CHEAR and CADS**; different request kinds do not justify different permission shortcuts.

| Actor | Own committee documents | Foreign documents | Committee-request visibility/actions | Administration |
|---|---|---|---|---|
| Anonymous | No private access | No, except preserved signed historical capability within its grant | Internal routes require auth; HMAC legacy intake is separate FC-18 | None; public published CMS/contact remain |
| Unassigned member | No committee scope | No committee shares without eligible membership | No normal create/list scope | Own supported profile only |
| Active ordinary member | Committee-visible documents; metadata mutations depend on uploader/policy | Active approved-version committee share only; folder grant is insufficient | Creator or destination visibility; can discuss; no unassigned CM review or FO approval; may complete approved destination requests | No sensitive admin |
| Configured PH | Member scope; authorized submission | Same grant rule | PH assignment + configured review authority required to submit; new workflow selects distinct CM; legacy review remains separate | No automatic admin powers |
| Assigned CM (`Member`) | Review only assigned three-stage document/request with current eligibility | No global review entitlement | Explicit assignee, not requester/PH; completion of review selects distinct eligible configured FO | None |
| Configured assigned FO | Final decision with separation checks | No global document visibility | Named current FO/assignment snapshot; not requester/PH/reviewer; correct stage required | None |
| CADS Secretariat | Ordinary document scope | Same grant rule | Intended CADS remarks authority; global helper/UI defects FC-12/16 | Not automatically CM/FO |
| Multi-committee member | Union of active known memberships, active context where required | No scope from expired assignments | Destination-specific authority; cross-committee request creation is intentional, not arbitrary foreign-record access | None |
| Adviser/Super Admin | Scope bypass; explicit exceptional workflow powers | Scope bypass | Broad visibility; reasoned override/reassignment, not an ordinary FO identity | Sensitive admin + authority configuration; fresh proof/audit on protected changes |
| Legacy admin (`admin_role=null`) | Scope bypass | Scope bypass | Broad view/manage/complete; not Adviser-only override or authority configuration | Sensitive account/CMS/admin-scope controls retained |
| Executive President / VP Internal / VP External | Own upload or direct active share; not all documents | Direct grant, approved version | Committee requests limited to created/assigned/decided scope; assigned workflow management; no ordinary FO approval | Read-only/limited operational oversight; no sensitive admin |
| Public roster/CMS person | No access solely from roster presence | None | Presentation does not create authenticated account or authority | None |

Evidence: `DocumentPolicy.php:29–117,120–250`; `Document::scopeVisibleTo:169–197`; `DocumentRequestPolicy.php:21–125`; `CommitteeRequestPolicy.php`; `CommitteeRequest.php:177–198`; `FolderAccess.php:83–172`; `UserPolicy.php:15–22`. Document-request executive view policy is broader than CR scope and does **not** grant decisions or private file access. Do not merge these families' visibility rules.

Required negative acceptance: direct route and forged parent IDs, wrong committee, expired/revoked assignment/grant, self-review/approval, changed authority during workflow, invalid status transition, stale session, missing/wrong proof and audit outage. Both absence of UI and server denial must be checked; sidebar visibility is not authorization.

### CHEAR/CADS and failed CADS UAT

1. No committee-specific reviewer algorithm failure was established. Exact canonical positions, current assignment expiry, configured PH/FO, actor exclusions and distinct approver availability explain real missing-option states.
2. Standard UAT fixtures are insufficient: `CHEAR Member` is not exact `Member`; CADS lacks a canonical CM; seeded CADS record starts at approval. Reseed reactivates without clearing expiry. See FC-15.
3. `docs/uim-remaining-work-progress.md:707–751` records obsolete heading/detail locators, hidden panel/form-scoping mistakes, and an actual confirmation fingerprint issue involving `_uim_form_context`, later fixed with a recorded 268/0 smoke result. Those historical categories must not be conflated.
4. `docs/h5-authenticated-uat-results.md:116–132` records three-committee approval-chain coverage; expired CADS reviewer 404 was correct concealed visibility, not necessarily a 403 defect. U14 had 77 assertions, U15 22. Final retained matrix is 18 PASS.
5. Dedicated `chear-cads-workflow-screenshot.mjs` creates canonical distinct actors, but conditional completion at `:145–153` can skip the final step. `AllCommitteeActivationTest.php:85–160` stops at approval. New acceptance must require persisted completion, not infer it from approval or an optional button.

## 6. No-guest transition inventory

Classification refers to the authenticated-only target. **Safe to retire means a source-removal candidate after dependency review/approval, not permission to delete now.** Runtime records, queued work and capability inventory were not accessed.

| Component | Classification | Evidence and disposition |
|---|---|---|
| Laravel `guest` middleware/login and assertGuest tests | Required for an existing dependency | `web.php:69–79`; means unauthenticated, not guest operational accounts. Preserve. |
| Public landing, published roster and contact | Required for an existing dependency | `web.php:42,64`; public website explicitly remains. Public contact is not guest registration. |
| `/request/{committee}` compatibility URL | Required for an existing dependency | `GuestFormRedirectController.php:9–13` now sends to authenticated internal creation. Preserve bookmark compatibility. |
| HMAC import API | Awaiting an explicit cutover decision | `api.php:7–8`, AuthenticateGoogleFormImport `:18–49`; no member session, no retirement gate. Stop new operational intake in a separately approved change. |
| GoogleFormImportController guest/committee branches | Awaiting an explicit cutover decision | `:16–26`; both branches matter. Disabling only GuestImports leaves CFIM accountless CommitteeRequest creation. |
| Guest import validator/config | Required dependency until intake cutover | `ImportGuestRequest.php:13–55`; `config/guest_forms.php:9–35`. Configuration and external sender coordination are unverified; never inspect live secrets here. |
| Google Forms/Apps Script integration | Awaiting an explicit cutover decision | `docs/integrations/google-forms/README.md` and setup documentation describe external dependency. Sender shutdown cannot be inferred from route changes. |
| GuestImports new rows/attachments | Awaiting an explicit cutover decision | `GuestImports.php:34–77`; HMAC sender identity is not authenticated requester identity. |
| CommitteeImports accountless provenance | Required for historical preservation; new writes await cutover | `CommitteeImports.php:31–45` uses `created_by=null`, external IDs/name/email. Do not link accounts by matching email. |
| Import receipts/deduplication | Required for historical preservation | GuestImportReceipt/CommitteeImportReceipt and unique source-response identity; do not clear consumed records. |
| GuestRequest, Activity, Attachment models/tables | Required for historical preservation | `2026_10_15_103641_create_guest_request_tables.php`; retained historical statuses, actors and private paths. |
| Guest delivery grant/attempt models/tables | Required for historical preservation | `2026_10_17_011603_add_guest_fulfillment_fields.php`; grant/attempt audit must remain. |
| Authenticated guest list/detail/oversight | Required dependency pending archive-audience decision | `web.php:47–56`; GuestRequestController `:30–88`; executive oversight must remain identity-free. Current detail source differs from H0 candidate. |
| Guest transition/claim/tracking/recovery | Awaiting an explicit cutover decision | GuestRequests `:18–78,105–123`; define open-case handling, not blind route removal. |
| Email confirmation and grant issuance | Awaiting an explicit cutover decision | `web.php:52–55`; GuestRequests `:90–102`; GuestDeliveries. New issuance vs existing obligations require separate decisions. |
| Signed delivery downloads | Required for an existing dependency | GuestDownloadController `:18–43`: signature, hash, expiry/revocation/count, approved pinned version and private stream. Preserve existing delivery mechanisms. |
| Receipt GET/POST and acknowledgement | Required for an existing dependency | `web.php:44–45`, GuestAcknowledgementController, SendGuestAcknowledgement; do not invalidate active capability silently. |
| SendGuestDelivery/SendGuestAcknowledgement jobs | Required dependency pending queue/capability cutover | Encrypted queued delivery; SendGuestDelivery `:18–90`. Member-email switch does not stop them. |
| GuestStatus/TrackingNumber/Delivery/Acknowledgement mail and views | Awaiting an explicit cutover decision | GuestRequests `:61–74`, SendGuestDelivery `:58–60`; distinguish backlog delivery from new notices. |
| GuestRequestUpdated/GuestDeliveryFailed database notifications | Required dependency until legacy actions retired | Existing officer visibility/failure handling; do not replace with new guest email. |
| Guest-delivery expiry scheduler | Required for an existing dependency | `console.php:16`; ExpireGuestDeliveries preserves expiry accounting. Do not stop while grants need expiry handling. |
| Document-version links shared with guest grants | Required for historical preservation and existing dependency | `2026_10_24_075536...:17–24`; migration also protects ordinary document shares. Preserve applied schema. |
| Council roster/eligibility link | Required for an existing dependency | GuestImports `:31–42`; roster is independently active, not proof of an account. Preserve public/administrative roster. |
| Dormant public request overlay and unmatched endpoint | Obsolete; safe-to-retire candidate | `uim-alternative.blade.php` dormant `requestModal/requestForm`; existing legacy audit `LG-17`. No supported current opener found; shared contact/modal owners are not obsolete. |
| Guest-only UI/workspace templates | Required dependency pending archive/capability cutover | `resources/views/guest-requests`, `guest-forms/receipt`, guest mail views. Shared request-overview/CSS must remain. |
| Guest Feature/browser tests and UAT fixtures | Required historical evidence / existing dependency | GuestImport/Schema/Review/Delivery/Eligibility/Tracking/Redirect tests, guest browser fixtures. Later retirement needs explicit negative tests, not weakened assertions. |
| Guest workflow/architecture/integration docs | Historical preservation; current guidance awaits reconciliation | `LEGACY_GUEST_FUNCTIONALITY_AUDIT.md`, GUEST_REQUEST_WORKFLOW, architecture, agents and integration docs. Preserve dates/history; annotate current scope only during approved remediation. |
| My Requests and member-email replacement | Required for an existing dependency | MyRequests `:20–48` uses scoped `created_by`; MemberEmails targets saved member IDs. No email-equality ownership reconstruction. |

**Conclusion:** registered-only navigation is partly implemented; backend intake retirement is **not implemented**. Existing delivery preservation is required, not a defect by itself. The earlier legacy audit's instruction to preserve external decision mail in the H0 candidate conflicts with current dirty-tree removal; resolve behavior for open imported cases without resurrecting new guest notifications or invalidating historical capability obligations.

## 7. Reported H0 Feature failure investigation

### Established versus unavailable

User-supplied latest result: **259 tests, 1,924 assertions, 27 failures, 2 errors; autoload isolation PASS; DB preflight PASS; 56 migration entries PASS; H0 FAIL.** These are reported aggregate facts, not independently reopened runtime evidence.

The public `/tmp/opencode/chs-uim-h0-release-report-20261130.md:75–97` still describes the earlier blocked-before-Feature attempt. It cannot establish the later failure identities or causes. Nonsecret runner source `/tmp/opencode/chs_uim_h0_qa_runner.py:50–87,833–850,1107–1109` shows a 37-file selection, private `phpunit-output.txt`/JUnit and aggregate extraction, but does not contain the 29 test names/messages. Repository targeted searches found no sanitized per-test list for that aggregate. Private output may include request bodies, tokens, SQL bindings or generated fixture credentials, so it was not read or copied.

**All 29 unsuccessful slots are retained below as UNRESOLVED.** Slot IDs are audit bookkeeping, not fabricated PHPUnit identities/order. Until supplied a sanitized list, it is not known whether errors/failures correspond one-to-one to unique test methods/data sets. Aggregate subtraction is not a valid feature-completion calculation.

| Slot | Reported type | Classification | Evidence / next required item |
|---|---|---|---|
| H0-F01 | Failure | Unresolved | Named test/data set + sanitized assertion/trace absent |
| H0-F02 | Failure | Unresolved | Same evidence blocker |
| H0-F03 | Failure | Unresolved | Same evidence blocker |
| H0-F04 | Failure | Unresolved | Same evidence blocker |
| H0-F05 | Failure | Unresolved | Same evidence blocker |
| H0-F06 | Failure | Unresolved | Same evidence blocker |
| H0-F07 | Failure | Unresolved | Same evidence blocker |
| H0-F08 | Failure | Unresolved | Same evidence blocker |
| H0-F09 | Failure | Unresolved | Same evidence blocker |
| H0-F10 | Failure | Unresolved | Same evidence blocker |
| H0-F11 | Failure | Unresolved | Same evidence blocker |
| H0-F12 | Failure | Unresolved | Same evidence blocker |
| H0-F13 | Failure | Unresolved | Same evidence blocker |
| H0-F14 | Failure | Unresolved | Same evidence blocker |
| H0-F15 | Failure | Unresolved | Same evidence blocker |
| H0-F16 | Failure | Unresolved | Same evidence blocker |
| H0-F17 | Failure | Unresolved | Same evidence blocker |
| H0-F18 | Failure | Unresolved | Same evidence blocker |
| H0-F19 | Failure | Unresolved | Same evidence blocker |
| H0-F20 | Failure | Unresolved | Same evidence blocker |
| H0-F21 | Failure | Unresolved | Same evidence blocker |
| H0-F22 | Failure | Unresolved | Same evidence blocker |
| H0-F23 | Failure | Unresolved | Same evidence blocker |
| H0-F24 | Failure | Unresolved | Same evidence blocker |
| H0-F25 | Failure | Unresolved | Same evidence blocker |
| H0-F26 | Failure | Unresolved | Same evidence blocker |
| H0-F27 | Failure | Unresolved | Same evidence blocker |
| H0-E01 | Error | Unresolved | Named test/data set + sanitized exception/trace absent |
| H0-E02 | Error | Unresolved | Same evidence blocker |

Classification totals: genuine application defect **0 attributed**, outdated expectation **0 attributed**, fixture **0 attributed**, environment **0 attributed**, dependency **0 attributed**, unresolved **29**. Zero attributed does not mean those causes are absent; it means mapping evidence is missing. The requested individual root-cause investigation remains unfinished, explicitly blocked.

### Static investigative leads — not assigned to the 29

- Candidate and dirty-tree external-requester email assertions intentionally differ. Candidate assembly report `:24–28` restores old mail expectations; dirty `CommitteeImportTest.php:225–254` expects none. Establish the failing artifact before changing either.
- Historical RefreshDatabase/top-level protected-command conflict is real, but **candidate PasswordPolicyTest already uses DatabaseTruncation, file cache, origin and bound session** (`:17–53`), as does current source. Do not assume all old failures have that old cause.
- ProtectedCommand `:29–40` requires exact owning connection, level zero and matching active-session ID; SecurityAudit `:61–65` requires matching origin. Review each failed fixture against those production invariants rather than relaxing them.
- HMAC legacy import tests are intentionally still positive while the current requirement is retirement. That is a scope conflict to resolve, not permission to skip tests.
- Source assertions such as DocumentsWorkspaceShellTest `:25–69` depend on UI structure; possible stale expectations require the actual failed assertion and intended UI contract, not a blanket presentation-failure waiver.
- Isolation/preflight/migration PASS narrows some infrastructure explanations but does not prove per-test origin/session, transaction topology, fixture role, cache, extension, HTTP fake or package compatibility.

Required sanitized export: exact candidate/source identity and selection, each class/method/data set, expected/actual status or assertion, exception class, nonsecret relevant stack locations, notices/skips and command exit. Strip tokens, cookies, emails/passwords, signed URLs, SQL bindings, private paths and bodies. An authorized operator should export it; this audit does not authorize a new runner or a rerun.

## 8. Email readiness assessment

| Concern | Assessment |
|---|---|
| Entry/recipient checks | `MemberEmails` accepts saved member accounts, verifies current valid verified email; actor/admin/guest exclusion belongs to producers. No arbitrary requester-email fallback in current member path. |
| Committee producers | Submission, review start/completion, decisions/override/completion wired in CommitteeRequests. Full event-by-event recipient acceptance remains open. |
| Documents | DocumentWorkflow uses existing reviewer/uploader recipient sets. Approval/rejection/resubmission source exists; all three committee permutations not accepted here. |
| Access requests/offers | Committee audience and creator decision notice wired; FC-07 breaks offer intent atomicity. Five Feature cases do not cover all variants. |
| Verification | Signed/throttled active-session member endpoint and Profile resend exist; email change clears verification. Administrator self-verification UI is not provided; recovery policy distinguishes verified vs assisted recovery. |
| Deduplication | Unique event/user intent; sent marker under row lock prevents ordinary duplicate-job sends. SMTP acceptance then DB failure can still duplicate delivery. Not exactly-once. |
| Queue/retries/failure | Database notifications queue, three tries, 60/300 backoff. Queue dispatch can strand an intent after commit; no recovery sweep. Actual worker exception/exhaustion/ambiguous-send acceptance is open. |
| Transactions | Nested intent normally rolls back with owner and dispatch waits for outer commit; offer producer is an exception. SMTP inside intent transaction needs finite bound acceptance (FC-25). |
| Disabled behavior | Defaults false; no persistent mail enabled. Pending jobs can be consumed while disabled without sent_at or redispatch (FC-08). |
| In-app | Native notifications remain database-only; mail-only notification is separate. NotificationPrivacyTest remains relevant. |
| No new guest mail | Member producers exclude guests; legacy GuestRequests/guest jobs still send independently. FC-19 requires cutover, not a member preference screen or provider rewrite. |
| Recovery | Separate default-false switch; synchronous native reset mail, hashed/expiring token, locked user/token and audit/revocation. Local 7/38 reported PASS; FC-06 and concurrent token-replacement acceptance remain. |

`docs/EMAIL_NOTIFICATION_IMPLEMENTATION.md:121–126` records **5 tests / 29 assertions** and one accepted local SMTP message. `docs/ACCOUNT_RECOVERY.md:18` and PROJECT_STATUS record **7 tests / 38 assertions** and MySQL audit migration acceptance. Those are **owner-reported focused local results**. They do not establish complete application email readiness. Hostinger SMTP/cron/production activation are separate deployment concerns, deliberately not the immediate remediation target. Do not enable delivery or bulk retry the backlog during this audit.

## 9. Data integrity assessment

| Area | Source evidence | Remaining acceptance/risk |
|---|---|---|
| Relationships/FKs | Version parent, share-version/grant-version links, assignment/authority keys and folder placements are declared by additive migrations; version links use nullOnDelete | Live applied schema/constraints and existing orphan rows were not queried. Source migration inventory is 56 files, not independent proof of reported applied entries. |
| Workflow concurrency | DocumentWorkflow locks document and rechecks transitions; CommitteeRequests locks request; DocumentRequests locks request/documents before decisions | True parallel actors, authority revocation midflight, deadlock/lost-commit cases remain unverified. |
| Duplicate submissions | CR submission key, import response IDs/signature receipts, grant locking/uniqueness and mail dedupe exist | UI no-replay is not server-wide idempotency. Uncertain outcomes must remain reload-first. |
| Required audit | ProtectedCommand locks actor and compares actual session; SecurityAudit checks owning resource/connection/transaction and origin | Protected functional 51-case report is bounded; no universal denial audit, append-only grants or race proof inferred. |
| Upload/file effects | DocumentWorkflow/Versions stage unique bytes, preserve old version, guarded rollback cleanup; profile replacement uses committed effects | No DB/filesystem atomicity; disk failure, process crash and uncertain commit need controlled failure acceptance. Legacy import cleanup deserves ambiguous-commit review before any retained live use. |
| Move/archive | FolderService move changes pointer and activity, not document workflow/shares; DocumentVersions archive retains bytes/history | FC-01 invalidates retention despite correct archive services. Personal restore policy is pending. |
| Storage lifecycle | Private documents disk and policy streaming exist; expiry and housekeeping scheduled | FC-01/02/30 must be fixed before any housekeeping acceptance; FC-03 must be fixed before shared-folder download acceptance. No cleanup run authorized. |
| Error recovery | CommittedEffect/ProtectedCommand separate committed changes from pending effects; no automatic replay | Offer intent gaps, consumed disabled mail and partial provisioning still require explicit safe-state handling. |
| Recovery token concurrency | PasswordRecovery `:89–96` locks a token row but then broker rechecks through ordinary snapshot read | Test replacement/consumption under repeatable-read isolation; locked token hash is not directly verified. Risk hypothesis, not established exploit. |

No production data was modified or read. There is no claim that all current records satisfy these constraints.

## 10. Existing acceptance evidence and remaining limits

| Evidence | What it supports | What it does not support |
|---|---|---|
| H5 report, 22 November: U01–U18 18 PASS, selected MariaDB 59/379 | Named historical automated behavior and selected DB batch | All later dirty edits, every role/committee interaction, manual/device/engine checks |
| PROJECT_STATUS `:163–171`: narrow Batch D 51/334, one notice | Owner-recorded application-functional protected-action selection | External witness/custody/grant revocation; unexplained notice; current whole-site acceptance |
| Email 5/29; recovery 7/38 | Focused owner-reported local behavior | Every producer/queue/error/concurrency/browser path |
| Public H0 assembly report: 38 source + 103 pure/533 | Earlier candidate source/pure contracts | Latest 259-test failures; current dirty composition |
| User's latest H0 259/1,924 with 27+2 unsuccessful | Aggregate current-candidate acceptance failure | Names, per-case causes, relation to individual new findings |
| Offline/synthetic browser guards | Source contracts and synthetic DOM behavior | Real authenticated backend authorization/persistence or full accessibility/device acceptance |

Unfinished audit work: named H0 classification; authenticated rendered-page/action enumeration; every form/button/modal error-state execution; live constraints/data-orphan/concurrency testing; queued legacy obligation inventory; real council roster/account matching; current-source complete acceptance identity. These are recorded limits, not presumed defects or passes.

## 11. Final decision and next action

**Answer to the ultimate question: No.** The current website is not demonstrated functionally complete, and concrete implementation defects remain independently of deployment gates.

Original next action was approval of FC-01/02/03/06 remediation; that source batch is now implemented as described in the Phase 2 update above, with maintenance containment rather than resumed deletion. **Current next action:** review the bounded source diff, obtain the sanitized 29-outcome export and separately authorize exact isolated storage/ZIP/recovery acceptance against one pinned source inventory, then proceed to workflow blockers and complete CFIM/CHEAR/CADS journeys. **Do not run cleanup, replay mail, weaken tests or start gated QA under this report.** Feature freeze remains **not recommended** until P0/P1 corrections/acceptance, no-guest cutover semantics and named failure triage are closed.
