# H5 authenticated UAT — U01–U18 automated acceptance PASS

## Final U17-only verification — 22 November 2026

**U17 PASS: 24 assertions; 36 with setup.** One attempt/group, Admin/CFIM
Project Head. Cancel focus, trap/Escape/return, corrected filter sheet and
admin keyboard tabs passed.

| Group | Result | Group | Result |
|---|---|---|---|
| U01 | PASS — | U10 | PASS 51 |
| U02 | PASS 6 | U11 | PASS 5 |
| U03 | PASS 46 | U12 | PASS 8 |
| U04 | PASS 14 | U13 | PASS 7 |
| U05 | PASS 13 | U14 | PASS 77 |
| U06 | PASS 82 | U15 | PASS 22 |
| U07 | PASS 9 | U16 | PASS 81 |
| U08 | PASS 13 | U17 | PASS 24 |
| U09 | PASS 10 | U18 | PASS 13 |

Evidence: `/tmp/opencode/h5-uat-contpijjatx0`.
Prior PASS evidence/source unchanged. No reset, workflow
mutation, disposal or retry. Browser/app stopped; exact container exited/0; ports
closed; volume/network retained.

**Named H5 automated acceptance CLOSED: 18 PASS / 0 FAIL.** Retained evidence plus U17,
not a full rerun. Manual/device/engine/deployment acceptance excluded;
production remains NO-GO. U17 intent consumed; no further execution authorized.

MariaDB acceptance: **59 tests / 379 assertions PASS**, retained at
`/tmp/opencode/h5-simple-k3mlyssc/sanitized-acceptance.json`.
Next: separately approved H6 Hostinger staging; see [Git closeout](h5-git-closeout.md).

## Historical: U17 correction — source-only preparation

The failure was an outdated name selector, not a detached button after modal use.
The final page returned 200/load in 165ms; the harness then searched `/filters/i`,
but the visible trigger is named “Show options”. It now uses the existing navbar
`[data-filter-panel] [data-filter-toggle]` hook with strict locator resolution.
Application code, accessible names, focus/keyboard checks and authorization are unchanged.

Prepared, **not executed**:

```sh
python3 scripts/qa/h5-browser-uat.py continue --approved \
  --until '<fresh UTC deadline, at most 120 minutes>' --groups U17 \
  --evidence /tmp/opencode/h5-uat-contpszd4k4m
```

Fresh approval must cover retained-container/app/browser startup, browser-account
credential rotation and normal login setup for only Admin/CFIM Project Head.
All 17 other groups must already PASS; their result objects remain unchanged.
U17 uses existing fixtures, no workflow/control mutation, and a separate create-only
intent without clearing the consumed final-three intent. Existing isolation,
deadline, no-retry and teardown gates remain.

Offline: 18 Node checks, 7 Python tests (including each missing prior PASS), syntax
and scoped whitespace PASS. No Docker, SQL or browser execution. H5 remains
17 PASS/1 FAIL pending the approved U17-only run.

## Historical final-three execution — 22 November 2026

**H5 automated acceptance cannot close: U17 FAIL.** U14 and U15 PASS;
U17's high-risk initial Cancel focus PASS, but its later mobile filter interaction
timed out. Combined retained matrix: **17 PASS / 1 FAIL**. No retry or post-failure
source repair was performed. Earlier first-attempt notes below are historical.

One command, with exact group selection and a fresh UTC deadline:

```sh
python3 scripts/qa/h5-browser-uat.py continue --approved \
  --until 2026-11-22T11:33:46Z --groups U14,U15,U17 \
  --evidence /tmp/opencode/h5-uat-contd1on8noe
```

The deadline was generated at 10:03:46 UTC (90 minutes). The retained container
started at 10:04:27 and stopped at 10:06:25 UTC. Launcher exit **2** correctly
indicates incomplete acceptance. The create-only final-three intent is consumed;
remaining window time is not permission to rerun or clear that intent.

### Verified matrix and assertion accounting

| Group | Status | Group assertions | Basis |
|---|---|---:|---|
| U01 | PASS | — | Retained preflight; resource/transport rechecked this attempt |
| U02 | PASS | 6 | Retained concrete PASS evidence |
| U03 | PASS | 46 | Retained concrete PASS evidence |
| U04 | PASS | 14 | Retained concrete PASS evidence |
| U05 | PASS | 13 | Retained concrete PASS evidence |
| U06 | PASS | 82 | Retained concrete PASS evidence |
| U07 | PASS | 9 | Retained concrete PASS evidence |
| U08 | PASS | 13 | Retained concrete PASS evidence |
| U09 | PASS | 10 | Retained concrete PASS evidence |
| U10 | PASS | 51 | Retained concrete PASS evidence |
| U11 | PASS | 5 | Retained concrete PASS evidence |
| U12 | PASS | 8 | Retained concrete PASS evidence |
| U13 | PASS | 7 | Retained concrete PASS evidence |
| U14 | PASS | 77 | This attempt: all three committee workflows approved |
| U15 | PASS | 22 | This attempt: retained request #24 denial/state checks |
| U16 | PASS | 81 | Retained concrete PASS evidence |
| U17 | FAIL | 17 | Assertions passed before mobile filter locator timeout |
| U18 | PASS | 13 | Retained concrete PASS evidence |

This attempt: **3 browser groups, 2 PASS / 1 FAIL; 166 successful assertions**
(50 session/setup + 116 group assertions). The U17 timeout was a Playwright locator
action, not a failed counted `check()`. The 15 retained PASS groups contribute
358 concrete historical group assertions; the cross-run matrix contains 474 group
assertions including U17's partial 17. This is **not** a single 474-assertion run.
Prior launcher-inherited zero counts remain unchanged in `results.json`; original
nonzero counts and their exact evidence paths/digests are recovered separately in
`prior-pass-provenance.json` and `verified-matrix.json`. Prior PASS status is retained
evidence, not fresh execution or proof of all source/workflow coverage.

### Causes and diagnostics

- **U14:** All CFIM/CHEAR/CADS draft → Project Head submission → assigned Member
  review → distinct FO approval paths passed. Nine explicit request-list navigations
  returned **200**, completing in **158–293 ms** (browser load events **155–274 ms**).
  Across this attempt, server request-list GET handling was **67–178 ms**. Neither
  PHP `-S` nor Playwright's unchanged 12-second `load` wait reproduced the historical
  U14 timeout. Its exact historical cause remains **unverified**; this passing run
  does not establish that an intermittent performance defect was fixed.
- **U15:** Request **24 exists**, CADS, `pending` / `committee_review`, creator/Project
  Head **9**, assigned Member **10**, FO **11**. Cross-committee CFIM Member **4**
  received **404**; visible Project Head **9** and FO **11** received **403** for
  review, and FO premature decision received **403**. After the synthetic CADS
  Member assignment expired, actor **10** had `committee_keys: []`, `visible: false`
  and `can_complete_review: false`; its POST correctly returned **404**. The owning
  controller runs `visibleTo(...)->findOrFail()` before policy authorization, so the
  earlier 403 expectation was a harness error, not an authorization defect. The
  request's complete observed workflow tuple and `updated_at` remained unchanged.
  No authorization, scope or policy code was changed.
- **U17:** Initial high-risk focus was **`uimConfirmCancel`** after the scheduled
  30ms handoff; nested trap/Escape/return assertions also passed. The later request
  page returned **200** at **99 ms**, DOMContentLoaded at **146 ms**, and `load` at
  **165 ms** (server **91.1 ms**). The failure is therefore **not navigation/load**:
  the next harness action uses `getByRole('button', { name: /filters/i }).first()`.
  The visible navbar trigger is named **“Show options”** by `filter-card.blade.php`
  and `filter-toggle.js::paintToggle()`. The other matching “Close filters” control
  is in the closed panel. The retained screenshot shows the panel closed. This
  stale locator cannot activate the visible trigger and times out. The group's
  `step: GET /member/committee-requests` is stale diagnostic context, not proof of
  a failed GET. Mobile filter open/Escape and subsequent admin-tab checks were
  **not reached**. No post-failure locator correction or replay was made.

Console diagnostics: **0 uncaught runtime errors**; 49 resource-failure console
entries and 49 externally blocked resource requests. Raw console text/arguments,
headers, cookies, credentials and proof were not exported. These blocked resources
limit external font/asset fidelity; they did not prevent the measured `load` events.

### Evidence, isolation and teardown

New evidence: **`/tmp/opencode/h5-uat-contpszd4k4m`**:
`results.json`, `verified-matrix.json`, `prior-pass-provenance.json`,
`preflight.json`, `navigation-diagnostics.jsonl`, `http-timings.jsonl`,
`console-diagnostics.jsonl`, `action-diagnostics.jsonl`, `u15-scope.jsonl`,
`focus-diagnostics.jsonl`, masked `screenshots/U17-failure.png`, and
`sanitized-final-status.json`.

Independent final checks verified exact container
`4bdc3f4e422cd837556904ad9d42f2b3b3593c4dde5775fae189994921a5c3ec`
**exited / exit 0**, retained volume and original network (zero attachments),
closed 8017/3317 listeners, and no matching H5 launcher/app or Chromium processes.
All prior evidence digests and unselected group objects were unchanged; measured
source files were unchanged during execution. Existing MariaDB 59 tests / 379
assertions acceptance remains intact.

Preparation was harness-only: exact selection/prior PASS preservation, <=120-minute
deadline refusal, one-shot intent, sanitized timing/scope/focus diagnostics and fatal
isolation/uncertain-POST handling. Guards: `h5-final-three-source.test.mjs`, existing
failure-isolation/CSRF guards and `h5_browser_uat_test.py` (15 Node + 6 Python checks
PASS; scoped Pint/syntax/whitespace PASS). No build or database PHPUnit run.
Only related synthetic CADS reviewer activation/expiry and U14 request creation/
workflow effects occurred, alongside required retained login credential rotations.
No schema reset/migration, unrelated fixture change, binary copying, resource disposal,
commit, push, deployment, or automatic retry occurred.

**Next boundary:** U17 harness correction and a new bounded execution need new owner
approval. Manual AT/device/zoom, other-engine and Hostinger/deployment acceptance
remain separate; production remains NO-GO.

## Initial attempt history — stopped at first failure

22 November 2026. One explicitly approved 120-minute preparation/execution window;
one live serial batch, no repair or retry after failure. **Authenticated H5 acceptance
is NOT complete.** The previously accepted MariaDB database batch remains unchanged.

## Actual results

| Group | Status | Evidence / limitation |
|---|---|---|
| U01 | PASS | Exact retained container/mount/network/volume checks, schema inventory, 54 persisted migrations, MariaDB `13.0.2-MariaDB-ubu2604`, DML-only browser account/grants, running loopback/TCP checks; 11 synthetic users/assignments/authorities prepared; owned server on 8017 |
| U02 | PASS | Anonymous protected navigation redirected to login; invalid local login rejected; protected admin route remained unauthenticated; 6 assertions |
| U03 | PASS | All 11 synthetic users authenticated through normal forms into expected member/admin portals; throttles retained; 46 assertions |
| U04 | PARTIAL — logout unverified | Session takeover passed (second login invalidated old session, replacement accepted); logout preparation raised `TimeoutError` against absent meta CSRF locator. Source correction now supplies the real form `_token`; logout itself not executed. 7 completed assertions |
| U05–U18 | BLOCKED / NOT RUN | First-failure stop: role/committee permission matrix, document/request transitions, grants/expiry, responsive, keyboard and axe acceptance not reached |

**Actual Playwright execution:** 3 browser acceptance groups started, **2 PASS / 1
FAIL**, **59 completed assertions**, no group retries. U01 is launcher/application
preflight, not an additional Playwright test. These are the repository's native `.mjs`
assertion groups, not an invented PHPUnit or `@playwright/test` count. No uncaught
browser runtime errors were recorded. No document workflow, access-request/grant or
Committee Request success is claimed from this run.

## Exact stopping defect — corrected at source

The prior harness `token()` waited on `meta[name="csrf-token"]`. The portal's
`layouts/base.blade.php` and component templates do not emit that meta element; they
use form `@csrf` inputs, so the adapter timed out preparing `/member/logout`.

Source correction now in the repository (not yet executed): `tests/browser/lib/h5-form-csrf.mjs`
selects the single same-origin POST form `_token` (preferring the intended logout form),
refuses foreign/inconsistent targets before dispatch, and never logs token values.
`tests/browser/h5-authenticated-uat.mjs::post()` delegates to `authenticatedFormPost()`.
This is a test-harness CSRF lookup fix, not an application logout or CSRF protection
change; no production meta element was added and CSRF validation is unchanged.
Logout itself remains **unverified** until the continuation batch runs.

## Evidence and observed limitations

- New evidence: `/tmp/opencode/h5-uat-kf7jft8o`.
- `results.json`: U01–U18 status, counts, safe stopping step and teardown results.
- `preflight.json`, `fixtures.json`: nonsecret identities/fixture IDs, not passwords.
- `sanitized-final-status.json`: independent final resource/listener/evidence checks.
- `screenshots/U04-failure.png`: masked authenticated dashboard at failure.
- Source preparation passed 3 new offline guards, PHP/JS syntax and targeted Pint.
  These checks did not exercise the missing runtime CSRF locator.
- Graphify's existing `graphify-analysis/graphify-out/2026-11-11/graph.json` was used
  for workflow service dependencies; no graph was regenerated. Blade selectors were
  checked directly because dynamic markup relationships are not fully indexed.
- 26 external resource requests were blocked by the approved same-origin isolation.
  External Google Fonts are referenced by the base layout; screenshots therefore
  cannot establish production font/typography parity.
- The dashboard screenshot includes built-in published roster fallback content,
  despite all login accounts being synthetic. No production database was accessed;
  a fully synthetic rendered directory fixture is still needed before claiming
  synthetic-only page content. Collapsed-sidebar labels also appear clipped in this
  incidental screenshot; cause/responsive behavior is **TODO: verify**, not an accepted
  U16 result or a diagnosed independent application defect.

## Final retained state

Same container `4bdc3f4e422cd837556904ad9d42f2b3b3593c4dde5775fae189994921a5c3ec`
independently inspected **exited, exit 0**. H5 volume and conventional bridge retained
(0 active attachments). Browser close completed; owned app process was stopped and
127.0.0.1:8017 independently observed without a listener. All 11 fixture users, their
assignments/authorities, fixture folder and schema-local browser account remain for
diagnosis. No table reset, migration, resource recreation/deletion or automatic cleanup.

MariaDB acceptance artifact
`/tmp/opencode/h5-simple-k3mlyssc/sanitized-acceptance.json` remains present and was never
overwritten. No MySQL QA, Batch D, older H5 framework, production/Hostinger, real document,
commit, push or deployment operation occurred.

## Next owner boundary

No new approval is required for the source correction just applied; the focused
Python/Node regressions, syntax checks and `git diff --check` all pass. The retained
resources (container, volume/network, 11 fixture accounts, browser account, evidence)
are preserved and must not be disposed.

The next action is a **bounded owner-approval request for the retained H5 continuation
from U04 through U18** using the source-fixed harness. The continuation path
(`scripts/qa/h5-browser-uat.py continue --approved --until <future>`; intent JSON
`resumeFrom: U04`) re-establishes the 11 synthetic sessions and resumes U04→U18.
The dedicated browser account exists from the first-run batch; the continuation rotates
its password via `ALTER USER 'uim_h5_simple_browser'@'%'`.

U05–U18, logout confirmation, full H5 acceptance, manual AT/device coverage and
Hostinger/deployment gates remain OPEN. No Docker, database, browser execution occurred
in this task. No retry without explicit approval. Remaining time in the old window does
not authorize a retry.
