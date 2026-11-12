# Phase 8.10 — manual accessibility checklist

Prepared 12 November 2026. **Every check below is NOT VERIFIED until a named person performs
it and records the result.** The automated evidence (axe and Playwright offline regressions,
and the QA-8.10 accessibility audit) does not replace these checks. Do not tick a box from
automated output.

## How to record

For each check, fill in: **Result** (PASS / FAIL / N/A), **Tester**, **Date**, **Device /
browser / assistive technology + version**, and **Notes** (for a FAIL: the page, the steps and
what was heard or seen). Use synthetic UAT accounts only. Never real-user data, and never
screenshots that show credentials.

Core journeys (run every section against each one where it applies):

| ID | Journey |
|---|---|
| J1 | Sign in, then dashboard, then sign out (including the session-replaced message) |
| J2 | Project Head: create a committee request, attach a file, submit (`/committee-requests/{committee}/create`) |
| J3 | Assigned Committee Member: open the request, review, return it or forward it (`/committee-requests`, `/tasks`) |
| J4 | Facilitating Officer: approve with the step-up password prompt (protected action) |
| J5 | Documents: the folder browser, the Locations drawer, search, upload, download, version history, archive with confirmation |
| J6 | Guest: the public request form (`/request/{committee}`), the receipt and the delivery link |
| J7 | Admin: members create and edit, council roster, site content, analytics |
| J8 | Quick-actions dial, modals, mobile sheets, toasts and empty states |

## 1. Screen readers

| # | Check | NVDA + Firefox (Win) | JAWS + Chrome (Win) | VoiceOver + Safari (macOS) | VoiceOver (iOS) | TalkBack + Chrome (Android) |
|---|---|---|---|---|---|---|
| SR-1 | The page title is announced on load and is unique per page | NOT VERIFIED | NOT VERIFIED | NOT VERIFIED | NOT VERIFIED | NOT VERIFIED |
| SR-2 | The landmarks list shows one `main`, the navigation and a labelled "Quick actions" region | NOT VERIFIED | NOT VERIFIED | NOT VERIFIED | NOT VERIFIED | NOT VERIFIED |
| SR-3 | The headings list is a logical outline: one `h1`, no skipped levels in J2–J5 | NOT VERIFIED | NOT VERIFIED | NOT VERIFIED | NOT VERIFIED | NOT VERIFIED |
| SR-4 | Every form field announces its label, required state and help text; errors are announced on submit and linked to the field | NOT VERIFIED | NOT VERIFIED | NOT VERIFIED | NOT VERIFIED | NOT VERIFIED |
| SR-5 | Opening a dialog (confirm, picker, step-up password) announces its role, title and message; the content behind it is not reachable | NOT VERIFIED | NOT VERIFIED | NOT VERIFIED | NOT VERIFIED | NOT VERIFIED |
| SR-6 | The request status, workflow step and "assigned to" are read as text, not conveyed only by colour or badge shape | NOT VERIFIED | NOT VERIFIED | NOT VERIFIED | NOT VERIFIED | NOT VERIFIED |
| SR-7 | Success and error toasts and flash messages are announced once (live region) without moving focus | NOT VERIFIED | NOT VERIFIED | NOT VERIFIED | NOT VERIFIED | NOT VERIFIED |
| SR-8 | Live search and filter results report the result count or "no results" | NOT VERIFIED | NOT VERIFIED | NOT VERIFIED | NOT VERIFIED | NOT VERIFIED |
| SR-9 | Icon-only buttons (menu, close, search, the dial "+") have meaningful names | NOT VERIFIED | NOT VERIFIED | NOT VERIFIED | NOT VERIFIED | NOT VERIFIED |
| SR-10 | Tables (requests, members, documents) announce headers when moving between cells | NOT VERIFIED | NOT VERIFIED | NOT VERIFIED | NOT VERIFIED | NOT VERIFIED |
| SR-11 | Breadcrumbs announce the current location (`aria-current="page"`) | NOT VERIFIED | NOT VERIFIED | NOT VERIFIED | NOT VERIFIED | NOT VERIFIED |
| SR-12 | Download and upload controls name the file and announce upload progress or completion | NOT VERIFIED | NOT VERIFIED | NOT VERIFIED | NOT VERIFIED | NOT VERIFIED |

## 2. Real mobile and desktop interaction

| # | Check | Result |
|---|---|---|
| MD-1 | A real Android phone (Chrome) and a real iPhone (Safari) complete J1–J6 in portrait and in landscape | NOT VERIFIED |
| MD-2 | A tablet (iPad or Android) completes J2–J5; the layout does not trap content between breakpoints | NOT VERIFIED |
| MD-3 | Touch targets are at least 24×24 CSS px (target 44×44) and spaced so adjacent actions are not hit by mistake | NOT VERIFIED |
| MD-4 | Mobile sheets and the Locations drawer open, scroll internally, close with the close button and with back/Escape, and return focus | NOT VERIFIED |
| MD-5 | The on-screen keyboard does not cover the focused field or the submit button (J2, J6, step-up prompt) | NOT VERIFIED |
| MD-6 | Nothing needs hover, drag, multi-finger or path gestures without a single-tap alternative | NOT VERIFIED |
| MD-7 | Orientation is not locked; rotating keeps entered data and focus | NOT VERIFIED |
| MD-8 | Desktop with mouse only completes J1–J7; menus and dialogs close on outside click without losing work | NOT VERIFIED |
| MD-9 | Windows High Contrast / forced-colours mode: focus rings, borders, icons and status remain visible | NOT VERIFIED |
| MD-10 | OS "reduce motion" on: no large animated transitions; dial, sheet and toast still work | NOT VERIFIED |
| MD-11 | Voice control (Voice Access / Voice Control): "click <visible label>" works for primary actions (label in name) | NOT VERIFIED |

## 3. 400% zoom and reflow

| # | Check | Result |
|---|---|---|
| Z-1 | Desktop browser at 1280 px width and 400% zoom (≈ 320 CSS px): J1–J7 need no horizontal scrolling, except data tables | NOT VERIFIED |
| Z-2 | At 400% the header, navigation and quick-actions dial do not cover the focused element or the content | NOT VERIFIED |
| Z-3 | At 400%, dialogs (confirm, step-up) fit and scroll; their buttons stay reachable | NOT VERIFIED |
| Z-4 | Text-only zoom at 200% (Firefox "Zoom text only"): no clipped or overlapping text | NOT VERIFIED |
| Z-5 | Text spacing override (line-height 1.5, paragraph spacing 2×, letter-spacing 0.12em, word-spacing 0.16em): no lost content | NOT VERIFIED |
| Z-6 | Tables that scroll horizontally at 400% are keyboard-scrollable and keep headers understandable | NOT VERIFIED |

## 4. Keyboard and focus

| # | Check | Result |
|---|---|---|
| K-1 | Every journey J1–J8 can be completed with the keyboard only (Tab, Shift+Tab, Enter, Space, arrow keys, Escape) | NOT VERIFIED |
| K-2 | A "Skip to content" link is the first stop and moves focus to `main` | NOT VERIFIED |
| K-3 | Focus order follows the visual order on every page, including after the layout changes at narrow widths | NOT VERIFIED |
| K-4 | The focus indicator is always visible, at least 2 px, with ≥ 3:1 contrast against both adjacent colours | NOT VERIFIED |
| K-5 | Dialogs: focus moves into the dialog, Tab is trapped inside, Escape closes it, and focus returns to the trigger (including dial items, QA-8.10-11) | NOT VERIFIED |
| K-6 | Drawer search on narrow screens: the drawer closes and focus lands in the location search field (QA-8.10-15) | NOT VERIFIED |
| K-7 | The step-up password prompt: wrong password keeps focus in the field with an announced error; success returns to the result | NOT VERIFIED |
| K-8 | Menus and `details` disclosures (location actions, row actions): open with Enter/Space and close with Escape, without focus loss | NOT VERIFIED |
| K-9 | No keyboard trap anywhere: file inputs, embedded previews and the date pickers | NOT VERIFIED |
| K-10 | After submit, delete or archive, focus goes to a sensible place (a message or the next item), not to `body` | NOT VERIFIED |
| K-11 | Single-key shortcuts (if any) can be turned off or need a modifier | NOT VERIFIED |
| K-12 | The session-timeout and session-replaced notices are reachable and readable by keyboard before redirect | NOT VERIFIED |

## 5. Content and colour

| # | Check | Result |
|---|---|---|
| C-1 | Body text contrast ≥ 4.5:1, large text ≥ 3:1, in light mode **and** dark mode (measure with a colour picker, not by eye) | NOT VERIFIED |
| C-2 | Non-text contrast ≥ 3:1: input borders, status badges, icons, chart segments, the dial button | NOT VERIFIED |
| C-3 | Status (pending, returned, approved, archived, overdue) is never conveyed by colour alone | NOT VERIFIED |
| C-4 | Placeholder text is not the only label; disabled states are still readable | NOT VERIFIED |
| C-5 | Link text makes sense out of context (no bare "click here" or "view"); repeated "View" links have distinct accessible names | NOT VERIFIED |
| C-6 | Error messages say what went wrong and how to fix it, in plain language (validation, upload type/size, expired guest link) | NOT VERIFIED |
| C-7 | Page language is set correctly; any Filipino text in labels or content is marked with `lang` where it differs | NOT VERIFIED |
| C-8 | Consistent naming: the same action has the same label across pages (Submit, Forward, Return, Approve, Archive) | NOT VERIFIED |
| C-9 | Empty states explain what is missing and offer the next action | NOT VERIFIED |
| C-10 | Images and illustrations: informative ones have alt text, decorative ones are hidden; charts have a text or table alternative | NOT VERIFIED |
| C-11 | Colour-blindness simulation (protanopia, deuteranopia, tritanopia): charts and statuses are still distinguishable | NOT VERIFIED |
| C-12 | Time limits (session, guest delivery expiry) are stated in advance; where allowed, the user can extend or is warned | NOT VERIFIED |

## Sign-off

| Role | Name | Date | Outcome |
|---|---|---|---|
| Tester | | | NOT VERIFIED |
| Reviewer | | | NOT VERIFIED |
| Owner acceptance | | | NOT VERIFIED — not inferred |

A FAIL becomes a numbered QA-8.10 item with reproduction steps. This checklist does not by
itself complete Phase 8.10.
