# Remaining blockers

**1 December 2026 · HEAD `f69316a` + dirty tree · Nothing here is authorized by this document.**

This list separates work that needs an approval, an external actor or an owner decision from source work that is already implemented. Source corrections are recorded in [the completion report](FULL_FUNCTIONAL_COMPLETION_REPORT.md).

Current acceptance identity/evidence is in [the final runtime report](FINAL_RUNTIME_ACCEPTANCE_REPORT.md); the exact isolated-QA scope is in [the authorization request](QA_AUTHORIZATION_REQUEST.md); the retained H0 slots/export request are in [H0 failure triage](H0_FAILURE_TRIAGE.md). The offline Node suite now passes 667/667 after replacing its unavailable external-candidate dependency with current-source QA guards; DB/Feature/authenticated browser/queue acceptance remains unrun.

Current runtime/test/CI identity: `2da7de528f1f74bd53711e59a0197b6db4ac686d9572164719d3311c27592e26`. PHPUnit and browser database entries now route through existing guarded runners; the old QA source-bound approvals are stale. No DB runner was invoked to establish current target liveness or grants.

## 1. Blocking acceptance

| # | Blocker | Impact | What is needed |
|---|---|---|---|
| 1 | **No isolated DB/HTTP acceptance** for the Phase 2 and functional Feature selections | Provisioning, workflow, guest gate, email rollback, ZIP and cleanup preservation remain unproven at runtime | One exact approval naming source identity, target/schema/account, grant/config preflight, exclusive nonblocking lock, designated runner and reset scope |
| 2 | **No authenticated browser/UAT** against this dirty source | Navigation, dirty-form, filters, search, CMS publish/preview, mobile sheets, remarks UI and personal ZIP remain unverified | A separately approved UAT run with fresh fixtures; no reuse of historical PASS evidence |
| 3 | **No queue-worker/mail acceptance** | Enabled/disabled/release/retry/duplicate/rollback and the finite SMTP timeout are source contracts only | Fake-transport worker run on an isolated queue/database; production SMTP remains separately gated |
| 4 | **No full role/workflow baseline** | No identity-matched CFIM/CHEAR/CADS, all-role, all-state acceptance for current source (FC-29) | A pinned source composition and one complete journey/failure matrix |
| 5 | **H0 outcomes unresolved** | 27 failures + 2 errors cannot be attributed (FC-26) | Sanitized per-test export (procedure below) |
| 6 | **Global Pint check-only still fails** on six unchanged baseline files | Repository-wide style gate is not clean; both previously known dirty request-controller violations and all changed PHP files now pass focused Pint | Review the six exact files in `FINAL_RUNTIME_ACCEPTANCE_REPORT.md`; their formatting is outside this feature task |
| 7 | **No complete authenticated journey baseline** | 667 offline/source/synthetic browser checks pass, but none establishes current-source DB persistence or authenticated role behavior | Approve the exact browser-write preparation and script selection in `QA_AUTHORIZATION_REQUEST.md` |

## 2. Owner decisions

| # | Decision | Current safe state | Why it is blocked |
|---|---|---|---|
| 1 | **No-guest cutover** | New anonymous intake is denied by default before writes. Historical records, attachments, tracking, signed capabilities, admin access and already-issued delivery obligations remain. New legacy delivery/receipt grants can be stopped by `GUEST_FORMS_LEGACY_DELIVERY_ENABLED=false`. | Archive audience, open/active case handling, queue/receipt disposition, and external Google Forms/HMAC sender retirement need explicit owner approval. Do not delete history or revoke delivery capability unilaterally. |
| 2 | **Archived personal-folder restore** (FC-27) | Archived folders stay archived; restore fails closed before any change | `FolderAccess::canManage` excludes archived folders; widening it is a policy change, not a bug fix |
| 3 | **Destructive orphan/temp/log maintenance** | Both commands are report-only and refuse apply before DB/storage | No writer reservation/coordination protocol proves unreferenced bytes are safe to delete. Age, a flag or a snapshot is not proof. |
| 4 | **Production email/SMTP/cron** | Member email is disabled by default; non-production live mailers are refused | Provider credentials, sending domain, bounce handling and cron/worker operation are operator/provider decisions |
| 5 | **Hostinger deployment** | No deployment attempted | H2–H7, live tests, disposal, push and deploy remain separately gated; production is NO-GO |

## 3. H0 per-test evidence

The aggregate is **259 tests / 1,924 assertions / 27 failures / 2 errors**. The public H0 report predates the run; the runner stores private `phpunit-output.txt` and `test-output/junit.xml`. Raw artifacts, handoffs, environment files and generated passwords must not be read or published.

### Exact operator procedure

1. **Approve offline, read-only sanitization** for the exact retained run. Exclude credential/handoff/environment/private-storage access, subprocess/runtime execution and candidate modification.
2. **Identify the run** and supply its already-recorded source/inventory identity and exact selection. Do not rerun a verification/runner to mint evidence or consume an approval.
3. **Export only:** test class, test method, data-set label, status, assertion count, exception class, redacted assertion/expected/actual, repository-relative first-party stack locations, notices/skips and exit status.
4. **Strip:** request/response dumps, SQL/bindings, credentials, tokens, cookies, email addresses, signed URLs, private paths and fixture values. Verify with a pattern scan and owner review.
5. **Reconcile** all 27+2 outcomes and data sets to the aggregate before any attribution. Preserve raw evidence unchanged privately.
6. **Publish** a separately named sanitized summary under `/tmp/opencode` (never in Git). Only then can each outcome be mapped to a module, category and source evidence.
7. **Do not** treat the export as permission to rerun tests, execute cleanup, send mail or deploy.

This is the required permission shape, not permission to execute now.

## 4. Environment and provider gates

- Exact isolated QA target/schema/account/grant/lock/preflight and runner.
- Authenticated UAT fixtures and a fresh browser account where required.
- Queue worker and fake transport.
- Production SMTP/cron, DNS/sending domain, bounce/complaint handling.
- Google OAuth credentials and verified-email behavior.
- Hostinger staging/production access, migrations, backups and rollback plan.
- Independent evidence custody for any future protected-action or maintenance execution.

## 5. What is *not* blocked

These are implemented in source and covered by passing pure/source checks, but still need runtime acceptance:

- Committee assignment/remarks/clarification source corrections.
- Atomic member provisioning and staged-photo cleanup.
- Default-off anonymous intake gate; default-on legacy-delivery gate.
- Personal ZIP placement inclusion.
- Offer email intent atomicity; disabled-job release; finite SMTP timeout.
- CMS navigation/hero/logo/footer publication.
- Dirty-form history guard, async filter ownership, sort directions, search continuation, analytics tab sync, progress/error feedback.
- Secretariat scoping (pure mixed-assignment negative test).
- QA preflight grant-shape verification and the H0 candidate launch-mode removal are source-guarded, but the guarded target has not been run.

## 6. Stop conditions

Stop and ask before any of the following:

- Reading `.env`, credentials, private storage, database dumps or generated UAT passwords.
- Running a DB/HTTP/Feature suite without an exact current approval.
- Enabling destructive cleanup, migration rollback/disposal, or deleting historical records/attachments.
- Sending real mail, calling a provider, pushing, deploying or modifying the frozen H0 candidate.
- Widening folder/restore policy or adding recovery/proof endpoints.
- Weakening or deleting a test, policy, validation, throttle or security check.

**Production remains NO-GO. Feature freeze remains NO.**
