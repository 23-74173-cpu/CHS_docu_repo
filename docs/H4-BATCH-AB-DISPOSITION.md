# H4 Batch A review / Batch B convenience

21 November 2026. Bounded source and zero-network fixture work; no authenticated
acceptance, database operation, push or deployment. Production remains NO-GO.
The implementation evidence below predates the separately owner-authorized local
checkpoint consolidation; that authorization does not extend to H5 or deployment.

## Execution plan

- [x] Read requested baseline and inspect existing diffs; preserve dashboard parity,
  receipt whitespace, presentation files and graph artifacts as pre-existing work.
- [x] Review only requested Batch A capabilities and direct shared owners.
- [x] Implement missing low-risk assistance and reusable convenience patterns.
- [x] Focused source/browser/accessibility checks, syntax, external no-dotenv build.
- [x] Review diff and update status/checkpoint with exact limitations.

## Confirmed review corrections

The pre-existing member help popover is not a centralized help center or a role
quick-start guide. Generic print rules have no guide content. Task-board copy
incorrectly suggests all items follow one review/approval/fulfillment sequence.
The existing institutional watermark is implemented in workspace-reference.css;
the audit's claim that it was missing is incorrect. Loading labels were supplied
at four call sites, but their spinner classes have no styling. Password visibility
is not Caps Lock detection. An activity trail/roster is not handover documentation.

## Capability register

`IMPLEMENTED` means authored source with the focused offline evidence below, **not**
authenticated runtime acceptance. `EXISTING` identifies retained prior source.

| Capability | Disposition | Evidence / limitation |
|---|---|---|
| Ambient gradient | EXISTING | Prior Batch A `workspace-reference.css` tint retained; no animated background. Portal only. |
| Institutional watermark | EXISTING | Existing fixed council seal in both shells; workspace fixture confirms geometry/scrolling. Intentionally suppressed on phones. |
| Branded loader | IMPLEMENTED | `ui/lazy-section`, `convenience.css`: existing seal with transform ring, skeletons retained; static ring under reduced motion. No fake percentage. |
| Context loading messages | IMPLEMENTED | Existing four labels retained; shared default derives from the section label. No extra request or delay. |
| Central help center | IMPLEMENTED | One base-layout `x-help-center`, shared navigation button; existing modal owner, not a dashboard popover. |
| Role onboarding | IMPLEMENTED | Member/admin/executive quick-start sections, no first-login flags or onboarding persistence. Member assignment remains authoritative. |
| Glossary | IMPLEMENTED | Native disclosure/definition list in central guide; separate workflows, no fictional fulfillment path. |
| Printable quick-start | IMPLEMENTED | Actual guide content plus functioning scoped Print control; not just print CSS. Closed disclosures expand in print clone. |
| Context assistance | IMPLEMENTED | Corrected task/dashboard explanations; folder, upload, filename and download help. Not a whole-site copy sweep. |
| Officer handover | IMPLEMENTED | Explicit preparation steps in central guide; no automated ownership or credential transfer. |
| Council transition checklist | IMPLEMENTED | Actual checklist covers outstanding work, expiry, admin assignment review and incoming-account checks; no certification claim. |
| Character counters | IMPLEMENTED | Reusable opt-in helper on upload, folder and committee/guest/document detail text fields/notes; no password counters, no site-wide claim. UTF-16 count matches native maxlength. |
| Labels/examples/required/optional | IMPLEMENTED | Existing visible labels retained; request/upload guidance, date/link examples and explicit attachment limits added; linked server errors preserved. |
| Mobile input modes | IMPLEMENTED | Login email, request decimal amount and URL; existing native types remain. Real phone keyboard not verified. |
| Expandable textareas | IMPLEMENTED | Vertical resizing in opted-in request/upload/detail containers; no value persistence or automatic layout loop. |
| File selection summaries | IMPLEMENTED | Shared supporting-attachment count/name/size; existing dropzone reports real count/first filename and handles oversized/multiple selections. No upload replay change. |
| Upload format/size guidance | IMPLEMENTED | Existing document config-driven hints retained; committee attachment formats/10 MB match StoreCommitteeRequest's 10240 KB rule. Server still validates. |
| Caps Lock | IMPLEMENTED | Real keydown/keyup `getModifierState('CapsLock')`, blur clearing and password-wrapper-safe hint. No authentication/session policy changes. |
| Copy references/tracking | IMPLEMENTED | Escaped `x-ui.copy-reference` for existing committee/guest references and guest tracking numbers; keyboard/native Clipboard API, explicit denial/unavailable fallback. Secure-context permission still browser-controlled. |
| Human expiry / PHT | IMPLEMENTED | `x-ui.expiry` for document shares and guest delivery grants; exact PHT + relative date; revoked/active labels retained. Committee detail timestamps use PHT; UTC persistence untouched. Other historical screens not normalized. |
| Mobile download guidance | IMPLEMENTED | Document information disclosure and guide; existing private downloads untouched. Real viewer/device behavior unverified. |
| Full filenames | IMPLEMENTED | Native keyboard/touch disclosure in Document Information, full wrapping original filename; existing card information buttons retained. |
| Folder naming / consequences | IMPLEMENTED | Distinct-name examples and folder≠file-access help; existing confirmations retained. No sibling-policy or workflow change. |
| Print request summaries | IMPLEMENTED | Curated committee status/reference/date snapshot and guest summary from already-authorized data. Does not print full page, forms, secrets, signed links or imply completion. |
| Print tracking receipts | IMPLEMENTED | Guest details say “Print recorded receipt” **only** when `fulfilled_at` exists; otherwise “Print tracking summary”. No guest-facing new data route. |
| Recovery expansion / saved drafts | DEFERRED | Batch C/D design/approval required; existing session-backed scope left untouched. |
| Automatic handover / reminders / session extension | DEFERRED | Requires backend policy, workflow or notification decisions, outside A/B. |
| Authenticated runtime acceptance | BLOCKED | Requires independently authorized H5 target/role execution; no live DB operation authorized here. |
| Manual AT / device downloads / physical printing | UNVERIFIED | Synthetic keyboard/axe/print-media evidence does not establish NVDA/VoiceOver, real mobile viewer or printer behavior. |

## Verification and failure history

- Initial convenience fixture failed on absent module as expected before implementation.
- Fixture auth stubs initially failed Laravel 13's typed Auth Factory contract; corrected
  only the vendor-only fixture, not production authentication.
- Clipboard fixture exposed focus loss from disabling the copy button; runtime now uses
  a one-at-a-time WeakSet/busy marker without removing keyboard focus.
- Existing source guards rejected an attachment error-link spelling change and Batch A's
  screen-skin print `!important` rules. Existing guards were not weakened: preserve the
  original error-link branch and move print rules into the shared print stylesheet.
- **PASS: 47 focused Node source/unit checks**, zero failures/skips: new
  `h4-batch-ab-source` plus existing upload-no-replay, H4 pagination/placement,
  inline-slot, modal-reference, dashboard-refinements, B5 public contact,
  Documents workspace and workspace-reference guards.
- **PASS: pure PHPUnit `H4ConvenienceBladeTest`**, 2 tests / 9 assertions via
  `vendor/bin/phpunit --no-configuration --bootstrap vendor/autoload.php
  tests/Unit/H4ConvenienceBladeTest.php`. Tests escaped hostile reference data,
  future/past/null expiry, exact PHT and preservation of source timezone.
- **PASS: new Chromium fixtures** `h4-convenience.mjs`, `h4-help-center.mjs`,
  `h4-upload-selection.mjs`. Three stub roles × 320/390/768/1440 help layouts;
  real shared modal keyboard/inert/return, glossary/checklist, print cloning and
  closed-disclosure inclusion. Convenience coverage: counter/reset, Caps Lock/blur,
  selected-file/reset, keyboard clipboard success/denial/unavailable, print cleanup
  and unavailable printing, normal/reduced ring motion, lifecycle idempotence and
  no password counter after visibility-toggle/destroy/re-init.
  Actual existing seal asset inspected and rendered in-memory, no placeholder logo.
  Upload coverage includes chooser, size/count, oversized and multiple-drop cases.
  Zero application/network requests in these fixtures; scoped axe reports no violations.
- **PASS: affected existing Chromium fixtures** `h4-overlay-isolation.mjs`,
  `h4-scroll-discovery.mjs`, `mobile-bottom-sheets.mjs`, `dashboard-card-parity.mjs`,
  `documents-cards-offline.mjs`, `workspace-reference-offline.mjs`,
  `dashboard-refinements.mjs`, `h4-upload-focus.mjs`. No comprehensive re-audit.
- **PASS: 18 Blade bodies compiled/parsed** using vendor-only compiler, no app boot
  or component-tag expansion; helper body actually rendered with stub Auth Factory.
  Seven JS files pass `node --check`; PHP fixture passes `php -l`; Pint dirty test
  and `git diff --check` pass. Existing tests were not weakened or deleted.
- **PASS: production asset build** `npm run build -- --config
  /tmp/opencode/h4-ab.vite.config.mjs`, original Vite config with external no-dotenv
  `envDir`, `publicDir:false` and external `/tmp/opencode/h4-ab-build` output.
  Existing optional fontaine fallback warning remains; no dependency added. Static
  public JS/CSS is not bundled by these Vite entries and is tested directly above.
- Screenshots `/tmp/opencode/h4-ab-help-{320,1440}.png` inspected for bounded,
  readable guide presentation; synthetic shells/native fallback fonts only.
- Required graph query failed because configured graph JSON is absent. No graph
  regeneration, historical archive scan or private/environment inspection occurred.
- **NOT VERIFIED:** authenticated component/data/permission rendering, actual
  MariaDB behavior, real clipboard permissions/device keyboards/download viewers,
  browser print dialogs/physical output, manual AT/zoom and all-screen WCAG conformance.
  These remain H5/owner acceptance, not established by source or fixture checks.

## Files and preserved ownership

- New shared implementation: `public/js/pages/convenience.js`,
  `public/css/convenience.css`, `components/help-center.blade.php`,
  `components/ui/{copy-reference,expiry}.blade.php`.
- Integration/presentation: `public/js/{ui.js,pages/upload.js}`;
  `resources/views/{layouts/base,components/sidebar-content,components/ui/lazy-section,
  auth/login,member/dashboard,member/tasks,member/committee-request-form,
  documents/_upload-modal,documents/_folder-modals,documents/_detail-modal,
  committee-requests/_details,guest-requests/_details,uim-alternative}.blade.php`;
  Batch A print baseline moved from `workspace-reference.css` to `convenience.css`.
- New focused tests: `tests/Unit/H4ConvenienceBladeTest.php`,
  `tests/browser/h4-{batch-ab-source.test,convenience,help-center,upload-selection}.mjs`,
  `tests/browser/h4-render-help.php`.
- Status/guide updates: this register, expanded audit correction notice, expanded plan,
  `PROJECT_STATUS.md`, `CURRENT_CHECKPOINT.md`, `AGENTS.md`, `docs/agents/frontend.md`.
- Prior admin dashboard/stat-card/parity test work, member Documents loading label,
  receipt whitespace, usability audit, task brief, presentation directory, feature
  inventory and generated graph artifacts remain preserved outside the A/B checkpoint.

## Local checkpoint consolidation

The owner's explicit follow-up authorizes a selective local commit of this A/B
implementation, tests and related documentation; it supersedes the earlier lack of
automatic commit authorization for this scope only. No application code changed
during consolidation. Existing implementation verification is reused, subject to
the index-only checks recorded below.

Excluded from the checkpoint: admin dashboard/stat-card changes and their parity/
refinements tests; member Documents loading-label change; guest receipt whitespace;
usability-audit follow-up; feature inventory; task brief; presentation materials;
Graphify/generated output; external build/screenshots/private evidence and secrets.
In shared CSS, checkpoint/status and frontend guidance, only A/B hunks are staged;
dashboard parity hunks remain in the working tree. The original 47-check/full
fixture evidence used the combined working tree, including those excluded changes,
and must not be presented as an isolated-checkpoint dashboard acceptance claim.

Index-only snapshot `/tmp/opencode/h4-ab-index-zl7mnzau` passed 12 focused Node
checks (A/B source + upload-no-replay), the three new Chromium fixtures and pure
PHPUnit (2 tests / 9 assertions), without excluded dashboard changes. Dependencies
were copied only from explicit public/source paths in the index; existing installed
vendor/node modules were reused, with no app boot, environment/private-data copy or
database operation. Application/test bytes are unchanged from implementation evidence;
the existing production build, syntax and Pint results are reused. Consolidation
corrected six trailing spaces in the newly tracked plan; no application edit.
The staged diff and path inventory were reviewed for scope and credential exposure;
no credentials, private files, generated assets or backend changes are included.

## Decisions / gates

Owner review of guide wording and presentation is still required; no institutional
handover approval or completed council transition is inferred. Separately authorize
H5 authenticated rendering, manual AT/mobile/print acceptance and any C/D backend
capability. No dependency authorizes Batches C–E, a migration, new endpoint, storage
change, session extension, credential transfer, notification send or replay.
