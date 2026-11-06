# Phase 8.9 — independent review of the corrected Batch A QA runner

5 November 2026. **Source review only; no MySQL, runner or preflight execution.**

## Port 3315 independent amendment review — PASS; measured digest not approval

5 November 2026. [Readiness evidence](phase8-b4-fresh-qa-readiness-evidence.md) records
fresh independent inspection against the pre-amendment snapshot: exactly `|3315` in
the helper regex and '3315' in TestCase's finite list; all surrounding source unchanged.
Loopback/independent target/disposable/handoff/grant/lock/integrity/selection guards
are preserved. Current offline selection passes **101 Node checks; 63 pure PHPUnit
cases / 316 assertions**. No implementation/tests were changed during review.

Source-v3 measurement: `1abb16cbc8996c6f23fdd96e7a327eed6b27e35756d674a34dc97ba859781b70`,
10,898 files/28 required, including actual extensionless PHPUnit entry. A clean fixed
no-ini include-only PHP measurement and independent Python inventory/hash agree.
**Independent external source approval remains PENDING**: operator/reviewer identity,
attestation and immutable-runtime evidence must be supplied; no self-generated digest
was exported as approval. Later code/vendor/cache changes invalidate the measurement.

The same readiness review inspected all 52 baseline migrations and found an
unconditional real-contact insertion incompatible with synthetic-only baseline
provenance, plus an explicit schema-dump suppression requirement for a future driver.
These are provisioning/baseline findings, not regressions caused by the port addition.
Fresh configuration **FINDINGS**, executable provisioning manifest **BLOCKED**; exact
conditional Docker/start/bootstrap commands and mandatory baseline STOP are recorded.
No containers/secrets/DB/bootstrap/migrations/runner/preflight/publication occurred.

## Previous — final source-v3 independent review — PASS within the declared boundary

5 November 2026. **Current source independently re-inspected; ready for separately
approved protected-environment verification, not a runner invocation.** This section
supersedes the pending-review/F1 source verdicts below for the current source-v3
implementation. It does not supersede the environment blockers in
[the existing-environment recovery report](phase8-b4-existing-qa-environment-recovery.md).

| Requested decision | Result |
|---|---|
| A. Startup isolation | **PASS**, conditional on the documented trusted clean OS launcher/runtime |
| B. Grant parsing | **PASS**, for the conservative literal-schema grammar |
| C. Fingerprint coverage | **PASS**, for the source-v3 inventory and explicit derived-data exceptions |
| D. Runner source safety | **PASS** within those assumptions; no remaining blocker found in the reviewed remediations |
| E. Protected QA handoff | **BLOCKED**; prior metadata discovery is not provenance/content/operator-selection verification |
| F. Guarded MySQL execution | **NOT AUTHORIZED** |
| G. Recommendation | **READY FOR ENVIRONMENT VERIFICATION**, only through a separately approved exact read-only method |

No implementation or tests were modified. No runner, wrapper (including integrity
dispatch), preflight, Laravel boot, Docker operation, protected handoff inspection,
database connection, migration or database-backed test was performed in this review.
Graphify supplied generic/stale configuration relationships; the actual chain and
direct dependencies were inspected in source. Prior environment observations were
read from documentation, not freshly checked.

### A. Interpreter startup isolation — PASS

- `scripts/qa/test-security-audit.sh:1–16,60–98` requires privileged Bash, resolves
  ROOT with builtins, fixes PATH, uses absolute `/usr/bin/python3 -I`, refuses
  interpreter/loader-control environment names and creates a minimal environment for
  the new source-only integrity child before handoff access.
- `scripts/qa/security-audit-php.sh:1–26` checks privileged mode/startup variables and
  permits only fixed dispatches. Absolute PHP with -n prevents loaded/scanned ini
  injection; fixed -d options clear prepend/append, disable CLI opcache/JIT and suppress
  exception arguments. Five explicit native modules retain required functionality,
  including pdo_mysql. No caller-controlled PHP startup option is forwarded.
- `scripts/qa/security-audit-bootstrap.php:45–61,193–205` validates CLI/binary, no ini,
  startup directives and exact extension set, then approves source before Composer.
  The integrity-only branch exits before autoload/helper/application/PDO; helper,
  preflight and test dispatches all retain the same startup gate. The strict preflight
  branch preserves original target/override/cache checks before delegating.

Remaining external assumptions: the OS supervisor must already supply a clean launch;
dynamic loader initialization precedes scripts, and an unsafe outer shell may have
already processed startup code. System Bash/Python (including system site/stdlib),
PHP/built-ins, native modules/shared libraries, system utilities, Docker client/daemon
and kernel/filesystem/clock are not byte-attested by this repository hash. Self-checks
cannot authenticate a malicious initial interpreter/bootstrap. Trusted immutable
installation and no concurrent source writer remain mandatory. Exact extension names
and absolute paths are not proof of system-binary integrity.

### B. MySQL grant parsing — PASS

`scripts/qa/security-audit-console.php:203–236,454–469` retains anchored whole-statement
matching and exact schema spelling, requires bool semantics, and reads the actual
GLOBAL partial_revokes value as exactly 0/1 before interpreting SHOW GRANTS:

- OFF: only the exact quoted schema with every underscore escaped is accepted.
  Bare/quoted wildcard underscores, partly escaped names and percent patterns fail.
- ON: only the exact unescaped literal schema is accepted, quoted or permitted
  unquoted. Backslash representations are conservatively refused rather than guessed.
- Unsupported quotes/escapes/account syntax, extra text, other schemas, global
  authority except USAGE, roles/proxy/table grants, GRANT OPTION and malformed or
  mixed/duplicate privilege lists fail closed. Exact schema-scoped ALL represents
  QA owner capabilities, not runtime append-only enforcement.

Account identity is checked through independently expected CURRENT_USER and actual
SHOW GRANTS FOR CURRENT_USER(), not inferred by the pure parser's subject regex.
The older TestCase underscore normalization is still present but does not replace
Batch A's stricter identity/grant call. The reviewed grammar is consistent with the
official MySQL GRANT wildcard/partial_revokes rules referenced below. Actual server
mode, effective grants, role state, rendering and mode stability need live separately
approved evidence; unsupported legitimate representations may safely reject.

### C. Source-v3 and extensionless executable fix — PASS

`scripts/qa/security-audit-bootstrap.php:6–16,64–148` explicitly requires both the
Composer proxy and `vendor/phpunit/phpunit/phpunit`. The installed proxy's line 122
includes that exact entry; the entry loads Composer and PHPUnit's TextUI, all inside
the hashed vendor boundary. Composer autoload-real/static/files and framework boot
configuration/routes/providers are covered, not merely composer.lock.

The old filename-extension filter is gone: every regular file under app/bootstrap/
config/database/resources/routes/scripts/qa/tests/vendor is content-hashed; artisan,
composer.json/lock and 28 required files are explicitly checked. Missing/modified/
added entries, noncanonical paths, symlinks including directory redirection, special
files, failed/unreadable hashes and path control characters refuse. Private-input
sentinel paths are refused before hashing rather than silently omitted. No real
credential/storage content was inspected for this review.

An independent include-only PHP inventory and Python implementation agreed exactly
on **10,898 path/content pairs**, 28 required files and SHA-256 over the source-v3
prefix plus sorted path/NUL/content-digest/newline records. Both PHPUnit files and
artisan are covered. No approval value was printed/exported or used to authorize a run.
The 17 added permanent tests now independently name the real entry and exercise its
bytes/removal/relocation/symlinks, other extensionless/unfamiliar-extension entries,
creation/map-order determinism, snapshot drift and membership of the actual proxy
chain. The old F1 reproduction no longer describes the current implementation.

Ordering was traced, not inferred solely from passing tests:

1. Trusted startup → isolated source-only gate before private handoff.
2. Protected handoff/independent field comparisons → shared lock → isolated helper
   source approval before Composer → live target/config/grant/baseline checks.
3. `console:577–587`: full `verifySources()` after approved baseline and before the
   single migration dispatch. Missing/drifted executable cannot wait until tests.
4. `console:398–407,410–425,612`: full revalidation before child dispatch and immediately
   before the PHPUnit proxy include; test child also approves source before autoload.

This does not intercept arbitrary PHP require/eval or eliminate same-UID/root races.
Included-file checks remain post-load defense. The runtime packages.php/services.php
exceptions are explicit private mode-600, owner-checked literal-array data; generated
views/private storage and OS/native components lie outside the source inventory.
No further known executable omission was found in the inspected fixed chain. A new
dynamic/external executable path would require new review, not an implied exception.
Source-v2/older fingerprints remain invalid. Mutable caches/assets inside the roots
also change the source-v3 digest; do not introduce exclusions to force acceptance.

### Safeguards preserved by source inspection

| Gate | Current evidence |
|---|---|
| Protected handoff | Runner :100–162, owner/mode/no-follow traversal, bounded stable read/digest, no pending state, data-only parsing, strict field/target comparisons |
| Independent identity/disposable marker | Runner expected fields/derived marker; console :96–155,454–469; exact account/schema/version/UUID/role and only allowed visible schema |
| Container isolation | console :239–250,565–569 requires exact ID/image/volume/resources/loopback binding/running state, not historical labels |
| Existing baseline | console :473–514,573–575 requires current InnoDB schema/count/migration fingerprint and mode-specific ledger state, no implicit setup |
| Shared lock | Runner :185–211 and console :134–149,422–425 retain the same uid/endpoint/schema namespace as reset runner, exclusive nonblocking lock, independent contender and inherited descriptor |
| Fixed selection | Sole migration constant; exactly two test files/classes and 22 JUnit cases, no project XML/arbitrary test arguments |
| Non-reset test boot | TestCase :41–63,124–152 checks class/traits/context/config/grants, skips only FolderProvisioner in Batch A; default setup unchanged |
| Restricted writes/results | console :253–310,613–641 confines checked Laravel writes to new fixtures/audit inserts; compares schema/markers/unrelated counts and test outcome |
| Fail closed/no disposal | Direct helper entry refused; no retry/reset/seed/recovery path; migration :96–99 still unconditionally throws before SQL in down() |

Read-shaped SQL acceptance is not a raw-PDO/stored-function sandbox; counts cannot
exclude same-count edits. Synthetic provenance and competing-writer exclusion remain
independent evidence. DML rollback acceptance requires future real MySQL transactions;
it never authorizes schema removal. Either mode may leave fixtures/evidence/ID gaps;
apply can leave committed DDL on a later refusal. verify-existing is not read-only.

### Regression evidence and missing security cases

Fresh unchanged selection passes **95 Node checks** (the requested earlier 78 plus
17 F1 additions; 90 QA-helper checks and five foundation guards). All CHECK comparator,
grant and startup cases pass. **59 pure PHPUnit tests / 310 assertions pass** using
explicit no-ini/modules, --no-configuration, vendor autoload and --do-not-cache-result.
The test source uses plain PHPUnit TestCase, mocked PDO/connections and in-memory
models/DTOs/policies; no real PDO connection or Laravel application boot occurs.
These tests are not the guarded 22-case database selection.

Remaining coverage gaps are documented, not hidden by this PASS: end-to-end trusted
launcher/FD survival/parent-death and lock contention; handoff ancestor/link/race/
partial-state/field-compatibility and expiry cases; timeout child-tree survivors;
unreadable/racing source files and PHAR edge cases; richer generated-data negatives;
actual MySQL grant/CHECK rendering/roles, baseline deltas, commits/savepoints/rollback,
persisted policy and no-change down refusal. Ordering regexes and simulated effects
do not prove these runtime properties. No tests were added/modified during review.

Five PHP/four shell syntax checks and embedded-Python AST passed, without executing
runner/preflight bodies. Scoped preservation hashes cover all QA scripts, selected
tests/migration/vendor entries and direct boot files; they remain unchanged. No
formatting tool was run against implementation because this is a review-only task.

### Next approval — environment verification, NOT execution

The named source findings, including F1, are closed **for this source boundary**.
Environment recovery remains a distinct blocker: prior discovery recorded the
historical 3313 service stopped, missing required resource limits, handoff metadata
only, absent operator selectors/approvals, and possible resume-template UAT-key
incompatibility. None was freshly verified or fixed here. Do not replace/substitute
the target, weaken the handoff parser or infer valid grants from historical setup.

Next request may propose a separately reviewed **exact read-only evidence method**
and private operator handoff selection/identity records. Any service start/resource
change or handoff-format remediation needs its own explicit authority; service start
is not read-only. Neither runner mode nor existing preflight is an approved collector.
The handoff remains BLOCKED despite its prior existence metadata. Only after runtime/
target/baseline/grants/rendering/lock/provenance and fresh digests are independently
established may an exact-target, short-lived guarded invocation be requested.

Only this report, `docs/phase8-b4-implementation-results.md` and
`docs/phase8-ui-progress.md` were edited. No handoff/credential access, DB operation,
container action, Batch B/C, commit/push or deployment. **STOP after source review.**

## Historical F1 source-remediation overlay — awaiting this independent re-review

5 November 2026. The user authorized the narrow correction identified below. The
actual extensionless PHPUnit executable is now REQUIRED and the source-v3 inventory
hashes every regular file in the approved roots, not only selected extensions.
Full approved-map revalidation precedes migration and PHPUnit include. A minimal-
environment integrity-only PHP gate now precedes handoff access; the existing lock
still precedes all live target/baseline checks. Missing entries, drift, additions,
path relocation, symlinks and unsupported/unreadable entries fail closed.

**95 Node checks (78 preserved + 17 added) and 59 pure PHPUnit tests / 310 assertions
pass.** Initial red regressions reproduced the omission before implementation.
Tests use inert/empty synthetic fixtures; the real vendor entry was never modified.
Details, exact ten-file scope, source-v3 format, ordering and external trust limits:
[the implementation record](phase8-b4-implementation-results.md).

This is implementation evidence, **not an independent sign-off on the remediation**.
The finding below remains the historical independent review; its reproduction applies
to the pre-correction source. Current source is ready for independent re-review only.
All source-v2 approvals are obsolete. Protected handoff and environment evidence remain
BLOCKED/unverified; guarded MySQL execution remains NOT AUTHORIZED. No runner, wrapper,
preflight, handoff access, app/DB boot, migration or privileges operation occurred.
Next approval boundary: independent source review, then separately scoped read-only
environment verification if accepted. No automatic runner approval or retry.

## Historical final remediation source review — FINDINGS (5 November 2026)

**Historical verdict before the subsequent F1 correction. This section superseded
the readiness statements below. Further source fixes were
required before protected environment verification.** This was a fresh inspection of
the current chain, not acceptance of the remediation summary. No implementation or
test was changed; no runner, preflight, Laravel boot, handoff access or MySQL operation
was performed. The graph query returned no matching nodes; source was inspected.

| Decision | Result |
|---|---|
| A. Startup isolation | **PASS**, within the documented trusted OS-launch/runtime boundary |
| B. Grant parsing | **PASS**, for the deliberately restricted literal-schema grammar |
| C. Fingerprint coverage | **FINDINGS** — required extensionless PHPUnit entry omitted |
| D. Runner source safety | **FINDINGS** — fingerprint omission blocks acceptance |
| E. Protected QA handoff | **BLOCKED** — not accessed or independently verified |
| F. Guarded MySQL execution | **NOT AUTHORIZED** |
| G. Recommendation | **FURTHER SOURCE FIXES REQUIRED** |

### A. Startup isolation evidence

`scripts/qa/test-security-audit.sh:1–16,59–88,154–170,224–226` requires privileged
Bash, uses builtin ROOT resolution, fixed PATH and absolute Python -I, rejects startup
control environment names before handoff access, then constructs an allowlisted
environment. Privileged Bash ignores BASH_ENV/exported functions and isolated Python
ignores user module paths/user-site startup. The subsequent fixed PHP wrapper
(`scripts/qa/security-audit-php.sh:1–26`) rejects startup controls, accepts only fixed
dispatches, and supplies -n, empty prepend/append, disabled CLI opcache/JIT, exception
argument suppression and five explicit system modules. Caller PHP options cannot be
forwarded. No required PDO/MySQL functionality was disabled merely to pass a check.

`scripts/qa/security-audit-bootstrap.php:42–61,166–173` validates CLI/binary identity,
absence of loaded/scanned ini, startup directives and the exact extension set, then
checks the source digest before Composer. Helper/preflight/PHPUnit all use that gate;
the console helper refuses direct dispatch. The Batch A preflight branch retains the
original shell checks (`scripts/qa/preflight.sh:6–36`).

This is not a clean OS launcher implemented by the repository: dynamic-loader controls
can act before script guards, and an unsafe outer shell can already have run startup
code. System Bash, Python including system site/stdlib, PHP, compiled extensions,
explicit .so modules, shared libraries, system utilities and Docker CLI/daemon remain
externally trusted. Absolute paths and extension names do not attest their bytes.
Same-UID/root replacement and mutable-checkout races remain outside this assurance.
These limitations are explicitly documented, not newly claimed protections. No real
OS/runtime installation or clean supervisor was independently attested here.

### B. Grant parsing evidence

`scripts/qa/security-audit-console.php:203–236,453–467` requires the actual server's
partial_revokes value to be exactly 0/1, passes an explicit bool and performs anchored
matching. With OFF, every schema underscore must be escaped in the exact quoted
identifier; with ON, only the exact unescaped literal name is accepted. Backticks
alone never neutralize wildcard underscores. Percent patterns, partial/double escapes,
other schemas, global privileges other than USAGE, role/proxy statements, table grants,
GRANT OPTION, multiple accounts, comments and unsupported syntax fail closed. Quoted
account/host forms are syntax-checked; their identity is established separately by
CURRENT_USER and SHOW GRANTS FOR CURRENT_USER(), not inferred by the pure parser.

The conservative subset may reject legitimate unsupported SHOW GRANTS renderings;
it must not repair or broaden actual grants. No broad schema pattern was found that
is accepted as the literal target by this grammar. The old TestCase normalization
remains, but does not replace this stricter identity verifier in the Batch A chain.
MySQL's documented underscore/percent/partial_revokes rules were rechecked against
[the official GRANT reference](https://dev.mysql.com/doc/refman/8.0/en/grant.html).
Live mode, effective grants, role state, rendering and mode stability remain unverified.
QA schema-owner privileges still do not prove deployment-runtime append-only grants.

### C. Blocking finding F1 — extensionless executable dependency omitted

**Medium; source-integrity and execution-readiness blocker.**

- `scripts/qa/security-audit-bootstrap.php:8–16,78–89` inventories selected extensions
  or vendor/bin paths and requires the Composer proxy, but does not require/hash the
  actual extensionless `vendor/phpunit/phpunit/phpunit` entry.
- `scripts/qa/security-audit-console.php:398–406` requires vendor/bin/phpunit; the
  installed `vendor/bin/phpunit:122` in turn includes that omitted entry. It contains
  executable PHP, not inert metadata. This is a known dependency, not a hypothetical
  dynamic path.
- An include-only probe built the current 10,275-file manifest: proxy covered=true,
  actual entry exists=true, actual entry covered=false. Passing that actual path to
  assertIncluded rejected it, without executing either PHPUnit entry or the runner.
- A separate inert source-tree fixture under /tmp/opencode demonstrated that both
  modification and removal of this extensionless dependency leave the fingerprint
  unchanged. No repository/vendor file was modified for the probe.
- Included-file checking (`bootstrap:138–162,174–180`) is post-load detection, not a
  pre-execution include interceptor. The entry can execute before rejection. For the
  legitimate entry, test-context/shutdown checks reject it; the existing source gates
  therefore cannot establish a successful protected test run. In apply-and-test,
  the ledger migration precedes this test dispatch (`console:575–609`), so failure
  can leave committed DDL/markers before this known dependency mismatch is reported.

Required separate remediation: cover and require this actual executable entry,
review other extensionless/transitive executable dependencies, and add permanent
regressions for content drift, removal and accepted included-path membership of the
real proxy-to-entry chain. Do not weaken assertIncluded, skip tests or authorize DDL
to discover this mismatch. Re-review the revised contract and obtain fresh digests.

The broader deterministic ordering/content hashing, required roots/27 files and
symlink rejection are otherwise present. Boot configuration, routes, application,
factories, test PHP and ordinary vendor PHP are now covered. Derived runtime
packages/services manifests are explicit exceptions checked as private literal-array
PHP data; compiled views/private storage and OS/native components are outside the
inventory. Unexpected includes are checked after loading; arbitrary eval/raw PDO and
concurrent same-owner changes are not sandboxed. These limits must remain explicit.

### Regression review and remaining safeguards

Fresh unchanged selection: **78/78 Node checks pass**, comprising 73 QA-helper checks
and five foundation guards. The CHECK comparator cases remain passing. The 30 newer
checks cover interpreter controls/generic startup probes, 19 grant forms, invalid
modes/privileges, source drift/missing PHP roots/dependencies, included paths and
generated manifests. The current-inventory test only inspects boot/config/autoload
examples; it does not follow the extensionless PHPUnit include. Synthetic fingerprint
fixtures likewise reproduce REQUIRED rather than independently defining the complete
execution closure. That is why the suite passes despite F1.

**59/59 pure PHPUnit cases, 310 assertions pass**, using --no-configuration and vendor
autoload under the explicit no-ini/module profile. Inspection confirms PHPUnit's plain
TestCase, mocked connections/in-memory models, DTO/enums/context, transaction ownership,
writer behavior and reader-policy coverage: no Laravel application or PDO boot. These
are foundation tests, not proof of the guarded runner's bootstrap/dependency chain.
Running this pure selection directly does not exercise its included-source gate.

Additional ad-hoc evidence: **12/12** synthetic global/wildcard/grant-option/multi-account/
comment/NUL/proxy/role/revoke/table/terminator inputs rejected. These and the F1 probes
are review evidence, not permanent tests. Still missing: independent extensionless
closure tests; deterministic manifest order under varied creation order; symlink/PHAR
edge cases; richer generated-manifest negatives; whole-chain startup/FD propagation;
handoff ownership/link/race/partial-state and approval expiry behavior; process-tree
timeout survivors. Actual MySQL rendering, baseline/persistence/rollback acceptance
remain separately gated. Do not substitute string assertions for these runtime proofs.

Source inspection confirms preservation of: protected outside-repo no-follow handoff
with bounded stable read/digest/data-only parsing; independent target/container/image/
volume/account/version/UUID comparisons; disposable marker; approved nonempty schema
baseline/migration inventory; effective-grant checks; shared uid/endpoint/schema
exclusive nonblocking lock plus inherited FD; sole migration and fixed two-file/22-case
allowlists; forbidden reset traits; isolated no-folder test boot; restricted fixture
writes; retained evidence and fail-closed refusal without automatic cleanup/retry.
Neither mode collects missing evidence; verify-existing still writes fixtures/audit.
The ledger migration's down() remains an unconditional LogicException with no schema
disposal. DML transaction rollback is distinct from forbidden DROP/schema rollback.

### Verification, next approval and scope

Five PHP syntax checks, four shell syntax checks and embedded-Python AST parsing
passed; none executed a runner/preflight script body. All 14 snapshotted source/test/
guide files remain byte-identical, including the migration, TestCase, both Feature
files and reset runner. Only these three documents were edited:

- `docs/phase8-b4-qa-runner-independent-review.md`
- `docs/phase8-b4-implementation-results.md`
- `docs/phase8-ui-progress.md`

Next approval is **narrow source/test remediation of F1 and another source review**,
not protected QA execution. After source acceptance, separately authorize an exact
read-only environment-evidence collection method: protected handoff metadata/provenance,
trusted immutable runtime/source, target/baseline/grants/partial_revokes/rendering and
lock/no-competing-writer/recovery evidence. No such collection occurred or is authorized
by this report. Only after every gate may a fresh exact-target short-lived runner
approval be considered. No migration, Feature run, credentials/privilege changes,
Batch B/C, commits, pushes or deployment. **STOP after independent review.**

## Historical remediation overlay — awaiting this source review

The user subsequently authorized source-only R1/R2/R3 remediation. The supported
chain now requires privileged Bash, absolute isolated Python and a fixed no-ini PHP
profile. A pre-autoload bootstrap checks startup and the expanded source-v2 inventory;
included-file checks reject unapproved dependencies. Grant interpretation uses the
actual partial_revokes mode and preserves literal versus wildcard underscores.

Current results: **78 Node checks; 59 pure PHPUnit cases / 310 assertions pass**.
No runner, preflight, handoff read, Laravel boot or MySQL operation occurred.
Exact eleven-file scope, startup/grant/fingerprint contracts, verification and
irreducible OS/dynamic-include limitations are in
[the remediation record](phase8-b4-implementation-results.md). The report below remains
the historical independent finding record, not an independent sign-off on its fixes.
All three are source-remediated for another review; **execution remains blocked**
on handoff, independent environment/baseline/grant/runtime/lock evidence and separate
approval. Earlier bare bash/direct helper examples are not valid launch contracts.

- **Comparator review: PASS**, limited to its fixed approved-expression contract.
- **Runner source review: FINDINGS** — bootstrap environment, grant-pattern semantics
  and incomplete source-integrity coverage need disposition before approval.
- **Guarded execution approval: NOT READY.** Runtime prerequisites remain unverified.

This review re-inspected current source, not just earlier reports. No implementation,
tests, privileges or credentials were changed. Findings describe conditional source
gaps, not evidence that this machine or a QA server has been compromised.

## 1. Files reviewed

Instructions/evidence:

- `AGENTS.md`
- `docs/phase8-b4-implementation-results.md`
- `docs/phase8-b4-preexecution-review.md` (including its comparator-correction overlay)
- `docs/phase8-ui-progress.md`

Execution and tests:

- `scripts/qa/test-security-audit.sh`
- `scripts/qa/security-audit-console.php`
- `scripts/qa/preflight.sh`
- `scripts/qa/test-phpunit.sh` (shared-lock/default-runner reference only)
- `tests/TestCase.php`
- `tests/browser/security-audit-qa-source.test.mjs`
- `tests/browser/security-audit-source.test.mjs`
- `tests/Feature/SecurityAuditTest.php`
- `tests/Feature/SecurityAuditPolicyTest.php`
- `database/migrations/2026_11_05_230000_create_security_audit_events_table.php`

Direct boot/configuration/write dependencies inspected:

- `bootstrap/app.php` (boot routing configuration), `bootstrap/providers.php`,
  `app/Providers/AppServiceProvider.php`, `routes/console.php`
- `config/database.php`, relevant `config/cache.php` / `config/logging.php` sections
- `database/factories/UserFactory.php`, `app/Services/SecurityAudit.php`;
  targeted User model inspection for connection/observer hooks
- Installed framework `LoadConfiguration.php:79–129`, `MigrateCommand.php:109–156`,
  `Migrator.php:591–599`, and PHPUnit `TestSuiteBuilder.php:42–66` under `vendor/`.

The old Graphify graph was queried explicitly; newer helper symbols are not reliably
represented, so current source controls these conclusions. No graph regeneration.
This is a scoped runner review, not a complete audit of every vendor/application file.

## 2. Comparator security findings

**PASS for the narrow contract**, at
`scripts/qa/security-audit-console.php:292–362,522–528`:

- Exact expected name set comes from the approved migration's 15 CHECK definitions.
  Duplicate extraction/metadata names fail before map assignment. Missing, extra,
  renamed or non-string clauses fail. ENFORCED=YES is checked separately.
- Quoted literal content/case/suffixes, numeric spelling, comparison operators,
  token boundaries and every parenthesis are preserved. The previous suffix/grouping
  collisions no longer compare equal. Internal grouping is not algebraically rewritten.
- Only ASCII inter-token whitespace, recognized keyword/function case and optional
  backticks around the known lowercase identifiers are normalized. These transformations
  preserve the approved token sequence, not arbitrary SQL equivalence.
- Unknown syntax/identifiers, escapes, comments, introducers/collations, malformed or
  incomplete expressions and changed approved sequences are rejected. Input size,
  token count and parenthesis depth are bounded.
- The matcher is not a general SQL grammar validator. Some strings could tokenize
  successfully but cannot pass the final comparison with a valid approved sequence.
  Security acceptance must use assertChecks, not the private normalizer alone.

No remaining false-equivalence defect was found for the fixed approved expressions.
This is not a proof over every possible SQL dialect/input. Actual MySQL metadata
rendering is unverified: extra parentheses, charset introducers and operator aliases
are intentionally rejected, even when potentially equivalent. That can cause a safe
false rejection after DDL; do not weaken comparison or claim server compatibility.

The expected-expression extraction regex reads trusted, separately approved migration
source; it is not an input parser for arbitrary SQL files. The exact migration digest
and the architectural DDL-equality source guard remain important independent controls.

## 3. Runner execution-chain findings

### Confirmed source controls

| Stage | Source evidence and assessment |
|---|---|
| Entry | `test-security-audit.sh:5–9`: exactly one literal mode; no arbitrary paths, filters or extra arguments. Bootstrap caveat R1 below. |
| Handoff | `:64–147`: reject conflicting overrides; protected outside-repo directory/file, owner/mode/link checks, no-follow traversal, stable bounded read, approved digest, no pending provisioning; parse as data, no shell eval/source. Not exercised here. |
| Child environment | `:149–168,204–221`: allowlisted values, fixed mysql/testing/loopback, bound PHPUnit schema/account/disposable marker, array infrastructure, isolated cache/view/storage/log paths; no ordinary .env fallback. Isolation starts too late for the initial interpreter (R1). |
| Shared lock | `:170–196`; helper `:130–145,403–406`: same uid/endpoint/schema hash namespace as old runner; no-follow mode-600 single-link file, exclusive nonblocking flock, fresh contender probe, inherited FD through children, no unlink. Real behavior not verified. |
| Identity | helper `:94–151,171–188,436–446`: required consent/approval/digests; uncached resolved MySQL configuration; exact live schema/account/version/UUID, role NONE, strict SQL and UTC-offset interpretation, only approved visible non-system schema. Preflight opens PDO and is not an offline check. |
| Grants | helper `:194–216,444–446`: reject global privileges other than USAGE, unexpected scope/roles/GRANT OPTION; require QA CRUD and CREATE for apply. Escaped versus wildcard database names are conflated (R2). |
| Baseline | helper `:452–492`: existing reviewed nonempty migration repository, InnoDB tables, required Users columns, no triggers/events, exact migration-name inventory and approved schema/count/bookkeeping digest. No implicit baseline import is allowed. |
| Sole migration | helper `:556–565`: only migrate, mysql, realpath, the single PHP file and no-interaction. Installed framework supports an exact PHP path. Its normal repository/schema preparation makes the prior nonempty-baseline gate essential. |
| Two test files | helper `:12–16,586–590`: only the two approved foundation files, no project phpunit.xml, no parallel worker or arbitrary CLI arguments. Installed PHPUnit accepts both paths. Both modes write test fixtures; verify-existing is NOT read-only. |
| Test boot | `tests/TestCase.php:41–165`: exact-class/lock/phase context, forbidden destructive/cached/outer-transaction traits, all existing identity/config/grant checks retained; skip only FolderProvisioner for this branch; other suites retain default setup. |
| Mutation scope | helper `:234–289`: new run-namespaced Users, tracked IDs for fixture changes/deletion, ledger INSERT and reads; no ledger UPDATE/DELETE or DDL through the checked Laravel query path. This is not a raw-PDO/stored-function SQL sandbox. |
| Completion | helper `:567–619`: compare unrelated schema/counts and existing migration records, validate JUnit's expected 22 cases/classes/no failures/errors/skips, retain private evidence. Counts do not detect same-count edits; approved source/write paths remain part of assurance. |

No path from the new runner invokes `test-phpunit.sh`, migrate:fresh, db:wipe, a seeder,
Tinker, FolderProvisioner, schedule:run, HTTP routes or a queue worker. The old reset
runner still contains destructive setup but is reference-only and must not be used
for this scope. Current console code registers schedules; it does not execute them.
The selected factory creates only Users; no provisioning callback/observer was found.

The migration creates only `security_audit_events`. Its target connection is supplied
by the guarded runtime, not independently restricted by the migration itself. It must
never be run standalone. Its down unconditionally throws before schema SQL.

**DML rollback** remains a future real-transaction acceptance requirement: required
events and fixture mutations must commit/roll back together, including outer rollback
and insert/domain/payload failures. **Schema rollback** is safe refusal, not table
removal. CREATE TABLE can leave committed schema after a later failure; preserve the
ledger/markers/fixtures, do not automatically retry, repair, down, DROP or clean them.

## 4. Test coverage assessment

Freshly rerun, unchanged selection:

```sh
node --test tests/browser/security-audit-qa-source.test.mjs tests/browser/security-audit-source.test.mjs
```

**48 passed (33 comparator additions + 15 existing guards).** All 33 additions were
reviewed individually:

| Added cases | What they establish offline |
|---|---|
| 1 | Prior suffix collision and a known-identifier AND/OR regrouping produce different token sequences. |
| 2 | All 15 source-approved clauses pass; map order is immaterial. |
| 3 | Inter-token whitespace, recognized keyword/function case and identifier backticks do not alter matching. |
| 4–12 | Reject other string, suffix, literal case/whitespace, numeric literal/bound, changed comparison/inequality and unsupported != spelling. |
| 13–14 | Reject both original a/b/c grouping expressions as unsupported identifiers. These alone do not prove grouping preservation; cases 1,15–16 cover known identifiers. |
| 15–17 | Reject changed nested grouping, changed OR/AND precedence, and unapproved extra parentheses. |
| 18–23 | Reject unknown function, subquery, charset introducer, collation, comment and statement terminator. |
| 24–31 | Reject unclosed literal/parenthesis, premature close, incomplete comparison, empty/whitespace-only clause, split keyword and split number. |
| 32 | Reject missing/extra/renamed names and null clause value. |
| 33 | Source assertion connects ledgerSchema to assertChecks after the ENFORCED guard. It does not execute metadata queries or prove server enforcement. |

The other 15 cases check source structure/DDL equality and selected pure helper
behavior: class/trait allowlists, grants, query boundaries, container fields, ordering,
default fixture branch, policy/model/config/writer boundaries. Regex/string assertions
do not prove complete control flow, filesystem safety or runtime identity.

### Missing adversarial coverage

No repository test was modified. An include-only, synthetic PHP probe additionally
tested NUL, Unicode whitespace, line/version comments, backslash/doubled quotes,
hex/decimal/exponent/unary numbers, excessive bytes, depth and token count:
**13/13 rejected**, without app boot or DB access. These are ad-hoc review evidence,
not permanent regression coverage; add them only under separate source/test approval.

Further gaps include one-at-a-time formatting transformations, signed/zero-padded
numbers, malformed UTF-8, array/bool/integer clause values, duplicate metadata-row
rejection before associative-map construction, and real NOT ENFORCED metadata.
More important execution-chain gaps: interpreter startup/environment poisoning,
escaped grant-pattern semantics, source-closure drift, handoff symlink/hardlink/race/
partial-state tests, FD inheritance/contention/parent death, timeout survivor handling,
config-cache/ordinary-environment fallback and actual baseline-delta validation.

## 5. Remaining source-level findings

### R1 — Medium: bootstrap precedes environment isolation

**Location:** `scripts/qa/test-security-audit.sh:10–13,56–58,149–168`.

The shell resolves dirname/python3 through inherited command lookup; Python is invoked
without isolated/environment-ignoring mode, before the allowlisted child environment
exists. Inherited PATH can select a different interpreter; PYTHONPATH/user-site startup
hooks can run Python code before the handoff/lock/identity guards. Similarly, invoking
the outer script with bash can process BASH_ENV before its first line. Cleaning the
eventual PHP child environment cannot undo earlier startup code.

This is conditional on an unsafe caller environment, **not a demonstrated attack on
this host or privilege escalation over the invoking OS user**. It contradicts any
assumption that the script itself neutralizes all inherited-code execution settings.
Before approval, correct/review the bootstrap or establish an independently enforced
clean, trusted launch boundary including interpreter/startup settings. The current
published bare bash invocation does not itself enforce that boundary. No malicious
bootstrap or runner was launched for this review.

### R2 — Medium: schema-grant wildcard semantics are erased

**Location:** `scripts/qa/security-audit-console.php:199–205`;
`tests/TestCase.php:106–115` has a related pre-existing normalization.

grantCapabilities replaces escaped underscores with unescaped underscores, then
matches the textual schema name. A pure probe confirmed that both escaped and
unescaped `test_uim_fixture` database-level grant forms are accepted. MySQL database
grant underscores can be wildcards unless escaped, or interpreted literally when
partial_revokes is enabled. Backtick quoting alone does not establish literal scope.
The helper does not determine that server setting before interpreting grants.

Consequently a wildcard grant may be labelled exact-schema while also covering other
matching database names. The current visible-schema check can reject an already
visible extra match, but it cannot prove the grant cannot match another/future schema.
This is not proof that actual QA grants are excessive; no grants were read.

Require unambiguous literal-scope grant interpretation and adversarial regression
coverage, or independently reviewed effective-grant/server-mode evidence with explicit
disposition. Do not alter privileges or weaken existing guards as a workaround.
Reference: [MySQL 8.0 GRANT — Object Quoting Guidelines](https://dev.mysql.com/doc/refman/8.0/en/grant.html).

### R3 — Medium defense gap: source digest does not cover the boot execution closure

**Location:** helper `sourceFingerprint():365–389`, `application():171–177`;
`bootstrap/app.php:20–25`; installed `LoadConfiguration.php:95–115`.

The approved source digest covers a selected file list plus migrations, not every
boot-loaded file. For example, routes/console.php and config/cache.php/logging.php are
loaded PHP but absent from that list. The installed configuration loader requires
configuration PHP; Laravel boot occurs before baseline validation/query-boundary
installation. A change to an omitted boot file can therefore execute while the
stored source fingerprint remains unchanged, including before baseline checks.

No malicious write was found in the inspected current boot code, and arbitrary code
control by the same OS user is outside a database privilege boundary. Nevertheless,
the digest alone cannot establish that the complete reviewed execution source has
not drifted. Expand the reviewed integrity boundary or independently pin and protect
the whole trusted checkout/dependency/runtime closure for the approved operation.
Do not claim a complete execution-source attestation from this selected-file hash.

### Other limitations, not demonstrated source exploits

- Same-UID or root compromise can replace state, source or credentials; these scripts
  are cooperative operator guards, not a sandbox against the owning OS account.
- Read-like SQL acceptance is broad; raw PDO or side-effecting stored functions are
  not sandboxed. Current pinned tests use normal scoped reads and EXPLAIN SELECT.
- Timeout handling signals the direct child then refuses; it does not demonstrate
  bounded child-tree termination. A surviving writing child must keep the shared FD;
  private evidence/process/lock status needs independent review before any retry.
- Approval expiry is checked on guarded context entry, not independently at every
  SQL write. Do not assume it is a hard kill deadline for an already-running operation.
- Schema counts/digests do not prove no same-count content edits or future absence
  of uncooperative writers. Synthetic provenance and exclusive operational scope
  remain independent approvals, not facts created by consent flags.

## 6. Unverified runtime assumptions

No MySQL, Docker, application bootstrap, runner, preflight, Feature test or actual QA
lock operation occurred. No environment/handoff search, credential read or provisioning.
Earlier missing-handoff evidence remains historical; this review does not freshly
certify environment presence or absence.

Still unverified:

- Exact protected handoff existence/provenance/permissions and approved current target.
- Actual loopback/container/volume/server UUID/version/schema/account identity and
  isolation from development, retained/browser, staging and production.
- Existing baseline/migration history and absence of unexpected objects or real data.
- Effective grants, role/global authority, escaped-pattern/partial_revokes behavior and
  deployment-runtime append-only enforcement. QA owner ALL cannot establish the latter.
- Exact MySQL CHECK_CLAUSE rendering, engine/index/JSON/CHECK enforcement and DDL compatibility.
- Actual shared-lock contention, common lock namespace across processes, inherited-FD
  survival and exclusion of independent writers. MySQL is not needed for a future
  standalone lock harness, but none was authorized/executed here.
- Real persistence, commits/savepoints/rollback, invalid-JSON rejection, uniqueness,
  persisted-reader policy, down-refusal schema invariance and retained residue.

## 7. Required independent operator evidence

Before any execution-approval request, obtain:

1. Explicit disposition of R1–R3 under the intended operator threat model, plus any
   separately authorized source corrections and focused regression review.
2. Protected handoff selector/provenance and safe metadata evidence; no credentials,
   tokens or private locations in the repository/chat. No substitute accounts/targets.
3. Independently recorded exact endpoint/schema/account/CURRENT_USER/container/image/
   volume/version/UUID, disposable marker and browser/development/production exclusions.
4. Separately authorized read-only baseline/grant/configuration evidence, including
   migration inventory, synthetic-only provenance, effective roles/grant-pattern
   semantics and the canonical approved baseline digest. Read-only SQL is still a DB
   operation. Neither runner mode is a read-only collector.
5. Reviewed immutable source/dependency/interpreter boundary; updated source and
   migration approvals; exact-version metadata-rendering compatibility disposition.
6. Fresh shared-lock/no-competing-writer evidence, timeout/recovery procedure and
   permission to retain synthetic Users/audit/JUnit/private evidence and ID gaps.
7. Only after those gates, a separate short-lived approval for one exact mode/target/
   invocation. No automatic switch, retry, cleanup, down or schema disposal authority.

## 8. Recommendation and verification record

**Comparator: PASS for its fixed-source lexical contract. Runner: FINDINGS.
Not ready for guarded execution approval.** Preserve fail-closed behavior and all
current policy/handoff/isolation/baseline/lock/migration boundaries. Request no migration
or Feature-run approval until findings have a reviewed disposition and independent
runtime prerequisites exist. This report grants no read-only database access either.

Evidence gathered in this review:

- 48 existing Node source/pure-helper checks passed, unchanged.
- 13 additional synthetic comparator inputs rejected; escaped/unescaped synthetic
  grant forms both accepted by the current parser. Include-only PHP, no CLI dispatch.
- Five PHP -l checks; three bash -n checks; embedded Python ast.parse passed.
- MySQL GRANT reference consulted over HTTPS, not a database connection.
- Preservation: all 17 snapshotted implementation/test/boot files are byte-identical.
  Three review/status documents, 37 local link references, eight required sections,
  whitespace and git diff --check passed.

Only this new report, `docs/phase8-b4-implementation-results.md` and
`docs/phase8-ui-progress.md` are changed by this review. No implementation/test changes,
reset, migration, seed, privileges/credentials, Batch B/C, landing assets, commits,
pushes or deployment. **STOP after review.**
