# Final acceptance QA authorization request

**Updated 2 December 2026 for the Phase 10A follow-up correction · Identity `8d1f1d8bacb42bfeffd5bc4f31731784e1e7707ac848ae49084f1eb11bfe6152` was executed for the 10:24 focused run (291 tests / 2,807 assertions / 1 error / 22 failures). The current corrected source identity is recorded below and requires fresh owner review and explicit approval. No Phase 10A operation ran during this correction.**

Previous attempts and runs are historical only: `478259a7…` stopped at handoff validation; `69a1bf50…` stopped on `UAT_PASSWORD`; `24b04162…` stopped on `BROWSER_DB_HOST`; `96f7e6de…` ran 291 tests / 2,660 assertions with 8 errors and 46 failures; and `8d1f1d8…` ran at 10:24 with 291 tests / 2,807 assertions, 1 error and 22 failures. None authorizes the current source. Fresh owner review and explicit approval are required before any attempt. Historical identity `8de25552e52e14676e84d77830a393a3359b3354c73c6cf27f34fd05268b7de4` remains superseded.

## Prior run and current source identity

| Item | Value |
|---|---|
| HEAD | `1ca896a25db9331a47e040f4fb1e330db2c66cf4` (`main`; also `origin/main`) |
| Previous implementation commit | `ccdacf082191b3949fe5cce20dfa03eaf7fb00c1` |
| Last executed source identity | `8d1f1d8bacb42bfeffd5bc4f31731784e1e7707ac848ae49084f1eb11bfe6152` (2026-12-02 10:24; 291 tests / 2,807 assertions / 1 error / 22 failures) |
| Current source identity | `7ba2fe1bff3a61c9cd9c7702e890d1e9f1ed5d26e216c436f4a78066c79ce950` (1,061 entries; not approved for execution) |
| Source inventory | Manifest: `/tmp/opencode/uim-current-runtime-test-source-7ba2fe1bff3a61c9cd9c7702e890d1e9f1ed5d26e216c436f4a78066c79ce950.tsv`. `scripts/qa/phase10a-source-identity.py` vendors the established algorithm and inclusion rules; documentation, environment files, private storage, dependencies and generated output are excluded. |

The runner requires exactly one 64-hex identity argument. It recomputes the full inventory and refuses unless it matches the supplied identity, printing both hashes on mismatch. The approved hash is not stored in the repository or runner: the owner's approval is expressed by passing the exact hash on the command line. The runner keeps the exact 20-file selection, handoff checks, child allowlists and disposable-target safeguards unchanged. The historical H0 candidate anchor remains frozen at `f69316a64ae5096599c83a59be43a869008fc7bf` and is **not** this tree; do not run or modify it.

## Phase 10A runner boundary

The only implementation entry point is `scripts/qa/run-phase-10a-focused.sh`, invoked with the owner-approved source identity as its sole argument. It checks that identity before credential access, validates the private handoff's owner/mode and consumed documented fields without displaying their contents, verifies the expected local Docker container/network/volume/loopback publication, and runs the canonical read-only `scripts/qa/preflight.sh`. It invokes `scripts/qa/test-phpunit.sh` only after that preflight succeeds and passes only the exact 20 paths listed below. The guarded PHPUnit runner performs the single authorized `migrate:fresh` reset on `test_uim_qa3316_phpunit`; the runner does not retry. Fixture, synchronous queue, and diagnostics changes were validated only with synthetic fixtures and static checks.

After separate owner review and authorization of the current implementation identity, the invocation is:

```bash
/bin/bash scripts/qa/run-phase-10a-focused.sh <OWNER-APPROVED-SHA256>
```

The supplied value must be the exact source identity the owner approves. No approved identity is embedded in the repository or runner.

### Exact fixed PHPUnit files

1. `tests/Feature/PruneDocumentOrphansTest.php`
2. `tests/Feature/FolderZipAuthorizationTest.php`
3. `tests/Feature/PasswordRecoveryTest.php`
4. `tests/Feature/CommitteeRequestsTest.php`
5. `tests/Feature/CommitteeRequestDetailsTest.php`
6. `tests/Feature/CommitteeRequestManagementTest.php`
7. `tests/Feature/Phase3BWorkflowTest.php`
8. `tests/Feature/AllCommitteeActivationTest.php`
9. `tests/Feature/MemberAccountsTest.php`
10. `tests/Feature/GuestImportTest.php`
11. `tests/Feature/GuestDeliveryTest.php`
12. `tests/Feature/MemberEmailWorkflowTest.php`
13. `tests/Feature/ContactTest.php`
14. `tests/Feature/DocumentWorkflowTest.php`
15. `tests/Feature/RequestsTest.php`
16. `tests/Feature/RequestWorkspaceTest.php`
17. `tests/Feature/FolderDmsTest.php`
18. `tests/Feature/DocumentFulfillmentTest.php`
19. `tests/Feature/SingleSessionTest.php`
20. `tests/Feature/NotificationPrivacyTest.php`

Phase 10A reads only the following 14 handoff fields: `APP_ENV`, `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `UIM_QA_EXPECTED_PORT`, `UIM_QA_CONTAINER`, `UIM_QA_VOLUME`, `UIM_QA_NETWORK`, `UIM_QA_IMAGE`, `UIM_QA_SERVER_UUID`, `UIM_QA_MYSQL_VERSION`, `UIM_QA_PHPUNIT_DB`, `UIM_QA_PHPUNIT_USERNAME`, and `UIM_QA_PHPUNIT_PASSWORD`. Every other field is ignored, including the optional UAT pair, all browser DB fields, and all browser-write fields. A duplicate consumed field is accepted only when identical to the earlier value; conflicting duplicates fail. Duplicates of ignored fields are ignored. The runner does not source the handoff. It launches canonical preflight and the PHPUnit runner using separate explicit `env -i` allowlists; no other parent-shell or handoff variable reaches those processes. The exact 20-file PHPUnit selection and one guarded reset remain unchanged.

Correction validation uses shell syntax checks, isolated synthetic regression tests, exact selection comparison, source-inventory comparison and `git diff --check` only. No real handoff or credential value is accessed, sourced, or inspected during this correction; no Docker inspection, Phase 10A preflight, database operation, migration, reset, or PHPUnit run is authorized. The corrected identity is not approved: fresh owner review and explicit approval are required before another execution attempt.

This scope does **not** authorize broad PHPUnit, browser testing, Batch D, H0 sanitization, live mail/queue or recovery testing, Hostinger, deployment, or production operations. The older broader text below is retained as historical reference only and is not current authorization.

## Historical request details (reference only; no current authority)

The following legacy request text is preserved for context. It does not expand or replace the current Phase 10A scope above.

### Historical acceptance-gate notes

The prior request described these additional gates; none is authorized by the current Phase 10A scope. Release remains NO-GO:

- **H0 (BLOCKED, OUT OF SCOPE):** the retained run's 27 failures and 2 errors remain unattributed. No H0 sanitizer, tool, export or private-evidence access is authorized by this request. They cannot be classified as defects until a separately reviewed exact offline tool and separate owner approval exist.
- **DB/Feature and migrations:** no acceptance on the target MariaDB version; migration/constraint behavior is unverified.
- **Authenticated browser/UAT:** no account-backed role/workflow run on this source.
- **Queue worker and mail:** no live database-queue worker, delivery/failure or recovery acceptance; production SMTP remains disabled.
- **Hostinger:** H1 account evidence (web PHP, SSH/CLI PHP, Composer runtime, extensions, MariaDB) and H6 staging acceptance are unverified.
- **Owner decisions:** legacy guest-delivery cutoff, archived personal-folder restoration, Google Forms/HMAC retirement, and email-verification enforcement remain undecided.

## H0 status — blocked and out of scope

H0 sanitization is **not** part of this authorization. No sanitizer command or tool is approved, and no H0 output filename is authorized here. The retained run's 27 failures and 2 errors remain unattributed and must not be classified as defects.

Do not access, open, process, copy or sanitize private H0 evidence under this request. Preserve `docs/H0_FAILURE_TRIAGE.md` as historical guidance only; its earlier procedure and filename grant no authority. Any future H0 work requires a separately reviewed, exact offline tool, a defined input/output scope and separate owner approval.

## Exact target and isolation

Use only the existing QA MySQL instance **after fresh read-only preflight**:

| Purpose | Exact expected target |
|---|---|
| Host/port | `127.0.0.1:3316` only |
| Container | `uim-mysql-qa-3316-20261111` |
| MySQL | `8.0.45`, image digest from private handoff |
| PHPUnit schema/account | `test_uim_qa3316_phpunit` / `uim_qa_phpunit@%` |
| Browser-write schema/account | `test_uim_qa3316_browser_write` / `uim_qa_browser_write@%` |
| Server UUID | Must match the independently re-observed value in the private handoff; do not copy it into chat or this document. |

These are expected values from dated documentation, not current observations. Current container liveness, port, image, UUID, schema inventory, `CURRENT_USER()`, configuration cache and grants have not been checked here. If any check differs or is unavailable, stop before database effects. Do not provision, restart, recreate, reuse another target, or dispose resources.

### Environment handoff and preflight

Use the canonical private credential procedure in `docs/QA_UNIFIED_ENVIRONMENT.md`, especially the PHPUnit recipe around lines 106–124 and the preflight recipe around lines 244–267. Credentials must be loaded privately and must never be printed, copied into reports, pasted into chat, or committed. No operator improvisation of missing environment values is permitted.

The exact read-only preflight command is:

```bash
(
set -a; . "$HOME/.local/share/uim-qa/uim-mysql-qa-3316-20261111/credentials.env"; set +a
export UIM_QA_ROLE=phpunit UIM_QA_PORT="$DB_PORT"
export UIM_QA_EXPECTED_CURRENT_USER="${UIM_QA_PHPUNIT_USERNAME}@%"
export DB_DATABASE="$UIM_QA_PHPUNIT_DB" DB_USERNAME="$UIM_QA_PHPUNIT_USERNAME" DB_PASSWORD="$UIM_QA_PHPUNIT_PASSWORD"
export UIM_TEST_DISPOSABLE_DB="$DB_DATABASE"
scripts/qa/preflight.sh
)
```

It must print `UIM QA preflight passed (secrets omitted).` The private handoff supplies the server UUID, MySQL version, exact schema/account identifiers and passwords. If any required value is absent, stop; do not invent or substitute one.

Required PHPUnit environment and safeguards:

- `UIM_UNIFIED_QA=1`, `UIM_QA_ROLE=phpunit`, `UIM_QA_ALLOW_MIGRATIONS=1`, `UIM_QA_ALLOW_TESTS=1`.
- `UIM_QA_PORT` and `UIM_QA_EXPECTED_PORT` must both be `3316`; `DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_PORT=3316`.
- `DB_DATABASE` and `UIM_QA_PHPUNIT_DB` must both be `test_uim_qa3316_phpunit`; `DB_USERNAME` and `UIM_QA_PHPUNIT_USERNAME` must both be `uim_qa_phpunit`; `DB_PASSWORD` and `UIM_QA_PHPUNIT_PASSWORD` come from the private handoff.
- `UIM_TEST_DISPOSABLE_DB` must equal that schema; `UIM_QA_EXPECTED_CURRENT_USER` must be `uim_qa_phpunit@%`; `UIM_QA_SERVER_UUID` and `UIM_QA_MYSQL_VERSION=8.0.45` must match a fresh observation from the handoff.
- Export a temporary `APP_KEY`; set `MAIL_MAILER=array`, `QUEUE_CONNECTION=sync` and `UIM_EMAIL_NOTIFICATIONS_ENABLED=false` except where an explicit synthetic test enables its own fake/array case. Tests that exercise the database queue select it explicitly.
- Do not allow `DATABASE_URL`, `DB_URL`, `DB_SOCKET`, `APP_CONFIG_CACHE`, cached configuration, a non-loopback endpoint or an extra visible schema.

Required browser-write environment and safeguards:

- `UIM_UNIFIED_QA=1`, `UIM_QA_ROLE=browser-write`, `UIM_QA_ALLOW_BROWSER_RESET=1` for browser scripts, and `UIM_QA_ALLOW_BROWSER_FIXTURES=1`.
- Preparation additionally requires `UIM_QA_ALLOW_BROWSER_WRITE_RESET=1`, `UIM_QA_ALLOW_BROWSER_WRITE_SEED=1` and `UIM_QA_ALLOW_BROWSER_WRITE_MIGRATION=1`.
- `DB_DATABASE`, `BROWSER_DB_DATABASE` and `UIM_QA_BROWSER_WRITE_DB` must all be `test_uim_qa3316_browser_write`; `DB_USERNAME`, `BROWSER_DB_USERNAME` and `UIM_QA_BROWSER_WRITE_USERNAME` must all be `uim_qa_browser_write`; the matching password comes from the private handoff.
- `DB_HOST`/`BROWSER_DB_HOST` must be `127.0.0.1`; `DB_PORT`/`BROWSER_DB_PORT`/`UIM_QA_PORT`/`UIM_QA_EXPECTED_PORT` must be `3316`.
- `UIM_TEST_DISPOSABLE_DB` must equal the browser-write schema; `UIM_QA_EXPECTED_CURRENT_USER` must be `uim_qa_browser_write@%`; the server UUID and MySQL version must match the fresh handoff observation.
- `UIM_QA_SECRET_DIR` must be the private QA secret directory; `UAT_PASSWORD` and `UIM_QA_SEED_PASSWORD` must match the owner-provided private value. Do not put either into arguments, reports or shell history.

### Grants and configuration

Each role account must have exactly global `USAGE ON *.*` and `ALL PRIVILEGES` on its own disposable schema only. No extra/global grant, `GRANT OPTION`, URL/socket override, cached configuration or additional non-system schema visible to the account is accepted. `scripts/qa/preflight.sh` now checks `SHOW GRANTS FOR CURRENT_USER()` against that exact two-row shape **before** a runner reset. Pure guards: `tests/Unit/QaPreflightGrantContractTest.php` and `tests/browser/qa-preflight-grants.test.mjs`.

The PHPUnit runner obtains the shared instance lock and per-schema exclusive nonblocking lock, repeats preflight, then runs `migrate:fresh` and folder-root preparation only on `test_uim_qa3316_phpunit`. Each invocation resets that same disposable schema. It creates/removes only its own temporary UAT storage; it does not drop the schema, container, volume or network.

The browser-write preparation may reset/migrate/seed only `test_uim_qa3316_browser_write`, once, using `scripts/qa/prepare-browser-write.sh`. Browser scripts run only through `scripts/qa/test-browser.sh`, one exact repository script per invocation; no direct harness boot or persistent-browser schema reset.

### Historical PHPUnit-selection note

The original request listed the same 20 paths below and directed manual invocation through `scripts/qa/test-phpunit.sh`. That invocation is superseded; use only the no-argument Phase 10A runner after the separate implementation approval described above.

```text
tests/Feature/PruneDocumentOrphansTest.php
tests/Feature/FolderZipAuthorizationTest.php
tests/Feature/PasswordRecoveryTest.php
tests/Feature/CommitteeRequestsTest.php
tests/Feature/CommitteeRequestDetailsTest.php
tests/Feature/CommitteeRequestManagementTest.php
tests/Feature/Phase3BWorkflowTest.php
tests/Feature/AllCommitteeActivationTest.php
tests/Feature/MemberAccountsTest.php
tests/Feature/GuestImportTest.php
tests/Feature/GuestDeliveryTest.php
tests/Feature/MemberEmailWorkflowTest.php
tests/Feature/ContactTest.php
tests/Feature/DocumentWorkflowTest.php
tests/Feature/RequestsTest.php
tests/Feature/RequestWorkspaceTest.php
tests/Feature/FolderDmsTest.php
tests/Feature/DocumentFulfillmentTest.php
tests/Feature/SingleSessionTest.php
tests/Feature/NotificationPrivacyTest.php
```

`GuestImportTest.php` and `GuestDeliveryTest.php` create synthetic guest records, import receipts and delivery attempts only inside the disposable `test_uim_qa3316_phpunit` schema. This is an explicit test-fixture exception to the production policy: it does not authorize new production guest imports, guest actors, public anonymous requests or any production guest-policy change. Do not remove or weaken those tests.

If focused acceptance passes, the same approval may cover the complete `tests/Unit` directory and every `tests/Feature/*.php` file **except** `tests/Feature/BatchDProtectedActionsTest.php`, passed as explicit file paths. Construct the exact pinned-tree feature list in the operator shell:

```bash
feature_files=()
for file in tests/Feature/*.php; do
  [[ "$file" == "tests/Feature/BatchDProtectedActionsTest.php" ]] || feature_files+=("$file")
done
scripts/qa/test-phpunit.sh tests/Unit "${feature_files[@]}"
```

Never call `scripts/qa/test-phpunit.sh` without file or directory arguments. Its no-argument default is the whole `tests/Feature` tree, including `BatchDProtectedActionsTest.php`, and is not approved. Always pass the exact focused list or the explicit broad list above.

Focused PHPUnit and broad PHPUnit each independently invoke the runner and reset `test_uim_qa3316_phpunit`; these are **two separate resets**, not one. Stop on the first unexpected result; do not auto-retry, repair collisions, change expectations, or proceed after source changes under the same digest.

The prepared 51-case Batch D file remains outside that broad selection. It is optional and requires its own separate owner approval. `scripts/qa/qa3316-batch-d-functional.py` uses `test_uim_qa3316_phpunit`; its functional mode invokes the guarded PHPUnit runner and resets that same schema with `migrate:fresh`. Batch D is separated from this authorization by its own approval record and source fingerprint, not by a separate per-case schema. It may run only through the exact owner launcher after independent review and a fresh interactive source-pinned approval:

```bash
/usr/bin/python3 -I scripts/qa/qa3316-batch-d-functional.py approve
/usr/bin/python3 -I scripts/qa/qa3316-batch-d-functional.py functional
```

Do not reuse, delete or alter an existing Batch D approval record. The only permitted creation is the interactive `approve` command under separate owner approval. Do not run its context or session modes. The H0-launch mode has been removed from this launcher; it must not read or run the frozen candidate. Batch D functional mode is not witness/custody or append-only acceptance.

## Browser/UAT selection

On the fresh-preflighted browser-write schema, prepare once through the locked runner with `UIM_QA_ROLE=browser-write`, `UIM_UNIFIED_QA=1`, `UIM_QA_ALLOW_BROWSER_WRITE_RESET=1`, `UIM_QA_ALLOW_BROWSER_WRITE_SEED=1`, `UIM_QA_ALLOW_BROWSER_WRITE_MIGRATION=1`, and `UIM_QA_ALLOW_BROWSER_FIXTURES=1`. This is **one** reset/migrate/seed of `test_uim_qa3316_browser_write`; it does not reset the PHPUnit schema. Seed only synthetic UAT fixtures. Preserve the database after execution; no cleanup/disposal.

Run each exact script through `scripts/qa/test-browser.sh` with `UIM_QA_ROLE=browser-write`, `UIM_UNIFIED_QA=1`, `UIM_QA_ALLOW_BROWSER_RESET=1` and the matching browser-write database/account environment, stopping on the first unexpected result. These browser scripts do not reset the schema; preparation is the only browser-write reset.

```text
tests/browser/uat-roles.mjs
tests/browser/all-committee-workflow.mjs
tests/browser/committee-requests.mjs --a1-workspace-only
tests/browser/committee-request-details.mjs
tests/browser/document-workflow.mjs
tests/browser/folder-dms.mjs
tests/browser/responsive-layout.mjs
tests/browser/accessibility-responsive.mjs
tests/browser/contact-flow.mjs
```

`scripts/qa/test-browser.sh` itself accepts any `tests/browser/*.mjs` path; only the nine scripts above are authorized. One script per invocation; do not add suites or files.

The legacy `guest-requests.mjs` script is expressly excluded: it seeds guest identities, posts signed anonymous imports, and asserts public no-login request functionality, contradicting the current requirement that internal request actors have accounts and no guest functionality be reintroduced. The selected `GuestImportTest.php` and `GuestDeliveryTest.php` create synthetic guest records and delivery attempts only inside the disposable PHPUnit schema, as stated above; that is not authorization for guest creation or guest actors in production. The all-committee script requires persisted explicit completion after FO approval. `MAIL_MAILER=array`; member email remains disabled by default, except explicit synthetic test cases. No real email, production DB, provider, OAuth, service, or deployment operation is approved. Save sanitized logs/screenshots only under `/tmp/opencode/UIM-FA-20261202-01/` (mode 700, create only if absent). Never include credentials, passwords, tokens, cookies, private paths, request bodies or SQL bindings.

## Historical copy-paste authorization template — superseded

The following older template is not current authorization. Do not use it to expand
the current Phase 10A scope.

```text
I authorize the following bounded actions for this exact source identity:
SHA-256 <OWNER-APPROVED-SHA256>
Manifest: <current manifest path>
Reproducer: scripts/qa/phase10a-source-identity.py

TARGETS (fresh read-only identity/grant preflight required; stop on any mismatch):
- MySQL 8.0.45, 127.0.0.1:3316, container uim-mysql-qa-3316-20261111.
- PHPUnit: test_uim_qa3316_phpunit, account uim_qa_phpunit@%.
- Browser-write: test_uim_qa3316_browser_write, account uim_qa_browser_write@%.
- The private-handoff server UUID/image must match a fresh observation. Do not
  paste UUID, passwords, or handoff contents into chat.
- SHOW GRANTS must be exactly global USAGE plus ALL PRIVILEGES on that role's own
  schema. Reject global/extraneous grants, URL/socket overrides, cached config,
  extra visible schemas, wrong CURRENT_USER(), or non-loopback endpoints.
- Use shared instance lock plus exclusive nonblocking schema lock; invoke only
  scripts/qa/test-phpunit.sh, scripts/qa/prepare-browser-write.sh, and
  scripts/qa/test-browser.sh. No direct PHPUnit, Artisan, bootApp, or unguarded runner.
- Load credentials privately per docs/QA_UNIFIED_ENVIRONMENT.md, including its exact
  preflight command. Never print/copy credentials or improvise missing values; stop
  on source-identity or database identity/grant mismatch before any reset.

PHPUNIT exact focused-first selection:
tests/Feature/PruneDocumentOrphansTest.php
tests/Feature/FolderZipAuthorizationTest.php
tests/Feature/PasswordRecoveryTest.php
tests/Feature/CommitteeRequestsTest.php
tests/Feature/CommitteeRequestDetailsTest.php
tests/Feature/CommitteeRequestManagementTest.php
tests/Feature/Phase3BWorkflowTest.php
tests/Feature/AllCommitteeActivationTest.php
tests/Feature/MemberAccountsTest.php
tests/Feature/GuestImportTest.php
tests/Feature/GuestDeliveryTest.php
tests/Feature/MemberEmailWorkflowTest.php
tests/Feature/ContactTest.php
tests/Feature/DocumentWorkflowTest.php
tests/Feature/RequestsTest.php
tests/Feature/RequestWorkspaceTest.php
tests/Feature/FolderDmsTest.php
tests/Feature/DocumentFulfillmentTest.php
tests/Feature/SingleSessionTest.php
tests/Feature/NotificationPrivacyTest.php
If this focused selection passes, I also authorize tests/Unit and every current
tests/Feature/*.php path except tests/Feature/BatchDProtectedActionsTest.php,
passed as explicit file paths; the fixed 20-file selection remains pinned in the
runner, while the supplied source identity binds the complete included source tree.
GuestImportTest.php and GuestDeliveryTest.php may create synthetic guest records,
receipts and delivery attempts only inside test_uim_qa3316_phpunit; this is a
test-fixture exception, not authorization for production guest imports or actors.
Each scripts/qa/test-phpunit.sh invocation may migrate:fresh/reset only
test_uim_qa3316_phpunit; focused and broad are two separate resets. No no-argument
invocation is authorized. No schema drop/disposal or migration-down.

BATCH D: I separately authorize only the exact 51-case
tests/Feature/BatchDProtectedActionsTest.php functional mode through
scripts/qa/qa3316-batch-d-functional.py, after fresh independent review and its
interactive source-pinned approval succeed. Functional mode uses
test_uim_qa3316_phpunit, invokes the guarded PHPUnit runner and resets that schema
with migrate:fresh. Separation is by its own approval record/source fingerprint,
not a separate per-case schema. This is optional and does not authorize legacy D-1,
witness/custody/E1-E3, append-only claims, context/session modes, or reuse/deletion/
alteration of an existing approval record. Creation is only through its interactive
approve command under this separate approval.

BROWSER: I authorize one reset/migration/seed of only test_uim_qa3316_browser_write
through scripts/qa/prepare-browser-write.sh with UIM_QA_ROLE=browser-write,
UIM_UNIFIED_QA=1 and the four preparation allow-flags. Then I authorize only these
exact nine scripts through scripts/qa/test-browser.sh with UIM_QA_ROLE=browser-write,
UIM_UNIFIED_QA=1, UIM_QA_ALLOW_BROWSER_RESET=1 and matching browser-write DB env,
one script per invocation, stopping on the first unexpected result:
tests/browser/uat-roles.mjs
tests/browser/all-committee-workflow.mjs
tests/browser/committee-requests.mjs --a1-workspace-only
tests/browser/committee-request-details.mjs
tests/browser/document-workflow.mjs
tests/browser/folder-dms.mjs
tests/browser/responsive-layout.mjs
tests/browser/accessibility-responsive.mjs
tests/browser/contact-flow.mjs
test-browser.sh itself accepts any tests/browser/*.mjs; only the nine above are
approved. Browser scripts do not reset; preparation is the only browser-write reset.
Seed only synthetic UAT account fixtures; internal workflow actors must authenticate
with accounts. In this browser/UAT phase, do not exercise guest imports, public
anonymous request creation, or create guest actors; the only synthetic guest
fixtures are the two PHPUnit tests named above inside test_uim_qa3316_phpunit.
No persistent browser or protected schema.

MAIL/CONFIG/EVIDENCE: MAIL_MAILER=array; QUEUE_CONNECTION=database for the
PHPUnit worker case; UIM_EMAIL_NOTIFICATIONS_ENABLED=false by default, with only
the explicit tests enabling their fake/array cases. No SMTP/provider calls, live
queue worker, or mail failure/recovery acceptance.
Sanitized logs/counts/screenshots only in /tmp/opencode/UIM-FA-20261202-01/
(mode 700, create only if absent). Record identity, selection, preflight, exact
counts/failures/errors/skips and exit status. Do not record secrets, request bodies,
SQL bindings, cookies, private paths or generated passwords.

No cleanup apply, historical data deletion, H0 candidate read/run, H0 evidence
access/processing, QA resource disposal, production DB, real email, provider access,
Hostinger H1/H6, deployment, commit, push or production activity. Preserve the
private handoff and all QA resources. Stop on changed source identity, preflight
mismatch or first unexpected failure; no automatic retry.

PRODUCT DECISIONS (not runtime-operation authority):
- I confirm all users conducting internal requests must have accounts. No new
  anonymous/guest operational requests, guest actor fixtures, or guest imports
  are accepted in production workflows. The synthetic GuestImportTest.php and
  GuestDeliveryTest.php fixtures authorized above exist only in the disposable
  PHPUnit schema and are not a production-policy exception. Preserve historical
  records/capabilities while their disposition is decided; do not delete them or
  turn legacy intake back on.
- Archived personal-folder restore: [APPROVE narrowly owner-only restore only
  under active valid parent, ownership, permission and sibling-conflict checks /
  KEEP restore unavailable and fail closed]. No visibility/grant expansion.
- Email-verification enforcement: [REQUIRE a verified email for authenticated
  member portal access / KEEP current ungated access]. Verification exists, but no
  member route currently applies the `verified` middleware. This is a policy
  decision, not a QA operation.
- External Google Forms/HMAC sender retirement and disposition of existing guest
  delivery/receipt obligations: [APPROVE cutoff only after an owner-reviewed
  open-obligation inventory and external shutdown evidence / HOLD]. This does
  not authorize provider access or deleting/revoking historical capabilities.
- Destructive storage maintenance remains report-only; this block does not grant
  deletion/apply approval.
```

This request grants no authority until the owner explicitly accepts it. This corrected source has **not** been accepted; the prior acceptance of `8de25552…` is historical only. The recorded target may be stopped or drifted; if so, stop and prepare an amended exact request rather than replacing or recreating it. Do not paste credential values or private handoff contents into chat.
