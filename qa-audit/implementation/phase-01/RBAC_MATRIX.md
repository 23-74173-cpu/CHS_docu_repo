# RBAC Matrix — Committee Requests

All ten committees use the same policy and service path. Demo keys do not get
a weaker branch; they are either fully enabled or fail closed.

| Actor | Submit | View own | Claim / start review | Complete review | Final approve / decline | Reassign approver | Manage authorities | Remarks |
|---|---|---|---|---|---|---|---|---|
| Guest | Public guest forms only for real CFIM/CHEAR/CADS paths | Own tracking token/page only | No | No | No | No | No | No |
| Member (active committee assignment) | Yes, any submission-enabled registry committee via picker | Yes | Only if active `Project Head` assignment **and** active review authority, and not creator | Only assigned reviewer, not creator | Only the assigned approver for that request, not creator | No | No | No |
| Multi-committee member | Same as member, after switching to a committee they actively belong to | Scoped to active committee or own request | Only for the active committee and role | Same | Same | No | No | No |
| Unassigned member | No committee picker access | Own records only, if any | No | No | No | No | No | No |
| CADS Secretariat | No special submit bypass | Scoped | No | No | No | No | No | CADS remarks only |
| Executive admin | Admin routes; no automatic committee request visibility | Assigned/created/decided records | No | No | No | No | No | CADS bypass only if allowed by policy |
| Legacy admin | Sensitive administration during transition | Bypass per `canManageSensitiveAdministration` | No | No | No | No | No | CADS bypass only if allowed |
| Adviser / super admin | Admin routes | Bypass | Can assign reviewer on behalf of the committee | No direct self-review of own request | No self-approval of own request | Yes, with separation guard | Yes | CADS bypass only if allowed |

## Enforcement points

- `app/Policies/CommitteeRequestPolicy.php`
  - `create`: admin or member with at least one active committee key.
  - `view`: super-admin bypass; executive only assigned/created/decided; member
    only creator or active committee membership.
  - `startReview`: submitted stage, member, not creator, eligible reviewer.
  - `completeReview`: review stage, assigned reviewer, not creator, eligible
    reviewer.
  - `approve` / `decline`: approval stage, assigned approver, eligible
    approver, not creator.
  - `assignReviewer`, `emergencyOverride`, `reassignApproval`: super admin only.
  - `updateRemarks`: CADS only (existing feature).
- `app/Services/CommitteeRequests.php`
  - `claimReview` rejects creators and ineligible reviewers.
  - `completeReview` rejects a selected approver who is the reviewer or the
    creator.
  - `reassignApprovalAuthority` rejects the reviewer as replacement approver.
  - `assertSubmissionAvailable` rejects unknown/disabled committees and
    committees without configured eligible authorities.
- `app/Services/CommitteeWorkflowAuthorities.php`
  - reviewer eligibility requires an active `Project Head` assignment **and**
    an active review authority.
  - approver eligibility requires an active `Facilitating Officer` assignment
    **and** an active approval authority.
  - expired/revoked assignments do not count.
- `app/Policies/UserPolicy.php`
  - `manageWorkflowAuthorities` requires `isSuperAdmin` (adviser role), not
    merely `isAdmin`.
- `app/Http/Requests/CommitteeWorkflowAuthorityRequest.php`
  - validates committee key against the registry and requires eligible member
    users for each authority update.
- CSRF middleware remains on the `web` group; workflow routes are not exempt.

## Adversarial cases covered

`tests/Feature/AllCommitteeActivationTest.php` and the browser harness cover:

- unknown and disabled keys fail closed;
- cross-committee direct HTTP probes return `403`/`404` as appropriate;
- object-ID access to another committee's request or attachment is denied;
- list counts and search do not leak other committees' private records;
- creator cannot claim, review, approve, or reassign their own request;
- reviewer cannot be selected as the final approver for the same request;
- revoked and expired assignments lose request visibility and workflow rights;
- multi-committee switching does not grant access to an inactive committee;
- demo-disabled environment makes demo keys unknown;
- CSRF protection is still registered on the web group.

## Admin readiness vs authorization

The sidebar link and readiness page are **not** authorization. The controller
calls `authorize('manageWorkflowAuthorities', User::class)` and the policy
requires the adviser/super-admin role. Executive and legacy admins can hold
other administrative capabilities without gaining authority-management rights.
