# UIM redesign changelog

This changelog summarizes the redesign prompts completed on branch `redesign`. It records code changes, not visual acceptance; use the checklist below for manual review.

## Changes by phase

| Phase | Summary |
|---|---|
| Prep | Added the guarded `VisualReviewSeeder`; it was not run. The redesign rules and prompt sequence remain the project guardrails. |
| A — Foundation | Added semantic status colors and title sizing, enabled plain page headers, simplified repeated headings, styled status badges with icon and text, clarified action labels, muted zero values, standardized navigation labels, named the floating quick-action control, and completed reviewed-list empty states. Site content now also uses the plain header. |
| B1 — Navigation | Grouped admin navigation under Overview, Work, People, and Public site; grouped member links under Overview, Work, and Account. Preserved routes, active checks, role/policy conditions, and the guest-request condition. Added plain-language descriptions. |
| B2 — Committees | Replaced the committee card grid with a responsive table, retained status wording, marked provisional rows “Needs confirmation,” and unified row actions. Reordered committee editor fields, clarified the Google Forms link label, and added save-state guidance. |
| B3 — Request lists | Reworked document and committee request cards into compact rows. Titles open the existing detail dialogs; status badges, identifiers, requester, submitted age, direction/committee, and existing workflow data remain available. Preserved result/filter hooks and modal actions; updated affected browser selectors without running the browser suite. |
| B4 — Dashboard | Replaced duplicate KPI tiles with action items and a static-count strip. Workload now reflects current open states (Pending, Overdue, Assigned, Awaiting completion); Completed is omitted. Activity is actor-first and grouped by Manila day. Empty expiring-share content collapses to a muted line. Unassigned and expiring-share tiles use their existing authorized queues because the app has no exact filters for those counts; no new filter behavior was added. |
| C1 — Analytics | Mounted date/committee filters in the top-nav contextual filter control, added 7/30/90-day presets and period labels, five accessible tabs, and CSS-only charts with equivalent “View as table” disclosures. Analytics keeps Submitted and Completed period totals, distinguishing them from the Dashboard’s live open-state workload. The pending-request list was removed; workspace signals only appear when non-zero. |
| C2 — Site content workflow | Made the draft toolbar sticky, added changed-section and publication-attribution summary, amber tab indicators, a Committees review link, and a server-rendered publish confirmation that lists the sections going live together. Grouped Identity, Hero, and Footer fields and clarified when photo and text changes save. |
| C3 — Editors and logos | Added a section-anchor selector with Custom URL support, retained the leadership name advisory, and changed committee logos on Site content to read-only links. The council logo remains editable there; each committee logo is edited in Overview on its committee page. The committee Branding tab was removed. No “Advanced” disclosure existed to relabel. |
| C4 — Ordering | Added drag-and-drop plus keyboard Move up/Move down controls and live announcements for committee members and site navigation. Member ranks persist as a normalized 1..n sequence, sorted deterministically by submitted rank then position. Stable member IDs keep portrait associations through reorder, remove/add, and validation retries; ordering does not change assignments, roles, or workflow authorities. |
| C5 — Members and profile | Added an Add member header action and data-backed quick filters for Project Head, Facilitating Officer, and Secretariat. Styled assignment and unassigned badges, and rebuilt Profile as one page with personal/photo/roles and security sections. Added keyboard-operable password visibility controls and a policy hint while retaining Google-only restrictions and existing form endpoints. |
| D — Polish | Raised low-contrast placeholders and UI borders, made disabled states legible without opacity, standardized status colors, increased small interactive targets to 44px, stacked committee rows below the 1024px portal boundary, and added responsive layouts for the new charts, rows, and controls. New interactions have visible focus; no new animation was added. |

## Contrast checks

Ratios use WCAG relative luminance calculations for the CSS colors in `resources/views/layouts/base.blade.php`. Normal text targets 4.5:1; meaningful UI borders target 3:1.

| Pair | Before | After | Result |
|---|---:|---:|---|
| Muted metadata `#4C5752` on portal white `#FFFFFF` | 7.52:1 | 7.52:1 | Pass |
| Muted metadata `#4C5752` on page paper `#F7F3EB` | 6.80:1 | 6.80:1 | Pass |
| Table metadata label `#6A746F` on raised white card `#FFFFFF` | 4.84:1 | 4.84:1 | Pass |
| Table header `#4C5752` on white | 7.52:1 | 7.52:1 | Pass |
| Placeholder `#8A938E` on white → `#4C5752` | 3.16:1 | 7.52:1 | Pass after change |
| Disabled primary button text/background on white (composited at 60% opacity) → `#4C5752` on `#F1F2F1` | 3.06:1 | 6.70:1 | Pass after change |
| Disabled button text on public `#EFE8D7` | 3.06:1 | 6.16:1 | Pass after change |
| Pending `#92400E` on `#FEF3C7` | 6.37:1 | 6.37:1 | Pass |
| Info `#075985` on `#E0F2FE` | 6.59:1 | 6.59:1 | Pass |
| Success `#166534` on `#DCFCE7` | 6.49:1 | 6.49:1 | Pass |
| Danger `#991B1B` on `#FEE2E2` | 6.80:1 | 6.80:1 | Pass |
| Neutral `#475569` on `#F1F5F9` | 6.92:1 | 6.92:1 | Pass |
| Pine link `#1E4E3C` on white / page paper | 9.50:1 / 8.59:1 | 9.50:1 / 8.59:1 | Pass |
| UI border `--line` white / paper: `#D9D0BC` → `#7E8984` | 1.53:1 / 1.39:1 | 3.62:1 / 3.27:1 | Pass after change |
| UI border `--line-soft` on white: `#E4DCC9` → `#7E8984` | 1.37:1 | 3.62:1 | Pass after change |
| Strong border `--line-strong` on white: `#B9AD95` → `#66716C` | 2.22:1 | 5.07:1 | Pass after change |

The status-pair checks use the configured semantic background/text tokens. Disabled button states now use `--paper-2`, `--ink-soft`, and `--line-strong` at full opacity. Decorative color alone is not used to identify workflow state; status badges retain text and icons.

## Manual QA checklist

At **both 1440px and 390px**, check each page below. Also check 320px, 768px, 1024px, and 1440px during the responsive sweep.

- [ ] **Admin dashboard — Adviser/sensitive admin:** action tiles and existing destinations; live workload bars, “Show all committees,” table disclosure, actor-first activity groups, and empty expiring-share line.
- [ ] **Admin dashboard — Executive:** only authorized document details and assigned request subjects; no member/document totals or cross-committee requester identity.
- [ ] **Analytics:** top-nav filter control opens From/To/Committee filters; Last 7/30/90 presets preserve committee selection; selected period is clear; tabs and every chart’s equivalent table work; no requester identity or duplicate pending-request list.
- [ ] **Admin document requests:** compact rows at both roles, correct single direction, title opens existing details, Cancel confirmation remains, filters and async results still work.
- [ ] **Committee requests — admin and member:** compact rows, stage and available waiting-on data, Unassigned/imported indicators, title opens details, all existing workflow actions/modals still work.
- [ ] **Committees:** logo/name/status/people/request-form/action columns; provisional “Needs confirmation”; all actions look consistent; rows stack without horizontal scrolling below 1024px.
- [ ] **Edit committee — Overview:** ordered fields, request link label, logo picker in Overview, draft save and publish guidance.
- [ ] **Edit committee — Members:** drag and Move up/Move down both reorder; live announcement; photo remains with the same member after reorder/remove/add and validation retry; save bar stays clear of quick actions; ordering does not change roles.
- [ ] **Site content — toolbar and Review changes:** sticky controls, changed count and last-published attribution, section names in Publish confirmation, Committees link, and no-change message.
- [ ] **Site content — Navigation:** section selector saves the same anchor values; Custom URL retains existing values; Add/Remove, reorder, keyboard controls, and errors keep their values.
- [ ] **Site content — Hero & footer / Leadership / Logos & branding:** Identity/Hero/Footer grouping, plain labels, leadership advisory, council logo editor, read-only committee logo links, and photo/text save-timing copy.
- [ ] **Members:** Add member opens the existing modal; search/committee/unassigned filters and position chips preserve scope; assignment badges, unassigned state, avatar fallback, and pagination are clear.
- [ ] **Member profile:** initials fallback, Choose image/Upload photo flow and file helper; Your roles is read-only; password show/hide works by keyboard; policy hint is accurate; Google-only account remains locked to Google password management.
- [ ] **Accessibility and motion:** tab/keyboard order, visible focus, dialogs’ focus trap/restore, labels and announcements, reduced-motion behavior, long names/counts, and destructive confirmations.

## Verification limits

Static checks (Pint, PHP/JS syntax checks, Blade syntax compilation, and `git diff --check`) are run during implementation. PHPUnit and browser suites are not run here: the project PHPUnit wrapper invokes `migrate:fresh`, which the standing safety rules prohibit, and the redesign rules prohibit the browser suite. Run the manual checklist before visual acceptance.
