# UIM Workspace Drafts — README

Design explorations only. Nothing here touches the Laravel app; open the files
directly in a browser. All people, committees, and data are fictional
(`example.invalid` emails). See `AUDIT.md` (permissions) and `DESIGN-TOKENS.md`
(landing design system).

## How to open

No build step, no framework, no network calls. Open either file straight from
disk (double-click or `File → Open`):

- `mockups/draft-a.html` — "Sidebar workspace"
- `mockups/draft-b.html` — "Editorial top-nav workspace"

Both work offline: system font stacks stand in for Poppins/Onest, and the seal
is an inline SVG **placeholder** (the official raster,
`public/assets/logos/chs-sc-logo-128.png`, is not embedded to keep the files
self-contained).

## How the role switcher works

The top **Preview as** segmented control switches between three roles:

1. **Unassigned** — member with no committee. Dashboard shows the waiting
   banner; Documents/Requests are empty states with no create/decide actions;
   Profile works (Google-sign-in preview ON by default).
2. **Committee member** — belongs to Health Education + Records, works as the
   selected active committee. Full document/request flows; approve picker;
   Profile with password form (toggle the Google demo switch to see both).
3. **Administrator** — global (adviser/legacy) scope. Global Documents with
   Send/Extend/Revoke, All requests decisions, Members add/edit modal and
   unassigned filter. **No Profile and no bell**, matching the real admin layout.

Switching roles resets filters/tabs/pagination and returns to the dashboard.
The **Access** button next to the switcher opens a popover listing exactly what
the current role can and cannot do (from `AUDIT.md`), plus what is
Planned-in-preview. Navigation is hash-based (`#/documents`, …), so the back
button and bookmarks work per screen.

Every state-changing action (upload, edit, delete, offer, request, approve,
decline, accept, cancel, send/extend/revoke, member add/edit/remove, profile
and password saves, photo changes, sign-out) goes through one shared
confirmation dialog, shows a brief working/disabled state, and fires a toast.
Demo edits apply to the page's local state only.

## Draft comparison

| | Draft A — Sidebar | Draft B — Editorial |
| --- | --- | --- |
| Layout | Collapsible left sidebar, top bar, page header + filter card + results card | Landing-mirror header (brand, centered nav, avatar right), no sidebar, ruled ledger rows |
| Feel | Calm admin console wearing the landing style | Spacious, magazine-like; hero greeting reuses the landing hero (seal + motto caption) |
| Strengths | Familiar console pattern; dense tables efficient; sidebar scales to more screens | Documents/Requests feel central; attention row surfaces pending work; committee motif aids multi-committee users |
| Weaknesses | Sidebar + cards add chrome around simple flows; less distinctive | Ledger rows fit fewer columns; hero costs vertical space on small screens |
| Best-suited | Administrators and heavy daily operators | Committee members checking "what needs me" |

Both share the landing tokens (cream paper, pine actions, lime accents, square
cards, 3px controls), one `h1` per screen, native dialogs (Esc, focus return),
visible focus, `prefers-reduced-motion` support, and 360px/768px/desktop
responsiveness.

## Open design questions

1. Should the real app hide nav items a role cannot use (executives currently
   see denied links), or keep them with explanatory empty states?
2. Is "Requests" vs "Submissions" naming clear enough, or should the workspace
   rename one (e.g. "Access requests" vs "Committee inbox")?
3. Should approval grant per-person or committee-wide access in messaging?
   (Code grants committee-level; previews say so in toasts.)
4. Sidebar (A) or top-nav (B) as the single direction — or A for admins and B
   for members?

## Planned / extra (built in app, deferred in preview)

- **Executive admin** (scoped: own uploads + direct shares; no global
  documents/requests/members) and **legacy admin** transition variant.
- **Officer workflow**: project-head review, facilitating-officer final
  approval, CADS secretariat remarks, approval-assignee rules, no self-approval.
- **Submissions** queue (separate from Requests), **site content / committees /
  preview-publish**, **analytics detail**, **administrator-access** and
  **workflow-authority** screens.
- Real notification feed, session-expiry handling, and public contact form.
