# CHS SC · UIM — Phase 8.10 A-1 owner review package

| | |
|---|---|
| Date | Updated 14 November 2026 (PHT); execution timestamps are UTC |
| Prepared by | The coding agent. **Not independent review** |
| Source | [`phase8-10-a1-preflight-authorization.md`](phase8-10-a1-preflight-authorization.md) §3 revision 6 (V-1 PHPUnit-role bindings; earlier safeguards retained), [`phase8-10-owner-decisions.md`](phase8-10-owner-decisions.md) |
| Status | **A-1 v5 / revision 6: PASS**, one execution under consumed approval `UIM-QA-A1-20261114-03` (§3.0.3). Earlier attempts remain REFUSED. No later-step authorization |

Phase 8.10 is **PENDING**. Batch A and Batch D are **disabled**. Phase 9 has not begun.

## 1. Environment status: historical observations, no new live verification

| Item | Recorded value | Live status |
|---|---|---|
| Container | `uim-mysql-qa-3316-20261111`, image `mysql:8.0.45@sha256:4af1f881…c2ff`, no restart policy | Matched before/after authorized startup and during A-1 v5 PASS; not rechecked in this documentation task |
| Volume, network | `uim-mysql-qa-3316-20261111-data`; `uim-mysql-qa-3316-20261111-net` (`172.19.0.0/16`, gateway `172.19.0.1`, sole member) | Matched during authorized startup checks; not rechecked |
| Publication | `127.0.0.1:3316 → 3306/tcp` only | Matched during authorized startup checks; not rechecked |
| Server | MySQL `8.0.45`, UUID `ce0ac410-ddaf-11f1-b0a3-d6b545af897c` | Matched during A-1 v5 PASS; InnoDB, UTC offset zero; not rechecked here |
| Schemas, accounts | three `test_uim_qa3316_*` schemas; `uim_qa_phpunit`, `uim_qa_browser`, `uim_qa_browser_write` @ `%` | V-2 … V-6 passed; V-1 account saw only its own schema during A-1 v5; not rechecked here |
| Running state | Initially stopped for the successful attempt; authorized startup `2026-11-13T17:14:45.178540068Z` | Reverified running and left running; no stop performed. Current state not rechecked |

The recorded values come from the 11 November provisioning evidence and earlier metadata.
Both refusals remain historical observations (§3.0.2/§3.0.1); the later single A-1 v5 run
completed V-1 … V-6 (§3.0.3). This documentation task made no Docker/MySQL query or change
and makes no fresh current-state claim. A-1 acceptance does not authorize later steps.

## 2. The A-1 command (exact copy)

A-1 is one script. It is copied byte for byte from §3 of the A-1 document; SHA-256 of the block
is `831d2bfbf2788dae490fa78a4995a00ce91b4516a60c909414908991a34cdaee`. The unchanged
script was executed once under the external approval recorded in §3.0.3. Its source text
below is retained byte-for-byte; its default NOT APPROVED comment is not ongoing authority.
Any future run needs a new approval; §9 remains an unsigned template, not a reusable grant.

```text
bash --noprofile --norc /path/outside/the/checkout/a1-preflight.sh <approved 40-hex commit> <expected 64-hex container id>
```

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

## 3. Corrections

### 3.0.3 Completed A-1 v5 PASS — consumed owner authorization

| Field | Historical record |
|---|---|
| Owner / approval | Joed / `UIM-QA-A1-20261114-03`, one execution, now consumed |
| Approval date / expiry | `2026-11-14` (date only) / `2026-11-15T12:00:00Z` |
| Approved commit | `9edae4cb2f632648c7da0ea615beb41d5871df2d` |
| Script SHA-256 | `831d2bfbf2788dae490fa78a4995a00ce91b4516a60c909414908991a34cdaee` |
| Actual execution UTC | `2026-11-13T17:16:24.998649Z` (14 November PHT) |
| Normal completion UTC / exit | `2026-11-13T17:16:26.199309Z` / **0**, one attempt |
| Outcome / receipt | **PASS** / `checks-passed`, digest verified |
| External owner record | `/home/joed/uim-a1-v5-authorization-UIM-QA-A1-20261114-03.md` |
| Evidence directory | `/home/joed/.local/share/uim-qa/a1-20261113T171625Z/` |
| Log SHA-256 | `b5edbf3fdfde89c778479dc9e4038ecd6653da0997fe8db5bf08a1a1d051b176` |

Actual UTC was checked against the explicit expiry; the date-only approval was not an
invented UTC not-before boundary. Exact branch/HEAD, clean tracked tree, script digest and
historical container/server records matched. The existing container was stopped, verified
before its separately authorized startup, then identity/readiness rechecked. No restart of
another container occurred; it was left running and was not stopped afterward.

| Observation | Recorded result |
|---|---|
| V-1 | Shared preflight PASS; `USER()=uim_qa_phpunit@172.19.0.1`, `CURRENT_USER()=uim_qa_phpunit@%`, `skip_name_resolve=1`; account view exactly `test_uim_qa3316_phpunit` |
| V-2 | Exactly `uim_qa_phpunit`, `uim_qa_browser`, `uim_qa_browser_write` at `%`; unlocked, unexpired; `caching_sha2_password` |
| V-3 | USAGE plus ALL PRIVILEGES on each recorded account's own schema; no planned-schema exposure |
| V-4 | partial_revokes=0; skip_name_resolve=1; local_infile=0; event_scheduler=ON |
| V-5 | Zero open `uim_qa%` sessions |
| V-6 | Exactly information_schema, mysql, performance_schema, sys and `test_uim_qa3316_{phpunit,browser,browser_write}` |
| Server/container | Expected UUID, MySQL 8.0.45, InnoDB, UTC offset zero; exact pinned image, ID, mounts, network, publication, limits and restart policy matched |

Normal foreground completion and the matching finalized receipt establish this A-1 PASS;
no redaction/refusal occurred. The recorder's permanent `INCOMPLETE` marker is retained by
design, not deleted or used alone to classify the outcome. The two earlier refusals retain
their own original log digests/markers/receipt states and remain **REFUSED**, never passes.
No raw private evidence or credentials are copied into this record.

No A-2 patch, Batch D operation, migration, grant/account/schema change, push or deployment
occurred. Q-1/Q-3 are now **PROPOSED — awaiting owner approval**, not implemented decisions.
The [A-2 proposal](phase8-10-a2-port-authorization.md) requires separate owner authorization;
neither this PASS nor the consumed approval authorizes another A-1 or any later step.

### 3.0.2 Revision 6: missing V-1 PHPUnit-role environment bindings

The single execution of revision 5 at `28ca0ce0a26bfd1b185e825aedf83b10f1229fd7`
(script SHA-256 `cf025a4a119710412a89a490b80b7a280010a46e550302a8ea13e13335eae3ca`)
under Joed's `UIM-QA-A1-20261113-02` at `2026-11-13T13:12:29Z` exited 2 with
`V-1-connection`. Its source authorization is consumed, not reusable. The container was
already running; no startup occurred. Root server identity and V-2 … V-6 passed; V-1's
TCP source/account/schema measurements were not reached. Root identity was MySQL 8.0.45,
expected UUID, InnoDB and UTC offset zero; V-4 recorded partial_revokes=0,
skip_name_resolve=1, local_infile=0, event_scheduler=ON; V-5 found no open QA sessions.

Preserve `/home/joed/.local/share/uim-qa/a1-20261113T131229Z/` unchanged: permanent
`INCOMPLETE`, finalized `refused` receipt and log SHA-256
`4415aee4ef9d5d7fdab8be5f59e5313aae52b3f2d2d03f308c392d972f12ab8e`.
The recorder completed correctly; a finalized refusal is not A-1 success.

Safe evidence metadata confirms `DB_DATABASE` unset at the disposable-schema export.
The source handoff templates provide role-specific fields only, and the runbook explicitly
maps them before preflight. A-1 had omitted that mapping. No live credential contents were
read to establish this cause; no V-1 authentication/routing/schema rejection was observed.

Only V-1 changes: reject missing/empty required PHPUnit role fields; export the existing
three generic DB variables from those fields within the V-1 subshell; pin the schema to
`test_uim_qa3316_phpunit` alongside existing host/port/username checks before any preflight
connection. Inherited generic values are replaced, never used as fallback. Values are not
printed or passed in arguments. `preflight.sh`, the schema-view evaluator, recorder and
stage-2 logic are unchanged; no new account, credential or configuration convention.

`tests/Unit/a1_v1_binding_test.py` uses synthetic handoffs and nonconnecting preflight/PDO
mocks. It covers both mapped environments, absent/empty role fields, incorrect host/port/
username/schema, inherited generic values, preflight/query failures, safe evidence and an
exact reconstruction of the old full script after removing only this correction. The old
Node propagation fixture now supplies role-specific rather than artificial generic fields.
The stage-2 tail pin is refreshed only for this delta; shared preflight/evaluator and recorder
hashes remain enforced. No live acceptance is claimed.

Focused verification passes: 8 V-1 binding tests, 14 stage-2 tests, 16 recorder tests,
27 Node contracts and 8 pure PHP tests / 113 assertions, plus targeted syntax/diff checks.
Both refused incidents retain their original log digests and markers; the second refused
receipt is verified unchanged. Private incident evidence is not bundled for review.

New independent review and a fresh owner approval naming the new exact commit/script
digest are required before another attempt. Neither earlier approval may be reused.
Q-1 remains unresolved; Q-3's matching image observation still needs owner disposition.

### 3.0.1 Revision 5: stage-2 source-bearing process false positive

The prior revision at `be9138e5681606434789c7486159a39dc0d147a6` was authorized by Joed
under `UIM-QA-A1-20261113-01`, dated `2026-11-13`, expiring `2026-11-14T12:00:00Z`.
Its approved script SHA-256 was
`9eff4b19dd916ec4d556464f75819d70601145295e5b4a9b2594e7a3d59d39a5`.
Conditional startup of the exact existing identity-verified container occurred. Its single
A-1 attempt at `2026-11-13T12:14:24Z` refused in stage 2 with exit 2 and
`A1-05-evidence-incomplete`; V-1 … V-6 remain unmeasured. No automatic retry occurred.

Evidence remains at `/home/joed/.local/share/uim-qa/a1-20261113T121424Z/`: permanent
`INCOMPLETE`, partial log SHA-256
`1b039bc3b95ea249a1bb7b1956830f08bdaeb125bac1be7dd878099a1a3bde06`, no receipt.
Do not modify, copy into this review package or settle that run as complete. The discarded
line is unavailable: the source-bearing self-match/credential-label false positive is
reproducible, but **actual secret disclosure is not established**.

The correction is confined to stage 2. The same full-command patterns use PID-only
`/usr/bin/pgrep -f` without `-a`. An isolated stdin-fed Python block verifies `BASHPID`
against its actual parent, UID, Bash executable device/inode and `/proc` start ticks.
Two observations must contain that one stable self identity and no other matches. No broad
parent/session/name exclusion is used in production. Any other PID, malformed/duplicate
output, missing identity/self, unexpected query status/stderr, timeout or changed identity
refuses with a stable `HOST-*` code and exit 2. Captured process output and exception details
are never printed. The evidence recorder and secret detection remain byte-identical;
every script byte outside stage 2 is unchanged.

Focused offline coverage: `tests/Unit/a1_host_process_test.py` covers exact self exclusion,
another matching synthetic process, malformed/query failure output, missing/wrong owner/
executable/PID/state, changed start ticks/observations and no-argument evidence. The real
synthetic credential-assignment fixture still redacts/refuses. Tests bind the recorder and
non-stage-2 bytes to the old revision; existing A1-01 … A1-05 contracts remain required.
The test-only real process query is scoped to its new synthetic session; production has
no such restriction. No live A-1/QA/container/database operation is part of this correction.

Verification: 14 stage-2 tests, 16 recorder tests, 27 focused Node contracts and 8 pure PHP
tests / 113 assertions pass, plus targeted Bash/Node/Python syntax and diff checks. The
original incident log digest and `INCOMPLETE` contents are unchanged; no receipt was added.

At revision-5 preparation, new review and fresh exact-source approval were required;
the subsequent `-02` approval and refused execution are recorded in §3.0.2. Current
revision 6 requires another new approval; neither previous authorization permits a retry.
Q-1 remains unmeasured. Q-3's earlier matching image observation is not completed A-1
acceptance or an owner decision. Phase 8.10 remains PENDING; Batch A and D stay disabled.

### 3.0 Revision 4: A1-05 evidence-recorder failure propagation

Revision 3's `exec > >(tee ...) 2>&1` did not wait for or check `tee`. Main-shell
`pipefail` cannot propagate a process substitution's failure. Revision 4 replaces only
the recording/execution envelope with a foreground, embedded isolated Python supervisor;
the target, commit/script binding, schema evaluators and credential-last ordering remain.
The supervisor is part of the exact approved script digest, not a new logging framework
or separately mutable repository helper.

The supervisor owns startup, merged stdout/stderr capture, checked writes and chunk syncs,
child status, final log sync/digest readback/close, receipt sync/readback/close and directory
sync. Only then can it report success or finalize an ordinary A-1 refusal (still exit 2).
Failures preserve partial evidence and the permanent `INCOMPLETE` marker, issue
`A-1 REFUSED [A1-05-evidence-incomplete]: …` and exit 2. Interpreter startup refusal uses
`A1-05-recorder-startup`. No raw child output, exception text, environment or private handoff
is forwarded to the terminal. Secret-labelled lines are redacted and refused, without
claiming arbitrary secret detection.

INT/TERM/HUP/QUIT and abnormal child death refuse; a bounded capture deadline prevents
background descendants holding the pipe open from producing an apparent success. Only
the supervisor's own local child group is stopped, never an existing QA/MySQL session.
SIGKILL/power loss cannot supply a controlled exit code: **absence of observed normal
completion always means incomplete**, even if `result.txt` exists. Do not replay.
Details and durability limits: authorization document §3.1.

V-1 also now explicitly exits if sourcing the handoff or `preflight.sh` fails. This preserves
the intended prior fail-fast correction: `set -e` alone is insufficient because its caller
is in an OR-list. A synthetic regression confirms no query executes after preflight refusal.

Focused evidence: 16 offline Python recorder tests and 12 Node A-1 source/fixture tests
pass; the pure A-1 evaluator tests pass 8/8 (113 assertions), and the focused Node set
(including existing exact-target/Batch A guards) passes 27/27. These retain A1-01 … A1-04.
The recorder tests inject
startup/write/short-write/zero-write/flush/close/readback/finalization/directory-sync failures,
child/supervisor interruption and uncatchable termination, collisions, unsafe permissions,
symlinks and synthetic secret-bearing output. No live A-1, Docker, MySQL or credential access.
Independent final review of A1-05 remains pending; prior A1-01 … A1-04 source-review passes
are not runtime acceptance or authorization.

### 3.1 Revision 3: findings A1-01 … A1-04 of the independent review

| Finding | What was wrong | Correction | Offline evidence |
|---|---|---|---|
| **A1-01** (HIGH) Schema verification conflict | A-1 expected three QA schemas while the shared `preflight.sh` requires one. At run time the two do not collide: `preflight.sh` runs as `uim_qa_phpunit`, which can see only the schema it holds a grant on, while V-6 runs as root, which sees all. But A-1 never said so, its V-6 check was an untested string comparison, and the account's view was confirmed only inside the shared guard | Two named, tested evaluators in `scripts/qa/qa3316-a1-check.php`. `assertRecordedSchemas()` is root's view: exactly the four system schemas plus the three recorded QA schemas, in any order. `assertAccountSchemaView()` is the V-1 account's view: exactly its own schema, confirmed by one added read-only statement in the same session (statement 10). `preflight.sh` is **unchanged** and still runs first; a test asserts its single-schema rule is intact | `Qa3316A1CheckTest`: expected set in two orders; each recorded schema missing; five unexpected names (including Batch A/D names and a case-variant); a duplicate; empty output; the one-schema ordinary-runner view refused as the root view; the account view refusing none, another, all three, or own-plus-another schema; the `preflight.sh` source rule unchanged |
| **A1-02** (MEDIUM) Docker context | Only `DOCKER_HOST` and `DOCKER_CONTEXT` were checked | Before any daemon is contacted: refuse if `DOCKER_HOST`, `DOCKER_CONTEXT`, `DOCKER_CONFIG`, `DOCKER_CERT_PATH`, `DOCKER_TLS` or `DOCKER_TLS_VERIFY` is set (names only, never values); the current context must be `default` with endpoint `unix:///var/run/docker.sock`, and that path must be a root-owned socket. First daemon contact (`docker info`) must report this host's name. Every later call uses `docker --context default`. No Docker configuration is changed | Evaluator tests for each variable, a non-default context, TCP, SSH and rootless endpoints, a non-root or non-socket path, and a daemon reporting another host. Source test: only local context reads precede the check, and every later call uses the pinned context |
| **A1-03** (MEDIUM) Git commit | The script checked for tracked changes but accepted any HEAD | The owner's full 40-hex commit is a required argument. Before any repository code is loaded, HEAD must equal it and no tracked file may differ. Then the script must be byte for byte the block in the A-1 document **at that commit** (`git show <commit>:…`), and it must be run from outside the checkout. HEAD is never approved by default | Mocked runs: a short or uppercase commit refuses `A1-03-commit-format`; an unapproved commit refuses `A1-03-commit-mismatch` with Docker never called and the refusal recorded in the evidence file. Evaluator tests: an edited script, a missing final newline, an extra line, no script block or two blocks all refuse |
| **A1-04** (LOW) Refusal reporting | Messages were free text; some failures (an unexpected command error) exited with their own status and no standard message | Every refusal prints `A-1 REFUSED [<code>]: <reason>` and exits 2. An `EXIT` trap converts any other non-zero exit into `A1-04-unexpected-failure` with exit 2. Evaluator refusals carry stable codes. Fail-fast is unchanged | Source test: 24 coded `refuse` calls, all codes in one pattern, no other exit status; mocked runs: usage, format, missing evidence folder and a missing `git` (exit 127, reported as `A1-04-unexpected-failure`) all exit 2 in the standard form |

Revision 3 also fixes one defect found while making these changes: inside a command
substitution, bash does not inherit `set -e`, so in the V-1 step a refusing `preflight.sh`
would not have stopped the V-1 query. The V-1 subshell now sets `set -euo pipefail` itself.

### 3.2 Revision 2 (earlier in this review)

Revision 1 of the A-1 document had these defects. All are corrected in its §3.

| # | Defect in revision 1 | Consequence | Correction |
|---|---|---|---|
| 1 | Blocks used `set -u` without `set -e`; the refusal conditions were prose only | A failed check did not stop the next command | `set -euo pipefail`, and every refusal condition is an explicit `refuse` before the next step |
| 2 | V-1 ran even if the container was stopped or not the recorded one | The `uim_qa_phpunit` password could be sent to **another** MySQL server listening on `127.0.0.1:3316`; `preflight.sh` checks the server UUID only after connecting | V-1 runs last, only after the container id, running state, image, mounts, limits, publication, network, the single loopback listener and the root-confirmed server UUID all match |
| 3 | Designed to be pasted into an interactive shell | A pasted `exit` would close the inner bash, and later pasted lines (including root `docker exec`) would run in the parent zsh | One file, run with `bash --noprofile --norc`; refuses without the expected container id |
| 4 | `--init-command="SET SESSION TRANSACTION READ ONLY"` on the root connection | Fails the strict allowlist; does not stop account or grant statements, so it suggested a protection that does not exist | Removed. The control is the fixed statement text, pinned by SHA-256 and checked against the allowlist at run time |
| 5 | Root output used `-B` without `--raw` | Batch mode escapes backslashes, so escaped grant scopes would reach the V-3 evaluator altered | `--raw` added |
| 6 | Container id was printed but not compared | Any container with the same name would pass | The id is a required argument and must match |
| 7 | V-2, V-3, V-5, V-6 results were printed for later reading | A conflict would not stop the procedure | Each is compared with the recorded state; V-3 is evaluated by `Qa3316AccountCheck::assertNoExistingExposure()` |
| 8 | `DOCKER_HOST` / `DOCKER_CONTEXT` not checked | The Docker CLI could inspect a different daemon | Refuses if either is set |

No other command was changed in meaning: the statements, the guard (`preflight.sh`) and the
credential handling are those of revision 1.

## 4. Command-by-command safety assessment

| Step | Commands | Effect | Can it change Docker or the database? | Secrets |
|---|---|---|---|---|
| Setup / finalization (A1-05) | `set`, `umask`, isolated embedded Python, descriptor-relative exclusive evidence creation, checked capture/sync/readback/close, checked local child lifecycle | Creates a fresh private evidence directory, `INCOMPLETE`, `a1.txt`, and a candidate `result.txt` under `$HOME/.local/share/uim-qa/`; preserves partial files | No Docker/database change; only its own newly-created host child group is stopped on completion/failure | No credentials read; raw output not forwarded; secret-labelled lines redact/refuse |
| 1 Commit (A1-03) | `git rev-parse HEAD`, `git status --porcelain`, `git show <commit>:<A-1 doc>`, `cat` of the script, one evaluator | Reads the checkout and the script file | No | None |
| 2 Host | `ls -ld`, isolated stdin-fed inspection, two PID-only `pgrep -f` observations, verified executing Bash `/proc` identity | Reads bounded host-process metadata; excludes only exact stable self; other matches/errors refuse | No | No process argv/query diagnostics/exception details are recorded; secret detector unchanged |
| 3 Docker (A1-02) | `[[ -v NAME ]]` for six variables, `docker context show`, `docker context inspect --format`, `stat -L`, then `docker --context default info --format '{{.Name}}'`, `uname -n` | Local context files, then one read-only daemon query | No | Variable values are never read or printed |
| 4 Container | `docker --context default inspect --format …` (5), `docker port`, `docker network inspect --format`, `docker volume inspect --format`, `ss -ltnH` | Reads Docker metadata and the listener table. Fixed formats, so `Config.Env` is never printed | No. No `start`, `stop`, `run`, `exec`, `rm`, `create` or `update` in this step | The root-secret mount path is printed; its contents are not |
| 5 Statements | `/usr/bin/php -n -r` with the reviewed generator, `sha256sum`, the allowlist check | Builds and checks the statement text offline | No connection | None |
| 6–11 Root reads | `docker exec "$C" sh -ec '… exec mysql -uroot … -e "$1"' sh "<fixed statement>"` | One non-interactive client per statement over the container's own socket | `docker exec` starts a short-lived client process only. The statements are `SELECT`/`SHOW` only | The root password is read from the read-only secret mount **inside** the container into `MYSQL_PWD` of that one process; never printed or copied to the host |
| 12 V-1 | subshell: source the private handoff, `preflight.sh`, two PDO `SELECT`s (V-1 and the account's schema view) | Connects as `uim_qa_phpunit` to `127.0.0.1:3316` | No. `preflight.sh` runs only `SELECT`s and refuses unless the identity matches; no test, migration or reset | The password exists only in that subshell's environment; on error only the exception class is printed |

Statement check: all ten statements pass `Qa3316AuditWitness::assertReadOnly()` (checked
offline on 13 November; SHA-256 of the list `064ab663…eb99`). `SET SESSION TRANSACTION READ ONLY` fails it. The script's `bash -n`
syntax check passes. Neither check ran a command against Docker or MySQL.

Words checked absent from what the script sends to MySQL or Docker: `CREATE`, `ALTER`, `DROP`,
`GRANT` (as a statement), `REVOKE`, `INSERT`, `UPDATE`, `DELETE`, `TRUNCATE`, `SET`, `KILL`,
`FLUSH`, `RESET`, `docker start|stop|run|rm|restart|update`.

## 5. Preconditions and refusal conditions

**Preconditions.**
1. The owner signs the A-1 row in §9 with the full 40-hex commit, an approval id and an
   expiry.
2. The container is already running. A-1 never starts it.
3. No QA runner, browser harness, `artisan serve` or Playwright process is running.
4. HEAD is exactly the approved commit and no tracked file differs (A1-03).
5. The operator has the container id from the private provisioning record.
6. The script is saved outside the checkout and run as a file with `bash --noprofile --norc`.
7. No Docker endpoint, context, config or TLS variable is set; the current context is
   `default` (A1-02).
8. `/usr/bin/python3` is available; the existing evidence parent is operator-owned `0700`
   with safe nonsymlink ancestors, as specified in the authorization document §1.

**Refusal conditions** (each is enforced by the script, in this order, and reported as
`A-1 REFUSED [<code>]: <reason>` with exit 2): wrong usage, commit or id format; script inside
the checkout; HEAD is not the approved commit; tracked
changes; the script differs from the approved document; a QA process running; a Docker
override variable set; context not `default`; endpoint not the local socket; socket not
root-owned; daemon not this host; container
missing; container id differs; **not running**; restart policy changed; image differs; mounts
differ; limits differ; publication differs; container networks differ; network differs;
listener is not exactly `127.0.0.1:3316`; statement text hash differs; a statement fails the
allowlist; server UUID, version, engine or UTC offset differs; accounts differ from the three
recorded; existing grants differ or reach a planned schema; `partial_revokes` is not 0; a
`uim_qa%` session is open; root's schema view differs from the recorded one; the handoff does
not target `127.0.0.1:3316` as `uim_qa_phpunit`; `preflight.sh` or V-1 fails; the account's
schema view is not exactly its own schema.
The recorder establishes safe evidence storage before these checks and independently
refuses startup, storage, capture, execution or finalization failure (A1-05).

## 6. Evidence and its preservation

- `$HOME/.local/share/uim-qa/a1-<UTC timestamp>/`, folder `0700`, files `0600`, exclusively
  created outside the checkout on durable private storage. `a1.txt` captures both streams;
  `INCOMPLETE` is permanent. `result.txt` is a candidate receipt (status plus log SHA-256),
  authoritative only with verified digest and observed normal foreground completion.
- Contents: commit, process check, container state, image, mounts, limits, publication, network,
  volume, listener, statement hash result, server identity, V-2 rows (no password column), V-3
  grants, V-4 settings, V-5 sessions (no statement text), V-6 schemas, V-1 row, and the final
  pending-finalization line or the refusal reason. The terminal success line is owned only
  by the recorder after finalization, never by the A-1 body.
- Never in it: passwords, `authentication_string`, handoff contents, `Config.Env`.
- After the run, the owner records the file's SHA-256 and the approval id in the execution log.
  The file is not edited, re-run over or deleted; a re-run needs a new approval and makes a new
  folder.
- Recorder failure/interruption leaves partial evidence, never an accepted pass. Preserve it
  unchanged; do not rerun, repair permissions or delete files without separate owner approval.
  Storage failure can prevent even the refusal from being durable. Full handling: §3.0 and
  authorization document §3.1.

## 7. Root privilege risks and mitigations

| Risk | Mitigation | Residual |
|---|---|---|
| Root can run any statement | Fixed text from the reviewed generator; SHA-256 pinned; allowlist checked at run time; one statement per non-interactive connection; no shell input | Relies on the reviewed script not being edited between review and run. Compare the saved file's SHA-256 with §2 before running |
| The root password is read | Read inside the container from the read-only secret mount, as `provision.sh` already does; only in the client process's environment | A process in the container could observe it; the container is single-purpose |
| Statements reach the wrong server | Root uses the container's own socket, so it reaches only that container's server; its UUID is checked before the TCP step | — |
| V-1 credential sent to the wrong listener | V-1 runs only after the container, listener and UUID checks; `preflight.sh` checks again | A process able to bind `127.0.0.1:3316` between the check and the connection; requires local compromise |
| `PROCESSLIST` exposes other sessions | `INFO` is not selected | Host names and user names of `uim_qa%` sessions are recorded |

## 8. Stopped-container handling

If the container is stopped, the script refuses at step 4 with
`A-1 REFUSED [CONTAINER-stopped]`, after only `git`, `ps`, local Docker context reads,
`docker info` and `docker inspect`. No credential is used and nothing is started.
Starting the container is a separate Docker state change. It needs its own owner approval, and
A-1 must then be re-run in full (new evidence folder), because a restart can change the
container's state and the listener.

## 9. Future approval template (left blank: no new execution authorized)

The completed approval is recorded historically in §3.0.3 and is consumed. These unchanged
blank rows do not erase it, authorize a repeat or approve A-2.

| Step | What is authorized | Approved commit (full 40-hex) | Script SHA-256 | Approval id | Expires (UTC) | Owner | Date |
|---|---|---|---|---|---|---|---|
| Start container | Start `uim-mysql-qa-3316-20261111` only, if found stopped | | n/a | | | | |
| A-1 | Run the §2 script once | | `831d2bfbf2788dae490fa78a4995a00ce91b4516a60c909414908991a34cdaee` | | | | |

**NOT AUTHORIZED** (not requested by this package): A-2 port patch; A-3 schema and accounts; A-4
handoff; A-5 baseline; A-6 `apply-and-test`; A-7 revoke and `verify-existing`; A-8 disposal;
D-0 account model; D-1 arming patch; D-2 accounts; D-3 case windows; D-4 disposal; applying any
patch; changing `ARMED = false`.

## 10. Owner decisions Q-1 … Q-15 (summary)

The **recommendation** column is the author's. The **approved decision** column is the owner's
and is empty for every row. Full text: [`phase8-10-owner-decisions.md`](phase8-10-owner-decisions.md).

| ID | Recommendation (author) | Needs A-1? | Approved decision (owner) |
|---|---|---|---|
| Q-1 | **PROPOSED:** pin the intended PHPUnit-account host to measured `172.19.0.1`, subject to stable dedicated gateway and intended-client reachability | Measured (V-1, V-4) | PENDING |
| Q-2 | Keep named denials plus the exact Batch A target pin | No | PENDING |
| Q-3 | **PROPOSED:** retain exact digest identity matched in A-1 v5 | Measured | PENDING |
| Q-4 | Run Batch A with `deployment_append_only` NOT VERIFIED | No | PENDING |
| Q-5 | Existing `Qa3316AuditProfile::baseline()`; launcher needed before A-5 | No | PENDING |
| Q-6 | One runner account, one per-case grant at a time | No | PENDING |
| Q-7 | Existing witness and recompute tools | No | PENDING |
| Q-8 | Review and apply the instance-lock patch before A-3 | No | PENDING |
| Q-9 | Provisioning takes the instance lock exclusively | No | PENDING |
| Q-10 | Separate owner account for ledger-head custody | No | PENDING |
| Q-11 | Durable private Batch D state folder | No | PENDING |
| Q-12 | Never kill a lingering runner session | No | PENDING |
| Q-13 | Durable private Batch A evidence folder, stated retention | No | PENDING |
| Q-14 | Least-privilege witness grants plus runner self-probe | No | PENDING |
| Q-15 | Event contracts wherever completeness is an acceptance criterion | No | PENDING |

*A-1 v5 / revision 6: PASS, one consumed authorization. Earlier two attempts remain REFUSED.
Phase 8.10: PENDING. A-2 and all other later Batch A/Batch D steps remain disabled/unapproved.*
