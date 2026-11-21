# H4 Batch C — Interactive usability and recovery disposition

**Date:** 21 November 2026
**Scope:** bounded frontend interaction correction only. No database, backend workflow,
authentication, authorization, storage, notification, Batch D, H5, push or deploy work.

## Failures and limitations first

- Authenticated portal rendering, real role matrices, manual NVDA/VoiceOver, device
  keyboards, 200% zoom and full-page WCAG acceptance remain H5 requirements.
- Slow-network and offline behavior is covered by synthetic fixtures and existing
  request owners, not by a live authenticated service or real network transition.
- No safe scope was found for new searchable-selection widgets or global keyboard
  shortcuts without duplicating existing controls; neither was added.

## Capability register

| Capability | Disposition | Evidence / limitation |
|---|---|---|
| Search/filter preservation | EXISTING | `async-filter.js` retains query/filter state in the URL and replaces only its results region. |
| Pagination context | EXISTING | Async result links preserve their URL context; plain GET fallback remains available. |
| Tab state and modal recovery | EXISTING | `editor-tabs.js`, `uim-confirm.js` and `form-errors.js` preserve tabs, modal identity and safe values. |
| Portal Back/Forward scroll restoration | IMPLEMENTED | `portal-nav.js` stores non-sensitive scroll coordinates in history state; Back/Forward restores the matching entry. |
| Same-page push navigation | EXISTING | Portal navigation resets new pages to the top and keeps dirty-form confirmation ownership. |
| Loading and stale-response handling | EXISTING | Shared loading, abort, sequence, retry, cleanup and reduced-motion owners were retained. |
| Validation recovery | EXISTING | One-return, discriminator-scoped recovery restores safe fields, links errors and focuses the first invalid field; secrets/files/proofs are excluded. |
| Offline/server interruption guidance | EXISTING | Shared network toast, async Retry actions and document failure messages distinguish retry/reload guidance without replaying writes. |
| Searchable long selections | DEFERRED | No missing high-value component was identified; adding one would expand scope without evidence. |
| Keyboard shortcuts | DEFERRED | Existing visible controls and tab keyboard behavior are sufficient; no hidden shortcut layer added. |
| Authenticated/manual acceptance | BLOCKED | Requires separately authorized H5 runtime and manual AT/device checks. |

## Verification

- `h4-navigation-scroll.mjs` — synthetic Back/Forward and scroll restoration.
- Existing `b3-navigation-runtime.mjs` — repeated module initialization and portal swaps.
- Existing `h4-async-filter-lifecycle.mjs` — destroy/reinitialize and duplicate-listener guard.
- Existing `b2-form-recovery.mjs` — safe recovery, tab/modal restoration and first-error focus.
- Existing loading, scroll, filter-keyboard and mobile-sheet fixtures — failure/reduced-motion/responsive contracts.
- Blade/JavaScript syntax checks and production asset build.

Synthetic evidence does not establish authenticated H5 acceptance.
