// Pure mocked locator flow: never imports Playwright, boots Laravel or connects to a server.
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';
import { openRequestWorkspace } from './lib/request-workspace.mjs';

const base = 'http://127.0.0.1:65520';
const subject = 'Synthetic request & reference';

test('My requests resolves the committee registry in both creation dialogs', () => {
  const view = readFileSync(new URL('../../resources/views/member/my-requests.blade.php', import.meta.url), 'utf8');
  assert.ok(view.includes('\\App\\Services\\CommitteeRegistry::all()'));
  assert.ok(view.includes('\\App\\Services\\CommitteeRegistry::submissionEntries()'));
  assert.doesNotMatch(view, /(?<![\\\w])CommitteeRegistry::/);
});

function fixture(overrides = {}) {
  const portal = overrides.portal ?? 'member';
  const detailUrl = new URL(`/${portal}/committee-requests/42`, base);
  detailUrl.searchParams.set('q', subject);
  const calls = [];
  const workspace = {
    count: async () => overrides.workspaceCount ?? 1,
    waitFor: async (options) => { assert.deepEqual(options, { state: 'visible' }); calls.push('visible'); },
    locator: (selector) => {
      assert.equal(selector, '[role="tablist"]');
      return { count: async () => overrides.tabs ?? 0 };
    },
  };
  const link = {
    count: async () => 1,
    getAttribute: async (name) => { assert.equal(name, 'href'); return overrides.href ?? detailUrl.href; },
    click: async () => { calls.push('click'); },
  };
  const card = {
    count: async () => overrides.cardCount ?? 1,
    getAttribute: async (name) => { assert.equal(name, 'data-request-card'); return overrides.identity ?? `committee-request-${portal}-42`; },
    innerText: async () => 'Saved synthetic status',
    locator: (selector) => {
      assert.equal(selector, '.request-row-state .status-badge.is-approved');
      return { count: async () => overrides.approvedCount ?? 1 };
    },
    getByRole: (role, options) => {
      assert.equal(role, 'link');
      assert.ok(options.name.test('View details for CR-42'));
      return link;
    },
  };
  const page = {
    goto: async (url) => {
      calls.push('list');
      assert.equal(new URL(url).pathname, `/${portal}/committee-requests`);
      assert.equal(new URL(url).searchParams.get('q'), subject);
      return { status: () => overrides.status ?? 200 };
    },
    getByRole: (role, options) => {
      assert.equal(role, 'article');
      assert.deepEqual(options, { name: subject, exact: true });
      return card;
    },
    waitForURL: async (url) => { assert.equal(url, detailUrl.href); calls.push('wait-url'); },
    locator: (selector) => { assert.equal(selector, '.cr-workspace'); return workspace; },
  };
  return { page, calls, workspace };
}

for (const portal of ['member', 'admin']) {
  test(`${portal} follows the exact request link and retains a saved list snapshot`, async () => {
    const f = fixture({ portal });
    const result = await openRequestWorkspace(f.page, base, subject, portal);
    assert.equal(result.workspace, f.workspace);
    assert.equal(result.detailPath, `/${portal}/committee-requests/42`);
    assert.equal(result.requestId, '42');
    assert.equal(result.listText, 'Saved synthetic status');
    assert.equal(result.isApproved, true);
    assert.deepEqual(f.calls, ['list', 'wait-url', 'click', 'visible']);
  });
}

for (const [label, overrides] of Object.entries({
  denied: { status: 403 },
  duplicate: { cardCount: 2 },
  missing: { cardCount: 0 },
  'other portal identity': { identity: 'committee-request-admin-42' },
  'cross-origin link': { href: 'https://example.test/member/committee-requests/42' },
  'different request link': { href: `${base}/member/committee-requests/99` },
  'lost list query': { href: `${base}/member/committee-requests/42` },
})) {
  test(`refuses ${label} before following a details link`, async () => {
    const f = fixture(overrides);
    await assert.rejects(openRequestWorkspace(f.page, base, subject));
    assert.equal(f.calls.includes('click'), false);
  });
}

test('unknown portal refuses before any navigation', async () => {
  const f = fixture();
  await assert.rejects(openRequestWorkspace(f.page, base, subject, 'unknown'));
  assert.deepEqual(f.calls, []);
});

test('approval is read from the list badge, not static workspace prose', async () => {
  const f = fixture({ approvedCount: 0 });
  const result = await openRequestWorkspace(f.page, base, subject);
  assert.equal(result.isApproved, false);
});

test('a tabbed or missing workspace does not pass A1 navigation', async () => {
  for (const overrides of [{ tabs: 1 }, { workspaceCount: 0 }]) {
    const f = fixture(overrides);
    await assert.rejects(openRequestWorkspace(f.page, base, subject));
  }
});

test('focused A1 source retains workflow, confirmation, authorization and saved-state checks', () => {
  const source = readFileSync(new URL('./committee-requests.mjs', import.meta.url), 'utf8');
  assert.doesNotMatch(source, /data-request-details-modal|tab-workflow|\.cr-card-title.*click|\.modal\./);
  for (const contract of [
    "process.env.UIM_QA_ROLE !== 'browser-write'", "process.env.UIM_QA_ALLOW_BROWSER_FIXTURES !== '1'",
    '--a1-workspace-only', 'if (!a1WorkspaceOnly)', 'admin can create one account with multiple assignments',
    'member cannot enter the admin request workspace', 'admin workspace opens the same persisted request',
    'creator cannot decide the request', 'Project Head assigns the request to a Committee Member reviewer',
    'review handoff moves the request to final approval', 'target committee can approve the request',
    'new URL(response.url()).pathname === expectedPath', 'response.status() === 302',
    "await modal.locator('#uimConfirmGo').click()", 'approved.isApproved', 'adminRequest.isApproved',
    '320, 375, 430, 768, 1024, 1280, 1440, 1920',
  ]) assert.ok(source.includes(contract), contract);
  assert.ok(source.indexOf("process.env.UIM_QA_ROLE !== 'browser-write'") < source.indexOf('await importPlaywright()'));
});
