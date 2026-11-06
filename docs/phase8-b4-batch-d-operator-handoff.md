# Batch D operator handoff — source-prepared, not runtime-authorized

**Status: NO APPROVAL EXISTS. NO LIVE RUN IS AUTHORIZED BY THIS DOCUMENT.**
This handoff records the exact remaining gates and the commands an independent
reviewer/operator would use after separate approval. It contains no credentials,
no real contacts, no approval token, no measured execution digest and no runtime
evidence. Placeholders below must be resolved privately and independently.

## 1. Independent reviewer and approval mechanism

| Item | Required value |
|---|---|
| Independent reviewer | `<INDEPENDENT_REVIEWER>` — not the author, with read access to the exact repository revision |
| Approval mechanism | External signed or recorded attestation referenced as `<APPROVAL_REFERENCE>`; no issuer exists in this repository |
| Approved source | Fresh source-v3 digest over the exact revision, plus `security-audit-bootstrap.php` and the launcher-trio digest |
| Approved baseline | Independent safety review of the exact 52-migration manifest |
| Approved target | Exact isolated target in §2, with observed UUID/version/account/grants/mode evidence |
| Batch D authority | Exact Feature selection and an attested, armed test harness |
| Owner sign-off | `<OWNER_APPROVAL_REFERENCE>` for the specific run window |

The launcher deliberately refuses `apply-baseline` before source reads, locks,
private inputs or PDO because no external approval verifier/issuer is registered.
Valid-looking claims, environment flags, self-computed digests and the shared
flock cannot mint authorization. Do not edit the launcher to bypass this gate.

## 2. Exact isolated target (proposed; not allocated)

| Resource | Value |
|---|---|
| Host/port | `127.0.0.1:3315` only; no `0.0.0.0`, IPv6 or alternate publication |
| Schema | `test_uim_b4a_fresh_20261105` (utf8mb4/utf8mb4_unicode_ci, only new non-system schema) |
| Runner account | `uim_b4a_fresh@<VERIFIED_HOST_SOURCE>` |
| Read-only witness | `uim_b4a_read@<VERIFIED_HOST_SOURCE>`, SELECT only on the same schema |
| Container | `uim-mysql-b4a-fresh-20261105` |
| Data volume | `uim-mysql-b4a-fresh-20261105-data` |
| Network | `uim-mysql-b4a-fresh-20261105-net`, internal bridge, no other services |
| Network candidate | `172.30.89.0/28` (gateway `.1`, DB `.2`); verify route/subnet conflicts first |
| Image | `mysql:8.0.45`; independently pin `<VERIFIED_MYSQL_8_0_45_REPODIGEST>` / `<VERIFIED_PLATFORM_IMAGE_ID>` |
| Server UUID | `<VERIFIED_NEW_SERVER_UUID>` |
| Private selector | `UIM_QA_SECRET_DIR=<NEW_OPERATOR_APPROVED_PRIVATE_DIRECTORY>` outside the checkout and `/tmp` |

All names, the subnet and the port are proposals, not reservations. Check exact
names (including stopped resources), port/subnet/route conflicts and private
selector collisions before creation. Fail closed on any collision; do not reuse
historical services, volumes, credentials or the old 3314 environment.

## 3. Provisioning requirements (separate destructive approval)

1. Create the new private directory exclusively (umask 077, mode 700, current
   owner, no-follow ancestors) and generate three independent CSPRNG credentials:
   root, runner, witness. Never place credentials in argv, environment dumps,
   shell history, screenshots, reports or Git.
2. Pin and verify the official image before creation; create with `--pull=never`
   and re-check the container image ID before startup. No mutable tag fallback.
3. Publish only `127.0.0.1:3315:3306`. Disable MySQL X external exposure. No host
   network, Docker socket, host DB socket, production/staging route or unrelated
   mount. Only the new data volume and the root-secret read-only mount.
4. Start MySQL with `partial_revokes=OFF`, strict SQL mode including
   `STRICT_TRANS_TABLES`, UTC, `event_scheduler=OFF`, `local_infile=OFF`, and no
   init SQL/scripts.
5. Bootstrap exactly one schema and the two accounts. Runner grants are schema-
   scoped `SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, DROP, INDEX, REFERENCES,
   CREATE TEMPORARY TABLES`; witness is `SELECT` only. No `GRANT OPTION`, global
   privileges, roles, cross-schema, browser or routine/event/trigger grants.
   Escape every underscore in schema-scoped grants.
6. Publish the private data-only handoff with the exact fields in
   `docs/phase8-b4-fresh-qa-environment-plan.md` §3.5. Do not add browser
   credentials, witness/root secrets, URLs, sockets or approval flags.
7. Independently observe and record the new container/volume/network identity,
   server UUID/version, `CURRENT_USER`, `CURRENT_ROLE=NONE`, `partial_revokes=0`,
   strict mode, empty schema and exact two-grant shape. A successful connection
   is not approval.

No provisioning, credential generation, container start, schema creation or
migration execution is authorized by this handoff.

## 4. Proposed commands

### 4.1 Safe source-only checks (already run; no app boot or PDO)

```bash
node --test tests/browser/*.test.mjs
/usr/bin/php -n -d zend.exception_ignore_args=1 -d sys_temp_dir=/tmp/opencode \
  vendor/bin/phpunit --no-configuration --bootstrap vendor/autoload.php \
  --do-not-cache-result $(ls tests/Unit/*.php | grep -v -E 'ContactDirectoryTest|UimContentTest')
vendor/bin/pint --test tests/Feature/BatchDProtectedActionsTest.php
```

### 4.2 Future source-check (only after the reviewer supplies exact digests)

```bash
UIM_QA_APPROVED_SOURCE_SHA256=<REVIEWER_APPROVED_SOURCE_V3> \
UIM_QA_APPROVED_BOOTSTRAP_SHA256=<REVIEWER_APPROVED_BOOTSTRAP> \
UIM_QA_APPROVED_FRESH_LAUNCHER_SHA256=<REVIEWER_APPROVED_LAUNCHER_TRIO> \
/bin/bash -p scripts/qa/fresh-qa-launch.sh source-check
```

This verifies the environment, bootstrap hash, launcher-trio hash and sealed
source-only child. It does not boot the app, read credentials, open PDO or create
a lock. The digest placeholders must be computed and approved by the reviewer;
do not fill them from this document.

### 4.3 Future baseline (currently impossible)

```bash
/bin/bash -p scripts/qa/fresh-qa-launch.sh apply-baseline
```

This refuses unconditionally in the current revision. If a future approved
revision registers an external verifier/issuer, the expected database effect is
only the migration repository plus the exact 52 baseline migrations. The ledger,
seeds, application boot and deployment are excluded. The recorded preparation-only
manifest identifier is not execution approval; the reviewer must independently
recompute and review the exact manifest.

### 4.4 Future Batch D execution (only with an armed, attested harness)

The prepared class at `tests/Feature/BatchDProtectedActionsTest.php` refuses in
`createApplication()` before application boot. Do not delete that gate, add the
class to the fixed Batch A runner, or use the default reset suite as a bypass. A
separately reviewed Batch D harness must provide the attested application, exact
isolated target, GD/image support, file-cache/session/storage fixtures and the
exact Feature selection, then the owner authorizes the run window.

## 5. Expected effects and recovery

| Operation | Expected effects | Recovery |
|---|---|---|
| Source-only checks | Read-only; no app/DB/container/credential effects | Re-run only while approved digests still match |
| `source-check` | Hash/source verification only; no PDO, lock, app boot or writes | None needed; refusal is fail-closed |
| Baseline (future) | Migration repository + 52 baseline migrations in the isolated schema only | Preserve the isolated container/volume; do not replay. Migration `down()` is not a rollback path and ledger `down()` refuses disposal. Dispose the isolated resources only under separate destructive approval |
| Batch D (future) | Exact protected-route Feature evidence in the isolated schema; synthetic fixtures only | Stop on first unexpected result; preserve evidence; reset/dispose the isolated schema only under separate approval. Never retry a committed/pending effect blindly |

Warnings that report committed-but-pending effects are not retry instructions.
Ambiguous results preserve files and evidence; they do not authorize replay.

## 6. Coverage status

### Source-prepared (unexecuted)

The prepared class now covers the previously missing areas:

- administrator scope, sole-Adviser demotion, second-Adviser refusal, executive
  position uniqueness, persisted no-op versus fresh proof;
- workflow authority eligibility (ineligible/cross-committee identities), chunked
  persisted deltas, no-op and fresh-proof requirements;
- existing direct-share revocation binding and binary preservation;
- request-grant parent binding, extend/revoke, competing eligible actor, and a
  missing-approved-binary refusal;
- guest-delivery grant parent binding, eligible-authority requirement, competing
  actor persisted no-op, and a different active grant still requiring proof;
- cross-committee document/folder observation and mutation refusal;
- nested owning-transaction refusal and audit-sink outage rollback.

These are source assertions only. They are not executed evidence and may need
fixture corrections when the harness is armed.

### Requires the live isolated environment

- Actual Batch D execution (the pre-boot gate is intentionally unarmed).
- Real simultaneous proof/session/mutation conflicts, lost-commit and provider-
  outage processes; the prepared class covers deterministic failure boundaries,
  not true parallel races.
- Live target UUID/version, `CURRENT_USER`, `CURRENT_ROLE=NONE`, grants, strict
  mode, empty-schema and shared-lock acceptance.
- The 52-migration baseline run and its migration-repository evidence.
- Phase 8.10 rendered-portal acceptance and owner sign-off.

## 7. Minimum remaining steps before Batch D runtime acceptance

1. Independent review/approval of the launcher trio, bootstrap, prepared tests and
   fresh source-v3 digest.
2. Provision the exact isolated target and verify identity, grants, strict mode,
   empty schema, loopback-only publication and lock behavior.
3. Independently review and then run the exact 52-migration baseline.
4. Integrate and arm a separately reviewed Batch D harness; preserve the pre-boot
   refusal until that review and owner authorization exist.
5. Run the exact Batch D selection, capture evidence and correct fixture defects
   without weakening assertions.
6. Run the Phase 8.10 rendered-portal checklist against the isolated synthetic
   population.
7. Obtain explicit owner sign-off. Until then, report the work as source-prepared,
   not runtime-accepted.
