# Release readiness checklist

**1 December 2026 · RELEASE NO-GO · Feature freeze NO.** This checklist records actual evidence and the decisions still requiring approval; it is not a release authorization.

## 1. Current baseline and inclusion boundary

- [x] Nonsecret runtime/test/CI-source inventory generated and reproducible; identity: `2da7de528f1f74bd53711e59a0197b6db4ac686d9572164719d3311c27592e26` (manifest `/tmp/opencode/uim-current-runtime-test-source-2da7de528f1f74bd53711e59a0197b6db4ac686d9572164719d3311c27592e26.tsv`). Recompute immediately before any approved test/release artifact. Any code/test/config/runner/workflow change invalidates it.
- [x] HEAD `f69316a64ae5096599c83a59be43a869008fc7bf`; dirty tree preserved; no staged changes.
- [ ] Owner reviews the runtime-source inventory and assigns ownership/inclusion for the current dirty changes before selecting a release artifact. The inventory excludes docs, artifacts, `.env*`, private storage, dependency installs and generated output; this does not decide whether excluded user work belongs in a later integration.
- [ ] Reconcile and preserve the tracked `artifacts/` screenshot changes, all 199 untracked paths, private-looking root document, and external `/tmp/opencode` evidence. Do not discard, stage or silently omit user work.
- [ ] Do not modify or reverify the frozen H0 candidate as a release artifact. Its recorded inventory comparison is not current acceptance.

## 2. Acceptance gates

| Gate | Current evidence | Remaining action | Responsible party |
|---|---|---|---|
| Functional matrix | 124 units: 0 verified, 114 unverified, 2 partial, 6 blocked, 2 N/A | Execute exact DB/HTTP/browser/worker acceptance; promote only rows whose positive, negative and failure paths pass on the pinned source | QA operator + module maintainer |
| H0 failures | Aggregate 259 tests / 1,924 assertions / 27 failures / 2 errors; individual rows unavailable | Deliver sanitized ledger reconciling every test/data set; no rerun is authorized by export request | QA run operator + owner reviewer |
| PHP Unit/Feature | 51 tests / 271 assertions PASS in selected pure no-app suite only | Exact isolated PHPUnit run in `QA_AUTHORIZATION_REQUEST.md`; full Unit and all standard Features, plus separate Batch D mode | QA operator |
| Browser/UAT | 667 offline/source/synthetic checks pass; no authenticated app/UAT run | Fresh browser-write preparation, exact account-backed role/workflow scripts, screenshots and persisted state checks | QA operator + application owner |
| Email | Pure intent/notification checks and authored Contact/member worker Feature tests; no DB or queue worker run | Array-transport Feature acceptance, actual queue:work path, rollback, recipients, disabled/re-enable, duplicate/failure cases | QA operator + email owner |
| Storage | Inspector/cleanup refusal and exact-version ZIP source fixes; report-only commands | No destructive apply until writer coordination, ambiguous-write handling and retention review are independently accepted | Storage owner + infrastructure operator |
| Formatting/build | Scoped Pint PASS; external-output production Vite build PASS with optional-fontaine warning; global Pint FAILs 6 unchanged files | Decide whether baseline style debt is in release scope; no unrelated formatter changes were made | Maintainer |
| Offline source suite | Final implementation run: 667/667 pass (three additional entrypoint/source contract cases); pure PHPUnit remains 51/271 | Keep source guards on active QA entrypoints; no H0 candidate files were recreated or read. | Maintainer |
| Hosting | Historical H5 evidence only | Current MariaDB/Hostinger H0–H7 gates, backups, private-file denial, cron/queue bounds and deployment rollback remain separate | Hosting operator + owner |

## 3. Proposed three-gate release map

This is the single practical grouping for future sign-off. H0–H7 labels remain in
the historical Hostinger plan for traceability; they are mapped below, not treated
as independent approval ceremonies. No gate is accepted by a source check or old
target evidence.

| Gate | Maps from | Required exit evidence |
|---|---|---|
| **1. Local functional acceptance** | H0 source/release baseline; H2 MariaDB compatibility source; H4 resource/workflow fixes; H5 application-level portion | Reviewed source inventory and inclusion list; all 29 H0 outcomes classified; isolated MariaDB migrations/constraints and Unit/Feature positive, negative and failure cases; CFIM/CHEAR/CADS account-based document and committee-request workflows; private versioned downloads/shares; fake-mail queue, rollback/dedupe/recipient checks; offline browser/source checks. No test touches `chs_uim`, `chs_uim_test`, production or guest intake. |
| **2. Hostinger staging and operations acceptance** | H1 purchased-plan capabilities; H3 cron/cache/queue operations; H5 host-dependent portion; H6 staging/UAT | Confirm PHP/extensions, MariaDB mode/grants, private storage permissions, CLI path, cron cadence, `timeout`/`flock`/process bounds and email quotas; authenticated role-based staging UAT and no-guest intake denial; private-file denial; queue+SMTP sandbox; backup/restore and measured RPO/RTO; responsive/accessibility/manual checks including BFCache. Host evidence is recorded, not inferred from local/MySQL checks. |
| **3. Production release and handover** | H7 release; production-dependent remainder of H1/H6; owner decisions | Owner-approved artifact/migrations, backup and rollback package, DNS/TLS/proxy and secret configuration, bounded cron/queue monitoring and operational ownership, administrator/member runbooks, no-guest cutoff/existing-obligation disposition, final matrix sign-off. Production email activation, commit/push/deploy and any data/capability retirement each retain their separate explicit approval. |

### Mandatory H0–H7 crosswalk (nothing waived)

- **H0 → Gate 1:** exact reviewed source composition, inclusion/exclusion list, unresolved H0 27 failures/2 errors investigation, and no candidate mutation.
- **H1 → Gate 2:** Hostinger account capabilities and written private-DMS permission, effective grants, PHP extensions, cron/process/lock limits, SMTP quotas and storage budget.
- **H2 → Gate 1 + Gate 2:** local MariaDB compatibility/transaction/constraint acceptance, then confirmation on the actual Hostinger MariaDB version and mode.
- **H3 → Gate 1 + Gate 2:** source/config guards locally; actual Hostinger bounded scheduler/queue timeout, overlap and CLI behavior in staging.
- **H4 → Gate 1:** ZIP bounds/version authorization, workflow and resource-failure coverage; no cleanup apply until a separate safe-writer protocol is proven and approved.
- **H5 → Gate 1 + Gate 2:** application-level DB/HTTP/role cases locally and host-specific cron, queue, sandbox SMTP, backup/restore and manual/accessibility acceptance on staging.
- **H6 → Gate 2:** protected Hostinger staging, private-path denial, TLS/proxy, real staging OAuth/SMTP where separately approved, measured restore and client UAT.
- **H7 → Gate 3:** reviewed immutable artifact, additive migration procedure, backup, smoke/monitoring, rollback, operator ownership and client sign-off.

The `deployment_append_only` grant remains **NOT VERIFIED** and must not be presented
as passed. It is not silently waived by regrouping the stages; product/security owners
must decide whether the application-enforced append-only baseline is sufficient for
Hostinger before release, as already required by the implementation plan.

## 4. Consolidated owner decision sheet

All choices below are **recommendations, not approvals**. Record each as Approve / Reject / Modify with owner, date and exact scope before code/config cutover.

| Decision | Recommended policy | Current state / consequence of approval | Owner decision |
|---|---|---|---|
| Permanent no-guest intake retirement | Permanently deny anonymous operational intake in both HMAC pipelines; authenticated member flow only | Current `GUEST_FORMS_ACCEPT_NEW_INTAKE` defaults false but an environment override can reopen it. Approval is required before making closure non-overridable and coordinating external sender retirement. | PENDING |
| Historical guest data and access | Retain all guest/import rows, activities and private attachments. Full identifiable case access only for explicitly approved administrative roles; any executive oversight stays identity-free/read-only. Members do not inherit ownership by matching email. | Current records/capabilities were not inspected. Policy scope must be confirmed before changing access or retiring views. | PENDING |
| Open guest cases and outstanding obligations | Allow already legitimate cases, queued deliveries, acknowledgements and receipts to finish under existing policy; do not issue new obligations after the agreed cutoff. | `GUEST_FORMS_LEGACY_DELIVERY_ENABLED=true` preserves current delivery behavior. Turn off new grant/invitation issuance only after open-case and queue disposition is approved; existing signed capabilities remain until their approved expiry/revoke disposition. | PENDING |
| Google Forms/HMAC integration | Retire both senders after the application cutoff; record external shutoff evidence and keep receipt/dedup/history tables. | No sender-side verification or provider access occurred. | PENDING |
| Archived personal-folder restoration | Permit only the owner to restore their own archived personal folder when its parent is active/valid and sibling name is unique. Deny other members/admins; never revive grants or expand visibility; fail closed on conflict. | Current `canManage` denies archived-folder restore. Implement only after this exact policy is accepted. | PENDING |
| Google OAuth | Keep deferred; not a current acceptance requirement. | No provider access/config change. | DEFERRED |
| Destructive storage maintenance | Keep `documents:prune-orphans` and `system:storage-housekeeping` report-only; no age/snapshot/operator flag is proof of safe deletion. | Writer coordination and ambiguous-commit recovery are not implemented. | APPROVED SAFE DEFAULT; no destructive approval |

## 5. Non-destructive storage and log monitoring plan

Until safe cleanup is independently designed and accepted:

1. Have the hosting/storage operator record daily aggregate volume capacity/free-space and inode/usage metrics for the private documents volume and application logs. Do not enumerate names or inspect contents in agent reports.
2. Track aggregate object/file counts and age bands only through a reviewed metadata-only inventory. Never treat age or an empty reference scan as deletion authority.
3. Track queue backlog and `failed_jobs` by count/state only; do not expose payloads, recipient addresses or exception bodies.
4. Set warning/critical thresholds with the storage owner before production. Until thresholds/retention are approved, escalate capacity pressure and expand storage rather than deleting ambiguous data.
5. Keep temp/log sweeping disabled. Define explicitly owned namespaces, writer reservation coverage, durable ambiguous-write state and recovery before proposing apply mode.
6. Future synthetic acceptance must include paused/concurrent writers, committed and rolled-back writes, lost/ambiguous commit, missing references/schema, malformed payload, symlinks/path escape, unknown age, shared paths, delete failure, and a true orphan. Only then request separate destructive-operation approval.

No monitoring service, database query, filesystem traversal, cleanup or production operation was run for this plan.

## 6. Release artifact, migration, backup and rollback requirements

- [ ] Pin one reviewed source identity and an explicit release path list. Exclude secrets, private evidence, H0 candidate files, generated UAT passwords, local dependency/build output and unrelated artifacts unless the owner explicitly chooses otherwise.
- [ ] Review PHP 8.5/Laravel 13 and Hostinger MariaDB compatibility on the selected artifact. No production migration or compatibility claim is made here.
- [ ] Review additive migrations and production migration order against an isolated MariaDB target. Never edit applied migrations or use `migrate:fresh` outside the disposable QA schema.
- [ ] Build off-host with locked Composer/npm dependencies; retain the exact manifest and artifact digest. The latest local Vite build is external-output/no-dotenv and is not a release artifact.
- [ ] Back up DB and private document storage off-host before a deployment; record restore time, owner, RPO/RTO, file/version/attachment consistency checks and restoration evidence.
- [ ] Rollback must restore compatible code and data/files without deleting audit history or historical versions. Do not automatically reverse uncertain committed writes or migration-down paths.
- [ ] Verify that only `public/` is web-served; private documents remain streamed through policy-checked routes. No Hostinger/private-file test was run.
- [ ] Prepare production SMTP/cron requirements: array/fake acceptance first; separately approved staging SMTP, `notifications` queue worker bound/retry behavior, cron cadence, overlap lock, failed/uncertain delivery handling and explicit production activation approval. Production email remains disabled.
- [ ] Complete separate administrator/member operator documentation and handover, including account/authority lifecycle, document/version access, guest history, restore/backup and incident escalation.
- [x] Map H0–H7 into the three proposed gates in §3; retain the original criteria and unresolved statuses.
- [ ] Do not infer acceptance of any mapped phase from historical evidence; meet every gate-specific exit criterion here.

## 7. Current stop conditions

- Do not run PHPUnit Feature, database, authenticated browser/UAT, queue-worker, migrations or database resets until `QA_AUTHORIZATION_REQUEST.md` is explicitly accepted and every runner preflight passes.
- Do not execute the H0 runner or open raw H0 output; only the offline sanitized export request in `H0_FAILURE_TRIAGE.md` is in scope.
- Do not enable destructive storage apply, perform migration disposal, delete historical rows/attachments, send real mail, contact providers, deploy, commit or push.
- Preserve the current dirty tree, frozen candidate, prior evidence, QA resources and private handoffs; refresh the path inventory before any release action.

**Release/feature-freeze decision: NO-GO pending current-source DB/browser/worker acceptance, H0 triage, owner policy decisions, and a reviewed release inclusion list.**
