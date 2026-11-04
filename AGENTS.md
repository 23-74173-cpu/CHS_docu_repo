# CHS SC / UIM Agent Guide

## Efficiency

- Do the minimum needed; keep replies brief and say what changed and where.
- Do not run builds, full suites, or linters unless the task tier requires them or the user says `verify`. `skip checks` disables checks.
- Do not refactor unrelated code. Read only requested files and direct imports; use targeted grep/glob, not broad sibling/directory scans. Activate a skill only when clearly needed.

### Verification tiers

- **Small** (UI/CSS/copy, single-component fixes, config): make the change and stop. No Pint, tests, browser checks, or builds; at most a cheap syntax/type check on the changed file.
- **Medium** (new logic, backend changes, multi-file edits): `vendor/bin/pint --dirty` and only related tests (file path or `--filter`). No full suite or build.
- **Large** (new features, migrations, auth/permission changes, or user-requested full verification): Pint, focused tests, browser check, and `npm run build`.

## Project

Laravel 13 / PHP 8.5, MySQL, Blade + Vite, Tailwind 4. Public CMS landing page, member portal, admin portal; one `web` session guard (`App\Models\User`), one browser session per account, Google sign-in via Socialite. Deep references: `docs/agents/` (`directory-and-behavior.md`, `roles-and-policies.md`, `frontend.md`, `qa-and-commands.md`, `security-and-gotchas.md`).

For Phase 8 continuation, read [the current handoff](docs/phase8-ui-progress.md) before implementation or QA. It records verified scope, remaining gaps, Oracle staging/production blockers and the next approval boundaries; component contracts remain in `docs/FRONTEND-CONVENTIONS.md` §12.
Client visual corrections and their remaining password/assignment gates are recorded in `docs/phase8-client-corrections-report.md`; do not treat presentation verification as backend security acceptance.

## Safety — preserve these invariants

- Never read, print, commit, or paste `.env`, credentials, private storage, database dumps, or generated UAT passwords.
- Documents use private `documents` storage and policy-checked streaming, never public URLs; only `approved` documents may be shared.
- Migrations are additive; never edit an applied migration. Never weaken/delete tests, policies, validation, throttles, or security checks. Authorization is enforced by policies / `@can`; sidebar visibility is not authorization.
- Do not use `git reset --hard`, `git checkout --`, or destructive cleanup. Preserve existing worktree changes. Do not add dependencies or top-level directories without approval.
- Unknown or missing committee keys fail closed. If a request conflicts with policy, migration, test, or security invariants, stop and ask.

## Conventions

- For backend changes, identify the route family/auth boundary in `routes/web.php`; put reusable validation in Form Requests, enforce authorization in policies, and scope before `findOrFail` when 404 behavior is expected.
- Keep controllers thin: multi-write transitions, locks, notifications, storage cleanup, and activity belong in the owning service. Update model fillable/casts/relations and factories as needed.
- Validate upload extension, detected MIME, and size; store privately and retain policy-checked streaming. Prefer existing Blade primitives; add `public/js/pages/*.js` only when server HTML cannot provide the interaction; pass config via `data-*`.
- Create Laravel files with `php artisan make:* --no-interaction` (`make:class` for generic classes). Prefer named routes, factories (most tests are Feature), explicit PHP types, curly braces, constructor property promotion, and PHPDoc array shapes.
- Confirm package versions and consult version-specific docs before relying on unfamiliar APIs. Use read-only Boost DB queries, not destructive Tinker. If `.ai/rules/` exists, read its index and matching rules before editing. Mark unverifiable facts `TODO: verify`.

## Repo-specific notes

- Committee identity comes from `config/committees.php` through `App\Services\CommitteeRegistry`: three stable keys (`cfim`, `chear`, `cads`) and seven synthetic `demo-*` slots. Demo entries load only when `committees.allow_demo` is true (local/testing default, false in production) and must stay labelled `DEMO / UNVERIFIED`. Unknown or demo-disabled keys fail closed.
- `AllCommitteeActivationTest` and `tests/browser/all-committee-workflow.mjs` cover all ten slots. The browser harness wipes `chs_uim_test`; reseed UAT with `php scripts/uat.php seed`, which runs both UAT seeders. Never run `DemoCommitteeSeeder` outside guarded testing.
- Folders are virtual `folders` rows; `documents.folder_id` is only an organizational pointer. Committee roots are private, Council Shared needs an explicit unexpired grant, and folder grants never imply document access. Moves are same-scope and change only `folder_id` plus move audit; owner, status, shares, binary path/hash, and history must not change. `FolderDmsTest` and `tests/browser/folder-dms.mjs` guard this.
- Sibling uniqueness is database-enforced by `folders_sibling_key_unique` on virtual `folders.sibling_key` (SHA-256 of scope, committee key|'', root owner key|0, parent id|0, name; NULL for archived rows), added by migration `2026_10_30_001000`. `FolderService::assertUniqueSibling` mirrors it (archived siblings allow name reuse; restore validates conflicts). Guarded by `PersonalFolderTest` + raw-SQL probes. Archived personal folders cannot be restored under current `FolderAccess::canManage` policy (client decision pending).
- Guest timestamps render `Asia/Manila`/PHT; persistence and `config('app.timezone')` remain UTC.
- Shared tokens are in `public/css/ui.css` and `layouts/base.blade.php`; portal-only `public/css/v26.css` loads after the legacy inline rules and is filemtime-versioned. It is excluded from Documents. Reuse `x-page-header`, `x-ui.card`, `x-ui.filter-card`, `x-ui.stat-grid`, `x-ui.stat-card`, `x-ui.info-popover`, `x-ui.status-badge`, `x-ui.empty-state`, `x-modal`, `x-avatar`, and `x-app-shell`. The user explicitly approved V26 connected responsive KPI grids and visible mobile icons, superseding the earlier one-row contract. Keep an info explanation per metric; chart explanations remain in card info/help. `v26-visual-parity.mjs` and `metrics-popovers.mjs` enforce the new layout.
- The selected-three reference supersedes portal headers with Editorial Stack (`x-page-header`, configurable crumbs/icon/info), login with Institutional, and logout only with Focused. Subsequent client corrections require neutral charcoal modal backdrops, white autofilled login fields and test-user buttons only in local/testing with `demo.shortcuts === true` (never production). `public/css/selected-reworks.css` loads last except for Documents V2; `uim-confirm.js` retains native CSRF form submission and owns focus/ESC. Documents keeps its header/workspace. `selected-reworks-source.test.mjs` and opt-in `selected-reworks.mjs` enforce this; see `docs/selected-three-reworks-report.md` for verification limits.
- Latest header correction removes portal breadcrumbs and decorative corner icons: keep title/subtitle/help, not a fixed-height empty stack. Member/roster card views use shared person-card styling, two columns above 720px and one below; table view/actions stay intact. Workload controls align right; the duplicate workload date pill was removed, with the period still in help and filters. Source guards live in `selected-reworks-source.test.mjs`.
- Text uses `overflow-wrap:break-word`; `anywhere` is reserved for unbreakable tokens (`.document-mime`, filenames, `.cr-token`, mail/contact links); `FrontendConventionsTest` enforces this.
- Portal surfaces stay neutral (no brown/tan). `public/js/uim-confirm.js` owns modal focus/ESC/trap/scroll-lock; `public/js/pages/editor-tabs.js` owns ARIA tabs. Honor reduced motion; targets ≥44px.
- Documents pages only use the workspace shell: its UIM navigation dialog and the portal sidebar both render `x-sidebar-content` with role-filtered layout sections and shared `public/css/sidebar.css`; the modal runtime still owns drawer focus/ESC. This sidebar reuse is navigation-only; Documents V2 owns file-manager presentation. `portal-nav.js` forces full navigation across shell boundaries. Folder Locations collapses below 900px, distinct from the 1024px portal sidebar boundary. See `docs/agents/frontend.md`.
- V26 uses top-navbar-only page filters outside Documents. Documents is excluded from V26. The approved full V2 redesign supersedes the Quiet Elevation rollback: load only `public/css/documents-workspace-v2.css` on Documents/folder routes, after shared styles. Preserve Files sidebar/search, the bordered search/address bar with real breadcrumbs and attached location ellipsis, and far-right Grid/List. The latest correction puts an icon-only filter trigger immediately before the topbar bell; it opens the existing View options/filter form, anchored to that trigger. Use `x-documents.file-icon`, `x-documents.folder-card`, `x-documents.folder-menu`; `document-filter.js` owns selection, fitted menus and navigation. Keep separate Folder Information and Document Information. No Quick Actions/FAB or introductory hero. `tests/browser/documents-workspace-source.test.mjs` guards the contracts without a database; implementation and verification limits are in `docs/phase8-documents-v2-report.md`.
- Documents presentation is isolated by `layout--workspace` / `workspace-wrap`, `documents-page` and `docs-*` content/card/list classes. Do not reapply portal `admin-redesign`, `document-card`, `document-list`, `explorer-entries` or `document-list-shell` geometry to these views. Preserve `data-*` interaction hooks. The folder main pane is the desktop scroller; `docs-content` does not scroll/flex-shrink. Shared With Us reuses the existing folder-browser shared-results branch to keep Files navigation; Queue menus load the same module without a filter form. Primary Files order is Home, Recent, Starred, Network / Shared, Trash. Recent/Starred remain explicitly unavailable; Network reuses member Shared With Us or the accessible admin Council Shared root; Trash reuses admin archived documents and is unavailable for members. Sidebar-authored destinations must not inherit stale Shared/Trash URL state. Source/live guards are in the Documents workspace tests. `docs/phase8-documents-style-audit.md` records live rendering evidence; `documents-style-audit.mjs` is opt-in, local/read-only and requires a fresh personal-root preflight before member GETs.
- No `pdo_sqlite`; browser work uses UAT Chromium (`php scripts/uat.php check/seed/serve`, port 8001). Check route/config commands when framework behavior is relevant.
- Database-backed PHPUnit requires a separately authorized exact selection and runner-level reset through `scripts/qa/test-phpunit.sh`, fresh independent target/grant/configuration preflight, and exclusive nonblocking flock. Historical passes or browser-login approval do not authorize another reset/run; see the current handoff.

## Maintenance

Update this guide and relevant `docs/agents/` references when routes, roles, policy boundaries, workflow states, storage rules, frontend contracts, test commands, or deployment assumptions change. Every new invariant needs an enforcing mechanism (test, type check, migration guard, or review gate). Refresh verification metadata when re-verifying this guide.

## graphify

The existing code-only graph is at `graphify-analysis/graphify-out/graph.json`; scope and limitations are in `graphify-analysis/ANALYSIS.md`. There is no root-level graph. Use the installed CLI's explicit output/path options rather than creating another graph directory.

When the user types `/graphify`, use the installed graphify skill or instructions before doing anything else.

Rules:
- For codebase questions, first run `graphify query "<question>" --graph graphify-analysis/graphify-out/graph.json`; include this rule in any approved exploration delegation. Use the same `--graph` path with `path` and `explain`. Inspect source for missing/dynamic relationships: Blade component-tag edges and CSS behavior are not fully modeled.
- Dirty graph outputs are expected; they do not justify skipping queries. Skip only for stale/incorrect graph diagnosis or explicit user instruction. Read the generated report only for broad review or when scoped queries are insufficient.
- Refresh code with `GRAPHIFY_OUT="$PWD/graphify-analysis/graphify-out" graphify update .` when authorized; preserve `.graphifyignore` and `.graphify_build.json` exclusions. If the community sidecar is stale, the supported synchronization is the same output override plus `graphify cluster-only . --graph graphify-analysis/graphify-out/graph.json --no-label` (no LLM). Explicit task restrictions against regeneration take precedence.
- Generated graph files may be rewritten whole. Preserve manual `graphify-analysis/ANALYSIS.md` commentary and unrelated artifacts; inspect/backup existing outputs before refresh. The installed OpenCode plugin currently detects only a root-level graph, so follow these explicit paths even if its reminder is absent.
