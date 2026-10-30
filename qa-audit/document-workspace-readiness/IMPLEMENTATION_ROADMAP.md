# Prioritized Implementation Roadmap (Audit Only)

**Precondition:** this is a proposal, not approval to implement. Preserve current workflow, grant and storage invariants. Relative effort excludes council decision latency.

| Stage | Scope / likely files | Data and security | Acceptance criteria / tests | Priority / effort |
|---|---|---|---|---|
| 0. Stabilize current baseline | Review dirty `FolderPlacement`, migration, `FolderService`, `FolderAccess`, controllers, routes, views, tests; update phase evidence outside this report only after acceptance | Reconcile current folder rows and foreign keys; prove additive/rollback behavior in disposable DB; no implicit access changes | `PersonalFolderTest`, `FolderDmsTest`, migration reconciliation; verify admins cannot see personal trees; placement never changes canonical fields; named owner/client acceptance | Must precede UI / M-L |
| 1. Re-verify committed Phase 4–6 | Existing version/search/tasks/export services and tests; report under existing phase package if authorized | Verify version/backfill/hash/share pins and archive restore; validate search scope/counts; CSV formula protection | Focused PhaseFour/PhaseFive/PhaseSix, related document/request tests; outcomes recorded against exact tree | Must precede release; M |
| 2. Permissions + Properties contract | `DocumentPolicy`, `FolderPolicy`, `DocumentRequestPolicy`; details partials/controllers only as needed; new tests later | No new authority; define allowlisted fields; exclude path/hash; folder grants separate from content; active/revoked/expired grant display decided | Role matrix accepted; negative tests for outsider, executive, unassigned, expired share, foreign folder; no hidden metadata in response | Must before shell / S-M |
| 3. Navigation and return-state design | Existing `x-app-shell`, topbars, `layouts/member/admin`, route state | Internal allowlisted state only; validate folder and committee on return; no open redirect | Design acceptance for UIM menu, role links, focus restoration, direct deep link, committee switch and stale folder fallback | Must before shell / S |
| 4. Workspace shell + adaptive browse | `resources/views/member/documents.blade.php`, `admin/documents.blade.php`, shared `documents/*`, `layouts/*`, `public/css/ui.css`, page JS only if needed | No schema changes; keep existing member/admin controller boundaries and server pagination | Desktop/tablet/phone flows; 320/390/768/1024/1440 no overflow; UIM modules reachable; search/forms/actions remain usable with JS off; keyboard/focus test | MVP / L |
| 5. Properties integration + existing actions | Shared document details and folder details; reuse modal runtime and route/service actions | Reauthorize action on server; no authorization from UI; preserve shares, pinned versions, workflow state | Visible fields role-scoped; action parity with current routes; download/pinned version and archive restore behavior unchanged; request link still distinct | MVP / M |
| 6. Pins, selection and context actions | Only after pin meaning/data persistence accepted; shared list component; avoid unnecessary framework | Pins are navigation only; selection invalidated on context switch; bulk actions per-item checks | Pin never changes grant; single selection actions reauthorize; tests for expired shares and partial failures; keyboard/touch parity | P1 optional / M-L |
| 7. Copy/cut/paste, drag/drop, shortcuts | Existing move services; no generic copy initially | Reauthorize source/destination at execution; stale IDs/versions, same-scope invariant, audit; copy creates new draft semantics only if approved | Concurrent/stale move test, cross-scope 404/422, no copied approval/share/version; native shortcut conflicts and editable targets tested | Defer / L |
| 8. Integrated regression and formal acceptance | Feature/browser/a11y release package; no change to phase status until evidence | Verify migration/data safety and role access at all enabled scopes including guarded demo labels | Focused then broad regression per repo tier; browser role/device matrix; keyboard and assistive tech; client acceptance | Required release gate / L |

## Safe migration/rollback policy

- **Preferred workspace shell and Properties work:** no schema change. Use existing virtual folder IDs, document/version/share/request models and policy/service routes.
- **Pins:** first decide if a DB preference is truly needed; browser-local storage may be adequate for private per-device navigation, but it has no cross-device persistence. If a migration is approved, additive table keyed to user + stable location identity, cascade on user removal, validate visibility on every render, and treat stale/removed target as unavailable. Do not store permission grants.
- **Personal-folder migration:** separate current dirty migration from workspace UI. Inspect generated SQL/index/FK behavior and legacy rows; rehearse forward and rollback only on isolated disposable schema. Capture counts and file hashes before/after. Never claim reversibility of data that migration drops.
- Avoid folder path storage; stable IDs and virtual hierarchy only.

## Release gates

1. Personal-folder changes formally accepted or explicitly deferred and removed from scope by owner (agent must not discard them).
2. Phase 4–6 tests pass on authorized disposable DB, with migration/version integrity reconciliation.
3. Properties fields/actions contract signed off; client decisions in `OPEN_DECISIONS.md` resolved.
4. Current and new regression tests cover request auto-share, individual/committee distinction, archived/restored docs, revoked grants, multi-committee context and unknown keys.
5. Responsive/keyboard/screen-reader evidence completed against actual workspace, plus named client acceptance.
