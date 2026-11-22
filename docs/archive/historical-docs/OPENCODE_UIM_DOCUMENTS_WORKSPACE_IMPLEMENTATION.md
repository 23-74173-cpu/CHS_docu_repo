# OpenCode Implementation Prompt — CHS SC · UIM Documents Workspace

## Mission

Implement the **Documents workspace redesign only** in the existing CHS SC · UIM Laravel application, using the standalone HTML prototype in the repository root as the visual and interaction reference:

- `uim-documents-workspace-only.html` — source of truth for the new Documents workspace layout and styling.
- `OPENCODE_UIM_DOCUMENTS_WORKSPACE_IMPLEMENTATION.md` — this implementation brief.

**Do not embed the prototype as an iframe or replace the live application with static HTML.** Translate the design into the application's existing Blade layouts/components, CSS, JavaScript, and Laravel-backed data and actions. Preserve all real functionality, authorization, and records.

## Step 1 — Inspect before editing

1. Read `AGENTS.md`, any relevant project instructions, and both root-level reference files.
2. Identify the existing Documents routes, controllers, policies, views, shared layouts, JavaScript, CSS, file/folder models, and document actions. Determine the currently supported behavior for folders, document metadata, uploads, versions, sharing, search, filters, grid/list views, and contextual menus.
3. Review existing uncommitted changes; do not overwrite unrelated work.
4. Summarize the implementation map and any differences between the prototype and the real application. Then proceed with scoped implementation, without waiting for approval unless a risky operation is necessary.

## Visual specification

- Keep Documents as a **dedicated, separate file-management workspace**, distinct from the main admin dashboard shell, consistent with the existing UIM Documents route and role access. Retain a clear route back to the main UIM area.
- Follow the HTML's Quiet Elevation visual direction: clean off-white/white surfaces, restrained forest-green accents, readable typography, subtle borders, balanced spacing, and clear hover/focus states. Prefer consistency with the application's existing design tokens and components.
- Preserve the workspace's file-navigation structure: top navigation/header, left folder sidebar, current-folder breadcrumb/path, content area, folder and document items, and appropriate controls.
- Use **Lucide icons** for folder/file types and actions, with consistent sizing, stroke weight, and accessible labels. Avoid emojis and generic or mismatched symbols. Use the project's installed icon approach; avoid unnecessary dependencies or external CDN requirements.
- Support responsive desktop, tablet, and mobile layouts. On narrow screens, provide an accessible folder drawer/sheet or equivalent compact navigation. No horizontal overflow, clipped controls, or inaccessible menus.
- Keep **grid/list view** switching where already supported; views should be mutually exclusive, preserve actual data, and present clear active state. Persist preference only if existing app behavior supports it or a lightweight local preference is appropriate.
- Keep folder selection, breadcrumb navigation, search, sorting/filtering, and item actions connected to real routes/state. Menus must work by keyboard and touch as well as pointer. Hover-only reveal is acceptable on hover-capable devices, but controls must remain discoverable on touch and focus.
- Maintain existing document information, upload, version, sharing, archive/trash, and related dialogs/actions where supported. Do not add nonfunctional buttons to imitate the prototype; if a prototype feature is not supported by the backend, retain the existing supported workflow or identify the gap in the final report.
- Use real folder names, file names, icons derived from actual file types, counts, dates, permissions, and records. **Do not hardcode prototype sample files/folders as production data.**

## Explicit removal

Do **not** display the introductory/marketing header from the prototype's earlier version:

- `Documents workspace`
- `Your files, organized.`
- `Browse committee folders and council documents in one workspace.`

The workspace should open directly into the file-management interface. Do not replace those lines with another large hero/banner.

## Navigation and filter rules

- Keep page-specific filter controls in the **existing top navbar/toolbar**, not below a page title/subtitle. Avoid duplicate filter buttons.
- Preserve actual existing filters and their parameters, including access-scoped behavior; do not substitute decorative popovers.
- Do **not** add Quick Actions, floating action buttons, or a global plus-button shortcut.
- Preserve existing notifications, account menu, navigation, and authentication behavior. Do not redesign the public landing page, login, or unrelated dashboard sections as part of this task.

## Functionality and security requirements

- Keep the current Laravel routes, controllers, models, policies, middleware, validation, CSRF protections, and storage integration authoritative.
- Preserve per-role and per-committee visibility; never expose restricted folders, documents, download links, metadata, or actions through UI changes or client-side-only filtering.
- Keep authorization enforced server-side for viewing, downloading, uploading, editing, sharing, archiving, restoring, and deleting.
- Do not change database schemas or storage paths unless absolutely required; request approval before migrations or any data-changing maintenance.
- Ensure empty, loading, error, long-filename, large-folder, and permission-denied states remain usable and styled.
- Reuse existing assets and styles where possible. Avoid introducing unnecessary packages or breaking the offline/local-network assumptions.

## Implementation approach

1. Make a concise mapping of prototype regions to existing app components.
2. Refactor shared Documents shell, sidebar, toolbar, file/folder item components, and dialogs as needed, while minimizing changes outside Documents.
3. Wire every visible action to the existing backend behavior. Maintain functional search/filter/sort, navigation, upload, file details, and grid/list mode.
4. Review responsive behavior and accessibility: semantic buttons/links, accessible names, keyboard navigation, visible focus, Escape to close menus/drawers, sensible focus management, contrast, and touch targets.
5. Remove dead prototype-only markup, mock handlers, sample records, and duplicate controls.

## Verification and safety

- Inspect the current git status before editing; preserve unrelated dirty files.
- Perform **non-destructive** verification such as syntax checks, existing frontend build/lint checks when safe, and route/view review.
- If browser access is available, manually verify desktop and mobile layouts, real folder navigation, search, filters, grid/list toggle, menus, document info, uploads, and permission-dependent states. Do not claim checks you did not run.
- Do **not** run `migrate`, `migrate:fresh`, seeders, database resets, or database-backed test suites without explicit approval and the project's guarded QA isolation procedure. Do not change real data just to test the UI.
- Do **not** commit, push, or deploy unless explicitly requested.

## Acceptance criteria

- Documents is a separate, cohesive workspace matching the supplied HTML's overall layout and design.
- The three-line introductory hero is absent.
- Lucide icons are used consistently for documents, folders, and actions.
- Folder sidebar, breadcrumbs, toolbar, real file/folder data, and supported workflows remain operational.
- Exactly one relevant filter control appears in the top navbar/toolbar, not under a page heading.
- No Quick Actions or floating action button.
- Responsive, keyboard-accessible, touch-friendly, and consistent with the existing UIM design.
- No regressions to authorization, uploads, downloads, document metadata, versions, or other existing functionality.

## Final report

Provide: (1) files changed, (2) key design and behavioral changes, (3) checks performed and outcomes, (4) any unverified functionality or backend gaps, and (5) remaining discrepancies from the HTML reference. Clearly distinguish completed work from pending verification.
