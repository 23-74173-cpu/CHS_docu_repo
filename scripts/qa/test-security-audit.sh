#!/bin/bash -p
set +x
set -euo pipefail
[[ "$-" == *p* ]] || { builtin printf '%s\n' 'Refusing QA: invoke /bin/bash -p from a trusted clean OS launcher.' >&2; exit 2; }
PATH=/usr/bin:/bin
export PATH

# Source installation is not execution approval. Only the two literal modes exist.
[[ $# == 1 && ( "$1" == apply-and-test || "$1" == verify-existing ) ]] || {
    printf '%s\n' 'Refusing audit QA: one explicit approved mode is required.' >&2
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
import uuid
from pathlib import Path


def require(condition):
    if not condition:
        raise ValueError('guard')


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


try:
    os.umask(0o077)
    inherited = dict(os.environ)
    require(not any(k.startswith(('PHP', 'PYTHON', 'LD_', 'DYLD_')) or k in
                    ('BASH_ENV', 'ENV', 'GCONV_PATH', 'LOCPATH', 'GLIBC_TUNABLES') for k in inherited))
    mode = sys.argv[1]
    root = Path(inherited['ROOT']).resolve()
    require(inherited.get('UIM_QA_ALLOW_SECURITY_AUDIT_NON_RESET') == '1')
    require(inherited.get('UIM_QA_ALLOW_TESTS') == '1')
    require(mode != 'apply-and-test' or inherited.get('UIM_QA_ALLOW_MIGRATIONS') == '1')
    for key in ('DATABASE_URL', 'DB_URL', 'DB_SOCKET', 'UIM_TEST_EXISTING_SCHEMA',
                'UIM_QA_ALLOW_UAT_FIXTURES', 'UIM_QA_ALLOW_DEMO_FIXTURES',
                'APP_CONFIG_CACHE', 'APP_SERVICES_CACHE', 'APP_PACKAGES_CACHE', 'APP_ROUTES_CACHE',
                'UIM_QA_LOCK_FD', 'UIM_QA_SECURITY_AUDIT_RUNTIME_DIR', 'UIM_QA_RUN_UUID',
                'VIEW_COMPILED_PATH', 'LOG_SINGLE_PATH'):
        require(not inherited.get(key))

    expected_keys = (
        'UIM_QA_EXPECTED_CONTAINER_ID', 'UIM_QA_EXPECTED_IMAGE', 'UIM_QA_EXPECTED_VOLUME',
        'UIM_QA_EXPECTED_CURRENT_USER', 'UIM_QA_EXPECTED_PORT', 'UIM_QA_EXPECTED_SERVER_UUID',
        'UIM_QA_EXPECTED_MYSQL_VERSION', 'UIM_QA_EXPECTED_PHPUNIT_DB', 'UIM_QA_EXPECTED_PHPUNIT_USERNAME',
        'UIM_QA_APPROVED_HANDOFF_SHA256', 'UIM_QA_APPROVED_BASELINE_SHA256',
        'UIM_QA_APPROVED_MIGRATION_SHA256', 'UIM_QA_APPROVED_SOURCE_SHA256',
        'UIM_QA_APPROVAL_ID', 'UIM_QA_APPROVAL_EXPIRES_AT',
    )
    require(all(inherited.get(k) for k in expected_keys))
    require(inherited.get('UIM_QA_BASELINE_SYNTHETIC_ONLY') == '1')
    require(inherited.get('UIM_QA_NO_COMPETING_WRITERS') == '1')
    for key in [k for k in expected_keys if k.endswith('SHA256')]:
        require(re.fullmatch(r'[a-f0-9]{64}', inherited[key]) is not None)

    # Pure source/startup gate BEFORE handoff access, runtime creation or live checks.
    # The clean child cannot load Composer/Laravel, open PDO or acquire the QA lock.
    subprocess.run(['/bin/bash', '-p', str(root / 'scripts/qa/security-audit-php.sh'), 'integrity'],
                   env={'PATH': '/usr/bin:/bin', 'LANG': 'C.UTF-8',
                        'UIM_QA_ALLOW_SECURITY_AUDIT_NON_RESET': '1',
                        'UIM_QA_APPROVED_SOURCE_SHA256': inherited['UIM_QA_APPROVED_SOURCE_SHA256']},
                   stdin=subprocess.DEVNULL, stdout=subprocess.DEVNULL,
                   stderr=subprocess.DEVNULL, check=True, timeout=60)

    # F2-03: the whole security window holds the instance lock exclusively (qa-instance-lock.py
    # acquire exclusive). This run only verifies the inherited descriptor; it never acquires,
    # converts or removes it. Verified before the handoff is selected or read.
    instance_fd = int(inherited['UIM_QA_INSTANCE_LOCK_FD'])
    subprocess.run(['/usr/bin/python3', '-I', str(root / 'scripts/qa/qa-instance-lock.py'), 'verify', 'exclusive', inherited['UIM_QA_EXPECTED_PORT']],
                   env={'PATH': '/usr/bin:/bin', 'LANG': 'C.UTF-8', 'UIM_QA_INSTANCE_LOCK_FD': str(instance_fd)},
                   pass_fds=(instance_fd,), stdin=subprocess.DEVNULL, stdout=subprocess.DEVNULL,
                   stderr=subprocess.DEVNULL, check=True, timeout=30)

    selector = inherited['UIM_QA_SECRET_DIR']
    require(not Path(selector).is_relative_to(root))
    handoff_dir = private_directory(selector)
    for pending in ('credentials.env.pending', 'provision.sql'):
        try:
            os.stat(pending, dir_fd=handoff_dir, follow_symlinks=False)
            raise ValueError('partial handoff')
        except FileNotFoundError:
            pass
    handoff_fd = os.open('credentials.env', os.O_RDONLY | os.O_NOFOLLOW | os.O_NONBLOCK, dir_fd=handoff_dir)
    before = checked(handoff_fd, 0o600)
    require(before.st_size <= 65536)
    raw = os.read(handoff_fd, 65537)
    require(len(raw) <= 65536 and len(raw) == before.st_size)
    after = checked(handoff_fd, 0o600)
    require((before.st_ino, before.st_dev, before.st_mtime_ns, before.st_size) ==
            (after.st_ino, after.st_dev, after.st_mtime_ns, after.st_size))
    require(hashlib.sha256(raw).hexdigest() == inherited['UIM_QA_APPROVED_HANDOFF_SHA256'])
    os.close(handoff_fd)
    os.close(handoff_dir)

    # Parse data, not shell: no expansion, unquoting, imports of browser secrets or eval.
    fields = {}
    for line in raw.decode('utf-8').split('\n'):
        if line == '' or line.startswith('#'):
            continue
        require('\r' not in line and '\0' not in line and '=' in line)
        key, value = line.split('=', 1)
        require(re.fullmatch(r'[A-Z][A-Z0-9_]*', key) is not None and key not in fields)
        fields[key] = value
    allowed = (
        'APP_ENV', 'DB_CONNECTION', 'DB_HOST', 'DB_PORT', 'UIM_QA_EXPECTED_PORT',
        'UIM_QA_CONTAINER', 'UIM_QA_VOLUME', 'UIM_QA_SERVER_UUID', 'UIM_QA_MYSQL_VERSION',
        'UIM_QA_PHPUNIT_DB', 'UIM_QA_PHPUNIT_USERNAME', 'UIM_QA_PHPUNIT_PASSWORD',
        'UIM_QA_BROWSER_DB', 'UIM_QA_BROWSER_WRITE_DB',
    )
    ignored = ('UIM_QA_BROWSER_USERNAME', 'UIM_QA_BROWSER_WRITE_USERNAME',
               'UIM_QA_BROWSER_PASSWORD', 'UIM_QA_BROWSER_WRITE_PASSWORD')
    require(set(fields).issubset(set(allowed + ignored)))
    require(all(fields.get(k) for k in allowed))
    require(fields['APP_ENV'] == 'testing' and fields['DB_CONNECTION'] == 'mysql' and fields['DB_HOST'] == '127.0.0.1')
    for field, expected in (
        ('DB_PORT', 'UIM_QA_EXPECTED_PORT'), ('UIM_QA_EXPECTED_PORT', 'UIM_QA_EXPECTED_PORT'),
        ('UIM_QA_SERVER_UUID', 'UIM_QA_EXPECTED_SERVER_UUID'),
        ('UIM_QA_MYSQL_VERSION', 'UIM_QA_EXPECTED_MYSQL_VERSION'),
        ('UIM_QA_PHPUNIT_DB', 'UIM_QA_EXPECTED_PHPUNIT_DB'),
        ('UIM_QA_PHPUNIT_USERNAME', 'UIM_QA_EXPECTED_PHPUNIT_USERNAME'),
        ('UIM_QA_VOLUME', 'UIM_QA_EXPECTED_VOLUME'),
    ):
        require(fields[field] == inherited[expected])
    require(re.fullmatch(r'[1-9][0-9]{0,4}', fields['DB_PORT']) is not None)
    require(0 < int(fields['DB_PORT']) <= 65535)
    for key in ('UIM_QA_PHPUNIT_DB', 'UIM_QA_BROWSER_DB', 'UIM_QA_BROWSER_WRITE_DB'):
        require(re.fullmatch(r'test_uim_[a-z0-9_]{1,48}', fields[key]) is not None)
    require(len({fields[k] for k in ('UIM_QA_PHPUNIT_DB', 'UIM_QA_BROWSER_DB', 'UIM_QA_BROWSER_WRITE_DB')}) == 3)
    require(fields['UIM_QA_PHPUNIT_DB'] not in (
        'test_uim_qa_browser', 'test_uim_qa_browser_write',
        'test_uim_workspace_phase1_20261030', 'test_uim_workspace_phase2_20261031',
        'test_uim_qa3316_phpunit', 'test_uim_qa3316_browser', 'test_uim_qa3316_browser_write'))
    require(re.fullmatch(r'[a-z][a-z0-9_]{0,31}', fields['UIM_QA_PHPUNIT_USERNAME']) is not None)
    require(fields['UIM_QA_PHPUNIT_USERNAME'] != 'root')
    require(re.fullmatch(r'uim-mysql-[a-z0-9-]+', fields['UIM_QA_CONTAINER']) is not None)
    require(re.fullmatch(r'8\.0\.[0-9]+', fields['UIM_QA_MYSQL_VERSION']) is not None)
    # The exact version tag, optionally pinned to one owner-approved registry digest. The helper
    # still requires Docker's Config.Image to equal this whole value (validateContainer).
    image_tag = 'mysql:' + fields['UIM_QA_MYSQL_VERSION']
    require(inherited['UIM_QA_EXPECTED_IMAGE'] == image_tag
            or re.fullmatch(re.escape(image_tag) + r'@sha256:[a-f0-9]{64}', inherited['UIM_QA_EXPECTED_IMAGE']) is not None)
    # F2-01: on 3316 only the exact dedicated audit target and pinned instance identity are
    # eligible; on every other port no 3316-family schema or account is. Mirrors
    # SecurityAuditQa::assertInstanceTarget() and Qa3316AuditProfile (cross-checked offline).
    if fields['DB_PORT'] == '3316':
        require(fields['UIM_QA_PHPUNIT_DB'] == 'test_uim_qa3316_audit'
                and fields['UIM_QA_PHPUNIT_USERNAME'] == 'uim_qa3316_audit'
                and inherited['UIM_QA_EXPECTED_CURRENT_USER'] == 'uim_qa3316_audit@%')
        require(fields['UIM_QA_CONTAINER'] == 'uim-mysql-qa-3316-20261111'
                and fields['UIM_QA_SERVER_UUID'] == 'ce0ac410-ddaf-11f1-b0a3-d6b545af897c'
                and fields['UIM_QA_MYSQL_VERSION'] == '8.0.45'
                and inherited['UIM_QA_EXPECTED_IMAGE'] == 'mysql:8.0.45@sha256:4af1f8815716546f5b12410f7621f37f93db8dd11a184706ef59111930b8c2ff')
        require(fields['UIM_QA_BROWSER_DB'] == 'test_uim_qa3316_browser'
                and fields['UIM_QA_BROWSER_WRITE_DB'] == 'test_uim_qa3316_browser_write')
    else:
        require(not fields['UIM_QA_PHPUNIT_DB'].startswith('test_uim_qa3316_')
                and not fields['UIM_QA_PHPUNIT_USERNAME'].startswith('uim_qa3316_'))

    env = {k: fields[k] for k in allowed if k != 'UIM_QA_PHPUNIT_PASSWORD'}
    env.update({k: inherited[k] for k in expected_keys})
    env.update({
        'PATH': '/usr/bin:/bin', 'LANG': 'C.UTF-8', 'ROOT': str(root),
        'DB_DATABASE': fields['UIM_QA_PHPUNIT_DB'], 'DB_USERNAME': fields['UIM_QA_PHPUNIT_USERNAME'],
        'DB_PASSWORD': fields['UIM_QA_PHPUNIT_PASSWORD'],
        'UIM_TEST_DISPOSABLE_DB': fields['UIM_QA_PHPUNIT_DB'],
        'UIM_QA_PORT': fields['DB_PORT'], 'UIM_QA_ROLE': 'phpunit', 'UIM_UNIFIED_QA': '1',
        'UIM_QA_ALLOW_SECURITY_AUDIT_NON_RESET': '1', 'UIM_QA_ALLOW_TESTS': '1',
        'UIM_QA_ALLOW_MIGRATIONS': '1' if mode == 'apply-and-test' else '0',
        'UIM_QA_BASELINE_SYNTHETIC_ONLY': '1', 'UIM_QA_NO_COMPETING_WRITERS': '1',
        'APP_DEBUG': 'false', 'APP_MAINTENANCE_DRIVER': 'file', 'BCRYPT_ROUNDS': '4',
        'CACHE_STORE': 'array', 'SESSION_DRIVER': 'array', 'MAIL_MAILER': 'array',
        'QUEUE_CONNECTION': 'sync', 'BROADCAST_CONNECTION': 'null',
        'PULSE_ENABLED': 'false', 'TELESCOPE_ENABLED': 'false', 'NIGHTWATCH_ENABLED': 'false',
        'UIM_BROWSER_CHECK_ROUTES': 'false', 'LOG_CHANNEL': 'single',
    })
    for key, value in env.items():
        if key in inherited and key not in expected_keys and key not in ('PATH', 'LANG', 'ROOT'):
            require(inherited[key] == value)

    # Exactly the same shared namespace/hash as test-phpunit.sh. Never remove the lock.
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
    identity = '\n'.join(('mysql', '127.0.0.1', env['DB_PORT'], env['DB_DATABASE']))
    filename = hashlib.sha256(identity.encode('ascii')).hexdigest() + '.lock'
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

    runtime_parent = Path('/tmp/opencode')
    require(runtime_parent.is_dir() and not runtime_parent.is_symlink())
    parent_info = runtime_parent.stat()
    require(parent_info.st_uid == os.getuid() and not parent_info.st_mode & 0o022)
    runtime = tempfile.mkdtemp(prefix='security-audit-qa-', dir=str(runtime_parent))
    os.chmod(runtime, 0o700)
    env['UIM_QA_SECURITY_AUDIT_RUNTIME_DIR'] = runtime
    env['UIM_QA_RUN_UUID'] = str(uuid.uuid4())
    env['UIM_QA_LOCK_FD'] = str(fd)
    for key, name in (('APP_CONFIG_CACHE', 'config.php'), ('APP_SERVICES_CACHE', 'services.php'),
                      ('APP_PACKAGES_CACHE', 'packages.php'), ('APP_ROUTES_CACHE', 'routes.php')):
        env[key] = runtime + '/' + name
    env['VIEW_COMPILED_PATH'] = runtime + '/views'
    env['LOG_SINGLE_PATH'] = runtime + '/application.log'
    for name in ('views', 'storage', 'storage/framework', 'storage/framework/views', 'storage/logs'):
        os.mkdir(runtime + '/' + name, 0o700)
    launch = {'mode': mode, 'run_uuid': env['UIM_QA_RUN_UUID'],
              'approval_id': env['UIM_QA_APPROVAL_ID'], 'phase': 'launch'}
    launch_fd = os.open(runtime + '/launch.json', os.O_WRONLY | os.O_CREAT | os.O_EXCL | os.O_NOFOLLOW, 0o600)
    os.write(launch_fd, json.dumps(launch).encode('utf-8'))
    os.close(launch_fd)
    os.chdir(root)
    os.execve('/bin/bash', ['/bin/bash', '-p',
              str(root / 'scripts/qa/security-audit-php.sh'), 'helper', mode], env)
except (OSError, ValueError, KeyError, UnicodeError, subprocess.SubprocessError):
    print('Refusing audit QA: missing, conflicting or unsafe handoff/approval/lock configuration (details withheld).', file=sys.stderr)
    sys.exit(2)
PY
