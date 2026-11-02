# CHS SC · UIM — Design Review and Redesign Recommendations

Reviewed from 19 screenshots (3 are duplicates, so 16 unique screens): Admin Dashboard, Analytics, Document requests, Committee requests, Site content (4 tabs), Committees (list + Edit CADS ×3 tabs), Members, and the member-side Profile (3 tabs).

**Not yet seen, and probably where the biggest wins are:** the Documents (DMS) browser, document detail/share dialogs, My Tasks, the member dashboard, request submission and review screens, the login page, and the public site. Send those next.

---

## 1. The short diagnosis

Your instinct is right. The app is **structurally clean but visually flat**. Nothing is broken, but nothing tells the eye where to look. Five root causes show up on almost every screen:

| # | Root cause | Where it shows up |
|---|---|---|
| 1 | **Everything has the same visual weight.** Same border, same radius, same type size, same button style. | All screens |
| 2 | **Too many wrappers.** Page title sits in its own card. Sections sit in cards. Stats sit in cards inside cards. | Dashboard, Analytics, all lists |
| 3 | **Every section repeats its label 3–4 times.** Page title → ALL-CAPS eyebrow → section heading → description → divider. | Dashboard, Analytics, Members, Committees, Logos |
| 4 | **Numbers without meaning.** Zeros look as important as real data. Charts are single bars. Tables are 98% zeros. | Dashboard, Analytics |
| 5 | **Button and status hierarchy is inverted or absent.** "Save draft" is primary while "Publish" is outlined. "Replace" and "Remove" look identical. Status pills are one color. | Site content, Committees, lists |

Fixing those five at the **design-system level** (tokens + a handful of Blade components) will change the feel of the whole app faster than redesigning screen by screen. Section 3 covers that. Section 4 goes screen by screen.

Priority tags used below: **P1** = do first, high impact and low effort. **P2** = important, moderate effort. **P3** = polish.

---

## 2. Global issues (apply everywhere)

### 2.1 Page header: the "title card" wastes the most valuable space
Every page opens with a ~120px bordered card containing only a very large title, an underline, and an (i) icon. On the Dashboard the title is "Admin workspace" in a card with nothing else in it.

- **P1** Remove the card. Use a plain header: `H1 (28px semibold)` + one-line description + the page's **primary action on the right**.
- **P1** Drop the breadcrumb when it only repeats the sidebar ("Workspace / Dashboard"). Keep breadcrumbs only for pages two or more levels deep (Committees → Edit CADS). Right now Edit CADS shows **two** breadcrumbs (top bar and inside the card).
- **P2** Keep the (i) help icon, but make it a popover with the page's help text.

### 2.2 The eyebrow + heading + description stack
Example from the Dashboard: `NEEDS ATTENTION` → "Pending work" → "Items that may need an officer's next action." → divider → content. That is four lines before any data. On Members it's worse: page title "Member accounts" → eyebrow "MEMBERS" → H2 "Member accounts" → "13 members".

- **P1** Delete the eyebrows. They are tracked-out ALL-CAPS labels above every heading, which is a common template tell and carries no information the heading doesn't.
- **P1** Use **heading + optional one-line description**, no divider. If the section needs an action, put it on the same row as the heading.
- Rule of thumb: if the heading repeats the page title, delete the heading.

### 2.3 Cards inside cards, borders everywhere
Thin beige borders surround the page title, every section, every stat tile, every list item, and every form group. Borders only add information when they separate things that aren't otherwise separated.

- **P1** Pick **one** container level. Page background `#F7F8F7`-ish, content sections as white surfaces with a single subtle border or shadow, and **no cards inside those**. Stat tiles become dividers or tinted blocks, not bordered boxes.
- **P2** Use whitespace (24–32px between sections, 12–16px within) instead of dividers and underlines.

### 2.4 Typography has no hierarchy
Page titles are roughly 40px in a light weight, while body copy is about 14px. That is a huge jump with nothing in between. Section titles, KPI numbers, table headers, and meta text are all close in weight.

**Suggested scale** (you appear to be using Inter, which is fine; just use it with real contrast):

| Role | Size / line | Weight | Notes |
|---|---|---|---|
| Page title | 28 / 36 | 600 | Down from ~40 |
| Section title | 18 / 28 | 600 | |
| Card/sub title | 15 / 24 | 600 | |
| Body | 14 / 22 | 400 | |
| Meta / caption | 12 / 16 | 400–500 | Check contrast (see 2.8) |
| KPI number | 28–32 / 1.1 | 600 | Use `font-variant-numeric: tabular-nums` |
| Table header | 12 / 16 | 600 | Sentence case, muted. Not ALL-CAPS. |

### 2.5 Color: one green doing five jobs
Dark green is your brand color, the primary button, the link color, the active nav indicator, **and** the color of the "Changed" status on Site content (which actually means "needs review"). When the same color means "brand", "click me", and "good", it stops meaning anything.

- **P1** Keep the green for brand and primary actions only.
- **P1** Add a **semantic status palette**, each with a tinted background + stronger text color + icon, so status never relies on color alone:

| Meaning | Used for | Starting point (replace with your own tuning) |
|---|---|---|
| Neutral | Draft, Submitted, Unassigned | gray bg / slate text |
| Attention / pending | Pending, Changed, Awaiting | amber bg `#FEF3C7` / text `#92400E` |
| In progress | Assigned, Under review | blue bg `#E0F2FE` / text `#075985` |
| Success | Approved, Completed, Published | green bg `#DCFCE7` / text `#166534` (a lighter green than the brand) |
| Danger | Overdue, Declined, Rejected, Error | red bg `#FEE2E2` / text `#991B1B` |

- **P2** Define these as CSS variables (`--status-pending-bg`, etc.) so one change updates every badge.

### 2.6 Navigation and naming
Admin sidebar: 14 items across 4 groups. Problems:

- Three separate request inboxes (Document requests, Committee Requests, Guest Requests) sit as siblings.
- "Members", "Council roster", and "Administrator access" are three people pages with no obvious difference.
- "Committees" lives under **Publishing**, but it is also where you manage people and request forms.
- Capitalization is inconsistent: nav says "Committee Requests", the page title says "Committee requests".
- Member sidebar has "Guest Requests", "Requests", and "Committee Requests". A member can't tell what plain "Requests" is, and the admin calls the same thing "Document requests".
- Status vocabulary drifts: documents use **Declined**, guest requests use **Rejected**.

**Proposed admin sidebar (≈10 items):**

```
Overview
  Dashboard
  Analytics
Work
  Requests          [2]   ← one page, tabs: Committee · Document access · Guest
  Documents
People
  Members                 ← accounts
  Committees              ← incl. committee roster/directory
  Administrator access
Public site
  Site content            ← hero, nav, leadership, logos
  Committee pages
```

- **P1** Sentence case everywhere. One word per concept ("Declined" *or* "Rejected", not both).
- **P2** Merge the three request inboxes into one **Requests** page with tabs and a count badge on the nav item.
- **P2** Clarify Members vs Council roster. If one is login accounts and the other is public-facing profiles, name them that way ("Accounts" vs "Public roster") and link the records to each other.
- **P2** Rename the group "Publishing" to **"Public site"**, which is what it actually is.
- **P2** On the member sidebar, use the same names as the admin's: "Document access", "Committee requests", "Guest requests".

### 2.7 The floating "+" button
A green "+" FAB appears bottom-right on **every** page, including Analytics and Members, with no label. It also **overlaps content** on Edit CADS (Overview and Branding tabs), sitting on the card's edge.

- **P1** Remove it, or make it a labeled, contextual primary action ("New request", "Upload document", "Add member") placed in the page header. A labeled button in the header is more discoverable than an unlabeled FAB and never covers content.
- If you keep a global quick-create, make it a labeled "＋ New" button in the top bar with a menu.

### 2.8 Top bar inconsistency and contrast
- Dashboard and Site content have no search; Documents/Members/Requests do. Analytics shows a "2" badge and filter icon with no visible meaning (presumably an active-filter count).
- **P2** Standardize: global search on every page, notifications bell, avatar menu showing name **and role/committee** (the member view shows only the name).
- **P2** Run a contrast checker on: 12px gray meta text, table headers, the disabled "Upload photo" button, and placeholder text. A few of these look close to or below 4.5:1.

### 2.9 Zero states and empty states
- **P1** Zero values should recede: muted gray, "–" instead of "0" in tables, smaller tiles.
- **P1** Build one `EmptyState` component (icon, one-line explanation, one action). Currently "Active cross-committee shares" shows a heading and nothing below it, which looks broken. "Expiring access" shows a half-width empty box.

### 2.10 Buttons
- **P1** One primary per view. Secondary = outline. Tertiary = text link. Destructive = red text, **with confirm or undo**.
- Currently "Replace" and "Remove" are equal-weight outlined rectangles stacked full-width under every portrait and logo (21 such buttons on Logos & branding alone).
- **P2** Use icon buttons (camera, trash) on hover/focus overlays for image actions, with tooltips.

### 2.11 Seed data hurts the review
`asdasdasdasd`, `sdfsdf`, "UIM Intergration Test", `DEMO-CAMS` identifiers, "Council Directory Committee 01–07" placeholders. Before judging layouts, seed **realistic** data (30+ documents, 15–20 requests across statuses and committees, 3 overdue items). Charts and tables look broken on near-empty data even when the design is fine.

---

## 3. Design tokens to define once (Laravel/Blade friendly)

Put these in one CSS file as custom properties and build Blade components on top. This is the cheapest path to a consistent redesign without adding a framework.

```css
:root {
  /* brand (swap in your real hex) */
  --brand-700: #1F4D3A;
  --brand-600: #2A6650;
  --brand-50:  #EEF5F1;

  /* neutrals */
  --bg:        #F6F7F6;
  --surface:   #FFFFFF;
  --border:    #E3E6E3;
  --text:      #17201B;
  --text-muted:#5A645E;

  /* radius / spacing */
  --radius-sm: 6px;
  --radius-md: 10px;
  --space-1: 4px; --space-2: 8px; --space-3: 12px;
  --space-4: 16px; --space-6: 24px; --space-8: 32px;
}
```

**Blade components worth building (in this order):**
1. `<x-page-header title description>` with an `actions` slot
2. `<x-badge status="pending|success|danger|info|neutral">`
3. `<x-button variant="primary|secondary|ghost|danger">` and `<x-icon-button>`
4. `<x-empty-state icon title action>`
5. `<x-stat label value trend href>`
6. `<x-data-table>` (sortable header, row link, mobile-card fallback)
7. `<x-filter-bar>` (search + status chips + date range)
8. `<x-drawer>` (side panel for details, so list pages don't navigate away)

---

## 4. Screen-by-screen review

### 4.1 Admin Dashboard

**What's working:** The "Needs attention" idea is the right instinct. Recent activity is genuinely useful. Left nav is readable.

**Problems**
- **Nine stat tiles** in two stacked rows, with overlap: "Pending committee requests: 2" (top) and "Committee requests: 2" (second row) are the same number. Overdue appears as a tile *and* a table column.
- All tiles are the same size, so "9 Documents managed" (informational) has the same weight as "2 Unassigned requests" (needs action).
- The workload table is 10 committees × 5 columns = **50 cells, one of which is non-zero**. It says almost nothing and takes about 450px.
- Recent activity reads "Submitted / Budget request · Former member". The action comes first and the actor is buried. There are no icons or status colors, and rows aren't visibly clickable.
- "Expiring access" is half the row width for a single empty message.
- No chart or visual trend anywhere.

**Recommendations**
1. **P1 Split "action" from "information."** The top row becomes **only things that need a human**: Unassigned requests, Pending committee requests, Pending document access, Overdue, Shares expiring. Each is a clickable tile that deep-links to a filtered list. Tiles with 0 turn muted; non-zero turn amber (red for Overdue).
2. **P1 Demote static counts** (Documents, Members, Committees) into a quiet one-line strip, or drop them and rely on those pages' own headers.
3. **P1 Replace the workload table** with a horizontal stacked bar per committee (pending / assigned / awaiting / completed), sorted by activity, **only showing committees with activity** plus a "Show all 10" link. Use "–" for zeros.
4. **P2 Rewrite activity as sentences:** "**Demo CFIM Member** submitted *DEMO CFIM Budget Plan 2026*" with a colored dot or icon per event type, grouped by day ("Today", "Last week"), each row linking to the item.
5. **P2 Collapse empty widgets.** If no share links expire, show a single muted line, not a half-width card.
6. **P2 Add small visuals that earn their place:** a 30-day sparkline in the "Pending committee requests" tile; a "requests by age" bar (0–2 days, 3–7, 8+) so stale items are obvious.

**Wireframe**
```
Good morning, Administrator                               [ + New ▾ ]
Here's what needs you today.

┌ Unassigned ─┬ Pending ───┬ Doc access ─┬ Overdue ────┬ Expiring ───┐
│  2  →       │  2  ▁▂▃    │  0  (muted) │  0  (muted) │  0  (muted) │
└─────────────┴────────────┴─────────────┴─────────────┴─────────────┘

Requests by committee · last 30 days              Open analytics →
CFIM   ████████░░░░  2 pending
Show all 10 committees ⌄

Recent activity                          │ Share links
Today                                    │ No links expiring in 7 days
● Demo CFIM Member submitted DEMO CFIM…  │
Last week …                              │
```

---

### 4.2 Analytics

**What's working:** The content grouping (requests / documents / guest queue / access) is sensible. The "counts only, no requester identity" privacy note is a good touch.

**Problems**
- It's a **single 2,400px scroll with 11 stacked sections**, and many repeat the Dashboard (pending requests, by-committee workload).
- "Charts" are single horizontal bars: "Requests submitted" shows one bar for 2026-10, "Monthly uploads" the same. That's a number with a bar behind it, not a trend.
- "Request distribution" is one row: "Pending 2".
- "Selected period" is mentioned in six places, but **the period selector isn't visible**. It's apparently behind the top-bar filter icon.
- Tables everywhere: Workspace signals is a 3-row table; File distribution is a list of counts.
- "Document activity in range: 19" is ambiguous (activity = uploads + downloads + shares?).

**Recommendations**
1. **P1 Define the difference:** Dashboard = *what to do now*. Analytics = *how are we doing over time*. Remove duplicated blocks from Analytics (pending list, workload table) or turn them into charts.
2. **P1 Put a visible date-range control at the top** (segmented: 7d / 30d / 90d / Custom) plus a committee filter. Make it sticky.
3. **P1 Use tabs instead of one long scroll:** `Overview · Requests · Documents · Guest & CADS · Access`.
4. **P2 Match each dataset to a real chart:**

| Current | Replace with |
|---|---|
| Requests submitted (one bar) | Column chart by week/month, with previous period as a faint line |
| Request distribution | Stacked bar or donut by status |
| Workload by committee | Horizontal stacked bars (pending/assigned/awaiting/completed), sorted |
| Documents by committee | Horizontal bar |
| File distribution (TXT 4, DOCX 2…) | Donut or horizontal bar with % |
| Monthly uploads | Column/area chart |
| Guest queue | Funnel or step bar: Submitted → Approved → Receipt sent → Fulfilled |
| Access-request outcomes | Small stacked bar (approved / declined / pending) |
| Workspace signals | Alert chips at the top of the page, only when non-zero |

5. **P2 Add deltas to KPI tiles** ("▲ 2 vs previous 30 days").
6. **P2 Keep an accessible "View as table" toggle** under each chart. Your tables aren't wasted; they become the accessible fallback and export source.
7. **P3 Implementation:** Chart.js (via Vite) or hand-rolled inline SVG for bars/sparklines. Both work fine with Blade. Be honest in design reviews: with 9 documents and 2 requests every chart looks empty, so seed data first (see 2.11).

---

### 4.3 Document requests

**Problems**
- One list item rendered as a large card that fills half the width, leaving the rest blank. This pattern won't scale to 30 requests.
- **Direction is shown twice** ("CFIM → CHEAR" as a chip and again in the meta row).
- The "REQ" icon tile adds nothing; every item has the same one.
- The "Declined" pill uses an (i) info icon, which reads as "information," not "declined."
- No filters or sort. "1 item" is the only control.
- "Active cross-committee shares" has a heading and a sentence, then nothing. The sentence ("Grant metadata only. File access requires independent authorization.") is system jargon.

**Recommendations**
1. **P1 Use a table on desktop** (cards on mobile): `ID · Subject · From → To · Requester · Status · Age`. Add status filter chips with counts (`All · Pending 0 · Approved 0 · Declined 1`), pending first by default.
2. **P1 Open details in a side drawer** instead of a new page, so reviewers can work down the list.
3. **P1 Status badge** with a proper icon (✕ for declined, ✓ for approved, clock for pending) and the semantic colors from 2.5.
4. **P2 Empty state** for shares: "No active shares. When a document request is approved, the share appears here."
5. **P2 Plain-language copy:** "People listed here can see that a document exists. They still need file-level permission to open it."

---

### 4.4 Committee requests

**Problems**
- Both cards are titled **"Budget request / reimbursement"**, which is the form type, not what was requested. A reviewer can't tell them apart without opening each.
- "CFIM" appears twice per card (icon tile + chip). Meta chips ("Funds request | Imported submission") are separated by pipes and add noise.
- Each card has a heavy filled **View details** button. Repeating the primary button on every card dilutes it.
- No sense of **where in the workflow** each request is. The whole point of this module is the Project Head → Facilitating Officer chain. Nor is "waiting on whom" or "unassigned" visible, even though the Dashboard counts 2 unassigned.
- No filters, sort, or search state.

**Recommendations**
1. **P1 Show the stage.** Add a compact stepper to each row: `Submitted → Project Head → Facilitating Officer → Approved → Completed`, with the current step highlighted and "Waiting on: Demo CFIM Project Head."
2. **P1 Show what was asked for:** project/purpose and amount (for funds requests) as the row's primary text. Form type becomes a small label.
3. **P1 Table view with filters:** status, committee, assignee, overdue, imported vs internal (as a filter, not a chip on every row).
4. **P2 Unassigned badge + inline "Assign" action** for admins.
5. **P2 Optional kanban view** (columns = stages). It maps directly onto your approval chain and gives you the "graph-like" visual you're missing, with real utility.
6. Whole row/card is the link. Keep filled buttons for real decisions (Approve / Return / Decline) inside the detail drawer.

---

### 4.5 Site content (4 tabs)

#### Page frame (all tabs)
**Problems**
- **Button hierarchy is inverted:** "Save draft" is the filled primary, **"Publish" is the weakest-looking button**, yet publishing is the consequential action.
- The "Pre-publish review" card takes ~270px on every tab and lists "Council and hero — Changed · Leadership — Changed · Committees — Changed" as plain text. "Changed" is in brand green, which reads as success rather than "needs review." "Committees" is listed, but there is no Committees tab here.
- Mixed save models: text needs "Save draft," but images "update the draft immediately." Users can't predict what is saved.

**Recommendations**
- **P1** Make **Publish** the primary button, **Preview** secondary, **Save draft** secondary/ghost. Make the bar **sticky**.
- **P1** Collapse the review card into a one-line banner: `3 sections have unpublished changes · Last published Oct 16 by Administrator · Review changes`. Add amber dots to the affected **tabs**. Make "Committees" link to the committees page.
- **P1** Make **Publish** open a confirm dialog listing what will change (3 sections).
- **P2** Unify saving: either autosave drafts everywhere with a "Saved 2s ago" indicator, or require explicit save everywhere.

#### Hero & footer
- 7 full-width fields in one long column, with only "Council and hero" and "Footer" as group headings.
- Labels use designer jargon: "Welcome line (hero eyebrow)."
- **P1** Group into Identity / Hero / Footer, put short fields side by side, and use plain labels with helper text ("Small text above the main heading").
- **P2 Add a live preview panel** (split view: form on the left, mini public-site hero on the right). For a CMS this is the single highest-value addition: admins see what they're changing without leaving the page.

#### Navigation links
- Raw anchors (`#committees`) as "Link target" expose implementation detail. "Label" and "Link target" repeat on every row.
- **P1** Replace raw anchors with a dropdown of site sections ("Committees", "Leadership", "Contact") plus a "Custom URL" option.
- **P2** Show column headers once, add drag handles for reordering, replace the big "Remove" buttons with icon buttons plus undo.

#### Leadership
- The Adviser's name triggers a **red** warning ("doesn't match Surname, First, Middle. Data is unchanged — update it only if needed"). It's advisory, not an error, so red is wrong, and it contradicts itself ("this is wrong" / "leave it").
- The portrait is paired with two full-width outlined buttons that are about as tall as the photo.
- **P1** Make it an amber hint with a one-click **"Format as Balboa, Marwin Paul B."** action.
- **P2 Better data model:** store `prefix / last / first / middle / suffix` as separate fields and format at display time. Titles like "Mr." and the Adviser then stop breaking the validation rule.
- **P2** Image actions as hover icon buttons; add drag-to-reorder for display order.

#### Logos & branding
- 1 council logo + 10 committee logos, each with Replace + Remove = **21 large buttons**, plus a three-level heading stack (eyebrow → "Presentation assets" → description → "Council logo"/"Committee logos").
- Committee logos are **editable here and again on each committee's Branding tab**. Two places to change the same asset.
- The "Advanced" accordion doesn't say what it contains.
- **P1** Compact logo grid: thumbnail tiles, 5 per row, actions on hover/click, no repeated buttons.
- **P1** Pick one source of truth (suggest the committee's own page) and have the other view link to it.
- **P2** Label "Advanced" with what's inside ("Image sizing and file rules").

---

### 4.6 Committees (list)

**Problems**
- Page title "Committee management" → eyebrow "DIRECTORY" → H2 "Committees" → "10 committees." Four lines to say one thing.
- Ten committee **cards**: 3 operational (green top border), 7 "Directory only." The 7 placeholders use **larger** description text ("Provisional record · confirm official name and abbreviation.") than the real descriptions, so the weakest content is loudest.
- Button labels differ for the same level of action: "Open committee" (filled) vs "Edit record" (outlined).
- You have committee **logos**, but the cards use a generic people icon.

**Recommendations**
1. **P1 Switch to a table**: `Logo · Abbreviation · Name · Status · People · Request form · Updated · ⋯`. Ten rows fit one screen, and it's scannable.
2. **P1 Status as badges:** `Operational` (success) vs `Needs confirmation` (amber) with a **"Confirm details"** action. A placeholder should look like a to-do, not a finished card.
3. **P1 One action label.** Row click opens the committee; the kebab menu holds Edit/Archive.
4. **P2** Use the real logos as thumbnails.

---

### 4.7 Edit committee (Overview / Members / Branding)

#### Overview
- Field order is illogical: Abbreviation, Request form, Display order, **then** Full name. Display order sits alone in a half-width box.
- "Public Google Form URL" is clear, but note it conflicts with the product principle of replacing Google Forms. Label it "Public request form link (optional)" to signal it's for external/guest use.
- The Save/Cancel bar is a **separate card at the bottom** and scrolls out of view. Saving a draft here doesn't tell you where to publish.
- **P1** Order: Full name → Abbreviation → Description → Request form → Public form link. Move Display order into a drag-to-reorder on the list.
- **P1** Sticky save bar, with a "Draft saved · Publish from Site content →" message.

#### Members (the most urgent screen in this group)
- Red banner: **"Duplicate Display Order values found"**. The current values are 1, 1, 5, 5, 5. Asking an admin to hand-edit numbers 1…n is the cause of the error.
- **Each member card has two "Remove" buttons**: one under the portrait, one next to the fields. The labels are identical, but presumably one removes the photo and the other the member. That's a destructive-action trap.
- 5 members take ~1,000px. At 12+ members this is a very long scroll.
- Committee head gets the same large card as everyone else.
- **P1** Replace "Display Order" number inputs with **drag-and-drop ordering**. The duplicate-order error then cannot happen, so you can delete the banner and the helper text.
- **P1** Rename and separate: icon-only "Remove photo" on the portrait; "Remove member" in a ⋯ menu, with a confirm dialog.
- **P2** Compact rows: 48px photo, name, position dropdown, drag handle, ⋯ menu. About 400px for 5 people instead of 1,000.
- **P2** Move the "Order never grants permissions" note to a tooltip.
- **P2** Clarify how these public-roster entries relate to login accounts on the Members page. If they're separate records, show a "Linked account" chip or a link action.

#### Branding
- A tab with one logo and a lot of empty space, and it duplicates Site content → Logos & branding.
- **P1** Fold the logo into the Overview tab (top-left of Committee details) and reduce to **two tabs: Details · Members**.

---

### 4.8 Members (accounts)

**What's working:** It's a real table with avatars, emails, and assignment pills. The structure is right.

**Problems**
- Triple repetition of the title: "Member accounts" (page) → "MEMBERS" (eyebrow) → "Member accounts" (H2).
- No visible **Add member / Invite** button, only the unlabeled FAB.
- Columns are only *Member* and *Assignments*. There's no account status (active/invited/disabled), last login, or admin/executive level.
- No filters (by committee, role, unassigned). A search box exists in the top bar.
- Two accounts ("Dana cfim", "Test User") are **Unassigned**, shown as neutral gray pills. That's a to-do for an admin and should look like one.
- Demo/test accounts are mixed with real ones, with no way to tell them apart or hide them.
- Avatar colors (purple, teal, blue, olive) look random and partly off-palette.
- Every role pill has the same outlined style, so leaders and members look identical.

**Recommendations**
1. **P1** Delete the repeated headings. Header: "Members" + count + **[ + Add member ]**.
2. **P1** Add filter chips: `All · Unassigned · Project Heads · Facilitating Officers · Executives`, and a committee dropdown.
3. **P1** Make "Unassigned" an amber badge. Add a "Test/Demo" neutral tag, plus a "Hide demo accounts" toggle that you can use during testing and remove at launch.
4. **P2** Differentiate roles: Project Head and Facilitating Officer as filled badges, Member as outlined. Committee as small text, role as the badge.
5. **P2** Add columns: Status, Last active. Add sorting.
6. **P3** Avatar color from a fixed 5-color brand-tint palette (or by committee) instead of random hues.

---

### 4.9 Member-side Profile (3 tabs)

**Problems**
- Two fields (name, email) are split from a photo upload and a password form into **three tabs**. That's over-structured for a short page.
- Photo tab: a bare gray box with a tiny icon and "No image" in the top-left corner; three buttons (`Choose image`, `Clear`, `Upload photo`), the last of which is a **low-contrast disabled** state.
- Password: "Leave nothing blank: all three fields are required" is confusing wording. No show/hide toggle, no requirements hint.
- Top bar shows only "Demo CFIM Member." The role/committee is only visible in a chip in the form.
- Sidebar: "Guest Requests", "Requests", "Committee Requests" (see 2.6).

**Recommendations**
1. **P1** One page, three sections, no tabs: avatar + name header (click the avatar to change the photo) → Personal information → Password.
2. **P1** Photo: show the initials avatar as the fallback, make it a **drag-and-drop** zone with preview (and a 3:4 crop if you need that ratio), and enable Upload once a file is chosen.
3. **P1** Password copy: "Enter your current password, then choose a new one." Add show/hide, a requirement hint, and inline validation.
4. **P2** Move "Your roles" into its own read-only block: "CFIM · Member — managed by an administrator."
5. **P2** Show committee/role under the name in the top-bar avatar menu.

---

## 5. Suggested order of work

**Phase A: Foundation (≈1–2 days; changes how everything feels)**
1. Tokens (color, type scale, spacing) + status palette
2. `x-page-header`, remove the title card, eyebrows, and duplicate headings
3. Button hierarchy; fix "Publish" vs "Save draft"
4. Remove/reposition the FAB
5. Sentence-case and vocabulary cleanup (Declined vs Rejected, etc.)
6. Empty-state component; muted zeros

**Phase B: Structure**
7. Sidebar IA (merge Requests, rename "Public site")
8. `x-data-table` + filter bar + drawer; convert Document requests, Committee requests, Committees, Members
9. Dashboard rebuild (action tiles, stacked bars, sentence activity)

**Phase C: High-value features**
10. Analytics tabs + real charts + visible date range
11. Site content split-view live preview, sticky action bar, publish confirm
12. Drag-and-drop ordering for members and navigation links

**Phase D: Polish**
13. Mobile pass at 390px (tables → cards, sidebar behavior), keyboard focus, contrast
14. Seed realistic demo data and re-screenshot everything

---

## 6. Protecting your tested work during the redesign

Your PHPUnit and Playwright suites passed their authorized scope, so treat them as a safety net while you change the UI:

- **Renaming labels will break text-based locators.** Prefer `getByRole` / `data-testid` for the elements you expect to restyle, and update tests deliberately when you rename ("Committee Requests" → "Committee requests" is enough to fail a case-sensitive text match).
- **Run the Playwright suite after each phase**, not at the end, so failures point to one change.
- **Add visual snapshots** (`expect(page).toHaveScreenshot()`) for 6–8 key pages once Phase A lands, so later phases don't silently regress layout.
- **Redesign changes behavior in three places:** merging the request inboxes, switching ordering to drag-and-drop, and the new publish confirm. Re-test those flows manually in your function-by-function pass.
- Do the manual-testing pass with **realistic seed data**, so you catch layout failures (long names, 40-row tables, 3-digit counts) at the same time.

---

## 7. What I'd like to see next

To extend this review to the rest of the app, please send screenshots of: **Documents** (folder view, file detail, share dialog, version history), **member Dashboard and My Tasks**, **request submission form** and **review screen** (Project Head / Facilitating Officer), **Notifications**, the **login page**, and the **public site**. These are the screens members use daily, so they matter more than the admin pages above.
