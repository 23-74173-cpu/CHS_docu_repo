# Workflow Verification

Comparison of implemented modules against available evidence. "Tested" means automated or browser evidence exists **in the repository**; it does not mean the result was re-run during this audit (it was not).

Evidence hierarchy used: `source` < `offline/unit` < `DB Feature` < `authenticated browser` < `manual AT / provider`.

---

## 1. Evidence inventory

| Type | Count / location |
|------|------------------|
| PHPUnit classes | 120 (`tests/Feature` 73, `tests/Unit` 47) |
| Offline browser/JS guards | 189 `.mjs` in `tests/browser` |
| Authenticated H5 UAT | `docs/h5-authenticated-uat-results.md` — U01–U18 PASS after the U17-only re-run; final evidence outside Git at `/tmp/opencode/h5-uat-contpijjatx0` |
| MariaDB selected batch | 59 tests / 379 assertions PASS (retained-only rerun) |
| Batch A protected actions | A-3/A-4/A-5/A-6/A-7/A-8 PASS on source-v5 (18 Nov 2026) |
| Batch D | 27 methods / 51 intended cases — **prepared, unarmed, unexecuted** |
| Deployment acceptance | **None** on the target platform |

## 2. Module matrix

| Module | Implementation | Evidence | Gap |
|--------|----------------|----------|-----|
| Public landing page | `LandingController` + `resources/views/uim-alternative.blade.php`, CMS payload with Blade fallback | `LandingLoginVisibilityTest`, `LogoCarouselTest`, `LogoTest`, offline visual guards | Photos/logos are CMS-authored URLs; blank content renders empty frames (M-3). No rendered acceptance on target |
| Guest request intake | `GuestRequestController`, throttled routes, tracking numbers, double opt-in style flow | `GuestRequestSchemaTest`, `GuestTrackingNumberTest`, `GuestEligibilityTest`, `GuestReviewTest` | No end-to-end delivery + receipt evidence on target |
| Guest delivery / receipt | `GuestDownloadController`, `GuestAcknowledgementController`, signed URLs, download caps, `SendGuestDelivery`/`SendGuestAcknowledgement` jobs | `GuestDeliveryTest`, `GuestFormRedirectTest` | Requires queue + SMTP; **unverified on shared host** (H-4) |
| Google sign-in | Socialite controller, `auth-google.php` | `GoogleAuthTest` (fakes) | Real OAuth client, redirect URI and consent screen unverified |
| Member dashboard | `DashboardController` + `DashboardMetrics::member()` | `MemberDashboardTest`, `LazyLoadingTest` | Roster hydrated lazily; capture-only visibility issue (M-4). No N+1 measurement |
| Document library / folders | `Member\DocumentController`, `FolderController`, `FolderService`, `documents-workspace-v2.css` | `DocumentsTest`, `FolderDmsTest`, `DocumentsWorkspaceShellTest`, many offline guards | Browser acceptance over the live V2 shell not repeated |
| Upload | `StoreDocumentRequest`, `AllowedDocument` rule, private disk | `DocumentUploadFailureTest`, `DocumentsTest` | Hostinger PHP limits and `zip` extension unverified |
| Approval / revision / rejection | Document state machine, versions, activities, notifications | `DocumentWorkflowTest`, `DocumentFulfillmentTest`, `DocumentsTest`; live DB acceptance for request 2 (approved+fulfilled) and docs 16/17 | Protected transitions covered by source + offline guards; Batch D Feature selection unarmed |
| Committee requests | `CommitteeRequestController` (member + admin), lifecycle, assignment, clarification, fulfilment link | `CommitteeRequestsTest`, `CommitteeRequestDetailsTest`, `CommitteeRequestManagementTest`, `CommitteeRequestDraftTest` | Admin-side browser flow untested |
| Document access requests | Request/offer flow with decisions | `DocumentFulfillmentTest`, `FulfillmentUiTest` | Client-visible end-to-end on target absent |
| Sharing / revocation | Shares with expiry and version pinning; admin and member variants | `DebugShareTest`, `DirectDocumentShareMigrationTest` | Runtime revocation acceptance not re-run |
| Folder management | Virtual folders, sibling uniqueness, moves, archive | `PersonalFolderTest`, `FolderDmsTest` | Archived-folder restore policy still a client decision |
| Notifications | 10 notification classes, queued mailables | Covered indirectly | Queue drain + SMTP unverified (H-4) |
| Guest committee request oversight | Read-only executive view, identity-free | `GuestReviewTest` + policies | Presentation acceptance pending |
| Admin portal | Admin controllers for members, committees, content, analytics, publish, imports | `AdminAnalyticsTest`, `AdministratorSafeguardsTest`, `CommitteeImportTest` | **No Admin browser workflow executed** (explicit restriction); import API not exercised |
| Analytics | `Admin\AnalyticsController`, metric charts | `AdminAnalyticsTest`, offline chart guards | Real-data rendering unverified |
| Security audit ledger | `SecurityAudit`, protected commands/actions | A-6/A-7 ledger acceptance; `Qa3316AuditWitnessTest` | `deployment_append_only` **NOT VERIFIED** |
| Member accounts | `MemberAccountController`, `MemberAccountChanges` | `MemberAccountsTest`, `AdministratorSafeguardsTest` | Batch D selection unarmed |

## 3. Known workflow gaps

1. **Admin workflows have no browser evidence.** Everything Admin-side is source + Feature-level only. This is an explicit audit restriction, not a defect — but it is also an unclosed acceptance gap.
2. **Protected mutations are not fully executed.** `tests/Feature/BatchDProtectedActionsTest.php` refuses before application boot by design; the 51-case manifest awaits separate authorization and target.
3. **Import API** (`GoogleFormImportController`, `CommitteeImportTest`) has no live provider test.
4. **Guest delivery e-mail → receipt** has no target-level end-to-end run (queue, SMTP, signed link expiry).
5. **Committee-request fulfilment link** to documents is implemented; no client-facing acceptance recorded.
6. **Mobile/manual accessibility** was validated offline and in the QA environment, not on the target with real devices.

## 4. Workflow claims that must not be repeated

The repository's own guidance is explicit that source/offline/DOM-synthetic results are **not** runtime acceptance, and that historical MySQL results cannot accept MariaDB. Any production statement must cite target evidence, not these guards.

## 5. Minimum authenticated acceptance set for release

On the staging target, with synthetic data:

1. Member: sign in → dashboard (roster visible) → upload → see in folder → request review.
2. FO: see queue → open document → approve (modal fully usable) → confirm audit row.
3. Member: revise → version draft → resubmit → FO approves v2 → download both versions with policy checks.
4. Member: reject path → reason recorded → uploader sees rejection.
5. Committee request: create → assign → clarify → decide → link fulfilment document.
6. Guest: intake → member review → deliver with signed link → guest downloads (limit enforced) → receipt submitted → status visible.
7. Access request: request → offer → decision → share visible → revoke → access denied.
8. Admin: member create/edit, committee assignment, content publish, analytics load, document oversight.
9. Negative: non-committee user opens a document/request URL → 404; expired/revoked guest link → 403; CSRF-less POST → 419.
