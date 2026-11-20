# CHS SC · UIM — Scalability and Performance Audit

> Verified against commit `4bc2913` (2026-10-17). **Audit and documentation
> only.** No functionality, dependency, schema, or server change was made, and
> no load test was executed. Nothing here is a capacity guarantee.
>
> Companion documents: [ARCHITECTURE.md](ARCHITECTURE.md) (what the system is)
> and [DEPLOYMENT.md](DEPLOYMENT.md) (how to run it).

## 0. Scope, method, and constraints

**Question.** Is the application ready for concurrent users, what is its
server performance and scalability posture, and is a load balancer actually
needed?

**Method.** Static audit of the repository: framework and runtime versions,
`config/*`, `Dockerfile` and process scripts, `routes/*`, controllers, models,
policies, services, queued jobs, scheduled tasks, migrations and indexes, and
the existing operations docs. Findings are tied to files. Where a number could
only come from running the system, it is labelled an estimate and a test plan
is provided instead of a claim.

**Constraints observed.** No load tests, no production/staging access, no
dependency installs, no destructive commands, no schema changes, no edits to
existing docs. The development box was inspected read-only with `php -v`,
`php -i`, `php -m`, and `php artisan route:list`.

### 0.1 Evidence classification

| Label | Meaning |
| --- | --- |
| **Measured** | Observed in this repository or the audit host this session. |
| **Static** | Determined from code/configuration; behavior is certain, timing is not. |
| **Estimated** | Inferred; requires a load test to confirm. |
| **Unverified** | Not exercised; marked `TODO: verify`. |

## 1. Executive summary

1. **The application is architecturally sound for concurrent use.** Sessions,
   cache, queues, and the single-session lock all default to the shared MySQL
   database (`.env.example`), so coordination works across processes and even
   across nodes. Authorization is policy-driven, list pages are paginated, and
   peak-read indexes exist. There is no in-memory state that would break under
   concurrency on a single host.

2. **A load balancer is not needed and should not be added now.** The realistic
   population (a student council, hundreds of accounts, low simultaneous
   usage) does not approach the capacity of even a small single VPS. Adding an
   LB without first externalizing private documents and sharing cache/session
   would actively break the app, and would not remove the real bottleneck
   (MySQL).

3. **The recommended architecture is a single VPS** (Option A) with optional
   cache/queue tuning (Option B), described in [DEPLOYMENT.md](DEPLOYMENT.md).
   Vertical scaling (a bigger VPS) is the cheapest first step before any
   horizontal move.

4. **There are real, fixable readiness items** — most importantly a
   **mismatch between the app's 20 MB upload limit and PHP's default 2 MB /
   8 MB limits**, and a **queue `retry_after` (90 s) shorter than the worker
   `--timeout` (120 s)**. These are configuration prerequisites, not redesigns.

5. **No performance figure is claimed.** The `3,000-VU / p95-under-800 ms`
   target in [OPERATIONS.md](OPERATIONS.md) is unverified; this repository has
   no staging deployment and no representative load test has been run. Section
   7 defines a safe, realistic plan for **10 / 25 / 50 / 100 concurrent users**
   for whenever a disposable environment exists.

## 2. Verified baseline

**Measured (audit host / repo):**

- PHP 8.5.11, `Zend OPcache` enabled; `memory_limit=128M`;
  `upload_max_filesize=2M`; `post_max_size=8M`; `max_execution_time=0`.
- Laravel 13.35.0; ~115 routes (`php artisan route:list`).
- Prior UAT browser run measured **login ≈ 0.32–0.35 s per account** on a
  local box ([UAT_ENVIRONMENT_GUIDE.md](UAT_ENVIRONMENT_GUIDE.md)) — a single
  request latency, **not** a capacity number.

**Static:**

- Runtime defaults: `SESSION_DRIVER=database`, `CACHE_STORE=database`,
  `QUEUE_CONNECTION=database`, `FILESYSTEM_DISK=local`,
  `DOCUMENTS_DISK=local`, `MAIL_MAILER=log` (`.env.example`).
- Web process runs `php artisan optimize` before FrankenPHP
  (`docker/start-web.sh`); worker and scheduler run `optimize` too.
- Worker command: `queue:work database --queue=notifications,default
  --tries=3 --backoff=5,30,120 --timeout=120 --memory=128 --max-time=3600`.
- Scheduler: `Schedule::command('shares:expire')->daily()` and
  `Schedule::command('guest-deliveries:expire')->hourly()->withoutOverlapping()`
  (`routes/console.php`).
- All listing endpoints paginate; peak-read composite indexes are present
  (`2026_10_10_000013_add_peak_query_indexes.php` and others).
- Private documents disk is `serve=false`, root `storage/app/private/documents`
  (`config/filesystems.php`).

## 3. Findings

Severity: **Blocker** (breaks a promised feature in production) · **High**
(can cause incorrect or duplicated work under load) · **Medium** (degrades
under sustained load) · **Low** (polish/efficiency) · **Info**.

| ID | Sev | Finding | Evidence | Effect under concurrency |
| --- | --- | --- | --- | --- |
| F-1 | **Blocker** | App allows 20 MB uploads but PHP defaults to 2 MB file / 8 MB post. | `config/documents.php` `max_kb=20480`; host `upload_max_filesize=2M`, `post_max_size=8M`; `StoreDocumentRequest` explicitly handles the discard. | Large uploads silently fail regardless of concurrency. Deployment prerequisite. |
| F-2 | **High** | DB queue `retry_after` (90 s) < worker `--timeout` (120 s). | `config/queue.php:44` (`DB_QUEUE_RETRY_AFTER` default 90); `docker/start-worker.sh` `--timeout=120`. | A job running 90–120 s can be reserved and run again by another worker → duplicate side effects (mail, activities). |
| F-3 | **High** | Scheduler singleton not enforced. | `routes/console.php`: `shares:expire` has no `withoutOverlapping()`/`onOneServer()`; `guest-deliveries:expire` has `withoutOverlapping()` only. | A second scheduler (or an overlap) can double-send reminders/activities. `withoutOverlapping` only works across nodes if the cache store is shared. |
| F-4 | **Medium** | Redundant per-request queries on portal pages. | `AppServiceProvider` composers call `committeeKeys()` and run share-alert / pending-count queries each render (bell is cached 5 s; the others are not). `User::committeeKeys()` re-queries assignments unless eager-loaded. | Extra DB round trips per page; grows linearly with page views. |
| F-5 | **Medium** | Single-session enforcement depends on a **shared** cache store. | `AccountSession::establish/logout/revoke/activeSessionId` use `Cache::lock`/`Cache::remember`. | Correct on one host. With per-node **file** cache across nodes, two logins could coexist and stale checks occur. Default `database` cache is safe. |
| F-6 | **Medium** | Private documents on local disk block horizontal scaling. | `config/filesystems.php` documents disk `root=storage/app/private/documents`, `DOCUMENTS_DISK=local`. | A second app node cannot read node A's files. Must move to S3/R2 before replicas. |
| F-7 | **Low** | Download streaming ties up a PHP-FPM worker for the file's duration. | `Member\DocumentController` streams via `Storage::disk('documents')`. | Only matters if large-file downloads dominate; measure first. |
| F-8 | **Low** | `PruneDocumentOrphans` loads all stored paths into memory. | `app/Console/Commands/PruneDocumentOrphans.php:17` `pluck('stored_path')`. | Manual command; fine at this scale; revisit if the document table grows very large. |
| F-9 | **Info** | Conflicting production guidance on Redis and load balancing. | [OPERATIONS.md](OPERATIONS.md) says Redis required + "two app instances behind a load balancer"; [RAILWAY_DEPLOYMENT.md](RAILWAY_DEPLOYMENT.md) uses DB drivers and "Redis is not required". | Operators may adopt Redis/LB prematurely. Reconcile in OPERATIONS.md. |
| F-10 | **Info** | No staging environment; no representative load test. | `tests/load/README.md` states the repo has no staging deployment; `OPERATIONS.md` reports no load test. | All performance numbers are estimates until measured. |

## 4. Concurrency characteristics

Why this app is naturally low-concurrency:

- **Small, closed user base.** Accounts are provisioned; Google sign-in
  requires an existing account on an allowed domain. There is no open
  registration and no public write path beyond contact + guest forms.
- **One active session per account.** A user cannot multiply their own
  concurrency; a second login evicts the first.
- **Read-mostly with short writes.** Browsing documents, requests, and
  dashboards dominates; writes are discrete state transitions protected by
  transactions and row locks (`DocumentWorkflow`, `DocumentRequests`,
  `CommitteeRequests`, guest expiry commands).
- **Paginated lists** bound every listing query.

Where shared state is coordinated (all DB-backed by default, so consistent on
one MySQL):

- single-session lock (`cache_locks` + `users.active_session_id`),
- document transitions (row locks + retry),
- guest delivery claim (`lockForUpdate`),
- expiry jobs (`lockForUpdate`, idempotent activities).

**Conclusion (static):** concurrency correctness is well handled. The only
cross-node correctness dependency is the shared cache/session store (F-5),
which is satisfied by the default `database` drivers.

## 5. Load-balancer necessity assessment

**Verdict: not needed now; not recommended as a next step.** A load balancer
solves a problem this system does not yet have, and introduces prerequisites it
does not yet satisfy.

A load balancer becomes justified only when **at least one** of these is
**measured**, not assumed:

1. **Latency:** p95/p99 at expected peak concurrency misses the agreed target
   and remains over it after single-node tuning (Option B).
2. **Saturation:** sustained CPU > ~70% or memory > ~80% at expected peak, with
   no cheaper headroom left vertically.
3. **Availability:** an explicit requirement to survive single-node failure or
   to run maintenance without downtime.
4. **Worker throughput:** the notification backlog cannot be drained by extra
   worker **processes on the same box** (adding processes is cheaper than adding
   nodes).
5. **Contractual/legal** availability obligation.

Even then, the LB is the *last* step, because the shared MySQL is the true
bottleneck. The correct order is: optimize the node → offload reads/queues →
externalize files and shared state → *then* add replicas.

**Hard prerequisites before any LB/replica** (otherwise it breaks the app):

- `DOCUMENTS_DISK=s3` (F-6) — replicas cannot share a local volume.
- Shared cache **and** session store (F-5) — never per-node file cache.
- Shared queue store (database already qualifies).
- Identical `APP_KEY` on every node (encrypted jobs/cookies).
- Exactly one scheduler, tasks marked `onOneServer()` where needed (F-3).
- LB health checks against `/up`; TLS terminated once.

## 6. Architecture options compared

| Dimension | A. Single VPS (monolith) | B. Single VPS optimized | C. Multiple app servers + LB |
| --- | --- | --- | --- |
| Web | Nginx + PHP-FPM, 1 node | same, tuned pool/OPcache | N nodes behind LB |
| Sessions/cache/queue | database (shared within node) | Redis (or tuned DB) | **must** be shared (Redis/managed) |
| Private documents | local disk | local disk | **must** be S3/R2 |
| Scheduler | one | one | exactly one |
| DB | MySQL on host | tuned MySQL | managed/external MySQL |
| Cost | lowest | low | highest |
| Operational risk | lowest | low | highest (state, files, scheduler) |
| When | **default now** | traffic grows on one box | measured need only |

**Recommendation:** Option A now; adopt Option B tuning (Redis for
cache/session/queue, OPcache `validate_timestamps=0`, tuned FPM/MySQL) when
measurement shows the database cache/session/queue tables are a bottleneck.
Keep Option C documented and ready, not enabled.

## 7. Concurrency test methodology (10 / 25 / 50 / 100 users)

> These are **scenarios**, not capacity guarantees. The point is to *find the
> knee and the failure mode*, not to certify a number. Do not run against
> production or a shared development database.

### 7.1 Preconditions and safety

- Run against a **disposable staging** instance with its own database and
  storage. The existing `tests/load/peak.js` already refuses to run unless
  `K6_TARGET_ENV=staging`.
- Back up first; cap duration; watch the host live; stop if the database or
  disk saturates.
- Seed **one distinct account per virtual user**. Logging in many VUs with the
  same credentials triggers the single-session middleware, which continuously
  invalidates the others and measures a broken flow, not load.
- Respect throttles: `POST /login` is `10/min` per IP and `/contact` is
  `5/10min`. Either distribute source IPs, pre-seed session cookies, or accept
  and label the 429s.
- Never paste real credentials into the repo or shell history.

### 7.2 Workload mix

| Weight | Action | Notes |
| ---: | --- | --- |
| 35% | `GET /member/documents?tab=…` | paginated list |
| 20% | `GET /member/dashboard` | summary counts |
| 15% | `GET /notifications` | bell/list |
| 10% | `GET /member/requests` | paginated |
| 10% | `GET /admin/...` (as an admin VU) | admin list/dashboard |
| 5% | `GET /member/documents/{id}/download` | I/O-bound stream (F-7) |
| 5% | `GET /` | public landing (CMS-published) |

Think time 1–3 s between actions to model humans rather than a synthetic
hammer.

### 7.3 Profiles

Run **two variants** so login cost is separated from steady-state cost:

- **Variant 1 — pre-authenticated.** Each VU logs in **once** during ramp-up,
  then loops the mix. This measures steady-state app/DB throughput.
- **Variant 2 — login churn.** Each VU logs in/out repeatedly with its own
  account. This measures auth + single-session + throttle behavior.

| Profile | Target concurrent users | Shape |
| --- | ---: | --- |
| P10 | 10 | ramp 1 min → hold 5 min → ramp down |
| P25 | 25 | ramp 2 min → hold 10 min → ramp down |
| P50 | 50 | ramp 3 min → hold 10 min → ramp down |
| P100 | 100 | ramp 5 min → hold 10 min → ramp down |

Run each after a rest period so cache/queue warm-up does not leak between
profiles.

### 7.4 Metrics to capture

| Layer | Metrics |
| --- | --- |
| Client | p50/p95/p99 latency, RPS, error rate, HTTP status breakdown |
| Web host | CPU, load average, RAM/swap, PHP-FPM active/idle workers, queue length |
| Database | connections, QPS, slow queries, InnoDB buffer-pool hit, locks/waits |
| Cache store | hit ratio, lock contention (if Redis) |
| Queue | `jobs` depth and drain rate, `failed_jobs` growth |
| Storage | disk I/O and throughput (downloads) |

### 7.5 Interpretation

- Look for the **knee**: the concurrency where p95 turns upward non-linearly.
- Watch for **DB saturation** (connection exhaustion, slow queries) — usually
  the first limit here, because cache/session/queue share MySQL.
- Watch for **queue lag** behind write-heavy profiles.
- Treat **429s from throttles** as expected policy, not application failure —
  but confirm login-heavy profiles still succeed for legitimate distinct users.
- Record the actual `3,000-VU` reference in `tests/load/peak.js` as a **stress
  ceiling probe**, not as this app's expected load; a council will not reach it.

### 7.6 What "good" would look like (goals to evaluate, not guarantees)

For a single small VPS, one would expect P10–P50 to stay comfortably within a
sub-second p95 and near-zero errors, with the knee likely appearing only as the
host's CPU/DB saturates under P100. **This is an estimate (Unverified)** until
measured; do not publish it as an SLO.

## 8. Prioritized improvements

### P1 — before first production deploy (correctness / readiness)

1. **Raise PHP limits** to match `DOCUMENTS_MAX_KB` (F-1):
   `upload_max_filesize` and `post_max_size` ≥ 20 MB + overhead,
   `memory_limit` 256 MB. Also set Nginx `client_max_body_size` to match.
2. **Align queue timings** (F-2): set `DB_QUEUE_RETRY_AFTER` **greater than**
   the worker `--timeout` (e.g. `130`–`180`). Documented in
   [DEPLOYMENT.md](DEPLOYMENT.md).
3. **Guarantee one scheduler** (F-3) and add `onOneServer()` to scheduled
   tasks; keep `withoutOverlapping()`.
4. **Configure a real mail transport** and process one queued guest-delivery
   job end to end (`TODO: verify`).
5. **Set `opcache.validate_timestamps=0`** for immutable releases.

### P2 — when traffic or DB load grows (efficiency)

6. **Cut redundant per-request queries** (F-4): eager-load
   `committeeAssignments` once per request; briefly cache the pending-request
   count and share alerts the way bell data is already cached (5 s).
7. **Measure the database**: enable the slow query log; `EXPLAIN` the hot
   lists; add indexes only where a plan requires them.
8. **Move cache/session/queue to Redis (Option B)** *if* the database
   cache/session/queue tables are the measured bottleneck — not by default.
9. **Consider offloading large downloads** (F-7) via an internal redirect
   (`X-Accel-Redirect`/`X-Sendfile`) to free FPM workers, keeping the
   policy-checked gate. Only if measurement shows downloads matter.

### P3 — only when scaling out (Option C)

10. Externalize private documents to S3/R2 (F-6).
11. Move sessions/cache/queue to a shared store (F-5).
12. Add app replicas behind an LB against `/up`, with one scheduler.

## 9. Future horizontal-scaling architecture

```mermaid
flowchart TB
    U["Users"] --> LB["Load balancer<br/>TLS + /up health checks"]
    LB --> A1["App node 1<br/>Nginx + PHP-FPM"]
    LB --> A2["App node 2..N"]
    A1 --> R[("Shared Redis<br/>session + cache + queue")]
    A2 --> R
    A1 --> M[("Managed MySQL")]
    A2 --> M
    A1 --> S[("S3 / R2<br/>private documents")]
    A2 --> S
    W1["Queue worker(s)"] --> R
    W1 --> M
    W1 --> S
    SCH["Exactly one scheduler"] --> M
    SCH --> R
```

Invariants preserved from today's design: shared session/cache/queue, one
active session per account (now Redis-backed), policy-checked streaming from
object storage, and additive migrations. The LB is the **last** addition, not
the first.

## 10. Monitoring and backup for scale

Full checklists are in [DEPLOYMENT.md](DEPLOYMENT.md) §8–§9. The
scaling-relevant signals to watch continuously:

- **/up** liveness (external), 5xx rate from logs.
- **DB connections** and slow queries — the first bottleneck.
- **`jobs` depth / drain rate** and `failed_jobs` growth.
- **Cache lock contention** if/when Redis is introduced (single-session).
- **Disk** usage (private documents + backups) and **DB size** growth.
- Nightly off-host DB dump + document copy; verify a restore once.

## 11. Deployment prerequisites (recap)

Before any production cut-over:

1. PHP/Nginx upload + memory limits raised (F-1).
2. `retry_after` > worker timeout (F-2); one scheduler; task singleton (F-3).
3. Real mail transport verified.
4. `APP_KEY` preserved; `APP_DEBUG=false`; HTTPS secure cookies.
5. Backups configured and a restore tested.
6. Health check and log/queue monitoring in place.

Before **scaling out** (additional): `DOCUMENTS_DISK=s3`, shared
cache/session/queue, identical `APP_KEY`, single scheduler, external MySQL.

## 12. Unresolved risks / `TODO: verify`

- **No measured load.** All capacity statements are estimates; there is no
  staging environment. Run §7 against a disposable environment before making
  any availability or latency promise.
- **Real SMTP / async-queue behavior** unverified (tests use array mailer and
  `sync` queue).
- **Redis profile** documented but never exercised here.
- **Single-session across nodes** is safe only with a shared cache store;
  a future file-cache misconfiguration would silently weaken it (F-5).
- **Pre-existing security hardening** (global HTTP security headers,
  `trustProxies(at: '*')`) is tracked separately in
  [docs/agents/security-and-gotchas.md](agents/security-and-gotchas.md) and the
  prior release audit; not a scalability blocker.
- **Documentation contradiction** (F-9) between OPERATIONS.md and
  RAILWAY_DEPLOYMENT.md on Redis/LB should be reconciled.
