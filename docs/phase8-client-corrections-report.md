# Phase 8 client visual corrections — partial implementation report

3 November 2026. Branch `redesign`. **Not full Phase 8 acceptance.**

## Outcome by batch

### A — implemented; focused browser verification passed

- Shared page-header spacing/divider now applies to both layouts; Dashboard-prefixed
  breadcrumbs are suppressed. Meaningful committee-edit and folder paths remain.
- Shared topbar replaces section/page duplication with the existing CHS logo/brand
  linked to the layout's dashboard route. Sidebar brand is also a dashboard link.
  Notifications, account display and role-filtered navigation are retained.
- Member dashboard has a stable Dashboard heading, not a time-dependent greeting.
- Confirmation context defaults empty; the public landing consumer no longer injects
  council branding into the footer. Cancel, action titles and consequences remain.
- Redundant Close details footers removed from three request templates; committee
  record privacy/reference footer remains. Existing X/Escape/focus runtime unchanged.

### B — presentation improved; assignment/password requirements incomplete

- Committee, document and legacy request cards lead with purpose/title and status;
  references/routing/requester/date remain secondary, under existing policy gates.
- Committee overview now groups requester/contact, dates, officers and decision/
  completion. Long form IDs/provenance moved to a secondary disclosure; submitted
  answers/privacy evidence, attachments, workflow and activity remain available.
- Document-request overview has an explicit summary section. Further grouping of
  its operational content can be reviewed independently; it was not broadly redesigned.
- Member dashboard identity is more compact; empty responsibility state uses the
  existing small variant. Existing admin metrics/queues were inspected and retained.
- Member account table/cards reuse `x-member-assignment-list`; excess assignments
  use a native disclosure rather than a tooltip-only +N. Name, email, assignments
  and Edit are retained. Existing profile-specific cards are retained.
- **B3 not fixed:** browser reproduced the last-row no-op and duplicate field IDs
  after add/remove/add. Persistence synchronizes omitted assignments to inactive;
  changing removal semantics must be tested together with the password requirement.
  No member form was submitted and no assignment was removed in the database.
- **B4 not implemented:** route inventory, classification questions, fail-closed
  password design and required tests are in
  [the security scope note](phase8-destructive-password-scope.md). Existing destructive
  routes still do not enforce the new password requirement. Do not present these
  visual changes as satisfying that security requirement.

### C — implemented; focused workspace regressions passed

- Workspace UIM navigation is a compact left drawer using the existing role-filtered
  destinations and shared modal runtime. Locations remains a separate labeled
  toolbar button below 900px, not a competing hamburger.
- Reproduced the uncovered right strip: 380px modal in a 390px viewport. A browser-only
  probe isolated reserved scrollbar gutter as the cause. Open-state gutter is now
  released; runtime compensates actual released width. No arbitrary viewport-width hack.
- Removed history arrow controls, sidebar search, recent folder activity display and
  standalone Folder actions panel. Archive/delete forms moved to Location actions
  with their original conditions, routes, CSRF and confirmation. Audit records remain.
- Main toolbar search remains available. Redundant visible total count removed;
  screen-reader count/status hooks remain, including dynamically empty results.
- Ordinary member document details use an overview plus native secondary disclosures;
  members with review/decision authority and admins retain operational tabs.
  `x-document-info-section` avoids duplicating section contents. Editing is disclosed
  separately; approval/status/owner/dates/access and authorized history remain.
- Versions now lead with current version, then history cards/downloads and a separate
  controlled-revision upload area. Current/previous/unapproved/legacy labels derive
  from existing records; no version, approval, binary or hash mutation occurred.
- Visible 44px tile action menus sit below names/icons. Menus are viewport-positioned
  and keyboard-operable, including arrows/Home/End/Escape. Nested controls no longer
  trigger the tile's Enter handler. File icons do not shrink/clip into labels.
- Desktop Locations retains independent scrolling from 901px. Exactly 900px keeps
  inline disclosure; through 899px uses the separate Locations drawer.

### D — implemented; focused browser verification passed

- Removed the member-only repeated identity/workspace hero from Profile. Name/email
  editing, committee assignments, photo controls and password/security remain.
- Administrator profile identity/read-only information remains; no self-edit policy change.

## Files changed in this correction round

Existing dirty files were edited in place, not reverted. Other dirty/untracked work
(including the subsequently appearing request-card prototype) was left alone.

| Area | Paths |
| --- | --- |
| Shared shell | `resources/views/components/{page-header,topbar,app-shell,confirm-modal}.blade.php` |
| New presentation components | `resources/views/components/document-info-section.blade.php`, `resources/views/components/member-assignment-list.blade.php` |
| Requests | `resources/views/committee-requests/{_card,_details}.blade.php`, `resources/views/requests/{_card,_detail-modal}.blade.php`, `resources/views/guest-requests/{_card,_results}.blade.php` |
| Documents | `resources/views/documents/{_card,_detail-modal,_folder-browser,_folder-nav,_list-row,_results}.blade.php` |
| Dashboard/profile/accounts | `resources/views/member/{dashboard,profile}.blade.php`, `resources/views/admin/members.blade.php` |
| Shared styles/public consumer | `resources/views/layouts/base.blade.php`, `public/css/ui.css`, `resources/views/uim-alternative.blade.php` |
| Existing JS owners | `public/js/uim-confirm.js`, `public/js/pages/{document-filter,editor-tabs}.js` |
| Documentation | `AGENTS.md`, `docs/agents/frontend.md`, `docs/FRONTEND-CONVENTIONS.md`, `docs/phase8-ui-progress.md`, this report, `docs/phase8-client-corrections-plan.md`, `docs/phase8-destructive-password-scope.md` |

Reused `x-page-header`, `x-brand-logo`, `x-avatar`, `x-ui.card`, `x-ui.empty-state`,
`x-ui.status-badge`, `x-ui.button`, `x-modal`, shared confirmation and tab engines.
No controller, policy, validation, route or persistence changes in this round.

## Browser evidence actually obtained

Existing server **127.0.0.1:8000**, existing `/usr/bin/chromium`, Playwright CLI.
Fresh isolated contexts and visible local demo login buttons; only normal auth/
session writes. No new server, seeds, fixture records or content-changing submits.
Before member Documents navigation, read-only queries confirmed existing personal roots.

Widths: **390 / 768 / 899 / 900 / 901 / 1024 / 1440px**.

| Role | Evidence and limits |
| --- | --- |
| CFIM Member | Dashboard/profile/notifications/Documents, request details available in committee queue, drawers, file menu/Versions, touch and DOM-only long filename checks |
| CFIM Facilitating Officer | Same primary route/width matrix; operational document tabs retained; committee details and desktop/mobile rail regression |
| President | Dashboard/profile/notifications and authorized visible navigation; document-request details. Documents returns policy-expected 403; no bypass |
| Adviser | Dashboard/profile/notifications/Documents, member management, document/committee/legacy request-page dialogs, drawer/rail/menu/Versions |
| Legacy Admin | Same primary workspace/admin checks; assignment defect reproduced locally without submission |
| CFIM/CHEAR/CADS Project Heads; Cross-committee member | Dashboard/profile/notifications at seven widths; no page exceptions. Documents deliberately not visited: missing personal root would cause an unauthorized content write |
| VP Internal / VP External | Dashboard/profile/notifications at seven widths; correct dashboard brand destinations, no page exceptions. No Documents interaction claimed |

- Initial primary matrix: 133 successful route/width checks; President Documents 403.
  Another 39 role-visible navigation visits checked at seven widths. Eleven
  request-page dialogs (including creation dialogs) checked for Escape/focus;
  later seven actual request-detail dialogs checked at seven widths.
- Member document-request/My Requests and President committee-request detail fixtures
  were absent. Empty-state rendering is not proof of populated-card behavior.
- Workspace drawer coverage/right-edge hit-testing and focus/lock checks: four
  authorized role groups × seven widths. File menus and Versions: same 28 combinations.
- Desktop rails: four roles × 901/1024/1440 at 500px height. Member rail 392px client /
  556px content; admin 440px / 822px. Wheel reached lower content, no inner competing
  scroller. Resize 899→900→901 released locks and restored intended layout.
- DOM-only long filename (no stored rename): all seven widths, icon/name/action
  bounding boxes did not overlap; touch actions remained visible. Not a real stored
  long-filename or large-dataset test.
- Final post-change route matrix checked dashboard/profile/Documents plus authorized
  member management at seven widths; no page horizontal overflow or page exceptions.

### Accessibility

- Keyboard Enter, menu arrows/Home/End, dialog Escape, drawer focus trap, opener
  restoration, right-edge backdrop hit testing, close button and scroll unlock checked.
- Reduced-motion emulation checked. Native disclosures keep secondary data keyboard
  accessible. File actions use 44px targets and do not depend on hover.
- axe WCAG 2 A/AA + 2.1 AA at 390px: final dashboard/profile/Documents and authorized
  member management, plus workspace navigation and Versions dialogs, returned **zero
  automated violations** for the five primary role groups where authorized. One
  toolbar `aria-label` issue was found, given `role=group`, and the matrix rerun.
- axe injection used browser-only CSP bypass; functional matrices also ran with normal
  CSP. This is not full WCAG conformance or screen-reader/manual zoom acceptance.
- Login console has an existing blocked inline-script CSP report. No policy was
  weakened to hide it; fixing that unrelated login script remains pending.

### Artifacts (local, ephemeral, not committed)

- Before dashboards: `/tmp/opencode/uim-client-before-{0..4}.png`.
- Before drawers: `/tmp/opencode/uim-client-before-C-{nav,locations}.png`.
- After: `/tmp/opencode/uim-client-after-{A,B,C,D}-*.png`.
- Final primary pages: `/tmp/opencode/uim-client-final-*.png`.
- Final mobile corrections: `/tmp/opencode/uim-client-after-C-0-{locations,versions}-mobile-final.png`.
- Assignment reproduction: `/tmp/opencode/uim-client-B3-reproduction-no-submit.png`.
- Long-name probe: `/tmp/opencode/uim-client-long-filename-dom-only.png`.

Before coverage is limited to the named captures, not every changed route/dialog.
Screenshots may contain existing application records; keep them local/private.

## Static/build checks and blocked tests

- Scoped Pint **check mode**, not global dirty formatting, passed on changed Blade
  files; unrelated dirty PHP files were not formatted.
- All 23 changed Blade templates compiled and PHP-parsed in memory; no view-cache rebuild/clear.
- `node --check` on all three changed JS owners passed.
- `git diff --check` passed at verification checkpoints.
- `npm run build` passed. Existing optional `fontaine` warning remains; no dependency
  installed. Direct public CSS/JS changes do not depend on Vite publication.
- **No PHPUnit executed.** Runner-level migrate:fresh requires a separate exact
  selection/reset approval and full identity/grants/config/lock preflight. No reset,
  migration, destructive browser operation or uncontrolled fixture was attempted.

## Remaining defects, gates and business decisions

1. B3 persisted assignment removal and index collisions remain unfixed pending the
   guarded persistence/password test plan. Do not remove a persisted row silently.
2. B4 password verification is not enforced. Before implementation, settle whether
   reversible folder archive, organizational placement removal and scope reduction
   require password; define the safe re-auth path for accounts without local passwords.
3. Broad card aesthetics and long operational document-request content still need
   client sign-off. No business data or useful admin dashboard metric was removed.
4. Populated My Requests, cross-role populated queues, more-than-three assignments,
   pending/multi-version revisions, large datasets and Project Head Documents need
   separately approved fixtures/test coverage. Existing legacy version was exercised.
5. Full screen-reader, 200% zoom, forced colors, physical devices and other browsers
   remain unverified. Login CSP console issue remains open.
6. No fresh guarded suite or remote CI result. Existing staging/production blockers
   in the handoff remain unchanged. No Git stage/commit/push or deployment performed.

## Final manual acceptance checklist

- [ ] Client approves consistent header/divider, brand dashboard link and role actions.
- [ ] Confirm meaningful folder/edit paths remain and redundant topbar paths are gone.
- [ ] Review request title/status hierarchy and compact grouped metadata.
- [ ] Confirm imported answers, privacy evidence, attachments and audit tabs are accessible.
- [ ] Approve distinct UIM navigation and labeled Locations at mobile widths.
- [ ] Check full backdrop, X/Escape/backdrop dismissal and keyboard focus restoration.
- [ ] Check 899/900/901 transitions and desktop independent Locations wheel scrolling.
- [ ] Review touch/keyboard file actions, filename wrapping and Versions hierarchy.
- [ ] Review concise member profile; verify administrator profile remains read-only.
- [ ] Authorize exact isolated test/reset scope before B3/B4 implementation/verification.
- [ ] Verify wrong/missing/correct actor password, Google-only fail-closed handling,
      no-flash/no-log, unchanged records on failure, audit retention and duplicate submit.
- [ ] Complete missing fixture/accessibility coverage, then repeat client acceptance.

**Release decision: partial visual corrections only; full Phase 8 acceptance withheld.**
