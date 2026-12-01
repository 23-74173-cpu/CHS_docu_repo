import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';

const helper = readFileSync(new URL('./lib/confirm-dialog.mjs', import.meta.url), 'utf8');

test('confirmation helper scopes the active dialog and refuses hidden primary controls', () => {
  assert.match(helper, /#uimConfirmModal\.is-open/);
  assert.match(helper, /\.last\(\)/);
  assert.match(helper, /!\(await primary\.isVisible\(\)\)/);
  assert.match(helper, /confirmation primary unavailable/);
  assert.match(helper, /#uimConfirmTitle/);
  assert.match(helper, /#uimConfirmMessage/);
});

test('request capture uses the shared confirmation helper', () => {
  const source = readFileSync(new URL('./remaining-request-guest-screenshot.mjs', import.meta.url), 'utf8');
  assert.match(source, /import \{ confirmVisible \} from '\.\/lib\/confirm-dialog\.mjs'/);
  assert.match(source, /confirmVisible\(page, 'document-request confirmation'\)/);
});
