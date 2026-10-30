# Client Acceptance Gate — Preimplementation

**Current verdict: READY WITH BLOCKERS.** Design exploration may proceed on paper; implementation authorization is not established by this audit.

## Evidence-backed readiness

- [x] Current routes, models, authorization, workflow, folder system, UI source and relevant tests inspected.
- [x] Existing vs proposed functionality separated.
- [x] Request approval, automatic grant after prepared document approval, committee grants, individual shares and acknowledgement distinguished.
- [x] No application/schema/UI/test/config changes made.
- [x] Existing dirty worktree preserved.
- [ ] Fresh runtime observation of current Documents UI.
- [ ] Fresh Phase 4–6 tests and migration/version reconciliation.
- [ ] Personal-folder dirty changes reviewed, tested and accepted/deferred.
- [ ] Properties role-field contract approved.
- [ ] Navigation/return-state and committee-switch contract approved.
- [ ] Council Shared grant policy confirmed.
- [ ] Current-worktree responsive/accessibility matrix completed.

## Conditions before implementation begins

1. Confirm personal-folder work disposition and validate it on isolated test database; do not overwrite or discard it.
2. Complete focused Phase 4–6 verification at the selected baseline and record exact outcomes. The documented prior attempt did not reach tests because DB connection was refused.
3. Approve the open decisions in `OPEN_DECISIONS.md`, especially identity of “My Documents,” Properties share-history visibility, pin persistence, and copy semantics.
4. Freeze the workflow invariant: request approval grants access only through existing service checks; prepared document gets full approval; automatic step is delivery/share, not receipt fulfillment; recipient acknowledgement remains separate.
5. Keep policies and services as authorization source of truth; no action solely client-side.
6. Approve test environment and non-destructive/isolated browser plan before runtime audit or implementation tests.

## Acceptance criteria for eventual workspace

- Members, reviewers, approvers, executives, advisers/legacy admins and unassigned users see only their authorized document/folder metadata and actions.
- Committee-level access grants and individual executive shares remain distinct and are clearly labeled; folder grants never imply document access.
- Request-linked auto-share still happens only after approved document state, with no auto-fulfillment; receipt confirmation remains explicit and authorized.
- Existing document IDs, owner/committee, approval state, pinned version bytes/hash, grants, request association, activity and private storage remain unchanged through navigation or folder move.
- Desktop, tablet and phone each use appropriate navigation, selection and Properties patterns; no squeezed desktop layout or horizontal overflow at 320px.
- Browser back/forward, deep links, active committee changes, cross-module return and focus restoration are tested; stale access safely falls back.
- Keyboard, screen reader, reduced-motion, touch targets and error announcements pass targeted review; no WCAG certification asserted without sufficient audit.
- Every route/action is independently tested for positive and negative authorization; hidden controls are not treated as enforcement.

## Decision

**Do not start workspace UI implementation until conditions 1–4 are resolved.** The safest next milestone is current-tree stabilization plus fresh Phase 4–6 acceptance, followed by approved Properties and navigation contracts. This does not block a client/design workshop or static wireframes.
