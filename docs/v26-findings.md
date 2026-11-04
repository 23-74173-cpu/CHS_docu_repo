# V26 source map and findings

For the later source/cascade investigation and measured fidelity correction, read
`v26-visual-fidelity-report.md`. It supersedes the initial KPI/typography choices
below. The user explicitly approved V26 KPI wrapping and visible mobile icons.

**Current scope:** the user subsequently deferred Documents. Its V26 changes have
been reversed; the Documents entries below are historical mapping only. Shared
V26 styles exclude the workspace shell. See the implementation report's correction.

The root prototype is a visual reference, not a backend contract. Its final V26
script adds duplicate below-heading filter triggers and mock committee/filter
values; those are explicitly excluded by the implementation prompt. Its Quick
Actions launcher, fake notifications/actions, demo identities and password/upload
rules are not application specifications.

| Prototype | Existing source | Intended adaptation |
| --- | --- | --- |
| Sidebar/topbar/drawer | `components/app-shell`, `components/topbar`, `layouts/base`, `public/js/sidebar.js` | Preserve 1024px boundary and role-filtered links; desktop text/mobile logo; omit launcher |
| Page title/help | `components/page-header`, `components/ui/info-popover` | Keep title/help together on mobile and actions on separate row when necessary |
| Navbar filter panel | `components/ui/filter-card`, `public/js/pages/filter-toggle.js`, app-shell mounting | Reuse real forms; bounded anchored popover, close/Escape/outside click; no duplicate trigger |
| Dashboard reporting | `admin/dashboard`, `pages/dashboard-workload.js` | Keep reporting dates and client-side visible committees in existing one panel |
| Analytics | `admin/analytics`, `ui/stat-grid`, `ui/stat-card`, base styles | White bordered surfaces and single-column phone charts; retain five tabs/data tables |
| Request cards | `committee-requests/_card`, `requests/_card`, `guest-requests/_card` | Preserve structured horizontal cards, metadata, policy gates and list-view engine |
| People/access | `admin/members`, `guest-requests/roster`, `admin/administrators`, `admin/committees` | Preserve real actions; concise access details disclosure on phones |
| Profile | `member/profile` | Preserve member editing/admin read-only; shared neutral surfaces |
| Notifications | `notifications/index`, topbar bell | Retain real All/Unread/Read content tabs, no unrelated filter |
| Documents | `documents/_folder-browser`, `_folder-nav`, `_card`, `_detail-modal`, `pages/document-filter.js` | Keep separate workspace, 899/900/901 behavior and independent folder/file dialogs |
| Dialogs | `components/modal`, `confirm-modal`, `public/js/uim-confirm.js` | Reuse focus/stack/lock runtime; no copied prototype overlay engine |

All application source references above are under `resources/views/` unless
specified otherwise. Shared tokens live in `public/css/ui.css`; base layout
currently provides later portal CSS that must be considered for specificity.

## Existing differences to preserve
- KPI rows stay one horizontally scrollable row with per-metric info.
- Analytics committee filtering is single-select.
- Ordinary member file information uses native disclosures; operational users
  retain tabs. Do not silently replace that approved distinction.
- Assignment removal/password enforcement gaps from Phase 8 remain outside UI scope.
- Existing Quick Actions is mounted by app-shell; remove the mount, not the
  authorized page toolbars or backend actions.
