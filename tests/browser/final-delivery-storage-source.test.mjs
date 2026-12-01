import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';

const source = readFileSync(new URL('./final-nonadmin-delivery-screenshot.mjs', import.meta.url), 'utf8');

test('final delivery boot uses private handoff password for isolated seeded storage', () => {
  assert.match(source, /bootApp\(\{ uatPassword: password \}\)/);
  assert.doesNotMatch(source, /const \{ base, stop \} = await bootApp\(\);/);
});
