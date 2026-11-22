# CHS SC · UIM dependency and security-flow analysis

## Phase 8 completion refresh — 5 November 2026

Refreshed the existing output directory after the narrow completion changes using
the two commands below. A full copy of the previous generated directory is at
`/tmp/opencode/phase8-graph-before`; no manual historical commentary was removed.
`update` extracted 97 of 449 code files (352 cached; 104 files yielded no symbols),
then `cluster-only --no-label` synchronized report/community sidecars. Current graph:
**3,011 nodes, 6,935 edges, 341 communities**. Token/API cost: **0**; no semantic
extraction or package installation. `.graphifyignore` and build exclusions were
preserved; tests/docs are excluded, so this graph does not prove test coverage.

```sh
GRAPHIFY_OUT="$PWD/graphify-analysis/graphify-out" graphify update .
GRAPHIFY_OUT="$PWD/graphify-analysis/graphify-out" graphify cluster-only . --graph graphify-analysis/graphify-out/graph.json --no-label
graphify diagnose multigraph --graph graphify-analysis/graphify-out/graph.json --max-examples 2
```

Post-build diagnosis: zero missing/dangling endpoints, zero exact duplicates,
**17 self-loops**. Raw producer relation collapse cannot be recovered from this
simple graph. Labels are structural/placeholders, not reviewed domain taxonomy.
Source supplements remain necessary for CSS cascade, Blade component tags and
dynamic dialog placement. Actual source/live checks, not graph edges, establish
the metric-table replacement and Committee Request dialog visibility fixes.
See [implementation results](../docs/reports/PHASE8_IMPLEMENTATION_RESULTS.md) for evidence and
B3/B4 blockers. Generated outputs remain untracked/excluded from the Git proposal.
The following 3 November counts are historical, not the refreshed graph totals.

## Current code graph refresh — 3 November 2026

Graphify 0.9.101 refreshed only the existing generated directory; the manual
findings below remain a historical static-review snapshot, with historical
counts/line references. Current session/QA status is in
[the Phase 8 handoff](../docs/phase8-ui-progress.md).

Commands run from the repository root:

```sh
GRAPHIFY_OUT="$PWD/graphify-analysis/graphify-out" graphify update .
GRAPHIFY_OUT="$PWD/graphify-analysis/graphify-out" graphify cluster-only . --graph graphify-analysis/graphify-out/graph.json --no-label
```

The second command synchronizes the existing community analysis sidecar, which
`update` alone does not regenerate. No force, deletion, dependency installation,
API/semantic extraction or application execution was used. A complete prior
analysis copy was preserved outside the repository before refresh. Configuration,
ignore rules, scan root and code-only exclusions (`tests/**`, `docs/**`,
`qa-audit/**`, `scripts/**`) were retained.

Current graph: **2,962 nodes, 6,881 links, 331 communities**. Extraction considered
434 code files (363 cached, 71 extracted); 96 files yielded no symbols. Community
labels are structural/hub-derived or placeholders, not reviewed domain taxonomy.
Diagnostics on the refreshed graph found zero dangling/missing endpoints and
17 self-loops; this post-build simple graph cannot recover raw relation variants
collapsed during construction. The cluster-only report lacks full corpus file
statistics; extraction counts above come from the update output. Token/API cost: 0.

### Phase 8 relationship coverage

- Graph-extracted: member/admin Documents views extend their respective layouts
  and include `documents._folder-browser`; that partial includes `_folder-nav`,
  `_results` and `_folder-modals`. Include-name nodes may not resolve into the
  corresponding file node, so a graph path is not complete Laravel call tracing.
- Indexed current files: `ui/button.blade.php`, `ui/icon-button.blade.php`,
  topbar/app-shell, the three request-card partials, layouts/base and the Documents
  browser/navigation partials; `public/js/pages/document-filter.js` includes
  extracted initialization and navigation functions. The manifest tracks current
  source content, including the two CSS corrections in the Blade base layout.
- Source-backed supplement, **not invented graph edges**: the topbar consumes
  `x-ui.icon-button`; committee/document/legacy request-card partials consume
  `x-ui.button`; app-shell composes topbar; member/admin layouts select workspace
  mode. `ui.js` dynamically loads document-filter; `uim-confirm.js` owns modal
  behavior. The code extractor does not currently emit these Blade component-tag
  consumer edges, and it does not model CSS cascade/scroll behavior. Use
  [component contracts](../docs/FRONTEND-CONVENTIONS.md#12-shared-blade-architecture-and-incremental-migration)
  plus source and browser evidence for those relationships.
- Query explicitly: `graphify query "Documents workspace" --graph graphify-analysis/graphify-out/graph.json`.
  No root-level graph exists; the installed OpenCode reminder plugin still checks
  only that default path. `AGENTS.md` supplies the actual location and commands.

## Historical static review

Generated 2026-11-03 with Graphify 0.9.101. This is a static, read-only analysis; it does not inspect database contents, execute routes, or prove runtime authorization behavior.

## Scope and artifacts

- Graphify scanned the repository with `--code-only`, honoring `.gitignore` and `.graphifyignore`, with explicit exclusions for `tests/**`, `docs/**`, `qa-audit/**`, and `scripts/**`.
- Extracted: 426 code files; 2,971 nodes; 7,208 raw links. Graphify's clustered simple graph has 6,836 edges and 355 communities. There are 173 view-related nodes, 278 migration-related nodes, and 262 nodes sourced from `public/js/` or `resources/js/`.
- `graph.json` records `directed: false` and retains raw relation links. Community names are placeholders because clustering ran with `--no-label`; the report's community list is not a trustworthy semantic architecture taxonomy.
- Graphify skipped 786 non-code files (176 documents and 610 images), 30 unsupported/config files, and flagged `.npmrc` as potentially sensitive. Code-only mode did not run semantic extraction. `.env*`, storage/private paths, dependency folders, and key/certificate patterns are explicitly excluded by `.graphifyignore` or Graphify's built-in filters.
- Artifacts: `graphify-out/graph.json`, `graphify-out/graph.html`, `graphify-out/GRAPH_REPORT.md`.

## Top 10 findings

Severity here describes **change impact or review priority**, not a confirmed vulnerability.

1. **High change impact — `User` is the largest graph hub (365 edges).** It connects committee membership/assignments, role checks, workflow authorities, folders, and controllers. Verified source: `app/Models/User.php`, `app/Models/UserCommitteeAssignment.php`, `app/Services/CommitteeWorkflowAuthorities.php`. Keep role and committee semantics centralized; authorization changes to `User` merit focused tests across document, guest, and committee-request flows.

2. **High change impact — committee-request workflow spans policy, controllers, service, model, and audit history.** `CommitteeRequest` has 139 graph edges; member and admin controllers share `CommitteeRequests` and `CommitteeRequestPolicy`. Verified files: `app/Http/Controllers/Member/CommitteeRequestController.php`, `app/Http/Controllers/Admin/CommitteeRequestController.php`, `app/Policies/CommitteeRequestPolicy.php`, `app/Services/CommitteeRequests.php`, `app/Models/CommitteeRequest.php`, `app/Models/CommitteeRequestActivity.php`. Preserve stage, reviewer/approver assignment, override, and activity writes together when changing this workflow.

3. **High change impact — document behavior is a tightly connected model/policy/workflow/version cluster.** `Document` has 127 edges; `DocumentWorkflow` has 29 and `DocumentVersions` 29. Verified files: `app/Models/Document.php`, `app/Policies/DocumentPolicy.php`, `app/Services/DocumentWorkflow.php`, `app/Services/DocumentVersions.php`. Treat authorization, version pinning, state transitions, and history as one change surface; regression-test member and admin endpoints.

4. **High change impact — folder access is a separate authorization domain from document access.** `Folder` has 112 graph edges and `FolderService` 35. `FolderAccess` resolves personal, committee, and explicitly granted shared roots; its comments and checks keep folder access independent from document access. Verified files: `app/Services/FolderAccess.php`, `app/Policies/FolderPolicy.php`, `app/Services/FolderService.php`, `app/Http/Controllers/FolderController.php`. New folder listing or move behavior must not treat a visible folder as proof of document permission.

5. **High review priority — private document download is guarded at both lookup and version selection.** Member routes are inside `auth`, `role:member`, and `active.session` (`routes/web.php:89-110`). The member controller scopes lookup with `Document::visibleTo`, authorizes `download`/`viewVersion`, selects a permitted version, verifies private-disk existence, and streams through `Storage` (`app/Http/Controllers/Member/DocumentController.php:419-505`). Admin download uses policy authorization (`app/Http/Controllers/Admin/DocumentController.php:147-168`). No direct public storage URL was found in these paths.

6. **High review priority — cross-committee shares are approval-gated and time-bounded, with a deliberate admin exception for restricted files.** Members offer approved, non-restricted documents; request approval checks ownership committee, approved state, availability, and restriction; `grantShare` pins the latest approved version and stores expiry (`app/Policies/DocumentPolicy.php:96-116`, `app/Services/DocumentRequests.php:127-191, 211-267, 416-443`). Admin Send accepts approved restricted documents through the admin-only policy path (`app/Http/Controllers/Admin/DocumentController.php:331-407`). Preserve the distinction between request/offer sharing and Admin Send.

7. **High review priority — guest downloads are intentionally public-capability URLs, guarded by layered checks.** The route is public but throttled (`routes/web.php:39`). `GuestDownloadController` checks the signed URL, token hash, locked grant/request, revocation/expiry/download limit, approved version, requester email, request eligibility, matching committee, restriction status, and private file existence before incrementing count and streaming (`app/Http/Controllers/GuestDownloadController.php:16-43`). `GuestDeliveries` creates hashed random tokens, pins a version, and records attempts (`app/Services/GuestDeliveries.php:19-69`). This is a security-sensitive capability flow, not evidence of a defect.

8. **High review priority — multiple audit streams must stay in sync with state changes.** Document transitions transactionally write `DocumentStatusHistory` and `DocumentActivity`; guest and committee requests use their own activity models; folder operations use `FolderActivity`. Verified files: `app/Services/DocumentWorkflow.php:164-216`, `app/Models/DocumentStatusHistory.php`, `app/Models/DocumentActivity.php`, `app/Models/GuestRequestActivity.php`, `app/Models/CommitteeRequestActivity.php`, `app/Models/FolderActivity.php`. A feature that only updates status or only emits activity can create incomplete history; include actor and transition details in transaction-bound tests.

9. **Medium review priority — committee isolation combines session context and persisted membership.** `CommitteeContext` validates the active session selection against current membership and falls back to a member committee; policies/services also check committee keys and share grants (`app/Services/CommitteeContext.php`, `app/Models/User.php`, `app/Policies/DocumentPolicy.php`, `app/Services/FolderAccess.php`). This defense-in-depth is verified. Manual review is warranted whenever a new query uses the session key without also scoping records by persisted access, or accepts a committee key from request data.

10. **Medium review priority — call-cycle output is a candidate list, not proof of architectural cycles.** The raw graph has 10 multi-node strongly connected components in `calls`; the import-relation graph has no multi-node SCCs. Several call SCCs involve generic names, timer/error callbacks, or `Storage::download()` matching a controller `download()` node. Graphify also reports 16 self-loops and 306 directed source-target pairs with multiple relation variants before clustering. These are likely to include method-resolution/overload artifacts; manually inspect before treating them as cycles. Relevant candidate files include `app/Http/Controllers/Member/DocumentController.php`, `app/Http/Controllers/Admin/MemberAccountController.php`, and `public/js/pages/notifications.js`.

## Verified dependency map

```text
routes/web.php
├─ member document group [auth, role:member, active.session]
│  ├─ Member\DocumentController → DocumentPolicy / DocumentWorkflow / DocumentVersions
│  │  └─ resources/views/member/documents.blade.php + resources/views/documents/*
│  └─ FolderController → FolderPolicy / FolderAccess / FolderService
├─ admin document group [auth, role:admin, active.session]
│  └─ Admin\DocumentController → DocumentPolicy / DocumentWorkflow / DocumentRequests
├─ committee request group [auth, active.session]
│  └─ member/admin CommitteeRequestController → CommitteeRequestPolicy / CommitteeRequests
├─ authenticated guest-request group [auth, active.session]
│  └─ GuestRequestController → GuestRequestPolicy / GuestRequests / GuestDeliveries
└─ public guest capability routes
   ├─ GuestDownloadController → GuestDeliveryGrant / DocumentVersions / private documents disk
   └─ GuestAcknowledgementController → GuestDeliveries
```

Model relationship families verified from Eloquent relationship methods and indexed migrations:

- `Document` → folder, placements, versions, shares, guest delivery grants, activity, and status history.
- `DocumentRequest` → creator/decider, target/fulfillment documents, and shares; request access is limited by `DocumentRequestPolicy` and its `visibleTo` scope.
- `GuestRequest` → roster/reviewer/approver, attachments, activities, delivery grants, and attempts.
- `CommitteeRequest` → creator/decider, reviewer/approval assignments, fulfillment request/document, and activities.
- `Folder` → parent/children, documents, grants, placements, and activities.

Migrations present in the graph include documents, shares, versions, folders, document activities/status histories, guest delivery, and committee requests. This is source-level schema evidence only; no database connection or database data was read.

## Authorization-path review and limitations

- Verified route middleware for member/admin paths and explicit policy checks in the sampled document, guest, and committee-request controller methods. The guest download/receipt routes are intentionally unauthenticated and rely on expiring signed/token capabilities instead.
- No missing authorization path or exploitable vulnerability was established in this static review. Route coverage was not exhaustively proven, and this analysis did not execute tests or requests.
- Graphify AST edges are structural extraction, not Laravel runtime call tracing. Blade includes, route-array registrations, middleware inheritance, policy auto-discovery, dynamic calls, database foreign keys, and storage adapter configuration may be only partially represented.
- `DocumentPolicy`, `DocumentWorkflow`, `DocumentRequests`, `FolderAccess`, `GuestDeliveries`, and committee workflow behavior were checked against source for the described flows. Treat recommendations as change-safety guidance, not findings that those controls are absent.
