# Full functional completion report

**1 December 2026 · HEAD `f69316a` plus uncommitted working tree · Source corrections complete for the audited findings; runtime acceptance NOT complete.**

## 1. Verdict and open blockers first

**The application is not certified functionally complete.** Every audited BROKEN/MISSING unit now has connected source, but **no DB, HTTP, browser, queue-worker, provider or deployment acceptance was executed for this batch**. The matrix is therefore **0 COMPLETE AND VERIFIED / 114 IMPLEMENTED BUT UNVERIFIED / 2 PARTIALLY IMPLEMENTED / 0 BROKEN / 0 MISSING / 6 BLOCKED / 2 NOT APPLICABLE** (124 units). Feature freeze and production remain **NO-GO**.

Open blockers that this report does not resolve:

- No current exact isolated target/schema/grant/preflight/lock approval and designated runner for the new Feature selections.
- No authenticated browser/UAT run against this dirty source.
- No real or fake-transport queue-worker acceptance for the email lifecycle.
- No sanitized per-test ledger for the 259-test H0 run (27 failures + 2 errors); all 29 outcomes remain **UNRESOLVED**, not explained away.
- No owner decision on the no-guest cutover details: archive audience, open-case handling, queue/receipt disposition, and retirement of the external Google Forms/HMAC senders.
- Safe destructive orphan/temp/log maintenance remains **suspended** pending writer coordination; the commands are report-only.
- Archived personal-folder restore policy (FC-27) still needs the client decision.
- Hostinger deployment, production SMTP/cron and OAuth remain operator/provider-gated.

Details: [remaining blockers](REMAINING_BLOCKERS.md) · [matrix](FUNCTIONAL_COMPLETION_MATRIX.md) · [audit](FUNCTIONAL_COMPLETION_AUDIT.md).

## 2. Scope and baseline

The assessment subject is HEAD `f69316a` plus the existing uncommitted/untracked tree (361 status entries; 199 tracked files differ from HEAD). Nothing was committed, staged, pushed or deployed. Existing worktree changes, the frozen H0 candidate `/tmp/opencode/chs-uim-h0-candidate-f69316a64`, historical evidence and QA resources were preserved.

This batch builds on the earlier Phase 2 work and the pre-existing dirty-tree work (including committee-request draft editing, email verification and frontend corrections). It does not claim authorship or fresh acceptance of every dirty file.

## 3. Source corrections in this batch

### 3.1 Committee workflow and authorization

- **FC-04 — reviewer corruption.** `CommitteeRequests::assign()` now refuses approval-stage assignment (409), refuses clearing a reviewer at legacy review stage (422), and the member/admin controllers authorize `assignReviewer` instead of the broader `manageWorkflow`. The assignment form is hidden at approval stage. Files: `app/Services/CommitteeRequests.php`, `app/Http/Controllers/Member/CommitteeRequestController.php`, `app/Http/Controllers/Admin/CommitteeRequestController.php`, `resources/views/committee-requests/_actions.blade.php`.
- **FC-05 — unreadable discussion.** Both activity histories render escaped `meta.body` for `comment_added` and `clarification_requested`. Files: `resources/views/member/committee-requests/show.blade.php`, `resources/views/admin/committee-requests/show.blade.php`.
- **FC-12 — global Secretariat.** `User::isSecretariatFor($committeeKey)` scopes active/unexpired assignments to the request committee; the CADS remarks policy uses it. Files: `app/Models/User.php`, `app/Policies/CommitteeRequestPolicy.php`.
- **FC-16 — member remarks UI.** The shared remarks editor is gated by `updateRemarks` rather than the admin prefix, so a scoped CADS Secretariat member sees the existing member endpoint.
- **FC-15 — readiness/fixtures.** The UAT seeder now creates exact `Member` reviewers for CFIM/CHEAR/CADS, Project Head reviewers and Facilitating Officer approvers for each committee, clears retained assignment expiry, and the internal submission gate requires an active Committee Member reviewer in addition to PH/FO authorities. Files: `database/seeders/UatTestSeeder.php`, `app/Services/CommitteeWorkflowAuthorities.php`, `app/Services/CommitteeRequests.php`.

### 3.2 Accounts, guest intake and retention

- **FC-11 — partial provisioning.** Account creation and assignment sync share one DB transaction; a staged profile photo is stored first and deleted if the transaction fails. File: `app/Http/Controllers/Admin/MemberAccountController.php`.
- **FC-18 — anonymous intake.** `guest_forms.accept_new_intake` defaults to **false**; the HMAC import controller returns **410 before any write**. Existing positive guest-import tests opt in explicitly; a new negative test asserts no guest/receipt/committee rows. Files: `config/guest_forms.php`, `app/Http/Controllers/GoogleFormImportController.php`, `tests/Feature/GuestImportTest.php`, `.env.example`.
- **FC-19 — staged retirement.** New intake is closed. `guest_forms.legacy_delivery_enabled` defaults to **true** and gates only *new* delivery/receipt grants; existing grants, queued jobs, tracking and decision mail still complete. This deliberately does not revoke delivery while the owner decision is outstanding. Files: `config/guest_forms.php`, `app/Services/GuestDeliveries.php`, `tests/Feature/GuestDeliveryTest.php`.

### 3.3 Documents, folders and ZIP

- **FC-17 — personal ZIP.** `FolderController::download()` now adds the owner's `folder_placements` set for personal folders and deduplicates by document id, matching the personal browser. File: `app/Http/Controllers/FolderController.php`.
- **Phase 2 containment remains in force:** both cleanup commands refuse apply before DB/storage, the shared inspector covers versions/guest/committee-request/shared references, ZIP resolves each actor's exact authorized version, and recovery diagnostics are redacted. See [Phase 2 report](PHASE_2_CRITICAL_REMEDIATION_REPORT.md).

### 3.4 Email

- **FC-07 — offer intent atomicity.** Offer recipient email intents are persisted inside the offer's owning transaction via `queueCommitteeEmails()`; only the in-app notification is deferred. A rollback test is authored. File: `app/Services/DocumentRequests.php`.
- **FC-08 — disabled jobs.** `SendMemberEmail` releases a queued job while the global flag is off instead of consuming it; a standalone invocation without a queue job still returns safely. A non-production live mailer now fails visibly rather than silently marking the intent sent. File: `app/Jobs/SendMemberEmail.php`.
- **FC-25 — SMTP bound.** `mail.mailers.smtp.timeout` is finite (`MAIL_TIMEOUT`, default 10s). Files: `config/mail.php`, `.env.example`.
- **Coverage.** Existing pure tests cover deliverability, mail rendering, bounded retries/after-commit, disabled capture and dedupe/rollback contracts. New/expanded Feature tests are authored but **not run**.

### 3.5 Navigation, filters, search and feedback

- **FC-09 — dirty Back/Forward.** `popstate` routes through the shared discard confirmation and restores the committed URL while asking.
- **FC-24 — external form.** Committee Add/Remove/Reorder resolves the owning form through the controls' `form` attribute.
- **FC-10/20 — async ownership.** Filters sync hidden query controls, ignore detached/stale responses and tear down when the results region is inside the destroyed scope; header search follows `uim:results-updated`.
- **FC-21 — sort directions.** Both request result partials expose four explicit options (subject A–Z/Z–A, date newest/oldest).
- **FC-22 — search continuation.** Document/request groups link to the filtered list pages; folders are no longer capped at eight.
- **FC-23 — analytics tabs.** Tab changes update `input[name="tab"]` and `data-tab-sync` preset links.
- **FC-28 — feedback.** Progress completes on `uim:results-updated`, the standalone error page has a CSP-nonce history-back handler, and the undefined landing `refreshScroll()` call is removed.
- Files: `public/js/portal-nav.js`, `public/js/pages/async-filter.js`, `public/js/pages/header-search.js`, `public/js/pages/committee-rows.js`, `public/js/pages/editor-tabs.js`, `public/js/ui.js`, `resources/views/requests/_results.blade.php`, `resources/views/committee-requests/_results.blade.php`, `resources/views/member/search.blade.php`, `resources/views/admin/analytics.blade.php`, `resources/views/errors/layout.blade.php`, `resources/views/uim-alternative.blade.php`, `app/Services/UnifiedSearch.php`.

### 3.6 CMS publication

- **FC-13/14 — disconnected public fields.** Published navigation, welcome/heading, footer note and council logo now reach the landing page. Navigation and logo values are restricted to `#…`, site-relative `/…` or `http(s)://` targets. Draft preview uses the same rendering. Files: `resources/views/uim-alternative.blade.php`, `app/Services/UimContent.php`.

## 4. Evidence actually run

| Check | Result |
|---|---|
| Pure PHPUnit selection (8 files: orphan inspection, cleanup command, ZIP authorization, recovery redaction, password-recovery Blade, upload failure, member email, secretariat scope) | **49 tests / 265 assertions PASS** |
| `tests/Unit/SecretariatScopeTest.php` (new) | **4 tests / 11 assertions PASS** |
| `tests/browser/functional-completion-source.test.mjs` (new) | **18 source checks PASS** |
| `member-email-source.test.mjs` + `request-management-source.test.mjs` (with the new file) | **35 checks PASS** |
| `php -l` on every changed PHP file | PASS |
| `node --check` on every changed JS file | PASS |
| `php artisan view:cache` (all Blade templates compile) | PASS |
| Pint on the changed PHP files | PASS (one import-order/fully-qualified fix) |
| Phase 2 external/no-dotenv Vite build (earlier, not rerun after this batch) | PASS with the known optional-fontaine warning |

**Not run:** any Feature/HTTP/DB test, browser/UAT, queue worker, mail transport, migration, provider call, build after this batch, or production check. A passing source check is not runtime acceptance.

## 5. Authored but unexecuted acceptance

- `tests/Feature/PruneDocumentOrphansTest.php` — expanded Phase 2 preservation cases.
- `tests/Feature/FolderZipAuthorizationTest.php` — exact-version ZIP cases.
- `tests/Feature/GuestImportTest.php` — closed-intake negative plus existing positive cases (positive cases opt in).
- `tests/Feature/GuestDeliveryTest.php` — retired-new-grant case.
- `tests/Feature/MemberEmailWorkflowTest.php` — offer-intent rollback case.
- `tests/Unit/SecretariatScopeTest.php` — pure mixed-assignment negative (this one did run).

These need an exact isolated target/schema/grant/preflight/lock approval and a designated runner. Do not treat their existence as a pass.

## 6. H0 outcomes

The reported H0 aggregate remains **259 tests / 1,924 assertions / 27 failures / 2 errors**. No already-sanitized per-test ledger exists in the repository or in the inspected public report. The runner writes private `phpunit-output.txt` and `test-output/junit.xml`; raw artifacts were not read. All 29 outcomes remain **UNRESOLVED**.

The exact operator export procedure is in [remaining blockers §3](REMAINING_BLOCKERS.md#3-h0-per-test-evidence). It requires an owner-approved offline sanitizer, no rerun, no raw artifact publication, and reconciliation to the aggregate before any attribution.

## 7. No-guest retirement status

**Application-side preparation is implemented; cutover is not.** New anonymous operational intake is denied by default before any write. Historical guest records, attachments, tracking, signed capabilities, admin review and already-issued delivery obligations remain available. The legacy-delivery gate defaults to on so no existing obligation is revoked without owner approval.

Still needing an owner decision: archive audience, treatment of open/active guest cases, delivery queue/receipt disposition, and retirement of the external Google Forms/HMAC senders. Do not delete historical records, attachments or signed capabilities as part of this transition.

## 8. Matrix movement and honest limits

This batch moves 24 units from BROKEN/MISSING/PARTIAL to IMPLEMENTED BUT UNVERIFIED. It does **not** promote any unit to COMPLETE AND VERIFIED. Two units remain PARTIALLY IMPLEMENTED (worker failure recovery, destructive maintenance); six remain BLOCKED (H0 evidence, full baseline, archived-folder decision, guest cutover, external integration, and related acceptance).

The earlier historical H5 18-PASS, Batch D 51/334 and MariaDB 59/379 results predate this dirty source and are not current acceptance. Batch D remains unarmed; `deployment_append_only` remains NOT VERIFIED.

## 9. Exact next actions

1. Review the source diff for this batch; do not commit or deploy from this report.
2. Obtain the operator-reviewed sanitized H0 export (procedure below) and classify only what it proves.
3. Request one exact isolated-QA approval naming current source identity, target/schema/account, grant/config preflight, exclusive nonblocking lock, runner and reset scope for the Phase 2 and functional Feature selections. No real mail, no retained-data cleanup.
4. Run authenticated browser/UAT for CFIM/CHEAR/CADS across PH→CM→FO→completion, remarks, provisioning, filters, search, CMS publish/preview and personal ZIP.
5. Run a queue-worker acceptance with a fake transport for enabled/disabled/retry/duplicate/rollback paths.
6. Obtain owner decisions for the no-guest cutover and archived-personal-folder restore policy.
7. Only then reclassify matrix units and decide feature freeze.

**Status: SOURCE CORRECTIONS COMPLETE FOR THE AUDITED FINDINGS — RUNTIME ACCEPTANCE OUTSTANDING. NOT FUNCTIONALLY VERIFIED.**
