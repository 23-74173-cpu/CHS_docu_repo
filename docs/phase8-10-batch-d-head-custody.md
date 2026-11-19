# Batch D ledger-head custody (R3-02)

Status: **implemented and offline-tested**, wired into the unarmed arming path only.
**Revision 2 (12 November, independent review of bundle v2):** the validator and the wrapper
now enforce the separate-owner model C-1 requires. The earlier same-UID rule, where the runner
had to own the journal, contradicted C-1 and is withdrawn. Creating the owner account and the
custody directory is still an owner action, **not performed**. The dry-run-first root helper
is `scripts/qa/prepare-batch-d-custody.sh`; it creates no journal line and refuses `--apply`
without root. It also creates the owner-only witness-evidence and private-handoff directories.
Witness-document preservation is prepared in `scripts/qa/preserve-batch-d-witness.sh`; it is
not applied. See [E0 readiness](phase8-10-e0-readiness.md) §4 and
[witness window](phase8-10-batch-d-witness-window.md).
Batch D remains **BLOCKED**; no case, database, Docker resource or account was touched.
The final E0 independent review passed on 19 November after the event-contract correction;
live custody is still an owner action, and no step below is authorized.

## Why a second journal

`Qa3316BatchDState` keeps a hash-chained ledger in the runner-writable state directory. Its
`open()` and `inspect()` take the expected head from the caller. Previously the caller was the
runner itself, so a compromised or mistaken runner could accept a head it had just written.

`Qa3316BatchDHeadCustody` separates the two roles:

- the **ledger** stays where the runner can write it;
- every **accepted head** must be the last line of an owner-maintained append-only journal in a
  different directory, which the runner opens read-only.

`Qa3316BatchDArming::authorize()` now requires this check, before the ledger is inspected and
before any boot attempt. While `ARMED = false`, `application()` refuses first; the check cannot
be exercised by a runner yet.

## Journal format

File `heads.jsonl`, one canonical JSON object per line, UTF-8, `\n`-terminated, no blank lines,
maximum 512 lines / 256 KiB. Keys, in exactly this order:

```text
format          always "uim-qa3316-batchd-head-v1"
ledger_id       32 lowercase hex characters
sequence        0-based, contiguous
previous        SHA-256 of the previous line (64 hex; 64 zeros for the first line)
head            "ledger_id:generation:sha256"
from            previous head, or "" for the first transition
run_uuid        the approved run's UUID
approval_id     the single-use approval for this transition
approved_at     "YYYY-MM-DDTHH:MM:SSZ" (UTC)
line_digest     SHA-256 over the canonical bytes without this field
```

Rules enforced on every load: exact key order and set, canonical encoding (re-encoding must be
byte-identical), contiguous sequence, `previous` must equal the prior line's `line_digest`,
`head` must belong to `ledger_id`, one ledger id for the whole file, no repeated or decreasing
generation, no reused `approval_id`, and either the file is empty (not yet initialized) or the
first line's `previous` is the genesis value.

Detected refusals: missing directory or file, symlink, non-private modes, a directory under
`/tmp`, `/var/tmp`, `/dev/shm`, `/run`, `/proc` or `/sys`, malformed or non-canonical lines,
broken chain, rollback to an earlier head, a self-consistent rewrite for a different head
(only the owner-recorded head exposes it), a foreign ledger, another run's UUID, and an
approval timestamp more than one hour in the future.

## Directory, ownership and modes (revision 2)

- **Owner UID.** The owner configures `UIM_QA_BATCHD_HEAD_OWNER_UID` (decimal) for the
  runner. It must be non-root and different from the runner's UID; otherwise
  `Qa3316BatchDHeadCustodyPolicy::live()` and the wrapper refuse. Any UID other than the
  configured one is refused, so a foreign account cannot stand in for the owner.
- **Directory.** Owned by the owner UID, outside the checkout, not on tmpfs. Mode with no
  group or world write and no set-id or sticky bit (`0755`, `0750`, `0555` or `0550`). The
  runner must be able to traverse and read it, by "other" bits or a read-only group, and must
  **not** be able to write it (checked with `access(2)`, so ACLs count).
- **Ancestors.** Each path component is owned by root or the owner, with no group or world
  write unless it is a root-owned sticky directory. A runner-owned ancestor is refused,
  because it could rename the custody directory away.
- **Journal.** `heads.jsonl`: a regular file (no symlink), one link, owned by the owner UID,
  no group or world write and no execute or set-id bits (`0644`, `0640`, `0444` or `0440`),
  not writable by the runner. The file opened is checked by inode and device against the one
  inspected, so a swap between the check and the read is refused.
- Never create the directory from the runner, never repair or rewrite the file, never truncate
  or delete it, and never reconstruct it from the ledger. Those acts would make custody
  meaningless.

## Owner transition procedure

Run by the owner, between a runner transition and the next run. The class has no write path;
`renderLine()` only returns bytes for the owner to append.

1. Confirm the ledger transition independently (ledger `inspect()` output, the case's recorded
   state, and the approval id). Do not accept the runner's summary alone.
2. Render the next line, passing the current `ledger_id`, sequence, previous digest, previous
   head, new head, run UUID and this transition's approval id:

   ```bash
   /usr/bin/php -n -r '
   require "scripts/qa/qa3316-batch-d-head-custody.php";
   echo Qa3316BatchDHeadCustody::renderLine(
       getenv("LEDGER_ID"), (int) getenv("SEQUENCE"), getenv("PREVIOUS"),
       getenv("FROM"), getenv("HEAD"), getenv("RUN_UUID"), getenv("APPROVAL_ID")
   )["line"];
   '
   ```

3. **As the owner account, not the runner account**, append exactly those bytes once (no
   editor, no in-place rewrite) and flush. Revision 1's `chmod 0400` / `0500` freeze steps
   are **[SUPERSEDED]**: they assumed one shared account. The runner's lack of write access
   now comes from the separate UID.

   ```bash
   # as the custody owner; HEAD_DIR is owner-owned, mode 0755 or 0750
   rendered >> "$HEAD_DIR/heads.jsonl"
   sync -f "$HEAD_DIR/heads.jsonl"
   ```

4. Record the accepted `line_digest` in the owner's independent copy (outside the journal
   directory). That copy is what detects a same-account rewrite.
5. Hand the resulting head to the launch writer; `/usr/bin/php -n` with no application boot
   reads it only through `assertApprovedHead()`.

If two transitions are rendered for the same sequence, or the rendered `previous` does not
match the last accepted line, stop: the journal is out of custody and no run may start.

## Owner custody requirements (SR-04, final)

These are the requirements the owner must meet before D-1. They are documented, not
implemented: no OS account, group, ACL, mount or medium was created or changed for them.
Meeting them is an owner action outside this repository.

| # | Requirement | Verified by |
|---|-------------|-------------|
| C-1 | The head directory is owned by an owner-controlled OS account that is **not** the runner account, and the runner account cannot write it (no write bit, ACL or group path) | **Enforced** by `assertApprovedHead()` and `test-batch-d.sh` against the configured owner UID (revision 2). The account itself is an owner action before D-1; record `stat` and `getfacl` in the approval |
| C-2 | The head directory is outside the checkout, outside the ledger directory and not on tmpfs | `assertApprovedHead()` (location, ownership, modes, symlink, inode) |
| C-3 | The owner keeps an independent copy of every accepted `line_digest` outside the head directory and outside the runner account's reach | Owner; compared before every launch |
| C-4 | Only the owner appends to `heads.jsonl`, once per transition, with `renderLine()` bytes and a fresh single-use `approval_id` | Journal validation (chain, sequence, approval reuse) |
| C-5 | The runner writes exactly one transition, `running` → `ran` or `failed`. Every other transition, including `created`, `granted`, `running`, `witnessed`, `revoked` and `failed-revoked`, is an owner act | `batch-d-runner-source.test.mjs` (SR-02 test) |
| C-6 | After a case, the owner reads `head_after` from `result.json`, checks it against the ledger, and only then appends it. A head taken from the runner's message alone is never accepted | Owner procedure step 1; `assertResult()` binds `head_before` and `head_after` |
| C-7 | A case is closed only after a verified D-4 receipt, the post-revoke runner probe **and** an independent post-revoke observation: `Qa3316BatchDLifecycle::terminalState()` re-verifies the result, the witness handoff, USAGE-only grants and the observation. A failed case may end `failed-revoked`. A clean run needs complete, verified witness evidence (`ran` → `witnessed`) before `revoked`. Witness collection is prepared through `pdoQuery(PDO)` but `connect()` remains disabled | `Qa3316BatchDLifecycleTest`, `Qa3316BatchDWitnessTest`, `batch-d-witness-window-source.test.mjs` |
| C-8 | On any mismatch (rendered `previous`, duplicate sequence, unexpected head, missing independent copy), no run starts and nothing is repaired or reconstructed | Owner; journal validation |

Runtime handoff files (`result.json`, `witness-handoff.json`) are written once, `0600`, in the
private runtime, never overwritten. The runner refuses before PHPUnit if any handoff or its
temporary file already exists there.

## Test evidence

- `tests/Unit/Qa3316BatchDHeadCustodyTest.php`: 13/13, 137 assertions, with synthetic
  ownership metadata (the test account plays the owner; a fictitious UID plays the runner):
  accepted separate-owner read access in four mode combinations; same-UID, root and
  unconfigured owners refused; runner-owned or foreign-owned journal, directory or ancestor
  refused; group- or world-writable, executable or set-id custody refused; runner write
  access through ACL or group refused; symlinked, hard-linked or swapped journals refused;
  missing approval fields and heads the owner never appended refused; plus the earlier chain,
  rollback, reuse, foreign-ledger, canonical-form and no-write-path checks.
- `tests/Unit/Qa3316BatchDArmingTest.php`: 14/14, 156 assertions, including a runner-owned
  and a foreign-owned journal refused through `authorize()`.
- `tests/browser/batch-d-runner-source.test.mjs`: the wrapper requires the configured
  separate owner and a runner-unwritable journal before it starts the runner.
- `tests/browser/batch-d-custody-prep-source.test.mjs`: 4/4, text-only guard for the
  dry-run-first root helper, separate-owner creation, non-volatile paths, documented modes,
  the witness/private directories and the absence of any journal write path.
- `tests/browser/batch-d-witness-preservation-source.test.mjs`: 5/5, text plus a synthetic
  dry run for the owner-only witness-document preservation helper; no real document is
  copied and `--apply` is refused without root.
- `tests/browser/batch-d-witness-window-source.test.mjs`: 4/4, checks the disabled witness
  entry, the caller-supplied PDO adapter and the private window template; it lints the
  template but does not execute it.

These are offline, synthetic-metadata results. No host account, ownership or permission was
created or changed. They do not establish live custody, and they do not authorize a Batch D
run.

## Witness document custody (R-E0-4)

The runner keeps `result.json`, `witness-handoff.json`, `baseline.json`, the optional event
contract, `evidence.json`, `probe.json` and `observation.json` in its staging directory. That
directory is not durable custody. After the owner window, the owner runs:

```bash
sudo /bin/bash -p scripts/qa/preserve-batch-d-witness.sh \
  --source-dir /home/joed/.local/share/uim-qa/batch-d-evidence/<case>-<attempt> --dry-run
sudo /bin/bash -p scripts/qa/preserve-batch-d-witness.sh \
  --source-dir /home/joed/.local/share/uim-qa/batch-d-evidence/<case>-<attempt> --apply
```

The helper copies only the known names, refuses symlinks, non-regular files, files over
16 MiB and an existing destination, writes `SHA256SUMS` and `manifest.json`, prints the
manifest digest, and never deletes the source. The destination is
`/var/lib/uim-qa/batch-d-witness-evidence/case-<NN>-attempt-<cNN[rK]>-<run_uuid>`, owner-only
`0700`; the runner cannot read or write it. Accepted evidence is never overwritten.

## Residual risk (Q-10, revision 2)

The validators now refuse anything but a separate owner. What remains is operational:

- the owner account, custody directory, witness-evidence directory and private-handoff
  directory do not exist yet;
- root can still alter the journal; detection then depends on the owner's independent copy
  of the last accepted `line_digest` (C-3);
- a read-only group path must be set up so the runner can read but not write;
- removable-medium custody is not designed.

Until the owner account exists and is recorded in the D-1 approval, no armed run can pass the
custody check. That is the intended fail-closed state.
