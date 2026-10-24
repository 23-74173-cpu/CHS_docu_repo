# Client Acceptance — Phase 0–1

## Bottom line

| Question | Answer |
|---|---|
| Does the platform support ten committees in guarded demo/UAT? | **Yes.** Verified in PHPUnit and Playwright. |
| Does each committee follow submit → Project Head review → Facilitating Officer decision → creator sees outcome? | **Yes, in the isolated test/UAT environment.** |
| Are the ten committees isolated from each other? | **Yes** for member lists, direct object URLs, search, attachment access, and workflow actions, as covered by the tests. |
| Is RBAC enforced by server-side policies and services? | **Yes.** Sidebar/readiness visibility is not used as authorization. |
| Are the seven new identities real students, officers, or council decisions? | **No. They are explicitly synthetic `Demo / Unverified` fixtures.** |
| Is real council rollout approved? | **No.** Official names, rosters, authorities, and directory reconciliation are still required. |
| Was production data touched, or was anything deployed? | **No.** |

## What was demonstrated

- All ten configured keys accept a request through the shared form path.
- A Project Head reviewer can claim and complete review.
- A Facilitating Officer approver can record the final decision.
- The creator can see the approved outcome.
- The creator cannot claim, review, approve, or reassign their own request.
- The reviewer cannot also be the selected/reassigned final approver.
- An outsider cannot see another committee's request, reference, list count,
  search result, or attachment.
- Revoked and expired assignments lose visibility and workflow rights.
- A multi-committee member can switch only between active assignments.
- Unknown keys and demo keys in a demo-disabled environment fail closed.
- The admin readiness page reports active status, roster, reviewer/approver
  counts, submission state, demo label, slot, and directory mapping for all ten.
- The member picker and request form label demo slots `DEMO / UNVERIFIED`.
- Member/admin surfaces were checked at 320, 390, 768, and 1440 px for overflow,
  keyboard open/close, focus restoration, and console errors.

## What is still required before real council onboarding

- [ ] Validate the official names, abbreviations, and stable keys for the
      seven provisional slots.
- [ ] Replace the provisional `directory-01..07` content with approved public
      directory records and map each official key to its record.
- [ ] Appoint a real Project Head reviewer and a different Facilitating Officer
      approver for every committee; ensure both hold active assignments and
      active workflow authorities.
- [ ] Remove demo config/authorities/users/requests from any non-test
      environment; keep `UIM_ALLOW_DEMO_COMMITTEES` false in production.
- [ ] Run the production data migration/reconciliation with a backup and a
      rollback plan; never run `DemoCommitteeSeeder` against production.
- [ ] Configure and test live mail and Google OAuth outside the array/test
      harness.
- [ ] Re-run the acceptance workflow on staging with approved real data and
      named officers.
- [ ] Complete privacy/records review for the real roster and document access
      model.

## Evidence location

- `CHANGES.md` — implementation scope and file-level changes.
- `COMMITTEE_KEY_MAPPING.md` — ten-key mapping and fail-closed rules.
- `DEMO_FIXTURES.md` — synthetic people, counts, guard, and idempotence.
- `RBAC_MATRIX.md` — role/action matrix and enforcement points.
- `TEST_RESULTS.md` — exact commands, counts, skips, and environment proof.
- `KNOWN_LIMITATIONS.md` — honest gaps and non-claims.

## Sign-off

| Item | Status |
|---|---|
| Platform supports ten committees in guarded demo/UAT | **Accepted as demonstrated** |
| Real council rollout approved | **Not approved; onboarding checklist outstanding** |
| Production touched | **No** |
| Mock identities presented as real | **No; explicitly labelled Demo / Unverified** |
