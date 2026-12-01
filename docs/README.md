# Documentation index

Start with [project status](PROJECT_STATUS.md) and [contributor/agent rules](../AGENTS.md).
H5 named automated acceptance is closed; **H6 Hostinger staging is next and separately
gated. Production remains NO-GO.** Historical passes never authorize a new live run.

Unless explicitly stated otherwise, command examples and backticked repository paths
are relative to the repository root, not the directory containing a moved document.

## Current completion assessment

- **Authoritative current checklist:** [Release readiness checklist](RELEASE_READINESS_CHECKLIST.md).
- **Detailed feature appendix:** [Functional completion matrix](FUNCTIONAL_COMPLETION_MATRIX.md) (124 feature IDs).
- [Latest acceptance evidence](FINAL_RUNTIME_ACCEPTANCE_REPORT.md) and [unresolved H0 triage](H0_FAILURE_TRIAGE.md).
- [QA execution boundaries](QA_AUTHORIZATION_REQUEST.md); this request is not itself authorization.
- Dated functional reports, blockers, checkpoints, audits and roadmaps are retained as supporting/historical evidence; do not treat them as parallel current checklists.
- Current verdict and open blockers are maintained only in the authoritative release checklist; see the dated runtime report for evidence details.

## Architecture and development

- [Email implementation record](EMAIL_NOTIFICATION_IMPLEMENTATION.md) is the current
  member-email behavior. The audit, architecture proposal and roadmap are retained as
  dated evidence, not competing implementation specifications. Production delivery
  remains separately gated. [Legacy guest retirement](LEGACY_GUEST_FUNCTIONALITY_AUDIT.md)
  remains a staged proposal; preserve historical obligations.
- [Account recovery](ACCOUNT_RECOVERY.md) and [council leadership handover](COUNCIL_LEADERSHIP_HANDOVER.md): current controls, local implementation boundaries, and remaining acceptance gates.
- [Architecture](ARCHITECTURE.md): application surfaces, data flow and storage.
- [Legacy guest record/workflow reference](GUEST_REQUEST_WORKFLOW.md) (retention and existing obligations only).
- [Frontend conventions](FRONTEND-CONVENTIONS.md) and [frontend guide](agents/frontend.md).
- [Directory/behavior guide](agents/directory-and-behavior.md).
- [Phase 8 implementation history](reports/PHASE8_IMPLEMENTATION_RESULTS.md).
- Active handoffs remain [at the root](../CURRENT_CHECKPOINT.md); root planning files
  and the existing `docs_dev/` workspace were retained rather than merged or overwritten.

## Testing and acceptance

- [QA commands and safety boundaries](agents/qa-and-commands.md).
- Supported entry points: `composer test` (guarded Unit/Feature runner) and
  `npm run test:browser` (offline/source/synthetic browser checks). Live app-booting
  browser suites require `scripts/qa/test-browser.sh` and an already-prepared target;
  direct legacy database/browser runners refuse.
- Latest local regression: 51 pure PHPUnit tests / 271 assertions and 667/667 offline
  Node checks pass. This does not accept DB-backed Feature, authenticated browser, or
  queue-worker behavior.
- [H5 authenticated acceptance](h5-authenticated-uat-results.md): 18 PASS / 0 FAIL.
- [MariaDB batch acceptance](h5-simple-mariadb-qa.md): 59 tests / 379 assertions PASS.
- [H5 Git closeout](h5-git-closeout.md): source identity and retained evidence references.
- [Manual QA checklist](qa/UIM-COMPREHENSIVE-MANUAL-QA-CHECKLIST.md).
- [Manual test cases](testing/UIM_COMPLETE_MANUAL_TEST_CASES.md).
- [Demo walkthrough](demo/DEMO_WALKTHROUGH.md): local-only instructions, not permission to seed.

## Deployment and operations

- [Hostinger implementation plan](HOSTINGER_IMPLEMENTATION_PLAN.md).
- [Hostinger account checklist](H1-HOSTINGER-ACCOUNT-CHECKLIST.md).
- [E2 transition history](E2_HOSTINGER_TRANSITION_REPORT.md) (historical evidence).
- [Operations](OPERATIONS.md) and [backup/recovery reference](hosting/UIM_BACKUP_AND_DISASTER_RECOVERY.md).
- [Legacy VPS/container/Railway deployment reference](DEPLOYMENT.md): not the Hostinger profile or deployment procedure.
- `RELEASE_READINESS_CHECKLIST.md` is the authoritative three-gate checklist; dated H0–H7 reports and evidence are retained as history, not parallel current checklists.
- [Legacy Google Forms/HMAC integration](integrations/google-forms/README.md) (intake closed by default; sender retirement pending) and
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
