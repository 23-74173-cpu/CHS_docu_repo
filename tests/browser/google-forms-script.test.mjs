import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { createHmac } from 'node:crypto';
import { test } from 'node:test';
import vm from 'node:vm';

const source = readFileSync(new URL('../../docs/integrations/google-forms/apps-script.gs', import.meta.url), 'utf8');

test('configured detail questions preserve labelled answers alongside verified email', () => {
  const f = fixture({ UIM_DETAILS_FIELDS: '["Position","Project/Event Title","Releasement of Budget","Purpose/Intended use of the budget","DATA PRIVACY CONSENT","Confirmation"]' });
  const values = { 'Full Name': 'Fixture Person', Position: 'Treasurer', 'Project/Event Title': 'Fixture Event', 'Releasement of Budget': '2026-10-20', 'Purpose/Intended use of the budget': 'Reimbursement', 'DATA PRIVACY CONSENT': ['I consent'], Confirmation: ['Confirmed'] };
  f.response.getRespondentEmail = () => 'fixture@example.test';
  f.response.getItemResponses = () => Object.entries(values).map(([title, value]) => ({ getItem: () => ({ getTitle: () => title, getType: () => 'TEXT' }), getResponse: () => value }));
  const payload = f.context.buildImportPayloadFromResponse_(f.response).payload;
  assert.equal(payload.email_verified, true);
  assert.equal(payload.requester_name, 'Fixture Person');
  for (const [title, value] of Object.entries(values).slice(1)) assert.ok(payload.details.includes(`${title}: ${value}`));
});

test('CADS mappings preserve every answer and canonical document fields', () => {
  const fieldMap = {
    name: 'Name',
    position_category: 'Position (Category)',
    specified_position: 'Specify',
    document_types: 'Document Type',
    document_url: 'Link to the Document',
    project_title: 'Project Title',
    finalization_status: 'Document Finalization Status',
    requester_remarks: 'Remarks (For Secretariat Use Only)',
  };
  const required = ['Data Privacy Consent', 'Name', 'Position (Category)', 'Specify', 'Document Type', 'Link to the Document', 'Project Title', 'Document Finalization Status'];
  const f = fixture({ UIM_REQUEST_TYPE: 'document_tracking', UIM_FIELD_MAP: JSON.stringify(fieldMap), UIM_REQUIRED_FIELDS: JSON.stringify(required) });
  const values = {
    'Data Privacy Consent': ['I consent'],
    Name: 'Fixture Person',
    'Position (Category)': 'Committee Head',
    Specify: 'CADS Head',
    'Document Type': ['Endorsement Letter', 'Resolution'],
    'Link to the Document': 'https://docs.google.com/document/d/fixture/edit',
    'Project Title': 'Academic documents',
    'Document Finalization Status': 'Completed',
    'Remarks (For Secretariat Use Only)': 'Please review.',
  };
  f.response.getRespondentEmail = () => 'fixture@example.test';
  f.response.getItemResponses = () => Object.entries(values).map(([title, value]) => ({ getItem: () => ({ getTitle: () => title, getType: () => 'TEXT' }), getResponse: () => value }));

  const payload = f.context.buildImportPayloadFromResponse_(f.response).payload;
  assert.deepEqual(payload.cads.document_types, ['Endorsement Letter', 'Resolution']);
  assert.equal(payload.cads.document_url, values['Link to the Document']);
  assert.deepEqual(payload.answers['Document Type'], values['Document Type']);
  assert.equal(payload.answers['Remarks (For Secretariat Use Only)'][0], 'Please review.');
});

test('missing configured required detail answer prevents preview and posting', () => {
  const f = fixture({ UIM_DETAILS_FIELDS: '["Position"]' });
  assert.equal(f.context.backfillExistingResponses().failed, 1);
  assert.equal(f.posts.length, 0);
});

test('invalid detail question configuration is rejected', () => {
  for (const value of ['{}', '[]', '[""]', '["Position","position"]']) {
    const f = fixture({ UIM_DETAILS_FIELDS: value });
    assert.throws(() => f.context.buildImportPayloadFromResponse_(f.response), /UIM_DETAILS_FIELDS/);
  }
});

function fixture(properties = {}, statuses = [200]) {
  const posts = [];
  const sleeps = [];
  const logs = [];
  const props = { UIM_IMPORT_URL: 'https://fixture.test/api/integrations/google-forms/import', UIM_FORM_ID: 'fixture', UIM_GOOGLE_FORM_ID: 'test-editor-id', UIM_FORM_SECRET: 'f'.repeat(32), ...properties };
  const item = (title, value) => ({ getItem: () => ({ getTitle: () => title, getType: () => 'TEXT' }), getResponse: () => value });
  const response = {
    getId: () => 'fixture-response', getRespondentEmail: () => '',
    getTimestamp: () => new Date('2026-01-01T00:00:00Z'),
    getItemResponses: () => [item('Name', 'Fixture Member'), item('Email', 'fixture@example.test'), item('Description', 'Fixture details')],
  };
  const responses = [response];
  const form = { getId: () => 'test-editor-id', getResponses: () => responses };
  const triggers = [];
  let locked = false;
  const context = vm.createContext({
    console: { log: message => logs.push(message), error: message => logs.push(message) },
    PropertiesService: { getScriptProperties: () => ({ getProperty: key => props[key] ?? null }) },
    FormApp: { getActiveForm: () => form },
    LockService: { getScriptLock: () => ({ tryLock: () => { if (locked) return false; locked = true; return true; }, releaseLock: () => { locked = false; } }) },
    ScriptApp: {
      EventType: { ON_FORM_SUBMIT: 'submit' }, getProjectTriggers: () => triggers,
      newTrigger: handler => ({ forForm: bound => ({ onFormSubmit: () => ({ create: () => {
        triggers.push({ getHandlerFunction: () => handler, getTriggerSourceId: () => bound.getId(), getEventType: () => 'submit' });
      } }) }) }),
    },
    Utilities: {
      Charset: { UTF_8: 'utf8' }, sleep: delay => sleeps.push(delay),
      computeHmacSha256Signature: (body, secret) => [...createHmac('sha256', secret).update(body).digest()],
    },
    UrlFetchApp: { fetch: (url, options) => {
      posts.push({ url, ...options });
      const status = statuses[Math.min(posts.length - 1, statuses.length - 1)];
      return { getResponseCode: () => status, getAllHeaders: () => ({ 'Retry-After': '3' }), getContentText: () => status === 200
        ? JSON.stringify({ reference: 'CR-1', duplicate: posts.length > 1 }) : 'SECRET AND PERSONAL DATA MUST NOT BE LOGGED' };
    } },
  });
  vm.runInContext(source, context);
  return { context, posts, sleeps, response, responses, props, logs, triggers, form };
}

test('backfill defaults to preview and maps aliases without trusting typed email', () => {
  const { context, posts, response } = fixture();
  const built = context.buildImportPayloadFromResponse_(response);
  assert.equal(built.payload.requester_name, 'Fixture Member');
  assert.equal(built.payload.email_verified, false);
  assert.equal(built.payload.details, 'Fixture details');
  assert.equal(context.backfillExistingResponses().wouldPost, 1);
  assert.equal(posts.length, 0);
});

test('invalid dry-run setting refuses to post', () => {
  const { context, posts } = fixture({ UIM_BACKFILL_DRY_RUN: 'flase' });
  assert.throws(() => context.backfillExistingResponses(), /must be true or false/);
  assert.equal(posts.length, 0);
});

test('explicit backfill signs payload and counts duplicate responses', () => {
  const { context, posts } = fixture({ UIM_BACKFILL_DRY_RUN: 'false' });
  assert.equal(context.backfillExistingResponses().posted, 1);
  assert.equal(context.backfillExistingResponses().duplicates, 1);
  const post = posts[0];
  assert.equal(post.headers['X-UIM-Signature'], createHmac('sha256', 'f'.repeat(32))
    .update(`${post.headers['X-UIM-Timestamp']}.${post.payload}`).digest('hex'));
});

test('transient failures retry, validation failures do not', () => {
  const transient = fixture({}, [503, 200]);
  transient.context.postImportPayload_({ google_response_id: 'fixture' });
  assert.equal(transient.posts.length, 2);
  assert.deepEqual(transient.sleeps, [1000]);
  const invalid = fixture({}, [422]);
  assert.throws(() => invalid.context.postImportPayload_({}), /HTTP 422/);
  assert.equal(invalid.posts.length, 1);
});

test('field map must be an object', () => {
  const { context } = fixture({ UIM_FIELD_MAP: '[]' });
  assert.throws(() => context.getFieldMap_(), /must be a JSON object/);
});

test('explicit mapping takes precedence over aliases', () => {
  const { context } = fixture({ UIM_FIELD_MAP: '{"name":"Officer legal name"}' });
  assert.equal(context.resolveFieldTitle_(['name', 'officer legal name'], 'name', context.getFieldMap_()), 'officer legal name');
});

test('a renamed explicit field fails instead of silently falling back to an alias', () => {
  const { context, response } = fixture({ UIM_FIELD_MAP: '{"name":"Missing title"}' });
  assert.throws(() => context.buildImportPayloadFromResponse_(response), /Explicit field mapping/);
});

test('wrong pinned form blocks backfill and trigger installation', () => {
  const { context, posts } = fixture({ UIM_GOOGLE_FORM_ID: 'different-form' });
  assert.throws(() => context.backfillExistingResponses(), /does not match/);
  assert.throws(() => context.installFormSubmitTrigger(), /does not match/);
  assert.equal(posts.length, 0);
});

test('trigger installation is idempotent and refuses duplicate handlers', () => {
  const { context, triggers } = fixture();
  context.installFormSubmitTrigger();
  context.installFormSubmitTrigger();
  assert.equal(triggers.length, 1);
  triggers.push(triggers[0]);
  assert.throws(() => context.installFormSubmitTrigger(), /duplicate triggers/);
});

test('bounded backfill resumes at the failed index and preserves original timestamp', () => {
  const f = fixture({ UIM_BACKFILL_DRY_RUN: 'false', UIM_BACKFILL_LIMIT: '2' }, [200, 422]);
  f.responses.push({ ...f.response, getId: () => 'second-response' });
  let summary = f.context.backfillExistingResponses();
  assert.equal(summary.posted, 1);
  assert.equal(summary.failed, 1);
  assert.equal(summary.nextOffset, 1);
  assert.equal(JSON.parse(f.posts[0].payload).submitted_at, '2026-01-01T00:00:00.000Z');
  f.props.UIM_BACKFILL_OFFSET = '1';
  f.props.UIM_BACKFILL_DRY_RUN = 'true';
  summary = f.context.backfillExistingResponses();
  assert.equal(summary.wouldPost, 1);
  assert.equal(summary.skipped, 1);
  assert.equal(summary.nextOffset, 2);
  assert.equal(f.posts.length, 2);
});

test('batch limits and offsets reject invalid values before fetching', () => {
  for (const properties of [{ UIM_BACKFILL_LIMIT: '0' }, { UIM_BACKFILL_LIMIT: '51' }, { UIM_BACKFILL_OFFSET: '-1' }]) {
    const f = fixture(properties);
    assert.throws(() => f.context.backfillExistingResponses(), /batch limit/);
    assert.equal(f.posts.length, 0);
  }
});

test('429 honors Retry-After and logs never contain the response body', () => {
  const f = fixture({}, [429, 200]);
  f.context.postImportPayload_({});
  assert.deepEqual(f.sleeps, [3000]);
  assert.ok(!f.logs.join(' ').includes('SECRET AND PERSONAL DATA'));
});

test('redirects are not followed and never resend signed data to another origin', () => {
  const f = fixture({}, [302]);
  assert.throws(() => f.context.postImportPayload_({}), /HTTP 302/);
  assert.equal(f.posts.length, 1);
  assert.equal(f.posts[0].followRedirects, false);
});

test('missing email stops preview without claiming it would import', () => {
  const f = fixture();
  f.response.getItemResponses = () => [];
  const summary = f.context.backfillExistingResponses();
  assert.equal(summary.failed, 1);
  assert.equal(summary.wouldPost, 0);
  assert.equal(summary.nextOffset, 0);
  assert.equal(f.posts.length, 0);
});

test('submit event must come from the pinned form', () => {
  const f = fixture();
  assert.throws(() => f.context.onGuestFormSubmit({ response: f.response, source: { getId: () => 'other' } }), /installable/);
  f.context.onGuestFormSubmit({ response: f.response, source: f.form });
  assert.equal(f.posts.length, 1);
});

test('health check never sends payload or HMAC headers', () => {
  const f = fixture();
  assert.equal(f.context.checkLocalConnectivity(), 200);
  assert.equal(f.posts[0].url, 'https://fixture.test/up');
  assert.equal(f.posts[0].method, 'get');
  assert.equal(f.posts[0].payload, undefined);
  assert.equal(f.posts[0].headers, undefined);
});

test('oversize Drive attachment retains reference without reading its bytes', () => {
  const f = fixture();
  let bytesRead = false;
  f.context.DriveApp = { getFileById: () => ({
    getName: () => 'fixture.txt', getSize: () => 6000000,
    getBlob: () => { bytesRead = true; throw new Error('Must not read oversize file'); },
  }) };
  const references = [];
  f.context.collectAttachments_({ getResponse: () => ['fixture-drive-id'] }, 5242880, references);
  assert.equal(references.length, 1);
  assert.equal(references[0].drive_file_id, 'fixture-drive-id');
  assert.equal(references[0].unavailable, true);
  assert.equal(references[0].content_base64, undefined);
  assert.equal(bytesRead, false);
});

test('unexpected upload formats fail rather than becoming broken references', () => {
  const f = fixture();
  assert.throws(() => f.context.collectAttachments_({ getResponse: () => 'not-an-array' }, 100, []), /Unexpected/);
});

test('blank optional request type uses the default without losing other answers', () => {
  const f = fixture();
  const original = f.response.getItemResponses();
  f.response.getItemResponses = () => [...original, {
    getItem: () => ({ getTitle: () => 'Request type', getType: () => 'TEXT' }), getResponse: () => '',
  }];
  assert.equal(f.context.buildImportPayloadFromResponse_(f.response).payload.request_type, 'general');
});

test('backfill lock rejects concurrent runs and releases after a failure', () => {
  const f = fixture({ UIM_BACKFILL_DRY_RUN: 'false' }, [422]);
  assert.equal(f.context.backfillExistingResponses().failed, 1);
  assert.equal(f.context.backfillExistingResponses().failed, 1);
  f.context.LockService = { getScriptLock: () => ({ tryLock: () => false }) };
  assert.throws(() => f.context.backfillExistingResponses(), /Another backfill/);
});
