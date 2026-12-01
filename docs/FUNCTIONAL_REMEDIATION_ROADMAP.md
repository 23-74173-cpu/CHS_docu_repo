# CHS SC · UIM — Functional remediation roadmap

**1 December 2026 · Original remediation cards retained; Phase 2 source progress recorded below. This report itself authorizes no further execution, migration, mail, cutover, commit or deployment.**

## Phase 2 implementation update

The subsequent owner-authorized A/B/C batch implemented FC-01/02/03/06/30 source corrections/containment; see [Phase 2 report](PHASE_2_CRITICAL_REMEDIATION_REPORT.md) for exact files, regression establishment and actual results (**40 pure tests / 232 assertions, 7 source checks PASS; scoped Pint/syntax and external build PASS**). The global Pint statement above is historical: final acceptance formatted the two dirty request controllers, and the latest repository-wide check reports six unchanged baseline files. DB/HTTP/browser acceptance remains gated and unexecuted; see [the current final report](FULL_FUNCTIONAL_COMPLETION_REPORT.md).

**Important compromise:** both scheduled cleanup commands now refuse apply before any DB/storage access. Read-only reference inspection handles current/history/guest/CR/shared references and age/failure conditions; safe destructive pruning and temp/log maintenance remain suspended pending enforceable writer coordination and owned-temp retention. No age/flag/snapshot is treated as proof of safe disposal. ZIP exact-version selection and recovery redaction are implemented but not COMPLETE AND VERIFIED.

Phase A named-H0 triage remains blocked (29 unresolved); Phase B source work has progressed, but its acceptance exit gate is still open.

**Functional-completion batch (1 December):** the remaining P1–P3 source corrections are implemented for FC-04/05/07/08/09/10/11/12/13/14/15/16/17/18/19/20/21/22/23/24/25/28. FC-19 is prepared, not cut over: new intake is closed, while a default-on legacy-delivery gate stops only new grants so existing obligations still complete. This moves the matrix to **0 verified / 114 unverified / 2 partial / 0 broken / 0 missing / 6 blocked / 2 N/A**. The finding cards below retain the original causes and required acceptance; do not interpret them as new permission, as still-present pre-fix source at those old line numbers, or as runtime acceptance. See [the completion report](FULL_FUNCTIONAL_COMPLETION_REPORT.md) and [remaining blockers](REMAINING_BLOCKERS.md).

Verdict: **do not freeze features or begin final acceptance sign-off yet**. Audited BROKEN/MISSING source paths now have connected corrections, but current DB/HTTP/browser/worker acceptance is still absent and 29 H0 outcomes remain unresolved. Preserve historical data, binaries, signed capabilities, QA resources and working-tree changes.

Companions: [audit and evidence limits](FUNCTIONAL_COMPLETION_AUDIT.md) · [124-unit matrix](FUNCTIONAL_COMPLETION_MATRIX.md).

## 1. Implementation phases and exit gates

| Phase | Scope | Dependencies | Required exit evidence |
|---|---|---|---|
| A — Establish the application baseline | FC-26/29: obtain sanitized 29-outcome list; record intended current source inventory; resolve candidate-vs-dirty external-mail behavior | Owner/operator supplies nonsecret failure export and artifact identity; no DB rerun needed to read a sanitized export | Named 29-case classification ledger; approved requirements and preservation/cutover boundaries; no discarded changes |
| B — Protect files, versions and secrets | FC-01/02/03/06/30; then FC-17 | Review existing private-disk path owners and exact recipient-version contract; separately authorize corrections/tests | No referenced bytes removed; ZIP never includes unauthorized version; age fallback fail-closed; no bearer token in diagnostics; focused acceptance PASS |
| C — Repair essential workflow and account behavior | FC-04/05/11/12/16; FC-15 fixture/readiness support | Phase B safety; agreed CADS-scoped remarks rule; no A5 policy expansion | CFIM/CHEAR/CADS PH→CM→FO→explicit completion, readable clarification and denied forged actions; atomic member provisioning/error recovery |
| D — Stabilize navigation and data discovery | FC-09/10 first; FC-13/14/20/21/22/23/24/28 | Existing shared navigation/modal owners retained; functional—not cosmetic—changes only | Dirty-form/Back/Forward and slow-response race tests; CMS publication effects; complete search/filter/sort/date behavior; current mobile action checks |
| E — Complete authenticated-only cutover and notification reliability | FC-18/19, FC-07/08/25, FC-27 decision | Explicit archive audience/open-case/new-intake cutoff and existing delivery/queue obligations; approved notification discard/pause semantics | New anonymous operational writes denied; preserved records/attachments/capabilities intact; exact event/recipient/rollback/worker acceptance; no persistent mail enabled without separate approval |
| F — Final application acceptance and freeze decision | FC-26/29 closure; regression of all phases | One pinned source composition, current isolated-target/grant/lock/preflight and exact selection approval | No unexplained essential failures/errors; no open P0/P1; evidence-backed matrix promotion; owner acceptance of residual P2/P3; actual complete journeys |

Phases can overlap in source review, but never run cleanup or broad acceptance before the storage/version risks are corrected. A narrowly authorized correction need not wait for Hostinger deployment. Existing QA safety gates and approvals remain mandatory. No architectural rewrite, provider service, new preference screen, generic recovery endpoint or data purge is recommended.

## 2. P0 — Storage integrity and version confidentiality

### FC-01 — Cleaners delete valid historical and attachment bytes

- **Module / severity:** document versions, guest/committee attachments, maintenance — **P0**.
- **Description:** both scheduled cleaners protect only current document paths. Valid retained versions and attachments on the same private disk are classified as unowned.
- **Evidence / affected files:** `app/Console/Commands/PruneDocumentOrphans.php:114–125`; `app/Console/Commands/StorageHousekeeping.php:143–156`; `routes/console.php:22–25`; `app/Services/DocumentVersions.php:110–136,284–298`; `app/Services/GuestImports.php:67–72`; `app/Services/CommitteeImports.php::storeAttachments`.
- **Root cause:** the orphan definition predates multiple legitimate binary owners and checks only `documents.stored_path`. Source-confirmed; deletion occurrence is unknown.
- **Recommended correction:** recognize every retained storage owner, including soft-deleted/history records and attachment payload/rows; fail closed on incomplete ownership inspection. Review scheduler containment separately with the owner. Do not execute a deletion command to diagnose it or purge alleged orphans.
- **Dependencies:** FC-02/30; documented path-owner inventory; no change to retention or applied migrations.
- **Required acceptance:** aged historical v1/current v2 with active and expired share/guest references; archived document; guest attachment; imported/internal CR attachment; ambiguous staged candidate; real orphan. Dry-run and isolated apply must preserve every legitimate byte/hash and delete only explicitly unreferenced synthetic fixtures. Extend `PruneDocumentOrphansTest` and add maintenance coverage; existing tests are insufficient, not candidates for weakening.

### FC-02 — Housekeeping has unsafe traversal and an invalid file API

- **Module / severity:** housekeeping — **P0 safety design; P1 command failure**.
- **Evidence / affected files:** `StorageHousekeeping.php:169–218`, `routes/console.php:22`. Recurses into global temp and all `storage/app/private` with a small substring skip list, then invokes nonexistent `SplFileInfo::getAbsolutePath()` at line 216. Standalone `method_exists` verified absence without running application code.
- **Root cause:** all old files under broad roots are treated as application-owned temporary files; Symfony-style API assumed on SPL object. Source-confirmed. Current invalid-method Error interrupts the cleanup phase; actual deletion by that phase is not alleged.
- **Recommended correction:** replace traversal with explicit narrowly owned temporary namespaces and canonical containment checks, exclude document/history/session/recovery/foreign temp state, use a valid SPL API, and make dry-run genuinely side-effect-free. **Do not fix only the method:** that would make the unsafe deletion scope operational.
- **Dependencies:** FC-01/30; approved temp ownership/retention contract; preserve all existing evidence/resources.
- **Required acceptance:** isolated fake roots with old referenced documents, foreign files, symlinks, active temp, expired owned temp, missing metadata and permission failure. Dry-run succeeds without mutation; apply deletes only exact expired owned temp; referenced/foreign files survive. Confirm scheduler command exit/failure reporting in separately authorized QA.

### FC-03 — Folder ZIP bypasses recipient version selection

- **Module / severity:** ZIP/private downloads — **P0**.
- **Evidence / affected files:** `FolderController.php:40–55`; `ZipService.php:69–82`; compare `Member/DocumentController.php:510–520`, `DocumentVersions.php:235–298`, `DocumentPolicy.php:48–74`. Shared placement is supported by `FolderDmsTest.php:532–550`.
- **Root cause:** document-level `download` permission can authorize an older approved grant-pinned version, but ZIP uses the latest current version, including a new draft. Source-confirmed version-selection mismatch; runtime exploit not performed.
- **Recommended correction:** resolve the exact authorized version per actor before archive generation and carry that identity to the ZIP service. Retain per-entry authorization, expiry/revocation and bounds. Do not simply filter document status or choose newest approved globally: an old grant must not silently acquire a newer approved version either.
- **Dependencies:** FC-01; existing approved-version/grant semantics; FC-17 for personal folder selection.
- **Required acceptance:** recipient with shared-folder access and v1-only grant, current v2 draft then approved v2; archive contains **only v1**. Add outsider/no-document-grant, expired/revoked grant, direct executive grant, wrong parent, missing bytes, archived document, owner/admin and file/byte cap cases. Compare ZIP entry hashes to allowed individual downloads; reject/omit consistently with explicit feedback.

## 3. P1 — Essential workflow, authentication, accounts and navigation

### FC-04 — Assignment endpoint is broader than reviewer UI policy

- **Module / severity:** committee requests — **P1**.
- **Evidence / affected files:** Member CR controller `:273–279`, Admin CR controller `:206–211`; `CommitteeRequestPolicy.php:119–123,141–145`; `CommitteeRequests.php:648–677,744–758`; `_actions.blade.php:81–99`.
- **Root cause:** controllers use broad `manageWorkflow`; Adviser-only restriction in service is stage-specific. Approval-stage PUT can overwrite `assigned_to` with PH/null, then clarification returns to a stage requiring a canonical assigned CM.
- **Recommended correction:** align endpoint/service authorization with the specific assignment operation and preserve or safely replace the recorded CM identity throughout approval/clarification. Keep Adviser recovery explicit; do not grant normal members new reassignment powers.
- **Dependencies:** FC-05/15; current legacy/imported path must remain compatible.
- **Required acceptance:** all three committees; ordinary destination member/PH/CM/FO/executive/legacy admin/Adviser; direct approval-stage assignment PUTs; tuple/activity unchanged on denial; permitted recovery remains valid; clarification reliably returns to an eligible CM.

### FC-05 — Comments and clarification are persisted but unreadable

- **Module / severity:** CR discussion/revision — **P1** for required clarification instructions.
- **Evidence / affected files:** `CommitteeRequests.php:733–769`; member CR show `:316–329`, admin show `:314–327`; activities carry `meta.body`, loops do not render it.
- **Root cause:** new workspace history renders event labels but omits discussion payload.
- **Recommended correction:** display escaped authorized discussion text in existing history; preserve confidentiality and status ownership. No new discussion subsystem needed.
- **Dependencies:** FC-04; request visibility policies and existing activity ownership.
- **Required acceptance:** post unique ordinary comment and FO clarification; all authorized participants can read after full reload and navigation; HTML is escaped; outsider cannot fetch text; returned stage/assignee remains correct.

### FC-06 — Token-bearing reset paths enter diagnostics

- **Module / severity:** recovery/error handling — **P1 security**.
- **Evidence / affected files:** `routes/web.php:75`; `bootstrap/app.php:121–145`; reset forms/controller; error view consumes process metadata.
- **Root cause:** body no-flash controls do not redact URL path tokens; generic handler logs/returns raw request path.
- **Recommended correction:** redact sensitive route parameters before constructing process/log/error metadata, without removing useful safe correlation. Assess other capability paths using the same renderer. Host access-log redaction is separate, not proof application fix is unnecessary.
- **Dependencies:** existing reset-token lifecycle; no new proof/recovery endpoints.
- **Required acceptance:** inject precommit reset/audit failure while token is still valid; capture isolated logs and HTML/JSON error metadata; token, signed capability or credential must never appear. Ordinary route diagnostics and reference correlation still work. No real passwords/tokens in test artifacts.

### FC-09 — History navigation bypasses unsaved-state protection

- **Module / severity:** CMS/portal navigation — **P1**; committee structural dirty tracking is P2 within the same ownership problem.
- **Evidence / affected files:** `portal-nav.js:279–293`; `editor-tabs.js:75–82`; `committee-rows.js:39–42`; external form layout `admin/committee-edit.blade.php:16–24,165`.
- **Root cause:** discard/modal guard only runs on click navigation, not `popstate`; structural editor tracking assumes ancestor form rather than associated form.
- **Recommended correction:** apply consistent navigation ownership/discard handling for history and page replacements; resolve external form association for structural mutations. Preserve existing history semantics and shared modal owner.
- **Dependencies:** FC-10, existing dirty-form/confirmation APIs.
- **Required acceptance:** dirty CMS tab switch→Back/Forward; page modal open→history; Cancel preserves exact input/current URL, confirm changes once; Add/Remove/Reorder marks external form dirty; Undo restoring persisted tuple clears dirty as designed. No duplicate prompts/listeners after repeated swaps/BFCache.

### FC-10 — Stale filter request can corrupt a newly navigated URL

- **Module / severity:** lists/portal async navigation — **P1**.
- **Evidence / affected files:** `components/app-shell.blade.php:90–93`; `portal-nav.js:208`; `async-filter.js:147–160,248–252`.
- **Root cause:** moved persistent-topbar filter form lies outside destroyed `.wrap`; cleanup misses its fetch, and response handler does not validate current page ownership before pushState.
- **Recommended correction:** lifecycle-own moved controls and abort/detach on page transition; require current connection/page/navigation generation before results or URL mutation. Keep one request/navigation owner, not more global listeners.
- **Dependencies:** FC-09/20; current topbar filter sheet/modal contracts.
- **Required acceptance:** delay request-list filter response, navigate dashboard/another request family/Files, then release response; URL, content, filters and focus stay with current page. Back/Forward and overlapping responses also safe; no detached form/listener leak.

### FC-11 — Provisioning can partially create an account

- **Module / severity:** member account management — **P1**.
- **Evidence / affected files:** `Admin/MemberAccountController.php:94–125`; assignment synchronization and photo storage helpers; users/assignment relationships.
- **Root cause:** account insertion, assignment writes and photo effects are not coordinated as one coherent operation.
- **Recommended correction:** use owning transaction for account/assignment state and explicit staged/postcommit media handling; report committed/pending states accurately. This repairs an existing endpoint, not authorization to expand deferred A5 policy.
- **Dependencies:** existing account/proof/policy invariants and media cleanup pattern; preserve unique email validation.
- **Required acceptance:** fail assignment sync/photo stage/pointer update/cleanup; verify atomic DB state, no orphaned destructive cleanup and safe retry instructions; duplicate email/concurrent create fails safely; created account starts unverified and intended assignments only.

### FC-12 — CADS remarks privilege derives from another committee

- **Module / severity:** CADS request authorization — **P1**, subject to confirmation of intended CADS-only Secretariat rule.
- **Evidence / affected files:** `CommitteeRequestPolicy.php:135–139`; `User.php:181–204` globally aggregates Secretariat position.
- **Root cause:** position helper lacks target-committee scope; CADS membership plus Secretariat elsewhere qualifies.
- **Recommended correction:** confirm scope, then enforce exact intended active CADS responsibility at backend and matching UI. Do not weaken current committee isolation or grant every Secretariat broad access.
- **Dependencies:** FC-16; policy owner confirmation for canonical/combined Secretariat positions.
- **Required acceptance:** CADS Member + CFIM/CHEAR Secretariat denied; active CADS Secretariat/Secretary General allowed as approved; expired/inactive/foreign assignment denied; sensitive admin exception explicit; denials preserve record/activity.

### FC-18 — New unauthenticated operational intake remains available in source

- **Module / severity:** no-guest transition — **P1 requirements gap**.
- **Evidence / affected files:** `routes/api.php:7–8`; `GoogleFormImportController.php:16–26`; AuthenticateGoogleFormImport; `GuestImports.php:34–49`; `CommitteeImports.php:31–45`; `config/guest_forms.php`; external Apps Script documentation.
- **Root cause:** redirect/UI transition did not retire HMAC imports; valid sender HMAC authenticates integration, not requester account. CFIM committee branch also creates accountless records.
- **Recommended correction:** separately approve cutoff for **both** new intake pipelines and coordinate external senders; fail safely on new anonymous intake. Preserve old records, receipts and attachments; never infer identity through email equality. Public website/contact and `/request/{committee}` authenticated compatibility redirect remain.
- **Dependencies:** FC-19 explicit cutover/open-case decisions; FC-01 preservation; no live service access under audit.
- **Required acceptance:** valid old HMAC cannot create new guest/accountless request after cutoff; existing receipt/dedupe/history unaffected; old private attachments accessible to allowed actors; authenticated three-committee creation and public website/contact continue. Test backend, not sidebar hiding only.

### FC-26 — Missing named evidence for the 29 unsuccessful outcomes

- **Module / severity:** QA acceptance — **P1 blocker**, not application defect attribution.
- **Evidence / affected files:** audit §7; user-reported 259/1,924 and 27 failures/2 errors; public H0 report ends at earlier blocked attempt; nonsecret runner `:833–850` retains detailed output privately.
- **Root cause:** no sanitized per-test export was available to this audit. No names, assertions or traces can be assigned honestly.
- **Recommended correction:** authorized operator supplies redacted class/method/data set, expected/actual, exception/trace locations, exact selection/source identity and notices. Then classify each into application/outdated expectation/fixture/environment/dependency/unresolved, with source evidence. Do not read credentials or paste raw SQL/body/token logs.
- **Dependencies:** operator evidence only for initial triage; exact fresh approval/preflight if later execution is needed. Candidate composition differs from dirty source.
- **Required acceptance:** all H0-F01–F27/H0-E01–E02 mapped to actual distinct outcomes, no omitted data sets, aggregate reconciliation, nonweakened regression assertions and current approved focused rerun. Until then **29 UNRESOLVED**, no guessed application-defect count.

### FC-29 — No single current-source full functional acceptance baseline

- **Module / severity:** application-wide acceptance — **P1**.
- **Evidence / affected files:** dirty `main` at f69316a; `docs/h5-git-closeout.md:53–72`; current email/recovery/workflow/UI additions; matrix units marked unverified/blocked.
- **Root cause:** historical evidence spans different source compositions and narrow selections. H0 candidate intentionally recomposes external mail/guest route/UI changes.
- **Recommended correction:** record one reviewed intended source inventory after remediation; reconcile dependencies without discarding unrelated work; maintain existing grants/isolation/auth rules. Separately request exact isolated test/browser selections. No commit or source freeze action is authorized here.
- **Dependencies:** named H0 triage, P0/P1 corrections, no-guest policy, email acceptance and fixture accuracy.
- **Required acceptance:** each required feature has identity-matched success/negative/error persistence evidence; all roles/CFIM/CHEAR/CADS covered; real mobile interaction and no-JS native submits where supported; exact final completion; no unexplained essential failures/errors. Manual accessibility/provider deployment acceptance stays separately labelled.

## 4. P2 — Integration, reliability and functional usability

### FC-07 — Offer email intent is outside the owning transaction

- **Module / evidence / files:** notifications/offers; `DocumentRequests.php:119–125,608–629`; `CommittedEffect.php:19–27`; `MemberEmails.php`.
- **Root cause:** notification callback is deferred before it writes the intent; callback error leaves committed offer without durable mail intent.
- **Correction:** persist only the already-authorized recipient intents inside owning transaction, defer delivery. Keep inbox and mail failure semantics distinct; do not add a replacement notification framework.
- **Dependencies:** existing notification intent/recipient contract; FC-08/25.
- **Acceptance:** throw before intent insertion and during inbox/dispatch; verify exact intended rollback or committed/pending state; no saved offer silently loses required intent, no mail on rollback, no replay of committed offer.

### FC-08 — Disabled queued mail is consumed without resend semantics

- **Module / evidence / files:** queue/notifications; `SendMemberEmail.php:48–55`; `MemberEmails.php:58–67`.
- **Root cause:** successful early return deletes queue job while unsent intent prevents re-creation; live-mailer refusal has same effect.
- **Correction:** explicitly approve discard-versus-pause semantics. If pause required, preserve bounded resumability without unsafe bulk retry or duplicate-send promises; document intentional discard if that is accepted.
- **Dependencies:** notification owner decision; no persistent flag changes/mail during audit.
- **Acceptance:** enqueue synthetic job, disable, process safely with fake transport, re-enable and inspect intended job/intent result. Cover duplicate dispatch, role/address change and exhausted retries.

### FC-13 — CMS public fields are disconnected

- **Module / evidence / files:** CMS/public; ContentController `:75–78`; admin/content `:99–179`; landing `:525–558,587–588,704–707`.
- **Root cause:** editable/published welcome, heading, footer and navigation values are ignored by hardcoded landing markup.
- **Correction:** wire existing approved fields to published content consistently or explicitly retire unsupported editor controls after owner decision. No cosmetic redesign/new CMS architecture.
- **Dependencies:** publication snapshot/preview rules; safe URL validation and escaping.
- **Acceptance:** unique draft marker not publicly visible until publish; preview correct; publish updates desktop/mobile public text/nav/footer; refresh persists; invalid targets/HTML remain safe; rollback/unpublish semantics unchanged.

### FC-14 — Published council logo is ignored

- **Module / evidence / files:** CMS branding; admin/content `:265–283`; landing `:522,549`; brand-logo `:7–9`; UimContent.
- **Root cause:** uploaded published council logo is not passed to public component.
- **Correction:** connect existing published logo with approved fallback; preserve independent carousel/static artwork contracts.
- **Dependencies:** FC-13 publication semantics; image validation/storage owner.
- **Acceptance:** upload→draft preview→publish→desktop/mobile public logo; remove→fallback; unrelated committee/council portraits unchanged; invalid image rejected.

### FC-15 — Misleading readiness and inadequate CHEAR/CADS fixtures

- **Module / evidence / files:** committee configuration/QA; WorkflowAuthorities `:32–35,70–83,188–195`; UatTestSeeder `:99–108,130–135,169–220`; authority view `:27`; dedicated CHEAR/CADS script.
- **Root cause:** readiness only checks PH/FO, standard fixture labels/coverage miss exact Member and distinct actors, reseed does not renew expired timestamps. No distinct committee algorithm defect established.
- **Correction:** accurately express readiness limits; prepare canonical synthetic distinct PH/CM/FO and explicit expiry semantics through approved fixture preparation. Keep exact-position production eligibility.
- **Dependencies:** FC-04/12; separately authorized seed/QA operation, never silent live reseed.
- **Acceptance:** no-CM/expired/self-only configurations not end-to-end-ready; reviewer option IDs exact; requester/PH/FO exclusions; all three workflows **must** reach persisted completion rather than conditionally skip it. Preserve historical failures and successful UAT evidence.

### FC-16 — Member Secretariat lacks remarks UI

- **Module / evidence / files:** CADS workspace; `_actions.blade.php:142–149`; member show prefix `:51,357`; Member CR controller `:258–270`; route `:174`.
- **Root cause:** admin-prefix check hides an otherwise authorized member action.
- **Correction:** render existing editor under the correct policy/portal-local route, no new permission.
- **Dependencies:** FC-12 authorization scope.
- **Acceptance:** eligible CADS member sees and saves remarks, reload shows value; ordinary/foreign/expired/executive actors do not see or POST action; admin exception unchanged.

### FC-17 — Personal folder ZIP ignores virtual placements

- **Module / evidence / files:** personal folders/ZIP; FolderController `:40–45`; FolderService `:465–481`; folder_placements migration/model.
- **Root cause:** ZIP selects physical `documents.folder_id`, unlike personal browser's placement join.
- **Correction:** select actor-owned virtual contents for personal scope, deduplicate documents and apply FC-03 exact-version selection. Do not move underlying documents or widen permissions.
- **Dependencies:** FC-03 and personal scope/descendant semantics.
- **Acceptance:** personal folder/descendant placement included once; inaccessible/revoked/foreign placement excluded; original folder/owner/status/shares/hash unchanged; empty ZIP behavior explicit.

### FC-19 — Guest operation/mail cutover is unresolved

- **Module / evidence / files:** legacy guests; GuestRequests `:61–74`; SendGuestDelivery `:46–60`; SendGuestAcknowledgement; guest actions/receipts/expiry; legacy audit inventory.
- **Root cause:** current requirement forbids new guests but historic delivery/open-case obligations have not been operationally dispositioned; member-email switch is not a global kill switch.
- **Correction:** approve archive audience, open-case management, new-notice prohibition/cutoff, outstanding queue/grant treatment and future external-delivery policy. Preserve valid existing mechanisms until disposition. No purge, auto-account mapping or bulk retry.
- **Dependencies:** FC-18; authorized private inventory by operator, not report-generated permission to read it.
- **Acceptance:** after approved cutoff no new disallowed guest notices/operational writes; authorized old attachments/history and agreed capabilities work; expiry/revoke/receipt evidence retained; no member-mail recipient leakage or unintended real sends.

### FC-20 — Clear filters leaves hidden search/overdue state

- **Module / evidence / files:** filtering; async-filter `:64–74`; header-search `:26–30`; admin/requests `:37`; member CR filters `:120`.
- **Root cause:** URL synchronization skips hidden fields and header synchronization is one-way.
- **Correction:** reconcile canonical filter state across URL, visible search and designated hidden query inputs; preserve CSRF/proof/context fields rather than clearing all hidden values.
- **Dependencies:** FC-10 lifecycle ownership.
- **Acceptance:** search+overdue→clear results filters→Apply, pagination and Back/Forward never resurrect old values; other portal filters retain current values; no secret/CSRF mutation.

### FC-21 — Sort direction cannot be selected reliably

- **Module / evidence / files:** request/CR sorting; both `_results` select options `:23–29`; filter-toggle `:235–237`.
- **Root cause:** selected option holds opposite-direction URL, but selecting it again does not fire change.
- **Correction:** use existing control model with an operable direction action or explicit direction options; maintain server allowlisted sort keys/query preservation.
- **Dependencies:** FC-20; no new sorting API.
- **Acceptance:** every offered key ascending/descending via mouse/keyboard/mobile; persisted URL/direction matches data; filters/page reset correct; malformed sort rejected/defaulted safely.

### FC-22 — Unified search has no continuation beyond eight per group

- **Module / evidence / files:** search; UnifiedSearch `:81–85,126–138,201–205`; member/search `:33–57`.
- **Root cause:** bounded preview lists display full counts without pagination or scoped drill-down.
- **Correction:** connect existing result families to scoped continuation or pagination; avoid unbounded collection loading and new broad permissions.
- **Dependencies:** existing search scoping and query persistence.
- **Acceptance:** >8 permitted matches in each group are all discoverable; total/count correct; inaccessible results never counted/exposed; empty/error/long-token query states work.

### FC-23 — Analytics period selection loses active tab

- **Module / evidence / files:** analytics; admin/analytics `:13–18,100`; editor-tabs `:75–82`.
- **Root cause:** tab history changes do not update hidden tab/preset href values.
- **Correction:** synchronize existing period form/presets with active tab, preserving server valid tab allowlist.
- **Dependencies:** shared tab/history ownership FC-09.
- **Acceptance:** switch Overview→Documents/Requests, apply dates/preset, reload and history; tab/filter preserved and correct scoped data loaded.

### FC-24 — Structural committee edits do not mark the external form dirty

- **Module / severity:** committee CMS editor — **P2**; linked to FC-09 history/discard ownership, not a second independent navigation defect.
- **Evidence / affected files:** `committee-rows.js:39–42`; `admin/committee-edit.blade.php:16–24,165`. The row grid is outside its associated form, but markDirty searches only ancestor forms.
- **Root cause:** external form association is ignored for Add/Remove/Reorder mutations.
- **Recommended correction:** resolve the existing owning form explicitly and use its established dirty-tracking API; do not wrap/restructure unrelated forms or duplicate navigation guards.
- **Dependencies:** FC-09; stable row identity and Undo contracts.
- **Required acceptance:** structural Add/Remove/Reorder enables unsaved warning and navigation protection; canceled navigation retains rows/order; Undo restoring original persisted tuple has the intended clean state; saved changes persist through publication and reload.

### FC-25 — SMTP transaction duration and failure recovery are not accepted

- **Module / evidence / files:** mail/worker; SendMemberEmail `:24,58–76`; mail config `:48` timeout null; cron-queue-worker `:2,11,38–42`; implementation docs `:47–53`.
- **Root cause:** documented 30-second job bound assumes enforcement not established on PCNTL-free worker; SMTP held within intent transaction; aftercommit dispatch can strand intent, with no sweep/payload recovery.
- **Correction:** configure finite transport timeouts appropriate to the existing worker and queue retry-after; document ambiguous delivery/stranded-intent limits honestly. Decide minimal operational handling without promising exactly-once or adding an unapproved recovery subsystem.
- **Dependencies:** FC-07/08; application fake/isolated acceptance first, provider acceptance later and separate.
- **Acceptance:** transport timeout, DB failure after SMTP accept, dispatch exception, worker termination/reservation expiry and exhausted attempts; locks released, no application mutation replay, accurate unsent/uncertain handling. Local SMTP PASS alone insufficient; no production SMTP required for initial fault-injection tests.

### FC-27 — Personal archived restoration is policy-blocked

- **Module / evidence / files:** personal folders; FolderAccess `:113–118`; FolderController `:146–149`; documented existing client decision.
- **Root cause:** restore first requires canManage, which denies an archived personal folder, including owner.
- **Correction:** obtain restore-policy decision, then either permit narrow owner restoration with uniqueness/ancestor checks or accurately expose it as unavailable. No implicit policy widening by UI.
- **Dependencies:** retention/restore owner decision; FolderService conflict checks.
- **Acceptance:** owner/other-member/admin, archived ancestor, name collision and scope isolation; no revived document grant or destructive conflict resolution.

### FC-30 — Cleaner fallback bypasses age guard

- **Module / evidence / files:** maintenance/upload synchronization; PruneDocumentOrphans `:59–79`; StorageHousekeeping `:87–105`.
- **Root cause:** fallback allFiles yields paths without modified-time filtering; missing metadata also passes instead of failing closed.
- **Correction:** enforce age in every enumeration path; refuse deletion when age/ownership cannot be proven. Report deletion failures accurately rather than incrementing removed before a failed delete.
- **Dependencies:** FC-01/02; no cleanup execution before reviewed fix.
- **Acceptance:** driver listing construction failure/fallback, missing timestamp, recent in-flight file, exactly-on-boundary file, failed delete and dry-run. Only sufficiently aged proven orphan counted/deleted; unknown state preserved.

## 5. P3 — Small but real broken feedback hooks

### FC-28 — Loader completion, error Back and roster hook

- **Modules / evidence / files:** `ui.js:124–147` + `portal-nav.js:207–253` (loader lacks swap-complete); `errors/layout.blade.php:85` + `csp-dom.js:54–58` (standalone Go back lacks script); `uim-alternative.blade.php:1111–1120` (undefined refreshScroll).
- **Root causes:** missing lifecycle completion event, layout omits owning handler, stale callback after markup change. Source-confirmed; not fresh browser failures.
- **Correction:** use existing lifecycle/handler or truthful native fallback; remove/replace only undefined stale hook. No redesign or unrelated shared-JS refactor.
- **Dependencies:** FC-09/10 ownership, public directory contracts.
- **Acceptance:** successful/failing/aborted swaps end loader correctly; standalone error Back uses valid same-origin history/fallback; roster disclosure completes without console error at mobile/desktop and with reduced motion.

## 6. Acceptance design and evidence gates

### Role/committee journey matrix

For **each CFIM, CHEAR and CADS**, use authorized synthetic fixtures with distinct requester, configured PH, canonical assigned CM, configured FO, ordinary same-committee member and outsider. Also cover Adviser, legacy admin, executive President/VP Internal/VP External, unassigned member, multi-committee member and expired/revoked responsibility.

1. Public CTA → login → internal draft → stale-safe edit → PH submits → selected CM reviews → FO approves/rejects/clarifies → readable returned instructions → explicit completion. Assert DB actor/stage/assignment/history, not just toast or static text.
2. Upload draft → PH/CM/FO document workflow → approved-only request/offer sharing → receiver single/ZIP bytes equal authorized version → controlled revision → old grant still old bytes → expiration/revocation denies → archive preserves all versions/attachments.
3. Request approval/rejection/cancel/recovery and fulfillment/acknowledgement with forged parent/foreign committee/self action denial; invalid transition leaves all persisted tuples and activities unchanged.
4. Account provisioning and edit/delete/scope/authority changes; no-op vs delta proof, wrong/target password, active-session binding, audit outage and photo effect failure. A successful password never overrides policy.
5. Verification and recovery: signed/expired/tampered/wrong actor/address-changed cases, disabled switch, admin-assisted restrictions, audit rollback and concurrent token replacement/consumption.
6. Email events by producer and actual recipient IDs, actor/admin/guest exclusion, rollback, duplicate event/job, changed recipient eligibility, dispatch failure, timeout/exhaustion and disabled-job policy. Fake transport first; no persistent live mail authorization inferred.
7. Public/CMS/editor publication, lists/search/sorting/pagination, slow network/uncertain outcomes, Back/Forward/dirty forms, drawers/modals/sheets and all essential mobile controls. Offline fixtures alone cannot certify this composition.

### Interpreting failures

- A failed assertion is not automatically an application defect. Prove whether expected business behavior, fixture state, source identity, response/persistence or environment caused it.
- Do not weaken production transaction/session/policy/step-up/audit checks, skip tests or replace intended behavior solely to turn the suite green.
- Fix obsolete expectations only after linking them to an approved changed contract; preserve equivalent security/behavior assertions and historical evidence.
- Test data must express canonical roles and authorities; labels such as “CHEAR Member” do not create a Member reviewer.
- Declared migrations and passing bootstrap do not prove per-case grants, FKs, rows, queue state or correct application configuration.

### Feature-freeze exit criteria

- [ ] FC-01/02/03 and other P0 paths corrected and narrowly accepted; no cleanup run on retained data as a diagnostic.
- [ ] P1 workflow/auth/navigation/account findings fixed and current-source accepted.
- [ ] All reported 29 unsuccessful outcomes individually named/classified/resolved or explicitly owner-accepted as nonblocking with evidence; errors not hidden.
- [ ] Authenticated-only intake cutoff and retained guest open-case/capability/queue policy explicitly decided and implemented where required.
- [ ] Full three-committee chain requires actual completion, not conditional skipped action.
- [ ] Email producer/recipient/rollback/dedup/worker/disabled behavior accepted independently of production SMTP.
- [ ] One reviewed source inventory links matrix status to functional evidence; historical H5/BD/EM/PR results remain scoped and unaltered.
- [ ] Remaining P2/P3 decisions/limits have owners and documented acceptance; no unauthorized feature expansion.

**Recommended next approval:** operator-reviewed sanitized H0 export and exact isolated Feature/HTTP acceptance for the implemented storage/ZIP/recovery batch, not retained-data cleanup. Safe maintenance resumption requires separate coordination/retention review. Then authorize FC-04/05/11/12/16 workflow/account work separately. This report itself grants no execution authority. Hostinger deployment and OAuth remain outside the immediate application-completion workstream.
