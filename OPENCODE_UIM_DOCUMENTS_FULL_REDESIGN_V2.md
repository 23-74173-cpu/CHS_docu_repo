# OpenCode implementation brief — CHS SC · UIM Documents Workspace (Full Redesign V2)

## Objective
Fully redesign the **existing, separate Documents workspace** in the real Laravel application. You have permission to substantially restructure its **presentation, layout, Blade partials/components, styling, and client-side interactions**, rather than merely making superficial CSS tweaks. **Preserve the existing document-management capabilities, data, routes, policies, authorization, and workflows.** The screenshot(s) and `uim-documents-workspace-only.html` in the repository root are design/context references, not a requirement to copy every visual flaw.

## Mandatory first steps
1. Read this Markdown file and `uim-documents-workspace-only.html` from the project root. Inspect the current Documents views, layouts, JS/CSS, route definitions, policies, controllers, services, and related tests. Also inspect existing project instructions (`AGENTS.md`, etc.).
2. Identify every existing document action and permission boundary before editing. Make a short mapping of current UI components to the new design.
3. Preserve unrelated working-tree changes. Do not overwrite unrelated work or change unrelated modules.
4. Implement in manageable batches and verify each batch. Do not merely embed the standalone HTML as an iframe or replace real data with mock data.

## Keep these Documents workspace headers and controls (non-negotiable)
The attached screenshots show the functional top area. **Retain its structure, placement logic, and capabilities**, even while refining spacing, sizing, typography, iconography, focus states, and responsiveness:

- **Workspace shell:** Documents remains its own dedicated file-manager workspace, separate from the standard dashboard page layout, with the existing global top bar and a left **Files** folder/navigation sidebar.
- **Left sidebar heading:** `Files` with the folder icon and the existing sidebar search control. Retain Home, folder tree, and existing accessible navigation entries according to permissions; unavailable locations must remain clearly identified, not fabricated as working features.
- **Top location header / breadcrumb bar:** Keep the prominent **Home / current folder breadcrumb path** (home icon and folder trail). It must reflect the real current location and support navigation where permitted.
- **Breadcrumb action trigger:** Keep the **vertical three-dot (ellipsis) button at the right end of the breadcrumb/location bar**. It opens the *location-level* actions menu. Do not relocate it to an unrelated card, remove it, or confuse it with per-file menus.
- **Location-level menu actions:** Preserve **Upload document**, **Refresh**, **Copy location**, **Select all**, **Properties**, **Export CSV**, and **Archived documents** as shown, subject to the application's existing permissions and actual capabilities. Keep labels recognizable, Lucide icons, accessible keyboard behavior, appropriate disabled/hidden states, and working real handlers. Do not implement fake actions.
- **Right-side view controls:** Keep **Grid view**, **List view**, and the **existing filter/settings/sliders control** at the far right of the top workspace toolbar. Preserve the ability to switch views and apply the actual filters. These are distinct from the breadcrumb ellipsis.
- **Per-item ellipsis:** Keep separate context menus for folders and documents (as permitted) without duplicating the location-level menu. Prefer hover/focus reveal on hover-capable devices and visible/touch-accessible access on touch devices.

The user specifically wants the **headers shown in the screenshots retained**, but the rest of Documents may be redesigned extensively. Do not add a redundant page-title/intro hero such as `Documents workspace`, `Your files, organized.`, or `Browse committee folders and council documents in one workspace.`

## Design direction
- Use a polished, purposeful, intuitive **file manager** visual language consistent with UIM's Quiet Elevation aesthetic: warm/neutral white surfaces, restrained forest-green accents, excellent typography, refined dividers, subtle elevation, consistent spacing, clear selection/focus states.
- Replace generic-looking icons with **Lucide icons** (using the project's existing icon integration if present). Choose recognizable, distinct icons for folder, shared folder, TXT, DOC/DOCX, PDF, CSV, PNG/image, archive, upload, download, search, filter, sort, list/grid, refresh, copy, info, and actions. Differentiate file types without excessive decorative color.
- Improve the folder/document layout, information density, alignment, naming truncation, secondary metadata, and item interaction. Do not recreate the screenshot's cramped row of giant blue folders, misaligned ellipses, or oversized whitespace.
- Preserve a fast, scannable grid and a useful, properly aligned list/table view. Only the selected view should be visible; both must use the same real data and action permissions.
- Preserve real folder hierarchy, Council Shared access, empty/loading/error states, long names, deep breadcrumb paths, pagination where present, selection, and existing document metadata.
- Make the breadcrumb ellipsis menu feel anchored and intentional: align to its trigger, fit within the viewport, prevent clipping/overflow, support click-outside/Escape, focus return, and accessible menu semantics. On small screens, use an appropriate popover or action sheet while preserving the same commands.
- Keep upload and document information workflows, folder overview, document details/properties, versions, sharing, activity, and archive flows working. Folder Overview and tabbed Document Information are **different** interfaces; do not merge them.
- Responsive behavior: desktop left folder rail; narrow-screen accessible drawer; no horizontal overflow, clipped menus, unreachable buttons, or hidden essential actions. Respect reduced motion and keyboard navigation.
- Do **not** introduce Quick Actions, floating plus/FAB, demo content, or unrelated dashboard UI. Any page-level filter outside Documents should remain in its existing **top navbar**, not beneath page titles.

## Functional and security preservation
- Reuse real Laravel models/controllers/services/Blade routes and existing front-end conventions. Preserve server-side permission checks, committee scope, approval status restrictions, version pinning, access grants, expiring shares, and private download routes. UI hiding is not authorization.
- Never expose private file URLs, bypass document policies, silently broaden visibility, or invent backend endpoints.
- Preserve upload validation, CSRF protection, request methods, activity/audit logging, and accessible confirmation/error feedback.
- If a pictured command is currently unsupported, inspect whether an existing implementation exists. If not, **do not fake success**: keep it appropriately disabled or explain the gap in the final report, unless a safe implementation is already within scope and existing architecture.
- Do not remove any working features simply because they are absent from the reference prototype.

## Execution and validation
1. Inventory existing UI and functions; state the intended component/layout changes.
2. Implement shared layout and top toolbar while retaining every mandatory header/control listed above.
3. Redesign folder sidebar, folder/document cards, list view, contextual menus, dialogs, and responsive states.
4. Run **non-destructive** checks available in the repository (lint, formatting, Blade/static validation, JS build where safe). Inspect responsive/keyboard behavior where tools permit.
5. **Do not** run migrations, `migrate:fresh`, seeders, DB resets, database-backed tests, or QA browser mutations without separate explicit approval and the project's required disposable QA environment/handoff. Do not commit, push, or deploy without approval.
6. Final report: modified files; preserved toolbar/menu commands and their handlers; completed UX improvements; checks run/results; anything not verified; remaining limitations or permission-dependent actions.

## Acceptance checklist
- [ ] Documents is still a separate workspace with `Files` sidebar.
- [ ] Home/current-folder breadcrumb is retained and works.
- [ ] Ellipsis remains attached to the breadcrumb bar and opens the correct **location-level** menu.
- [ ] Upload document, Refresh, Copy location, Select all, Properties, Export CSV, Archived documents are preserved according to real functionality/permissions.
- [ ] Grid, List, and filter/settings controls remain at the far right of the toolbar.
- [ ] File/folder contextual menus remain separate and functional.
- [ ] Layout looks materially redesigned, not merely recolored; Lucide icons are used consistently.
- [ ] Folder overview and document information modals remain distinct.
- [ ] No redundant introductory hero and no Quick Actions/FAB.
- [ ] Responsive, accessible, permission-safe, and uses real data.

**Start by reading both files and auditing the current implementation, then make the redesign. Do not stop after writing a plan unless a genuine blocker requires user input.**
