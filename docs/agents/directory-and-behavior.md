# Directory Map and Behavior Locations

Part of the [agent guide](../../AGENTS.md) (§4 Directory Map and Read-First
Files, §6 Where Behavior Lives). Read [AGENTS.md](../../AGENTS.md) first.

## Directory map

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

## Routes and controllers

- Public: `/` -> `LandingController`; `/contact` -> `ContactController` with
  `throttle:5,10`.
- Auth: `/login` -> `Auth\LoginController`; Google -> `Auth\GoogleController`;
  `/member/login` and `/admin/login` redirect to `/login`.
- Notifications: `/notifications/*` uses `auth` and `active.session`.
- Member routes (`auth`, `role:member`, `active.session`): dashboard, profile,
  documents, access requests, and context selection.
- Committee request routes use `auth` and `active.session`; policies decide the
  assignment-level action. New internal requests are saved as drafts and use the
  `member.committee-requests.submit` route for authorized Project Head submission
  to an explicitly assigned active Committee Member.
- Admin routes (`auth`, `role:admin`, `active.session`): CMS, committees, people,
  documents, access requests, and workflow admin.

## Domain behavior

- `Member\DocumentController` lists owned/shared tabs, resolves the current
  folder and upload destination, streams downloads, and updates/deletes owned
  documents.
- `Admin\DocumentController` extends it, adds global listing/upload and shared
  folder grants, and owns Admin Send, revoke, and expiry extension.
- `FolderProvisioner` creates idempotent private committee roots plus the
  Council Shared root (demo roots only when demo mode is enabled).
  `FolderAccess` owns visibility/manage/grant decisions; `FolderService` owns
  scoped CRUD, hierarchy moves, document placement, and grant writes.
- `FolderController` handles member/admin folder and document-move mutations;
  routes are `member.folders.*`, `admin.folders.*`, and
  `member.documents.move`/`admin.documents.move`.
- `DocumentRequests` creates requests/offers, decides them in transactions,
  grants expiring shares, records activities, and notifies users/committees.
- `DocumentWorkflow` is the single source of truth for document status moves:
  transactions with row locks, history rows, activity entries, notifications.
  New member submissions record the selected active Committee Member and
  Project Head submitter in status-history metadata; existing pending records
  keep their legacy Project Head review behavior.
- `CommitteeRequests` owns submission, review, approval, reassignment, override,
  comments, deadlines, completion, notifications, and activity records. New
  internal requests follow Project Head submission → assigned active Committee
  Member review → configured Facilitating Officer decision. Imported requests,
  admin-created workflow records, and existing pending stages retain their
  current path. Writes use row locks and transactions.
- `CommitteeRegistry` is the canonical committee lookup for the ten configured
  slots: the stable `cfim`, `chear`, and `cads` keys plus seven `demo-*` keys
  that load only when `committees.allow_demo` is true. It fails closed for
  unknown, malformed, disabled, or demo-disabled keys and owns abbreviations,
  names, kinds, slots, directory mappings, and submission state.
- `CommitteeWorkflowAuthorities` derives eligible Project Heads, eligible
  Facilitating Officers, and Super Admin configuration from the registry.
  Assignment expiry/revocation is part of eligibility.
- `CommitteeImports` creates imported CFIM funds requests; `GuestImports` keeps
  CHEAR/CADS separate. Both use the HMAC-authenticated API route and durable
  response-ID deduplication. Setup and limitations live in
  `docs/integrations/google-forms/LOCALHOST_GOOGLE_FORMS_SETUP.md` and `docs/integrations/google-forms/LOCAL_AUDIT.md`.
- CADS guest records retain labelled answers/canonical document fields in
  `raw_payload`; `GuestRequests` assigns a unique tracking number once through
  the CADS Secretariat policy boundary, records activity metadata, and queues
  a number-only notification without enabling document delivery.
- `CommitteeContext` stores `active_committee_key` and rejects unassigned keys.
- `AccountSession` establishes, caches, revokes, and checks one active session.
- `UimContent` owns public draft/published payloads, known committees, request
  labels, and email stripping. The landing page reads published content only.

## Persistence

- `Document` / `DocumentShare`: private files and committee/direct grants;
  `Document::visibleTo()` and `DocumentShare::active()` are key scopes.
  `Document.folder_id` is a nullable organizational pointer only.
- `Folder`, `FolderGrant`, and `FolderActivity`: virtual hierarchy, explicit
  shared-area grants, and folder audit. Roots are provisioned by migration and
  `FolderProvisioner`; `FolderDmsTest` covers the invariants.
- `DocumentRequest`: cross-committee access requests and offers.
- `CommitteeRequest`, `CommitteeRequestActivity`, `CommitteeWorkflowAuthority`,
  and `CommitteeWorkflowAuthorityEvent`: operational workflow and audit trail.
- `UserCommitteeAssignment`: normalized assignments; preserve legacy fallbacks.
- `DocumentStatusHistory`: per-document status trail backing the timeline UI.
- `SiteContent` (draft/published), `CouncilContact` (directory), `DocumentActivity` (audit).

## UI sources

- `layouts/base.blade.php`: tokens, modals, notifications, sidebar, page shell.
- `x-app-shell`, `x-topbar`, `x-toast`, `x-quick-actions`, and `x-icon`: portal.
- `x-modal` and `x-confirm-modal`: `public/js/uim-confirm.js` runtime.
- `resources/views/components/ui/`: cards, tabs, tables, filters, skeletons,
  lazy sections, badges, images, stats, and status badges (`x-ui.status-badge`).
- `resources/views/documents/`: cards, fragments, upload, detail/share modals,
  folder browser/nav/tree, folder modals, breadcrumbs, and move controls.
