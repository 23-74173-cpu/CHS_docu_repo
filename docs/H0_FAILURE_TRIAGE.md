# H0 failure triage — retained run, not a rerun

**Status: BLOCKED for individual attribution.** The retained H0 result is **259 tests / 1,924 assertions / 27 failures / 2 errors**. No per-test sanitized export is present. The 29 outcomes remain unresolved; this is not evidence that 29 application defects exist.

## Source and selection identities

| Item | Recorded identity |
|---|---|
| H0 anchor | `f69316a64ae5096599c83a59be43a869008fc7bf` |
| H0 candidate manifest | `/tmp/opencode/chs-uim-h0-release-candidate-files-20261130.tsv`, recorded SHA-256 `2c749ef104c02fa78380341c9cb92f378aafbb04aea3fe03fb0ec78ea14ed1c4`, 160 rows |
| Current source under review | HEAD `f69316a64ae5096599c83a59be43a869008fc7bf` plus the dirty tree; current inventory identity is in [the acceptance report](FINAL_RUNTIME_ACCEPTANCE_REPORT.md) |
| H0 Feature selection (18 files) | `SecurityAuditPolicyTest`, `CommitteeRequestsTest`, `CommitteeRequestDetailsTest`, `CommitteeRequestManagementTest`, `RequestWorkspaceTest`, `DocumentsTest`, `DocumentWorkflowTest`, `DocumentFulfillmentTest`, `GuestImportTest`, `GuestReviewTest`, `GuestDeliveryTest`, `GuestTrackingNumberTest`, `GuestEligibilityTest`, `GuestRequestSchemaTest`, `GuestFormRedirectTest`, `CommitteeImportTest`, `MemberEmailWorkflowTest`, `PasswordRecoveryTest` |

The earlier comparison was made against the *recorded manifest only*. No file under the frozen H0 candidate directory was opened or hashed. The manifest digest matched its recorded pin. At the time, of 118 H0 modified/untracked inventory paths, 85 current files matched their recorded candidate hashes, 32 differed, zero were missing and one sensitive path was excluded; 288 then-current dirty paths were outside that inventory and two inventory paths were no longer dirty. That manifest is no longer present after the environment restart, so this comparison is historical and not reproducible from the current workspace. It is **not** candidate integrity certification or H0 test acceptance.

The current wrapper no longer has an `h0` launch mode. That change prevents accidental candidate reverification/rerun; it did not modify the candidate or its inventory.

The post-restart offline Node source suite initially failed because `h0-preflight-source.test.mjs` unconditionally read three files under the absent external candidate path at module load. No candidate bytes were read. The guard now tests the current QA preflight, locked runner, and protected-action fixture contracts instead; the latest suite has 667 passes. This corrects a stale source guard only and does not recover or resolve any of the H0 PHPUnit's 27 failures or 2 errors. Do not restore, copy or recreate candidate files.

## Individual outcome ledger

Slot labels below are bookkeeping only. The actual test identities/order/data sets are unknown until a sanitized export is supplied.

| Slot | Result | Test / data set | Failure or exception | Classification | Owner / next action |
|---|---|---|---|---|---|
| H0-F01 | Failure | Unknown | Unknown | UNRESOLVED | QA operator: include the reconciled row in the sanitized export. |
| H0-F02 | Failure | Unknown | Unknown | UNRESOLVED | QA operator: include the reconciled row in the sanitized export. |
| H0-F03 | Failure | Unknown | Unknown | UNRESOLVED | QA operator: include the reconciled row in the sanitized export. |
| H0-F04 | Failure | Unknown | Unknown | UNRESOLVED | QA operator: include the reconciled row in the sanitized export. |
| H0-F05 | Failure | Unknown | Unknown | UNRESOLVED | QA operator: include the reconciled row in the sanitized export. |
| H0-F06 | Failure | Unknown | Unknown | UNRESOLVED | QA operator: include the reconciled row in the sanitized export. |
| H0-F07 | Failure | Unknown | Unknown | UNRESOLVED | QA operator: include the reconciled row in the sanitized export. |
| H0-F08 | Failure | Unknown | Unknown | UNRESOLVED | QA operator: include the reconciled row in the sanitized export. |
| H0-F09 | Failure | Unknown | Unknown | UNRESOLVED | QA operator: include the reconciled row in the sanitized export. |
| H0-F10 | Failure | Unknown | Unknown | UNRESOLVED | QA operator: include the reconciled row in the sanitized export. |
| H0-F11 | Failure | Unknown | Unknown | UNRESOLVED | QA operator: include the reconciled row in the sanitized export. |
| H0-F12 | Failure | Unknown | Unknown | UNRESOLVED | QA operator: include the reconciled row in the sanitized export. |
| H0-F13 | Failure | Unknown | Unknown | UNRESOLVED | QA operator: include the reconciled row in the sanitized export. |
| H0-F14 | Failure | Unknown | Unknown | UNRESOLVED | QA operator: include the reconciled row in the sanitized export. |
| H0-F15 | Failure | Unknown | Unknown | UNRESOLVED | QA operator: include the reconciled row in the sanitized export. |
| H0-F16 | Failure | Unknown | Unknown | UNRESOLVED | QA operator: include the reconciled row in the sanitized export. |
| H0-F17 | Failure | Unknown | Unknown | UNRESOLVED | QA operator: include the reconciled row in the sanitized export. |
| H0-F18 | Failure | Unknown | Unknown | UNRESOLVED | QA operator: include the reconciled row in the sanitized export. |
| H0-F19 | Failure | Unknown | Unknown | UNRESOLVED | QA operator: include the reconciled row in the sanitized export. |
| H0-F20 | Failure | Unknown | Unknown | UNRESOLVED | QA operator: include the reconciled row in the sanitized export. |
| H0-F21 | Failure | Unknown | Unknown | UNRESOLVED | QA operator: include the reconciled row in the sanitized export. |
| H0-F22 | Failure | Unknown | Unknown | UNRESOLVED | QA operator: include the reconciled row in the sanitized export. |
| H0-F23 | Failure | Unknown | Unknown | UNRESOLVED | QA operator: include the reconciled row in the sanitized export. |
| H0-F24 | Failure | Unknown | Unknown | UNRESOLVED | QA operator: include the reconciled row in the sanitized export. |
| H0-F25 | Failure | Unknown | Unknown | UNRESOLVED | QA operator: include the reconciled row in the sanitized export. |
| H0-F26 | Failure | Unknown | Unknown | UNRESOLVED | QA operator: include the reconciled row in the sanitized export. |
| H0-F27 | Failure | Unknown | Unknown | UNRESOLVED | QA operator: include the reconciled row in the sanitized export. |
| H0-E01 | Error | Unknown | Unknown | UNRESOLVED | QA operator: include exception class and safe first-party stack locations. |
| H0-E02 | Error | Unknown | Unknown | UNRESOLVED | QA operator: include exception class and safe first-party stack locations. |

No slot is assigned to application, obsolete expectation, fixture, environment, dependency, or other cause without evidence. The H0 audit has static investigative leads, but none maps safely to these unnamed outcomes.

## Exact operator export request

> I authorize an offline, read-only sanitizer to process only the retained H0 run's private PHPUnit text/JUnit outputs and its already-recorded source identity/selection. Do not rerun PHP, PHPUnit, Artisan, migrations, a container or a browser. Do not open or modify the frozen candidate, credentials, handoffs, environment files, private storage or database files. Export class/method/data-set label, status/assertion count, exception class, redacted failure/expected/actual, repository-relative first-party stack locations, notices/skips, exit status, source identity and exact selection. Strip emails, credentials, passwords, tokens, cookies, SQL/bindings, signed URLs, private paths, request/response bodies and fixture values. Reconcile exactly 27 failures and 2 errors to the aggregate before attribution. Write only the separately named sanitized ledger to `/tmp/opencode/UIM-H0-SANITIZED-20261201-01.md` if absent; preserve raw files unchanged and do not put the export in Git.

The operator must identify the retained run's exact evidence directory through already-recorded nonsecret run metadata. Its path and raw output are intentionally not exposed here. The sanitized file must include all 29 actual test/data-set identities; these F01–F27/E01–E02 slots are replaced only after reconciliation.

After delivery: application owner + QA operator classify each result with evidence, add/retain a regression, and request an exact current-source rerun only if needed. The H0 candidate runner's removed `h0` mode must not be restored for this task.

**No H0 outcome is resolved yet.**
