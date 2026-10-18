# Findings — UIM Admin UI/UX and Fulfillment Review

Primary execution log is `docs/UIM_ADMIN_UI_UX_AUTONOMOUS_REVIEW.md`.

## Initial known constraints
- Root `AGENTS.md` mandates safe database/browser procedures and preserving the dirty worktree.
- Admin UI is Blade-first with static browser modules under `public/js/`.
- Private document binaries must remain behind policy-checked routes; workflow transitions stay service/policy controlled.

## Discovery
- Admin/member search was inside filters on all listed target sections; existing async/document filter forms are the proper scope-preserving pipeline. Section-specific header inputs forward to those forms.
- Council roster is a private guest-eligibility list; its current controller already enforces `manageMembers`, no new fields/actions were needed.
- Shared status pill CSS prevented wrapping. Both `public/css/ui.css` and the inline shared layout CSS affect the cascade, so scroll-axis fixes were applied at both effective layers.
- Stable `scrollbar-gutter` already reserves modal scrollbar width; JS was also adding fixed/sticky padding. Modal lock now skips that duplicate compensation where stable gutter exists, preserving fallback for older browsers.
- Internal document preparation exists securely for a pending access request; the draft goes through regular document review/approval before eligible auto-share and separate requester receipt. Guest delivery is distinct: approved + email verified + authorized officer selects approved document and queues private signed expiring link; CADS is tracking-only.
- Full browser app harness is destructive and requires a proven isolated MySQL configuration; use synthetic HTML snapshots and transaction-only PHP tests instead. UAT check worked, but private environment was not inspected or seeded/served.

## Verification snapshot
- 190 focused PHP tests, 2,733 assertions pass under `UIM_TEST_EXISTING_SCHEMA=1`.
- Synthetic Playwright: 18 pages × 360/768/1440, 845 checks, no findings; modal keyboard/scroll, shell geometry, search handoff, roster, shortcuts and guest fulfillment states covered.
- Pint, build, JS syntax and `git diff --check` pass. Vite emits only optional `fontaine` warning.
- Full live responsive/UAT and AT checks remain a blocker to VERIFIED COMPLETE; primary review records `PARTIAL`.
