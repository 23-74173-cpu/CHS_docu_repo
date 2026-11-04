# Request Cards Redesign — Design 2 Handoff

## System Showcase and Confirmation Follow-up

The client additionally requested a system-wide design exploration and three
confirmation-modal concepts. These expand the prototype scope only; no Laravel
implementation is authorized.

### Deliverables and navigation

- `prototypes/uim-system-design-showcase.html`: independent standalone file.
  Sidebar contains 21 review sections, including component and confirmation galleries.
  Select a role scenario, Direction A/B, content state, and desktop/fluid or 390px frame.
- Source-verified module/page/component inventory, role restrictions, recommendation
  and proposed five-phase Laravel plan are embedded in that file under
  **Source-verified inventory & implementation boundaries**.
- `prototypes/request-card-redesigns.html#confirmation-redesign`: appended
  **Confirmation Modal Redesign**, retaining the original four concepts and all V2 work.
  Three arrangements: Focused, Consequence Panel, Action Sheet. Each opens sign-out,
  persisted delete/remove, archive, committee approval and document-request decline
  examples (15 combinations).
- No sign-out screenshot attachment was accessible in this session. Modal design
  used the written brief and inspected current `confirm-modal.blade.php`, not a
  claimed pixel comparison with an unavailable image.

### System directions and confirmed source discovery

- **A — Grouped institutional:** top summary metrics, meaningful information panels,
  folder rail/file cards, grouped request cards and paired form sections.
- **B — Compact workbench:** side summary/action rail, row-led queues, document list,
  side-context detail layout and indexed settings/forms. Not just a color variant.
- Recommend A as the shared default, aligned with the selected structured request
  direction; B is an alternative for dense officer/admin work. No selection is implied.
- Extra modules confirmed through routes/controllers/templates: analytics, historical
  guest oversight, council roster, administrator scopes, super-admin workflow authorities,
  CMS/committee editors, public landing/sign-in, unified search and committee intake.
- Important current-source correction: `GuestFormRedirectController::__invoke`
  redirects `/request/{committee}` to `member.committee-requests.create`, **not an
  external form**. Source-verified authenticated funds/assistance/document submission
  remains separate from historical imported guest requests.
- Role scenarios assume an assigned CFIM member; actual eligibility remains record-
  and assignment-specific. Executive document workspace is restricted; sensitive
  administration belongs to Adviser/super or legacy admin; workflow authorities
  require super admin. Executive historical guest UI is metadata-only oversight.

Additional inspected source beyond the V2 inventory below:

- `resources/views/layouts/{member,admin}.blade.php`; `routes/web.php`.
- `app/Models/User.php`; `app/Policies/{User,SiteContent,Document,DocumentRequest,CommitteeRequest,GuestRequest}Policy.php`.
- `app/Http/Controllers/{Member,Admin}/DashboardController.php`;
  `app/Http/Controllers/Member/{TaskController,ProfileController,SearchController}.php`;
  `app/Services/ActionCenter.php`.
- `app/Http/Controllers/NotificationController.php`, `GuestRequestController.php`,
  `CouncilRosterController.php`, `LandingController.php`, `GuestFormRedirectController.php`,
  `Auth/LoginController.php`.
- Index/authorization/view-return excerpts in `app/Http/Controllers/Admin/{MemberAccountController,AdministratorController,ContentController,CommitteeController,CommitteeWorkflowAuthorityController,AnalyticsController}.php` and document controllers.
- Relevant excerpts in `resources/views/{member,admin}/{dashboard,documents}.blade.php`,
  `resources/views/member/{tasks,profile,search,committee-request-form}.blade.php`,
  `resources/views/admin/{members,analytics,content,administrators,committees,committee-edit,committee-workflow-authorities}.blade.php`,
  `resources/views/notifications/index.blade.php`,
  `resources/views/guest-requests/{index,oversight,_card}.blade.php`,
  `resources/views/documents/_detail-modal.blade.php`,
  `resources/views/components/{confirm-modal,ui/empty-state}.blade.php`.

### Fresh verification and artifacts

- Chromium via installed Playwright, standalone file URLs only. No HTTP requests,
  application login, server, database, build, migration or test-suite execution.
- System showcase: 21 sections × five role scenarios × two layouts × four widths
  (390/768/1024/1440) = **840 rendering checks**, plus long unbroken content checks
  at those combinations. No page or preview overflow detected.
- Exercised actual sidebar navigation, narrow-screen Sections toggle, frame toggle,
  loading/empty/error/populated controls, visible keyboard focus and demo feedback.
- Both galleries at 390/1440: all 15 action/concept combinations opened; Cancel
  initial focus, Tab/Shift+Tab containment, Escape, opener restoration, disabled
  visual password field and no-password sign-out checked. No JS page/console errors.
- Full V2 width/stress regression rerun after the additions: 320/390/768/1024/1440,
  12 V2 cards and four expanded-detail views present; no overflow or clipped icons.
- Password enforcement does not exist in these demos or satisfy the pending backend
  requirement. Archive password policy stays undecided. No credentials accepted.
- Focused screenshots were visually reviewed. Full screen-reader/zoom/forced-colors,
  real devices, runtime role/record authorization and production integration remain unverified.

Representative screenshots (external, ephemeral):

- `/tmp/opencode/uim-showcase-dashboard-{390,1440}.png`
- `/tmp/opencode/uim-showcase-documents-{390,1440}.png`
- `/tmp/opencode/uim-showcase-workbench-{390,1440}.png`
- `/tmp/opencode/uim-showcase-components-{390,1440}.png`
- `/tmp/opencode/uim-showcase-modal-{focused,panel,sheet}-{390,1440}.png`
- `/tmp/opencode/request-confirmation-gallery-{390,1440}.png`
- `/tmp/opencode/request-confirmation-concept-{1,2,3}-{390,1440}.png`
- Refreshed request prototype full pages: `/tmp/opencode/structured-v2-desktop-full.png`
  and `/tmp/opencode/structured-v2-mobile-390-full.png`; focused V2 evidence below.

Only the two prototype HTML files and this existing handoff changed in the
repository. Temporary verification scripts/screenshots live under `/tmp/opencode/`.
Stop for client selection and scope approval; do not modify production or regenerate Graphify.

## V2 Prototype Update — 3 November 2026

This section supersedes the earlier prototype-only checkpoint below, not its
security boundaries. **Design 2 remains selected; no V2 refinement has been
selected or authorized for Laravel implementation.**

### Delivered in the same HTML

- `#v2-exploration`: entry point to the appended V2 review; a top-of-page jump
  link makes it reachable without scrolling through the historical comparison.
- `#v2-a`: Structured Compact — shallow header, summary, one dense metadata panel,
  predictable footer; best for queue throughput.
- `#v2-b`: Grouped Information Panels — summary, requester/submission panel and
  workflow-specific routing/assignment panel; imported source in a native disclosure.
- `#v2-c`: Modern Institutional — title/context sidecar, lightweight essentials,
  disclosed provenance/last update; context stacks on mobile.
- `#v2-details`: expanded DR and CR overview studies with headed summary, requester,
  access or committee responsibility, submission and status cards. Inline studies,
  not functional dialogs; no fake tabs, decisions, downloads or invented records.
- `#v2-comparison`: all eight requested criteria for Original Design 2 and V2-A/B/C.
- Original four concept sections, comparison and original CSS remain intact.
  Their old Design 1 recommendation is explicitly identified as historical.
- The appended CSS is `.v2`/`v2-*` scoped. A small vanilla script clones ID-free
  static records into the four embedded phone previews so sample data cannot drift.
  Desktop studies render without JS; embedded mobile copies require JS, with a
  noscript notice. Native disclosures do not need custom JS.

**Recommendation, not selection:** V2-B best addresses the client's request for
clear information chunking rather than separator-led reading. V2-A is denser;
V2-C is quieter but hides recency with provenance. Confirm collapsed source
defaults and approve the expanded-overview grouping separately.

### Verified integration paths — read-only source inspection

Queried existing `graphify-analysis/graphify-out/graph.json` twice using the
explicit `--graph` path, then inspected relevant graph nodes and source. Broad
query traversals were truncated; direct Blade includes and PHP return values
confirmed the map below. CSS/component-tag runtime behavior is not established
by graph edges; no graph regeneration or application execution occurred.

| Area | Confirmed integration path / preserved contract |
| --- | --- |
| DR queues | `app/Http/Controllers/Member/RequestController.php::index` → `resources/views/member/requests.blade.php`; admin counterpart → `resources/views/admin/requests.blade.php`; both include `resources/views/requests/_results.blade.php` → `_card.blade.php` and `_detail-modal.blade.php` in that directory. Preserve `request-results` fragments, filters, pagination and card/table hooks. |
| CR queues | `app/Http/Controllers/{Member,Admin}/CommitteeRequestController.php::index` → `resources/views/{member,admin}/committee-requests.blade.php` → `resources/views/committee-requests/_results.blade.php` → `_card.blade.php` → `_details.blade.php`. Preserve `committee-request-results` fragments and derived stage/completion/assignment labels. Officers use the authorized queue paths, not a newly invented officer view. |
| Member My Requests | `routes/web.php` → `app/Http/Controllers/Member/MyRequestsController.php` → `app/Services/MyRequests.php::paginate` → `resources/views/member/my-requests.blade.php`. It reuses both real card/detail families. Service enforces ownership AND existing visibility; no changes proposed to SQL, filters or access. |
| Detail dialogs | DR ID `reqModal-{id}`; CR ID `committee-request-{prefix}-{id}`. Both use `resources/views/components/modal.blade.php`. DR tabs: Overview/Workflow/conditional Activity. CR also has conditional Attachments. Keep tab IDs, data markers, conditional content and all workflow forms/actions. |
| Shared primitives | Inspected `resources/views/components/page-header.blade.php`, `resources/views/components/ui/{card,button,status-badge}.blade.php`, and `resources/views/components/modal.blade.php`. Reuse current contracts; don't globally restyle all cards/headers to match this request study. Keep `@can('view', $req)` and `data-open-modal` on the existing detail controls. |
| Responsive styling | Inspected token/safeguard/modal rules in `public/css/ui.css` and request anatomy/overrides near line 2460 of `resources/views/layouts/base.blade.php`. Base-layout styles can override public CSS; current request metadata collapses through 767px and again below 400px. Prototype container queries are not production breakpoint approval. |
| Runtime owners | Inspected `public/js/ui.js` module markers, `public/js/pages/editor-tabs.js` tab contract, `public/js/pages/committee-request-details.js` file-viewer enhancement, and `public/js/uim-confirm.js` modal hooks. Preserve shared tab/focus/Escape/inert/scroll-lock ownership; do not introduce competing modal or file-access behavior. |
| Auth boundaries | Inspected `routes/web.php`: member DR/My Requests group uses auth, role:member and active.session; member CR group uses auth and active.session plus controller policies; admin queues use auth, role:admin and active.session. No role visibility or policy change is proposed. |

### Files actually inspected

Full documents or focused relevant source excerpts were read; this is not an
exhaustive audit of every file's unrelated logic.

- `AGENTS.md`; `docs/phase8-ui-progress.md`;
  `docs/phase8-client-corrections-report.md`; `docs/FRONTEND-CONVENTIONS.md`.
- This handoff and `prototypes/request-card-redesigns.html`.
- `graphify-analysis/graphify-out/graph.json` (queries and selected node metadata).
- All PHP, Blade, CSS and JS paths named in the integration table above.

### Fresh prototype verification

Installed `/usr/bin/chromium` launched headlessly through the installed Playwright
Node API, using only the standalone `file://` page. No application servers,
database, PHPUnit, migrations, cache clearing, builds, Git publication or
deployments were used.

- At 320/390/768/1024/1440px: all three refinements have two desktop and two mobile
  cards (12 new cards total); expanded details have two desktop and two mobile views.
- Desktop phone frames measure 390px; they shrink to fit the actual narrow page.
- No page horizontal overflow, internal card-content overflow or clipped icons
  detected. Long unbroken titles/values/descriptions with all disclosures open
  also passed every width.
- Keyboard disclosure toggling and visible focus checked; demo Open details
  feedback retained, with Escape dismissal. V2 links/buttons/summaries meet 44px
  minimum height. No duplicate IDs or JS console/page errors detected.
- Focused desktop/mobile screenshots reviewed for hierarchy and text overlap.
  This is not full WCAG conformance, screen-reader acceptance or real workflow QA.

Artifacts outside application source:

- `/tmp/opencode/structured-v2-desktop-full.png`
- `/tmp/opencode/structured-v2-mobile-390-full.png`
- `/tmp/opencode/structured-v2-a-1440.png`
- `/tmp/opencode/structured-v2-b-1440.png`
- `/tmp/opencode/structured-v2-c-1440.png`
- `/tmp/opencode/structured-v2-details-1440.png`
- `/tmp/opencode/structured-v2-comparison-1440.png`
- Matching focused `-390.png` images are also available.

### Remaining decisions and implementation boundary

1. Client selects a V2 refinement; V2-B is only the recommendation.
2. Approve overview grouping and collapsed provenance/recency behavior separately.
3. Real records may include offers, overdue flags, long stage names, dates,
   original imported answers/privacy evidence, attachments and officers absent
   from this sample. Preserve those conditional fields during any implementation;
   populated cross-role and edge-state coverage remains future approved work.
4. Full screen-reader/zoom/forced-colors/physical-device checks and production
   workflow coverage remain unverified. JS-free embedded copies are not provided.
5. If approved, scope presentation changes to the DR/CR card partials and overview
   sections plus narrowly scoped owning CSS. Preserve filters/table mode, IDs,
   tab/runtime ownership, escaped real values, policies and existing workflow actions.
   Do not replace production status derivation with hardcoded sample badges.
6. No backend/security acceptance is implied. Password and persisted assignment
   gates in the client-corrections report remain separate and incomplete.

Only the prototype HTML and this existing handoff were edited in the repository.
All unrelated dirty/untracked files were left alone. Stop for client review.

## Current State Summary

- Project: CHS SC · UIM, `/home/joed/docu_repo`.
- The client selected **Design 2 — Structured Information Grid** from the four-concept standalone prototype.
- Reference: [request-card-redesigns.html](request-card-redesigns.html), section `#design-2`.
- This handoff records the selected visual direction. **No Laravel implementation is authorized by the request for this file.**
- The earlier recommendation for Design 1 in the comparison page is superseded by the client's selection of Design 2. The comparison HTML has not been changed.

## Decisions Made

Use Design 2's information hierarchy, not merely its colors:

1. Distinct pale-green header containing request type, reference, and readable status badge.
2. Bold request title in the body.
3. Document request description in a compact labeled block.
4. Aligned, labeled metadata grid.
5. Visually separated action footer with “Open details”; committee requests also show the updated timestamp.

Retain forest-green actions, neutral surfaces, soft borders, modest corners, system fonts, and compact spacing. Status must remain understandable through text and icons, not color alone.

## Critical Files and Prototype Structure

- `prototypes/request-card-redesigns.html` — the only prototype deliverable; standalone embedded CSS and vanilla JavaScript.
- Selected section: `#design-2`.
- Shared card atoms: `.badge`, `.type-icon`, `.btn-open`.
- Selected card styles: `.d2-card`, `.d2-head`, `.d2-body`, `.d2-desc`, `.d2-grid`, `.d2-cell`, `.d2-foot`.
- Workflow variants: `.d2-card--dr` and `.d2-card--cr`.
- Embedded mobile variants are scoped with `.phone .d2-*`; these are prototype presentation rules, not production selectors to copy blindly.
- Desktop grid: four fields across for DR; three columns over two rows for CR. Mobile: two columns, wrapping values without truncation.

## Content and Workflow Boundaries

Preserve meaningful fields and keep the workflows separate. These are sample records, not production defaults.

### Document request

| Field | Sample value |
| --- | --- |
| Title | asdasdasdasd |
| Reference | DR-1 |
| Type | Document request |
| Category | General document access |
| Description | sdfsdfsdfsdfsdf |
| Requester | John Eduard De Villa |
| Submitted | Oct 12, 2026 |
| Direction | CFIM → CHEAR |
| Status | Declined |
| Action | Open details |

### Committee request

| Field | Sample value |
| --- | --- |
| Title | Budget request / reimbursement |
| Reference | CR-34 |
| Committee | CFIM |
| Category | Funds request |
| Source | Imported |
| Requester | sdfsdf |
| Submitted | Oct 16, 2026 |
| Assignment | Unassigned |
| Status | Submitted |
| Updated | 2 weeks ago |
| Action | Open details |

Do not interchange DR/CR identifiers, document access direction and committee assignment, or their approval/completion semantics. Do not invent business data or add workflow transitions.

## Verification Evidence

The preceding prototype session reported Chromium/Playwright verification using a `file://` URL:

- Four concepts, each with DR and CR cards in desktop and embedded mobile previews: 16 cards total.
- Embedded phone frames measured 390px wide on desktop.
- No page horizontal overflow at 320, 390, 768, 1024, and 1440px, including temporary long-content stress tests.
- Keyboard disclosure toggling, visible focus, and demo action feedback worked; no console errors were reported.
- Action targets measured at least 44px high.

Historical full-page screenshots, stored outside application source:

- Desktop: `/tmp/opencode/request-card-redesigns-desktop.png` (1440 × 6088).
- Mobile: `/tmp/opencode/request-card-redesigns-mobile-390.png` (390 × 11869).

These are prototype findings, not production acceptance or backend security verification. Temporary artifacts may not survive future sessions. This handoff does not claim a fresh browser run.

## Immediate Next Steps

1. Open the standalone HTML and inspect `#design-2`, including both DR and CR mobile cards.
2. Obtain explicit approval and scope for any Laravel implementation: affected pages, roles, and reuse boundaries.
3. Before authorized application work, read current `AGENTS.md`, `docs/phase8-ui-progress.md`, `docs/phase8-client-corrections-report.md`, and the applicable frontend contracts in `docs/FRONTEND-CONVENTIONS.md` §12.
4. Inspect the current owning templates and direct dependencies, then propose a narrowly scoped presentation change. Preserve real data bindings, policy checks, existing actions, and navigation behavior.
5. Verify only within the current repository rules and the separately approved test scope.

## Important Context and Safety

- The original task was design-only. No application implementation, database work, build, migration, deployment, or git operation was requested.
- “Open details” buttons in the prototype only display a non-destructive toast. They are not production workflow implementations.
- Browser chrome, sample badges, duplicate desktop/mobile cards, phone frames, and comparison content belong to the exploration page; do not add them to the application.
- The prior session observed substantial unrelated worktree changes. Preserve all existing work; do not reset, overwrite, or treat them as part of this prototype task.
- Preserve policies, validation, private document storage, approved-only sharing, and all existing security boundaries.
- Do not read credentials or private storage. Do not reset a test database or run database-backed PHPUnit without the required separate exact authorization and preflight.
- Presentation verification must not be treated as acceptance of password, assignment, or backend security gates.

## Pending Work / Approval Boundary

**Selected:** Design 2 — Structured Information Grid.

**Not started:** Laravel/Blade integration, production CSS/JS changes, workflow changes, or production QA.

Wait for explicit implementation instructions. The current request authorizes only this Markdown handoff in the same directory as the prototype.
