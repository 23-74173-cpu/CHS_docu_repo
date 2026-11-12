#!/bin/bash -p
# Phase 8.10 R3-03: the Batch D 3316 case runner entry point. PREPARATION ONLY.
#
# This script refuses before it reads an argument, an environment value, a lock or any file:
# the arming probe below loads the class and finds ARMED = false. Enabling it requires the
# reviewed D-1 arming patch plus a single-use owner approval; no flag or variable can arm it.
#
# Once armed, exactly one case runs with exactly one anchored PHPUnit selection. The wrapper
# validates the owner's window/source/target, requires the exclusive instance lock and the
# case's schema lock (taken in that order; contention refuses), then execs the PHP runner.
# It never creates or drops a schema, never grants or revokes, never retries and never
# selects a second test.
set +x
set -euo pipefail

[[ "$-" == *p* ]] || { builtin printf '%s\n' 'Refusing Batch D: invoke /bin/bash -p from a trusted clean OS launcher.' >&2; exit 2; }
PATH=/usr/bin:/bin
export PATH

ROOT="$(builtin cd -- "${BASH_SOURCE[0]%/*}/../.." && builtin pwd -P)"

# Unconditional arming probe. This is the first statement that can do anything at all.
ARMED="$(UIM_QA_ARMING_FILE="$ROOT/scripts/qa/qa3316-batch-d-arming.php" \
    /usr/bin/php -n -r 'require getenv("UIM_QA_ARMING_FILE"); echo \Qa3316BatchDArming::ARMED ? "1" : "0";' 2>/dev/null || builtin printf '0')"
if [[ "$ARMED" != 1 ]]; then
    builtin printf '%s\n' 'Batch D runner refused: the harness is unarmed (ARMED = false). No case, database, lock or file was touched.' >&2
    exit 2
fi

[[ $# == 1 || ( $# == 3 && "$2" == --attempt ) ]] || { builtin printf '%s\n' 'Refusing Batch D: exactly one case, or one case with --attempt.' >&2; exit 2; }
CASE="$1"
ATTEMPT="${3:-0}"
[[ "$CASE" =~ ^[0-9]{1,3}$ && "$ATTEMPT" =~ ^[0-9]{1,2}$ ]] || { builtin printf '%s\n' 'Refusing Batch D: the case and attempt must be decimal integers.' >&2; exit 2; }

exec /usr/bin/python3 -I - "$CASE" "$ATTEMPT" "$ROOT" <<'PY'
import fcntl
import hashlib
import os
import re
import stat
import sys
from datetime import datetime, timedelta, timezone

case = int(sys.argv[1])
attempt = int(sys.argv[2])
root = sys.argv[3]
def require(condition, message='guard'):
    if not condition:
        raise ValueError(message)

require(1 <= case <= 51, 'case inventory')
require(0 <= attempt <= 9, 'attempt bound')

def env(key):
    value = os.environ.get(key, '')
    require(bool(value) and '\0' not in value, key)
    return value

approval = env('UIM_QA_BATCHD_APPROVAL_ID')
expires = env('UIM_QA_BATCHD_EXPIRES_AT')
source = env('UIM_QA_BATCHD_SOURCE_SHA256')
runtime = env('UIM_QA_BATCHD_RUNTIME_DIR')
state = env('UIM_QA_BATCHD_STATE_DIR')
heads = env('UIM_QA_BATCHD_HEAD_DIR')
head_owner = env('UIM_QA_BATCHD_HEAD_OWNER_UID')
password = env('DB_PASSWORD')
app_key = env('UIM_QA_BATCHD_APP_KEY')

require(re.fullmatch(r'[a-zA-Z0-9_-]{8,80}', approval) is not None, 'approval id')
require(re.fullmatch(r'[a-f0-9]{64}', source) is not None, 'source digest')
require(re.fullmatch(r'[a-f0-9]{64}', password) is not None, 'password shape')
require(app_key.startswith('base64:') and len(app_key) > 7 and re.fullmatch(r'[A-Za-z0-9+/=]+', app_key[7:]) is not None, 'app key')

expiry = datetime.strptime(expires, '%Y-%m-%dT%H:%M:%SZ').replace(tzinfo=timezone.utc)
now = datetime.now(timezone.utc)
require(now < expiry <= now + timedelta(hours=1), 'approval window')

require(os.environ.get('DB_HOST') == '127.0.0.1' and os.environ.get('DB_PORT') == '3316', 'target')
require(os.environ.get('DB_USERNAME') == 'uim_qa3316_batchd', 'runner account')
schema = 'test_uim_qa3316_batchd_c%02d%s' % (case, '' if attempt == 0 else 'r%d' % attempt)
require(os.environ.get('DB_DATABASE') == schema, 'case schema')

for key in ('DATABASE_URL', 'DB_URL', 'DB_SOCKET', 'APP_CONFIG_CACHE', 'APP_ROUTES_CACHE',
            'UIM_QA_ALLOW_UAT_FIXTURES', 'UIM_QA_ALLOW_DEMO_FIXTURES'):
    require(os.environ.get(key, '') == '', key)

for directory, mode in ((runtime, 0o700), (state, 0o700)):
    require(directory.startswith('/') and '\0' not in directory, 'directory')
    require(os.path.realpath(directory) == directory and os.path.isdir(directory) and not os.path.islink(directory), 'directory identity')
    info = os.lstat(directory)
    require(info.st_uid == os.getuid() and stat.S_IMODE(info.st_mode) == mode, 'directory mode')
    require(not os.path.commonpath([directory, root]) == root, 'never inside the checkout')
require(runtime.startswith('/tmp/opencode/batch-d-qa-'), 'runtime location')

# Head custody: one configured owner UID, never the runner or root. The runner reads only.
require(re.fullmatch(r'[1-9][0-9]{0,9}', head_owner) is not None, 'custody owner uid')
head_owner = int(head_owner)
require(head_owner != os.getuid() and os.getuid() != 0, 'custody owner is the runner')
require(heads.startswith('/') and '\0' not in heads and heads != '/', 'custody directory')
require(os.path.realpath(heads) == heads and not os.path.commonpath([heads, root]) == root, 'custody identity')
path = ''
for part in heads.split('/')[1:]:
    path += '/' + part
    info = os.lstat(path)
    require(stat.S_ISDIR(info.st_mode) and info.st_uid in (0, head_owner), 'custody ancestor owner')
    require(stat.S_IMODE(info.st_mode) & 0o022 == 0 or (info.st_uid == 0 and info.st_mode & stat.S_ISVTX), 'custody ancestor mode')
info = os.lstat(heads)
require(stat.S_ISDIR(info.st_mode) and info.st_uid == head_owner and stat.S_IMODE(info.st_mode) & 0o7022 == 0, 'custody directory owner or mode')
require(not os.access(heads, os.W_OK), 'custody directory writable by the runner')
journal = os.path.join(heads, 'heads.jsonl')
info = os.lstat(journal)
require(stat.S_ISREG(info.st_mode) and info.st_nlink == 1 and info.st_uid == head_owner, 'custody journal owner')
require(stat.S_IMODE(info.st_mode) & 0o7133 == 0 and not os.access(journal, os.W_OK), 'custody journal writable by the runner')

for directory in (state, heads):
    require(not any(directory == p or directory.startswith(p + '/')
                    for p in ('/tmp', '/var/tmp', '/dev/shm', '/run', '/proc', '/sys')), 'volatile custody')

lock_directory = '/tmp/uim-qa-phpunit-locks-%d' % os.getuid()
info = os.lstat(lock_directory)
require(stat.S_ISDIR(info.st_mode) and info.st_uid == os.getuid() and stat.S_IMODE(info.st_mode) == 0o700, 'lock namespace')
held = []

def lock(subject):
    name = hashlib.sha256(('mysql\n127.0.0.1\n3316\n' + subject).encode()).hexdigest() + '.lock'
    path = os.path.join(lock_directory, name)
    fd = os.open(path, os.O_RDWR | os.O_CREAT | os.O_NOFOLLOW, 0o600)
    info = os.fstat(fd)
    require(stat.S_ISREG(info.st_mode) and info.st_uid == os.getuid() and stat.S_IMODE(info.st_mode) == 0o600 and info.st_nlink == 1, 'lock file')
    try:
        fcntl.flock(fd, fcntl.LOCK_EX | fcntl.LOCK_NB)
    except OSError:
        os.close(fd)
        raise ValueError('lock contention')
    probe = os.open(path, os.O_RDONLY)
    try:
        try:
            fcntl.flock(probe, fcntl.LOCK_SH | fcntl.LOCK_NB)
        except OSError:
            pass
        else:
            raise ValueError('lock was not exclusively held')
    finally:
        os.close(probe)
    os.set_inheritable(fd, True)
    held.append(fd)
    return fd

instance = lock('@instance')
case_lock = lock(schema)
environment = dict(os.environ)
environment['UIM_QA_INSTANCE_LOCK_FD'] = str(instance)
environment['UIM_QA_LOCK_FD'] = str(case_lock)
command = ['/usr/bin/php', '-n', '-d', 'auto_prepend_file=', '-d', 'auto_append_file=',
           '-d', 'display_errors=0', os.path.join(root, 'scripts/qa/qa3316-batch-d-run.php'), str(case)]
if attempt:
    command += ['--attempt', str(attempt)]
os.execve('/usr/bin/php', command, environment)
PY
