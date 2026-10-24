# UI/UX Audit Backlog

## P0 — unblock and remediate baseline mismatch

1. Resolve the member dashboard interaction contract: decide whether assigned dashboard request rows should open the exact authorized detail dialog (as tests expect) or whether the tests/view contract changed intentionally. If the dialog is intended, implement the detail UI without broadening visibility and add/retain focused feature and browser coverage. Run the dashboard feature test before any full suite.
2. Establish a green baseline before making other audit remediation decisions. The full suite currently fails in the dashboard detail-modal assertion, and the focused dashboard suite reproduces it.

## P1 — restore style/ownership baseline

1. Review ownership and commit scope for the User Guide files. The final Pint run now passes after concurrent worktree activity changed these files; audit did not edit or stage them.
2. Review the modified `routes/web.php` and related untracked UserGuide work as one coherent feature; it appeared during the audit and was preserved. Do not accidentally include these files in UX audit commits.
3. Once worktree ownership is resolved, rerun `./vendor/bin/pint --test` and `php artisan test` after any remediation, then stage only audit deliverables and the README UX block in small logical commits. Current audit did not commit because unrelated concurrent changes are interleaved in tracked files.

## P2 — complete browser verification

1. Provision/verify the isolated MySQL browser target specified by `docs/agents/qa-and-commands.md` (`BROWSER_DB_*`). Never point the shared browser bootstrap at the shared `chs_uim_test` schema because it runs destructive migrations.
2. Run critical journeys by persona: login/denied Google domain, unassigned member, member upload and lifecycle, share/access request, Project Head review, Facilitating Officer approval, Secretariat tracking, guest signed receipt replay, CMS publish/unpublish, people/committee management, logout/session expiry.
3. Run Playwright route/page and axe coverage at all requested dimensions; include landscape phone and 200% zoom. Capture before/after screenshots only for pages actually changed.
4. Measure Lighthouse LCP/CLS/INP and asset bytes for landing and key member/admin routes, and capture browser console/network errors.
5. Complete manual keyboard-only, 320px/400% zoom, forced-colors and real-device screen-reader checks; record findings in `docs/QA_ACCESSIBILITY.md` or a dated companion report.

## P3 — follow-up quality improvements

- Use `docs/ux-audit/00-inventory.md` to ensure every route family and mutating action receives an explicit test owner and evidence link.
- Add or update route-specific UI feedback and busy-state tests only after identifying concrete defects from verified journeys; avoid generic duplicate tests.
- No client decisions are currently asserted; branding/copy changes should be referred for approval if later evidence identifies ambiguous organization wording.

## Risks

- Full-suite baseline is red, so fixes cannot be compared against a passing suite until P0 is resolved.
- Browser tests can destroy/recreate the configured database; environment isolation must be confirmed before execution.
- Existing worktree changes were not staged or committed, so an audit commit would need careful path-specific staging after a green baseline and ownership review.
