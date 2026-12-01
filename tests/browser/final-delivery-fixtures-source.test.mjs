import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';
import {
  DELIVERABLE_DOCUMENT,
  REUSABLE_DOCUMENT_REQUESTS,
  SCENARIO_READINESS,
  assertActorSeparation,
  assertDeliverableDocument,
  assertReusableRequest,
  decodeLoggedBody,
  extractGuestLinks,
  finalDeliveryAccounts,
  finalDeliveryAuthorities,
  finalDeliveryRoutes,
  finalDeliverySeeds,
  guestScenarioReadiness,
  receiptReadiness,
  rejectionPlan,
  revisionPlan,
  runScopedMailLog,
  validateDeliveryManifest,
} from './lib/final-delivery-fixtures.mjs';

const moduleSource = readFileSync(new URL('./lib/final-delivery-fixtures.mjs', import.meta.url), 'utf8');
const workflowSource = readFileSync(new URL('../../app/Services/DocumentWorkflow.php', import.meta.url), 'utf8');
const routesSource = readFileSync(new URL('../../routes/web.php', import.meta.url), 'utf8');

const tag = 'a1b2c3d4e5f6';
const accounts = finalDeliveryAccounts(tag);

test('every remaining scenario has an explicit readiness decision', () => {
  assert.deepEqual(Object.keys(SCENARIO_READINESS).sort(), [
    'committeeRequestFulfillmentLink',
    'documentRequestFulfillment',
    'guestDeliveryAndTracking',
    'receiptAcknowledgement',
    'rejection',
    'revision',
  ]);
  assert.equal(SCENARIO_READINESS.guestDeliveryAndTracking.state, 'blocked-import-only');
  assert.equal(SCENARIO_READINESS.revision.state, 'new-fixtures-required');
  assert.equal(SCENARIO_READINESS.rejection.state, 'new-fixtures-required');
  assert.equal(SCENARIO_READINESS.receiptAcknowledgement.state, 'reusable-existing-record');
});

test('reusable requests are exact IDs with verified ownership, never subject selection', () => {
  assert.deepEqual(REUSABLE_DOCUMENT_REQUESTS.map((row) => row.id), [2, 1]);
  const verified = { ...REUSABLE_DOCUMENT_REQUESTS[0], from_committee_key: 'chear', to_committee_key: 'cfim', created_by: 'uat.chear.member@example.test' };
  assert.equal(assertReusableRequest(verified, REUSABLE_DOCUMENT_REQUESTS[0]), true);
  assert.throws(() => assertReusableRequest({ ...verified, subject: 'other' }, REUSABLE_DOCUMENT_REQUESTS[0]), /identity mismatch/);
  assert.throws(() => assertReusableRequest({ ...verified, to_committee_key: 'cads' }, REUSABLE_DOCUMENT_REQUESTS[0]), /identity mismatch/);
  assert.throws(() => assertReusableRequest({ ...verified, created_by: 'someone@example.test' }, REUSABLE_DOCUMENT_REQUESTS[0]), /identity mismatch/);
  assert.equal(finalDeliveryRoutes.requestShow(2), '/member/requests/2');
  assert.equal(finalDeliveryRoutes.requestAcknowledge(2), '/member/requests/2/acknowledge');
});

test('deliverable document contract pins approval, committee and restriction', () => {
  assert.equal(DELIVERABLE_DOCUMENT.id, 1);
  assert.equal(assertDeliverableDocument({ id: 1, status: 'approved', committee_key: 'cfim', restricted: 0 }), true);
  assert.throws(() => assertDeliverableDocument({ id: 1, status: 'pending_review', committee_key: 'cfim', restricted: 0 }), /refusing reuse/);
  assert.throws(() => assertDeliverableDocument({ id: 1, status: 'approved', committee_key: 'cfim', restricted: 1 }), /refusing reuse/);
});

test('receipt readiness mirrors acknowledge prerequisites', () => {
  const request = {
    status: 'approved',
    delivered_at: '2026-11-24 10:00:00',
    delivered_document_ids: [1],
    from_committee_key: 'chear',
  };
  const documents = [{ id: 1, status: 'approved', restricted: 0 }];
  const shares = [{ document_id: 1, committee: 'chear', active: true }];
  const ready = receiptReadiness({ request, documents, shares, actor: accounts.chearReceiptActor, deciderEmail: accounts.cfimRequestDecider.email });
  assert.equal(ready.ready, true, ready.problems.join('; '));

  const pending = receiptReadiness({ request: { ...request, status: 'pending', delivered_at: null, delivered_document_ids: null }, documents, shares, actor: accounts.chearReceiptActor });
  assert.equal(pending.ready, false);
  assert.ok(pending.problems.includes('request is not approved'));
  assert.ok(pending.problems.includes('request has no recorded delivery'));

  const missingShare = receiptReadiness({ request, documents, shares: [], actor: accounts.chearReceiptActor });
  assert.equal(missingShare.ready, false);
  assert.match(missingShare.problems.join('; '), /no active receiving-committee share/);

  const decider = receiptReadiness({ request, documents, shares, actor: accounts.cfimRequestDecider, deciderEmail: accounts.cfimRequestDecider.email });
  assert.equal(decider.ready, false);
  assert.ok(decider.problems.includes('the decider cannot acknowledge'));

  const outsider = receiptReadiness({ request, documents, shares, actor: accounts.cfimRequestDecider });
  assert.equal(outsider.ready, false);
  assert.ok(outsider.problems.includes('actor is outside the receiving committee'));
});

function workflowTransitions() {
  const map = {};
  for (const key of ['draft', 'pending_review', 'pending_approval', 'revision_required', 'approved', 'rejected']) {
    const match = new RegExp(`'${key}' => \\[([^\\]]*)]`).exec(workflowSource);
    assert.ok(match, `Transition map missing for ${key}`);
    map[key] = [...match[1].matchAll(/'([a-z_]+)'/g)].map((entry) => entry[1]);
  }
  return map;
}

function assertPlanMatchesStateMachine(plan) {
  const transitions = workflowTransitions();
  let current = 'draft';
  for (const step of plan) {
    if (!step.to) continue;
    assert.ok(transitions[current].includes(step.to), `${step.step}: ${current} -> ${step.to} is not allowed`);
    current = step.to;
  }
  return current;
}

test('revision and rejection plans match the implemented state machine', () => {
  assert.equal(assertPlanMatchesStateMachine(revisionPlan()), 'rejected');
  assert.equal(assertPlanMatchesStateMachine(rejectionPlan()), 'rejected');
  for (const step of [...revisionPlan(), ...rejectionPlan()]) {
    if (['return-for-revision', 'reject'].includes(step.step)) assert.equal(step.feedback, 'required');
  }
});

test('workflow actors are four distinct seeded identities with matching authorities', () => {
  assert.equal(assertActorSeparation(accounts, revisionPlan()), true);
  const duplicate = { ...accounts, cfimReviewer: { ...accounts.cfimReviewer, email: accounts.cfimHead.email } };
  assert.throws(() => assertActorSeparation(duplicate, revisionPlan()), /distinct/);
  assert.throws(() => assertActorSeparation(accounts, [{ step: 'x', actor: 'cfimAdmin' }]), /not allowlisted/);

  const seeds = finalDeliverySeeds(accounts);
  assert.equal(seeds.length, 6);
  assert.ok(seeds.every((seed) => seed.assignments.length === 1 && seed.role === 'member'));
  assert.equal(new Set(seeds.map((seed) => seed.email)).size, seeds.length);
  assert.equal(finalDeliveryAuthorities(accounts).length, 2);
  assert.deepEqual(finalDeliveryAuthorities(accounts).map((authority) => authority.stage), ['review', 'approval']);
});

test('guest scenarios stay blocked without an imported request and a safe mail driver', () => {
  const blocked = guestScenarioReadiness({ guestRequestCount: 0, grantCount: 0, importCredentialAvailable: false, mailDriver: null });
  assert.equal(blocked.ready, false);
  assert.ok(blocked.blockers.some((reason) => /Google Forms import/.test(reason)));
  assert.ok(blocked.blockers.some((reason) => /mail driver/.test(reason)));

  const smtp = guestScenarioReadiness({ guestRequestCount: 1, grantCount: 1, importCredentialAvailable: true, mailDriver: 'smtp' });
  assert.equal(smtp.ready, false);
  assert.ok(smtp.blockers.some((reason) => /smtp/.test(reason)));

  const ready = guestScenarioReadiness({ guestRequestCount: 1, grantCount: 1, importCredentialAvailable: true, mailDriver: 'log' });
  assert.deepEqual(ready, { ready: true, blockers: [] });
});

test('mail log access is limited to the run-scoped scratch tree', () => {
  assert.equal(runScopedMailLog('/tmp/uim-browser-abc'), '/tmp/uim-browser-abc/storage/logs/laravel.log');
  assert.throws(() => runScopedMailLog('/home/joed/docu_repo/storage', '/home/joed/docu_repo'), /checkout storage/);
  assert.throws(() => runScopedMailLog('/storage'), /checkout storage/);
  assert.throws(() => runScopedMailLog('relative/path'), /absolute path/);
});

test('guest link extraction handles quoted-printable breaks and entities', () => {
  const log = [
    'To: guest@example.test',
    'Content-Transfer-Encoding: quoted-printable',
    'Download: https://qa.example.test/guest-delivery/11111111-2222-3333-4444-555555555555?expires=1&sig=abc=',
    'def&amp;token=deadbeef',
    'Receipt: https://qa.example.test/guest-receipt/7?expires=1&amp;signature=xyz&amp;token=cafe',
  ].join('\r\n');
  const links = extractGuestLinks(log, 7);
  assert.match(links.deliveryUrl, /^https:\/\/qa\.example\.test\/guest-delivery\//);
  assert.match(links.receiptUrl, /^https:\/\/qa\.example\.test\/guest-receipt\/7\?/);
  assert.ok(!links.receiptUrl.includes('&amp;'));

  assert.throws(() => extractGuestLinks('no links', 7), /exactly one receipt link/);
  assert.throws(() => extractGuestLinks(`${log}\nReceipt: https://qa.example.test/guest-receipt/7?token=other`, 7), /exactly one receipt link/);
  assert.throws(() => extractGuestLinks(log, 8), /exactly one receipt link/);
  assert.equal(decodeLoggedBody('a=\r\nb&amp;c'), 'ab&c');
});

test('run manifests reject secrets and unknown keys', () => {
  assert.equal(validateDeliveryManifest({ scenario: 'receipt', runTag: tag, requestId: 2, documentId: 1 }), true);
  assert.throws(() => validateDeliveryManifest({ scenario: 'receipt', token: 'abc' }), /not allowlisted/);
  assert.throws(() => validateDeliveryManifest({ scenario: 'receipt', requestId: 'password-reset' }), /sensitive/);
  assert.throws(() => validateDeliveryManifest(null), /object/);
  assert.throws(() => validateDeliveryManifest({ scenario: 'receipt', requestId: { id: 1 } }), /string or number/);
});

test('fixture module stays source-only and the runner keeps its safety contracts', () => {
  for (const forbidden of ['mysql', 'PDO', 'fetch(', 'writeFile', 'bootApp', 'launchBrowser', 'process.env', 'artisan(']) {
    assert.ok(!moduleSource.includes(forbidden), `fixture module must not contain ${forbidden}`);
  }

  const deliveryScript = readFileSync(new URL('./final-nonadmin-delivery-screenshot.mjs', import.meta.url), 'utf8');
  assert.match(deliveryScript, /UIM_REQUEST_ID/);
  assert.match(deliveryScript, /bootApp\(\{ uatPassword: password \}\)/);
  assert.doesNotMatch(deliveryScript, /data-request-card].*first/);
  assert.match(readFileSync(new URL('./lib/confirm-dialog.mjs', import.meta.url), 'utf8'), /uimConfirmModal\.is-open/);

  for (const route of [
    '/requests/{docRequest}/acknowledge',
    '/documents/{document}/revisions',
    '/guest-receipt/{guestRequest}',
    '/guest-delivery/{grant}',
    '/committee-requests/{committeeRequest}/fulfillment',
  ]) {
    assert.ok(routesSource.includes(route), `route contract missing: ${route}`);
  }
});
