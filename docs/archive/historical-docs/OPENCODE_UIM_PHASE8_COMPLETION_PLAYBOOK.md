# CHS SC · UIM — Phase 8 Completion Playbook (excluding 8.7)

> **For OpenCode in the project root.** Execute phases **8.5 → 8.2–8.6 (excluding 8.5 already completed) → 8.8 → 8.9**, then update Graphify and, **only after successful verification and explicit user approval of the final diff**, commit and push. **Skip Phase 8.7 (public landing page)** entirely. Phase 8.10 final sign-off remains a separate user decision.

## Master prompt — paste into OpenCode

You are working in the existing CHS SC · UIM Laravel repository. Read this entire file, `AGENTS.md` and relevant local project instructions. Inspect the actual implementation and Git working tree before changing anything. Complete the tasks in this playbook sequentially, documenting findings, fixes, tests and remaining issues in `PHASE8_IMPLEMENTATION_RESULTS.md` in the project root. Use existing project conventions and real application data. **Do not implement or modify the public landing page (8.7).**

You may discover and use available skills and Graphify when useful, but verify all findings against source code. Do not assume Graphify is current. Treat the provided prototype HTML files, if present, as visual references, not production-ready code to paste wholesale.

**Safety and Git:** Preserve unrelated dirty files and user changes. Do not reset any database, run migrations, seeders, `migrate:fresh`, or guarded database-backed tests without separate explicit approval. Do not change permissions or business rules to make tests pass. Do not deploy. Do not include secrets, `.env`, test artifacts or generated sensitive data in commits. After implementing, request explicit approval for the exact commit scope and push target before committing or pushing; the user's general instruction to “commit and push” authorizes preparing those actions but does not remove the need to verify branch, remote, and diff. If approval is already unambiguously granted in the active OpenCode session and all safeguards pass, proceed; otherwise stop at a ready-to-commit report.

### Shared execution procedure

1. Baseline: `git status --short`, current branch, remotes, Laravel routes/views/assets, existing tests, available Graphify scripts/config, and relevant project instructions. Note pre-existing modifications; never overwrite them.
2. For each phase below: investigate root cause → implement narrowly → run safe static checks → verify relevant UI in browser if available → log evidence and limitations.
3. Preserve roles, policies, access scopes, route semantics, existing API contracts, real files, document workflows and accessibility. Avoid generic global CSS overrides; prefer scoped variants and reusable components.
4. Maintain a running checklist and a `PHASE8_IMPLEMENTATION_RESULTS.md` report with: **Phase; baseline; root cause; solution; files changed; commands/tests with pass/fail; screenshots or viewport observations if actually captured; unresolved risks; next action.** Do not invent successful results.
5. If blocked by missing environment, credentials, unavailable backend feature, or guarded test approval, record the blocker and continue with safe independent work. Never fabricate functionality.

---

## Prompt 1 — Phase 8.5: Finish Documents Workspace

**Goal:** Complete and verify the redesigned **separate Documents workspace** without changing its underlying document-management behavior.

- Restore primary Files sidebar navigation in order: **Home, Recent, Starred, Network/Shared, Trash**, followed by committee folders. Audit original routes/controllers/components first. Restore existing functionality if available; for previously unavailable destinations, show an honest, accessible unavailable state rather than inventing a backend or pretending the link works.
- Preserve the breadcrumb/location header and its three-dot menu: **Upload document, Refresh, Copy location, Select all, Properties, Export CSV, Archived documents**. Preserve grid/list and the existing filter control in the workspace toolbar. Avoid duplicate filter controls.
- Keep search, folder navigation, real documents, approval badges, size, sharing/restriction metadata, versions, activity, permissions, upload and archive actions.
- Refine folder/document card widths, heights, typography, icon alignment and responsive grids to match the intended compact proportions; avoid narrow tall cards and awkward word breaks. Use Lucide icons, readable two-line truncation, and metadata that does not inflate card heights.
- Diagnose intermittent gray backgrounds on three-dot action/info buttons: inspect computed `:hover`, `:focus-visible`, `:active`, `aria-expanded`, Bootstrap/shared button styles and event classes. Keep a clear accessible focus ring and a consistent hover/open treatment. Fix the cause, not just an `!important` override.
- Audit shared components that may conflict with the workspace; scope changes to avoid other pages breaking. Keep the main UIM shell and the separate file-manager shell distinct.
- No Quick Actions/FAB; do not reintroduce the removed “Documents workspace / Your files, organized” intro block.

**Acceptance evidence:** Sidebar destinations and unavailable states; breadcrumb menu actions; search/filter; grid/list; folder traversal; document access restrictions; desktop 1440px, 1024px, tablet 768px and mobile 390px screenshots/observations when browser access exists; no unwanted hover persistence; no horizontal overflow.

**Phase result:** Record each restored destination as **functional / intentionally unavailable / blocked**, plus root causes, changed files and verified behavior.

---

## Prompt 2 — Phases 8.2–8.6: Remaining Application Page Acceptance (skip 8.5 already done)

**Goal:** Finish integration and acceptance for the remaining private UIM pages, without changing the public landing page.

### 8.2 — Global navigation and headers
- Verify selected **Editorial Stack** card-based page header across applicable pages: breadcrumb, title, subtitle, info action, compact responsive layout.
- Use the **existing top-navbar filter control**, never a second filter button below the page title/subtitle. Ensure exactly one appropriate filter trigger per relevant page, with page-specific options.
- Verify sidebar, mobile drawer, notifications access, profile, icon sizing and keyboard navigation.
- Remove/avoid Quick Actions and FAB everywhere in scope.

### 8.3 — Authentication UI
- Verify selected **Institutional** two-column login: fields left, visual panel right, responsive mobile stacking.
- Verify selected **Focused** logout confirmation modal: accessible focus management, Escape/cancel, clear destructive action, no unintended logout.
- Preserve real password login, Google OAuth (where configured), CSRF/session handling, redirects and authorization. No testing-only demo account shortcuts in intended production UI.

### 8.4 — Dashboard and Analytics
- Check KPI cards, charts, activity, date/committee filters, table/card toggles, consistent dividers and responsive behavior.
- For Analytics table mode, do not display cards and table simultaneously. Preserve role-specific data visibility and real filtering behavior.

### 8.6 — Requests and management
- Verify Document Requests, Committee Requests, Members, Council Roster, Administrators, Legacy Requests and relevant supporting pages.
- Check page-specific top-navbar filters, table layouts, responsive overflow, create/edit dialogs, validation, empty states and role restrictions.
- Maintain all original request statuses, approvals, workflows and permissions. Do not infer behavior from mockups.

**Acceptance evidence:** Per-page/role matrix with route, visible controls, filter behavior, modal behavior, responsive checks and regression status. Mark untested cases explicitly.

**Phase result:** Record **accepted / fixed / blocked / not tested** for each page and user role, with specific issues and fixes.

---

## Prompt 3 — Phase 8.8: Shared Component, CSS and JavaScript Conflict Audit

**Goal:** Find and resolve actual sources of UI regressions, not merely layer more styling overrides.

- Map the relevant Laravel Blade layouts, shared partials/components, frontend bundles, CSS import order, utility classes, Bootstrap interaction styles, Lucide rendering, dropdown/popover controllers and responsive breakpoints.
- Use **Graphify** if installed and usable to trace shared dependencies and likely conflict surfaces. Validate its graph against actual code and current commit.
- Inspect CSS specificity, global button selectors, hover/focus styles, duplicated card rules, stacking contexts, overflow clipping, fixed widths, `min-width: 0`, flex/grid constraints, and duplicated event listeners.
- Resolve each confirmed conflict at its source, preferably with scoped variants or design tokens; do not alter shared components in ways that regress unrelated pages.
- Specifically audit Documents cards, three-dot controls, top-navbar filters, Editorial Stack headers, modal overlays, sidebars and mobile drawers.
- Check for inaccessible focus removal, menu clipping, inconsistent pointer/touch behavior and color contrast.

**Acceptance evidence:** Conflict register with **symptom → selector/component → root cause → fix → affected pages → regression check**. Record suspected issues separately from confirmed ones.

---

## Prompt 4 — Phase 8.9: Functional, Security, Accessibility and Responsive QA

**Goal:** Verify Phase 8 changes safely and close outstanding issues **B3** and **B4** where their actual implementation and requirements can be established.

- **B3 — committee assignment removal:** Find the existing issue definition and implementation. Confirm authorization, proper removal behavior, data integrity, state refresh and regression cases. Do not invent a new workflow or delete unrelated records.
- **B4 — destructive-action password enforcement:** Find existing requirements and protected actions. Ensure server-side enforcement (not just a modal), correct authentication/authorization, safe error handling, rate-limiting where already supported, and no sensitive data leakage. Do not weaken security to satisfy UI tests.
- Verify document permission boundaries, role-scoped navigation, request approvals, modal actions, filters, uploads and version/share access.
- Test keyboard traversal, visible focus, Escape behavior, dialog focus trap/restore, labels, status messages, contrast, touch targets and reduced-motion preferences.
- Check representative 1440/1024/768/390px viewports and multiple roles, including empty/error/loading states. Note exact test coverage and any unavailable environment.
- Run **safe, non-destructive** checks first (lint, template/build/static analysis, targeted unit tests only when known safe). Before guarded database-backed tests, obtain explicit user approval and use only the documented disposable isolated QA environment; never point tests at live/dev/staging/production data. No migrations without explicit approval.

**Acceptance evidence:** QA matrix with test ID, role, route, expected result, actual result, pass/fail/blocked, evidence, and severity. Separate verified fixes from pending user acceptance.

---

## Prompt 5 — Final report, Graphify refresh, commit and push

**Only after Prompts 1–4 are complete to the extent possible:**

1. Generate or update `PHASE8_IMPLEMENTATION_RESULTS.md` with an executive summary; phase-by-phase work; root causes and solutions; changed files; verified screenshots/viewports; QA results; B3/B4 status; remaining risks; deferred **8.7 landing page**; and **8.10 sign-off pending**.
2. **Update Graphify** using the repository's installed Graphify workflow. First discover supported commands/configuration; do not invent CLI flags or install packages blindly. Refresh its index/graph to reflect changed components. Verify generated outputs and record what was updated. If unavailable, document why and exact manual next steps. Avoid committing large/generated analysis files unless they are intentionally tracked by the project.
3. Inspect `git diff --check`, `git status`, `git diff --stat`, changed files, secrets, and unrelated user modifications. Run permitted checks. **Do not stage unrelated changes.**
4. Present a proposed commit plan (exact paths, message such as `feat(ui): complete phase 8 workspace and acceptance refinements`, branch, remote and destination branch) and ask for explicit confirmation if not already specifically authorized in the active session. If unresolved high-severity security/functional failures remain, **do not push**; report blockers.
5. After approval and successful checks, stage only approved files, create a commit, push to the confirmed remote/branch, and report commit SHA, remote/branch and push result. If push fails, do not force-push; report error and next step. **Never force-push or deploy.**
6. Do not claim Phase 8 as fully complete: **8.7 is intentionally deferred and 8.10 final visual sign-off remains pending**.

### Required final response format

| Phase | Status | Key fixes | Verification | Remaining issues |
|---|---|---|---|---|
| 8.5 | ... | ... | ... | ... |
| 8.2–8.6 | ... | ... | ... | ... |
| 8.8 | ... | ... | ... | ... |
| 8.9 | ... | ... | ... | ... |
| 8.7 | Deferred by user | None | Not run | Landing page selection |
| 8.10 | Pending | None | Not signed off | User acceptance |

Also include: Graphify update outcome; commit SHA and push outcome **only if actually performed**; links/paths to report and evidence; exact approvals still needed.

---

## Short invocation prompt

Read `OPENCODE_UIM_PHASE8_COMPLETION_PLAYBOOK.md` in the project root and follow its master prompt and all five phase prompts in order. **Skip Phase 8.7 entirely.** Implement and verify 8.5, 8.2–8.6, 8.8 and 8.9; write all findings, root causes, solutions, test results and blockers to `PHASE8_IMPLEMENTATION_RESULTS.md`. Refresh Graphify using the actual installed workflow. Prepare a clean, scoped commit and push only after verification and confirmation of the exact Git target; never force-push. Preserve the real database, permissions, unrelated changes and all existing functionality. Report honestly what is complete, blocked and untested.
