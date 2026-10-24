# Accessibility and Static Analysis

## Accessibility
- Portal shell and login provide a single meaningful `<main>`; responsive audit confirms one main landmark on representative public/member/admin routes.
- Original independent responsive audit passed; keyboard audit passed 10/10, including visible focus, dialog semantics/trap, Escape close, and focus restoration.
- Focused axe rules (document title, language, main landmark, h1) produced no violations on representative public/login/member/admin pages. This is a smoke check, not WCAG certification.
- Responsive-layout passed eight public widths and checked no horizontal overflow, CSP, Boost logger omission, and anchor navigation. Automated authenticated responsive cases were skipped because no safe test credentials were provided to that runner; other isolated UAT role/browser suites cover authenticated views.

## Static analysis
- Larastan/PHPStan configured at level 5 over `app/`, with Laravel extension and bootstrap.
- Final `composer analyse`: passed, zero new diagnostics after applying the generated baseline.
- `phpstan-baseline.neon` contains 195 existing diagnostics; these are baselined, not fixed. Review/removal is follow-up work.
- Temporary intentional return-type error caused a nonzero analyzer result; temporary proof file was removed and the clean analyzer run passed.
- Required CI static-analysis job runs `composer analyse`.
