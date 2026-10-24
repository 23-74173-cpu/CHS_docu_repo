# RBAC Matrix — CHS SC · UIM

Independent verification, 2026-10-17. Every cell is an **observed** HTTP result
from a logged-in session (`qa-audit/evidence/logs/rbac-probe.log`) or an
adversarial request (`qa-audit/evidence/logs/independent-audit.log`); nothing is
copied from the developer's tests or docs.

Result codes: **200** allowed · **403** authenticated-but-forbidden · **404**
not-found / existence hidden · **login** = 302 redirect to `/login` (guest).

---

## 1. Roles discovered (role ≠ title)

Source of truth: `app/Models/User.php:36-65`, `app/Policies/*`, committee
assignments, and workflow-authority records.

| Identity | How it is actually defined | Notes |
|----------|----------------------------|-------|
| Guest | no session | Public site + signed guest URLs only |
| Unassigned member | `role=member`, no active committee assignment | Fails closed — sees nothing committee-scoped |
| Single-committee member | `role=member`, ≥1 active assignment | Scope = active committees only |
| Multi-committee member | `role=member`, several active assignments | Sees the union of active committees |
| Reviewer (Project Head) | member with an **active** review authority | Configured by Adviser only |
| Approver (Facilitating Officer) | member with an **active** approval authority | Configured by Adviser only |
| Secretariat | member with matching position (e.g. CADS) | Position-scoped extras (tracking) |
| Executive admin | `role=admin`, `admin_role=executive`, one `admin_position` | Deliberately limited |
| Adviser (Super Admin) | `role=admin`, `admin_role=adviser` | Full powers; only one permitted |
| Legacy admin | `role=admin`, `admin_role=NULL` | Transitional; full powers except workflow authorities |

**Titles are not roles.** "Project Head" / "Facilitating Officer" are *workflow
responsibilities* granted per-committee by the Adviser, not account roles.

## 2. Role × admin-route matrix (measured)

`qa-audit/evidence/logs/rbac-probe.log`.

| /admin route | Adviser | Executive | Legacy (null) | Member | Unassigned | Guest |
|--------------|:------:|:---------:|:-------------:|:------:|:----------:|:-----:|
| dashboard | 200 | 200 | 200 | 403 | 403 | login |
| analytics | 200 | 200 | 200 | 403 | 403 | login |
| requests | 200 | 200 | 200 | 403 | 403 | login |
| committee-requests | 200 | 200 | 200 | 403 | 403 | login |
| content | 200 | 403 | 200 | 403 | 403 | login |
| committees | 200 | 403 | 200 | 403 | 403 | login |
| council-roster | 200 | 403 | 200 | 403 | 403 | login |
| members | 200 | 403 | 200 | 403 | 403 | login |
| administrators | 200 | 403 | 200 | 403 | 403 | login |
| documents | 200 | 403 | 200 | 403 | 403 | login |
| committee-workflow-authorities | 200 | 403 | **403** | 403 | 403 | login |

## 3. Role × member-route matrix (measured)

| /member route | Member (any) | Unassigned | Adviser / Executive / Legacy | Guest |
|---------------|:------------:|:----------:|:----------------------------:|:-----:|
| dashboard | 200 | 200 | **403** | login |
| documents | 200 | 200 | **403** | login |
| committee-requests | 200 | **403** | 200 | login |
| guest-requests | 200 | **403** | 200 | login |

**Unassigned fail-closed (important):** an unassigned member reaches the empty
dashboard/documents shell (200) but is **403** on committee-requests and
guest-requests — the list *actions* require at least one active committee, so a
user with no assignment sees no committee data. Admins are intentionally excluded
from the member-only dashboard/documents (`role:member`) yet are admitted to the
shared request workspaces where row-level policies still apply.

## 4. Middleware and policy enforcement (UI-hidden is NOT authorization)

| Surface | Enforced by | File |
|---------|-------------|------|
| All `/admin/*` entry | `role:admin` middleware | `app/Http/Middleware/EnsureRole.php` |
| Sensitive admin (members, content, committees, documents, council-roster, administrators) | `UserPolicy::manageMembers`, `SiteContentPolicy::manage` → `canManageSensitiveAdministration()` (Adviser **or** Legacy) | `app/Policies/UserPolicy.php`, `SiteContentPolicy.php`, `app/Models/User.php:36-65` |
| Workflow-authority administration | `UserPolicy::manageWorkflowAuthorities` → `isSuperAdmin()` (Adviser only) | same |
| Document read/download | `DocumentPolicy` + `Document::visibleTo()` (active committee match; fail-closed on unknown/null/expired) | `app/Policies/DocumentPolicy.php` |
| Committee request | `CommitteeRequestPolicy` (creator / target committee / override) | `app/Policies/CommitteeRequestPolicy.php` |
| Member-only pages | `role:member` middleware | `routes/web.php` |
| Single concurrent session | `EnsureActiveSession` middleware | `app/Http/Middleware/EnsureActiveSession.php` |

**UI visibility vs backend enforcement:** the sidebar simply omits links a role
cannot use; the backend independently returns 403/404 for the *same* requests
made directly by HTTP. The two agree, and the backend is authoritative. I
confirmed this by calling every route directly (below), not by clicking.

## 5. Negative / adversarial tests

| Attack | Expected | Observed | Evidence |
|--------|----------|----------|----------|
| `GET /admin/dashboard` unauthenticated | redirect to login | 302 → `/login` (final URL `/login`) | rbac-probe guest |
| `GET /member/documents` unauthenticated | redirect | 302 → `/login` | rbac-probe guest |
| Member → `GET /admin/*` (all 11) | 403 | 403 | rbac-probe member |
| Unassigned → `/member/committee-requests` | 403 | 403 | rbac-probe unassigned |
| Executive → `/admin/members|content|documents` | 403 | 403 | rbac-probe executive |
| POST without CSRF token | 419 | 419 | independent-audit group D |
| `GET /guest-receipt/{id}` unsigned | 403 | 403 | independent-audit group C |
| `GET /guest-receipt/{id}` tampered signature | 403 | 403 | independent-audit group C |
| `GET /guest-delivery/{grant}` unsigned/tampered | 403 | 403 | independent-audit group C |
| Cross-committee document read (CADS↔CFIM) | 404 | 404 | independent-audit group G |
| Foreign attachment on a committee request | 404 | 404 | independent-audit group H |
| Second login on one account | first session invalidated | invalidated | independent-audit group J |
| Member self-elevates via mass assignment (`role=admin`) | refused (not fillable / no route) | refused | source + independent-audit E/F |

## 6. Multi-committee & object-ownership cases

| Case | Result | Evidence |
|------|--------|----------|
| Multi-committee member sees union of their committees' requests | 200 on committee-requests; unrelated committee hidden | rbac-probe multi + independent-audit H |
| Owning committee downloads its document | 200 | independent-audit G1 |
| Active share recipient downloads | 200 | independent-audit G2 |
| Unrelated committee downloads | **404** | independent-audit G3 |
| Creator sees their request; target committee sees it; unrelated does not | as expected | independent-audit H1-H3 |
| Override/bypass routes | Adviser/Legacy only, and audited | source (`canBypassCommitteeScope`) |

## 7. Evidence index

| Artifact | Path |
|----------|------|
| Role × route probe | `qa-audit/evidence/logs/rbac-probe.log` |
| Adversarial campaign (45 checks) | `qa-audit/evidence/logs/independent-audit.log` |
| Probe scripts | `qa-audit/tests/rbac-probe.mjs`, `qa-audit/tests/independent-audit.mjs` |

## 8. Verdict

**RBAC is genuinely enforced server-side: YES.**

- **Role checks:** enforced by `role:admin` / `role:member` middleware.
- **Committee scoping:** enforced by policies + `visibleTo()`, fail-closed.
- **Object ownership:** enforced per-object (404 on foreign reads).
- **UI hiding:** present but explicitly *not* relied upon.

No vertical or horizontal privilege-escalation path, and no approval-bypass path,
was found across 7 identities and direct-HTTP attacks. The single nuance — a
full-privilege `admin_role = NULL` legacy state — is intended design (see
`FINDINGS.md` QA-005), not an escalation.
