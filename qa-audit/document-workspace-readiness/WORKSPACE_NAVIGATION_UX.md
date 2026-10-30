# Workspace Navigation and Responsive UX

## Recommendation: B — workspace shell inside UIM

Keep Documents inside the existing authenticated app and UIM session. On Documents routes only, replace the always-present full portal sidebar with a compact workspace header and an accessible persistent UIM navigation control (drawer/menu). Do not build a separate app, role system, or global icon rail as a second navigation concept. Other UIM modules remain a direct menu destination.

### Proposed information architecture

```text
UIM menu | Documents | [active committee/context] | Search… | Upload / New folder
┌────────────────────┬───────────────────────────────────┬───────────────┐
│ Locations          │ Breadcrumb / current location     │ Properties    │
│ Pinned (optional)  │ Toolbar + selection count         │ selected item │
│ My folders         │ Folder cards (when applicable)    │ details/actions│
│ Committee files    │ File list (paged)                  │ permission-safe│
│ Shared with me     │                                    │               │
│ Archive (permitted)│                                    │               │
└────────────────────┴───────────────────────────────────┴───────────────┘
```

Labels above are UX candidates, not proven current routes. “Shared with me” maps to current member `tab=shared`; My Queue/review actions remain in a distinct workflow location. Do not represent Requests, My Tasks, committee documents, or archives as one permission scope. “My Documents” needs council definition before use because current ownership may mean uploader, active committee, personal placement, or direct user share.

## Desktop (1440 / 1024)

- Persistent UIM menu button with a named dialog/drawer; include role-appropriate links to Dashboard, My Tasks, Search, Requests, Committee Requests, Documents and Admin where authorized. Do not expose hidden admin routes as a substitute for policy enforcement.
- Show active committee selector for multi-committee members and a clear single-committee label otherwise. On committee switch, clear or revalidate selected item, search result, tree and selection; an ID from prior committee must not remain actionable.
- Keep file navigation collapsible; details panel is optional and resizable only if content warrants it. Default can be list view; retain pagination and server-rendered query state.
- Properties must not compete with file list at 1024px; use a drawer/overlay around tablet width.
- Keep keyboard focus in menu/dialog, restore to invoker on close, and use current `UIMModal`/`UIMConfirm` rather than duplicated focus/ESC code.

## Tablet (768)

- Collapse folder navigation to a labeled location picker/drawer; do not leave a narrow permanent tree beside file list.
- Properties opens as a side drawer or full overlay; selected row remains visible when closed.
- Toolbar wraps with primary action visible; secondary actions move to a menu. Maintain ≥44px interactive targets.
- Support touch and external keyboard. Do not rely on drag gestures or hover for actions.

## Phone (320 / 390)

- One-column location-first browser. Opening a folder navigates to a distinct view with a back/breadcrumb control; no desktop columns squeezed into viewport.
- Compact top bar: accessible UIM menu, location/committee, search, and primary add action. Search should remain a scoped page search (not conflict with global search).
- Selection mode explicit; a bottom action sheet appears only with selected rows. Properties uses a full-height dialog or bottom sheet with close control, safe-area padding and scroll ownership.
- Preserve browser Back/Forward. Folder navigation must remain deep-linkable. Retain query terms and filters when moving within the folder; clear or confirm selection on route/committee context changes.
- Do not bind Ctrl/Cmd shortcuts on mobile or intercept browser navigation/selection keys.

## Navigation and return state

The current `folder` query and `document-filter.js` progressively-enhanced history support restore folder location within Documents. Cross-module navigation currently does not consistently carry it. Proposed safe default:

1. Keep canonical location, committee context, filters and view in URL query parameters.
2. For module transitions, use an internal allowlisted return route/state (route name plus validated primitive query values), not arbitrary `return_to` URL.
3. On return, re-resolve active committee and folder visibility; if permission expired or context changed, land at the nearest authorized root and show a neutral message.
4. Focus restoration: on return to Documents, focus the originating row/control if it still exists and remains visible; otherwise focus page heading/results region.
5. Browser history should reflect meaningful location changes; do not push entries for every filter keystroke beyond existing behavior without product decision.

## Existing navigation evidence and gaps

- Global shell and side menu: `resources/views/components/app-shell.blade.php:13-74`.
- Member links and multi-committee selector: `resources/views/layouts/member.blade.php:7-44`.
- Admin links and role-filtered entries: `resources/views/layouts/admin.blade.php:10-37`.
- Folder location/tree/breadcrumb: `resources/views/documents/_folder-browser.blade.php:12-99`; `_folder-nav.blade.php:11-54`; `_folder-tree-items.blade.php:1-25`.
- Responsive current CSS: `public/css/ui.css:331-428`; historical browser report says 320/390/768/1440 checked at prior worktree (`qa-audit/implementation/phase-02-03/UI_PLAYWRIGHT_RESULTS.md:22-54`).
- Existing filter/history behavior: `public/js/pages/document-filter.js:131-220`; server fragment refresh and history source.
- **Current UI was not browser-observed in this audit.** Exact proposed shell is not implemented.

## Accessibility acceptance cues

- Use semantic navigation, headings, list/table semantics, explicit selected state, accessible names for icon-only controls, and status announcements for result/selection changes.
- A folder tree currently renders nested lists and links, not the ARIA treeview keyboard pattern; retain ordinary list navigation or implement a fully keyboard-complete tree pattern, not partial `role=tree`.
- Menus need arrow-key/Tab behavior and Escape, focus restoration, touch equivalent, and no reliance on Shift+F10 alone.
- Test reduced motion, zoom/reflow, forced colors, keyboard-only operation, screen reader on representative roles. Current historical report explicitly excludes manual screen-reader audit.
