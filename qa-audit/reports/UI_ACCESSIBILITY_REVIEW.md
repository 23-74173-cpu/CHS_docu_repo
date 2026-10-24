# UI / UX, Responsive & Accessibility Review — CHS SC · UIM

Independent review, 2026-10-17. Evidence:
`qa-audit/evidence/logs/responsive-audit.log` (independent, 100 checks),
`qa-audit/evidence/logs/keyboard-audit.log` (independent, 10 checks),
`qa-audit/evidence/logs/browser-accessibility-responsive.log` (developer suite),
screenshots in `qa-audit/evidence/screenshots/`.

## 1. Method

`qa-audit/tests/responsive-audit.mjs` logs in as a CADS member and the Adviser
and, at **390 px / 768 px / 1440 px**, loads the public landing, `/login`, the
member dashboard/documents/committee-requests/guest-requests, and the admin
dashboard/members/documents/content. For each page it records: HTTP status,
horizontal overflow, presence of a `main` landmark, and console/page errors.

`qa-audit/tests/keyboard-audit.mjs` performs the manual keyboard checks: Tab
focus visibility, dialog focus movement, focus trap, Escape-to-close, and focus
restoration.

## 2. Device / page matrix (all measured)

| Page | 390 px | 768 px | 1440 px | Overflow | Console errors | `main` landmark |
|------|:------:|:------:|:-------:|:--------:|:--------------:|:---------------:|
| Public landing | 200 | 200 | 200 | none (-10px) | 0 | **yes** |
| Login | 200 | 200 | 200 | none | 0 | **no** ✗ |
| Member dashboard | 200 | 200 | 200 | none | 0 | **no** ✗ |
| Member documents | 200 | 200 | 200 | none | 0 | **no** ✗ |
| Member committee-requests | 200 | 200 | 200 | none | 0 | **no** ✗ |
| Member guest-requests | 200 | 200 | 200 | none | 0 | **no** ✗ |
| Admin dashboard | 200 | 200 | 200 | none | 0 | **no** ✗ |
| Admin members | 200 | 200 | 200 | none | 0 | **no** ✗ |
| Admin documents | 200 | 200 | 200 | none | 0 | **no** ✗ |
| Admin content | 200 | 200 | 200 | none | 0 | **no** ✗ |

**Totals: 100 checks — 73 pass, 27 fail.** All 27 failures are the *same* issue:
no `main` landmark on the 9 non-landing pages (QA-003). **Zero** horizontal
overflow and **zero** console errors anywhere.

## 3. Per-portal usability grades

| Portal | Grade | Notes |
|--------|:-----:|-------|
| Public landing (CMS) | **A** | Correct `<main>`, warm palette intentional, responsive, no overflow |
| Login | **B+** | Clean and usable; missing `main` landmark only |
| Member portal | **B+** | Correct layout, tables stack under 768px, dialogs keyboard-accessible; missing `main` landmark |
| Admin portal | **B+** | Same as member; wide data tables stay overflow-free at 390px |

Grading: A = no material issue; B = one minor, easily fixed accessibility gap;
C = notable usability defect; D/F = blocking defect.

## 4. Keyboard & focus (manual — 10/10)

`qa-audit/tests/keyboard-audit.mjs`:

- Tab reaches interactive elements and **every Tab stop shows a visible focus
  indicator** (12/12 sampled).
- Dialog: opens on trigger click, carries `role="dialog"` + `aria-modal="true"`,
  **moves focus inside**, **traps focus across 25 Tab presses**, **Escape closes
  it**, and **focus returns to the opening trigger**.
- Implemented in `public/js/uim-confirm.js` (inert background, scroll lock,
  `prefers-reduced-motion` honoured).

## 5. Console & network

- **Zero** JavaScript/page errors on every audited page at every viewport.
- No failed network requests were observed for the audited pages.
- No blocking layout shift or clipped control was observed.

## 6. Strengths

- Robust at mobile width (no overflow at 390px; card grids use
  `auto-fit, minmax(min(100%, …),fr)`; directory rows stack with `data-label`
  pseudo-headings).
- Neutral, accessible portal palette with guard tests
  (`FrontendConventionsTest`) that fail on convention drift (e.g. misuse of
  `overflow-wrap: anywhere`).
- Motion is respectful — the developer `accessibility-responsive.mjs` suite
  confirms zero running animations under `prefers-reduced-motion: reduce`.
- Accessible names on interactive elements; `alt` on images; recoverable modals.

## 7. Screenshots (evidence)

Captured at 390 px (mobile) in `qa-audit/evidence/screenshots/`:
`public-landing-390.png`, `login-390.png`, `member-dashboard-390.png`,
`member-documents-390.png`, `member-committee-requests-390.png`,
`member-guest-requests-390.png`, `admin-dashboard-390.png`,
`admin-members-390.png`, `admin-documents-390.png`, `admin-content-390.png`.

## 8. Coverage limitation

There is **no automated WCAG rule engine** (axe-core or similar) in the project,
so landmark/heading/ARIA issues are not detected automatically — which is why
the missing `main` landmark went unnoticed. The developer's hand-rolled suite
checks overflow, accessible names, `alt`, and reduced motion: a useful subset,
not a conformance scan. This was not a certification.

## 9. Verdict

**Good.** The interface behaves correctly across mobile, tablet, and desktop,
with no layout breakage, no console errors, correct keyboard/focus behaviour, and
solid baseline accessibility. The single accessibility defect is the missing
`main` landmark (QA-003, Low). The only systematic gap is the absence of an
automated WCAG scan.
