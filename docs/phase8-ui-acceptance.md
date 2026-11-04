# Phase 8 coordinated UI acceptance — focused verification complete, broader gates open

The [current handoff](phase8-ui-progress.md) is authoritative for the 3 November
Priority 1 focused regressions, authenticated Documents browser matrix, mobile
column correction and verified desktop rail-scrolling correction. This file
retains the broader acceptance inventory and proposed additional coverage; those
checks are not all complete. Previous 47-method and earlier Phase 8 results are
historical, not evidence for every subsequent change. Static compilation does
not prove interaction. No release or deployment is authorized by local passes.

## Group status

| Group | Local source implementation | Remaining gate |
| --- | --- | --- |
| A | Notification history, compact account/menu, confirmation styling/icons, focus-entry correction, shell badge refresh, labelled filter counts | Owner/read-state regressions and browser focus/loading/menus |
| B | Member profile sections, read-only admin profile, breadcrumbs, committee/document-request tabs, lazy private attachment preview | Role matrix, validations, forms, keyboard tabs and consent evidence |
| C | Existing Locations DOM becomes mobile modal drawer; desktop rail retained; toolbar/search/context and dialog refinements | Drawer resize/cleanup, file menus, previews, no overflow |
| D | Destination/search trace and acceptance inventory below | Unsupported destinations need approved contracts; all runtime acceptance pending |

## Source-backed acceptance inventory

| Capability | Current implementation/evidence | Classification |
| --- | --- | --- |
| Independent rail/file scrolling | Existing workspace viewport CSS | Implemented; manual acceptance pending |
| Personal creation/privacy | FolderService/FolderAccess, owner-scoped personal roots and placements | Existing; related tests proposed, no new privacy policy |
| Pinned folders | UserPinnedFolder plus owner-scoped pin/unpin routes; visible active folders only | Existing persisted feature; not starred files |
| Folder/file properties | Existing authorized info/download/version routes and properties UI | Existing; responsive/manual acceptance pending |
| Folder navigation/context | Existing full folder navigation, URL-based context, browser history; Home now retains filters/view | Narrow context fix implemented; browser pending |
| Committee switching/isolation | Existing CommitteeContext, FolderAccess and Document::visibleTo scopes | Unchanged; focused regression pending |
| Versions and approval | Existing DocumentVersions/DocumentWorkflow and per-version authorization | Unchanged; versions/download acceptance pending |
| My Tasks | Existing ActionCenter queues; shared header/breadcrumbs refined | Data logic unchanged; role/manual acceptance pending |
| CSV export | Admin documents export requires manageMembers and existing filtered query | Unchanged; authorized synthetic export acceptance pending |
| Sharing | Existing explicit folder grants, independently scoped document access and version grants | Unchanged; no new sharing semantics |
| Folder CRUD/archive/restore/delete | Existing services, reason/concurrency rules, owner/scope gates and empty-folder deletion restrictions | Unchanged; focused tests below; personal archived restore remains an existing policy limitation |
| Back/Forward | Existing portal/document history engines | Unchanged except drawer shell; acceptance required |
| Recent | Inert sidebar span, no destination/current last-access contract | Unavailable, now explicitly labelled; choose upload recency vs access history before implementing |
| Starred | Inert sidebar span, no document starring relation found in Document/model inventory | Needs persistence/ownership contract; do not conflate with folder pins |
| Network | Inert sidebar span, no configured network-location model/destination found | Needs authorized location/source contract |
| Trash | Inert sidebar span; document soft archives and folder archives have different permissions | Needs approved unified lifecycle/restore/delete contract; not silently mapped to archive |
| Approval-to-folder automation | Upload already accepts an authorized folder; approval transitions do not supply a new destination rule | Proposed enhancement only; approve destination ownership/scope/race rules first |

The nine-method result verifies only its notification/profile/request-rendering
assertions. It does not establish the broader manual acceptance inventory above.

## Search audit

| Workspace | Actual search | Scope/state |
| --- | --- | --- |
| Documents member/admin | Server-side title, description, original filename; contextual to current folder/tab | Existing authorization first; query/view/filter/history behavior retained. Member Options now submits sort/dir even without JS. Mobile search exposes the same existing search form, not another query implementation. |
| Document requests | Server-side subject/reference_no | Existing visibleTo plus tab/committee/status/date/mine filters and query-string pagination |
| Committee requests | Server-side subject | Existing visibleTo plus date/status/overdue filters and query-string pagination |
| My Requests | Server-side subject or exact CR/DR ID | Existing visibleTo AND creator ownership, combined pagination; no guest/email ownership |
| Legacy requests | Server-side reference/tracking/requester search | Existing committee scope; executive metadata-only view does not use identity search |
| Existing member Search | UnifiedSearch already groups authorized documents/folders/requests within the active committee | Existing bounded result groups, not a new global index; left unchanged |
| Profile/My Tasks/notification history | No extra free-text query introduced | Profile is self-scoped; tasks use existing ActionCenter; notifications filter owned rows by read state |

No redundant contextual search was removed. Document Options already contains
direct filter fields rather than a second nested filter dropdown; retained.

## Broader proposed PHPUnit — no standing execution authorization

The nine-method Phase8WorkspaceUiTest selection below has passed, including its
post-extraction run. The Priority 1 single shell-contract method also passed.
Other selections here remain pending unless the current handoff says otherwise;
do not confuse this 30-method proposal with the completed 21-method Priority 1 set.

Each invocation needs separate approval for its exact selection and one
runner-level reset. Before every invocation independently verify the existing QA
container identity/image, private handoff, exclusive lock, no competing process,
uncached configuration and schema-only grants. Target exclusively
`127.0.0.1:3313/test_uim_qa_phpunit`. Historical preflights must be repeated
immediately before any newly approved invocation. Stop on safety/test failure;
no retries/fixes without separate authorization.
RefreshDatabase may initialize the schema inside PHPUnit as well.

```bash
# A/B: 9 new methods, no providers.
UIM_QA_ALLOW_MIGRATIONS=1 UIM_QA_ALLOW_TESTS=1 scripts/qa/test-phpunit.sh tests/Feature/Phase8WorkspaceUiTest.php

# A: 2 existing privacy/transport methods.
UIM_QA_ALLOW_MIGRATIONS=1 UIM_QA_ALLOW_TESTS=1 scripts/qa/test-phpunit.sh tests/Feature/NotificationPrivacyTest.php --filter '::(test_internal_notifications_stay_database_only_pending_transport_and_preferences|test_database_payloads_expose_no_private_document_data_or_tokens)(\s|$)'

# B: 3 existing profile-photo methods.
UIM_QA_ALLOW_MIGRATIONS=1 UIM_QA_ALLOW_TESTS=1 scripts/qa/test-phpunit.sh tests/Feature/ProfilePhotoTest.php

# B: 3 existing security methods; breach checks use existing fakes.
UIM_QA_ALLOW_MIGRATIONS=1 UIM_QA_ALLOW_TESTS=1 scripts/qa/test-phpunit.sh tests/Feature/PasswordPolicyTest.php --filter '::(test_valid_passphrase_changes_a_local_password_without_touching_other_sessions_or_oauth_accounts|test_compromised_password_is_rejected_with_a_faked_range_response|test_wrong_current_password_is_rejected_before_a_change)(\s|$)'

# B: 2 existing committee detail/private-file methods.
UIM_QA_ALLOW_MIGRATIONS=1 UIM_QA_ALLOW_TESTS=1 scripts/qa/test-phpunit.sh tests/Feature/CommitteeRequestDetailsTest.php --filter '::(test_compact_cards_render_complete_accessible_details_and_all_file_tabs|test_each_file_is_independently_authorized_and_downloadable)(\s|$)'

# C/D: 6 existing folder methods.
UIM_QA_ALLOW_MIGRATIONS=1 UIM_QA_ALLOW_TESTS=1 scripts/qa/test-phpunit.sh tests/Feature/FolderDmsTest.php --filter '::(test_member_can_create_nested_folders_and_see_breadcrumbs|test_folder_rename_and_move_record_actor_and_transition_metadata|test_archived_folders_disappear_and_can_be_restored_or_deleted_when_empty|test_cross_committee_folder_idor_is_a_404_for_view_and_mutation|test_document_permissions_are_independent_from_folder_grants|test_document_move_changes_only_the_pointer_and_preserves_owner_status_shares_and_bytes)(\s|$)'

# C/D: 3 existing personal folder methods.
UIM_QA_ALLOW_MIGRATIONS=1 UIM_QA_ALLOW_TESTS=1 scripts/qa/test-phpunit.sh tests/Feature/PersonalFolderTest.php --filter '::(test_personal_root_is_idempotent_and_visible_only_to_its_owner_including_admins|test_personal_placement_routes_are_owner_scoped_and_preserve_another_users_state|test_folder_navigation_is_not_inside_the_ajax_document_results_region)(\s|$)'

# C/D: 2 existing shell/pin methods.
UIM_QA_ALLOW_MIGRATIONS=1 UIM_QA_ALLOW_TESTS=1 scripts/qa/test-phpunit.sh tests/Feature/DocumentsWorkspaceShellTest.php --filter '::(test_member_can_pin_only_visible_active_folders_and_returns_to_a_safe_location|test_workspace_shell_contract_keeps_navigation_bound_to_existing_sections)(\s|$)'
```

Eight invocations and 30 expected methods if separately authorized and all
reached. Confirm actual names/counts in JUnit. Existing old topbar/sidebar tests
may encode superseded full-name/hidden-mobile-profile expectations; review any
failure against the explicit new brief rather than weakening assertions.

## Broader browser acceptance — see handoff for completed subset

For future work obtain separate authorization. Use synthetic data, fake transports, a reviewed disposable browser schema and
explicit approval for any seeding/reset/server. Do not invoke broad browser
harnesses without reviewing their destructive setup.

At **390 / 768 / 1024 / 1440px**, for member/officer/executive/adviser/admin:

- Header: no council logo in topbar; hamburger retained; first-name/avatar menu;
  mobile avatar/bell reachable; long names/menu/Options fit without overflow.
  Profile/Sign out are in the single account menu, no bottom Profile shortcut.
- Notification history: own all/unread/read pages; page 2; mark one/all read;
  records retained; foreign IDs denied; related resource still authorizes;
  bell/count refreshed across partial navigation with no duplicate badge/menu.
  Existing PortalIndicators cache TTL is 45 seconds, not realtime push.
- Confirmation: sign out/delete/archive/restore/remove/revoke/cancel; appropriate
  icon/copy/danger state; cancel/close/Escape; initial focus, tab trap/return;
  double click, slow request and disabled/loading states; nested dialogs and
  reduced motion. Specialized forms retain their fields/consent/reasons.
- Profile: save/validation, photo upload/remove/invalid file, password toggles,
  fake breached-password rejection, OAuth-only state, role info read-only.
  Admin self-profile is read-only; no new admin mutation route is provided.
- Tasks: active committee counts/links/isolation, empty/populated states,
  header/breadcrumb consistency, long task text and actions at narrow widths.
- Requests: keyboard tabs and matching panels, no invented Attachments tab for
  document access requests, private attachment previews/downloads, unavailable
  fallback, imported original consent disclosure, Workflow validation restore,
  authorized history/comments/decisions and existing receipt separation.
- Documents: desktop rail and file pane scroll independently; one mobile
  Locations drawer; dismiss by close/backdrop/Escape, trap/return focus; resize
  across 900px while open/closing and repeat rapidly; no stale scroll lock.
  Check portal/workspace crossings and Back/Forward.
- Files: Home/folder context, committee/shared/personal navigation and pins,
  visible filenames, search/filter/sort persistence, grid/list preference,
  file actions/properties/version history/sharing, folder CRUD/archive/restore,
  admin export and current policy denials. No horizontal overflow or clipped
  popovers. Unavailable shortcuts must not pretend to navigate.

Record screenshots, console/network failures, role/width matrix and any
unverified case explicitly. Current CI/provider gates still block release.

## Decisions still required

- Recent meaning, starred-file persistence, Network sources and unified Trash.
- Admin self-edit scope/password/photo policy (current new page is read-only).
- Archived personal folder restore policy remains a pre-existing open decision.
- Optional approval-to-folder automation and any advanced sharing policy change.
- Runtime QA/reset/browser authorizations, CI remediation and production gates.

## Exact files changed in this task

Backend/routes/tests:
- `app/Http/Controllers/NotificationController.php`
- `app/Support/NotificationLinks.php` (new)
- `routes/web.php`
- `tests/Feature/Phase8WorkspaceUiTest.php` (new; nine methods passed in separately authorized runs)

Shared shell and views:
- `resources/views/components/topbar.blade.php`
- `resources/views/components/app-shell.blade.php`
- `resources/views/components/confirm-modal.blade.php`
- `resources/views/components/ui/filter-card.blade.php`
- `resources/views/layouts/base.blade.php`
- `resources/views/layouts/member.blade.php`
- `resources/views/layouts/admin.blade.php`
- `resources/views/member/profile.blade.php`
- `resources/views/member/tasks.blade.php`
- `resources/views/notifications/index.blade.php` (new)
- `resources/views/committee-requests/_details.blade.php`
- `resources/views/requests/_detail-modal.blade.php`
- `resources/views/documents/_folder-browser.blade.php`
- `resources/views/documents/_folder-nav.blade.php`

Existing JavaScript owners:
- `public/js/uim-confirm.js`
- `public/js/portal-nav.js`
- `public/js/pages/filter-toggle.js`
- `public/js/pages/document-filter.js`
- `public/js/pages/committee-request-details.js`

Documentation:
- `docs/agents/frontend.md` (prior additions preserved)
- `docs/phase8-ui-task-plan.md` (new)
- `docs/phase8-ui-findings.md` (new)
- `docs/phase8-ui-progress.md` (new)
- `docs/phase8-ui-acceptance.md` (new)
