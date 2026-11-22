# H5 authenticated browser/UAT — proposed bounded batch

## Status

**Named H5 automated acceptance CLOSED: U01–U18, 18 PASS / 0 FAIL.**
The final separately approved U17-only run passed 24 group assertions (36 with setup)
at `/tmp/opencode/h5-uat-contpijjatx0`; 17 earlier PASS results were preserved.
MariaDB compatibility remains 59 tests / 379 assertions PASS. See
[the execution report](h5-authenticated-uat-results.md) for provenance and manual/
provider/deployment limitations. The proposal below is historical, not permission
to rerun. H6 staging is next and separately gated; production remains NO-GO.

## Existing setup and blockers

- Installed Playwright **1.61.1**; Chromium binary present; `@axe-core/playwright`
  imports successfully. Node and npx are available. No browser launched.
- Repository convention is Node `.mjs` scripts importing Playwright directly, not
  a new Playwright Test/CLI framework. Reuse that convention and installed packages.
- `tests/browser/lib/app-server.mjs` provides owned-process teardown, private storage,
  synthetic audit-origin/file-cache configuration and browser helpers. **Its bootApp
  is MySQL-specific**; its default path can run `migrate:fresh`, and unified identity
  checks require MySQL 8 / server UUID. Do not run or weaken it for H5.
- Reusable scenarios: `uat-roles.mjs` (login/role/download boundaries),
  `document-workflow.mjs` (document stages/sharing/expiry/modals), `folder-dms.mjs`
  (scope/explicit grants/responsive Files), `all-committee-workflow.mjs` and
  `committee-requests.mjs` (submission/assignment/review/approval), and shared
  `lib/request-dialog.mjs` locators.
- These scripts are **not safe unchanged**: some expect old selectors, demo slots,
  old fixture authorities or bypass confirmations. `committee-workflow.mjs` is a
  synthetic `setContent` layout fixture, not authenticated workflow evidence.
- A small H5-only app/fixture entry and adapted scenario batch are still required;
  no command is advertised as ready yet. Keep all existing MySQL bootstrap guards.

Inspection-only limitations: a lookup for `app/Services/CommitteeRequestWorkflow.php`
found no such path; the plan instead uses the actual route/policy contracts. An initial
axe package-version query hit its package export restriction; direct axe import passed.
Neither event is an application/UAT failure. No app, Docker, SQL or browser tests ran.

## Exact proposed target and fixtures

- Reuse only retained container
  `4bdc3f4e422cd837556904ad9d42f2b3b3593c4dde5775fae189994921a5c3ec`, its H5-labelled
  network/volume, and MariaDB **127.0.0.1:3317**.
- Use existing migrated schema **`test_uim_h5_simple_phpunit`**; no new schema,
  migrations, PHPUnit, `migrate:fresh`, generic UAT seeder or table-wide truncation.
- Propose new synthetic account **`uim_h5_simple_browser`**, schema-local
  SELECT/INSERT/UPDATE/DELETE only, no global grants/DDL/GRANT OPTION. Create it only
  after approval, consuming the retained root-file credential internally in the exact
  container. Fail on an unexpected existing account; never print passwords or grants
  containing authentication material. Do not change the existing PHPUnit credentials.
- **11 synthetic application users**: one Admin (`role=admin, admin_role=adviser`),
  three distinct Project Heads, three assigned Committee Members and three distinct
  Facilitating Officers (one set per CFIM/CHEAR/CADS), plus one unassigned negative
  control. Use a unique run tag, synthetic emails and generated private passwords.
- Create active assignment/authority rows through the existing model/service
  contracts. Project Head submits to a different explicitly assigned active Member;
  the configured eligible FO is a third actor. Do not use legacy admin bypass as the
  normal approval path, or enable demo committees.
- Add only run-tagged fixtures needed for the batch: synthetic PDF bytes, workflow
  and request/grant rows, including separately labelled expired/revoked cases.
  Expired grant/assignment fixtures may set synthetic expiry timestamps in the past;
  do not change the system clock or represent these as observed wall-clock expiry.
- Serve only **127.0.0.1:8017**, refusing an occupied port; no reuse of MySQL/UAT 8001.
  App config must point only to the H5 database, with no `.env` read or fallback.
  Use new private storage/views/logs, persistent file sessions, file cache for step-up,
  a synthetic audit origin, local documents, array mail and no external delivery/OAuth.
  Enforce normal auth, policies, CSRF, proof and throttles; do not disable middleware.

## Fixed acceptance groups (one serial Chromium batch)

| ID | Required observation |
|---|---|
| U01 | Exact resource/schema/account/version/grants and running loopback/TCP preflight; only the owned HTTP server is reachable |
| U02 | Invalid local login rejected; anonymous protected routes redirect without data disclosure |
| U03 | All 11 synthetic accounts log in through the normal form; expected member/admin portal only |
| U04 | A second login invalidates the older session; logout prevents reuse of its protected session |
| U05 | Cross-portal denial, unassigned-user denial, and committee-scoped UI plus direct-route permission checks |
| U06 | For each of CFIM/CHEAR/CADS: real PDF upload, Project Head submission, assigned Member review, distinct FO approval |
| U07 | Unapproved documents cannot be shared; premature and wrong-stage workflow actions are denied |
| U08 | Cross-committee users cannot view/download private documents or transition another committee's records |
| U09 | Approved-document policy-checked download returns exactly the synthetic uploaded bytes and expected content type |
| U10 | CFIM-to-CHEAR access request/offer, owning-side decision and receiving acknowledgement through existing request/grant routes; approved grant enables download |
| U11 | Revoking that request-sourced grant removes recipient download access |
| U12 | An explicitly expired synthetic grant denies download without affecting unrelated active grants |
| U13 | Council Shared folder visibility requires an explicit grant; folder visibility never grants document bytes |
| U14 | For each of CFIM/CHEAR/CADS: Committee Request draft → Project Head submits → assigned Member completes review → configured distinct FO approves |
| U15 | Wrong reviewer, cross-committee actor, self/separation-of-duty violation and expired assignment cannot advance the workflow |
| U16 | Admin/Project Head/Member/FO representative pages at 320, 390, 768, 1024 and 1440px: navigation, Files controls, no page overflow or inaccessible actions |
| U17 | Modal open/close, nested confirmation Escape, focus trap/return, initial Cancel on sensitive actions, keyboard tabs and mobile filter/sheet interactions |
| U18 | Scoped axe checks on authenticated dashboard, Files and request/modal screens; keyboard labels/focus checks; unexpected page/console errors recorded |

Use current route-specific policy denial/concealment statuses, and verify no protected
state change or byte disclosure on denial. The scenario adaptation must pin these
expectations to owning controllers before execution, not accept arbitrary errors.
Real confirmations and actor proof remain enabled. No replay of uncertain uploads.
Use distinct browser contexts per identity and reuse their valid sessions; schedule
logins below the unchanged 10/minute IP limit rather than resetting counters.

Sharing here means the existing **request-sourced** grant workflow. Deferred new
direct-admin-share/A5 provisioning is excluded, not silently authorized by this batch.
No public contact/mail-delivery, real Google OAuth, demo-slot activation or unrelated
administrative provisioning is included.

## Evidence, stop conditions and acceptance limits

Write new owner-only evidence under `/tmp/opencode/h5-uat-*`: per-group case/assertion
counts, PASS/FAIL/BLOCKED, sanitized actual statuses, useful authenticated screenshots
and exact defects. Never capture passwords/proof fields, cookies, authorization tokens
or signed-link query strings. No raw HAR/storageState/trace export; block external
browser destinations. Preserve all MariaDB acceptance evidence unchanged.

On target/grant mismatch, collision, unexpected fixture state, uncertain write or first
genuine failure: stop without repair, reset or automatic retry; mark later groups NOT
RUN. Stop only the owned app processes/browser and exact H5 container. Retain the
volume/network, fixtures and all evidence; no disposal. Update CURRENT_CHECKPOINT and
the H5 report with actual results and unexecuted groups.

Passing this batch supports the named authenticated Chromium scenarios, not all H5
coverage by inference. Manual AT/touch/device/zoom and multi-engine checks not actually
performed remain explicitly open, as do Hostinger version/grants and deployment gates.

## One owner approval requested

Approve **one bounded 120-minute H5 browser/UAT preparation-and-execution window** for
this target and U01–U18 only: minimal H5-only bootstrap/scenario adaptation and focused
offline checks; verified container restart; internal creation of the one schema-local
browser account; run-tagged synthetic fixtures/users/authorities and expired/revoked
controls; isolated loopback app startup; one serial Chromium batch with scoped axe and
sanitized screenshots; final owned-process/container stop and retained evidence.

No migrations, PHPUnit, table-wide resets, resource recreation/deletion, MySQL QA,
Batch D, old H5 framework, production/Hostinger, real documents, commits, push or deploy.
Source/fixture preparation or preflight that exceeds this boundary or cannot safely
complete must be reported BLOCKED; approval is not permission to improvise broader work.
