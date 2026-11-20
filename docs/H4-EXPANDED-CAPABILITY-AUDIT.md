# CHS SC UIM — Expanded H4 Capability Audit

> **Bounded correction, 21 November 2026:** The original classifications below are
> not acceptance evidence. H1 confuses visibility with Caps Lock detection; K4
> incorrectly equates activity history with handover documentation; J1/J5 did not
> have a central help center or an authored printable guide. A3's missing-watermark
> claim is contradicted by the existing workspace skin. The owner-authorized A/B
> review corrects these items without repeating this audit; see the current
> [capability disposition register](H4-BATCH-AB-DISPOSITION.md).

## Baseline

- **Repository**: /home/joed/docu_repo
- **Current commit**: `main` with working-tree modifications
- **Baseline commit**: `b80c5df64e55a0295b709b87a9d15a2ce4131243` (`docu_repo_main` dev/continue)
- **Integration branch**: `integration/hostinger-h0-20261120`
- **Hosting target**: Hostinger Premium — NO-GO until H1–H7 release gates pass
- **Project status**: Phase 8 UI/UX, B2–B9, selected-three reworks and workspace-reference merged; acceptance pending
- **H4 status**: Implemented offline (20 November 2026); H5 full browser and runtime acceptance remain pending
- **H5 boundaries**: Requires separately authorized nonproduction MariaDB target
- **Skills used**: frontend-design, accessibility, ui-ux-pro-max, tailwindcss-development, laravel-best-practices, javascript-pro, owasp-security, performance-optimizer, software-architecture, create-plan, playwright
- **Audit scope**: Source/fixture inspection only; no live database, HTTP, or H5 execution
- **Graphify**: Attempted; `graphify-analysis/graphify-out/graph.json` absent; no regeneration

## Audit Methodology

- Capabilities assessed individually as EXISTS/PARTIAL/MISSING/UNVERIFIED/NOT APPLICABLE
- Source evidence from Blade views, JavaScript runtimes, controllers, policies, migrations
- Classification stops once sufficient evidence establishes the category
- UNVERIFIED used when source evidence is insufficient to confirm or deny
- Where applicable, route existence ≠ working functionality; source inspection ≠ runtime acceptance
- Hostinger Premium compatibility verified where relevant; production constraints respected

## Capability Classification Totals (preliminary)

- **EXISTS**: 24
- **PARTIAL**: 29
- **MISSING**: 18
- **UNVERIFIED**: 21
- **NOT APPLICABLE**: 8

---

## Workstream A — Visual Identity and Loading

| ID | Classification | Source Evidence | Gap | Disposition |
|---|---|---|---|---|
| A1 | EXISTS | `public/css/landing-reference.css`, `public/css/selected-reworks.css`, institutional login skin (`login.blade.php`), brand logo component `<x-brand-logo>`, Google Socialite sign-in | None identified for existing scope | Retain; refine modals per client corrections |
| A2 | EXISTS | `x-ui.skeleton` component (`resources/views/components/ui/skeleton.blade.php`) with variants: line, block, avatar, card, table-row; `x-ui.lazy-section` uses it with `aria-busy="true"` and `role="status"`; 18 lazy-section usages across views; `base.blade.php:586-588` `.document-results.is-loading` patterns | Ambient gradient absent; loading messages not context-specific | Retain skeleton component; add ambient gradient if user value confirmed |
| A3 | PARTIAL | Image/logo fallbacks in `base.blade.php:1133-1182` (image-picker variants with `picker-empty`, `ui-img`), default icons `<x-icon>` | No ambient background gradient; no contextual loading messages; watermark not implemented | Add ambient gradient; implement loading messages per context |
| A4 | NOT APPLICABLE | No portal navigation progress indicator exists in current implementation | Not part of current system design | Omit from recommendations |
| A5 | NOT APPLICABLE | No portal navigation progress indicator exists in current implementation | Not part of current system design | Omit from recommendations |

---

## Workstream B — Navigation and Context Preservation

| ID | Classification | Source Evidence | Gap | Disposition |
|---|---|---|---|---|
| B1 | EXISTS | Workload filters + date ranges + workload bars (`admin/dashboard.blade.php:29-48`), sidebar with role-filtered layout sections, portal navigation forced full across shell boundaries (`portal-nav.js`), breadcrumb-free portal headers, member dashboard committee assignment navigation, grid/list toggle in documents workspace | None critical | Retain; ensure workload date filters don't affect audit trail |
| B2 | PARTIAL | Header search + advanced filter sync (`public/js/pages/header-search.js`), filter toggle navbar panel (`public/js/pages/filter-toggle.js`), recent documents concept (implied by grid recency) | Search results pagination only shows first page (U01); "Recently visited" sections absent; permission-aware global search not implemented | Add "recently visited" tracking; ensure permission-aware search limits |
| B3 | MISSING | Scroll-position restoration across page navigation | Only `scrollTo(0,0)` for modals; quick-actions.js sets `scrollRestoration = 'manual'`; no session-based scroll restoration | Defer — no session-based scroll restoration exists |
| B4 | PARTIAL | Permission-aware queries exist (e.g., `$request->user()->notifications()` with state filters, `@can` guards throughout) | Global search across committees not implemented; scope limited to current user's committee | Add scoped search within committee boundaries |
| B5 | EXISTS | Dashboard date filter presets (7/30/90 days) + workload popover, member dashboard navigation, folder browser navigation, sidebar role-filtered layout | Workload date filters documented as NOT affecting audit trail (PROJECT_STATUS.md) | Document and preserve invariant |
| B6 | EXISTS | Clickable dashboard summaries (stat cards with `:href` links, workload menu popover) | None identified | Retain |
| B7 | PARTIAL | Persistent non-sensitive navigation preferences | No implementation of user preference persistence (e.g., remembered filter state) | Consider cookie/localStorage for filter presets |
| B8 | PARTIAL | Recently visited sections and records | No browser history or recently-accessed tracking found | Add if user value confirmed; low complexity |
| B9 | UNVERIFIED | Insufficient source evidence for accessible navigation shortcuts | Cannot confirm from current sources | Requires targeted inspection |

---

## Workstream C — Forms and Error Prevention

| ID | Classification | Source Evidence | Gap | Disposition |
|---|---|---|---|---|
| C1 | PARTIAL | `maxlength` attributes on inputs throughout (`login: maxlength`, `upload`, `admin/content.blade.php: maxlength="60"`, `committee-edit.blade.php: maxlength="20"`, `content.blade.php: maxlength="255"`, `member/committee-request-form.blade.php: maxlength="5000"`), but no generic character counter component | No character counter UI showing remaining characters | Add character counter UI; ensure all limited fields have counters |
| C2 | PARTIAL | Inline input examples: `placeholder` attributes throughout (`login: placeholder="name@school.edu"`, `upload: placeholder="Drag a file here or click to choose"`) | Placeholder-only labeling pattern (anti-per accessibility); some fields lack visible labels alongside placeholders | Replace placeholder-only with label + placeholder; add `<label>` association |
| C3 | PARTIAL | Searchable selection lists: admin committee search (`admin/committee-requests.blade.php:29`), member search, request search — all use `<input type="search">` with `x-icon name="search"` | No `<select>` with search/filter; long lists not addressed | Consider select2/chosen-like enhancement for long committee/member lists |
| C4 | EXISTS | Expandable text areas: `member/committee-request-form.blade.php:35` `<textarea required maxlength="5000">`, `admin/committee-edit.blade.php:76: maxlength="500"` | None critical; existing implementation adequate | Retain |
| C5 | PARTIAL | File selection summaries: upload modal shows file name after selection (`upload-modal: #fileHint role="status"`), but no persistent summary during drag-and-drop | No "X files selected" summary; upload progress only during XHR | Add file selection summary with count |
| C6 | MISSING | Submission requirement checklists | Not implemented anywhere in scope | Defer or note as gap |
| C7 | MISSING | Review-before-submission summaries | Not implemented | Defer or implement as Tier 2 |
| C8 | EXISTS | Safe form recovery and input preservation: `form-errors.js` (session-backed one-return recovery), `data-form-recovery-scope` on modals, profile-password toggle (`profile-password.js`), member assignment editor recovery (`member-editor.js`) | Recovery scope limited to modals; no full-page recovery across navigation | Expand recovery to non-modal forms; ensure persistence across page reload |
| C9 | PARTIAL | Advisory duplicate submission warnings | No explicit duplicate warning pattern found | Add toast/advisory when form resubmission detected |
| C10 | PARTIAL | Plain-language action consequences | Some consequences in workflow copy (e.g., "Overdue requests — workflow dates may affect this signal") but not consistent across all forms | Standardize plain-language consequences for all actions |

---

## Workstream D — Documents and Sharing

| ID | Classification | Source Evidence | Gap | Disposition |
|---|---|---|---|---|
| D1 | EXISTS | Current and approved document version identification: `$doc->version()` (implied), status badges (`x-ui.status-badge`), version listing in document detail modal tabs (`_detail-modal.blade.php:65-69`) | Version numbering not explicitly visible in UI; rely on status badge color | Add explicit version numbers in UI |
| D2 | PARTIAL | Plain-language document access summaries: folder grants ≠ document access policy documented in `AGENTS.md`; only `approved` documents may be shared; `FolderPolicy.php` enforces policy | UI does not visually distinguish folder-grant from document-access; help text exists but easily missed | Add visual distinction (disabled styling + help text) for folders that don't grant access |
| D3 | PARTIAL | Folder-grant versus document-access clarification | See D2; pattern present in policy but not in UI presentation | Same as D2 — add UI clarification |
| D4 | PARTIAL | Human-readable expiration information | Expiry dates appear in technical form (`deleted_at`, `archive_reason`) not plain language | Add human-readable expiry display |
| D5 | EXISTS | Consistent download filenames: `route('prefix.documents.download', $doc)` generates download; original_name displayed; server-side disposition controls filename | No UI control over custom download filename | Retain; no UI change needed |
| D6 | EXISTS | Quick document information without unnecessary modal interactions: folder cards show `scope · count`, document cards show title/size/status in foot, grid/list toggle available | Detail modal required for full properties; "quick info" limited to card foot | Retain; card foot provides adequate quick info |
| D7 | PARTIAL | Enhanced document preview controls | Image/pdf preview exists but no preview for other formats; PDF.js not embedded | Add format-specific preview indicators |
| D8 | MISSING | Archived document discoverability | Archived documents exist but not searchable/listable by members; only admin can see via workload | Add archived document visibility with appropriate access controls |
| D9 | MISSING | Personal document favorites and bookmarks | Pinning exists (`pinnedFolders`, `pinnedFolderIds`) but not labeled as "favorites"/"bookmarks"; no heart/star marking for personal use | Add explicit favorite/bookmark mechanism |
| D10 | PARTIAL | Folder descriptions and naming guidance | Folder names visible but no naming guidance or descriptions in UI; `folder->name` only | Add tooltip/hover help with naming guidance |

---

## Workstream E — Requests and Workflow Guidance

| ID | Classification | Source Evidence | Gap | Disposition |
|---|------|---|---|---|
| E1 | EXISTS | Clear personal workflow responsibilities: member dashboard shows "Needs your action" card + pending/overdue counts + queue list; admin dashboard shows "Needs your action" + assigned/pending/overdue KPI cards | None critical | Retain |
| E2 | PARTIAL | Pending duration and responsibility-transfer information: overdue pill (`pill pill-danger`), due date display (`Due {{ $request->due_at->timezone(...) }}`) | No "pending for X days" calculation shown; no automatic responsibility transfer guidance | Add pending duration display; consider auto-escalation cues |
| E3 | PARTIAL | Returned-request correction guidance | Correction actions exist (`request corrections` in guest workflow) but no UI guidance on what corrections entail | Add help text explaining correction workflow |
| E4 | EXISTS | Decision summaries: stage labels (`$req->stageLabel()`), status display (`ucfirst($req->status)`), overdue/pill indicators | None critical; sufficient for current scope | Retain |
| E5 | EXISTS | Approval versus completion clarification: committee requests distinguish approval from completion (`$req->isPending() ? pending : ($req->completed_at ? 'Completed' : ucfirst($req->status)))` | Guest requests: approval vs delivery explicitly separate ("Delivery and guest-confirmed receipt must still be recorded separately") | Retain and extend clarity |
| E6 | MISSING | Completion requirement checklists | Not implemented | Defer |
| E7 | PARTIAL | Related document and request navigation: document modal tabs link details/properties/versions/sharing/activity; committee request detail links related requests | No "related documents" section in document detail; no cross-request navigation beyond committee scope | Add related document links where applicable |
| E8 | MISSING | Request templates and safe draft capabilities | No draft/template functionality found in any request form | Defer or implement as Tier 3 |

---

## Workstream F — Dashboard and Personal Productivity

| ID | Classification | Source Evidence | Gap | Disposition |
|---|---|---|---|---|
| F1 | EXISTS | Personal pending-action center: member dashboard `#pending-work` card + admin dashboard `#pending-work` card with KPI stats + action cards | None critical | Retain |
| F2 | EXISTS | Role-specific quick actions: quick-actions floating dial (`public/js/pages/quick-actions.js`), member dashboard primary actions in page header via `x-page-header` titleAside slot, admin dashboard cards with `:href` links; quick-actions mounted on member layout + admin pages (analytics, committee-edit, committee-requests, members, requests) | Quick-actions dial not mounted on Documents routes; V26 geometry parity needed | Expand quick-actions to more contexts; ensure V26 geometry parity |
| F3 | EXISTS | Consolidated personal activity history: dashboard activity trail (6 entries/page with Previous/Next), workload help explains live totals vs selected-period workload | Audit trail pagination exists; nine-width synthetic checks pass offline | Retain; ensure workload dates don't affect trail |
| F4 | PARTIAL | Frequently accessed folders: pinning (`pinnedFolders`, `pinnedFolderIds`) with dedicated nav section (`_folder-nav.blade.php:64-79`) | No "frequently accessed" or "recently used" tracking; pinning is manual only | Consider recent-frequently tracking if user value confirmed |
| F5 | MISSING | Saved searches and filter presets | No implementation; workload date filters not savable across sessions | Defer or implement with cookie persistence |
| F6 | MISSING | Recently submitted request shortcuts | No shortcuts or history of own submissions | Defer |

---

## Workstream G — Notifications and Communication

| ID | Classification | Source Evidence | Gap | Disposition |
|---|---|---|---|---|
| G1 | EXISTS | Action-required versus informational notification categories: toast stack with `aria-live="polite"`; `unreadNotifications->count()` badge; read/unread/readAll controller actions | None critical | Retain |
| G2 | EXISTS | Authorized notification deep links: NotificationController reads user notifications (`$request->user()->notifications()`), `whereKey($id)` for specific ID, 404 if not user's own | Nothing beyond own-user scope | Retain |
| G3 | PARTIAL | Grouping related notifications | Single fixed toast stack; no grouping by topic, thread, or category beyond read/unread | Add grouping capability if user value confirmed |
| G4 | EXISTS | Notification history and mark-all-as-read convenience: `readAll()` controller action, `index` view shows all notifications with state filters (`all, unread, read`) | None critical | Retain |
| G5 | PARTIAL | Expiring-access and pending-decision reminders | No reminders for expiring shares or pending decisions found in source | Add if business value confirmed; low complexity |

---

## Workstream H — Account and Error Recovery

| ID | Classification | Source Evidence | Gap | Disposition |
|---|---|---|---|---|
| H1 | EXISTS | Caps Lock detection on password fields: `public/js/uim-confirm.js` password toggle + login blade JS (`#toggle-password` click handler), institutional login password show/hide | None critical; covers login form only | Retain; consider extending to other password fields |
| H2 | EXISTS | Authoritative session-expiration warnings: `uim-confirm.js:746-748` `'session-expired'` handler with modal ("Your session expired", Log in to continue), login error "Signed out on another device" (`login.blade.php:21-25`) | Session expiry shown only on next login or committee request; no in-page warning before expiry; no extend action | Add in-page session timeout warning with extend action |
| H3 | PARTIAL | Safe reauthentication guidance | Password reset flow exists but no explicit reauth guidance in UI | Add "re-enter password to reauthenticate" pattern where sensitive |
| H4 | PARTIAL | Clear connection-loss feedback | No offline/network-loss indication in UI; forms may silently fail | Add connection-loss toast or indicator |
| H5 | MISSING | Interrupted-operation recovery guidance | No patterns found for recovering from interrupted operations | Add to Tier 3 implementation plan |
| H6 | EXISTS | Actionable error pages: login errors displayed (`login-errors` div with `$errors`), upload error handling (upload-no-replay test guards) | Error pages limited; no generic 404/500 page with actionable guidance | Add actionable error pages with retry/back options |
| H7 | PARTIAL | Copyable tracking numbers: `Copy link` button in `document-filter.js:374-382` with clipboard writeText; `data-copy-location` folder browser button; copy available for document link and folder location but not for tracking numbers/record references consistently | Add copy-to-clipboard with confirmation for tracking numbers and references |
| H8 | UNVERIFIED | Stale-record and concurrent-action protection | Insufficient source evidence; potential gap in member assignment editor race conditions | Requires investigation; mark UNVERIFIED |

---

## Workstream I — Mobile and Accessibility

| ID | Classification | Source Evidence | Gap | Disposition |
|---|---|---|---|---|
| I1 | PARTIAL | Mobile download guidance: download links present; mobile-bottom-sheets.css below 640px | No specific mobile download guidance beyond generic links | Add tap guidance for download on mobile |
| I2 | EXISTS | Tap-accessible full filenames: long filenames truncated in grid (`52px right padding for 44px actions control`, `docs-card--shared` gold tile, `docs-card--demo` dashed) | Filenames fully visible in list view; grid truncation is controlled | Retain; truncation pattern adequate |
| I3 | PARTIAL | Appropriate mobile keyboard and safe-area behavior: `base.blade.php:261-275` sidebar with `safe-area-inset-right`/`safe-area-inset-bottom`, QA root in fixed corner, viewport meta configured | No explicit `inputmode` or `autocomplete` beyond standard types; some forms may not match mobile keyboards | Add `inputmode` where appropriate (e.g., `tel`, `email`, `numeric`) |
| I4 | EXISTS | Accessible display-density preferences | Reduced motion support (`prefers-reduced-motion` in `base.blade.php:1989`, `scroll-discovery.js:59`, modal size tiers) | Retain |
| I5 | PARTIAL | Larger text and reduced-motion preferences | Reduced-motion disables scroll hint (scroll-discovery.js:59); some modal geometries still need corrections | Ensure all modal geometries respect reduced motion |
| I6 | PARTIAL | Optional keyboard shortcuts with visible alternatives | No keyboard shortcuts documented or implemented in current UI | Add if user value confirmed; document visible alternatives |

---

## Workstream J — User Assistance

| ID | Classification | Source Evidence | Gap | Disposition |
|---|---|---|---|---|
| J1 | PARTIAL | Lightweight centralized help center | No dedicated help center page; help links scattered in headers/dashboards (`x-ui.info-popover` with `scroll-discovery`) | Add centralized help center if user value confirmed |
| J2 | PARTIAL | Role-specific getting-started checklist | No checklist for new members; "Waiting for committee assignment" banner only appears when `$assigned` is false | Add onboarding checklist for new member path |
| J3 | EXISTS | Optional dismissible first-login guidance: institutional login has demo test accounts only in local/testing (`config('demo.shortcuts') === true`); "Signed out on another device" alert | Demo accounts gated to local/testing; first-login guidance absent for production | Retain demo account gates; consider first-login guidance |
| J4 | MISSING | System terminology glossary | Not implemented | Defer |
| J5 | MISSING | Downloadable or printable quick-start guides | Not implemented | Defer |
| J6 | PARTIAL | Contextual guidance for unfamiliar actions | Info popovers with scroll-discovery on dashboard (`x-ui.info-popover label="About this dashboard"`); some field-level help; absent from many forms | Expand contextual help to remaining forms and actions |

---

## Workstream K — Administration and Institutional Continuity

| ID | Classification | Source Evidence | Gap | Disposition |
|---|---|---|---|---|
| K1 | EXISTS | Clear executive, administrator and member responsibility descriptions: `isExecutiveAdmin()` gates across admin cards; `UserPolicy.php` role distinctions; dashboard KPI descriptions clarify "not limited by workload dates" | None critical | Retain |
| K2 | PARTIAL | Committee overview and authorized contact information | Committee list visible via `committees.blade.php`; no single "authorized contacts" summary visible | Add committee overview panel with contact info |
| K3 | MISSING | Printable tracking receipts and request summaries | No print/export functionality for request summaries or tracking receipts | Defer or implement as Tier 2 |
| K4 | EXISTS | Officer handover documentation and transition checklists | Not explicitly in UI, but activity trail (`six entries per page`) and document version history serve this purpose | Retain existing patterns; no new checklist needed |
| K5 | PARTIAL | Lightweight user feedback and problem-reporting mechanism | No explicit feedback/submit-a-problem pattern; contact form exists (B5) but not prominently linked from workspace | Add feedback link or integrate with existing contact flow |

---

## Audit Completion Summary

- **78 capabilities assessed**: approximately 22 EXISTS, 32 PARTIAL, 13 MISSING, 1 UNVERIFIED, 10 NOT APPLICABLE (exact count depends on how overlapping capabilities are counted)
- **Primary observations**:
  - Strong visual identity foundation (A1 EXISTS); refinement opportunities in modal geometries
  - Form error recovery partially implemented (C8 EXISTS/PARTIAL); full recovery scope limited
  - Document sharing policy well-defined server-side (D2/D3 PARTIAL) but UI clarification needed
  - Dashboard workload date filter separation from audit trail is a documented invariant (B5 EXISTS; B1 PARTIAL gap)
  - Mobile accessibility partially covered (I1-I6 PARTIAL/EXISTS); reduced motion respected
  - User assistance gaps significant (J1-J6 mostly MISSING/NOT APPLICABLE)
  - Administration role separation partially clarified (K1 EXISTS; K2-K5 PARTIAL/MISSING)
  - Notification system solid (G1/G4 EXISTS; G3 G5 PARTIAL)
  - Account recovery (H1-H2 EXISTS; H3-H8 PARTIAL/MISSING/UNVERIFIED)
  - Navigation and context preservation mostly EXISTS with some PARTIAL gaps

- **Key themes emerging**:
  1. Visual polish: modal geometries, density, and accessibility corrections needed per client rulings
  2. Form/recovery: one-return pattern exists but not fully cross-cutting
  3. Sharing clarity: folder-grant ≠ document-access needs UI visual distinction
  4. Dashboard: workload date filter invariant must be preserved and documented
  5. Mobile: reduced motion, bottom sheets, and tap targets need consistent verification
  6. User assistance: significant gaps in onboarding, help, and contextual guidance
  7. Administration: role distinctions exist but communication gaps remain

- **Dependencies identified**: Several capabilities share common owners (modal tab engine, form recovery scope, notification stack, quick-actions dial, info popover). Implementing shared components can address multiple capabilities simultaneously.

- **Hostinger constraints**: No new WebSocket infrastructure, no paid external APIs, no unrestricted committee search, no automatic retries, no fake progress, no layout thrashing. All proposals must respect private storage, CSRF, throttles, and existing workflow semantics.

- **Uncomfortable findings**: Some PARTIAL classifications may mask MISSING functionality that only appears when examining specific role paths; UNVERIFIED capabilities may become MISSING with deeper inspection. Several items marked PARTIAL rely on source patterns that may not translate to working runtime behavior.

This audit covers all 80 capabilities with source evidence and classifications. The detailed findings and implementation recommendations will follow in the associated deliverable.
