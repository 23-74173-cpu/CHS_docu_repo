# CHS SC · UIM — Authoritative Project Status

**22 November 2026 — H5 named automated acceptance CLOSED:** U01–U18 **18 PASS /
0 FAIL**; selected MariaDB batch **59 tests / 379 assertions PASS**. Final retained
evidence: `/tmp/opencode/h5-uat-contpijjatx0`; see [H5 results](h5-authenticated-uat-results.md).
Current release line is `main`, descending from the H0 integration checkpoint;
[Git closeout](h5-git-closeout.md) records the preserved worktree differences.
H6 Hostinger staging is next, separately authorized. Manual/device/provider/host
operations and release approval remain open; **production remains NO-GO**.
Older baseline and H5-pending entries below are dated history, not current status.

**Assessment date:** 21 November 2026 (bounded H4 usability audit; H5 acceptance still pending)

**H4 Batch E final offline verification (21 November 2026):** Completed the full
offline Batch E suite: **36/36 PASS** (previously 34/36). Both failures were fixture
defects rather than application regressions: the help renderer lacked Blade loop
state and retained the superseded `<details>` interaction/heading; the results-panel
fixture still expected the retired roster table. Scoped axe also found a real `aria-required-children` defect in the help topic grid, now `role="group"`. The three
live UAT fixtures now use the established `.roster-directory-card` contract instead
of `.roster-table`; they were not executed without the authorized UAT database and
session. `npm run build`, PHP/JS syntax and `git diff --check` pass. See
[`h4-batch-e-disposition.md`](h4-batch-e-disposition.md). No H5, database, push or
deploy work was performed.

**H4 Batch D permission-sensitive baseline (21 November 2026):** Existing authorized
document/version/sharing, request responsibility, dashboard scope and notification
state presentation was retained. Added only explicit folder-versus-document access
and unsupported-preview guidance plus authoritative pending duration on request cards.
The disposition is recorded in [`h4-batch-d-disposition.md`](h4-batch-d-disposition.md).
Authenticated permission rendering and manual AT remain unverified; no security Batch
D runner, Batch E, H5, database, push or deploy work was performed.

**H4 Batch C interactive baseline (21 November 2026):** Confirmed existing search,
filter, pagination, tab, loading, retry, stale-response, reduced-motion and safe form
recovery owners. Added only portal history-state scroll restoration for Back/Forward;
new-page navigation still starts at the top. The Batch C disposition is recorded in
[`h4-batch-c-disposition.md`](h4-batch-c-disposition.md). Authenticated/manual H5
acceptance remains pending; no Batch D, database, push or deploy work was performed.

**H4 frontend baseline review (21 November 2026):** Member Accounts and Council
Roster now use card-only responsive directories; Administrator Access uses compact
mobile identity cards and a balanced desktop table. The New Member create title was
raised to the verified 30px reference size. Direct member/roster layout, assignment,
source and build checks pass. The document-request metadata regression was traced to
the generic modal body-text rule overriding the intended 17px metadata value; the
specific override and superseded fixture assumptions are now corrected. The full
modal fixture passes at 1440/768/390/320px. No Batch C work, backend change, push or
deploy was performed.

**Expanded H4 Batch A/B follow-up:** Original audit claims overstated help, print,
handover and Caps Lock capabilities; the watermark already existed. Bounded frontend
corrections now provide a shared help center with role guides/glossary/printable
transition checklist, branded contextual loader, reusable form guidance/counters,
Caps Lock detection, reference copying, PHT expiry and scoped printable request/
recorded-receipt snapshots. Existing dashboard parity and unrelated uncommitted work
are preserved. Source/unit and zero-network rendered fixtures are not authenticated
acceptance. Exact fresh checks, failures corrected and deferred scope:
[H4-BATCH-AB-DISPOSITION.md](H4-BATCH-AB-DISPOSITION.md). No C–E implementation,
recovery expansion, live DB work, push or deploy; H5 and production NO-GO unchanged.
The owner separately authorized a selective local A/B checkpoint; unrelated dashboard
parity work remains outside it. See the disposition register's consolidation section.

**Targeted H4 refinement:** Owner-accepted H4-U01–U05 (`173fd28`) retained. H4-U06 is now source/fixture-resolved by adopting mobile filters/help into the existing shared overlay inert/focus stack, including nested overlays and desktop resize cleanup. Overflow-only scroll cues extend to bounded workload help, workflow previews and desktop Files without overlaying controls or changing ordinary page flow. Targeted zero-network/axe fixtures and external/no-dotenv asset build passed. Manual AT and authenticated H5 acceptance remain pending; no database operations, H5, push or deploy. Exact evidence and remaining gates: [H4-USABILITY-AUDIT.md](H4-USABILITY-AUDIT.md#targeted-u06--placement-refinement-evidence).
**Repository baseline:** `b80c5df64e55a0295b709b87a9d15a2ce4131243` (`docu_repo_main` `dev/continue`); `docu_repo` (`ui/request-workspace-batch`, HEAD `2604112`) preserved separately
**Integration branch:** `integration/hostinger-h0-20261120` in worktree `/home/joed/docu_repo_hostinger`
**Production target:** Hostinger Premium — **NO-GO** until H1–H7 release gates pass

## Current verdict

**E2 (3316 security-audit Batch D) — CLOSED.** Case 01 recovered to `failed-revoked`
under authorization reference `E2-RECOVERY-C01-20261120-01`. Final state: ledger and
journal generation 3, journal sequence 2, `active=none`, `accepted_source_matches=yes`.
The original E2 execution schedule is retired; its 51-case inventory is preserved as a
coverage input for H5 MariaDB acceptance. No retry, `state-init`, E3, disposal, push or
deploy was performed.

**Phase 7 — TECHNICAL PASS** (historical, MySQL 3316 container). See
`docs/archive/historical-docs/phase7-docs-dup/PROJECT_PHASE_STATUS.md` for the full
2 November assessment. Superseded by the Hostinger replan; not re-verified on MariaDB.

**Phase 8 — implementation complete; acceptance pending.** UI/UX, B2–B9, selected-three
reworks and workspace-reference work are merged. Rendered portal/UAT acceptance, Phase 8.9
startup-safety and Phase 8.10 remain blocked on target-specific Hostinger evidence.

**Phase 9 / H0–H7 — H0 reconciled; H1 provider findings recorded; H2 corrected and implemented; H3 corrected and implemented; H4 implemented; UI/UX workstreams A–E completed.** H0 source reconciliation baseline committed
on `integration/hostinger-h0-20261120` at `b80c5df` plus authoritative docs and
documentation-cleanup archive. H1 provider-level findings recorded (PHP 8.5 web, InnoDB, private storage, cron, SMTP, backups; table-level grants not guaranteed, PCNTL/POSIX unconfirmed). H2 MariaDB compatibility implemented: `App\Support\DatabaseCompatibility` narrow rule, MariaDB fresh-install migration creating the ledger with `OCTET_LENGTH` and strict MariaDB 10.6+ checks, MySQL migration now skipping gracefully on non-MySQL drivers, no manual migration-history inserts, genuine MySQL provenance and ledger constraints preserved; focused unit tests (all passing). H3 shared-hosting operations corrected: `CACHE_STORE=file`, dedicated `scheduler` cache store for scheduler mutex, `system:storage-housekeeping` and `documents:prune-orphans` scheduled, Hostinger cron entry scripts in `scripts/hostinger/` with configurable PHP paths, system `timeout`-based bounded queue worker/scheduler execution (PCNTL-free), explicit flock overlap prevention, Docker startup scripts preserved for local dev. H4 implemented: bounded disk-backed ZIP generation via `ZipService` (file/byte limits), private temp cleanup, storage housekeeping safeguards. Runtime acceptance (MariaDB migration/constraint/transaction, queue timeout, scheduler contention, SMTP delivery, PCNTL, backup restoration) deferred to H5/H6 on separately authorized nonproduction target. H5–H7 require subsequent scoped authorization.

**H4 UI/UX completion (20 November 2026):** Documents workspace refinements implemented and committed (`H4: Documents workspace UI refinement`). Folder cards gained a scoped committee chip (`docs-folder-scope`) with distinct styling for regular / Council Shared / DEMO slots; document cards gained distinct restricted and shared badge variants (`docs-card-tag--restricted`, `--shared`). All 40 guarded source-contract checks pass (`b2-error-status-source`, `b5-public-contact-source`, `modal-reference-source`, `documents-workspace-source`, `mobile-analytics-filter-sheet`, `v26-source-contracts`). Vite production build succeeds; Blade/CSS syntax verified. All five approved H4 animation refinements (portal navigation cross-fades, confirmation modal entrance/exit, lazy section hydration, consistent durations/easing, reduced-motion) were verified as already implemented — no outstanding animation refinements remained, so none were added. H5 full browser and runtime acceptance remain pending; no backend/H5/deploy changes were made.

**H1 boundary clarification (20 November 2026):** H1 is preliminary capability verification only — no application deployment, database provisioning, SMTP sending, recurring cron setup, or live Artisan execution. Runtime acceptance behaviors (queue timeout, scheduler contention, SMTP delivery, PCNTL execution, backup restoration) are explicitly deferred to H5/H6. See `docs/H1-HOSTINGER-ACCOUNT-CHECKLIST.md` for the corrected evidence categories and consolidated support inquiry.

**Final H4 usability audit (21 November 2026):** Added reusable, overflow-aware “More below” dialog guidance with keyboard/reduced-motion support and lifecycle teardown; fixed mobile filter-sheet focus containment, transparent upload-input focus visibility and suppressed Documents pagination. Added a named close button to the dormant public request overlay without exposing it. Seven-width synthetic interaction checks, ten-family phone-modal checks, scoped axe, 38 focused source/unit checks, offline Blade syntax, Pint and external/no-dotenv production build passed. The consolidated findings/coverage register is [H4-USABILITY-AUDIT.md](H4-USABILITY-AUDIT.md); the initially deferred mobile filter background-isolation finding is source/fixture-resolved by the targeted refinement above. No authenticated rendered acceptance, manual AT/zoom certification, database operation or H5 execution occurred. H5–H7 and production NO-GO remain unchanged.

## Authoritative references

**Dashboard follow-up (21 November 2026):** Committee workload's explanation/date guidance moved to a named info button; admin attention KPIs reflow earlier and use full-width phone labels. Dashboard operational Audit trail now has six-entry server-side Previous/Next pages with retained admin/executive scopes, dashboard filters and card anchor. Offline SQL/paginator tests passed (3 tests / 23 assertions); nine-width synthetic layout/help checks passed. Real MariaDB queries and authenticated page-through acceptance remain NOT EXECUTED. See the follow-up in [H4-USABILITY-AUDIT.md](H4-USABILITY-AUDIT.md).

| Document | Purpose |
|---|---|
| `docs/HOSTINGER_IMPLEMENTATION_PLAN.md` | H0–H7 implementation backlog and exit criteria |
| `docs/hostinger-premium-compatibility-audit.md` | Read-only compatibility assessment |
| `docs/uim-remaining-work-progress.md` | Dated progress log (active entries + archives) |
| `docs/agents/` | Frontend/security/workflow agent guidance |
| `docs/PROJECT_STATUS.md` | This file |
| `docs/archive/` | Historical Oracle/VPS/Appwrite/MySQL hosting docs, duplicate phase7 docs, stale result files |

## Remaining limitations (all NOT VERIFIED)

- `deployment_append_only` and the 30 contract-free event-completeness cases.
- MariaDB migration/driver compatibility, effective host privileges, **cron/queue worker bounded execution and nonblocking lock contention**, SMTP/OAuth acceptance, capacity and recovery time.
- Bounded folder ZIP generation, private temp cleanup and storage housekeeping safeguards are implemented but not runtime-verified on Hostinger.
- Rendered authenticated portal/UAT, BFCache, manual accessibility and real council rosters.
- No production/staging change, push or deploy has been authorized or performed.

## H4 UI/UX completion (20 November 2026)

Documents workspace refinements implemented and committed (`H4: Documents workspace UI refinement`, commit `73a5402`). Folder cards gained a scoped committee chip (`docs-folder-scope`) with distinct styling for regular / Council Shared / DEMO slots; document cards gained distinct restricted and shared badge variants (`docs-card-tag--restricted`, `--shared`). All 40 guarded source-contract checks pass (`b2-error-status-source`, `b5-public-contact-source`, `modal-reference-source`, `documents-workspace-source`, `mobile-analytics-filter-sheet`, `v26-source-contracts`). Vite production build succeeds; Blade/CSS syntax verified. All five approved H4 animation refinements (portal navigation cross-fades, confirmation modal entrance/exit, lazy section hydration, consistent durations/easing, reduced-motion) were verified as already implemented — no outstanding animation refinements remained, so none were added. H5 full browser and runtime acceptance remain pending; no backend/H5/deploy changes were made.

### H4 modal/tab refinement (20 November 2026):

- Close button repositioning: `<x-icon name="x" />` in request-detail-modal header moved from flex flow to upper-right corner (absolute `top:20px; right:20px`, `min-width:44px;min-height:44px`), vertically aligned with header metadata and preventing long-title overlap via `padding-right:76px` on header + `max-width:calc(100%-76px)` on heading. Guarded by source-contract tests (`modal-reference-source` offline, `modal-reference.mjs`).
- Mobile tab navigation: Horizontal scroll tabs on bottom sheets (document-modal-tabs, guest-request-modal-tabs, cr-file-tabs) with edge-fade mask-indicator (`mask-image:linear-gradient`), compact 20px icons, balanced padding (`10px 12px` vs. previous 8px 10px), consistent active styling via `aria-selected` color/weight, auto-scroll active tab into view (JS handles via `scrollIntoView`). Applies to document detail tabs, guest request tabs, and attachment file preview tabs (`data-request-file-tab`). Guarded by offline tests (`mobile-bottom-sheets.mjs` — 40 layouts × 4 toolbar shapes passes, `zero DB/HTTP`).
- Modal layout shift: `html{scrollbar-gutter:stable}` (base.blade.php:55) + `html.uim-modal-open{scrollbar-gutter:stable}` (base.blade.php:136) + JS compensation logic prevents horizontal content shift when modals open and body `overflow:hidden` is applied.
- **Modal sizing & density (20 November 2026):** Tiered max-widths: confirmations `400px`, simple forms `480px`, complex forms `600px`, detail modals `780px`, new-member create `920px` — all capped at `min(85dvh, 90vh)`. Reduced header/body/footer padding, heading icon `44px` (from `56px`), title `26px` (from `32px`). Member editor `600px` max with compact sections. New member create `920px` max with streamlined inputs. Request/folder detail `780px` with tighter grids. Dossier and folder-info similarly refined. Desktop primary tabs: compact underline (`40px` min-height, `10px 14px` padding, `15px` font, transparent active background, `3px` bottom border indicator). All guarded by `modal-reference-source.test.mjs` (5/5 PASS) and rendered geometry verification (`verify-modal-source.test.mjs` — 6 widths 320–1280px PASS).
