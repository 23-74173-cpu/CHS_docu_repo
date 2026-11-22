import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import path from 'node:path';
import test from 'node:test';

const source = readFileSync(path.resolve('tests/browser/h5-authenticated-uat.mjs'), 'utf8');

const groupStart = source.indexOf('async function group(');
const groupEnd = source.indexOf('function fixture(', groupStart);
const groupBody = source.slice(groupStart, groupEnd);

test('group function captures failed groups', () => {
  assert.match(source, /const failedGroups = new Set\(\)/, 'must declare failedGroups Set');
});

test('group function tracks failed group ids', () => {
  assert.match(source, /failedGroups\.add\(id\)/, 'must record failed group id');
});

test('group function defines explicit dependency map', () => {
  assert.match(source, /const groupDependencies = \{/, 'must declare groupDependencies object');
});

test('group dependencies correctly links U11 and U12 to U10', () => {
  assert.match(source, /U11: \['U10'\]/, 'U11 must depend on U10');
  assert.match(source, /U12: \['U10'\]/, 'U12 must depend on U10');
});

test('group function marks BLOCKED dependent groups', () => {
  assert.match(source, /result\.groups\[id\] = \{ status: 'BLOCKED', reason: 'dependency_failed'/, 'must mark BLOCKED groups');
});

test('group function continues after failure instead of throwing', () => {
  assert.doesNotMatch(groupBody, /throw\b/, 'group function must not throw after catching failure');
  assert.match(groupBody, /failedGroups\.add\(id\)/, 'must record failure');
});

test('group function startFrom skip logic is correctly inverted', () => {
  assert.match(groupBody, /parseInt\(id\.slice\(1, 3\), 10\) < parseInt\(startFrom\.slice\(1, 3\), 10\)/, 'must skip groups before startFrom');
});

test('group function diagnostic captures sanitized data', () => {
  assert.match(groupBody, /failure: error\.safeLabel \?\? error\.name/, 'must capture safeLabel');
  assert.match(groupBody, /step: currentStep/, 'must capture current step');
});

test('dependency map has correct entries', () => {
  assert.match(source, /U07: \[\]/, 'U07 has no dependencies');
  assert.match(source, /U08: \[\]/, 'U08 has no dependencies');
  assert.match(source, /U09: \[\]/, 'U09 has no dependencies');
  assert.match(source, /U10: \[\]/, 'U10 has no dependencies');
  assert.match(source, /U13: \[\]/, 'U13 has no dependencies');
  assert.match(source, /U14: \[\]/, 'U14 has no dependencies');
  assert.match(source, /U15: \[\]/, 'U15 has no dependencies');
  assert.match(source, /U16: \[\]/, 'U16 has no dependencies');
  assert.match(source, /U17: \[\]/, 'U17 has no dependencies');
  assert.match(source, /U18: \[\]/, 'U18 has no dependencies');
});