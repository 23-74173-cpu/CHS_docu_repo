# Google Forms Guest Import — Setup Guide

Guest committee requests start in Google Forms and land in UIM through
`apps-script.gs` in this directory. The script is form-bound: deploy one copy
per committee form (CFIM, CADS, and CHEAR when its URL is supplied).

## 1. UIM side (per committee form)

1. In the committee CMS editor, set the public Google Form URL (`google_form_url`)
   and publish. Leave CHEAR empty until its URL is supplied; the landing page
   renders “Form not available yet” instead of redirecting.
2. In the secret store backing `config/guest_forms.php`, set for that committee:
   - `<COMMITTEE>_FORM_ID`: the trusted form identity (stable, opaque string).
   - `<COMMITTEE>_FORM_SECRET`: a random per-form HMAC secret, at least 32
     characters. Generate with `php artisan tinker --execute 'echo bin2hex(random_bytes(32));'`.
   - `<COMMITTEE>_VERIFIED_EMAIL`: `true` only if that form collects
     Google-verified respondent emails (see §3).
3. If a form has no configured secret, the import endpoint rejects its payloads
   (fail closed). Secrets never belong in CMS content, Git, chat, or docs.

## 2. Google side (per form, by the owning account)

1. Open the form → **Extensions → Apps Script**, paste `apps-script.gs`.
2. **Project Settings → Script Properties**, add exactly:
   `UIM_IMPORT_URL`, `UIM_FORM_ID`, `UIM_FORM_SECRET`, plus optional
   `UIM_REQUEST_TYPE` and `UIM_MAX_ATTACHMENT_BYTES`.
   `UIM_FORM_ID`/`UIM_FORM_SECRET` must match the UIM per-form config above.
3. **Triggers → Add Trigger**: function `onGuestFormSubmit`, event source
   “From form”, event type “On form submit”.
4. Authorize the script when prompted. It needs Drive scope only if the form
   has File upload items; otherwise no Drive access is used.
5. `UIM_IMPORT_URL` is the public Railway URL plus
   `/api/integrations/google-forms/import`, e.g.
   `https://<railway-domain>/api/integrations/google-forms/import`.

## 3. Form settings that matter

- **Collect email addresses → Verified**: required for `email_verified=true`.
  Without it, imports land as unverified and need officer confirmation.
- Item titles the script reads: `Full name`, `Request type` (optional),
  `Details` (or `Description`), plus File upload items. Rename carefully —
  anything else is ignored, and UIM validates strictly.
- Keep attachments within `UIM_MAX_ATTACHMENT_BYTES` (default 5 MB, must stay
  at or under the UIM `guest_forms.attachment_max_bytes` or they import as
  “attachment unavailable” with the Drive file ID recorded).

## 4. Council roster, mail, storage, queue

- Maintain the private council roster (`/admin/council-roster`); only
  roster-matched verified emails (or officer-confirmed ones) may receive files.
- Configure a production mailer and sender identity; the default `log` mailer
  delivers nothing.
- Keep document storage on the private `documents` disk (local private path or
  private S3-compatible bucket). Never expose it publicly.
- Run a queue worker on the `notifications` queue; delivery and status emails
  are queued jobs with a 60-second timeout and no automatic retries — failures
  surface as failed attempts with a one-time officer retry action.

## 5. Testing without Google

Use signed fixtures labelled **simulated** (see `GuestImportTest`): build the
same JSON the script sends, sign `timestamp.rawBody` with the test secret, and
POST to the import endpoint on the disposable test database. A duplicate POST
must return the existing reference without creating rows.

## 6. Failures and recovery

- 401: wrong form ID/secret, clock skew beyond 5 minutes, or unconfigured
  secret. Check Script Properties and server time; never log the secret.
- 409: replayed or duplicate submission — safe to ignore; UIM returns the
  existing reference.
- 413/415/422: oversize body, non-JSON, or strict-validation failure; fix the
  form mapping or attachment sizes.
- Script execution errors appear in the Apps Script executions dashboard with
  the Google response ID. Re-running the trigger for that response is safe:
  UIM keys imports on `(form_id, google_response_id)`.
