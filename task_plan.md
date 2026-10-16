# CADS Google Forms Integration Plan

## Goal

Audit the existing CHS SC · UIM Google Forms and guest-request architecture,
reuse it for CADS document-tracking requests, implement everything that is
safe without Google editor access, and stop before any live backfill or claim
of a verified live import.

## Constraints

- Localhost only; do not deploy.
- Preserve existing CFIM and CHEAR behavior.
- Preserve unrelated dirty worktree changes.
- Never expose secrets or read `.env` contents.
- Never run destructive database commands or a live backfill.
- Do not invent an official tracking-number format.
- Do not commit or push during the original audit. Superseded by the owner's
  later explicit request to commit all pending changes and push after the
  Guest Request timezone correction.

## Phases

- [complete] 1. Audit repository, current worktree, integrations, roles, workflow, UI, docs, schema, and tests.
- [complete] 2. Record reusable architecture and unresolved decisions; confirm the tracking-number policy.
- [complete] 3. Implement non-Google changes: configuration seam, landing link, import mapping/validation, CADS queue/details, workflow if policy is already present, notifications, tests, and docs.
- [complete] 4. Run focused verification, formatting, build, browser checks where safe, and diff checks.
- [complete] 5. Provide final report and one-step-at-a-time manual Google setup instructions; do not run live backfill.

## Errors Encountered

| Error | Attempt | Resolution |
|---|---:|---|
| CADS import response omitted its default status | 1 | Set the guest import status explicitly to `pending_review` and covered it in `GuestImportTest`. |
| Unsafe CADS document URLs reached persistence | 1 | Added `http`/`https` validation before import persistence and a rejected-scheme regression test. |
| Tracking action authorization used the snake-case request action | 1 | Mapped the transition action to the policy's `assignTrackingNumber` ability. |
| Full suite has the known Publishing panel-count mismatch | 1 | 445/448 tests passed; the existing `PublishingTest` failure expects 3 panels but renders 4. No CADS test failed. |

## Decisions Log

- The responder URL is not an editor Form ID and must not be used as `UIM_GOOGLE_FORM_ID`.
- Existing dirty changes are presumed user/parallel-agent work and must be inspected and preserved.
- Until a formal CADS numbering policy exists, accept any non-empty unique
  Secretariat-entered tracking value (bounded length); do not enforce an
  invented prefix/year/sequence format.
- CADS imported responses remain `GuestRequest` records with `UIM-` references;
  tracking numbers are separate nullable fields and do not unlock document
  delivery.
