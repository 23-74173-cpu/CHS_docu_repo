# Request sections unification — findings

> **Historical inventory note:** this file records the pre-implementation findings
> used to scope the request-section work. The current implementation status and
> verification boundary are recorded below; statements using “currently” in the
> inventory retain their original snapshot context.

## Current implementation boundary

- The shared `x-request.overview` surface, delegated overview owner, and dedicated
  Document Request/Offer and committee-scoped Guest Request show pages now exist.
- Committee Request show pages and the draft-management path also exist. Legacy
  detail modal partials were removed from the active request result consumers.
- Existing family policies, `visibleTo` scopes, private attachment handling,
  executive identity-free oversight, and public signed capability routes remain
  separate. No shared workflow or cross-family permission was introduced.
- Source/offline verification has passed for the completed presentation contracts;
  database-backed Feature tests, authenticated browser acceptance, deployment, and
  production acceptance remain **NOT VERIFIED**.

## Initial context
- Repository is Laravel 13 / Blade + Vite / Tailwind 4.
- `AGENTS.md` requires preserving existing work and the approved Option A modal/workspace contracts.
- Current working tree is already extensively dirty; inspect and preserve all unrelated edits.
- Existing docs_dev task_plan/findings/progress are pre-existing dirty work, so this task uses dedicated files rather than replacing them.

## Inventory
- The approved shared modal system is in `public/css/modal-reference.css` and the existing `x-modal` / `UIMModal` runtime. It supersedes decorative waves/corner artwork; preserve ownership, keyboard/focus order, mobile sheet behavior, and runtime hooks.
- Current Committee Request Option A workspace is page-level and explicitly status/workflow-aware. Its report limits it to the two portal show pages; it is not yet evidence of rendered/authenticated acceptance.
- Request families have distinct policies and capabilities: `DocumentRequestPolicy`, `GuestRequestPolicy`, and `CommitteeRequestPolicy` differ in ownership, public receipt/identity, oversight, cancellation, and workflow actions. A single workflow component must not infer actions across families.
- `docs/phase8-ui-progress.md` reiterates that rendered/authenticated portal acceptance remains pending and does not authorize DB or browser execution.
- UI edits should use the existing CSS tokens and isolated feature CSS/hooks, not impose the React/Tailwind examples from generic skill output on this Blade application.
- H4 help-center issue is out of scope and must remain separate.
- Route inventory confirms four primary queue families: Committee Requests, Document Requests/Offers, legacy Guest Requests, and mixed My Requests; member/admin shells expose distinct collection pages.
- Committee Requests already have overview cards/modals plus Option A member/admin show workspaces, edit and cancel gates.
- Document Requests/Offers currently use one full-detail modal containing actions and tabs; queues have no dedicated show route. Member/My Requests is owner-only and excludes offers/guest requests.
- Legacy Guest Requests use a committee-scoped queue and modal; executive admins get a separate identity-free oversight list. Public guest receipt/download routes are token/capability flows and must remain separate from authenticated queue detail.
- Existing `FRONTEND-CONVENTIONS.md` §12 says components must not query models, infer permissions, choose routes, or change workflows; shared work should be presentational, with feature-owned callers.
- Existing Option A detail page is explicitly committee-only in `docs/agents/frontend.md`; extending it to DR/guest requires preserving their own data and action contracts, not copying CR workflow.
- Document Request modal contains decision/accept/decline, receipt, cancellation, grant management, preparation/upload, and admin recovery forms plus form-recovery tab state. A compact modal cannot remain its existing modal with those forms in place; moving workflow to a page changes redirect/recovery presentation and requires focused guards.
- Guest Request modal contains identity and private imported data, private attachment links, approval/verification/tracking/delivery/revoke/recovery forms and delivery history. Existing `GuestRequestPolicy::view` denies executives; executive oversight intentionally gets a separate identity-free list. Never mount guest detail modals/pages in that oversight view or expose details through public tracking/receipt routes.
- Full-detail GET routes are absent for Document Requests/Offers and Guest Requests. Adding them is a presentation entry point but still requires using existing visibility/policy gates and preserving `404` scope behavior; it must not broaden access.
- Current status labels are family-specific (`DocumentRequest::lifecycleLabel`, `GuestRequest` status, Committee Request stage/status). Reuse `x-ui.status-badge` only with caller-supplied labels/status values; do not normalize underlying state vocabulary.
- Existing CR card-body click delegation lives in `committee-request-details.js`; Document Request and Guest Request details are currently opened by explicit buttons/table actions. A cross-family card-click interaction needs a shared, page-scoped owner or a safe generalization that does not disturb CR attachment-preview lifecycle.
- Existing Document Request detail modal is `data-form-recovery-scope`; rejected/validation paths rely on retaining and restoring forms and tabs. When moving those actions to a full page, preserve the same form ownership, old-input/error restoration, confirmation attributes, submitter names/values, and route-specific return context.
- Guest-request review, delivery and private-history forms are currently co-located in one detailed modal. Executive oversight uses a separate limited select and must remain non-navigable to personal guest details.
- Member My Requests intersects `DocumentRequest::visibleTo` with owner identity and deliberately excludes offers and guest records. It currently has CR show links but DR buttons still reopen the long modal; retain mixed pagination/filter/search and type tabs.
- The admin Document Request page is a global metadata/recovery queue, not a duplicate member queue; it also has an independent active-share metadata card. Keep this section separate and avoid implying admins have document-binary authority.
- Guest public intake redirects and signed guest receipt/download capabilities are separate from the authenticated Guest Request review queue. Their routes and identity/token behavior are not UI migration targets.
