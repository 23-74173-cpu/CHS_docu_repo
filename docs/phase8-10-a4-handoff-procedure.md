# CHS SC · UIM — Phase 8.10 A-4 handoff procedure

| | |
|---|---|
| Date | 18 November 2026 |
| Status | **A-4 COMPLETE.** Owner-prepared handoffs revalidated as `UIM-QA-A4-20261118-01`. The real files remain in owner custody; agents record digests only, never contents |
| Prerequisite | A-3 COMPLETE — fresh `UIM-QA-A3-20261118-01` (earlier `UIM-QA-A3-20261117-02`) |
| Scope | Two private handoffs and their digests only. No database, Docker, runner, migration or Batch D action |

A-4 prepares the credential files that A-5/A-6 read. It creates no live effect. The A-3 runner
and witness secrets already exist; A-4 does not generate new ones, does not change an account and
does not touch the container.

## 1. Inputs already established by A-3

Non-secret values are taken from the A-3 evidence (`preflight.json`, `route.tsv`):

| Value | Source | Field |
|---|---|---|
| Container | A-3 identity | `UIM_QA_CONTAINER=uim-mysql-qa-3316-20261111` |
| Port | A-3 identity | `DB_PORT=3316`, `UIM_QA_EXPECTED_PORT=3316` |
| Server UUID | `preflight.json` | `UIM_QA_SERVER_UUID=ce0ac410-ddaf-11f1-b0a3-d6b545af897c` |
| Version | `preflight.json` | `UIM_QA_MYSQL_VERSION=8.0.45` |
| Audit schema | A-3 receipt | `UIM_QA_PHPUNIT_DB=test_uim_qa3316_audit` |
| Runner account | A-3 receipt | `UIM_QA_PHPUNIT_USERNAME=uim_qa3316_audit` |
| Browser schema names | `preflight.json` | `test_uim_qa3316_browser`, `test_uim_qa3316_browser_write` |
| Volume name | **not in A-3 evidence** | owner reads it from the A-1 container metadata |

The volume name is the only value the owner must supply from outside the A-3 evidence. Do not
guess it: `UIM_QA_VOLUME` is compared to `UIM_QA_EXPECTED_VOLUME` by the A-6 runner.

## 2. Runner handoff — `UIM_QA_SECRET_DIR/credentials.env`

New directory `0700`, file `0600`, outside the checkout, not under `/tmp`, `/var/tmp`,
`/dev/shm`, `/run`, `/proc` or `/sys`, no symlinks, no `credentials.env.pending`, no
`provision.sql`. Exactly these 14 fields, in any order:

```text
APP_ENV=testing
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3316
UIM_QA_EXPECTED_PORT=3316
UIM_QA_CONTAINER=uim-mysql-qa-3316-20261111
UIM_QA_VOLUME=<from A-1 container metadata>
UIM_QA_SERVER_UUID=ce0ac410-ddaf-11f1-b0a3-d6b545af897c
UIM_QA_MYSQL_VERSION=8.0.45
UIM_QA_PHPUNIT_DB=test_uim_qa3316_audit
UIM_QA_PHPUNIT_USERNAME=uim_qa3316_audit
UIM_QA_PHPUNIT_PASSWORD=<value copied from the A-3 runner secret file>
UIM_QA_BROWSER_DB=test_uim_qa3316_browser
UIM_QA_BROWSER_WRITE_DB=test_uim_qa3316_browser_write
```

Rules the real scripts enforce:

- `scripts/qa/test-security-audit.sh:78-138` — all 14 present, nothing outside the allowed set
  (the four `UIM_QA_BROWSER_*` password fields are ignored, so leave them out), `APP_ENV=testing`,
  `DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_PORT` = `UIM_QA_EXPECTED_PORT`,
  `UIM_QA_VOLUME` = `UIM_QA_EXPECTED_VOLUME`, `UIM_QA_SERVER_UUID` = `UIM_QA_EXPECTED_SERVER_UUID`,
  `UIM_QA_MYSQL_VERSION` = `UIM_QA_EXPECTED_MYSQL_VERSION`, `UIM_QA_PHPUNIT_DB` and
  `UIM_QA_PHPUNIT_USERNAME` equal to the expected pair, no `CR`, no `NUL`, no duplicate key,
  file `0600`/single-link/no-symlink, ≤ 65536 bytes, digest = `UIM_QA_APPROVED_HANDOFF_SHA256`.
- `scripts/qa/qa3316-a5-launch.sh:161-170` — `DB_HOST=127.0.0.1`, `DB_PORT=3316`, the exact
  audit schema and runner username, a non-empty password, and **no** `UIM_QA_WITNESS_PASSWORD`.

`UIM_QA_PHPUNIT_PASSWORD` is the same 64-hex secret already stored in the A-3 runner file
(`a3-runner-UIM-QA-A3-20261117-02/runner.env`, whose digest is recorded in the A-3
`handoffs.json`). Do not regenerate it: the account exists with that password.

## 3. Witness handoff — `UIM_QA_WITNESS_SECRET_DIR/witness.env`

The A-3 witness file already has the required shape and can be used directly:
`a3-witness-UIM-QA-A3-20261117-02/witness.env`, `0600` in a `0700` directory, exactly:

```text
UIM_QA_WITNESS_USERNAME=uim_qa3316_audit_ro
UIM_QA_WITNESS_PASSWORD=<the A-3 witness secret>
```

Its digest is recorded in the A-3 `handoffs.json` (`witness.sha256`); compare against that
record, not a value copied into a document. `qa3316-a5-launch.sh:205-209` requires exactly
those two fields and the exact witness username. Keep it in its own directory: the runner
selector must never hold a second credential, and the two handoffs must not share a directory
or a digest.

## 4. Digest bindings

| Binding | Value | Used by |
|---|---|---|
| `UIM_QA_APPROVED_HANDOFF_SHA256` | SHA-256 of `credentials.env` bytes | A-5 launcher, A-6 runner |
| `UIM_QA_APPROVED_WITNESS_HANDOFF_SHA256` | SHA-256 of `witness.env` bytes | A-5/A-7 witness modes |

These are approval-environment values, not file contents. Record only the digests; never copy a
handoff into the repository, chat, evidence or a commit.

## 5. Synthetic rehearsal (already run)

`a4-validate-synthetic.py` in `/home/joed/uim-qa-tooling/UIM-QA-A3-20261117-02/` builds a
throwaway pair of `0700`/`0600` files with fake 64-hex values and mirrors the parser and field
checks above. Result: **PASS** (14-field runner, 2-field witness, digest pin, separation, no
unknown field). It is a mirror, not the gate: only `test-security-audit.sh` and
`qa3316-a5-launch.sh` may accept the real files.

## 6. Minimal owner commands

Run as the owner in a shell without `set -x`. Nothing below prints a secret.

```bash
set -euo pipefail
umask 077
RUNNER_ENV="$HOME/uim-qa-secrets/a3-runner-UIM-QA-A3-20261117-02/runner.env"
HANDOFF_DIR="$HOME/uim-qa-secrets/a4-runner-UIM-QA-A3-20261117-02"
VOLUME="<from A-1 container metadata>"
install -d -m 700 "$HANDOFF_DIR"
{
  printf '%s\n' \
    'APP_ENV=testing' 'DB_CONNECTION=mysql' 'DB_HOST=127.0.0.1' \
    'DB_PORT=3316' 'UIM_QA_EXPECTED_PORT=3316' \
    'UIM_QA_CONTAINER=uim-mysql-qa-3316-20261111' \
    "UIM_QA_VOLUME=$VOLUME" \
    'UIM_QA_SERVER_UUID=ce0ac410-ddaf-11f1-b0a3-d6b545af897c' \
    'UIM_QA_MYSQL_VERSION=8.0.45' \
    'UIM_QA_PHPUNIT_DB=test_uim_qa3316_audit' \
    'UIM_QA_PHPUNIT_USERNAME=uim_qa3316_audit'
  printf 'UIM_QA_PHPUNIT_PASSWORD=%s\n' "$(sed -n 's/^UIM_QA_PHPUNIT_PASSWORD=//p' "$RUNNER_ENV")"
  printf '%s\n' \
    'UIM_QA_BROWSER_DB=test_uim_qa3316_browser' \
    'UIM_QA_BROWSER_WRITE_DB=test_uim_qa3316_browser_write'
} > "$HANDOFF_DIR/credentials.env"
chmod 600 "$HANDOFF_DIR/credentials.env"
sha256sum "$HANDOFF_DIR/credentials.env"
sha256sum "$HOME/uim-qa-secrets/a3-witness-UIM-QA-A3-20261117-02/witness.env"
```

If `runner.env` stores the secret without the `UIM_QA_PHPUNIT_PASSWORD=` key, stop and adjust the
extraction deliberately; do not print the file to inspect it.

The witness digest must equal the value recorded in the A-3 `handoffs.json`. If it does, that
directory is `UIM_QA_WITNESS_SECRET_DIR` as-is.

## 7. Checklist

- [ ] `credentials.env` has exactly the 14 fields above, all non-empty.
- [ ] Directory `0700`, file `0600`, single link, no symlink, outside the checkout.
- [ ] `UIM_QA_VOLUME` came from A-1 metadata, not a guess.
- [ ] Password is the A-3 runner secret, not a new one.
- [ ] Witness file unchanged and its digest still matches the A-3 record, in a separate directory.
- [ ] Both digests recorded in the private approval export.
- [ ] No real value written to chat, repo, evidence or a commit.

Wrong or partial file: stop, keep it, create a **new** directory. Never overwrite an existing
handoff. Nothing exists to roll back in the database; A-4 has no live effect.

## 8. Completion record

**A-4 COMPLETE — 17 November 2026, owner-executed.** The owner reports both private handoffs
prepared per §6 (the 14-field runner file and the 2-field witness file, `0600` in `0700`
directories outside the checkout) and both SHA-256 digests recorded privately. Agents did not
create, read or hash the real files, and no value or digest is reproduced here. The §7 checklist
remains the owner's record; this note does not re-verify it.
