# H4 Batch E — Final offline verification disposition

**Date:** 21 November 2026
**Scope:** finish the bounded H4 offline verification pass and correct the two failing
fixtures. No policy, workflow, schema, query, storage, notification-delivery, Batch D
security runner, H5, database, push or deploy work was performed.

## Failures and limitations first

- Authenticated portal rendering, real role/committee matrices, manual NVDA/VoiceOver,
  device keyboards, 200% zoom and full-page WCAG acceptance remain H5 requirements.
- Three live UAT browser fixtures used the pre-redesign `.roster-table` selector
  (`fulfillment-ui.mjs`, `accessibility-responsive.mjs`, `responsive-layout.mjs`).
  They now target the established `.roster-directory-card` contract, but were not
  executed because they require the authorized UAT database and session.
- The production asset build passed with the existing optional `fontaine` warning.
- The prior Batch E suite result was 34/36. The complete suite now passes 36/36;
  both original failing files were caused by fixture or harness defects, not
  regressions in the tested application behaviour, and scoped axe additionally
  exposed one real accessibility defect in the help topic grid.

## Failure investigation

### `h4-help-center.mjs`

Two independent causes, plus one real accessibility defect:

1. **Fixture renderer:** `h4-render-help.php` evaluated compiled Blade with no
   `$__env`. The help centre now renders its topic directory with `@foreach`, so the
   compiled body called `$__env->addLoop()` on `null`. The renderer now supplies a
   minimal loop owner using the framework's `ManagesLoops` trait (vendor autoload
   only; no app boot, config, session or PDO).
2. **Stale fixture interaction and copy:** the fixture still clicked a `<details>`
   summary and expected the old heading `Officer handover and council transition
   checklist`. The help centre now uses progressive topic disclosure and the heading
   is `Officer handover and transition checklist`. The fixture now opens the
   `handover` topic, asserts the preparation-checklist copy, returns through Back to
   Help, and asserts both the handover and terminology content in the printable root.
3. **Real accessibility defect:** the topic grid declared `role="list"` while its
   children were `<button>` elements, producing an axe `aria-required-children`
   violation. It is now `role="group"` with the same accessible label; buttons keep
   their native semantics and the visual grid is unchanged.

Result: `h4-help-center.mjs` PASS — three rendered stub roles × 320/390/768/1440,
modal isolation, focus return, topic navigation, printable guide and scoped axe;
zero network.

### `results-panel.mjs`

The assertion expected `guest-requests/roster.blade.php` to close with
`</x-ui.table-card>`. The roster was intentionally converted to a card-only
`roster-directory` inside `x-ui.card` in `df3a26e` (approved member/roster responsive
baseline); the offline fixture was not updated then. The assertion now verifies the
current contract: the results panel begins with its search row, contains the
`roster-directory` and pagination, and closes after the card. It also asserts that the
superseded table/card-list markup does not return. No authorization or data semantics
changed.

Result: `results-panel.mjs` PASS — six list pages and both tabbed pages at
320/375/390/430/768/1280; one unboxed results container, request-card borders, no
overflow; zero app/DB/HTTP.

## Verification

| Check | Result | Evidence |
|---|---|---|
| Complete Batch E offline suite | **36/36 PASS** | `b1`/`b2`/`b3`, H4 A–D fixtures, mobile sheets, modal, upload guards |
| `h4-help-center.mjs` | PASS | three roles × four widths, scoped axe, zero network |
| `results-panel.mjs` | PASS | six widths, zero network |
| `h4-batch-ab-source.test.mjs` + `h4-modal-corrections-source.test.mjs` | 10/10 PASS | affected help/convenience/print/modal source contracts |
| Production asset build | PASS | `npm run build`; existing optional `fontaine` warning only |
| PHP/JS syntax | PASS | `php -l` renderer; `node --check` fixtures and live UAT fixtures |
| `git diff --check` | PASS | whitespace only |

The complete suite was run once after the fixes. Reproduction (offline only):

```sh
node --test tests/browser/b1-confirm-pending.mjs tests/browser/b2-form-recovery.mjs \
  tests/browser/b3-navigation-runtime.mjs tests/browser/h4-ab-integration-source.test.mjs \
  tests/browser/h4-admin-access.mjs tests/browser/h4-async-filter-lifecycle.mjs \
  tests/browser/h4-batch-ab-source.test.mjs tests/browser/h4-convenience.mjs \
  tests/browser/h4-help-center.mjs tests/browser/h4-navigation-scroll.mjs \
  tests/browser/h4-permission-sensitive-source.test.mjs \
  tests/browser/member-roster-layout.mjs tests/browser/mobile-bottom-sheets.mjs \
  tests/browser/modal-reference-source.test.mjs tests/browser/modal-reference.mjs \
  tests/browser/results-panel.mjs tests/browser/upload-no-replay.test.mjs
```

## Changed files

- `resources/views/components/help-center.blade.php` — topic-grid `role` only;
  the progressive topic disclosure itself was already present in the working tree.
- `tests/browser/h4-render-help.php` — Blade loop environment for the fixture.
- `tests/browser/h4-help-center.mjs` — current topic interaction, heading and print assertions.
- `tests/browser/results-panel.mjs` — current card-only roster contract.
- `tests/browser/fulfillment-ui.mjs`, `tests/browser/accessibility-responsive.mjs`,
  `tests/browser/responsive-layout.mjs` — obsolete `.roster-table` selectors replaced
  with the established `.roster-directory-card` contract; not executed without UAT.
- `docs/h4-batch-e-disposition.md` — this record.
- `CURRENT_CHECKPOINT.md`, `docs/PROJECT_STATUS.md`, `docs/agents/frontend.md` —
  status and guidance.

Synthetic/source evidence does not establish authenticated H5 or manual AT acceptance.
Production remains **NO-GO**.
