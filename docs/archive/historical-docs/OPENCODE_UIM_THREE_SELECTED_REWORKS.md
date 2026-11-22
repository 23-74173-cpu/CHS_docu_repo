# OpenCode implementation prompt — UIM selected three reworks

## Files in project root

- `uim-selected-three-reworks.html` — authoritative visual reference for the **three selected designs only**.
- `OPENCODE_UIM_THREE_SELECTED_REWORKS.md` — this implementation instruction.

## Mission

Inspect the existing CHS SC · UIM Laravel codebase and implement the three selected design updates **in the real application**. The HTML is a visual/interaction reference, **not** a production page to embed or copy wholesale. Preserve existing application behavior, authorization, routes, authentication providers, and backend workflows.

Selected designs:

1. **Page header: 07 · Editorial Stack**, card-contained, white surface, subtle border/shadow, breadcrumb at top left, page information action at top right, title/subtitle in lower-left, small contextual page icon at lower-right. Use a reusable Blade component (or the project's existing equivalent) with configurable title, subtitle, breadcrumb, icon, and optional page-info content. Adapt it consistently to relevant dashboard/admin/member pages without inventing functionality. Preserve the page's current content and page-specific semantics.
2. **Login: 01 · Institutional**, two columns on desktop: login form on left, dark forest-green illustrated/brand panel on right. On mobile stack responsively, preserving login form priority. Keep the application's real email/password validation, CSRF protection, error messages, session behavior, Google sign-in flow (if configured), redirects, accessibility, and existing approved council logo/brand assets. **Do not include demo account shortcuts/buttons in the production UI**. The prototype uses an illustrative `SC` mark only as a placeholder; prefer the existing approved CHS SC logo. Do not add fake authentication behavior or hardcoded credentials.
3. **Logout confirmation: 02 · Focused**, compact centered modal with circular soft-green icon, centered title/description, stacked full-width primary `Log out` and secondary `Cancel` buttons. The primary button must submit the application's **existing logout action** through its secure route/form (including CSRF as applicable), and cancel must close without side effects. Implement accessible dialog semantics, focus management, Escape, focus return, keyboard navigation, and sensible mobile width. Do not substitute a JS-only logout or alter logout semantics.

## Important constraints

- **Filters belong in the existing global top navbar**, never inside the page header card and never under the page title/subtitle. Reuse existing page-specific filter triggers and behavior; avoid duplicates. Do not invent new filters on pages that do not have them.
- **Do not integrate Quick Actions** or a floating action button anywhere as part of this work.
- Preserve the **separate Documents workspace** and its existing navigation and folder sidebar. The new shared page header must not accidentally replace or break that workspace layout.
- Preserve current role/committee access restrictions, notifications, document permissions, request actions, and existing app shell.
- Respect existing typography, icons (Lucide where already used), spacing tokens, responsive conventions, reduced-motion preferences, and the Quiet Elevation design language.
- Do not add demo shortcuts, fake records, fake charts, sample credentials, or the HTML preview's simulated interactions to the production application.
- Avoid unnecessary dependencies, duplicated markup, broad unrelated refactors, and inline page-specific CSS if existing design tokens/components can be reused.

## Required workflow

1. Read both root files. Inspect `AGENTS.md` and any repository-specific instructions before editing. Check git status; preserve all unrelated changes.
2. Locate existing shared headers, login view, authentication controllers/routes, logout control/modal, navbar filter controls, Documents workspace layout, and relevant CSS/JS components. Briefly map the current files and describe the proposed changes.
3. Implement in small, reviewable batches: **(A) shared Editorial Stack header**, **(B) Institutional login**, **(C) Focused logout modal**. Wire real application functionality, not prototype stubs.
4. Verify no duplicated filters, no Quick Actions, no demo login shortcuts, and no broken Documents workspace. Test keyboard interactions, error display, desktop/tablet/mobile widths, and role-specific layouts.
5. Run only safe non-destructive checks that are already permitted in the repo. **Do not run database resets, migrations, `migrate:fresh`, database-backed tests, or other destructive commands without explicit approval.** Do not commit, push, deploy, change production configuration, or overwrite unrelated work.
6. Report exact changed files, what was implemented, checks run/results, remaining visual/functional discrepancies, and any items needing approval. Do not claim browser visual acceptance without actually performing it.

## Acceptance criteria

- Header visibly matches **07 Editorial Stack** in `uim-selected-three-reworks.html` and is reusable on appropriate pages.
- Login visibly matches **01 Institutional** with the actual authentication functionality and no demo account list.
- Logout dialog visibly matches **02 Focused** and uses the real logout route only after confirmation.
- Top-navbar filters remain in place and function correctly; no second filter beneath the title.
- No Quick Actions/FAB introduced.
- Documents remains a separate workspace.
- Existing workflows and permissions are intact; responsive and keyboard-accessible behavior is verified as far as tooling permits.

**Begin by reading both files and inspecting the repository. Then implement these three changes only.**
