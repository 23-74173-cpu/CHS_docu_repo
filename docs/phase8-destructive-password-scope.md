# Destructive-password gate — inventory and pending validation

## Latest — approved Batch C source integrated; acceptance pending

6 November 2026. [Results](phase8-b4-implementation-results.md) record remaining approved
A1/P1/P2/R1/G5/I2/M1 handlers integrated, staged photos/post-commit cleanup, causal effect
audits and allowlisted null-target early policy/validation observations. Prior 13 routes
preserved; 22 total. No ledger/policy/migration weakening. A5/new direct-share creation,
CMS/landing/remapping/recovery remain separate/deferred decisions. **143 pure PHPUnit/
802 assertions, 136 Node, 21 offline checks PASS** is not DB/HTTP/filesystem/concurrency/
portal/owner acceptance. Phase 8.10 Pending. No live operations/publication.

## Previous implementation status

## 6 November implementation status — supersedes inventory-only wording

[Current B4 results](phase8-b4-implementation-results.md) record Batch B reusable
source complete, C partial and B3 source integration. Folder delete/archive, document
archive, share revoke/expiry (including request grants), Council Shared grant revoke,
guest revoke and member assignment/email/credential deltas now use actor proof and
the owning-transaction ledger. Server comparison decides conditional protection;
remove-all/Undo retries preserve safe desired state, never passwords.

Account deletion, scope/authority/roster/G5 and self-profile integrations still need
source work. Mixed member-media saves refuse until protected post-commit effects are
implemented. No recovery, role policy, CMS/landing scope or purge endpoint is added.
HTTP/CSRF/redirect/concurrency/rollback/append-only acceptance remains mandatory and
unrun; source checks are not authority to run DB tests/resets or declare completion.
3 November 2026. **Design/inventory only; not implemented or security-verified.**
No database reset, migration, content submission or persistent removal authorized.

## Superseding Stage 2 planning decisions — 5 November 2026

The historical proposed inventory below is not the latest approval record. Core
S/C, actual privilege/assignment/expiry/scope/authority changes, identity/profile
media and R1 active→inactive are now approved for planning/incremental implementation
within the user's dependency limits. N exclusions and Google-only fail-closed are
approved; CMS M2/C1/C2 and roster identity remapping are deferred. No runtime B4
gate has been implemented by these documentation updates.

Current decisions: [matrix overlay](phase8-b4-action-matrix-proposal.md).
Exact files/routes, shared verifier/delta/limiter, audit proposal and rollback:
[Stage 2 plan](phase8-b4-stage2-implementation-plan.md). Actual implementation status:
[B4 ledger](phase8-b4-implementation-results.md). Institutional support owner is the
UIM Super Admin; unresolved cases escalate to the college's authorized IT administrator.
Exact contact channel, durable audit schema/design/retention and any verified recovery
workflow remain blocked;
do not invent them. No migration, guarded test/reset or Git publication is authorized.

## Route inventory

Source: `routes/web.php`, member/admin authenticated role groups with active-session
checks; record policies remain authoritative. HTTP DELETE alone is not sufficient
to classify an operation.

| Operation | Existing route names | Proposed classification |
| --- | --- | --- |
| Delete member account | `admin.members.destroy` | Destructive; require password |
| Remove persisted committee assignment | `admin.members.update` (synchronizes omitted rows to inactive) | Destructive access removal; require password only when removing persisted assignments |
| Delete/archive document | `member.documents.destroy`, `admin.documents.destroy` | Destructive; inspect soft-delete/storage effects and require password |
| Delete folder | `member.folders.destroy`, `admin.folders.destroy` | Destructive; require password |
| Archive folder | `member.folders.archive`, `admin.folders.archive` | Pending client confirmation: reversible archive vs destructive removal |
| Revoke document sharing | `admin.documents.shares.destroy`, `admin.documents.shares.user.destroy` | Persistent access removal; require password |
| Revoke folder/guest grants | `admin.folders.grants.destroy`, `guest-requests.revoke` | Persistent access removal; require password |
| Remove document placement | `member.documents.placements.destroy`, `admin.documents.placements.destroy` | Clarify: removes organizational pointer, not underlying document |
| Remove photo/media | `member.profile.photo.destroy`, `admin.images.destroy`, photo removal in member update | Destructive binary removal; require password |
| Unpin location | `member.folders.unpin`, `admin.folders.unpin` | Reversible preference, not record deletion |
| Cancel request | `member.requests.cancel`, `admin.requests.cancel` | Workflow transition preserving record/history, not deletion |
| Administrator scope reduction | `admin.administrators.scope.update` | Clarify access removal scope; never treat every ordinary edit as deletion |
| Restore, rename, move, sign out, decide/reject | Existing corresponding routes | Not deletion; retain current workflow confirmation and policies |

No request-deletion endpoint found in the reviewed route file. This is a route
inventory, not a claim that every conditional content-editor removal is mapped.
Site-content nested removals and transition-driven document archive remain to
be traced before gate coverage can be declared complete.

## Proposed reusable enforcement

- Dedicated reusable Form Request/rule using Laravel `current_password:web` for
  the authenticated actor, never the target member. Check existing authorization
  before verification/mutation; keep CSRF, policies and route throttling intact.
- Require a fresh password for each destructive submission, not just a stale
  password-confirmed session. Validate before service writes inside existing
  transaction boundaries. Conditional member edits compare persisted active
  assignments server-side; hidden fields cannot decide whether verification applies.
- A Google-only/null/unusable local password fails closed with a safe explanation;
  do not invent a password or substitute another administrator's credentials.
  A separately approved recovery/re-authentication path is needed for these users.
- Password field is POST-body only, `autocomplete=current-password`, never echoed,
  flashed to old input, placed in URLs, logged or added to audit metadata. Add its
  exact key to the exception handler's no-flash list. Retain existing audit trails.
- Shared confirmation runtime can collect the field and submit it only on approval;
  clear it on dismissal/error, preserve focus/error feedback and double-submit guard.
- Persisted assignment removal must remain visible as pending with undo until Save;
  removing an unsaved row is local-only and must not require a password.

## Required separately authorized tests

Select exact existing/new focused files after implementing the gate; obtain approval
for one `scripts/qa/test-phpunit.sh` invocation including its `migrate:fresh`. Follow
the full target/grants/configuration/lock preflight in the current handoff.

Cover missing/wrong/correct actor password, target-password rejection, unauthorized
actor, Google-only account, CSRF, no mutation on failure, assignment remove-all,
add/remove/add indices, conditional non-destructive edits, audit retention,
password no-flash/no-log and duplicate submission. No such tests executed here.
