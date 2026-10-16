# Local Google Forms Audit

Reviewed 2026-10-16 against the current dirty worktree based on `cbfef6f`.
No real Google response, live backfill, production-form access, destructive
migration, commit, or push is part of this work.

## Implemented Boundaries

| Concern | Source and observed behavior |
| --- | --- |
| Endpoint | `routes/api.php`: one POST import route, 30/min throttle, HMAC middleware |
| Authentication | `AuthenticateGoogleFormImport`: exact configured ID, unique per-form key, JSON, 8 MiB body, timestamp within 300 seconds, constant-time signature comparison |
| Signature contract | HMAC-SHA256 over `timestamp.rawJSON`; `X-UIM-Form-Id` selects the key, which must not be reused across forms |
| Trusted routing | `config/guest_forms.php` and `GoogleFormImportController`: CFIM committee pipeline; CHEAR/CADS guest pipeline; body committee/form overrides prohibited |
| Validation | `ImportGuestRequest`: generic guest fields plus bounded `answers`/CADS canonical fields, non-future timestamp, HTTP(S)-only CADS document URL, and at most 3 allowlisted attachment objects |
| CFIM persistence | `CommitteeImports`: `kind=funds`, `source=imported`, no creator account, pending/submitted state, original timestamp in payload and submission activity, CR- reference |
| Guest persistence | `GuestImports`: separate GuestRequest model/tables, UIM- reference, roster/verified-email trust rules unchanged, UTC-normalized submitted timestamp, labelled answers and CADS canonical fields preserved |
| Idempotency | Unique `(external_form_id, external_response_id)` on committee requests; unique `(form_id, google_response_id)` on guests; unique persistent signature receipts |
| Duplicate delivery | Existing response returns existing reference/status with `duplicate=true`; no overwrite, new activity, decision reset, or decision mail |
| Replay | Signed receipt reuse without a matching request returns 409; valid duplicate response delivery returns 200 |
| Files | Private documents disk, base64/size/extension/detected-MIME checks; committee reference metadata records unavailable files; no base64 retained in persisted request payload |
| Queue failure safety | Guest notification dispatch occurs outside rollback cleanup so a committed private file is not deleted on notification failure |
| Roles | `CommitteeRequestPolicy`, scoped controllers and `CommitteeWorkflowAuthorities`: configured Project Head review then assigned Facilitating Officer decision; adviser emergency override remains separate |
| UI | Shared `committee-requests/_card`: imported label, requester identity, details, workflow history and attachment warning; member/admin queries keep policy scopes |
| Mail | `CommitteeRequests::notifyRequesterOfDecision`: after-commit queued decision email to imported requester; import/backfill itself does not send approval/rejection mail |
| Analytics | `DashboardMetrics::analytics`: CommitteeRequest internal/imported source split; guest queues remain separate |
| Public button | Validated `/request/{committee}` route; local/testing-only URL overrides never publish CMS changes or bypass portal policies |
| CADS tracking | Additive tracking columns and model relation; `assignTrackingNumber` permits one non-empty unique value up to 120 characters for an eligible CADS Secretariat member, records actor/time/note/activity metadata, and queues a number-only requester mail |
| CADS delivery boundary | Guest delivery policy and UI explicitly exclude CADS; assigning a tracking number does not create a grant, attachment, or document share |

Schema sources: `2026_10_15_103641_create_guest_request_tables.php`,
`2026_10_16_031440_add_import_columns_to_committee_requests_table.php`, and
`2026_10_16_031441_create_committee_import_receipts_table.php`, plus
`2026_10_16_102724_add_tracking_fields_to_guest_requests_table.php`.
No existing migration was changed or executed; the tracking schema is an
additive new migration that remains unapplied in the development database.

## Apps Script Safeguards

- Required test-form editor ID pin (`UIM_GOOGLE_FORM_ID`), separate from the
  pre-existing Laravel identity (`UIM_FORM_ID`). Wrong bound forms/events abort.
- Installable form trigger helper is idempotent for the executing account.
  Other owners' triggers remain a manual coordination responsibility.
- Configurable question titles; explicit renamed mappings fail instead of using
  a similarly named alias. Missing required answers fail preview/delivery.
- New and historical responses share payload construction and signing. Original
  response IDs/timestamps are retained, never invented.
- Dry-run by default; invalid booleans abort. Batch limit 1-50, explicit offset,
  script lock, per-response pause, numeric Retry-After handling, and stop at first
  failure. Interrupted batches can be retried using server idempotency.
- Redirects are not followed. Server bodies and raw network/Drive exceptions
  are not printed to logs; error codes, response IDs, indices and counts remain.
- Oversize Drive files retain references without loading the file bytes.
- `/up` connectivity helper sends no import payload or credentials.

## Manual Blockers

The supplied respondent link returned HTTP 401 when fetched anonymously. Browser
navigation also reached Google's sign-in wall. This does not grant form-editor,
bound-script, response, or Drive access. Actual question titles/types, editor ID,
and Verified email settings remain unconfirmed. A responder `/d/e/...` ID is not
the editor ID.

`cloudflared` was not installed and no pre-existing loopback server answered
on port 8000. The automated smoke test started and stopped its own temporary
loopback server and verified `/up`; no public tunnel was opened. No credentials
were read or populated. Owner configuration and a real test submission remain
necessary, as described in `LOCALHOST_GOOGLE_FORMS_SETUP.md`.

## Limitations and Deferred Findings

- Minimum CFIM mapping is name, email, request type and description. Internal
  funds submissions additionally support organization/amount; actual test-form
  parity is unknown. No financial data or extra mapping was invented.
- Analytics time windows and decision durations use ingestion `created_at`, not
  the original Google timestamp preserved in payload/activity. Guest imports
  are not included in CommitteeRequest source totals.
- Committee attachment downloads currently expose the first accepted file.
  Other accepted files remain private in `payload.attachments`; unavailable
  references are visible as a warning, not public Drive links.
- External intake currently accepts CFIM submissions without configured
  authorities, leaving them pending until setup is complete. It does not
  auto-approve or create committee-arrival notifications. Internal submission
  readiness checks remain unchanged.
- `CommitteeRequests::assign` changes assignee without advancing submitted
  stage, while `startReview` rejects already assigned requests. The tested path
  is Project Head **claim**, not pre-assignment via the responsible-officer form.
  Broad `manageWorkflow` assignment authorization is an existing concern; no
  approval hierarchy or policy was rewritten in this integration change.
- `GuestRequests` corrections/reassignment recovery and status-mail dispatch
  timing, plus concurrent guest download-limit enforcement, are existing
  adjacent risks outside this CFIM intake change. Guest notification enqueue
  failure preserves the request/files but deduplication does not resend the
  missed notification; investigate queue failures separately.
- Backfill offsets are positional; do not delete/reorder stored responses during
  a run. A hard quota interruption may lose the last summary, not the ability to
  retry. `FormApp.getResponses()` still loads all responses.
- No always-on receiver or automated future retries exist while localhost or
  its temporary tunnel is offline. Google retains submissions; owner-approved
  backfill is the recovery path after restoring connectivity.

## Verification Scope

Regression files include `CommitteeImportTest`, `GuestImportTest`,
`GuestFormRedirectTest`, `Phase3BWorkflowTest`, `CommitteeRequestsTest`,
`OperationalCommitteeTest`, `GuestReviewTest`, `GuestEligibilityTest`,
`GuestDeliveryTest`, `GuestTrackingNumberTest`, `AdminAnalyticsTest`,
`RequestsTest`, `DocumentWorkflowTest`, and `UatAuthorizationTest`.

Use `UIM_TEST_EXISTING_SCHEMA=1` for the already provisioned isolated database;
the opt-in test mode rejects migration/truncation traits before application
setup, blocks migration/wipe commands and default-connection schema SQL, and uses rollback
transactions. Existing resetting browser suites are intentionally not run.
`google-forms-local-smoke.mjs` provides non-destructive public browser checks;
`google-forms-script.test.mjs` tests the actual Apps Script source in an offline
fixture runtime. Neither proves Google authorization or real delivery.

Verified results on 2026-10-16:

- Focused CADS/guest and adjacent workflow suites: 133 tests, 715 assertions,
  all passed. Existing-schema mode also passed 73 tests and 374 assertions.
- Offline Apps Script suite: 24 passed, no failures or skips.
- Non-destructive browser smoke: 13 checks passed, including no console errors
  on the tested desktop/mobile landing pages. Authenticated workflow rendering
  and decisions were exercised by PHP feature tests, not the resetting browser suite.
- Pint passed. Vite build passed with the optional `fontaine` optimized-font
  fallback warning. No dependency was installed to suppress the warning.
- The full suite reported 445/448 passed, two skipped, and one known
  pre-existing `PublishingTest::test_content_page_renders_one_visible_panel_and_no_nested_forms`
  failure (expected 3 panels, rendered 4); no CADS-focused test failed.
- No live tunnel, Google submission, owner authorization, or real historical-
  response backfill was verified.
