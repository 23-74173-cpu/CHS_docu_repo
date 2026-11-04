# V26 execution record

## Superseding visual fidelity correction
- The user explicitly approved replacing the old one-row/mobile-hidden-icon KPI
  contract with V26 connected responsive grids. Documents remains deferred.
- New `public/css/v26.css` loads last, after legacy inline CSS, with filemtime
  versioning and explicit portal scope. Earlier changes had not matched anatomy.
- Reference/application comparisons: 434 selected rendered properties matched at
  seven widths; no final mismatches/page errors. Paired captures and full scope:
  `v26-visual-fidelity-report.md`.
- Broader Adviser/CFIM Member read-only review: 126 role/route/width combinations;
  no page errors after correcting the new committee dialog's inline Blade directive.
- Checked metric help keyboard opening/Escape/focus/bounds, sidebar drawer/rail,
  analytics panel and request card/table exclusivity. Original workflow/data gates
  and all other regression assertions remain.
- Added source guards for last-loaded/versioned/excluded CSS, connected grids/tabs,
  separate member columns and native-runtime committee details. Updated docs to
  reflect the explicit replacement visual contract, not the historical one-row rule.
- No database resets/tests/migrations/seeds, content-changing submits, dependency
  installs, commits, pushes or deployment. Prior evidence below is historical.

## Subsequent user correction: Documents deferred
- Reversed only this session's Documents options relocation/runtime additions,
  tile/menu changes and retry styling. Retained all pre-existing Documents work.
- V26 shared styles/palette now explicitly exclude the Documents workspace shell;
  original workspace branding, toolbar, dialogs and geometry remain.
- Updated the source-contract test and current guide to enforce this exclusion.
- Other V26 changes remain. No database reset, migration, commit or deployment.
- Rollback checks: six source-contract tests passed, document-filter.js syntax
  check passed, and `git diff --check` passed. No browser/build/database test rerun.

## Inspection
- Read root prompt and V26 prototype, current Phase 8 handoff, client correction
  report and frontend guide. Queried existing graph without regenerating it.
- Starting worktree contains extensive dirty/untracked work. No reset/revert.
- Existing server at `http://127.0.0.1:8000` responds to login; no server started.
- Local demo login/session-only writes separately approved by the user.
- No database-backed tests, reset, migration, seed, commit, push or deployment.

Batch results and final filter matrix will be recorded as they are verified.

## Controlled batches
- A final initial matrix: 21 checks, zero assertion failures/page exceptions.
  Navbar filter close/Escape/focus, bounded overflow, heading and logo contract.
- B initial matrix: 35 checks, zero assertion failures/page exceptions.
- C initial matrix: 35 checks, zero assertion failures/page exceptions.
- D initial matrix: 14 checks, zero assertion failures/page exceptions.
- Adviser + CFIM Member Documents interactions: 14 role/width combinations,
  zero page exceptions; one navbar menu, no workspace duplicate, viewport bounds,
  icon size, close/focus, Escape and type query updates. Mobile Locations dismissed.
- Native access disclosure exposed existing Save scope controls without submission.
  Member Project Head position selection changed the GET query successfully.
- Captures are private ephemeral files under `/tmp/opencode/v26-*`.
  Full-page captures distorted the sticky rail during capture; switched to viewport
  screenshots and confirmed the normal 232px rail in DOM and viewport evidence.
- Source contract tests: initial 3 pass/3 fail, then 6 pass/0 fail. These are static
  contracts, not database or full behavioral proof.

## Final checkpoint
- Repeated A/B/C/D matrices after shared styling: 105 route/width combinations,
  zero final assertion failures/page exceptions. D repeated once more after final
  tile/hover polish: 14/14. Counts are unique per named matrix, not cumulative runs.
- Dialog harness: seven width groups for member creation open/cancel, logout
  cancellation, folder overview and file tabs; four list toggles. Final pass had
  no page exceptions. Initial harness selectors assumed folder summaries and
  counted hidden chart grids; corrected harness, not application behavior.
- Final Adviser/Member interaction pass: 14 Documents role/width combinations,
  zero page exceptions. Fresh member profile viewport capture inspected.
- Folder Retry button previously remained visible despite its hidden attribute
  because button display styling won; added a narrowly scoped hidden safeguard.
- Six source tests passed; nine Blade compile/PHP syntax checks passed; three JS
  syntax checks passed; scoped Pint check passed; `git diff --check` passed.
- Final `npm run build` exited 0, with existing optional fontaine warning only.
- Final status adds only intended V26 source/docs/test paths beyond the initial
  dirty inventory; unrelated backend/routes/tests remain untouched by this task.
- No guarded PHPUnit/reset, migration, seed, dependency installation, commit,
  push or deployment. Full limits/filter matrix: `v26-implementation-report.md`.
