import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';

const launcher = readFileSync('scripts/qa/h5-browser-uat.py', 'utf8');
const browser = readFileSync('tests/browser/h5-authenticated-uat.mjs', 'utf8');
const app = readFileSync('scripts/qa/h5-browser-app.php', 'utf8');

test('exact final-three selection preserves evidence and bounds deadline before Docker', () => {
  assert.match(launcher, /selected_groups == \["U14", "U15", "U17"\]/);
  assert.match(launcher, /seconds <= 7200/);
  assert.match(launcher, /"selectedGroups": selected_groups/);
  assert.match(launcher, /"deadline_utc": until_dt\.isoformat\(\)/);
  assert.match(launcher, /result\["groups"\] = prior_results\["groups"\]\.copy\(\)/);
  assert.match(browser, /selectedGroups && !selectedGroups\.includes\(id\)/);
});

test('diagnostics are bounded, secret-free and isolation failures are fatal', () => {
  assert.match(browser, /performance\.getEntriesByType\('navigation'\)/);
  assert.match(browser, /name \+ '\.jsonl'/);
  assert.match(browser, /diagnostic\('navigation-diagnostics'/);
  assert.match(browser, /diagnostic\('console-diagnostics'/);
  assert.match(browser, /error\.isolationFatal/);
  assert.match(app, /'http-timings\.jsonl'/);
  assert.match(app, /public static function diagnose\(\): array/);
  assert.match(browser, /fixture\('diagnose'\)/);
  assert.match(browser, /selectedGroups \? snapshot\(\)\.committee_requests\.find\(r => r\.id === 24\)/);
});
