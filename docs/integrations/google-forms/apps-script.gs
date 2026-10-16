/**
 * UIM Google Forms importer — form-bound Google Apps Script.
 *
 * Serves every committee form regardless of pipeline: guest forms
 * (CHEAR/CADS) land in the guest queue, and forms whose UIM config sets
 * `'pipeline' => 'committee'` (CFIM/CBRRS) become operational committee
 * requests. Attach this script to ONE Google Form (Extensions > Apps Script),
 * configure an installable "On form submit" trigger pointing at
 * `onGuestFormSubmit` (name kept for existing deployments; pick it verbatim
 * when adding a new trigger), and fill every value below via Project
 * Settings > Script Properties. Nothing form-specific is hardcoded here.
 *
 * Required Script Properties (exact names):
 *   UIM_IMPORT_URL      Full import endpoint, e.g.
 *                       https://your-host.example/api/integrations/google-forms/import
 *   UIM_FORM_ID         Trusted form identity, must match the UIM per-form config.
 *   UIM_FORM_SECRET     Per-form HMAC secret (min 32 chars). Never paste it
 *                       anywhere except here and the UIM secret store.
 *
 * Optional Script Properties:
 *   UIM_REQUEST_TYPE        Default request_type string when the form has no
 *                           "Request type" item (max 60 chars). Default: general
 *   UIM_MAX_ATTACHMENT_BYTES  Per-file cap before base64 upload. Default: 5242880
 *
 * Form expectations (documented, not enforced here — UIM validates strictly):
 *   - "Collect email addresses" set to Verified, so getRespondentEmail()
 *     returns a Google-verified address. Otherwise email_verified is false.
 *   - Items titled exactly "Full name", "Request type" (optional),
 *     "Details" (or "Description"), and at most a few File upload items.
 */

var REQUIRED_PROPERTIES = ['UIM_IMPORT_URL', 'UIM_FORM_ID', 'UIM_FORM_SECRET'];
var DEFAULT_REQUEST_TYPE = 'general';
var DEFAULT_MAX_ATTACHMENT_BYTES = 5242880;

function getRequiredProperty_(name) {
  var value = PropertiesService.getScriptProperties().getProperty(name);
  if (!value) {
    throw new Error('Missing required Script Property: ' + name);
  }
  return value;
}

function getOptionalProperty_(name, fallback) {
  var value = PropertiesService.getScriptProperties().getProperty(name);
  return value === null || value === undefined || value === '' ? fallback : value;
}

function bytesToHex_(bytes) {
  return bytes.map(function (b) {
    var v = (b < 0 ? b + 256 : b).toString(16);
    return v.length === 1 ? '0' + v : v;
  }).join('');
}

function itemText_(itemResponse) {
  var response = itemResponse.getResponse();
  if (response === null || response === undefined) return '';
  if (Object.prototype.toString.call(response) === '[object Array]') {
    return response.join(', ');
  }
  return String(response);
}

/**
 * Installable trigger entry point: Extensions > Apps Script > Triggers >
 * Add Trigger > Choose function onGuestFormSubmit > Event source "From form" >
 * Event type "On form submit".
 *
 * @param {GoogleAppsScript.Events.FormsOnFormSubmit} e
 */
function onGuestFormSubmit(e) {
  var responseId = e.response.getId();
  try {
    var payload = buildImportPayload_(e);
    postImportPayload_(payload);
    console.log('UIM import posted for response ' + responseId);
  } catch (err) {
    // Surface in the Apps Script executions dashboard with the response ID
    // so a failed run can be investigated and the submission re-imported
    // without creating a duplicate (UIM keys on the Google response ID).
    console.error('UIM import failed for response ' + responseId + ': ' + err);
    throw err;
  }
}

function buildImportPayload_(e) {
  var response = e.response;
  var respondentEmail = '';
  try {
    respondentEmail = response.getRespondentEmail() || '';
  } catch (emailErr) {
    console.log('Respondent email unavailable; importing as unverified.');
  }

  var requestType = getOptionalProperty_('UIM_REQUEST_TYPE', DEFAULT_REQUEST_TYPE);
  var name = '';
  var details = '';
  var attachments = [];
  var maxBytes = parseInt(getOptionalProperty_('UIM_MAX_ATTACHMENT_BYTES', String(DEFAULT_MAX_ATTACHMENT_BYTES)), 10);

  var itemResponses = response.getItemResponses();
  for (var i = 0; i < itemResponses.length; i++) {
    var itemResponse = itemResponses[i];
    var title = itemResponse.getItem().getTitle();
    var type = itemResponse.getItem().getType().toString();

    if (type === 'FILE_UPLOAD') {
      collectAttachments_(itemResponse, maxBytes, attachments);
      continue;
    }
    if (title === 'Full name') {
      name = itemText_(itemResponse);
    } else if (title === 'Request type') {
      var typed = itemText_(itemResponse);
      if (typed) requestType = typed.substring(0, 60);
    } else if (title === 'Details' || title === 'Description') {
      details = itemText_(itemResponse);
    }
  }

  return {
    google_response_id: response.getId(),
    requester_name: name,
    requester_email: respondentEmail,
    email_verified: respondentEmail !== '',
    request_type: requestType,
    details: details,
    submitted_at: response.getTimestamp().toISOString(),
    attachments: attachments,
  };
}

function collectAttachments_(itemResponse, maxBytes, attachments) {
  var fileIds = itemResponse.getResponse() || [];
  for (var i = 0; i < fileIds.length; i++) {
    var fileId = String(fileIds[i]);
    var entry = { drive_file_id: fileId, name: fileId };
    try {
      var file = DriveApp.getFileById(fileId);
      entry.name = file.getName();
      var bytes = file.getBlob().getBytes();
      if (bytes.length === 0 || bytes.length > maxBytes) {
        entry.unavailable = true;
      } else {
        entry.content_base64 = Utilities.base64Encode(bytes);
      }
    } catch (driveErr) {
      // Keep the Drive file ID so reviewers know what could not be fetched.
      entry.unavailable = true;
      console.log('Attachment unavailable for Drive file ' + fileId + ': ' + driveErr);
    }
    attachments.push(entry);
  }
}

function postImportPayload_(payload) {
  var importUrl = getRequiredProperty_('UIM_IMPORT_URL');
  var formId = getRequiredProperty_('UIM_FORM_ID');
  var secret = getRequiredProperty_('UIM_FORM_SECRET');

  var rawBody = JSON.stringify(payload);
  var timestamp = String(Math.floor(Date.now() / 1000));
  var signature = bytesToHex_(
    Utilities.computeHmacSha256Signature(
      timestamp + '.' + rawBody,
      secret,
      Utilities.Charset.UTF_8
    )
  );

  var httpResponse = UrlFetchApp.fetch(importUrl, {
    method: 'post',
    contentType: 'application/json',
    payload: rawBody,
    muteHttpExceptions: true,
    headers: {
      'X-UIM-Form-Id': formId,
      'X-UIM-Timestamp': timestamp,
      'X-UIM-Signature': signature,
    },
  });

  var status = httpResponse.getResponseCode();
  if (status < 200 || status >= 300) {
    throw new Error('UIM import rejected with HTTP ' + status + ': ' + httpResponse.getContentText().substring(0, 500));
  }
  return JSON.parse(httpResponse.getContentText());
}
