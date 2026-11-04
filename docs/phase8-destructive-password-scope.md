# Destructive-password gate — inventory and pending validation

3 November 2026. **Design/inventory only; not implemented or security-verified.**
No database reset, migration, content submission or persistent removal authorized.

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
