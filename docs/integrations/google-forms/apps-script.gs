/**
 * UIM Google Forms importer — form-bound Google Apps Script.
 *
 * Serves every committee form regardless of pipeline: guest forms
 * (CHEAR/CADS) land in the guest queue, and forms whose UIM config sets
 * `'pipeline' => 'committee'` (CFIM/CBRRS) become operational committee
 * requests. Attach this script to ONE Google Form via its editor's Apps Script menu,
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
 *   UIM_GOOGLE_FORM_ID  Actual editor form ID, pinned to this TEST form.
 *
 * Optional Script Properties:
 *   UIM_REQUEST_TYPE        Default request_type string when the form has no
 *                           "Request type" item (max 60 chars). Default: general
 *   UIM_MAX_ATTACHMENT_BYTES  Per-file cap before base64 upload. Default: 5242880
 *   UIM_FIELD_MAP           JSON object mapping UIM fields to exact item titles
 *                           when the form does not use the default titles, e.g.
 *                           {"name":"Your full name","details":"What do you need?"}
 *                           Recognized keys: name, request_type, details, email,
 *                           position_category, specified_position,
 *                           document_types, document_url, project_title,
 *                           finalization_status, requester_remarks.
 *   UIM_REQUIRED_FIELDS      JSON array of exact question titles that must be
 *                           answered before a response may be imported. Use
 *                           this for form-specific required questions whose
 *                           titles must be verified with diagnoseFormMapping().
 *   UIM_DETAILS_FIELDS     JSON array of required question titles to combine
 *                           into labelled request details, preserving order.
 *   UIM_BACKFILL_DRY_RUN    "false" makes backfillExistingResponses() post for
 *                           real. Defaults to true (preview only) so a live
 *                           backfill is always an explicit opt-in.
 *   UIM_BACKFILL_LIMIT      Batch size, 1-50 (default 25).
 *   UIM_BACKFILL_OFFSET     Zero-based start index (default 0). Use nextOffset
 *                           from the previous successful batch to continue.
 *
 * Manual functions (run from the Apps Script editor):
 *   verifyImportConfiguration()  Check required properties are set and shaped
 *                                correctly (never sends anything).
 *   diagnoseFormMapping()        Print every form item and which one each UIM
 *                                field resolves to; names any missing mapping.
 *   backfillExistingResponses()  Re-import answers that were submitted while
 *                                the trigger was not installed. Dry-run by
 *                                default; duplicates come back flagged and are
 *                                counted, never re-created.
 *
 * Form expectations (documented, not enforced here — UIM validates strictly):
 *   - "Collect email addresses" set to Verified, so getRespondentEmail()
 *     returns a Google-verified address. Otherwise email_verified is false and
 *     (if mapped) an email item is used instead.
 *   - One item per mapped field; default aliases cover "Full name", "Name",
 *     "Request type"/"Type of request", "Details"/"Description", and
 *     "Email"/"Email address". Anything else needs UIM_FIELD_MAP.
 *   - At most a few File upload items.
 */

var REQUIRED_PROPERTIES = ['UIM_IMPORT_URL', 'UIM_FORM_ID', 'UIM_FORM_SECRET', 'UIM_GOOGLE_FORM_ID'];
var DEFAULT_REQUEST_TYPE = 'general';
var DEFAULT_MAX_ATTACHMENT_BYTES = 5242880;
var DEFAULT_MAX_RETRIES = 2;
var RETRY_BASE_DELAY_MS = 1000;
var RETRYABLE_STATUS = [408, 429, 500, 502, 503, 504];
// Stay under the UIM import throttle (30 requests/minute per source) during
// bulk backfills; individual trigger posts never sleep.
var BACKFILL_PAUSE_MS = 2100;

var DEFAULT_FIELD_ALIASES = {
  name: ['Full name', 'Name', 'Requester name', 'Requesting officer'],
  request_type: ['Request type', 'Type of request', 'Request'],
  details: ['Details', 'Description', 'Request details', 'Message'],
  email: ['Email', 'Email address', 'E-mail'],
};

var CADS_FIELD_KEYS = [
  'position_category', 'specified_position', 'document_types', 'document_url',
  'project_title', 'finalization_status', 'requester_remarks',
];

var MAPPED_FIELDS = [
  'name', 'request_type', 'details', 'email',
  'position_category', 'specified_position', 'document_types', 'document_url',
  'project_title', 'finalization_status', 'requester_remarks',
];

function getRequiredProperty_(name) {
  var value = PropertiesService.getScriptProperties().getProperty(name);
  if (!value) {
    var error = new Error('Missing required Script Property: ' + name);
    error.nonRetryable = true;
    throw error;
  }
  return value;
}

function getOptionalProperty_(name, fallback) {
  var value = PropertiesService.getScriptProperties().getProperty(name);
  return value === null || value === undefined || value === '' ? fallback : value;
}

function getBooleanProperty_(name, fallback) {
  var value = getOptionalProperty_(name, null);
  if (value === null) return fallback;
  var normalized = String(value).trim().toLowerCase();
  if (normalized === 'true') return true;
  if (normalized === 'false') return false;
  throw new Error(name + ' must be true or false; refusing to continue.');
}

function getFieldMap_() {
  var raw = getOptionalProperty_('UIM_FIELD_MAP', '');
  if (!raw) return {};
  var parsed;
  try {
    parsed = JSON.parse(raw);
  } catch (parseErr) {
    throw new Error('UIM_FIELD_MAP is not valid JSON.');
  }
  if (!parsed || typeof parsed !== 'object' || Array.isArray(parsed)) {
    throw new Error('UIM_FIELD_MAP must be a JSON object of UIM field -> item title.');
  }
  var map = {};
  var fields = MAPPED_FIELDS;
  for (var i = 0; i < fields.length; i++) {
    if (Object.prototype.hasOwnProperty.call(parsed, fields[i])) {
      if (typeof parsed[fields[i]] !== 'string' || !parsed[fields[i]].trim()) {
        throw new Error('UIM_FIELD_MAP values must be nonempty question titles.');
      }
      map[fields[i]] = parsed[fields[i]];
    }
  }
  return map;
}

function bytesToHex_(bytes) {
  return bytes.map(function (b) {
    var v = (b < 0 ? b + 256 : b).toString(16);
    return v.length === 1 ? '0' + v : v;
  }).join('');
}

function itemText_(itemResponse) {
  return answerValues_(itemResponse).join(', ');
}

/**
 * Normalize one Google Forms answer without discarding checkbox selections.
 * The import contract stores every answer as an array of strings, including
 * scalar answers, so the raw labelled answer set is stable across item types.
 */
function answerValues_(itemResponse) {
  var response = itemResponse.getResponse();
  if (response === null || response === undefined || response === '') return [];
  if (Object.prototype.toString.call(response) === '[object Array]') {
    return response.map(function (value) { return String(value); });
  }
  return [String(response)];
}

function normalizeTitle_(title) {
  return String(title).trim().replace(/\s+/g, ' ').toLowerCase();
}

/**
 * Resolve a UIM field to one of the provided (normalized) item titles: the
 * explicit UIM_FIELD_MAP title only, or the default aliases when not mapped.
 * Returns the matched normalized title or null.
 */
function resolveFieldTitle_(normalizedTitles, field, fieldMap) {
  var wanted = [];
  if (fieldMap[field]) wanted.push(normalizeTitle_(fieldMap[field]));
  var aliases = fieldMap[field] ? [] : (DEFAULT_FIELD_ALIASES[field] || []);
  for (var i = 0; i < aliases.length; i++) {
    wanted.push(normalizeTitle_(aliases[i]));
  }
  for (var w = 0; w < wanted.length; w++) {
    for (var t = 0; t < normalizedTitles.length; t++) {
      if (normalizedTitles[t] === wanted[w]) return wanted[w];
    }
  }
  return null;
}

/**
 * Installable trigger entry point: Extensions > Apps Script > Triggers >
 * Add Trigger > Choose function onGuestFormSubmit > Event source "From form" >
 * Event type "On form submit".
 *
 * @param {GoogleAppsScript.Events.FormsOnFormSubmit} e
 */
function onGuestFormSubmit(e) {
  var form = getPinnedForm_();
  if (!e || !e.response || !e.source || e.source.getId() !== form.getId()) {
    throw new Error('Use an installable From form / On form submit trigger on the pinned test form.');
  }
  var responseId = e.response.getId();
  try {
    var built = buildImportPayloadFromResponse_(e.response);
    var result = postImportPayload_(built.payload);
    console.log('UIM import posted for response ' + responseId +
      ': reference=' + (result && result.reference) + ', duplicate=' + !!(result && result.duplicate));
  } catch (err) {
    // Surface in the Apps Script executions dashboard with the response ID so
    // the failure can be investigated and re-imported with
    // backfillExistingResponses() without creating a duplicate (UIM keys on
    // the Google response ID).
    console.error('UIM import failed for response ' + responseId + ': ' + safeError_(err));
    throw new Error(safeError_(err));
  }
}

/**
 * Build the signed-import payload from one form response.
 * Returns { payload: {...}, mapping: {name, request_type, details, email, ...} }
 * where each mapping boolean says whether a matching item was found.
 */
function buildImportPayloadFromResponse_(response) {
  var respondentEmail = '';
  try {
    respondentEmail = response.getRespondentEmail() || '';
  } catch (emailErr) {
    console.log('Respondent email unavailable; falling back to a mapped email item (unverified).');
  }

  var requestType = getOptionalProperty_('UIM_REQUEST_TYPE', DEFAULT_REQUEST_TYPE);
  var name = '';
  var details = '';
  var email = respondentEmail;
  var attachments = [];
  var mapping = { name: false, request_type: false, details: false, email: false };
  var maxBytes = Number(getOptionalProperty_('UIM_MAX_ATTACHMENT_BYTES', String(DEFAULT_MAX_ATTACHMENT_BYTES)));
  if (!Number.isInteger(maxBytes) || maxBytes <= 0) throw new Error('Invalid attachment byte limit.');
  var fieldMap = getFieldMap_();

  var itemResponses = response.getItemResponses();
  var byTitle = Object.create(null);
  var normalizedTitles = [];
  var answers = {};
  for (var i = 0; i < itemResponses.length; i++) {
    var itemResponse = itemResponses[i];
    var itemTitle = itemResponse.getItem().getTitle();
    var itemKey = normalizeTitle_(itemTitle);
    if (itemKey in answers) {
      throw new Error('Duplicate question titles; use unique titles before importing.');
    }
    answers[itemTitle] = answerValues_(itemResponse);
    var type = itemResponse.getItem().getType().toString();
    if (type === 'FILE_UPLOAD') {
      collectAttachments_(itemResponse, maxBytes, attachments);
      continue;
    }
    var normalized = itemKey;
    if (normalized in byTitle) {
      throw new Error('Duplicate question titles; use unique titles before importing.');
    } else {
      byTitle[normalized] = itemResponse;
      normalizedTitles.push(normalized);
    }
  }

  Object.keys(fieldMap).forEach(function (field) {
    if (!resolveFieldTitle_(normalizedTitles, field, fieldMap)) {
      throw new Error('Explicit field mapping no longer matches a question; run diagnoseFormMapping().');
    }
  });

  var nameTitle = resolveFieldTitle_(normalizedTitles, 'name', fieldMap);
  if (nameTitle) {
    name = itemText_(byTitle[nameTitle]);
    mapping.name = true;
  }
  var typeTitle = resolveFieldTitle_(normalizedTitles, 'request_type', fieldMap);
  if (typeTitle) {
    var typed = itemText_(byTitle[typeTitle]);
    if (typed) requestType = typed;
    mapping.request_type = true;
  }
  var detailsTitle = resolveFieldTitle_(normalizedTitles, 'details', fieldMap);
  if (detailsTitle) {
    details = itemText_(byTitle[detailsTitle]);
    mapping.details = true;
  }

  var requiredFieldsRaw = getOptionalProperty_('UIM_REQUIRED_FIELDS', '');
  if (requiredFieldsRaw) {
    var requiredFields;
    try {
      requiredFields = JSON.parse(requiredFieldsRaw);
    } catch (requiredParseError) {
      throw new Error('UIM_REQUIRED_FIELDS must be a JSON array of exact question titles.');
    }
    if (!Array.isArray(requiredFields) || requiredFields.length === 0 || requiredFields.length > 50) {
      throw new Error('UIM_REQUIRED_FIELDS needs 1-50 unique question titles.');
    }
    var seenRequiredTitles = Object.create(null);
    for (var r = 0; r < requiredFields.length; r++) {
      if (typeof requiredFields[r] !== 'string' || !requiredFields[r].trim()) {
        throw new Error('UIM_REQUIRED_FIELDS contains an invalid question title.');
      }
      var requiredKey = normalizeTitle_(requiredFields[r]);
      if (seenRequiredTitles[requiredKey]) {
        throw new Error('UIM_REQUIRED_FIELDS contains duplicate question titles.');
      }
      seenRequiredTitles[requiredKey] = true;
      if (!(requiredKey in byTitle) || !itemText_(byTitle[requiredKey]).trim()) {
        throw new Error('A required UIM_REQUIRED_FIELDS answer is missing; check titles and required settings.');
      }
    }
  }

  var cads = {};
  var cadsMode = false;
  for (var c = 0; c < CADS_FIELD_KEYS.length; c++) {
    var cadsField = CADS_FIELD_KEYS[c];
    var cadsTitle = resolveFieldTitle_(normalizedTitles, cadsField, fieldMap);
    if (!cadsTitle) continue;
    cadsMode = true;
    var cadsValues = answerValues_(byTitle[cadsTitle]);
    cads[cadsField] = cadsField === 'document_types' ? cadsValues : cadsValues.join(', ');
    mapping[cadsField] = true;
  }

  // CADS has no generic details question in the reported form. Keep the
  // generic contract by composing labelled details from mapped CADS fields;
  // the exact answers remain available in `answers` below.
  if (cadsMode && !details.trim()) {
    var cadsDetails = [];
    for (var d = 0; d < CADS_FIELD_KEYS.length; d++) {
      var detailField = CADS_FIELD_KEYS[d];
      var detailValue = cads[detailField];
      if (Object.prototype.toString.call(detailValue) === '[object Array]') {
        detailValue = detailValue.join(', ');
      }
      if (detailValue !== undefined && String(detailValue).trim()) {
        var detailTitle = fieldMap[detailField] || detailField;
        cadsDetails.push(detailTitle + ': ' + detailValue);
      }
    }
    details = cadsDetails.join('\n');
    mapping.details = details.trim() !== '';
  }
  if (!email) {
    var emailTitle = resolveFieldTitle_(normalizedTitles, 'email', fieldMap);
    if (emailTitle) {
      email = itemText_(byTitle[emailTitle]);
      mapping.email = email !== '';
    }
  } else {
    mapping.email = true;
  }

  var detailFieldsRaw = getOptionalProperty_('UIM_DETAILS_FIELDS', '');
  if (detailFieldsRaw) {
    var detailFields;
    try {
      detailFields = JSON.parse(detailFieldsRaw);
    } catch (detailParseError) {
      throw new Error('UIM_DETAILS_FIELDS must be a JSON array of required question titles.');
    }
    if (!Array.isArray(detailFields) || detailFields.length === 0 || detailFields.length > 30) {
      throw new Error('UIM_DETAILS_FIELDS needs 1-30 unique question titles.');
    }
    var seenDetailTitles = Object.create(null);
    var detailLines = detailFields.map(function (title) {
      if (typeof title !== 'string' || !title.trim()) {
        throw new Error('UIM_DETAILS_FIELDS contains an invalid question title.');
      }
      var key = normalizeTitle_(title);
      if (seenDetailTitles[key]) throw new Error('UIM_DETAILS_FIELDS contains duplicate question titles.');
      seenDetailTitles[key] = true;
      return { title: title.trim(), key: key };
    }).map(function (field) {
      if (!(field.key in byTitle) || !itemText_(byTitle[field.key]).trim()) {
        throw new Error('A required UIM_DETAILS_FIELDS answer is missing; check titles and required settings.');
      }
      return field.title + ': ' + itemText_(byTitle[field.key]);
    });
    details = detailLines.join('\n');
    mapping.details = true;
  }

  if (!name.trim() || !email.trim() || !details.trim() || !requestType.trim()) {
    throw new Error('Required answers missing; check name, email, details and request_type mappings.');
  }
  if (!response.getId() || name.length > 120 || requestType.length > 60 || details.length > 20000 || attachments.length > 3) {
    throw new Error('Payload exceeds UIM field or attachment limits.');
  }

  var payload = {
      google_response_id: response.getId(),
      requester_name: name,
      requester_email: email,
      email_verified: email !== '' && email === respondentEmail,
      request_type: requestType,
      details: details,
      answers: answers,
      submitted_at: response.getTimestamp().toISOString(),
      attachments: attachments,
  };
  if (cadsMode) payload.cads = cads;

  return {
    payload: payload,
    mapping: mapping,
  };
}

function collectAttachments_(itemResponse, maxBytes, attachments) {
  var fileIds = itemResponse.getResponse() || [];
  if (!Array.isArray(fileIds) || !Number.isFinite(maxBytes) || maxBytes <= 0) {
    throw new Error('Unexpected file-upload format or invalid attachment byte limit.');
  }
  if (attachments.length + fileIds.length > 3) throw new Error('At most three attachments are supported.');
  for (var i = 0; i < fileIds.length; i++) {
    var fileId = String(fileIds[i]);
    var entry = { drive_file_id: fileId, name: fileId };
    try {
      var file = DriveApp.getFileById(fileId);
      entry.name = file.getName();
      if (file.getSize() > maxBytes) {
        entry.unavailable = true;
        attachments.push(entry);
        continue;
      }
      var bytes = file.getBlob().getBytes();
      if (bytes.length === 0 || bytes.length > maxBytes) {
        entry.unavailable = true;
      } else {
        entry.content_base64 = Utilities.base64Encode(bytes);
      }
    } catch (driveErr) {
      // Keep the Drive file ID so reviewers know what could not be fetched.
      entry.unavailable = true;
      console.log('Attachment unavailable; its Drive reference is retained in the payload.');
    }
    attachments.push(entry);
  }
}

/**
 * Sign and POST one payload. Reuses nothing between attempts except the
 * payload body: every call generates a fresh timestamp and signature.
 * HTTP failures carry a numeric `.httpStatus`; missing-property errors carry
 * `.nonRetryable = true`.
 */
function signAndPost_(payload) {
  var importUrl = getRequiredProperty_('UIM_IMPORT_URL');
  var formId = getRequiredProperty_('UIM_FORM_ID');
  var secret = getRequiredProperty_('UIM_FORM_SECRET');
  if (!/^https:\/\/[^/?#@]+\/api\/integrations\/google-forms\/import$/.test(importUrl) || secret.length < 32) {
    var configError = new Error('Invalid HTTPS import endpoint or short secret.');
    configError.nonRetryable = true;
    throw configError;
  }

  var rawBody = JSON.stringify(payload);
  var timestamp = String(Math.floor(Date.now() / 1000));
  var signature = bytesToHex_(
    Utilities.computeHmacSha256Signature(
      timestamp + '.' + rawBody,
      secret,
      Utilities.Charset.UTF_8
    )
  );

  var httpResponse;
  try {
    httpResponse = UrlFetchApp.fetch(importUrl, {
    method: 'post',
    contentType: 'application/json',
    payload: rawBody,
    muteHttpExceptions: true,
    followRedirects: false,
    headers: {
      'X-UIM-Form-Id': formId,
      'X-UIM-Timestamp': timestamp,
      'X-UIM-Signature': signature,
    },
    });
  } catch (networkError) {
    throw new Error('Network delivery failed; check the local server and current tunnel URL.');
  }

  var status = httpResponse.getResponseCode();
  if (status < 200 || status >= 300) {
    var error = new Error('UIM import rejected with HTTP ' + status + '. Check server logs privately.');
    error.httpStatus = status;
    if (status === 429) {
      var headers = httpResponse.getAllHeaders();
      var retryAfter = headers['Retry-After'] || headers['retry-after'];
      error.retryAfterMs = Math.min(60000, Math.max(0, Number(retryAfter) * 1000 || 0));
    }
    throw error;
  }
  var result;
  try {
    result = JSON.parse(httpResponse.getContentText());
  } catch (parseError) {
    throw new Error('Import endpoint returned a non-JSON response.');
  }
  if (!result || typeof result.reference !== 'string' || typeof result.duplicate !== 'boolean') {
    throw new Error('Import endpoint returned an unexpected response contract.');
  }
  return result;
}

function safeError_(err) {
  return err.httpStatus ? 'HTTP ' + err.httpStatus : 'Configuration, mapping or network failure; run diagnostics and retry this response.';
}

function getPinnedForm_() {
  var form = FormApp.getActiveForm();
  if (!form || form.getId() !== getRequiredProperty_('UIM_GOOGLE_FORM_ID')) {
    throw new Error('Bound form does not match UIM_GOOGLE_FORM_ID; refusing to import.');
  }
  return form;
}

function installFormSubmitTrigger() {
  var form = getPinnedForm_();
  var triggers = ScriptApp.getProjectTriggers().filter(function (trigger) {
    return trigger.getHandlerFunction() === 'onGuestFormSubmit';
  });
  if (triggers.length === 1 && triggers[0].getTriggerSourceId() === form.getId() &&
      triggers[0].getEventType() === ScriptApp.EventType.ON_FORM_SUBMIT) {
    console.log('The form-submit trigger already exists; nothing changed.');
    return;
  }
  if (triggers.length) throw new Error('Conflicting or duplicate triggers exist; review them manually.');
  ScriptApp.newTrigger('onGuestFormSubmit').forForm(form).onFormSubmit().create();
  console.log('Installed one form-submit trigger for the pinned form.');
}

function checkLocalConnectivity() {
  var endpoint = getRequiredProperty_('UIM_IMPORT_URL');
  if (!/^https:\/\/[^/?#@]+\/api\/integrations\/google-forms\/import$/.test(endpoint)) {
    throw new Error('Configure the exact HTTPS import endpoint first.');
  }
  try {
    var response = UrlFetchApp.fetch(endpoint.replace('/api/integrations/google-forms/import', '/up'), {
      method: 'get', muteHttpExceptions: true, followRedirects: false,
    });
    var status = response.getResponseCode();
    console.log('Local health check HTTP ' + status + '; no import was attempted.');
    return status;
  } catch (err) {
    throw new Error('Health check failed; start Laravel and verify the current tunnel URL.');
  }
}

/**
 * POST with retry/backoff for transient failures only (network errors and
 * 408/429/5xx). Non-retryable rejections (401/409/413/415/422) throw on the
 * first attempt. Re-sending is safe: UIM dedupes on the Google response ID
 * and returns { duplicate: true } instead of creating a second request.
 */
function postImportPayload_(payload, maxRetries) {
  var retries = maxRetries === undefined || maxRetries === null ? DEFAULT_MAX_RETRIES : maxRetries;
  var attempt = 0;
  for (;;) {
    try {
      return signAndPost_(payload);
    } catch (err) {
      var status = err.httpStatus;
      var retryable = !err.nonRetryable &&
        (status === undefined || RETRYABLE_STATUS.indexOf(status) !== -1);
      if (attempt >= retries || !retryable) throw err;
      var delayMs = Math.max(RETRY_BASE_DELAY_MS * Math.pow(2, attempt), err.retryAfterMs || 0);
      console.log('UIM import attempt ' + (attempt + 1) + ' failed (' + safeError_(err) + '). Retrying in ' + delayMs + ' ms.');
      Utilities.sleep(delayMs);
      attempt++;
    }
  }
}

/**
 * Re-import answers that were already submitted to this form. Safe to run
 * repeatedly: UIM dedupes on (form_id, google_response_id) and reports
 * duplicates without creating rows.
 *
 * Dry-run by default. To import for real, set UIM_BACKFILL_DRY_RUN=false in
 * Script Properties only after reviewing the dry-run output — get approval
 * before importing anything into the live pipeline.
 */
function backfillExistingResponses() {
  var form = getPinnedForm_();
  var dryRun = getBooleanProperty_('UIM_BACKFILL_DRY_RUN', true);
  var limit = Number(getOptionalProperty_('UIM_BACKFILL_LIMIT', '25'));
  var offset = Number(getOptionalProperty_('UIM_BACKFILL_OFFSET', '0'));
  if (!Number.isInteger(limit) || limit < 1 || limit > 50 || !Number.isInteger(offset) || offset < 0) {
    throw new Error('Backfill needs a batch limit of 1-50 and a nonnegative integer offset.');
  }
  var lock = LockService.getScriptLock();
  if (!lock.tryLock(1000)) throw new Error('Another backfill is running.');
  try {
    var started = Date.now();
    var responses = form.getResponses();
    var summary = { dryRun: dryRun, total: responses.length, processed: 0, posted: 0,
      duplicates: 0, failed: 0, wouldPost: 0, skipped: Math.min(offset, responses.length), nextOffset: offset };
    for (var i = offset; i < responses.length && summary.processed < limit; i++) {
      // Leave time for retries and summary output before Apps Script's execution limit.
      if (Date.now() - started >= 240000) break;
      summary.processed++;
      try {
        var built = buildImportPayloadFromResponse_(responses[i]);
        if (dryRun) {
          summary.wouldPost++;
        } else {
          var result = postImportPayload_(built.payload);
          if (result.duplicate) summary.duplicates++;
          else summary.posted++;
          Utilities.sleep(BACKFILL_PAUSE_MS);
        }
        summary.nextOffset = i + 1;
      } catch (err) {
        summary.failed++;
        console.error('Backfill stopped at index ' + i + ', response ' + responses[i].getId() + ': ' + safeError_(err));
        break; // Retry this index, never skip a failed response automatically.
      }
    }
    console.log('UIM backfill summary: ' + JSON.stringify(summary));
    return summary;
  } finally {
    lock.releaseLock();
  }
}

/**
 * Print the form's items and how each UIM field resolves. Run before the
 * first live submission to catch renamed or differently-worded items; the
 * fix is a UIM_FIELD_MAP entry per unmatched field.
 */
function diagnoseFormMapping() {
  var form = FormApp.getActiveForm();
  if (!form) {
    console.log('This script is not bound to a Google Form. Open it from the form via Extensions > Apps Script.');
    return;
  }
  var items = form.getItems();
  var normalizedTitles = [];
  console.log('Form: "' + form.getTitle() + '" (' + items.length + ' item(s))');
  for (var i = 0; i < items.length; i++) {
    var type = items[i].getType().toString();
    var title = items[i].getTitle();
    console.log('  item ' + (i + 1) + ': "' + title + '" [' + type + ']');
    if (type !== 'FILE_UPLOAD') normalizedTitles.push(normalizeTitle_(title));
  }

  var fieldMap = {};
  try {
    fieldMap = getFieldMap_();
  } catch (mapErr) {
    console.log('UIM_FIELD_MAP could not be read: ' + mapErr);
  }

  var fields = MAPPED_FIELDS;
  for (var f = 0; f < fields.length; f++) {
    var matched = resolveFieldTitle_(normalizedTitles, fields[f], fieldMap);
    console.log('  ' + fields[f] + ' -> ' + (matched ? '"' + matched + '"' : 'NO MATCH — add UIM_FIELD_MAP.' + fields[f]));
  }
  console.log('Note: a Google-verified respondent email replaces the email mapping when "Collect email addresses" is set. UIM requires name, email, request_type and details on every payload. CADS canonical fields must be configured with UIM_FIELD_MAP.');
}

/**
 * Check the Script Properties without sending anything. Run first when
 * wiring a new form or debugging 401s.
 */
function verifyImportConfiguration() {
  var problems = [];
  var url = getOptionalProperty_('UIM_IMPORT_URL', '');
  var formId = getOptionalProperty_('UIM_FORM_ID', '');
  var secret = getOptionalProperty_('UIM_FORM_SECRET', '');

  if (!url) {
    problems.push('UIM_IMPORT_URL is not set.');
  } else {
    if (url.indexOf('https://') !== 0) problems.push('UIM_IMPORT_URL should start with https:// (found: ' + url.substring(0, 20) + '...).');
    if (url.indexOf('/api/integrations/google-forms/import') === -1) problems.push('UIM_IMPORT_URL should end with /api/integrations/google-forms/import.');
  }
  if (!formId) problems.push('UIM_FORM_ID is not set.');
  if (!secret) {
    problems.push('UIM_FORM_SECRET is not set.');
  } else if (String(secret).length < 32) {
    problems.push('UIM_FORM_SECRET is shorter than 32 characters.');
  }
  try { getPinnedForm_(); } catch (formError) { problems.push('Set UIM_GOOGLE_FORM_ID to the bound TEST form editor ID.'); }

  if (problems.length) {
    console.log('UIM configuration problems:\n - ' + problems.join('\n - '));
  } else {
    console.log('UIM configuration looks complete. Run diagnoseFormMapping() to check field titles, then submit one test response.');
  }
  return problems;
}
