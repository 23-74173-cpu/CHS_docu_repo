# CHS SC / UIM Agent Guide
## 1. Header and Table of Contents

> Last verified: 2026-10-14
> Commit checked: `b3ff6f0eeb159c5976f7b8e128d61c0470bc8e2d`
> Worktree status at verification: dirty; preserve unrelated changes.

Read this repository-root guide before changing application code. It describes
the current CHS SC / UIM application, not a generic Laravel installation.

Contents:

1. Header and Table of Contents
2. Project Identity and What Is Special Here
3. Working Agreements for Agents
4. Directory Map and Read-First Files
5. Roles and Policy Map
6. Where Behavior Lives
7. How to Add or Modify a Feature
8. Frontend and Design-System Rules
9. QA Workflows
10. Commands
11. Security and Data Handling
12. Known Sharp Edges and Project-Specific Gotchas
13. When You Are Unsure
14. Maintenance Note
## 2. Project Identity and What Is Special Here
CHS SC / UIM is a Laravel web application for a College of Health Sciences
Student Council. It has a public CMS-backed landing page, a member portal,
and an administrator portal.

Verified stack:

- PHP 8.5 runtime; `composer.json` permits `^8.3`.
- Laravel 13.35.0 installed; `composer.json` permits `^13.17`.
- MySQL is the default database connection; other connection templates remain
  in `config/database.php`.
- One `web` session guard backed by `App\Models\User`.
- Blade-first UI, Vite 8.3.4, Tailwind CSS 4.3.3, Playwright 1.61.1.
- Laravel Socialite 5.31.0 provides Google sign-in.
- PHPUnit 12.5.38 runs through Laravel's test runner.

Domain constraints:

- Active committee assignments control member visibility; unknown or missing
  keys fail closed.
- Documents use the private `documents` disk and policy-checked streaming
  routes, never public URLs. New uploads start as `draft` and move through
  `pending_review` -> `pending_approval` -> `approved` (`revision_required`
  aside, `rejected` terminal); only `approved` documents may be shared.
- Document access can be granted to committees or directly to executive admins.
- Document access requests/offers and committee operational requests are
  separate workflows; both record activity and database notifications.
- Operational committee requests use configured Project Head review followed by
  configured Facilitating Officer approval.
- The public landing page reads published CMS content; admins edit drafts and
  explicitly publish them.
- Only one active browser session is allowed per account.
- `resources/js/app.js` is an empty Vite entry; most browser behavior lives in
  static modules under `public/js/`.

## 3. Working Agreements for Agents
- Inspect the target file and siblings before editing. Reuse existing
  controllers, Form Requests, services, policies, and Blade components.
- Confirm package versions with `composer show` and `package.json` before using APIs.
- Activate the relevant skill under `.claude/skills/` or `**/skills/**` before
  domain work; do not wait until a problem appears.
- Use Laravel Boost database/documentation tools where applicable and use
  read-only database queries instead of destructive Tinker commands.
- Do not add dependencies or top-level directories without approval.
- Create Laravel files with `php artisan make:* --no-interaction`; use
  `make:class` for generic PHP classes.
- Use explicit PHP types, curly braces, constructor property promotion, and
  PHPDoc array shapes where they clarify structures.
- Run `vendor/bin/pint --dirty --format agent` after modifying PHP.
- Add or update narrow feature tests for behavior and logic changes. Never
  weaken or delete tests, policies, validation, throttles, or security checks.
- Do not run `git reset --hard`, `git checkout --`, or destructive cleanup.
  Preserve user and parallel-agent worktree changes.
- Never read, print, commit, or paste `.env`, credentials, private storage,
  database dumps, or generated UAT passwords.
- Tie documentation claims to code, tests, commands, or explicit review. Use
  `TODO: verify` for facts that cannot be confirmed.
- `.ai/rules/index.md` was absent at verification. If `.ai/rules/` appears,
  read its index and matching rules, then search the rule directory, before edits.

Boost/Laravel rules carried into this guide:

- Prefer named routes and `route()` for internal links.
- Inspect routes with `php artisan route:list` and config with
  `php artisan config:show`.
- Use Form Requests and policies for validation and authorization.
- Use factories for test data when available; most tests belong in Feature.
- Search version-specific Laravel documentation before framework, routing,
  middleware, or package integration changes.

## 4. Directory Map and Read-First Files

Depth-two map:

```text
app/
  Console/Commands/       custom Artisan commands
  Http/Controllers/       public, auth, member, and admin actions
  Http/Middleware/        role and active-session middleware
  Http/Requests/          validation Form Requests
  Models/                 Eloquent models and scopes
  Notifications/          database notifications
  Policies/               authorization source of truth
  Providers/              view composers and boot logic
  Services/               domain workflows and reusable operations
bootstrap/                application and exception configuration
config/                   application, auth, committee, document, and UAT config
database/
  factories/              model factories
  migrations/             additive schema history
  seeders/                application and isolated UAT fixtures
docs/                     operations, UAT, deployment, design, and UI guidance
public/
  css/                    static shared stylesheet
  images/                 public assets
  js/                     shared runtime and page modules
resources/
  css/                    Vite/Tailwind entry
  js/                     Vite JavaScript entry
  views/                  Blade layouts, components, pages, and errors
routes/                   web and console routes
scripts/                  isolated UAT wrapper
storage/                  runtime files; do not hand-edit generated content
tests/
  Feature/                HTTP, authorization, workflow, and convention tests
  Unit/                   focused service/unit tests
  browser/                Playwright checks and browser server helper
```

Read these first:

- `routes/web.php`: route names, middleware, throttles, and route families.
- `bootstrap/app.php`: middleware aliases, guest redirects, and branded errors.
- `app/Models/User.php`: roles, assignments, and committee helpers.
- `app/Policies/`: authorization decisions.
- `app/Services/DocumentRequests.php` and `CommitteeRequests.php`: writes.
- `resources/views/layouts/base.blade.php` and
  `resources/views/components/app-shell.blade.php`: shared shell.
- `public/js/ui.js` and `public/js/uim-confirm.js`: global browser behavior.
- `docs/FRONTEND-CONVENTIONS.md`: images, lazy sections, loading, responsive UI.
- `phpunit.xml`, `tests/Feature/`, and `tests/browser/README.md`: test contracts.

## 5. Roles and Policy Map

Roles are stored in `users.role` and represented by constants on `User`:

- `member`: committee member. Active `user_committee_assignments` rows determine
  membership; legacy `committee_key` and `position` remain fallback fields.
- `admin`: administrator. `admin_role=adviser` is Super Admin. Executive admins
  require `president`, `vp_internal`, or `vp_external` in `admin_position`.
- `admin_role=null` is a legacy admin state retained during transition.

Helpers:

- `isAdmin()` / `isMember()` identify route-level roles.
- `isSuperAdmin()`, `isExecutiveAdmin()`, and `isLegacyAdmin()` identify admin
  subtypes.
- `canManageSensitiveAdministration()` allows Super Admin and legacy admins to
  manage members, content, and other sensitive administration.
- `canBypassCommitteeScope()` currently has the same result.
- `committeeKeys()` returns active known assignments and uses legacy fields only
  when needed.

Middleware:

- `role:member`/`role:admin` alias `EnsureRole` (cross-portal is 403);
  `active.session` invalidates stale sessions back to the login page.
- `auth` is the `web` guard; guest redirects live in `bootstrap/app.php`.

Policy source of truth:

- `DocumentPolicy`: view, upload, edit, delete, direct share, revoke, shares,
  plus workflow `submit`/`review`/`decide`/`override`/`copyFromRejected`.
  Only `approved` documents pass `share`/`offer`.
- `DocumentRequestPolicy`: visibility, request/offer creation, pending decisions,
  and creator/admin cancellation.
- `CommitteeRequestPolicy`: visibility, review, approval, assignment, override,
  comments, remarks, completion, and cancellation. `decide()` is intentionally
  false; workflow methods are explicit.
- `UserPolicy`: self-profile updates, member administration, and authority admin.
- `SiteContentPolicy`: CMS management by sensitive administrators only.

Sidebar visibility is not authorization. Controllers and policies must enforce
every action even when layouts hide the link.

## 6. Where Behavior Lives

Routes and controllers:

- Public: `/` -> `LandingController`; `/contact` -> `ContactController` with
  `throttle:5,10`.
- Auth: `/login` -> `Auth\LoginController`; Google -> `Auth\GoogleController`;
  `/member/login` and `/admin/login` redirect to `/login`.
- Notifications: `/notifications/*` uses `auth` and `active.session`.
- Member routes (`auth`, `role:member`, `active.session`): dashboard, profile,
  documents, access requests, and context selection.
- Committee request routes use `auth` and `active.session`; policies decide the
  assignment-level action.
- Admin routes (`auth`, `role:admin`, `active.session`): CMS, committees, people,
  documents, access requests, and workflow admin.

Domain behavior:

- `Member\DocumentController` lists owned/shared tabs, uploads into the current
  committee, streams downloads, and updates/deletes owned documents.
- `Admin\DocumentController` extends it, adds global listing/upload, and owns
  Admin Send, revoke, and expiry extension.
- `DocumentRequests` creates requests/offers, decides them in transactions,
  grants expiring shares, records activities, and notifies users/committees.
- `DocumentWorkflow` is the single source of truth for document status moves:
  transactions with row locks, history rows, activity entries, notifications.
- `CommitteeRequests` owns submission, review, approval, reassignment, override,
  comments, deadlines, completion, notifications, and activity records. Writes
  use row locks and transactions.
- `CommitteeWorkflowAuthorities` defines `cfim`, `chear`, and `cads`, eligible
  Project Heads, eligible Facilitating Officers, and Super Admin configuration.
- `CommitteeContext` stores `active_committee_key` and rejects unassigned keys.
- `AccountSession` establishes, caches, revokes, and checks one active session.
- `UimContent` owns public draft/published payloads, known committees, request
  labels, and email stripping. The landing page reads published content only.

Persistence:

- `Document` / `DocumentShare`: private files and committee/direct grants;
  `Document::visibleTo()` and `DocumentShare::active()` are key scopes.
- `DocumentRequest`: cross-committee access requests and offers.
- `CommitteeRequest`, `CommitteeRequestActivity`, `CommitteeWorkflowAuthority`,
  and `CommitteeWorkflowAuthorityEvent`: operational workflow and audit trail.
- `UserCommitteeAssignment`: normalized assignments; preserve legacy fallbacks.
- `DocumentStatusHistory`: per-document status trail backing the timeline UI.
- `SiteContent` (draft/published), `CouncilContact` (directory), `DocumentActivity` (audit).

UI sources:

- `layouts/base.blade.php`: tokens, modals, notifications, sidebar, page shell.
- `x-app-shell`, `x-topbar`, `x-toast`, `x-quick-actions`, and `x-icon`: portal.
- `x-modal` and `x-confirm-modal`: `public/js/uim-confirm.js` runtime.
- `resources/views/components/ui/`: cards, tabs, tables, filters, skeletons,
  lazy sections, badges, images, stats, and status badges (`x-ui.status-badge`).
- `resources/views/documents/`: cards, fragments, upload, detail/share modals.

## 7. How to Add or Modify a Feature

1. Identify the route family and authorization boundary in `routes/web.php`.
2. Put reusable validation in a Form Request under `app/Http/Requests/`.
3. Add/update the policy before the state-changing controller action. Scope the
   query before `findOrFail` where the existing flow expects a 404.
4. Keep controllers orchestration-focused. Put multi-write transitions, locks,
   notifications, storage cleanup, and activities in the owning service.
5. Add an additive migration; never edit an applied migration. Update model
   fillable/casts/relations and factories or seeders as needed.
6. Validate extension, detected MIME, and size. Store uploads on private
   `documents` and preserve a policy-checked streaming route.
7. Use existing Blade shell/UI primitives. Add `public/js/pages/*.js` only when
   server HTML cannot provide the interaction; pass config via `data-*`.
8. Add focused tests for authorization, validation, success, and important
   failure/race cases. Add browser tests only for real rendering/input behavior.
9. Run formatting, focused tests, browser checks, and a build for asset changes; report unrelated failures.

## 8. Frontend and Design-System Rules

- Keep important content/forms server-rendered. Do not move core fetching or
  pagination into a new client state layer.
- Vite inputs are `resources/css/app.css` and `resources/js/app.js`; Tailwind 4
  uses `@tailwindcss/vite`. The established shell stylesheet is `public/css/ui.css`.
- Every new server-rendered image uses `x-ui.img` with dimensions or a ratio;
  use at most one `priority` image per page and use `x-avatar` for avatars.
- Use `x-ui.lazy-section` for non-critical below-fold panels with a skeleton,
  reserved minimum height, SSR content, and a no-JS fallback.
- `public/js/ui.js` owns lazy sections, image settling, navigation progress,
  connectivity, form loading, dirty forms, and marker-based dynamic modules.
  Page modules live in `public/js/pages/*.js` and must follow the init pattern.
- Use `data-confirm` / `UIMConfirm` / `UIMModal` for destructive or state-changing
  actions. Never use native `confirm()` or `alert()`.
- The shared modal runtime owns focus, Escape/backdrop, inert backgrounds,
  restoration, nesting, scroll lock, and reduced motion; do not duplicate it.
- The sidebar boundary is 1024px in CSS and `public/js/sidebar.js`; do not add
  competing breakpoints without a concrete requirement.
- Preserve tap targets, labels, focus-visible outlines, keyboard paths, error
  text, and `prefers-reduced-motion`. Test mobile widths for layout/modal work.
- Keep public CMS data email-free through `UimContent` sanitization and its
  published/draft contract.

## 9. QA Workflows

PHP tests:

- `phpunit.xml` declares `tests/Unit` and `tests/Feature` suites.
- Feature tests use MySQL `chs_uim_test` unless a browser helper creates its
  own environment.
- Start with `php artisan test --compact tests/Feature/<RelevantTest>.php`.
- Authorization changes should include the policy, route boundary, and UAT
  fixture tests; `UatAuthorizationTest` is the role/scope matrix.
- `DocumentWorkflowTest` covers the approval workflow and sharing guards;
  `tests/browser/document-workflow.mjs` covers the rendered flow.
- `FrontendConventionsTest` guards Blade image, lazy-section, and font rules.

Browser tests:

- `tests/browser/README.md` describes the temporary SQLite/loopback harness; it
  does not use the development database or `.env`.
- Host requirements are Node 18+ and `pdo_sqlite`; `Dockerfile.browser` adds
  PHP 8.5, GD, SQLite, MySQL, Node 25, and Chromium.
- Use `npm run test:browser`, `npm run test:responsive`, or an individual
  `node tests/browser/<name>.mjs`. Run `php artisan up` if maintenance is left on.

UAT:

- Use `php scripts/uat.php check`, then `seed`, then `serve` (testing,
  `chs_uim_test`, isolated sessions/cache/storage, fictional seeder accounts).
- Never document the generated password. Reseed and clear sessions/cache afterward.

## 10. Commands

Initial setup:

```sh
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --force
npm install
npm run build
```

Daily verification:

```sh
composer test
php artisan test --compact
vendor/bin/pint --dirty --format agent
npm run build
php artisan route:list --except-vendor
php artisan config:show app.name
composer show --direct
```

Development/browser:

```sh
composer run dev
npm run dev
npm run test:browser
npm run test:responsive
docker build -f Dockerfile.browser --tag docu-repo-browser .
docker run --rm docu-repo-browser
```

Verified custom commands:

```sh
php artisan google:check
php artisan admin:create <email> --name=<name> --admin-role=<adviser|executive> --admin-position=<president|vp_internal|vp_external>
php artisan documents:prune-orphans --dry-run
php artisan shares:expire
php artisan uat:check
php scripts/uat.php check
php scripts/uat.php seed
php scripts/uat.php serve
```

Use `--help` before destructive or environment-specific commands. Never run
UAT seed/reset behavior against the development database.

## 11. Security and Data Handling

- Keep `.env`, `.env.testing`, `.env.uat`, OAuth secrets, DB passwords, UAT
  passwords, and private files out of Git, chat, logs, and documentation.
- Google sign-in requires a verified allowed-domain account and an existing UIM
  account (matched by subject or email); it never creates accounts or changes roles.
- Preserve route throttles and CSRF on login, contact, upload, download, request,
  and Google endpoints.
- Use `Storage::disk('documents')` and controller streaming. Never expose
  `stored_path`, call `url()`/`temporaryUrl()`, or link directly to private files.
- `config/documents.php` controls the default 20 MB limit, allowed MIME/extension
  pairs, and blocked extensions; PHP upload limits can reject files first.
- Shares grant access only when `expires_at` is null or future. Expiry reminders
  and expiry activities are idempotent.
- Direct shares are admin-created and limited to executive recipients through
  `DocumentRequests::grantUserShare()`.
- Document/workflow transitions must retain activity rows and notifications.
- Error views must not reveal records, SQL, stack traces, paths, env values,
  tokens, or secrets; `bootstrap/app.php` supplies safe references and links.

## 12. Known Sharp Edges and Project-Specific Gotchas

- `composer.json` holds version ranges; `composer show` holds installed versions.
- PHPUnit uses MySQL `chs_uim_test`, not SQLite. Browser SQLite is isolated and
  must not be used to infer production database behavior.
- UAT safety depends on `scripts/uat.php`; `UatEnvironment` refuses unsafe DB,
  session, cache, storage, or credential settings.
- Legacy `committee_key`, `position`, and legacy-admin fallbacks are intentional
  compatibility behavior. Remove them only with a deliberate data transition.
- `config/services.php` must not call `route()` or `url()` because config can be
  cached before routes load.
- `UimContent::provisionalDirectoryCommittees()` contains provisional identities;
  do not present generated names as official council metadata without confirmation.
- The direct-recipient share migration has a guarded rollback. Read
  `DirectDocumentShareMigrationTest` before migrating or revoking that column.
- Blade quirk: an inline `@php(...)` earlier in a file leaves a later
  `@php...@endphp` block uncompiled (raw directives, stray `endif` at runtime).
  Use consecutive inline `@php(...)` statements instead.
- README and dated operations/UAT counts are historical; trust current commands
  and tests. The latest full-suite verification had one unrelated failure:
  `PublishingTest::test_content_page_renders_one_visible_panel_and_no_nested_forms`
  expected 3 visible panels but found 4.
- `docs/OPERATIONS.md` requires Redis for one production topology, while
  `docs/RAILWAY_DEPLOYMENT.md` describes database-backed sessions/cache/queues
  without Redis. Resolve the target topology before infrastructure changes.
- `TODO: verify` the authoritative deployment document and target topology.
- `TODO: verify` whether the panel-count failure remains after dirty changes are
  integrated.
- `TODO: verify` production storage, queue, session, and scheduler settings in
  the actual deployment environment; repository docs are not runtime proof.

## 13. When You Are Unsure

1. Search `routes/web.php` for the route name and middleware group.
2. Read the controller, Form Request, policy, service, and model scope before
   editing any part of the flow.
3. Search `resources/views/` for an existing component or `data-*` marker.
4. Check `docs/FRONTEND-CONVENTIONS.md`, `docs/UAT_ENVIRONMENT_GUIDE.md`, and
   the nearest feature tests.
5. Check versions and version-specific docs before unfamiliar APIs; run the
   narrowest disproving test first, then expand to the relevant suite/build.
7. If the requested behavior conflicts with a policy, migration, test, or
   security invariant, stop and ask for clarification.
8. If a path, command, role, or behavior is unverified, mark it `TODO: verify`.

## 14. Maintenance Note
Update this guide in the same change when a route family, role, policy boundary,
workflow state, storage rule, frontend runtime contract, test command, or
deployment assumption changes. Keep the map short and point to source files.

Every new invariant needs a mechanism that fails when it breaks: compiler/type
check, linter, feature/browser test, migration guard, or explicit review gate.
Documentation alone is not a reliable guardrail.

Before finalizing future changes:

- Re-read the guide section and changed files; run narrow tests, Pint, and
  `npm run build` for asset changes; record unrelated failures.
- Check `git diff` and `git status --short`; stage/commit only when requested.
- Refresh the verified date and commit hash when this guide changes.
