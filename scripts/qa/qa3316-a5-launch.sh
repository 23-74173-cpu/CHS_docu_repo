#!/bin/bash -p
set +x
set -euo pipefail
# Phase 8.10 A-5 launcher. UNARMED: this refusal runs before any argument, environment,
# credential, lock or file is read. No environment value changes it; only the reviewed
# docs/patches/phase8-10-a5-arming.patch does (together with Qa3316A5Baseline::ARMED and the
# bootstrap a5 dispatch).
A5_LAUNCH_ARMED=1
[[ "$A5_LAUNCH_ARMED" == 1 ]] || { builtin printf '%s\n' 'Refusing A-5: the baseline launcher is unarmed pending independent review and owner approval.' >&2; exit 2; }
[[ "$-" == *p* ]] || { builtin printf '%s\n' 'Refusing A-5: invoke /bin/bash -p from a trusted clean OS launcher.' >&2; exit 2; }
PATH=/usr/bin:/bin
export PATH

# Run inside: qa-instance-lock.py acquire exclusive 3316 -- /bin/bash -p scripts/qa/qa3316-a5-launch.sh <mode>
# A-5: baseline (runner, stage-1 grants) first; witness-pre-run (witness only) second, same window.
# A-7: witness-post-run (witness only), after A-6 and the stage-2 REVOKE, then
# witness-post-verify after verify-existing; each in an approved window.
[[ $# == 1 && ( "$1" == baseline || "$1" == witness-pre-run || "$1" == witness-post-run || "$1" == witness-post-verify ) ]] || {
    printf '%s\n' 'Refusing A-5: one explicit mode (baseline, witness-pre-run, witness-post-run or witness-post-verify) is required.' >&2
    exit 2
}
ROOT="$(builtin cd -- "${BASH_SOURCE[0]%/*}/../.." && builtin pwd -P)"
export ROOT

/usr/bin/python3 -I - "$1" <<'PY'
import errno
import fcntl
import hashlib
import json
import os
import re
import stat
import subprocess
import sys
import tempfile
import time
import uuid
from datetime import datetime, timezone
from pathlib import Path


def require(condition):
    if not condition:
        raise ValueError('guard')


# checked() and private_directory() are the reviewed test-security-audit.sh helpers, unchanged.
def checked(fd, mode, directory=False):
    info = os.fstat(fd)
    require((stat.S_ISDIR if directory else stat.S_ISREG)(info.st_mode))
    require(info.st_uid == os.getuid() and stat.S_IMODE(info.st_mode) == mode)
    require(directory or info.st_nlink == 1)
    return info


def private_directory(path):
    require(path.startswith('/') and str(Path(path)) == path)
    parts = Path(path).parts[1:]
    require(parts and all(p not in ('.', '..') for p in parts))
    fd = os.open('/', os.O_RDONLY | os.O_DIRECTORY | os.O_NOFOLLOW)
    for part in parts:
        next_fd = os.open(part, os.O_RDONLY | os.O_DIRECTORY | os.O_NOFOLLOW, dir_fd=fd)
        os.close(fd)
        fd = next_fd
        info = os.fstat(fd)
        require(info.st_uid in (0, os.getuid()))
        require(not (info.st_mode & 0o022) or (info.st_uid == 0 and info.st_mode & stat.S_ISVTX))
    checked(fd, 0o700, directory=True)
    return fd


def read_handoff(selector, name, approved, root):
    """One private 0600 file in a private 0700 directory outside the checkout, digest-pinned."""
    require(not Path(selector).is_relative_to(root))
    directory = private_directory(selector)
    handle = os.open(name, os.O_RDONLY | os.O_NOFOLLOW | os.O_NONBLOCK, dir_fd=directory)
    before = checked(handle, 0o600)
    require(before.st_size <= 65536)
    raw = os.read(handle, 65537)
    require(len(raw) <= 65536 and len(raw) == before.st_size)
    after = checked(handle, 0o600)
    require((before.st_ino, before.st_dev, before.st_mtime_ns, before.st_size) ==
            (after.st_ino, after.st_dev, after.st_mtime_ns, after.st_size))
    require(hashlib.sha256(raw).hexdigest() == approved)
    os.close(handle)
    os.close(directory)
    fields = {}
    for line in raw.decode('utf-8').split('\n'):
        if line == '' or line.startswith('#'):
            continue
        require('\r' not in line and '\0' not in line and '=' in line)
        key, value = line.split('=', 1)
        require(re.fullmatch(r'[A-Z][A-Z0-9_]*', key) is not None and key not in fields)
        fields[key] = value
    return fields


try:
    os.umask(0o077)
    inherited = dict(os.environ)
    require(not any(k.startswith(('PHP', 'PYTHON', 'LD_', 'DYLD_')) or k in
                    ('BASH_ENV', 'ENV', 'GCONV_PATH', 'LOCPATH', 'GLIBC_TUNABLES') for k in inherited))
    mode = sys.argv[1]
    root = Path(inherited['ROOT']).resolve()
    # No approval, test or migration-runner authority, and no inherited connection settings.
    for key in ('UIM_QA_APPROVED_BASELINE_SHA256', 'UIM_QA_ALLOW_TESTS', 'UIM_QA_ALLOW_MIGRATIONS',
                'UIM_QA_ALLOW_SECURITY_AUDIT_NON_RESET', 'DATABASE_URL', 'DB_URL', 'DB_SOCKET',
                'DB_HOST', 'DB_PORT', 'DB_DATABASE', 'DB_USERNAME', 'DB_PASSWORD',
                'UIM_TEST_EXISTING_SCHEMA', 'UIM_QA_ALLOW_UAT_FIXTURES', 'UIM_QA_ALLOW_DEMO_FIXTURES',
                'APP_CONFIG_CACHE', 'APP_SERVICES_CACHE', 'APP_PACKAGES_CACHE', 'APP_ROUTES_CACHE',
                'UIM_QA_LOCK_FD', 'UIM_QA_A5_RUNTIME_DIR', 'UIM_QA_RUN_UUID', 'VIEW_COMPILED_PATH', 'LOG_SINGLE_PATH'):
        require(not inherited.get(key))
    for key in ('UIM_QA_APPROVAL_ID', 'UIM_QA_APPROVAL_EXPIRES_AT', 'UIM_QA_APPROVED_SOURCE_SHA256', 'UIM_QA_A5_EVIDENCE_DIR'):
        require(inherited.get(key))
    require(re.fullmatch(r'[A-Za-z0-9_-]{8,80}', inherited['UIM_QA_APPROVAL_ID']) is not None)
    require(re.fullmatch(r'[a-f0-9]{64}', inherited['UIM_QA_APPROVED_SOURCE_SHA256']) is not None)
    # The approval window is refused here, before any lock check or credential read; PHP rechecks it.
    expires = inherited['UIM_QA_APPROVAL_EXPIRES_AT']
    require(re.fullmatch(r'[0-9]{4}-[0-9]{2}-[0-9]{2}T[0-9]{2}:[0-9]{2}:[0-9]{2}Z', expires) is not None)
    deadline = datetime.strptime(expires, '%Y-%m-%dT%H:%M:%SZ').replace(tzinfo=timezone.utc).timestamp()
    require(time.time() < deadline <= time.time() + 3600)
    evidence = inherited['UIM_QA_A5_EVIDENCE_DIR']
    require(not Path(evidence).is_relative_to(root)
            and not any((evidence + '/').startswith(p) for p in ('/tmp/', '/var/tmp/', '/dev/shm/', '/run/', '/proc/', '/sys/')))
    evidence_fd = private_directory(evidence)
    run_uuid = str(uuid.uuid4())
    if mode != 'baseline':
        # A witness binds to the A-5 run it observes: its run id is the baseline receipt's, never new.
        receipt_fd = os.open('a5-baseline-receipt.json', os.O_RDONLY | os.O_NOFOLLOW | os.O_NONBLOCK, dir_fd=evidence_fd)
        receipt_info = checked(receipt_fd, 0o600)
        require(0 < receipt_info.st_size <= 65536)
        receipt = json.loads(os.read(receipt_fd, 65537).decode('utf-8'))
        os.close(receipt_fd)
        require(isinstance(receipt, dict) and receipt.get('operation') == 'a5-baseline' and receipt.get('outcome') == 'baseline-loaded')
        run_uuid = receipt.get('run_uuid')
        require(isinstance(run_uuid, str) and re.fullmatch(r'[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}', run_uuid) is not None)
    os.close(evidence_fd)

    # The exclusive 3316 instance window must already be held by an inherited descriptor.
    # Verified with the reviewed tool; this launcher never acquires, converts or removes it.
    instance_fd = int(inherited.get('UIM_QA_INSTANCE_LOCK_FD', ''))
    require(instance_fd >= 3)
    subprocess.run(['/usr/bin/python3', '-I', str(root / 'scripts/qa/qa-instance-lock.py'), 'verify', 'exclusive', '3316'],
                   env={'PATH': '/usr/bin:/bin', 'LANG': 'C.UTF-8', 'UIM_QA_INSTANCE_LOCK_FD': str(instance_fd)},
                   pass_fds=(instance_fd,), stdin=subprocess.DEVNULL, stdout=subprocess.DEVNULL,
                   stderr=subprocess.DEVNULL, check=True, timeout=30)

    # Pure source/startup gate BEFORE any credential access (unchanged integrity dispatch).
    subprocess.run(['/bin/bash', '-p', str(root / 'scripts/qa/security-audit-php.sh'), 'integrity'],
                   env={'PATH': '/usr/bin:/bin', 'LANG': 'C.UTF-8',
                        'UIM_QA_ALLOW_SECURITY_AUDIT_NON_RESET': '1',
                        'UIM_QA_APPROVED_SOURCE_SHA256': inherited['UIM_QA_APPROVED_SOURCE_SHA256']},
                   stdin=subprocess.DEVNULL, stdout=subprocess.DEVNULL,
                   stderr=subprocess.DEVNULL, check=True, timeout=60)

    env = {
        'PATH': '/usr/bin:/bin', 'LANG': 'C.UTF-8', 'ROOT': str(root),
        'UIM_QA_APPROVED_SOURCE_SHA256': inherited['UIM_QA_APPROVED_SOURCE_SHA256'],
        'UIM_QA_INSTANCE_LOCK_FD': str(instance_fd), 'UIM_QA_A5_EVIDENCE_DIR': evidence,
    }
    if mode == 'baseline':
        # The A-4 runner handoff, exactly as the Batch A runner reads it; only the runner fields are used.
        fields = read_handoff(inherited['UIM_QA_SECRET_DIR'], 'credentials.env', inherited['UIM_QA_APPROVED_HANDOFF_SHA256'], root)
        require(fields.get('DB_HOST') == '127.0.0.1' and fields.get('DB_PORT') == '3316'
                and fields.get('UIM_QA_PHPUNIT_DB') == 'test_uim_qa3316_audit'
                and fields.get('UIM_QA_PHPUNIT_USERNAME') == 'uim_qa3316_audit'
                and fields.get('UIM_QA_PHPUNIT_PASSWORD'))
        require('UIM_QA_WITNESS_PASSWORD' not in fields)
        env.update({
            'APP_ENV': 'testing', 'APP_DEBUG': 'false', 'DB_CONNECTION': 'mysql', 'DB_HOST': '127.0.0.1', 'DB_PORT': '3316',
            'DB_DATABASE': 'test_uim_qa3316_audit', 'DB_USERNAME': 'uim_qa3316_audit',
            'DB_PASSWORD': fields['UIM_QA_PHPUNIT_PASSWORD'], 'UIM_QA_ALLOW_SECURITY_AUDIT_NON_RESET': '1',
            'APP_MAINTENANCE_DRIVER': 'file', 'BCRYPT_ROUNDS': '4', 'CACHE_STORE': 'array', 'SESSION_DRIVER': 'array',
            'MAIL_MAILER': 'array', 'QUEUE_CONNECTION': 'sync', 'BROADCAST_CONNECTION': 'null', 'PULSE_ENABLED': 'false',
            'TELESCOPE_ENABLED': 'false', 'NIGHTWATCH_ENABLED': 'false', 'UIM_BROWSER_CHECK_ROUTES': 'false', 'LOG_CHANNEL': 'single',
        })
        # The audit schema lock, in the same namespace/hash as test-security-audit.sh. Never removed.
        parent = os.open('/tmp', os.O_RDONLY | os.O_DIRECTORY | os.O_NOFOLLOW)
        info = os.fstat(parent)
        require(info.st_uid == 0 and info.st_mode & stat.S_ISVTX)
        directory = 'uim-qa-phpunit-locks-' + str(os.getuid())
        try:
            os.mkdir(directory, 0o700, dir_fd=parent)
        except FileExistsError:
            pass
        storage = os.open(directory, os.O_RDONLY | os.O_DIRECTORY | os.O_NOFOLLOW, dir_fd=parent)
        checked(storage, 0o700, directory=True)
        filename = hashlib.sha256('\n'.join(('mysql', '127.0.0.1', '3316', 'test_uim_qa3316_audit')).encode('ascii')).hexdigest() + '.lock'
        fd = os.open(filename, os.O_RDWR | os.O_CREAT | os.O_NOFOLLOW | os.O_NONBLOCK, 0o600, dir_fd=storage)
        checked(fd, 0o600)
        fcntl.flock(fd, fcntl.LOCK_EX | fcntl.LOCK_NB)
        contender = os.open(filename, os.O_RDWR | os.O_NOFOLLOW | os.O_NONBLOCK, dir_fd=storage)
        try:
            fcntl.flock(contender, fcntl.LOCK_EX | fcntl.LOCK_NB)
            raise ValueError('lock contention probe unexpectedly succeeded')
        except OSError as error:
            require(error.errno in (errno.EAGAIN, errno.EACCES))
        finally:
            os.close(contender)
        os.set_inheritable(fd, True)
        os.close(storage)
        os.close(parent)
        env['UIM_QA_LOCK_FD'] = str(fd)
    else:
        # The separate witness file (A-4): only the witness identity; no runner secret is read.
        fields = read_handoff(inherited['UIM_QA_WITNESS_SECRET_DIR'], 'witness.env', inherited['UIM_QA_APPROVED_WITNESS_HANDOFF_SHA256'], root)
        require(set(fields) == {'UIM_QA_WITNESS_USERNAME', 'UIM_QA_WITNESS_PASSWORD'})
        require(fields['UIM_QA_WITNESS_USERNAME'] == 'uim_qa3316_audit_ro')
        env.update(fields)
    os.set_inheritable(instance_fd, True)

    runtime_parent = Path('/tmp/opencode')
    require(runtime_parent.is_dir() and not runtime_parent.is_symlink())
    parent_info = runtime_parent.stat()
    require(parent_info.st_uid == os.getuid() and not parent_info.st_mode & 0o022)
    runtime = tempfile.mkdtemp(prefix='a5-baseline-qa-', dir=str(runtime_parent))
    os.chmod(runtime, 0o700)
    env['UIM_QA_A5_RUNTIME_DIR'] = runtime
    if mode == 'baseline':
        for key, name in (('APP_CONFIG_CACHE', 'config.php'), ('APP_SERVICES_CACHE', 'services.php'),
                          ('APP_PACKAGES_CACHE', 'packages.php'), ('APP_ROUTES_CACHE', 'routes.php')):
            env[key] = runtime + '/' + name
        env['VIEW_COMPILED_PATH'] = runtime + '/views'
        env['LOG_SINGLE_PATH'] = runtime + '/application.log'
        for name in ('views', 'storage', 'storage/framework', 'storage/framework/views', 'storage/logs'):
            os.mkdir(runtime + '/' + name, 0o700)
    launch = {'operation': 'a5-baseline', 'mode': mode, 'approval_id': inherited['UIM_QA_APPROVAL_ID'],
              'expires_at': inherited['UIM_QA_APPROVAL_EXPIRES_AT'],
              'source_sha256': inherited['UIM_QA_APPROVED_SOURCE_SHA256'], 'run_uuid': run_uuid}
    launch_fd = os.open(runtime + '/launch.json', os.O_WRONLY | os.O_CREAT | os.O_EXCL | os.O_NOFOLLOW, 0o600)
    os.write(launch_fd, json.dumps(launch).encode('utf-8'))
    os.close(launch_fd)
    os.chdir(root)
    if mode == 'baseline':
        os.execve('/bin/bash', ['/bin/bash', '-p', str(root / 'scripts/qa/security-audit-php.sh'), 'a5', mode], env)
    # The witness never passes the runner wrapper gate (Qa3316AuditWitness::collect() refuses
    # it), so it uses the wrapper's exact pinned PHP options directly (cross-checked offline).
    os.execve('/usr/bin/php', ['/usr/bin/php', '-n',
              '-d', 'auto_prepend_file=', '-d', 'auto_append_file=',
              '-d', 'opcache.enable_cli=0', '-d', 'opcache.jit=0',
              '-d', 'zend.exception_ignore_args=1', '-d', 'display_errors=0',
              '-d', 'extension=/usr/lib/php/modules/bcmath.so',
              '-d', 'extension=/usr/lib/php/modules/curl.so',
              '-d', 'extension=/usr/lib/php/modules/iconv.so',
              '-d', 'extension=/usr/lib/php/modules/intl.so',
              '-d', 'extension=/usr/lib/php/modules/pdo_mysql.so',
              str(root / 'scripts/qa/security-audit-bootstrap.php'), 'a5', mode], env)
except (OSError, ValueError, KeyError, UnicodeError, subprocess.SubprocessError):
    print('Refusing A-5: missing, conflicting or unsafe handoff/approval/lock configuration (details withheld). Evidence and partial state are preserved; owner review.', file=sys.stderr)
    sys.exit(2)
PY
