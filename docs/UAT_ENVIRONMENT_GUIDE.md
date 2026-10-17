# UIM UAT Environment Guide

## Environments

- Development: `http://localhost:8000`, `APP_ENV=local`, database `chs_uim`.
- UAT: `http://localhost:8001`, `APP_ENV=testing`, database `chs_uim_test`.
- UAT sessions use a distinct database session store and cookie (`chs_uim_uat_session`); file cache (`chs_uim_uat_` prefix) and document storage are rooted under `storage/uat`.
- UAT mail uses the array mailer and queues run synchronously. No external notifications are sent.
- Verified 2026-10-12: the UAT database credential (`chs_test`) cannot even `SELECT` from the development database — isolation holds at the MySQL privilege level, not just by configuration.

## Safe Commands

Run from the repository root:

```bash
php scripts/uat.php check
php scripts/uat.php seed
php scripts/uat.php serve
```

- `check` refuses to continue unless the actual database is `chs_uim_test`, the environment is `testing`, and isolated storage/session/cache settings are active.
- `seed` runs `UatTestSeeder` only (deterministic fictional fixtures). It is idempotent (`updateOrCreate`/`firstOrCreate`).
- `serve` starts the UAT server on port 8001 with the isolated `LARAVEL_STORAGE_PATH`.
- The wrapper creates the ignored `.env.uat` credential file (0600) on first use. Never run UAT reset or seed commands against `chs_uim`.
- After browser testing, restore a clean state with `php scripts/uat.php seed` and clear leftover sessions: the seeder does not truncate the `sessions` table, so delete its rows and the UAT file cache after interactive sessions.

## Fictional Accounts

The seeder creates 10 accounts (password in `.env.uat`, never in docs or logs):

| Account | Email | Role |
|---|---|---|
| Adviser (Super Admin) | `uat.adviser@example.test` | admin / adviser |
| President (Executive) | `uat.higher.executive@example.test` | admin / executive president |
| VP Internal (Executive) | `uat.vp.internal@example.test` | admin / executive vp_internal |
| VP External (Executive) | `uat.vp.external@example.test` | admin / executive vp_external |
| CFIM Member | `uat.cfim.member@example.test` | member / cfim |
| CHEAR Member | `uat.chear.member@example.test` | member / chear |
| CADS Member | `uat.cads.member@example.test` | member / cads |
| CADS Secretariat | `uat.cads.secretariat@example.test` | member / cads secretariat |
| Multi-committee Member | `uat.multi.committee@example.test` | member / cfim+chear+cads |
| Unassigned Member | `uat.unassigned@example.test` | member / none |

Fixtures: 1 CFIM document (shared with CHEAR + directly with the President), 3 CADS requests (one assigned to each executive, each with exactly one notification).

## Verification

Run the automated suite for the current count and result; the two pre-existing GD-dependent `PublishingTest` cases skip where the PHP GD extension is unavailable, unrelated to authorization.

```bash
php artisan test --compact tests/Feature/AdministratorSafeguardsTest.php tests/Feature/UatAuthorizationTest.php tests/Feature/UatEnvironmentTest.php tests/Feature/RequestsTest.php
```

`AdministratorSafeguardsTest` (26 tests) covers: Adviser bootstrap via `admin:create`, scope assignment/removal, escalation denial, last-Adviser protection, admin-delete blocking, session revocation, executive route denial matrix, and CSRF enforcement (behavioral 419 check).

Authenticated Chromium verification (2026-10-12, port 8001) — all 10 accounts passed: login 0.32–0.35s each, correct dashboard landing, allowed/denied route matrix, per-executive data isolation, working logout, single-active-session invalidation, and no horizontal overflow or card overlap at 320/375/430/768/1024/1440px. Mobile drawer (open, backdrop, focus trap, Escape, focus restore) verified at 375px.

## Browser Testing Instructions

1. `php scripts/uat.php seed`, then `php scripts/uat.php serve` (keep it running).
2. Sign in at `http://127.0.0.1:8001/login` with a fictional account above.
3. Space interactive logins at least 7 seconds apart: `/login` POST is throttled to 10 attempts/minute per IP, and rapid scripted logins receive `429` (branded "Too many requests" page) instead of a dashboard. This also explains earlier "login timeout" reports — logins themselves take ~0.3s.
4. The member Documents page has `owned` and `shared` tabs: committee-owned files and cross-committee shares are checked on different tabs.
5. The admin shell logout form id is `adminLogoutForm` (member shell: `logoutForm`).
6. CMS publish with no drafts returns "Nothing to publish" without changing state; content-changing publish is covered by `PublishingTest` and should only be clicked during supervised client UAT.
7. After testing: reseed (`php scripts/uat.php seed`), clear `chs_uim_test.sessions` rows and `storage/uat/framework/cache`, then stop the server.

## Queue and Mail Safety

UAT forces `MAIL_MAILER=array` and `QUEUE_CONNECTION=sync`; expiry/share-reminder notifications are processed synchronously into the database `notifications` table only. Expiry behavior is covered by `test_expiry_command_reminds_once_and_access_lapses` and `test_direct_share_expiry_reminds_only_the_recipient_once_with_an_executive_url`.

## Troubleshooting

- If UAT users are missing, run `php scripts/uat.php check` followed by `php scripts/uat.php seed`.
- If downloads return 404, verify the server was started through `scripts/uat.php serve`; this applies the isolated `LARAVEL_STORAGE_PATH`.
- If login loops, verify the UAT server uses the distinct session cookie and database session driver. Do not disable CSRF or active-session middleware.
- If rapid logins land back on `/login` or a 429 page, wait out the one-minute throttle window instead of retrying faster.
- If a document ID differs from a previous run, use the current document link from the UAT Documents page; test resets recreate fictional rows.
- CSRF is bypassed by the framework while running PHPUnit (`runningUnitTests`); the behavioral 419 check in `AdministratorSafeguardsTest` temporarily switches the bound env to `local` so the token check executes, and same-origin browser fetches pass via `Sec-Fetch-Site` origin validation.

## Current Limitation

Leadership Authorization implementation and automated + browser verification are complete as of 2026-10-12 (see `docs/UIM_IMPROVEMENT_ROADMAP.md`). Supervised client UAT — including a content-changing CMS publish and real-user walkthroughs — is still pending. The development database is not a valid source for UAT account checks.
