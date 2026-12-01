import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';

const finalScript = readFileSync(new URL('./final-nonadmin-delivery-screenshot.mjs', import.meta.url), 'utf8');
const creationScript = readFileSync(new URL('./remaining-request-guest-screenshot.mjs', import.meta.url), 'utf8');

test('request creation persists the exact request ID and ownership metadata', () => {
  assert.match(creationScript, /remaining-request-\$\{tag\}\.json/);
  assert.match(creationScript, /requestId, subject: requestSubject, from: 'chear', to: 'cfim'/);
  assert.match(creationScript, /data-request-card/);
  assert.doesNotMatch(creationScript, /data-request-card\]\)\.first\(\)/);
});

test('delivery capture requires a stable request ID or manifest', () => {
  assert.match(finalScript, /UIM_REQUEST_ID/);
  assert.match(finalScript, /UIM_REQUEST_MANIFEST/);
  assert.match(finalScript, /member\/requests\/\$\{requestId\}/);
  assert.match(finalScript, /request-workspace-page/);
  assert.match(finalScript, /DR-\$\{requestId\}/);
  assert.doesNotMatch(finalScript, /data-request-card\].*first/);
  assert.doesNotMatch(finalScript, /Remaining access request screenshot/);
});
