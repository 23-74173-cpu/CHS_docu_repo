# UI Overhaul Recommendations

Scope: read-only review of admin/member views against `routes/web.php`, controllers,
policies, `public/css/ui.css`, `resources/views/layouts/base.blade.php`, and the
Parts A–C changes in this session. CONFIRMED items have file/line evidence below;
everything else is a RECOMMENDATION. No Google Forms integration is claimed working;
imports remain tested with signed fixtures labelled simulated.

## 1. Analytics — wrong "expiring within 30 days" number (CONFIRMED bug, fix first)

- **What is wrong.** `resources/views/admin/analytics.blade.php:90` labels a signal
  "Share links expiring within 30 days", but `app/Services/DashboardMetrics.php:196`
  counts `DocumentShare` rows with `expires_at` between `$from` and `$to` — the
  selected analytics range, which defaults to the *past* 30 days ending now
  (`AnalyticsController::index`, `now()->subDays(30)` → `now()`). A share expiring
  Oct 21, 2026 can never be counted while the range ends before that date, so the
  card reads 0. The dashboard sibling metric (`DashboardMetrics.php:170`,
  `upcomingShareCount`) uses a *future* 7-day window instead — two thresholds, two
  directions, one label family.
- **Direction.** Count `expires_at` in `[now(), now()->addDays(30)]` (keeping the
  committee filter), or relabel the card to what it counts. Unify on one
  expiring-soon threshold with the document modal (currently 1 day,
  `documents/_detail-modal.blade.php`) and dashboard (7 days).
- **Effort:** S. **Risk:** low (read-only metric), but announce the definition change
  since the number will move. **Priority:** high — a wrong number is live.
  Targeted fix, not an overhaul.
- **Also missing (CONFIRMED by inspection):** guest requests appear nowhere in
  Analytics (`DashboardMetrics::analytics()` queries committee/document requests only).
  Add guest volume/outcome cards when the workflow leaves pilot. Effort M.

## 2. Guest Requests follow-ups (from the Part C pass)

All review actions verified present with file evidence: requester/request details,
private policy-checked attachment downloads (`GuestRequestController::attachment`,
`routes/web.php:38`), approve/reject/corrections with required notes
(`ReviewGuestRequest`, `GuestRequestController::transition`), delivery gated on
`deliveryEligible()` (verified roster email or officer confirmation), failed-attempt
retry, and an activity timeline (`guest-requests/index.blade.php`).

- **Reference search is exact-match** (`GuestRequestController::index`,
  `where('reference', ...)`). Users must paste the full `UIM-…` reference.
  RECOMMENDATION: partial/reference+name search. Effort S, risk low, priority M.
- **No dedicated detail route** — the queue uses inline `<details>` disclosures.
  Fine at current volume; past ~12/page or with long threads it outgrows cards.
  RECOMMENDATION: defer a `guest-requests.show` page until needed. Effort M, priority L.
- **Delivery grants are invisible** — attempts (queued/sent/failed) now render, but
  grant expiry, download counts, and revocation state (`GuestDeliveryGrant` fields)
  have no UI. RECOMMENDATION: compact grant-status lines in the delivery panel.
  Effort S, priority M.
- **Executive admins get 403** on the queue (`GuestRequestPolicy::viewAny` admits
  bypass-scope admins and committee members only; `GuestReviewTest` pins this).
  If presidents/VPs need triage visibility this is a scope decision, not a bug —
  OPEN QUESTION, do not broaden without approval.

## 3. Documents list — healthy; unify one threshold

The list already uses the shared filter-card, async fragments, and cards; Part A
brought the modal up to spec. Remaining nit: "expiring soon" means 1 day in the
modal, 7 days on the dashboard, and (mislabeled) 30 days in Analytics.
RECOMMENDATION: one `documents.share_expiry_days`-driven threshold everywhere.
Effort S, risk low, priority M. Targeted fixes only.

## 4. Global text-wrapping follow-up

This session changed the global safeguard `public/css/ui.css:104` (and `.btn`) from
`overflow-wrap:anywhere` to `break-word` — CONFIRMED root cause of mid-word breaks
("Admini strator", "Executi ve positio n") since the rule hit nearly all text.
Page-level `anywhere` overrides remain (`layouts/base.blade.php`: document titles,
meta, summaries, tile titles). RECOMMENDATION: audit remaining `anywhere` uses and
keep it only for unbreakable tokens (MIME types via `.document-mime`, filenames,
long references). Effort S, risk low (visual only; verify 375/768/1280px), priority M.

## 5. Council roster — align, don't overhaul

`guest-requests/roster.blade.php`: entries borrow `.document-share-row` with no
search/filter, and the save form reuses `.filter-grid` with a bare full-width
submit (line 13). The admin-width fix in this session (`x-app-shell` now emits
`admin-wrap` for `council-roster.*`) already fixed its narrow column.
RECOMMENDATION: restyle the save form with the filter-card + `filter-actions`
pattern and add a simple email search. Effort S, risk low, priority M (eligibility
source deserves scannable UI). Targeted fixes.

## 6. Dashboard — clarify, don't overhaul

`admin/dashboard.blade.php` + `AnalyticsController:39-42`: executive admins get
emptied pending/activity collections and a parallel card tree; "Shares expiring
soon" (7-day) sits next to Analytics' "within 30 days" (past range) under near-twin
labels. RECOMMENDATION: unify window labels, and consider a guest-request pending
card for reviewers once Analytics covers guests. Effort S/M, risk low, priority M.
Targeted fixes.

## 7. Administrator access — verify only

`admin/administrators.blade.php`: stacked table with `data-label`s and a scope form
that collapses to one column <767px (`base.blade.php`) — structurally sound. The
mid-word breaks in screenshots trace to the global rule fixed in §4.
RECOMMENDATION: re-check at 375px after this session; no overhaul. Effort S,
priority L.

## 8. Site content / CMS and the floating "+" — intentional, keep

The floating "+" is the shared quick-actions speed dial (`x-quick-actions`,
mounted once in `x-app-shell`, page-declared `.qa-item` actions, auto "scroll to
top"). Present on Site content, Analytics, and all portal pages by design — not a
bug. RECOMMENDATION: keep; optionally add a first-run tooltip since it is
icon-only until opened. Effort S, risk none, priority L. No overhaul.

## 9. Committee Requests — no action

`admin/committee-requests.blade.php` already follows the shared header, filter-card
(with Reset + proportionate Filter), async fragments, and chips. No confirmed
defects in this pass. Revisit only if a future audit finds specifics.

## Recommended order

1. §1 Analytics expiry count + threshold unification (live wrong number).
2. §2 Guest follow-ups: reference search, grant visibility (defer detail route).
3. §3–§4 Documents threshold + `anywhere` audit (with Playwright at 375/768/1280px).
4. §5 Roster alignment.
5. §6 Dashboard labels (+ guest card once Analytics covers guests).
6. §7–§9 Verify-only / no action.
