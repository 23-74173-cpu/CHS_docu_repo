# Phase 0–1 Changes — All-Ten-Committee Activation (Guarded Demo/UAT)

## Scope and result

The platform now supports ten configured committee slots with one shared
submit → Project Head review → Facilitating Officer decision workflow. The
three historical committees keep their existing keys (`cfim`, `chear`, `cads`).
Seven additional slots are explicitly `DEMO / UNVERIFIED`:
`demo-cams`, `demo-caress`, `demo-cast`, `demo-ccape`, `demo-cdrrm`,
`demo-core`, `demo-csdg`.

This is **platform capability proven in guarded demo/UAT only**. It is not a
real council rollout. No production database, OAuth connection, email
recipient, external integration, commit, push, or deployment was used.

## Environment safeguard

Before migrations, seeding, tests, or browser work the app reported:

- `APP_ENV=testing`
- `DB_DATABASE=chs_uim_test`
- `DB_USERNAME=chs_test`
- MySQL session user `chs_test@localhost`
- Grants limited to the test schema (`chs_uim_test.*`); no grant on `chs_uim.*`
- `EXPLAIN UPDATE chs_uim.users ...` and `EXPLAIN INSERT INTO chs_uim.users ...`
  both failed with MySQL `1142` command denied.

The UAT server is started by `php scripts/uat.php serve` on
`127.0.0.1:8001`; it injects the test environment, database-session storage,
isolated file cache/storage, array mail, and the private `UAT_PASSWORD` from
`.env.uat`. The password is never written to source, output, or this report.

## Implementation summary

### New files

- `app/Services/CommitteeRegistry.php` — canonical lookup for configured
  committees. Fails closed for unknown, disabled, malformed, or demo-disabled
  keys. Exposes `all`, `keys`, `isKnown`, `entry`, `kind`, `abbr`, `name`,
  `label`, `isDemo`, `slot`, `directoryId`, `submissionEnabled`, `abbrMap`,
  `options`, `submissionEntries`.
- `config/committees.php` — rewritten with `operational` (three stable keys)
  and `demo` (seven explicitly synthetic slots), request kinds, slot numbers,
  public-directory presentation mappings, and `allow_demo`.
- `database/migrations/2026_10_24_000000_add_expires_at_to_user_committee_assignments_table.php`
  — additive nullable `expires_at` for time-bound assignments.
- `database/seeders/DemoCommitteeSeeder.php` — guarded, deterministic,
  idempotent fixtures for all ten committees.
- `tests/Feature/AllCommitteeActivationTest.php` — backend coverage for ten
  keys, workflow, isolation, authorities, expiry, and fail-closed behavior.
- `tests/browser/all-committee-workflow.mjs` — end-to-end browser proof for
  all ten committees plus responsive/admin readiness checks.

### Changed behavior

- `app/Services/CommitteeWorkflowAuthorities.php` now derives committees from
  `CommitteeRegistry` instead of a constant three-key list.
- `app/Services/CommitteeRequests.php`
  - submission availability uses the registry and rejects demo-disabled keys;
  - review completion and approval reassignment reject a reviewer acting as
    final approver or being reassigned as final approver;
  - reviewer dropdowns exclude expired or revoked assignments and positions
    other than Project Head.
- `app/Services/UimContent.php` and `DashboardMetrics` use the registry for
  known keys, options, labels, rosters, and analytics.
- Member/admin request controllers and profile/request controllers use the
  registry for committee options and labels.
- `StoreCommitteeRequest` validates the submitted committee through the
  registry and its configured `kind`.
- `User` and `UserCommitteeAssignment` treat a past `expires_at` as inactive;
  `committeeKeys`, position helpers, and secretariat checks respect expiry.
- `Admin\MemberAccountController` clears `expires_at` when an administrator
  explicitly reactivates an assignment, so an expired row can be restored.
- `Admin\CommitteeWorkflowAuthorityController` and its Blade view expose
  readiness for every registry committee: demo flag, slot, directory mapping,
  submission state, active roster count, reviewer/approver counts, and pending
  counts. Only a super admin can manage authorities.
- The member picker lists all submission-enabled committees with demo badges;
  the request form shows abbreviation/name and a `DEMO / UNVERIFIED` warning.
- The member layout switcher uses registry entries, so demo members can switch
  between their active demo committees.
- The member dashboard falls back to registry metadata for demo committees
  instead of showing an assigned demo member as `Unassigned`.
- `scripts/uat.php` seeds `UatTestSeeder` then `DemoCommitteeSeeder` and sets
  `UIM_ALLOW_DEMO_COMMITTEES=true` for the isolated UAT process.

### Two pre-existing PHPUnit failures repaired without weakening tests

- `MemberDashboardTest::test_dashboard_request_items_open_their_exact_authorized_detail_dialog`
  now passes because dashboard request rows render the exact
  `data-open-modal="committee-request-member-{id}"` trigger and include the
  existing authorized detail modal. No assertion was removed.
- `FrontendConventionsTest::test_header_search_peer_preserves_filter_state_without_a_second_request_pipeline`
  now passes because the app shell uses the exact selector expected by the
  contract, `document.querySelector('[data-page-search]')`. The behavior is
  equivalent for the single page-search source; no test was changed.

`tests/browser/portal-nav-smoke.mjs` had stale selectors unrelated to this
phase (`#q` on a page whose search input is `#admin-document-search`, and an
expectation that the admin dashboard has a section search). Those selectors
were corrected, the missing Enter submission was added, and the smoke now
passes. No application behavior was weakened.

## Hard-coded three-committee assumptions

Removed from operational code and replaced by the registry. Remaining
intentional limits:

- `resources/views/uim-alternative.blade.php:859` — the public marketing page
  still renders only the three real committees. Demo slots are intentionally
  not published.
- `app/Policies/CommitteeRequestPolicy.php` (`updateRemarks`) — CADS secretariat
  remarks remain CADS-only; this is an existing CADS-specific feature.
- Guest-facing request forms and tests (`GuestReviewTest`, `GuestDeliveryTest`,
  and `MemberAccountsTest`) remain limited to the three real committees; demo
  slots are internal-only.
- `tests/browser/lib/app-server.mjs:238` — the browser test helper whitelist
  accepts `cfim|chear|cads|demo-[a-z]+` so the all-ten harness can configure
  authorities for demo keys.
- `resources/views/components/app-shell.blade.php` — one-line search selector
  alignment described above; not committee-specific.

## Not changed

- No production data, real users, real documents, live OAuth, or real mail.
- No commit, push, tag, release, or deployment.
- No applied migration was edited.
- Existing CFIM/CHEAR/CADS keys and public directory IDs were preserved.
