# Known Limitations

1. **Demo keys are not official committees.** `demo-cams` through `demo-csdg`
   are synthetic operational slots. They must not be presented as validated
   council committees or used for real decisions.
2. **Public directory records remain provisional.** `directory-01..07` are
   presentation-only. The demo mapping is deliberate and replaceable; it does
   not claim the true names or keys for slots 4–10.
3. **No `is_demo` database column.** Provenance is enforced by the registry
   `demo` flag, the `Demo` naming convention, reserved `@example.test`
   addresses, and the guarded seeder. A schema marker is recommended before any
   future staging import, but it is not required for this guarded UAT phase.
4. **Guest workflows remain limited to the three real committees.** Demo
   committees are internal-only; their request forms are visible only to
   authenticated members. This is intentional.
5. **CADS-specific secretariat remarks are unchanged.** Demo committees do not
   have a secretariat remarks workflow. They do have the full submit/review/
   approve workflow.
6. **No live external integrations were verified.** UAT uses array mail and does
   not connect Google OAuth, SMTP, or any external service.
7. **Browser/accessibility coverage is targeted, not certification.** The
   all-committee browser test covers 320/390/768/1440 px, keyboard open/close,
   focus restoration, overflow, and console errors. The request-detail modal
   suite covers 375/768/1280 px. This is not a full WCAG audit.
8. **CADS has two active reviewer and two active approver authorities in UAT**
   because the existing UAT fixture and the demo fixture both configure it.
   They are distinct people and the separation guard still applies; production
   onboarding must select the real authorities deliberately.
9. **Exact fixture counts assume a fresh `chs_uim_test`.** Running the UAT
   seeder on a database containing unrelated browser-test users will add to,
   not replace, those rows. Use `migrate:fresh` in the guarded test database
   before counting.
10. **Two existing image-fixture tests are skipped** because the PHP GD
    extension is unavailable. They are not failures and were not altered.
11. **The prior DMS audit limitations remain**: no folder hierarchy, document
    versions, or academic-year schema. This phase did not attempt those.
12. **No production rollout approval.** Passing synthetic UAT is platform
    readiness evidence, not authority to publish real rosters or decisions.
