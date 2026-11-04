# Phase 8 request workspace — verification pending

Local implementation only. No PHPUnit, browser, reset, migration, deployment or
publication is authorized by this document. Static checks are not runtime proof.

## Authorization boundary

`member.my-requests` uses the existing member/auth/active-session route group.
Both sources require `visibleTo($user)` AND `created_by = $user->id`. The document
source excludes offers. Neither guest records nor email matching participate.
Existing operational queues, per-record policies, mutation routes, private
attachments and receipt/delivery semantics remain unchanged.

The `Legacy requests` navigation label reuses the existing GuestRequest viewAny
gate, not a new staff-only policy. Executives retain metadata-only oversight.
Ownership does not restore access after membership/visibility is revoked.

## Proposed PHPUnit selections — NOT RUN

Before **each** invocation, separately authorize one runner-level reset and
independently reverify the disposable endpoint/schema, exact QA container,
private handoff, restricted grants, uncached configuration and absence of
competing QA/reset processes. Use only `127.0.0.1:3313/test_uim_qa_phpunit`, the
secure role environment and the runner's mandatory exclusive flock. Stop on any
safety/test failure; no automatic retries. Capture actual names/counts in JUnit.

1. New ownership/workspace coverage: **11 methods**, no data providers.

```bash
UIM_QA_ALLOW_MIGRATIONS=1 UIM_QA_ALLOW_TESTS=1 scripts/qa/test-phpunit.sh \
  tests/Feature/MyRequestsTest.php
```

Covers mixed ownership, actual dialogs, model tabs, revoked scopes, mixed
pagination/filter retention, invalid filters, role boundary, legacy navigation,
card hooks/escaped titles, scoped reference search and preserved officer queues.

2. Existing document request rendering/fragments: **3 methods**.

```bash
UIM_QA_ALLOW_MIGRATIONS=1 UIM_QA_ALLOW_TESTS=1 scripts/qa/test-phpunit.sh \
  tests/Feature/RequestsTest.php \
  --filter '::(test_requester_detail_includes_identifier_lifecycle_and_receipt_state|test_member_request_fragment_remains_committee_scoped|test_submitter_is_prompted_to_use_my_requests_for_outgoing_requests)(\s|$)'
```

3. Existing committee dialogs/private files: **2 methods**.

```bash
UIM_QA_ALLOW_MIGRATIONS=1 UIM_QA_ALLOW_TESTS=1 scripts/qa/test-phpunit.sh \
  tests/Feature/CommitteeRequestDetailsTest.php \
  --filter '::(test_compact_cards_render_complete_accessible_details_and_all_file_tabs|test_each_file_is_independently_authorized_and_downloadable)(\s|$)'
```

4. Reused workspace navigation: **2 methods**.

```bash
UIM_QA_ALLOW_MIGRATIONS=1 UIM_QA_ALLOW_TESTS=1 scripts/qa/test-phpunit.sh \
  tests/Feature/DocumentsWorkspaceShellTest.php \
  --filter '::(test_member_documents_use_workspace_navigation_and_keep_other_pages_on_the_portal_shell|test_admin_documents_use_role_filtered_workspace_navigation)(\s|$)'
```

All four selections would require four separately authorized runner invocations
and runner-level resets. RefreshDatabase may also initialize the disposable
schema within PHPUnit; approve the exact guarded selection, not arbitrary tests.

## Browser acceptance — NOT RUN

Requires separate authorization for an isolated browser environment, server and
any fixture seeding/reset. Do not reuse a harness that wipes a schema without
reviewing and authorizing its exact target. Use synthetic fixtures, fake mail and
no live OAuth or delivery transport.

- At 1440px, 1024px, 768px and 390px: view document/committee cards and table
  alternatives on member and admin queues. Inspect long prose, a long unbroken
  title, long references/statuses, populated/empty states and imported cards.
  Check document.scrollWidth <= document.clientWidth; no clipped actions.
- On My Requests: switch all three URL tabs, search titles and CR/DR references,
  combine status and inclusive/open date bounds, clear filters and visit page 2.
  Check totals, chronological ordering and filter retention. Another creator's
  record must remain absent even with a known reference.
- Open each card's and table row's corresponding dialog. Check matching request
  identity, one dialog instance per record, keyboard activation, visible focus,
  Escape, focus return, scroll lock and readable mobile content. Cancellation,
  comments, permitted receipts and officer actions stay in existing dialogs.
- Toggle card/table mode, reload, navigate tabs and apply filters. Check stored
  preference and that dialogs still open after full or partial navigation.
- Check sidebar and workspace navigation below/above 1024px: My Requests is
  separate from operational queues; Legacy Requests is under Historical work
  only when the existing policy permits it. Check executive metadata-only view,
  unassigned member denial and guest/admin denial of the new personal route.
- Check both directions across document-workspace/portal shell boundaries,
  browser Back/Forward, reduced motion, console errors and failed requests.

## Release exclusions

Phase 1B, CADS acknowledgments, archive rules, integration cleanup, CI repairs,
provider gate configuration and deployment remain outside this implementation.
Previously recorded CI failures and unverified provider deployment gates remain
release blockers. The earlier 47-method result does not verify these changes.
