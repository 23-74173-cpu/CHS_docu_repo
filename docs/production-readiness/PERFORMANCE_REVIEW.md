# Performance and Reliability Review

**No benchmark was executed.** Everything below is static analysis of query shape, configuration and resource bounds. Figures are code-level limits, not measurements.

---

## 1. Request-path cost

| Area | Observation | Severity |
|------|-------------|----------|
| Member dashboard | `DashboardMetrics::member()` runs ~7 `count()` queries + 4 limited `get()` queries (limits 5–8) with eager loading. Bounded, but count-heavy per page view. | LOW |
| Admin dashboard | `DashboardMetrics::admin()` loops committee keys and issues per-key counts; with 3 real + up to 7 demo keys that is ~10×2 queries plus three limited lists. Demo keys are disabled in production, so ~3×2. | LOW–MEDIUM |
| Activity feeds | Union-based `paginatedActivity()` with two `whereIn` re-fetches and eager loading — constant query count. | LOW |
| Session storage | DB session write per request (`SESSION_DRIVER=database`). On shared hosting this adds an indexed write per page load; acceptable at expected concurrency. | LOW |
| Cache | `CACHE_STORE=file` plus a `database` store reserved for scheduler mutexes. File cache is per-node; fine for a single server. | LOW |

**Unverified:** composite index coverage for `(committee_key, status, due_at)` and activity-by-document ordering. Run `EXPLAIN` with 10k documents / 5k activities during staging.

## 2. Dashboards and pagination

- Lists are paginated where they can grow (`paginatedActivity`, Documents, Requests, Members).
- Dashboard lists are `limit()`-capped (5–8), which is intentional.
- Search (`Member\SearchController`) was not exhaustively reviewed; confirm pagination and index use on large datasets.

## 3. Upload and download resources

| Path | Bound | Risk |
|------|-------|------|
| Upload | 20 MiB business cap; PHP 25M/30M; `max_file_uploads=20` | Host values unverified (M) |
| Streamed download | Direct disk stream, no buffering into PHP memory | Low |
| Folder ZIP | `ZipService` writes to disk, caps files/bytes; **each entry loaded with `$disk->get()`** | **M-5 (MEDIUM)**: peak memory ≈ one document (≤20 MiB) + ZipArchive overhead per request. Shared-host `memory_limit` must be ≥256 MiB, or switch to `addFile()` and lower caps |
| Thumbnails/images | `gd` required | Verify extension |

## 4. Queue and scheduler

- `QUEUE_CONNECTION=database`, `retry_after=180` > worker `--timeout=120` (guarded by `DeploymentConfigTest`).
- Hostinger scripts: `flock -n` nonblocking + `timeout --foreground --kill-after=5`, `--memory=128` for workers.
- Scheduler runs `schedule:run` under a 60-second bound with a dedicated mutex store.

**Reliability risks (unverified on target):**
- If cron does not run, guest delivery/status/receipt e-mails accumulate in `jobs` silently; nothing user-visible signals the backlog.
- If a worker is killed mid-job, retries re-send or duplicate notification mails; check notification/mailable idempotency before production.
- `--memory=128` vs 256 MiB `memory_limit`: a worker doing ZIP or large mail may still be terminated at 128 MiB. Consider worker-specific memory sizing.

## 5. Availability and recovery

- No health-check endpoint or uptime probe documented (L-2).
- No CI/CD pipeline for the Hostinger target; releases are manual (artefact + migrate + cache clear).
- Log defaults: `LOG_CHANNEL=stack` → `single` file, `LOG_LEVEL=debug`. Unbounded growth on a shared plan; no rotation configured (M-2). Set `LOG_CHANNEL=daily` and `LOG_LEVEL=warning` in production, or confirm housekeeping covers `laravel.log`.
- `system:storage-housekeeping` and `documents:prune-orphans` exist; their schedules and thresholds were not verified here.

## 6. Capacity expectations (planning only, not measured)

The intended workload is an institutional portal with low concurrency. Nothing in the code requires Redis, workers-on-demand or long-running processes, so a single shared-hosting account is architecturally sufficient. The constraints that will bite first are:

1. **Upload + ZIP memory** on a shared `memory_limit`.
2. **Cron reliability** for mail and housekeeping.
3. **Storage growth** from document versions and the never-pruned audit ledger.
4. **No horizontal scaling**: file cache and local documents bind the app to one node; this is acceptable for the target but must be an explicit accepted limitation.

## 7. Measurements to take before release

- `php artisan route:list` timing and a 50-request smoke loop on staging (p50/p95).
- Dashboard and request-queue page timing with seeded realistic volume.
- Peak memory for: 20 MiB upload, 100-file/200 MB ZIP, guest delivery e-mail job.
- Queue latency end-to-end (enqueue → delivered) under the real cron.
- Disk growth per 100 documents with revisions, to size the plan and backups.
