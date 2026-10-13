# CHS SC · UIM Performance, Scalability, and Concurrency Audit

**Audit type:** Read-only repository and database audit

**Application:** CHS SC · Unified Internal Mechanism

**Runtime observed:** Laravel 13.35.0, PHP 8.5, MySQL, PHPUnit 12.5.38, Vite 8.3.4, Tailwind CSS 4.3.3

**Audit scope:** Current application and `docs/UIM_PHASE3B_APPROVAL_DESIGN.md`

**Data safety:** No records were modified, no migrations or seeders were run, and no load test was run against the development or production environment.

## 1. Executive Summary

The application is a small Laravel monolith with a sensible domain split, private document storage, scoped Eloquent queries, paginated lists, cached public CMS content, and transaction locks around several request decisions. It is suitable for a low-cost single-host deployment after targeted hardening.

The current code does not yet demonstrate capacity for 10, 25, 50, or 100 concurrent virtual users. The connected database contains only a tiny local snapshot: 3 users, 3 documents, 1 document request, 0 committee requests, 0 shares, and 0 notifications. Those counts are not a performance baseline and cannot support production-capacity claims.

The most important conclusions are:

1. **Phase 3B must not be implemented on top of the current generic committee decision endpoint.** Current operational submissions can move directly from `pending` to `approved` or `declined`; configured reviewer and approver authority does not exist yet (`routes/web.php:83`, `routes/web.php:129`, `app/Services/CommitteeRequests.php:102-131`).
2. **Dashboard and analytics pages perform many independent aggregate queries.** `DashboardMetrics::admin()` loops over committees and then performs additional aggregate, list, and analytics queries (`app/Services/DashboardMetrics.php:139-304`). This is acceptable at current volume but will become a peak-activity hotspot before ordinary list pages do.
3. **Document list pages over-fetch relationship data.** They load all shares and all activities for every paginated row (`app/Http/Controllers/Member/DocumentController.php:28-59`, `app/Http/Controllers/Admin/DocumentController.php:34-64`). Activity histories must be bounded or loaded only when a detail view opens.
4. **Document share grants are mutable single rows with source collisions.** Request approval and administrator sharing can overwrite the same `(document_id, committee_key)` row (`app/Services/DocumentRequests.php:263-277`, `app/Http/Controllers/Admin/DocumentController.php:169-182`). This is both a concurrency and data-integrity risk.
5. **Notifications are queued in the design but currently run synchronously in the observed local environment.** The current config resolves to file cache, file sessions, and sync queues (`php artisan config:show` output; `.env.example:32-45`). In production, queued notifications must be dispatched after the transaction commits and deduplicated.
6. **The login/session implementation has a stale-object race.** A stale session can clear a newer `active_session_id` after acquiring the per-user lock (`app/Services/AccountSession.php:32-48`).
7. **The application can run on budget shared hosting if traffic and file volume remain modest, but the current `Dockerfile` is a test container and the `Procfile` uses `php artisan serve`.** Neither is a production web-serving design (`Dockerfile:1-24`, `Procfile:1-3`).
8. **The recommended order is: concurrency and data-integrity safeguards first, then Phase 3B, then measured query and hosting optimizations.** Do not postpone the share, notification, session, and conditional-transition safeguards until after Phase 3B.

### Severity scale

- **Critical:** Likely data loss, mass exposure, or an authorization/integrity failure under ordinary use.
- **High:** Significant correctness, confidentiality, or peak-load risk with a plausible trigger.
- **Medium:** Material scalability, reliability, or operational risk that needs planned remediation.
- **Low:** Optimization or defense-in-depth improvement with limited immediate impact.
- **Info:** Observation or recommendation requiring measurement before action.

## 2. Current Performance Architecture

### 2.1 Application shape

The application is a server-rendered Laravel monolith using Blade, Eloquent, MySQL, local/private filesystem storage, and small static JavaScript modules. There is no API tier, external search service, browser SPA, or long-running application server in the repository.

The main workload classes are:

- Public landing page and CMS payload reads.
- Password and Google authentication.
- Member and administrator dashboard aggregates.
- Paginated document, access-request, and committee-submission lists.
- Private streamed downloads.
- Multipart uploads.
- Database notifications and queued notification jobs.
- CMS draft/publish operations.
- Daily share-expiry scheduling.

### 2.2 Current configured defaults

The checked environment is local:

| Component | Observed current value | Production implication |
|---|---|---|
| `APP_ENV` | `local` | Not a production performance configuration. |
| Cache | `file` | Single-host only; cache locks are not shared across hosts. |
| Queue | `sync` | Queued notifications execute inline and add latency to the request. |
| Session | `file` | Works on one host; unsuitable for load-balanced hosts without shared storage. |
| Documents | Local private disk | Simple and secure on one host; requires backup and disk monitoring. |
| Database | MySQL | Appropriate for this workload if indexed and monitored. |
| Scheduler | `shares:expire` daily | Requires a real cron or scheduler process. |
| Queue workers | Not active in current local config | Required for asynchronous notification delivery in production. |

The `.env.example` production comments recommend Redis for sessions, cache, and queues, but Redis is not mandatory for a small single-host deployment. It becomes important when multiple web processes or hosts need shared locks, shared sessions, and asynchronous work (`.env.example:32-60`).

### 2.3 Existing positive controls

- Request lists use pagination rather than loading all request rows (`app/Http/Controllers/Member/RequestController.php:67`, `app/Http/Controllers/Member/CommitteeRequestController.php:46`, `app/Http/Controllers/Admin/CommitteeRequestController.php:34`).
- Document downloads stream from a private disk and do not expose direct URLs (`config/filesystems.php:50-76`, `app/Http/Controllers/Member/DocumentController.php:139-156`).
- Several write paths use `DB::transaction()` and `lockForUpdate()` (`app/Services/DocumentRequests.php:105-155`, `app/Services/CommitteeRequests.php:106-132`, `app/Services/CommitteeRequests.php:207-242`).
- Public CMS payloads are cached for five minutes (`app/Services/UimContent.php:283-300`).
- Eloquent relationships are eager loaded in several list pages, reducing obvious N+1 risk.
- Search, sort, and pagination parameters are allowlisted in document and committee-submission controllers.
- Private document uploads validate extension and detected MIME type (`config/documents.php:24-56`, `app/Rules/AllowedDocument.php`).
- Notifications have a dedicated queue name and retry backoff (`app/Notifications/*.php`).

## 3. Performance Bottlenecks

### P1. High: Dashboard and analytics query amplification

**Evidence:** `app/Services/DashboardMetrics.php:139-179` runs multiple global metrics, then loops once per operational committee and runs separate counts and averages. `DashboardMetrics::analytics()` adds many more grouped and aggregate queries (`app/Services/DashboardMetrics.php:229-303`). The admin dashboard calls the 30-day version on every request (`app/Http/Controllers/Admin/DashboardController.php:41-43`).

**Observed query-plan evidence:** On the current tiny database, a committee queue query uses `committee_key,status` but reports `Using filesort` for the due-date ordering. This is not yet a latency finding because the table contains zero rows, but it identifies the plan shape that will matter as data grows.

**Impact:** Admin dashboard and analytics latency grows with both historical rows and the number of aggregate widgets. Concurrent administrator traffic can create a burst of repeated scans and temporary sorting.

**Remediation:**

- Replace per-committee counts with grouped aggregate queries keyed by `committee_key`.
- Combine current workload counts into one grouped query where the predicates permit it.
- Cache short-lived dashboard metrics, for example 15-60 seconds, with keys including date range and committee filter.
- Cache stable counts separately from volatile pending/overdue counts.
- Use pre-aggregated daily metrics only if measured query cost justifies the added write complexity.
- Add composite indexes after measuring representative production-like data, not solely from the current empty database.
- Keep analytics bounded to the selected date range and use timestamp ranges instead of wrapping indexed columns in functions.

**Severity:** High at scale; Medium at current volume.

### P2. High: Unbounded relationship loading on document lists

**Evidence:** Member and admin document lists eager load `shares`, then call `$documents->load(['activities.user', 'uploader'])` after pagination (`app/Http/Controllers/Member/DocumentController.php:28-59`, `app/Http/Controllers/Admin/DocumentController.php:34-64`). The `activities()` relationship is ordered but not limited (`app/Models/Document.php:46-49`).

**Impact:** A page of 12 documents can include every activity and share ever associated with each document. Response size, hydration time, SQL rows, and Blade rendering cost grow with document history rather than page size.

**Remediation:**

- Do not eager load full activity histories on list pages.
- Load a bounded recent activity projection, or fetch activities only for the opened detail modal.
- Select only columns required by cards and modals.
- Use an activity endpoint or server-rendered fragment for detail history if the existing UI supports it.
- Add a query-count and payload-size regression test for a page containing documents with large histories.

**Severity:** High for long-lived document stores.

### P3. High: Repeated committee-assignment queries per request

**Evidence:** `User::committeeKeys()` queries `committeeAssignments` whenever the relationship is not already loaded (`app/Models/User.php:97-119`). `positionForCommittee()` and `isSecretariat()` can issue additional relationship queries (`app/Models/User.php:136-167`). These methods are called by scopes, policies, controllers, view composers, and services throughout the same request.

**Impact:** A single authenticated request can repeatedly query the same user's assignment rows. The cost is small for one user but multiplies across dashboard, document, request, and notification pages.

**Remediation:**

- Establish a request-local loaded relationship for the authenticated user, or add a small request-local memoization layer around assignment-derived values.
- Eager load `committeeAssignments` where the user object is first resolved for portal requests.
- Use `activeCommitteeAssignments` or a constrained relationship when inactive history is not needed.
- Verify query counts with Laravel query listeners in feature tests or an application profiling environment.

**Severity:** Medium.

### P4. Medium: Unbounded or artificial selector payloads

**Evidence:** Member request pages load up to 200 own documents (`app/Http/Controllers/Member/RequestController.php:77-78`). Admin request pages load up to 500 unrestricted documents (`app/Http/Controllers/Admin/RequestController.php:59-61`). Admin document pages load 100 uploaders and all executives on every page (`app/Http/Controllers/Admin/DocumentController.php:70-73`).

**Impact:** These hard caps prevent unbounded results but make payload and render cost increase linearly until the cap. A 500-item document picker is expensive and difficult to use.

**Remediation:**

- Replace large select lists with server-side search or paginated asynchronous selectors.
- Return only `id`, `title`, and `committee_key` for document choices, as already partly done.
- Use an endpoint with minimum query length and a small result cap.
- Keep a bounded fallback for no-JavaScript clients.

**Severity:** Medium.

### P5. Medium: Search predicates cannot use ordinary B-tree indexes

**Evidence:** Document, request, and submission filters construct `%term%` predicates for title, description, filename, subject, and reference number (`app/Http/Controllers/Member/DocumentController.php:37-43`, `app/Http/Controllers/Member/RequestController.php:51-54`, `app/Http/Controllers/Member/CommitteeRequestController.php:33-35`). File-extension filters use suffix patterns such as `LIKE '%.pdf'` (`app/Http/Controllers/Member/DocumentController.php:45-53`).

**Impact:** These predicates require scans as tables grow. Current EXPLAIN output shows the committee index being used for the scope while the text predicate and ordering remain filtering/sorting work.

**Remediation:**

- Add a normalized searchable extension column if extension filtering is frequent.
- Consider MySQL FULLTEXT indexes for the chosen text fields after validating language and relevance requirements.
- Use `created_at` range predicates instead of `whereDate()` for request date filters (`app/Http/Controllers/Member/RequestController.php:56-61`).
- Keep search result limits and pagination.

**Severity:** Medium.

### P6. Medium: Authenticated page view composers add repeated work

**Evidence:** `AppServiceProvider` queries recent document-share alerts, unread notification count, unread notification items, and pending request counts for shared layouts (`app/Providers/AppServiceProvider.php:30-61`, `app/Providers/AppServiceProvider.php:90-113`). Share alerts are not cached; notification count and items are cached for five seconds outside testing.

**Impact:** Every portal page pays for common layout queries. Notification tables and share rows grow independently of the current page.

**Remediation:**

- Cache share-alert summaries briefly per user/committee and invalidate on share changes.
- Keep notification count/items on a short TTL, but select only data needed by the bell.
- Change `readAll()` from loading all unread notification models to a scoped bulk update (`app/Http/Controllers/NotificationController.php:24-27`).
- Add a per-request query budget for portal layout rendering.

**Severity:** Medium.

### P7. Medium: Admin document sharing performs recipient work inside the request

**Evidence:** `Admin\DocumentController::share()` loops over committee recipients, creates activities, broadcasts committee notifications, then loops over executive recipients (`app/Http/Controllers/Admin/DocumentController.php:164-206`). Committee notification fan-out queries all members and calls `notify()` per member (`app/Services/DocumentRequests.php:304-319`).

**Impact:** Sharing one document with a large committee can produce a long-running request, many database writes, and request timeout risk. With sync queues, database notifications are also inline.

**Remediation:**

- Make the share/grant state transaction short and deterministic.
- Dispatch a post-commit notification job carrying an event ID, not a large object graph.
- Batch recipient notification writes where appropriate.
- Deduplicate notifications by event and recipient.
- Return a status such as “queued for delivery” when fan-out is asynchronous.

**Severity:** High during peak sharing activity.

### P8. Medium: Upload work is synchronous and not failure-safe

**Evidence:** Document uploads write the file, calculate a SHA-256 hash, insert the document, and insert an activity in one web request (`app/Http/Controllers/Member/DocumentController.php:78-98`, `app/Http/Controllers/Admin/DocumentController.php:89-109`). Committee-request attachments are stored inside a database transaction but are not deleted if the transaction rolls back (`app/Services/CommitteeRequests.php:24-43`).

**Impact:** Large uploads consume PHP-FPM/web workers. Database failures leave orphaned private files. Duplicate submission-key races can store files before the unique database constraint rejects one request.

**Remediation:**

- Keep the private upload path and validation, but add explicit rollback cleanup.
- Prefer a pending-file/finalization pattern or an outbox cleanup job for failed transactions.
- Hash while streaming if the storage/client path supports it; otherwise measure hash cost before changing it.
- Apply upload size and execution-time limits consistently in PHP and the reverse proxy.

**Severity:** Medium, rising with file size and simultaneous uploads.

### P9. Medium: Shared portal JavaScript is loaded on every page

**Evidence:** The shared layout loads `uim-confirm.js`, `sidebar.js`, `portal-nav.js`, and `ui.js` for every portal/auth page (`resources/views/layouts/base.blade.php:709-714`). `ui.js` then dynamically loads page modules based on DOM markers (`public/js/ui.js:314-349`, `public/js/ui.js:408-426`). The approach avoids loading all page modules up front, but the three global scripts and the module loader remain on every page.

**Impact:** The current scripts are small, so this is not currently a measured bottleneck. It is a regression risk as Phase 3B adds configuration UI and interactions. Repeated global listeners can also become costly if same-document navigation mounts content repeatedly.

**Remediation:**

- Keep the current no-framework/page-module architecture.
- Measure transfer size and long tasks before adding Phase 3B UI code.
- Ensure `portal-nav.js` content swaps do not duplicate global listeners or reinitialize modules without guards.
- Keep page-specific behavior behind existing DOM markers and `init()` guards.
- Serve versioned, compressed static assets with long-lived cache headers.

**Severity:** Medium as a regression guard; Low at current asset sizes.

### P10. Medium: Public asset directory contains multi-megabyte and duplicate image assets

**Evidence:** A read-only filesystem inventory found approximately 9 MB under `public/assets`, including a 7.1 MB `public/assets/logos/chs-sc-logo-metallic.png` and multiple JPEG/WebP/PNG variants. The landing page uses lazy loading for roster and directory images (`resources/views/uim-alternative.blade.php:784-805`, `resources/views/uim-alternative.blade.php:847-875`), which limits initial network cost, but unused source assets still increase deployment size and backup/storage cost.

**Impact:** Large above-the-fold or accidentally referenced assets can harm LCP and mobile bandwidth. The large metallic source also increases deploy, backup, and disk pressure even when not requested.

**Remediation:**

- Inventory actual asset references before deleting anything.
- Keep source/original assets outside the public deploy artifact when they are not runtime assets.
- Prefer responsive WebP/AVIF variants with explicit dimensions and `srcset`.
- Keep lazy loading for below-the-fold people and directory cards.
- Add a build/deploy check for unexpectedly large public assets.

**Severity:** Medium for public/mobile performance and hosting storage; no direct browser penalty is claimed for assets never referenced.

### P11. Low/Medium: Runtime serves static public assets outside the Vite entrypoints

**Evidence:** `vite.config.js:8-16` builds `resources/css/app.css` and `resources/js/app.js`, but the primary layouts reference `public/css/ui.css` and `public/js/*.js` directly (`resources/views/layouts/base.blade.php:18-20`, `resources/views/layouts/base.blade.php:711-714`; `resources/views/uim-alternative.blade.php:28`, `resources/views/uim-alternative.blade.php:1215`). `resources/js/app.js` contains only a comment. The repository therefore has two asset paths: Vite inputs and static public runtime assets.

**Impact:** Build optimization, fingerprinting, and cache invalidation may not apply to the assets users actually receive. This is primarily a deployment consistency and cache-efficiency risk.

**Remediation:**

- Do not introduce a second frontend architecture for Phase 3B.
- Either document the intentional static-asset path and version URLs consistently, or migrate deliberately to Vite-managed outputs in a separate change.
- Add a deployment smoke check that verifies every referenced asset exists and has cache-safe versioning.

**Severity:** Low/Medium.

### N+1 assessment

No confirmed classic per-row N+1 was found in the main request/document lists because the controllers eager load their visible relationships. The higher-risk equivalent is over-fetching full child collections and repeated user-assignment queries, described in P2 and P3. Add query-count tests so future Blade changes do not introduce a true N+1.

## 4. Database Query and Index Findings

### 4.1 Existing indexes that help

The schema already has useful indexes:

- `committee_requests(committee_key,status)`
- `committee_requests(assigned_to,status)`
- `committee_requests(status,due_at)`
- `committee_requests(created_by,created_at)`
- unique `committee_requests(submission_key)`
- `committee_request_activities(committee_request_id,created_at)`
- `documents(committee_key)` and `documents(uploaded_by)`
- `document_requests(from_committee_key,status)`
- `document_requests(to_committee_key,status)`
- `document_requests(kind,status)`
- `document_shares(expires_at,document_id)`
- unique document/committee and document/recipient share keys
- `notifications(notifiable_type,notifiable_id,read_at)`
- `user_committee_assignments(committee_key,active)`

These indexes are visible in the Boost schema inspection and are appropriate starting points.

### 4.2 Recommended index candidates

These should be tested with representative row counts and `EXPLAIN`, not blindly applied:

| Candidate | Query pattern | Reason |
|---|---|---|
| `committee_requests(committee_key,status,due_at,updated_at)` | Committee pending/overdue queue | Helps scoped pending and due-date ordering; `CASE` ordering may still require filesort. |
| `committee_requests(committee_key,status,created_at)` | Committee history/date lists | Supports common filtered date ordering. |
| `committee_requests(assigned_to,status,due_at)` | Reviewer workload | Avoids repeated filtering after assignee lookup. |
| `committee_request_activities(action,created_at)` plus a safe event identity strategy | Expiry/event scans | Current JSON metadata lookup is not a durable uniqueness mechanism. |
| `document_requests(to_committee_key,kind,status,created_at)` | Incoming request queues | Current EXPLAIN chose the `created_at` index for a small table because no composite index matches all predicates. |
| `document_requests(from_committee_key,kind,status,created_at)` | Outgoing request queues | Supports outgoing tab and status/date ordering. |
| `document_shares(committee_key,expires_at,document_id)` | Active committee share lookup and expiry | Current unique key starts with document ID, not committee/expiry. |
| `document_shares(recipient_user_id,expires_at,document_id)` | Direct executive access and expiry | Supports recipient-scoped visibility. |
| `document_activities(document_id,created_at)` | Recent activity per document | Current index has only `document_id`. |
| `committee_request_activities(action,created_at)` | Action-specific activity reports | Add only if query plans show value; avoid relying on JSON `meta` filters. |

Do not add every candidate at once. Each additional index increases insert/update cost, disk use, and migration risk.

### 4.3 Data type and query observations

- `payload` and activity `meta` are MySQL JSON-valid `longtext`. This is flexible but makes high-volume filtering inside payload/meta expensive. Keep dashboard predicates on first-class indexed columns.
- `document_requests` currently has no dedicated status-history table. Phase 3B should not use JSON activity searches as the sole concurrency/idempotency mechanism.
- `DocumentShare::active()` uses `expires_at IS NULL OR expires_at > NOW()` (`app/Models/DocumentShare.php:35-41`). This is correct but can reduce index selectivity because of the `OR`; measure with realistic shares.
- `whereDate()` on request dates can prevent efficient use of `created_at` indexes. Convert validated dates to start/end timestamps.
- The current database snapshot is too small for meaningful query timing; EXPLAIN output should be repeated against a synthetic staging dataset.

## 5. Concurrency and Race Condition Risks

### C1. High: Stale session can revoke the newer session

**Location:** `app/Services/AccountSession.php:32-48`, `app/Http/Middleware/EnsureActiveSession.php:22-30`

**Path:** Stale request loads old user model -> newer login updates `active_session_id` -> stale request enters lock -> stale model comparison can clear the newer marker.

**Remediation:** Inside the lock, reload or use a conditional `UPDATE users SET active_session_id = NULL ... WHERE id = ? AND active_session_id = ?`. Only clear the cache if the conditional update changed a row. Add a concurrent login/revocation test.

**Severity:** High.

### C2. High: Current committee submissions bypass Phase 3B stages

**Location:** `app/Http/Controllers/Member/CommitteeRequestController.php:92-108`, `app/Http/Controllers/Admin/CommitteeRequestController.php:61-76`, `app/Services/CommitteeRequests.php:102-131`, `docs/UIM_PHASE3B_APPROVAL_DESIGN.md:92-123`

**Path:** Authorized actor -> generic `decide` route -> `recordStatusChange()` -> direct terminal status.

**Impact:** Review authority, approval authority, approval snapshots, and stage transitions are not enforced.

**Remediation:** Implement explicit conditional transitions and make the current generic endpoint a safe compatibility adapter. No final decision should succeed unless the locked row is in the approval stage and the actor is the valid approver or an explicitly bounded Adviser override.

**Severity:** High and Phase 3B blocking.

### C3. High: Final decision must be conditional on stage and current authority

**Evidence:** Existing status updates use `lockForUpdate()` but only check `isPending()` (`app/Services/CommitteeRequests.php:107-109`). That prevents two terminal decisions on the same row but does not enforce the future stage/authority contract.

**Required invariant:** At most one final decision can change a request from the pending approval state. The database transaction must verify:

- request status is still pending;
- workflow stage is still approval;
- `approval_assignee_id` equals the actor, unless an explicit override path applies;
- actor is still active and eligible according to the authority table;
- actor is not `created_by`;
- approval/revocation changes do not make the actor newly eligible after the request was routed.

Use a row lock plus a conditional update or a locked read followed by a single transaction. A unique event identity should protect duplicate final-decision activity on retries.

**Severity:** High.

### C4. High: Document share grant can overwrite another source

**Location:** `app/Services/DocumentRequests.php:263-277`, `app/Http/Controllers/Admin/DocumentController.php:164-206`

The current unique `(document_id, committee_key)` row combines administrator shares, request approvals, and offers. `firstOrNew()` followed by `save()` is not an atomic upsert and overwrites source, request ID, expiry, note, and sharer.

**Failure cases:**

- Request approval races administrator send.
- Administrator send shortens or replaces an existing no-expiry grant.
- Repeated approval/share retries change provenance.
- Concurrent create operations hit a unique-key exception.

**Remediation options:**

1. Preferred: immutable grant/event rows with a derived effective-access query or materialized current-grant row.
2. Smaller change: lock the document and current share row, define source precedence and expiry-extension semantics, use atomic upsert/retry on duplicate keys, and never shorten a stronger active grant accidentally.

Revoke must identify the source/grant being revoked. Deleting the first share row is not source-safe (`app/Http/Controllers/Admin/DocumentController.php:209-240`).

**Severity:** High.

### C5. Medium: Expiry command is check-then-insert, not overlap-safe

**Location:** `app/Console/Commands/ExpireShares.php:34-57`, `app/Console/Commands/ExpireShares.php:65-80`

The command claims overlapping runs are safe, but two workers can both observe no matching activity, both notify, and both insert activity. The existence check is not protected by a lock or unique constraint.

**Remediation:** Use a unique event table/key such as `(share_id,event_type,event_period)`, or lock the share row and treat duplicate-key insertion as a no-op. Protect the scheduled command with `withoutOverlapping()` and still make the write idempotent.

**Severity:** Medium.

### C6. Medium: Administrator sharing is not one atomic operation

**Location:** `app/Http/Controllers/Admin/DocumentController.php:155-206`

Committee recipients and executive recipients are processed separately, with no encompassing transaction or idempotency key. A timeout after the first recipient can cause a retry to duplicate activity and notification work.

**Remediation:** Validate all recipients first, write all grant state in a short transaction, record one stable share event ID, and deliver notifications after commit. Return a result that distinguishes newly granted, unchanged, extended, and rejected recipients.

**Severity:** High during administrative batch sharing.

### C7. Medium: Notifications can be emitted before durable state

**Evidence:** Notifications implement `ShouldQueue` (`app/Notifications/CommitteeRequestUpdated.php:10`, `app/Notifications/RequestReceived.php:13`, and related classes), while the observed queue config has `after_commit=false` (`config/queue.php:68-75`). Notification calls occur inside transaction closures (`app/Services/CommitteeRequests.php:123-128`, `app/Services/DocumentRequests.php:150-152`).

**Impact:** A queue worker can process an event before the transaction commits. A rollback can leave a notification referring to a state that never existed; retries can create duplicates.

**Remediation:** Set the production Redis queue connection to dispatch after commit, or explicitly use `DB::afterCommit()`/post-commit jobs. Add stable notification event IDs and a uniqueness strategy for retries.

**Severity:** Medium, potentially High for approval decisions.

### C8. Medium: Upload and profile-photo file state is not transactionally coupled

**Location:** `app/Http/Controllers/Member/DocumentController.php:78-91`, `app/Http/Controllers/Admin/DocumentController.php:89-102`, `app/Services/CommitteeRequests.php:35-43`, `app/Http/Controllers/Member/ProfileController.php:55-59`

Database failure can leave orphaned document files or committee-request attachments. Profile replacement deletes the old file before the new file is stored and saved.

**Remediation:** Store replacement first, update database, then delete old files after commit. Add cleanup for failed transactions and concurrent replacement tests.

**Severity:** Medium.

### C9. Medium: Member assignment changes can race with workflow actions

**Evidence:** Member assignments are synchronized by deactivating all rows and then `updateOrCreate()`-ing active rows (`app/Http/Controllers/Admin/MemberAccountController.php:160-163`, `app/Http/Controllers/Admin/MemberAccountController.php:224-237`). Workflow actions independently query active assignments.

**Impact:** A review/approval may validate an active assignment before an admin revokes it, then continue using stale authorization data. Phase 3B must define whether authority is snapshotted at handoff or revalidated at final action.

**Remediation:** Lock or version assignment/authority rows when changing them, revalidate actor authority inside the workflow transaction, and use approval snapshots so a later assignment change cannot silently add approval authority. Define behavior for revoked actors and already-routed requests.

**Severity:** High for Phase 3B.

### C10. Low/Medium: Password change does not revoke existing session

**Location:** `app/Http/Controllers/Member/ProfileController.php:75-89`; session revocation helper at `app/Services/AccountSession.php:56-65`.

A stolen active session can remain valid after the password is changed. This is primarily a security/session-integrity issue, but it also affects concurrent session behavior.

**Remediation:** Rotate/revoke the active session marker after a successful password change and explicitly decide whether the current request receives a fresh authenticated session.

**Severity:** Medium security hardening.

## 6. Phase 3B Approval Safety Requirements

The existing design document is directionally sound but should be treated as a pre-implementation contract. The following are mandatory before code is written.

### 6.1 State and transition invariants

- Additive stage field is nullable and populated only while `status = pending`, as described in `docs/UIM_PHASE3B_APPROVAL_DESIGN.md:92-105`.
- A final decision is only valid from `workflow_stage = approval`.
- Every stage transition locks the request row and rechecks status, stage, actor identity, active committee assignment, and authority.
- Duplicate submissions with the same `submission_key` produce one request and one submission event. Attachments must not orphan on duplicate or rollback.
- A reviewer handoff selects exactly one approver snapshot. Multiple configured candidates are allowed, but one request has one final approver.
- Approval-stage clarification clears the approval snapshot and requires a fresh review handoff (`docs/UIM_PHASE3B_APPROVAL_DESIGN.md:216-234`).
- A submitter can never approve their own request, regardless of configured authority.
- A stale browser form returns a safe conflict and cannot overwrite a newer state.

### 6.2 Conditional final decision

The implementation should use this logical sequence:

1. Begin transaction.
2. `SELECT ... FOR UPDATE` the request by ID.
3. Verify `status = pending` and `workflow_stage = approval`.
4. Verify `approval_assignee_id = actor_id` or enter the explicit Adviser override path.
5. Verify the actor is not `created_by`.
6. Verify the selected approver was valid when routed and the override/revocation policy permits the current action.
7. Update outcome fields and clear `workflow_stage`.
8. Insert one activity event with a stable event key.
9. Commit.
10. Dispatch post-commit notification and any document/share side effect.

The user-facing endpoint should not depend on a policy check alone; the service must repeat the invariant checks inside the transaction.

### 6.3 Document sharing after approval

Operational `committee_requests` currently do not create document shares. That separation should remain unless the client explicitly adds a Phase 3B release requirement.

If a future approval path does create a share:

- Keep approval decision and share creation in one transaction only if the share write is local, deterministic, and short.
- If storage or an external service is involved, commit the decision plus an outbox event, then process the share with a retryable idempotent handler.
- Never report success until the chosen consistency contract is met.
- Use a unique business key for the approval/share event.
- Roll back or mark a durable pending-release state when a local share write fails.
- Do not overwrite unrelated administrator or request grants.

### 6.4 Reviewer/approver revocation

The design should distinguish:

- Authority configuration changes for future routing.
- Reviewer assignment changes on a pending request.
- Approver snapshot changes on an approval-stage request.
- Account deactivation or committee-assignment revocation.

Recommended rule: configuration changes affect future routing; an already-routed approver remains the recorded authority unless an Adviser explicitly reassigns the request with a reason. A revoked actor cannot approve after revocation without the documented override policy.

### 6.5 Notification reliability

- Notifications are post-commit only.
- Notification jobs carry request/share/event IDs, not hydrated model graphs.
- Retry handling is idempotent by `(recipient_id,event_id,type)`.
- Notification links re-run authorization when opened.
- Deactivated users may retain a generic historical notification but must not retain access through the link.
- Named participants and authority holders are preferred over committee-wide fan-out, matching the design document (`docs/UIM_PHASE3B_APPROVAL_DESIGN.md:341-378`).

## 7. Hosting Compatibility and Budget Analysis

### 7.1 Shared hosting

**Compatibility:** Likely compatible for a small single-host deployment if the provider supports:

- PHP 8.3+ or the selected supported PHP version.
- Required PHP extensions: PDO MySQL, fileinfo, GD, ZIP, mbstring, OpenSSL, tokenizer, XML, and related Laravel requirements.
- MySQL 8-compatible or supported MariaDB.
- Document root pointed to `public/`.
- Writable `storage/` and `bootstrap/cache/`.
- HTTPS and cron access.
- Composer deployment or a prebuilt vendor directory.
- Private storage outside the public web root.

**Constraints:** Typical shared hosting may not provide Redis, persistent queue workers, Supervisor, Horizon, process managers, or reliable long-running `schedule:work`. It may impose low PHP memory, request timeout, upload, inode, and cron limits.

**Recommended shared-host operation:**

- One web host and one MySQL database.
- File or database cache for low traffic, with file locks only on the same host.
- Synchronous notifications initially only if measured notification fan-out is small; otherwise use database queue plus cron, if the host permits it.
- A cron entry for `php artisan schedule:run` every minute.
- A bounded cron queue worker, for example a short `queue:work --stop-when-empty`, if the host permits command execution.
- Daily encrypted database and private-file backups.
- A manual or scripted `php artisan optimize` deployment step.

This path is the most compatible with a budget near PHP 2,000+ per year, but it is not a guarantee of high concurrency. It should be validated with an isolated staging account and the load plan in Section 8.

### 7.2 Low-cost VPS

**Benefits:** Dedicated CPU/RAM, Nginx or Apache, PHP-FPM tuning, Redis, Supervisor/systemd, cron, object storage clients, and better observability.

**Costs/risks:** A VPS usually exceeds the stated annual budget once backups, domain, TLS management, and administration time are included. It also creates patching, firewall, SSH, database backup, and monitoring responsibilities.

**Recommendation:** Do not require a VPS for Phase 3B. Move to a VPS only if measured shared-host tests show queue latency, PHP worker saturation, disk I/O, or MySQL contention that cannot be resolved with query and workload controls.

### 7.3 Container or platform deployment

The repository includes `Dockerfile` and `Procfile`, but they are not production-ready defaults:

- `Dockerfile` uses `php:8.5-cli` and runs `php artisan test` as its container command (`Dockerfile:1-24`).
- `Procfile` uses `php artisan serve` for the web process and assumes Redis for the worker (`Procfile:1-3`).

Before using these artifacts for production, provide a production image with a real web server/PHP-FPM or a platform contract that supplies the web server, explicit health checks, migrations, queue worker, scheduler, persistent private storage, and backups.

### 7.4 Redis versus database-backed services

Redis is recommended when any of these become true:

- More than one web host or PHP-FPM host is used.
- Session state must be shared across hosts.
- Cache locks coordinate concurrent workflows.
- Notifications need asynchronous delivery.
- Queue throughput or retry latency matters.

Redis is not mandatory for one modest shared host if file sessions/cache are reliable and all workflow operations are database-safe. Database-backed cache and queues are portable alternatives, but database queues compete with application traffic and must be indexed and monitored.

### 7.5 Storage and recovery

- Private document files are local by default (`config/filesystems.php:69-76`); losing the host without a file backup loses documents even if MySQL is restored.
- Use a scheduled backup of both MySQL and `storage/app/private/documents`.
- Test restore, not just backup creation.
- Keep backup credentials outside the web host where possible.
- Decide retention for deleted documents and activity history.
- Run `documents:prune-orphans --dry-run` before any destructive cleanup (`app/Console/Commands/PruneDocumentOrphans.php:9-34`).
- Do not run the destructive mode automatically until backup and retention policy are approved.

### 7.6 SSL and production configuration

Required production settings:

- `APP_DEBUG=false`.
- A unique `APP_KEY` stored as a secret.
- HTTPS, trusted certificate, and `SESSION_SECURE_COOKIE=true`.
- A production `APP_URL` matching OAuth redirect configuration.
- Shared session/cache/lock backend if horizontally scaled.
- `LOG_LEVEL=warning` or a deliberate operational level rather than local `debug`.
- Rotated, retained logs outside the single local file where feasible (`config/logging.php:55-65`).
- Private documents disk must not be public or directly served.
- Queue, scheduler, and failed-job monitoring.

## 8. Load Testing Plan and Baseline Results

### 8.1 What was measured

No HTTP load test was run. No production or normal development database was used for load generation.

Read-only observations only:

- Connected MySQL snapshot: 3 users, 3 documents, 1 document request, 0 document shares, 0 committee requests, 0 notifications.
- Current config: local environment, file cache, file sessions, sync queue, local private documents disk.
- Static EXPLAIN results were collected for representative queue, request, document-search, and expiry queries. These are plan observations, not latency benchmarks.

There are therefore **no p50, p95, p99, RPS, error-rate, CPU, memory, connection, or queue-backlog baseline results** to report.

### 8.2 Test environment requirements

Create an explicitly isolated performance environment:

- Separate database name and credentials, never the development or production database.
- Separate `.env.performance` file and storage root.
- Synthetic fictional users, committees, documents, shares, requests, activities, and notifications.
- Separate session, cache, and queue namespaces.
- Private test document disk with generated files.
- Application logs and MySQL slow-query/deadlock logs captured.
- At least two queue workers for concurrency tests.
- A disposable host with representative PHP-FPM/web-server settings.
- No real institutional data, credentials, email addresses, or private documents.

The repository already has a UAT isolation pattern in `scripts/uat.php:15-58`; the performance harness should follow that separation but use a distinct database and storage root.

### 8.3 Virtual-user definitions

Virtual users are scripted clients, not simultaneous human users. A test with 100 virtual users may represent fewer or more humans depending on think time and workflow frequency. Report both:

- Virtual users and arrival rate.
- Estimated active-human equivalent based on observed council usage assumptions.

Do not translate 100 virtual users into “supports 100 users” without workload and think-time context.

### 8.4 Workloads

Use realistic fictional distributions:

1. **Concurrent logins**
   - Valid password login, invalid login within rate limits, and session replacement.
   - Include password and Google callback only if an isolated test identity provider is available; otherwise exclude the external callback from the HTTP baseline.

2. **Member dashboard and list browsing**
   - Member dashboard.
   - Documents owned/shared tabs.
   - Document search and pagination.
   - Requests incoming/outgoing/offers.
   - Committee submissions list and filters.

3. **Request submission**
   - New document access request.
   - New committee submission with and without attachment.
   - Duplicate `submission_key` retries.

4. **Review and approval race**
   - Two reviewers claiming the same request.
   - Reviewer completing review while an admin changes assignment.
   - Two approvers submitting final actions simultaneously.
   - Approval versus cancellation.
   - Authority revocation during approval.

5. **Documents**
   - Authorized download.
   - Unauthorized/expired download.
   - Small and near-limit uploads.
   - Concurrent administrator sharing and revocation.

6. **Notifications**
   - Bell data retrieval on portal page loads.
   - Mark one read.
   - Mark all read with a large unread set.
   - Queue delivery and retry after worker interruption.

### 8.5 Test stages

Run each stage only on the isolated environment:

| Stage | Virtual users | Purpose |
|---|---:|---|
| Smoke | 1-5 | Verify scripts, fixtures, auth, and invariants. |
| Baseline | 10 | Establish normal low-volume latency and query counts. |
| Moderate | 25 | Identify first contention and queue growth. |
| Peak candidate | 50 | Model a busy council activity period. |
| Stress boundary | 100 | Find failure behavior, not a production-capacity promise. |
| Soak | 25-50 for 30-60 minutes | Detect leaks, queue drift, lock accumulation, and disk growth. |

Use staged arrival rates rather than an immediate uncontrolled spike. Add realistic think time between page visits and actions.

### 8.6 Measurements

Collect per route and per workflow:

- Requests per second and arrival rate.
- p50, p95, and p99 response time.
- HTTP status/error rate by status code.
- Laravel query count and total query duration.
- MySQL slow queries, lock waits, deadlocks, rows examined, and temporary tables/filesorts.
- PHP-FPM/web worker utilization, CPU, memory, and request queueing.
- MySQL connections, active threads, buffer/cache pressure, and disk I/O.
- Queue depth, oldest job age, processing time, retries, and failed jobs.
- Storage upload throughput, disk use, and orphan-file count.
- Invariants: one final decision, one submission row, no unauthorized download, no duplicate event/notification.

### 8.7 Recommended acceptance targets

These are proposed starting budgets for staging, not measured results or production guarantees:

| Workload | Target p95 | Target p99 | Error budget |
|---|---:|---:|---:|
| Login and authenticated page shell | <= 500 ms | <= 1,000 ms | < 1% excluding intentional 4xx tests |
| Paginated list/filter | <= 700 ms | <= 1,500 ms | < 1% |
| Dashboard/analytics | <= 1,000 ms | <= 2,000 ms | < 1% |
| Small request submission | <= 800 ms | <= 1,500 ms | < 1% |
| Review/final decision transaction | <= 800 ms | <= 1,500 ms | 0 duplicate terminal transitions |
| Small authorized download start | <= 500 ms | <= 1,000 ms | 0 unauthorized successes |
| Notification retrieval | <= 300 ms | <= 800 ms | < 1% |
| Notification queue delivery | <= 30 s normal | <= 120 s peak | 0 lost committed events |

For uploads, report time-to-response separately from file transfer duration and test at representative file sizes.

## 9. Recommended Performance Targets

### Application targets

- Keep normal authenticated page queries within a measured budget, initially 15-25 SQL statements for a full page and fewer for fragment filters.
- Avoid unbounded relationship payloads; list pages should have payload size proportional to page size, not activity history.
- Keep dashboard metrics cacheable and bounded to a short freshness window.
- Keep write transactions short and free of network calls, notification fan-out, or unbounded loops.
- Make all retryable user actions idempotent.

### Database targets

- No recurring slow query above 500 ms on the representative staging dataset without an approved reason.
- No deadlocks in the normal 25-50 virtual-user workload; any observed deadlock must be retried or surfaced safely.
- Connection utilization below the configured pool/server limit with headroom for spikes.
- No unbounded table scans on common queue/list queries after indexes and query shapes are reviewed.

### Frontend targets

- LCP <= 2.5 seconds on a representative mobile profile for the public landing page.
- CLS <= 0.1; image dimensions are already used in several components and should remain mandatory.
- INP <= 200 ms for common navigation/filter interactions where measurable.
- First-party JavaScript loaded on portal pages should remain small and page-scoped; avoid adding a framework for Phase 3B.
- Remove or isolate unused multi-megabyte assets from public deployment.

## 10. Prioritized Optimization Plan

### P0: Before Phase 3B implementation

1. Replace generic committee final decisions with stage- and authority-checked service transitions.
2. Define and test one-final-decision invariants using row locks and conditional state checks.
3. Fix stale session logout so an old request cannot clear a newer session.
4. Define document-share source precedence and atomic grant/revoke semantics.
5. Make notification dispatch post-commit and idempotent.
6. Define attachment/file cleanup on transaction failure and duplicate submission.
7. Add concurrency regression tests for approval, cancellation, revocation, sharing, and duplicate submissions.

### P1: During Phase 3B implementation

1. Add authority and stage indexes based on the final schema.
2. Remove full activity/share eager loading from list pages.
3. Add explicit reviewer/approver recipient selection and bounded notification fan-out.
4. Add bounded, query-efficient configuration and queue pages.
5. Add grouped/cached dashboard metrics where profiling confirms the query amplification.
6. Add conflict responses and disabled/stale-action handling in the UI.
7. Add observability for transition conflicts, lock waits, queue failures, and share-grant conflicts.

### P2: After Phase 3B correctness is stable

1. Run isolated 10/25/50/100 virtual-user tests.
2. Tune composite indexes from EXPLAIN and measured workload data.
3. Replace large document selectors with asynchronous search.
4. Add short-lived cache for dashboard aggregates and share-alert summaries.
5. Optimize public image delivery and remove unused large source assets from the deploy artifact.
6. Decide whether a database queue or Redis queue is warranted by measured notification backlog.

### P3: Later scale work

1. Move analytics to pre-aggregated daily metrics only if historical volume justifies it.
2. Move documents to S3-compatible private object storage if disk growth, backup time, or hosting limits justify it.
3. Add a read replica or larger database only after query/index and worker tuning are exhausted.
4. Add a dedicated search service only if FULLTEXT and bounded filters fail the measured search workload.

## 11. Required Infrastructure and Configuration

### Minimum single-host production

- Nginx or Apache configured with `public/` as document root.
- PHP-FPM with PHP 8.5 or the provider-supported version compatible with Laravel 13.
- MySQL with InnoDB, strict mode, UTF-8, and automated backups.
- HTTPS and secure cookies.
- Writable `storage/` and `bootstrap/cache/`.
- Cron every minute for `schedule:run`.
- A queue strategy: synchronous only for low-volume operation, or database/Redis queue with a bounded worker.
- Private document storage and tested backup/restore.
- `php artisan optimize` at release time.
- Log rotation and disk monitoring.

### Multi-process or multi-host production

- Redis or another shared session/cache/lock backend.
- Redis or a managed queue backend for notifications.
- Explicit queue worker process supervision.
- Shared/object private storage or a single durable storage host.
- Central logs and metrics.
- Shared maintenance mode/cache store if needed.
- Database connection limits sized against PHP-FPM worker count.

### Configuration risks to verify

- `.env.example` sets `SESSION_SECURE_COOKIE=true`, but the current local config resolves `session.secure` to null because `.env` is local. Confirm production explicitly sets it.
- `config/app.php:68` uses UTC. Confirm due dates, analytics boundaries, and notification timing are intended for council operations.
- `config/logging.php:63-65` defaults to a single local file at debug level in the example configuration; rotate and lower volume in production.
- The queue connection has `after_commit=false` by default (`config/queue.php:68-75`); change the production behavior before approval notifications are introduced.
- `Procfile` and `Dockerfile` should not be treated as production runtime definitions without correction.

## 12. Security and Data Integrity Considerations

### Preserved strengths

- Private document disk with policy-checked streamed downloads.
- Scoped member lookups that return not-found for inaccessible IDs.
- Restricted-document checks.
- CSRF and route throttling.
- Unique submission keys and unique share keys.
- Database foreign keys that preserve/null historical references.
- Notification reads scoped to the authenticated user (`app/Http/Controllers/NotificationController.php:15-18`).

### Required safeguards

- Enforce final approval in the service transaction, not only in controller policy.
- Do not use mutable share rows as the sole audit record for grants.
- Protect activity/event deduplication with database uniqueness or an idempotency table.
- Use safe, bounded notification payloads and reauthorize notification links.
- Never let a stale approval or share form retry silently change a new state.
- Preserve private storage and prevent direct public access to documents.
- Verify uploaded content and enforce web-server/PHP request-size limits consistently.
- Revoke or rotate active sessions after password changes and authority-sensitive account changes.
- Record deadlock/lock-timeout failures with enough context to diagnose, without logging sensitive document contents.

### Security review status

This was a repository audit, not an exploit or penetration test. No unauthenticated exploit claim is made here. The Phase 3B approval bypass is a confirmed current behavior of the existing operational request route, but the future configurable authority design is not implemented yet.

## 13. Recommended Tests

### Query and performance tests

- Query-count assertions for member/admin dashboards.
- Query-count and response-size assertions for document/request list pages with large activity histories.
- Analytics query-plan tests using synthetic data at realistic scale.
- Full-text/search and date-range query tests.
- Cache-hit and cache-invalidation tests for CMS payloads, dashboard metrics, notification data, and authority configuration.

### Concurrency and transaction tests

- Concurrent login replacement and stale-session logout.
- Duplicate `submission_key` submissions with attachments.
- Reviewer claim race; exactly one reviewer wins.
- Reviewer handoff versus assignment revocation.
- Two final approval attempts; exactly one terminal decision and one final activity.
- Approval versus cancellation.
- Approval-stage clarification versus final approval.
- Approver deactivation/reassignment while a request is in approval.
- Grant versus grant for the same document/committee.
- Administrator grant versus request grant.
- Grant versus revoke and revoke source isolation.
- Expiry scheduler overlap and duplicate reminder prevention.
- Notification retry after transaction rollback and worker failure.
- Upload rollback cleanup and profile-photo replacement failure.

### Authorization tests

- Committee membership alone cannot approve after Phase 3B.
- Reviewer cannot approve unless also the current approver snapshot.
- Submitter cannot approve their own request.
- Cross-committee reviewer/approver IDs fail closed.
- Executive and legacy administrator behavior matches the approved transition policy.
- Deactivated authority cannot act on new transitions.
- Notification links reauthorize after assignment/authority changes.

### Load tests

- 10, 25, 50, and 100 virtual-user staged runs in isolated infrastructure.
- Concurrent logins and portal page shell.
- Dashboard, analytics, documents, requests, and submissions browsing.
- Multipart uploads and authorized downloads.
- Duplicate submissions and concurrent decisions.
- Notification read/retrieve and queue worker backlog.
- 30-60 minute soak test at 25-50 virtual users.

### Browser and frontend tests

- Landing page on mobile and desktop with cold cache.
- Image loading and layout stability under slow network.
- Filter cancellation/debouncing and stale-response ordering.
- Double-submit prevention and retry behavior.
- Approval/review buttons disabled or conflict-handled after stale state.
- Notification panel with large unread counts.

## 14. Files Likely to Require Changes

This audit did not modify these files. They are likely implementation targets after Phase 3B decisions are approved.

### Phase 3B workflow and concurrency

- `app/Models/CommitteeRequest.php`
- `app/Models/CommitteeRequestActivity.php`
- `app/Services/CommitteeRequests.php`
- `app/Policies/CommitteeRequestPolicy.php`
- `app/Http/Controllers/Member/CommitteeRequestController.php`
- `app/Http/Controllers/Admin/CommitteeRequestController.php`
- `app/Models/UserCommitteeAssignment.php`
- `app/Models/User.php`
- `app/Http/Controllers/Admin/MemberAccountController.php`
- `routes/web.php`
- `resources/views/committee-requests/_card.blade.php`
- `resources/views/member/committee-requests.blade.php`
- `resources/views/admin/committee-requests.blade.php`
- new authority model/service/policy/controller/view files
- new Phase 3B migrations and related factories/tests

### Existing performance/data-integrity remediation

- `app/Services/DashboardMetrics.php`
- `app/Http/Controllers/Member/DocumentController.php`
- `app/Http/Controllers/Admin/DocumentController.php`
- `app/Services/DocumentRequests.php`
- `app/Console/Commands/ExpireShares.php`
- `app/Services/AccountSession.php`
- `app/Http/Middleware/EnsureActiveSession.php`
- `app/Http/Controllers/Member/ProfileController.php`
- `app/Providers/AppServiceProvider.php`
- `app/Http/Controllers/NotificationController.php`
- `config/queue.php`
- `config/cache.php`
- `config/session.php`
- `config/logging.php`
- `database/migrations/*` for measured composite indexes and event/idempotency constraints

### Hosting/deployment

- `Dockerfile`
- `Procfile`
- deployment/cron/worker configuration not currently present
- backup and restore documentation/configuration, to be added only when deployment work is approved

### Frontend performance

- `resources/views/layouts/base.blade.php`
- `resources/views/uim-alternative.blade.php`
- `public/js/ui.js`
- `public/js/pages/*.js`
- `public/css/ui.css`
- public image assets under `public/assets/`

## 15. Final Recommendations

### Go/no-go for Phase 3B

**Do not implement Phase 3B UI or authority configuration yet.** First agree on and test the concurrency contract. At minimum, the following are prerequisites:

1. Conditional stage and authority checks inside locked service transactions.
2. Safe generic-route compatibility behavior.
3. Session stale-object fix.
4. Atomic/idempotent share grant and revoke semantics.
5. Post-commit, deduplicated notification delivery.
6. File rollback/cleanup strategy.
7. Feature tests for all approval and revocation races.

### Performance strategy

Start with the existing Laravel/MySQL architecture. Do not add Redis, a search service, a read replica, or a workflow engine based on assumptions. First:

- bound relationship payloads;
- reduce dashboard aggregate query amplification;
- add measured indexes;
- move notification fan-out off the request;
- make writes idempotent and transactional;
- run isolated load tests.

### Hosting strategy

For the stated budget of approximately PHP 2,000+ per year, begin with a reputable shared host only if it supports Laravel 13's PHP/runtime requirements, cron, HTTPS, private storage, and reliable backups. Keep the architecture single-host and avoid requiring Redis.

Move to a low-cost VPS only when measured tests show that shared hosting cannot meet the targets or queue/storage requirements. If a VPS is selected, budget for administration, monitoring, backups, patching, and security rather than treating compute cost as the total cost.

### When improvements should happen

- **Before Phase 3B:** Correctness, concurrency, session, share-grant, notification, and rollback safeguards.
- **During Phase 3B:** Stage/authority indexes, bounded list payloads, explicit notification recipients, conflict UX, and instrumentation.
- **After Phase 3B correctness:** Dashboard caching/query consolidation, search/index tuning, asset cleanup, and measured hosting decisions.

The application does not currently need a wholesale rewrite. It needs a disciplined transaction boundary, measured query optimization, bounded payloads, isolated load testing, and a deployment model that matches the budget and the actual workload.
