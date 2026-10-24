# UI/UX audit

## Scope and proof

- **OBSERVED RUNTIME:** login page at `http://127.0.0.1:8001/login` returned 200, rendered one `main` landmark and one H1; a quick Playwright check at 320 and 390 CSS px found no horizontal overflow and no page/console errors in that one route. Screenshot: `evidence/screenshots/login-320.png` (synthetic/public page only).
- **OBSERVED RUNTIME / prior artifact:** a bounded `accessibility-responsive.mjs` log covers public/member/admin representative pages at 360, 390, 768 and 1440, reports zero unnamed interactive controls/missing alt attributes, no horizontal overflow, keyboard reachability on landing/login, reduced-motion response, and selected axe rules with no violations. See `../evidence/logs/browser-accessibility-responsive.log` and `../evidence/logs/responsive-audit.log`; these differ in scope/results and are not a WCAG certification.
- **NOT TESTED:** all pages at exactly 320/390/768/1440, populated/error/permission-denied states at every width, all ten committee workspaces, real screen readers, keyboard-only end-to-end portal navigation, browser/device matrix, 400% zoom and formal WCAG conformance. Existing screenshots in `../evidence/screenshots/` are pre-existing; not all are from this audit's current browser run.
- **Current test log:** `evidence/logs/current-accessibility-responsive.log` is the bounded run used here. The preserved `../evidence/logs/browser-accessibility-responsive.log` is an older run; both target 360/390/768/1440 matrix widths, not exactly the requested 320 width.

## Page-level findings

| Surface | Observed/source finding | Assessment |
|---|---|---|
| Public landing / directory | Ten committee cards are representable, but seven identities are visibly provisional/directory-only in admin and their source records have placeholder names/IDs and no members/forms. | Do not use directory completeness as operational readiness. Public wording should avoid implying UIM workflows are enabled for all cards. |
| Login | At 320/390 quick runtime probe: no overflow; title/H1 and `main` present. | Positive narrow viewport smoke only; does not cover form errors, keyboard or zoom. |
| Member dashboard | Dashboard offers recent uploads/tasks and context-dependent content. Multi-committee context selector is shown when >1 operational assignment. | Preserve simple single account/context model; ensure empty/unassigned state explains next step. |
| Member documents | Status tabs (Drafts, Pending Review/Approval, Revision Required, Approved, Rejected, Shared With Us, My Queue conditionally), filters, search, upload modal. No folder tree, breadcrumb, explicit My Documents vs Committee Documents split, or archive tab. | Core workflow is discoverable for current 3-committee system; information architecture will need clearer ownership/shared distinction as content grows. |
| Member requests | Access request/offer workflow and request detail interactions exist. | Distinguish request lifecycle, share expiry and receipt/fulfillment; avoid representing an approved request as proof of delivery. |
| Member committee requests | Request picker contains only CFIM/CHEAR/CADS. Form explains configured Project Head and Facilitating Officer stages. | Accurate for operational scope, but contradicts an assumed ten-committee launch. All-ten activation is a required pre-rollout UX and service change. |
| Member guest requests | Separate guest intake/review/delivery surface exists. | Clarify that this is external/guest service, not the internal committee request mechanism. |
| Admin documents | Global admin document list plus actions. | Need distinct private committee root/shared-area navigation and safe archive lifecycle before folder MVP; admin surface is not itself a universal end-user design. |
| Admin members/committees | Member admin provisions accounts/assignments; committee admin labels operational versus directory-only. | Good explicit status model in admin, but real roster truth and all-committee onboarding remain unverified. |
| Workflow authority admin | Page describes Project Head reviewer and Facilitating Officer approver configuration for CFIM/CHEAR/CADS only. | Authority administration must scale to ten with explicit per-committee readiness state and missing-authority empty/error state. |

## Current strengths and UX risks

- Restrained institutional styling and reusable Blade UI primitives are visible in the existing app. **Source/documented design direction**, not a formal visual score.
- Search/filter controls and status labels exist on document/request lists. Public/member/admin navigation is role-differentiated.
- Reduced-motion and keyboard/focus checks in the prior bounded log are positive but cover a narrower set than all pages and assistive technologies.
- A workflow language gap is possible when visible directory cards suggest more functionality than available committee request options. Severity is rollout/UX, not a proved runtime crash.
- “Shared With Us” is a committee perspective; a future DMS should separately label **My Documents**, **Committee Documents**, **Shared with Me**, **Pending Review**, **Archives**, and folder context so shared access is not mistaken for ownership.
- Current `softDeletes` should not be styled or described as recoverable trash while controllers delete the stored binary.

## Folder UX recommendation (future concept, not existing UI)

Show a persistent active committee/workspace, a breadcrumb with accessible names, a simple file/folder list, status + owner/share badges, scoped search/filter, clear upload destination, and a visible route back to the committee root. Use explicit move/share dialogs that state these are different actions. Keyboard users need navigable row actions, focus restoration after modal close, selected-item announcements, and no drag-and-drop-only operations. On mobile, use cards or a responsive table with stable labels/actions and ≥44px targets. Keep hierarchy depth shallow and provide empty, loading, permission-denied, archived, validation and partial-failure states.

## Accessibility evidence limits

The recorded axe check uses selected rules (`document-title`, `html-has-lang`, `landmark-one-main`, `page-has-heading-one`) on selected pages; zero violations on those checks is not a full WCAG AA audit. Existing responsive log also ran custom accessible-name/image-alt/overflow checks and keyboard/reduced-motion probes on selected flows. No real assistive technology, speech input, color-contrast sweep, 400% zoom, touch target audit across all controls or cognitive usability research was conducted.
