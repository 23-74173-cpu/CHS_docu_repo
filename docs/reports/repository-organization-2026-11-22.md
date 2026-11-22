# Repository organization — 22 November 2026

## Scope and root inventory

Root regular files: **78 → 44**; tracked root files: **73 → 39**.
Thirty-four clean tracked documents were relocated with `git mv`, into existing
directories only. No source, configuration entry point, runtime directory, test,
historical evidence, branch or commit was deleted. No commit or push was made.

Before moving, exact filename searches covered application/configuration code,
scripts, tests, CI workflows, Docker and deployment files, including untracked
nonignored source. No code/configuration reference to the moved filenames was found.
Only documentation references needed updates. Dated prose may retain original
filenames as historical context; this manifest maps their current locations.

## Retained root files and organization

| Classification | Disposition |
|---|---|
| Laravel/application/build files | Keep `artisan`, Composer/npm manifests and locks, Vite/PHPUnit/PHPStan configs, Dockerfiles, Compose, Procfile, Railway and editor/tool configs at root |
| Runtime/source directories | Keep `app`, `bootstrap`, `config`, `database`, `public`, `resources`, `routes`, `storage`, `tests`, `vendor`, `node_modules` and deployment/script directories unchanged |
| Active navigation/handoffs | Keep `README.md`, `AGENTS.md`, `CLAUDE.md`, `CURRENT_CHECKPOINT.md` and existing root planning notes |
| Architecture/Hostinger/H5 documents | Keep current `docs/` paths; provide logical navigation rather than cosmetic folder churn |
| Manuscripts and prior QA summaries | Move to existing report/audit/archive/demo/integration locations below |
| HTML prototypes/assets | Retain: relative assets and consumers need a separate relocation review |
| Local/generated/potentially sensitive artifacts | Preserve in place; ignore only narrow local/generated patterns; review before publication |

Navigation: [documentation index](../README.md), [project README](../../README.md),
[Hostinger plan](../HOSTINGER_IMPLEMENTATION_PLAN.md).

## Relocation manifest

Every source below was previously at repository root. Destination directory plus
the unchanged filename identifies its new path.

### `docs/reports/` — 16 implementation/QA reports

- [CHS-UIM-CODEBASE-ANALYSIS.md](CHS-UIM-CODEBASE-ANALYSIS.md)
- [PHASE8_IMPLEMENTATION_RESULTS.md](PHASE8_IMPLEMENTATION_RESULTS.md)
- [UIM_DISPOSABLE_MYSQL_SETUP_RESULTS.md](UIM_DISPOSABLE_MYSQL_SETUP_RESULTS.md)
- [UIM_DOCUMENTS_FINAL_BACKEND_ACCEPTANCE_RESULTS.md](UIM_DOCUMENTS_FINAL_BACKEND_ACCEPTANCE_RESULTS.md)
- [UIM_DOCUMENTS_FOLDER_INTEGRITY_FINAL_RESULTS.md](UIM_DOCUMENTS_FOLDER_INTEGRITY_FINAL_RESULTS.md)
- [UIM_DOCUMENTS_MIGRATION_RELEASE_SAFETY_RESULTS.md](UIM_DOCUMENTS_MIGRATION_RELEASE_SAFETY_RESULTS.md)
- [UIM_DOCUMENTS_PHASE1_TEST_ISOLATION_RECOVERY_RESULTS.md](UIM_DOCUMENTS_PHASE1_TEST_ISOLATION_RECOVERY_RESULTS.md)
- [UIM_DOCUMENTS_PHASE2_QA_ENVIRONMENT_READINESS.md](UIM_DOCUMENTS_PHASE2_QA_ENVIRONMENT_READINESS.md)
- [UIM_DOCUMENTS_PRE_REDESIGN_STABILIZATION_RESULTS.md](UIM_DOCUMENTS_PRE_REDESIGN_STABILIZATION_RESULTS.md)
- [UIM_DOCUMENTS_STABILIZATION_VERIFICATION_RESULTS.md](UIM_DOCUMENTS_STABILIZATION_VERIFICATION_RESULTS.md)
- [UIM_DOCUMENTS_WORKSPACE_PHASE1_BROWSER_FINAL_ACCEPTANCE.md](UIM_DOCUMENTS_WORKSPACE_PHASE1_BROWSER_FINAL_ACCEPTANCE.md)
- [UIM_DOCUMENTS_WORKSPACE_PHASE1_GIT_READINESS.md](UIM_DOCUMENTS_WORKSPACE_PHASE1_GIT_READINESS.md)
- [UIM_DOCUMENTS_WORKSPACE_PHASE1_HANDOFF.md](UIM_DOCUMENTS_WORKSPACE_PHASE1_HANDOFF.md)
- [UIM_DOCUMENTS_WORKSPACE_PHASE2_HANDOFF.md](UIM_DOCUMENTS_WORKSPACE_PHASE2_HANDOFF.md)
- [UIM_DOCUMENTS_WORKSPACE_PHASE2_QA_REPORT.md](UIM_DOCUMENTS_WORKSPACE_PHASE2_QA_REPORT.md)
- [UIM_PERSONAL_FOLDER_MIGRATION_REMEDIATION_RESULTS.md](UIM_PERSONAL_FOLDER_MIGRATION_REMEDIATION_RESULTS.md)

### `docs/archive/historical-docs/` — 12 historical briefs/manuscripts

- [OPENCODE_UIM_DOCUMENTS_FULL_REDESIGN_V2.md](../archive/historical-docs/OPENCODE_UIM_DOCUMENTS_FULL_REDESIGN_V2.md)
- [OPENCODE_UIM_DOCUMENTS_WORKSPACE_IMPLEMENTATION.md](../archive/historical-docs/OPENCODE_UIM_DOCUMENTS_WORKSPACE_IMPLEMENTATION.md)
- [OPENCODE_UIM_EXTRAVAGANT_LANDING_PAGE_CHALLENGE.md](../archive/historical-docs/OPENCODE_UIM_EXTRAVAGANT_LANDING_PAGE_CHALLENGE.md)
- [OPENCODE_UIM_PHASE8_B4_SECURITY_COMPLETION.md](../archive/historical-docs/OPENCODE_UIM_PHASE8_B4_SECURITY_COMPLETION.md)
- [OPENCODE_UIM_PHASE8_COMPLETION_PLAYBOOK.md](../archive/historical-docs/OPENCODE_UIM_PHASE8_COMPLETION_PLAYBOOK.md)
- [OPENCODE_UIM_THREE_SELECTED_REWORKS.md](../archive/historical-docs/OPENCODE_UIM_THREE_SELECTED_REWORKS.md)
- [OPENCODE_UIM_V26_IMPLEMENTATION_PROMPT.md](../archive/historical-docs/OPENCODE_UIM_V26_IMPLEMENTATION_PROMPT.md)
- [UIM_FULL_UIUX_AUDIT_AND_PROTOTYPE_PLAN.txt](../archive/historical-docs/UIM_FULL_UIUX_AUDIT_AND_PROTOTYPE_PLAN.txt)
- [UIM_MASTER_SECURITY_PRODUCTION_READINESS_AUDIT_OPENCODE.md](../archive/historical-docs/UIM_MASTER_SECURITY_PRODUCTION_READINESS_AUDIT_OPENCODE.md)
- [UIM_OPENCODE_COMPLETE_REMAINING_WORK_MASTER.md](../archive/historical-docs/UIM_OPENCODE_COMPLETE_REMAINING_WORK_MASTER.md)
- [UIM_OPENCODE_OVERNIGHT_PHASE7_GATE_PHASE8_UIUX.md](../archive/historical-docs/UIM_OPENCODE_OVERNIGHT_PHASE7_GATE_PHASE8_UIUX.md)
- [UIM_REDESIGN_PROTOTYPE_REVIEW.txt](../archive/historical-docs/UIM_REDESIGN_PROTOTYPE_REVIEW.txt)

### `docs/ux-audit/` — four audits/reviews

- [AI-DESIGN-AUDIT.md](../ux-audit/AI-DESIGN-AUDIT.md)
- [UIM_LANDING_CONCEPTS_REVIEW.md](../ux-audit/UIM_LANDING_CONCEPTS_REVIEW.md)
- [UIM_UIUX_CONFIRMATION_LOADING_AUDIT.md](../ux-audit/UIM_UIUX_CONFIRMATION_LOADING_AUDIT.md)
- [UIM_UIUX_CONFIRMATION_LOADING_AUDIT_UPDATED.md](../ux-audit/UIM_UIUX_CONFIRMATION_LOADING_AUDIT_UPDATED.md)

### Topic-specific guides

- `DEMO_WALKTHROUGH.md` → [docs/demo/DEMO_WALKTHROUGH.md](../demo/DEMO_WALKTHROUGH.md)
- `LOCALHOST_GOOGLE_FORMS_SETUP.md` → [docs/integrations/google-forms/LOCALHOST_GOOGLE_FORMS_SETUP.md](../integrations/google-forms/LOCALHOST_GOOGLE_FORMS_SETUP.md)

## References, ignores and owner-review items

- Rebase moved documents' local links, current navigation and AGENTS references;
  retain existing archived copies rather than overwriting them. No script/test/CI/
  Docker/Hostinger source reference required changing.
- `.gitignore` adds root-only local environment/database-export patterns with an
  explicit public-template exception, plus untracked generated Graphify output.
  Do not ignore all QA, docs, images or SQL source directories.
- Sixteen same-name archive pairs, `AGENTS.md.bak`, paired original/updated confirmation
  audits, duplicated `phase7-docs` material and `docs/uim-autonomous-execution.zip`
  need owner review before deduplication. Nothing was removed or untracked.
- Tracked `.mcp.json`, `.npmrc`, `docs/QA_TEST_ACCOUNTS.md`, the corresponding
  `phase7-docs/QA_TEST_ACCOUNTS.md` and archived Phase 7 copy, and 96
  screenshots need private publication/privacy review. These are **potentially
  sensitive**, not confirmed secret findings; their contents were not opened for
  this cleanup. No raw secrets, credentials, environment files or private runtime
  evidence were read or reproduced. The scoped public-document pattern scan had
  no secret-pattern hits; it is not a repository-wide security certification.
- Existing unavailable preview images/JSON and unrelated archived relative links
  remain known historical gaps. Preserve their intended destinations; do not
  generate substitute evidence or claim those links were verified live.

## Verification and next commit

Focused validation: **272 local links checked, 54 links rebased/repaired, zero new
broken links**. Nine pre-existing missing targets remain in the checked documents
(seven unavailable preview artifacts and two unrelated archived links). Historical
files outside the affected reference set were not broadly audited.
Native ignore checks passed 11 cases; no additional tracked file became ignored.
Staged and unstaged `git diff --check` passed. All 12 recorded H5 source files and
four H5 reports remain byte-identical; existing dirty work and other worktrees are
preserved. Executable syntax checks are unnecessary: no executable file changed.
No application behavior, permissions, migration, schema, dependency, H5 source or
accepted H5 report is changed. No Docker, database, browser or deployment operation.

Recommended next commit: `docs(repo): organize root documentation and navigation`.
`git mv` stages renames; reference/README edits remain reviewable separately. Stage
only cleanup hunks together after reviewing the manifest; retain unrelated dirty work.
