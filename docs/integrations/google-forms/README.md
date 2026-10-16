# Google Forms Import — Setup Guide

Committee submissions start in Google Forms and land in UIM through
`apps-script.gs` in this directory. The script is form-bound: deploy one copy
per committee form (CFIM, CADS, and CHEAR when its URL is supplied).

Each form's `pipeline` config decides its destination:

- **Guest pipeline** (CHEAR, CADS): imports land in the guest request queue
  (`/member/guest-requests`) with `UIM-` references.
- **Committee pipeline** (CFIM, currently carrying the CBRRS
  financial-assistance form): imports become operational `CommitteeRequest`
  records (`kind: funds`, `source: imported`) with `CR-` references and follow
  the normal Project Head review → Facilitating Officer approval workflow
  (§4).

Both pipelines are HMAC-signed, deduplicated on `(form_id, google_response_id)`,
and store attachments on the private `documents` disk.

## 1. UIM side (per committee form)

1. In the committee CMS editor, set the public Google Form URL (`google_form_url`)
   and publish. CADS has a reviewed responder fallback in
   `config/guest_forms.php`; a CMS-published URL still takes precedence. Leave
   CHEAR empty until its URL is supplied; the landing page renders “Form not
   available yet” instead of redirecting.
2. In the secret store backing `config/guest_forms.php`, set for that committee:
   - `GUEST_<COMMITTEE>_FORM_ID`: the trusted form identity (stable, opaque string).
   - `GUEST_<COMMITTEE>_FORM_SECRET`: a random per-form HMAC secret, at least 32
     characters. Generate with `php artisan tinker --execute 'echo bin2hex(random_bytes(32));'`.
   - `GUEST_<COMMITTEE>_VERIFIED_EMAIL`: `true` only if that form collects
     Google-verified respondent emails (see §3).
   The `pipeline` key in `config/guest_forms.php` is code, not env: `cfim`
   ships as `'committee'`; CHEAR/CADS omit it and use the guest queue.
3. If a form has no configured secret, the import endpoint rejects its payloads
   (fail closed). Secrets never belong in CMS content, Git, chat, or docs.

## 2. Google side (per form, by the owning account)

1. Open the test form editor's **Apps Script** menu (usually under the three-dot
   menu) and use `apps-script.gs` in that form-bound project.
2. **Project Settings → Script Properties**, add exactly:
    `UIM_IMPORT_URL`, `UIM_FORM_ID`, `UIM_FORM_SECRET`, plus optional
    `UIM_REQUEST_TYPE`, `UIM_MAX_ATTACHMENT_BYTES`, `UIM_FIELD_MAP`, and
    `UIM_REQUIRED_FIELDS`.
   `UIM_FORM_ID`/`UIM_FORM_SECRET` must match the UIM per-form config above.
   Also set `UIM_GOOGLE_FORM_ID` to the actual bound test-form editor ID. It
   guards against accidentally installing or running this project on a different
   form; it is separate from the existing opaque Laravel signing identity.
3. Run `installFormSubmitTrigger()` once as the designated owner. It creates
   an installable `onGuestFormSubmit` / From form / On form submit trigger,
   leaves a correct existing trigger alone, and refuses visible duplicates.
4. Authorize the script when prompted. It needs Drive scope only if the form
   has File upload items; otherwise no Drive access is used.
5. `UIM_IMPORT_URL` is the reachable HTTPS origin plus
   `/api/integrations/google-forms/import`. For localhost testing, use the
   temporary tunnel in [Localhost Setup](../../../LOCALHOST_GOOGLE_FORMS_SETUP.md).
6. Run `verifyImportConfiguration()` and `diagnoseFormMapping()` before submitting.
   Existing responses need `backfillExistingResponses()`, which defaults to
   preview only. Real posting requires explicit approval and
   `UIM_BACKFILL_DRY_RUN=false`; restore `true` afterward.
   Use `UIM_BACKFILL_LIMIT` (1-50, default 25) and `UIM_BACKFILL_OFFSET` (default
   0) to process batches. Live summaries return `nextOffset`; failures stop at
   the failed index. Rerunning the same batch after interruption is idempotent.

## 3. Form settings that matter

- **Collect email addresses → Verified**: required for `email_verified=true`.
  Without it, imports land as unverified and need officer confirmation.
- Item titles the script reads: `Full name`, `Request type` (optional),
  `Details` (or `Description`), plus File upload items. Rename carefully —
   unmatched titles need `UIM_FIELD_MAP`, and UIM validates strictly. On the CFIM/CBRRS
  form, `Request type` becomes the request subject (defaulting to
   `UIM_REQUEST_TYPE`, or `general` when unset) and `Details` fills the “Request details” fold on the
  request card.
- Keep attachments within `UIM_MAX_ATTACHMENT_BYTES` (default 5 MB, must stay
  at or under the UIM `guest_forms.attachment_max_bytes` or they import as
  “attachment unavailable” with the Drive file ID recorded).

### CADS document-tracking form

CADS remains on the **guest** pipeline. It creates a `UIM-` guest request,
preserves every labelled answer in `raw_payload.answers`, and also stores the
canonical fields used by the queue/details view under `raw_payload.cads`:

`position_category`, `specified_position`, `document_types`, `document_url`,
`project_title`, `finalization_status`, and optional `requester_remarks`.

The exact Google question titles and required flags still have to be confirmed
by the form owner. Configure those titles only after running
`diagnoseFormMapping()`; do not infer them from the responder URL. A mapping
shape is:

```json
{
  "name": "<confirmed requester-name title>",
  "position_category": "<confirmed position-category title>",
  "specified_position": "<confirmed specified-position title>",
  "document_types": "<confirmed document-types title>",
  "document_url": "<confirmed document-link title>",
  "project_title": "<confirmed project-title title>",
  "finalization_status": "<confirmed finalization-status title>",
  "requester_remarks": "<confirmed optional remarks title>"
}
```

Set `UIM_REQUIRED_FIELDS` to the exact confirmed titles for required consent,
identity, position, document-type, document-link, project, and finalization
questions. The importer rejects missing required answers, keeps checkbox
selections as arrays, and rejects unsafe document URLs before persistence.
Optional remarks remain optional and are not silently promoted to a required
details field. The queue exposes the imported answer labels and a safe external
document link; assigning a tracking number does not grant UIM document access.

Until a formal numbering policy exists, CADS Secretariat may assign any
non-empty unique value up to 120 characters. UIM records the assigning officer,
timestamp, optional note, and activity metadata, sends only the tracking number
to the requester, and permits assignment once per request. No prefix, year,
sequence, or reset rule is inferred.

The committee pipeline retains all accepted/unavailable Drive references in
`payload.import_attachment_references` and warns reviewers about unavailable
files. Its existing download UI still exposes the first accepted supporting
file only. Guest requests keep their separate attachment records.

Use a distinct HMAC key per configured form; shared keys now fail authentication.
HTTP errors in Apps Script logs include status codes, never the response body.

## 4. Committee pipeline destination (CFIM → CBRRS)

Imports with `pipeline => committee`:

- create an operational `CommitteeRequest` (`kind: funds`, `source: imported`,
  no creator account) that references the Google response, and enter the
  standard review/approval workflow like any internal request;
- render the requester's name and email on the request card, labelled
  “Imported submission”; the requester identity is how reviewers recognize an
  import (the `CR-` reference is returned to Apps Script but is not rendered
  in the queue UI);
- count toward the admin analytics internal-vs-imported source split;
- email the requester when a final decision is recorded (declines include the
  officer's note);
- record a `CommitteeImportReceipt` per accepted signature; a duplicate
   response returns the existing `CR-` reference with `duplicate: true`. A
   replayed signature without a matching request returns 409
   `Import replay rejected.` New imports return `duplicate: false`.

The public `/request/cfim` button uses the published CMS URL. In `local` and
`testing` only, `GUEST_CFIM_FORM_URL_OVERRIDE` can select a test form without
changing CMS content (equivalent overrides exist for CHEAR/CADS). Unsafe
overrides fail closed; other environments ignore them.

The public CADS responder currently configured as the safe fallback is the
supplied `docs.google.com/forms/d/e/.../viewform` URL. Its `/d/e/...` value is a
responder identifier only: it must **never** be copied into
`UIM_GOOGLE_FORM_ID`. The editor ID must come from the owner/editor URL
`https://docs.google.com/forms/d/<EDITOR_FORM_ID>/edit` or from
`FormApp.getActiveForm().getId()` inside the bound project.

## 5. Council roster, mail, storage, queue

- Maintain the private council roster (`/admin/council-roster`); only
  roster-matched verified emails (or officer-confirmed ones) may receive files.
- Configure a production mailer and sender identity; the default `log` mailer
  delivers nothing.
- Keep document storage on the private `documents` disk (local private path or
  private S3-compatible bucket). Never expose it publicly.
- Run a queue worker on the `notifications` queue; delivery and status emails
  are queued jobs with a 60-second timeout and no automatic retries — failures
  surface as failed attempts with a one-time officer retry action.
- CADS tracking-number mail is a separate queued message containing the UIM
  reference, number, and optional Secretariat note only. It never attaches or
  links an unrelated private UIM document.

## 6. Testing without Google

Use signed fixtures labelled **simulated** (see `GuestImportTest` for the guest
pipeline and `CommitteeImportTest` for the committee pipeline): build the same
JSON the script sends, sign `timestamp.rawBody` with the test secret, and POST
to the import endpoint on the disposable test database. A duplicate POST must
return the existing reference without creating rows.

## 7. Failures and recovery

- 401: wrong form ID/secret, clock skew beyond 5 minutes, or unconfigured
  secret. Check Script Properties and server time; never log the secret.
- 409: a duplicate response returns the existing reference; a replayed signed
  body with no matching request row returns `Import replay rejected.` — rerun
  the trigger so a fresh timestamp and signature are generated.
- 413/415/422: oversize body, non-JSON, or strict-validation failure; fix the
  form mapping or attachment sizes.
- Script execution errors appear in the Apps Script executions dashboard with
  the Google response ID. Re-running the trigger for that response is safe:
  UIM keys imports on `(form_id, google_response_id)`.
