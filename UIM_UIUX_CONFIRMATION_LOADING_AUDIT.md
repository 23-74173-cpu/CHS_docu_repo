# CHS SC · UIM — Confirmation, Feedback, Loading & UI/UX Consistency Audit

**Mode:** AUDIT ONLY — read-only application inspection. **Do not implement fixes yet.**<br>
**Audit file:** `./UIM_UIUX_CONFIRMATION_LOADING_AUDIT.md` (project root).<br>
**Report destination:** Append findings to **this same Markdown file**, under **Audit Results** below. Do not create separate audit reports.

## OpenCode execution instruction

Read this entire file, `AGENTS.md`, relevant project UI/UX and security documentation, routes, Blade views, components, JavaScript, controllers, validation, policies, tests and recent changes. Inspect the **actual current repository**. Treat previously supplied screenshots and prior design references as guidance **only if available in the project**; do not claim to have seen screenshots that are not present. In particular, review any existing modal design references and avoid regenerating rejected standalone dashboard/committee-request prototypes. Preserve the existing sidebar/top navigation and design language unless evidence justifies a later approved change.

Your objective is to produce an actionable, **page-by-page and action-by-action audit** of user confirmations, async loading states, action feedback, error recovery, and visual consistency across CHS SC · UIM. **Do not change application code, styles, tests, data, or infrastructure during this pass.** This is an assessment and implementation specification for later approval, not permission to implement.

## 1. Audit inventory — every interactive surface

Cover public pages, member portal, admin portal, document manager, folder hierarchy, document upload/versioning, sharing/access requests, committee requests and approval decisions, account management, committee/role assignments, CMS/publication controls, user profile/photo, session/security settings, guest request tracking and delivery, reports/exports, notifications and any other actions found in code. Do not invent nonexistent features.

Inventory all relevant action entry points: buttons, links, dropdown items, context menus, bulk actions, row actions, modals, forms, AJAX/fetch requests, uploads, drag/drop, inline edits and keyboard-triggered actions. For each, identify route/controller or JS handler, view/component, authorization boundary, and existing response behavior.

## 2. Confirmation policy — use risk-based decisions

Classify each action as:

- **No confirmation:** navigation, search/filter, opening details, ordinary reversible actions with clear feedback. Avoid gratuitous confirmation dialogs.
- **Inline confirmation or undo:** low-risk, easily reversible changes (e.g., a removable assignment where an authorized Undo is already supported). Preserve server-side validation.
- **Confirmation modal:** impactful actions such as archive, revoke access, cancel request, replace document, publish/unpublish, approve/reject where consequences are meaningful, bulk edits, or actions affecting other users.
- **High-friction confirmation:** irreversible deletion, destructive bulk operations, account disable/revocation or exceptionally sensitive actions. Clearly describe impact and require extra verification **only where warranted by existing policy**. Never weaken password re-verification or Google-only fail-closed behavior.

For every proposed modal, specify title, exact consequence-focused body text, affected item name/count, primary/secondary button labels, danger treatment where warranted, cancel behavior, pending behavior, and success/error recovery. **Never show a confirmation that implies an action succeeded before the server confirms it.** Distinguish authorization/identity confirmation from UI confirmation; a modal does not replace policy checks or CSRF protections.

## 3. Loading, progress and feedback

Check each async or long-running action for:

- Immediate response to click/submit, loading spinner or progress indicator, meaningful pending label (e.g., “Uploading…”), and disabled/reentrancy-safe submission.
- Prevention of duplicate writes on double-click, slow connections, retries and stale tabs; server-side idempotency/transactions where applicable.
- Determinate progress only when measured; otherwise accessible indeterminate progress. No fabricated percentages.
- Success notification/toast or inline status with meaningful next action; avoid redundant stacked toasts.
- Validation errors next to fields, preserved inputs, focus to first error, accessible summaries where helpful.
- Permission errors, session expiration/419, offline/network failures, timeout, interrupted upload, file too large, conflict/409, stale resource, and retry strategy without duplicate effects.
- Consistent treatment for background actions and redirects; avoid spinners that remain stuck indefinitely.
- `aria-busy`, live regions/status announcements, reduced-motion preferences and non-color-only feedback.

## 4. Modal accessibility and interaction

Verify proper dialog semantics (`role=dialog` / native dialog as appropriate, `aria-modal`, accessible name/description), initial focus, focus trapping, focus return, Escape/backdrop behavior according to action sensitivity, scroll locking, keyboard navigation, mobile viewport handling, zoom, screen-reader announcements, and close/cancel actions. Confirm that pending destructive operations cannot be accidentally resubmitted or silently dismissed. Check nested modals, stale state, and modal content overflow.

## 5. UI/UX design review

Evaluate visual hierarchy, consistency of modal layouts, buttons, iconography, spacing, typography, contrast, responsiveness, touch targets, table and dropdown interactions, loading skeletons, empty states, error pages, notification patterns and real workflow clarity. Review the previously supplied UI/UX design references **only if accessible**; explicitly list missing references. Avoid generic over-decoration, excessive badges/borders/gradients, needless confirmations, gratuitous animations and accessibility regressions. Respect existing approved design constraints and deferred public landing redesign unless separately authorized.

## 6. Risk and security edge cases

Audit authorization and state validation at submission time (not only when the modal opens), multi-role/committee scoping, revocation between confirmation and submission, expired links, missing files, duplicate requests, concurrent edits, destructive bulk selections, server validation, audit logging and rollback behavior. Confirm private document names/content are not exposed in unauthorized dialogs or toasts. Do not propose client-side checks as replacements for server-side controls.

## 7. Evidence and verification boundaries

1. Record current branch, commit and dirty state without altering the working tree except appending the audit results to this file.
2. Prefer file/line evidence and exact route/action identifiers. Mark findings as **CODE-REVIEWED**, **TEST-EXECUTED**, **BROWSER-CONFIRMED**, or **NOT VERIFIED**.
3. Read-only commands and existing offline checks may be run if safe. Do not start services, access real accounts, mutate databases, run migrations, install dependencies, modify QA guards, run browser writes, commit, push or deploy.
4. If an isolated browser environment is already approved and available, use only its authorized read-only inspection capabilities. Otherwise mark visual/browser behavior NOT VERIFIED and provide a proposed test plan.
5. Do not claim an issue is fixed or a test passed without evidence. Do not infer functionality from screenshots alone.
6. Preserve other sections of this file. Append results only under **Audit Results**, using a dated run heading. If re-running the audit, append a new dated run and cross-reference prior findings; never erase history.

## 8. Required audit output

Produce:

1. **Executive summary:** current state, top user-facing risks, total actions reviewed, coverage limitations.
2. **Action matrix:** page/module; role; action; route/handler; risk class; current confirmation; recommended confirmation; current loading/feedback; recommended loading/feedback; accessibility; evidence path/lines; priority.
3. **Reusable component proposal:** whether existing Blade/JS components can support a shared confirm dialog, async button/loading indicator, toast/inline notice, upload progress and error summary. Propose APIs/props/events only; no implementation.
4. **Modal copy catalog:** proposed exact titles, consequence statements, confirm/cancel labels and success/error messages for high-impact actions.
5. **Findings register:** IDs `UXC-001...`; P0 blocker / P1 pre-launch / P2 post-launch / P3 polish; severity, evidence, reproduction, suggested fix, regression tests and dependencies.
6. **Mobile/accessibility matrix:** widths 320/360/390/768/1024/1440 where evidence exists; keyboard, focus, screen reader, reduced motion and zoom coverage. Do not claim device testing without execution.
7. **Implementation plan for separate approval:** prioritized batches, exact files likely to change, estimated complexity, test cases, risks and rollback. Separate launch-critical correctness/accessibility from optional animation/polish.
8. **Open questions:** missing screenshots/design tokens, policy decisions, ambiguous destructive behavior and any acceptance choices requiring owner signoff.
9. **Audit-only verdict:** READY FOR IMPLEMENTATION PLAN / NEEDS EVIDENCE / BLOCKED, explicitly **not** a production readiness verdict.

### Finding format

```text
ID:
Module / page / role:
Action / route / handler:
Priority: P0 / P1 / P2 / P3
Evidence level:
Source path + line(s):
Current behavior (observed vs inferred):
Risk / user impact:
Recommended confirmation / loading / feedback:
Accessibility requirements:
Proposed exact UI copy:
Tests needed:
Dependencies / owner decision:
Status: OPEN / NOT VERIFIED / NOT APPLICABLE
```

## 9. Final instruction to OpenCode

**Audit first. Do not build or change UI yet.** After inspecting the repository, append the complete evidence-backed results to the **Audit Results** section of this same file. Keep the instruction sections intact. Give a short terminal summary with the file path, number of actions audited, top P0/P1 findings, missing evidence, and the first proposed implementation batch. Then **STOP and wait for owner approval**. The owner will share the updated Markdown file for review before authorizing changes.

---

# Audit Results

> **OpenCode: append dated audit runs below this line. Do not replace this instruction text or overwrite previous runs.**

## 2026-11-06 — Source-backed confirmation, loading and interaction audit

### 1. Executive summary and evidence boundaries

**Audit-only verdict: NEEDS EVIDENCE.** The source is sufficiently mapped to review the proposed implementation batches, but rendered interaction, persistence and security acceptance remain unverified. This is **not** a production-readiness verdict or implementation authorization.

- **156 action/control inventory entries below**, covering active control families, existing route-only operations and explicitly identified dormant-handler review. Shared member/admin implementations and repeated card/table/menu instances are counted once; decision outcomes with different consequences are counted separately. This is not a count of 156 exposed features, DOM buttons or executed workflows.
- **28 findings**, UXC-001–UXC-028. No demonstrated P0 vulnerability established in this read-only pass. P1 issues include ambiguous upload replay, pending-state dismissal, missing submitter values, transient validation feedback, partial-navigation initialization, protected-action affordances, public-dialog accessibility and misleading failure recovery.
- Existing strengths: server-rendered forms; CSRF-protected writes; scoped document streaming; explicit workflow policies; row locks/state checks in important services; committee-request submission keys; separate delivery/receipt states; shared modal focus/inert/scroll management; measured XHR upload percentages; existing toast/status and reduced-motion primitives.
- Existing implementation is **not uniformly covered** by those strengths. A shared modal is not identity verification; a busy button is not server idempotency; a passing string-presence test would not prove browser behavior.
- **All application findings and matrix entries: CODE-REVIEWED.** Consequences derived from event order/platform semantics are identified as source-based predictions, not observed live reproductions. **TEST-EXECUTED: none. BROWSER-CONFIRMED: none in this run.** Browser/device/assistive-technology/runtime/security outcomes are **NOT VERIFIED**.
- No services, browser sessions, accounts, database connections, migrations, dependency installs, builds, linters, QA launchers, commits or deployments were started. No credentials, dotenv files, private documents or database dumps were read. Only this report is edited by this audit. Other concurrent work is not reverted or attributed to this audit.

**Repository identity:** branch `main`, HEAD `cdb461e23f1a6c657da252b5b41ae22d6c8b0364` (`feat(landing): add standalone council website concepts`); tracking `origin/main`. Worktree was already extensively dirty/untracked, including the supplied audit file. At report preparation, porcelain status contained **43 tracked-change entries and 94 untracked entries**; these are Git entries, not expanded directory file counts. Inspection uses current working files, including uncommitted protected-action services, not HEAD alone. Recent commits also include `13e8cdf` Documents workspace/navigation and `51d3de2` portal redesign/history. Read relevant current diffs; do not treat old implementation reports as current proof.

**Preservation anchor:** original audit instructions were read in full, lines 1–106, 10,584 bytes; SHA-256 `1db7bc5315bed2c89e3a90b52705453f86e57111d83d90583492d770406526db`. Everything above this dated run is retained. No prior dated findings existed. AGENTS.md received a concurrent Option B transport amendment during inspection; that amendment confers no live-QA permission and was not edited here.

**Audit execution record:** instruction/security/design review → route/view/JS inventory → targeted controller/request/policy/service tracing → reference comparison → findings/copy/batch specification → append/preservation review. Planning and findings are contained here rather than creating separate planning/report files.

**Discovery:** queried `graphify query "confirmation modal loading feedback form submission notifications document folders committee requests accounts CMS guest requests" --graph graphify-analysis/graphify-out/graph.json --budget 2200`. Existing graph reported 3,011 nodes; broad output was truncated (893 matches). Used it only for discovery, then inspected actual source. No graph regeneration. `.ai/rules/` was absent. The audit does not assert every line of every test/service was read: targeted relevant bodies and dependencies were inspected; evidence ranges below specify the reviewed contracts.

### 2. Design references and conventions actually reviewed

| Reference | Availability / review | Decision for later implementation |
|---|---|---|
| `AGENTS.md`; `docs/agents/frontend.md:1–287`; `docs/agents/roles-and-policies.md:6–64`; `docs/agents/security-and-gotchas.md:9–79`; current `docs/phase8-ui-progress.md` | Source read; latest safety instructions take precedence over historical sections | Preserve policy/role boundaries, neutral portal surfaces, 44px targets, shared runtime ownership and separately gated acceptance. |
| `docs/FRONTEND-CONVENTIONS.md:126–168,202–258,278–405` | Source read | Reuse primitives; do not replace SSR with a new SPA or duplicate modal/toast owners. Its upload fallback guidance needs correction only with an approved fix to UXC-001. |
| `docs/phase8-approved-designs-report.md:6–49`; `prototypes/request-card-redesigns.html:2879–2887,2941–2979` | Actual reference HTML/CSS inspected | Concept 3 Action Sheet for ordinary confirmations; original Design 2 request cards. Historical prototype password placeholders are not current policy. No rejected V2/dashboard/committee-request prototype is regenerated. |
| `uim-selected-three-reworks.html:3–8`; `docs/selected-three-reworks-report.md:3–29,35–51` | Actual reference source inspected | Focused skin is **logout only**; keep Institutional login and simplified title/subtitle/help headers. Neutral charcoal backdrop supersedes green prototype backdrops. |
| `public/css/ui.css:73–95,131–164,270–305`; `public/css/selected-reworks.css`; `resources/views/layouts/base.blade.php:2610–2629` | Source/cascade ownership inspected | Existing tokens, Onest/system fonts, restrained icons, established modal sizing. Documents V2 remains isolated; do not apply portal geometry to files. |
| `artifacts/document-workflow/nested-confirm-1440.png` | Existing image opened and visually inspected | Historical nested-dialog image has a faint/transitional-looking overlay; it is not evidence of a current stacking defect or approved final styling. |
| `design-prototypes/screenshots/landing-inspired-01/adviser/requests-modal-req-adviser-1440.png` | Existing fictional-data prototype image opened and visually inspected | Useful historical hierarchy reference only; cream/tan surfaces and its old shell do not override later neutral/source contracts. |
| Vercel Web Interface Guidelines, `https://raw.githubusercontent.com/vercel-labs/web-interface-guidelines/main/command.md` | Retrieved during this audit | Supplemental semantic forms, focus, error, motion and interaction checklist. Project-specific SSR, font and authorization contracts prevail over generic framework/performance suggestions. |
| Previously supplied sign-out attachment, owner screenshots outside this checkout, historical `/tmp/opencode/...` captures cited by older reports | **NOT VERIFIED / unavailable to this review** | Do not claim attachment comparison, pixel parity, current device testing or historical-test reruns. Owner must supply the exact current reference if further matching is required. |

No new visual direction, animation system, sidebar, topbar or public landing redesign is proposed. Findings affecting existing public forms are bounded correctness/accessibility repairs, not permission to execute deferred public redesign.

### 3. Action matrix — interpretation and common acceptance rules

**Roles:** P = public visitor; S = signed-in user; M = member; PH = configured Project Head; FO = configured/assigned Facilitating Officer; SA = Adviser/Super Admin; ADM = sensitive administrator allowed by the actual policy (not every admin); EX = executive metadata-only where stated. `p` denotes the existing member/admin route prefix, **not** a new route.

**Risk / proposed confirmation:** N = no confirmation; I = inline pending change/Undo; C = consequence confirmation; H = high-friction irreversible/sensitive confirmation. Existing current-actor proof stays required wherever the server requires it, even for an otherwise reversible action. H does not automatically introduce typed-name challenges or new proof policies. `C→N` means remove only the redundant UI prompt after approval, never validation/authorization. Catalog references `MC-*` resolve exact copy below.

**Current loading/feedback codes:** G = `ui.js:231–245` native-form busy flag/disables descendant submit buttons; does not change action-specific label, announce form status, reliably cover external controls, or reset on BFCache. F = server redirect + flash, normally migrated into expiring toast. U = main document uploader XHR/progress (and unsafe replay fallback). A = abortable/sequence-guarded HTML GET fragment + busy region + generic error/Retry. V = immediate local visual state only. D = native download/GET; no measured download completion. Proposed **G+** = preserve submitter payload/initial disabled state, lock one operation, action-specific pending label, form `aria-busy`, live status and lifecycle reset; no automatic write replay. **F+** = authoritative success/committed-pending/known-failure/unknown-outcome distinction, persistent field errors/summary and correct dialog/tab/input restoration. **U+** = measured transfer progress, then indeterminate server-processing state, safe explicit recovery, never resend uncertain writes. **A+** = classify 401/403/404/409/413/419/422/429/5xx, bounded timeout, safe GET retry and stale-result protection. These are proposals, not implemented features.

**Accessibility applies to every row:** native labelled control; keyboard equivalent; visible focus; ≥44px target; no color-only information; clear error association; reduced motion. Modal rows additionally require accessible name/consequence, cancel-before-dispatch, trapped focus/return/inert/scroll cleanup, and pending rules in §5. `a:*` calls out a row-specific gap in addition to these defaults.

**Evidence abbreviations** (all paths relative to root; line numbers refer to inspected working source):

- `R` = `routes/web.php` (full 1–243 read); controller `Class::method` identifies the actual handler imported there. `API` = `routes/api.php:7–8` (machine integration only, not a user action).
- `L` = `resources/views/uim-alternative.blade.php`; `CF` = `public/js/uim-confirm.js`; `UI` = `public/js/ui.js`; `PN` = `public/js/portal-nav.js`.
- `DD` = `resources/views/documents/_detail-modal.blade.php`; `DC` = `resources/views/documents/_card.blade.php`; `DL` = `resources/views/documents/_list-row.blade.php`; `FB` = `resources/views/documents/_folder-browser.blade.php`; `FM` = `resources/views/documents/_folder-modals.blade.php`; `DF` = `public/js/pages/document-filter.js`; `UP` = `public/js/pages/upload.js`.
- `DR` = `resources/views/requests/_detail-modal.blade.php`; `CA` = `resources/views/committee-requests/_actions.blade.php`; `CD` = `resources/views/committee-requests/_details.blade.php`; `GD` = `resources/views/guest-requests/_details.blade.php`.
- `MM` = `resources/views/admin/member-modal.blade.php`; `PR` = `resources/views/member/profile.blade.php`; `IP` = `resources/views/components/image-picker.blade.php`; `IJ` = `public/js/pages/image-picker.js`; `ET` = `public/js/pages/editor-tabs.js`; `NJ` = `public/js/pages/notifications.js`.

Each row includes module/role/action, route/handler, current and recommended confirmation, current→proposed loading/feedback, accessibility/evidence and priority. Priorities are remediation priorities, not claims the existing action is insecure.

#### 3.1 Public pages and authentication (A001–A014)

| ID · page/role/action | Route / actual handler | Risk · current → recommended confirmation | Loading / feedback: current → proposed | Accessibility / evidence | Priority |
|---|---|---|---|---|---|
| A001 · Landing/P · section navigation/back to top | `home`; anchor/mobile-menu JS | N → N | Native/V → retain | L:1103–1137; preserve anchor/keyboard paths | P3 |
| A002 · Landing/P · mobile navigation open/close | L mobile-menu handlers | N → N | V → retain, coordinate overlays | L:1114–1137,1215; focus/lock composition | P2 |
| A003 · Landing/P · open/close council/person contact | `openContact` / `openOverlay` | N → N | V → retain entries and return focus | L:1140–1156,1206–1215; UXC-013 | P1 |
| A004 · Contact/P · send message | `contact.store`; `ContactController::store` | N → N | fetch disable/error/success → G+, queued acknowledgement not delivery claim | L:627–642,1216–1235; controller:20–33 | P1 |
| A005 · Landing/P · select committee request while signed out | Ordinary link to `member.committee-requests.create`; auth redirects to login | N → N; no extra login confirmation needed | Native GET → retain intended destination | L:735–742,845–846,990–1000; R:140–155 | P2 |
| A006 · Landing/P · directory and member disclosure | Directory toggle; `[data-directory-members]` handler | N → N | Local height transition/hidden state → retain, bounded transition completion | L:861–970; labelled expanded/controls state | P2 |
| A007 · Landing/S · open internal request form | `internalRequestTarget` → `member.committee-requests.create` | N → N; actual submit is A091 / MC-17 | Native GET → retain real server-rendered form | L:740–742,845–846,990–1000; no active overlay opener found | P2 |
| A008 · Dormant landing request handler · expired-session / unauthorized preset | `openRequest`/requestForm listener/CF preset; no authored `[data-open-request]` control found | Latent informational flow → truthful copy if retained; **do not expose it** | Latent “entries kept” promise → UXC-015; not a proven active workflow | CF:351–370; L:1168–1204,1255–1264 | P2 |
| A009 · Public/P · legacy `/request/{committee}` redirect | `guest-forms.redirect`; `GuestFormRedirectController::__invoke` | N → N | Redirect to protected internal create page → retain | R:58–59; controller:9–13; despite route name, this does **not** redirect externally to Google Forms | P2 |
| A010 · Login/P · password sign-in | `login.store`; `LoginController::store` | None → N | G + errors → “Signing in…”/G+, linked error focus | `auth/login.blade.php:19–56`; controller:34–52 | P1 |
| A011 · Login/P · show/hide password | Inline password-toggle handler | N → N | V → retain text/pressed/name | `auth/login.blade.php:96–106` | P3 |
| A012 · Login/P · Google sign-in/cancel/error | `google.redirect`, `google.callback`; `GoogleController` | None → N | Native redirect → indeterminate redirect hint, no fictitious progress | controller:24–115; no new account/role creation | P2 |
| A013 · Login/local-testing only · demo sign-in | `demo.login`; `DemoLoginController::store` | None → N | G → G+; preserve environment/flag gates | `auth/login.blade.php:68–94`; R:65–71 | P2 |
| A014 · Account/S · logout, topbar/sidebar/workspace | `member.logout` / `admin.logout`; `LoginController::destroy` | Focused C → retain MC-01; no password | G + timer close → G+, pending exit not fake success | `topbar.blade.php:107–115`; CF:291–297,408–429 | P1 |

#### 3.2 Shared navigation, filters, feedback and notifications (A015–A030)

| ID · page/role/action | Route / actual handler | Risk · current → recommended confirmation | Loading / feedback: current → proposed | Accessibility / evidence | Priority |
|---|---|---|---|---|---|
| A015 · Portal/S · sidebar collapse/drawer | `sidebar.js` open/close | N → N | V → coordinate with modal stack | `public/js/sidebar.js:65–105`; nested Escape/Tab test needed | P1 |
| A016 · Documents/S · UIM navigation drawer | `UIMModal` / `workspaceNavModal` | N → N | V → retain separate Locations drawer | `components/app-shell.blade.php:128–131`; CF:153–257 | P2 |
| A017 · Portal/S · same-shell navigation / Back/Forward | `portal-nav.js::swapContent` | None/dirty prompt → N unless losing edits (MC-02) | abortable GET/busy → A+, initialize every consumer | PN:128–251 | P1 |
| A018 · Portal/S · cross-shell navigation | PN shell check / full GET | N → N; dirty guard only | Full load → retain shell boundary | PN:179–184; no sidebar redesign | P2 |
| A019 · Lists/S · topbar search/filter/apply/reset/sort | Existing page GET forms; `header-search.js`, `filter-toggle.js` | N → N | GET/G or A → A+/G+ | `header-search.js:26–50`; `filter-toggle.js:104–119` | P2 |
| A020 · Lists/S · pagination | Existing collection GETs | N → N | Native/A → busy/count/focus after completion | `async-filter.js:106–163,187–205` | P2 |
| A021 · Lists/S · cards/table view | `list-view.js::apply` | N → N | V/localStorage → retain | `list-view.js:21–58`; ARIA pressed, one modal per record | P2 |
| A022 · Shared/S · contextual help/popovers | `info-popover.js`; shared component | N → N | V → retain Escape/focus, keyboard/touch | `docs/agents/frontend.md:134–160` and owning module | P3 |
| A023 · Shared/S · read-only details open/close/tab/disclosure | `UIMModal`; `editor-tabs.js` | N → N; dirty exit only if actual data loss | V → pending-safe close policy | CF:153–257; ET:46–85,155–179 | P1 |
| A024 · CMS/ADM · switch tabs with dirty inputs | ET `requestActivate` | C → N, inputs remain mounted | V → preserve edits without repeated warning | ET:113–139; MC-02 only for abandonment | P2 |
| A025 · Shared/P,S · dismiss flash/toast; toast action | `notify.*`, dismiss/update; x-toast | N → N | Expiring/removes source → F+, persistent errors/warnings | NJ:197–285,288–303; UXC-005 | P1 |
| A026 · Shared/P,S · offline/retry notification | UI `netToastShow` | N → N | Reload Retry → safe GET-only recovery; no POST replay | UI:247–278; a: toast excluded by modal inert exception only for notify-root | P1 |
| A027 · Dashboard/S · lazy section/retry/image fallback | UI `hydrate/fetchSection`; x-ui primitives | N → N | Skeleton/status/retry → bounded read timeout, one message | UI:68–100,280–335; preserve SSR | P2 |
| A028 · Bell/S · open menu/open destination | Existing `notifications.index` / allowlisted links | N → N | V/native → retain, not push/live promise | `topbar.blade.php:58–92`; `NotificationController:16–31` | P2 |
| A029 · Bell/history/S · mark one read | `notifications.read`; `NotificationController::read` | None → N | G/redirect/no flash → G+, update count/status once | R:85–89; controller:34–40; own rows only | P2 |
| A030 · Bell/history/S · mark all read/filter history | `notifications.read-all` / `.index` | None → N; history retained, not bulk deletion | G/GET → G+, polite read-count message | controller:43–54; `notifications/index.blade.php:7–28` | P2 |

#### 3.3 Documents, uploads, versions and sharing (A031–A056)

| ID · page/role/action | Route / actual handler | Risk · current → recommended confirmation | Loading / feedback: current → proposed | Accessibility / evidence | Priority |
|---|---|---|---|---|---|
| A031 · Documents/M,ADM · browse status/Shared/Queue | `p.documents`; corresponding index | N → N | GET/A → A+, distinguish denial from empty | R:103,183; DF:1205–1224 | P1 |
| A032 · Documents/M,ADM · open details via tile/row/menu/keyboard | `docModal-*`; DF/ET | N → N | V → retain menu/focus, clear stale errors | DC:54–71; DD:21–75; DF:441–507 | P2 |
| A033 · Documents/M,ADM · open upload / choose/drop/clear file | `uploadModal`; UP `describe` | N → N | Local filename/size/limit → retain native picker alternative | `_upload-modal.blade.php:57–77`; UP:35–67 | P2 |
| A034 · Documents/M,ADM · upload private draft | `p.documents.store`; DocumentController `store` | C → N when destination/title/visibility already explicit | U/F → U+/F+, never fallback resend | UP:69–132; `DocumentWorkflow.php:34–75` | P1 |
| A035 · Documents/M · new draft from rejected file | `copy_from` → `member.documents.store` | C → C MC-03 | U/F → U+/F+, prevalidate source before effects | DD:187–188; Member controller:349–359 | P1 |
| A036 · Documents/M,ADM · download current allowed version | `p.documents.download`; `download/streamVersion` | None → N | D → “Download requested”, no completion claim | DD:31; Member controller:421–431,494–512 | P2 |
| A037 · Documents/M,ADM · download historical version | `p.documents.versions.download`; `downloadVersion` | None → N | D → retain independently authorized version | DD:334–355; R:108,189 | P2 |
| A038 · Documents/owner,ADM · upload revision | `p.documents.revisions.store`; `revision` | C → C MC-04 | G/F, no upload percentage → U+/F+ | DD:365–382; Member controller:448–464 | P1 |
| A039 · Documents/owner,ADM · submit/resubmit review | `p.documents.transitions`, `pending_review` | C → C MC-05 | G/F → “Submitting…”/G+/F+ | DD:118–127; `DocumentWorkflow.php:164–216` | P1 |
| A040 · Documents/PH,ADM · forward for approval | same transition, `pending_approval` | C → C MC-06 | G/F → “Forwarding…”/G+/F+ | DD:130–150; DocumentPolicy:136–150 | P1 |
| A041 · Documents/PH,ADM · return for revision | same, `revision_required` | C → C MC-07 | G/F → preserve required feedback, G+/F+ | DD:141–150 | P1 |
| A042 · Documents/FO,ADM · approve | same, `approved` | C → C MC-08 | G/F → disclose linked request delivery possibility, G+/F+ | DD:153–162; workflow:209–212 | P1 |
| A043 · Documents/FO,ADM · return to PH | same, `pending_review` from approval | C → C MC-09 | G/F → preserve feedback, G+/F+ | DD:164–173 | P1 |
| A044 · Documents/FO,ADM · reject | same, `rejected` | C/danger → C/danger MC-10 | G/F → “Rejecting…”/G+/F+ | DD:175–184; no new password policy | P1 |
| A045 · Documents/SA · emergency override | same, `override=1` | Warning C → explicit target-state C MC-11; retain reason | G/F → G+/F+, never imply ordinary approval path | DD:191–207; DocumentPolicy:168–172 | P1 |
| A046 · Documents/owner,ADM · save title/description | `p.documents.update`; `update` | C → N for metadata-only edit | G/F → “Saving details…”/G+/F+ | DD:212–238; current values ignore old input | P1 |
| A047 · Documents/ADM · change restricted flag | `admin.documents.update` | Generic metadata C → explicit scope-change C MC-12 | G/F → G+/F+; no unapproved password extension | DD:230–235; Admin controller:246–258 | P1 |
| A048 · Documents/owner,ADM · archive from details | `p.documents.destroy`; protected archive | Warning C + proof → C + existing proof MC-13 | G/F → G+/F+, preserve bytes/history | DD:288–304; Member controller:477–490 | P1 |
| A049 · Documents/owner,ADM · “Delete” in tile/list menu | same archive route | Danger Delete C + proof → **Archive** C + proof MC-13 | G/F → same operation/copy as A048 | DC:66–70; DL:69; UXC-010 | P2 |
| A050 · Documents/ADM · restore archived document | `admin.documents.restore`; `restore` | C → C MC-14 | G/F → G+/F+, revoked access not recreated | DD:36–49; Admin controller:190–197 | P2 |
| A051 · Documents/M owner · offer approved file | `member.offers.store`; RequestController `storeOffer` | C → C MC-15 | G/F → “Sending offer…”/G+/F+ | DD:439–454; DocumentPolicy:110–116 | P1 |
| A052 · Documents/ADM · send to selected committees/executives | `admin.documents.shares.store`; `share` | C → recipient-count/name/expiry C MC-16 | G/F/skipped count → G+/F+, retain duplicate-grant skip | DD:463–500; Admin controller:345–416 | P1 |
| A053 · Documents/ADM · revoke committee share | `admin.documents.shares.destroy`; `revoke` | Danger C + proof → target-specific C + proof MC-20 | G/F → G+/F+, name recipient and retained file | DD:420–430; Admin controller:419–427 | P1 |
| A054 · Documents/ADM · revoke executive direct share | `admin.documents.shares.user.destroy`; `revokeUser` | Same C + proof → MC-20 with authorized user | G/F → G+/F+; no new direct-share creation policy | Admin controller:430–438; DD:421 | P1 |
| A055 · Documents/ADM · extend/remove share expiry (route-only) | `admin.documents.shares.extend`; `extend` | No rendered editor found → C + existing proof MC-21 **if separately exposed** | F/server → G+/F+ for any approved future consumer | R:198; Admin controller:441–456; no invented UI | P2 |
| A056 · Documents/ADM · scoped CSV export | `admin.documents.export`; `export` | None → N; explain current filters/5,000-row cap inline | D/audit → “Preparing CSV…” with bounded read state | FB:133–135; Admin controller:281–337 | P2 |

#### 3.4 Folder hierarchy and file-manager interactions (A057–A076)

| ID · page/role/action | Route / actual handler | Risk · current → recommended confirmation | Loading / feedback: current → proposed | Accessibility / evidence | Priority |
|---|---|---|---|---|---|
| A057 · Files/M,ADM · folder/root/breadcrumb navigation | `p.documents?folder=...`; DF | N → N | Full GET → retain stable IDs/scope | FB:87–111; DF:441–449 | P2 |
| A058 · Files/M,ADM · Home/Network/Trash shortcuts | Existing Documents destinations | N → N; no imaginary Recent/Starred routes | GET/unavailable → retain explicit unavailable labels | `docs/agents/frontend.md:97–104`; `_folder-nav.blade.php` | P2 |
| A059 · Files/M,ADM · Locations open/close/resize | DF `syncFolderLocations`; UIMModal | N → N | V → retain 899/900/901 boundary | DF:9–85; keyboard/focus/scroll runtime | P2 |
| A060 · Files/M,ADM · Grid/List/icon size | DF view/preferences | N → N | V/URL/localStorage/cookie → retain | DF:15–27,223–238; FB:143–164 | P2 |
| A061 · Files/M,ADM · search/filter/sort/reset/history/refresh | DF `requestResults` | N → N | A → A+, no 404-as-empty | DF:1072–1098,1174–1267 | P1 |
| A062 · Files/M,ADM · select/clear/properties/context menu | DF selection and key handlers | N → N | V/live count → retain; not a bulk mutation | FB:179–186; DF:388–507 | P2 |
| A063 · Folder/manager · create child folder | `p.folders.store`; FolderController `store` | C → N, name + destination in form sufficient | G/F → G+/F+, persistent duplicate-name error | FM:3–22; controller:102–108 | P2 |
| A064 · Folder/manager · rename folder | `p.folders.update`; `update` | C → N for personal; C MC-22 for shared workspace rename | G/F → G+/F+, retain updated_at conflict guard | FM:24–43; FolderService:115–146 | P1 |
| A065 · Folder/manager · move via dialog | `p.folders.move`; `move` | C → C MC-23 (source/destination) | G/F → G+/F+, preserve timestamps | FM:46–69; FolderService:149–202 | P1 |
| A066 · Folder/manager · drag folder to another parent | same via DF `postForm` | None → same C MC-23, or approved consistent reversible inline model | Bare submit/F → G+/F+, same scope/freshness checks | DF:538–553,618–623 | P1 |
| A067 · Document/owner · move via dialog | `p.documents.move`; `moveDocument` | C → C MC-24 | G/F → G+/F+, source/destination labels | DD:244–266; FolderService:311–377 | P1 |
| A068 · Document/owner · drag to folder | same via DF `postForm` | None → same MC-24 as dialog | Bare submit/F → G+/F+, no silent guard bypass | DF:604–615 | P1 |
| A069 · Personal folders/M · place visible document | `member.documents.placements.store`; `placeDocument` | None → N; organizational only | G/F → G+/F+, explain no grant/copy | DC:84–88; FolderController:208–224 | P2 |
| A070 · Personal folders/M · remove placement | `.placements.destroy`; `removePlacement` | None → N or authorized return action, not document deletion | G/F → G+/F+, no fictitious persisted Undo endpoint | DC:77–81; controller:244–257 | P2 |
| A071 · Personal folders/M · move placement (route-only) | `.placements.update`; `movePlacement` | No editor found → N/I if later exposed | F → G+/F+, retain ownership | R:115; controller:226–241 | P2 |
| A072 · Folder/M,ADM · pin/unpin incl. drag to Pins | `p.folders.pin/unpin`; `pin/unpin` | None → N; not Starred | G or bare submit/F → G+/F+, keyboard pin alternative required | DF:599–601; `_folder-nav.blade.php:70`; controller:70–99 | P2 |
| A073 · Folder/manager · archive | `p.folders.archive`; protected `archive` | Warning C + proof → MC-25; personal restore caveat | G/F → G+/F+ | FB:113–117; FolderAccess:113–118 | P1 |
| A074 · Folder/manager · restore archived child | `p.folders.restore`; `restore` | C → MC-26 only where policy permits; no personal restore promise | G/F → G+/F+; parent/sibling conflicts inline | FB:238–254; FolderService:228–269 | P1 |
| A075 · Folder/manager · delete via menu/location/info | `p.folders.destroy`; protected `destroy` | Danger C/proof, info lacks proof → H + existing proof MC-27 | G/F → G+/F+; distinguish personal placements | folder-menu:10–15; DF:349–358; FolderService:272–304 | P1 |
| A076 · Folder/M,ADM · information/copy link/download ZIP | `p.folders.info/download`; DF `openFolderInfo`, FolderController `download` | N → N for reads; deletion covered A075 | fetch/D → clear old record, busy/retry; ZIP caveats | DF:285–385; controller:34–67; see UXC-011/018 | P1 |

Council Shared grants are inventoried separately at A134–A136 because they change authorization rather than folder organization.

#### 3.5 Document requests and offers (A077–A089)

| ID · page/role/action | Route / actual handler | Risk · current → recommended confirmation | Loading / feedback: current → proposed | Accessibility / evidence | Priority |
|---|---|---|---|---|---|
| A077 · Requests/M,ADM · tabs/search/sort/date/filter/pages | `p.requests`; index + async-filter | N → N | A → A+, conflict vs network distinction | R:127,215; `async-filter.js:106–163` | P2 |
| A078 · Requests/M · send access/new-document request | `member.requests.store`; `store` | C → C MC-18 | G/F → G+/F+, avoid duplicate creation retries | `member/requests.blade.php:99–128`; Member RequestController:97–107 | P1 |
| A079 · Requests/M,ADM,EX · read details/history | `reqModal-*` | N → N | V → retain role-filtered workflow | DR:13–49,165–174; no binary permission inferred | P2 |
| A080 · Requests/receiving M · upload fulfillment draft | `member.documents.store`, fulfillment_request_id | Inline explicit form → N | G/F → U+/F+, existing one-preparation conflict | DR:73–85; DocumentWorkflow:51–55 | P1 |
| A081 · Requests/decider · approve selected documents | `p.requests.decide`; `decide` | C → C MC-19, count + destination | G/F → G+/F+, retain selection/error | DR:90–106; DocumentRequests:127–205 | P1 |
| A082 · Offers/recipient · accept | same, `decision=accept` | C → C MC-28 | G/F → G+/F+, already-active grant accurately skipped | DR:113–119; Member RequestController:146–153 | P1 |
| A083 · Requests/decider · decline request/offer | same, `decision=decline` | Danger C → C MC-29 | G/F → G+/F+, preserve required reason | DR:123–135 | P1 |
| A084 · Requests/creator,ADM · cancel pending request | `p.requests.cancel`; `cancel` | Danger C → C MC-30 | G/F → G+/F+; no success before response | DR:146–150; DocumentRequests:304–324 | P1 |
| A085 · Requests/receiving M · confirm receipt | `member.requests.acknowledge`; `acknowledge` | C → C MC-31 | G/F → G+/F+, separate receipt from download | DR:139–142; DocumentRequests:482–503 | P1 |
| A086 · Requests/owning M · extend request-sourced grant | `member.requests.grants`, `action=extend`; `manageGrant` | Generic C + proof → MC-21 + proof | G loses submitter action → G+/F+, preserve action | DR:57–61; ManageRequestGrant:25–28 | P1 |
| A087 · Requests/owning M · release grant | same, `action=revoke` | Same generic C + proof → danger MC-20 + proof | Same G payload risk → G+/F+ | DR:57–61; Member RequestController:185–192 | P1 |
| A088 · Requests/M · comment/clarification | `member.requests.comments`; `comment` | None → N, visible audience/history hint | G/F → G+/F+, keep body on failure | DR:154–157; controller:195–200 | P2 |
| A089 · Requests/ADM · recover stalled request | `admin.requests.recover`; `Admin\RequestController::recover` | C/reason → C MC-32, no new proof/recovery endpoint | G/F → G+/F+, re-read state | DR:159–161; DocumentRequests:560–571 | P1 |

#### 3.6 Committee requests, My Requests and attachment viewer (A090–A108)

| ID · page/role/action | Route / actual handler | Risk · current → recommended confirmation | Loading / feedback: current → proposed | Accessibility / evidence | Priority |
|---|---|---|---|---|---|
| A090 · Committee requests/M,admin · choose committee/create page | `member.committee-requests.create`; `create` | N → N; demo warning retained | GET → retain configured availability | Member CR controller:79–92; R:140–155 | P2 |
| A091 · Committee request form/S · submit funds/assistance/tracking | `member.committee-requests.store`; `store` | C → C MC-17 | G/F → G+/F+, file pending and same submission key | `committee-request-form.blade.php:13–51`; CommitteeRequests:46–110 | P1 |
| A092 · Committee queues/M,admin · search/filter/cards/table/pages | `p.committee-requests`; index | N → N | A/V → A+, preserve view and details availability | R:141,219; `_results.blade.php`; no dialog duplication | P2 |
| A093 · My Requests/M · owned-visible mixed index/tabs/search | `member.my-requests`; `MyRequestsController` | N → N | GET → retain ownership AND visibility | R:128; `member/my-requests.blade.php:13–30`; no guest-email matching | P2 |
| A094 · Dashboard/queues/M,admin · open dossier | `committee-request-{prefix}-{id}` | N → N | V → initialize viewer on every consumer | CD:26–36; `member/dashboard.blade.php:50–68` | P1 |
| A095 · Dossier/authorized viewer · attachment select/preview/retry | Existing attachment GET; committee-request-details JS | N → N | fetch/abort/blob/status → A+, timeout, no stale blob | `committee-request-details.js:35–105` | P2 |
| A096 · Dossier/authorized viewer · attachment open/download fallback | `p.committee-requests.attachment/attachments.show` | N → N | D/no-JS links → retain independent authorization and supported fallback | `_files.blade.php:12–20`; JS zoom/open/download hooks have no corresponding authored custom controls; do not invent zoom UI | P2 |
| A097 · Committee request/PH · claim/start review | `p.committee-requests.claim`; `claim` | C → C MC-33, assigns to actor | G/F → “Starting review…”/G+/F+ | CA:12–17; CommitteeRequests:178–210 | P1 |
| A098 · Committee request/assigned PH · complete review/handoff | `.review.complete`; `completeReview` | C → C MC-34, selected FO | G/F → G+/F+, preserve note/recommendation | CA:19–34; Member CR controller:141–159 | P1 |
| A099 · Committee request/assigned FO · approve | `.decide`, `status=approved`; `decide` | Generic C → explicit C MC-35 | G/F → G+/F+, approval ≠ fulfillment | CA:36–47; CommitteeRequests:267–303 | P1 |
| A100 · Committee request/assigned FO · decline | same, `status=declined` | Same generic green C → danger C MC-36 | G/F → G+/F+, selected decision/notes retained | CA:37–46 | P1 |
| A101 · Committee request/creator,SA · cancel (route-supported, no button found) | `.decide`, `status=cancelled` | No current visible affordance → C MC-37 **only if owner approves exposure** | Server F → future G+/F+ | R:146,222; policy:83–87; CommitteeRequests:396–419 | P2 |
| A102 · Committee request/SA · assign responsible officer | `.assignment.update`; `updateAssignment` | C → C MC-38, current/new officer | G/F → G+/F+ | CA:53–63; policy:89–93 vs controller manageWorkflow | P1 |
| A103 · Committee request/authorized workflow manager · change due date | `.deadline.update`; `updateDeadline` | C → N, explicit save/history feedback | G/F → G+/F+, labelled timezone + prior/new date | CA:64–68; Member CR controller:204–215 | P2 |
| A104 · Committee request/participant · post comment | `.comments.store`, kind=comment | C → N, history/audience hint | G/F → G+/F+, retain body | CA:71–76 | P2 |
| A105 · Committee request/authorized participant · request clarification | same, kind=clarification | C → N if history-only; retain C if owner confirms additional impact | G/F → G+/F+ | CA:79–84; policy:122–130 | P2 |
| A106 · Committee request/SA · reassign final approver | `admin...approval-assignee.update`; `reassignApproval` | C/reason → C MC-39 | G/F → G+/F+, eligible selected officer | CA:87–99; CommitteeRequests:306–351 | P1 |
| A107 · Committee request/authorized actor · complete / optional DR link | `.complete` / `member...fulfillment`; `complete/linkFulfillment` | Complete C → MC-40; link N → N | G/F → G+/F+, association never drives workflows | CA:101–107; CD:107–117 | P1 |
| A108 · Committee request/SA,secretariat · override / restricted remarks | `admin...override` / `p...remarks.update` | Override C + reason/checkbox → MC-41; remarks C→N | G/F → G+/F+, retain restrictions | CA:109–125; policy:95–109 | P1 |

#### 3.7 Legacy guest requests, tracking, delivery and receipt (A109–A124)

| ID · page/role/action | Route / actual handler | Risk · current → recommended confirmation | Loading / feedback: current → proposed | Accessibility / evidence | Priority |
|---|---|---|---|---|---|
| A109 · Legacy queue/M,ADM · search/filter/card/table/details | `guest-requests.index`; `GuestRequestController::index` | N → N | GET/V → A+/F+ if enhanced; retain PHT labels | controller:30–67; GD:29–54 | P2 |
| A110 · Legacy oversight/EX · metadata-only read | same, executive branch | N → N | GET → retain no private modals/actions | controller:33–35; GuestRequestPolicy:12–20 | P1 |
| A111 · Legacy request/PH · claim review | `.transition`, action=claim; `transition` | C with default irreversible body → MC-42 | G/F → G+/F+, state-specific success | GD:116–123 | P1 |
| A112 · Legacy request/PH · forward to FO | same, action=forward | Default-body C → MC-43, named selected FO | G/F → G+/F+ | GD:118–122; GuestRequestPolicy:37–41 | P1 |
| A113 · Legacy request/FO · approve | same, action=approve | Default-body C → MC-44 | G/F → G+/F+, **not delivered or fulfilled** | GD:118; policy:44–50 | P1 |
| A114 · Legacy request/reviewer,FO · corrections | same, action=corrections | Default-body warning C → MC-45 | G/F → G+/F+, preserve notes | GD:118–122; policy:58–60 | P1 |
| A115 · Legacy request/reviewer,FO · reject | same, action=reject | Default-body danger C → MC-46 | G/F → G+/F+, preserve reason | GD:118–122; policy:53–55 | P1 |
| A116 · CADS/secretariat · assign tracking number once | same, action=assign_tracking_number | C → C MC-47, exact number/reference | G/F → G+/F+, queue ≠ mail delivery | GD:126–133; policy:73–81 | P1 |
| A117 · Legacy/eligible officer · confirm requester email | `.confirm-email`; `confirmEmail` | Warning C/default body → MC-48 | G/F → G+/F+, verification evidence retained | GD:154–163; controller:126–133 | P1 |
| A118 · Legacy/authorized officer · private attachment download | `.attachment`; `attachment` | None → N | D → safe unavailable state; download audits write | GD:98–105; controller:115–123 | P2 |
| A119 · Non-CADS/authorized approver,ADM · queue delivery | `.deliver`; `deliver` | C → C MC-49, doc/recipient/expiry | G/F queued → G+/F+, retain eligibility | GD:171–198; GuestDeliveries:19–69 | P1 |
| A120 · Non-CADS/authorized officer · retry failed delivery | same, retry_attempt_id | Warning C/default body → MC-50 | G/F → G+/F+, only existing failed-attempt path | GD:199–203; GuestDeliveries:36–47 | P1 |
| A121 · Legacy/authorized officer · revoke delivery grant | `.revoke`; protected `revoke` | C + proof, missing danger variant → MC-51 + proof | G/F → G+/F+, parent/grant check retained | GD:223–230; controller:145–165 | P1 |
| A122 · CADS/authorized officer · receipt invitation | `.invite-receipt`; `inviteReceipt` | C → C MC-52 | G/F queued → G+/F+, never fulfilled yet | GD:234–237; GuestDeliveries:83–96 | P1 |
| A123 · Legacy/ADM · recover review stage | `.recover`; `recover` | C/reason → C MC-53; no new recovery/proof policy | G/F → G+/F+, selected stage/eligible actor | GD:239–244; controller:176–181 | P1 |
| A124 · Public capability holder · download / receipt GET+POST | `guest-delivery.download`, `guest-receipt.show/store` | Download N; explicit receipt page is C, no second modal → MC-54 | D/plain POST → accessible pending + truthful consumed-link recovery | `GuestDownloadController:16–43`; `GuestAcknowledgementController:12–26`; receipt:4–8 | P1 |

#### 3.8 Accounts, assignments, access grants and roster (A125–A138)

| ID · page/role/action | Route / actual handler | Risk · current → recommended confirmation | Loading / feedback: current → proposed | Accessibility / evidence | Priority |
|---|---|---|---|---|---|
| A125 · Members/ADM · search/filter/view/open editor | `admin.members/create/edit`; MemberAccountController | N → N | GET/modal → initialize editor after every navigation | MM:138–201; PN:191–223 | P1 |
| A126 · Members/ADM · create account | `admin.members.store`; `store` | C → C MC-55; A5 policy extension remains deferred | G/F → G+/F+, disclose committed partial-error risk | controller:92–128; MM:6–12 | P1 |
| A127 · Member editor/ADM · add/change assignment locally | MM inline editor / assignment row | N → N/I, persisted changes summarized at Save | V → announce pending changes, no “saved” claim | MM:143–180 | P1 |
| A128 · Member editor/ADM · remove persisted assignment/Undo | MM remove handler | I/Undo → retain I until Save | V → keep omitted fields/Undo + current-actor proof on persisted delta | MM:181–198; never invent server Undo | P1 |
| A129 · Member editor/ADM · save identity/access/password/photo changes | `admin.members.update`; MemberAccountChanges | Generic C + conditional proof → delta-summary C MC-56 + existing proof | G/F → G+/F+, distinguish cleanup-pending | MM:19–118; controller:139–148 | P1 |
| A130 · Member editor/ADM · permanently delete account | `admin.members.destroy`; ProtectedAdministration | Danger C + proof → H + proof MC-57 | G/F → G+/F+, session revocation + personal-tree impact | MM:121–134; ProtectedAdministration:20–61 | P1 |
| A131 · Administrator access/ADM · scope change/no-op save | `.administrators.scope.update`; `updateScope` | No UI C + conditional proof → H + existing proof on delta, MC-58 | G/F → G+/F+; even no-op currently revokes session | administrators view:29–43; ProtectedAdministration:92–107 | P1 |
| A132 · Workflow authorities/SA · change reviewer set | `.committee-workflow-authorities.update`; `update` | None + conditional proof → delta C MC-59 + existing proof | G/F → G+/F+, preserve selection and committee | authorities view:46–73; ProtectedAccessChanges:69–100 | P1 |
| A133 · Workflow authorities/SA · change approver set | same submitted form, independently summarized delta | Same → MC-59, one combined confirmation not two | G/F → G+/F+, independently eligible users | same evidence; no implicit pending reassignment | P1 |
| A134 · Council Shared/ADM · grant/change user access | `admin.folders.grants.store`; `grant` | C + optional field/server-required delta proof → MC-60 + proof | G/F → G+/F+, show view/manage + expiry | FB:324–337; ProtectedAccessChanges:44–65 | P1 |
| A135 · Council Shared/ADM · grant/change committee access | same, subject_type=committee | C + proof on delta → MC-60 + proof | G/F → G+/F+, all active committee members impact | FB:339–352 | P1 |
| A136 · Council Shared/ADM · revoke explicit grant | `.folders.grants.destroy`; protected `revokeGrant` | Danger C + proof → MC-61 + proof | G/F → G+/F+, document permissions unchanged | FB:307–317; FolderController:282–299 | P1 |
| A137 · Council roster/ADM · add/update/reactivate | `council-roster.store`; `store` | Generic C → explicit form N for ordinary upsert | G external footer/no normal opener → restore natural toolbar entry; G+/F+ | roster:93–150; controller:45–59 | P1 |
| A138 · Council roster/ADM · deactivate matching active entry | same, active=0 | Generic C + proof → MC-62 + existing proof | G/F → G+/F+, matching email+committee, no account deletion | roster:130–145; ProtectedAccessChanges:20–40 | P1 |

#### 3.9 Profile and CMS/publication (A139–A152)

| ID · page/role/action | Route / actual handler | Risk · current → recommended confirmation | Loading / feedback: current → proposed | Accessibility / evidence | Priority |
|---|---|---|---|---|---|
| A139 · Profile/M · save name/email | `member.profile.update`; `update` | C + conditional proof → N name-only, C MC-63 + proof on email delta | G/F → G+/F+, safe old values, no false revocation claim | PR:23–46; ProtectedProfileChanges:19–31 | P1 |
| A140 · Profile/M · photo choose/preview/clear/upload/remove | `member.profile.photo.update/destroy`; `photo` | Preview N; upload/removal C → MC-64/65 + proof when existing media requires | G/F → indeterminate upload/G+/F+, cleanup-pending persistent | PR:63–87; IP:164–201; profile controller:47–63 | P1 |
| A141 · Profile/M · password Show/Hide/change | `member.profile.password.update`; `password` | Visibility N; change C + current_password → MC-66 + existing proof | G/F → G+/F+, all secrets cleared on appropriate lifecycle | PR:93–133; ProtectedProfileChanges:34–52 | P1 |
| A142 · Profile/admin · read-only identity | `admin.profile`; `ProfileController::show` | N → N; no self-edit/recovery invented | GET → retain clear read-only notice | PR:145–153; R:161 | P2 |
| A143 · Site content/ADM · text Save draft | `admin.content.update`; `ContentController::update` | C → N for ordinary draft save | G/external controls/F → G+/F+, maintain dirty/version context | `admin/content.blade.php:27–39,71–78`; controller:41–80 | P1 |
| A144 · CMS/ADM · navigation add/remove/reorder/custom URL | `navigation-rows.js` + draft form | N → I for removal; retain keyboard reorder | V/toast → mark dirty on structural changes, restore focus | module:104–125,185–204 | P1 |
| A145 · CMS committees/ADM · save committee details/form URL | `admin.committees.update`; CommitteeController `update` | C → N ordinary draft; no remapping policy extension | G/F → G+/F+, preserve external associated controls | committee-edit:16–24,63–99,228–239 | P1 |
| A146 · CMS committees/ADM · add/remove/reorder public member | `committee-rows.js` + Save draft | Inline two-click → I/Undo where approved, no account-delete wording | V/toasts → dirty flag + pending language + focus recovery | module:117–155,202–221 | P1 |
| A147 · CMS/ADM · image/logo/portrait choose/preview/upload | `admin.images.store`; ImageController `store` | C → N initial upload; C MC-67 replacement (see UXC-022) | G/F/tile decoration → G+/F+, separate media and unsaved text | IP:97–118; IJ:158–161; controller:16–50 | P1 |
| A148 · CMS/ADM · remove draft image/logo/portrait | `admin.images.destroy`; `destroy` | Danger C → C MC-68 with live-asset caveat | G/F → G+/F+, do not promise draft isolation until proven | IP:120–132; ImageController:67–79 | P1 |
| A149 · CMS/ADM · Preview saved draft | `admin.preview`; PublishController `preview` | N → N; unsaved-change warning only on actual loss | GET → clearly saved-draft preview | `admin/content.blade.php:30–31`; controller:14–30 | P2 |
| A150 · CMS/ADM · publish all changed sections | `admin.publish`; `publish` | C with changed sections → C MC-69, distinguish unsaved text | G/F → G+/F+, recheck current draft; no unpublish invented | content:17–19,32–39; PublishController:33–42 | P1 |
| A151 · CMS/profile/ADM,M · discard/leave unsaved form | UI discard guard / PN / native beforeunload | C → MC-02 only if actually discarding | V → keep dirty until known success; no duplicate browser prompt | UI:154–205,231–244; PN:78–93 | P1 |
| A152 · CMS/ADM · switch editor panel without losing inputs | ET tabs | C when dirty → N (same as A024, CMS consumer) | V → retain data and error-tab routing | ET:113–139; content:61–78 | P2 |

#### 3.10 Reporting, action queues and error recovery (A153–A156)

| ID · page/role/action | Route / actual handler | Risk · current → recommended confirmation | Loading / feedback: current → proposed | Accessibility / evidence | Priority |
|---|---|---|---|---|---|
| A153 · Admin dashboard/allowed admin · workload date/filter/bars/table/show all | `admin.dashboard`; dashboard-workload.js | N → N | GET/V/localStorage → scoped initializer after partial navigation | dashboard:9–31,160–206,264; JS:84–145 | P1 |
| A154 · Analytics/allowed admin · filter/preset/chart data table/show all | `admin.analytics`; analytics-workload.js, metric-chart | N → N | GET/native disclosure/V → initialize after navigation, label period | analytics:90,203; metric-chart source; JS:4–23 | P2 |
| A155 · Dashboard/Tasks/Search/M · queue/detail/KPI/result links | `member.dashboard/tasks/search`; scoped controllers and destination policies | N → N | GET/lazy/V → retain correct links and active context | member/dashboard:45–100; tasks:28–58; search:10–55 | P2 |
| A156 · Error pages/P,S · sign in/reload/back/retry/countdown | exception renderer, `errors/*`, `csp-dom.js` | N → N for safe reads, **never automatic replay of writes** | Generic branded page → specific safe outcome/recovery copy | bootstrap/app.php:91–107,136–142,188–199; errors/layout:67–85 | P1 |

**Inventory exclusions / nonfeatures:** no real bulk document archive/delete UI or route found (selection supports properties/clear, not destructive bulk). Do not add it. No current unpublish, Recent/Starred listing, account-disable toggle, self-service session list/revoke-all, password recovery, or ledger reader/export UI was established. Account deletion/scope revocation are real; do not invent separate disable/security settings. Google Forms import (`API`) is machine-authenticated integration, not an interactive portal action. Route-supported CR cancellation, admin share extension and placement movement are identified as such rather than claimed rendered controls. A076/A107/A108/A124/A140/A141 include tightly related controls explicitly named in their rows; totals count these families, not subcontrols.

**Active-versus-dormant public boundary:** final entry-point reconciliation found actual public committee/request CTAs use ordinary links (`L:845–846,990–1000`) to the server-rendered internal create form. `openRequest`, generated overlay fields and session-expired overlay branches remain in source, but no authored `[data-open-request]` opener was found. Their latent defects are documented without claiming current user reachability or recommending revival. Contact overlay and its POST are active. Custom dossier zoom/open/download hooks likewise do not establish rendered controls; the inspected files partial supplies preview tabs and no-JS direct links, not a custom zoom toolbar.

### 4. Findings register

All entries below are **OPEN** unless marked **NOT VERIFIED**. Reproduction steps are **proposed** for a separately authorized synthetic environment, not actions performed here. Source evidence is CODE-REVIEWED; browser and persistence impact is NOT VERIFIED. Priorities distinguish launch-critical defects from improvements; no new server authorization/proof policy is approved by a recommendation.

#### UXC-001 — An uncertain upload is submitted again
- **Module / role / action:** main document uploader, M/ADM, `p.documents.store`.
- **Priority / severity / evidence:** **P1 / High / CODE-REVIEWED**. `public/js/pages/upload.js:72–79,99–132`; `app/Services/DocumentWorkflow.php:34–75`.
- **Current behavior:** non-422 failure, network error or timeout calls `fallbackSubmit()`, which calls `requestSubmit()` and re-enters the same XHR listener. It is not a reliable one-time native fallback. A server commit followed by a lost redirect/response may be repeated; ordinary uploads have no submission key in the reviewed path. Repeated non-422 failures can repeat the cycle and ask for confirmation again.
- **Risk / proposed reproduction:** delay/drop a response after storing a draft; inspect request count and resulting records. Also return 419/500 repeatedly. Never use real records for this probe.
- **Recommendation / exact copy:** no automatic write replay. “We couldn’t confirm the upload result. Check Documents before uploading again.” Primary **Check Documents**; retain input while staying on page; do not label an uncertain commit “failed.” Accessible U+ transfer/processing states and persistent recovery notice.
- **Tests / dependencies:** transport failure before send vs after commit; 413/419/422/429/503; one write per activation; server deduplication requires separately approved backend scope. Update `LoadingEffectsTest` expectations only alongside stronger regression coverage, never simply remove protections. **Status: OPEN.**

#### UXC-002 — Confirmation pending state is timer-driven and dismissible
- **Module / role / action:** all confirmation consumers; CF `runPending` and modal close handlers.
- **Priority / severity / evidence:** **P1 / High / CODE-REVIEWED**. `public/js/uim-confirm.js:408–429,463–475,560–567`.
- **Current behavior:** callback return/Promise is not awaited. The primary resets and dialog closes after 250ms (0ms reduced motion), regardless of HTTP completion. Cancel/X/backdrop/Escape remain available while work has been dispatched. Closing is not cancellation of the server operation.
- **Risk / proposed reproduction:** hold an upload or native POST response for several seconds; dismiss/reopen the dialog and attempt another action. No success-before-server assertion is made: the defect is loss of pending ownership, not a currently rendered “success” modal.
- **Recommendation / exact copy:** explicit confirmed→pending→known outcome state; “Archiving…” / operation-specific label and live status. Before dispatch, Cancel has zero effects. After dispatch, no button implies rollback/cancellation; preserve one-shot guard and provide non-replay recovery for unknown outcomes.
- **Tests / dependencies:** slow native POST, resolved/rejected async callback, requestSubmit blocked by browser validity, thrown callback, reduced motion, nested modal and double activation. Keep native CSRF submission. **Status: OPEN.**

#### UXC-003 — Loading guard can drop the chosen submit-button action
- **Module / role / action:** DR grant Extend/Release; `member.requests.grants`.
- **Priority / severity / evidence:** **P1 / High / CODE-REVIEWED**. `public/js/ui.js:231–245`; `resources/views/requests/_detail-modal.blade.php:57–61`; `app/Http/Requests/Request/ManageRequestGrant.php:25–28`; CF:443–448.
- **Current behavior:** capture-phase guard disables every descendant submit button before native form-data construction. Disabled submit controls are not successful controls; the only `action=extend|revoke` value is on those buttons. Passing the original submitter to requestSubmit does not by itself preserve a value disabled later in that submit event.
- **Risk / proposed reproduction:** activate each button via pointer and Enter, then inspect POST payload and required-action validation. Predicted result is missing action, not an unauthorized alternate action.
- **Recommendation / exact copy:** preserve exactly the chosen submitter name/value without duplicate hidden values or cross-action reuse. Separate “Extend access?” from “Revoke access?” and corresponding pending labels.
- **Tests / dependencies:** pointer/keyboard/requestSubmit/implicit submit; both actions; cancel/retry; initial disabled state retained; no fabricated action default on server. **Status: OPEN.**

#### UXC-004 — Busy UI misses external submit controls and lifecycle resets
- **Module / role / action:** roster footer, CMS toolbar, committee editor, image tiles, login and general forms.
- **Priority / severity / evidence:** **P2 / Medium / CODE-REVIEWED**. UI:239–244; `components/image-picker.blade.php:97–118`; `guest-requests/roster.blade.php:141–145`; `admin/committee-edit.blade.php:16–24,238`; `public/css/ui.css:51–52`; `auth/login.blade.php:50`.
- **Current behavior:** only descendants are disabled/styled, not controls associated through `form=...`. Institutional login's submit lacks `.btn`, so the shared spinner CSS does not match it. No common pageshow/BFCache busy reset or action-specific pending text exists. The form-level flag still blocks many repeated native writes; external buttons not visibly disabling is not proof the flag is absent.
- **Risk / proposed reproduction:** slow-save via external footer; navigate Back to an originally busy form; inspect restored controls and announced state.
- **Recommendation / exact copy:** operate on associated controls and preserve initial states; “Saving entry…”, “Saving draft…”, “Signing in…”, form busy/live region. Safely reset abandoned/read-only lifecycle state, not in-flight writes.
- **Tests / dependencies:** external/implicit submitters, blocked validation, BFCache and no-JS. **Status: OPEN.**

#### UXC-005 — Error lists disappear into truncated, timed toasts
- **Module / role / action:** global validation, member/profile/workflow/protected-action errors.
- **Priority / severity / evidence:** **P1 / High / CODE-REVIEWED**. `components/toast.blade.php:14–25`; NJ:288–303,16,197–223; CF:546–556; PR:32–42.
- **Current behavior:** all error text is flattened, truncated to 280 characters, rendered as an eight-second toast and the original summary removed; fallback x-toast also auto-dismisses. Many forms lack complete per-field errors, aria-invalid/error associations and first-error focus. Committed cleanup-pending messages use the success flash channel and receive the generic title “Saved.”
- **Risk / proposed reproduction:** submit several field errors or a cleanup-pending outcome, wait beyond toast duration, then find all actionable information using keyboard/screen reader.
- **Recommendation / exact copy:** persistent linked summary “Check the highlighted fields.” Preserve complete field errors and focus first invalid control. “Saved — cleanup needs attention. Do not repeat this change.” is a persistent warning, not another generic success toast. Avoid stacked copies.
- **Tests / dependencies:** long/multiple errors, timer pause, field focus/tab activation, warning persistence and no leakage of proof values. **Status: OPEN.**

#### UXC-006 — Most workflow errors do not restore the submitted dialog/tab/data
- **Module / role / action:** document/folder/committee/guest dialogs; mutations returning back with errors.
- **Priority / severity / evidence:** **P1 / High / CODE-REVIEWED**. DD:214–228,365–382; FM:15,37; CA:20–46,64–83; GD:118–131; CF:513–543. DR:10–18,95–104 is a useful partial precedent.
- **Current behavior:** original modal opening is client state, not necessarily present in the URL on POST/back. Many fields render persisted values or blank markup instead of scoped old input; workflow tab defaults to Overview. Shared auto-open handles explicit modal/query markers only. DR has targeted restore logic, not universal restoration.
- **Risk / proposed reproduction:** open a menu dialog, trigger stale-state/actor-password/field validation, then inspect whether the same form, record and tab reopen with safe input.
- **Recommendation / exact copy:** scoped error bag + validated return context for the existing record/form/tab; retain nonsecret inputs and selections only. “Your changes weren’t saved. Review the errors below.” only for a known noncommit. Files require explicit reselection; never restore passwords.
- **Tests / dependencies:** every mutating dialog; cross-record old-input isolation; wrong-password and 429; modal reload semantics retained. **Status: OPEN.**

#### UXC-007 — Partial navigation does not initialize all interactive consumers
- **Module / role / action:** member assignment editor, dashboard/analytics workload, dossier viewer.
- **Priority / severity / evidence:** **P1 / High / CODE-REVIEWED**. PN:171–192,221–223; UI:387–403,493–510; MM:138–201; `admin/dashboard.blade.php:264`; `admin/analytics.blade.php:203`; `member/dashboard.blade.php:59–68`.
- **Current behavior:** DOMParser/replaceWith does not execute inserted inline/external script elements. The scoped-module registry lacks member editor and workload modules; dossier module is loaded initially only behind `[data-committee-request-results]`, not the dashboard's dossier markup or a general scoped entry. Existing already-loaded delegated handlers can work, but fresh visits/return visits differ.
- **Risk / proposed reproduction:** start elsewhere, navigate via sidebar to Members/edit or dashboard, then Add/Remove/Undo, workload toggles or attachment tab; compare hard reload. Also navigate away/back to newly created DOM.
- **Recommendation / exact copy:** existing page-module `init(scope)` convention, ready flags and teardown for detached consumers; no eval or arbitrary script execution. Keep labels/actions, not a new framework.
- **Tests / dependencies:** fresh-entry and repeated partial-navigation matrix, dashboard embedded dossier, listener-count/focus/blob cleanup. **Status: OPEN.**

#### UXC-008 — Sensitive administration lacks consequence review; no-op scope save still revokes
- **Module / role / action:** administrator scope and workflow authority forms, ADM/SA.
- **Priority / severity / evidence:** **P1 / High / CODE-REVIEWED**. `admin/administrators.blade.php:29–43`; `admin/committee-workflow-authorities.blade.php:46–73`; `ProtectedAdministration.php:92–107`; `ProtectedAccessChanges.php:69–100`.
- **Current behavior:** no data-confirm on these forms; proof inputs alone do not summarize role/authority changes. Even unchanged scope runs `markRevoked`/session cleanup; its proof requirement depends on a real delta. This no-op behavior is explicit source intent, not presumed accidental security logic.
- **Risk / proposed reproduction:** save same scope or promote/demote while another session is active; compare requested vs persisted differences and sign-out consequence.
- **Recommendation / exact copy:** MC-58/59, named target, prior/new scope or authority sets, pending once. Explicitly warn about no-op revocation under current behavior; changing that behavior requires owner/security review.
- **Tests / dependencies:** no-op, last-Adviser, occupied executive slot, removed authority, stale actor/session, failed proof; retain all locked server checks. **Status: OPEN.**

#### UXC-009 — Generic confirmation does not disclose the actual choice/target
- **Module / role / action:** guest decisions, DR grant action, CR final decision/override, multi-recipient sharing.
- **Priority / severity / evidence:** **P1 / High / CODE-REVIEWED**. CF:274–288; GD:118,158,200; CA:37–46,110–116; DR:57–61; DD:464–499.
- **Current behavior:** missing `data-confirm-message` falls back to “This action cannot be undone.” Some prompts show neither record nor selected approve/decline/extend/revoke choice; green generic final-decision button also covers decline. Share confirmation lacks selected names/count/expiry. Dynamic fields are not incorporated by textsFrom.
- **Risk / proposed reproduction:** choose opposite outcomes in the same form; change recipients before confirming; compare the modal to the real payload.
- **Recommendation / exact copy:** operation-specific MC entries and escaped authorized target/count, current selections snapshot at confirmation, no invented success. Reconfirm if relevant submitted selections change.
- **Tests / dependencies:** every decision branch, empty selection, long/untrusted names, no private names before authorization. **Status: OPEN.**

#### UXC-010 — The same document archive is called Delete in menus
- **Module / role / action:** document card/list menus versus details archive.
- **Priority / severity / evidence:** **P2 / Medium / CODE-REVIEWED**. DC:66–70; DL:69; DD:288–303; Member DocumentController:477–490.
- **Current behavior:** “Delete document?”/trash/danger routes to the same soft archive retaining bytes/history; details correctly says Archive. Existing proof must stay.
- **Risk / proposed reproduction:** compare both entry points for one synthetic document; inconsistent consequences erode trust.
- **Recommendation / exact copy:** **Archive document?** / **Archive document**, MC-13; use archive icon consistently. Distinguish true empty-folder/account deletion and placement removal.
- **Tests / dependencies:** card/list/details parity, restore/no-regrant tests, no server behavior change. **Status: OPEN.**

#### UXC-011 — Folder information retains stale target/actions and builds an unusable delete form
- **Module / role / action:** folder info/read/copy/delete, M/ADM.
- **Priority / severity / evidence:** **P1 / High / CODE-REVIEWED**. DF:285–385; `FolderController.php:160–169`; `ProtectedAction.php:47–58`; `components/documents/folder-menu.blade.php:10–15`; `FolderPolicy.php:15–33`.
- **Current behavior:** opening a new folder clears activity only; prior name/details/actions remain until success and remain after failure. Dynamically built delete form has CSRF/method but no current-actor proof input. There is no request-sequence check beyond abort, close does not cancel the fetch, and Copy link has no rejection/unavailable handler. Folder menu checks `delete`, but FolderPolicy exposes `manage`, not a `delete` method; menu/controller gates diverge.
- **Risk / proposed reproduction:** view folder A, open B with failed info response; inspect target of remaining Delete/Open/Copy. Try info-delete; server should fail closed, not bypass proof.
- **Recommendation / exact copy:** clear all old data/actions before request, busy named loading shell, bind target and sequence, cancel/ignore detached requests, render approved proof UI or route to the existing protected editor. “Folder information couldn’t be loaded. Retry.” Align affordance to actual policy without broadening it.
- **Tests / dependencies:** A→B failure, close/reopen, competing GETs, permission revocation, unavailable clipboard, delete-with-proof. **Status: OPEN.**

#### UXC-012 — Personal-folder consequences differ from the generic empty/restore promise
- **Module / role / action:** personal folder archive/delete/restore.
- **Priority / severity / evidence:** **P1 / High / CODE-REVIEWED**. `FolderAccess.php:83–88,113–118`; `FolderService.php:272–303`; FB:113–123; folder-menu:11; `AGENTS.md` personal-restore decision.
- **Current behavior:** archived personal folders fail canManage, including the restore handler. Yet archive copy says hidden “until restored.” Personal delete counts documents as zero and removes personal placements; a placement-containing folder can be deleted if it has no child folders, contrary to generic “empty folder” text. Document bytes/ownership are not deleted by that placement cleanup.
- **Risk / proposed reproduction:** archive personal child then attempt policy-authorized recovery; delete a child containing only placements. These are source-known policy/product mismatches, not permission to change policy.
- **Recommendation / exact copy:** MC-25/27 personal variants; explain organization loss and no current personal restore. Owner must decide restoration behavior before selling it as reversible. Do not add misleading Undo.
- **Tests / dependencies:** personal root/child/placements/archived parent, no cross-owner data loss; owner policy signoff. **Status: OPEN.**

#### UXC-013 — Public contact/request overlays bypass the shared accessible modal owner
- **Module / role / action:** landing contact and signed-in request dialogs.
- **Priority / severity / evidence:** **P1 / High / CODE-REVIEWED**. L:620–663,1140–1148,1158–1163,1204–1215; CF:78–104,153–257.
- **Current behavior:** active contact `.overlay` open/close changes class/aria/overflow and focuses an input but has no corresponding overlay Tab trap, background inertness or opener return. Mobile menu has a separate trap. Dormant generated request field labels lack for/id or wrapping association; do not revive that alternate entry point. A shared confirmation over a legacy overlay would have two independent scroll/focus owners. Contact's dialog title within the hidden form wrapper also needs a stable accessible name in success state.
- **Risk / proposed reproduction:** Tab past last control, Shift+Tab, Escape nested preset, close with virtual keyboard, switch focus to background.
- **Recommendation / exact copy:** adapt existing overlays to shared owner or bounded compatible ownership, not landing redesign; associate generated labels; stable heading in success/error state; focus return to actual contact/request opener.
- **Tests / dependencies:** 320px, zoom, keyboard-only, screen reader, nested login preset, repeated open/close. **Status: OPEN.**

#### UXC-014 — Public async forms conflict with global form-busy ownership
- **Module / role / action:** active landing contact POST; same pattern also exists in dormant internal-request overlay code.
- **Priority / severity / evidence:** **P1 / High / CODE-REVIEWED**. UI:231–245; L:1216–1280; `ContactController.php:20–33`.
- **Current behavior:** global capture marks uiBusy/is-loading/aria-busy; local async finally only re-enables the button, leaving the other markers. Local listeners do not check an already-prevented submit or maintain their own active-request token. A later global preventDefault does not stop those listeners from issuing fetch. Busy feedback and reentrancy ownership therefore disagree. Contact response says sent though only queued; contact has no deduplication key in inspected handler.
- **Risk / proposed reproduction:** recoverable error then second submit, Enter/programmatic activation while pending, hide/reopen overlay. Verify one request and clean pending state.
- **Recommendation / exact copy:** one async lifecycle owner using G+, guarded handler, clear known-failure state only; contact success **Message queued** / “Your message is queued for delivery to the council.” Do not claim delivery or fabricate a percentage.
- **Tests / dependencies:** double Enter, offline/reconnect, 422/419/provider failure and preserved nonsecret data. **Status: OPEN.**

#### UXC-015 — Expired-session modal promises draft retention that login navigation does not provide
- **Module / role / action:** landing internal request session-expired preset.
- **Priority / severity / evidence:** **P2 / Medium / CODE-REVIEWED; current user reachability NOT VERIFIED**. CF:351–360; L:1255–1259; Member CR controller:79–92; `committee-request-form.blade.php:25–48`. Actual public CTAs now navigate to the server-rendered create page; no authored opener for this overlay branch was found.
- **Current behavior:** preset says “Your entries are kept,” but navigation targets a new create GET; current overlay values/selected file are not transferred by that flow. The create GET supplies a new key unless old server input exists; a 419 JSON response does not establish such transfer.
- **Risk / proposed reproduction:** fill overlay and select attachment, expire synthetic session, submit and sign in again. Compare entries/key/file selection without storing secrets in browser storage.
- **Recommendation / exact copy:** “Sign in again before submitting. Entries in this window may be lost when you leave; selected files must be chosen again.” No silent persistent drafts or credential storage without separate privacy approval.
- **Tests / dependencies:** 401/419/login redirect, same-origin redirect, no accidental duplicate request after recovery. **Status: OPEN.**

#### UXC-016 — Structural CMS edits are not tracked as dirty; success wording precedes persistence
- **Module / role / action:** navigation rows and public committee-member add/remove/reorder.
- **Priority / severity / evidence:** **P1 / High / CODE-REVIEWED**. UI:154–180,231–244; `navigation-rows.js:104–125,185–204`; `committee-rows.js:117–155,202–221`.
- **Current behavior:** dirty tracking listens to input/change. DOM add/remove/reorder handlers do not dispatch those events or mark the owning form. Toasts call local addition “Member added”/“Link added” before Save draft, although message notes saving is needed. Submit clears dirty before response. Losing a failed navigation/save may lose unsaved work.
- **Risk / proposed reproduction:** reorder/delete only, without typing; navigate away; compare unsaved indicator/guard and persisted draft.
- **Recommendation / exact copy:** signal structural dirty state on the owning form; “Member added to unsaved draft” / “Link removal pending — save draft to apply.” Keep focus on a surviving control; use inline Undo where no persistence has occurred. Clear dirty only at a trustworthy completion boundary.
- **Tests / dependencies:** reorder-only/add-only/remove-only, local Undo, failed save and Back. Public CMS identity remapping remains deferred. **Status: OPEN.**

#### UXC-017 — Conflict, oversized upload and ambiguous protected failure are misclassified
- **Module / role / action:** error handler, Documents fragments and protected commands.
- **Priority / severity / evidence:** **P1 / High / CODE-REVIEWED**. `bootstrap/app.php:91–107,136–142,188–199`; DF:1205–1224; `ProtectedCommand.php:50–71`; `FolderService.php:320–321`.
- **Current behavior:** 409/413 borrow 404 text; 503 always claims maintenance and “Nothing is lost,” overwriting safe exception-specific outcome distinctions. Documents fetch converts 404 (and missing parsed results) into a valid-looking empty folder. Permissions/session/file/resource conflicts can become misleading retry/empty advice. Support refs exist, which should be retained.
- **Risk / proposed reproduction:** stale folder move, proxy upload 413, audit unavailable, ambiguous commit and lost folder access. Inspect status, safe message and next action, not just page branding.
- **Recommendation / exact copy:** 409 “This item changed. Reload it before trying again.” 413 “The file exceeds this server’s upload limit. Choose a smaller file.” Unknown result “We couldn’t confirm whether the change completed. Reload and check before trying again.” Use allowlisted safe outcome codes, never raw exception text/private paths.
- **Tests / dependencies:** true status preserved; sanitized JSON/HTML parity; rollback vs commit-pending; 404 remains unavailable, not confirmed empty; no POST replay. **Status: OPEN.**

#### UXC-018 — Folder ZIP can silently omit files or collide on filenames
- **Module / role / action:** authorized folder download.
- **Priority / severity / evidence:** **P2 / Medium / CODE-REVIEWED**. `FolderController.php:39–67`; FB/folder-menu download links.
- **Current behavior:** collects descendant permitted current-version files, skips missing binaries and adds each using original filename without tree-relative path or deduplication. No UI explains omitted inaccessible/missing files, empty archives or filename collisions. Actual ZIP library collision behavior and large-folder limits were not executed.
- **Risk / proposed reproduction:** nested folders with equal filenames and a missing binary; compare authorized expected file set/archive. Do not reveal unauthorized file counts or names.
- **Recommendation / exact copy:** “Download includes only files you can currently download.” Later approved archive handling should preserve authorized paths/unique names and report safe omissions/limits; no “all files downloaded” toast.
- **Tests / dependencies:** duplicate/sanitized filenames, missing/revoked file, empty/large tree, memory/time/temp cleanup, privacy of omission counts. **Status: OPEN.**

#### UXC-019 — Several loading indicators have no request deadline or server-processing phase
- **Module / role / action:** XHR upload, info/preview/lazy/filter/partial-navigation GETs.
- **Priority / severity / evidence:** **P2 / Medium / CODE-REVIEWED**. UP:103–132 (no xhr.timeout); UI:280–307; DF:363–385,1200–1267; `committee-request-details.js:70–105`; `async-filter.js:119–163`; PN:144–152.
- **Current behavior:** cancellation on a newer read exists in several modules, but no bounded deadline for a hung request. Global decorative progress hides after 10s, independently of real state. Upload can show 100% bytes transferred while server processing continues; timeout listener exists without configured timeout.
- **Risk / proposed reproduction:** never-resolving read/write transport and long server validation after upload transfer.
- **Recommendation / exact copy:** “Upload received. Processing…” at transfer completion; safe timeout notice. Abort/retry GETs only; interrupted/unknown writes use UXC-001 recovery. Keep accessible status when reduced motion disables animation.
- **Tests / dependencies:** hung read, abort race, write timeout, late response, 100%-transfer phase. Owner to approve bounded timeout values based on real limits. **Status: OPEN.**

#### UXC-020 — Modal visual/tab order and independent drawer traps need reconciliation
- **Module / role / action:** shared confirmations nested over mobile sidebar/menu/detail dialogs.
- **Priority / severity / evidence:** **P1 / Medium / CODE-REVIEWED; interaction NOT VERIFIED**. CF:291–297,400–403,560–584; `public/css/ui.css:292–295`; `public/js/sidebar.js:65–105`.
- **Current behavior:** ordinary confirmation DOM orders Cancel then primary while column-reverse displays primary first; logout explicitly repairs its DOM order. All custom confirmations initially focus primary. Sidebar has independent document-level Escape/Tab trap, unlike UIMModal's stack. Both can respond when logout opens over an active drawer. Source establishes competing ownership, not a freshly reproduced keyboard escape.
- **Risk / proposed reproduction:** small-screen sidebar→logout, cycle Tab/Shift+Tab and Escape; nested detail→danger confirmation; open when a prior toast has focus.
- **Recommendation / exact copy:** keep approved stacked visual design, align DOM reading order, define least-destructive initial focus for H actions, and suspend/background drawer trap while top modal owns input. Do not remove Escape globally or change logout skin.
- **Tests / dependencies:** keyboard focus containment/return, one Escape closes only top layer, zero POST on all predispatch dismissals, scroll/inert cleanup through resize. **Status: OPEN.**

#### UXC-021 — Proof-entry usability and secret-clearing scope are inconsistent
- **Module / role / action:** all protected forms, Google-only users, profile passwords.
- **Priority / severity / evidence:** **P2 / Medium / CODE-REVIEWED**. `components/actor-password.blade.php:3–19`; `ActorVerificationException.php:11–15`; PR:93–126; `ActorStepUp.php:29–88`.
- **Current behavior:** all `[data-actor-password]` inputs anywhere are cleared on any modal close, including closing an unrelated confirmation. New/confirmation password fields are not covered by that selector. Optional UI fields can still be required by persisted server deltas. Generic failure text combines missing/wrong/unusable proof. Google-only accounts correctly fail closed, but help lacks a concrete approved support channel. In-document navigations with inert inserted scripts compound clearing uncertainty (UXC-007).
- **Risk / proposed reproduction:** cancel confirmation then retry, switch unrelated dialog while profile proof is filled, pageshow after password form, no-local-password actor on protected operation.
- **Recommendation / exact copy:** “Enter your current UIM password to apply this protected change.” For no usable local proof: “This action is unavailable for this account. Contact the UIM Super Admin; if unresolved, contact the college’s authorized IT administrator.” Scope clearing to the right operation/lifecycle while retaining no-flash/no-trim/per-submission proof. Never add localStorage proof, reusable tokens or recovery bypass.
- **Tests / dependencies:** wrong/target/new password rejected, no-local proof, shared 429 limits, all secret fields on discard/BFCache, canceled proof must be re-entered. Support contact channel needs owner signoff. **Status: OPEN.**

#### UXC-022 — “Draft only” CMS image feedback can conflict with live asset lifetime
- **Module / role / action:** CMS logo/portrait/image replace/remove.
- **Priority / severity / evidence:** **P1 / High / CODE-REVIEWED**. `ImageController.php:37–50,75–79`; `UimContent.php:452–497,500–516`; IP:36–41.
- **Current behavior:** controller writes the draft then immediately calls deleteStoredFile(old); helper checks upload path prefix/existence, not references from published content. A draft and its published version can still reference the same prior upload path. In that case replacing/removing draft media may break a live image before Publish. No runtime file deletion or published-byte comparison was performed.
- **Risk / proposed reproduction:** on synthetic public media only, publish one upload, replace/remove it in draft, then inspect old published URL before publishing again.
- **Recommendation / exact copy:** keep existing draft/publication contract; preserve bytes still referenced by published/saved content and handle postcommit cleanup honestly. Until resolved, do not promise “live site unchanged” for image removal. This is an audit finding, **not authorization for deferred CMS backend enforcement/storage redesign**.
- **Tests / dependencies:** published+draft shared path, rollback/storage failure, replacement before publish, orphan reconciliation. Separate approved CMS service/storage scope required. **Status: OPEN.**

#### UXC-023 — Do not generalize idempotency or transaction guarantees to every create
- **Module / role / action:** account creation, DR/offer/comment creation, contact send, ordinary draft upload.
- **Priority / severity / evidence:** **P1 / High / CODE-REVIEWED**. `MemberAccountController.php:111–128`; `DocumentRequests.php:33–71`; `ContactController.php:25–33`; `DocumentWorkflow.php:34–75`. Positive contrast: `CommitteeRequests.php:57–110` submission-key handling.
- **Current behavior:** multiple create paths have no operation-key replay contract. Account provisioning writes user, assignments and optional public photo in separate steps with no owning transaction visible in store; a late failure can leave an account already created despite an error. Existing grant deduplication/transition locks are valuable but do not cover arbitrary creates.
- **Risk / proposed reproduction:** response loss after success; double create; inject assignment/photo failure after account insert; inspect safe reconciliation outcome.
- **Recommendation / exact copy:** disable duplicate UI dispatch and explicitly reconcile before retry. “The account may already exist. Refresh Members before trying again.” Backend idempotency/atomic provisioning needs separately approved scope; A5/new direct-admin share policies remain unresolved, not silently adopted here.
- **Tests / dependencies:** same-operation retry vs intentional second creation, rollback/effect faults, one notification/audit per real effect. Preserve unique validation; no blanket hash-of-body deduplication. **Status: OPEN.**

#### UXC-024 — No-JS and enhancement-failure access is incomplete for modal-only forms
- **Module / role / action:** portal modal editors/upload/details and public contact/request overlays.
- **Priority / severity / evidence:** **P2 / Medium / CODE-REVIEWED**. `components/modal.blade.php:19`; CF:455–461,513–543; `layouts/base.blade.php:2618`; L:627,654,1206–1213.
- **Current behavior:** modal shells remain hidden until JS; noscript panel rules do not unhide modal roots. Public contact has no native POST method/action/hidden CSRF fallback (fetch uses a header instead). Request form is generated only in JS. SSR panels/native controls are useful partial fallbacks, not complete no-JS workflows.
- **Risk / proposed reproduction:** disable scripts or block one page module; try submitting/contacting/opening authorized details without exposing private data.
- **Recommendation / exact copy:** agree supported degradation level; retain server forms and provide authorized full-page/inline alternatives only through approved existing-route design. “This interaction requires JavaScript. Use [approved alternative].” must not name an unavailable alternative.
- **Tests / dependencies:** JS disabled and module-load failure; do not add routes or change public landing architecture implicitly. **Status: OPEN.**

#### UXC-025 — Existing tests do not establish current rendered/action acceptance
- **Module / role / action:** shared loading/modal/workflow regressions and protected Batch D.
- **Priority / severity / evidence:** **P1 / High / CODE-REVIEWED; runtime NOT VERIFIED**. `tests/Feature/LoadingEffectsTest.php:25–58`; `tests/browser/selected-reworks-source.test.mjs:60–67`; `tests/browser/protected-actions-ui.mjs:1–48`; `tests/Feature/BatchDProtectedActionsTest.php:35–56`.
- **Current behavior:** loading tests largely assert strings, including the unsafe fallback's presence. Synthetic actor-proof UI check excludes the real global guard/modal/navigation integration. Selected-reference source guards do not prove native submit payload. Batch D intentionally refuses before app boot; historical passes do not arm it.
- **Risk / proposed reproduction:** use separately approved zero-network interaction fixtures first, then gated exact HTTP/DB selections. No test was run during this audit.
- **Recommendation / exact copy:** report evidence by layer, never “verified” from build/source strings alone. Add regression cases for UXC-001–024/026–028 without weakening current security guards.
- **Tests / dependencies:** §8–9 acceptance gates; current isolated-QA approvals mandatory. **Status: NOT VERIFIED.**

#### UXC-026 — Roster editor's normal opener disappeared with Quick Actions
- **Module / role / action:** Council roster ADM add/update/deactivate.
- **Priority / severity / evidence:** **P1 / High / CODE-REVIEWED**. `guest-requests/roster.blade.php:13–54,93–103,148–153`; `components/app-shell.blade.php:29–57`; `docs/agents/frontend.md:129–133`.
- **Current behavior:** only Add roster entry opener found in that view is pushed into the unmounted quick-actions stack; main header/table has no natural add/edit control. Empty state still directs users to Quick actions. Existing `?modal=councilRosterModal` deep link remains possible, not a discoverable ordinary workflow.
- **Risk / proposed reproduction:** open populated/empty roster from navigation and attempt to add or deactivate without manually editing URL.
- **Recommendation / exact copy:** existing page toolbar **Add or update roster entry** and empty state pointing to it; keep current upsert-by-email+committee behavior and private policy. Do not restore the rejected FAB.
- **Tests / dependencies:** empty/populated/card/table/mobile, keyboard opener and zero-write Cancel; no remapping extension. **Status: OPEN.**

#### UXC-027 — Routine confirmations create avoidable friction and inconsistent policy
- **Module / role / action:** folder creation/personal rename, CMS draft save, metadata-only edits, comments, due dates, same-DOM tab switches.
- **Priority / severity / evidence:** **P2 / Medium / CODE-REVIEWED**. FM:4–9,25–30; CA:64–84,121–125; DD:214–219; ET:113–139; `admin/content.blade.php:71–76`. CF:35–39 currently encourages confirmation on every state change.
- **Current behavior:** many harmless/reversible saves get the same modal interruption as access loss; tab prompt explicitly admits nothing is lost. DR comment has no prompt while CR comment does. Frequent generic prompts can train automatic confirmation.
- **Risk / proposed reproduction:** edit several CMS fields across tabs, post routine comments and create a folder; count interruptions before any impactful action.
- **Recommendation / exact copy:** N/I for reversible actions with clear Save/pending status; retain C/H for access loss, irreversible deletion, publication and workflow decisions. Revise guidance only after owner approves this risk policy. Password proof remains independent.
- **Tests / dependencies:** negative tests assert zero modal for N actions; positive tests keep protected/UI confirmations and server controls. **Status: OPEN.**

#### UXC-028 — New-draft-from-rejected validates source authorization after creating the upload
- **Module / role / action:** member document `copy_from` upload.
- **Priority / severity / evidence:** **P1 / High / CODE-REVIEWED**. `Member/DocumentController.php:342–364`; `StoreDocumentRequest.php:24–35`; `DocumentWorkflow.php:34–75`.
- **Current behavior:** uploadDraft returns after its transaction before scoped source lookup, copyFromRejected authorization and same-committee checks. Form Request checks only integer/existence for copy_from. A stale/no-longer-eligible source can therefore produce an error after the new draft already exists; link/history writes are also separate from upload transaction. No unauthorized source content exposure is established here.
- **Risk / proposed reproduction:** valid own upload with stale/approved/wrong-scope copy source; inspect whether a draft remains after denial and whether a retry duplicates it.
- **Recommendation / exact copy:** source eligibility/scope must be validated before upload effects and reconciled within an approved owning operation. Error: “The source document is no longer eligible. Check Documents before uploading again.” Never promise no draft exists without proof.
- **Tests / dependencies:** valid rejected source, invalid/cross-committee/revoked source, rollback/storage fault and response loss. Requires separate backend change approval, not just modal copy. **Status: OPEN.**

### 5. Confirmation, loading and recovery contract proposed for approval

#### 5.1 One risk policy, not “confirm every POST”

1. **N:** navigation, downloads, search/filter/sort/pagination, help, read-only details, notification read-state, local view preferences, ordinary metadata/draft saves and history-only comments. Give immediate visible/announced feedback; use dirty-discard confirmation only when data would actually be lost.
2. **I:** unsaved assignment removal and other local row removals. Existing assignment Undo restores the **unsaved form**, not a persisted authorization grant. After saving, any reversal must use an authorized real operation; never advertise a time-window Undo that the server cannot perform.
3. **C:** meaningful state transition, approval/rejection, revision, access grant/revoke, shared organizational move, publication and irreversible workflow acknowledgement. Show target and selected action. Proof is additional only on already protected operations.
4. **H:** permanent member deletion, permanent folder organization deletion and sensitive administrative-scope changes. Retain current-actor local-password proof where existing policy requires it, explicit named consequences and safe initial focus. No automatic typed-name/challenge, SMS, Google reauth, recovery endpoint or new proof classification is approved here. Existing exceptional override reason/checkbox remains; do not replace it with a password field.

#### 5.2 Shared modal behavior for every catalog entry

- **Before dispatch:** stable escaped item/reference and authorized recipient/name/count; exact selected decision/destination/expiry, not generic “Confirm.” Primary and secondary labels below; default secondary **Cancel**. X/Escape/backdrop are equivalent to Cancel: **zero POSTs**, no altered persisted state, return to the visible opener/controller. Retain safe typed inputs, but clear proof as required and tell the user to re-enter it. A dirty parent-dialog close asks only if actual unsaved changes would be lost.
- **High-risk focus:** propose Cancel (or consequence heading then Cancel) initially for H actions; ordinary Focused logout keeps approved behavior. Owner to approve focus choice without changing the approved appearance. Match visual, DOM and keyboard action order.
- **On dispatch:** snapshot the exact operation/submitter; one primary activation; existing CSRF form/method/named button semantics preserved. Lock only appropriate controls without dropping form values. Announce the exact pending label. Disable resubmission; close/cancel controls cannot pretend to stop an already-dispatched write. For async work keep outcome ownership until response; for native navigation retain pending guard until navigation or an explicitly handled nonnavigation outcome. “Close” after an unknown outcome must explain that the operation may continue; it is not “Cancel.”
- **Completion:** only authoritative server success permits success text. Prefer one specific flash/status plus updated persisted state. A DB-committed but cleanup/session-cache/logging-pending result remains **saved with warning**, never “failed; retry.” Do not replay protected operations to repair external effects.
- **Known validation failure:** no success toast; leave/reopen the correct existing record/form/tab, persistent summary + linked field errors, nonsecret values intact, first invalid control focused; reset pending state for correction. Proof and file selection are never flashed/restored.
- **Permission/session/resource changes:** 401/419 sign-in guidance without retention promises; 403/404 safe access/unavailable text and no unauthorized names; 409 current-state reload/review; 413 smaller-file guidance; 422 correct fields; 429 honor actual Retry-After; unknown 5xx/network result explicit uncertainty. Preserve safe support reference. Safe GET retry can be offered; no automatic POST retry.
- **Motion/mobile:** existing neutral charcoal backdrop and shared Action Sheet; Focused only for logout; readable 320px reflow, safe-area padding, bounded internal scroll, virtual-keyboard/zoom visibility, no inaccessible background. Reduced motion changes animation, **not** request lifetime, status text or password policy.

#### 5.3 Exact modal copy catalog

**Interpolation:** braces are proposed escaped values supplied from already-authorized current context, never raw HTML, storage paths or client-supplied claims of authority. `{expiry}` must explicitly say date/time/timezone or “until revoked.” `{count}` is the selected permitted item/recipient count, not a hidden/global count. Read selected state at confirmation and validate again on submission.

**Shared error messages used by every row:**

- **E1 — known validation/noncommit:** “No changes were saved. Check the highlighted fields.” Use only when the server knows no commit occurred; append specific safe field messages.
- **E2 — authorization/resource:** “This action is no longer available to your account. Reload this page to review your current access.” For enumeration-sensitive cases: “This item is unavailable.” No private item/recipient details in unauthorized responses.
- **E3 — unknown outcome:** “We couldn’t confirm whether the change completed. Reload and check the current state before trying again.” Primary **Reload and check** is GET only. Never say “No changes were saved” for transport/commit uncertainty.
- **E4 — committed effect pending:** “The change was saved, but cleanup or outcome logging needs attention. Do not repeat this change. Contact the UIM Super Admin with reference {ref}.” Use only a reference that actually exists; otherwise omit the reference clause, not fabricate an ID.
- **E5 — rate limit:** “Too many verification attempts. Wait {retryAfter} seconds before trying again.” Use measured server Retry-After, not a guessed countdown.

Each row inherits Cancel/pending/recovery/accessibility behavior above and E1/E2/E3 as applicable; E4 applies to operations whose server supports committed-effects warnings. `danger` means red primary plus explicit wording/icon, not color alone. `warning` is impactful but not permanent binary deletion. Do not render a catalog dialog for an N action merely because similar copy exists here.

| Catalog / scope | Exact title | Exact consequence body | Primary / pending label | Exact authoritative success message | Treatment / special recovery |
|---|---|---|---|---|---|
| MC-01 · logout | Log out? | You will need to sign in again to continue. | Log out / Logging out… | You are logged out. | Focused/default; destination can replace toast; no proof. |
| MC-02 · actual discard | Discard unsaved changes? | Unsaved edits on this page will be lost. Saved drafts will be kept. | Discard changes / Leaving… | No success toast; navigate only. | warning; secondary **Keep editing**; no fake save. |
| MC-03 · rejected-source draft | Create a new draft? | Upload a new file for “{document}”. Approval from the rejected document will not carry over. | Create draft / Uploading draft… | New draft created. Submit it for review when ready. | default; source validation must precede effects (UXC-028). |
| MC-04 · revision | Upload a new revision? | The new file for “{document}” will start as a separate draft. Its earlier approved version will remain available to authorized recipients. | Upload revision / Uploading revision… | Revision uploaded as a draft. Submit it for review when ready. | default; U+; never say binary replacement is already approved. |
| MC-05 · document submission | Submit for review? | Send “{document}” to Project Head review. This does not approve or share the document. | Submit for review / Submitting… | Document submitted for Project Head review. | default; resubmit title/action **Resubmit for review? / Resubmit for review**. |
| MC-06 · forwarding | Forward for approval? | Send “{document}” to the Facilitating Officer for the final decision. This is not final approval. | Forward for approval / Forwarding… | Document forwarded for final approval. | default. |
| MC-07 · revision return | Return for revision? | Return “{document}” to its uploader with your feedback. It must be resubmitted for review. | Return for revision / Returning… | Document returned for revision. | warning; retain required feedback. |
| MC-08 · document approval | Approve document? | Make “{document}” approved and eligible for sharing. If it fulfills a linked document request, eligible delivery may be recorded separately. Receipt confirmation is still required. | Approve document / Approving… | Document approved. Check any linked request for its delivery status. | default; do not assert linked delivery always succeeds. |
| MC-09 · return to PH | Return to Project Head? | Return “{document}” to Project Head review with your feedback. It will not be approved by this action. | Return to review / Returning… | Document returned to Project Head review. | warning. |
| MC-10 · document rejection | Reject document? | Reject “{document}” with your reason. This workflow cannot continue; a new draft is required for another submission. | Reject document / Rejecting… | Document rejected. Its file and history are retained. | danger; no new password rule. |
| MC-11 · document override | Record emergency override? | Change “{document}” from {currentState} to {targetState} outside the normal sequence. Your reason will be recorded in history. | Record override / Recording override… | Emergency override recorded. Document status: {targetState}. | warning/danger for rejection; existing Adviser authorization/reason retained. |
| MC-12 · restricted flag | Change document restrictions? | Set “{document}” to {restrictedState}. This changes who may send the document; it does not create or revoke a share by itself. | Change restrictions / Saving restrictions… | Document restrictions updated. | warning; do not imply “restricted” means all existing recipients instantly lose access. |
| MC-13 · archive document | Archive document? | Hide “{document}” from committees. File bytes, versions, shares and history will be retained. An authorized administrator can restore it; revoked access will not be recreated. | Archive document / Archiving… | Document archived. File bytes and history are retained. | warning + existing actor proof; E4 only if supported. |
| MC-14 · restore document | Restore document? | Make “{document}” available under its existing access rules again. Revoked shares will remain revoked. | Restore document / Restoring… | Document restored. Revoked shares remain revoked. | default; existing admin route only. |
| MC-15 · offer | Send document offer? | Offer “{document}” to {committee}. Access will be granted only if the offer is accepted. | Send offer / Sending offer… | Offer sent to {committee}. Access has not been granted by sending the offer. | default. |
| MC-16 · admin send | Share document? | Share “{document}” with {count} selected recipients: {recipients}. Access expires {expiry}. This does not transfer ownership or allow re-sharing. | Share document / Sharing… | Document shared with {grantedCount} recipients. {skippedCount} already-active recipients were skipped. | default; counts from server, not selected count assumed successful. |
| MC-17 · committee submission | Submit committee request? | Submit “{subject}” to {committee}. Project Head review comes before the Facilitating Officer’s final decision. | Submit request / Submitting request… | Request submitted. Follow its progress in Committee Requests. | default; repeated same-key success **This request was already submitted.** |
| MC-18 · document request | Send document request? | Send “{subject}” from {fromCommittee} to {toCommittee}. The receiving committee may approve or decline; sending does not grant document access. | Send request / Sending request… | Document request sent to {toCommittee}. | default. |
| MC-19 · approve/share DR | Approve and share documents? | Share {count} selected approved documents for “{subject}” with {committee}. The committee must confirm receipt separately. | Approve and share / Approving and sharing… | Request approved. {grantedCount} documents shared; {skippedCount} already-active grants skipped. | default; authorized names may appear in selection summary. |
| MC-20 · revoke DR/direct/committee grant | Revoke document access? | Revoke {recipient}’s {grantKind} access to “{document}”. This removes this grant, not the file or history. Any independently authorized access is unchanged. | Revoke access / Revoking access… | Document access grant revoked. | danger + existing proof; no absolute “all access lost” promise if other rights exist. |
| MC-21 · extend/expiry | Change access expiry? | Change {recipient}’s grant for “{document}” to expire {expiry}. Other access rules will not change. | Update expiry / Updating expiry… | Access expiry updated. | warning + existing proof; request days shown as exact resulting time where authoritative. |
| MC-22 · shared rename | Rename folder? | Rename “{oldName}” to “{newName}” for everyone who can see this workspace. Document access will not change. | Rename folder / Renaming… | Folder renamed to “{newName}”. | default; personal rename N. |
| MC-23 · folder move | Move folder? | Move “{folder}” and its contents from “{source}” to “{destination}”. Ownership and document access will not change. | Move folder / Moving folder… | Folder moved to “{destination}”. | default; same copy for drop/dialog; conflict E1/E2/E3 by true outcome. |
| MC-24 · document move | Move document? | Move “{document}” from “{source}” to “{destination}”. Only its folder location will change; ownership, approval, shares and file bytes will remain unchanged. | Move document / Moving document… | Document moved. Access, ownership and approval are unchanged. | default; do not offer persisted Undo unless separately implemented/approved. |
| MC-25 · archive folder | Archive folder? | Hide “{folder}” and its folder contents from normal browsing. This does not delete document bytes or change approval states. | Archive folder / Archiving folder… | Folder archived. | warning + existing proof; personal variant adds **Personal-folder restoration is not currently available.** before primary. |
| MC-26 · policy-permitted restore | Restore folder? | Restore “{folder}” to normal browsing under its existing access rules. Archived parents or a conflicting folder name may prevent restoration. | Restore folder / Restoring folder… | Folder restored. | default; not offered for policy-denied personal restore. |
| MC-27 · permanent folder deletion | Delete folder permanently? | Delete “{folder}” permanently. It must have no child folders or documents, including archived documents. This cannot be undone. | Delete folder / Deleting folder… | Folder deleted. | danger/H + proof. Personal variant: **Delete “{folder}” and remove its personal document placements. The document files and other people’s access will remain unchanged. Child folders must be moved first. This organization cannot be restored.** |
| MC-28 · accept offer | Accept document offer? | Accept “{document}” for {committee}. Approved document access will be shared with your committee; receipt confirmation remains separate. | Accept offer / Accepting offer… | Offer accepted. Check access and confirm receipt after receiving the document. | default; already-active grant skip retained. |
| MC-29 · decline DR/offer | Decline this request? | Record “{subject}” as declined and send your response note to the other committee. No document access will be granted by this decision. | Decline request / Declining… | Request declined. | danger; offer variant **Decline this offer? / Decline offer**. |
| MC-30 · cancel DR | Cancel document request? | Withdraw “{subject}” while it is pending. It will no longer be available for an approval decision. | Cancel request / Cancelling request… | Document request cancelled. | warning; secondary **Keep request**. |
| MC-31 · DR receipt | Confirm receipt? | Confirm that {committee} has received all delivered documents for “{subject}”. This records the request as fulfilled; downloading alone does not do this. | Confirm receipt / Confirming receipt… | Receipt confirmed. Request fulfilled. | default; no second acknowledgement implied. |
| MC-32 · DR recovery | Recover document request? | Reopen “{subject}” for authorized processing with your recovery reason. This does not approve documents or bypass their workflow. | Recover request / Recovering request… | Document request recovery recorded. | warning; existing recovery route/reason only. |
| MC-33 · CR claim | Start Project Head review? | Assign review of {reference} to you. This starts review; it does not approve the request. | Start review / Starting review… | Request assigned to you for review. | default; conflicting claim safely reported. |
| MC-34 · CR handoff | Complete Project Head review? | Send {reference} to {approver} for the final decision with your review note and recommendation. This does not approve the request. | Complete review / Completing review… | Review completed and sent to the final approver. | default. |
| MC-35 · CR approve | Approve committee request? | Record approval of {reference} and notify the requester. The request remains open until its work is marked completed. | Approve request / Approving request… | Committee request approved. Fulfillment is still pending. | default. |
| MC-36 · CR decline | Decline committee request? | Record {reference} as declined and notify the requester with your decision note. This does not mark the work completed. | Decline request / Declining request… | Committee request declined. | danger. |
| MC-37 · CR route-supported cancel | Cancel committee request? | Withdraw pending request {reference}. Its recorded history will remain. | Cancel request / Cancelling request… | Committee request cancelled. | warning; **Keep request**; no new opener without approval. |
| MC-38 · CR responsible officer | Change responsible officer? | Change the responsible officer for {reference} from {currentOfficer} to {newOfficer}. This does not grant final-approval authority. | Save officer / Saving officer… | Responsible officer updated. | default; explicit **Unassigned** where applicable. |
| MC-39 · CR final approver | Reassign final approver? | Replace {currentApprover} with {newApprover} for {reference}. Your reason and the new assignment will be recorded; approval is not granted by reassignment. | Reassign approver / Reassigning approver… | Final approver reassigned. | warning; keep separation-of-duties eligibility. |
| MC-40 · CR completion | Mark request completed? | Record the work for approved request {reference} as completed. This is separate from any linked document request’s delivery or receipt. | Mark completed / Recording completion… | Committee request marked completed. | default; completion timestamp only after server. |
| MC-41 · CR override | Record emergency override? | Record {decision} for {reference} outside the normal review sequence. Your exceptional reason will be recorded and the requester notified. | Record override / Recording override… | Emergency {decision} decision recorded. | danger; retain existing exceptional checkbox + reason; no new proof rule. |
| MC-42 · guest claim | Claim guest review? | Assign review of {reference} to you. No approval or delivery will be recorded. | Claim review / Claiming review… | Guest request claimed for review. | default. |
| MC-43 · guest forward | Forward guest request? | Send {reference} to {approver} for final approval with your notes. The request is not approved or delivered by this action. | Forward for approval / Forwarding… | Guest request forwarded for approval. | default. |
| MC-44 · guest approve | Approve guest request? | Approve {reference}. Delivery and guest-confirmed receipt must still be recorded separately. | Approve request / Approving… | Guest request approved. Delivery and receipt remain separate. | default. |
| MC-45 · guest corrections | Request corrections? | Record required corrections for {reference} with your notes. This does not approve or fulfill the request. | Request corrections / Recording corrections… | Corrections requested. | warning. |
| MC-46 · guest reject | Reject guest request? | Reject {reference} with your reason. This action does not deliver a document or confirm receipt. | Reject request / Rejecting… | Guest request rejected. | danger. |
| MC-47 · CADS tracking | Assign tracking number? | Assign “{trackingNumber}” to {reference}. It can only be assigned once, and a notification will be queued for the requester. | Assign tracking number / Assigning number… | Tracking number assigned. Check notification status separately. | warning; exact number/ref visible, no promise email reached recipient. |
| MC-48 · email confirmation | Record recipient verification? | Record that {recipientEmail} was verified for {reference} using your notes. This does not send a file or confirm receipt. | Record verification / Recording verification… | Recipient verification recorded. | warning; email only inside authorized private detail. |
| MC-49 · guest delivery | Queue document delivery? | Queue a private link for “{document}” to {recipientEmail} for {reference}. The link expires {expiry}. Queuing is not delivery or receipt confirmation. | Queue delivery / Queuing delivery… | Document delivery queued. Check delivery attempts for its outcome. | default; CADS delivery remains disallowed. |
| MC-50 · delivery retry | Retry failed delivery? | Retry failed delivery attempt {attempt} for {reference}. Its previous link will be revoked and a new private link queued for {recipientEmail}. | Retry delivery / Queuing retry… | Delivery retry queued. Check delivery attempts for its outcome. | warning; only existing failed-attempt path; not generic retry after uncertainty. |
| MC-51 · guest grant revoke | Revoke delivery link? | Revoke this delivery link for {reference}. The link and any associated receipt capability will stop working. Files and history will remain. | Revoke link / Revoking link… | Delivery link revoked. | danger + existing proof/reason. |
| MC-52 · CADS invitation | Send receipt invitation? | Queue a separate expiring receipt-confirmation link for the verified requester of {reference}. This does not mark the request fulfilled. | Send invitation / Queuing invitation… | Receipt invitation queued. | default; no token displayed to portal operator. |
| MC-53 · guest review recovery | Recover guest review? | Assign {officer} to the {stage} stage of {reference} with your recovery reason. No approval stage will be bypassed. | Recover review / Recovering review… | Guest review recovery recorded. | warning; existing configured authority only. |
| MC-54 · public receipt page | Confirm receipt | Confirm only after receiving the requested document or tracking number. This records the request as fulfilled. Opening this page does not confirm receipt. | Confirm receipt / Confirming receipt… | Receipt confirmed. Your request is now fulfilled. | Explicit page is sufficient confirmation; no second modal; consumed/expired link safely unavailable, never auto-repost. |
| MC-55 · account provisioning | Create member account? | Create a sign-in account for {member} with {assignmentCount} committee assignments. Public directory entries do not grant administrative privileges. | Create member / Creating member… | Member account created. | default; unresolved A5/backend acceptance not waived. |
| MC-56 · persisted member changes | Save member access changes? | Apply these changes to {member}: {safeChangeSummary}. Assignment removals take effect only after this save succeeds. | Save changes / Saving changes… | Member changes saved. | warning + existing delta proof; summary names assignments/email-change occurrence/password-change occurrence, never password value. E4 for cleanup pending. |
| MC-57 · permanent account deletion | Delete member account permanently? | Permanently delete {member}’s account and revoke its active session. Its personal folders and placements will be removed. This cannot be undone; committee document files are not deleted by this action. | Delete account / Deleting account… | Member account deleted and session revoked. | danger/H + existing actor proof; E4 if external cleanup/logging pending; attribution retention must be separately accepted. |
| MC-58 · admin scope | Change administrator scope? | Set {administrator}’s scope to {newScope}. This account’s current session will be revoked and it must sign in again. | Save scope / Saving scope… | Administrator scope saved. The account must sign in again. | H/warning + existing proof on delta; no-op variant **Revoke this account’s session? / Scope is unchanged. Saving still revokes {administrator}’s current session. / Save and revoke session** under current behavior. |
| MC-59 · configured authorities | Change workflow authorities? | For {committee}, remove {removedNames} and add {addedNames} to the selected review and approval authority sets. Eligibility will be checked again. This does not automatically reassign every pending request. | Save authorities / Saving authorities… | Workflow authorities saved. Review any outstanding assignments separately. | warning + existing proof on delta; omit empty add/remove clauses, show counts per stage. |
| MC-60 · Council Shared grant | Save Council Shared access? | Give {recipient} {viewOrManage} access to Council Shared until {expiry}. This does not grant access to any document inside it. | Save access / Saving access… | Council Shared access saved. Document permissions are unchanged. | warning + proof on real persisted change; show changed prior grant, not only “new access.” |
| MC-61 · shared grant revoke | Revoke Council Shared access? | Remove this Council Shared grant for {recipient}. Document permissions and any independent folder grants remain unchanged. | Revoke access / Revoking access… | Council Shared grant revoked. | danger + existing proof; no claim all alternate access is gone. |
| MC-62 · roster deactivation | Deactivate roster entry? | Mark {member}’s roster entry for {committee} inactive. This affects roster-based eligibility checks; it does not delete the member’s UIM account. | Deactivate entry / Deactivating entry… | Council roster entry deactivated. | warning + existing proof for active→inactive; no remapping or broader revocation promised. |
| MC-63 · self email | Change sign-in email? | Change your UIM sign-in email from {oldEmail} to {newEmail}. This does not update your Google account. | Save email / Saving email… | UIM sign-in email updated. | warning + existing proof on email delta; no new session revocation promise. |
| MC-64 · self photo upload | Update profile photo? | Use the selected image for your profile. If it replaces an existing photo, old-photo cleanup will run only after a successful save. | Upload photo / Uploading photo… | Profile photo updated. | default + proof for protected existing-media change; E4 for cleanup pending. |
| MC-65 · self photo removal | Remove profile photo? | Remove your saved profile photo and show your initials instead. Old-file cleanup will run only after a successful save. | Remove photo / Removing photo… | Profile photo removed. | warning + existing proof when required; E4. |
| MC-66 · self password | Change password? | Save a new UIM password. Use it the next time you sign in with a password. This does not change your Google password. | Change password / Changing password… | UIM password changed. | warning + current_password; no logout-all/session-management feature invented. |
| MC-67 · CMS replacement, after UXC-022 resolved | Replace draft image? | Replace {imageSlot} in the saved draft. The published image must remain unchanged until Publish. Unsaved text edits are not saved by this upload. | Upload image / Uploading image… | Image saved to draft. Publish separately to update the live site. | default; **copy gated on asset-lifetime correction**, not currently safe to promise. |
| MC-68 · CMS removal, after UXC-022 resolved | Remove draft image? | Clear {imageSlot} from the saved draft. A placeholder will appear in the draft; the published image must remain available until Publish. | Remove image / Removing image… | Image removed from draft. Publish separately to update the live site. | warning; same asset-lifetime gate; no backend repair authorized here. |
| MC-69 · publication | Publish changes to the live site? | Publish {count} changed saved sections: {sectionNames}. Visitors will see the saved draft. Unsaved edits in this form will not be included. | Publish changes / Publishing… | Published {publishedCount} sections. The live site is updated. | default; count from authoritative result; no-op **Nothing to publish. Saved draft matches the live site.** No new unpublish/rollback feature. |

**Ordinary inline feedback, no modal:** “Folder created.”; “Folder renamed.”; “Document details saved.”; “Due date saved.”; “Comment added to request history.”; “Secretariat remarks saved.”; “Document placement removed. The file is unchanged.”; “Folder pinned.”; “{count} notifications marked as read. History is retained.” All only after server success. Local assignment removal instead says **“Pending removal — save changes to apply.”** with **Undo removal**; Undo says **“Removal undone. No account change has been saved.”**

### 6. Reusable component/API proposal — no implementation

| Existing owner / reuse decision | Proposed bounded interface | Responsibilities / nonresponsibilities |
|---|---|---|
| `components/modal.blade.php`, `confirm-modal.blade.php`, `public/js/uim-confirm.js` — **extend, do not duplicate** | Preserve all IDs and `UIMModal.open/close`, `UIMConfirm.open`, `data-confirm*`. Proposed optional operation ID, description/summary slot, pending label, risk/initial-focus and dismissal policy; events such as `uim:action-pending`, `uim:action-settled` with safe outcome only. | One stack/focus/inert/scroll owner. Distinguish native-submit and awaited-async contracts. No fetching proofs, policy decisions, unsanitized HTML or automatic retries. Never infer success from dialog close. |
| Existing `x-actor-password` and form-owned current_password | Retain native name/autocomplete/no-old-input contract; proposed associated error ID, operation scope and conditional-help text. Keep proof in owning real form, not copied into global DOM/URLs. | Server persisted-delta requirement remains authoritative. Early CaptureActorPassword/no-trim/no-flash/transient capture preserved. No reusable proof endpoint/token, target/new-password substitution, or Google-only bypass. |
| `components/ui/button.blade.php`, `icon-button.blade.php`, `public/js/ui.js` — **existing button/guard, not new button library** | Existing `loading`/disabled/type/name/value/form/data/ARIA forwarded; proposed `data-pending-label`, operation/form status association; explicit begin/settle integration for existing async handlers. | Associate all `form.elements`/external controls; preserve successful submitter and preexisting disabled states. Render accessible indeterminate spinner/status; do not invent numeric progress. Busy marker is not idempotency/security. |
| `x-toast`, `x-notifications`, `notifications.js` — **one notification stack plus persistent notices** | Existing notify API retained; proposed semantic outcome/severity, dedupe key, persistent warning/error support and safe reference. Existing inline Blade notice/error summary preferred over new framework. | Do not migrate/remove persistent field-error summaries; success title specific. Preserve full warning text, no credential/private-path payload. No second competing network toast for same failure. |
| Existing main uploader and `x-image-picker` | Proposed per-form markers instead of only global `#dropzone` IDs; shared upload lifecycle for revision/fulfillment/media, explicit transfer/processing phases and optional measured progress. | Native file input alternative; same server MIME/extension/size checks, private storage and independently authorized streaming. No retry after unknown commit; state recovery independent of fake percentage. |
| Existing field markup, roster errors and DR scoped restore pattern | Proposed reusable presentation-only summary/field contract: form ID, error bag, field IDs, invalid/describedby, nonsecret old values, verified record/tab context. | No model queries/route inference inside primitive. Focus correct tab/first error after redirect, preserve safe selections, explicitly require file/proof reselection. Scope errors to one record, not every modal. |
| `UIMPage.init(scope)` + existing page modules | Proposed scoped initializers for current inline member editor/workload/dossier consumers, ready/teardown contracts. | New DOM initialized exactly once after swaps; detach requests/object URLs/listeners. Do not eval inserted scripts, refactor unrelated shells or load portal styling into Documents. |

**Design-system constraints:** use current tokens and shared `.btn`/modal/notice primitives; existing Lucide owner, neutral raised surface, charcoal backdrop; no gradients/badges merely to distinguish risk. Buttons communicate with verbs/text and icon as appropriate. Keep Focused logout isolated, Documents V2 navigation/address/search/filter/Grid/List unchanged, and existing empty-state/card/table primitives. No gratuitous skeleton for an instantaneous local toggle, no fullscreen spinner hiding forms, no animation-polish prerequisite to correctness.

### 7. Mobile, accessibility and visual review matrix

**No viewport was rendered during this run.** Existing screenshots/reference source and historical reports do not count as current browser confirmation. The matrix records inspected mechanisms and required future checks, not passing device tests.

| Width / mode | Source evidence reviewed | Required verification | Current run evidence |
|---|---|---|---|
| 320px | `ui.css:100–135,276–305` wrapping, phone fields/sheets; Documents scoped geometry and 44px contract | Long filenames/email/references/consequence lists, all proof fields, stacked buttons, no clipped primary/Cancel; folder and account menus inside viewport | **CODE-REVIEWED; browser NOT VERIFIED** |
| 360px | Same shared fluid/safe-area rules | Public contact/request with mobile keyboard; file chooser; 413/422/error summary and pending state | **NOT VERIFIED** |
| 390px | Same; Focused logout `selected-reworks.css:81–95`; historical screenshot/report guidance only | Modal stack + sidebar/Locations, tab/read order, menu-to-modal focus return, populated shared/queue/details | **CODE-REVIEWED; browser NOT VERIFIED** |
| 768px | Portal sidebar still drawer (<1024); Documents Locations drawer (<900); card/table persisted preference | Tablet landscape/portrait, table alternative, long dialog overflow, menu anchoring and external submit | **CODE-REVIEWED; browser NOT VERIFIED** |
| 1024px | Portal desktop boundary in sidebar JS/CSS; Documents desktop rail | Exact breakpoint/no double drawer; open-modal resize, tab focus and row action targets | **CODE-REVIEWED; browser NOT VERIFIED** |
| 1440px | Existing nested-confirm and fictional prototype screenshots inspected; current modal widths in CSS | Neutral surfaces/current cascade, focused logout only, nested modal z-order/inertness, wide-table/action hierarchy | **Reference inspected only; current browser NOT VERIFIED** |
| Additional 899/900/901px | DF:9–85 and documented inline disclosure at exactly 900 | Open Locations then resize repeatedly; lock/focus/backdrop cleanup and one visible navigation owner | **CODE-REVIEWED; browser NOT VERIFIED** |
| Keyboard | CF trap/restoration, ET arrows/Home/End, folder menu/selection keys, sidebar's independent trap | Tab/Shift+Tab through nested dialogs, Enter/Space/requestSubmit, Escape closes top only, canceled action sends zero requests; correct focus after removing a row | **CODE-REVIEWED; interaction NOT VERIFIED** |
| Screen reader | Dialog labels/descriptions, toast roles, file/selection live regions; public generated-label gaps | NVDA+Firefox or VoiceOver+Safari: name/description, actual operation, busy/processing/timeout, first invalid field, persistent errors, success once | **NOT VERIFIED** |
| Reduced motion | `ui.css:303–324`, CF:48,428; ET:18,40–43; notification FLIP skip | No shimmer/spinning/moving entry required for understanding; same pending duration/state as normal motion; live status remains | **CODE-REVIEWED; rendering NOT VERIFIED** |
| Zoom/reflow | Fluid sizing, max-height/internal overflow, safe-area tokens | 200% text zoom and 400% browser zoom/320-CSS-px equivalent; keyboard focus not covered by sticky footer/virtual keyboard | **NOT VERIFIED** |
| Contrast/forced colors | Token/cascade source and neutral backdrop inspected; no current computed-style/contrast measurements | WCAG AA 4.5:1 normal text, 3:1 large text/UI boundaries; login fine print, muted hints, disabled/pending controls, warning/danger icon states, focus outlines | **NOT VERIFIED** |
| No JS / blocked module | SSR primitives and noscript snippets inspected; UXC-024 | Documented fallback behavior, usable form alternative, no accidental GET submit of contact message, no inaccessible hidden modal-only action | **CODE-REVIEWED; runtime NOT VERIFIED** |
| Cross-browser / real devices | No fresh device evidence | Chromium + Firefox + WebKit; physical iOS/Android file picker/keyboard/touch, autofill, BFCache and safe-area behavior | **NOT VERIFIED** |

Visual review from source: component hierarchy and tokens are already substantial; avoid another aesthetic rewrite. Highest-impact consistency problems are differing archive/delete language, routine-vs-sensitive confirmation inversion, inline vs timed error treatment, menu proof fields versus consequence dialogs, draft-only vs immediate-media feedback, visual-vs-DOM action order and uninitialized controls after navigation. Empty states exist but must distinguish empty, filtered, unavailable and failed-to-load states. Tables, context menus and local drag actions need the same semantic consequences and keyboard paths as their form alternatives. Current loading skeletons are decorative and status belongs to their owner; retain that separation. No contrast or overflow PASS is inferred from CSS safeguards.

### 8. Authorization, state, concurrency and privacy review

| Boundary / edge case | What the inspected source establishes | What remains unverified / acceptance requirement |
|---|---|---|
| Route/auth/CSRF | R:44–57,85–155,160–232 separates authenticated/active-session and role groups; forms use CSRF/method overrides. Public contact uses CSRF header. | Actual web middleware, proxy/session expiration, CSRF rejection and cloned request behavior require isolated HTTP acceptance. A visible sidebar link/modal is never authorization. |
| Current actor proof | `ActorStepUp.php:29–88` consumes current actor body proof with shared failure limiting; exact supported cache stores; `CaptureActorPassword.php:16–28` early transient capture; bootstrap no-flash/no-trim setup. | Retain no-local-proof fail-closed, wrong target/new password rejection and no secret logging/flashing. Cache topology/locks/proxy identity and persisted ledger not established here. UI optional-required flags cannot override server persisted-delta proof. |
| Protected write transaction | `ProtectedAction.php:33–68` locks/rechecks actor session/resource/policy and required same-transaction audit; `ProtectedCommand.php:23–80` separates transaction from effects and one attempt. | No runtime append-only grant/engine/transaction/audit acceptance; no ledger migration executed. Do not classify all other routes as protected. |
| Postcommit effects | Member/profile/account handlers return cleanup-pending warnings; services preserve committed state/old-file safety boundaries. | UI must preserve warning and avoid replay. Fault injection for known rollback, lost commit result, staged media, cleanup/log/cache failure needs separate approval. No DB/filesystem atomicity claim. |
| Folder organization vs access | FolderPolicy/FolderAccess and FolderService keep folder view/manage/grant separate from document view/download/share. Moves reauthorize and use same-scope checks. | Test revoked memberships/grants between dialog open and POST; source/destination mismatches, archived ancestors, cycles/depth/sibling conflict; no private folder names in unauthorized response. |
| Personal folder semantics | Current archived-personal manage denial and placement cleanup on delete are source-known (UXC-012). | Owner restoration/organization-loss policy decision first. Do not weaken FolderAccess to make UI promise true without approval. |
| Document approval/version/share | DocumentPolicy:50–73,100–116,179–233; workflow locks and explicit transitions; approved immutable versions independently selected for downloads. | Expired/revoked share while dialog open; pending revision does not leak to recipient; missing binary refusal; approve-linked-request delivery may be ineligible and must not be promised. |
| DR/offer decisions | `DocumentRequests.php:127–324` rechecks pending request/decision under lock; grants have duplicate-active skip; receipt locks/checks complete eligible delivery (`482–503`). | Same-role stale tabs, cross-committee/user ID tampering, missing action submitter, missing binary, same/different concurrent decision and once-only history/notification. No blanket create idempotency claim. |
| CR authority | `CommitteeRequests.php:267–419` enforces current stage, assigned eligible approver, exceptional SA override/reason; policy excludes submitter self-decision and reviewer/approver overlap is checked in handoff/reassignment. | Actual revocation races, concurrency and legacy/import/demo fixtures not executed. SA-only assignment UI gate differs from broader manageWorkflow handler; owner must decide affordance, not broaden server policy accidentally. |
| Guest privacy and delivery | Executive index returns oversight branch; private detail/attachments remain scoped. GuestDeliveries refreshes actor, locks guest/document/attempt, checks approved eligible file and avoids active duplicate delivery. | Verify executive cannot load private identities/attachments through action URLs; queue/sent/download ≠ receipt. CADS no-delivery rule remains. Failed-attempt retry only, no new recovery surface. |
| Signed public capabilities | GuestDownloadController validates signature/token/state/expiry/limit and increments permitted download count; GuestAcknowledgementController GET only validates, POST fulfills and clears acknowledgement token. | Link scanner/prefetch GET consumes no receipt; download is not read-only in database terms; expired/revoked/consumed links safe, no tokens in report/toasts/referrers. Lost receipt response should not trigger automatic repost. |
| Accounts/admin scope | ProtectedAdministration locks target and admins, checks last-Adviser/unique scope, revokes through non-null marker; deletion removes personal-tree organization and audits. | Account-history/FK retention, session invalidation/delayed cleanup, live concurrency and actual append-only evidence remain gated. No-op session revocation needs explicit UI treatment or separately approved behavior change. |
| Notification privacy | NotificationController own-user scoped rows/cache invalidation; NotificationLinks allowlists local destinations; history retained. | Ownership leakage, unsafe URLs, destination reauthorization and 45-second indicator freshness acceptance remain runtime checks. Do not call it live/push data. |
| CMS draft/publication | Content/committee/Image/Publish controllers enforce SiteContentPolicy; saved draft and live publish are separate operations. | Asset lifetime defect UXC-022, stale edits across tabs/accounts, saved-vs-unsaved Publish snapshot and partial multi-section save faults need approved tests/repair. No new unpublish/remapping authority. |
| Bulk selection | FB:179–183 offers selection/properties/clear; export is read-only data output with audit, not bulk delete. | No destructive bulk feature to test or implement. Future bulk semantics/count/partial failure/type-to-confirm/idempotency require a separate specification and permission. |

Private model names/content should only enter dialogs already authorized to display them. The report uses placeholders rather than real names/emails. Do not add unauthorized target names to proof denial logs/toasts or expose storage URLs. Role-filtered UI remains advisory; server checks at submission and independently authorized streaming must continue. No verified security exploit or end-to-end privacy clearance is claimed.

### 9. Implementation batches — separate approval required

No batch is implemented or authorized by this report. Complexity is relative engineering effort, not a delivery commitment. Dependencies are sequencing gates, not permission to expand scope. Every batch must preserve unrelated dirty work; rollback means reversing **only that reviewed batch's patch**, not resetting the worktree or deleting data. No automatic migration down/disposal is permitted.

| Proposed batch / priority | Exact likely application files (root-relative) | Complexity / dependencies | Proposed regression cases / risks / rollback |
|---|---|---|---|
| **B1a — Native form/confirmation lifecycle correctness, P1 first** (UXC-002/003/004/020/021) | `public/js/ui.js`; `public/js/uim-confirm.js`; `resources/views/components/confirm-modal.blade.php`; `resources/views/components/actor-password.blade.php`; existing button/icon-button components only if required; narrow `public/css/ui.css` action-state/order selectors | **High** shared event-order risk. Owner approves pending/dismissal/initial-focus/secret-clearing contract first. No policy/route changes. | Offline real-runtime tests: named+external submitters, one POST, Enter/double click, validity-blocked confirmed pass, nested modal/drawer, reduced motion, canceled proof, BFCache. Preserve Focused logout + Concept 3. Roll back reviewed JS/markup/CSS hunks only; no proof bypass as fallback. |
| **B1b — Stop uncertain upload replay, P1 first** (UXC-001/019) | `public/js/pages/upload.js`; `resources/views/documents/_upload-modal.blade.php`; `docs/FRONTEND-CONVENTIONS.md` loading/fallback section only after approved contract; related frontend guide | **High**, depends on B1a submit lifecycle; server operation-key work is a distinct approval. | Slow/hung/lost response, transfer 100% then processing, 413/419/422/429/503, double activation, error then intentional corrected submit. First approve zero-network intercepted responses; later exact synthetic HTTP write test. Roll back scoped patch without reinstating unreviewed automatic replay in a release. |
| **B2 — Durable errors/status and form restoration, P1** (UXC-005/006/017) | `resources/views/components/toast.blade.php`; `public/js/pages/notifications.js`; `bootstrap/app.php`; `resources/views/errors/419.blade.php`, `429.blade.php`, `503.blade.php`, `layout.blade.php` as needed; `resources/views/documents/_detail-modal.blade.php`, `_folder-modals.blade.php`; `requests/_detail-modal.blade.php`; `committee-requests/_actions.blade.php`, `_details.blade.php`; `guest-requests/_details.blade.php`; `member/profile.blade.php`; exact owning controllers/Form Requests for safe return context | **High**, split consumers into small reviewed patches; depends B1. Error classification backend changes require explicit approval, not a text-only catch-all. | Persistent full field summary, first-error focus, record-scoped old input, active tab/dialog restore, no secrets/files restored, committed-pending warning, status-specific JSON/HTML and no raw exception leakage. Roll back only component+consumer pair, not validation/tests. |
| **B3 — Navigation initialization and natural action discoverability, P1** (UXC-007/011/026) | `public/js/ui.js`; `public/js/portal-nav.js`; `public/js/pages/dashboard-workload.js`, `analytics-workload.js`, `committee-request-details.js`, `document-filter.js`; `resources/views/admin/member-modal.blade.php`; `resources/views/guest-requests/roster.blade.php`; `resources/views/documents/_folder-info-modal.blade.php`; proposed existing-directory member-editor module only after approval | **Medium–High**, depends B1 lifecycle; do not execute parsed scripts. Folder-info dynamic proof form needs approved component/form ownership. | Fresh direct vs partial navigation, away/back twice, Add/Remove/Undo, workload, embedded dossier attachments, stale info A→B, clipboard denial, detached fetch, roster empty/populated opener. Roll back scoped initializer/consumer changes; preserve full navigation boundary and no FAB. |
| **B4 — Risk policy and modal copy adoption, P1 correctness then P2 friction** (UXC-008/009/010/012/027) | `resources/views/admin/administrators.blade.php`, `committee-workflow-authorities.blade.php`, `member-modal.blade.php`; `resources/views/documents/_card.blade.php`, `_list-row.blade.php`, `_detail-modal.blade.php`, `_folder-browser.blade.php`, `_folder-modals.blade.php`; `resources/views/components/documents/folder-menu.blade.php`; `resources/views/requests/_detail-modal.blade.php`; `resources/views/committee-requests/_actions.blade.php`; `resources/views/guest-requests/_details.blade.php`, `roster.blade.php`; `resources/views/member/profile.blade.php`; approved guidance in `AGENTS.md`, `docs/agents/frontend.md` | **Medium**, after B1/B2; owner decisions on personal restore/delete, no-op revocation and N actions. No runtime policy expansion. | Every outcome/payload gets matching title/body/target/count/expiry; archive naming parity; current-proof requirements retained; N actions open zero confirms; local Undo no POST before Save. Roll back each module's copy/attributes, never revert protected backend work. |
| **B5 — Bounded public-form accessibility/lifecycle repairs, P1** (UXC-013/014; dormant UXC-015 P2) | `resources/views/uim-alternative.blade.php`; `app/Http/Controllers/ContactController.php` queued acknowledgement copy; existing `public/js/uim-confirm.js`/shared lifecycle integration only as necessary; `resources/views/member/committee-request-form.blade.php` for truthful retry/field messages | **Medium–High**, explicit narrow public-fix approval, not deferred landing redesign. Depends B1/B2; retain ordinary public CTA links, real create form/routes and submission keys. Do not revive the dormant request overlay. | Contact labels, Tab trap/inert/return, virtual keyboard, 422 preserved values, honest recovery, one async owner, one POST, queued-not-delivered copy, no secret browser storage. Roll back only form/runtime integration and text hunks; no new public intake. |
| **B6 — Targeted backend effect-order/idempotency review, P1; separately scoped** (UXC-023/028) | `app/Http/Controllers/Member/DocumentController.php`; `app/Http/Requests/Document/StoreDocumentRequest.php`; `app/Services/DocumentWorkflow.php`; `app/Http/Controllers/Admin/MemberAccountController.php` and owning service only after A5 decision; DR/contact create services only if separately approved | **High**, separate security/design approval; do not bundle new operation-key migrations or provisioning policy into UI batch. | Source authorization before any copy upload effect, correct rollback/no orphan/unknown outcome; account late failure reconciliation; intentional second creation distinct from retry; preserve activity/audit and route boundaries. Forward additive migrations only if expressly approved; never edit applied migration/down guards. |
| **B7 — CMS media/publication lifetime, P1; separate deferred-scope decision** (UXC-016/022) | `app/Http/Controllers/Admin/ImageController.php`; `app/Services/UimContent.php`; `public/js/pages/committee-rows.js`, `navigation-rows.js`; `resources/views/components/image-picker.blade.php`; `resources/views/admin/content.blade.php`, `committee-edit.blade.php` | **High** storage/publication impact. Owner must separately authorize CMS backend correction; no roster identity remapping. Dirty-state local fixes can be isolated as a smaller source patch. | Published old image remains valid through draft edits; save/publish/rollback/storage failures; structural dirty indicators/Undo; stale saved-vs-unsaved publication; no false success. Rollback must preserve referenced bytes; never broad-delete media to restore code state. |
| **B8 — Reporting, fallback and optional polish, P2/P3** | `app/Http/Controllers/FolderController.php` ZIP only if approved; `public/js/pages/document-filter.js`, `async-filter.js`; `resources/views/components/ui/filter-card.blade.php`; `resources/views/member/search.blade.php`; existing shell/profile/notification views for focused accessibility findings | **Medium**, not prerequisite for optional animation. ZIP/data-handling behavior needs a scoped backend review. | Safe ZIP names/missing files/limits, honest exports, read timeouts, no-JS supported paths, search autofocus decision, 44px controls, contrast/reflow. Preserve neutral tokens/shells. Roll back reviewed scope; add no decorative redesign. |
| **B9 — Acceptance evidence only, gated** | Existing focused tests/harnesses named below; no application changes implied | **High coordination**, after source review and renewed isolated-QA/operator approval. | Do not arm Batch D, start services, authenticate, migrate or run default suite from this audit. Capture exact invocation/target/runtime and approved mutation scope before each future run. |

**Test source likely to extend (proposals only):** `tests/Feature/LoadingEffectsTest.php`, `ErrorPagesTest.php`, `RequestsTest.php`, `CommitteeRequestsTest.php`, `CommitteeRequestDetailsTest.php`, `DocumentWorkflowTest.php`, `FolderDmsTest.php`, `PersonalFolderTest.php`, `ProfilePhotoTest.php`, `GuestReviewTest.php`, `GuestDeliveryTest.php`, `GuestTrackingNumberTest.php`, `PublishingTest.php`, `Phase8WorkspaceUiTest.php`, `UiPrimitivesTest.php`, `NotificationBellTest.php`, `NotificationPrivacyTest.php`; existing source/reference guards `tests/browser/selected-reworks-source.test.mjs`, `phase8-completion-source.test.mjs`, `protected-actions-source.test.mjs`, `documents-workspace-source.test.mjs`. A new zero-network real-runtime interaction test in the existing `tests/browser/` directory may be proposed, not silently created here. `BatchDProtectedActionsTest.php` remains prepared/unarmed and requires independent harness authorization, never a convenience bypass. Do not run Feature files directly simply because some assertions read source.

### 10. Acceptance criteria and verification plan for later approval

**No criterion below is marked passed by this audit.** Source review, offline synthetic interaction, approved rendered browser inspection and authorized persistence/security tests are separate evidence layers.

1. **AC-01 — Operation fidelity.** Each action matrix C/H row displays its current authorized target/reference, exact selected operation, recipient/count/destination/expiry and consequence. Payload matches the reviewed operation. Every Cancel/X/Escape/backdrop before dispatch produces **zero mutation requests**. Modal close is never treated as server success.
2. **AC-02 — Single dispatch and successful controls.** Double pointer/Enter/Space/programmatic activation yields one active operation; named submitter action survives; external `form=` controls show pending state and retain correct payload; initial disabled controls stay disabled; hidden method/CSRF unaffected. `requestSubmit` validity failure leaves a correctable form, not a permanently busy one. Assert actual serialized/native requests, not string presence.
3. **AC-03 — Upload honesty.** Only measured byte progress is determinate; 100% means transfer complete, followed by indeterminate processing. No automatic write resend on network/timeout/non-422 response. Validate MIME+extension+size server-side; supported files/limits consistent across ordinary upload/revision/fulfillment. No fake percentages for photos, downloads, queued email or native saves.
4. **AC-04 — Persistent error recovery.** All validation errors remain available without a timer, are linked to fields with invalid/describedby, and focus first invalid field inside the correct record/dialog/tab. Preserve safe text/selection; never restore file inputs, current/target/new passwords or tokens. Permission errors show no unauthorized names. 409/413/419/422/429/5xx have distinct next steps, with true HTTP status and safe reference retained.
5. **AC-05 — Known versus unknown outcomes.** Known rollback, authoritative commit, committed-effect-pending and unknown result have different text/actions. A postcommit cleanup/log/cache error cannot invite replay, delete committed replacements, or falsely say rollback/no changes. A generic 503 cannot erase this distinction. No proof/delivery secrets enter logs/toasts/HTML/URLs.
6. **AC-06 — Focus and pending lifecycle.** Dialog has accessible name/description; top layer exclusively owns trap/inert/scroll; initial focus follows approved risk policy; DOM/visual order match; return focus reaches a visible surviving opener/controller. Pending destructive action cannot be reactivated or silently dismissed as canceled. One Escape closes the top interaction only. No stuck locks after close/detach/navigation/resize.
7. **AC-07 — Navigation equivalence.** Direct load, sidebar partial navigation, filter fragment, repeated away/back, deep-linked modal and BFCache recovery initialize each control once. Member Add/Remove/Undo, workload toggles, dossier attachment viewer, public form recovery and actor-secret clearing all work on fresh/replaced DOM. Stale responses never overwrite a newer record; no old folder actions during failed info loads.
8. **AC-08 — Risk/friction balance.** N actions open no confirmation; I changes are visibly unsaved/undoable before commit; C/H actions retain consequence review. Archive/placement removal/permanent deletion are named accurately. Personal-folder restoration and no-op scope revocation follow signed-off policy, not optimistic copy. No new bulk destructive UI, recovery or session-management feature introduced.
9. **AC-09 — Role/state boundaries.** Test guest, unassigned member, multi-committee member, PH, assigned FO, secretariat, SA, legacy admin and EX under actual policies. Unknown/demo-disabled committee fails closed. Revoke assignment/share/session after dialog opens; POST and every binary stream reauthorize. Cross-user/committee/parent/grant tampering denied without leakage. Final approval separation and CADS no-delivery retained.
10. **AC-10 — Workflow/idempotency.** One real workflow mutation/history/notification per successful operation; known already-complete states have safe feedback. Replayed same committee submission key is not another request. DR access/offer approval, document approval, queued/sent mail, download, receipt and committee completion stay distinct. Test missing binary, active duplicate grant, failed-attempt retry and consumed receipt independently.
11. **AC-11 — Design/accessibility.** At 320/360/390/768/1024/1440 and 899/900/901 boundaries: no page overflow, clipped primary/Cancel, unreachable proof field or trapped background scroll; ≥44px targets; 200% text/400% reflow; keyboard-only and at least one screen-reader pass. Measure actual contrast/forced colors; honor reduced motion without changing request state. Preserve approved modal/login/sidebar/topbar/Documents references, no added decorative skin.
12. **AC-12 — Evidence and rollback.** For each accepted batch record exact source diff, scope-limited test selection, output/result and limitations. Source guards are not persistence evidence; offline DOM fixtures are not authenticated portal acceptance; historical screenshots are not current captures. No weakening/deleting tests, CSRF, policies, throttles, proof or QA guards. Rollback reviewed code only; preserve user work/data and ledger migration refusal.

**Proposed verification order (not executed):**

- **V1: static/source:** inspect finite change manifest and relevant protected invariants; scoped syntax/type/source checks only as permitted. Review native submit serialization and async error branches explicitly. Do not run broad formatting over the dirty worktree.
- **V2: zero-network synthetic interaction:** execute actual shared runtimes against synthetic DOM and intercepted transport; real native submission semantics and slow/error cases, without Laravel boot/accounts/DB. Prove dispatch count, submitter action, pending/dismissal/focus/secret handling. Synthetic viewport results must be labelled synthetic, not live portal rendering.
- **V3: authorized rendered reads:** only after an independently approved existing isolated environment and fixture/root preflight; inspect exact role/route/width reads and current reference appearance. No login/session/account write or personal-root provisioning inferred authorized merely because requests are GET or fixtures existed historically. Downloads/exports also create audit/count writes and are not unconditionally read-only.
- **V4: separately authorized HTTP/DB/storage writes:** exact target/grant/config/lock/runner approval for focused selections; approved synthetic action/fault fixtures, mail sink and isolated storage. Preserve Batch D preboot refusal and finite runner selections. Auth/CSRF/concurrency/ledger/storage acceptance requires this stage; no SQLite substitution or default/reset-suite workaround.
- **V5: owner signoff:** review exact modal copy, N/I/C/H mapping, accepted exceptions and current screenshots/assistive-technology evidence; only then consider broader release gates. Existing production/staging blockers remain external to this audit verdict.

### 11. Open questions requiring owner decision or missing evidence

1. **Approve risk policy?** May routine draft/metadata/comment/date and same-DOM tab changes stop prompting, while impact/proof protections remain? Confirm which shared rename/move operations require C versus an approved inline reversible model.
2. **Pending dismissal?** Approve non-dismissible pending C/H state with explicit unknown-result recovery, and least-destructive initial focus for H while preserving Focused logout. Closing an already-dispatched request must never claim cancellation.
3. **Personal-folder lifecycle?** Current archive has no authorized personal restore, and delete can discard personal placements. Approve accurate warning first; separately decide whether restoration is to be enabled by a reviewed policy change. Do not assume either outcome.
4. **No-op administrative save?** Preserve and disclose session revocation even without a scope delta, or separately approve changing that behavior? Proof on actual changes must stay per-submission.
5. **Roster and route-only controls?** Approve natural toolbar opener for existing roster upsert. Should route-supported CR cancellation/admin grant extension/placement move be exposed? This report does not implement them. Clarify SA-only assignment affordance versus existing broader manageWorkflow handler without broadening permission accidentally.
6. **CMS asset bug scope?** Authorize a separate bounded published-media lifetime investigation/fix before draft-only removal/replacement copy is accepted. Public landing redesign, CMS protected-action classification, roster identity remapping, A5 provisioning and new direct-admin share creation remain separate decisions.
7. **Retry/idempotency scope?** Authorize frontend no-replay fix first; separately approve which create operations need durable operation keys/atomic provisioning and what constitutes an intentional second submission. No blanket body-hash deduplication or new recovery endpoint.
8. **Support channel?** Who supplies the approved contact address/channel for UIM Super Admin → authorized college IT escalation? No recovery bypass is proposed. Where no support reference exists, copy must not fabricate one.
9. **Dates/timezones?** Guest timestamps retain PHT/Asia-Manila. Committee due-date inputs currently parse/display app timezone (UTC in persistence config). Should existing non-guest UI explicitly label UTC or present PHT? Any conversion must be separately tested, not silently changed in modal copy.
10. **No-JS support level?** Define supported degradation for existing modal-only forms; any new routes/alternate pages need approval. Avoid claims of complete progressive enhancement based solely on native inputs inside hidden dialogs.
11. **Missing references?** Supply the exact previously attached sign-out/current-device screenshots if comparison beyond repository references is required. Historical external capture paths and screenshots of real records are not publishable acceptance evidence.
12. **QA approval?** Which exact offline and later isolated rendered/persistence selections are authorized? Current AGENTS safety/transport amendments and source-prepared runners are **not** execution permission. Live mail/OAuth/browser login/DB/filesystem failures remain unverified.

### 12. Audit completion and stop boundary

This run appends 156 source-backed inventory entries, 28 findings, risk/action mapping, 69 copy-catalog entries (including explicit variants and route-only gates), component proposals, implementation batches and acceptance criteria. Original instructions and existing repository work are preserved. No application fix, styling change, test change, infrastructure operation or security acceptance was performed.

**Documentation-only verification:** read-only Python assertions confirmed the original 10,584-byte prefix SHA-256 unchanged; all A001–A156, UXC-001–UXC-028 and MC-01–MC-69 entries unique/consecutive; modal references resolve; required output sections present; fenced code blocks balanced. These are report-integrity checks, not application tests. Final entry-point reconciliation corrected dormant request-overlay/custom zoom assumptions and confirmed the legacy request redirect targets the protected internal form, not Google Forms. No unavailable feature is recommended for activation by this report.

**Recommended first approval request:** B1a + B1b, narrowly scoped shared-submit/confirmation lifetime and upload no-replay corrections, with zero-network real-runtime regression coverage. Do not start implementation until the owner reviews this updated Markdown and explicitly approves the selected scope. **STOP — awaiting owner review.**
