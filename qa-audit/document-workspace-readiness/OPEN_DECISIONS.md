# Open Client Decisions

Defaults below are recommendations; only the decision owner can approve them.

| Decision required | Recommended default | Tradeoff / why it matters |
|---|---|---|
| Is personal folder placement an approved product feature, and should dirty implementation be completed before workspace UI? | Yes; finish and accept the in-progress feature first, or explicitly defer it without discarding work. | It adds owner-scoped folders and placement relation; designing nav around it before acceptance can entrench unclear semantics. |
| Is a dedicated workspace allowed to suppress the global sidebar on Documents pages? | Yes, but only with a persistent accessible UIM menu and direct links to all role-appropriate modules. | Avoid duplicate navigation while preserving escape routes and role boundaries. |
| What does “My Documents” mean: uploaded by me, my committee, personal placements, shared to me, or a union? | Avoid label until defined; use precise location labels. | Union can imply ownership or access not represented by current model. |
| Are pins/favorites per-user locations only? Do they include files? | Locations only; no access grant and no stored permissions. | File pins risk stale/unauthorized discovery; decide browser-local vs cross-device DB persistence. |
| Should Properties show historical/revoked/expired shares and actor details? Which roles? | Active access only for recipient; history only to authorized owner/admin/request context, with no unrelated recipients. | Auditability vs privacy and cross-committee metadata disclosure. |
| Should individual user sharing be available outside existing executive-admin recipient flow? | No; preserve current admin-only individual shares unless explicit policy decision and tests. | Individual share expands authorization semantics beyond committee-level requests. |
| What does generic “Copy” mean? | No generic binary copy in MVP. Existing “new draft from rejected” requires fresh bytes and does not carry approval. | Duplicating bytes can create owner/status/version/share ambiguity and bypass review. |
| Is multi-select limited to non-destructive organization? How are partial failures presented? | Defer bulk actions initially; if approved, allow only same-scope move with per-item results and auditing. | Mixed roles/scope and stale grants complicate atomicity. |
| Is drag/drop a requirement or optional affordance? | Optional after explicit Move is accessible and accepted. | Not discoverable on touch, risky for accidental moves. |
| What is the Council Shared governance policy? | Keep deny-by-default explicit root grants until council confirms membership, managers, expiry and notices. | Current implementation is expressly provisional. |
| Does existing portal/admin navigation need to stay in same tab/history? | Same app/tab and browser history; internal allowlisted return state. | New tab loses location/focus and can make auth context unclear. |
| Are 5-level folder depth and same-scope-only moves acceptable? | Keep current limits for MVP. | Any change affects service invariants, indexes and cycle/migration risk. |
| What are acceptance devices and accessibility bar? | 320/390/768/1024/1440, keyboard-only and manual screen reader; no conformance claim without broader testing. | Prior evidence misses 1024 and screen reader. |
| Do Phase 4–6 acceptance/report requirements remain mandatory before UX implementation? | Yes: rerun focused tests and integrity checks before release; workspace changes must rerun relevant regression. | Existing code is present but current acceptance package and fresh pass absent. |
