# CHS SC · UIM — Architecture

> Historical architecture snapshot, verified against commit `4bc2913`
> (2026-10-17). Deployment defaults and guest-request scope have since changed;
> use `HOSTINGER_IMPLEMENTATION_PLAN.md`, `OPERATIONS.md`, and
> `LEGACY_GUEST_FUNCTIONALITY_AUDIT.md` for current decisions. This file changes
> no application behavior.
>
> Companion documents:
> [OPERATIONS.md](OPERATIONS.md) (current Hostinger profile) and
> [SCALABILITY_AND_PERFORMANCE_AUDIT.md](SCALABILITY_AND_PERFORMANCE_AUDIT.md)
> (concurrency, load testing, and horizontal scaling).
> This document describes **what the system is**, not whether it scales.

## 1. Purpose and scope

CHS SC · UIM is a Laravel web application for a College of Health Sciences
Student Council. It has three surfaces:

- a **public CMS-backed landing page** (published content only),
- a **member portal** (committee documents, access requests, operational
  committee requests), and
- an **administrator portal** (CMS, committees, people, documents, approvals).

This document maps the components, data flow, storage, authentication, and
asynchronous work. It intentionally does **not** claim capacity or throughput;
those are covered by the audit linked above.

## 2. Verified stack

| Layer | Version / choice | Source |
| --- | --- | --- |
| Language | PHP 8.5 target (repository constraint `^8.4.1`) | `composer.json`, Hostinger plan |
| Framework | Laravel 13.35.0 (permits `^13.17`) | `composer.lock` |
| Database | MySQL for local/CI QA; MariaDB/InnoDB is the Hostinger production contract | `config/database.php`, `ProductionConfiguration` |
| Sessions / cache / queue | Hostinger: database sessions, file cache, database queue; scheduler has a dedicated DB lock store | `OPERATIONS.md`, `HOSTINGER_IMPLEMENTATION_PLAN.md` |
| Frontend | Blade + Vite 8.3.4 + Tailwind CSS 4.3.3 | `package.json` |
| Browser tests | Playwright 1.61.1; k6 script in `tests/load/` | `package.json`, `tests/load/peak.js` |
| Auth | One `web` session guard + Laravel Socialite 5.31.0 (Google) | `config/auth.php`, `composer.json` |
| Tests | PHPUnit through the guarded `scripts/qa/test-phpunit.sh`; offline browser/source suite through `npm run test:browser` | `composer.json`, `package.json`, `docs/agents/qa-and-commands.md` |
| Optional local/container runtime | FrankenPHP sample image; not the Hostinger Premium deployment profile | `Dockerfile`, `compose.production.yml` |

The application is a **single Laravel codebase** with no separate API
service, no microservices, and no message broker in the default profile.

## 3. System context

```mermaid
flowchart TB
    subgraph Users
        Visitor["Public visitor"]
        Member["Member<br/>(committee)"]
        Admin["Admin<br/>(adviser / executive)"]
    end

    subgraph App["Laravel application (single codebase)"]
        Web["Web process<br/>Nginx + PHP-FPM or FrankenPHP"]
        Worker["Queue worker<br/>notifications,default"]
        Scheduler["Scheduler<br/>schedule:work"]
    end

    subgraph Data["Persistence"]
        DB[("MariaDB production / MySQL QA<br/>app data + sessions + queues + scheduler lock")]
        Cache["File cache<br/>application locks/proof counters"]
        Docs["Private documents disk<br/>local or S3/R2"]
        Pub["Public disk<br/>CMS images / portraits"]
    end

    subgraph External["External services"]
        Google["Google OAuth 2.0"]
        Forms["Legacy Forms/HMAC intake<br/>closed by default; retirement pending"]
        Mail["SMTP / mail transport<br/>(log in local)"]
    end

    Visitor --> Web
    Member --> Web
    Admin --> Web
    Web --> DB
    Web --> Cache
    Web --> Docs
    Web --> Pub
    Web --> Google
    Forms --> Web
    Worker --> DB
    Worker --> Mail
    Scheduler --> DB
    Scheduler --> Mail
```

Hostinger profile: database sessions and queues, file-backed cache locks, and a
dedicated database cache store for scheduler mutexes. The production host is
MariaDB; disposable QA may use MySQL. New anonymous intake is closed by default;
authenticated internal requests use registered accounts. Historical guest
records/capabilities remain a separate staged-retirement concern, not the normal
request workflow.

## 4. Request lifecycle (authenticated member page)

```mermaid
sequenceDiagram
    participant B as Browser
    participant W as Web process
    participant S as Session store (DB)
    participant C as Cache store (DB)
    participant D as MySQL
    participant V as View composers

    B->>W: GET /member/documents (session cookie)
    W->>S: load session
    W->>D: resolve user
    W->>W: middleware: auth, role:member, active.session
    W->>C: AccountSession::activeSessionId (cached 10 min)
    alt cached session id != current
        W-->>B: 302 /login (signed out elsewhere)
    end
    W->>V: render layouts.member + components.topbar
    V->>D: pending request count, share alerts, bell data (bell cached 5 s)
    W->>D: paginated document query (12/page)
    W-->>B: HTML (Blade + prebuilt Vite assets)
```

Notable per-request work (relevant to the audit, not defects):

- `EnsureActiveSession` reads the active-session id through
  `Cache::remember(..., 10 min)` and, on a miss, queries `users`.
- Two **view composers** run on portal pages: `components.topbar` (bell data
  cached 5 s; share alerts and pending-request count are not cached) and the
  `layouts.member` / `layouts.admin` badge composer.
- `User::committeeKeys()` issues a `user_committee_assignments` query unless
  the relation is already loaded, and is called from several of those paths.

## 5. Application components

```text
app/
  Console/Commands/     custom Artisan commands (expiry, prune, demo, UAT)
  Http/Controllers/     Public, Auth, Member, Admin, GuestRequest actions
  Http/Middleware/      EnsureRole, EnsureActiveSession
  Http/Requests/        Form Request validation (e.g. document upload)
  Models/               Eloquent models + scopes (visibleTo, active, pending)
  Notifications/        queued database notifications
  Policies/             authorization source of truth
  Providers/            view composers + boot logic
  Services/             domain workflows and reusable operations
```

Domain services that own multi-write transitions:

- `DocumentWorkflow` — the document approval state machine
  (`draft → pending_review → pending_approval → approved`, with
  `revision_required` / `rejected`). Every transition runs in a transaction
  with a row lock and a status re-check, and retries deadlocks.
- `DocumentRequests` — access requests and offers, decided transactionally,
  granting expiring shares.
- `CommitteeRequests` — operational request submission, review, approval,
  reassignment, override, and completion.
- `GuestDeliveries` — guest fulfilment attempts, grants, and acknowledgement.
- `AccountSession` — single active session per account (cache lock + column).
- `CommitteeContext` / `CommitteeWorkflowAuthorities` — active committee and
  eligible reviewer/approver resolution.

## 6. Data model and persistence

Schema is additive and migration-driven (`database/migrations/`, 41 files).
Principal tables:

| Area | Tables |
| --- | --- |
| Identity | `users`, `sessions`, `cache`, `cache_locks`, `user_committee_assignments` |
| Documents | `documents`, `document_shares`, `document_activities`, `document_status_histories` |
| Requests | `document_requests`, `committee_requests`, `committee_request_activities` |
| Workflow authority | `committee_workflow_authorities`, `committee_workflow_authority_events` |
| Guest / imports | `guest_requests`, `guest_delivery_*`, `council_roster_entries`, `committee_import_receipts` |
| CMS | `site_contents`, `council_contacts` |
| Queue | `jobs`, `job_batches`, `failed_jobs`, `notifications` |

**Indexes** relevant to peak reads exist and are explicit, e.g.:
`documents(committee_key,status)`, `document_shares(committee_key)`,
`document_requests(to_committee_key,status)` and `(kind,status)`,
`committee_requests(committee_key,status,workflow_stage)`,
`notifications(notifiable_type,notifiable_id,read_at)`,
`user_committee_assignments(committee_key,active)`,
`document_shares(expires_at,document_id)`. See
`database/migrations/2026_10_10_000013_add_peak_query_indexes.php`.

**Pagination** is used on every listing surface (`paginate(10|12|15|20|25)`),
so list pages do not load unbounded rows. Unbounded `->get()` calls are
limited to intentional small/bounded queries.

**Authorization** is policy-driven; visibility scopes (`Document::visibleTo`,
`DocumentShare::active`, `DocumentRequest::pending`,
`CommitteeRequest::visibleTo`, `GuestRequest::visibleTo`) are the query-level
boundary. Active committee assignments control member visibility and fail
closed on unknown keys.

## 7. Filesystem / storage

| Disk | Root | Visibility | Serving |
| --- | --- | --- | --- |
| `documents` | `storage/app/private/documents` (or S3/R2 when `DOCUMENTS_DISK=s3`) | private | **never** a public URL; only policy-checked controller streaming |
| `local` | `storage/app/private` | private | `serve=true` |
| `public` | `storage/app/public` via `/storage` symlink | public | CMS images, portraits |

`documents` is intentionally `serve=false`. Downloads stream through
controller actions that check policy and grant status; `stored_path` is never
exposed. Uploads are validated for extension, detected MIME, and size against
`config/documents.php` (`max_kb` default 20480).

## 8. Authentication, session, and authorization

- Public registration does not exist for staff: Google sign-in requires a
  verified account on an allowed domain **and** an existing UIM account.
- One `web` guard backed by `App\Models\User`; roles are `admin` and `member`,
  with admin sub-roles (adviser / executive) and member committee assignments.
- **One active browser session per account** (`EnsureActiveSession` +
  `AccountSession`). A second sign-in invalidates the first, which is why a
  multi-VU load test against a single account measures a broken flow (see the
  audit's methodology section).
- Route families: public (`/`, `/contact`), auth (`/login`, Google callback),
  notifications, member (`auth`, `role:member`, `active.session`), admin
  (`auth`, `role:admin`, `active.session`). Roughly 115 routes
  (`php artisan route:list`).
- Throttles are preserved on login (`10/min`), contact (`5/10min`), and
  upload/download/request/Google endpoints.

## 9. Asynchronous work

| Process | Command | Purpose |
| --- | --- | --- |
| Web | Hostinger-managed PHP web runtime; the FrankenPHP command is a local/container alternative | HTTP |
| Worker | `scripts/hostinger/cron-queue-worker.sh` via bounded hPanel cron | database notifications; legacy guest delivery while obligations remain |
| Scheduler | `scripts/hostinger/cron-scheduler.sh` via hPanel cron | scheduled tasks below |

Scheduled tasks (`routes/console.php`):

- `shares:expire` — daily; records expired shares and sends reminder
  activities/notifications (idempotent).
- `guest-deliveries:expire` — hourly, `withoutOverlapping()`; expires retained
  legacy grants and records history. Keep until valid obligations are resolved.

Queued jobs are `ShouldQueue`; guest-delivery jobs are additionally
`ShouldBeEncrypted` (they require a stable `APP_KEY`). Notifications implement
`ShouldQueue` and target the `notifications` queue. Jobs use `afterCommit`
where a database write must land first.

## 10. External integrations

- **Google OAuth** — Socialite driver; allowed domains enforced server-side on
  the callback; never creates accounts or changes roles.
- **Legacy Google Forms imports** — HMAC-authenticated routes remain for
  compatibility, but new intake is closed by default (`410` before writes).
  External sender retirement is pending owner disposition. Preserve historical
  `guest_requests`, receipts, attachments, and existing capability obligations.
- **Mail** — native Laravel Mail/Notifications and database queue. Member email
  stays disabled by default; existing guest delivery jobs are legacy obligations.
- **Object storage (optional)** — S3-compatible bucket for the private
  `documents` disk when `DOCUMENTS_DISK=s3`.

## 11. Runtime and configuration contract

Laravel's process defaults are local fallbacks, not the Hostinger profile:

```dotenv
DB_CONNECTION=mysql       # local/QA fallback; production requires mariadb
SESSION_DRIVER=file       # Hostinger profile sets database
CACHE_STORE=file          # Hostinger profile also uses file
QUEUE_CONNECTION=sync     # Hostinger profile sets database
FILESYSTEM_DISK=local
DOCUMENTS_DISK=local
MAIL_MAILER=log
SESSION_SECURE_COOKIE=true
```

The optional container start scripts run `php artisan optimize`; this is not a
Hostinger deployment instruction. Hostinger launch settings and cron behavior
are specified in `OPERATIONS.md`. Redis remains an optional scale-out profile,
not a launch requirement. Do not infer host capability or runtime acceptance
from this source map.

## 12. Deployment topology

The current Hostinger profile is in [HOSTINGER_IMPLEMENTATION_PLAN.md](HOSTINGER_IMPLEMENTATION_PLAN.md)
and [OPERATIONS.md](OPERATIONS.md). `DEPLOYMENT.md` and `RAILWAY_DEPLOYMENT.md`
are historical or alternative platform references.

## 13. What this document does not cover

- Capacity, latency, CPU/memory, and database load — see
  [SCALABILITY_AND_PERFORMANCE_AUDIT.md](SCALABILITY_AND_PERFORMANCE_AUDIT.md).
- Per-feature business rules — see
  [GUEST_REQUEST_WORKFLOW.md](GUEST_REQUEST_WORKFLOW.md),
  [DOCUMENT_SHARING_AND_FULFILLMENT_AUDIT.md](DOCUMENT_SHARING_AND_FULFILLMENT_AUDIT.md),
  and the agent guide in [AGENTS.md](../AGENTS.md).
