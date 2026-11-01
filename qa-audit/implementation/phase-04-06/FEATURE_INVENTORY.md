# Phase 4–6 Feature Inventory

**Assessment date:** 2026-11-01  
**Repository revision:** `34edc82b2fb2e9d6569c72bc5a67161670c07bd3`  
**Acceptance state:** Focused PHPUnit and non-mutating browser runtime evidence
collected in isolated unified QA; broader browser coverage remains partial.

## Phase 4 — Immutable versions, retention, and archiving

| Capability | Implementation evidence | Current acceptance state |
|---|---|---|
| Initial and revised document versions | `app/Services/DocumentVersions.php`; `DocumentVersion` model; migration `2026_10_24_075535_create_document_versions_table.php` | Implemented; focused PHPUnit passed; full browser workflow deferred |
| Immutable stored paths and hashes | `DocumentVersions`; `DocumentWorkflow`; document storage routes | Focused PHPUnit and workflow browser coverage passed; binary/hash reconciliation remains a separate evidence item |
| Reapproval after revision | `DocumentWorkflow`; `PhaseFourVersioningTest.php` | Focused PHPUnit passed; repeatable workflow browser transitions passed |
| Share and guest-grant version pinning | migration `2026_10_24_075536_add_document_version_links_to_shares_and_guest_grants.php`; share/grant models | Focused PHPUnit and sharing workflow browser checks passed; guest-grant UI coverage remains deferred |
| Recoverable archive/restore | `DocumentVersions`; migration `2026_10_24_075537_add_archive_fields_to_documents_table.php` | Focused PHPUnit passed; full archive/restore UI coverage remains deferred |
| Permanent purge/retention policy | No approved implementation identified | Deferred pending council policy; must not be invented |

## Phase 5 — Unified search and My Tasks

| Capability | Implementation evidence | Current acceptance state |
|---|---|---|
| Permission-aware unified search | `app/Services/UnifiedSearch.php`; `Member/SearchController.php` | Focused PHPUnit and browser reachability/authorization checks passed |
| Active committee scoping | `UnifiedSearch`; member search routes/views | Focused PHPUnit and search browser reachability passed; one persistent UAT visibility assertion remains |
| Grant/revocation/expiry filtering | `UnifiedSearch`; document visibility and share relations | Focused PHPUnit and sharing workflow revocation/expiry checks passed |
| Action Center / My Tasks | `app/Services/ActionCenter.php`; `Member/TaskController.php` | Focused PHPUnit and My Tasks browser reachability/count passed |
| Direct task resource authorization | Existing policies/controllers and `PhaseFiveSearchTasksTest.php` | Focused PHPUnit passed; dedicated browser direct-link coverage remains deferred |

## Phase 6 — Governance and CSV export

| Capability | Implementation evidence | Current acceptance state |
|---|---|---|
| Scoped CSV export | `Admin/DocumentController.php`; `admin.documents.export` route | Focused PHPUnit and browser response checks passed |
| Formula-injection protection | CSV export implementation and `PhaseSixExportTest.php` | Focused PHPUnit and browser CSV content checks passed |
| Export audit event | `DocumentActivity::EXPORTED`; nullable document activity migration | Focused PHPUnit passed; browser audit-row inspection remains deferred |
| Rate limiting and authorization | Route/controller policy boundary | Member export denial passed in browser; rate-limit browser evidence remains deferred |
| Templates, saved filters, bulk operations, ownership transfer | No approved current acceptance scope identified | Deferred; no feature work performed |

## UI/UX preservation

The existing navbar and page-title Information-popover changes were preserved. No Phase 4–6 acceptance work modified UI, routes, policies, migrations, or workflow code.
