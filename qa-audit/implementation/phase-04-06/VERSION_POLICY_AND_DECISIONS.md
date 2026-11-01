# Phase 4 Version Policy and Decisions

**Assessment date:** 2026-11-01  
**Verdict:** PASS for technical acceptance; policy decisions remain partly
open.

## Source-grounded policy currently represented

- New uploads/revisions use separate `DocumentVersion` records and separate stored paths.
- A revision returns the document to a reviewable state rather than implicitly approving it.
- Existing approved shares and guest delivery grants may remain pinned to their authorized version.
- Historical-version downloads are authorization-checked through document, share, and grant boundaries.
- Archive/restore is recoverable and does not recreate access that was revoked while archived.
- No irreversible purge or retention-duration implementation was added.

## Decisions requiring council/product confirmation

1. Retention duration and purge authority are not approved in the reviewed scope.
2. Whether previously approved versions remain available to each category of previously entitled viewer after a new revision requires explicit policy confirmation.
3. Archive visibility and reporting expectations for each role require client confirmation before broadening access.
4. Restoration must not regrant revoked or expired access; this invariant must remain enforced.

## Evidence status

`tests/Feature/PhaseFourVersioningTest.php` passed in the authorized disposable
PHPUnit schema with 4 tests and 61 assertions. The repeatable document workflow
browser suite passed 40 checks, and focused browser version-download denial
passed. The disposable browser-write run did not invent retention or purge
policy; those decisions remain for council confirmation.
