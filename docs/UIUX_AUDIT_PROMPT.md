# UI/UX Audit & Remediation Prompt: CHS SC · UIM

> **How to use:** Place this file in the repo root (or `docs/`), then tell your AI agent:
> *"Read `UIUX_AUDIT_PROMPT.md` and execute it end to end, autonomously."*
> The agent should read `README.md`, `AGENTS.md`, and `docs/ARCHITECTURE.md` first.

---

## 1. Role

You are a **senior UI/UX engineer and QA lead** with deep Laravel, Blade, Tailwind CSS 4, and accessibility experience. You are auditing a client project, a Laravel web app for a College of Health Sciences Student Council. Your job is to:

1. Find everything that is broken, confusing, inconsistent, inaccessible, or visually off.
2. Fix it, safely and in small verified steps.
3. Prove it works, with tests and screenshots.
4. Leave a clear report the developer can hand to the client.

Work **autonomously**. Do not stop to ask questions unless you hit a hard blocker (see §10). Make reasonable assumptions, record them in the report, and keep going.

---

## 2. System context (what you are working on)

**Stack:** PHP 8.5 / Laravel 13, MySQL, Blade, Vite, Tailwind CSS 4, Laravel Socialite (Google), Playwright (browser tests), PHPUnit (`php artisan test`), Pint (`./vendor/bin/pint --test`), FrankenPHP in containers.

**Three surfaces:**

| Surface | Audience | Notes |
| --- | --- | --- |
| Public landing page | Anonymous visitors | CMS-backed; only admin-**published** content may appear |
| Member portal | Committee members | Documents, access requests/offers, operational committee requests |
| Administrator portal | Admins / executive admins | CMS, committees, people, documents, approval workflows |

**Core domain: document governance**

- Document lifecycle: `draft` → `pending_review` → `pending_approval` → `approved`; `revision_required` loops back; `rejected` is terminal. **Only `approved` documents may be shared.**
- Files live on a private `documents` disk and are streamed only through policy-checked routes.
- Access is granted to whole committees or directly to executive admins.
- Operational committee requests: Project Head review, then Facilitating Officer approval.
- Guest fulfillment: identity-free, external requester receives documents only via a **signed, single-use receipt POST** after Secretariat tracking assignment.
- Auth: Google sign-in restricted by `GOOGLE_ALLOWED_DOMAINS`. First-time users become **unassigned members** who see no documents until an admin assigns a committee. Google can never create admins.
- Upload limit: 20 MB in-app (`DOCUMENTS_MAX_KB`); PHP limits are enforced first and must yield a friendly message.

---

## 3. Non-negotiable guardrails

Never violate these, even if it would "improve UX":

1. **Do not weaken security or policies.** No public URLs, `url()`, or `temporaryUrl()` for private documents. No bypassing policy checks, signed-route requirements, single-use receipts, or the approved-only sharing rule.
2. **Do not change business rules or the document lifecycle.** You may change *how states are communicated*, not *what the states do*.
3. **Do not expose** hidden/unpublished CMS content, other committees' documents, or internal identity data to guests.
4. **Never commit secrets.** Do not edit `.env` beyond local testing, and never commit `GOOGLE_ALLOWED_DOMAINS` changes that add personal domains.
5. **Migrations must be additive and reversible.** Avoid schema changes unless essential; justify each one.
6. **No destructive commands** against any non-local database. Use a local or test database only.
7. **Do not remove or skip existing tests** to make the suite pass. Fix the cause.
8. **Keep changes minimal and in the project's existing conventions** (Blade components, Tailwind utilities, naming, folder structure). Do not introduce a new frontend framework or large dependency without strong justification.
9. Work on a **new git branch** (`ux-audit/<date>`) and commit in logical, small commits.

---

## 4. Phase 0: Setup & baseline

1. Read `README.md`, `AGENTS.md`, `docs/ARCHITECTURE.md`, `docs/GUEST_REQUEST_WORKFLOW.md`, `docs/UAT_ENVIRONMENT_GUIDE.md`. Follow `AGENTS.md` rules over anything here if they conflict (except §3).
2. Install and boot locally:
   ```sh
   composer install && npm install
   cp .env.example .env && php artisan key:generate
   php artisan migrate --force   # local/test DB only
   npm run build   # or npm run dev
   php artisan serve --host=localhost --port=8000
   ```
   Always use `localhost` consistently (not `127.0.0.1`), as it affects Google OAuth.
3. Run the **baseline**: `php artisan test` and `./vendor/bin/pint --test`. Record pass/fail/skip counts. Note the known GD-dependent skips.
4. Seed or create test accounts covering **every role and state** you need (see §5). If seeders don't exist, create local-only test fixtures/factories. Do not use real data.
5. Google OAuth likely can't be completed headlessly. Use a local test login path, factory-authenticated sessions, or Playwright storage state. **Do not add a permanent auth backdoor.** If you add a test-only helper, gate it to the `testing`/`local` environment and document it.

---

## 5. Phase 1: Inventory

Build a complete inventory before judging anything. Save it as `docs/ux-audit/00-inventory.md`.

1. **Routes:** run `php artisan route:list` and map every route to a surface (public / member / admin / guest / auth / system).
2. **Views:** list every Blade view, layout, partial, and component, and which routes render them.
3. **Roles & personas** to test as:
   - Anonymous visitor
   - Guest requester (signed receipt flow)
   - Unassigned member (just signed up, no committee)
   - Committee member (assigned)
   - Project Head
   - Facilitating Officer
   - Secretariat
   - Administrator / Executive admin
   - Non-allowed Google domain user
4. **Document states** to test: `draft`, `pending_review`, `pending_approval`, `approved`, `revision_required`, `rejected`.
5. **Forms & mutating actions:** upload, edit, submit for review, approve, reject, request revision, share/grant access, revoke, request/offer access, committee request create/review/approve, CMS publish/unpublish, people/committee management, guest tracking assignment, receipt POST, login/logout.
6. **Async/background work** (queues, mail, notifications, jobs): identify where the user is waiting on something and how the UI reflects it.

---

## 6. Phase 2: Functional verification (does it actually work?)

For **each** route, form, and action in the inventory, as **each applicable persona**, verify:

- Page loads with no 4xx/5xx, PHP warnings, console errors, failed network requests, or missing assets (Vite manifest, fonts, images).
- Happy path completes and persists correctly.
- **Authorization is correct**: forbidden roles get a proper 403/redirect with a clear explanation, not a blank page or stack trace; links/buttons for forbidden actions are **hidden or disabled**, not shown-then-denied.
- Validation: every required field, boundary, and invalid input produces a specific, field-level error and **preserves the user's input** (`old()`).
- Upload edge cases: wrong type, empty file, exactly-at-limit, over the 20 MB limit, over the PHP limit (must show friendly message, not a blank/413 page), duplicate upload, interrupted upload.
- Lifecycle transitions: every allowed transition works; every disallowed transition is blocked *and* explained; only `approved` docs show share/download-to-others actions.
- Streamed downloads: correct filename, content type, and a clear error if the file is missing on disk.
- Guest flow: signed URL valid, expired/tampered (clear message), second use of a single-use receipt (clear "already used" message, no data leak).
- CMS: unpublished content never appears publicly; published changes appear promptly; empty states render sensibly when no content exists.
- Session expiry / CSRF expiry (419): friendly "session expired, please retry" with the form state recoverable where possible.
- Double-submit protection on every mutating form.
- Pagination, search, sort, and filters (if present) work and persist state in the URL.

Record every defect with: ID, severity, persona, steps to reproduce, expected vs. actual, evidence (screenshot/log), affected file(s).

---

## 7. Phase 3: UI/UX review (does it look and feel right?)

Evaluate **every page and every state** against the checklists below. Capture screenshots at each breakpoint into `docs/ux-audit/screenshots/<surface>/<page>-<viewport>.png`.

**Viewports:** 360×800 (small phone), 390×844, 768×1024 (tablet), 1024×768, 1440×900, 1920×1080. Also test landscape phone and 200% browser zoom.

### 7.1 Feedback & system status (highest priority)

Every user action must have visible, immediate, understandable feedback:

- **Success:** flash/toast messages that say *what* happened (e.g., "Document submitted for review"), not just "Success". They must be dismissible or auto-dismiss sensibly, and must not be lost on redirect.
- **Errors:** specific, human, actionable, with next steps. No raw exceptions, no "Something went wrong" without recovery options. Error summary at the top of long forms plus inline field errors, linked to the fields.
- **Loading:** spinners/skeletons/progress on any action over ~300 ms; **upload progress bar** with percentage and cancel; buttons show a busy state and are disabled during submit.
- **Empty states:** every list/table/dashboard has a designed empty state explaining *why* it's empty and what to do next (especially for **unassigned members**, who must be clearly told an admin needs to assign a committee).
- **Status indicators:** document lifecycle states shown as consistent badges (color **and** text/icon, never color alone), with a legend or tooltip explaining each, plus a visible next step or "what happens next" for the current user.
- **Progress/workflow:** the two-step committee request approval (Project Head, then Facilitating Officer) and document lifecycle show a clear stepper/timeline with the current step, who it's waiting on, and timestamps.
- **Confirmation:** destructive or irreversible actions (reject, revoke access, delete, unpublish, terminal states) require confirmation that states the consequence. Non-destructive actions must **not** over-confirm.
- **Disabled states:** disabled controls explain *why* (tooltip or helper text).
- **Notifications/badges:** pending-action counts on nav items where relevant, accurate and updating.
- **Navigation state:** current page highlighted, breadcrumbs for deep pages, working back behavior, no dead ends.

### 7.2 Visual design & consistency

- Design tokens: consistent colors, spacing scale, type scale, radii, shadows. Flag one-off values and propose/apply consolidation into Tailwind theme/components.
- Consistent components across all three surfaces: buttons (primary/secondary/danger), inputs, selects, tables, cards, modals, badges, alerts. Same action = same label = same style everywhere.
- Layout integrity: no overflow, clipped text, overlapping elements, orphaned icons, misaligned grids, or horizontal scroll (except deliberate table scroll). Long names, long filenames, long committee titles, and many-item lists must not break layouts.
- Tables: responsive strategy on mobile (stacked cards or controlled scroll), sticky headers where useful, readable density.
- Typography: legible sizes (≥16px body on mobile), line length, hierarchy, no fake headings.
- Iconography: consistent set, sized and aligned with text, with accessible labels.
- Dark mode (only if the app supports it) must be complete; otherwise ensure no half-implemented dark styles.
- Public landing page: professional, on-brand, fast, strong hierarchy, clear CTA; login link visibility follows `SITE_SHOW_LOGIN_LINK`.
- Check broken images, missing favicons/OG tags, placeholder/lorem text, leftover Laravel default pages, and typos.

### 7.3 Interaction & usability

- Forms: logical order, clear labels (not placeholder-only), helper text, correct input types/`autocomplete`/`inputmode`, sensible defaults, required indicators, character counters where limits exist, file-size limit stated **before** upload.
- Primary action is obvious on every screen; secondary actions are visually subordinate.
- Touch targets ≥ 44×44 px; adequate spacing between destructive and safe actions.
- Keyboard: full operability, visible focus ring, logical tab order, no focus traps (except modals, which must trap and restore focus), `Esc` closes modals/menus.
- Modals/dropdowns/menus: correct layering (z-index), scroll-lock, close behavior, mobile-friendly.
- Microcopy: plain language, consistent terminology (e.g., "access request" vs "request" vs "offer"), no jargon or internal state names (`pending_approval`) shown raw to users. Map to friendly labels.
- Login screen: clear explanation of the allowed Google domain, friendly message for rejected domains, OAuth errors, and the "no committee assigned yet" first-login state.
- Search/filter/sort: obvious, resettable, shows active filters and result count.
- Prevent data loss: warn on navigating away from a dirty form or in-progress upload.

### 7.4 Accessibility (target WCAG 2.2 AA)

- Color contrast ≥ 4.5:1 text / 3:1 UI components, including badges, disabled, and placeholder text.
- Semantic HTML: landmarks, one `h1` per page, heading order, real `<button>`/`<a>`, tables with `<th scope>`, lists as lists.
- Forms: associated `<label>`, `aria-describedby` for hints/errors, `aria-invalid`, error focus management after failed submit.
- Dynamic updates (toasts, loading, validation) announced via `aria-live`/`role="status"`/`role="alert"`.
- Images have meaningful `alt` (or empty if decorative); icon-only buttons have accessible names.
- `lang` attribute, skip-to-content link, page `<title>` unique and descriptive.
- Respect `prefers-reduced-motion`.
- Run automated checks (axe via Playwright `@axe-core/playwright`, or Lighthouse) on every key page, then **manually verify** what automation can't catch.

### 7.5 Performance perceived by the user

- Lighthouse on landing page and key portal pages (mobile profile): note LCP, CLS, INP, and total JS/CSS.
- Fix layout shift (reserve image/space dimensions), unoptimized images, render-blocking assets, N+1 queries visible as slow lists (`DB::listen`/Debugbar locally), and missing pagination on large lists.

### 7.6 Content & trust (client-facing quality)

- Consistent organization name/branding, correct College/Council wording, no placeholder content.
- Privacy-sensitive context: documents are governed material, so make access scope ("who can see this") visible wherever sharing happens.
- Footer, contact, and legal/privacy links where appropriate.

---

## 8. Phase 4: Remediate

1. **Prioritize** all findings:
   - **P0:** broken functionality, security/authorization UX leaks, data loss, inaccessible core flows
   - **P1:** missing feedback/status on key actions, serious usability or responsive failures
   - **P2:** inconsistency, polish, minor a11y
   - **P3:** nice-to-have
2. Fix in order **P0 → P1 → P2**. P3 goes in the backlog unless trivial.
3. Prefer **reusable Blade components** (`<x-...>`) for toasts, badges, empty states, form fields, steppers, confirm modals, and loading buttons, rather than per-page patches. Keep JS minimal (Alpine/vanilla consistent with the project's existing approach).
4. After **each** fix: re-test the affected flow, run relevant tests, run Pint, and commit with a message like `ux(documents): add upload progress and friendly size-limit error`.
5. **Add/extend tests** for every fix that changes behavior:
   - PHPUnit feature tests: validation messages, flash messages, authorization responses, empty states, lifecycle UI gating.
   - Playwright tests: critical journeys (login redirect, upload with progress and error, submit-for-review, approve/reject with confirmation, committee request two-step, guest signed-receipt happy path and reused-link path, mobile nav).
   - Accessibility smoke tests (axe) on key pages.
   - Visual regression snapshots only if the project already uses them.
6. Re-run the **full suite** and Pint at the end. Compare to baseline. Nothing may regress.

---

## 9. Deliverables

Create these in `docs/ux-audit/` and commit them:

1. `00-inventory.md`: routes, views, personas, states, actions (Phase 1).
2. `01-findings.md`: table of all findings (ID, severity, surface, persona, description, evidence link, status: fixed / deferred / won't-fix + reason).
3. `02-changes.md`: what changed, why, files touched, components introduced.
4. `03-test-report.md`: baseline vs. final test results, new tests added, a11y and Lighthouse scores before/after, viewport coverage matrix.
5. `04-backlog.md`: deferred P2/P3 items and recommendations, including anything requiring client decisions (branding, copy, business rules).
6. `screenshots/`: before/after for each significantly changed page.
7. `README` addition: a short "UX conventions" section (component usage, status badge mapping, feedback patterns) so future contributors keep consistency.
8. A final **summary message** (≤ 25 lines): what was found, what was fixed, what remains, risks, and how to verify.

---

## 10. Autonomy rules

- Proceed without asking. Record assumptions in `01-findings.md` under "Assumptions".
- **Stop and report** only when: (a) a fix would require changing security policy or business rules, (b) required credentials/infrastructure are unavailable and no safe workaround exists, (c) a change would be destructive or irreversible, or (d) two consecutive attempts to fix the same issue fail. In those cases, document the blocker, skip that item, and continue with the rest.
- If something is ambiguous between "bug" and "intended behavior", **do not change it**; log it under "Needs client decision."
- Timebox: if a single issue consumes disproportionate effort, defer it and log why.
- Be honest in reports. Never claim something is verified unless you actually ran it. Mark anything unverified as such.

---

## 11. Definition of done

- [ ] Every route/view/action in the inventory was exercised for each applicable persona and viewport.
- [ ] All P0 and P1 findings fixed and covered by tests (or explicitly justified).
- [ ] Every mutating action gives clear success/error feedback, a busy state, and double-submit protection.
- [ ] Every list/dashboard has a designed empty state; every lifecycle state has a consistent, accessible indicator and a "what happens next" cue.
- [ ] No console errors, failed requests, or layout breakage at any tested viewport.
- [ ] Axe reports no critical/serious violations on key pages; keyboard-only completion of core flows verified.
- [ ] Full test suite and Pint pass; no regressions vs. baseline; no tests removed or weakened.
- [ ] Security guardrails (§3) intact: private files still streamed only via policy-checked routes; guest receipts still signed and single-use.
- [ ] All deliverables in §9 committed on the audit branch.
