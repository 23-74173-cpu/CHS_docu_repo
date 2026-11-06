"""Fresh QA readiness components. No credential reader, PDO connector or approval issuer."""
import contextlib
import fcntl
import hashlib
import ipaddress
import os
from pathlib import Path
import re
import stat
import subprocess
import sys
import uuid

sys.dont_write_bytecode = True

MANIFEST = '2ec866c7c991afb5c61fab1f974aeb1bdee176ba4de20ad6556c04304c53f7f4'
FIXED = {
    'operation': 'initialize-non-ledger-baseline', 'host': '127.0.0.1', 'port': '3315',
    'database': 'test_uim_b4a_fresh_20261105', 'username': 'uim_b4a_fresh',
    'container': 'uim-mysql-b4a-fresh-20261105', 'volume': 'uim-mysql-b4a-fresh-20261105-data',
    'network': 'uim-mysql-b4a-fresh-20261105-net',
    'mysql_version': '8.0.45', 'manifest_sha256': MANIFEST,
}
CLAIMS = {'server_uuid', 'account_host', 'source_sha256', 'bootstrap_sha256',
          'approval_reference', 'issued_at', 'expires_at', 'container_id', 'image_id',
          'network_id', 'isolation_attestation_reference'}
DIGEST = re.compile(r'[a-f0-9]{64}\Z')
GRANT_PRIVILEGES = {'SELECT', 'INSERT', 'UPDATE', 'DELETE', 'CREATE', 'ALTER',
                    'DROP', 'INDEX', 'REFERENCES', 'CREATE TEMPORARY TABLES'}
# Laravel strict=true with no modes override, MySqlConnector on MySQL 8.0.45.
SESSION_MODES = {'ONLY_FULL_GROUP_BY', 'STRICT_TRANS_TABLES', 'NO_ZERO_IN_DATE',
                 'NO_ZERO_DATE', 'ERROR_FOR_DIVISION_BY_ZERO', 'NO_ENGINE_SUBSTITUTION'}


class Refused(ValueError):
    def __init__(self):
        super().__init__('Fresh QA readiness refused; authorization or evidence is missing or unsafe.')


def require(condition):
    if not condition:
        raise Refused()


def require_external_authorization():
    # There is no registered external approval verifier/issuer in this revision.
    # Valid-looking claims, environment flags or a matching hash cannot mint authority.
    raise Refused()


def validate_intent(claims, *, now):
    """Validate data shape only; this does NOT authenticate/approve these claims."""
    require(type(claims) is dict and set(claims) == set(FIXED) | CLAIMS)
    require(all(claims.get(key) == value for key, value in FIXED.items()))
    require(type(now) is int)
    require(type(claims['issued_at']) is int and type(claims['expires_at']) is int)
    require(claims['issued_at'] <= now < claims['expires_at'])
    require(0 < claims['expires_at'] - claims['issued_at'] <= 300)
    for key in ['source_sha256', 'bootstrap_sha256', 'container_id', 'network_id']:
        require(isinstance(claims[key], str) and DIGEST.fullmatch(claims[key]) is not None)
    require(isinstance(claims['image_id'], str)
            and re.fullmatch(r'sha256:[a-f0-9]{64}', claims['image_id']) is not None)
    try:
        require(str(uuid.UUID(claims['server_uuid'])) == claims['server_uuid'])
        require(uuid.UUID(claims['server_uuid']).int != 0)
        address = ipaddress.IPv4Address(claims['account_host'])
        require(not address.is_unspecified and not address.is_multicast
                and not address.is_loopback and not address.is_link_local)
    except (ValueError, TypeError, AttributeError):
        raise Refused() from None
    for key in ['approval_reference', 'isolation_attestation_reference']:
        require(isinstance(claims[key], str)
                and re.fullmatch(r'[A-Za-z0-9][A-Za-z0-9_.:-]{0,79}', claims[key]) is not None)


def validate_environment(environment):
    allowed = {'UIM_QA_APPROVED_SOURCE_SHA256', 'UIM_QA_APPROVED_BOOTSTRAP_SHA256',
               'UIM_QA_APPROVED_FRESH_LAUNCHER_SHA256'}
    for key in environment:
        require(not key.startswith(('PHP', 'PYTHON', 'LD_', 'DYLD_', 'DB_', 'DATABASE_')))
        require(key not in {'BASH_ENV', 'ENV', 'GCONV_PATH', 'LOCPATH', 'GLIBC_TUNABLES',
                            'APP_CONFIG_CACHE', 'APP_SERVICES_CACHE', 'APP_PACKAGES_CACHE', 'APP_ROUTES_CACHE'})
        require(not key.startswith('UIM_') or key in allowed)


def validate_isolation(claims, isolation):
    """Compare externally attested metadata, NOT authenticate the attestation.

    A future external verifier must independently authenticate its provenance and bind
    the full intent/approval window before any connection. No SQL proves isolation.
    """
    expected = {
        'attestation_reference': claims['isolation_attestation_reference'],
        'container': claims['container'], 'container_id': claims['container_id'],
        'image': 'mysql:' + claims['mysql_version'], 'image_id': claims['image_id'],
        'volume': claims['volume'], 'network': claims['network'], 'network_id': claims['network_id'],
        'network_internal': True, 'network_members': [claims['container_id']],
        'container_networks': [claims['network_id']], 'running': True,
        'published_ports': {'3306/tcp': [{'HostIp': '127.0.0.1', 'HostPort': '3315'}], '33060/tcp': None},
        'server_uuid': claims['server_uuid'], 'issued_at': claims['issued_at'], 'expires_at': claims['expires_at'],
    }
    require(type(isolation) is dict and set(isolation) == set(expected))
    for key, value in expected.items():
        require(type(isolation[key]) is type(value) and isolation[key] == value)


def validate_observations(claims, observed, *, now, isolation=None):
    """Compare supplied SQL AND external evidence; never collect or authorize either."""
    validate_intent(claims, now=now)
    validate_isolation(claims, isolation)
    require(type(observed) is dict and set(observed) == {
        'database', 'server_uuid', 'version', 'current_user', 'current_role', 'partial_revokes',
        'sql_mode', 'table_count', 'other_application_schema_count', 'grants',
        'event_scheduler', 'local_infile', 'global_time_zone', 'session_time_zone',
        'schema_charset', 'schema_collation', 'routine_count', 'trigger_count', 'event_count'})
    for key, expected in {
        'database': claims['database'], 'server_uuid': claims['server_uuid'],
        'version': claims['mysql_version'], 'current_user': claims['username'] + '@' + claims['account_host'],
        'current_role': 'NONE', 'partial_revokes': 0, 'table_count': 0, 'other_application_schema_count': 0,
        'event_scheduler': 'OFF', 'local_infile': 0,
        'global_time_zone': '+00:00', 'session_time_zone': '+00:00',
        'schema_charset': 'utf8mb4', 'schema_collation': 'utf8mb4_unicode_ci',
        'routine_count': 0, 'trigger_count': 0, 'event_count': 0,
    }.items():
        require(type(observed[key]) is type(expected) and observed[key] == expected)
    require(isinstance(observed['sql_mode'], str))
    modes = observed['sql_mode'].split(',')
    require(len(modes) == len(set(modes)) and set(modes) == SESSION_MODES)
    account = '`' + claims['username'] + '`@`' + claims['account_host'] + '`'
    require(type(observed['grants']) is list and len(observed['grants']) == 2
            and all(isinstance(grant, str) for grant in observed['grants']))
    usage = 'GRANT USAGE ON *.* TO ' + account
    require(observed['grants'].count(usage) == 1)
    grant = next(value for value in observed['grants'] if value != usage)
    scope = claims['database'].replace('_', '\\_')
    suffix = ' ON `' + scope + '`.* TO ' + account
    require(grant.startswith('GRANT ') and grant.endswith(suffix))
    privileges = grant[len('GRANT '):-len(suffix)].split(', ')
    require(len(privileges) == len(set(privileges)) and set(privileges) == GRANT_PRIVILEGES)


def lock_filename():
    identity = '\n'.join(('mysql', FIXED['host'], FIXED['port'], FIXED['database']))
    return hashlib.sha256(identity.encode('ascii')).hexdigest() + '.lock'


@contextlib.contextmanager
def exclusive_lock(directory):
    """Use an already verified private lock directory; never unlink the shared inode.

    Future live integration must pass /tmp/uim-qa-phpunit-locks-<uid> after no-follow
    ancestor checks and authorization. CLI cannot acquire this lock in this revision.
    Tests pass only fresh /tmp/opencode fixture directories, never the live namespace.
    """
    parent = None
    fd = None
    try:
        directory = Path(directory)
        require(str(directory).startswith('/') and directory.resolve() == directory)
        parent = os.open(directory, os.O_RDONLY | os.O_DIRECTORY | os.O_NOFOLLOW)
        info = os.fstat(parent)
        require(stat.S_ISDIR(info.st_mode) and info.st_uid == os.getuid() and stat.S_IMODE(info.st_mode) == 0o700)
        fd = os.open(lock_filename(), os.O_RDWR | os.O_CREAT | os.O_NOFOLLOW | os.O_NONBLOCK, 0o600, dir_fd=parent)
        info = os.fstat(fd)
        require(stat.S_ISREG(info.st_mode) and info.st_uid == os.getuid()
                and stat.S_IMODE(info.st_mode) == 0o600 and info.st_nlink == 1)
        fcntl.flock(fd, fcntl.LOCK_EX | fcntl.LOCK_NB)
        yield fd
    except OSError:
        raise Refused() from None
    finally:
        if fd is not None:
            os.close(fd)  # Releases lock even on failure; do not remove its pathname.
        if parent is not None:
            os.close(parent)


def source_check(environment):
    validate_environment(environment)
    expected = {}
    for key in ['UIM_QA_APPROVED_SOURCE_SHA256', 'UIM_QA_APPROVED_BOOTSTRAP_SHA256', 'UIM_QA_APPROVED_FRESH_LAUNCHER_SHA256']:
        value = environment.get(key)
        require(isinstance(value, str) and DIGEST.fullmatch(value) is not None)
        expected[key] = value
    root = Path(__file__).resolve().parents[2]
    bootstrap = root / 'scripts/qa/security-audit-bootstrap.php'
    require(bootstrap.is_file() and not bootstrap.is_symlink() and bootstrap.resolve() == bootstrap)
    require(hashlib.sha256(bootstrap.read_bytes()).hexdigest() == expected['UIM_QA_APPROVED_BOOTSTRAP_SHA256'])
    # Independent pin includes the pre-source-v3 entry code itself. This is still
    # not human approval; trusted launcher/runtime + immutable tree are required.
    digest = hashlib.sha256(b'uim-fresh-launcher-v1\n')
    for relative in ['scripts/qa/fresh-qa-launch.sh', 'scripts/qa/fresh-qa-launcher.py', 'scripts/qa/fresh-qa-source-check.php']:
        path = root / relative
        require(path.is_file() and not path.is_symlink() and path.resolve() == path)
        digest.update(relative.encode('ascii') + b'\0' + hashlib.sha256(path.read_bytes()).hexdigest().encode('ascii') + b'\n')
    require(digest.hexdigest() == expected['UIM_QA_APPROVED_FRESH_LAUNCHER_SHA256'])
    command = ['/usr/bin/php', '-n', '-d', 'auto_prepend_file=', '-d', 'auto_append_file=',
               '-d', 'opcache.enable_cli=0', '-d', 'opcache.jit=0',
               '-d', 'zend.exception_ignore_args=1', '-d', 'display_errors=0']
    for module in ['bcmath', 'curl', 'iconv', 'intl', 'pdo_mysql']:
        command += ['-d', 'extension=/usr/lib/php/modules/' + module + '.so']
    command += [str(root / 'scripts/qa/fresh-qa-source-check.php')]
    subprocess.run(command, cwd=root, env={'PATH': '/usr/bin:/bin', 'LANG': 'C.UTF-8', **expected},
                   stdin=subprocess.DEVNULL, stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL,
                   timeout=60, check=True)


def main(arguments, environment):
    try:
        require(arguments in [['source-check'], ['apply-baseline']])
        if arguments == ['apply-baseline']:
            require_external_authorization()  # Unconditional, before files, locks, credentials or PDO.
        source_check(environment)
        print('Fresh QA source readiness verified; NOT database or execution approval.')
        return 0
    except (Refused, OSError, subprocess.SubprocessError):
        print('Fresh QA launch refused: external authorization/integrity integration is unavailable or unsafe.', file=sys.stderr)
        return 2


if __name__ == '__main__':
    raise SystemExit(main(sys.argv[1:], dict(os.environ)))
