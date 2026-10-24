# Test Results

## Environment and safety
- Browser tests: isolated MySQL 8 container at `127.0.0.1:3406`, schema `chs_uim_test`, user `chs_test`; destructive browser fixture setup asserts `APP_ENV=testing`, exact schema, and test-only account.
- Full PHPUnit: same isolated test container/schema; no tests were run on normal `chs_uim` during the final campaign.
- Normal application database `chs_uim` was changed only by the separately approved, backed-up four-migration operation; see `STAGING_READINESS.md`.

## Final automated checks
| Check | Result | Evidence |
|---|---|---|
| Full PHPUnit | 522 tests; 520 passed; 2 skipped; 4,425 assertions | `evidence/logs/phpunit-full-final.log` |
| Pint | Passed | `evidence/logs/pint-final.log` |
| Larastan/PHPStan | Level 5 passed; 0 new errors beyond baseline | `evidence/logs/phpstan-final.log`; baseline has 195 entries/diagnostic count, see `ACCESSIBILITY_STATIC_ANALYSIS.md` |
| Composer validate | Passed | `evidence/logs/composer-validate-final.log` |
| Composer audit | No advisories | `evidence/logs/composer-audit-final.log` |
| npm audit | 0 vulnerabilities | `evidence/logs/npm-audit-final.log` |
| Production Vite build | Passed; optional Fontaine notice only | `evidence/logs/npm-build-final.log` |
| Focused PortalIndicators tests | 8/8 passed | `evidence/logs/portal-indicators-focused-final.log` |
| Responsive browser suite | 8 public viewport sizes passed; test-process Boost logger absent; nonces/CSP validated | `evidence/logs/browser-responsive-layout.log` |
| Contact-flow browser suite | Passed | `evidence/logs/browser-contact-flow.log` |
| Original responsive audit | Passed | `evidence/logs/original-responsive-audit.log` |
| Keyboard audit | 10/10 passed | `evidence/logs/keyboard-audit.log` |

## Browser suite matrix (18 total)
| Suite | Result | Notes |
|---|---|---|
| `sidebar-breakpoint.mjs` | PASS | breakpoint/rail geometry against tokens; final standalone exit 0 in `browser-sidebar-breakpoint.exit` |
| `loading-errors.mjs` | PASS | current logo-carousel/config and shell design verified |
| `accessibility-responsive.mjs` | PASS | landmarks, axe, CSP, focus, reduced motion; final standalone exit 0 in `browser-accessibility-responsive.exit` |
| `portal-nav-smoke.mjs` | PASS | final standalone rerun after the later UI/test changes; partial navigation, history, dirty-form guard |
| `uat-roles.mjs` | PASS | role matrix and final CADS decision confirmation |
| `committee-requests.mjs` | PASS | fixture authorities and review-to-approval flow |
| `committee-request-details.mjs` | PASS | 303 checks; final rerun exit 0 |
| `navigation-behavior.mjs` | PASS | eight viewport sizes and current public form route semantics |
| `document-workflow.mjs` | PASS | approval/sharing flow |
| `fulfillment-ui.mjs` | PASS | 384 checks, no findings |
| `guest-requests.mjs` | PASS | imports/guest request rendering |
| `layout-audit.mjs` | PASS | all eight viewport sizes, Adviser-only admin sections |
| `leadership-cards.mjs` | PASS | confirmed run exit 0 |
| `responsive-layout.mjs` | PASS | 8 public viewport widths; enforced CSP; no app CSP violations |
| `system-wide-ui-review.mjs` | PASS | 6 previous failures were empty tabbed CMS editor wrongly assumed to contain cards; test is route-aware |
| `contact-flow.mjs` | PASS | current backdrop close control and real form submit state |
| `google-forms-local-smoke.mjs` | PASS | 13 non-destructive checks |
| `google-forms-script.test.mjs` | PASS | 24 tests |

Suite logs and exit codes are under `evidence/logs/browser-<suite>.log` and `.exit`. **Final browser result: 18/18 passed, 0 failed, 0 blocked.** Earlier exploratory failures/debug logs are retained as evidence; final passing reruns supersede them.
