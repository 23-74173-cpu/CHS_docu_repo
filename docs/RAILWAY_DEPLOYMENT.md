# CHS SC · UIM Railway Deployment

> **Historical/alternative deployment reference, not the selected target.**
> Hostinger Premium is authoritative for the current plan; see
> `HOSTINGER_IMPLEMENTATION_PLAN.md`, `OPERATIONS.md`, and the release checklist.
> This guide and `deploy/railway.env.example` do not authorize Railway use.

This guide creates a new Railway project without modifying the previous
project, database, or volumes. The application uses Laravel 13, PHP 8.5,
MySQL, FrankenPHP, Vite, and database-backed sessions/cache/queues. Redis is
not required.

## Services

Create one `MySQL` service and three services from this repository:

| Service | Start command | Replicas |
| --- | --- | ---: |
| `web` | `/usr/local/bin/start-web.sh` | 1 |
| `worker` | `/usr/local/bin/start-worker.sh` | 1 |
| `scheduler` | `/usr/local/bin/start-scheduler.sh` | 1 |
| `MySQL` | Railway default | 1 |

All application services reuse the Dockerfile. `railway.json` sets the Docker
build, `/up` health check, and restart policy for the web service. Set the
worker and scheduler commands in their Railway service settings. Keep exactly
one scheduler replica to prevent duplicate scheduled jobs.

## Startup error fix

The old Procfile passed the literal `${PORT:-8000}` to Artisan. Railway did not
guarantee shell expansion, so Laravel received a string and `ServeCommand`
failed during numeric port arithmetic. `start-web.sh` expands and validates
`PORT` itself, binds FrankenPHP to `0.0.0.0`, and uses `8080` only outside
Railway. Production no longer uses `php artisan serve`.

## Variables

Use [`deploy/railway.env.example`](../deploy/railway.env.example) as the full
checklist. Add variables in Railway, never Git. With the MySQL service named
`MySQL`, use these Railway references:

```text
DB_HOST=${{MySQL.MYSQLHOST}}
DB_PORT=${{MySQL.MYSQLPORT}}
DB_DATABASE=${{MySQL.MYSQLDATABASE}}
DB_USERNAME=${{MySQL.MYSQLUSER}}
DB_PASSWORD=${{MySQL.MYSQLPASSWORD}}
```

Set `APP_ENV=production`, `APP_DEBUG=false`, the final HTTPS `APP_URL`, and the
existing `APP_KEY`. Preserve the old key when encrypted cookies or encrypted
data must remain readable. Do not run `key:generate` in the new production
environment unless invalidating encrypted data is explicitly approved. Never
put the key in Git, chat, logs, or this guide.

The application-specific variables are Google OAuth (`GOOGLE_CLIENT_ID`,
`GOOGLE_CLIENT_SECRET`, `GOOGLE_REDIRECT_URI`, `GOOGLE_ALLOWED_DOMAINS`), mail
settings, `SITE_SHOW_LOGIN_LINK`, `DOCUMENTS_MAX_KB`, and
`DOCUMENTS_SHARE_EXPIRY_DAYS`. `MAIL_MAILER=log` is safe for initial smoke tests
but does not deliver mail.

## Dashboard setup

1. Choose **New Project**, then deploy this repository from GitHub. Do not link
   or delete the previous Railway project.
2. Add **Database → MySQL** and rename it `MySQL`, or update the references.
3. Add three repository services named `web`, `worker`, and `scheduler`.
4. Add the shared variables to each application service. Railway resolves the
   `${{MySQL.*}}` references without exposing values in the repository.
5. For `web`, confirm Dockerfile build, start command, health path `/up`, and
   one replica. For `worker` and `scheduler`, set their commands above and one
   replica each.
6. Generate a web public domain under **Settings → Networking**. Set `APP_URL`
   to that HTTPS URL and redeploy.
7. In Google Cloud Console, add exactly
   `https://<domain>/auth/google/callback` as an authorized redirect URI. Set
   the same value in `GOOGLE_REDIRECT_URI` and redeploy.

## Storage

Private documents use `storage/app/private/documents`; CMS images and portraits
use the public local disk.

Railway volumes are **per-service**: a volume cannot be mounted on more than one
service, and it is not shared between replicas. Two consequences follow.

1. **One web replica (launch posture).** Attach a Railway Volume to `web` at
   `/app/storage` and set `LARAVEL_STORAGE_PATH=/app/storage`. This survives
   redeployments. Do not mount over `/app` or `/app/public`. The `web` process
   is the only one that writes uploads and streams document downloads, so it is
   the only process that needs the bytes.
2. **`worker` and `scheduler` do not need the volume for the shipped flows.**
   No queued class reads the `documents` disk: queue jobs and notifications act
   on database rows, and guest-delivery mail carries signed download URLs that
   `web` serves. Verified: `grep -rl "disk('documents')" app/` returns no
   `ShouldQueue` class. Their private filesystem only holds logs and framework
   cache, which is safe to lose on redeploy.

Before a second process must read bytes — a second web replica, or a new job
that opens a document — switch the private documents disk to an S3-compatible
bucket (`DOCUMENTS_DISK=s3` with the AWS credentials, bucket, region, and
optional `DOCUMENTS_S3_ENDPOINT`). Do not move the public image disk to object
storage without a separate tested change.

`scripts/smoke/documents-storage.sh` verifies the cross-process contract: it
writes a file in one PHP process and reads it back in a second. Run it after
provisioning storage (locally, and against staging with the real
`DOCUMENTS_DISK`) — it passes for a shared path or bucket and fails when each
process has a private filesystem.

## Deployment order

1. Create the new project and MySQL service.
2. Add variables and the web Volume, if using one.
3. Deploy `web` and verify `/up` returns 200.
4. From the Railway service shell, run the additive command
   `php artisan migrate --force`.
5. Deploy/restart `worker`, then exactly one `scheduler`.
6. Configure the final domain, `APP_URL`, and Google callback.
7. Do not import existing records until explicit approval is given.

Startup scripts do not run migrations automatically. Never use
`migrate:fresh` or destructive seeders on Railway.

## Existing database migration

1. Create an encrypted, consistent dump of the local MySQL/MariaDB database
   outside Git. Record source version, size, table count, and checksum.
2. Test the dump against a disposable Railway MySQL database. Check collation,
   SQL mode, foreign keys, and unsupported MariaDB features.
3. Deploy the empty Railway schema with additive migrations and take a backup.
4. Obtain explicit approval before importing users, roles, records, or
   relationships. Stop worker and scheduler during the approved import.
5. Import the approved dump without drop/reset flags, validate the migration
   table and relationships, then separately copy private files to the Volume or
   bucket. SQL dumps do not contain uploaded file bytes.
6. Keep the pre-import backup until login, authorization, documents, queues, and
   scheduled expiry checks pass.

## Verification

```sh
docker build -t chs-uim:railway .
php artisan route:list --path=up
php artisan test --compact
npm run build
```

For a disposable local container, provide a non-production `.env`, run with
`-e PORT=8080 -p 8080:8080`, then check `/up`, the landing page, and a built
asset. On Railway verify that logs contain no literal `${PORT`, `/up` is 200,
`APP_DEBUG=false`, HTTPS cookies work, MySQL-backed sessions/cache/queues work,
the worker processes a queued notification, and only one scheduler exists.

## Troubleshooting

- **ServeCommand string error:** set the start command to
  `/usr/local/bin/start-web.sh`; remove any manual `${PORT:-8000}` value.
- **No listening port:** confirm Dockerfile build and that FrankenPHP binds
  `0.0.0.0:<numeric PORT>`.
- **HTTP 500:** check `APP_KEY`, MySQL references, and OAuth variables. Use
  `php artisan config:clear` only as a diagnostic, then redeploy.
- **Sessions/queues fail:** verify migrations created `sessions`, `cache`,
  `jobs`, and `failed_jobs`, and do not set Redis drivers without Redis.
- **Uploads disappear:** verify the `/app/storage` Volume and
  `LARAVEL_STORAGE_PATH`, or finish the approved object-storage setup.
- **Google OAuth fails:** match the HTTPS host, scheme, and callback path
  exactly in both Google Cloud Console and `GOOGLE_REDIRECT_URI`.
