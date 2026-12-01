import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';

const source = readFileSync(new URL('./chear-cads-workflow-screenshot.mjs', import.meta.url), 'utf8');

test('CHEAR/CADS capture identifies unique saved cards before extracting request IDs', () => {
  assert.match(source, /const cards = page\.locator\('\[data-request-card\]'\)\.filter\(\{ hasText: subject \}\);/);
  assert.match(source, /expected one uniquely identified saved request card/);
  assert.match(source, /const identity = await cards\.first\(\)\.getAttribute\('data-request-card'\)/);
  assert.ok(source.includes("const match = /^committee-request-member-(\\d+)$/.exec(identity ?? '');"));
  assert.match(source, /\.cr-workspace\[data-request-id="\$\{requestId\}"\]/);
});

test('CHEAR/CADS fixture authorities match the application workflow contract', () => {
  assert.match(source, /role === 'ph'\) authorities\.push\(\{ committee_key: committee\.key, stage: 'review'/);
  assert.match(source, /role === 'fo'\) authorities\.push\(\{ committee_key: committee\.key, stage: 'approval'/);
  assert.match(source, /position\] of \[\['ph', 'Project Head'\], \['cm', 'Member'\], \['fo', 'Facilitating Officer'\]\]/);
  assert.match(source, /const reviewerValue = await reviewerOption\.getAttribute\('value'\)/);
  assert.match(source, /selectOption\(reviewerValue\)/);
  assert.match(source, /const approverValue = await approverOption\.getAttribute\('value'\)/);
  assert.match(source, /selectOption\(approverValue\)/);
  assert.match(source, /rendered options=\$\{JSON\.stringify\(reviewerOptions\)\}/);
});
