# Test Results — Phase 0–1

All commands were run in the guarded test environment. No production data was
read or written. The UAT password and session cookie are not reproduced here.

## Environment proof

```text
APP_ENV=testing
DB_DATABASE=chs_uim_test
DB_USERNAME=chs_test
session_db=chs_uim_test
session_user=chs_test@localhost
```

`SHOW GRANTS` showed the normal `USAGE` grant plus DML/DDL grants only on
`chs_uim_test.*`. There was no grant on `chs_uim.*`. The raw grant line was
filtered/redacted because it contains a credential hash.

Write probes against the real schema were denied:

```text
EXPLAIN UPDATE chs_uim.users ...  -> SQLSTATE[42000] 1142 UPDATE command denied
EXPLAIN INSERT INTO chs_uim.users ... -> SQLSTATE[42000] 1142 INSERT command denied
```

## PHPUnit

```bash
vendor/bin/phpunit
```

Result: **567 tests, 565 passed, 0 failures, 2 skipped, 5,434 assertions,
exit 0, ~46.5 s**.

The two skips are the existing GD-extension-dependent image fixture tests in
`tests/Feature/PublishingTest.php` (source guards at approximately lines 121
and 253). They are skipped because the PHP GD extension is unavailable, not
because of this phase.

Focused all-committee suite:

```bash
vendor/bin/phpunit tests/Feature/AllCommitteeActivationTest.php
```

Result: **22 tests, 22 passed, 473 assertions, exit 0**.

Coverage includes all ten keys, submit/review/approve, creator separation,
reviewer/approver separation, revoked/expired assignments, multi-committee
switching, unknown/disabled keys, direct HTTP/object-ID probes, list/search/
attachment isolation, CSRF presence, demo seeder guard/idempotence, and admin
readiness labels.

## Browser tests

All browser runs used `BROWSER_DB_USERNAME=chs_test` and the guarded
`chs_uim_test` database.

```bash
BROWSER_DB_USERNAME=chs_test node tests/browser/all-committee-workflow.mjs
```

Result: **155 checks passed, exit 0**. The run exercised every committee:

- CFIM, CHEAR, CADS, CAMS, CARESS, CAST, CCAPE, CDRRM, CORE, CSDG;
- submit → claim review → complete review → approve → creator sees outcome;
- reviewer/approver separation and creator cannot decide own request;
- an outsider cannot see another committee's request/reference;
- demo badges and unverified warnings;
- picker links for all ten committees;
- admin readiness lists all ten and labels demo slots;
- no browser console errors;
- no horizontal overflow at **320, 390, 768, and 1440 px** for the member
  workspace, picker modal, and admin readiness page;
- keyboard open, Escape close, and focus restoration for the picker.

```bash
BROWSER_DB_USERNAME=chs_test node tests/browser/committee-request-details.mjs
```

Result: **366 checks passed, exit 0**, across member/reviewer/admin/approver
roles at 1280, 768, and 375 px, including modal tabs, Escape, focus restore,
backdrop close, attachment preview, private-record scoping, and the ten-committee
picker.

```bash
BROWSER_DB_USERNAME=chs_test node tests/browser/portal-nav-smoke.mjs
```

Result: **13 checks passed, exit 0** after repairing stale selectors in the
test itself (the current search input is `#admin-document-search`; the admin
dashboard intentionally has no section search). This was a test-only repair;
no application assertion was weakened.

## Guarded UAT smoke

The UAT app was served by `php scripts/uat.php serve` on
`127.0.0.1:8001`. The smoke script reads the private UAT password from
`.env.uat` but never prints it.

```bash
node qa-audit/uat-readiness-smoke.mjs
```

Result: **27 checks passed, exit 0**:

- super-admin readiness page lists all ten abbreviations and seven demo forms;
- demo slots labelled `DEMO / UNVERIFIED`;
- no console errors or horizontal overflow on the readiness page at 1280/375;
- demo member dashboard shows the active demo committee, not `Unassigned`;
- picker offers all ten committees;
- demo form shows the warning and has no overflow at 320, 390, 768, 1440 px.

UAT seed idempotence was verified by running `php scripts/uat.php seed` twice
against a freshly migrated test database:

```text
users=43 assignments=39 authorities=22 requests=3
```

Both runs exited 0 and the counts were unchanged.

## Static / build checks

```bash
vendor/bin/pint --dirty
npm run build
```

Result: Pint passed; Vite build passed (`vite v8.3.4`, ~505 ms output). No
frontend asset change was required for the feature, but the build was run as
the repository's large-change gate.

## Honest limits

- The two skipped GD tests were not converted to passes.
- No real email, OAuth, or external integration was exercised; UAT uses array
  mail and no live provider.
- No full WCAG certification was performed. Responsive/browser checks cover
  keyboard focus, Escape, overflow, and console errors, not every WCAG success
  criterion.
- The pre-existing DMS audit limitations (no folder hierarchy, document
  versions, or academic-year schema) are unchanged.
