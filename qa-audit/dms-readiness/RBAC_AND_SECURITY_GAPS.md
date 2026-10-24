# RBAC and security gaps

## Measured findings

### SEC-01 — Operational readiness is limited to three committees

- **Severity:** High; **category:** rollout/feature gap (not an authorization bypass).
- **Affected users:** Members and authorities of CAMS, CARESS, CAST, CCAPE, CDRRM, CORE and CSDG.
- **Expected:** Per approved product direction, all ten committees can use a common internal request/review/approval workflow with committee-specific authorities.
- **Observed:** `CommitteeWorkflowAuthorities::COMMITTEES` and operational config contain CFIM/CHEAR/CADS only. The seven other public directory records are provisional, empty and `directory_only`; form kind validation defaults to an empty set for other IDs.
- **Reproduction/evidence:** inspect `app/Services/UimContent.php:218-255`, `app/Services/CommitteeWorkflowAuthorities.php:13-21`, `app/Http/Requests/CommitteeRequest/StoreCommitteeRequest.php:20-30`; `tests/Feature/PublishingTest.php` explicitly asserts three operational keys. Current product UI labels these entries directory-only. This is not a hidden-button-only conclusion.
- **Impact:** No verified operational access/workflow for 7 of 10 committees; rollout would be incomplete and can mislead stakeholders if “10 committees” means directory presence.
- **Correction:** validate committee data and configure operational identities/roles/forms/authorities with per-committee negative/positive tests before rollout.

### SEC-02 — Potential assignment/configuration inconsistency requires a fail-closed regression test

- **Severity:** Medium (potential confusing/inactive assignment state; no confirmed data exposure); **category:** boundary/configuration.
- **Affected users:** administrators assigning memberships and users assigned to directory-only IDs.
- **Expected:** Only active operational committees are assignable to operational workspace workflows, or assignments explicitly indicate directory-only and cannot appear as a working workspace.
- **Observed:** `User::committeeKeys()` filters assignments with `UimContent::isKnownCommitteeKey()`, while known IDs are the three operational keys; membership request validation in the admin member path was not fully traced in this audit. `tests/Feature/MemberAccountsTest.php` behavior for a provisional ID was not isolated. Do **not** label this as a demonstrated privilege escalation.
- **Evidence:** `app/Models/User.php:103-123`; inspect `MemberAccountController` and its request validation before making a product change. **NOT TESTED:** an admin assignment attempt for each provisional ID and its resulting persisted/UI state.
- **Next:** add tests that unknown/provisional assignments fail or are clearly non-operational, and verify no authorization is derived from stale assignment data.

### SEC-03 — General destructive document delete removes binary before soft-delete

- **Severity:** Medium (data recovery/records risk); **category:** data integrity/retention, not unauthorized access.
- **Affected users:** document owners, recipients relying on a shared file, records administrators.
- **Expected:** A deleted document has a defined, auditable recovery/retention process where required.
- **Observed:** Member and admin destroy paths write a deletion activity, delete the stored object, then soft-delete the row. The database row may be soft-deletable but the binary is gone, so this is not a restore-capable trash.
- **Reproduction/source:** `app/Http/Controllers/Member/DocumentController.php:273-287`; `app/Http/Controllers/Admin/DocumentController.php:193-207`. No destructive action was executed by this audit.
- **Impact:** accidental deletion can permanently remove content; retention requirements are not codified in inspected code.
- **Correction:** agree retention period and add archive/trash with delayed purge/restore; do not assume soft delete preserves a binary.

### SEC-04 — Guest Forms remain a real external intake dependency

- **Severity:** Medium (product-direction mismatch only if this intake is intended to be internal council operations); **category:** feature/scope dependency.
- **Affected users:** external/guest requesters and receiving committees.
- **Expected:** Internal committee requests happen within UIM; legitimate public guest intake may remain external if explicitly approved.
- **Observed:** `config/guest_forms.php` defines Google Forms ingestion/redirect integrations for three keys and a CADS public responder fallback; guest request schema records Google response IDs/source. Signed import, delivery, receipt handling are separate from member internal workflows.
- **Evidence:** source inspection; unsigned/tampered guest URLs rejected in prior isolated synthetic `independent-audit.log` checks. No live Forms calls made.
- **Correction:** distinguish external guest intake from council-internal workflows. Retain with documented owner or commission a UIM public intake replacement; no blanket integration removal on this evidence.

## Positive measured controls

**OBSERVED RUNTIME — prior independent synthetic probes:** guest unauthenticated access redirects to login; member to admin returns 403; executive to sensitive admin returns 403; active owner/share download returns 200 while unrelated committee download returns 404; unrelated committee attachment returns 404; unsigned/tampered guest URLs return 403; POST without CSRF token returns 419; second login invalidates the earlier session. The evidence log is historical to this working audit artifact and should be re-run for future releases.

**VERIFIED SOURCE:** document policies scope ownership and active shares; unknown/null committee keys fail closed for document visibility; private document storage streams via policy-checked controllers; upload validation checks extension, detected MIME and size; workflow service rechecks transitions under locks. These controls do not prove the unimplemented folder ACL.

## Role × action matrix (current operational scope)

| Role | Own/member workspace | View document | Upload | Review/approve | Share | Sensitive admin / identities | Workflow authority config |
|---|---|---|---|---|---|---|---|
| Guest | Public/guest workflow only | Signed, bounded guest delivery only | No internal document upload | Guest eligibility/review path only | No | No | No |
| Unassigned member | Limited member landing/document empty state | No committee documents | No committee upload without active context | No committee request creation | No | No | No |
| Single-committee member | Assigned operational committee | Own committee + active shares | Own active committee | Only when assigned/authorized reviewer or approver | Request/offer flow; not direct cross-committee Admin Send | No | No |
| Multi-committee member | Union of active committee scopes, active context for context-bound work | Authorized union + active shares | Selected/eligible own operational context | Only matching assignment + active authority; separation enforced by source rules | Same request-based member boundary | No | No |
| Project Head reviewer | Committee queue when configured | Scoped relevant docs/requests | Ordinary member rules | Review stage only when assignment and active authority match | No direct Admin Send | No | No |
| Facilitating Officer approver | Committee queue when configured | Scoped relevant docs/requests | Ordinary member rules | Final stage when assignment/authority and separation conditions match | No direct Admin Send | No | No |
| Secretariat | Member workspace + position-specific actions | Committee-scoped | Ordinary member rules | Only if independently configured as eligible authority | Existing request rules | No | No |
| Executive administrator | Oversight surfaces and explicitly granted document access | Own/explicitly shared plus permitted metadata | Not sensitive admin upload/manage | Oversight/limited actions; policy-specific | No sensitive direct grant management | No | No |
| Adviser (super admin) | Admin surface | Admin bypass under policy | Admin upload on behalf | Admin oversight/overrides as authorized | Admin Send | Yes | Yes |
| Legacy null-role admin | Transitional broad sensitive admin access (by design in current source) | Broad admin bypass | Broad admin | Admin bypass as policy permits | Broad admin | Yes | **No** (adviser-only) |

Role definitions and route results rely on existing probes in `qa-audit/evidence/logs/rbac-probe.log` and independent probe log. This audit did not reproduce every matrix cell in a new session.

## Planned folder threats — not claimed as current exploits

| Threat scenario | Required control and acceptance test |
|---|---|
| Guessing a folder ID, parent ID or breadcrumb reveals another committee's name/count | Direct GET/list/search returns 404 or safe denial; response and aggregate counts contain no foreign metadata. |
| Shared folder membership is inferred from document shares or vice versa | Explicit folder grant separate from document share; revoking one does not widen/rewrite the other; verify both directions. |
| Moving an approved/shared document into Council Shared publishes it | Move changes organization only; no status/share/grant changes; verify database snapshot and recipient HTTP access before/after. |
| Parent update creates cycle, escapes owner scope or reaches unbounded recursive query | Reject self/descendant/cross-owner parent and max-depth violation under concurrent transaction tests. |
| Search autocomplete, breadcrumbs or activity leaks foreign title/actor | Scope every query before count/pagination/serialization; test foreign IDs, search terms and empty counts. |
| Folder rename/path permits filesystem traversal or changes storage ACL | IDs are database identities; names never become disk paths; stored binary path remains unchanged. |
| Committee handover or assignment revocation leaves inherited folder access | Assignment and grant lifecycle explicitly tested; revoked actor loses current tree/download access while immutable audit history remains. |
| Bulk move partially bypasses per-item policy | No bulk MVP; later each item independently authorized, audited, bounded, with safe partial results. |

## Not tested in this audit

No external pen test, production data query, live OAuth/Google Forms call, email send to real recipients, signed-link expiry boundary campaign, malware scanning assessment, exhaustive IDOR fuzzing, production secret/config review, assistive-technology audit, 400%-zoom test, cross-browser/device testing, or folder API test (feature does not exist). Do not interpret absence of a demonstrated exploit as full security certification.
