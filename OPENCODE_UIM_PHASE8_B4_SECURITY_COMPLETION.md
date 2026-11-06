# OpenCode Prompt — CHS SC · UIM Phase 8 B4 Security Completion

## Context and source of truth

Read `PHASE8_IMPLEMENTATION_RESULTS.md` and `docs/phase8-destructive-password-scope.md` from the project root before changing code. Treat the implementation report as evidence of what was tested, not as proof that B3/B4 security acceptance is complete. Phase 8.7 is deferred; do not touch the public landing page.

Current known state: B3 assignment-removal UI/Undo works at four widths, but persistence and security remain unverified. B4 is unimplemented: member update/destroy and folder delete/archive lack fresh actor-password validation. Both document DELETE handlers currently archive rather than permanently delete. No guarded database-backed tests have been authorized. The existing 15-file proposed Git scope is not staged or approved for publication.

## Stage 1 — Inspect and propose a decision matrix (do not implement unresolved policy)

1. Trace actual routes, controllers, form requests, policies, services, modal components, audit events and model effects for member update/destroy, assignment removal, folder delete/archive, document archive, sharing revocation, role/administrator scope changes and any genuinely permanent deletion. Use Graphify if available, but verify its findings against current source; its function locations may be stale.
2. Classify each action by **actual effect**, reversibility, data impact, privilege impact, and authorization requirements. Do not classify an action as permanent deletion merely because it uses HTTP DELETE.
3. Produce `docs/phase8-b4-action-matrix-proposal.md` with columns: operation, route/handler, effect, reversible?, authorization, recommended step-up requirement, rationale, Google-only behavior, audit event, and tests needed.
4. Distinguish normal authorization from **fresh actor verification**; neither substitutes for the other.
5. Identify the exact Google-only/no-usable-local-password account paths. Recommend a secure fresh Google reauthentication approach only if the current authentication stack supports it and the server can validate freshness, identity and action binding. Otherwise recommend **fail closed with a clear recovery/support path**, not a bypass, dummy password, or client-only confirmation.
6. **Stop and request explicit approval** for unresolved action classifications and Google-only recovery policy before implementing those decisions. Do not infer approval from this prompt.

## Stage 2 — Implement only after the user approves the matrix and recovery policy

1. Implement a reusable, server-side actor step-up gate for the **approved** high-risk operations, integrated with existing policies and form/modal conventions. Require proof on each protected submission or an explicitly approved, tightly scoped freshness window; do not rely on a client-side flag.
2. Validate the current actor, not the target user's credentials. Never flash, log, persist, expose in URLs, or include submitted passwords in analytics/errors. Use Laravel's supported credential verification mechanisms and appropriate throttling, CSRF and validation.
3. For Google-only accounts, follow the approved verified reauthentication path. If not implemented, deny the protected mutation safely and explain the supported next step. Do not silently downgrade security.
4. For B3, compare submitted committee assignments to persisted assignments on the server and require step-up when an approved protected removal/scope reduction occurs. Preserve existing transactional `syncAssignments`, validation, audit trail, Undo, error round-trips and authorization. Do not treat the pending-removal CSS state as a security boundary.
5. Preserve the existing document archive semantics and avoid schema, route or permission changes unless separately approved. Keep unrelated UI, Documents workspace and landing page untouched.
6. Add focused source/unit tests where safe. Prepare isolated backend test cases for missing/wrong/correct password, Google-only actor, unauthorized actor, non-destructive edits, pending removal and Undo, persisted removal, validation failure, duplicate/replay submission, and audit correctness. **Do not run guarded database-backed tests, resets or migrations without separate explicit authorization for the exact runner/environment.**

## Stage 3 — Verification and reporting

1. Run only permitted non-destructive checks (syntax, formatting, build, focused source tests). Clearly distinguish source checks from real mutation/security acceptance.
2. Produce `docs/phase8-b4-implementation-results.md` recording decisions, handlers changed, policy checks, test evidence, blockers, and residual risks. Update `PHASE8_IMPLEMENTATION_RESULTS.md` without overwriting historical results or claiming Phase 8 complete.
3. Recheck B3 persistence and B4 security using the guarded isolated QA runner **only after separate authorization**. Confirm preflight, database identity/isolation, grants and exact command first; stop if prerequisites are missing.
4. After source changes, refresh Graphify safely if supported; preserve existing analysis and record graph diagnostics. Treat Graphify as code-navigation evidence, not security proof.
5. Inspect `git status` and the exact diff. Keep pre-existing unrelated changes, `.opencode/`, landing assets, and generated Graphify outputs out of scope. **Do not stage, commit, push or deploy until the user explicitly approves the final paths, diff and destination.** Do not force-push.

## Required final response

Report (a) action-matrix decisions still requiring approval, (b) implemented versus blocked work, (c) B3/B4 verification evidence and limitations, (d) exact changed files, (e) Graphify refresh status, and (f) whether Git publication remains blocked. Never present an unexecuted test as passed.

## Immediate instruction

**Start with Stage 1 only.** Inspect the actual repository, draft the B4 action matrix and Google-only recovery recommendation, then stop for my approval before implementing policy-sensitive behavior.
