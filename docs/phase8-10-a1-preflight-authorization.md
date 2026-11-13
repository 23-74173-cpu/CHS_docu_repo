# CHS SC · UIM — Phase 8.10 Batch A step A-1: read-only preflight and authorization request

| | |
|---|---|
| Date | Updated 14 November 2026 (PHT); execution timestamps are UTC |
| Prepared by | The coding agent |
| Source commit | Executed revision 6 at `9edae4cb2f632648c7da0ea615beb41d5871df2d`; the script block is retained unchanged. Documentation updates grant no new execution authority |
| Status | **A-1 v5 / revision 6: PASS**, exit 0, one execution under consumed `UIM-QA-A1-20261114-03`. Both earlier attempts remain REFUSED. No A-2 or Batch D authority |
| Scope | **A-1 only.** A-2 … A-8 and D-0 … D-4 are **not** requested and **not** authorized |
| Related | [Owner decisions Q-1 … Q-15](phase8-10-owner-decisions.md); [account-host verification](phase8-10-account-host-verification.md) (V-1 … V-7); review package §3.7 step 1 and §9.1 |

Phase 8.10 is **PENDING**. Batch A and Batch D are **disabled**. Phase 9 has not begun.

## 1. Authorization request (A-1 only)

**Target environment (exact).**

| Item | Recorded value |
|---|---|
| Container | `uim-mysql-qa-3316-20261111` |
| Image | `mysql:8.0.45@sha256:4af1f8815716546f5b12410f7621f37f93db8dd11a184706ef59111930b8c2ff` |
| Volume | `uim-mysql-qa-3316-20261111-data` |
| Network | `uim-mysql-qa-3316-20261111-net`, subnet `172.19.0.0/16`, gateway `172.19.0.1`, container is the sole member |
| Publication | `127.0.0.1:3316 → 3306/tcp` only |
| Limits | memory `805306368`, CPUs `1000000000`, PIDs `256`, no restart policy |
| Server | MySQL `8.0.45`, UUID `ce0ac410-ddaf-11f1-b0a3-d6b545af897c` |
| Schemas | `test_uim_qa3316_phpunit`, `test_uim_qa3316_browser`, `test_uim_qa3316_browser_write` |
| Accounts | `uim_qa_phpunit`, `uim_qa_browser`, `uim_qa_browser_write`, each `@'%'` |

**Intended actions.** Only the script in §3, run once: host checks, read-only Docker
inspection, eight fixed `SELECT`/`SHOW` statements as root over the container's own socket,
then the existing `preflight.sh` guard and one `SELECT` as `uim_qa_phpunit` over
`127.0.0.1:3316`. The unprivileged credential is used only after the container, listener and
server identity have all been confirmed.

**Expected evidence.** The secret-free outputs listed in §4, recorded once in the execution
log with the approval id. No password, `authentication_string`, handoff content or
environment dump is recorded.

**Preconditions.**
1. The container is already running. It was last observed running after the separately
   authorized conditional startup on 13 November at `17:14:45Z`; it has no restart policy
   and was not rechecked during this documentation task. A-1 itself never starts it. Any further
   startup is a Docker state change requiring separate owner approval.
2. No QA runner, browser harness or `artisan serve` process is running for this checkout.
3. The working tree is clean for tracked files at the approved commit.
4. The operator runs the §3 script as a file outside the checkout with
   `bash --noprofile --norc`, never pasted into a shell. The login shell on this host is zsh.
5. The operator has the container's 64-hex id from the private provisioning record.
6. The owner's approval names the full 40-hex source commit (A1-03).
7. No `DOCKER_HOST`, `DOCKER_CONTEXT`, `DOCKER_CONFIG`, `DOCKER_CERT_PATH`, `DOCKER_TLS` or
   `DOCKER_TLS_VERIFY` is set, and the current Docker context is `default` (A1-02).
8. `/usr/bin/python3` is available. The existing evidence parent
   `$HOME/.local/share/uim-qa` is operator-owned `0700`, with no symlink ancestors or
   group/world-writable ancestors (only root-owned sticky ancestor directories are allowed).
   A-1 never repairs permissions or creates missing parent directories.
9. Linux `/proc` must supply the executing Bash process's UID, executable device/inode,
   parent PID and start ticks. `/usr/bin/pgrep -f` must observe that exact process; missing
   identity or inconsistent observations refuse rather than widening exclusions.

**Refusal conditions.** The script enforces each one, reports `A-1 REFUSED [<code>]: <reason>` and
exits 2 (A1-04). Stop at the first one, change nothing, and report:
- HEAD is not the owner-approved commit, a tracked file differs from it, or the script differs
  from the §3 block at that commit (A1-03);
- a Docker endpoint, context, config or TLS variable is set, the context is not `default`, its
  endpoint is not the local root-owned socket, or the daemon is not this host (A1-02);
- the container is missing, not running, or its id, image, volume, network, port binding or
  limits differ from the record;
- the server UUID or version differs;
- `scripts/qa/preflight.sh` does not print its pass line;
- `partial_revokes` is not 0, the UTC offset is not `00:00:00`, or the engine is not InnoDB;
- root's schema view is not exactly the system schemas plus the three recorded QA schemas, or
  `uim_qa_phpunit` does not see exactly its own schema (A1-01);
- any schema or `uim_qa%` account exists beyond those recorded, in particular
  `test_uim_qa3316_audit`, any `test_uim_qa3316_batchd_*`, `uim_qa3316_audit`,
  `uim_qa3316_audit_ro`, `uim_qa3316_batchd` or `uim_qa3316_batchd_ro`;
- any `uim_qa%` session is open (V-5);
- an existing grant is not exactly `USAGE` plus `ALL PRIVILEGES` on that account's own schema;
- any command errors, prompts for input, or prints something that looks like a secret.

**Possible risks.**
- The admin statements run as root. Root can do anything, so safety rests on the statement
  text being fixed. Controls: the text is generated from the reviewed
  `Qa3316AccountCheck::measurementSql()`, pinned by SHA-256, checked against
  `Qa3316AuditWitness::assertReadOnly()` at run time, and sent one statement per
  non-interactive connection.
- `docker exec` starts a short client process in the container and reads the root secret
  there. The secret is never printed or copied to the host shell.
- The `uim_qa_phpunit` password is in the environment of one subshell for a few seconds.
- The outputs name accounts, schemas and the client address. They contain no credential.

**Recovery if a check fails.** Nothing was changed, so there is nothing to roll back. Stop,
keep the output, and report the refusing check to the owner. Do not repair, restart, re-create,
re-provision or retry on the operator's own decision.

**Not authorized by this request.** A-2 (port patch), A-3 (schema and accounts), A-4
(handoff), A-5 (baseline), A-6 (`apply-and-test`), A-7 (revoke and `verify-existing`), A-8
(disposal), D-0 … D-4, starting or changing the container, applying any patch, and changing
`ARMED = false`.

| Step | What is authorized | Approved commit (40-hex) | Approval id | Expires (UTC) | Owner | Date |
|---|---|---|---|---|---|---|
| A-1 | The §3 script, once | | | | | |

A blank row means **not authorized**.
These rows remain a future-request template. The completed external authorization and
PASS are recorded below and in the owner review §3.0.3; they are not reusable authority.

## 2. What A-1 verifies

| Check | Question | Used by |
|---|---|---|
| Container identity | Is this still the recorded container, image, volume, network, binding and limits after the reboots? | Q-3; A-0 |
| Server identity | Same server UUID and version, UTC clock, InnoDB default? | Batch A `assertServer()` |
| V-1 | From where does MySQL see a host client, and which account does it match? | Q-1 |
| V-2 | Which `uim_qa%` accounts exist; are any locked or expired? | Conflicts with Batch A/D names |
| V-3 | What do the three existing accounts hold (R-3 wildcard exposure)? | R-3 |
| V-4 | `partial_revokes`, `skip_name_resolve`, `local_infile`, `event_scheduler` | Q-1; exact grants |
| V-5 | Are any QA sessions open? | No competing writer |
| V-6 | Which schemas exist? | No planned name already exists |

## 3. Proposed commands (do not run without the A-1 approval)

**Revision 3 (13 November, findings A1-01 … A1-04 of the independent review).** Revision 2
replaced revision 1's paste-in blocks with this single script. Revision 3 adds: tested
evaluators for both schema views (A1-01); local Docker context and daemon checks before the
first daemon contact (A1-02); an explicit owner-approved commit argument and a check that this
script is byte for byte the one in the A-1 document at that commit (A1-03); one refusal format
and exit status (A1-04). The reasons are in
[`phase8-10-a1-owner-review.md`](phase8-10-a1-owner-review.md) §3.

**Revision 4 (13 November, A1-05 only).** Replaces unchecked `tee` process substitution
with a self-contained foreground Python recorder. It captures both child streams, checks
every write and sync, waits for the child, verifies the closed-out log digest and receipt,
and only then reports success. No repository helper is loaded before the approved-commit
check. V-1 retains its ordering and adds explicit failure exits because Bash suppresses
`errexit` inside a substitution whose caller is in an OR-list, even with `set -e` inside it.

**Revision 5 (13 November, stage 2 only).** Keeps the same full-command QA patterns,
but captures PID-only `pgrep -f` output without forwarding its stdout/stderr. Excludes
only the executing source-bearing Bash process, verified through its actual child/parent
relationship, UID, executable device/inode and stable `/proc` start ticks. Every other
match refuses. The evidence recorder, including secret detection, is byte-identical to
revision 4; all script bytes outside stage 2 remain unchanged.

**Revision 6 (13 November, V-1 bindings only).** The provisioning handoff supplies
role-specific fields, not generic role-selected credentials. V-1 now requires nonempty
`UIM_QA_PHPUNIT_DB`, `UIM_QA_PHPUNIT_USERNAME` and `UIM_QA_PHPUNIT_PASSWORD`, maps them to
`DB_DATABASE`, `DB_USERNAME` and `DB_PASSWORD` inside its existing subshell, then derives
the disposable-schema guard. The existing pre-auth target check additionally pins
`DB_DATABASE` to `test_uim_qa3316_phpunit`. No credential is printed or passed as a CLI
argument. Shared preflight, account-schema evaluator, stage-2 guard and recorder stay
unchanged. This is the mapping already documented in `QA_UNIFIED_ENVIRONMENT.md` §Preflight.

**How to run (only after the A-1 row in §1 is signed).** Save the block below, byte for byte,
as `a1-preflight.sh` **outside** the checkout, then run it as a file. Never paste it into a
shell.

```text
bash --noprofile --norc /path/outside/the/checkout/a1-preflight.sh <approved 40-hex commit> <expected 64-hex container id>
```

- **Approved commit:** the full 40-hex commit the owner writes in the A-1 approval row. The
  script never approves HEAD by default: it refuses unless HEAD is exactly that commit, no
  tracked file differs from it, and the script file itself equals the block below at that
  commit.
- **Container id:** from the operator's private provisioning record, not from this repository.
- **Refusals:** every refusal prints `A-1 REFUSED [<code>]: <reason>` and exits 2 at the first
  failed check; nothing after it runs. Any other failure is reported in the same form with
  code `A1-04-unexpected-failure` and exit 2. Recorder/startup failures use
  `A1-05-evidence-incomplete` / `A1-05-recorder-startup`, exit 2. Success exits 0 only
  after durable evidence finalization. Uncatchable termination is never success.

```bash
#!/bin/bash
# Phase 8.10 A-1: read-only preflight of the isolated 3316 QA instance. NOT APPROVED.
# Run only after the owner signs the A-1 row, as a file outside the checkout (never pasted):
#   bash --noprofile --norc a1-preflight.sh <approved 40-hex commit> <expected 64-hex container id>
# Every refusal prints `A-1 REFUSED [<code>]: <reason>` and exits 2 before the next step.
# No container/database is started, created, altered, granted, revoked, killed, migrated, reset or seeded.
set -euo pipefail
set +x
umask 077
export LC_ALL=C

# A1-05: the foreground recorder owns exit status and success, not an unchecked tee.
# No repository code or private handoff is loaded by this isolated, embedded supervisor.
shopt -s execfail
set +e  # exec failure bypasses errexit/EXIT handling on Bash; handle it explicitly below.
exec /usr/bin/python3 -I - "$0" "$@" <<'A1_RECORDER_PY'
import datetime
import hashlib
import os
import re
import select
import signal
import stat
import subprocess
import sys
import time

def write_all(fd, data):
    while data:
        count = os.write(fd, data)
        if count <= 0:
            raise OSError('short evidence write')
        data = data[count:]

def private_parent(path):
    if not path.startswith('/') or any(p in ('.', '..', '') for p in path.split('/')[1:]):
        raise OSError('unsafe evidence path')
    fd = os.open('/', os.O_RDONLY | os.O_DIRECTORY)
    try:
        for part in path.split('/')[1:]:
            nxt = os.open(part, os.O_RDONLY | os.O_DIRECTORY | os.O_NOFOLLOW, dir_fd=fd)
            os.close(fd)
            fd = nxt
            s = os.fstat(fd)
            sticky_root = s.st_uid == 0 and s.st_mode & stat.S_ISVTX
            if s.st_uid not in (0, os.getuid()) or (s.st_mode & 0o022 and not sticky_root):
                raise OSError('unsafe evidence ancestor')
        s = os.fstat(fd)
        if s.st_uid != os.getuid() or stat.S_IMODE(s.st_mode) != 0o700:
            raise OSError('evidence parent must be owned and private')
        return fd
    except BaseException:
        os.close(fd)
        raise

def new_file(directory, name, data=b''):
    fd = os.open(name, os.O_CREAT | os.O_EXCL | os.O_NOFOLLOW | os.O_RDWR, 0o600, dir_fd=directory)
    try:
        write_all(fd, data)
        os.fsync(fd)
    except BaseException:
        os.close(fd)
        raise
    return fd

def verify_log(fd, expected, directory):
    os.fsync(fd)
    s = os.fstat(fd)
    named = os.stat('a1.txt', dir_fd=directory, follow_symlinks=False)
    if (s.st_dev, s.st_ino) != (named.st_dev, named.st_ino) or s.st_nlink != 1 or stat.S_IMODE(s.st_mode) != 0o600:
        raise OSError('evidence file substituted')
    os.lseek(fd, 0, os.SEEK_SET)
    actual = hashlib.sha256()
    while chunk := os.read(fd, 65536):
        actual.update(chunk)
    if actual.hexdigest() != expected:
        raise OSError('evidence readback mismatch')

def finish(directory, status, digest):
    receipt = f'{status}\nsha256={digest}\n'.encode()
    fd = new_file(directory, 'result.txt', receipt)
    try:
        os.lseek(fd, 0, os.SEEK_SET)
        if os.read(fd, len(receipt) + 1) != receipt:
            raise OSError('receipt readback mismatch')
    finally:
        os.close(fd)
    os.fsync(directory)

def record(self, args, name):
    parent = directory = log = None
    child = None
    interrupted = False
    handlers = {}
    def interrupt(signum, frame):
        nonlocal interrupted
        interrupted = True
    try:
        for sig in (signal.SIGINT, signal.SIGTERM, signal.SIGHUP, signal.SIGQUIT):
            handlers[sig] = signal.signal(sig, interrupt)
        os.umask(0o077)
        parent = private_parent(os.environ['HOME'] + '/.local/share/uim-qa')
        if not re.fullmatch(r'a1-[A-Za-z0-9-]+', name):
            raise OSError('unsafe run name')
        os.mkdir(name, 0o700, dir_fd=parent)  # Existing directory/file/symlink always refuses.
        directory = os.open(name, os.O_RDONLY | os.O_DIRECTORY | os.O_NOFOLLOW, dir_fd=parent)
        marker = new_file(directory, 'INCOMPLETE', b'Incomplete unless result.txt is verified AND the foreground recorder exits normally. Never retry without approval.\n')
        os.close(marker)
        log = new_file(directory, 'a1.txt')
        os.fsync(directory)
        os.fsync(parent)  # Startup durability must succeed before the child is started.
        with open(self, 'r') as source:
            body = source.read().split('\n# A1_BODY\n', 1)[1]
        if interrupted:
            raise OSError('interrupted before child startup')
        child = subprocess.Popen(['/bin/bash', '--noprofile', '--norc', '-c', body, self, *args],
                                 stdin=subprocess.DEVNULL, stdout=subprocess.PIPE,
                                 stderr=subprocess.STDOUT, start_new_session=True)
        digest = hashlib.sha256()
        pending = b''
        refusal = None
        secret = re.compile(rb'(?i)(?:(?:password|mysql_pwd|authentication_string)\s*[:=]|authorization\s*:|-----BEGIN .*PRIVATE KEY)')
        deadline = time.monotonic() + 300
        while True:
            if interrupted or time.monotonic() > deadline:
                raise OSError('interrupted or output did not finish')
            ready, _, _ = select.select([child.stdout], [], [], 0.1)
            if not ready:
                continue
            chunk = os.read(child.stdout.fileno(), 65536)
            pending += chunk
            if len(pending) > 1048576:
                raise OSError('oversized evidence line')
            while b'\n' in pending or (not chunk and pending):
                line, sep, pending = pending.partition(b'\n')
                line += sep
                if secret.search(line):
                    write_all(log, b'[REDACTED] secret-bearing output refused\n')
                    os.fsync(log)
                    raise OSError('secret-bearing output')
                write_all(log, line)
                digest.update(line)
                if re.fullmatch(rb'A-1 REFUSED \[[A-Za-z0-9-]+\]: [^\r\n]+\n?', line):
                    refusal = line
            os.fsync(log)  # No buffered/unchecked recorder writes.
            if not chunk:
                break
        rc = child.wait(timeout=5)
        if interrupted or rc not in (0, 2) or (rc == 2 and refusal is None) or (rc == 0 and refusal is not None):
            raise OSError('child did not complete normally')
        try:
            os.killpg(child.pid, signal.SIGKILL)
        except ProcessLookupError:
            pass
        child.stdout.close()
        child = None
        verify_log(log, digest.hexdigest(), directory)
        closed_log, log = log, None
        os.close(closed_log)  # A close/final flush failure must precede any success.
        finish(directory, 'checks-passed' if rc == 0 else 'refused', digest.hexdigest())
        if interrupted:
            raise OSError('interrupted during finalization')
        if rc == 0:
            print('A-1 READ-ONLY CHECKS COMPLETE. Evidence durably finalized; not an approval of any later step.', flush=True)
        else:
            sys.stderr.write(refusal.decode('ascii', errors='replace'))
            sys.stderr.flush()
        return rc
    except BaseException:
        # Never print exception text, argv, environment or captured output here.
        try:
            print('A-1 REFUSED [A1-05-evidence-incomplete]: recording or execution incomplete; preserve partial evidence; no retry without approval', file=sys.stderr, flush=True)
        except OSError:
            pass
        return 2
    finally:
        if child is not None:
            try:
                os.killpg(child.pid, signal.SIGKILL)  # Only this newly-created local child group.
            except OSError:
                pass
            try:
                child.wait(timeout=5)
                child.stdout.close()
            except (OSError, subprocess.TimeoutExpired):
                pass  # Already incomplete; no result or success is issued on this path.
        for fd in (log, directory, parent):
            if fd is not None:
                try:
                    os.close(fd)
                except OSError:
                    pass
        for sig, handler in handlers.items():
            signal.signal(sig, handler)

if __name__ == '__main__':
    name = 'a1-' + datetime.datetime.now(datetime.timezone.utc).strftime('%Y%m%dT%H%M%SZ')
    sys.exit(record(sys.argv[1], sys.argv[2:], name))
A1_RECORDER_PY
printf 'A-1 REFUSED [A1-05-recorder-startup]: recorder could not start\n' >&2
exit 2

# A1_BODY
set -euo pipefail
set +x
umask 077
export LC_ALL=C
refuse() { printf 'A-1 REFUSED [%s]: %s\n' "$1" "$2" >&2; exit 2; }
# A1-04: any other failure is reported in the same form, with the same exit status.
trap 'rc=$?; if (( rc != 0 && rc != 2 )); then printf "A-1 REFUSED [A1-04-unexpected-failure]: a command failed (exit %s); nothing after it ran\n" "$rc" >&2; exit 2; fi' EXIT

[[ $# -eq 2 ]] || refuse A1-04-usage 'usage: a1-preflight.sh <approved 40-hex commit> <expected 64-hex container id>'
[[ "$1" =~ ^[0-9a-f]{40}$ ]] || refuse A1-03-commit-format 'the approved commit must be a full 40-hex SHA-1'
[[ "$2" =~ ^[0-9a-f]{64}$ ]] || refuse A1-04-usage 'the container id must be 64 lowercase hex characters'
APPROVED="$1"
EXPECTED_ID="$2"
REPO=/home/joed/docu_repo_main
DOC=docs/phase8-10-a1-preflight-authorization.md
C=uim-mysql-qa-3316-20261111
NETWORK=uim-mysql-qa-3316-20261111-net
VOLUME=uim-mysql-qa-3316-20261111-data
IMAGE='mysql:8.0.45@sha256:4af1f8815716546f5b12410f7621f37f93db8dd11a184706ef59111930b8c2ff'
SECRETS="$HOME/.local/share/uim-qa/uim-mysql-qa-3316-20261111"
SQL_SHA256=064ab663070398e72f8d3a668f1020b8554859c7070cccc526693a6557ddeb99
SELF="$(readlink -f -- "$0")"
[[ -f "$SELF" && "$SELF" != "$REPO"/* ]] || refuse A1-03-script-location 'run this script as a file outside the checkout'

echo '== 1 source commit (A1-03)'
cd "$REPO"
HEAD="$(git rev-parse HEAD)"
echo "approved=$APPROVED head=$HEAD"
[[ "$HEAD" == "$APPROVED" ]] || refuse A1-03-commit-mismatch 'HEAD is not the owner-approved commit'
[[ -z "$(git status --porcelain --untracked-files=no)" ]] || refuse A1-03-tracked-changes 'tracked files differ from the approved commit'

# From here on the repository is the approved commit, so its evaluators may be loaded.
check() {
    local out code reason
    out="$(/usr/bin/php -n -d display_errors=stderr -r '
        require "scripts/qa/qa3316-a1-check.php";
        try { echo Qa3316A1Check::evaluate($argv[1], array_slice($argv, 2)), "\n"; }
        catch (A1Refusal $e) { echo "REFUSE\t", $e->refusalCode, "\t", $e->getMessage(), "\n"; }
        catch (Throwable $e) { echo "REFUSE\tA1-04-evaluator-error\t", get_class($e), "\n"; }' "$@")" \
        || refuse A1-04-evaluator-error "the $1 evaluator did not run"
    if [[ "$out" == REFUSE$'\t'* ]]; then
        IFS=$'\t' read -r _ code reason <<<"$out"
        refuse "$code" "$reason"
    fi
    printf '%s\n' "$out"
}

DOC_TEXT="$(git show "$APPROVED:$DOC"; printf x)"; DOC_TEXT="${DOC_TEXT%x}"
SELF_TEXT="$(cat -- "$SELF"; printf x)"; SELF_TEXT="${SELF_TEXT%x}"
check script-binding "$DOC_TEXT" "$SELF_TEXT"

echo '== 2 host'
ls -ld /tmp/opencode 2>/dev/null || echo '/tmp/opencode absent (recorded only; needed from A-6)'
# Inspect full command lines, but never emit them. Exclude only this verified Bash PID.
/usr/bin/python3 -I - "$BASHPID" <<'A1_HOST_PY'
import os
import re
import subprocess
import sys

class HostRefusal(Exception):
    pass

def require(condition, code):
    if not condition:
        raise HostRefusal(code)

def bash_identity(pid):
    proc = '/proc/' + str(pid)
    require(os.stat(proc).st_uid == os.getuid(), 'HOST-process-identity')
    executable = os.stat(proc + '/exe')
    bash = os.stat('/bin/bash')
    require((executable.st_dev, executable.st_ino) == (bash.st_dev, bash.st_ino), 'HOST-process-identity')
    with open(proc + '/stat', 'rb') as source:
        raw = source.read()
    require(raw.startswith(str(pid).encode() + b' ('), 'HOST-process-identity')
    fields = raw.rsplit(b') ', 1)[1].split()
    require(fields[0] in (b'R', b'S') and int(fields[19]) > 0, 'HOST-process-identity')
    return (int(fields[1]), int(fields[19]), executable.st_dev, executable.st_ino)

def inspect_host(arguments):
    try:
        require(len(arguments) == 1 and re.fullmatch(r'[1-9][0-9]{0,9}', arguments[0]), 'HOST-process-identity')
        pid = int(arguments[0])
        require(pid == os.getppid(), 'HOST-process-identity')
        identity = bash_identity(pid)
        for _ in range(2):
            result = subprocess.run(['/usr/bin/pgrep', '-f', r'test-phpunit\.sh|test-browser\.sh|prepare-browser|test-security-audit\.sh|test-batch-d\.sh|artisan serve|playwright'],
                                    capture_output=True, timeout=3)
            require(result.returncode in (0, 1) and not result.stderr, 'HOST-process-query')
            if result.returncode == 1:
                require(not result.stdout, 'HOST-process-query')
                raise HostRefusal('HOST-process-observation')  # Self must match its source-bearing argv.
            require(re.fullmatch(rb'(?:[1-9][0-9]{0,9}\n)+', result.stdout), 'HOST-process-output')
            pids = [int(value) for value in result.stdout.splitlines()]
            require(len(set(pids)) == len(pids) and all(value <= 2147483647 for value in pids), 'HOST-process-output')
            require(pid in pids, 'HOST-process-observation')
            require(all(value == pid for value in pids), 'HOST-qa-process')
            require(os.getppid() == pid and bash_identity(pid) == identity, 'HOST-process-observation')
        print('host: no other matching QA process; exact executing Bash identity verified', flush=True)
        return 0
    except HostRefusal as refusal:
        code = refusal.args[0]
    except Exception:
        code = 'HOST-process-inspection'
    # Never forward process-query stdout/stderr, argv or exception details.
    print('A-1 REFUSED [' + code + ']: host process inspection refused', file=sys.stderr, flush=True)
    return 2

if __name__ == '__main__':
    sys.exit(inspect_host(sys.argv[1:]))
A1_HOST_PY

echo '== 3 Docker daemon and context (A1-02)'
OVERRIDES=''
for name in DOCKER_HOST DOCKER_CONTEXT DOCKER_CONFIG DOCKER_CERT_PATH DOCKER_TLS DOCKER_TLS_VERIFY; do
    if [[ -v "$name" ]]; then OVERRIDES+="$name=set"$'\n'; fi
done
CONTEXT=''; ENDPOINT=''; SOCKET=''
if [[ -z "$OVERRIDES" ]]; then
    # Local files only; no daemon is contacted by these three reads.
    CONTEXT="$(docker context show)"
    ENDPOINT="$(docker context inspect --format '{{.Endpoints.docker.Host}}' default)"
    SOCKET="$(stat -L -c '%F %U' /var/run/docker.sock 2>/dev/null || true)"
fi
check docker-context "$OVERRIDES" "$CONTEXT" "$ENDPOINT" "$SOCKET"
DOCKER=(docker --context default)
check docker-daemon "$("${DOCKER[@]}" info --format '{{.Name}}')" "$(uname -n)"

echo '== 4 container (read-only inspection)'
STATE="$("${DOCKER[@]}" inspect --format '{{.Id}} {{.State.Running}} {{.State.StartedAt}} {{.HostConfig.RestartPolicy.Name}}' "$C" 2>/dev/null)" \
    || refuse CONTAINER-missing 'container not found'
echo "$STATE"
read -r ID RUNNING STARTED RESTART <<<"$STATE" || true
[[ "$ID" == "$EXPECTED_ID" ]] || refuse CONTAINER-id 'container id differs from the private record'
[[ "$RUNNING" == true ]] || refuse CONTAINER-stopped 'container is not running; A-1 never starts it (separate owner approval)'
[[ "${RESTART:-no}" == no ]] || refuse CONTAINER-restart-policy 'restart policy changed'
[[ "$("${DOCKER[@]}" inspect --format '{{.Config.Image}}' "$C")" == "$IMAGE" ]] || refuse CONTAINER-image 'image reference differs (Q-3)'
MOUNTS="$("${DOCKER[@]}" inspect --format '{{range .Mounts}}{{.Destination}}|{{.Name}}|{{.RW}};{{end}}' "$C")"
echo "$MOUNTS"
[[ "$(tr -cd ';' <<<"$MOUNTS")" == ';;' \
    && "$MOUNTS" == *"/var/lib/mysql|$VOLUME|true;"* \
    && "$MOUNTS" == *'/run/secrets/mysql_root_password||false;'* ]] || refuse CONTAINER-mounts 'mounts differ'
[[ "$("${DOCKER[@]}" inspect --format '{{.HostConfig.Memory}} {{.HostConfig.NanoCpus}} {{.HostConfig.PidsLimit}}' "$C")" == '805306368 1000000000 256' ]] \
    || refuse CONTAINER-limits 'resource limits differ'
[[ "$("${DOCKER[@]}" port "$C")" == '3306/tcp -> 127.0.0.1:3316' ]] || refuse CONTAINER-publication 'port publication differs'
[[ "$("${DOCKER[@]}" inspect --format '{{range $name, $net := .NetworkSettings.Networks}}{{$name}};{{end}}' "$C")" == "$NETWORK;" ]] \
    || refuse CONTAINER-networks 'container networks differ'
[[ "$("${DOCKER[@]}" network inspect --format '{{range .IPAM.Config}}{{.Subnet}} {{.Gateway}}{{end}} {{len .Containers}}' "$NETWORK")" == '172.19.0.0/16 172.19.0.1 1' ]] \
    || refuse CONTAINER-network 'network differs'
"${DOCKER[@]}" volume inspect --format '{{.Name}} {{.CreatedAt}}' "$VOLUME"
LISTEN="$(ss -ltnH 'sport = :3316' | awk '{print $4}')"
[[ "$LISTEN" == 127.0.0.1:3316 ]] || refuse HOST-listener "unexpected listener set on 3316: ${LISTEN:-none}"

echo '== 5 statements'
mapfile -t ADMIN < <(/usr/bin/php -n -r 'require "scripts/qa/qa3316-account-check.php"; echo implode("\n", Qa3316AccountCheck::measurementSql()["admin-read-only"]), "\n";')
[[ ${#ADMIN[@]} -eq 11 ]] || refuse SQL-list 'statement list changed'
V1_SQL="$(/usr/bin/php -n -r 'require "scripts/qa/qa3316-account-check.php"; echo Qa3316AccountCheck::measurementSql()["unprivileged-source"][0];')"
IDENTITY_SQL='SELECT @@server_uuid AS server_uuid, VERSION() AS version, @@GLOBAL.time_zone AS time_zone, @@default_storage_engine AS engine, TIMEDIFF(NOW(), UTC_TIMESTAMP()) AS utc_offset'
VIEW_SQL="SELECT SCHEMA_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME NOT IN ('information_schema','mysql','performance_schema','sys') ORDER BY SCHEMA_NAME"
SQL=("$IDENTITY_SQL" "${ADMIN[0]}" "${ADMIN[1]}" "${ADMIN[2]}" "${ADMIN[3]}" "${ADMIN[8]}" "${ADMIN[9]}" "${ADMIN[10]}" "$V1_SQL" "$VIEW_SQL")
# Exactly the reviewed text, and every statement passes the read-only allowlist, before any is sent.
[[ "$(printf '%s\n' "${SQL[@]}" | sha256sum | cut -d' ' -f1)" == "$SQL_SHA256" ]] || refuse SQL-text 'statement text differs from the reviewed text'
/usr/bin/php -n -r 'require "scripts/qa/qa3316-audit-witness.php"; foreach (array_slice($argv, 1) as $q) { Qa3316AuditWitness::assertReadOnly($q); } echo count($argv) - 1, " statements pass the read-only allowlist\n";' "${SQL[@]}" \
    || refuse SQL-allowlist 'a statement failed the read-only allowlist'

# One fixed statement per root connection, over the container's own local socket.
admin_ro() {
    "${DOCKER[@]}" exec "$C" sh -ec 'test -r /run/secrets/mysql_root_password; MYSQL_PWD="$(cat /run/secrets/mysql_root_password)" exec mysql -uroot --connect-timeout=3 -N -B --raw -e "$1"' sh "$1" </dev/null
}

echo '== 6 server identity (root, inside the container)'
ROW="$(admin_ro "$IDENTITY_SQL")"; printf '%s\n' "$ROW"
check server-identity "$ROW"

echo '== 7 V-2 accounts'
V2="$(admin_ro "${ADMIN[0]}")"; printf '%s\n' "$V2"
check accounts "$V2"

echo '== 8 V-3 existing grants'
G1="$(admin_ro "${ADMIN[1]}")"; G2="$(admin_ro "${ADMIN[2]}")"; G3="$(admin_ro "${ADMIN[3]}")"
printf '%s\n' "$G1" "$G2" "$G3"
check grants "$G1" "$G2" "$G3"

echo '== 9 V-4 settings'
V4="$(admin_ro "${ADMIN[8]}")"; printf '%s\n' "$V4"
check settings "$V4"

echo '== 10 V-5 sessions'
V5="$(admin_ro "${ADMIN[9]}")"; printf '%s\n' "${V5:-(none)}"
check sessions "$V5"

echo '== 11 V-6 schemas, root view (A1-01)'
V6="$(admin_ro "${ADMIN[10]}")"; printf '%s\n' "$V6"
check schemas "$V6"

echo '== 12 V-1 connection source and the account view (uim_qa_phpunit over 127.0.0.1:3316)'
V1_OUT="$(
    set -euo pipefail
    set -a; . "$SECRETS/credentials.env" || exit 3; set +a
    [[ -n "${UIM_QA_PHPUNIT_DB:-}" && -n "${UIM_QA_PHPUNIT_USERNAME:-}" && -n "${UIM_QA_PHPUNIT_PASSWORD:-}" ]] || exit 3
    export DB_DATABASE="$UIM_QA_PHPUNIT_DB" DB_USERNAME="$UIM_QA_PHPUNIT_USERNAME" DB_PASSWORD="$UIM_QA_PHPUNIT_PASSWORD"
    export UIM_QA_ROLE=phpunit UIM_QA_PORT="$DB_PORT"
    export UIM_QA_EXPECTED_CURRENT_USER="${UIM_QA_PHPUNIT_USERNAME}@%"
    export UIM_TEST_DISPOSABLE_DB="$DB_DATABASE"
    [[ "$DB_HOST" == 127.0.0.1 && "$DB_PORT" == 3316 && "$DB_USERNAME" == uim_qa_phpunit && "$DB_DATABASE" == test_uim_qa3316_phpunit ]] || exit 3
    # The shared single-schema guard for ordinary runners, unchanged (A1-01).
    scripts/qa/preflight.sh >&2 || exit 3
    V1_SQL="$V1_SQL" VIEW_SQL="$VIEW_SQL" /usr/bin/php -d zend.exception_ignore_args=1 -d display_errors=0 -r '
        try {
            $pdo = new PDO("mysql:host=".getenv("DB_HOST").";port=".getenv("DB_PORT").";dbname=".getenv("DB_DATABASE"),
                getenv("DB_USERNAME"), getenv("DB_PASSWORD"), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
            echo implode("\t", $pdo->query(getenv("V1_SQL"))->fetch(PDO::FETCH_NUM)), "\n";
            echo implode("\n", $pdo->query(getenv("VIEW_SQL"))->fetchAll(PDO::FETCH_COLUMN)), "\n";
        } catch (Throwable $e) { fwrite(STDERR, "V-1 refused: ".get_class($e)."\n"); exit(4); }'
)" || refuse V-1-connection 'the handoff target, preflight.sh or the V-1 query refused (reason above)'
printf '%s\n' "$V1_OUT"
check account-schemas uim_qa_phpunit "$(tail -n +2 <<<"$V1_OUT")"
echo "for Q-1: V-1=$(head -n 1 <<<"$V1_OUT")"

echo 'A-1 checks passed; evidence finalization still required.'
```

### 3.0 A-1 v5 completion and earlier refused attempts

**Later completion record:** revision 6 / A-1 v5 passed once under Joed's
`UIM-QA-A1-20261114-03` (approval date `2026-11-14`, expiry `2026-11-15T12:00:00Z`).
Approved commit `9edae4cb2f632648c7da0ea615beb41d5871df2d`, script SHA-256
`831d2bfbf2788dae490fa78a4995a00ce91b4516a60c909414908991a34cdaee`.
Actual execution `2026-11-13T17:16:24.998649Z` (14 November PHT), normal exit 0,
verified `checks-passed` receipt; V-1 … V-6 passed/measured as recorded in
[owner review §3.0.3](phase8-10-a1-owner-review.md). Evidence:
`/home/joed/.local/share/uim-qa/a1-20261113T171625Z/`, log SHA-256
`b5edbf3fdfde89c778479dc9e4038ecd6653da0997fe8db5bf08a1a1d051b176`.
The permanent marker remains by design; receipt plus observed normal completion settle
this run. This approval is consumed. The two earlier refusals below are unchanged;
no A-2 or Batch D execution occurred. [A-2](phase8-10-a2-port-authorization.md) needs
separate owner review and authorization. No script source was changed to record this PASS.

Revision 5 at commit `28ca0ce0a26bfd1b185e825aedf83b10f1229fd7`, script SHA-256
`cf025a4a119710412a89a490b80b7a280010a46e550302a8ea13e13335eae3ca`, ran once under
Joed's `UIM-QA-A1-20261113-02` (13 November; expiry `2026-11-14T12:00:00Z`). The container
was already running and matched the reviewed identity/configuration; no startup occurred.
At `2026-11-13T13:12:29Z` A-1 exited 2 with `V-1-connection`. Recording finalized a
**refused** receipt; stage 2, root server identity and V-2 … V-6 passed. V-1 source address,
matched TCP account and account-visible schema measurements were not reached.

Safe metadata inspection confirmed `DB_DATABASE` unset before the shared preflight/PDO
steps. Provisioning templates and the existing runbook establish the omitted role-binding
contract; live credential contents were not inspected. This is not an authentication,
routing or schema-visibility rejection, and correcting it does not prove later checks pass.

Preserve `/home/joed/.local/share/uim-qa/a1-20261113T131229Z/` unchanged: `INCOMPLETE`,
finalized `result.txt` status `refused`, and `a1.txt` SHA-256
`4415aee4ef9d5d7fdab8be5f59e5313aae52b3f2d2d03f308c392d972f12ab8e`.
Approval `UIM-QA-A1-20261113-02` is consumed and must not be reused. Revision 6 requires
fresh review and new exact-source execution authorization. No automatic retry is allowed.
`tests/Unit/a1_v1_binding_test.py` uses provisioning-shaped synthetic handoffs and replaces
both preflight and PDO with nonconnecting mocks. It covers missing/empty fields, inherited
generic-value replacement, wrong targets, failure propagation and nonsecret evidence. Its
source contract removes exactly the two added binding lines and schema pin and recovers
the prior script digest; shared preflight/evaluator hashes remain pinned unchanged.

The older revision-4 refusal also remains preserved:

Owner Joed authorized revision 4 under `UIM-QA-A1-20261113-01`, dated 13 November,
expiring `2026-11-14T12:00:00Z`, for commit
`be9138e5681606434789c7486159a39dc0d147a6` and script digest
`9eff4b19dd916ec4d556464f75819d70601145295e5b4a9b2594e7a3d59d39a5`.
The exact historically recorded container was conditionally started after identity checks.
The single A-1 attempt at `2026-11-13T12:14:24Z` exited 2 with
`A1-05-evidence-incomplete` during stage 2. V-1 through V-6 were not measured; no root/server
or V-1 database checks were reached. This is **REFUSED**, never a pass.

Preserve `/home/joed/.local/share/uim-qa/a1-20261113T121424Z/` unchanged: `INCOMPLETE`,
partial `a1.txt` SHA-256
`1b039bc3b95ea249a1bb7b1956830f08bdaeb125bac1be7dd878099a1a3bde06`, no receipt.
The discarded line is unavailable. An inert-source fixture confirms a false-positive
mechanism: `pgrep -af` can print the A-1 Bash `-c` source, including a literal credential
assignment label. **No actual secret disclosure is established.**

Historical revision-5 preparation addressed that mechanism only. Stage 2 runs a small isolated stdin-fed
inspection block, not source-bearing Python `-c` arguments. It verifies the supplied
`BASHPID` is its actual parent and is the operator-owned Bash executable; records the
parent PID/start ticks/executable identity; takes two PID-only process observations and
rechecks identity after each. Self must occur exactly once. All other PIDs, duplicate or
malformed output, missing self, query errors/signals/timeouts, unexpected stderr, unreadable
identity and changed observations refuse with coded `HOST-*` messages and exit 2. No process
arguments, query diagnostics or exception details enter evidence. No parent/ancestor/name
allowlist or global ignore flag is added. These are bounded observations, not an atomic
guarantee against later process startup or a privileged adversary.

`tests/Unit/a1_host_process_test.py` uses only extracted stage-2/recorder fixtures and mocks;
real fixture queries are restricted to the synthetic session in the test harness only.
Production matching has no session/ancestor filter. The original stage-2 contract bound
the recorder and non-stage-2 bytes to the refused revision; the later V-1 delta is separately
bound by its reconstruction test. Approval `UIM-QA-A1-20261113-01` did not cover revision 5;
its subsequent `-02` authorization and refusal are recorded above. Current blank approval
rows apply to revision 6, which requires fresh review and new exact-source approval.

### 3.1 Evidence completion (A1-05)

- The script replaces its outer shell with an isolated (`-I`) embedded Python supervisor;
  there is no unchecked background recorder, pipeline status or environment bypass.
  The supervisor starts exactly the existing A-1 body in a new local process group, with
  stdin closed, and captures merged stdout/stderr. Raw output is not streamed to the terminal.
- A fresh timestamp directory is created exclusively (`0700`); files are `0600`, opened
  relative to verified directory descriptors using `O_EXCL`/`O_NOFOLLOW`. Existing runs,
  files and symlinks refuse, never overwrite. Path components are opened without following
  symlinks. The log inode, link count and permissions are checked again at finalization.
- A durable `INCOMPLETE` marker and empty log are established **before** child startup.
  This marker is deliberately permanent: only a verified `result.txt` **and observed normal
  foreground completion** settle it. A receipt alone never proves recorder completion.
- Writes handle short writes and reject zero/error writes; chunk syncs, final log `fsync`,
  SHA-256 readback, log close, receipt write/sync/readback/close and directory `fsync` must
  all succeed. Exit 0 and the terminal `READ-ONLY CHECKS COMPLETE` line occur only afterward.
  `result.txt` records `checks-passed` or `refused`, plus the exact log SHA-256. A normal A-1
  refusal is recorded and finalized but remains exit 2, with its original refusal code.
- A recorder error, abnormal child status, signal or five-minute capture deadline makes
  the run incomplete and returns 2 where execution remains controllable. The supervisor
  stops only its own newly created local child group; it never kills a QA/MySQL session.
  Available partial files remain. `SIGKILL`, power loss or supervisor loss cannot be caught
  or forced to exit 2: absent observed normal completion, evidence is **incomplete**, even
  if a candidate receipt exists. No automatic replay or cleanup of evidence is permitted.
- Secret-labelled assignment/header/private-key lines are replaced with `[REDACTED]` and
  refuse before being stored or displayed. This is defense in depth, not a generic arbitrary
  secret detector: fixed secret-free producers, `set +x`, no environment/handoff dump and
  class-only exception output remain mandatory. The recorder never reads credentials.
- Durability means successful OS `fsync` acknowledgements on the operator's durable private
  filesystem, not a hardware/power-loss guarantee. If recording/storage itself fails, even
  the refusal or partial evidence may not be durable; never interpret that as a pass.

Offline coverage: `tests/Unit/a1_evidence_test.py` extracts **only** the embedded recorder
and executes synthetic shell fixtures. `tests/browser/a1-preflight-source.test.mjs` checks
syntax/contracts, early mocked refusals (Docker is a rejecting fixture), matching document
copies and V-1 failure propagation. These are not execution of the live A-1 procedure.

### 3.2 What the script sends

Ten fixed statements, in this order. The script refuses unless the SHA-256 of these lines
(one per line, `\n`-terminated) is `064ab663070398e72f8d3a668f1020b8554859c7070cccc526693a6557ddeb99`
and each passes `Qa3316AuditWitness::assertReadOnly()`.

| # | Check | Connection | Statement |
|---|---|---|---|
| 1 | Server identity | root, container socket | `SELECT @@server_uuid AS server_uuid, VERSION() AS version, @@GLOBAL.time_zone AS time_zone, @@default_storage_engine AS engine, TIMEDIFF(NOW(), UTC_TIMESTAMP()) AS utc_offset` |
| 2 | V-2 | root, container socket | `SELECT user, host, account_locked, password_expired, plugin FROM mysql.user WHERE user LIKE 'uim\_qa%' ORDER BY user, host` |
| 3–5 | V-3 | root, container socket | `SHOW GRANTS FOR 'uim_qa_phpunit'@'%'`, `… 'uim_qa_browser'@'%'`, `… 'uim_qa_browser_write'@'%'` |
| 6 | V-4 | root, container socket | `SELECT @@GLOBAL.partial_revokes AS partial_revokes, @@GLOBAL.skip_name_resolve AS skip_name_resolve, @@GLOBAL.local_infile AS local_infile, @@GLOBAL.event_scheduler AS event_scheduler` |
| 7 | V-5 | root, container socket | `SELECT USER, HOST, DB, COMMAND FROM information_schema.PROCESSLIST WHERE USER LIKE 'uim\_qa%' ORDER BY USER, HOST` |
| 8 | V-6 | root, container socket | `SELECT SCHEMA_NAME FROM information_schema.SCHEMATA ORDER BY SCHEMA_NAME` |
| 9 | V-1 | `uim_qa_phpunit`, TCP `127.0.0.1:3316`, after `scripts/qa/preflight.sh` | `SELECT USER() AS session_user, CURRENT_USER() AS matched_account, @@GLOBAL.skip_name_resolve AS skip_name_resolve` |
| 10 | V-1 account view (A1-01) | same session | `SELECT SCHEMA_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME NOT IN ('information_schema','mysql','performance_schema','sys') ORDER BY SCHEMA_NAME` |

**Two schema views (A1-01).** Root sees every schema, so V-6 (statement 8) must return exactly
the four system schemas plus the three recorded QA schemas (`Qa3316A1Check::assertRecordedSchemas()`).
`uim_qa_phpunit` sees only schemas it holds a grant on, so its view must be exactly
`test_uim_qa3316_phpunit`. That is the single-schema rule `scripts/qa/preflight.sh` already
enforces for ordinary runners; A-1 runs it unchanged and confirms the same view with statement
10 (`assertAccountSchemaView()`). The two checks do not conflict, and neither is relaxed.

`preflight.sh` itself sends one more fixed pair as `uim_qa_phpunit`: `SELECT DATABASE(),
CURRENT_USER(), VERSION(), @@server_uuid` and a `SCHEMATA` listing.

Notes:
- The generator's `SHOW GRANTS` lines for the four Batch A/D accounts (`ADMIN[4]` … `[7]`) are
  not sent; those accounts do not exist yet.
- Revision 1's `--init-command="SET SESSION TRANSACTION READ ONLY"` is **removed**. It fails the
  strict allowlist, and a read-only transaction does not stop account or grant statements, so
  it gave no real protection. The fixed, hashed statement text is the control.
- V-2 reads no password column. V-5 omits `INFO`, so no statement text of other sessions is
  read.
- `--raw` keeps `SHOW GRANTS` output unescaped, so the V-3 evaluator sees the server's exact
  text.

## 4. Expected results and how to read them

| Check | Expected | If different |
|---|---|---|
| Commit, tree | The commit named in the approval; no tracked change | Stop |
| `/tmp/opencode` | Exists, owned by the operator, not group- or world-writable | Record; needed only from A-6 |
| QA processes | None | Stop |
| Listener | One, on `127.0.0.1:3316` | Stop |
| Container | The privately recorded 64-hex id; `running=true`; `restart=no` | Stop. If stopped, the owner decides separately whether to start it |
| Image | The exact digest reference in §1 | Stop (Q-3) |
| Mounts | `/var/lib/mysql` = the recorded volume; `/run/secrets/mysql_root_password` read-only | Stop |
| Limits, port | `805306368 1000000000 256`; `127.0.0.1:3316` | Stop |
| Network | `172.19.0.0/16 172.19.0.1 members=1` | Stop |
| Preflight | `UIM QA preflight passed (secrets omitted).` | Stop |
| V-1 | `uim_qa_phpunit@172.19.0.1`, `uim_qa_phpunit@%`, and the `skip_name_resolve` value | Not a fault. Evaluate with `Qa3316AccountCheck::connectionSource()`; Q-1 returns to the owner, with `%` as the fallback |
| Identity | `ce0ac410-ddaf-11f1-b0a3-d6b545af897c`, `8.0.45`, a time zone, `InnoDB`, `00:00:00` | Stop |
| V-2 | Exactly three rows: `uim_qa_browser`, `uim_qa_browser_write`, `uim_qa_phpunit`, host `%`, not locked, not expired | Stop |
| V-3 | Per account: `GRANT USAGE ON *.*` and `GRANT ALL PRIVILEGES` on its own schema. Evaluate with `Qa3316AccountCheck::assertNoExistingExposure()` | Stop (R-3) |
| V-4 | `partial_revokes` 0. The other three values are recorded | Stop if `partial_revokes` is not 0 |
| V-5 | No rows | Stop |
| V-6 | `information_schema`, `mysql`, `performance_schema`, `sys` and the three recorded schemas, nothing else | Stop |

A pass means only that the environment still matches its record and nothing conflicts with
the Batch A names. It does not authorize A-2.

## 5. What A-1 feeds

- **Q-1:** V-1 and V-4 give the measured client address and `skip_name_resolve`.
- **Q-3:** the live `Config.Image`.
- **R-3:** the live grants of the three existing accounts.
- **A-0:** the 3316 instance is still the recorded one after the reboots.

After A-1 the owner records the Q-1 and Q-3 decisions in
[`phase8-10-owner-decisions.md`](phase8-10-owner-decisions.md). Any later step needs its own
approval row in the review package §9.

*Revision 6 / A-1 v5: PASS, authorization consumed. Earlier attempts remain REFUSED.
Phase 8.10: PENDING. Later Batch A and all Batch D steps remain disabled/unapproved.*
