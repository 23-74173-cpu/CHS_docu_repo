# Production Operations

## Required services

- MySQL 8+ or compatible managed relational database.
- Redis 6+ for sessions, cache, active-session locks, and queues.
- At least one queue worker consuming `notifications,default`.
- One scheduler process running `php artisan schedule:work` (or an external cron invoking `php artisan schedule:run`).
- Private S3-compatible object storage such as Cloudflare R2 when `DOCUMENTS_DISK=s3`.

## Required environment values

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
SESSION_DRIVER=redis
SESSION_SECURE_COOKIE=true
CACHE_STORE=redis
QUEUE_CONNECTION=redis
REDIS_HOST=...
REDIS_PORT=6379
REDIS_PASSWORD=...
REDIS_DB=0
REDIS_CACHE_DB=1
DOCUMENTS_DISK=s3
AWS_ACCESS_KEY_ID=...
AWS_SECRET_ACCESS_KEY=...
AWS_DEFAULT_REGION=auto
AWS_BUCKET=...
DOCUMENTS_S3_ENDPOINT=https://...
GOOGLE_CLIENT_ID=...
GOOGLE_CLIENT_SECRET=...
GOOGLE_REDIRECT_URI=https://your-host.example/auth/google/callback
GOOGLE_ALLOWED_DOMAINS=g.batstate-u.edu.ph
```

Set `DOCUMENTS_DISK=local` for a single-node development environment. Never make the document bucket public. Downloads remain behind the policy-checked controller.

## Build and process startup

Run `php artisan optimize` during the immutable build after environment values are available. Start the web process, a queue worker for the `notifications` queue, and exactly one scheduler. Configure OPcache with `opcache.validate_timestamps=0` for immutable releases and restart workers on every release.

The included `Procfile` is a reference process layout. It is not a deployment configuration and is intentionally not executed in this repository.

## One-time commands

- `php artisan images:optimize` — backfills 3:4 portrait crops (600x800 +
  300x400 srcset copy, WebP when GD supports it, optimized JPEG otherwise)
  for already-uploaded leader/head/member photos and points draft slots at
  the cropped copies. Dry-run by default; add `--apply` to write files and
  update drafts, then verify the admin thumbnails show the cropped result
  and Publish. Requires ext-gd with JPEG support on the host running it.
  Do NOT run against production data.

## Capacity guidance

No representative staging load test has been run in this repository, so the 3,000-VU / p95-under-800ms target is not claimed. Start with two application instances behind a load balancer, managed MySQL with connection pooling, Redis sized for session/cache/queue traffic, two notification workers, and one scheduler. Measure CPU, memory, database connections, Redis latency, queue depth, p95/p99 latency, and error rate before increasing capacity.
