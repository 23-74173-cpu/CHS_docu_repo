# CHS SC · UIM — Documents Workspace Phase 1 Git Readiness

**Final pre-commit recommendation: GO for the exact reviewed index only; do not commit until the owner reviews final status.** The reviewed Phase 1 files are staged below. `.gitignore` remains an unstaged change, ignored responsive screenshots remain local, and the retained QA database was not touched.

## Current Git status

- Branch: `main`, tracking `origin/main`; HEAD: `080d88b454f5821f9ef85f2854625b2504bc882b`.
- Initial pre-stage inventory: 20 modified tracked files and 18 untracked paths; no staged changes. After explicit staging, 35 paths are staged, `.gitignore` remains modified but unstaged, and four historical reports plus historical screenshots remain untracked/un-staged.
- Tracked changes are 252 insertions / 47 deletions across the implementation and related tests. Dependency manifests (`composer.json`, `composer.lock`, `package.json`, `package-lock.json`) are unchanged.
- The populated approved disposable schema and all existing work are being preserved. No commit/push/deployment, DB write, test runner, destructive harness, or deletion was performed.

## Verified delivery groups

### A. Application UI, navigation, login

Verified by reading the actual diffs:

- Workspace shell and role-filtered navigation dialog: `resources/views/components/app-shell.blade.php`, `resources/views/components/topbar.blade.php`, `resources/views/layouts/base.blade.php`, `resources/views/layouts/member.blade.php`, `resources/views/layouts/admin.blade.php`, `public/js/portal-nav.js`.
- Responsive Locations disclosure and navigation: `resources/views/documents/_folder-browser.blade.php`, `_folder-nav.blade.php`, `_folder-tree-items.blade.php`, `public/css/ui.css`, `public/js/pages/document-filter.js`.
- Legacy member Card View/Folders removal and folder rendering scope: `resources/views/member/documents.blade.php`, `app/Http/Controllers/Member/DocumentController.php`.
- CSP-nonced password visibility control: `resources/views/auth/login.blade.php` and its CSS in `resources/views/layouts/base.blade.php`.

These align to the Phase 1 handoff. The login toggle is intentional: both the handoff and final acceptance explicitly include the accessible CSP-nonced password-visibility control and its test/browser verification. No other feature area or dependency change was found in the reviewed tracked diffs.

### B. Regression, QA seeder, disposable DB safety

- Existing feature-test edits: `tests/Feature/AuthPortalsTest.php`, `tests/Feature/DocumentsTest.php`, `tests/Feature/FrontendConventionsTest.php`.
- New workspace test: `tests/Feature/DocumentsWorkspaceShellTest.php`.
- QA guard tests: `tests/Unit/DisposableWorkspaceQaSeederTest.php`, `tests/Unit/DocumentsTestPreflightTest.php`.
- Guarded runner: `scripts/test-documents-disposable.sh`.
- Explicit QA password config and guarded synthetic fixture seeder: `config/uim.php`, `database/seeders/DisposableWorkspaceQaSeeder.php`.
- Browser shell test source: `tests/browser/workspace-phase1.mjs`.

These match the handoff. Do not run the rollback-based regression runner against the currently populated retained schema. A fresh test run requires a separate authorized, isolated target/lifecycle.

### C. Documentation and selected final browser evidence

- Current-status authority: `UIM_DOCUMENTS_WORKSPACE_PHASE1_BROWSER_FINAL_ACCEPTANCE.md` and `UIM_DOCUMENTS_WORKSPACE_PHASE1_HANDOFF.md`.
- Historical/technical reports: `UIM_DOCUMENTS_WORKSPACE_PHASE1_RESULTS.md`, `UIM_DOCUMENTS_PHASE1_TEST_ISOLATION_RECOVERY_RESULTS.md`, `UIM_DOCUMENTS_WORKSPACE_PHASE1_BROWSER_QA_RESULTS.md`, `UIM_DOCUMENTS_WORKSPACE_PHASE1_FINAL_ACCEPTANCE.md`, `UIM_DOCUMENTS_WORKSPACE_PHASE1_VERIFIED_ACCEPTANCE.md`.
- Guidance: `AGENTS.md`, `docs/agents/frontend.md`.
- Focused fresh evidence: `qa-audit/documents-workspace-phase1/final-member-isolation/member-workflow-isolation-results.json` and four screenshots: `cfim-member-drafts-1440x900.png`, `cfim-member-pending-review-1440x900.png`, `cfim-member-approved-1440x900.png`, `cfim-member-shared-with-us-1440x900.png`.
- Responsive evidence is present under `qa-audit/documents-workspace-phase1/final-acceptance-seeded/` but is Git-ignored. The selected browser-results JSON and final-per-role viewport images listed below do exist. The manifest reports zero member cards/tabs on those viewport samples, so it supports shell/layout responsiveness only. The focused member follow-up evidence separately supports actual tab/card/isolation behavior.

The Phase 1 browser acceptance report and test-isolation report have fresh historical-status clarifications; earlier report sections remain preserved. Verify report diffs at staging time because they include the audited narrative and earlier incident history.

## Proposed evidence set

Current focused evidence that exists and may be considered after visual review:

- `qa-audit/documents-workspace-phase1/final-member-isolation/member-workflow-isolation-results.json`
- `qa-audit/documents-workspace-phase1/final-acceptance-seeded/browser-results.json` and the ten final-per-role viewport screenshots named in the optional exact-path command (ignored; do not stage without separate approval).
- `cfim-member-drafts-1440x900.png`
- `cfim-member-pending-review-1440x900.png`
- `cfim-member-approved-1440x900.png`
- `cfim-member-shared-with-us-1440x900.png`

The selected responsive screenshots and `browser-results.json` are absent from the current worktree and ignored by `.gitignore`; do not stage, regenerate, or force-add them. The four focused member screenshots were visually reviewed: they show the folder workspace, expected active tabs/card/empty state, synthetic-only content, and no legacy Card/Folders controls. Their JSON matches tab labels, titles/counts, isolation checks, and contains no credentials or session data. The focused set is explicitly staged.

## Excluded files and reasons

- `qa-audit/documents-workspace-phase1/browser-screenshots/`: historical/iterative captures, duplicates, early warning/failed states, and demo-derived content. Keep local unless a specific image is selected after review; not needed for final proof.
- `final-acceptance-seeded/`: absent now; historical responsive evidence paths are unavailable and not staged.
- `UIM_DOCUMENTS_WORKSPACE_PHASE1_BROWSER_QA_RESULTS.md`, `UIM_DOCUMENTS_WORKSPACE_PHASE1_FINAL_ACCEPTANCE.md`, `UIM_DOCUMENTS_WORKSPACE_PHASE1_RESULTS.md`, `UIM_DOCUMENTS_WORKSPACE_PHASE1_VERIFIED_ACCEPTANCE.md`: historical reports with superseded conclusions and historical DB incident details; leave untracked/unstaged alongside current authoritative acceptance and handoff.
- `qa-audit/documents-workspace-phase1/browser-screenshots/`: historical/intermediate captures and older/demo-derived content; not staged.
- `.gitignore`: its one-line ignore addition remains unstaged; this review did not alter ignore behavior.
- `qa-audit/evidence/logs/`, `storage/logs/`, `storage/uat/logs/`: unrelated broader or app logs; do not stage without relevance and a content-level secret/PII review. This audit intentionally did not read log contents.
- Credentials/passwords, `.env*`, browser cookies or storage-state files, DB credentials, DB dumps/SQL exports, private document storage: excluded. None was found by filename inside the Phase 1 evidence tree; no credential-like marker was found in either available JSON manifest. This is a targeted filename/manifest check, not a whole-repository secret scan.
- `composer.*` and `package*.json`: unchanged; no dependency additions.
- No generated debug source, temporary script, Playwright profile, or private storage file is proposed for staging. Temporary browser runner/password materials were kept outside the repository during verification.

`.gitignore` currently ignores `*.log`, `.env*`, `vendor`, `node_modules`, and specifically `/qa-audit/documents-workspace-phase1/final-acceptance-seeded/`. The focused `final-member-isolation/` artifacts are not ignored. Do not change ignore rules or use `git add -f` automatically.

## Security and secret-scan findings

- Reviewed all modified tracked diffs and the contents of new tests, runner, config, and seeder for Phase 1 relevance and obvious credential/debug exposure. The seeder’s database target checks and explicit opt-in are present; runner requires explicit DB env vars and verifies live identity before PHPUnit.
- Available Phase 1 browser artifacts have synthetic names/titles and loopback URLs. Both JSON manifests were searched for password/token/cookie/CSRF/key/database-password markers with no matches. Evidence-tree filenames were checked for cookie/storage-state/credential/log/SQL/dump patterns with no matches.
- The current approved disposable DB was previously verified populated and isolated. It was not queried or modified in this Git-readiness task; retain it and avoid transaction tests.
- No exhaustive content scan of repository-wide logs or private storage was performed; those areas are excluded from the actual staged set.

## Suggested commit boundaries

1. `feat(documents): unify member and admin workspace shell` — application UI/navigation files. Consider separating the login password-toggle change if the owner views it as independent.
2. `test(documents): add isolated workspace acceptance guards` — regression tests, disposable runner, seeder/config, and browser test. Keep safeguards with test tooling.
3. `docs(qa): record phase 1 acceptance and handoff` — agent/frontend guidance, current acceptance, handoff, test-isolation recovery record, and selected focused evidence. Historical reports listed above remain excluded.

No commit is authorized by this report. Review `git diff` and `git diff --cached` before any future commit.

## Exact staging commands (not executed)

The explicit-path commands below staged only the application, safety/tests, current documentation, and reviewed focused evidence. Responsive evidence and `.gitignore` were omitted. No commit was run.

```sh
# 1. Application UI/navigation/login
git add .gitignore \
  app/Http/Controllers/Member/DocumentController.php \
  public/css/ui.css public/js/pages/document-filter.js public/js/portal-nav.js \
  resources/views/auth/login.blade.php \
  resources/views/components/app-shell.blade.php resources/views/components/topbar.blade.php \
  resources/views/documents/_folder-browser.blade.php \
  resources/views/documents/_folder-nav.blade.php \
  resources/views/documents/_folder-tree-items.blade.php \
  resources/views/layouts/admin.blade.php resources/views/layouts/base.blade.php \
  resources/views/layouts/member.blade.php resources/views/member/documents.blade.php

# 2. Regression and DB safety
git add config/uim.php database/seeders/DisposableWorkspaceQaSeeder.php \
  scripts/test-documents-disposable.sh \
  tests/Feature/AuthPortalsTest.php tests/Feature/DocumentsTest.php \
  tests/Feature/FrontendConventionsTest.php tests/Feature/DocumentsWorkspaceShellTest.php \
  tests/Unit/DisposableWorkspaceQaSeederTest.php tests/Unit/DocumentsTestPreflightTest.php \
  tests/browser/workspace-phase1.mjs

# 3. Documentation
git add AGENTS.md docs/agents/frontend.md \
  UIM_DOCUMENTS_PHASE1_TEST_ISOLATION_RECOVERY_RESULTS.md \
  UIM_DOCUMENTS_WORKSPACE_PHASE1_BROWSER_FINAL_ACCEPTANCE.md \
  UIM_DOCUMENTS_WORKSPACE_PHASE1_BROWSER_QA_RESULTS.md \
  UIM_DOCUMENTS_WORKSPACE_PHASE1_FINAL_ACCEPTANCE.md \
  UIM_DOCUMENTS_WORKSPACE_PHASE1_HANDOFF.md \
  UIM_DOCUMENTS_WORKSPACE_PHASE1_RESULTS.md \
  UIM_DOCUMENTS_WORKSPACE_PHASE1_VERIFIED_ACCEPTANCE.md \
  UIM_DOCUMENTS_WORKSPACE_PHASE1_GIT_READINESS.md

# Reviewed focused evidence (present, non-ignored).
git add qa-audit/documents-workspace-phase1/final-member-isolation/member-workflow-isolation-results.json \
  qa-audit/documents-workspace-phase1/final-member-isolation/cfim-member-drafts-1440x900.png \
  qa-audit/documents-workspace-phase1/final-member-isolation/cfim-member-pending-review-1440x900.png \
  qa-audit/documents-workspace-phase1/final-member-isolation/cfim-member-approved-1440x900.png \
  qa-audit/documents-workspace-phase1/final-member-isolation/cfim-member-shared-with-us-1440x900.png

# Inspect the actual index before any commit
git status --short
git diff --cached --name-status
git diff --cached --check
git diff --cached
```

After staging, the actual index was reviewed using `git status --short`, `git diff --cached --name-status`, `git diff --cached --check`, full `git diff --cached`, and a content-level marker scan. The current staged index is exactly the three groups listed above.

## Phase 2 product decisions

Resolve these with product/committee stakeholders before Phase 2 design or implementation:

- **Properties panel:** which metadata/history appears, who may see/edit each field, and whether it is a panel, modal, or route.
- **Document item actions:** exact actions by role/status, confirmation and error states, and policy mapping.
- **Individual document sharing:** recipients, approval path, scope, expiry/revocation, audit trail, and distinction from folder grants.
- **Bulk operations:** supported operations, selection semantics, per-item authorization, partial failures, and audit behavior.
- **Drag-and-drop:** whether supported, allowed source/target scopes, same-scope constraints, keyboard alternative, and conflict feedback.
- **Personal Documents semantics:** which committee documents may be placed, who owns placement, and meaning of “My Documents” versus private personal uploads.
- **Council Shared governance:** grant authority, eligibility, expiry/revocation, context switching, and whether a folder grant only exposes the location (document policy remains independent).
- **Archived personal-folder restoration:** the current `FolderAccess::canManage` constraint is an open client decision; define authorized restorer and conflict behavior.

Also complete the handoff prerequisites: role/policy matrix, server-authoritative route/storage/audit design, complete empty/loading/error/denied and responsive/keyboard states, reviewed Phase 2 spec, and a separately approved isolated test target. Phase 2 is not implemented or authorized here.

## Final recommendation

See the final pre-commit review below. Phase 2 remains out of scope and is not authorized by this recommendation.

## Final pre-commit review — 2026-10-31

### Actual staged file inventory and commit scopes

The staged index contains exactly 35 paths, reported by `git diff --cached --name-status`:

- **Commit 1 — Application UI/navigation/login (14 paths):** `app/Http/Controllers/Member/DocumentController.php`; `public/css/ui.css`, `public/js/pages/document-filter.js`, `public/js/portal-nav.js`; `resources/views/auth/login.blade.php`, `resources/views/components/app-shell.blade.php`, `resources/views/components/topbar.blade.php`, `resources/views/documents/_folder-browser.blade.php`, `_folder-nav.blade.php`, `_folder-tree-items.blade.php`, `resources/views/layouts/admin.blade.php`, `base.blade.php`, `member.blade.php`, and `resources/views/member/documents.blade.php`.
- **Commit 2 — Regression and QA safety (9 paths):** `config/uim.php`, `database/seeders/DisposableWorkspaceQaSeeder.php`, `scripts/test-documents-disposable.sh`; feature tests `AuthPortalsTest.php`, `DocumentsTest.php`, `DocumentsWorkspaceShellTest.php`, `FrontendConventionsTest.php`; unit tests `DisposableWorkspaceQaSeederTest.php`, `DocumentsTestPreflightTest.php`; browser test `tests/browser/workspace-phase1.mjs` (10 test/safety paths total; path count includes three tools plus seven tests).
- **Commit 3 — Documentation/evidence (11 paths):** `AGENTS.md`, `docs/agents/frontend.md`, `UIM_DOCUMENTS_PHASE1_TEST_ISOLATION_RECOVERY_RESULTS.md`, `UIM_DOCUMENTS_WORKSPACE_PHASE1_BROWSER_FINAL_ACCEPTANCE.md`, `UIM_DOCUMENTS_WORKSPACE_PHASE1_HANDOFF.md`, this readiness report, the focused JSON manifest, and four focused screenshots (12 paths total).

The index count is **35**: 14 application + 10 test/safety + 11 docs/evidence. The category subtotal above should be read as 14/10/11; paths are explicitly enumerated. Suggested messages: `feat(documents): unify member and admin workspace shell`; `test(documents): add isolated workspace acceptance guards`; `docs(qa): record phase 1 acceptance and handoff`.

### Screenshot review outcome

Visually inspected all four staged PNGs: `cfim-member-drafts-1440x900.png`, `cfim-member-pending-review-1440x900.png`, `cfim-member-approved-1440x900.png`, and `cfim-member-shared-with-us-1440x900.png`. They show synthetic QA account/document labels, expected selected status tab, the expected Draft/Pending/empty Approved/shared card state, and no legacy view switcher. Filenames agree with the manifest’s tab labels. File metadata confirms PNGs; captured pixel dimensions are 1430 wide with full-page heights 1040–1225, rather than the nominal viewport embedded in filenames. The manifest timestamp is `2026-10-30T16:40:23.526Z`, HEAD matches this worktree’s reviewed base, and it records loopback URL only, no unexpected errors/failed requests, expected 404 denials separately, and allowed downloads separately. No credentials, cookies, or session-state data appear in the manifest. The manifest’s fixture counts differ slightly from the handoff’s final snapshot; treat the manifest as its own run snapshot, not a database inventory claim.

Responsive five-viewport screenshots/manifest are absent from this current worktree. They remain excluded/ignored; no force-add or ignore change was used.

### Sensitive-content scan and exclusions

Reviewed the complete tracked diff, all Phase 1 added application/test/safety files and relevant current docs, plus the full staged diff. A targeted staged text scan found no credential/token/private-key/session/cookie/storage-state markers in staged text. The only hard-coded secret-like values are obvious synthetic test fixtures (`pw123456`, `not-a-real-secret`, and similar placeholders) in tests/browser automation and are not live credentials. Seeder password arrives only through `UIM_QA_SEED_PASSWORD`; there is no literal QA credential in config/source. No unexpected debug logging, dependency changes, storage state, cookie files, DB dump, log, or temporary runner is staged. `composer.*` and `package*.json` are unchanged. Repository-wide logs/private storage were not content-scanned and are excluded.

Excluded from staging: `.gitignore` (modified but left unstaged per instruction), four historical/superseded reports, the historical/intermediate screenshot directory, the absent ignored responsive evidence, all logs, credentials, cookies/session state, DB dumps, and private storage. No other scope deviation found in the reviewed staged set.

### Index verification and final recommendation

Executed and reviewed `git status --short`, `git diff --cached --name-status`, `git diff --cached --check`, and the complete `git diff --cached`. The staged check reports two trailing-whitespace warnings on date lines in the two newly staged Markdown reports; these are Markdown hard-break spaces and are intentional formatting, not unexpected content. There are no other whitespace errors. Index consists of only the enumerated Phase 1 groups; `.gitignore` is the sole modified but unstaged tracked file. No database operations, tests, commit, push, deployment, reset, or cleanup occurred in this review.

**GO for committing the exact reviewed staged Phase 1 index, subject to the owner accepting the two Markdown hard-break warnings and final `git status`.** Do not include the unstaged `.gitignore` change or historical/ignored evidence. No commit has been executed. This GO is a Git-content/scope review, not general security/accessibility certification and not authorization for Phase 2.
