# UIM Phase 1 Request Fixes Report

**Date:** 2026-10-13
**Scope:** Existing authenticated document-request and document-sharing flows only.

## Fixed

- Approval now requires at least one document when the decision is `approve`.
- Empty approval submissions return to the page with a normal session validation error instead of exposing an exception page.
- The request remains pending after an empty approval attempt.
- Approval is not rendered when the responding committee has no eligible documents.
- The empty eligible-document state explains that the scope is intentional and leaves the decline path available.
- Validation errors, selected documents, response notes, and the affected request modal are restored after a failed approval.
- The member navigation now labels outgoing requests as `My requests (Outgoing)` and explains the distinction from incoming requests.
- Existing duplicate-submit protection, authorization, committee scoping, restricted-document checks, notifications, and service-layer guards remain in place.

## Tests Added

- Empty member approval returns a validation error and keeps the request pending.
- Empty admin approval returns a validation error and keeps the request pending.
- Empty eligible-document state has no actionable approval button.
- A submitter is directed to the `My requests` / outgoing view and can see the submitted request there.

## Verification

- Focused request regression tests: 4 passed, 20 assertions.
- Full `RequestsTest`: 25 passed, 183 assertions.
- Full PHPUnit suite: 252 passed, 2 skipped, 1,407 assertions.
- Laravel Pint: passed.
- Vite production build: passed.

The Vite build reports the existing optional `fontaine` package warning for optimized font fallbacks. It does not prevent the build.

## Out Of Scope

- Public request forms or new requester accounts.
- Operational identities for the seven directory-only committees.
- Request categories, document/form selectors, or an `Other` branch.
- Approval hierarchy or configurable approver policy.
- Database migrations or changes to document visibility scope.
