# Phase 2 — critical security and data-integrity remediation

**1 December 2026 · PARTIALLY COMPLETE. Source corrections and bounded offline regressions implemented; DB/HTTP acceptance and safe destructive-maintenance capability remain blocked. Feature freeze remains NO.**

## 1. Outcome and open blockers first

- **No destructive pruning is enabled.** Both cleanup commands now fail apply **before any database/storage access**, with exit 1 and actionable feedback. Read-only inspection covers the legitimate owners missing from the old code. Without a writer reservation/coordination protocol, absence of committed references cannot distinguish a genuine orphan from another transaction's unfinished or ambiguously committed upload. Age and an operator flag are not sufficient evidence. Automatic orphan/temp/log disposal is deliberately suspended, not claimed complete.
- ZIP selection and recovery diagnostics have source corrections and passing pure regressions. Their **new database/HTTP Feature selection has not run**: no current exact isolated target/grant/preflight/lock approval for these tests was supplied. No DB runner or application boot was attempted.
- Sanitized H0 per-test evidence remains unavailable. **27 failures + 2 errors remain individually UNRESOLVED.** No speculative attribution to these corrections.
- Repository-wide check-only Pint still fails on **two pre-existing out-of-scope request controllers**. All 13 batch PHP files pass scoped Pint and syntax. The external build succeeds with the existing optional-fontaine warning.

## 2. Authorized scope and established root causes

| Area | Original finding IDs | Established cause | Implemented correction | Current classification |
|---|---|---|---|---|
| Private-file references | FC-01 | Old cleaners only checked `documents.stored_path`; historical versions, guest attachments and CR JSON attachment paths were omitted | One read-only `DocumentOrphanInspection` queries raw tables without archive/status/expiry scopes; preserves the union of current/version/guest/single+multiple CR references, including shared paths | Preservation implemented; current DB acceptance unverified |
| Broad housekeeping | FC-02 | Global temp/private-root traversal treated unrelated retained files as temp and used nonexistent SPL method | Removed unsafe sweep and invalid API; apply refuses, including temporary/log disposal; read-only mode never touches those trees/logs | Unsafe path contained; maintenance functionality partial |
| Missing age protection | FC-30, part of area A | Listing fallback bypassed age; unknown timestamps qualified | Same age test on primary/fallback listings; unknown age excluded and reported; interrupted listing/incomplete reference inspection fails, no success claim | Read-only inspection tested with synthetic adapters; no deletion authority |
| ZIP version disclosure | FC-03 | Document permission was checked, then `currentVersion` bytes were archived regardless of the recipient's version grant | ZIP requires actor `download` policy and `DocumentVersions::downloadVersionFor()` for every entry; no fallback to newer bytes | Implemented but DB/HTTP acceptance unverified |
| Recovery secret diagnostics | FC-06 | Generic reporter/error metadata copied token-bearing paths and raw exceptions; body no-flash was insufficient | Early recovery report suppression before exception-owned reporters; safe correlated metadata; redacted process; no debug exception page or sensitive reload/intended URL | Implemented but recovery HTTP/DB acceptance unverified |

Not implemented: committee reassignment/clarifications, account creation, frontend navigation, guest cutover, notification expansion, hosting or deployment. FC-17 personal ZIP placement remains untouched and **BROKEN**. This is not a new features batch.

## 3. Storage behavior and preservation boundary

### Commands

- `documents:prune-orphans` and `system:storage-housekeeping` retain their names/options for compatibility. Default scheduled apply now exits 1 before resolving DB/storage. Existing schedule entries remain unchanged: the refusal is visible, not silently reported as successful maintenance.
- `--dry-run` inspects the configured private documents disk only, returning counts for aged candidates, referenced paths, unreferenced candidates and unknown ages. It prints no individual paths, contents or request data. It does not certify disposal eligibility.
- `--older-than=0` changes read-only reporting only; it cannot bypass apply refusal. No new enable flag or deletion escape hatch was added.
- Housekeeping's `--log-age` is retained but explicitly suspended. No recursive global-temp/private-root scan, log read/rewrite or deletion remains. Consequence: disk/log/temp growth needs operational attention until reviewed safe retention is restored; existing records/retention are not purged to solve capacity.

### Authoritative references

The inspector uses `documents.stored_path` (including soft-deleted rows), `document_versions.stored_path`, `guest_request_attachments.stored_path`, and both `committee_requests.payload.attachment.path` and `.attachments[*].path`. It does not filter references by status, active share, approval or expiry. Multiple references to one path protect it once in candidate counts. A version referenced by a share/grant is protected by the retained version row; shares/grants remain unchanged.

Queries use raw tables rather than Eloquent visibility scopes. CR payloads are streamed per candidate batch and JSON/attachment shapes are validated. Missing schema/table/column, query exception, malformed payload or ambiguous path aborts inspection. Missing modification time never makes a candidate; fallback enumeration uses the same timestamp guard. Active local transaction snapshots refuse. Other sessions' unfinished writes remain unknowable here, which is why **even apparently legitimate orphan candidates are never deleted**.

No blanket production mutex, cross-host writer lock, schema migration, reservation ledger or new policy was invented. Restoring safe deletion requires separately reviewed writer coordination and conservative ambiguous-write recovery, not toggling a flag or assuming that an age threshold proves quiescence.

## 4. ZIP behavior

- The actor is mandatory at the ZIP service boundary; the controller passes its authenticated actor. Folder scope and document visibility remain server-controlled.
- Every entry checks the same document download policy and resolves the same authorized version as an individual download. A v1-pinned recipient receives v1 even when current v2 is draft **or subsequently approved**.
- Denied, archived, absent-grant, expired-grant, wrong-parent-version and missing-byte entries are omitted. If none remain, the controller returns 422 with nonsecret feedback. Mixed archives contain only permitted available entries; no per-file omission manifest/new feature was introduced.
- Permission/source inspection or read failures abort and remove the partial generated archive rather than return partially uncertain bytes. File/byte bounds are retained and actual fetched byte length is checked as well as reported size. Entry names are bounded/flat and collisions cannot overwrite another entry; repeated document IDs are deduplicated.
- Existing successful download response keeps private/no-store and nosniff headers and delete-after-send behavior. Folder membership is not a document grant. No document ownership/share/status mutation was added.
- Limitations: no true concurrency/stream-after-revocation guarantee beyond the individual-download model; DB-backed policy acceptance is pending; one file is still materialized in memory, as before. FC-17's personal-placement selection is deferred.

## 5. Recovery redaction boundary

`RecoveryDiagnostics` recognizes forgot/reset routes by path before routing. Request proof values are **not mutated**, preserving native recovery validation and legitimate form action behavior.

`bootstrap/app.php` suppresses raw framework exception reporting for these paths **before exception-owned report/context callbacks**. The existing branded renderer logs only a generic recovery failure plus safe reference/section/redacted process, not exception message/object/trace. Recovery remains nonverbose even when application debug is enabled. Error HTML/JSON metadata, reload links and intended URLs do not reproduce the token-bearing path/query. Normal nonrecovery reporting and framework-owned authentication/validation responses remain intact. Existing recovery routes, broker/eligibility rules, audit transaction, password policy, flags and mail behavior were not changed.

External host/access logs, upstream proxies and independently installed APM/request capture are outside this application-handler boundary and are **not verified or configured here**. The pure HTML test checks data passed to the real view factory boundary with a synthetic response factory; it is not a rendered Blade/browser acceptance claim.

## 6. Changed files and existing-work overlap

### Application PHP — 7

1. `app/Console/Commands/PruneDocumentOrphans.php` — safe apply refusal/read-only inspection.
2. `app/Console/Commands/StorageHousekeeping.php` — same, unsafe temp/log sweep suspended.
3. `app/Services/DocumentOrphanInspection.php` — new reference/timestamp inspector.
4. `app/Services/ZipService.php` — actor-policy/exact-version archive boundary.
5. `app/Http/Controllers/FolderController.php` — download actor and safe empty/limit handling; scoped Pint also corrected existing import/concat style in this file.
6. `bootstrap/app.php` — recovery exception reporting/render boundary.
7. `app/Support/RecoveryDiagnostics.php` — new pre-routing path classification/redacted labels.

### Tests — 7

- New `tests/Unit/DocumentOrphanInspectionTest.php` — 12 pure cases with synthetic Connection/listing/storage adapters; never SQL or private files.
- New `tests/Unit/StorageCleanupCommandTest.php` — 2 pure handler cases, no Artisan/application; default refusal precedes all resources and failures never print internal details or success.
- New `tests/Unit/FolderZipAuthorizationTest.php` — 11 pure policy/version-selection/archive cases with fake private bytes and disposable generated ZIPs under `/tmp/opencode`.
- New `tests/Unit/RecoveryExceptionRedactionTest.php` — 6 pure framework-handler/source cases using synthetic tokens, no Application boot.
- Updated `tests/Feature/PruneDocumentOrphansTest.php` — 5 cases, including historical/shared/guest/CR references, read-only legitimate orphan reporting, age/chunking and strengthened apply-preservation assertion. Its transaction fixture uses DatabaseTruncation because inspection refuses a partial transaction snapshot; only the approved disposable runner may execute it.
- New `tests/Feature/FolderZipAuthorizationTest.php` — 4 HTTP/DB cases: pinned version parity before/after newer approval; mixed expired/revoked/wrong-parent/missing/archived entries; owner/admin/executive behavior; CFIM→CHEAR share does not grant CADS, including expired folder access.
- New `tests/browser/critical-storage-source.test.mjs` — 3 text-only scheduled-cleaner containment guards; never launches a browser.

### Documentation — 6

The three functional reports, this Phase 2 report, a narrow safety pointer in `AGENTS.md` and a focused Phase 2 section in `docs/agents/security-and-gotchas.md`. Existing historical audit/failure evidence is retained as dated history.

Initial Git status was inspected before delegation/editing. Scoped source/document snapshots and status were then retained at `/tmp/opencode/phase2-critical-before` (nonsecret selected files only), **after delegation had started**. The bootstrap snapshot already includes the delegated redaction and is not a pristine pre-edit baseline; an empty comparison to that snapshot does not prove pre-existing-byte preservation. This provenance mistake is explicitly recorded rather than treating the snapshot name as evidence. Bootstrap preservation review instead relies on the delegate's initial source/diff inspection and primary final Git-diff inspection.

`bootstrap/app.php`, AGENTS, security guidance and the functional reports already had existing uncommitted work; bounded additions were layered on them. Bootstrap's proxy guard and expanded recovery no-flash changes were pre-existing, not claimed as Phase 2 work. Other application targets and the pruning Feature file were clean in the initial Git status. No existing migration or unrelated test was edited. The snapshot limitation prevents a stronger independently byte-attested claim for pre-existing dirty bootstrap content.

No existing H0 candidate file/inventory was changed. No commit, staging, push, service/queue/container operation, real mail, production data access or destructive cleanup occurred. New PHP classes/tests were authored without Artisan because application boot was outside current QA authorization; no generator bypass or DB initialization was performed.

## 7. Actual verification

### Regression establishment

- Storage text regressions executed before correction: **3 FAIL**, demonstrating missing destructive refusal/shared inspector and unsafe recursive traversal. Root cause also independently traced through all private-file owners.
- ZIP pure regression executed before correction by the delegated implementation: expected authorized v1, received unauthorized current v2 (**RED**); final suite subsequently rerun by the primary reviewer.
- Recovery redaction regression executed before correction by delegated implementation: **4 failing checks**; final handler suite subsequently rerun by the primary reviewer.
- A new command test initially expected “no files changed” for both commands; housekeeping correctly says “no files or logs changed.” That **test-fixture wording mismatch** was corrected with explicit per-command expected text, without relaxing preservation assertions. It is not an H0 failure or an application defect.

### Passing checks executed in this batch

| Command/check | Actual result | Boundary |
|---|---|---|
| `vendor/bin/phpunit --no-configuration --bootstrap vendor/autoload.php tests/Unit/DocumentOrphanInspectionTest.php tests/Unit/StorageCleanupCommandTest.php tests/Unit/FolderZipAuthorizationTest.php tests/Unit/RecoveryExceptionRedactionTest.php tests/Unit/PasswordRecoveryBladeTest.php tests/Unit/DocumentUploadFailureTest.php` | **40 tests / 232 assertions PASS** | Pure synthetic framework/adapters; no app/DB/SMTP. Includes existing recovery Blade and rollback-cleanup regressions. |
| `node --test tests/browser/critical-storage-source.test.mjs tests/browser/password-recovery-source.test.mjs tests/browser/private-download-verification-source.test.mjs` | **7 tests PASS**, 0 fail/skip | Text-only checks, including one script-level recovery test; no browser/runtime acceptance. |
| Scoped Pint `--test` on the 13 batch PHP files | **PASS** | Scoped formatter applied only to batch files; unrelated dirty source preserved. |
| `php -l` on those 13 PHP files | **PASS** | Syntax only, no framework bootstrap. |
| Targeted `git diff --check` | **PASS** | Whitespace, not application behavior. |
| `npm run build -- --config /tmp/opencode/phase2-critical-build.config.mjs` | **PASS**; optional `fontaine` fallback-optimization warning | Existing Vite config with empty external envDir/cache/output under `/tmp/opencode`; no project dotenv read or repository build artifacts changed. No dependency added. |

### Failed/skipped/blocked checks, not hidden

- `vendor/bin/pint --dirty --test --format=json` **FAIL**: existing `app/Http/Controllers/Member/RequestController.php` and `app/Http/Controllers/Admin/RequestController.php` formatting violations. The check-only command changes nothing; neither controller was formatted or changed by this batch. Earlier check also identified batch formatting, subsequently corrected; final scoped check passes.
- **Feature/HTTP/DB tests: NOT EXECUTED**, not PASS or skipped tests. Existing QA authorization is exact-selection/target-specific and does not cover the new storage/ZIP or recovery-fault selection. No runner reset, DB query or migration was attempted. Browser acceptance likewise not run.
- Application-booting Larastan/static analysis was not invoked without a reviewed no-app-bootstrap configuration. PHP syntax, focused executable pure checks and scoped source checks were used instead. Full suites were not run.

## 8. Matrix updates

Five feature units move to **IMPLEMENTED BUT UNVERIFIED** on source correction plus bounded offline evidence: AUTH11, DOC11, DOC16, FOL11, LEG04. DATA04 moves from BROKEN to **PARTIALLY IMPLEMENTED**: unsafe disposal is contained, but functional safe deletion/temp/log maintenance remains suspended. No unit becomes COMPLETE AND VERIFIED.

| Status | Audit baseline | After Phase 2 | After functional batch |
|---|---:|---:|---:|
| COMPLETE AND VERIFIED | 0 | 0 | 0 |
| IMPLEMENTED BUT UNVERIFIED | 85 | 90 | 114 |
| PARTIALLY IMPLEMENTED | 12 | 12 | 2 |
| BROKEN | 18 | 13 | 0 |
| MISSING | 1 | 1 | 0 |
| BLOCKED | 6 | 6 | 6 |
| NOT APPLICABLE | 2 | 2 | 2 |
| **Total** | **124** | **124** | **124** |

These are assessment units, not a completion percentage or an assertion of runtime security acceptance.

## 9. H0 failure evidence

Read-only targeted rediscovery found no already-sanitized per-test ledger for the **259 tests / 1,924 assertions / 27 failures / 2 errors** run. The public `/tmp/opencode/chs-uim-h0-release-report-20261130.md:75–97` predates it. Nonsecret runner source `:832–850` writes detailed private `phpunit-output.txt` and `test-output/junit.xml`, extracting aggregates only. No private JUnit/output, handoff, environment file or generated password was read. No test identity/message/assertion/module/cause/batch mapping can be supplied honestly; all 29 audit slots remain unresolved.

### Exact next authorized procedure required

1. Owner approves an **offline, read-only sanitizer for the exact retained run's JUnit/output**, explicitly excluding credential/handoff/environment/private-storage access, subprocess/runtime execution and candidate modification.
2. Operator identifies that run and supplies its already-recorded source/inventory identity and exact selection. Do not rerun a verification/runner to mint evidence or consume an approval.
3. Export only class/method, safe data-set label, failure/error type, redacted assertion and expected/actual, exception class, repository-relative relevant stack locations, counts, notices/skips and exit status. Strip request/response dumps, SQL/bindings, credentials, tokens, cookies, addresses, signed URLs, private paths and fixture values.
4. Operator reviews and publishes a separately named sanitized summary under `/tmp/opencode`; retain raw evidence unchanged privately. Verify all 27+2 outcomes/data sets reconcile to the aggregate before attribution.
5. Map each named outcome to module, preliminary category and this batch only when source evidence supports it. No unrelated H0 implementation expansion. A later test rerun needs separate exact source/target/grant/lock/preflight approval.

This describes required permission, not permission to execute those steps now.

## 10. Remaining critical work and next action

- DB/HTTP acceptance for this batch and full recovery success/failure behavior remain pending. Source containment is not proof of production-safe grants/filesystem/concurrency behavior.
- Safe maintenance disposal is **not implemented** pending reviewed writer coordination and owned-temp/log retention. Existing ambiguous/staged bytes are preserved, never assumed disposable.
- H0 named evidence and current-source acceptance baseline remain blocked (FC-26/29). The subsequent functional batch now has connected source for the workflow/permission/navigation/account/guest/email findings, but their DB/HTTP/browser/worker acceptance is still outstanding. See [the completion report](FULL_FUNCTIONAL_COMPLETION_REPORT.md) and [remaining blockers](REMAINING_BLOCKERS.md).

**Exact recommended next action:** obtain the operator-reviewed sanitized H0 export, review the source correction diff and conservative maintenance suspension, and issue a fresh isolated-QA approval for `tests/Feature/PruneDocumentOrphansTest.php`, `tests/Feature/FolderZipAuthorizationTest.php`, the new/expanded email and guest-import selections, and the separately selected existing recovery tests with added fault acceptance as needed. Approval must name current source identity, target/schema/account, grant/config preflight, nonblocking exclusive lock and the designated runner/reset scope. Do not include retained-data cleanup or real mail.

**Phase 2 status: PARTIALLY COMPLETE — implemented containment and source fixes, passing offline regressions, gated runtime acceptance and maintenance resumption outstanding. No feature freeze or deployment approval.**
