# CHS SC · UIM — QA Execution Report

**Execution date:** 7 November 2026 (Asia/Manila)  
**Build identifier:** repository `e9d9c77`; working tree contained pre-existing user modifications. This identifies the source snapshot only, not a deployed application build.  
**Environment:** source/offline checks in the repository workspace. No application origin, database, storage, mail provider, session store, or authenticated account was independently verified.  
**Checklist baseline:** 117 manual case rows are present in `UIM-COMPREHENSIVE-MANUAL-QA-CHECKLIST.md`. The request describes a 127-test checklist, so there is a 10-case discrepancy; no additional IDs or actions were invented. The extra 10 are not represented in this file and need checklist-owner clarification before coverage can be claimed.

## Results

| Measure | Count | Meaning |
|---|---:|---|
| Manual cases executed | 0 | No case was run against the application. |
| Passed | 0 | No checklist PASS entries. |
| Failed | 0 | No checklist FAIL entries; no application behavior was observed incorrectly. |
| Blocked | 117 | Present checklist cases require an independently accepted isolated disposable target and owner-provisioned synthetic fixtures/accounts; these were not available. |
| Not run / unrepresented | 10 | The stated 127-case baseline exceeds the 117 rows in the supplied checklist by 10; no case definitions were available to execute. |

Google OAuth and Cloudflare integration coverage remain blocked by the checklist's required isolated provider configuration. No authenticated roles or workflow stages were tested. No screenshots were captured because no page was rendered.

## Environment and safety review

The current Phase 8.9 handoff and readiness evidence say fresh QA provisioning is not authorized or ready: independent source/runtime re-review, external approval/verifier, trusted provisioning/bootstrap tooling, target identity and isolation evidence, and staged approvals remain outstanding. The fresh launcher is source-check-only; `apply-baseline` refuses before private inputs, locks, or PDO. The Batch D handoff explicitly states it is not approval. No existing historical/shared environment was selected or touched.

Accordingly, no browser application server, database, migration, seeder, runner, privileged action, external service, or live account was used. This follows `AGENTS.md` and the runbook's source/offline-only boundary. The browser scripts attempted below could not launch Chromium in this sandbox; no dependencies were installed and no application target was contacted.

## Engineering checks attempted (not manual QA)

- `node --test tests/browser/*.test.mjs`: 24 files; 19 passed, 5 failed. Failing source-contract checks: `b2-error-status-source.test.mjs`, `b5-public-contact-source.test.mjs`, `modal-reference-source.test.mjs`, `security-audit-qa-source.test.mjs`, and `v26-source-contracts.test.mjs`. These checks exited nonzero but did not exercise the application. The test harness emitted only a generic `test failed`, so the specific assertion and severity are undetermined. Track as **QA-CHECK-001 (untriaged, severity undetermined)** and rerun individually in a supported environment before treating them as defects.
- Offline Chromium scripts `mobile-bottom-sheets.mjs`, `workspace-reference-offline.mjs`, and `login-reference-offline.mjs` were attempted. Chromium exited during startup with `FATAL: ... sandbox_host_linux.cc:41: Check failed: . shutdown: Operation not permitted`; pages were not reached. These are infrastructure-blocked checks, not failures in UI behavior.

## Role and module coverage

No live role/module coverage was achieved. Public/guest, Committee Member (CFIM/CHEAR/CADS), Project Head, assigned reviewer, Facilitating Officer, Executive administrator, Adviser/Super Admin, and legacy administrator scenarios all remain unverified. Authentication, navigation, dashboards, documents, folders, requests, approvals, sharing, permissions, administration, notifications, analytics, responsive layouts, and the CFIM/CHEAR/CADS end-to-end workflows remain unverified.

## Defects and corrective actions

- **QA-CHECK-001 — source checks failing; severity undetermined.** Reproduction: run the five failing `node --test` files named above from the repository root. Expected: source contract checks exit successfully. Actual: each process returned nonzero with generic failure output. These checks are not proof of a runtime defect; inspect assertions in a diagnostic rerun and triage before assigning product severity.
- No application defect was confirmed. No sanitized evidence references exist because no page was rendered.

Recommended next actions: complete independent QA environment acceptance/provisioning and authorization under the current handoff; provision synthetic accounts, fixtures, and integrations; rerun the five failing source checks with assertion detail; enable supported Chromium execution; then execute the 117 checklist cases and record evidence per case. Keep OAuth/Cloudflare blocked until their isolated prerequisites exist.

## Unverified functionality and remaining UAT

All 117 manual cases remain blocked, including login/session boundaries, three-stage document and request workflows across CFIM/CHEAR/CADS, grant expiry/revocation, unauthorized access, guest capabilities, admin actions, notification/history/audit behavior, and desktop/tablet/mobile browser behavior. Google OAuth and Cloudflare remain explicitly blocked. This report does not establish Phase 8.9 startup safety, database acceptance, backend security acceptance, rendered portal acceptance, or release readiness.
