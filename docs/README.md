# Documentation index

Start with [project status](PROJECT_STATUS.md) and [contributor/agent rules](../AGENTS.md).
H5 named automated acceptance is closed; **H6 Hostinger staging is next and separately
gated. Production remains NO-GO.** Historical passes never authorize a new live run.

Unless explicitly stated otherwise, command examples and backticked repository paths
are relative to the repository root, not the directory containing a moved document.

## Architecture and development

- [Architecture](ARCHITECTURE.md): application surfaces, data flow and storage.
- [Domain/workflow reference](GUEST_REQUEST_WORKFLOW.md).
- [Frontend conventions](FRONTEND-CONVENTIONS.md) and [frontend guide](agents/frontend.md).
- [Directory/behavior guide](agents/directory-and-behavior.md).
- [Phase 8 implementation history](reports/PHASE8_IMPLEMENTATION_RESULTS.md).
- Active handoffs remain [at the root](../CURRENT_CHECKPOINT.md); root planning files
  and the existing `docs_dev/` workspace were retained rather than merged or overwritten.

## Testing and acceptance

- [QA commands and safety boundaries](agents/qa-and-commands.md).
- [H5 authenticated acceptance](h5-authenticated-uat-results.md): 18 PASS / 0 FAIL.
- [MariaDB batch acceptance](h5-simple-mariadb-qa.md): 59 tests / 379 assertions PASS.
- [H5 Git closeout](h5-git-closeout.md): source identity and retained evidence references.
- [Manual QA checklist](qa/UIM-COMPREHENSIVE-MANUAL-QA-CHECKLIST.md).
- [Manual test cases](testing/UIM_COMPLETE_MANUAL_TEST_CASES.md).
- [Demo walkthrough](demo/DEMO_WALKTHROUGH.md): local-only instructions, not permission to seed.

## Deployment and operations

- [Hostinger implementation plan](HOSTINGER_IMPLEMENTATION_PLAN.md).
- [Hostinger account checklist](H1-HOSTINGER-ACCOUNT-CHECKLIST.md).
- [E2 transition history](E2_HOSTINGER_TRANSITION_REPORT.md).
- [Operations](OPERATIONS.md) and [backup/recovery reference](hosting/UIM_BACKUP_AND_DISASTER_RECOVERY.md).
- [Legacy container deployment reference](DEPLOYMENT.md): not the current Hostinger release procedure.
- [Google Forms integration](integrations/google-forms/README.md) and
  [local setup](integrations/google-forms/LOCALHOST_GOOGLE_FORMS_SETUP.md).

## Where documents belong

| Existing location | Contents |
|---|---|
| `docs/` | Stable entry points and current plans whose paths already have consumers |
| `docs/agents/` | Focused contributor/agent guidance |
| `docs/reports/` | Implementation reports, dated QA summaries and relocation records |
| `docs/qa/`, `docs/testing/` | QA checklists and manual test specifications |
| `docs/ux-audit/` | Design/a11y audits and prototype reviews |
| `docs/hosting/` | Operational and recovery references; check target/version before execution |
| `docs/integrations/`, `docs/demo/` | Integration and local demonstration guides |
| `docs/archive/` | Historical prompts/reports; preserve scope, dates and limitations |

The [relocation manifest](reports/repository-organization-2026-11-22.md) maps all moved
root documents. Dated prose may retain original filenames; use the manifest for the
current location. Existing archive copies are preserved, not automatically deduplicated.
Old screenshot/preview links may refer to unavailable generated evidence. Do not
recreate it, replace it with fresh results, or treat historical prompts as active tasks.
