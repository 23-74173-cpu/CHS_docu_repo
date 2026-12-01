# Production Operations

> **Current Hostinger profile:** this file and
> [HOSTINGER_IMPLEMENTATION_PLAN.md](HOSTINGER_IMPLEMENTATION_PLAN.md) are the
> active operations references. [`DEPLOYMENT.md`](DEPLOYMENT.md) and
> [`RAILWAY_DEPLOYMENT.md`](RAILWAY_DEPLOYMENT.md) are historical/alternative
> platform references, not launch requirements. H1/H6 host capabilities remain
> unverified; documentation does not authorize live operations.

## Required services (Hostinger launch profile)

- MariaDB/InnoDB using Laravel's `mariadb` connection. Hostinger is the selected
  production target; its minimum version and account behavior still require H1/H6
  verification. Do not treat MySQL QA results as Hostinger acceptance.
- hPanel cron invoking `php artisan schedule:run` once per minute; do not run a
  resident scheduler on Hostinger.
- A separately locked, bounded cron drain of the `notifications,default` queue;
  do not run a resident queue worker. Exact commands and timeout/overlap gates are
  in `HOSTINGER_IMPLEMENTATION_PLAN.md` and `scripts/hostinger/`.
- File cache for application locks/proof counters; database sessions and queues;
  the scheduler uses its dedicated database cache store. Hostinger cron scripts
  and bounded worker requirements are in `HOSTINGER_IMPLEMENTATION_PLAN.md`.
- Persistent storage for the private `documents` disk. With
  `DOCUMENTS_DISK=local`, the `web` process is the only one that writes uploads
  and streams downloads — see "Private document storage" below.

No H1/H6 target capability or release requirement is verified by this profile
document. Track current acceptance and blockers only in
`RELEASE_READINESS_CHECKLIST.md`.

Redis and object storage are **not** required at launch. They are scale-out
overrides (next section), not deployment prerequisites.

## Required environment values (default launch posture)

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-host.example
APP_KEY=...
DB_CONNECTION=mariadb
DB_HOST=...
DB_PORT=3306
DB_DATABASE=...
DB_USERNAME=...
DB_PASSWORD=...
SECURITY_AUDIT_ORIGIN_UUID=...   # fixed UUID; required in production
TRUSTED_PROXIES=...              # edge IPs/CIDRs; required in production, never "*"
SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
CACHE_STORE=file
QUEUE_CONNECTION=database
FILESYSTEM_DISK=local
DOCUMENTS_DISK=local
GOOGLE_CLIENT_ID=...
GOOGLE_CLIENT_SECRET=...
GOOGLE_REDIRECT_URI=https://your-host.example/auth/google/callback
GOOGLE_ALLOWED_DOMAINS=g.batstate-u.edu.ph
UIM_EMAIL_NOTIFICATIONS_ENABLED=false
```

Never make the document bucket or the private storage directory public.
Downloads always go through the policy-checked controller.

With `APP_ENV=production`, boot fails closed unless `DB_CONNECTION=mariadb`
(the Hostinger target), `SECURITY_AUDIT_ORIGIN_UUID` is a fixed UUID,
`SESSION_SECURE_COOKIE` resolves true, and `TRUSTED_PROXIES` lists the edge
IPs/CIDRs (never `*`). A genuine MySQL 8 production would need a deliberate
code change; the shipped contract is MariaDB.

## Scale-out overrides (optional)

Adopt these only when you add a second application replica or when another
process must read document bytes; none of them is a launch prerequisite.

- **Redis 6+** for sessions, cache, active-session locks, and queues: set
  `SESSION_DRIVER=redis`, `CACHE_STORE=redis`, `QUEUE_CONNECTION=redis` and the
  `REDIS_*` values. Use it when the database cache/session/queue tables become
  a measured bottleneck.
- **S3-compatible object storage** (such as Cloudflare R2) for documents: set
  `DOCUMENTS_DISK=s3` with `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`,
  `AWS_DEFAULT_REGION=auto`, `AWS_BUCKET`, and optionally
  `DOCUMENTS_S3_ENDPOINT`. Required before a second web replica or any new job
  that opens a document.

## Private document storage

`DOCUMENTS_DISK=local` stores documents at `storage/app/private/documents`,
streamed only through policy-checked controllers. On an orchestrated platform
where each service has its own filesystem (Railway), attach the persistent
volume to the `web` service only. The shipped `worker` and `scheduler` flows do
not read document bytes — queue jobs and notifications act on database rows,
and guest-delivery mail carries signed URLs that `web` serves — so they do not
need the volume. Verified: no `ShouldQueue` class references the `documents`
disk.

`scripts/smoke/documents-storage.sh` proves the cross-process contract: it
writes a file in one PHP process and reads it back in a second. It passes for a
shared path or a shared bucket and fails when processes have private
filesystems, which is the multi-replica failure mode.

## Build and process startup

Run `php artisan optimize` during the immutable build after environment values are available. On Hostinger, serve the web app and configure the approved hPanel cron entries for `schedule:run` and the bounded/locked `notifications,default` queue drain. Confirm actual CLI path, limits and `flock`/`timeout` behavior in H6 before enabling them. Restart any in-flight queue process on release; no resident worker or scheduler is assumed.

The included `Procfile` is a reference process layout. It is not a deployment configuration and is intentionally not executed in this repository.

## Notification delivery model

Database notifications remain the in-app source of truth. The separately gated
member-email integration is implemented through Laravel Mail/Notifications and
the existing database queue; it is **disabled by default** with
`UIM_EMAIL_NOTIFICATIONS_ENABLED=false`. It uses the existing authorized member
recipients and generic content; no preference UI or guest recipient expansion is
part of the approved scope. See `EMAIL_NOTIFICATION_IMPLEMENTATION.md`.

Do not enable member email in production until Hostinger SMTP, queue/cron bounds,
overlap locking and provider quotas pass staging acceptance and the owner separately
approves activation. The owner-reported Gmail test is not Hostinger acceptance.
Legacy guest-delivery/acknowledgement mail paths still exist in source and remain
separately gated for retirement; do not delete queued-job handlers or invalidate
existing capabilities as part of email rollout. See `LEGACY_GUEST_FUNCTIONALITY_AUDIT.md`.

## One-time commands

- `php artisan images:optimize` — backfills 3:4 portrait crops (600x800 +
  300x400 srcset copy, WebP when GD supports it, optimized JPEG otherwise)
  for already-uploaded leader/head/member photos and points draft slots at
  the cropped copies. Dry-run by default; add `--apply` to write files and
  update drafts, then verify the admin thumbnails show the cropped result
  and Publish. Requires ext-gd with JPEG support on the host running it.
  Do NOT run against production data.

## Capacity guidance

No representative staging load test has been run in this repository, so the
3,000-VU / p95-under-800ms target is not claimed. **Launch on the Option A
posture** (one application node, database-backed sessions/cache/queue, one
queue worker, one scheduler). Move to the scale-out posture — two application
instances behind a load balancer, managed MySQL with connection pooling, Redis
for session/cache/queue traffic, two notification workers, one scheduler, and
`DOCUMENTS_DISK=s3` — only when measured load or availability needs require it
(see [DEPLOYMENT.md](DEPLOYMENT.md) §12 and
[SCALABILITY_AND_PERFORMANCE_AUDIT.md](SCALABILITY_AND_PERFORMANCE_AUDIT.md)).
Measure CPU, memory, database connections, Redis latency, queue depth, p95/p99
latency, and error rate before increasing capacity.
