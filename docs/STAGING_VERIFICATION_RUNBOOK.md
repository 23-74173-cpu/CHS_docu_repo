# Staging Verification Runbook (P2-09)

> Status: **NOT VERIFIED.** This repository ships no authorized staging
> environment, SMTP sandbox, load generator host, or multi-replica topology, so
> the real-delivery, real-worker, real-race, and concurrent-user checks below
> have not been executed. The local mechanisms they depend on **have** been
> run (see "Locally verified mechanisms"). Do not record any staging result as
> passing until the corresponding row in the record table has a real observation
> and a date.

This runbook turns `docs/UIM_PENDING_TASKS_AUDIT.md` → **P2-09** into executable
procedures. It complements `docs/OPERATIONS.md` (delivery model, capacity
guidance) and `docs/DEPLOYMENT.md` (topology, worker, scheduler, storage).

## 0. Rules of engagement

- Run everything against an **explicitly authorized staging** environment only.
- Never point any step at production, the shared development database
  (`chs_uim`), or the shared test database (`chs_uim_test`).
- Use fictional/staging accounts and a sandbox mailbox. Do not send to real
  members.
- The bundled local wrappers (`scripts/smoke/*.sh`) refuse `APP_ENV=production`
  and protected schema names; keep that property if you extend them.
- Record raw output. Do not summarize a failure into a pass.

## 1. Real mail delivery through a sandbox

Goal: one real email received, with a DKIM-clean sender domain.

1. Configure staging mail (Mailtrap, Mailpit, SES sandbox, or the real
   transactional provider in a sandbox domain):
   `MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`,
   `MAIL_PASSWORD`, `MAIL_ENCRYPTION`, and a verified `MAIL_FROM_ADDRESS`
   (see `config/mail.php` and `docs/DEPLOYMENT.md` §6).
2. Trigger the real contact flow: submit the public contact form
   (`ContactController@store` → queued `App\Mail\ContactMessage`), or enqueue
   the probe directly with `scripts/smoke/async-mail.php enqueue` as in §2.
3. Run a worker (§2) and confirm the mail appears in the sandbox inbox.
4. Verification: capture the received message (headers show the expected
   `From`, `Reply-To`, and subject), plus the worker log line for the job.
5. Repeat once for a guest notification that also sends mail
   (`App\Jobs\SendGuestDelivery` → `App\Mail\GuestDeliveryMail`).

Pass = one message observed in the sandbox with correct `From`/`Reply-To` and
no SMTPS/STARTTLS error in the worker output.

## 2. Separate asynchronous notification worker

Goal: prove the enqueue → worker → completion path with a real worker process.

Preferred (points at staging, no schema creation):

```bash
APP_ENV=staging \
QUEUE_CONNECTION=database \
MAIL_MAILER=smtp MAIL_HOST=... MAIL_PORT=... \
php scripts/smoke/async-mail.php enqueue

php artisan queue:work database --queue=notifications,default \
  --once --stop-when-empty --tries=1 --timeout=60

php scripts/smoke/async-mail.php assert
```

`assert` fails if any job is left **pending** or in **failed_jobs**, so a green
line proves the worker dereferenced and completed the job. Confirm the worker
uses the documented command from `docs/OPERATIONS.md`
(`--queue=notifications,default --tries=3 --backoff=5,30,120 --timeout=120`),
and that `queue.connections.database.retry_after` (180, P1-03) stays greater
than `--timeout`.

## 3. Retry / failure path

Goal: prove a failing job retries with backoff and finally lands in
`failed_jobs` with a readable reason, and that the queue keeps draining.

1. Point staging at a mail transport that rejects (e.g. wrong SMTP password).
2. Enqueue via §2 and run the worker **without** `--once` for ~3 minutes with
   the documented `--tries=3 --backoff=5,30,120`.
3. Observe three attempts, then a `failed_jobs` row whose `exception` names the
   transport error.
4. Restore the transport, run `php artisan queue:retry all`, and confirm the
   job succeeds and `failed_jobs` empties.

Pass = three logged attempts, one `failed_jobs` row with a real error, then a
successful retry.

## 4. Guest signed-URL host verification

Goal: prove the signed guest download/receipt links validate on the public host
(the app signs the full URL, so a host mismatch yields a 403).

1. Set `APP_URL` to the staging public URL and ensure
   `TRUSTED_PROXIES`/forwarded headers are correct (P2-07).
2. From the owning committee, deliver a guest request
   (`guest-requests.deliver`), which queues `SendGuestDelivery` and generates
   `URL::temporarySignedRoute('guest-delivery.download', …)`.
3. Open the received link from an **external** client (not localhost).
4. Confirm the download succeeds and the receipt link
   (`guest-receipt.show`) renders. Then tamper with the query string and
   confirm a 403.

Pass = valid signed links work off-host; tampered/expired links 403.

## 5. Cross-process document access

Goal: prove the `documents` disk contract across processes.

- Single host / shared volume: `bash scripts/smoke/documents-storage.sh`.
- Object storage: `DOCUMENTS_DISK=s3 bash scripts/smoke/documents-storage.sh`
  (requires the S3/R2 env from `docs/OPERATIONS.md`).
- This must pass **before** running a second web replica or any byte-reading
  job (P2-08 / `docs/DEPLOYMENT.md` §5).

Pass = the write/read/delete probe succeeds across the separate processes.

## 6. Transaction / race load

Goal: stress the double-decision, double-receipt, and concurrent-download races
that the feature tests only cover single-process.

1. Provision at least **2** accounts per workflow role and one guest grant.
2. Fire concurrent duplicate actions and assert exactly-one-wins:
   - committee request decision (`guest-requests.transition` / request decide)
   - guest receipt POST (`guest-receipt.store`, single-use)
   - two simultaneous downloads of the same grant at the limit boundary
3. Run each race 50× (`hey`/`ab`/`k6`), then query the DB: no duplicate
   decision rows, no receipt consumed twice, download count never exceeds
   `download_limit`.
4. Watch the DB for deadlocks/lock-wait timeouts in the server slow log.

Pass = exactly-once outcomes across all repetitions, no deadlock errors.

## 7. Concurrent-user ramp (10 / 25 / 50 / 100)

Goal: report p50/p95/p99 and error rate at 10/25/50/100 concurrent users with
distinct accounts. This is **not** the 3,000-VU target and makes no latency
claim about production.

1. Prepare `K6_ACCOUNTS_FILE`: a JSON array of one entry per virtual user, each
   `{"email": "...", "password": "..."}`. Prefer pre-authenticated entries
   `{"email": "...", "cookie": "<session-id>"}` to avoid login throttling.
2. **Heed the login throttle.** `/login` is `throttle:10,1` (per IP). From one
   generator you will be throttled well before 100 VUs. Supply cookies, stagger
   logins, or allow-list the generator host for the window — and verify with
   the `staged_login_failures` metric.
3. Run:

   ```bash
   K6_TARGET_ENV=staging \
   K6_BASE_URL=https://staging.example \
   K6_ACCOUNTS_FILE=/secure/staging-accounts.json \
   K6_MAX_VUS=100 \
   k6 run tests/load/staged-ramp.js
   ```

4. Record the `staged_page_latency` p50/p95/p99, `http_req_failed`,
   `staged_login_failures`, `staged_flow_failures`, plus host CPU/RAM, DB
   connection count, and queue backlog during the ramp.

Pass = error rate < 1% and latency recorded (no hard latency gate is asserted,
because the targets are unprovisioned here).

## Historical local mechanism checks (executed 2026-10-17)

| Mechanism | Command | Result |
| --------- | ------- | ------ |
| Cross-process documents disk (shared local FS) | `bash scripts/smoke/documents-storage.sh` | PASS — write in process 1, read in process 2, delete in process 3 |
| Enqueue → real `queue:work` → completion, no failed jobs | `bash scripts/smoke/async-mail.sh` | PASS — job RUNNING→DONE, `pending=0 failed=0` |

The recorded async-mail command has since been deprecated because it created and
dropped its own schema outside the canonical QA runner. Keep the historical result
as evidence only; current contact/member queue Feature tests run via `composer test`
on the guarded disposable target. Current-source runtime acceptance remains separate.

These prove the *mechanism* on a single host with `MAIL_MAILER=log`. They are
**not** evidence of real SMTP delivery, a multi-replica topology, or staging
load.

## Record table

| # | Check | Environment | Date | Observation | Status |
| - | ----- | ----------- | ---- | ----------- | ------ |
| 1 | Real sandbox mail received | _none_ | — | _not run_ | NOT VERIFIED |
| 2 | Async worker completes a real job | local throwaway schema | 2026-10-17 | `pending=0 failed=0` | Mechanism verified; staging NOT VERIFIED |
| 3 | Retry → failed_jobs → retry-all | _none_ | — | _not run_ | NOT VERIFIED |
| 4 | Guest signed URL off-host | _none_ | — | _not run_ | NOT VERIFIED |
| 5 | Cross-process documents disk | local FS | 2026-10-17 | PASS | Verified locally; S3 NOT VERIFIED |
| 6 | Duplicate-action races | _none_ | — | _not run_ | NOT VERIFIED |
| 7 | 10/25/50/100 ramp | _none_ | — | _not run_ | NOT VERIFIED |

Rows 1, 3, 4, 6, and 7 stay NOT VERIFIED until an authorized staging target and
a load host exist. That is the honest state of P2-09.
