"""Option B: fixed-target, interactive local QA. Never a strict-launcher fallback."""
import contextlib
from datetime import datetime, timezone
from decimal import Decimal
import fcntl
import hashlib
import json
import os
from pathlib import Path
import re
import stat
import subprocess
import sys
import time
import uuid

sys.dont_write_bytecode = True
ROOT = Path(__file__).resolve().parents[2]
LABEL = 'chs-uim.local-qa'
MARKER = 'option-b-20261106'
TARGET = {
    'host': '127.0.0.1', 'port': '3315', 'database': 'test_uim_local_b4d_20261106',
    'username': 'uim_local_b4d', 'container': 'uim-mysql-local-b4d-20261106',
    'volume': 'uim-mysql-local-b4d-20261106-data', 'network': 'uim-mysql-local-b4d-20261106-net',
    'image': 'mysql:8.0.45',
}
SERVER_OPTIONS = [
    '--default-time-zone=+00:00', '--default-storage-engine=InnoDB',
    '--sql-mode=ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION',
    '--partial-revokes=OFF', '--event-scheduler=OFF', '--local-infile=OFF', '--mysqlx=OFF',
]
OPERATIONS = {'inspect', 'baseline', 'ledger', 'dispose'}
RELAY_UNIT = 'uim-option-b-3315.service'
RELAY_EXE = '/usr/bin/socat1'
RELAY_GROUP = '/user.slice/user-1000.slice/user@1000.service/app.slice/' + RELAY_UNIT
RELAY_ARGV = ['/usr/bin/env', '-i', 'PATH=/usr/bin:/bin', 'LANG=C.UTF-8', '/usr/bin/socat',
              '-T', '10', 'TCP4-LISTEN:3315,bind=127.0.0.1,range=127.0.0.1/32,reuseaddr,fork,max-children=2',
              'TCP4:172.30.90.2:3306,bind=172.30.90.1,connect-timeout=3']
RELAY_PROPERTIES = {
    'Id': RELAY_UNIT, 'LoadState': 'loaded', 'ActiveState': 'active', 'SubState': 'running',
    'Transient': 'yes', 'Type': 'exec', 'ControlGroup': RELAY_GROUP, 'Restart': 'no',
    'RuntimeMaxUSec': '10min', 'TimeoutStopUSec': '5s', 'KillMode': 'control-group',
    'SendSIGKILL': 'yes', 'NoNewPrivileges': 'yes',
    'TasksMax': '8', 'StandardInput': 'null', 'StandardOutput': 'null', 'StandardError': 'null', 'UMask': '0077',
}


class Refused(ValueError):
    def __init__(self):
        super().__init__('Local QA refused: confirmation, identity or isolation is missing or unsafe.')


def require(condition):
    if not condition:
        raise Refused()


def utc_instant(value):
    """Parse offset RFC 3339 timestamps without truncating fractional seconds.

    Leap-second spellings are unsupported and refuse rather than being rounded.
    """
    require(type(value) is str)
    match = re.fullmatch(
        r'([0-9]{4}-[0-9]{2}-[0-9]{2}[Tt][0-9]{2}:[0-5][0-9]:[0-5][0-9])'
        r'(\.[0-9]+)?([Zz]|[+-](?:[01][0-9]|2[0-3]):[0-5][0-9])', value)
    require(match is not None)
    zone = '+00:00' if match[3].upper() == 'Z' else match[3]
    try:
        second = datetime.fromisoformat(match[1].upper() + zone).astimezone(timezone.utc)
    except (ValueError, OverflowError):
        raise Refused() from None
    # Decimal construction/comparison is exact; datetime alone would discard nanos.
    return second, Decimal(match[2] or '0')


def validate_state(state):
    fields = {'purpose', 'container_id', 'image_id', 'network_id', 'server_uuid',
              'volume_created_at', 'account_host', 'password', 'relay'}
    require(type(state) is dict and set(state) == set(TARGET) | fields)
    require(all(state.get(key) == value for key, value in TARGET.items()))
    require(state['purpose'] == 'owner-local-option-b-only' and state['account_host'] == '172.30.90.1')
    for key in ['container_id', 'network_id']:
        require(type(state[key]) is str and re.fullmatch(r'[a-f0-9]{64}', state[key]) is not None)
    require(type(state['image_id']) is str and re.fullmatch(r'sha256:[a-f0-9]{64}', state['image_id']) is not None)
    try:
        require(str(uuid.UUID(state['server_uuid'])) == state['server_uuid'] and uuid.UUID(state['server_uuid']).int != 0)
    except (ValueError, TypeError, AttributeError):
        raise Refused() from None
    utc_instant(state['volume_created_at'])
    require(type(state['password']) is str and re.fullmatch(r'[a-f0-9]{64}', state['password']) is not None
            and len(set(state['password'])) >= 8)
    relay = state['relay']
    require(type(relay) is dict and set(relay) == {'unit', 'invocation_id', 'pid', 'start_ticks',
                                                 'exe_path', 'exe_device', 'exe_inode'})
    require(relay['unit'] == RELAY_UNIT and relay['exe_path'] == RELAY_EXE)
    require(type(relay['invocation_id']) is str and re.fullmatch(r'[a-f0-9]{32}', relay['invocation_id']) is not None
            and relay['invocation_id'] != '0' * 32)
    for field in ['pid', 'start_ticks', 'exe_device', 'exe_inode']:
        require(type(relay[field]) is int and relay[field] > (1 if field == 'pid' else 0))


def validate_environment(environment):
    for key in environment:
        require(not key.startswith(('PHP', 'PYTHON', 'LD_', 'DYLD_', 'DB_', 'DATABASE_', 'DOCKER_', 'UIM_')))
        require(key not in {'BASH_ENV', 'ENV', 'GCONV_PATH', 'LOCPATH', 'GLIBC_TUNABLES',
                            'APP_CONFIG_CACHE', 'APP_SERVICES_CACHE', 'APP_PACKAGES_CACHE', 'APP_ROUTES_CACHE'})


def phrase(operation, state):
    require(operation in OPERATIONS)
    return (f"LOCAL-QA {operation} {state['container']} {state['container_id']} "
            f"{TARGET['host']}:{TARGET['port']}/{TARGET['database']} {TARGET['username']} {TARGET['volume']}")


def validate_confirmation(operation, state, answer, *, terminal):
    validate_state(state)
    require(terminal is True and answer == phrase(operation, state))


def prompt(expected):
    require(all(os.isatty(fd) for fd in (0, 1, 2)))
    with open('/dev/tty', 'r+', encoding='utf-8') as terminal:
        require(terminal.isatty())
        terminal.write('Owner consent only, not external authorization. Newly generated QA-only credentials and no competing writers required.\n'
                       'Type exactly (no flags, pipes or unattended answers):\n' + expected + '\n> ')
        terminal.flush()
        answer = terminal.readline(2048)
        require(answer.endswith('\n'))
        return answer[:-1]


def unique_pairs(pairs):
    result = {}
    for key, value in pairs:
        require(key not in result)
        result[key] = value
    return result


def read_private_json(path):
    try:
        fd = os.open(path, os.O_RDONLY | os.O_NOFOLLOW | os.O_NONBLOCK)
    except OSError:
        raise Refused() from None
    try:
        before = os.fstat(fd)
        require(stat.S_ISREG(before.st_mode) and before.st_uid == os.getuid()
                and stat.S_IMODE(before.st_mode) == 0o600 and before.st_nlink == 1 and 0 < before.st_size <= 16384)
        raw = os.read(fd, 16385)
        after = os.fstat(fd)
        require((before.st_dev, before.st_ino, before.st_size, before.st_mtime_ns, before.st_ctime_ns)
                == (after.st_dev, after.st_ino, after.st_size, after.st_mtime_ns, after.st_ctime_ns))
        require(len(raw) == before.st_size)
        return json.loads(raw, object_pairs_hook=unique_pairs)
    finally:
        os.close(fd)


def read_state(path):
    path = Path(path)
    require(path.is_absolute() and path.resolve() == path and path.name == 'state.json')
    require(not path.is_relative_to(ROOT) and not path.is_relative_to('/tmp') and not path.is_relative_to('/var/tmp'))
    for parent in path.parents:
        info = parent.lstat()
        require(stat.S_ISDIR(info.st_mode) and not stat.S_ISLNK(info.st_mode)
                and info.st_uid in (0, os.getuid()) and info.st_mode & 0o022 == 0)
    require(path.parent.stat().st_uid == os.getuid() and stat.S_IMODE(path.parent.stat().st_mode) == 0o700)
    state = read_private_json(path)
    validate_state(state)
    return state


def validate_container(state, actual, private_directory):
    validate_state(state)
    expected = {
        'id': state['container_id'], 'name': '/' + TARGET['container'], 'image': TARGET['image'],
        'image_id': state['image_id'], 'running': True, 'privileged': False,
        'network_mode': TARGET['network'], 'memory': 805306368, 'swap': 805306368,
        'cpus': 1000000000, 'pids': 256, 'restart': 'no', 'command': ['mysqld', *SERVER_OPTIONS],
    }
    require(type(actual) is dict)
    for key, value in expected.items():
        require(type(actual.get(key)) is type(value) and actual[key] == value)
    require(type(actual.get('labels')) is dict and type(actual.get('networks')) is dict)
    require(actual.get('labels', {}).get(LABEL) == MARKER)
    require(set(actual.get('networks', {})) == {TARGET['network']})
    require(type(actual['networks'][TARGET['network']]) is dict
             and actual['networks'][TARGET['network']].get('NetworkID') == state['network_id'])
    endpoint = actual['networks'][TARGET['network']]
    require(endpoint.get('IPAddress') == '172.30.90.2' and endpoint.get('Gateway') == ''
            and endpoint.get('GlobalIPv6Address') == '')
    # A relay is NOT a native publication. No native/relay fallback is permitted.
    require(actual.get('ports') == {'3306/tcp': None, '33060/tcp': None})
    require(actual.get('configured_ports') == {'3306/tcp': [{'HostIp': '127.0.0.1', 'HostPort': '3315'}]})
    for field in ['dns', 'dns_search', 'dns_options']:
        require(actual.get(field) == [])
    require('extra_hosts' in actual and actual['extra_hosts'] in (None, []))
    mounts = actual.get('mounts')
    require(type(mounts) is list and len(mounts) == 2 and all(type(mount) is dict for mount in mounts))
    data = [mount for mount in mounts if mount.get('Destination') == '/var/lib/mysql']
    secret = [mount for mount in mounts if mount.get('Destination') == '/run/secrets/mysql_root_password']
    require(len(data) == len(secret) == 1)
    require(data[0].get('Type') == 'volume' and data[0].get('Name') == TARGET['volume'] and data[0].get('RW') is True)
    require(secret[0].get('Type') == 'bind' and secret[0].get('RW') is False
            and secret[0].get('Source') == str(Path(private_directory) / 'mysql-root-password'))


def validate_resources(state, volume, network, volume_users):
    validate_state(state)
    require(type(volume) is dict and type(network) is dict
            and type(volume.get('Labels')) is dict and type(network.get('Labels')) is dict
            and type(network.get('Containers')) is dict)
    require(volume.get('Name') == TARGET['volume'] and volume.get('Driver') == 'local'
            and volume.get('Options') in (None, {})
            and utc_instant(volume.get('CreatedAt')) == utc_instant(state['volume_created_at'])
            and volume.get('Labels', {}).get(LABEL) == MARKER)
    require(network.get('Id') == state['network_id'] and network.get('Name') == TARGET['network']
             and network.get('Internal') is True and network.get('Driver') == 'bridge'
            and network.get('EnableIPv6') is False and network.get('Options') == {}
            and network.get('IPAM', {}).get('Config') == [{'Subnet': '172.30.90.0/28', 'Gateway': '172.30.90.1'}]
            and network.get('Labels', {}).get(LABEL) == MARKER
            and set(network.get('Containers', {})) == {state['container_id']})
    require(volume_users == [state['container_id']])  # Includes stopped containers.


def validate_relay(state, actual, *, minimum_remaining_us=330_000_000):
    """Closed observation contract. Never opens a connection or starts a service."""
    validate_state(state)
    require(type(actual) is dict)
    pin, unit, process = state['relay'], actual['unit'], actual['process']
    require(type(unit) is dict and type(process) is dict)
    require(all(type(unit.get(key)) is str and unit[key] == value for key, value in RELAY_PROPERTIES.items()))
    require(unit.get('MainPID') == str(pin['pid']) and unit.get('InvocationID') == pin['invocation_id'])
    command = unit.get('ExecStart')
    require(type(command) is str and command.startswith('{ path=/usr/bin/env ; argv[]=')
            and command.count('{') == command.count('}') == 1)
    match = re.search(r'argv\[\]=(.*?) ; ignore_errors=no ;', command)
    require(match is not None and match[1] == ' '.join(RELAY_ARGV))
    start = unit.get('ExecMainStartTimestampMonotonic')
    require(type(start) is str and re.fullmatch(r'[1-9][0-9]*', start) is not None)
    now = actual.get('now_us')
    require(type(now) is int and int(start) <= now
            and int(start) + 600_000_000 - now > minimum_remaining_us)
    require(actual.get('installed') == {'path': pin['exe_path'], 'device': pin['exe_device'], 'inode': pin['exe_inode']})
    expected = {'pid': pin['pid'], 'uids': [1000] * 4, 'start_ticks': pin['start_ticks'],
                'exe_path': pin['exe_path'], 'exe_device': pin['exe_device'], 'exe_inode': pin['exe_inode'],
                'argv': RELAY_ARGV[4:], 'cgroup': RELAY_GROUP}
    require(process == expected and actual.get('cgroup_pids') == [pin['pid']])
    text = actual.get('listeners')
    require(type(text) is str and len(text.splitlines()) == 1)
    listener = re.fullmatch(r'LISTEN\s+[0-9]+\s+[0-9]+\s+127\.0\.0\.1:3315\s+0\.0\.0\.0:\*\s+'
                            r'users:\(\("socat(?:1)?",pid=([0-9]+),fd=([0-9]+)\)\)\s*', text)
    require(listener is not None and int(listener[1]) == pin['pid'] and int(listener[2]) >= 0)


def installed_relay():
    """Metadata only; never read/hash executable bytes or any credential."""
    launcher, canonical = Path('/usr/bin/socat'), Path(RELAY_EXE)
    require(launcher.resolve(strict=True) == canonical)
    for path in {launcher, canonical, *launcher.parents, *canonical.parents}:
        info = path.lstat()
        require(info.st_uid == 0 and (stat.S_ISLNK(info.st_mode) or info.st_mode & 0o022 == 0))
    fd = os.open(canonical, os.O_RDONLY | os.O_NOFOLLOW | os.O_NONBLOCK)
    try:
        info = os.fstat(fd)
        require(stat.S_ISREG(info.st_mode) and info.st_uid == 0 and info.st_mode & 0o6022 == 0
                and info.st_mode & 0o111 != 0)
        require((info.st_dev, info.st_ino) == (canonical.stat().st_dev, canonical.stat().st_ino))
        return {'path': str(canonical), 'device': info.st_dev, 'inode': info.st_ino}
    finally:
        os.close(fd)


def relay_process(pid):
    require(type(pid) is int and pid > 1)
    path = Path('/proc') / str(pid)
    require(path.stat().st_uid == 1000)
    uids = next(line for line in (path / 'status').read_text().splitlines() if line.startswith('Uid:'))
    cgroup = (path / 'cgroup').read_text().splitlines()
    require(cgroup == ['0::' + RELAY_GROUP])
    info = (path / 'exe').stat()
    raw = (path / 'cmdline').read_bytes()
    require(len(raw) <= 4096 and raw.endswith(b'\0'))
    return {'pid': pid, 'uids': [int(value) for value in uids.split()[1:]],
            'start_ticks': int((path / 'stat').read_text().rsplit(')', 1)[1].split()[19]),
            'exe_path': str((path / 'exe').resolve(strict=True)), 'exe_device': info.st_dev, 'exe_inode': info.st_ino,
            'argv': raw[:-1].decode().split('\0'), 'cgroup': RELAY_GROUP}


def relay_unit():
    properties = [*RELAY_PROPERTIES, 'MainPID', 'InvocationID', 'ExecStart', 'ExecMainStartTimestampMonotonic']
    output = run(['/usr/bin/env', '-i', 'PATH=/usr/bin:/bin', 'XDG_RUNTIME_DIR=/run/user/1000',
                  '/usr/bin/systemctl', '--user', 'show', RELAY_UNIT, '--property=' + ','.join(properties)], timeout=10)
    pairs = [line.split('=', 1) for line in output.decode().splitlines()]
    require(all(len(pair) == 2 for pair in pairs))
    result = unique_pairs(pairs)
    require(set(result) == set(properties))
    return result


def inspect_relay(state, *, minimum_remaining_us=330_000_000):
    validate_state(state)
    require(os.getuid() == 1000)
    unit, installed = relay_unit(), installed_relay()
    process = relay_process(state['relay']['pid'])
    text = run(['/usr/bin/ss', '-H', '-ltnp', 'sport = :3315'], timeout=10).decode()
    pids = [int(value) for value in (Path('/sys/fs/cgroup' + RELAY_GROUP) / 'cgroup.procs').read_text().split()]
    validate_relay(state, {'unit': unit, 'installed': installed, 'process': process,
                           'now_us': time.monotonic_ns() // 1000, 'listeners': text, 'cgroup_pids': pids},
                   minimum_remaining_us=minimum_remaining_us)
    # Detect replacement/exit while collecting the listener; no refresh of private pins.
    require(relay_unit() == unit and installed_relay() == installed and relay_process(process['pid']) == process)


def run(command, *, input=None, pass_fds=(), terminal_stderr=False, timeout=300):
    result = subprocess.run(command, input=input, stdout=subprocess.PIPE,
                            stderr=None if terminal_stderr else subprocess.PIPE, check=True, timeout=timeout,
                            env={'PATH': '/usr/bin:/bin', 'LANG': 'C.UTF-8'}, cwd=ROOT, pass_fds=pass_fds)
    require(len(result.stdout) <= 262144)
    return result.stdout


def docker(arguments):
    # Never honor a remote daemon/context/TLS environment or a shell command string.
    return run(['/usr/bin/docker', '--host', 'unix:///var/run/docker.sock', *arguments])


def inspect_resources(state, private_directory):
    fields = {'id': '.Id', 'name': '.Name', 'image': '.Config.Image', 'image_id': '.Image',
              'running': '.State.Running', 'labels': '.Config.Labels', 'privileged': '.HostConfig.Privileged',
              'network_mode': '.HostConfig.NetworkMode', 'networks': '.NetworkSettings.Networks',
              'ports': '.NetworkSettings.Ports', 'mounts': '.Mounts', 'memory': '.HostConfig.Memory',
              'swap': '.HostConfig.MemorySwap', 'cpus': '.HostConfig.NanoCpus', 'pids': '.HostConfig.PidsLimit',
              'restart': '.HostConfig.RestartPolicy.Name', 'command': '.Config.Cmd',
              'configured_ports': '.HostConfig.PortBindings', 'dns': '.HostConfig.Dns',
              'dns_search': '.HostConfig.DnsSearch', 'dns_options': '.HostConfig.DnsOptions', 'extra_hosts': '.HostConfig.ExtraHosts'}
    template = '{' + ','.join('"' + key + '":{{json ' + value + '}}' for key, value in fields.items()) + '}'
    actual = json.loads(docker(['container', 'inspect', '--format', template, state['container_id']]))
    validate_container(state, actual, private_directory)
    volume = json.loads(docker(['volume', 'inspect', TARGET['volume']]))
    network = json.loads(docker(['network', 'inspect', state['network_id']]))
    users = docker(['ps', '-aq', '--no-trunc', '--filter', 'volume=' + TARGET['volume']]).decode().splitlines()
    require(len(volume) == len(network) == 1)
    validate_resources(state, volume[0], network[0], users)
    inspect_relay(state)


def lock_name():
    return hashlib.sha256(('mysql\n' + TARGET['host'] + '\n' + TARGET['port'] + '\n' + TARGET['database']).encode()).hexdigest() + '.lock'


@contextlib.contextmanager
def exclusive_lock():
    directory = Path('/tmp') / ('uim-qa-phpunit-locks-' + str(os.getuid()))
    directory.mkdir(mode=0o700, exist_ok=True)
    require(directory.resolve() == directory)
    parent = os.open(directory, os.O_RDONLY | os.O_DIRECTORY | os.O_NOFOLLOW)
    fd = None
    try:
        info = os.fstat(parent)
        require(info.st_uid == os.getuid() and stat.S_IMODE(info.st_mode) == 0o700)
        fd = os.open(lock_name(), os.O_RDWR | os.O_CREAT | os.O_NOFOLLOW | os.O_NONBLOCK, 0o600, dir_fd=parent)
        info = os.fstat(fd)
        require(stat.S_ISREG(info.st_mode) and info.st_uid == os.getuid() and stat.S_IMODE(info.st_mode) == 0o600 and info.st_nlink == 1)
        fcntl.flock(fd, fcntl.LOCK_EX | fcntl.LOCK_NB)
        yield fd
    finally:
        if fd is not None:
            os.close(fd)
        os.close(parent)


def disposal_phrase(state):
    return 'DESTROY LOCAL-QA ' + state['container_id'] + ' ' + TARGET['volume'] + ' ' + state['network_id']


def cleanup_commands(state, answer, *, terminal):
    validate_state(state)
    require(terminal is True and answer == disposal_phrase(state))
    return [['stop', '--time=10', state['container_id']], ['rm', state['container_id']],
            ['volume', 'rm', TARGET['volume']], ['network', 'rm', state['network_id']]]


def database(operation, state, fd):
    inspect_relay(state)  # Fresh check before the bounded PHP child (including its TTY prompt).
    command = ['/usr/bin/php', '-n', '-d', 'auto_prepend_file=', '-d', 'auto_append_file=',
               '-d', 'opcache.enable_cli=0', '-d', 'opcache.jit=0', '-d', 'zend.exception_ignore_args=1', '-d', 'display_errors=0']
    for module in ['bcmath', 'curl', 'iconv', 'intl', 'pdo_mysql']:
        command += ['-d', 'extension=/usr/lib/php/modules/' + module + '.so']
    command += [str(ROOT / 'scripts/qa/local-qa-database.php')]
    request = {'operation': operation, 'state': state, 'lock_fd': fd}
    result = json.loads(run(command, input=json.dumps(request).encode(), pass_fds=(fd,), terminal_stderr=True))
    require(result == {'local_qa': operation, 'verified': True})
    inspect_relay(state, minimum_remaining_us=0)  # Loss is ambiguous; never retry or roll back blindly.


def main(arguments):
    try:
        require(len(arguments) == 2 and arguments[0] in OPERATIONS)
        require(all(os.isatty(fd) for fd in (0, 1, 2)))
        validate_environment(dict(os.environ))
        operation, filename = arguments
        state = read_state(filename)
        validate_confirmation(operation, state, prompt(phrase(operation, state)), terminal=True)
        with exclusive_lock() as fd:
            inspect_resources(state, str(Path(filename).parent))
            if operation == 'dispose':
                commands = cleanup_commands(state, prompt(disposal_phrase(state)), terminal=True)
                inspect_resources(state, str(Path(filename).parent))
                for command in commands:
                    docker(command)
            else:
                database(operation, state, fd)
        print('Local QA operation finished; inspect acceptance evidence separately. No automatic retry or cleanup.')
        return 0
    except (Refused, OSError, ValueError, TypeError, KeyError, IndexError, StopIteration, subprocess.SubprocessError):
        print('Local QA refused or stopped; preserve partial resources. Batch D/portal remain unarmed. Do not replay blindly.', file=sys.stderr)
        return 2


if __name__ == '__main__':
    raise SystemExit(main(sys.argv[1:]))
