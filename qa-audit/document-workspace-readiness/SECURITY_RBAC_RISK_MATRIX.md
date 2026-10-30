# Security and RBAC Risk Matrix

**Assessment type:** source review only; no active probing. Findings below are scoped to workspace design implications and verified code behavior, not penetration-test claims.

## Role/action matrix

| Actor | Documents/folders | Workflow and sharing | Workspace implications |
|---|---|---|---|
| Guest/public visitor | No internal Documents route access; guest receipt/download has separate capability routes | No internal committee grant; guest pipeline has specific authorization | Do not merge guest documents into member file browser or expose guest request metadata |
| Unassigned member | `Document::visibleTo` returns no docs; no committee roots; explicit user Council Shared grant may permit only shared folder navigation | Cannot upload/decide unless explicit policy authority exists; routes remain member-authenticated | Empty/denied state; never infer account-wide access from sidebar |
| Single-committee member | Own active committee docs, plus docs shared to active committee; committee folder view/manage; Council Shared only with grant | Upload own committee; submit own draft; only configured eligible reviewer/approver can transition; request approval target committee members subject to creator exclusion; request grant controls scoped by policy | Committee is stable context; active shares required for foreign docs |
| Multi-committee member | Active assignments union for document visibility; folder root/navigation is active-context scoped in current source; committee context selector | Each action checks target and active context where required; request receipt uses receiving committee context | On switch, invalidate selection and verify folder/search/action; never reuse stale context |
| Reviewer | Same document scope; can act only at `pending_review` for eligible committee and not own upload | May forward or return; not final approver | “My Queue” filters to eligible status and active authority, not general admin |
| Approver | Same document scope; eligible authority and separation-of-duties checks | Final document approval; may approve access requests in target committee if not creator | Approval action must retain required confirmation/feedback; no auto-approval affordance in Properties |
| Executive admin | Narrow document scope (uploaded/direct user share), no folder bypass; can view request oversight metadata per current policy but not binary by that alone | No broad sharing/revoke; source code policy for request detail/oversight must be followed | Do not give global All Documents or folder tree absent explicit grant |
| Adviser / legacy sensitive admin | Bypass committee scope; admin document management; shared root grant management; override subject to policy | Admin send/revoke/extend; recovery/override abilities are policy-bound | Admin tools stay separate and action audit visible |
| Demo identity | Known synthetic `demo-*` scope only when demo flag enabled; labels required | Same configured workflow semantics in guarded tests, not real roster evidence | Always label DEMO / UNVERIFIED; never imply official committee |

Sources: `app/Policies/DocumentPolicy.php:25-44,50-73,75-116,118-171,194-232,268-313`; `FolderAccess.php:83-151`; `DocumentRequestPolicy.php:21-125`; `docs/agents/roles-and-policies.md:6-63`.

## Risks and controls

| ID | Severity | Risk / status | Required control / acceptance |
|---|---|---|---|
| WS-01 | High | New Properties endpoint can bypass scoped document lookup if it fetches IDs globally. **Threat scenario; no exploit demonstrated.** | Scope before `findOrFail`; apply policy for each field/action; negative member/recipient/executive/admin tests |
| WS-02 | High | Request approval, prepared-document auto-share and acknowledgement can be conflated. **Verified workflow semantics.** | Preserve separate document approval → delivered grant → requester fulfilled sequence; tests for pending/restricted/foreign/unavailable file and no auto-fulfill |
| WS-03 | High | Sharing is committee-grant scoped; individual user shares are a distinct admin-created executive share. UI may misleadingly group them. | Show recipient type and source/expiry clearly; no member-created individual sharing unless product/policy decision and tests |
| WS-04 | High | Folder grants and document shares are independent; counts/search/details could leak content. **Verified control pattern.** | Keep `Document::visibleTo`, `FolderAccess::canView`, authorized counts; test folder grant with foreign doc and reverse case |
| WS-05 | High | Dirty personal-folder migration alters folder ownership/FK/unique constraints and adds placement model. **Not accepted/verified.** | Review migration on disposable schema, reconciliation, forward/rollback safety; no workspace dependency until accepted |
| WS-06 | High | Cut/paste selection can go stale after expiry, assignment revocation, committee switch or concurrent move. | Clipboard stores IDs only; paste reauthorizes current source+destination, version/updated-at precondition; atomic service operation; neutral errors |
| WS-07 | High | Generic copy could copy status/approval/shares/pinned version or create implicit disclosure. | Defer generic copy. If approved, create new draft with new bytes or explicitly defined immutable version; no grants/history copied; full document workflow |
| WS-08 | Medium | Admin document routes have separate global query/controller logic; same shared template has role-dependent fields/actions. | Preserve admin middleware and `manageMembers` authorization; feature tests ensure executives cannot invoke global admin route |
| WS-09 | Medium | Multi-select/bulk can partially succeed with confusing results or bypass item-level policy. | Per-item policy and audit; deterministic partial-success summary; transactional grouping only when semantics are safe |
| WS-10 | Medium | Search counts, snippets, folder names, activity and selected-item metadata can reveal hidden records. | Scope before counts/results/snippets; no autocomplete until permission-aware; direct open reauthorizes |
| WS-11 | Medium | Shortcut interception may conflict with browser/OS, inputs, screen readers and native selection. | No Ctrl/Cmd browser globals; scope only in manager focus context; ignore editable controls; test keyboard and assistive tech |
| WS-12 | Medium | Download preview/open-inline may execute risky content or leak via headers. | Current code streams with safe filename and `nosniff`; no preview route found. Use allowlisted PDF/image preview with sandbox/private stream only after security review |
| WS-13 | Medium | Tree semantics are nested lists/links rather than ARIA treeview. Partial tree roles would impair keyboard use. | Keep list semantics or implement/test complete APG tree interaction; do not add decorative `role=tree` only |
| WS-14 | Medium | Duplicate folder names/race/stale moves/cycles/depth. Existing service has locks, same-scope validation, depth, duplicate and stale-write checks; concurrency not freshly tested. | Preserve service path and add conflicts/negative regression through real request routes |
| WS-15 | Low | Physical path/hash exposure from naive Properties implementation. | Omit `stored_path` and hash from client DTOs; stream via policy route only |

## Data-integrity invariants

- Document move changes only `folder_id` plus audit; preserve owner, committee, status, shares, binary path/hash, request links, version bytes and history (`FolderService.php:285-355`; `AGENTS.md:39`).
- Share grants only approved versions and are active only until revocation/expiry; version pinning must remain fixed (`DocumentShare.php:36-46`; `DocumentVersions.php:191-265`).
- Restore does not recreate revoked grants (`DocumentVersions.php:268-280`, admin restore message at `Admin/DocumentController.php:177-185`).
- Unknown/disabled committee keys fail closed (`FolderAccess.php:18-28`; `CommitteeRegistry` contract in `AGENTS.md:37`).
- Council Shared remains deny-by-default and final policy requires council sign-off (`qa-audit/implementation/phase-02-03/KNOWN_LIMITATIONS.md:7-15`).
- No physical path authorization; folder name/path is not a security boundary.

## Controlled negative tests required before release

Cross-committee direct folder/document/version IDs; unassigned member direct route; expired/revoked share; inactive assignment; direct access to hidden archived doc; direct version ID mismatch; unauthorized personal-folder owner/placement; executive global admin route; copy/paste after committee switch or share expiry; request creator attempts decision/receipt; restricted document via request or offer; request-linked draft never auto-shares before approval; post-approval delivery blocked if eligibility or file changes; restore does not recreate grant. Run only against explicitly isolated testing fixtures.
