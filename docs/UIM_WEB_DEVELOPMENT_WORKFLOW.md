# CHS SC · UIM Web Development and Testing Workflow

This guide is for future OpenCode sessions working on this Laravel website. It supplements—not replaces—[`AGENTS.md`](../AGENTS.md) and the linked project references. Read project rules first; treat them as authoritative when they add detail to this workflow.

## Standard UI/Web Skill Workflow

Use these seven skills as the standard sequence for meaningful UI work. Load only the relevant skills; the sequence is a workflow, not a reason to force irrelevant reviews onto a documentation-only or backend-only change. `apple-design` is a supporting UI-polish skill, not the design authority; the established UIM design system and `frontend-design` remain authoritative for layout and implementation.

| Order | Installed skill | Purpose |
|---|---|---|
| 1 | `frontend-design` | Design and implement the interface: hierarchy, spacing, components, layout, consistency, responsive behavior, and avoiding generic or poor UI. Primary UI implementation skill. |
| 2 | `apple-design` | Supporting polish only: selectively improve interaction feedback, transitions, modal/drawer behavior, micro-interactions, motion, depth, responsiveness, and restraint. It does not override the UIM design system or the primary layout/design decisions. |
| 3 | `accessibility-auditor` | During or after implementation, check semantics, labels, keyboard navigation, focus, dialogs, contrast, reduced motion, accessibility states, and responsive accessibility. |
| 4 | `design-review` | Critique hierarchy, spacing, alignment, typography, density, consistency, responsiveness, component quality, and professional finish. |
| 5 | `playwright` | Verify the real rendered site, interactions, responsive layouts, navigation, modals, scrolling, tables, forms, workflows, console errors, and CSP errors. |
| 6 | `senior-qa` | Assess regression scope, negative cases, edge cases, roles/RBAC, workflows, and required tests. |
| 7 | `verification-before-completion` | Review the actual evidence. Never claim completion because code was edited. |

For UI work, follow this order:

```text
frontend-design
  → apple-design (selective interaction polish)
  → accessibility-auditor
  → design-review
  → playwright
  → senior-qa
  → verification-before-completion
```

`frontend-design` owns primary design and implementation. Use `apple-design` selectively for interaction quality; accessibility and visual reviews can inform iterative corrections before browser verification. Use the final two skills to decide regression coverage and judge evidence before reporting.

### Apple-design limits for CHS SC · UIM

Apply its principles mainly to buttons and interaction feedback; modals and dialogs; sidebar/mobile drawer interactions; hover, pressed, and focus states; transitions and micro-interactions; mobile interaction quality; reduced-motion behavior; and subtle depth and visual hierarchy.

Do **not** broadly restyle CHS SC · UIM to imitate Apple. Avoid excessive glassmorphism, blur, or transparency; oversized whitespace; giant cards; decorative animation; unnecessary floating interfaces; and consumer-product styling that harms administrative efficiency. Tables, filters, member management, document management, request queues, audit/history views, and workflow forms must remain compact, professional, institutional, readable, and efficient. The skill improves interaction quality; it does not override the established UIM design system.

Any Apple-inspired motion or interaction must respect `prefers-reduced-motion`, remain keyboard accessible, preserve focus behavior, avoid layout shifts and scroll trapping, remain performant, and avoid unnecessary JavaScript or animation libraries when CSS/native behavior is sufficient. Preserve shared modal runtime behavior rather than reimplementing it.

### Skill paths verified in this environment

All seven required skills exist as `SKILL.md` files at these exact paths:

- `frontend-design` — `/home/joed/.config/opencode/skills/frontend-design/SKILL.md`
- `apple-design` — `/home/joed/.config/opencode/skills/apple-design/SKILL.md`
- `accessibility-auditor` — `/home/joed/.config/opencode/skills/accessibility-auditor/SKILL.md`
- `design-review` — `/home/joed/.config/opencode/skills/design-review/SKILL.md`
- `playwright` — `/home/joed/.config/opencode/skills/playwright/SKILL.md`
- `senior-qa` — `/home/joed/.config/opencode/skills/senior-qa/SKILL.md`
- `verification-before-completion` — `/home/joed/.config/opencode/skills/verification-before-completion/SKILL.md`

Supporting skills verified at the same installation root:

- `laravel-expert` — `/home/joed/.config/opencode/skills/laravel-expert/SKILL.md`
- `php-pro` — `/home/joed/.config/opencode/skills/php-pro/SKILL.md`
- `frontend-dev-guidelines` — `/home/joed/.config/opencode/skills/frontend-dev-guidelines/SKILL.md`
- `tailwind-patterns` — `/home/joed/.config/opencode/skills/tailwind-patterns/SKILL.md`
- `javascript-pro` — `/home/joed/.config/opencode/skills/javascript-pro/SKILL.md`
- `laravel-security-audit` — `/home/joed/.config/opencode/skills/laravel-security-audit/SKILL.md`
- `security-best-practices` — `/home/joed/.config/opencode/skills/security-best-practices/SKILL.md`
- `e2e-testing-patterns` — `/home/joed/.config/opencode/skills/e2e-testing-patterns/SKILL.md`
- `web-performance-optimization` — `/home/joed/.config/opencode/skills/web-performance-optimization/SKILL.md`
- `systematic-debugging` — `/home/joed/.config/opencode/skills/systematic-debugging/SKILL.md`

## When Starting Any Development Task

1. Read `AGENTS.md`, this guide, and the relevant feature docs under `docs/` (including `docs/agents/` guidance where applicable).
2. Inspect the existing implementation and neighboring patterns before proposing or making changes. Do not blindly rewrite components.
3. Map the change: routes in `routes/web.php`; Blade layouts/components/pages under `resources/views/`; shared styles in `public/css/ui.css`; Vite/Tailwind inputs in `resources/css/` and `resources/js/`; most runtime browser behavior in `public/js/` and `public/js/pages/`; controllers, Form Requests, services, models and policies under `app/`; related Feature/Unit/browser tests.
4. Determine affected roles and route middleware, policy/RBAC boundaries, workflows, data/storage effects, and responsive implications.
5. Check `git status --short` and the relevant diff. Preserve unrelated user changes; do not stage, revert, or clean them.
6. Verify package/API versions when unfamiliar behavior is involved. Select the smallest relevant installed skill set from the table below.

Default for a normal frontend task: `frontend-design` → `apple-design` (selective polish) → `accessibility-auditor` → `design-review` → `playwright` → `senior-qa` → `verification-before-completion`. Skip `apple-design` when the UI change has no meaningful interaction-polish scope.

- Laravel/backend behavior: add `laravel-expert`; use `php-pro` when PHP implementation/debugging calls for it.
- JavaScript interaction/state behavior: add `javascript-pro`.
- Authorization/security changes: add `laravel-security-audit`.
- Tailwind code in the affected UI: add `tailwind-patterns`.
- Frontend maintainability questions: add `frontend-dev-guidelines`.
- Browser test design: add `e2e-testing-patterns`.
- Security review beyond Laravel-specific concerns: add `security-best-practices` where applicable.
- Performance work: add `web-performance-optimization` only when performance is relevant.
- Difficult or recurring defects: add `systematic-debugging`; establish a cause before changing code.

Do not load every skill on every task. Do not redesign unrelated areas or add feature scope without an explicit request.

## When Starting Testing / Verification

Before running tests:

1. State what changed, the affected roles/workflows, and the smallest relevant verification set.
2. Identify the actual test database/environment and whether the selected browser helper performs destructive migrations.
3. Never run destructive automated tests against production or normal application data. Protect real accounts, files, sessions, and council data. Prefer the repo's guarded isolated infrastructure.

Testing order:

```text
senior-qa
  → determine regression scope, roles, workflows, negative cases, and edge cases
playwright
  → exercise the rendered browser behavior when UI behavior changed
accessibility-auditor
  → check the changed UI's accessibility
design-review
  → confirm final visual quality for UI changes
verification-before-completion
  → inspect outputs and evidence before reporting status
```

Choose commands to match the change; do not run expensive unrelated suites automatically:

- Focused PHP test: `php artisan test --compact tests/Feature/<RelevantTest>.php` (or the relevant Unit test). PHPUnit uses MySQL `chs_uim_test` by default; verify the target before running.
- For a destructive/full-suite run, use `scripts/test-disposable.sh` with an allowlisted `test_uim_*` schema. It creates and drops that disposable schema. Do not point it at protected `chs_uim` or shared `chs_uim_test`.
- If resets are prohibited, follow `docs/agents/qa-and-commands.md` for `UIM_TEST_EXISTING_SCHEMA=1` transaction-only testing and avoid suites that use `DatabaseMigrations`.
- Browser scripts using shared `bootApp()` may execute destructive `migrate:fresh`. Per `docs/agents/qa-and-commands.md`, run those only against the isolated MySQL container configured with `BROWSER_DB_*`, never the shared PHP test DB. Check each script/README before assuming it uses SQLite or is safe. The Google Forms local smoke script is specifically read-only and does not migrate, seed, or submit a real form.
- UAT uses `php scripts/uat.php check`, then `seed` and `serve`; it uses testing settings, fictional fixtures, isolated UAT storage/session/cache. Never seed/reset UAT against development data; never document or expose generated passwords. Follow its cleanup instructions after interactive testing.
- Add focused Feature tests for server behavior, validation, authorization, and important failure/race paths. Browser tests are for real rendering, input, interaction, and workflow behavior—not a substitute for server authorization tests.

Where relevant, also run:

- focused and reasonably scoped full PHPUnit regression suites;
- affected browser suite and responsive checks;
- keyboard/accessibility checks;
- `vendor/bin/pint --dirty --format agent` after PHP edits;
- Larastan/PHPStan when available and relevant;
- JavaScript syntax checks for changed modules;
- `npm run build` for frontend/assets changes;
- `git diff --check`.

Record skipped tests, environment limits, unrelated failures, and anything not verified. Automated accessibility checks do not prove real screen-reader/device or 400% zoom behavior; see `docs/QA_ACCESSIBILITY.md`.

## Responsive UI Standard

For meaningful UI changes, verify representative widths of **390px mobile, 768px tablet, and 1440px desktop**. Existing project audits also use 360px and may cover breakpoint edges; follow their actual configured viewports and do not silently replace them.

Check horizontal overflow, clipping, alignment, tables, filters, header/topbar, sidebar, modal geometry, scrolling, forms, status pills, keyboard focus, console errors, and CSP violations. For tables and filters, additionally verify the specific standards below. A horizontal scroller must not trap normal vertical mouse-wheel or page scrolling.

## Project UI Conventions

Follow [`docs/FRONTEND-CONVENTIONS.md`](FRONTEND-CONVENTIONS.md), [`docs/agents/frontend.md`](agents/frontend.md), and existing shared components. Important implementation contracts:

- Keep critical content and forms server-rendered. Do not move core fetching or pagination into a client state layer.
- Shared tokens are in `public/css/ui.css`; page styles consume those tokens rather than defining competing scales. Authenticated portal surfaces remain neutral white/near-white; preserve the public site's distinct warm palette.
- Use `<x-ui.img>` with dimensions or ratio for server-rendered images; at most one priority image per page. Use `<x-avatar>` for avatars. Use `<x-ui.lazy-section>` for eligible non-critical below-fold sections, retaining server-rendered content and no-JS fallback.
- Shared JS behavior lives in `public/js/ui.js` and `public/js/uim-confirm.js`; page modules belong in `public/js/pages/*.js`, load behind a marker, and receive configuration through `data-*`, not embedded Blade variables.
- Use named routes and `route()` for internal links. Reuse Blade shell/components and established conventions before inventing replacements.
- Keep tap targets at least 44px, labels and visible focus paths, and honor `prefers-reduced-motion`. Preserve existing breakpoints and match CSS/JS behavior; the sidebar/navigation boundary is 1024px.
- Preserve CSP and existing `data-confirm` / `UIMModal` behavior. Do not add native `alert()` or `confirm()` for state-changing UI.

### Modals

- Do not shift sidebar, topbar, or main layout when opening a modal.
- Preserve shared modal runtime behavior: body scroll lock, focus into the dialog and restoration on close, keyboard/Escape and close actions where supported, backdrop behavior, inert background, nesting, and reduced motion. Do not duplicate that runtime.
- Allow modal contents to scroll internally when needed; keep close controls accessible, prevent stale overlays, and keep mobile geometry usable.
- Enforce permissions on the server regardless of modal/button visibility.

### Tables, filters, and section search

- Tables must remain responsive; use contained horizontal scrolling or the existing stacked-row pattern where appropriate. Keep status pills contained and actions operable. Horizontal scroll must not trap vertical page scrolling.
- Keep filters compact, consistently spaced, aligned, and cleanly wrapped on mobile; avoid large empty regions.
- Place primary section search in the page/header area and keep it scoped to that section. Advanced filters stay in the filter panel. Preserve the existing filter form as authoritative for scope, filters, query state, and fragment behavior; do not turn header search into cross-module search.

## Security and RBAC Rule

**UI visibility is never the security boundary.** For actions or permission-related UI, inspect route middleware, policy, query scope, and controller/service enforcement; test direct access where relevant. Preserve committee isolation, reviewer/approver separation, Adviser/Executive boundaries, private document delivery, signed-link protections, CSRF, throttling, and CSP. Never broaden permissions, expose private files via public URLs, or weaken security checks to make the UI or tests pass.

## Debugging Rule

When a check fails, do not immediately edit code. Classify the failure first: genuine application defect, stale test, selector mismatch, fixture problem, timing/race issue, environment/configuration issue, or browser/test instrumentation issue. Reproduce and find the root cause before changing anything. Do not change correct product behavior just to satisfy an obsolete test; update a test only when evidence shows its expectation is stale and the intended behavior is clear.

## Skills Quick Reference

| Situation | Primary skills |
|---|---|
| New/redesigned UI | `frontend-design` → `accessibility-auditor` → `design-review` |
| Interaction polish | `frontend-design` → `apple-design` → `accessibility-auditor` → `playwright` |
| UI bug | `frontend-design` → `systematic-debugging` → `playwright` |
| Responsive problem | `frontend-design` → `design-review` → `playwright` |
| Accessibility issue | `accessibility-auditor` → `playwright` |
| Laravel/backend change | `laravel-expert` → `senior-qa` |
| JavaScript interaction | `javascript-pro` → `playwright` |
| RBAC/security change | `laravel-security-audit` → `senior-qa` → `playwright` |
| New browser tests | `senior-qa` → `e2e-testing-patterns` → `playwright` |
| Final verification | `verification-before-completion` |
| Performance issue | `web-performance-optimization` |
| Difficult unknown bug | `systematic-debugging` |

## Project Safety Rules

- Protect real council data; use isolated test databases for destructive automated testing.
- Do not expose `.env` secrets, credentials, private storage, database dumps, or generated UAT passwords unnecessarily. Never read, print, paste, or commit secrets or private data.
- Do not weaken RBAC, validation, CSRF, throttles, or CSP. Do not expose private documents through public URLs.
- Preserve existing workflows unless an explicit product change is requested. Avoid feature creep and unrelated redesign.
- Do not add dependencies or top-level directories without approval.
- Do not commit, push, or deploy unless explicitly authorized by the client.

## Completion Standard

Never end a web-development task with only “Implemented.” Before reporting, use `verification-before-completion`, inspect fresh command output and the final `git diff`/`git status`, and state:

- what changed and which files changed;
- skills used;
- tests and commands run, with pass/fail/skip results;
- browser verification and responsive widths/results, when relevant;
- accessibility result and any manual checks not performed;
- console/CSP result where relevant;
- RBAC/workflow and direct-access result where relevant;
- known limitations and unrelated failures.

Use exactly one final status:

- **VERIFIED COMPLETE** — appropriate verification evidence exists for the changed behavior and no material requirement remains unverified.
- **PARTIAL** — work is delivered but some requested verification or scope remains incomplete.
- **BLOCKED** — a dependency, environment, safety constraint, or unresolved requirement prevents completion.

Documentation alone is not evidence of application behavior. Never infer a pass from a code edit or from an unrun test.
