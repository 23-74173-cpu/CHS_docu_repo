# CADS Integration Progress

## 2026-10-16

- Initialized persistent task plan, findings, and progress files.
- Confirmed the repository already contains extensive unrelated/parallel dirty
  changes. No existing files were reverted or overwritten.
- Began the read-only audit phase.
- Read the repository behavior, role/policy, frontend, QA, security, and
  Google Forms integration guides.
- Confirmed the current reusable boundary: one HMAC import endpoint, separate
  committee/guest persistence, configured `cads` authorities, and existing
  Apps Script backfill safeguards.
- Confirmed manual blockers: no editor ID, exact field mapping, Google owner
  authorization, tunnel, or real submission has been verified.
- Asked for the missing numbering decision and received approval to accept any
  non-empty unique Secretariat-entered value with a length limit until a formal
  CADS format exists.
- Implemented the non-live CADS path: separate configured form identity/source,
  canonical Apps Script mappings, required-answer checks, labelled-answer
  preservation, safe document-link validation, UTC timestamp persistence, and
  guest-pipeline response deduplication.
- Added additive tracking fields, model helpers, a one-time CADS Secretariat
  assignment action, database uniqueness protection, activity metadata, queued
  requester mail, policy guards, and CADS queue/details rendering. CADS remains
  excluded from UIM document delivery.
- Updated the localhost and integration guides with the responder/editor-ID
  distinction, owner-led mapping steps, bounded dry-run backfill instructions,
  and the remaining live-verification blockers.
- Verification: focused CADS/guest suites passed (133 tests, 715 assertions);
  existing-schema mode passed (73 tests, 374 assertions); Apps Script tests
  passed (24/24); non-destructive browser smoke passed (13 checks); Pint,
  Blade caching, `git diff --check`, and Vite build passed. The build emitted
  the existing optional `fontaine` warning.
- The full suite ran without CADS regressions: 445/448 passed, with one known
  pre-existing `PublishingTest` panel-count failure (4 rendered vs 3 expected)
  and two skipped tests. No live Google authorization, tunnel, submission,
   historical backfill, deployment, commit, or push occurred.

## Later timezone correction and delivery verification

- The owner confirmed a successful live CADS import after correcting question
  mappings and supplying a valid document URL. CADS remains in Guest Requests,
  separate from the CFIM committee pipeline. No historical backfill was run by
  this agent.
- Guest Request submission, tracking-assignment, delivery-attempt, and activity
  timestamps now display in `Asia/Manila`, with 12-hour times and a `PHT` label.
  UTC persistence and the application timezone remain unchanged. Regression
  tests cover the reported eight-hour difference and next-day rollover.
- Verification: timezone/tracking/delivery suites passed (12 tests, 79
  assertions), related feature checks passed (123 tests, 625 assertions),
  Apps Script tests passed (24/24), and read-only browser smoke passed (13/13).
  Pint, the Vite build, and diff whitespace checks passed. PHPUnit also reports
  existing unclosed-output-buffer risky warnings on rendered-page tests.
- A broader transaction-only run excluded schema-changing test classes and
  reproduced the known unrelated PublishingTest panel-count failure. No
  destructive migration or development-data reset was performed.
- The owner subsequently authorized committing all pending changes and pushing
  them; the original no-commit constraint applied to the earlier audit only.
