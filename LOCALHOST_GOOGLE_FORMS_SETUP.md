# Localhost Google Forms Setup

This workflow uses only owner-approved test forms and the locally configured
CADS responder. The supplied CADS responder is
`https://docs.google.com/forms/d/e/1FAIpQLSfKDHKEbmxctI6aeyDRXf1nImqwydUXLci0EmEZIrsM_4umVg/viewform?usp=header`.
Do not modify the production CBRRS form or its Apps Script deployment. Do not
backfill real responses without explicit approval. Automated tests use fictional
fixtures, not Google responses.

Required tools: the repository's PHP 8.3+ runtime (verified here on PHP 8.5),
Composer dependencies, MySQL, Node/npm, installed Playwright Chromium, and
`cloudflared`. No hosting service, Railway account, or paid tunnel is required.
See [the code audit](docs/integrations/google-forms/LOCAL_AUDIT.md) for implemented
boundaries, coverage, and known gaps.

## 1. Local Configuration

Use a disposable local database, not production. Keep `APP_ENV=local` (or use
the repository's isolated testing environment). Configure these values locally;
never put real secrets in source control or execution logs:

```dotenv
APP_ENV=local
APP_URL=http://localhost:8000
MAIL_MAILER=log
GUEST_CFIM_FORM_ID=localhost-test-cfim
GUEST_CFIM_FORM_SECRET=
GUEST_CFIM_VERIFIED_EMAIL=false
GUEST_CFIM_FORM_URL_OVERRIDE=https://forms.gle/sfyLVzK8tvCYisCF9
GUEST_CADS_FORM_ID=localhost-test-cads
GUEST_CADS_FORM_SECRET=
GUEST_CADS_VERIFIED_EMAIL=false
GUEST_CADS_FORM_URL_OVERRIDE=<owner-approved-CADS-test-responder-URL>
```

Generate a random secret of at least 32 characters using a trusted password
manager. Store the same value in `GUEST_CFIM_FORM_SECRET` and the test script's
`UIM_FORM_SECRET`. `UIM_FORM_ID` is the trusted import identity, not the short
Google Forms URL, and must equal `GUEST_CFIM_FORM_ID`.
Use a different random secret for every configured committee form. The server
rejects shared keys to prevent cross-form replay under a different identity.
Do not reuse the production form's identity or secret for local tests.

Leave verified-email trust disabled unless the owning account confirms the
test form collects **Verified** Google email addresses. A typed email answer
is not proof of identity. Google sign-in for the form is separate from UIM's
Google OAuth login.

```sh
php artisan config:clear
php artisan serve --host=127.0.0.1 --port=8000
```

Use `APP_DEBUG=false` while the tunnel is open; debug error pages can expose
application internals. For HTTP-only local login, configure
`SESSION_SECURE_COOKIE=false` locally and use the loopback URL consistently.
Restore secure cookies when using an HTTPS-only browser origin. No Google OAuth
callback change is required just to receive signed form imports.

Open `/request/cfim` and `/request/cads` locally. Each should redirect to its
local override without editing or publishing CMS content. Overrides use the
same Google Forms URL validation as the CMS and are ignored outside
`local`/`testing`. The public CADS responder's `/d/e/...` value is not an
editor ID and must never be used as `UIM_GOOGLE_FORM_ID`.

## 2. Temporary Tunnel

Install `cloudflared` using Cloudflare's instructions for your OS:
<https://developers.cloudflare.com/cloudflare-one/connections/connect-networks/downloads/>.
Then, in a separate terminal:

```sh
cloudflared tunnel --url http://127.0.0.1:8000
```

On Arch Linux, `sudo pacman -S cloudflared` installs the client from the system
repository. Other systems should use Cloudflare's official download/package
instructions above. Installation is a manual system change; no installer was
run by this implementation.

Use the generated HTTPS `trycloudflare.com` origin for the script endpoint:

```text
https://<temporary-origin>.trycloudflare.com/api/integrations/google-forms/import
```

Keep Laravel and the tunnel running while submitting. A restarted quick tunnel
can get a new URL; update `UIM_IMPORT_URL` every time. Google cannot reach
`localhost` directly. This exposes the local application publicly: use only
disposable test data, keep the tunnel open briefly, and stop it afterward.
Do not disable HMAC, timestamp checks, throttling, validation, or authorization.
An interactive Cloudflare Access login page will prevent Apps Script delivery.

Safe reachability checks (replace the origin, never add secrets):

```sh
curl --fail http://127.0.0.1:8000/up
curl --fail https://<temporary-origin>.trycloudflare.com/up
```

Expect HTTP 200. `/up` checks application boot, not full database health or HMAC.
An unsigned JSON POST to the import endpoint must still return HTTP 401. The
script's `checkLocalConnectivity()` performs only a GET to `/up`; it sends no
payload or HMAC headers. Do not add a public diagnostic import bypass.

## 3. Form-Bound Script

The form owner must open the **test form editor**, then its Apps Script editor
(usually under the three-dot menu). Use
[`apps-script.gs`](docs/integrations/google-forms/apps-script.gs) in that
form-bound project. Do not install it on the response spreadsheet: its submit
event has a different shape.

Set Script Properties:

| Property | Value |
| --- | --- |
| `UIM_IMPORT_URL` | Temporary HTTPS origin plus the import endpoint |
| `UIM_FORM_ID` | `localhost-test-cfim` or `localhost-test-cads`, matching Laravel |
| `UIM_GOOGLE_FORM_ID` | Actual test-form **editor** ID, matching the bound project |
| `UIM_FORM_SECRET` | Same private random secret as Laravel |
| `UIM_REQUEST_TYPE` | `Fund request` for CFIM, or `document_tracking` for CADS if no request-type item exists |
| `UIM_FIELD_MAP` | JSON mapping below, using actual test-form titles |
| `UIM_REQUIRED_FIELDS` | JSON array of actual required CADS question titles |
| `UIM_BACKFILL_DRY_RUN` | `true` |
| `UIM_BACKFILL_LIMIT` | `1` for the first preview |
| `UIM_BACKFILL_OFFSET` | `0` for the first batch |

To retrieve the actual form ID, open the test form as an editor and take the ID
from `https://docs.google.com/forms/d/<EDITOR_FORM_ID>/edit`, or run
`FormApp.getActiveForm().getId()` privately in its bound project. The short
`forms.gle` token and a responder `/d/e/.../viewform` ID are not the editor ID.
`UIM_GOOGLE_FORM_ID` pins the script to that form before trigger installation,
new delivery, and backfill; the separate `UIM_FORM_ID` keeps the established
Laravel signing identity unchanged.

The respondent link does not grant editor or Apps Script access, response IDs,
or historical response data. You need the owning Google account or editor
permission to the test form and bound script, permission to authorize Forms,
external HTTP calls and Drive for uploads, and access to its stored responses.
Run the diagnostics yourself if sharing access is inappropriate. Provide only
question titles/types/required flags and whether email collection is Verified,
not answers, passwords, secrets, or personal data. No editor ID was inferred
from the public short URL.

Run `verifyImportConfiguration()`, then `diagnoseFormMapping()`. The exact test
form fields could not be inspected anonymously because Google requires sign-in.
The following is an example, not a verified mapping:

```json
{"name":"Your full name","email":"Your email address","details":"Describe your request"}
```

Keys are `name`, `email`, `details`, and optional `request_type`; values are
question titles. Default aliases include Name/Full name, Email/Email address,
Details/Description, and Request type/Type of request. Use unique titles.
Required answers must provide name, email, details, and a request type (or its
configured default). Do not truncate or guess a mapping for the real form.

For the confirmed test form, `UIM_DETAILS_FIELDS` can combine required answers
into labelled request details. It is a JSON array of unique exact question
titles. Missing/empty configured answers abort rather than silently omitting
data. The confirmed titles are `Position`, `Project/Event Title`,
`Releasement of Budget`, `Purpose/Intended use of the budget`,
`DATA PRIVACY CONSENT`, and `Confirmation`. Name stays in `requester_name`;
email comes from the form's now-enabled Verified email collection. All three
upload questions were confirmed required, one file each, and changed by the
owner to 1 MB per file for the TEST form only. These title-based details do not
create new structured amount/date columns or change the approval workflow.

For CADS, use the canonical keys supported by `UIM_FIELD_MAP`:
`position_category`, `specified_position`, `document_types`, `document_url`,
`project_title`, `finalization_status`, and optional `requester_remarks`.
The exact titles and required flags are not confirmed in this repository. First
run `diagnoseFormMapping()` in the owner-bound CADS project and provide only
the titles/types/required flags plus the email-collection mode. Do not paste
answers, response IDs, secrets, or private document links into project notes.
The importer preserves every labelled answer in the request record and keeps
CADS in the guest queue; it does not route CADS through the CFIM committee
funds workflow.

Run `installFormSubmitTrigger()` as the single designated test-form owner. It
adds one installable `onGuestFormSubmit` trigger (source **From form**, event
**On form submit**), leaves an existing correct trigger alone, and refuses
duplicates/conflicts. Before installing, inspect the Triggers panel and coordinate
with other owners: Apps Script lists only triggers visible to the current account,
not other accounts' triggers. Backend response-ID deduplication remains the final
guard. Authorize it as the test-form owner. Do not run that handler
manually without an event. File-upload answers require Drive access; missing,
empty, or oversized files are marked unavailable. Keep submissions at most
three attachments and below the server's 8 MB total JSON body limit; base64
adds roughly one third to file size, so a 5 MB per-file limit is not a total cap.

## 4. Submit and Verify

Submit one clearly labelled fictional response. Check Apps Script executions
for the returned reference and duplicate flag. CFIM uses the committee pipeline:
`CR-` references, `/member/committee-requests`, and `/admin/committee-requests`.
CHEAR/CADS use the guest queue at `/member/guest-requests` with `UIM-` references.
Normal role and active-assignment restrictions still apply.

Existing responses are not imported just by installing a trigger. After approval,
run `backfillExistingResponses()` with dry-run still `true` and inspect the
mapping output. This preview sends nothing but may read attachment bytes from
Drive. CADS historical backfill remains a separately approved, bounded operation;
do not set `UIM_BACKFILL_DRY_RUN=false` in this localhost task. If a future
owner-approved run is authorized, use one response first, verify the returned
`UIM-` reference and queue record, then continue in small batches. Restore
`true` immediately afterward. Invalid boolean values abort.

Repeated delivery of the same response returns the same reference with
`duplicate: true`; it must not create another request or activity. The script
retries network/transient HTTP failures twice with backoff and respects a numeric
`Retry-After` for 429 (capped at 60 seconds). Validation/auth failures require
intervention. HTTP redirects are not followed; update the endpoint rather than
forwarding credentials. Logs include response IDs, status codes and counts, not
answer values, server response bodies, Drive errors, or secrets.

Backfill batches use `UIM_BACKFILL_LIMIT` (1-50, default 25) and
`UIM_BACKFILL_OFFSET` (zero-based, default 0). A script lock prevents concurrent
backfills in this project. Each summary reports `posted`, `duplicates`, `failed`,
`wouldPost`, `skipped` (indices before the requested offset), and `nextOffset`.
`skipped` is not an assertion that those responses were imported. Only advance
the offset to `nextOffset` from a successful **live** batch; preview progress is
not live delivery progress. A failure stops at that index, so fix the error and
retry it rather than silently moving past it. Batches stop starting new work
after four minutes to leave room for retries. A hard quota/runtime interruption
may prevent a summary: rerun the same offset, allowing the server to deduplicate
already-committed responses. Do not delete or reorder form responses mid-backfill;
offsets are positional, not durable cursors. Resume from 0 if the response list
changes. `getResponses()` still loads all responses, which limits very large forms.

Keep the log mailer enabled and do not run workers holding old real-mail
configuration. Final decisions on imported committee requests can queue emails;
these are not needed for import verification.

## 5. Troubleshooting

| Result | Check |
| --- | --- |
| No execution | Correct form-bound project and installable trigger |
| Google sign-in wall | Owner account access and form respondent restrictions |
| Tunnel unavailable | Both processes running; current HTTPS URL configured |
| 401 | Matching identity/secret and server clock within five minutes |
| 409 | Signed replay without a matching request; investigate the receipt before retrying |
| 413 | Total JSON body over limit, including base64 overhead |
| 415 | JSON content type |
| 422 | Required fields, mapped titles, timestamps, attachment count |
| 429 | Wait for throttle window; avoid concurrent backfills |
| 5xx | Local application error; inspect logs privately |

Do not paste secrets, full payloads, personal data, or private attachments into
issue reports. Stop the tunnel after testing; remove local override configuration
and clear config cache when returning to normal CMS destinations.

To recover a failed new submission, find its response ID in Apps Script's
Executions panel, fix configuration/mapping, and preview the batch containing it.
Import it only with approval. Edited/resubmitted versions with the same response
ID do not overwrite existing UIM records, repair attachments, reset decisions,
or resend decision emails. Request replacements through the normal workflow.

To switch to an official form **in a future separately approved change**, remove
the local override and clear config cache to restore the published destination.
Use a separate identity, unique secret, bound project, pinned editor ID, reviewed
mapping, and single trigger for the official form. A URL change alone does not
switch an import source. Never point the test backfill project at that form.

## 6. Automated Verification

The existing `chs_uim_test` schema must already be provisioned. Check schema
readiness read-only; do not migrate or wipe it under the current restriction.
`UIM_TEST_EXISTING_SCHEMA=1` runs RefreshDatabase suites in rollback transactions
and rejects migration/wipe commands and schema-changing SQL on its default
connection before execution. Migration/truncation test traits are refused before
application setup. These focused tests expect empty
domain tables, not a development database containing real requests. Do not run
tests that explicitly require DatabaseMigrations in this mode.

```sh
UIM_TEST_EXISTING_SCHEMA=1 php artisan test --compact tests/Feature/GuestFormRedirectTest.php tests/Feature/GuestImportTest.php tests/Feature/CommitteeImportTest.php
node --test tests/browser/google-forms-script.test.mjs
node tests/browser/google-forms-local-smoke.mjs
vendor/bin/pint --dirty --format agent
npm run build
```

Do not run `tests/browser/guest-requests.mjs` under the no-destructive-migrations
restriction: its shared `bootApp()` calls `migrate:fresh`. The non-destructive
smoke above boots Laravel without that helper, uses no seeded users or signed
imports, intercepts the redirect before Google, checks desktop/mobile navigation,
console errors, `/up`, and protected routes. PHP feature tests cover authenticated
queues, role boundaries, decisions and analytics; no real Google success is
implied by either suite.

These checks do not prove real Google authorization, actual field titles, Drive
permissions, or delivery through a running tunnel. Those require the owner-led
test above. No live form response or live backfill is part of automated testing.
