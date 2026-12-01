// Source-only contracts for the remaining non-admin delivery scenarios.
// Pure module: no filesystem, database, network or app access. Callers must
// still pass the guarded browser-write runner before creating any record.

import { makeRunTag, nonAdminRouteContracts } from './nonadmin-qa-fixtures.mjs';

export const finalDeliveryRoutes = Object.freeze({
  ...nonAdminRouteContracts,
  requestDecide: (id) => `/member/requests/${id}/decide`,
  documentTransition: (id) => `/member/documents/${id}/transitions`,
  documentRevision: (id) => `/member/documents/${id}/revisions`,
  committeeRequestFulfillment: (id) => `/member/committee-requests/${id}/fulfillment`,
  guestRequestShow: (id) => `/member/guest-requests/${id}`,
  guestRequestTransition: (id) => `/member/guest-requests/${id}/transition`,
  guestRequestConfirmEmail: (id) => `/member/guest-requests/${id}/confirm-email`,
  guestRequestDeliver: (id) => `/member/guest-requests/${id}/deliver`,
  guestRequestInviteReceipt: (id) => `/member/guest-requests/${id}/receipt-invitation`,
  guestReceipt: (id) => `/guest-receipt/${id}`,
  guestDelivery: (grantId) => `/guest-delivery/${grantId}`,
});

// Verified read-only on 24 November 2026. Both rows are pending CHEAR -> CFIM
// document-access requests; request 2 is preferred because its subject carries
// a unique run tag. Identity is re-checked at execution time; subject text is
// never used to pick a card.
export const REUSABLE_DOCUMENT_REQUESTS = Object.freeze([
  Object.freeze({
    id: 2,
    subject: 'Remaining access request screenshot 18279498469a',
    kind: 'request',
    type: 'document_access',
    from: 'chear',
    to: 'cfim',
    createdBy: 'uat.chear.member@example.test',
  }),
  Object.freeze({
    id: 1,
    subject: 'Remaining access request screenshot',
    kind: 'request',
    type: 'document_access',
    from: 'chear',
    to: 'cfim',
    createdBy: 'uat.chear.member@example.test',
  }),
]);

// Approved, unrestricted CFIM document with an active CHEAR share. The share
// means approval records delivery without creating a duplicate grant.
export const DELIVERABLE_DOCUMENT = Object.freeze({
  id: 1,
  title: 'UAT CFIM Budget Document',
  committee: 'cfim',
  status: 'approved',
  restricted: false,
});

export const SCENARIO_READINESS = Object.freeze({
  receiptAcknowledgement: {
    state: 'reusable-existing-record',
    records: ['document request 2 (fallback 1)', 'document 1'],
    note: 'Pending request must be approved by a CFIM member with document 1, then acknowledged by a CHEAR member who is not the decider.',
  },
  documentRequestFulfillment: {
    state: 'reusable-existing-record',
    records: ['document request 2 (fallback 1)'],
    note: 'Fulfilled state is the same transition as receipt acknowledgement (fulfilled_at set).',
  },
  committeeRequestFulfillmentLink: {
    state: 'needs-stable-record-id',
    records: ['an existing visible committee request', 'a document request involving the same committee'],
    note: 'Optional metadata link; any committee member may set it. Exact committee request ID must come from a read-only preflight, never a first-card pick.',
  },
  revision: {
    state: 'new-fixtures-required',
    records: ['new CFIM document uploaded by a member'],
    note: 'Existing document 1 was uploaded by an Admin account, so it cannot be used for non-admin revision or rejection.',
  },
  rejection: {
    state: 'new-fixtures-required',
    records: ['new CFIM document uploaded by a member'],
    note: 'Rejection is terminal and only reachable from pending_approval.',
  },
  guestDeliveryAndTracking: {
    state: 'blocked-import-only',
    records: [],
    note: 'guest_requests and guest_delivery_grants are empty; guest requests can only be created by the signed Google Forms import API, not by any non-admin UI.',
  },
});

/** Unique identities for the revision/rejection workflow and receipt actors. */
export function finalDeliveryAccounts(tag) {
  if (!/^[0-9a-f]{12}$/.test(tag)) throw new Error('Fixture run tag must be 12 lowercase hex characters.');

  const account = (role, committee, position) => ({
    role,
    committee,
    position,
    name: `Final ${committee.toUpperCase()} ${role.toUpperCase()} ${tag}`,
    email: `qa.final.${committee}.${role}.${tag}@example.test`,
  });

  return {
    cfimUploader: account('uploader', 'cfim', 'Member'),
    cfimHead: account('head', 'cfim', 'Project Head'),
    cfimReviewer: account('reviewer', 'cfim', 'Member'),
    cfimOfficer: account('officer', 'cfim', 'Facilitating Officer'),
    chearReceiptActor: account('receipt', 'chear', 'Member'),
    cfimRequestDecider: account('decider', 'cfim', 'Member'),
  };
}

export function finalDeliverySeeds(accounts, password = '') {
  return Object.values(accounts).map((account) => ({
    name: account.name,
    email: account.email,
    password,
    role: 'member',
    assignments: [{ committee_key: account.committee, position: account.position }],
  }));
}

export function finalDeliveryAuthorities(accounts) {
  return [
    { committee_key: 'cfim', stage: 'review', email: accounts.cfimHead.email },
    { committee_key: 'cfim', stage: 'approval', email: accounts.cfimOfficer.email },
  ];
}

export function makeFinalDeliveryTag() {
  const bytes = new Uint8Array(6);
  globalThis.crypto.getRandomValues(bytes);
  return [...bytes].map(byte => byte.toString(16).padStart(2, '0')).join('');
}

/** Reject a mismatched or ambiguous request before any navigation. */
export function assertReusableRequest(row, expected) {
  if (!row || !expected) throw new Error('Request identity requires both the fetched row and the verified expectation.');
  const fields = ['id', 'kind', 'type', 'from_committee_key', 'to_committee_key', 'subject', 'created_by'];
  for (const field of fields) {
    const actual = row[field];
    const wanted = field === 'created_by' ? expected.createdBy
      : field === 'from_committee_key' ? expected.from
        : field === 'to_committee_key' ? expected.to
          : expected[field];
    if (String(actual) !== String(wanted)) {
      throw new Error(`Request identity mismatch on ${field}: refusing reuse.`);
    }
  }

  return true;
}

export function assertDeliverableDocument(row) {
  if (!row) throw new Error('Deliverable document is required.');
  if (String(row.id) !== String(DELIVERABLE_DOCUMENT.id)
    || row.status !== DELIVERABLE_DOCUMENT.status
    || row.committee_key !== DELIVERABLE_DOCUMENT.committee
    || Boolean(row.restricted) !== DELIVERABLE_DOCUMENT.restricted) {
    throw new Error('Deliverable document identity or approval state changed; refusing reuse.');
  }

  return true;
}

/**
 * Mirrors DocumentRequests::acknowledge() prerequisites. `shares` must contain
 * an active receiving-committee grant for every delivered document.
 */
export function receiptReadiness({ request, documents, shares, actor, deciderEmail }) {
  const problems = [];
  if (!request) throw new Error('A reusable request is required.');
  if (request.status !== 'approved') problems.push('request is not approved');
  if (!request.delivered_at) problems.push('request has no recorded delivery');
  const deliveredIds = Array.isArray(request.delivered_document_ids) ? request.delivered_document_ids.map(Number) : [];
  if (deliveredIds.length === 0) problems.push('request has no delivered document IDs');
  if (!actor) problems.push('acknowledging actor is required');
  if (actor && deciderEmail && actor.email === deciderEmail) problems.push('the decider cannot acknowledge');
  if (actor && request.from_committee_key !== actor.committee) problems.push('actor is outside the receiving committee');
  for (const id of deliveredIds) {
    const doc = (documents ?? []).find((candidate) => Number(candidate.id) === id);
    if (!doc) {
      problems.push(`document ${id} is not visible with an approved version`);
      continue;
    }
    if (doc.restricted) problems.push(`document ${id} is restricted`);
    if (doc.status !== 'approved') problems.push(`document ${id} is not approved`);
    if (!(shares ?? []).some((share) => Number(share.document_id) === id && share.committee === request.from_committee_key && share.active)) {
      problems.push(`document ${id} has no active receiving-committee share`);
    }
  }

  return { ready: problems.length === 0, problems };
}

/** Ordered, separation-of-duties-safe plan for revision and rejection. */
export function revisionPlan() {
  return [
    { step: 'upload-draft', actor: 'cfimUploader', route: 'documents', status: 'draft' },
    { step: 'submit-review', actor: 'cfimHead', route: 'documentTransition', to: 'pending_review' },
    { step: 'return-for-revision', actor: 'cfimReviewer', route: 'documentTransition', to: 'revision_required', feedback: 'required' },
    { step: 'upload-revision', actor: 'cfimUploader', route: 'documentRevision', note: 'optional' },
    { step: 'resubmit-review', actor: 'cfimHead', route: 'documentTransition', to: 'pending_review' },
    { step: 'forward-approval', actor: 'cfimReviewer', route: 'documentTransition', to: 'pending_approval' },
    { step: 'reject', actor: 'cfimOfficer', route: 'documentTransition', to: 'rejected', feedback: 'required' },
  ];
}

export function rejectionPlan() {
  return [
    { step: 'upload-draft', actor: 'cfimUploader', route: 'documents', status: 'draft' },
    { step: 'submit-review', actor: 'cfimHead', route: 'documentTransition', to: 'pending_review' },
    { step: 'forward-approval', actor: 'cfimReviewer', route: 'documentTransition', to: 'pending_approval' },
    { step: 'reject', actor: 'cfimOfficer', route: 'documentTransition', to: 'rejected', feedback: 'required' },
  ];
}

export function assertActorSeparation(accounts, steps) {
  const allowed = new Set(['cfimUploader', 'cfimHead', 'cfimReviewer', 'cfimOfficer']);
  if (!Array.isArray(steps) || steps.length === 0) throw new Error('At least one workflow step is required.');
  for (const step of steps) {
    if (!allowed.has(step.actor)) throw new Error(`Workflow step actor is not allowlisted: ${step.actor}`);
    if (!accounts[step.actor]) throw new Error(`Missing workflow account: ${step.actor}`);
  }

  const emails = [accounts.cfimUploader, accounts.cfimHead, accounts.cfimReviewer, accounts.cfimOfficer].map((account) => account.email);
  if (new Set(emails).size !== emails.length) throw new Error('Workflow actors must be four distinct accounts.');

  return true;
}

/** Guest delivery cannot start from non-admin UI; report exact blockers. */
export function guestScenarioReadiness({ guestRequestCount, grantCount, importCredentialAvailable, mailDriver }) {
  const blockers = [];
  if (!Number.isInteger(guestRequestCount) || guestRequestCount < 1) {
    blockers.push('no existing guest request; creation requires the signed Google Forms import API');
  }
  if (!importCredentialAvailable) blockers.push('no import credential available to this qualification run');
  if (Number.isInteger(guestRequestCount) && guestRequestCount > 0 && grantCount === 0) {
    blockers.push('no delivery grant; approval, email confirmation and delivery must run first');
  }
  if (mailDriver && mailDriver !== 'log') {
    blockers.push(`mail driver "${mailDriver}" does not expose the guest link; receipt/download tokens stay confidential`);
  }
  if (!mailDriver) blockers.push('mail driver is not verified; guest link tokens cannot be recovered safely');

  return { ready: blockers.length === 0, blockers };
}

/** Only the run-scoped QA scratch log may be read; never checkout storage. */
export function runScopedMailLog(scratchRoot, repoRoot) {
  if (typeof scratchRoot !== 'string' || !scratchRoot.startsWith('/')) {
    throw new Error('Run scratch root must be an absolute path.');
  }
  const normalized = scratchRoot.replace(/\/+$/, '');
  if (normalized === '/storage' || /\/storage$/.test(normalized)) {
    throw new Error('Refusing checkout storage as a mail log source.');
  }
  if (repoRoot && normalized.startsWith(`${repoRoot.replace(/\/+$/, '')}/storage`)) {
    throw new Error('Refusing repository checkout storage as a mail log source.');
  }

  return `${normalized}/storage/logs/laravel.log`;
}

/** Normalize quoted-printable soft breaks and escaped HTML entities. */
export function decodeLoggedBody(text) {
  return String(text)
    .replace(/=\r?\n/g, '')
    .replace(/&amp;/g, '&')
    .replace(/\\\//g, '/');
}

/** Extract the single guest receipt and delivery link for one guest request. */
export function extractGuestLinks(logText, guestRequestId) {
  if (!Number.isInteger(guestRequestId) || guestRequestId < 1) throw new Error('Guest request ID must be a positive integer.');
  const text = decodeLoggedBody(logText);
  const unique = (pattern) => [...new Set(text.match(pattern) ?? [])];
  const receipts = unique(new RegExp(`https?://[^\\s"'<>]*/guest-receipt/${guestRequestId}\\?[^\\s"'<>]+`, 'g'));
  const deliveries = unique(/https?:\/\/[^\s"'<>]*\/guest-delivery\/[0-9a-fA-F-]{36}\?[^\s"'<>]+/g);

  if (receipts.length !== 1) throw new Error(`Expected exactly one receipt link, found ${receipts.length}.`);
  if (deliveries.length > 1) throw new Error(`Expected at most one delivery link, found ${deliveries.length}.`);

  return { receiptUrl: receipts[0], deliveryUrl: deliveries[0] ?? null };
}

const MANIFEST_KEYS = new Set([
  'scenario', 'runTag', 'requestId', 'documentId', 'documentRequestId',
  'committeeRequestId', 'guestRequestId', 'guestGrantId', 'createdAt',
]);

/** Non-secret run manifest. Tokens, passwords and hashes are refused. */
export function validateDeliveryManifest(manifest) {
  if (!manifest || typeof manifest !== 'object' || Array.isArray(manifest)) throw new Error('Manifest must be an object.');
  for (const [key, value] of Object.entries(manifest)) {
    if (!MANIFEST_KEYS.has(key)) throw new Error(`Manifest key is not allowlisted: ${key}`);
    if (/token|secret|passw|credential|hash/i.test(String(value))) throw new Error(`Manifest value for ${key} looks sensitive.`);
    if (!['string', 'number'].includes(typeof value)) throw new Error(`Manifest value for ${key} must be a string or number.`);
  }

  return true;
}
