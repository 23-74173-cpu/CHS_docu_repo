# Final acceptance QA authorization request

**Prepared 1 December 2026 · NOT an approval · No QA operation has been run.**

This is one consolidated request for the synthetic acceptance scope below. Historical approvals and this document do not authorize execution. The source digest expires on any runtime/test/config/asset/QA-runner change.

## Source identity to approve

| Item | Value |
|---|---|
| HEAD | `f69316a64ae5096599c83a59be43a869008fc7bf` |
| First-party runtime/test/CI source SHA-256 | `2da7de528f1f74bd53711e59a0197b6db4ac686d9572164719d3311c27592e26` |
| Manifest | `/tmp/opencode/uim-current-runtime-test-source-2da7de528f1f74bd53711e59a0197b6db4ac686d9572164719d3311c27592e26.tsv` |
| Inventory tool | `/tmp/opencode/uim-source-inventory.py`, SHA-256 `a43113128ba9213ec4aed3d14ca8ab802cfe8aeefeff845ef7ee59eb9daa0035` |
| Scope | 1,063 sorted path/kind/status/content-hash entries across first-party runtime, tests, config, assets and `.github/workflows`. `.env*`, private storage, dumps, `vendor`, `node_modules`, build/cache outputs, docs and artifacts are excluded. |

At preparation, the current tree had 422 status entries (223 tracked diffs, 199 untracked), zero staged. HEAD equals the H0 anchor, but the working tree is not the H0 candidate. Recompute the inventory immediately before testing and stop if its identity differs. Keep the tree read-only during the run window.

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

### Grants and configuration

Each role account must have exactly global `USAGE ON *.*` and `ALL PRIVILEGES` on its own disposable schema only. No extra/global grant, `GRANT OPTION`, URL/socket override, cached configuration or additional non-system schema visible to the account is accepted. `scripts/qa/preflight.sh` now checks `SHOW GRANTS FOR CURRENT_USER()` against that exact two-row shape **before** a runner reset. Pure guards: `tests/Unit/QaPreflightGrantContractTest.php` and `tests/browser/qa-preflight-grants.test.mjs`.

The PHPUnit runner obtains the shared instance lock and per-schema exclusive nonblocking lock, repeats preflight, then runs `migrate:fresh` and folder-root preparation only on `test_uim_qa3316_phpunit`. Each invocation resets that same disposable schema. It creates/removes only its own temporary UAT storage; it does not drop the schema, container, volume or network.

The browser-write preparation may reset/migrate/seed only `test_uim_qa3316_browser_write`, once, using `scripts/qa/prepare-browser-write.sh`. Browser scripts run only through `scripts/qa/test-browser.sh`, one exact repository script per invocation; no direct harness boot or persistent-browser schema reset.

## PHPUnit selection

Run these focused critical regressions first through `scripts/qa/test-phpunit.sh`:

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

If focused acceptance passes, the same approval may cover the complete `tests/Unit` directory and every `tests/Feature/*.php` file **except** `tests/Feature/BatchDProtectedActionsTest.php`, passed as explicit file paths. Construct the exact pinned-tree feature list in the operator shell:

```bash
feature_files=()
for file in tests/Feature/*.php; do
  [[ "$file" == "tests/Feature/BatchDProtectedActionsTest.php" ]] || feature_files+=("$file")
done
scripts/qa/test-phpunit.sh "${feature_files[@]}"
```

Each invocation resets only the PHPUnit disposable schema. Stop on the first unexpected result; do not auto-retry, repair collisions, change expectations, or proceed after source changes under the same digest.

The prepared 51-case Batch D file remains outside that broad selection. It may run only through the exact owner launcher after independent review and a fresh interactive source-pinned approval:

```bash
/usr/bin/python3 -I scripts/qa/qa3316-batch-d-functional.py approve
/usr/bin/python3 -I scripts/qa/qa3316-batch-d-functional.py functional
```

The H0-launch mode has been removed from this launcher; it must not read or run the frozen candidate. Batch D functional mode is not witness/custody or append-only acceptance.

## Browser/UAT selection

On the fresh-preflighted browser-write schema, prepare once through the locked runner with `UIM_QA_ALLOW_BROWSER_WRITE_RESET=1`, `UIM_QA_ALLOW_BROWSER_WRITE_SEED=1`, `UIM_QA_ALLOW_BROWSER_WRITE_MIGRATION=1`, and `UIM_QA_ALLOW_BROWSER_FIXTURES=1`. Seed only synthetic UAT fixtures. Preserve the database after execution; no cleanup/disposal.

Run each exact script through `scripts/qa/test-browser.sh`, stopping on the first unexpected result:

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

The legacy `guest-requests.mjs` script is expressly excluded: it seeds guest identities, posts signed anonymous imports, and asserts public no-login request functionality, contradicting the current requirement that internal request actors have accounts and no guest functionality be reintroduced. The selected `GuestImportTest.php` verifies the closed-by-default intake gate; it does not authorize guest creation. The all-committee script requires persisted explicit completion after FO approval. `MAIL_MAILER=array`; member email remains disabled by default, except explicit synthetic test cases. No real email, production DB, provider, OAuth, service, or deployment operation is approved. Save sanitized logs/screenshots only under `/tmp/opencode/UIM-FA-20261201-01/` (mode 700, create only if absent). Never include credentials, passwords, tokens, cookies, private paths, request bodies or SQL bindings.

## Copy-paste owner authorization

```text
I authorize the following bounded actions for this exact source identity:
SHA-256 2da7de528f1f74bd53711e59a0197b6db4ac686d9572164719d3311c27592e26
Manifest: /tmp/opencode/uim-current-runtime-test-source-2da7de528f1f74bd53711e59a0197b6db4ac686d9572164719d3311c27592e26.tsv
Reproducer: /tmp/opencode/uim-source-inventory.py (SHA-256 a43113128ba9213ec4aed3d14ca8ab802cfe8aeefeff845ef7ee59eb9daa0035)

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
passed as explicit file paths; the pinned source identity fixes the file set.
Each scripts/qa/test-phpunit.sh invocation may migrate:fresh/reset only
test_uim_qa3316_phpunit. No schema drop/disposal or migration-down.

BATCH D: I separately authorize only the exact 51-case
tests/Feature/BatchDProtectedActionsTest.php functional mode through
scripts/qa/qa3316-batch-d-functional.py, after fresh independent review and its
interactive source-pinned approval succeed. This does not authorize legacy D-1,
witness/custody/E1-E3, or append-only claims.

BROWSER: I authorize one reset/migration/seed of only test_uim_qa3316_browser_write
through scripts/qa/prepare-browser-write.sh, then each of these exact scripts
through scripts/qa/test-browser.sh, stopping on the first unexpected result:
tests/browser/uat-roles.mjs
tests/browser/all-committee-workflow.mjs
tests/browser/committee-requests.mjs --a1-workspace-only
tests/browser/committee-request-details.mjs
tests/browser/document-workflow.mjs
tests/browser/folder-dms.mjs
tests/browser/responsive-layout.mjs
tests/browser/accessibility-responsive.mjs
tests/browser/contact-flow.mjs
Seed only synthetic UAT account fixtures; internal workflow actors must authenticate with accounts. Do not exercise guest imports, public anonymous request creation, or create guest actors. No persistent browser or protected schema.

MAIL/CONFIG/EVIDENCE: MAIL_MAILER=array; QUEUE_CONNECTION=database for the
PHPUnit worker case; UIM_EMAIL_NOTIFICATIONS_ENABLED=false by default, with only
the explicit tests enabling their fake/array cases. No SMTP/provider calls.
Sanitized logs/counts/screenshots only in /tmp/opencode/UIM-FA-20261201-01/
(mode 700, create only if absent). Record identity, selection, preflight, exact
counts/failures/errors/skips and exit status. Do not record secrets, request bodies,
SQL bindings, cookies, private paths or generated passwords.

No cleanup apply, historical data deletion, H0 candidate read/run, QA resource
disposal, production DB, real email, provider access, commit, push or deployment.
Preserve the private handoff and all QA resources. Stop on changed source identity,
preflight mismatch or first unexpected failure; no automatic retry.

H0 EVIDENCE (offline only): I separately authorize an offline, read-only sanitizer
to process only the already-retained H0 run's private PHPUnit text/JUnit outputs.
The operator may identify the exact run folder using already-recorded nonsecret
metadata, but must not inspect credentials, handoffs, environment files, private
storage, database files, or any file in the frozen H0 candidate. Do not run PHP,
PHPUnit, Artisan, migrations, a container or a browser. Export exactly the 27
failure and 2 error test/data-set identities, assertion/status counts, exception
classes, redacted messages and repository-relative first-party stack locations.
Strip credentials, emails, tokens, cookies, SQL/bindings, signed URLs, private
paths, request/response dumps and fixture values; reconcile the 29 outcomes to
the aggregate before attribution. Write only
/tmp/opencode/UIM-H0-SANITIZED-20261201-01.md if absent; preserve raw evidence
unchanged and keep the sanitized result outside Git. This does not authorize an
H0 rerun or the frozen-candidate source guard.

PRODUCT DECISIONS (not runtime-operation authority):
- I confirm all users conducting internal requests must have accounts. No new
  anonymous/guest operational requests, guest actor fixtures, or guest imports
  are accepted. Preserve historical records/capabilities while their disposition
  is decided; do not delete them or turn legacy intake back on.
- Archived personal-folder restore: [APPROVE narrowly owner-only restore only
  under active valid parent, ownership, permission and sibling-conflict checks /
  KEEP restore unavailable and fail closed]. No visibility/grant expansion.
- External Google Forms/HMAC sender retirement and disposition of existing guest
  delivery/receipt obligations: [APPROVE cutoff only after an owner-reviewed
  open-obligation inventory and external shutdown evidence / HOLD]. This does
  not authorize provider access or deleting/revoking historical capabilities.
- Destructive storage maintenance remains report-only; this block does not grant
  deletion/apply approval.
```

This request grants no authority until the owner explicitly accepts it. The recorded target may be stopped or drifted; if so, stop and prepare an amended exact request rather than replacing or recreating it. Do not paste credential values or private handoff contents into chat.
