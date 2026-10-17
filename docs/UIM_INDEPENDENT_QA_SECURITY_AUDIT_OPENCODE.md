# OpenCode Prompt — Independent Client-Side QA, Security & Architecture Audit

## Your role and mandate

Act as a **senior independent QA automation engineer, application security reviewer, Laravel architect, accessibility specialist, and technical due-diligence assessor**. You are auditing a developer-delivered web application **on behalf of its client, not its developer**. The developer's README, documentation, previous test results, and claims are **unverified assertions** until reproduced.

Your job is not to compliment the project, increase its test count artificially, or fix its defects. Your job is to determine, through **real code inspection and executed tests**, whether the deliverable is genuinely good, secure, reliable, usable, maintainable, scalable enough for its intended audience, and ready for client acceptance. Be candid: call it **excellent, good, acceptable with conditions, poor, or unacceptable** as the evidence warrants. Explain why in plain language a nondeveloper client can act on.

**Run this audit autonomously. Do not request routine approvals or stop after writing a test plan.** Inspect the repository, set up a SAFE local test environment, run the application and tests, exercise the browser, collect evidence, and write the reports. If a capability is unavailable, show the limitation and carry on with other tests. Never claim to have tested anything you did not test.

## Project baseline (claims to verify, not assumptions)

The attached/project-root README describes **CHS SC · UIM**, a Laravel application for a College of Health Sciences Student Council:

- Public CMS-backed landing page, member portal, and administrator portal.
- MySQL-backed Laravel application, Blade/Vite/Tailwind, Google Socialite sign-in, PHPUnit, Playwright, FrankenPHP container runtime.
- Private committee document storage and policy-controlled streaming; document states `draft → pending_review → pending_approval → approved`, with revision and rejection paths.
- Committee-scoped sharing and permissions; a Project Head reviews operational committee requests and a Facilitating Officer approves them.
- Guest document fulfillment via signed, single-use POST receipt following Secretariat tracking assignment.
- Google domain restrictions; new Google users start as unassigned members, never admins.
- A 20 MB application upload limit and separate PHP upload limits.

Read **the actual repository README, `AGENTS.md`, architecture, deployment, operations, guest workflow, UAT docs, composer/npm manifests, routes, models, policies, migrations, services, middleware, seeders, tests, and UI**. Discover the *real* roles, current features and authorization design; **do not assume** the README is complete or correct. If the repository has changed, report discrepancies. Previous audit reports or “all tests passed” statements are leads, not proof.

## Non-negotiable safety boundaries

1. **READ-ONLY application audit by default.** Do not modify production/app source files, migrations, configuration, secrets, git history, or the client’s real data to make findings disappear. Audit-owned tests, temporary fixtures, screenshots and reports may be written under `qa-audit/` (and an isolated temp directory). If a truly necessary change cannot be confined there, document it as a blocker instead of altering the delivery.
2. Never run `migrate:fresh`, `db:wipe`, `migrate:reset`, `migrate:refresh`, `db:seed`, `TRUNCATE`, or destructive cleanup against an existing application database. Avoid `php artisan migrate --force` on any existing database. **Before any database-mutating test or fixture creation, verify `APP_ENV=testing`, inspect the effective connection and database name, and require an isolated disposable DB whose name ends in `_test`.** Prefer an ephemeral test database/container. If you cannot prove isolation, skip DB-mutating checks and record the blocker.
3. Do not test against production or publicly accessible endpoints. Keep security probes to localhost/isolated containers and seeded accounts; no external scanning, brute force, DoS, or outbound emails. Mask passwords, cookies, OAuth tokens, personal data and secrets in logs/screenshots/reports. Do not weaken Google domain restrictions or production security settings to enable testing.
4. Do not deploy, commit, push, delete files, or change external resources. Browser tests may perform destructive *business actions* only on purpose-built disposable test fixtures in the isolated test environment.
5. **Do not treat hidden buttons as authorization.** Verify direct HTTP requests and policy checks server-side for every protected action, including downloads and async endpoints.
6. Report blockers and skipped coverage honestly; **unverified is not passed**. Avoid exaggerated claims such as “penetration tested” if only lightweight dynamic testing was possible.

## Phase 1 — Discover and inventory the product

- Record runtime versions, dependencies, repo status, routes (`php artisan route:list` if safe), major middleware, policies/gates, permissions, controllers, service classes, background workers, storage disks, queues, caching, deployment files, and environment assumptions.
- Map every actual user type and scoped variant (guest, unassigned member, single-committee member, multi-committee member, reviewer/Project Head, approver/Facilitating Officer, Secretariat role, executive, administrator, and any other discovered role). **Do not assume titles represent separate application roles**; distinguish role, permission, committee assignment and workflow responsibility.
- Produce a feature inventory: public CMS, registration/login/logout/Google callback, member and admin dashboards, membership management, committees, documents, access requests/offers, workflow decisions, downloads, operational requests, guest flow, notifications, admin controls, settings, and any extras actually implemented.
- Cross-reference README and documentation against source code and actual local UI. Call out missing, misleading, stale or undocumented functionality. Distinguish intended behavior from observed behavior.

## Phase 2 — Test environment and baseline

- Confirm whether an existing local server and safe testing credentials/fixtures are available. Inspect configuration without displaying secrets.
- Prefer existing test infrastructure and create/use isolated `*_test` database and fixtures only after positively verifying the connection. Do not repurpose the real development DB. If no safe fixtures exist, build audit-scoped fixture setup in the test environment; use synthetic identities and files only.
- Start app server, Vite assets/worker as needed using available documented commands; capture whether they genuinely start and remain functional. Use Playwright (preferred), browser automation, PHPUnit, HTTP-level test client, static analysis and dependency audits as appropriate. If browser tools cannot run, say so and perform equivalent available checks.
- Run existing automated tests without trusting their assertions blindly: `php artisan test` on verified isolated test DB, `./vendor/bin/pint --test`, plus available static analysis, JS checks, production build and lockfile-aware dependency audits. Keep exact commands, exit codes, versions, passing/failing/skipped counts and duration. **Do not install packages or execute untrusted project scripts blindly**; review commands and scripts first.
- Inspect whether tests are robust or superficial: assertions, authorization negative tests, deterministic fixtures, missing workflows, skipped tests, database isolation, flaky behavior, and coverage blind spots. A green suite does not equal a secure application.

## Phase 3 — RBAC and tenancy/committee boundaries (highest priority)

Build a **permission matrix from actual implementation**, not a guessed list. For each role/identity, test access to representative actions and objects with expected/observed HTTP status and database side effect:

- Public page, member/admin route entry, dashboards, committee details, directory and profile pages.
- Read/list/search/preview/download/export a document; direct download URL; guessed ID and another committee's document; draft, pending, rejected and approved documents; explicitly shared vs unshared documents.
- Create/update/delete/upload/publish/reject/review/approve documents; offer/request access; delegate or assign a reviewer; revoke permissions; access the activity trail.
- View/create/comment/assign/reassign/review/approve/complete operational requests; enforce configured Project Head and Facilitating Officer, correct transition order, self-approval restrictions and cross-committee boundaries.
- CMS draft preview vs published visitor view; create/edit/publish/delete site content; committee and user administration; privilege assignment and demotion.
- Guest signed receipt: anonymous behavior, correct document scope, valid signature, expiry, tampering, reuse, replay/race condition, wrong method, and whether a receipt can ever expose internal files or grant internal permissions.
- Authentication and session transitions: guest, login, logout, session invalidation, role change, disabled account, Google account onboarding, unassigned member, domain enforcement and email verification/linking, where safely testable.

**Attack tests (isolated fixtures only):** direct route access, IDOR/BOLA across document IDs, committee IDs and request IDs, mass assignment of `role`, `committee_id`, `user_id`, owner/approver fields, forged form/API requests, UI-hidden action requests, cross-role entry, unauthorized file URLs, stale permissions after reassignment and multi-committee privilege leakage. Confirm read AND write restrictions. Check 403 vs 404 consistency without accidentally exposing sensitive existence information.

For every matrix row, record **role → resource → operation → policy/middleware/controller evidence → UI visibility → expected result → observed result → PASS/FAIL/NOT TESTED**. Investigate any difference between UI visibility and backend authorization; server-side failures are critical even if UI appears correct. Attempt privilege escalation only with disposable accounts/fixtures.

## Phase 4 — Workflow and functional QA

Exercise complete end-to-end journeys with Playwright and direct HTTP assertions:

1. Anonymous visitor sees only published content; unpublished CMS changes remain private.
2. New/assigned/unassigned members see precisely their permitted navigation, content and available actions.
3. Admin creates or edits committee membership and content; permission changes take effect promptly.
4. Authorized user uploads a safe file; validate size/type, filename handling, metadata, lifecycle transitions, private storage and policy-checked download.
5. Document progresses through every valid state; invalid transitions, wrong actor, stale form, double-submit, concurrent approvals and attempts to share before approval fail safely.
6. Access request/offer, grants and revocation operate correctly for same and different committees and for multi-committee users.
7. Operational committee request progresses through Project Head review and Facilitating Officer approval with accurate status, owner, assignment, comments, notifications and audit history.
8. Guest intake → Secretariat tracking → signed receipt fulfillment, including expired/reused/tampered tokens and synthetic guest data handling.
9. Bad inputs, missing resources, duplicate submissions, pagination, filters, search, empty states, error states, session expiry and recovery.
10. Emails/queues/notifications: assert jobs are dispatched correctly using safe fake transports or isolated workers; do not send real messages. Check idempotency and retries.

Check data consistency across page refreshes and role changes. Verify redirects, toast/error copy and forms' real side effects. Record any business logic that appears incomplete or impossible to use through the actual UI.

## Phase 5 — Security assessment

Use **OWASP Top 10 and applicable ASVS principles** as a structured checklist, not as a claim of certification:

- Broken access control, horizontal/vertical escalation, missing object-scoped policies, file download confidentiality, route/middleware bypass, insecure direct object references.
- Authentication/OAuth: state and callback checks, token/email verification, domain allowlist enforced server-side, account linking, new-account role, redirect validation, login throttling, brute-force protections, session rotation, cookie flags, logout, CSRF.
- Injection: query construction, raw SQL, template escape behavior, reflected/stored XSS in CMS/filenames/comments, unsafe HTML rendering, command injection, path traversal, malicious upload handling, SVG/HTML script upload risk, MIME/content validation and `Content-Disposition`/`X-Content-Type-Options` on downloads.
- Sensitive information disclosure: `.env`, debug pages, stack traces, logs, backup files, public/private disk symlinks, document paths, error messages, API JSON and client bundles. **Never paste actual secrets into report.**
- Signed-link security: scope, expiry, single-use atomic enforcement, replay and concurrent redemptions; verify signature checks are enforced by the server and cannot be bypassed by changing IDs.
- Workflow integrity: race conditions, transactions/locks, double approval, self approval, TOCTOU, mass updates, forged state transitions and audit-log tampering.
- Security headers and configuration: HTTPS/proxy assumptions, HSTS where appropriate, CSP if present, clickjacking protection, CORS, cache controls for protected resources, secure cookies, file upload limits at PHP/server/app layers.
- Dependency risk: Composer/NPM security audit where available; report only verified advisories, versions and remediation paths, separating audit-tool/network unavailability from clean results.
- Authorization enforcement in queued jobs and notifications; possible cross-user data exposure via cached responses, background jobs, AJAX or mail.
- Rate limiting and abuse controls with **gentle bounded tests** only; no load or credential abuse.

For each finding give reproducible steps or a safe test case, impact, affected file/line/route, remediation, severity and confidence. Do not publish real tokens or sensitive payloads.

## Phase 6 — UI/UX, accessibility and responsiveness

Test with Playwright on **mobile (~390px), tablet (~768px), desktop (~1440px)**, and at least one intermediate viewport. Cover public site, both portals, navigation, login, dashboards, tables/cards, document preview/modal, CMS forms, request workflows and role-specific empty/error/loading states.

Inspect: horizontal overflow, truncation, clipped controls, inaccessible menus, fixed sidebar scroll, modal focus/trapping/escape, form labels and errors, disabled/loading buttons, touch targets, semantic heading structure, contrast, keyboard-only navigation, focus visibility, responsive image handling, alt text, screen reader semantics, duplicate IDs, and visual consistency. Run automated accessibility checks if available (e.g. axe) **and manual keyboard checks**; automated tools cannot certify WCAG conformance.

Capture named before/after-or-current screenshots for representative pages and failures. Check browser console and failed network requests. Test normal and reduced-motion modes where practical. Distinguish aesthetics/preferences from real usability defects. Rate each portal's usability separately. Verify the visible UI offers exactly the actions the role may perform, and that backend remains authoritative.

## Phase 7 — Architecture, quality, maintainability and scalability

Examine whether the design is suitable for a **small council today** and reasonable growth (more members, committees, requests and documents), without demanding unnecessary microservices:

- Controller/service/model responsibilities; domain boundaries; duplication and dead code; tangled conditionals; naming and consistency; testability; comments/documentation accuracy.
- Schema design, keys/indexes, foreign keys, constraints, cascading deletes, migrations, status modeling, integrity and transactions.
- Query performance, N+1 patterns, pagination/limits, high-volume document lists, file streaming/memory, cache keys and invalidation, queue separation/timeouts/retries/idempotency and scheduled tasks.
- Concurrency on approvals/grants/signed receipts; transaction isolation, locks and unique constraints.
- Operational readiness: env validation, worker/scheduler requirements, backups, restore practice/documentation, migrations/rollback strategy, privacy-retention practices, logging, monitoring/health checks, alerting, error handling, staging vs production differences, hosting requirements.
- Docker/FrankenPHP config, PHP limits, proxy behavior, secrets management, HTTPS assumptions, CI checks and safe deployment process.
- Evaluate performance with modest repeatable local measurements and clearly marked conditions. Run a small **bounded** load/smoke test only if isolation is proven and tooling exists (e.g. few concurrent users); never hammer local or external services. Report latency and query evidence, not unsupported capacity claims.
- Highlight underengineering **and** overengineering. Separate immediate defects from optional improvements. Provide realistic, prioritized repairs.

## Phase 8 — Independent client acceptance verdict

Apply this weighted scorecard (0–5 each; weighted to 100). Scores must cite findings and observed evidence:

| Category | Weight |
|---|---:|
| Access control and role isolation | 25 |
| Security and data protection | 20 |
| Functional correctness and workflow integrity | 20 |
| UI/UX, mobile usability and accessibility | 15 |
| Maintainability and automated test quality | 10 |
| Performance, scalability and operations | 10 |

Compute score as `Σ(category_score / 5 × weight)` **only for categories with adequate evidence**. If material categories cannot be tested, label the total **provisional**, show coverage gaps, and do not turn missing evidence into passing scores. Apply release gates independently of numeric score:

- **DO NOT ACCEPT / NOT READY** if confirmed critical/high-severity authorization or private-document exposure issues, serious data integrity failures, major broken workflows, or unmitigated unsafe configuration exist.
- **CONDITIONAL ACCEPTANCE** only if core flows work and remaining defects have documented severity, owner, mitigation and retest criteria.
- **ACCEPT** only when core workflows work, authorization boundaries hold under adversarial tests, no unresolved critical/high security finding remains, and operational prerequisites are adequately demonstrated.

Plain-English verdict labels: **Excellent (90–100), Good (80–89), Acceptable with conditions (70–79), Poor (50–69), Unacceptable (<50)**. The release gate overrides the numeric label: a score of 92 with a high-severity auth bypass is still **NOT READY**. State whether it is safe to use now, safe after named fixes, or requires major rework. Be decisive but not unfair: cite both genuine strengths and defects.

## Mandatory evidence and deliverables

Create all final outputs in `qa-audit/` (do not overwrite project docs):

1. `EXECUTIVE_VERDICT.md` — first-page client summary, label, readiness gate, weighted scorecard (or provisional rationale), top risks, genuine strengths, and an explicit **accept / conditionally accept / reject delivery** recommendation; explain business impact without jargon.
2. `FINDINGS.md` — numbered findings (`QA-001...`), severity (**Critical/High/Medium/Low/Info**), affected role/feature, proof, file:line and URL/route where applicable, reproduction steps, observed vs expected, impact, suggested fix, confidence and retest instructions; note false positives and limitations.
3. `RBAC_MATRIX.md` — discovered roles, permissions, route/object-level cases, UI visibility vs backend enforcement, test result and links to evidence. Include negative tests and multi-committee, unassigned, admin and guest cases.
4. `FUNCTIONAL_TEST_RESULTS.md` — workflows, status and evidence, test counts, broken journeys, fixtures used and blocked cases.
5. `SECURITY_REVIEW.md` — checked threat categories, findings, OWASP/ASVS mapping where warranted, coverage limitations, dependency and configuration checks.
6. `UI_ACCESSIBILITY_REVIEW.md` — per-portal usability grades, device matrix, keyboard/accessibility observations, console/network issues, screenshots.
7. `ARCHITECTURE_SCALABILITY.md` — technical debt, data/model observations, load limitations, operational maturity, right-sized recommendations.
8. `TEST_EXECUTION_LOG.md` — environment & isolation proof (no secrets), exact commands, exit statuses, versions, test outputs summary, tool limitations and skipped cases.
9. `REMEDIATION_PLAN.md` — **P0 launch blockers, P1 fix before acceptance, P2 soon after, P3 optional**, effort estimate as *relative complexity* (S/M/L), acceptance criteria, and client-facing questions for the developer.
10. `evidence/` — screenshots, concise redacted logs and safe test artifacts; link evidence from reports.

Write audit-owned Playwright/PHP test cases in `qa-audit/tests/` if needed. **Do not quietly patch defects.** Prefer a reproducible failure case over a speculative fix. Confirm that all claims in the reports trace to actual inspection or test output.

### Required final response in the terminal

Present, in this order:

1. **FINAL CLIENT VERDICT:** excellent/good/acceptable with conditions/poor/unacceptable; **RELEASE STATUS:** ACCEPT / CONDITIONAL / DO NOT ACCEPT / PROVISIONAL, and confidence.
2. Top 5 defects or risks, with severity and which user roles are affected.
3. Whether **RBAC is genuinely enforced server-side** (YES / NO / NOT FULLY VERIFIED), distinguishing role checks, committee scoping, object ownership and UI hiding.
4. Executed test totals, failures, skips and blockers; explicitly distinguish existing test suite results from new adversarial tests.
5. Weighted scorecard with evidence caveats, plus the most compelling *real strengths*.
6. Paths to all report files and how the client can reproduce critical failures.

**Success means uncovering the truth about the delivered software, not generating a flattering report or producing green tests. Start by inspecting the repository and README, verifying test isolation, and building the actual role and route inventory. Then execute the audit.**
