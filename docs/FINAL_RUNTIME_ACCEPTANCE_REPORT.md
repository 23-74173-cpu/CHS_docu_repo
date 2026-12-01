# Final runtime acceptance report

**1 December 2026 · Simplification batch source identity `2da7de528f1f74bd53711e59a0197b6db4ac686d9572164719d3311c27592e26` · VERDICT: NO-GO for feature freeze and release.**

## Blockers first

- No fresh exact owner authorization was supplied for the current disposable PHPUnit/browser targets. **No DB, Feature/HTTP, migration, authenticated browser/UAT or queue-worker run occurred.** The copy-paste authorization request is `QA_AUTHORIZATION_REQUEST.md`.
- The retained H0 run still has **27 failures + 2 errors without named sanitized evidence**. No attribution is made. The separate H0 export request and 29-slot ledger are in `H0_FAILURE_TRIAGE.md`.
- No policy approval exists for permanent no-guest cutover or personal-folder restore. Legacy delivery remains enabled for existing obligations; new intake is default-off but still environment-overridable.
- Storage cleanup is still report-only. No current safe writer reservation/ambiguous-write recovery proves deletion safe.
- No production SMTP/cron, Hostinger, OAuth, deployment or rollback acceptance was performed.
- Repository-wide Pint still fails on six untouched baseline files listed below. Feature-freeze criteria are not met.

## Acceptance source identity and H0 comparison

- HEAD: `f69316a64ae5096599c83a59be43a869008fc7bf`.
- First-party runtime/test/CI inventory: 1,063 entries, sorted path/kind/status/content hashes; SHA-256 `2da7de528f1f74bd53711e59a0197b6db4ac686d9572164719d3311c27592e26`.
- Manifest: `/tmp/opencode/uim-current-runtime-test-source-2da7de528f1f74bd53711e59a0197b6db4ac686d9572164719d3311c27592e26.tsv`. Reproducer: `/tmp/opencode/uim-source-inventory.py` (SHA-256 `a43113128ba9213ec4aed3d14ca8ab802cfe8aeefeff845ef7ee59eb9daa0035`). It includes `.github/workflows` and excludes `.env*`, private storage, DB dumps, `vendor`, `node_modules`, generated build/cache, docs and artifacts. No excluded content was read.
- At final metadata check: **422 Git status entries; 223 tracked diffs, 199 untracked, 0 staged**. This is not a release selection. Tracked screenshot/artifact modifications, untracked reports/code, and a private-looking root document are preserved and excluded from the runtime/test-source inventory; that document was not opened or hashed.
- H0 comparison used only the retained 160-row manifest (its digest matches the recorded runner pin), never the frozen candidate files. Of 118 candidate changed/untracked paths: 85 match current bytes, 32 differ, zero are missing, one sensitive path was excluded. The current tree contains many additional dirty paths outside the H0 manifest. This does not certify candidate integrity or transfer its acceptance results.
- The current QA launcher no longer exposes its previous H0 candidate execution/reverification mode. No candidate file or inventory was modified.

## Actual checks run

| Check | Result | Boundary |
|---|---|---|
| Focused pure PHPUnit selection: orphan inspection, cleanup refusal, ZIP authorization, recovery redaction, recovery Blade, upload failure, member email, Secretariat scope and QA grant contract | **51 tests / 271 assertions PASS** | Vendor autoload + `--no-configuration`; no application boot, DB, mail, or private handoff |
| `npm run test:browser` | **667 tests PASS, 0 fail/skip** | Serial offline/source/synthetic checks; three new QA entrypoint source-contract tests; no app/UAT DB or authenticated request. |
| Focused changed-PHP Pint | **PASS** | Includes the two request-controller formatting-only corrections and new/expanded test/helper files |
| Repository-wide `vendor/bin/pint --test` | **FAIL: 6 unchanged baseline files** | `app/Policies/DocumentPolicy.php`, `app/Console/Commands/VerifySchedulerCache.php`, `tests/Feature/GuestEligibilityTest.php`, `scripts/qa/qa3316-account-check.php`, `scripts/qa/qa3316-batch-d-head-custody.php`, `scripts/qa/qa3316-batch-d-lifecycle.php`; not autoformatted because they are unrelated clean files |
| PHP syntax on changed PHP files; Bash syntax on QA preflight; Python AST parse on QA launcher; Node syntax on source guard | **PASS** | Syntax only |
| Blade compiler (four changed templates) | **PASS** | Framework Blade compiler, anonymous components, token parsing; no Laravel bootstrap or dotenv read |
| Latest-source Vite production build | **PASS** | External output/cache and empty env directory under `/tmp/opencode`; known optional `fontaine` fallback warning; no repo build output or dependency changes |
| Composer manifest/platform checks | **PASS** (`composer validate --no-check-publish`; `composer check-platform-reqs`, PHP 8.5.11) | No dependency changes |
| NPM installed dependency inventory | **PASS** (`npm ls --depth=0`) | Existing pinned/local packages only; no network upgrade |
| `git diff --check` | **PASS** | Whitespace only |

The offline suite now passes 667/667. Three source-contract checks were added for supported runner routing and legacy-runner refusal. The H0-prefixed guard tests current QA source; no frozen-candidate bytes were read or restored, and none of the H0 run's 29 failures/errors is resolved by that change. The full PHP Unit/Feature suite is not accepted by the focused 51-test pure selection. Passing offline checks do not prove rendered portal persistence, HTTP authorization, database transactions, worker process bounds, real devices or provider delivery.

## Source and test additions prepared for protected acceptance

- `tests/Feature/MemberEmailWorkflowTest.php` now includes database-backed queue-worker cases using Laravel `queue:work --once` and array/failing fake transports: enabled delivery, duplicate suppression, disabled release then re-enable, changed/unverified recipient suppression and a failed job that leaves the intent unsent. None ran.
- `tests/Feature/ContactTest.php` now exercises the Contact Mailable through Laravel's database queue worker with `ArrayTransport`, checking recipient, reply-to, subject and queue completion. It is authored but not run.
- Composer and CI PHPUnit use `scripts/qa/test-phpunit.sh`; npm's browser command is offline-only, and live browser scripts use the guarded wrapper. The old schema-creating PHPUnit and async-mail smoke entry points now refuse before database/mail effects.
- `tests/Feature/Phase3BWorkflowTest.php` includes a CFIM/CHEAR/CADS email-recipient lifecycle case for PH submit → CM review → FO decision → explicit completion.
- `tests/Feature/DocumentWorkflowTest.php` includes recipient-intent checks across all three committees for CM assignment and approved document notification.
- `tests/browser/all-committee-workflow.mjs` now requires persisted explicit completion after FO approval for every committee/demo slot; it verifies the reloaded detail and that the completion action disappears.
- The obsolete `guest-requests.mjs` browser script is excluded from proposed current acceptance because it seeds guest actors and asserts public anonymous signed imports. This follows the required account-only internal-request policy; `GuestImportTest.php` remains to verify the closed-by-default gate.
- `resources/views/admin/members.blade.php` restores the existing card/table view control and shared assignment component columns; the table uses semantic headers/caption and a keyboard-scrollable named region. Card view remains the default. The existing `public/css/workspace-reference.css` owns the small view visibility/overflow rules; no stylesheet was added.
- Shared member committee-request filters expose the backend-supported assignment filter. The duplicate member status alert was removed in favor of the shared toast. Both committee-request detail views expose the existing reference-copy and curated print-summary controls.
- `scripts/qa/preflight.sh` now checks the exact schema-scoped grant shape before migration/reset. This changes source-pinned QA launcher fingerprints; old approvals cannot be reused.

The new/expanded Feature tests above have **not run**. Their code is not evidence of runtime acceptance.

## Current functional matrix and release state

The 124-unit inventory remains **0 COMPLETE AND VERIFIED / 114 IMPLEMENTED BUT UNVERIFIED / 2 PARTIALLY IMPLEMENTED / 0 BROKEN / 0 MISSING / 6 BLOCKED / 2 NOT APPLICABLE**. No status was promoted from these checks. The 2 partial areas remain safe destructive storage maintenance and worker/intent failure recovery. The six blocked units include H0 evidence, final current-source baseline acceptance, restore policy, legacy guest cutover and external integration disposition.

`RELEASE_READINESS_CHECKLIST.md` records the source identity, decision sheet, operational storage-monitoring plan, release include/exclude boundaries and the precise remaining sign-offs. Production and feature freeze remain NO-GO.
