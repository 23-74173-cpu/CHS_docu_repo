# Production Operations

> **Authoritative topology decision:** [DEPLOYMENT.md](DEPLOYMENT.md) §2–§4.
> This file describes the default launch posture (**Option A: single node,
> database-backed**) first and lists the optional scale-out overrides
> separately. Earlier revisions listed Redis and S3 as unconditional
> requirements, which contradicted the Railway guide; that contradiction is
> resolved here and cross-referenced from
> [RAILWAY_DEPLOYMENT.md](RAILWAY_DEPLOYMENT.md).

## Required services (default launch posture)

- MySQL 8+ or compatible managed relational database. It backs sessions,
  cache, queues, and application data by default, so no second service is
  required to launch.
- At least one queue worker consuming `notifications,default`.
- Exactly one scheduler process running `php artisan schedule:work` (or an
  external cron invoking `php artisan schedule:run`).
- Persistent storage for the private `documents` disk. With
  `DOCUMENTS_DISK=local`, the `web` process is the only one that writes uploads
  and streams downloads — see "Private document storage" below.

Redis and object storage are **not** required at launch. They are scale-out
overrides (next section).

## Required environment values (default launch posture)

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-host.example
APP_KEY=...
DB_CONNECTION=mysql
DB_HOST=...
DB_PORT=3306
DB_DATABASE=...
DB_USERNAME=...
DB_PASSWORD=...
SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
CACHE_STORE=database
QUEUE_CONNECTION=database
FILESYSTEM_DISK=local
DOCUMENTS_DISK=local
GOOGLE_CLIENT_ID=...
GOOGLE_CLIENT_SECRET=...
GOOGLE_REDIRECT_URI=https://your-host.example/auth/google/callback
GOOGLE_ALLOWED_DOMAINS=g.batstate-u.edu.ph
```

Never make the document bucket or the private storage directory public.
Downloads always go through the policy-checked controller.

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

Run `php artisan optimize` during the immutable build after environment values are available. Start the web process, a queue worker for the `notifications` queue, and exactly one scheduler. Configure OPcache with `opcache.validate_timestamps=0` for immutable releases and restart workers on every release.

The included `Procfile` is a reference process layout. It is not a deployment configuration and is intentionally not executed in this repository.

## Notification delivery model

Database notifications are the source of truth. Every internal notification
(`RequestReceived`, `RequestShareStatus`, `ShareExpiring`, `AdminSendReceived`,
`OfferReceived`, `RequestDecided`, `CommitteeRequestUpdated`,
`DocumentWorkflowUpdated`, `GuestRequestUpdated`, `GuestDeliveryFailed`) is
delivered through the `database` channel on the `notifications` queue, surfaced
by the topbar bell, and scoped to the signed-in user.

Email copies of internal notifications are **OPTIONAL / NOT VERIFIED** and are
deliberately not enabled. Enabling them requires, in the same change:

1. a verified transactional mail transport (`MAIL_MAILER`, verified sender
   domain, SPF/DKIM) — see `MAIL_MAILER=log` in the example env files;
2. a user preference/consent model so recipients opt in to email (none exists
   yet, so emailing every member would be unconsented);
3. a data-minimisation review of every `toMail()`/`toDatabase()` payload (the
   existing payloads already exclude storage paths, file hashes, and signed
   tokens); and
4. queue/worker verification for the added volume.

Until then, do not add `mail` to `via()`. `tests/Feature/NotificationPrivacyTest.php`
guards the database-only decision and the payload minimisation, so the change
cannot land silently.

Guest delivery and acknowledgement mail is separate and already exists: it is
transactional, recipient-addressed, and queued (`SendGuestDelivery`,
`SendGuestAcknowledgement`).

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
