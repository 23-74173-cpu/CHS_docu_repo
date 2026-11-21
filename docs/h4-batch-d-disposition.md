# H4 Batch D — Permission-sensitive usability disposition

**Date:** 21 November 2026
**Scope:** bounded presentation-only corrections using already-authorized data.
No policy, workflow, schema, query, storage, notification-delivery, Batch D security
runner, Batch E, H5, push or deploy work was performed.

## Failures and limitations first

- Authenticated role/committee isolation, real archived/revoked records and manual
  AT/device acceptance remain unverified without the authorized runtime path.
- The security/QA Batch D preparation described in `AGENTS.md` was not armed or run;
  this document covers only H4 UI presentation.
- Notification category semantics were not invented: the existing read/unread state,
  local related-item links and server-owned destinations remain unchanged.

## Capability register

| Capability | Disposition | Evidence / limitation |
|---|---|---|
| Current/approved document version | EXISTING | Detail modal identifies current version and labels previous, unapproved and legacy approval states. |
| Document access summary | IMPLEMENTED | Detail modal now states that folder placement does not grant document access; sharing remains separate. |
| Committee ownership/sharing | EXISTING | Authorized document committee, uploader, active shares, recipient and sharing controls are retained. |
| Expiration/revocation presentation | EXISTING | Human expiry, expired states and revoked resend options are retained from authorized records/activities. |
| Unsupported preview guidance | IMPLEMENTED | Document information explains that some file types cannot preview in-browser and directs users to Download. |
| Archived-record explanation | EXISTING | Archived detail and restore copy retain bytes, versions, shares and history while stating revoked access is not recreated. |
| Request stage/responsible officer | EXISTING | Committee request cards/details expose stage, waiting officer, next action and read-only state. |
| Pending duration | IMPLEMENTED | Document and committee request cards show authoritative duration from `created_at` only while pending. |
| Approval versus completion | EXISTING | Existing detail copy distinguishes approval, fulfillment and receipt/completion. |
| Dashboard responsibility summaries | EXISTING | Role-specific counts, descriptions, workload date explanation and audit independence are retained. |
| Notification state/destination | EXISTING | Read/unread state, mark-as-read actions and local related-item links remain server-owned. |
| Account scope consequences | EXISTING | Existing scope modal explains current scope and session revocation; no policy change. |
| Authenticated/manual acceptance | UNVERIFIED | Requires separately authorized H5/runtime and manual accessibility checks. |

## Verification

- `h4-permission-sensitive-source.test.mjs` — access boundaries, pending duration,
  responsibilities and notification state.
- `request-workspace-cards.mjs` — 320/375/390/430/768/1280px request presentation.
- `documents-cards-offline.mjs` — responsive document cards and status/overflow behavior.
- `modal-reference.mjs` — document-request/folder modal and responsive modal contracts.
- Blade syntax checks for all three changed views.
- `npm run build` passed with the existing optional `fontaine` warning.

Synthetic/source evidence does not establish authenticated permission acceptance.
