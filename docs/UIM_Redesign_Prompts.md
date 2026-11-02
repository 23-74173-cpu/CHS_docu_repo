# CHS SC · UIM — Redesign Prompts (lean mode)

Run these in order, one per session or conversation turn. Each prompt is self-contained and ends with "stop", so you can review before continuing.

Save this file in `/home/joed/docu_repo/docs/` next to `UIM_Design_Review.md`, `UIM_Design_Audit.md` and `UIM_Implementation_Plan.md`.

## Run order

| # | Prompt | Phase | Risk | Notes |
|---|---|---|---|---|
| 1 | Setup: git tag, branch, standing rules file | Prep | None | Run first |
| 2 | Local review data seeder (optional) | Prep | Low | You run the seeder, not the agent |
| 3 | Visual foundation | A | Low | Biggest visual change for the least effort |
| 4 | Navigation grouping and page descriptions | B1 | Low | Display only |
| 5 | Committees list + Edit committee tidy-up | B2 | Low–Med | |
| 6 | Request list presentation | B3 | **Med–High** | Shared partials, async filters, tests |
| 7 | Dashboard rebuild | B4 | Med | |
| 8 | Analytics | C1 | Med | |
| 9 | Site content workflow | C2 | Med | |
| 10 | Site content editors and logos | C3 | Med | |
| 11 | Drag-and-drop ordering | C4 | **Med–High** | Only prompt that changes save behavior |
| 12 | Members list and member profile | C5 | Med | |
| 13 | Responsive and accessibility polish | D | Low | |

## Decisions baked into these prompts

Change them here before running if you disagree.

- Stored status values stay as they are (`declined` / `rejected`). Only display labels are touched.
- Public committee roster stays separate from login accounts. No linking.
- The three request inboxes stay separate. No unified Requests page.
- Committee logos are edited on the committee page. Site content shows them as read-only links.
- "Committees" stays an aggregate row in the pre-publish review, linking to the Committees page. No new tab.
- Drag-and-drop covers member rank within a committee, plus navigation links. Committee `display_order` stays numeric.
- Photos keep saving to the draft instantly; the UI will say so.
- `DocumentGrid.module.css` is ignored.

## Between prompts (your routine, about 5 minutes)

1. `git log --oneline` to see the commits the agent made.
2. Open the app locally and check the changed pages at about 1440px and 390px wide, using the browser's responsive mode. Don't use full-page captures; they mis-place fixed elements.
3. If PHPUnit is runnable for you, run it. Failures in authorization, privacy, workflow or notification tests are a stop sign.
4. Happy: continue. Not happy: `git revert <hash>` for that one commit.
5. Optional: send me before/after screenshots and I'll review them against the design goals.

---

## Prompt 1: Setup

```
Setup task for the UIM redesign. Do not change any application code.

1. Git: confirm the working tree is clean. If it is not, stop and tell me what is uncommitted. Otherwise create a tag named pre-redesign on the current commit and create and switch to a branch named redesign. Do not push anything.

2. Create /home/joed/docu_repo/docs/UIM_Redesign_Rules.md containing exactly the following standing rules:

STANDING RULES FOR THE UIM REDESIGN

1. Scope. Visual, label, and layout changes only, unless the current prompt explicitly lists a behavior change.
2. Never change: routes or route names, middleware, policies, authorization logic, enums or stored status values (declined and rejected stay as stored), migrations, notification triggers or content, request/document/guest state machines, or privacy rules (identity-free executive guest oversight, document binary policy checks).
3. Never touch test infrastructure or guards: tests/TestCase.php, scripts/qa/*, tests/browser/lib/*, phpunit.xml, any .env* file, or DemoDataSeeder. Never run migrate:fresh, db:wipe, or any seeder. Never print, log, or write credentials or private handoff details anywhere.
4. Frontend stack. Author plain CSS in resources/views/layouts/base.blade.php and public/css/ui.css, and vanilla JS in public/js/pages. Tailwind output and the Vite entry are not loaded by the Blade views, so do not use Tailwind utility classes. Add no dependencies (no Alpine, Chart.js, etc.). Charts are inline SVG or CSS.
5. Components. Extend existing components (x-page-header, x-ui.card, x-ui.status-badge, x-ui.empty-state, x-ui.stat-card, x-ui.table-card, x-ui.filter-card, x-ui.tabs). Do not create parallel duplicates. Keep existing ids, data-* hooks, and aria attributes that tests rely on; add new classes rather than renaming old ones.
6. Accessibility. Status is never conveyed by color alone (icon plus text). Everything is keyboard operable with visible focus. Destructive actions keep their confirmations. Respect reduced motion.
7. Git. Work on branch redesign. One commit per numbered item, message format "redesign(<phase>): <item>". Never push, rebase, or force.
8. Testing (lean mode). Do not run the browser suite. After each item, run PHPUnit via scripts/qa/test-phpunit.sh only if it runs in this session without extra setup; otherwise write "not runnable" and move on without trying to fix it. A failing authorization, policy, privacy, workflow, or notification test is a stop-and-report event; never edit those tests to make them pass. Tests that fail only because a visible label or markup intentionally changed may be updated; prefer role/label-based assertions, and list each change with its reason.
9. Do not invent data. Do not fabricate counts, fields, or statuses in views. If a value is not available from existing controller/service data, skip that element and report it.
10. If the prompt and the code disagree, the code wins. Report the conflict instead of working around it.
11. Each task ends with a report: commits (hash and message), files changed per item, test changes with reasons, PHPUnit result or "not runnable", items skipped and why, and deviations from the prompt. Then stop. Do not start the next phase.

3. Report the tagged commit hash and the branch name, then stop.
```

---

## Prompt 2: Local review data seeder (optional but recommended)

Without realistic data, the dashboard and analytics redesigns will look empty and mislead you. The agent only writes the seeder. You run it yourself, only against your local dev database.

```
Read /home/joed/docu_repo/docs/UIM_Redesign_Rules.md and section 7 of UIM_Design_Audit.md first.

Create database/seeders/VisualReviewSeeder.php. Do NOT register it in DatabaseSeeder and do NOT run it. I will run it myself with: php artisan db:seed --class=VisualReviewSeeder

Guard (must be enforced at the top of run(), and throw a clear exception otherwise):
- app environment is "local";
- DB driver is mysql and host is 127.0.0.1;
- the env var UIM_LOCAL_REVIEW_DB is set and equals the live database name (I set this explicitly as opt-in);
- the live database name is NOT chs_uim_test and does NOT start with test_uim_.

Data (all fictional, visibly marked, e.g. a "[Visual]" prefix on titles or a "Demo" marker, so it is easy to identify and remove):
- Documents: 40-50 across CFIM/CHEAR/CADS; statuses spread across draft, pending review, pending approval, revision required, approved, rejected; a few restricted; active/expired/revoked shares; at least 3 file types.
- Committee requests: 24-30 across the three operational committees; at least 3 each of submitted, in review, awaiting approval; about 6 approved (some awaiting completion, some completed); 3 declined; 2 cancelled; at least 3 overdue; created dates spread over 12 months.
- Document access requests/offers: 18-24 across pending, approved, declined, cancelled; both kinds; some expiring grants.
- Guest requests: 15-20 across the existing status set; CADS tracking rows only for CADS.
- Accounts: 15-20 synthetic members across operational committees, several Project Heads / Facilitating Officers / Secretariat, one multi-committee, 3 unassigned.
- Council roster entries: 3-8 synthetic per operational committee.

Rules:
- Idempotent: running twice must not duplicate rows (key on the marker or a stable identifier).
- Never modify or delete rows that were not created by this seeder.
- Create records directly through models/factories. Do not go through workflow services that send mail or notifications. Confirm nothing is dispatched (wrap in Notification::fake()/Mail::fake() if needed).
- Use fictional names and example.test emails only.
- No migrations, no schema changes.

Commit as "redesign(prep): visual review seeder". Report the counts it will create, and stop.
```

---

## Prompt 3: Phase A, visual foundation

```
Read /home/joed/docu_repo/docs/UIM_Redesign_Rules.md, UIM_Design_Review.md (sections 2-3), UIM_Design_Audit.md, and the Phase A section of UIM_Implementation_Plan.md. Follow the standing rules exactly. Re-verify every file and line reference before editing; the repo may have changed since the audit.

Implement Phase A. One commit per item.

1. Tokens. In the :root of resources/views/layouts/base.blade.php (next to the existing variables), add semantic status tokens: pending/amber, info/blue, success (a green distinct from --pine), danger, neutral, each as background + text pair. Move the page-title and section-title size tokens toward the review's scale (page title about 28px semibold, section title about 18px semibold). Report the before/after values.

2. Page header. Make the "plain" prop on resources/views/components/page-header.blade.php actually work (currently ignored; it always wraps in a card). Pass it on the nine reviewed pages only: admin dashboard, analytics, document requests, committee requests, site content, committees, edit committee, members, and member profile. The other callers stay unchanged. Keep breadcrumbs, actions and the info popover accessible. On Edit committee, remove the duplicate breadcrumb (keep one).

3. Eyebrows. Restyle .section-kicker in CSS (no all-caps, no wide tracking, muted, smaller). Then, on the reviewed pages only, remove kickers or headings that repeat the page title or the adjacent heading (for example Members: page title, kicker and H2 all say "Member accounts"). Keep real section headings.

4. Status colors. Change .pill-changed and .metric-list strong (base.blade.php, around lines 382 and 1167) from green to the amber token. Map x-ui.status-badge variants to the new semantic tokens, with icon plus text on each. Keep workflow status badges visually distinct from assignment/role chips. Do not change stored declined/rejected values or notification wording.

5. Buttons. On Site content, make Publish the primary button and Save draft / Preview secondary; keep the existing data-confirm on Publish. In the committee-edit Members tab and the shared image-picker, relabel the two Remove controls as "Remove photo" and "Remove member" (add a label prop to image-picker rather than hard-coding). Give Remove a lower visual weight than Replace (quiet/danger-text style). Keep existing confirmations and behavior.

6. Zeros. In the dashboard workload table and the analytics tables, render zero values muted (keep the visible "0" so assertions still pass). Non-zero values stay normal weight.

7. Nav labels. Sentence case across resources/views/layouts/admin.blade.php and member.blade.php. Rename the member nav item "Requests" to "Document requests" to match the admin side. Routes and active-state logic unchanged. Update SidebarShellTest and any nav assertions that match the old exact strings.

8. Quick actions. No behavior change. Ensure the floating control has an accessible name and a tooltip. Review the CSS/JS for any case where it could cover content or the sticky save bar on Edit committee at 1440x900 and 390x844 viewport sizes, and report what you find. Do not remove it.

9. Empty states. Make sure every reviewed list has an x-ui.empty-state, including "Active cross-committee shares" on Document requests.

Stop after Phase A and report per the rules.
```

---

## Prompt 4: Phase B1, navigation grouping and page descriptions

```
Read /home/joed/docu_repo/docs/UIM_Redesign_Rules.md, UIM_Design_Review.md (section 2.6), UIM_Design_Audit.md (sections 2 and 6), and Phase B1 of UIM_Implementation_Plan.md. Follow the standing rules. Re-verify references first.

Scope is DISPLAY ONLY. Do not create a unified Requests page, new routes, new controllers, or new counts/badges. Navigation remains display only; authorization stays in routes, controllers and policies.

1. Admin sidebar (resources/views/layouts/admin.blade.php): regroup the existing links as
   - Overview: Dashboard, Analytics
   - Work: Documents, Document requests, Committee requests, Guest requests
   - People: Members, Council roster, Administrator access
   - Public site: Site content, Committees
   Keep every existing link, route, role/policy conditional, and active-state rule exactly as-is. Rename the group "Publishing" to "Public site". Sentence case labels.

2. Member sidebar (resources/views/layouts/member.blade.php): sensible group headings, labels "Document requests", "Committee requests", "Guest requests" (sentence case), keeping the existing conditional on the Guest requests link.

3. Page descriptions. Using the existing page-header description support (add a prop only if none exists), add one plain-language line each to:
   - Members: login accounts for council members.
   - Council roster: the list used to check eligibility for guest requests (confirm the real purpose from the code before wording this).
   - Committees: public directory entries and request forms shown on the public site.
   Wording must reflect what the code does; if unsure, report it instead of guessing.

4. Update tests that assert the old nav strings or groups (SidebarShellTest and others). Prefer role/name-based assertions.

Stop and report per the rules.
```

---

## Prompt 5: Phase B2, Committees list and Edit committee tidy-up

```
Read /home/joed/docu_repo/docs/UIM_Redesign_Rules.md, UIM_Design_Review.md (sections 4.6 and 4.7), UIM_Design_Audit.md, and Phase B2 of UIM_Implementation_Plan.md. Follow the standing rules. Re-verify references first.

1. Committees list (resources/views/admin/committees.blade.php): replace the two-column card grid with a table. Columns: logo (resolved the same way the cards do today), abbreviation, full name, status badge, people count, request form, action. Keep the existing wording of the statuses (e.g. "Operational", "Directory only"); style provisional records with the amber token plus text so they read as "needs confirmation" without renaming stored values. Make placeholder descriptions use the same type size as real ones. Use ONE action label ("Open" or "Edit", whichever matches the destination) in the same visual style for every row; verify where each current button links, and if the destinations differ keep them but unify the style. Below the mobile breakpoint, render rows as stacked blocks with no horizontal overflow.

2. Remove the repeated heading stack on this page (page title, DIRECTORY kicker, "Committees", "10 committees" saying the same thing once is enough).

3. Edit committee, Overview tab: reorder fields to Full name, Abbreviation, One-line description, Request form, Public Google Form URL, Display order. Rename the URL label to "Public request form link (Google Forms)" while keeping the field name and validation. Do not remove the Branding tab in this prompt.

4. Edit committee savebar: ensure it is sticky and clear of the floating control, and add a short note: "Saved as draft. Publish from Site content." Do not change save behavior.

5. Tests: PublishingTest has assertions around lines 188-238 and 434-438 that may rely on the old markup (including assertDontSee('<table')). Check what each asserts. Update only those that are layout contracts you intentionally changed, and list each.

Stop and report per the rules.
```

---

## Prompt 6: Phase B3, request list presentation (highest-risk visual prompt)

```
Read /home/joed/docu_repo/docs/UIM_Redesign_Rules.md, UIM_Design_Review.md (sections 4.3 and 4.4), UIM_Design_Audit.md (sections 4, 5 and 6), and Phase B2/B3 context in UIM_Implementation_Plan.md. Follow the standing rules. Re-verify references first.

Scope: presentation of the existing list partials only (resources/views/requests/_card.blade.php and _results.blade.php, committee-requests/_card.blade.php and _results.blade.php, and the admin pages that include them). These partials may also serve the member pages, so every change must be checked against both roles. Do NOT change controllers, filters, query logic, policies, pagination, async filtering, modals, or action buttons.

1. Convert the large cards into a compact row layout. Each row shows, using only fields that already exist: ID, primary text, status badge (semantic tokens, icon plus text), requester, age/submitted time, and direction (once, not repeated as chip plus meta). For committee requests also show the current workflow stage and "waiting on" ONLY if existing model/service data provides them without new queries; otherwise skip and report.
2. Primary text: inspect the CommitteeRequest and DocumentRequest data. If a purpose/title/project/amount field exists, surface it as the primary text and demote the form type to a small label. If only the form type exists, keep it and report that.
3. The row title is the link to details (same destination as the current "View details"). Remove repeated filled "View details" buttons. Keep every existing action button and modal trigger working and visually distinct from the title link.
4. Remove duplicate chips (committee shown both as tile and chip; direction shown twice). Show "Imported submission" as a small subtle tag rather than a pipe-separated chip.
5. Show an "Unassigned" amber badge on committee requests when the existing data already indicates it.
6. Keep every existing id, class name used by tests (for example .cr-card), data-* hook (data-committee-request-results, data-request-results, data-async-filter), filter control name/id, and label. Add new classes instead of renaming.
7. Below the mobile breakpoint, rows stack cleanly with no horizontal overflow.
8. Tests to review: RequestsTest, CommitteeRequestsTest, GuestReviewTest (do not restyle guest lists in this prompt), and tests/browser/committee-requests.mjs selectors (you can't run the browser suite, but note any selector that this change would break). Preserve all scoping, privacy and workflow assertions.

Stop and report per the rules, including a list of browser-test selectors at risk.
```

---

## Prompt 7: Phase B4, Dashboard rebuild

```
Read /home/joed/docu_repo/docs/UIM_Redesign_Rules.md, UIM_Design_Review.md (section 4.1), UIM_Design_Audit.md, and Phase B2 (Dashboard) of UIM_Implementation_Plan.md. Follow the standing rules. Re-verify references first.

Scope: resources/views/admin/dashboard.blade.php and shared CSS. Use only the data DashboardController/DashboardMetrics already provide. Do not add queries unless trivial and clearly scoped, and do not fabricate numbers. Preserve the role-specific variants (Adviser/sensitive admin vs executive) and any data suppression for executives.

1. Replace the nine same-sized tiles with two tiers:
   - "Needs your action": only action items (unassigned requests, pending committee requests, pending document access, overdue, shares expiring soon). Remove the duplicate tile ("Pending committee requests" and "Committee requests" showing the same number). Each tile deep-links to an existing authorized filtered list where one exists. If no filter exists (for example, unassigned requests or expiring shares), link to the existing authorized queue without adding a route or filter; report the limitation. Tiles at 0 are muted; non-zero use the amber token; overdue uses danger.
   - A quiet one-line summary strip for static counts (documents, member accounts, committees).
2. Workload by committee: replace the 10x5 table with a horizontal stacked bar per committee (pending / assigned / awaiting completion / completed) built from the existing numbers with inline CSS or SVG. Show only committees with activity, with the rest behind a "Show all committees" disclosure (a details/summary element). Keep a "View as table" disclosure containing the original table, so nothing is lost for accessibility.
   Dashboard workload bars show only open states (pending, overdue, assigned, awaiting completion); omit Completed.
3. Recent activity: rewrite each row as actor-first text ("<actor> submitted <item>") with an icon or colored dot per event type, grouped by day (Today, Yesterday, This week, Earlier). Link rows only where an existing URL is available.
4. Expiring access: when empty, collapse to a single muted line instead of a half-width card.
5. Keep the existing Open analytics link. Do not add charts that need data we don't already have.
6. Tests: update AdminAnalyticsTest and any dashboard assertions that match old labels or structure; list each change.

Stop and report per the rules.
```

---

## Prompt 8: Phase C1, Analytics

```
Read /home/joed/docu_repo/docs/UIM_Redesign_Rules.md, UIM_Design_Review.md (section 4.2), UIM_Design_Audit.md, and Phase C1 of UIM_Implementation_Plan.md. Follow the standing rules. Re-verify references first.

Scope: resources/views/admin/analytics.blade.php, a small chart component, and shared CSS/JS. Reuse AnalyticsController and DashboardMetrics. The controller currently accepts from, to, committee, and range (max 365 days, from <= to). Change it only if strictly necessary and report any change. Preserve executive-view suppression and the "counts only, no requester identity" privacy behavior.

1. Visible filters: render From, To and Committee as an always-visible filter form at the top of the page (not only in the collapsed Options panel). Keep the existing ids (analytics-from, analytics-committee), labels, "Apply filters" and "Reset". Add preset links (Last 7 / 30 / 90 days) that use the same from/to parameters and respect the 365-day limit. Show the selected period in plain text near the title.
2. Structure: use the existing x-ui.tabs components for Overview, Requests, Documents, Guest and CADS, and Access. Remove blocks that duplicate the Dashboard (the pending-requests list). Move "Workspace signals" into alert chips at the top that appear only when non-zero.
3. Charts: create components/ui/metric-chart.blade.php using inline SVG or CSS only (no libraries). Use it for: requests by month (columns), request status distribution (stacked bar), workload by committee (horizontal stacked bars), documents by committee (bars), document types (bars with percentages), monthly uploads (columns), and the guest queue as ordered step bars. Every chart has a "View as table" disclosure containing the equivalent values. Charts handle empty or sparse data with a helpful empty state.
   Keep Submitted and Completed in Analytics, and label key metrics as totals for the selected period so they are distinct from the Dashboard's live counts.
4. Do not add period-over-period deltas unless DashboardMetrics already computes previous-period values; otherwise skip and report.
5. Tests: update AdminAnalyticsTest only for intentional label/markup changes; keep value and privacy assertions.

Stop and report per the rules.
```

---

## Prompt 9: Phase C2, Site content workflow

```
Read /home/joed/docu_repo/docs/UIM_Redesign_Rules.md, UIM_Design_Review.md (section 4.5, page frame and Hero & footer), UIM_Design_Audit.md (sections 4 and 6), and Phase C2 of UIM_Implementation_Plan.md. Follow the standing rules. Re-verify references first.

Scope: resources/views/admin/content.blade.php, edit-committee copy, and shared CSS/JS. Publishing currently publishes ALL changed SiteContent keys at once. Do not change that behavior; the UI must say so accurately. SiteContentPolicy::manage stays the only authorization boundary.

1. Action bar: make the Draft workspace bar sticky with Publish primary, Preview and Save draft secondary. Keep the existing data-confirm on Publish.
2. Review summary: replace the large "Pre-publish review" card with a one-line banner such as "3 sections have unpublished changes. Last published <date> by <user>. Review changes." (using the existing data). Add an amber dot to the tab of each changed section. The aggregate "Committees" section has no tab on this page, so show it as a row that links to the Committees admin page.
3. Publish confirmation: make the existing confirm text enumerate every changed section from server-rendered data, and say that all listed sections go live together. When nothing changed, say so.
4. Save-model copy: on Site content and Edit committee state clearly, near the actions: "Photos save to the draft immediately. Text changes save when you press Save draft." Fix the Edit committee copy that says details and portraits "save together".
5. Hero & footer tab: group fields as Identity (short name, contact email), Hero (welcome line, heading, motto), Footer (address, bottom note), with short fields side by side. Replace jargon labels (for example "hero eyebrow") with plain wording and a short helper text. Keep field names and validation unchanged.
6. Do not build a live split-view preview in this prompt.
7. Tests: PublishingTest asserts text such as "Draft changes to review" and "Publish". Update only for intentional changes and list each.

Stop and report per the rules.
```

---

## Prompt 10: Phase C3, Site content editors and logos

```
Read /home/joed/docu_repo/docs/UIM_Redesign_Rules.md, UIM_Design_Review.md (section 4.5, Navigation links, Leadership, Logos & branding), UIM_Design_Audit.md, and Phase C2/C3 of UIM_Implementation_Plan.md. Follow the standing rules. Re-verify references first.

Scope: resources/views/admin/content.blade.php, resources/views/admin/committee-edit.blade.php, resources/views/components/image-picker.blade.php, and related JS/CSS. Stored data formats do not change. The image upload/delete endpoints and the logo:{committeeId} slot stay as they are.

1. Navigation links: replace the raw "Link target" text input with a select of the site's existing section anchors plus a "Custom URL" option. The saved value format stays identical (for example #committees), and existing validation in UpdateContentRequest is unchanged. Show the column headers once instead of per row. Keep the Add link and Remove behavior; Remove keeps its accessible name ("Remove link") and its confirmation if one exists today.
2. Leadership: change the name-format advisory from red error styling to the amber advisory token and clearer wording ("This name is not in Surname, First, Middle format. It will still be saved."). Do NOT add automatic reformatting. Reduce the visual weight of the Replace/Remove buttons under each portrait.
3. Logos and branding: committee logos are edited on the committee page. In the Logos & branding tab keep the council logo editor; show the ten committee logos as a compact read-only grid (about 5 per row), each tile linking to that committee's edit page with the text "Edit on committee page". Remove the repeated Replace/Remove buttons from those tiles. Label the "Advanced" disclosure with what it actually contains (read the code first).
4. Edit committee: fold the logo editor into the Overview tab (top of "Committee details") and remove the separate Branding tab, so the page has Overview and Members tabs. Keep the same image-picker slot (logo:{committeeId}) so behavior and storage are unchanged. Update the data-editor-tab wiring and any JS that references the removed tab.
5. Tests: PublishingTest and any test or browser script that references the Branding tab or committee-logo upload on Site content. Update only for intentional changes, and list the browser selectors at risk.

Stop and report per the rules.
```

---

## Prompt 11: Phase C4, drag-and-drop ordering (changes save behavior)

```
Read /home/joed/docu_repo/docs/UIM_Redesign_Rules.md, UIM_Design_Review.md (section 4.7 Members), UIM_Design_Audit.md (sections 4 and 6), and Phase C3 of UIM_Implementation_Plan.md. Follow the standing rules. Re-verify references first.

This is the only prompt that changes save behavior, so it must be done carefully and tested. Ordering is presentation only; it must never affect permissions, accounts, roles, or authority records.

Scope: member rank within a committee (Edit committee, Members tab) and navigation link order (Site content). Committee display_order stays a numeric field.

1. Edit committee, Members: add drag-and-drop reordering using vanilla JS in public/js/pages/committee-rows.js. The numeric Display Order input becomes a hidden field updated from the visual order. ALWAYS provide keyboard-accessible "Move up" and "Move down" controls (drag must never be the only method), and announce moves through an aria-live region.
2. Server side: keep UpdateCommitteeRequest validation (integer 1-99) as a safety net. In CommitteeController@update, normalize member ranks to a deterministic 1..n sequence based on submitted order (stable: by submitted rank, then by position), so legacy duplicates such as 1,1,5,5,5 become 1,2,3,4,5. Preserve stable member_id and photo-slot association through add, remove, reorder, and a validation-error retry.
3. Remove the "Duplicate Display Order" banner and its JS warning, since duplicates can no longer arise from the UI. Keep server tolerance for legacy data. Update helper text; keep the note that order never grants permissions (as a tooltip or short caption).
4. Navigation links on Site content: same drag plus keyboard controls via public/js/pages/navigation-rows.js, persisting the order the same way it is stored today.
5. Add PHPUnit tests for: legacy duplicate ranks normalize to 1..n deterministically; reorder persists and reloads in the same sequence; removing then adding a member keeps the right portrait association; ranks never alter roles/authorities. Write them even if you can't run them here, and say so.
6. Update PublishingTest assertions that match "Display Order" (around lines 188-238) only for intentional changes.

Stop and report per the rules.
```

---

## Prompt 12: Phase C5, Members list and member profile

```
Read /home/joed/docu_repo/docs/UIM_Redesign_Rules.md, UIM_Design_Review.md (sections 4.8 and 4.9), UIM_Design_Audit.md (sections 4, 5 and 6), and Phase C3 of UIM_Implementation_Plan.md. Follow the standing rules. Re-verify references first.

Part 1: Members list (resources/views/admin/members.blade.php, avatar component, shared CSS). Do not change MemberAccountController scoping (role=member only), UserPolicy, or pagination.
1. Add a visible "Add member" button in the page header that opens the same modal/flow the quick action uses today.
2. Filters: keep the existing search, committee and Unassigned filters and their ids/data hooks (admin-member-search, data-member-filters). Add quick filter chips only for values backed by real account/assignment data (for example Project Head, Facilitating Officer, Secretariat). Never expose admin accounts or broaden committee visibility.
3. Visuals: "Unassigned" as an amber badge; leadership positions (Project Head, Facilitating Officer, Secretariat) as filled badges and plain Member as outlined; committee shown as small text. Avatar colors come from a fixed palette of brand tints instead of arbitrary hues. Do not invent a demo/test flag.

Part 2: Member profile (resources/views/member/profile.blade.php).
4. Replace the three tabs with one page of three sections: header (avatar, name, role/committee chips), Personal information, Password & security. Keep the same forms, endpoints and field names.
5. Photo: show the initials avatar as the fallback; keep the existing "Choose image" and "Upload photo" labels and image-picker behavior; make sure Upload is enabled once a file is chosen (check the current JS); add a short helper line for file types and size.
6. Password: rewrite the helper text to "Enter your current password, then choose a new one." Add a show/hide toggle (vanilla JS, keyboard operable) and the password requirements hint from the existing policy. Preserve the current password policy and any restriction for Google-only accounts exactly.
7. Show assignments as a read-only "Your roles" block ("managed by an administrator").
8. Tests: MemberAccountsTest, ProfilePhotoTest (asserts data-image-picker, "Choose image", "Upload photo"), PasswordPolicyTest. Preserve upload validation, the self-only boundary and policy checks; update only intentional label/markup assertions and list each.

Stop and report per the rules.
```

---

## Prompt 13: Phase D, responsive and accessibility polish

```
Read /home/joed/docu_repo/docs/UIM_Redesign_Rules.md, UIM_Design_Review.md (sections 2.8 and 5), and Phase D of UIM_Implementation_Plan.md. Follow the standing rules. This phase must not change permissions or business state.

Do a code-level audit and fix pass (do not run the browser suite; I will check visually):

1. Contrast: compute contrast ratios for the actual token values used by muted metadata text, table headers, placeholders, disabled buttons, status badges, and links on their backgrounds. List each pair with its ratio, and adjust the tokens that fall below 4.5:1 (3:1 for large text and UI borders). Show before/after values.
2. Focus: make sure every interactive element (nav items, tabs, table row links, icon buttons, drag handles, dialogs, the quick-action control) has a visible focus style and logical tab order; dialogs trap and restore focus. Fix gaps in shared CSS/JS.
3. Responsive: review CSS at 320, 390, 768, 1024 and 1440px for the pages changed in earlier phases. Fix overflow, clipped controls, overlapping sticky bars/floating control, and tables that do not collapse to stacked layout. Handle long names and three-digit counts (truncate or wrap sensibly).
4. Motion: confirm reduced-motion is respected by any animation or transition added in earlier phases.
5. Consistency sweep: sentence case labels, one term per concept, no leftover ALL-CAPS kickers on reviewed pages, status badges using the semantic tokens everywhere, destructive actions confirmed.
6. Produce docs/UIM_Redesign_Changelog.md summarizing what changed per phase and a short manual QA checklist (page by page, at 1440 and 390) for me to run.

Stop and report per the rules.
```

---

## Optional, later: visual snapshot tests

Skip for now. Once your QA environment works and the design is accepted, add a Playwright visual suite under the unified `browser-write` role with a fixed synthetic dataset. Then use `toHaveScreenshot()` baselines so future changes can't silently regress layout. I can write that prompt once the environment is ready.
