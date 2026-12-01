# Roles and Policy Map

Part of the [agent guide](../../AGENTS.md) (§5 Roles and Policy Map). Read
[AGENTS.md](../../AGENTS.md) first.

Roles are stored in `users.role` and represented by constants on `User`:

- `member`: committee member. Active `user_committee_assignments` rows determine
  membership; legacy `committee_key` and `position` remain fallback fields.
- `admin`: administrator. `admin_role=adviser` is Super Admin. Executive admins
  require `president`, `vp_internal`, or `vp_external` in `admin_position`.
- `admin_role=null` is a legacy admin state retained during transition.

Helpers:

- `isAdmin()` / `isMember()` identify route-level roles.
- `isSuperAdmin()`, `isExecutiveAdmin()`, and `isLegacyAdmin()` identify admin
  subtypes.
- `canManageSensitiveAdministration()` allows Super Admin and legacy admins to
  manage members, content, and other sensitive administration.
- `canBypassCommitteeScope()` currently has the same result.
- `committeeKeys()` returns active known assignments and uses legacy fields only
  when needed. An assignment with a past `expires_at` is inactive even when its
  `active` flag is true; the same check applies to position, secretariat, and
  reviewer/approver eligibility.

Middleware:

- `role:member`/`role:admin` alias `EnsureRole` (cross-portal is 403);
  `active.session` invalidates stale sessions back to the login page.
- `auth` is the `web` guard; guest redirects live in `bootstrap/app.php`.

Policy source of truth:

- `DocumentPolicy`: view, upload, edit, delete, direct share, revoke, shares,
  plus workflow `submit`/`review`/`decide`/`override`/`copyFromRejected`.
  New internal member submissions use Project Head submission, an explicitly
  selected active Committee Member reviewer, then an eligible Facilitating
  Officer decision. Existing pending records keep their recorded Project Head
  review path. Only `approved` documents pass `share`/`offer`.
- `FolderPolicy`: folder view, manage, create-in, shared grant, and document
  acceptance. Committee folders require active membership in the folder's
  committee; Council Shared requires an unexpired explicit grant; grant
  management is limited to sensitive administrators. Folder grants never
  authorize document content. See `FolderDmsTest`.
- `DocumentRequestPolicy`: visibility, request/offer creation, pending decisions,
  creator/admin cancellation, receiving-committee receipt acknowledgement,
  owning-context preparation and request-sourced grant controls, comments and
  sensitive-admin recovery. Executives may view request/active-share metadata,
  not mutate or gain independent document binary access.
- `GuestRequestPolicy`: private queue/details stay committee-scoped; executives
  use `GuestRequest::oversightFor` and an identity-free view, not `visibleTo` or
  attachment permission. Configured authorities retain review/approval; sensitive
  admins may recover stalled stages with reasons. Public receipt capability is
  separate from login/download access; only guest POST confirmation fulfills.
- `CommitteeRequestPolicy`: visibility, review, approval, assignment, override,
  comments, remarks, completion, and cancellation. New internal requests start
  as drafts for an authorized Project Head to submit to a selected active
  Committee Member, then go to a configured Facilitating Officer. Existing and
  imported pending records retain their stored stages. `decide()` is
  intentionally false; workflow methods are explicit. Optional document
  request association requires owning acting context or sensitive admin and
  independent visibility of the linked record; it never drives workflow
  transitions. Review completion and approval enforce actor separation.
  `editDraft()` is creator-only (member or administrator), requires an internal
  request still in `draft` with no assignee, reviewer, approval, decision or
  completion, and a known submission-enabled committee whose configured kind
  matches. The save is re-authorized under a row lock and writes only the original
  fields plus a `draft_updated` activity; status and workflow stage are never
  changed and attachments/consent/requester data are preserved. Cancellation stays
  the only removal path (`forceDelete` remains denied); permanent draft deletion
  needs an owner decision.
- `UserPolicy`: self-profile updates, member administration, and authority admin.
- `SiteContentPolicy`: CMS management by sensitive administrators only.

Sidebar visibility is not authorization. Controllers and policies must enforce
every action even when layouts hide the link.
