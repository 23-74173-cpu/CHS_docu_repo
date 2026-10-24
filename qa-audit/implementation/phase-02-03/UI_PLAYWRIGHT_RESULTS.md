# UI and Playwright Results — Phase 2–3

Date: 2026-10-24  
Environment: Playwright against the isolated `chs_uim_test` harness. Every suite
below booted its own loopback server and wiped/re-seeded the guarded test database.
No production or staging URL was used.

## Final Playwright results

| Suite | Checks | Result | Log |
| --- | ---: | --- | --- |
| `tests/browser/folder-dms.mjs` | 32 | PASS | `logs/folder-dms.log` |
| `tests/browser/document-workflow.mjs` | 43 | PASS | `logs/document-workflow.log` |
| `tests/browser/all-committee-workflow.mjs` | 155 | PASS | `logs/all-committee-workflow.log` |
| `tests/browser/uat-roles.mjs` | 261 | PASS | `logs/uat-roles.log` |
| `tests/browser/layout-audit.mjs` | 288 | PASS | `logs/layout-audit.log` |
| `tests/browser/portal-nav-smoke.mjs` | 13 | PASS | `logs/portal-nav-smoke.log` |
| `tests/browser/sidebar-breakpoint.mjs` | 59 | PASS | `logs/sidebar-breakpoint.log` |
| `tests/browser/loading-errors.mjs` | 75 | PASS | `logs/loading-errors.log` |
| **Total** | **926** | **0 failures** | |

## Folder DMS UI coverage

The folder suite covers:

- member private CFIM root and “All folders” view;
- folder creation with confirmation copy;
- stable folder-ID URL, breadcrumbs, and current-folder state;
- upload modal naming the destination folder;
- uploaded document appearing in the selected folder;
- document detail showing the current folder;
- document move confirmation and source/destination result;
- Council Shared grant creation, view-only listing, view-only create denial,
  manage grant, and shared folder creation;
- ungranted CHEAR member not discovering Council Shared or CFIM folders;
- responsive workspace at 320, 390, 768, and 1440 px with no horizontal overflow.

## Responsive evidence

Screenshots in `screenshots/`:

| File | Viewport |
| --- | --- |
| `member-folder-320.png` | 320 × 740 |
| `member-folder-390.png` | 390 × 844 |
| `member-folder-768.png` | 768 × 900 |
| `member-folder-1440.png` | 1440 × 900 |
| `member-shared-manage-1440.png` | 1440 × 900 |
| `admin-shared-grant-1440.png` | 1440 × 900 |

The folder workspace uses a sticky sidebar at desktop, a single-column layout below
900px, full-width folder cards below 640px, 44px navigation/control targets, and
wrap-safe text. The folder browser is collapsed behind a native disclosure when no
folder is selected so results stay above the fold.

## Accessibility and interaction checks

- Native `<details>/<summary>` for “Browse folders” and “Recent folder activity.”
- Breadcrumb `<nav aria-label="Breadcrumb">` with `aria-current="page"`.
- Folder links are keyboard focusable; focus-visible outlines are defined.
- Modal focus is not stolen from a user who has already moved into the dialog; this
  was found during document-workflow regression and fixed in `public/js/uim-confirm.js`.
- Reduced-motion behavior is covered by the loading/errors suite.
- The folder suite checks rendered layout and overflow; it is not a screen-reader
  audit.

## Not run / blocked

- `tests/browser/accessibility-responsive.mjs` and
  `tests/browser/responsive-layout.mjs` require `UAT_PASSWORD`. The password was not
  available without reading `.env.uat`, which this task forbids. They were not run.
- Because `npm run test:browser:full` includes those two suites, the full aggregate
  script was not run. The relevant individual suites above were run instead.
- Other existing Playwright suites not listed in the table were not re-run in the
  final Phase 2–3 pass; they do not exercise folder code. The listed suites cover
  documents, all committees, roles, layout, navigation, sidebar, and loading/errors.

## Transient harness notes

A few intermediate runs hit a loopback login/server startup timeout before any
check ran. The same code passed on rerun; final logs are clean. No product assertion
failed in those attempts.
