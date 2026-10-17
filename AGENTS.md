# CHS SC / UIM Agent Guide
## 1. Header and Table of Contents

> Last verified: 2026-10-17
> Commit checked: `60b3fec` (fulfillment changes verified in dirty worktree; see execution record)
> Worktree status at verification: dirty; preserve unrelated changes.

Read this repository-root guide before changing application code. It describes
the current CHS SC / UIM application, not a generic Laravel installation.
Long reference sections live in `docs/agents/` and are linked below.

Contents:

1. Header and Table of Contents
2. Project Identity and What Is Special Here
3. Working Agreements for Agents
4. Directory Map and Read-First Files → [docs/agents/directory-and-behavior.md](docs/agents/directory-and-behavior.md)
5. Roles and Policy Map → [docs/agents/roles-and-policies.md](docs/agents/roles-and-policies.md)
6. Where Behavior Lives → [docs/agents/directory-and-behavior.md](docs/agents/directory-and-behavior.md)
7. How to Add or Modify a Feature
8. Frontend and Design-System Rules → [docs/agents/frontend.md](docs/agents/frontend.md)
9. QA Workflows → [docs/agents/qa-and-commands.md](docs/agents/qa-and-commands.md)
10. Commands → [docs/agents/qa-and-commands.md](docs/agents/qa-and-commands.md)
11. Security and Data Handling → [docs/agents/security-and-gotchas.md](docs/agents/security-and-gotchas.md)
12. Known Sharp Edges and Project-Specific Gotchas → [docs/agents/security-and-gotchas.md](docs/agents/security-and-gotchas.md)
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
- Internal delivery never auto-fulfills: receiving-committee acknowledgement
  requires active accessible files and the correct acting committee. Prepared
  documents retain the full document approval workflow. Executives get internal
  metadata/active-share oversight and a separate identity-free guest queue;
  oversight never grants private binaries or guest write access.
- Guest fulfillment requires an explicit signed, single-use receipt POST (no
  internal login). CADS keeps tracking mode, not document delivery. Capability
  expiry records history but never deletes guest files. See
  `docs/UIM_AUTONOMOUS_IMPLEMENTATION_PROMPTS_AND_RESULTS.md` for migrations,
  test evidence, limitations and deployment steps.
- Operational committee requests use configured Project Head review followed by
  configured Facilitating Officer approval.
- The public landing page reads published CMS content; admins edit drafts and
  explicitly publish them.
- Only one active browser session is allowed per account.
- Google Forms import responses include `duplicate`; local/testing-only
  `GUEST_*_FORM_URL_OVERRIDE` values select test destinations without publishing
  CMS changes. See `LOCALHOST_GOOGLE_FORMS_SETUP.md`; regression coverage lives
  in `GuestFormRedirectTest`, `GuestImportTest`, `CommitteeImportTest`, and
  `tests/browser/google-forms-script.test.mjs`.
- Import HMAC keys must be unique per configured form. Apps Script pins the
  bound form using `UIM_GOOGLE_FORM_ID`; backfill uses bounded offset batches
  and stops at failures. Under a no-destructive-migrations restriction, use
  `UIM_TEST_EXISTING_SCHEMA=1` for transaction-based PHP checks and
  `tests/browser/google-forms-local-smoke.mjs`, not the resetting browser harness.
- CADS guest imports preserve labelled answers and canonical tracking fields in
  `GuestRequest`; Secretariat tracking assignment is one-time, auditable, and
  does not grant document delivery. See `GuestTrackingNumberTest` and
  `LOCALHOST_GOOGLE_FORMS_SETUP.md`.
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
See [docs/agents/directory-and-behavior.md](docs/agents/directory-and-behavior.md)
for the depth-two map, read-first files, route families, domain services,
persistence, and UI sources.

## 5. Roles and Policy Map
See [docs/agents/roles-and-policies.md](docs/agents/roles-and-policies.md)
for roles, authorization helpers, middleware boundaries, and the policy
source of truth. Sidebar visibility is not authorization.

## 6. Where Behavior Lives
See [docs/agents/directory-and-behavior.md](docs/agents/directory-and-behavior.md)
for routes, controllers, domain behavior, persistence, and UI sources.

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
See [docs/agents/frontend.md](docs/agents/frontend.md) for server-rendering,
images, lazy sections, JS modules, modals, responsive, and accessibility rules.

## 9. QA Workflows
See [docs/agents/qa-and-commands.md](docs/agents/qa-and-commands.md) for PHP,
browser, and UAT workflows.

## 10. Commands
See [docs/agents/qa-and-commands.md](docs/agents/qa-and-commands.md) for setup,
verification, development, browser, and custom commands.

## 11. Security and Data Handling
See [docs/agents/security-and-gotchas.md](docs/agents/security-and-gotchas.md)
for secrets, auth, storage, shares, audit, and error-view rules.

## 12. Known Sharp Edges and Project-Specific Gotchas
See [docs/agents/security-and-gotchas.md](docs/agents/security-and-gotchas.md)
for version truth, database notes, UAT safety, fallbacks, migration guards,
the Blade `@php` quirk, and open `TODO: verify` items.

## 13. When You Are Unsure

1. Search `routes/web.php` for the route name and middleware group.
2. Read the controller, Form Request, policy, service, and model scope before
   editing any part of the flow.
3. Search `resources/views/` for an existing component or `data-*` marker.
4. Check `docs/FRONTEND-CONVENTIONS.md`, `docs/UAT_ENVIRONMENT_GUIDE.md`, and
   the nearest feature tests.
5. Check versions and version-specific docs before unfamiliar APIs; run the
   narrowest disproving test first, then expand to the relevant suite/build.
6. If the requested behavior conflicts with a policy, migration, test, or
   security invariant, stop and ask for clarification.
7. If a path, command, role, or behavior is unverified, mark it `TODO: verify`.

## 14. Maintenance Note
Update this guide in the same change when a route family, role, policy boundary,
workflow state, storage rule, frontend runtime contract, test command, or
deployment assumption changes. Keep the map short and point to source files.
When a change touches a moved section, update `docs/agents/` in the same change.

Every new invariant needs a mechanism that fails when it breaks: compiler/type
check, linter, feature/browser test, migration guard, or explicit review gate.
Documentation alone is not a reliable guardrail.

Before finalizing future changes:

- Re-read the guide section and changed files; run narrow tests, Pint, and
  `npm run build` for asset changes; record unrelated failures.
- Check `git diff` and `git status --short`; stage/commit only when requested.
- Refresh the verified date and commit hash when this guide changes.

## 15. UI Session Notes (verified 2026-10-15)

- Guest Request timestamps display in Philippine time (`Asia/Manila`, `PHT`)
  while UTC persistence and `config('app.timezone')` stay unchanged; see
  `GuestTrackingNumberTest`, `GuestDeliveryTest`, and `docs/agents/frontend.md`.
- Tokens live in `:root` in `public/css/ui.css`; page `<style>` in
  `resources/views/layouts/base.blade.php` consumes them. Shared Blade:
  `x-page-header`, `x-ui.card`, `x-ui.filter-card` (`.filter-grid` /
  `.filter-actions`), `x-ui.status-badge`, `x-ui.empty-state`, `x-modal`,
  `x-avatar` (initials fallback, including broken images), `x-app-shell`
  (`admin-wrap` full-width column, also for `guest-requests.*` when admin).
- Global text default is `overflow-wrap:break-word` (`ui.css`); reserve
  `anywhere` for unbreakable tokens (`.document-mime`, filenames, `.cr-token`,
  and mail/contact links). Emails use `<wbr>` after `@`/`.` plus `break-word`.
  `FrontendConventionsTest::test_overflow_wrap_anywhere_is_reserved_for_unbreakable_tokens`
  fails on any new `anywhere` outside that allowlist.
- `public/js/uim-confirm.js` owns modal focus/ESC/trap/scroll-lock;
  `public/js/pages/editor-tabs.js` owns ARIA tablist + arrow keys. Card grids
  use `repeat(auto-fit,minmax(min(100%,19rem),1fr))`; targets ≥44px;
  honor `prefers-reduced-motion`.
- Verified commands: `php artisan test --compact <file>` (MySQL `chs_uim_test`);
  full `php artisan test --compact`; `vendor/bin/pint --dirty --format agent`;
  `npm run build`. Playwright via UAT (`php scripts/uat.php check/seed/serve`,
  port 8001, isolated): temp users via factories on testing only, reseed after,
  screenshots to `/tmp`, never the repo. No `pdo_sqlite` here, so the sqlite
  browser harness cannot boot; serve + scripted Chromium instead.
- See `docs/GUEST_REQUEST_WORKFLOW.md` (guest scope/policy, simulated imports)
  and `docs/UI_OVERHAUL_RECOMMENDATIONS.md` (CONFIRMED Analytics expiry-label
  bug, recommended order).
- Style that helped: targeted tests per change, full suite once at the end. The
  former `PublishingTest` panel-count failure (3 vs 4) is fixed — the test
  asserts the four visible panels and passes. The former full-run flakiness on
  the shared MySQL test DB — `Phase3BConcurrencyTest` (the only
  `DatabaseMigrations` user) corrupting `RefreshDatabase` suites — is also fixed:
  `scripts/test-disposable.sh` (or `UIM_TEST_DISPOSABLE_DB`) runs against a
  guarded throwaway schema, and `UIM_TEST_EXISTING_SCHEMA=1` runs transaction-only
  against an existing schema. NOTE 2026-10-17: local MariaDB lacks `gd`, so the
  two GD-dependent `PublishingTest` cases skip here and pass on a GD-enabled host.
- Neutral portal surfaces (verified 2026-10-15): `--paper/--paper-2/--card/
  --surface/--card-bg` are white/near-white (`#fff`, `#F1F2F1`) under
  `body:has(.layout)` in `layouts/base.blade.php`. No brown/tan backgrounds
  in the authenticated UI — the public site keeps its warm palette because it
  never renders a `.layout` shell. Keep `--card-bg` re-pinned there (`:root`
  `var(--surface)` does not follow the body override); keep avatar fallback
  hues out of 18–55° and semantic amber/red/green tints as-is.
- Brown scan method: boot UAT (`check/seed/serve`, port 8001), log in per
  role, run a computed-style walk flagging effective backgrounds with hue
  18–55°/sat>20%/light 8–96% (plus near-white warm `#FFFDF7`-class surfaces),
  across pages, open modals/drawers/dropdowns, and hover/focus/disabled
  states. Guard tests live in `tests/Feature/FrontendConventionsTest.php`
  (portal scoping, landing warmth, avatar hues).
- Members directory renders a `member-table` (header row on desktop; stacked
  rows with `data-label` pseudo-headings under 768px); `x-avatar` renders one
  circle with initials behind the photo (a failed image removes itself);
  initials are given + surname and never brown (hue 18–55°); inputs need an
  explicit `type=` or the shared input styles will not match them.
