# UIM Record-Level Access Control Matrix

**Assessment date:** 1 November 2026
**Phase:** 7 security audit
**Database model:** MySQL-compatible Laravel authorization; native PostgreSQL
`CREATE POLICY` RLS is not used.

## Control model

UIM enforces record-level isolation through scoped Eloquent queries, policies,
service-layer checks, relational constraints, and transactional workflow
mutations. Unknown committee keys, missing assignments, revoked or expired
grants, archived records, and mismatched parent/child identifiers fail closed.
The same rules must apply to list, detail, count, search, export, download, and
write operations.

| Record family | Read principal and scope | Write principal and scope | Privileged exception | Evidence / remaining gap |
|---|---|---|---|---|
| Users and committee assignments | Self; authorized administration scope | Self profile fields; admin account management | Super admin/admin policy | `UserPolicy`, account feature tests; real-roster approval remains deferred |
| Committees and content | Active known committee or public content | Authorized admin/content owner | Admin content policy | `UimContent` and admin policies; production committee identities remain synthetic |
| Documents | Own committee, active approved share, or explicit policy exception | Owner workflow, eligible reviewer/approver, or authorized admin | Adviser/super-admin workflow override | `DocumentPolicy` and focused Phase 7 closure tests cover selected cross-account and denied-write paths; broader untested combinations remain outside the frozen mandatory scope |
| Document versions | Parent document authorization; shared recipients only approved versions | Immutable creation through revision service; no in-place mutation | Owner/admin inspection rules | `DocumentPolicy::viewVersion`, `DocumentVersions`; denied revision preservation is covered for the frozen cross-committee, revoked-assignment, and invalid-file cases |
| Folders and placements | Committee/owner scope and explicit shared-folder grant | Same-scope owner or authorized manager | Admin policy | `FolderPolicy`, `FolderAccess`, folder DMS tests |
| Document shares and guest grants | Grant recipient and owning committee, while active and unexpired | Authorized owner/admin; revoke only by grant authority | Admin oversight does not imply file access | Existing Phase 4–6 and Phase 7 tests cover selected expiry, revocation, and direct-ID cases; no broader claim is made |
| Document and committee requests | Requester, target committee authority, or assigned reviewer | Requester creation; authorized transition/review/decision | Admin workflow authority | Request policies/services and focused request/committee-request tests; frozen decision, denial, audit, and replay cases passed |
| Workflow authorities | Assigned committee and authorized administration | Admin/authority management only | Super admin | `CommitteeWorkflowAuthorities`; tested committee-switch and assignment-revocation behavior is summarized in the Phase 7 acceptance report |
| Notifications | Owning authenticated user | System creation; user read/mark operations | No cross-user read | `NotificationPrivacyTest` and focused security suites; no claim beyond the tested privacy paths |
| Activities and audit records | Actor/authorized oversight according to route | System/service append-only writes | Authorized reporting | Focused audit-event tests cover the frozen Phase 7 success, denial, and replay contracts; broader route combinations are outside that frozen scope |
| Search, tasks, and exports | Derived from the same document/request visibility and active assignments | No direct record mutation | Authorized admin reporting | Focused tests cover paired-account search/counts, task scope, direct IDs/downloads, and export denial for the frozen acceptance scope |

## Required negative probes

Only the approved disposable PHPUnit schema may be used for destructive or
synthetic probes. Each probe must use independent authenticated actors and
assert both the response and unchanged records:

- direct document, version, folder, request, share, grant, notification, and
  export identifiers across committees;
- revoked and expired grants, archived documents, pinned historical versions,
  and changed active committee;
- member-to-admin escalation, adviser/member boundary, unassigned users, and
  forged committee parameters;
- counts, autocomplete, search, CSV export, download metadata, and error
  bodies for cross-scope leakage;
- concurrent workflow transitions and replayed stale forms.

MySQL constraints provide defense in depth for foreign keys, uniqueness, and
valid associations, but do not replace application authorization predicates.

## Final Phase 7 technical acceptance — 1 November 2026

**Master Phase 7 technical verdict: TECHNICAL PASS.** After the QA environment
restart, the exact disposable PHPUnit schema/account, MySQL server UUID/version,
schema inventory, loopback endpoint, config-cache safeguard, and scoped grants
passed the read-only QA preflight. The six affected suites passed 81 tests/673
assertions; the full guarded regression passed 636 tests (635 passed, one
intentional skip, zero failures/errors, 6,293 assertions).

| Requirement | Current executable evidence | Result |
|---|---|---|
| Committee-request success audit and attribution | `CommitteeRequestsTest`, `Phase3BWorkflowTest`, and `CommitteeImportTest` assert submission/review/assignment/reassignment/override/remarks events with actors and expected counts; replay and concurrent decision evidence preserve a single transition/event. | PASS |
| Blocked document delivery | `DocumentFulfillmentTest` checks `delivery_blocked` actor/request linkage, no successful share/approval activity, unchanged document/request/share state, and preserved or absent bytes for restricted, missing-file, and unauthorized actor paths. | PASS |
| Denied revision preservation | `PhaseFourVersioningTest` snapshots document attributes, versions/current linkage, activities, and all private file bytes around cross-committee, revoked-assignment, and invalid blocked-file revision attempts. | PASS |
| Cross-account isolation | Independent committee accounts are tested for search results/counts/metadata, task summaries after committee switching/revocation, foreign direct document/version IDs and downloads, and export denial across `PhaseFiveSearchTasksTest`, `Phase7ClosureSecurityTest`, and `PhaseSixExportTest`. | PASS |
| Prior concurrency and performance evidence | Separate-worker workflow races, observed locks/retries/timeouts, SQL profiles and bounded synthetic performance remain applicable; no application behavior changed. | PASS for recorded synthetic cases |

The prior direct Artisan result (3 tests/12 assertions) remains **UNVERIFIED**
because its database identity was not recorded. Retention/purge authority,
formal council/client acceptance, operational severity/performance thresholds,
and production deployment authorization remain separate decisions.

## Historical Phase 7 evidence update (superseded)

The latest fully configured guarded PHPUnit regression passed 631 tests (630
passed, one intentional skip, zero failures/errors, 6,139 assertions). The
latest focused security/audit batch passed 103 tests/683 assertions. The
responsive authenticated browser acceptance passed 100 checks at 320, 390,
768, 1024 and 1440 pixels.

Newly verified focused scenarios include expired/revoked guest download
grants with unchanged download counts and activity state; successful
`delivery_revoked` actor/reason attribution; pinned historical-version access
and `version_downloaded` actor/version attribution; forbidden newer and
cross-committee version direct IDs; active committee switching and revoked
assignment scope fallback with search/count, direct-ID, and persisted-state
assertions; successful export totals and no denied-export event; and replayed
document approval rejection without duplicate audit or state changes.
Separate MySQL workers continue to verify simultaneous document decisions,
one persisted transition, observed lock waits/retries, and timeout state
preservation.

The latest audit-integrity additions also verify folder archive/restore/delete
events and absence of an event after rejected non-empty-folder deletion;
request approval/decline/cancellation events; denied request-decision
side-effect preservation; committee-request replay preservation; and exactly
one status-change event in the concurrent committee-request decision race.

At that checkpoint, evidence was **partial per family**, not a completed
matrix. The frozen mandatory gaps recorded there are superseded by the
completed closure summarized above. The historical direct 3-test/12-assertion run remains
**UNVERIFIED** because its database target was not recorded. See the latest
closure table and limitations in
[`../qa-audit/PHASE_07_SECURITY_PERFORMANCE_VERIFICATION.md`](../qa-audit/PHASE_07_SECURITY_PERFORMANCE_VERIFICATION.md).
