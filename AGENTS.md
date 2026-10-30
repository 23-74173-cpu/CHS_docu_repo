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
- CSS tokens are in `:root` in `public/css/ui.css`; page styles in `layouts/base.blade.php` consume them. Reuse `x-page-header`, `x-ui.card`, `x-ui.filter-card`, `x-ui.status-badge`, `x-ui.empty-state`, `x-modal`, `x-avatar`, and `x-app-shell`.
- Text uses `overflow-wrap:break-word`; `anywhere` is reserved for unbreakable tokens (`.document-mime`, filenames, `.cr-token`, mail/contact links); `FrontendConventionsTest` enforces this.
- Portal surfaces stay neutral (no brown/tan). `public/js/uim-confirm.js` owns modal focus/ESC/trap/scroll-lock; `public/js/pages/editor-tabs.js` owns ARIA tabs. Honor reduced motion; targets ≥44px.
- Documents pages only use the workspace shell: the UIM navigation dialog reuses role-filtered layout sections, while `portal-nav.js` forces full navigation across shell boundaries. Folder Locations collapses below 900px (folder workspace stack breakpoint); this is distinct from the 1024px portal sidebar boundary. See `docs/agents/frontend.md`.
- No `pdo_sqlite`; browser work uses UAT Chromium (`php scripts/uat.php check/seed/serve`, port 8001). Check route/config commands when framework behavior is relevant.

## Maintenance

Update this guide and relevant `docs/agents/` references when routes, roles, policy boundaries, workflow states, storage rules, frontend contracts, test commands, or deployment assumptions change. Every new invariant needs an enforcing mechanism (test, type check, migration guard, or review gate). Refresh verification metadata when re-verifying this guide.
