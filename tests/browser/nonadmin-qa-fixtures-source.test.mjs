import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';

const helper = readFileSync(new URL('./lib/nonadmin-qa-fixtures.mjs', import.meta.url), 'utf8');

test('remaining fixture helper requires private handoff authentication', () => {
  assert.match(helper, /UAT_PASSWORD/);
  assert.match(helper, /length < 16/);
  assert.doesNotMatch(helper, /Screenshot-[A-Za-z0-9]|pw123456|password\s*:/);
});

test('remaining fixture identities are unique, run-tagged member accounts', () => {
  assert.match(helper, /qa\.remaining\./);
  assert.match(helper, /role: 'member'/);
  assert.match(helper, /tag\}/);
  assert.match(helper, /assignments: \[\{ committee_key: committee, position \}\]/);
  assert.doesNotMatch(helper, /['"]\/admin(?:\/|['"])/);
});

test('remaining helper keeps non-admin routes and stable request/download IDs explicit', () => {
  for (const contract of ['/member/documents', '/member/requests', '/member/my-requests', '/member/guest-requests', '/member/documents/${id}/download', '/member/requests/${id}/acknowledge']) {
    assert.ok(helper.includes(contract), contract);
  }
  assert.ok(helper.includes("/^committee-request-member-(\\d+)$/.exec"));
  assert.match(helper, /nonAdminRouteContracts/);
});

test('remaining helper does not contain database writes or destructive setup', () => {
  assert.doesNotMatch(helper, /DB::|insert|update|delete|migrate|seed|reset|tinker|artisan/);
});
