# CADS Integration Findings

This file records repository-grounded discoveries during the audit. Do not
record secrets, credential values, private document contents, or generated
passwords here.

## Audit status

- Audit started: 2026-10-16.
- Worktree was already dirty before this task; unrelated changes must remain.

## Reusable architecture

- One HMAC-authenticated `POST /api/integrations/google-forms/import` route
  already handles both guest and committee pipelines; do not add another
  receiver.
- `AuthenticateGoogleFormImport` selects a configured identity from
  `config/guest_forms.php`, verifies a unique per-form secret, timestamp,
  content type, body size, and constant-time signature.
- `GuestImports` is already the CHEAR/CADS destination for `GuestRequest`,
  including UIM references, response-ID deduplication, original timestamp
  preservation, and private attachment handling.
- `CommitteeImports` is the separate CFIM/CBRRS `CommitteeRequest` path and
  must remain separate from CADS.
- CMS-published `google_form_url` plus local/testing-only URL overrides already
  drive `/request/{committee}` buttons. Existing docs explicitly describe CADS
  as a guest-pipeline source, but the supplied official CADS URL and exact
  editor mapping are not yet verified.
- Apps Script already pins the bound editor form through
  `UIM_GOOGLE_FORM_ID`, signs new and backfill payloads identically, installs
  an idempotent trigger, supports dry-run bounded backfill, retry, failure
  stop, and response-ID idempotency.
- Existing role/policy boundaries include `CommitteeWorkflowAuthorities` for
  `cfim`, `chear`, and `cads`; sidebar visibility is not authorization.
- Existing local verification intentionally proves simulated imports and
  offline script behavior only; it does not prove Google authorization,
  actual field titles, live tunnel delivery, or live backfill.

## Worktree and documentation state

- The worktree was already dirty in many files, including the existing Google
  Forms pipeline, CADS/CHEAR guest handling, committee request UI, tests, and
  localhost docs. These changes may be prior work and are protected.
- `docs/integrations/google-forms/LOCAL_AUDIT.md` records 2026-10-16 audit
  results and says no real response/backfill was performed.
- The localhost guide now covers the disposable CFIM form and separate CADS
  source identity without exposing secrets or changing CFIM settings.

## CADS gaps and decisions

- The responder URL is known, but its `/d/e/...` token must not be used as the
  editor `UIM_GOOGLE_FORM_ID`.
- Exact CADS question titles, item types, required flags, email collection
  mode, and the real editor ID require owner/editor access and must be confirmed
  manually before locking field mapping.
- The user confirmed the interim tracking policy: any non-empty unique value up
  to the configured limit, assigned by the CADS Secretariat, with no invented
  prefix/year/sequence format. The implementation uses the existing
  Secretariat role check.
- The user confirmed that, until a formal format exists, UIM should accept any
  non-empty Secretariat-entered tracking value up to a length limit, enforce
  uniqueness, and record the assigning officer/date/remarks. No prefix, year,
  sequence, or reset rule will be inferred.

## Initial gaps before implementation

- `CommitteeRequest` already has `KIND_TRACKING`, CADS internal submission
  validation, and CommitteeRequests workflow support. This is not evidence that
  imported CADS Google responses belong in that pipeline; the current import
  routing explicitly keeps CADS in the GuestRequest path.
- `CommitteeRequestPolicy` and `CommitteeWorkflowAuthorities` already know the
  CADS scope and configured Project Head/Facilitating Officer authorities.
- Existing CADS UI/tests cover internal tracking submissions, consent,
  Secretariat remarks, review/approval, assignment, and role scoping.
- Landing routing is centralized in `GuestFormRedirectController` and
  `config/guest_forms.php`/CMS content. CADS now has a controlled responder
  fallback, while CMS-published content remains authoritative.
- Existing Apps Script is one shared source with per-form properties/mappings;
  no second script/import endpoint should be created.
- Guest queue behavior is implemented in the top-level
  `GuestRequestController` and `Member/Admin/RequestController`, not in
  `*GuestRequestController` classes.
- The guest schema currently includes generic request fields, workflow actors,
  decision note/status, activities, attachments, delivery grants/attempts, and
  durable import receipts; it has no tracking-number-specific columns.
- Existing mailables cover generic guest status/rejection/corrections and
  committee decision emails. No tracking-number-assigned mailable or durable
  tracking-number fields were found by the initial search.
- `GuestRequestController` renders one shared guest queue and generic
  transition actions. Its current model/service can review, forward, approve,
  reject, request corrections, confirm email, and deliver approved UIM
  documents; delivery is a separate explicit action.
- `GuestRequestPolicy` scopes access to committee membership or sensitive
  administrators and gates review/approval on configured CADS authorities.
- `CommitteeRequest` already has a polished workflow/details surface and
  `CommitteeRequestActivity` history, but its `CR-` reference and internal
  pipeline are distinct from the requested imported `UIM-` GuestRequest path.
- Guest schema has no tracking number, assigning officer/date, review remarks
  beyond decision note, or CADS-specific structured fields. The raw payload
  can preserve answers, but a usable assigned-number workflow needs an additive
  design and an authoritative policy/format decision.
- Existing guest request notifications send generic committee updates and
  status mail; delivery mail is only queued by an explicit document-delivery
  workflow. This matches the no-automatic-unrelated-document requirement.
- The Apps Script currently supports only generic `name`, `request_type`,
  `details`, and `email` mappings plus optional file uploads. It can combine
  exact titles into `details` with `UIM_DETAILS_FIELDS`, but optional CADS
  remarks cannot be included there without making them incorrectly required,
  and individual CADS answers are not stored as structured fields.
- CADS therefore needs a backward-compatible payload/mapping extension that
  preserves exact answer labels and checkbox arrays without changing the
  existing CFIM/CHEAR default mapping contract. This can be done in the shared
  script and guest import validation, not by creating a second endpoint.
- `GuestRequestController` currently exposes a generic inline `<details>`
  block rather than the redesigned modal used by internal CommitteeRequests.
  A CADS-specific modal/field presentation can be added while keeping generic
  guest requests and private attachment delivery unchanged.
- `UimContent::defaultCommittees()` leaves all Google URLs null, while
  `GuestFormRedirectController` reads published CMS content and local/testing
  overrides. The supplied public CADS URL is now a controlled config fallback;
  no published content is blindly overwritten.

## Implementation result

- `config/guest_forms.php` contains a separate CADS identity, source label,
  responder fallback, and local/testing-only override. Middleware still selects
  the trusted committee identity and rejects shared HMAC secrets.
- The shared Apps Script maps CADS canonical fields, validates configured
  required answers, preserves labelled answers, keeps checkbox selections as
  arrays, and sends CADS through the existing guest endpoint.
- `GuestImports` stores CADS as `GuestRequest` with explicit pending-review
  status, UTC-normalized source timestamp, raw labelled answers, canonical
  fields, and safe attachment behavior. Response-ID deduplication remains.
- The additive tracking migration, model relation/helpers, policy ability,
  transition action, activity metadata, uniqueness guard, queued number-only
  mail, and CADS details modal are implemented and covered by
  `GuestTrackingNumberTest`.
- Live editor metadata, Google authorization, tunnel delivery, real submission,
  and historical backfill remain intentionally unverified and deferred.
