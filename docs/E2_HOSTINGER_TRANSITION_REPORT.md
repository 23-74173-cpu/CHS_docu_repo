# E2 closure → Hostinger transition report

**20 November 2026 · E2 Case 01 recovery CLOSED.**
**Production NO-GO.** Report location:
`/home/joed/docu_repo/docs/E2_HOSTINGER_TRANSITION_REPORT.md`.

Authority: [Hostinger plan](HOSTINGER_IMPLEMENTATION_PLAN.md),
[master status](../qa-audit/PROJECT_PHASE_STATUS.md),
[progress](uim-remaining-work-progress.md), both worktrees' `AGENTS.md`, and
`/home/joed/docu_repo_main/docs/phase8-10-e2-owner-helper-report.md`.
Only repository metadata/source and documentation were read. No private evidence,
handoff, credential, database, container or hosting account was accessed this pass.

## 1. E2 readiness and owner authorization

| Item | Current assessment |
|---|---|
| Recovery source | **Re-measured and unchanged:** `34bc5ecf45be87db57d7fc6bc6cd06f656af9c0c82a528376386e43f8ed5fb42` in `/home/joed/docu_repo_main`. This is a source fingerprint, not a grant of approval. |
| Case 01 | **CLOSED** as `failed-revoked` under `E2-RECOVERY-C01-20261120-01`. Ledger and journal generation **3**, journal sequence **2**, `active=none`, `accepted_source_matches=yes`. The original E2 execution schedule is retired; its 51-case inventory is preserved for H5 MariaDB acceptance. |
| Effects so far | Schema preserved (zero tables); runtime and inbox evidence preserved. No retry, `state-init`, E3, disposal, push or deploy performed. |
| Prepared correction | Raw `mysql -N -B -r` output, journal-tail/ledger inspection, supported `recover()` transition, terminal-token/descriptor fixes and bounded diagnostics. Source reviewed against the report; not modified here. |
| Offline readiness | Python **17/17**, PHP state **15/15 (117 assertions)**, source guards **19/19**, all freshly passed without app/DB boot. |
| Live readiness / closure | **CLOSED.** No further live recovery is authorized or needed. |

### Exact approval requested — recovery only

Proposed reference **`E2-RECOVERY-C01-20261120-01`** renews the unexecuted proposal;
it does not assert that the older `…20261119-01` was approved or consumed.

> Authorize one Case 01 / attempt 0 recovery using the fingerprint above and the
> existing owner helper in `/home/joed/docu_repo_main`: read-only status, append fresh
> source acceptance, validate the exact existing target/custody/state/grants, recover
> `created → failed → failed-revoked`, append the two matching journal entries,
> revoke the runner's and witness's Case 01 grants, validate their remaining grants,
> and inspect final status. Preserve all evidence/resources. Stop on the first
> refusal; no retry, pilot, baseline, new ledger, schema reuse or disposal.

**STOP here until the owner explicitly approves that scope.** Authorization strings
are references, not authorization by themselves. Tokens are minted just in time by
the approved helper, with its bounded expiry; none were minted in this preparation.

### Owner command sequence — do not execute before approval

Run each command individually from the trusted owner terminal; inspect its result
before continuing. A zero exit code from `status` is insufficient if it prints
`ledger_state=unavailable`. Do not paste this as an unattended batch.

```bash
cd /home/joed/docu_repo_main

sudo /bin/bash -p scripts/qa/qa3316-batch-d-owner-helper.sh status

sudo /bin/bash -p scripts/qa/qa3316-batch-d-owner-helper.sh accept-source \
  --sha=34bc5ecf45be87db57d7fc6bc6cd06f656af9c0c82a528376386e43f8ed5fb42 \
  --authorization=E2-RECOVERY-C01-20261120-01 --apply

sudo /bin/bash -p scripts/qa/qa3316-batch-d-owner-helper.sh status

sudo /bin/bash -p scripts/qa/qa3316-batch-d-owner-helper.sh recover-case \
  --case=1 --attempt=0 \
  --runtime=/tmp/opencode/batch-d-qa-c01a0_2d3043b8c6e4 \
  --inbox=/var/lib/uim-qa/private/witness-inbox/case-01-20261119T115205Z-eadcf66d \
  --authorization=E2-RECOVERY-C01-20261120-01 --apply

sudo /bin/bash -p scripts/qa/qa3316-batch-d-owner-helper.sh status
```

Before acceptance, require the fingerprint to match and the journal/ledger to show
the expected active Case 01 at generation 1. After acceptance require
`accepted_source_matches=yes`. The recovery's preflight must independently confirm:

- Existing running `uim-mysql-qa-3316-20261111`, pinned image
  `mysql:8.0.45@sha256:4af1f8815716546f5b12410f7621f37f93db8dd11a184706ef59111930b8c2ff`,
  sole publication `127.0.0.1:3316`, MySQL 8.0.45 and UUID
  `ce0ac410-ddaf-11f1-b0a3-d6b545af897c`.
- Correct separate runner/owner identities, private directories/handoffs, zero
  runner/witness sessions and no competing helper/operator invocation.
- Exact accepted source, matching journal/active-run/ledger identity, no
  `ledger.json.next`, schema inventory matching ledger entries and the existing
  runtime/inbox locations with required ownership/modes.
- Runner grants either exact Case 01 or USAGE-only; witness grants either exact
  Case 01 or observer-only. Unexpected grants refuse before ledger recovery.

No container startup/recreation, private-input inspection or manual grant/journal
repair is included. If any prerequisite differs, preserve and report it. A resume
after interruption is technically supported at certain boundaries but **not** an
automatic retry authorization. Terminal-before-witness-revoke failure needs review.

### Closure verification record — all live fields pending

| Required evidence | Expected successful result | Observed this pass |
|---|---|---|
| Helper completion | `recovery=closed`, `state=failed-revoked`, `journal_tail_sequence=2` | **NOT RUN** |
| Ledger / custody | Same ledger ID `9128d5ed5d243c6db23c208c13768950`; ledger and journal same generation-3 head; `active=none`; only Case 01 entry, `failed-revoked` | **NOT RUN** |
| Prefix integrity | Original sequence-0 line/digest retained (`0f19db2f0a8ba1d967c1d0f5f968a802179f090949983c5521dc11078973e081`); exactly two approved successors; anchor unchanged; old approvals/acceptances retained | **NOT RUN** |
| Grants | Helper confirms runner USAGE-only and witness observer-only before reporting closure; no claim that observer privileges are absent | **NOT RUN** |
| Evidence / resources | Existing schema, runtime, inbox, journal/digest custody, approvals, container and volume retained; no baseline/result/case-pass record fabricated | **NOT RUN** |
| Final observation | Owner records post-recovery sessions/schema-table inventory and permitted evidence-integrity verification; status alone does not query all remaining DB resources | **PENDING** |

After success, record sanitized status/completion output, time, new run/approval IDs,
final head/digest, grant validation, resource observations and owner evidence attestation
in this table and the original E2 report. Use approved observation/preservation paths;
do not dump or ad-hoc hash private handoffs/credentials. Record retained empty paths
as evidence, not garbage. Only then mark **RECOVERED — FAILED-REVOKED**, never case PASS.

## 2. Retirement disposition — ACCEPTED

E2 Case 01 recovery closed under `E2-RECOVERY-C01-20261120-01`. The original
MySQL/3316 Batch D E2 execution schedule is **retired without completing its remaining
runs**. Case 01 is an interrupted attempt closed `failed-revoked`, not a passed test;
other unexecuted cases remain **NOT RUN**. E0, E1, A-6 and A-7 acceptance are preserved
with their original source/target limitations. The 51-case inventory and applicable
requirements carry into H5 MariaDB coverage. E4/A-8 disposal remains deferred and
requires separate authorization. Retirement authorizes no deletion or new run.

Retained in `/home/joed/docu_repo_main/` and its history:

- `docs/phase8-10-e0-readiness.md` (E0 review after R-E0-6 correction).
- `docs/phase8-10-e1-execution-record.md` (E1 PASS, 19 November).
- `docs/phase8-10-post-a7-consolidation.md` and original A-6/A-7 evidence references:
  A-6 `UIM-QA-A6-20261118-02`, A-7 `UIM-QA-A7-20261118-01`, accepted source-v5
  `8ae88a6b17e967f958801b139797fef31f91350cc35c1a67030fb32a6cb5cbb4`.
- `docs/phase8-10-batch-d-case-manifest.tsv`: confirmed **51 cases / 27 methods /
  51 unique schemas**, including 22 guest-handler rows. Preserve original IDs.

H5 must map every inventory row to an equivalent scenario, explicit justified
disposition or open gap: proof failures, guest/role/committee denial, persisted
deltas, last-Adviser/authority checks, session revocation, audit rollback/causation,
media cleanup, archive retention and grant parent/version/expiry binding.
Do not require MySQL-only schema names, root grants, witness accounts or 3316 machinery
on Hostinger. Keep **`deployment_append_only` and 30 unsupported event-completeness
claims NOT VERIFIED**; retirement is not proof of absence/presence of events.

Retirement acceptance, E2 closure and H5 acceptance are three distinct records.

## 3. Preliminary H0 comparison and recommended baseline

**Inventory only. Reconciliation/integration is held until closure and retirement
are accepted.** These are linked worktrees sharing Git history, not unrelated repos.

| Worktree | Branch / exact committed identity | Pre-report working state |
|---|---|---|
| `/home/joed/docu_repo` | `ui/request-workspace-batch`; HEAD `26041127344737c6ef8452aca72b0e25e02a54f0`; tree `c7985b2643483977fa8b438c88154a1d32cdcd48` | 27 tracked modifications, 77 untracked files including generated graph assets, demo/presentation work and Hostinger documentation; not a frozen release tree. |
| `/home/joed/docu_repo_main` | `dev/continue`; HEAD `b80c5df64e55a0295b709b87a9d15a2ce4131243`; tree `0fc93b126d0d569513361dab68fe78eb2099d3cf` | 13 tracked modifications: 7 QA scripts, 3 tests, 3 E2 docs; 7 untracked files including audit/handoff/workspace evidence. Recovery fingerprint above includes source changes, not documentation. |

Common ancestor: **`bc84b3ef72a2c04eca436164d4f7bdd60007b150`**. Commit ancestry
counts are 6 current-only / 101 main-only, but patch equivalence identifies five
current-only commits already represented in main. The non-equivalent `e9d9c77`
versus `9ce72ee` differs in demo workflows/tests and three UAT/checklist documents;
it is not a reason to replay the whole UI batch.

The two committed heads differ in **220 paths excluding graph/landing-preview
generated trees**: 3 app, 1 seeder, 5 public, 8 views, 43 QA scripts, 108 tests,
39 docs, 11 OpenCode files and 2 root files. These counts are inventory, not reviewed
merge selections. Dockerfile/Compose/docker scripts, config/routes and Composer/npm
manifests have **no committed difference**; both still need Hostinger remediation.

| Change family | Recommended selective disposition after acceptance |
|---|---|
| Main application fixes | Keep newer dashboard assignee/reviewer/approver options, nullable unpinned-share audit state (`SecurityAuditAction`, `ProtectedGrantState`), accessibility/focus/dirty-dialog fixes and their regressions. Their absence from the current head is concrete—not a reason to reopen all completed phases. |
| Main E2/QA work | Preserve recovery changes/tests as a reviewable unit and E0/E1/A-6/A-7 evidence. Keep gated utilities for historical QA, exclude them from production artifacts. Do not carry MySQL runtime assumptions into MariaDB acceptance. |
| Current uncommitted application/demo work | Preserve `.dockerignore`, `DemoRemove`, `config/demo.php`, `DemoDataSeeder`, new `ClientDemoSeeder`, seeder tests, landing CSS/Blade and demo guides. Review hunk-by-hunk. Main's older seeder flow conflicts with current assigned-reviewer fixtures; retain the approved three-stage workflow, not an older demo shortcut. None of these seeders is production onboarding approval. |
| Current documentation/content | Bring the Hostinger plan/audit/roadmap overlays and needed UAT/checklist/presentation material into the selected history after review. Main lacks the current checklist/UAT guide files; do not inherit those deletions blindly. Keep presentation assets out of the public artifact unless explicitly intended. |
| Graphs, handoffs and retained QA evidence | Preserve in place and classify separately; neither auto-merge generated output nor discard it. No private evidence is copied into Git/production. |

**Recommended single baseline:** anchor the future integration branch at
`b80c5df64e55a0295b709b87a9d15a2ce4131243` from `docu_repo_main`, incorporate the
reviewed recovery patch/evidence, then selectively integrate the current worktree's
nonduplicate changes. Do this in a separately approved integration branch/worktree
after closure/retirement; do not repurpose or overwrite either dirty working tree.
Record the eventual commit/tree, source manifest, pending exclusions and focused
regression results. **No reconciled release baseline exists yet; no merge, cherry-pick,
copy, commit or branch creation occurred here.**

## 4. H1 — one consolidated owner checklist

**Confirmed account capabilities: none.** No account access or account-specific
evidence was supplied. The audit's published Premium/v6 figures (PHP 8.5 option,
1 CPU, 2 GB RAM, 20 GB disk, 400,000 inodes, 3 GB/database, 40 PHP workers,
50 DB connections/user, SSH and cron availability) are **plan specifications only**;
purchase/version/region may differ. Account permission and quota confirmation cannot
be completed offline or inferred from public support pages.

Provide the following once, with dates and redacted screenshots/support responses
or narrowly selected nonsecret outputs—**no passwords, tokens, full phpinfo/env dumps,
private paths/content or database dumps**. No new services/purchases are requested.

| Owner action / evidence needed | Acceptance requirement | Account status |
|---|---|---|
| Identify purchased Premium plan/version/region and current quotas | Actual disk/inode/DB/CPU/RAM/process/worker/connection/upload/import limits; usage and headroom | PENDING |
| Show selected web PHP and SSH/cron PHP versions | 8.5 consistently; required PDO MySQL, fileinfo, mbstring, OpenSSL, ctype, tokenizer, DOM/XML, cURL, GD, ZIP; compatible Composer platform | PENDING |
| Obtain existing account DB metadata via approved read-only access | Exact MariaDB version, InnoDB availability, strict SQL/charset; effective grants and whether a separate runtime user/table grants are supported. No DDL, trigger or root access assumed | PENDING |
| Obtain written DMS permission from Hostinger support | Authenticated institutional documents, retained versions, controlled expiring guest links, 20 MiB documents and bounded ZIP exports permitted; no anonymous file dump or archival/backup repository | PENDING — local-storage gate |
| Confirm site layout restrictions | Only `public/` reachable; private persistent directories outside web root; symlink/document-root/open_basedir and writable storage/cache/temp capability | PENDING |
| Confirm cron/CLI constraints with support/hPanel | One-minute scheduling; real time/memory/process/disabled-function limits; scheduler child-process support; bounded queue termination/PCNTL or an approved alternative; nonblocking overlap locks | PENDING |
| Confirm persistence/locking topology | Web and cron share private local files with working file locks; DB sessions/jobs/cache-mutex tables permitted. Actual contention/expiry behavior deferred to authorized H5/H6 tests | PENDING |
| Confirm mail service and DNS ownership | Authenticated SMTP endpoint/port/TLS, sender verification, quotas, SPF/DKIM; no secret pasted. Provider sending acceptance is later, not a mail fake | PENDING |
| Confirm storage/backup/restore operation | Host backup schedule/retention/restore scope and off-host destination available within budget; protect stable keys and DB/file consistency. Agree backup owner/RPO/RTO; restore drill remains H6, not performed | PENDING |
| Supply sanitized recovery outcome when authorized | Completion/status output plus approved closure/resource/evidence observations in §1 | PENDING — recovery authorization first |

Suggested single support request: “Can Premium host our private institutional Laravel
document workflow with retained versions, authenticated downloads, expiring approved
guest links and bounded ZIP exports? No anonymous uploads/file dump, streaming or
on-account backup archive. Please confirm permitted use, private web-root layout,
PHP 8.5 CLI/cron/process limits and database privilege controls for our account.”

Use the already-selected profile: file application cache, database sessions/queues,
database scheduler mutexes, `notifications,default`, SMTP and off-host backups.
If table grants are unavailable, document application-only audit tamper resistance;
do not remove transactional audit writes or application safeguards. If DMS storage is
refused, pause for the consequential storage/budget decision—no automatic paid fallback.

## 5. Changes, verification and next batch

- This pass adds this report and links it from the Hostinger plan, master status and
  consolidated progress. **No application/QA implementation, commits or live actions.**
- Fresh targeted checks: `python3 -B tests/Unit/batch_d_owner_helper_test.py` **17 PASS**;
  `vendor/bin/phpunit --do-not-cache-result --no-configuration --bootstrap vendor/autoload.php
  tests/Unit/Qa3316BatchDStateTest.php` **15 PASS / 117 assertions**;
  `node --test tests/browser/batch-d-owner-helper-source.test.mjs
  tests/browser/batch-d-preparation-source.test.mjs` **19 PASS** (all in `docu_repo_main`).
  No full suite/build, stale-test edits, runtime cache cleanup or app boot.
- Documentation references/whitespace checks passed. Recovery source fingerprint
  and `docu_repo_main` Git status were unchanged after the checks; existing work was
  preserved. No release baseline commit was created.
- Stale pre-arming assertions remain a known follow-up (`batch-d-runner-source`,
  `a1-preflight-source`, `Qa3316BatchDTest`). Freeze recovery source now; after closure,
  adapt expectations to approved gates with negative refusal cases, never weaken them.
- Existing QA-CHECK-001, 117-versus-127 manual case definitions, real BFCache,
  accessibility/provider and MariaDB acceptance gaps remain as mapped in the plan.

**Next batch:** owner-authorized Case 01 recovery and closure observation only →
owner retirement acceptance → H0 selective source reconciliation/freeze plus H1
account evidence. The first later implementation batch is **H2 MariaDB schema/driver
compatibility with focused regressions**, only after H0/H1 and separate authorization.

## 6. Current H0 worktree inventory — 30 November 2026

**Targeted path/hunk reconciliation only; no candidate release tree was assembled,
staged, committed, deployed, or cleaned.**
The November 20 counts in §3 are historical. This checkout is `/home/joed/docu_repo`,
branch `main`, HEAD `f69316a64ae5096599c83a59be43a869008fc7bf`, tree
`4899ddea18490530455b7d0e6742daebf84b2c74`. It is a descendant of
`integration/hostinger-h0-20261120` at `7da2f634`; current `main` is 26 commits ahead of
that integration ref and 2 commits ahead of `origin/main`. The designated
`/home/joed/docu_repo_main` worktree remains at `b80c5df` and
`/home/joed/docu_repo_hostinger` remains at `7da2f63`. These are ancestry facts, not a
selection or equivalence review of the dirty files.

At inventory snapshot: **178 tracked paths changed (5 deletions), 172 untracked paths**.
Untracked root counts were
66 tests, 44 docs, 17 views/resources, 15 public assets/source files, 11 app files,
11 QA scripts, 2 config files, 2 migrations, and four root one-off files (task brief,
two HTML design artifacts, and a personal PDF). No claim is made that these are all
release-intended; ownership and hunk-level review are still required.
The candidate path/hash manifest added afterward is one additional untracked document
under `docs/reports`; its 350 rows are the pre-manifest snapshot. It records
HEAD/worktree SHA-256 values for candidate source/assets and base hashes for deleted
files. Rows marked `HUNK_RECONCILE` identify full-file snapshots, not hashes of an
assembled release hunk; excluded docs/tests/private/generated files are not payload
hash inputs. The snapshot is stale historical evidence, is intentionally not part of
this commit, and remains untracked outside Git. Its base anchor is the historical H0
candidate identity, not the current source identity.
Tracked path counts are 51 tests, 39 resources/views, 28 app, 20 docs, 13 public, 5
artifacts, 5 scripts, 4 config, 3 docs_dev, 2 bootstrap, and eight singleton
root/deploy/database/route files. This is a path-area tally; mixed-file purpose still
requires the hunk-level review below.

| Work family | Current inventory / disposition for baseline review |
|---|---|
| Product candidates | Committee Request/request workspace controllers, services, routes, views, CSS/JS and tests are mixed across tracked and untracked paths. Review as one functional set; retain existing workflow/security behavior. |
| Account recovery / email | Native member email and the new password-recovery implementation/config/migration/tests/docs are candidates. Owner-reported local recovery acceptance is 7 tests / 38 assertions, zero failures/errors; the additive audit migration passed MySQL 8.0.45. Do not infer MariaDB/Hostinger acceptance; keep production recovery and member email disabled. |
| Migrations/config/dependencies | Two untracked additive migrations cover `notification_emails` and the password-reset audit constraint. Existing MariaDB ledger compatibility is a base dependency. `composer.json`/lock change only PHP platform requirements (`^8.4.1`, Composer platform 8.5.0); no package was added. `.env.example` and app/session/audit config select MariaDB and default mail flags off. Host PHP/CLI and MariaDB acceptance remain H1/H6 gates. |
| Shared-host operation | Production configuration guard, MariaDB compatibility, cron/deploy templates, and PHP/session/cache settings are mixed with the product diff. Keep only the Hostinger-targeted runtime pieces after source review; Railway examples are not the production target. No provider behavior is accepted by these source changes. |
| Guest-related changes | Guest controllers/views/tests have pending modifications and replacements, while routes/data/capabilities remain active. Keep them out of any retirement patch until the client confirms each capability in `LEGACY_GUEST_FUNCTIONALITY_AUDIT.md` and an approved cutover is defined. Preserve all records and applied migrations. |
| Guest email overlap | `CommitteeRequests` replaces the external imported-request decision Mailable with registered-member email; the old Mailable/view and their test expectations are deleted/changed. This is separate from private document delivery. The current guest-preservation instruction controls H0: retain the baseline Mailable/view/call and select the registered-member `MemberEmails` additions separately. Do not select the removal hunk; any later LG-10 retirement requires explicit client approval. |
| QA / acceptance | `scripts/qa/**`, `tests/**`, H5/Batch D contracts and feature fixtures include guarded QA work. Preserve accepted evidence and source controls; never ship QA runners/private evidence in the production artifact. Batch D was not rerun for this inventory. |
| Landing/design/presentation | Owner has directed preserving the latest frozen landing files without redesign. The dirty `uim-alternative.blade.php` and `landing-reference.css` reference untracked `chs-pixelfx-contours-static.png`, `chs-pixelfx-contour-{a,b,c,d}.png`, `chs-pixelfx-grain-{cfim,forest,leadership}.png` and `chs-topography.svg`; include those plus both attribution text files together. Exclude separate HTML previews, screenshots and unreferenced assets from the production artifact. |
| Docs and planning | `docs/**`, `docs_dev/**`, `AGENTS.md` and `CURRENT_CHECKPOINT.md` contain overlapping status, QA and planning updates. Reconcile authoritative current docs and preserve historical records; do not merge planning files wholesale. |
| Unrelated/private candidates | The personal PDF and one-off HTML/task artifacts are not application dependencies. Preserve in the worktree but exclude from the application release and integration commit unless their owners explicitly select them. |

### Immediate ownership classification

- **Intended by the 30 November request:** account-recovery source/tests/docs and audit
  migration; the supplied MySQL 8.0.45 local acceptance record; the guest-retirement
  decision addendum (proposal only); the council handover procedure; the synthetic
  recovery result; this H0 inventory; and correction of the dashboard's stale reference
  to the deleted Committee Request detail partial. These remain uncommitted.
- **Existing candidate product work, not yet release-selected:** committee/request
  workspace routes, controllers, services, views, CSS/JS and their Feature/browser
  tests; member/email/notification changes; H4 responsive/layout changes. Review each
  as a coherent set against the H0 source and its own acceptance evidence. Do not
  assume that being on `main` or passing a source test makes it Hostinger-ready.
- **Hold for explicit disposition:** guest UI/handler edits and deleted detail partials;
  the final client choice on external delivery/receipt is still required. Keep routes,
  capabilities, records and migrations intact in the meantime.
- **Exclude from the production artifact:** `scripts/qa/**`, `tests/**`, `artifacts/**`,
  private QA evidence, `docs_dev/**`, personal/one-off PDF/HTML files, generated
  presentation screenshots, and unused design previews. For the landing only, include
  the exact owner-approved frozen Blade/CSS/asset dependency set; do not overwrite the
  current worktree to obtain it.

Five already-deleted tracked files remain in the dirty tree, including the old
committee-decision email/view and three legacy detail partials. They were not deleted
in this inventory. Review their replacements and references before selecting source;
do not treat those pending deletions as permission to retire guest routes, external
delivery, or historical behavior.

### Candidate release file closure (not yet selected)

- **Auth, protected actions, email:** include `routes/web.php`, account-recovery and
  email controllers/services/jobs/notifications, `User`, protected administration and
  audit changes, both email/recovery config files, and `.env.example`. Keep both
  `UIM_EMAIL_NOTIFICATIONS_ENABLED=false` and `UIM_PASSWORD_RECOVERY_ENABLED=false`.
- **Schema/dependencies:** include the two new additive migrations (`notification_emails`
  and reset-audit constraints), all earlier selected migrations including the MariaDB
  ledger variant, plus `composer.json`/`composer.lock`. The Composer change only raises
  PHP/platform requirements (no package addition); Hostinger web/CLI PHP 8.5 is not
  yet account-verified. MySQL 8.0.45 local acceptance does not replace MariaDB testing.
- **Views and browser assets:** include the selected login/recovery/admin account views,
  committee/request workspace views and shared components with their CSS/JS closure.
  `layouts/base.blade.php` requires `ui.css`, `sidebar.css`, `selected-reworks.css`,
  `workspace-reference.css`, `modal-reference.css`, `mobile-bottom-sheets.css` and
  `scroll-discovery.css`, plus route-conditional V26/Documents V2 and the two request
  workspace styles. It loads `public/js/ui.js`, which lazy-loads `request-overview.js`.
  Missing linked files can break rendering (`filemtime` is evaluated), so include the
  full selected dependency closure. Regenerate the Vite artifact from the exact reviewed
  source rather than reusing a stale `public/build` directory.
- **Preserve but exclude from the production artifact:** `tests/**`, `scripts/qa/**`,
  `artifacts/**`, private QA evidence, `docs_dev/**`, presentation/history audits,
  one-off HTML/PDF files, and unreferenced landing previews. Keep the current frozen
  landing Blade/CSS and referenced artwork/attribution files together; no new design
  changes are in scope.
- **Guest delivery:** do not remove guest models, routes, jobs, notifications, public
  signed delivery/receipt endpoints, their migrations, or their data until the client
  selects the LG-04/LG-06/LG-07/LG-09/LG-12/LG-21 decisions in
  `LEGACY_GUEST_FUNCTIONALITY_AUDIT.md`.

This is the **candidate release manifest at path-family level**, not the final per-file
allowlist. Hunk-level ownership, full route/test coverage, MariaDB migration acceptance,
and client approval remain required before producing a frozen release tree.

**H0 disposition:** the owner approved current `main` HEAD
`f69316a64ae5096599c83a59be43a869008fc7bf` as the candidate anchor, **not** the final
release baseline. The working tree mixes unrelated work and has no reviewed
production-file allowlist. Next, record an owner for each change family, review diffs
against the candidate, select an exact commit/tree and production artifact exclusions,
then obtain the separately required integration/release approval. Keep the frozen landing
page and all prior work untouched while doing so.
Do not expand MySQL QA infrastructure, perform E4/A-8 disposal, start H2–H7, push or deploy.

### Exact safe reconciliation procedure (prepared, not executed)

1. **Freeze the inventory:** record `HEAD`, tree hash, `git status --porcelain` path/status
   list and current H0 anchor. Do not read or include `.env`, credentials, private evidence,
   or personal-file contents. Keep the current `main`, `docu_repo_main`, H0, audit, and
   A1-readonly worktrees untouched.
2. **Disposition every path/hunk:** annotate the 178 changed and 172 untracked paths as
   `include`, `hold`, or `exclude`; name an owner and purpose. For mixed files
   (`routes/web.php`, `app/Services/CommitteeRequests.php`,
   `app/Services/MemberAccountChanges.php`, `app/Http/Controllers/GuestRequestController.php`,
   `resources/views/guest-requests/**`, `resources/views/layouts/base.blade.php`,
   `resources/views/uim-alternative.blade.php`, shared CSS, Composer/config, QA runners,
   `AGENTS.md`, and project/checkpoint docs), review individual hunks, not whole-file
   replacement. Resolve each of the five deletions against its replacement and source/test references.
3. **Assemble a fresh candidate only after source-scope approval:** the owner has approved
   `main` `f69316a64ae5096599c83a59be43a869008fc7bf` as the candidate anchor, not the final
   baseline. Verify a new worktree path does not exist before creating one from that commit;
   do not reuse or overwrite a listed worktree. Leave original edits intact as source material.
4. **Apply only `include` hunks/files:** carry complete dependency groups from the manifest
   above. The approved frozen landing is the current Blade/CSS pair plus its 9 referenced
   PNG/SVG files and both attribution files; carry them unchanged, never partially.
   Keep email and recovery flags false. Preserve guest history and external delivery until
   client disposition.
5. **Validate the candidate, not this dirty tree:** check Composer platform requirements,
   migration order, route/view/CSS/JS asset closure, and focused source/unit tests. Run
   database Feature/migration tests only through the separately approved exact-target
   runner/preflight. Do not rerun Batch D/H5 or expand QA infrastructure. Build to an
   isolated output directory; exclude tests, QA scripts, private evidence and other
   non-runtime artifacts only from the deployment package, not from repository history.
6. **Close H0 only on evidence:** review the final candidate diff and file manifest against
   the dispositions, verify the original worktrees remain untouched, then obtain approval
   for the exact final commit/tree. This does not authorize H1/H6/H7 or deployment.
