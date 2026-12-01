// Source-only fixture contracts for future non-admin browser captures.
// Nothing here connects to Laravel or creates records until a caller explicitly
// invokes bootApp through the guarded browser-write runner.

export function requirePrivateUatPassword(env = process.env) {
  if (typeof env.UAT_PASSWORD !== 'string' || env.UAT_PASSWORD.length < 16) {
    throw new Error('UAT_PASSWORD must be supplied by the private guarded QA handoff.');
  }

  return env.UAT_PASSWORD;
}

export function makeRunTag(randomBytes = globalThis.crypto?.getRandomValues) {
  if (typeof randomBytes !== 'function') throw new Error('A cryptographic run-tag generator is required.');
  const bytes = new Uint8Array(6);
  randomBytes(bytes);
  return [...bytes].map(byte => byte.toString(16).padStart(2, '0')).join('');
}

export function nonAdminAccounts(tag) {
  if (!/^[0-9a-f]{12}$/.test(tag)) throw new Error('Fixture run tag must be 12 lowercase hex characters.');

  const account = (committee, role, position) => ({
    key: `${committee}.${role}`,
    name: `Remaining ${committee.toUpperCase()} ${role.toUpperCase()} ${tag}`,
    email: `qa.remaining.${committee}.${role}.${tag}@example.test`,
    role: 'member',
    assignments: [{ committee_key: committee, position }],
  });

  return {
    cfimOwner: account('cfim', 'owner', 'Member'),
    chearRequester: account('chear', 'requester', 'Member'),
    chearDecider: account('chear', 'decider', 'Member'),
    cadsRequester: account('cads', 'requester', 'Member'),
    cadsDecider: account('cads', 'decider', 'Member'),
    guestReviewer: account('chear', 'guestreviewer', 'Project Head'),
  };
}

export function nonAdminAuthorities(accounts) {
  return [
    { committee_key: 'chear', stage: 'review', email: accounts.guestReviewer.email },
  ];
}

export const nonAdminRouteContracts = Object.freeze({
  memberDocuments: '/member/documents',
  memberRequests: '/member/requests',
  memberMyRequests: '/member/my-requests',
  memberGuestRequests: '/member/guest-requests',
  memberGuestRequestShow: (id) => `/member/guest-requests/${id}`,
  documentDownload: (id) => `/member/documents/${id}/download`,
  requestShow: (id) => `/member/requests/${id}`,
  requestAcknowledge: (id) => `/member/requests/${id}/acknowledge`,
});

export function requestIdFromCardIdentity(identity) {
  const match = /^committee-request-member-(\d+)$/.exec(identity ?? '');
  if (!match) throw new Error(`Unexpected member request card identity: ${identity ?? '(missing)'}`);

  return match[1];
}
