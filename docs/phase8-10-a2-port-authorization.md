# Phase 8.10 — A-2 port-gate proposal and authorization request

**PROPOSED — NOT AUTHORIZED — NOT APPLIED.** Prepared 14 November 2026 (PHT).
Documentation only: no patch, test-state change, runner, Docker/MySQL operation or
source-fingerprint measurement has been executed for A-2.

## 1. Basis and exact production change

Existing plan: [review package §3.3/§3.7/§6.3](phase8-10-independent-security-review-package.md)
and [Batch A preparation §5a](phase8-10-batch-a-3316-preparation.md). A-1 v5 passed once
under consumed `UIM-QA-A1-20261114-03`; [owner review §3.0.3](phase8-10-a1-owner-review.md)
records its normal exit, verified receipt and V-1 … V-6. A-1 approval is not A-2 authority.

Source inspected at `9edae4cb2f632648c7da0ea615beb41d5871df2d`. The documentation-only
successor commit produced for this proposal must be named in full by any A-2 approval;
do not silently select HEAD as approved source.

Existing reviewed artifact: `docs/patches/phase8-10-batch-a-3316-port-allowlist.patch`.
SHA-256: `48093c416c0c02efb15f70e7257ada3efd17e12f4d13969751890fbcd83614cd`.
It changes one production predicate in `SecurityAuditQa::assertLockedContext()`:

```diff
-        self::require(preg_match('/\A(?:3306|3311|3312|3313|3314|3315)\z/D', self::env('DB_PORT')) === 1);
+        self::require(preg_match('/\A(?:3306|3311|3312|3313|3314|3315|3316)\z/D', self::env('DB_PORT')) === 1);
```

This is a runner helper allowlist edit, **not** a host-port publication, environment-file,
Docker-network, account-host or default database configuration change.

## 2. Files and bounded test-state dependency

The current patch actually touches four files (older plan file counts are historical):

1. `scripts/qa/security-audit-console.php` — add literal canonical `3316` to the finite port set.
2. `tests/browser/security-audit-3316-guards.test.mjs` — admit canonical 3316 at the port
   predicate while continuing to reject noncanonical spellings and retaining named denials.
3. `tests/browser/security-audit-qa-source.test.mjs` — update the helper's finite set and
   TestCase comparison; keep default config assertions and malformed-port refusals.
4. `tests/browser/security-audit-3316-target.test.mjs` — exercise the actual admitted-port
   predicate rather than widening that predicate only in memory; retain exact-target denials.

**Additional test-only companion requiring explicit owner review/authorization:**
`tests/browser/a1-preflight-source.test.mjs:182–210` now asserts all four activation patches
are unapplied. This assertion postdates the A-2 patch and would correctly fail after A-2.
Change only its state expectation: assert A-2's exact approved post-state, keep the other
three patches unapplied, keep Batch D `ARMED = false`/preboot refusal and keep all A-1
source, credential-ordering and recorder contracts. Do not skip/delete the test or broadly
ignore patch-state failures. No companion diff has been implemented in this proposal.

Total proposed scope: **one production line plus four test files**. No changes to
`test-security-audit.sh`, `preflight.sh`, `tests/TestCase.php`, `phpunit.xml`, profiles,
credentials, migrations, source-integrity code or other activation patches. If owner approval
covers only the existing four-file patch, do not infer permission for the companion edit.

## 3. Before/after behavior and guards

- **Before:** helper port predicate refuses 3316. The ordinary TestCase already allows 3316;
  its defaults and ordinary runners remain unchanged.
- **After proposed A-2:** only canonical `3316` joins the helper's literal set. Reject
  `03316`, `33160`, whitespace/newline variants and other unapproved ports. Existing ports
  retain their behavior; port must still equal both expected port and `UIM_QA_PORT`.
- Both launcher and helper still bind 3316 to the dedicated audit schema/account, pinned
  container/UUID/version/full image, expected current-user identity and browser exclusions.
  In particular, reset `test_uim_qa3316_phpunit` and both browser schemas remain denied.
- Preserve approval/expiry, source-v3/included-file integrity, handoff provenance, locks,
  baseline fingerprint, grants/identity, fixed test/migration selection, query boundaries
  and append-only safeguards. This proposal changes none of them.
- Q-1 host pin and Q-3 image recommendation are proposals only. Current `%` account literals
  and exact image predicates stay unchanged in A-2. No host remapping is bundled here.
- Enabling this **source port gate** is not permission to run Batch A, authenticate, prepare
  resources or activate Batch D. A-3 … A-8 and every Batch D action are explicitly excluded;
  their preparation/implementation is not part of this request.

## 4. Focused offline verification, only after A-2 authorization

Review the exact authorized diff and companion; refuse context/source drift. Use PHP syntax
checking on the changed helper and Node syntax checks on the four changed tests, then only:

```text
node --test tests/browser/security-audit-3316-guards.test.mjs tests/browser/security-audit-3316-target.test.mjs tests/browser/security-audit-qa-source.test.mjs tests/browser/a1-preflight-source.test.mjs
```

These are source/pure-predicate and mocked early-refusal contracts, not live runners.
Required outcomes: canonical port accepted, malformed ports denied, wrong/reset/browser
targets and wrong identities denied, other ports unchanged, other three patches unapplied,
Batch D unarmed, all A-1 safety contracts retained. Do not run default PHPUnit suites,
Feature tests, application boot, browser harnesses, builds or any database test for A-2.
Any failed static/test/integrity check means stop and preserve the output; do not widen
scope, skip a guard or invoke a runner as a fallback.

## 5. Evidence and source-fingerprint acceptance

Record the owner approval, exact starting commit/clean tracked state, patch hash, scoped
before/after file hashes, exact applied diff including companion, focused command outputs
and exit statuses, final commit and any refusal/rollback. Keep evidence outside the checkout;
do not include credentials, private handoffs, raw environment dumps or existing private logs.

After the authorized change and review, measure the new source-v3 fingerprint through the
existing pure `SecurityAuditQa::sourceFingerprint()` / `SecurityAuditRuntime::fingerprint()`
mechanism, without invoking `preflight()` or a runner and without authentication. Record
the measured value as **PENDING OWNER APPROVAL**, not self-approved. The owner must explicitly
accept the new `UIM_QA_APPROVED_SOURCE_SHA256`; do not reuse an old source digest. Measurement
or source checks alone confer no live execution permission. Stop if the existing measurement
mechanism cannot run under its integrity requirements; do not bypass them.

## 6. Rollback proposal

If explicitly included in the A-2 authorization, reverse only its recorded helper/test
hunks and companion after checking the exact post-state; preserve all unrelated work.
No reset/checkout/blanket file restoration. Rerun the same focused offline checks, verify
the original affected-file hashes/3316 refusal state and remeasure source-v3. Preserve both
failed and rollback evidence. If unrelated edits or context drift exist, stop for owner
direction instead of overwriting them. No database rollback is relevant: A-2 performs no
database operation. Rollback is not an automatic retry or permission for later steps.

## 7. Separate owner authorization required

| Required field | State |
|---|---|
| Owner | Joed — explicit confirmation required |
| New unique A-2 approval ID, approval date and UTC expiry | PENDING OWNER CONFIRMATION; do not reuse any A-1 approval |
| Exact starting commit | PENDING OWNER CONFIRMATION after reviewing the documentation commit |
| Authorized change | Existing patch SHA-256 above **plus** the bounded test-only companion in §2; explicit confirmation required |
| Verification/evidence scope | Source-only checks and pure source-v3 measurement in §4–5; explicit confirmation required |
| Rollback permission | PENDING OWNER CONFIRMATION; limited to §6 |
| New source-v3 digest acceptance | PENDING measurement after authorized change, review and independent owner acceptance |

No fields are signed or populated with invented authorization details. Current preparation
does not apply a patch or approve A-2. Q-1/Q-3 decisions remain separately **PROPOSED —
awaiting owner approval**. Stop after A-2 reporting if it is later authorized; do not
continue to any other step.

**Phase 8.10 PENDING. A-1 completed; A-2 NOT AUTHORIZED/NOT APPLIED. Batch D disabled.**
