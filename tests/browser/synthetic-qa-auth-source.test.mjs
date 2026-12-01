import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';

const files = [
  'tests/browser/nonadmin-screenshot-capture.mjs',
  'tests/browser/cfim-workflow-screenshot.mjs',
  'tests/browser/chear-cads-workflow-screenshot.mjs',
];
const source = (file) => readFileSync(new URL(`../../${file}`, import.meta.url), 'utf8');

test('synthetic capture accounts use the private handoff password', () => {
  for (const file of files) {
    const text = source(file);
    assert.match(text, /const password = process\.env\.UAT_PASSWORD/);
    assert.match(text, /refusing ephemeral account passwords/);
    assert.doesNotMatch(text, /password\s*=\s*`Screenshot-\$\{randomBytes/);
    assert.doesNotMatch(text, /console\.log\([^)]*password/);
    assert.match(text, /role\.toUpperCase\(\)\} \$\{tag\}/);
  }
});

test('capture scripts keep run identity separate from credential identity', () => {
  for (const file of files) {
    const text = source(file);
    assert.match(text, /randomBytes\(6\)\.toString\('hex'\)/);
    assert.match(text, /example\.test/);
  }
});
