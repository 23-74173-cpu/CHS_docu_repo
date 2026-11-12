# Batch D ledger-head custody (R3-02)

Status: **implemented and offline-tested**, wired into the unarmed arming path only. The
owner custody requirements (SR-04) are **documented, not implemented**.
Batch D remains **BLOCKED**; no case, database, Docker resource or account was touched.
Nothing here is independently reviewed, and no step below is authorized.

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

## Directory and modes

- Location: outside the checkout, not tmpfs; owner-selected (`Q-10`, `Q-11`). Recommended:
  a dedicated directory readable only by the owner account.
- Directory `0700` while appending, `0500` while idle; file `0600` while appending, `0400` or
  `0500` while idle. `assertApprovedHead()` accepts directory `0500`/`0700` and file
  `0400`/`0500`/`0600`.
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

3. Freeze the existing journal first, then append exactly those bytes once (no editor, no
   in-place rewrite), flush, and freeze again:

   ```bash
   chmod u+w "$HEAD_DIR/heads.jsonl"
   rendered >> "$HEAD_DIR/heads.jsonl"
   sync -f "$HEAD_DIR/heads.jsonl"
   chmod 0400 "$HEAD_DIR/heads.jsonl"
   chmod 0500 "$HEAD_DIR"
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
| C-1 | The head directory is owned by an owner-controlled OS account that is **not** the runner account, and the runner account cannot write it (no write bit, ACL or group path). Until that exists, custody is detection only (`Q-10`) | Owner, before D-1; `stat` and `getfacl` recorded in the approval |
| C-2 | The head directory is outside the checkout, outside the ledger directory and not on tmpfs | `assertApprovedHead()` (location, modes, symlink) |
| C-3 | The owner keeps an independent copy of every accepted `line_digest` outside the head directory and outside the runner account's reach | Owner; compared before every launch |
| C-4 | Only the owner appends to `heads.jsonl`, once per transition, with `renderLine()` bytes and a fresh single-use `approval_id` | Journal validation (chain, sequence, approval reuse) |
| C-5 | The runner writes exactly one transition, `running` → `ran` or `failed`. Every other transition, including `created`, `granted`, `running`, `witnessed`, `revoked` and `failed-revoked`, is an owner act | `batch-d-runner-source.test.mjs` (SR-02 test) |
| C-6 | After a case, the owner reads `head_after` from `result.json`, checks it against the ledger, and only then appends it. A head taken from the runner's message alone is never accepted | Owner procedure step 1; `assertResult()` binds `head_before` and `head_after` |
| C-7 | A case is closed only after a verified D-4 receipt: `Qa3316BatchDLifecycle::terminalState()` re-verifies the result, the witness handoff and USAGE-only grants. A failed case may end `failed-revoked`. A clean run stays `ran` until a witness exists, and the collector is disabled | `Qa3316BatchDLifecycleTest` |
| C-8 | On any mismatch (rendered `previous`, duplicate sequence, unexpected head, missing independent copy), no run starts and nothing is repaired or reconstructed | Owner; journal validation |

Runtime handoff files (`result.json`, `witness-handoff.json`) are written once, `0600`, in the
private runtime, never overwritten. The runner refuses before PHPUnit if any handoff or its
temporary file already exists there.

## Test evidence

- `tests/Unit/Qa3316BatchDHeadCustodyTest.php`: 10/10, 80 assertions — accepted single
  transition; multi-line chain; stale earlier head refused; missing file and directory; seven
  malformed/non-canonical forms; broken chain; duplicate sequence; unlinked `from`; generation
  rollback and repetition; reused approval; foreign ledger; self-consistent replacement for
  another head; untrusted location, symlink and modes; the class has no write path; canonical
  deterministic rendering.
- `tests/Unit/Qa3316BatchDArmingTest.php`: 14/14, 154 assertions, including the new
  head-custody refusal before launch acceptance.

These are offline, synthetic-fixture results. They do not establish live custody, and they do
not authorize a Batch D run.

## Residual risk (Q-10)

The operator account can still `chmod` the directory and append a line. Detection then depends
only on the owner's independent copy. Real separation requires a different OS account (or a
removable medium) that the runner account cannot write, which is **not implemented**. Until
that decision is made, custody is a detection control, not an authorization boundary.
