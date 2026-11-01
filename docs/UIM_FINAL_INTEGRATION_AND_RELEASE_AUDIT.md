# UIM Final Integration and Release-Readiness Audit

> Mode: **read-only audit** (no application code, tests, migrations, permissions,
> dependencies, or deployments were changed during this pass).
> Date: 2026-10-17
> Audited commit: `60b3fec` (`main`) with a **dirty worktree** containing the
> implementation under audit (59 modified + 30 untracked paths).
> Runtime verified: PHP 8.5.11, Laravel 13.35.0, PHPUnit 12.5.38, MySQL,
> Vite 8.3.4, Node 25.2.1.
> Test database: **`chs_uim_test`** (configured and actual), `APP_ENV=testing`,
> `MAIL_MAILER=array`, `QUEUE_CONNECTION=sync`.
> Verdict: **PARTIAL** (see §11).

> **Current test-safety note:** This is a historical 17 October audit. Its
> `UIM_TEST_EXISTING_SCHEMA=1` execution mode has since been removed because
> it cannot guarantee committed-write isolation for every test or spawned
> process. New Laravel tests must use an explicit disposable schema through
> [`scripts/qa/test-phpunit.sh`](../scripts/qa/test-phpunit.sh); see the
> [Phase 7 security/performance verification](../qa-audit/PHASE_07_SECURITY_PERFORMANCE_VERIFICATION.md).

---

## 0. Preservation of existing findings

Earlier audit documents were treated as the historical record and were **not
overwritten**. This file consolidates their conclusions and appends the result
of the read-only verification pass:

| Document | Prior conclusion | Status in this pass |
| --- | --- | --- |
| `docs/UIM_AUTONOMOUS_IMPLEMENTATION_PROMPTS_AND_RESULTS.md` | Six-phase implementation, final verdict **PARTIAL**. Phases 1–5 PASS. PARTIAL because `PublishingTest` failed, destructive suites were unrun, and live transport was unverified. | Preserved. The `PublishingTest` failure is **no longer reproducible**; the other two PARTIAL reasons still hold. |
| `docs/UNIFIED_DOCUMENT_REQUEST_AND_FULFILLMENT_AUDIT.md` | Unified design, role matrix, P0–P2 roadmap, decisions. | Preserved. Used as the checklist for §2. |
| `docs/DOCUMENT_SHARING_AND_FULFILLMENT_AUDIT.md` | Internal sharing/fulfillment design and gaps. | Preserved. |
| `docs/UIM_PENDING_TASKS_AUDIT.md` | Read-only pending-task baseline (ANL-01, TEST-01, SEC-01, SEC-02, DEP-01, OPS-01). | Preserved. Cross-referenced where still relevant. |

**Important:** the worktree already contained the implementation and the
bug-fix edits from the earlier audit step when this read-only pass began. This
pass verified those edits and the surrounding behaviour; it did not add or
modify any of them. Where this document says a bug is "fixed", it means **the
fix is present in the audited worktree and was verified**, not that this pass
edited code.

---

## 1. Scope, method, and constraints

### 1.1 What was verified

- P0/P1/P2 implementation against the actual code (not against the prior prose).
- Authorization and policy boundaries for every role, including guests.
- Internal request/offer → approval → delivery → download → acknowledgement.
- Guest CFIM/CHEAR delivery → download → receipt, and CADS tracking → receipt.
- Admin Send, expiry workers, grant revoke/extend, recovery.
- Security properties: signed capability URLs, token hashing, single use,
  replay/expiry, fail-closed scoping, private storage, no binary oversharing.
- UI/UX rendering and responsive behaviour via rendered fixtures.
- Migrations, commands, formatting, Blade compilation, asset build.

### 1.2 Constraints observed

- `UIM_TEST_EXISTING_SCHEMA=1` was set for every PHP test command. `tests/TestCase.php`
  rejects `DatabaseMigrations`/`DatabaseTruncation` traits, migration commands,
  `db:wipe`, and any `CREATE/ALTER/DROP/TRUNCATE/RENAME` SQL in this mode, and
  asserts the real connection is `chs_uim_test` in `testing`.
- No `migrate:fresh`, `db:wipe`, destructive rollback, resetting browser
  harness, seed command, production change, or deployment was run.
- No `.env*`, credential, private file, or personal data was read or printed.
- No `composer.json` / `package.json` / lockfile change exists in the worktree.

### 1.3 Method for evidence classification

- **Verified** — exercised by an automated check in this pass, or directly
  established by reading the executing code plus a passing regression test.
- **Assumed / not empirically verified** — reasoned from code but not executed
  under realistic infrastructure (real SMTP, real queue worker, simultaneous
  processes, production topology).

---

## 2. P0 / P1 / P2 status

Statuses are based on the roadmap in
`docs/UNIFIED_DOCUMENT_REQUEST_AND_FULFILLMENT_AUDIT.md` §9.

### 2.1 P0 — correctness and operational control

| # | Item | Status | Evidence |
| --- | --- | --- | --- |
| 1 | Admin Send skips already-active recipients and reports counts | **PASS** | `DocumentFulfillmentTest::test_mixed_admin_send_skips_existing_recipients_and_notifies_only_new_ones` |
| 2 | `DocumentRequest` completion state (`delivered_at`, `fulfilled_at`, `fulfilled_by`, due date) + acknowledge service/policy/route | **PASS** | Migration `2026_10_17_011008…`; `DocumentRequests::acknowledge`; `DocumentRequestPolicy::acknowledge`; `test_receipt_requires_requesting_context_live_access_and_is_single_use` |
| 3 | Requester "lapsed" notice + owning-committee expiry notice, once per cycle | **PASS** | `ExpireShares`; `test_request_expiry_notices_are_once_per_expiry_cycle`; `test_legacy_expiry_reminders_are_not_repeated_on_upgrade` |
| 4 | Request due date + overdue filter/chip | **PASS** | `due_at` column; `test_overdue_is_only_outstanding_and_legacy_approval_is_not_backfilled` |
| 5 | Executive read-only oversight of the internal board | **PASS** | `DocumentRequestPolicy::view`; `Admin\RequestController::index`; `test_executive_oversight_exposes_metadata_not_private_guest_details_or_binaries`; `test_all_executive_positions_have_metadata_only_not_guest_or_document_write_authority` |

### 2.2 P1 — request-to-fulfillment experience

| # | Item | Status | Evidence |
| --- | --- | --- | --- |
| 6 | Upload-and-fulfill inside the request; prepared file keeps full approval; `fulfilled` still needs acknowledgement | **PASS** | Migration `…_011311…`; `DocumentRequests::deliverPreparedDocument`; `test_upload_for_request_uses_full_workflow_then_delivers_but_never_fulfills`; `test_prepared_restricted_or_missing_document_never_delivers_and_stale_owners_cannot_extend` |
| 7 | Owning-committee release/extend of request-sourced grants | **PASS** | `DocumentRequestPolicy::manageGrant`; `test_owning_context_can_extend_or_release_only_request_sourced_nonrestricted_grants` |
| 8 | Admin override/reassign + comments, reasoned recovery | **PASS** | `test_comment_and_reasoned_admin_recovery_preserve_audit_and_reject_executive_writes`; `test_sensitive_admin_can_use_the_rendered_operational_fulfillment_link` |
| 9 | Guest lifecycle states + completion per mode (no `closed`) | **PASS** | Migration `…_011603…`; `GuestRequest::lifecycleLabel`; `test_signed_import_through_review_delivery_download_and_receipt_for_all_guest_modes` |
| 10 | Guest grant revoke + `guest-deliveries:expire` without deleting files/history | **PASS** | `ExpireGuestDeliveries`; `test_revocation_and_expiry_invalidate_receipt_without_deleting_files` |

### 2.3 P2 — cohesion and polish

| # | Item | Status | Evidence |
| --- | --- | --- | --- |
| 11 | Link `CommitteeRequest` ↔ document fulfillment without merging tables | **PASS** | Migration `…_012000…`; `test_operational_fulfillment_link_is_optional_authorized_and_has_no_transition_side_effect` |
| 12 | Request-specific known-document targeting | **PASS** | `requested_document_id`; `test_known_document_targeting_is_visible_approved_nonrestricted_and_context_scoped` |
| 13 | Email channel for request/guest notifications | **PARTIAL** | Guest delivery/ack/status mail and queued jobs exist; internal request notifications remain `['database']` only (`RequestReceived`, `RequestShareStatus`). `TODO: verify` production mail transport. |
| 14 | Naming/unification + "which request do I use?" helper | **PASS** | `<x-request-workflow-help />` on 6 admin/member/guest surfaces |
| 15 | Failure-path surfaces | **PASS** | `GuestDeliveryFailed`; failed-attempt/retry UI; `test_failed_delivery_records_generic_error_and_retries_once`; `test_repeated_job_failure_is_notified_once_without_secrets` |

### 2.4 Integration fixes carried in the worktree

| Fix | Status | Evidence |
| --- | --- | --- |
| Receiving-committee acknowledgement required (no auto-fulfill) | **PASS** | `DocumentRequests::acknowledge`; `DocumentRequestPolicy::acknowledge` |
| Explicit guest receipt required (GET never fulfils) | **PASS** | `GuestAcknowledgementController`; `GuestDeliveries::acknowledge` |
| CADS uses tracking mode + separate receipt invitation | **PASS** | `GuestRequestPolicy::inviteReceipt`; `test_cads_tracking_requires_its_own_explicit_receipt_and_never_document_delivery` |
| No `closed` state; expiry preserves files | **PASS** | `ExpireGuestDeliveries`; retention assertions |
| Executive identity-free guest queue | **PASS** | `GuestRequest::scopeOversightFor` selects `id, reference, committee_key, status, submitted_at` only |
| Admin Send reports skipped recipients | **PASS** | `test_mixed_admin_send_skips_existing_recipients_and_notifies_only_new_ones` |

---

## 3. Role-by-role results

Role primitives are in `app/Models/User.php`:
`ROLE_ADMIN` (`adviser` = super, `null` = legacy admin, `executive`),
`ROLE_MEMBER`; committee scope comes from **active** assignments and fails
closed for unknown keys (`committeeKeys()`).

| Role | Verified capability / boundary | Evidence |
| --- | --- | --- |
| **Adviser (super admin)** | Full administrative scope; can bypass committee scope; can decide/recover/Admin Send; can deliver guest documents. Cannot self-approve own request. | Policies; `AdministratorSafeguardsTest`; `DocumentFulfillmentTest` |
| **Legacy admin** (`admin_role=null`) | Same sensitive-administration scope during the transition period, subject to the same separation-of-duties checks. | `canManageSensitiveAdministration()`; safeguards tests |
| **Executive (President / VP Internal / VP External)** | Read-only metadata oversight of internal requests and active shares; identity-free guest oversight; **no** document binary, guest identity, guest write, decision, or recovery authority. | `test_all_executive_positions_have_metadata_only_not_guest_or_document_write_authority`; `test_executive_oversight_exposes_metadata_not_private_guest_details_or_binaries` |
| **CFIM / CHEAR member** | Scoped to active committee(s); may request/offer, decide requests targeted at own committee (never own row), upload for a request, extend/release request grants, comment, review/deliver guest requests when configured as reviewer/approver. | `DocumentFulfillmentTest`; `GuestReviewTest`; `RequestsTest` |
| **CADS member** | Tracking mode only. `isSecretariat()` + active CADS assignment is required to assign a tracking number and invite the tracking receipt. No document delivery for CADS. | `GuestRequestPolicy::assignTrackingNumber` / `inviteReceipt`; `test_cads_tracking_requires_its_own_explicit_receipt_and_never_document_delivery` |
| **Multi-committee member** | Must select the acting committee; cannot decide own request; receipt requires the receiving context; mismatched context is denied. | `test_multi_committee_actor_must_select_receiving_side_and_cannot_be_decider`; `test_stale_loaded_memberships_do_not_authorize_receipt_in_the_service` |
| **Unassigned / unknown-committee member** | Fail closed: no committee → no request, offer, request visibility, or guest visibility. | `committeeKeys()` known-key filter; `scopeVisibleTo` `whereRaw('1 = 0')` |
| **Guest (no login)** | Only signed, throttled download and receipt capabilities; no portal access; no internal attachments; cannot fulfil by opening a page or by GET. | `GuestDownloadController`; `GuestAcknowledgementController`; `test_receipt_cannot_be_guessed_expired_or_used_after_revocation_or_eligibility_loss` |

**Executive position matrix** is explicitly covered by
`DocumentFulfillmentTest::test_all_executive_positions_have_metadata_only_not_guest_or_document_write_authority`
(President, VP Internal, VP External).

---

## 4. End-to-end workflow results

### 4.1 Internal request → approval → delivery → download → acknowledgement

**Verified PASS.**

1. A member of the requesting committee creates a request (or a targeted offer).
2. The **target** committee decides; the creator cannot decide their own row;
   executives cannot decide.
3. Approval creates a request-sourced share with expiry; Admin Send can also
   grant, skipping recipients who already have active access.
4. `delivered_at` and `delivered_document_ids` are recorded only when an
   approved, non-restricted, committee-matching file is actually available.
5. The **receiving** committee downloads through a policy-checked route.
6. `fulfilled_at` is set only by that receiving committee's explicit
   acknowledgement, with live access re-checked, and **single use** (409 on a
   second receipt). The uploader cannot acknowledge their own file.

Evidence:
`test_receipt_requires_requesting_context_live_access_and_is_single_use`,
`test_expired_or_missing_delivery_cannot_be_acknowledged`,
`test_accepted_offer_recipient_can_confirm_but_uploader_cannot_confirm_their_own_file`,
`test_lapsed_delivery_is_not_presented_as_live_on_the_request_board`.

### 4.2 Offer path (no request)

**Verified PASS.** The accepting recipient may acknowledge; the uploader may
not. Restricted files are still excluded from offer delivery.

### 4.3 Upload-and-fulfill / prepared document

**Verified PASS.** The prepared file keeps the full document approval workflow.
It auto-delivers only after approval, and delivery is blocked for restricted,
missing, wrong-committee, or stale-owner cases. Approval delivers but **does not
fulfil**; acknowledgement is still required.

### 4.4 Expiry and recovery

**Verified PASS.** `shares:expire` is idempotent per expiry cycle, rechecks the
expiry under lock after snapshot selection, and records lapsed/reminder
activities once. `guest-deliveries:expire` records expiry and clears receipt
tokens **without deleting files or history**. Reasoned admin recovery is
audited; executives are denied.

### 4.5 Guest CFIM / CHEAR

**Verified PASS (fixture-level end-to-end).**

Signed import → review → approval → delivery queue → signed download (expiry,
limit, revocation, token) → explicit receipt → `fulfilled_at`. Negative paths
verified: delayed/revoked/wrong-recipient delivery sends no mail; guessed,
expired, revoked, or eligibility-lost receipts are rejected; GET does not
mutate.

Evidence:
`test_signed_import_through_review_delivery_download_and_receipt_for_all_guest_modes`,
`test_signed_download_enforces_expiry_limit_revocation_and_token`,
`test_delayed_revoked_or_wrong_recipient_delivery_does_not_send_mail`.

### 4.6 Guest CADS

**Verified PASS.** CADS never delivers documents. The Secretariat assigns a
tracking number (one-time, audited), then sends a separate expiring receipt
invitation. Receipt requires `status=approved`, a tracking number, and no prior
`ack_grant_id`. It cannot fulfil before approval.

Evidence:
`test_cads_receipt_cannot_fulfill_before_approval_and_expiry_is_visible`,
`test_cads_tracking_requires_its_own_explicit_receipt_and_never_document_delivery`.

### 4.7 Notification commit boundary

**Verified PASS.** `RequestReceived`, `OfferReceived`, `RequestDecided`,
`AdminSendReceived`, `ShareExpiring`, `GuestStatusMail`, `SendGuestDelivery`,
and `SendGuestAcknowledgement` all defer until commit (`afterCommit`), so a
rolled-back transition cannot announce success. Unit guard:
`tests/Unit/FulfillmentQueueBoundaryTest.php`.

---

## 5. Bugs found and fixed

> All fixes below were already present in the audited worktree. This read-only
> pass verified them and did not edit code.

| ID | Severity | Finding | Status | Evidence |
| --- | --- | --- | --- | --- |
| BUG-01 | P1 (test correctness) | `PublishingTest` asserted **3** CMS editor panels; the app intentionally renders **4** (`hero`, `nav`, `leadership`, `branding`). The failure was a stale test, not an app defect. | **Fixed in worktree** | `resources/views/admin/content.blade.php`; corrected assertion; test passes |
| BUG-02 | P1 (global rendering) | An unescaped `@push('quick-actions')` inside a CSS comment in `resources/views/layouts/base.blade.php` opened a Blade push section that was never closed, leaking an output buffer on every page using the base layout. This is the root cause of the PHPUnit **risky** warnings. | **Fixed in worktree** (`@@push`) | Compiled view contains a literal `@push` and no `startPush`; `--fail-on-risky` exits 0 |
| BUG-03 | P1 (accessibility) | The modal focus trap omitted `<summary>` and could focus disabled/invisible controls. | **Fixed in worktree** | `public/js/uim-confirm.js`; browser harness "modal focus trap" check |
| BUG-04 | P1 (workflow) | A CADS receipt could be invited/validated before approval. | **Fixed in worktree** | `GuestRequestPolicy::inviteReceipt`; `GuestDeliveries::validateAcknowledgement`; `SendGuestAcknowledgement`; regression test |
| BUG-05 | P1 (worker crash) | `shares:expire` could crash when an admin removed an expiry after the snapshot was selected. | **Fixed in worktree** | Null/`> now()+1d` recheck under `lockForUpdate`; `test_expiry_worker_rechecks_changed_expiry_after_snapshot_selection` |
| BUG-06 | P1 (data integrity) | Notifications/mail could be sent for a transition that later rolled back. | **Fixed in worktree** | `afterCommit` on six notifications/mails + two jobs; `FulfillmentQueueBoundaryTest` |
| OPS-01 | P2 (style) | `pint --test --dirty` reports drift in 5 files. | **Open** | See §8.5 |
| DOC-01 | P2 (documentation) | `docs/agents/security-and-gotchas.md` still says the 3-vs-4 panel failure is the latest full-suite result and asks to `TODO: verify` it. | **Open** | Lines 45–54; now superseded by this report |

No unresolved P0/P1 application bug was found in the reviewed scope.

---

## 6. Security verification

### 6.1 Verified controls

| Area | Result | Evidence |
| --- | --- | --- |
| Authorization | Every state-changing controller action authorizes through a policy or `Gate`; scoped `visibleTo` queries return 404 for outsiders. | `Admin\RequestController`, `Member\RequestController`, `GuestRequestController`, services |
| Fail-closed committee scope | Only **active** assignments with known committee keys count; unknown/unassigned users get no rows and no actions. | `User::committeeKeys()`; `GuestRequest::scopeVisibleTo`; `DocumentRequestPolicy` |
| Separation of duties | Requester cannot decide own request; uploader cannot acknowledge own file; reviewer cannot approve own review; executive cannot write. | `DocumentRequestPolicy::decide`/`acknowledge`; `DocumentRequests::acknowledge`; `GuestRequestPolicy` |
| Private binaries | `documents` disk is `local`/`s3` with `visibility=private`, `serve=false`; no public URL; downloads stream through policy-checked controllers. | `config/filesystems.php` |
| Guest capabilities | Signed URLs (`hasValidSignature`), 64-hex token compared with `hash_equals`, SHA-256 hash at rest, expiry, download limit, revocation, status/eligibility recheck. | `GuestDownloadController`; `GuestDeliveries` |
| Single use | Receipt nulls `ack_token_hash`; second acknowledgement returns 409; GET never writes. | `GuestDeliveries::acknowledge`; receipt tests |
| CADS separation | Tracking mode cannot deliver documents; receipt requires approval + tracking number. | `GuestRequestPolicy`; CADS tests |
| Replay / throttling | Public download `60/min`, receipt GET `20/min`, receipt POST `10/min`; portal mutations throttled (5–20/min). | `routes/web.php` |
| CSRF | Receipt POST includes `@csrf` and posts to the signed URL. | `resources/views/guest-forms/receipt.blade.php` |
| Queue payload secrecy | Delivery/ack jobs implement `ShouldBeEncrypted`; tokens are passed to the job, not persisted in the notification body. | `SendGuestDelivery`, `SendGuestAcknowledgement` |
| Rolled-back notifications | Deferred with `afterCommit`. | `FulfillmentQueueBoundaryTest` |
| Executive data exposure | Guest oversight selects metadata columns only; requester identity, answers, attachments, and capability URLs are unavailable. | `GuestRequest::scopeOversightFor`; oversight test |

### 6.2 Pre-existing gaps (not introduced by this work)

| Risk | Severity | Note |
| --- | --- | --- |
| No global HTTP security headers | P2 | Only per-download/receipt responses set `X-Content-Type-Options`/`Referrer-Policy`/CSP. `SEC-01` in `UIM_PENDING_TASKS_AUDIT.md` remains open. |
| `trustProxies(at: '*')` | P2 (deployment) | Safe only behind a trusted reverse proxy; confirm the target topology before release. |
| No signed-URL host pinning documented | P2 (deployment) | Signed URLs depend on correct `APP_URL`/HTTPS; verify in the target environment. |
| Internal notifications are database-only | P2 | In-app bell works; no email channel. `TODO: verify` whether email is required. |

No authentication bypass, IDOR, unsigned capability access, or private-file
disclosure was found in the reviewed scope.

---

## 7. UI/UX and responsive findings

### 7.1 Browser verification

- Harness: `tests/browser/fulfillment-ui.mjs` (offline; serves synthetic
  rendered HTML from a temporary local file plus repository static assets,
  blocks all other requests, and makes **no server/DB writes**).
- Coverage: **14 surfaces × 3 viewports (360 / 768 / 1440) = 384 checks**,
  `reducedMotion: 'reduce'`.
- Result: **384 checks, 0 findings, exit 0.**
- Checks include: page overflow, `lang="en"`, named buttons, CMS keyboard tabs
  and single visible panel, modal initial focus, modal overflow, clipped title,
  required-field validation, 35-Tab focus trap, Escape close, focus
  restoration, and zero JavaScript errors.
- Screenshots: temporary local screenshot directory; path omitted.

### 7.2 Verified UI behaviours

- Role-specific cards/labels render without nested forms; duplicate IDs are
  absent; the CMS exposes exactly one visible panel server-side.
- Executive oversight uses a metadata-only card; internal request modals have a
  clear close control; long unbreakable references wrap.
- `x-request-workflow-help` explains the three request types on all six
  relevant surfaces.
- Status badges reflect derived lifecycle (`lapsed`, `expired`, `revoked`,
  `receipt pending`, `fulfilled`) rather than optimistic success.
- Member table stacks with `data-label` pseudo-headings under 768 px;
  `x-avatar` shows one circle with initials behind a failed image.
- Portal surfaces are neutral (no brown/tan); the public landing page keeps its
  warm palette.

### 7.3 Not verified

- Real screen-reader output, real iOS/Android devices, zoom/reflow at 400 %,
  and browser-specific font rendering. The fixture harness is strong evidence
  for layout/interaction but is not a substitute for manual assistive-tech
  testing.

---

## 8. Exact commands, counts, and warnings

All PHP test commands used `UIM_TEST_EXISTING_SCHEMA=1`. The harness reports a
machine-readable summary, so results are quoted exactly as returned.

### 8.1 Broad safe suite (primary regression evidence)

```sh
FEATURES=$(ls tests/Feature/*Test.php | grep -vE 'DirectDocumentShareMigrationTest\.php|Phase3BConcurrencyTest\.php')
UIM_TEST_EXISTING_SCHEMA=1 php artisan test --compact tests/Unit $FEATURES
```

Result: **476 tests, 474 passed, 2 skipped, 3,991 assertions, exit 0.**

Repeated with `--fail-on-risky`: **same 476/474/2/3,991, exit 0** — therefore
**0 risky tests** in the tested set.

The 2 skips are `PublishingTest` image-fixture cases gated on the **GD**
extension, which is absent from this environment (`php -m` shows `pdo_mysql`
but not `gd`). This is an environment limitation, not an app failure.

### 8.2 Focused fulfilment suite

```sh
UIM_TEST_EXISTING_SCHEMA=1 php artisan test --compact \
  tests/Feature/PublishingTest.php \
  tests/Feature/FulfillmentUiTest.php \
  tests/Feature/DocumentFulfillmentTest.php \
  tests/Feature/GuestDeliveryTest.php \
  tests/Feature/GuestReviewTest.php \
  tests/Feature/AdministratorSafeguardsTest.php \
  tests/Feature/DocumentWorkflowTest.php \
  tests/Unit/FulfillmentQueueBoundaryTest.php
```

Result: **110 tests, 108 passed, 2 skipped, 1,959 assertions, exit 0.**
`FulfillmentUiTest` alone: **1 test, 1,066 assertions.**

### 8.3 PublishingTest and risky warnings

```sh
UIM_TEST_EXISTING_SCHEMA=1 vendor/bin/phpunit tests/Feature/GuestDeliveryTest.php \
  tests/Feature/DocumentFulfillmentTest.php tests/Feature/FulfillmentUiTest.php \
  tests/Feature/PublishingTest.php --fail-on-risky
```

Result: **56 tests, 54 passed, 2 skipped, 1,586 assertions, exit 0** — no risky
tests.

**Investigation of the failing `PublishingTest`**

- The failing case was
  `test_content_page_renders_one_visible_panel_and_no_nested_forms`.
- The view `resources/views/admin/content.blade.php` intentionally defines
  **four** tabs/panels: `hero`, `nav`, `leadership`, `branding`.
- The old assertion expected **3** and a visible panel named `site`.
- Conclusion: **the assertion was stale; the application behaviour is correct.**
  The worktree test now asserts 4 panels, `aria-controls` wiring, correct
  `aria-selected`, one visible (`hero`) panel at server render, and no nested
  forms.

**Investigation of the risky warnings**

- The only template-level output-buffer imbalance found was the unescaped
  `@push('quick-actions')` in a CSS comment in `layouts/base.blade.php`. Blade
  compiled it into a `startPush()` with no matching `endPush()`, leaving an open
  output buffer; PHPUnit reports that as risky.
- After the `@@push` escape, the compiled views contain a literal `@push` and no
  stray `startPush`, `FulfillmentUiTest` asserts `ob_get_level()` is unchanged
  after rendering, and `--fail-on-risky` passes.
- I also checked the Blade comment in
  `resources/views/components/quick-actions.blade.php`; its `@push` compiles
  safely (no `startPush` emitted). No other unescaped `@push` in a non-Blade
  comment was found.
- **Verified:** the warnings are gone. **Strongly supported (not separately
  instrumented):** this template leak was their cause.

### 8.4 Destructive suites — blocked by the safety guard

```sh
UIM_TEST_EXISTING_SCHEMA=1 php artisan test --compact tests/Feature/DirectDocumentShareMigrationTest.php
UIM_TEST_EXISTING_SCHEMA=1 php artisan test --compact tests/Feature/Phase3BConcurrencyTest.php
```

Both abort immediately with
`RuntimeException: Migration/truncation test traits are prohibited in
existing-schema mode.` (`tests/TestCase.php:19`). These are **not application
failures**; they are **not executed** because they require schema rollback /
`DatabaseMigrations`. They must be run in a disposable schema by a stronger
environment.

### 8.5 Static and build checks

| Command | Result |
| --- | --- |
| `php artisan view:cache` | **PASS** — "Blade templates cached successfully." |
| `npm run build` | **PASS** — Vite 8.3.4, 3 modules, `app-*.js` 0.00 kB. |
| `php -l` over all changed/new `.php` files | **0 syntax failures.** |
| `git diff --check` | **exit 0** (no whitespace errors). |
| `vendor/bin/pint --test --dirty --format agent` | **FAIL (style only)** |

Pint drift (5 files; no functional impact):

1. `app/Models/GuestRequest.php` — `unary_operator_spaces`,
   `not_operator_with_successor_space`, `blank_line_before_statement`
2. `tests/Feature/GuestDeliveryTest.php` — `fully_qualified_strict_types`,
   `braces_position`, `statement_indentation`, `blank_line_before_statement`,
   `ordered_imports`
3. `tests/Feature/DocumentFulfillmentTest.php` — `fully_qualified_strict_types`,
   `ordered_imports`
4. `tests/Feature/FulfillmentUiTest.php` — `fully_qualified_strict_types`,
   `ordered_imports`
5. `tests/Unit/FulfillmentQueueBoundaryTest.php` — `fully_qualified_strict_types`,
   `ordered_imports`

This pass did **not** run Pint in write mode, because the task is read-only.

### 8.6 Known warnings

- Vite: `Optimized font fallbacks require the optional "fontaine" package.`
  Pre-existing, optional; no dependency was added.
- GD absent → 2 skipped image-fixture tests.
- Broad MySQL `RefreshDatabase` vs migration/truncation interference is avoided
  by excluding the two destructive suites; no missing-table/column errors
  occurred in the 476-test run.

### 8.7 Worktree state

- 59 modified files, 30 untracked files, 1,336 insertions / 229 deletions
  (tracked diff).
- No `composer.json`, `package.json`, lockfile, or `.env*` change.
- Nothing was staged, committed, pushed, deployed, or migrated during this pass.

---

## 9. Migration and deployment requirements

### 9.1 Migrations (additive only)

All four are additive, nullable/back-filled-safe, and their `down()` methods
throw to preserve lifecycle history:

1. `database/migrations/2026_10_17_011008_add_fulfillment_fields_to_document_requests_table.php`
   — `delivered_at`, `delivered_document_ids` (JSON), `fulfilled_at`,
   `fulfilled_by`, `due_at` (indexed).
2. `database/migrations/2026_10_17_011311_add_prepared_document_to_document_requests_table.php`
   — `fulfillment_document_id` (nullable FK).
3. `database/migrations/2026_10_17_011603_add_guest_fulfillment_fields.php`
   — guest `delivered_at`, `fulfilled_at`, receipt hash/expiry/grant fields;
   `guest_delivery_grants.expired_at`.
4. `database/migrations/2026_10_17_012000_add_optional_request_fulfillment_links.php`
   — `document_requests.requested_document_id`,
   `committee_requests.document_request_id`.

They are applied to the audited `chs_uim_test` schema; the PHP suite that uses
the new columns passes, which is the evidence that the schema is present.

### 9.2 Deployment checklist (not performed)

1. Review and apply the four migrations **in order** on the target database.
2. Deploy templates and static assets; `npm run build`.
3. Refresh route/config/view caches as appropriate.
4. Restart queue workers for the **`notifications`** queue (jobs are
   `ShouldBeEncrypted` and `afterCommit`).
5. Ensure the scheduler runs:
   - `shares:expire` — daily
   - `guest-deliveries:expire` — hourly (`withoutOverlapping`)
6. Verify private `documents` storage is writable and not publicly served.
7. Verify HTTPS + correct `APP_URL`/trusted proxies so signed download/receipt
   URLs validate.
8. Verify a real mail transport for the guest delivery/ack/status mails.
9. Confirm `notifications` queue processing and retry/monitoring.
10. Do **not** run the throwing `down()` methods as a rollback strategy; use a
    reviewed forward migration.

No production migration, worker restart, mail send, or deployment was performed
or claimed.

---

## 10. Outstanding risks and unverified behaviour

| # | Risk | Severity | Status |
| --- | --- | --- | --- |
| R1 | `DirectDocumentShareMigrationTest` (schema rollback) unrun | P1 (verification gap) | Blocked by safety guard; needs a disposable schema |
| R2 | `Phase3BConcurrencyTest` (DatabaseMigrations + subprocess) unrun | P1 (verification gap) | Blocked by safety guard; needs a disposable schema |
| R3 | Real SMTP acceptance/mailbox delivery | P1 (verification gap) | Unverified; tests use `MAIL_MAILER=array` |
| R4 | Real queue worker (async) behaviour | P1 (verification gap) | Unverified; tests use `QUEUE_CONNECTION=sync` |
| R5 | Simultaneous multiprocess races (double decision, double receipt, double download at the limit) | P2 | Locks/serial retries tested; true parallel races not load-tested |
| R6 | Pint style drift in 5 files | P2 | Open; run `vendor/bin/pint --dirty` in a write-enabled step |
| R7 | No global HTTP security headers (`SEC-01`) | P2 | Pre-existing; separate hardening task |
| R8 | `trustProxies('*')` / signed-URL host configuration | P2 (deployment) | Must be verified in the target topology |
| R9 | Internal request email channel absent | P2 | Guest mail exists; internal notifications are database-only |
| R10 | GD extension absent | Environment | 2 PublishingTest image fixtures skipped |
| R11 | Stale `TODO: verify` in `docs/agents/security-and-gotchas.md` about the panel count | Documentation | Resolve in the same change that updates docs |
| R12 | Worktree is uncommitted/unreviewed | Release process | Commit/review only when requested |
| R13 | Real-device / screen-reader accessibility | P2 | Fixture harness only; manual AT pass recommended |
| R14 | Production storage/queue/session/scheduler topology | P1 (deployment) | `TODO: verify` in the actual environment |

### 10.1 Explicitly not claimed

- That the full PHPUnit suite passes. The two destructive suites cannot run
  under the no-destructive-schema restriction.
- That mail reaches a real mailbox, that an async worker processes the
  `notifications` queue, or that two application processes cannot interleave.
- That production infrastructure, storage, sessions, scheduler, or proxies are
  configured correctly.
- That the worktree has been reviewed, committed, or deployed.

---

## 11. Verdict

### **PARTIAL — implementation verified, release not yet proven**

**Why not PASS**

1. Two test suites that exercise schema rollback and true migration/concurrency
   behaviour **cannot be executed** under this task's no-destructive-schema
   restriction (`R1`, `R2`).
2. Real SMTP delivery, a real queue worker, and simultaneous multiprocess races
   are **not empirically verified** (`R3`, `R4`, `R5`).
3. Formatting is not clean (`R6`), one documentation note is stale (`R11`), and
   a pre-existing security-hardening gap remains (`R7`).
4. The worktree is uncommitted and unreviewed (`R12`).

**Why not BLOCKED**

- No unresolved **security-critical** or **data-integrity** blocker was found.
- The broadest safe suite is green: **476 tests, 474 passed, 2 skipped, 3,991
  assertions, exit 0**, with **0 risky** tests under `--fail-on-risky`.
- Guest and internal fulfilment flows, including negative paths, pass focused
  end-to-end tests.
- The previously reported `PublishingTest` failure is resolved and was a stale
  assertion, not an application defect.
- The UI fixture harness reports **384 checks, 0 findings** across three widths.

**Conditions to move from PARTIAL to PASS**

1. Run `DirectDocumentShareMigrationTest` and `Phase3BConcurrencyTest` in a
   disposable schema.
2. Exercise one real end-to-end delivery with a real queue worker and a real
   mailbox (or a provider sandbox), including failure/retry.
3. Run a parallel-process race check for decision, receipt, and download-limit
   paths.
4. Run `vendor/bin/pint --dirty --format agent` in a write-enabled step and
   update the stale `TODO: verify` panel-count note.
5. Confirm the deployment topology (storage, queue, scheduler, HTTPS,
   trusted proxies, `APP_URL`) and apply the four migrations.
6. Review and commit the worktree.

**Release recommendation:** the reviewed implementation is **functionally ready
for a controlled staging/UAT rehearsal**, but it must **not** be described as
production-ready until the conditions above are satisfied.

---

## Appendix A — Audited surfaces and new files

**New commands/services/jobs:** `ExpireGuestDeliveries`, `SendGuestAcknowledgement`,
`GuestAcknowledgementController`, `GuestAcknowledgementMail`,
`GuestDeliveryFailed`, `RequestShareStatus`.

**New requests:** `LinkDocumentFulfillment`, `ManageGuestDelivery`,
`RecoverGuestRequest`, `AcknowledgeDocumentRequest`, `CommentDocumentRequest`,
`ManageRequestGrant`, `RecoverDocumentRequest`.

**New views/components:** `request-workflow-help`, `guest-forms/receipt`,
`guest-requests/_card`, `guest-requests/_results`, `guest-requests/oversight`,
`emails/guest-acknowledgement`.

**New tests:** `DocumentFulfillmentTest`, `FulfillmentUiTest`,
`FulfillmentQueueBoundaryTest`, `tests/browser/fulfillment-ui.mjs`.

**Changed core files include:** `DocumentRequest`, `DocumentShare`,
`GuestRequest`, `GuestDeliveryGrant`, `DocumentRequests`, `GuestDeliveries`,
`GuestRequests`, `DocumentWorkflow`, `CommitteeRequests`,
`DocumentRequestPolicy`, `GuestRequestPolicy`, `CommitteeRequestPolicy`,
`ExpireShares`, `routes/web.php`, `routes/console.php`, the request/guest/admin
Blade surfaces, and `public/js/uim-confirm.js`.

## Appendix B — Reproduction summary

```sh
# Environment
php -v                                  # 8.5.11
php artisan --version                   # Laravel 13.35.0
php -m | grep -E 'gd|pdo_mysql'         # pdo_mysql only

# Broad safe suite
FEATURES=$(ls tests/Feature/*Test.php | grep -vE 'DirectDocumentShareMigrationTest\.php|Phase3BConcurrencyTest\.php')
UIM_TEST_EXISTING_SCHEMA=1 php artisan test --compact tests/Unit $FEATURES
UIM_TEST_EXISTING_SCHEMA=1 php artisan test --compact --fail-on-risky tests/Unit $FEATURES

# Browser fixtures + offline responsive checks
UIM_TEST_EXISTING_SCHEMA=1 UIM_UI_SNAPSHOTS=1 php artisan test --compact tests/Feature/FulfillmentUiTest.php
node tests/browser/fulfillment-ui.mjs

# Static/build
php artisan view:cache
npm run build
git diff --check
vendor/bin/pint --test --dirty --format agent   # expected to report drift
```

One-line result of this pass: **no P0/P1 application defect or security blocker
found; broad safe suite and 384 browser checks green; PARTIAL pending
destructive suites, live transport/queue/race verification, Pint cleanup, and
deployment topology confirmation.**
