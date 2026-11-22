# CURRENT_CHECKPOINT — H0 Source Reconciliation

## H5 closeout / Git reconciliation — 22 November 2026

Named H5 automated acceptance CLOSED: U01–U18 18 PASS / 0 FAIL; selected MariaDB
batch 59 tests / 379 assertions PASS. Final evidence remains outside Git at
`/tmp/opencode/h5-uat-contpijjatx0`. Current/intended release branch: `main`, a
descendant of preserved H0 checkpoint `7da2f63`; other worktrees remain untouched.
Only reviewed H5 source/harness/tests and closeout docs are selected for commit;
unrelated UI, experimental QA, generated graphs and private evidence stay separate.
Live origin lookup timed out; cached tracking alone does not prove remote freshness.
See `docs/h5-git-closeout.md` for ancestry, exclusions and conditional push command.
No source changed during reconciliation; no acceptance rerun, push or deployment.
H6 staging is next and separately gated; production remains NO-GO.

## Active task — bounded H4 Batch E verification (21 November)

- Finished the prior Batch E offline run (34/36). Both failing files were caused by
  fixture/harness defects, not application regressions: the help renderer lacked
  Blade loop state and still used the superseded `<details>` interaction/heading;
  `results-panel.mjs` still expected the retired roster table.
- Scoped axe also exposed one real defect: the help topic grid used `role="list"`
  with button children. It is now `role="group"`.
- Complete offline Batch E suite now passes 36/36 (previously 34/36). Affected source
  guards pass 10/10; PHP/JS syntax, `git diff --check` and `npm run build` pass with
  the existing optional `fontaine` warning.
- The three live UAT fixtures now use the established `.roster-directory-card`
  contract instead of `.roster-table`; they were not executed without the authorized
  UAT database/session.
- H5, manual AT, authenticated rendering, Batch D runner, database, push and deploy
  remain pending. Disposition: [docs/h4-batch-e-disposition.md](docs/h4-batch-e-disposition.md).

## Active task — bounded H4 Batch D permission-sensitive usability (21 November)

- Retained existing authorized document/version/sharing, request workflow,
  dashboard-responsibility and notification-state owners.
- Added explicit folder-versus-document access and unsupported-preview guidance,
  plus authoritative pending duration on pending request cards.
- Source, responsive card/modal, Blade syntax and asset-build checks pass. Authenticated
  permission matrices, real archived/revoked data, manual AT and H5 acceptance remain
  pending. The security/QA Batch D runner remains unarmed; Batch E is not started.
- Disposition: [docs/h4-batch-d-disposition.md](docs/h4-batch-d-disposition.md).

## Active task — bounded H4 Batch C interactive usability (21 November)

- Existing A/B owners were retained for async filters, loading/retry/stale-response
  handling, tabs, modal round trips, safe validation recovery and offline guidance.
- Added only non-sensitive portal history-state scroll restoration for Back/Forward;
  new portal pushes intentionally reset to the top.
- Synthetic navigation, recovery, lifecycle and responsive fixtures remain the only
  evidence. Authenticated rendering, manual AT/device checks and H5 acceptance remain
  pending. Batch D, schema, push and deploy remain unapproved.
- Disposition: [docs/h4-batch-c-disposition.md](docs/h4-batch-c-disposition.md).

## Active task — bounded H4 A/B integration corrections (21 November)

### H4 frontend baseline review

- Confirmed the latest Member Accounts and Council Roster card-only directories,
  plus compact mobile / table desktop Administrator Access presentation.
- Verified direct responsive layout, multi-assignment, source and asset-build checks.
- Corrected the New Member create title-size regression to 30px. The document-request
  metadata failure was caused by the more-specific generic modal body-text rule
  overriding the intended 17px value; the CSS and superseded fixture assumptions are
  corrected. The modal fixture now passes at 1440/768/390/320px. Authenticated
  rendering, manual AT and H5 acceptance remain pending.
- No Batch C/D implementation, backend behavior, database operation, push or deploy.

## Active task — bounded expanded H4 Batch A review / Batch B (21 November)

- Corrected overstated assistance/print/handover/Caps Lock claims; retained the
  existing watermark, dashboard parity and unrelated working-tree artifacts.
- Shared help dialog contains member/admin/executive guides, glossary and a printable
  handover/transition checklist. Branded contextual loaders and reusable form,
  Caps Lock, clipboard, expiry, full-filename and print conveniences are implemented.
- Exact capability scope, fresh verification, failure history and limitations:
  [docs/H4-BATCH-AB-DISPOSITION.md](docs/H4-BATCH-AB-DISPOSITION.md).
- No recovery expansion or backend policy/workflow/storage/session change. No
  authenticated H5, manual AT acceptance, DB operation, C–E work, push or deploy.
- The owner separately authorized a selective local A/B checkpoint. Include only
  this task's application/tests/docs; leave prior dashboard parity and other work unstaged.
- Next: owner source/presentation review; independently authorize H5 rendering and
  real mobile/AT/printing acceptance. C/D dependencies remain deferred, not approved.

## Active task — final H4 usability audit (21 November 2026)

### Targeted acceptance refinements (U01–U05 accepted)

- Scope: resolve U06 via the existing shared inert/modal stack; extend scroll guidance only to bounded workload help, workflow previews and desktop Files. Preserve completed findings; no comprehensive re-audit or DB/HTTP/H5 work.
- Plan: [done] scoped owner/placement review (graph unavailable again); [done] targeted failing fixtures and implementation; [done] browser/accessibility fixtures + external/no-dotenv asset build; [done] final syntax/report/status review and scoped commit (`fix(ui): share sheet isolation and refine scroll placement`; see Git history). Not pushed or deployed.
- Use one shared overlay stack, including externally styled sheets. Preserve its original inert snapshots and scroll lock under stacked dialogs; no second global inert manager.
- Fresh passes: new U06 shared-stack/production-CSS fixture + scoped axe; bounded Files/preview/help fixture + scoped axe; 2 placement/ownership source guards; affected shared scroll/40-layout modal regressions only. External build `/tmp/opencode/h4-targeted-build` PASS (existing optional fontaine warning). No accepted findings re-audited, DB/app HTTP, H5, push or deploy.
- Remaining H5: manual NVDA/VoiceOver, authenticated partial navigation/role rendering, real touch/keyboard/zoom, Files menus/pagination clearance and PDF-browser behavior. See consolidated audit for exact limits.

### Dashboard screenshot follow-up

- Workload explanations moved into the existing info-popover owner; other cards keep their approved inline guidance.
- Admin attention KPI tiles use 3 columns on ordinary desktops, 5 only at 1500px+, 2 below 1001px and 1 through 360px; phone labels span below icon/value instead of being squeezed beside them.
- Dashboard operational audit trail now has six-entry server pages, stable timestamp/source/id ordering, `activity_page`, preserved query filters and an audit-card anchor. Existing executive personal-request scope/admin committee-request + document-event scopes retained; security audit ledger is not exposed.
- Verification PASS: offline SQL compilation/pagination metadata (3 tests / 23 assertions, PDO hard-refusal), 12 source guards, nine-width zero-network layout/info interaction, existing 14-layout workspace fixture, Pint and Blade compilation. Real MariaDB/query/hydration and authenticated page-through acceptance remain NOT EXECUTED; no app/DB/HTTP operations occurred.

- Scope: shared-component-first source audit; bounded frontend fixes and reusable scroll discovery; consolidated report in `docs/H4-USABILITY-AUDIT.md`; reviewed task-only commit.
- Current worktree/branch: `/home/joed/docu_repo`, `main` (historical H0 worktree metadata below is not this task's branch).
- Preserve existing untracked task brief, `docs/presentation/`, and graph output. No DB/app HTTP, H5 acceptance, infrastructure, push or deploy.
- Plan: [done] inspect current shared owners and representative role views; [done] test-first scroll guidance / confirmed fixes; [done] zero-network interaction and responsive checks + external/no-dotenv build; [done] report/status, diff review and task-only commit (`feat(ui): refine H4 usability and accessible scroll discovery`; see Git history). Not pushed or deployed.
- Design: preserve current typography/palette/modal geometry; in-flow 44px labeled chevron rail outside the scroller, short one-shot motion, reduced-motion support. No blanket page indicators or new dependencies.
- Evidence limitation: required graph query attempted; `graphify-analysis/graphify-out/graph.json` absent. Use scoped source inspection; do not regenerate.
- Implemented: shared modal scroll rail with lifecycle teardown; mobile filter focus entry/Tab wrap; restored Documents pagination; native upload-input focus outline; named close control for dormant public request overlay (no new opener).
- Fresh passes: seven-width scroll interactions + scoped axe; filter keyboard; public-close keyboard; ten-family/40-layout mobile sheets with guidance; contact lifecycle/visual; mobile analytics/filter sheet; 38 focused source checks. Production build PASS via `/tmp/opencode/h4-audit.vite.config.mjs` (external output, no project dotenv); existing optional fontaine warning only. Pint PASS.
- Test history: initial scroll/filter/public-close/pagination regressions failed as expected before implementation. Extended axe run initially needed explicit `browser.newContext()`; fixture corrected and rerun PASS. No live check attempted.
- Deferred: filter-sheet assistive-technology background isolation needs cross-overlay ownership review and manual AT acceptance; authenticated/multi-page runtime, full contrast, 200% zoom and H5 remain NOT EXECUTED. See the single report/register for exact coverage.
- Earlier H0 checkpoint below is historical and preserved.

**Date:** 20 November 2026  
**Worktree:** /home/joed/docu_repo_hostinger  
**Branch:** integration/hostinger-h0-20261120  
**Anchor:** b80c5df64e55a0295b709b87a9d15a2ce4131243 (`docu_repo_main` dev/continue)  
**Status:** Committing reconciled H0 baseline; not pushed or deployed.

## Origin state

- `docu_repo_main` (`dev/continue`, HEAD b80c5df): 13 tracked modifications + 7 untracked — E2 owner helper recovery source (QA scripts, unit tests, source guards).
- `docu_repo` (`ui/request-workspace-batch`, HEAD 2604112): 27 tracked modifications + ~77 untracked — UI batch, Hostinger documentation, docs cleanup archive. Most UI commits are patch-equivalent to main and are not blindly merged (per E2 report reconciliation note).
- Integration branch already existed at b80c5df (clean anchor). E2 recovery source applied as working-tree changes; authoritative docs copied in.

## Changes integrated into H0 baseline

1. **E2 recovery source** (preserved, not re-executed): scripts/qa Batch D owner helper + head-append/bootstrap/run/state/witness CLI, Unit tests (Qa3316BatchDStateTest, batch_d_owner_helper_test), browser source guards (owner-helper-source, runner-source, a1-preflight-source). Finalized as `failed-revoked` under E2-RECOVERY-C01-20261120-01; not retried.
2. **Authoritative documentation** (new, committed): docs/PROJECT_STATUS.md, docs/HOSTINGER_IMPLEMENTATION_PLAN.md, docs/E2_HOSTINGER_TRANSITION_REPORT.md, docs/H1-HOSTINGER-ACCOUNT-CHECKLIST.md.
3. **Documentation cleanup archive** (moved, preserved): docs/archive/{oracle-vps,hosting,stale-results,historical-docs}.
4. **AGENTS.md**: updated to reference PROJECT_STATUS.md/H1 checklist/H0 anchor; archives excluded from routine agent context loading.

## Not integrated (avoid blind merge / duplicates)
- UI batch UI improvement commits already patch-equivalent in main (per E2 report). Not re-merged.
- Generated graph/landing-preview assets — excluded.
- Private QA evidence — excluded.

## Next after commit
- Update PROJECT_STATUS.md H0 status to "reconciled, uncommitted".
- Run targeted offline regression checks.
- H1 account verification remains pending and does not block H0.
