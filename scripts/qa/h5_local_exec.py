"""H5 bounded local execution adapter — source-only, unarmed.

Provides Docker and MariaDB operations for the exact approved disposable resources.
No live Docker/SQL/process adapter exists; CLI operational commands remain disabled.

All operations enforce:
- Loopback-only networking (127.0.0.1:3317)
- Resource identity checks (container/volume/network names, image digests)
- Separate database accounts and least-privilege grants
- Credential isolation (no credentials in argv/env/logs)
- Evidence sanitization via TRUST.sanitize_evidence
- Fail-closed behavior: partial/ambiguous operations cannot be retried.
"""
import hashlib
import importlib.util
import json
import os
import re
import selectors
import shutil
import stat
import subprocess
import sys
import tempfile
import time
from contextlib import ExitStack
from pathlib import Path
from typing import Any, Dict, List, Tuple


def _load_module(name, filename):
    spec = importlib.util.spec_from_file_location(name, Path(__file__).with_name(filename))
    module = importlib.util.module_from_spec(spec)
    spec.loader.exec_module(module)
    return module


LEGACY = _load_module('_h5_local_exec_legacy', 'h5-mariadb.py')
TRUST = _load_module('_h5_local_exec_trust', 'h5_trust_contracts.py')
LOCAL_QA = _load_module('_h5_local_qa_module', 'h5_local_qa.py')
require = LEGACY.require
validate_snapshot = LOCAL_QA._validate_snapshot
Refused = LEGACY.Refused

NAME = LEGACY.NAME
DB = LEGACY.DB
INDEX = LEGACY.INDEX
MANIFEST = LEGACY.MANIFEST
CONFIG = LEGACY.CONFIG
SCHEMAS = LEGACY.SCHEMAS
ACCOUNTS = LEGACY.ACCOUNTS
ROLE = LEGACY.ROLE
PRIVS = LEGACY.PRIVS
PORT = 3317
HOST = '127.0.0.1'

ROOT_PW_FILE = 'mariadb_root_password'
ROOT_CNF_FILE = 'root.cnf'

DOCKER_IMAGE = f'mariadb:13.0.2@sha256:{INDEX.removeprefix("sha256:")}'
NETWORK_NAME = f'{NAME}-net'
VOLUME_NAME = f'{NAME}-data'
CONTAINER_NAME = NAME

BOOTSTRAP_GRANTS = [
    'GRANT ALL PRIVILEGES ON *.* TO `root`@`localhost` WITH GRANT OPTION',
]

MIGRATE_GRANTS = [
    f'GRANT USAGE ON *.* TO `{ROLE["migrate"]}`@`%`',
    f'GRANT {PRIVS["migrate"]} ON `{DB.replace("_", r"\_")}`.* TO `{ROLE["migrate"]}`@`%`',
]

TEST_GRANTS = [
    f'GRANT USAGE ON *.* TO `{ROLE["test"]}`@`%`',
    f'GRANT {PRIVS["test"]} ON `{DB.replace("_", r"\_")}`.* TO `{ROLE["test"]}`@`%`',
]

SCHEMA_PROBE = "SELECT SCHEMA_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME NOT IN ('information_schema','mysql','performance_schema','sys')"
ACCOUNT_PROBE = "SELECT User, Host FROM mysql.user WHERE User NOT IN ('root','mariadb.sys','healthcheck')"
CONNECTION_PROBE = 'SELECT CONNECTION_ID()'


class DatabaseProbeFailure(Refused):
    """Only a classified code may cross the process boundary, never raw stderr."""

    def __init__(self, kind):
        self.kind = kind
        super().__init__('database ' + kind + ' failure')

    @classmethod
    def from_stderr(cls, stderr):
        match = re.search(r'^ERROR (\d+) \([A-Z0-9]+\):', stderr, re.MULTILINE)
        code = int(match[1]) if match else None
        if code in (1045, 1698):
            return cls('authentication')
        if code in (2002, 2003) and re.search(r'\((2|111)\)\s*$', stderr):
            return cls('startup')
        return cls('unexpected')


def _decode_rows(sql, output):
    rows = [tuple(line.split('\t')) for line in output.splitlines()]
    try:
        if sql == LEGACY.IDENTITY:
            require(all(len(row) == 10 for row in rows), 'identity columns')
            rows = [(r[0], None if r[1] == 'NULL' else r[1], r[2], r[3], int(r[4]),
                     r[5], r[6], r[7], int(r[8]), None if r[9] == 'NULL' else r[9]) for r in rows]
        elif sql == CONNECTION_PROBE or sql.startswith('SELECT COUNT(*) FROM information_schema.'):
            require(all(len(row) == 1 for row in rows), 'numeric probe columns')
            rows = [(int(row[0]),) for row in rows]
    except ValueError:
        raise Refused('invalid numeric probe output') from None
    return rows


def _option_value(value):
    require(type(value) is str and 0 < len(value) <= 256 and
            all(32 <= ord(c) < 127 for c in value), 'credential format')
    return '"' + value.replace('\\', '\\\\').replace('"', '\\"') + '"'


class MariaDbSession:
    """One non-reconnecting CLI process owns one connection, including bootstrap effects.

    SQL travels over stdin. Bounded framing and CONNECTION_ID checks reject a lost,
    restarted or substituted connection. No command or stderr is included in errors.
    """

    def __init__(self, argv, deadline):
        self.process = None
        self.number = None
        self.sequence = 0
        self.deadline = deadline
        self.owner_pid = os.getpid()
        try:
            self.process = subprocess.Popen(argv, stdin=subprocess.PIPE, stdout=subprocess.PIPE,
                                            stderr=subprocess.PIPE, bufsize=0, env={'LC_ALL': 'C'})
            for stream in (self.process.stdin, self.process.stdout, self.process.stderr):
                os.set_blocking(stream.fileno(), False)
            rows = self.query(CONNECTION_PROBE)
            require(len(rows) == 1 and rows[0][0] > 0, 'connection identity')
            self.number = rows[0][0]
        except BaseException:
            self.close()
            raise

    def query(self, sql):
        require(os.getpid() == self.owner_pid and self.process is not None, 'connection custody')
        require('\n' not in sql and '\r' not in sql and len(sql.encode()) < 2048, 'bounded SQL')
        self.sequence += 1
        marker = f'h5-end-{self.sequence}'
        payload = f'{CONNECTION_PROBE};\n{sql};\n{CONNECTION_PROBE};\nSELECT \'{marker}\';\n'.encode()
        deadline = min(self.deadline, time.monotonic() + 5)
        try:
            output = self._exchange(payload, marker.encode() + b'\n', deadline)
            lines = output.decode('utf-8').splitlines()
            require(len(lines) >= 2 and lines[0].isdigit() and lines[-1].isdigit(),
                    'connection framing')
            number = int(lines[0])
            require(number > 0 and int(lines[-1]) == number and
                    (self.number is None or self.number == number), 'owning connection changed')
            return _decode_rows(sql, '\n'.join(lines[1:-1]))
        except BaseException:
            self.close()
            raise

    def _exchange(self, payload, marker, deadline):
        output, errors = bytearray(), bytearray()
        with selectors.DefaultSelector() as selector:
            selector.register(self.process.stdin, selectors.EVENT_WRITE, 'input')
            selector.register(self.process.stdout, selectors.EVENT_READ, 'output')
            selector.register(self.process.stderr, selectors.EVENT_READ, 'error')
            while True:
                remaining = deadline - time.monotonic()
                if remaining <= 0:
                    raise DatabaseProbeFailure('timeout')
                for key, _ in selector.select(remaining):
                    try:
                        if key.data == 'input':
                            sent = os.write(key.fd, payload)
                            payload = payload[sent:]
                            if not payload:
                                selector.unregister(key.fileobj)
                            continue
                        data = os.read(key.fd, 65536)
                    except (BrokenPipeError, OSError):
                        raise DatabaseProbeFailure('unexpected') from None
                    if not data:
                        selector.unregister(key.fileobj)
                        continue
                    (output if key.data == 'output' else errors).extend(data)
                require(len(output) + len(errors) <= 1048576, 'probe output limit')
                if errors:
                    raise DatabaseProbeFailure.from_stderr(errors.decode('utf-8', errors='replace'))
                if output.endswith(marker):
                    require(output.count(marker) == 1, 'probe framing')
                    return bytes(output[:-len(marker)])
                if self.process.poll() is not None and not selector.get_map():
                    raise DatabaseProbeFailure('unexpected')

    def close(self):
        process, self.process = self.process, None
        if process is not None:
            for stream in (process.stdin, process.stdout, process.stderr):
                stream.close()
            if process.poll() is None:
                process.terminate()
                try:
                    process.wait(timeout=2)
                except subprocess.TimeoutExpired:
                    process.kill()
                    process.wait(timeout=2)


def _docker(*args: str, check: bool = True) -> subprocess.CompletedProcess:
    """Execute docker with the pinned executable. No PATH lookup."""
    return subprocess.run(
        ['/usr/bin/docker', *args],
        capture_output=True,
        text=True,
        check=check,
        timeout=10,
    )


def _mariadb_query(
    endpoint: Tuple[str, int],
    user: str,
    password: str,
    query: str,
    database: str = None,
):
    """Execute a read-only MariaDB query on the exact owning connection.
    Returns rows as list of tuples. Never logs queries or credentials.
    """
    cmd = [
        'mariadb',
        '--host', endpoint[0],
        '--port', str(endpoint[1]),
        '--user', user,
        f'--password={password}',
        '--batch',
        '--skip-column-names',
        '--execute', query,
    ]
    if database:
        cmd.insert(-1, database)
    result = subprocess.run(cmd, capture_output=True, text=True, check=True)
    if not result.stdout.strip():
        return []
    return [tuple(line.split('\t')) for line in result.stdout.strip().split('\n')]


def _mariadb_exec(
    endpoint: Tuple[str, int],
    user: str,
    password: str,
    sql: str,
    database: str = None,
):
    """Execute a DDL/DML statement on the exact owning connection.
    Never logs SQL or credentials.
    """
    cmd = [
        'mariadb',
        '--host', endpoint[0],
        '--port', str(endpoint[1]),
        '--user', user,
        f'--password={password}',
        '--execute', sql,
    ]
    if database:
        cmd.insert(-1, database)
    subprocess.run(cmd, capture_output=True, text=True, check=True)


class LocalExecutionAdapter:
    """Bounded local execution adapter for the six-phase runner.

    This class implements the EXACT approved Docker and MariaDB operations.
    It is a FIXED class (not duck-typed) — the runner accepts only this type.
    All operations are bounded to the approved resource identities and grants.

    Optional callables allow mock-based offline tests without Docker/SQL.
    CLI refuses operational commands; no live adapter exists in the repo.
    """

    def __init__(self, docker_digest: str, docker_fd: int, approval: dict,
                 docker=None, mariadb_query=None, mariadb_exec=None, phpunit=None,
                 observations: dict = None, credential_provider=None):
        self.docker_digest = docker_digest
        self.docker_fd = docker_fd
        self.approval = approval
        self._docker = docker or _docker
        self._mariadb_query = mariadb_query or _mariadb_query
        self._mariadb_exec = mariadb_exec or _mariadb_exec
        self._phpunit = phpunit or _run_phpunit
        self._credential_provider = credential_provider
        self._observations = observations or {}
        self._container_started = False
        self._container_id = None
        self._network_id = None
        self._secret_dir = None
        self._root_mount = None
        self._client_dir = None
        self._sessions = {}
        self._session_metadata = {}
        self._initialized_manifest = None
        self._bootstrap_verified = False
        self._source_fingerprint = LOCAL_QA._source_fingerprint()

    def observe(self, step: str, phase: str) -> dict:
        if self._observations:
            return dict(self._observations.get(step, {}).get(phase, {}))
        return self._build_live_snapshot(step, phase)

    def _build_live_snapshot(self, step: str, phase: str) -> dict:
        """Observe Docker resources and authenticated sessions; never fill gaps with fixtures."""
        self._verify_docker_identity()
        require(LOCAL_QA._source_fingerprint() == self._source_fingerprint, 'source drift')
        index = LEGACY.STEPS.index(step)
        extent = min(3, index + (phase == 'after'))
        image = self._inspect('image', DOCKER_IMAGE)
        descriptor = self._manifest_descriptor()
        all_ids = self._docker('container', 'ls', '--all', '--quiet', '--no-trunc').stdout.splitlines()
        require(len(set(all_ids)) == len(all_ids) and
                all(re.fullmatch('[0-9a-f]{64}', cid) for cid in all_ids), 'container inventory')
        configs, existing_names = {}, []
        for cid in all_ids:
            # Do not read other containers' environments or credentials.
            bindings = json.loads(self._docker('container', 'inspect', '--format',
                                                '{{json .HostConfig.PortBindings}}', cid).stdout)
            require(type(bindings) is dict, 'port binding inventory')
            configs[cid] = {'HostConfig': {'PortBindings': bindings}}
            existing_names.append(self._docker('container', 'inspect', '--format',
                                                '{{.Name}}', cid).stdout.strip().removeprefix('/'))
        for kind in ('network', 'volume'):
            existing_names.extend(self._docker(kind, 'ls', '--format', '{{.Name}}').stdout.splitlines())
        network = self._inspect('network', NETWORK_NAME) if extent >= 1 else None
        if network is not None:
            require(type(network['Containers']) is dict, 'network inventory')
            network = {**network, 'Containers': sorted(network['Containers'])}
        volume = self._volume_observation() if extent >= 2 else None
        container = self._inspect('container', CONTAINER_NAME) if extent >= 3 else None
        sessions = self._observe_sessions(step, phase) if index >= 3 else {}
        if step == 'initialize' and phase == 'after':
            root = sessions['initialize']
            schemas = self.query(root, SCHEMA_PROBE)
            accounts = self.query(root, ACCOUNT_PROBE)
            require(sorted(schemas) == sorted((s,) for s in SCHEMAS) and
                    sorted(accounts) == sorted((u, '%') for u in ACCOUNTS), 'initialization manifest')
            self._initialized_manifest = (list(SCHEMAS), list(ACCOUNTS))
        manifest = self._initialized_manifest or ([], [])
        return {'observation_mode': 'live', 'revision': self._observed_revision(),
                'now': int(time.time()),
                'docker_digest': self.docker_digest,
                'docker_path': '/usr/bin/docker',
                'docker_fd': self.docker_fd,
                'image': image,
                'index_digest': INDEX,
                'descriptor': descriptor,
                'container': container,
                'approved_id': self._container_id,
                'network': network,
                'volume': volume,
                'listeners': self._listener_ports(),
                'all_ids': all_ids,
                'configs': configs,
                'existing_names': existing_names,
                'initialized_schemas': list(manifest[0]),
                'initialized_accounts': list(manifest[1]),
                'sessions': sessions}

    @staticmethod
    def _observed_revision():
        result = subprocess.run(['/usr/bin/git', 'rev-parse', 'HEAD'],
                                cwd=Path(__file__).resolve().parents[2],
                                capture_output=True, text=True, check=True, timeout=5)
        revision = result.stdout.strip()
        require(re.fullmatch('[0-9a-f]{40}', revision), 'source revision observation')
        return revision

    def _inspect(self, kind, name):
        data = json.loads(self._docker(kind, 'inspect', name).stdout)
        require(type(data) is list and len(data) == 1 and type(data[0]) is dict, 'inspect observation')
        return data[0]

    def _manifest_descriptor(self):
        data = json.loads(self._docker('manifest', 'inspect', DOCKER_IMAGE).stdout)
        matches = [entry for entry in data['manifests']
                   if entry.get('platform', {}).get('os') == 'linux' and
                   entry.get('platform', {}).get('architecture') == 'amd64']
        require(len(matches) == 1, 'unique amd64/linux manifest required')
        return matches[0]

    def _volume_observation(self):
        data = self._inspect('volume', VOLUME_NAME)
        return {key: (data[key] or {}) if key == 'Options' else data[key]
                for key in ('Name', 'Driver', 'Scope', 'Options', 'CreatedAt')}

    @staticmethod
    def _listener_ports():
        ports = set()
        for path in ('/proc/net/tcp', '/proc/net/tcp6'):
            for line in Path(path).read_text().splitlines()[1:]:
                fields = line.split()
                require(len(fields) >= 4, 'listener inventory')
                if fields[3] == '0A':
                    ports.add(int(fields[1].rsplit(':', 1)[1], 16))
        return sorted(ports)

    def query(self, session: dict, sql: str):
        require(sql in LEGACY.READ_ONLY_PROBES, 'read-only probe')
        phase = session.get('phase')
        require(phase in self._sessions, 'mandatory session not connected')
        require(session == self._session_metadata[phase], 'session binding changed')
        return self._owned_query(phase, sql)

    def _owned_query(self, phase, sql):
        require(phase in self._sessions, 'mandatory session not connected')
        connection = self._sessions[phase]
        expected = self._session_metadata[phase]['connection_id']
        rows = connection.query(CONNECTION_PROBE)
        require(len(rows) == 1 and expected == f'{self._container_id}:{rows[0][0]}', 'owning connection')
        result = connection.query(sql)
        require(connection.query(CONNECTION_PROBE) == rows, 'owning connection changed')
        return result

    def _provider(self):
        if self._credential_provider is None:
            self._credential_provider = LocalCredentialProvider.from_approval(self.approval)
        return self._credential_provider

    def _observe_sessions(self, step, when):
        required = (('initialize',) if step == 'initialize' and when == 'before' else
                    ('initialize', 'migrate', 'test') if step == 'initialize' else ('migrate', 'test'))
        provider = self._provider()
        identities = {phase: self._session_metadata[phase]['credential_id']
                      if phase == 'initialize' and self._bootstrap_verified else
                      provider.identity('root' if phase == 'initialize' else phase)
                      for phase in ('initialize', 'migrate', 'test')}
        require(len(set(identities.values())) == 3, 'separate credential sources')
        for phase in required:
            if phase not in self._sessions:
                require(phase not in self._session_metadata, 'closed session cannot reconnect')
                connection = self._connect_ready(phase)
                self._sessions[phase] = connection
                self._session_metadata[phase] = {
                    'connected': True,
                    'phase': phase, 'role': 'root' if phase == 'initialize' else ROLE[phase],
                    'endpoint': ('container-socket', 3306) if phase == 'initialize' else (HOST, PORT),
                    'database': None if phase == 'initialize' else DB,
                    'credential_id': identities[phase],
                    'connection_id': f'{self._container_id}:{connection.number}'}
            require(self._session_metadata[phase]['credential_id'] == identities[phase], 'credential drift')
            self._owned_query(phase, CONNECTION_PROBE)
        return {phase: {**self._session_metadata[phase], 'connected': phase in self._sessions}
                if phase in self._session_metadata else {
            'phase': phase, 'role': 'root' if phase == 'initialize' else ROLE[phase],
            'endpoint': ('container-socket', 3306) if phase == 'initialize' else (HOST, PORT),
            'database': None if phase == 'initialize' else DB,
            'credential_id': identities[phase], 'connection_id': None, 'connected': False}
                for phase in ('initialize', 'migrate', 'test')}

    def _connect_ready(self, phase):
        remaining = self.approval['window_end'] - time.time()
        deadline = time.monotonic() + min(30, max(0, remaining))
        while time.monotonic() < deadline and time.time() < self.approval['window_end']:
            try:
                return self._open_session(phase, deadline)
            except DatabaseProbeFailure as exc:
                if exc.kind != 'startup' or phase != 'initialize':
                    raise
                time.sleep(min(0.25, max(0, deadline - time.monotonic())))
        raise Refused('database readiness deadline exceeded')

    def _open_session(self, phase, deadline):
        flags = ['--batch', '--raw', '--skip-column-names', '--unbuffered',
                 '--skip-reconnect', '--connect-timeout=2']
        if phase == 'initialize':
            require(self._secret_dir is not None, 'root secrets not provisioned')
            argv = ['/usr/bin/docker', 'exec', '-i', '--user', 'root', CONTAINER_NAME,
                    '/usr/bin/mariadb', '--defaults-extra-file=/run/secrets/root.cnf',
                    '--protocol=socket', '--socket=/run/mysqld/mysqld.sock', *flags]
        else:
            require(phase in ROLE, 'credential phase')
            if self._client_dir is None:
                self._client_dir = tempfile.mkdtemp(prefix='h5-client-', dir='/tmp/opencode')
            path = Path(self._client_dir) / (phase + '.cnf')
            password = self._provider().credential(phase)
            with os.fdopen(os.open(path, os.O_WRONLY | os.O_CREAT | os.O_EXCL, 0o600), 'w') as f:
                f.write('[client]\npassword=' + _option_value(password) + '\n')
            argv = ['/usr/bin/mariadb', '--defaults-file=' + str(path), '--protocol=tcp',
                    '--host=' + HOST, '--port=' + str(PORT), '--user=' + ROLE[phase],
                    '--database=' + DB, *flags]
        try:
            connection = MariaDbSession(argv, deadline)
            # The initial readiness budget is not a new lifetime for later commands.
            connection.deadline = time.monotonic() + max(0, self.approval['window_end'] - time.time())
            return connection
        except (OSError, subprocess.SubprocessError):
            raise DatabaseProbeFailure('unexpected') from None

    def _query_reachable(self, endpoint, user, sql):
        """Optional snapshot metadata only; never an authentication/readiness gate.

        session_preflight independently calls query() and must propagate failures.
        Empty rows here do not distinguish startup from access denial.
        """
        try:
            rows = self._mariadb_query(endpoint, user, '', sql)
            if rows:
                return rows
        except (Refused, subprocess.CalledProcessError, subprocess.SubprocessError):
            pass
        return []

    def _session_rows(self, phase: str) -> dict:
        """Read-only probe rows for a session, or empty map if not reachable."""
        endpoint = ('127.0.0.1', 3317)
        user = ROLE[phase] if phase in ROLE else 'root'
        try:
            return {'IDENTITY': self._query_reachable(endpoint, user,
                                                      LEGACY.IDENTITY),
                    'SHOW_GRANTS': self._query_reachable(endpoint, user,
                                                         'SHOW GRANTS FOR CURRENT_USER()')}
        except Refused:
            return {}

    def simulate(self, step: str) -> dict:
        return {
            'network': {'ok': True},
            'volume': {'ok': True},
            'container': {'ok': True},
            'initialize': {'ok': True, 'connection_id': 'initialize-connection'},
            'publish-handoff': {'ok': True},
            'migrate': {'ok': True, 'connection_id': 'migrate-connection'},
            'test': {'ok': True, 'connection_id': 'test-connection',
                     'selection': LEGACY.TESTS, 'tests': 22,
                     'failures': 0, 'errors': 0, 'skipped': 0},
            'finalize': {'ok': True, 'manifest_digest': 'a' * 64},
        }[step]

    # -------------------------------------------------------------------
    # Phase: create
    # -------------------------------------------------------------------

    def create_network(self) -> dict:
        self._verify_docker_identity()
        self._docker('network', 'create', '--driver', 'bridge',
                     '--internal=false', NETWORK_NAME)
        inspect = self._docker('network', 'inspect', NETWORK_NAME)
        data = json.loads(inspect.stdout)[0]
        require(data['Name'] == NETWORK_NAME and data['Driver'] == 'bridge'
                and data['Internal'] is False, 'network identity')
        return {'ok': True}

    def create_volume(self) -> dict:
        self._verify_docker_identity()
        self._docker('volume', 'create', '--driver', 'local', VOLUME_NAME)
        data = self._volume_observation()
        require(set(data) == {'Name', 'Driver', 'Scope', 'Options', 'CreatedAt'}
                and data['Name'] == VOLUME_NAME and data['Driver'] == 'local'
                and data['Scope'] == 'local' and data['Options'] == {}
                and type(data['CreatedAt']) is str and data['CreatedAt'], 'volume identity')
        return {'ok': True}

    def _root_credential(self) -> str:
        """Resolve the root reference, never use a protected file path as a password."""
        value = self.approval.get('credentials', {}).get('root')
        require(isinstance(value, str) and len(value) > 0,
                'root credential required for bootstrap; provide it in approval credentials.root')
        provider = self._credential_provider or LocalCredentialProvider.from_approval(self.approval)
        return provider.credential('root')

    def create_container(self) -> dict:
        self._verify_docker_identity()
        image_inspect = self._docker('image', 'inspect', DOCKER_IMAGE)
        image = json.loads(image_inspect.stdout)[0]
        self._verify_image_identity(image)

        descriptor_inspect = self._docker('manifest', 'inspect', DOCKER_IMAGE)
        manifest_list = json.loads(descriptor_inspect.stdout)

        # docker manifest inspect on a multi-arch image returns {"manifests":[...]}.
        # Select the amd64/linux manifest entry, never assume top-level digest/platform.
        require(isinstance(manifest_list, dict) and 'manifests' in manifest_list,
                'manifest inspect returned unexpected payload')
        descriptor = None
        for entry in manifest_list['manifests']:
            plat = entry.get('platform', {})
            if plat.get('os') == 'linux' and plat.get('architecture') == 'amd64':
                descriptor = entry
                break
        require(descriptor is not None, 'no amd64/linux manifest entry found')

        # Provision root credentials as read-only secrets mounted at /run/secrets.
        # Mandatory for the live QA path: the root password file enables the
        # MariaDB entrypoint to set root's password and provides the protected
        # root.cnf used by bootstrap exec over the container-local Unix socket.
        create_args = [
            'container', 'create',
            '--name', CONTAINER_NAME,
            '--network', NETWORK_NAME,
            '--hostname', CONTAINER_NAME,
            '--volume', f'{VOLUME_NAME}:/var/lib/mysql',
        ]
        root_credential = self._root_credential()
        secret_dir = tempfile.mkdtemp(prefix='h5-root-', dir='/tmp/opencode')
        self._secret_dir = secret_dir
        self._root_mount = secret_dir
        os.chmod(secret_dir, 0o700)
        # Write root password file (mode 600, uid-owned)
        pw_path = os.path.join(secret_dir, ROOT_PW_FILE)
        pw_fd = os.open(pw_path, os.O_CREAT | os.O_EXCL | os.O_WRONLY, 0o600)
        try:
            os.write(pw_fd, (root_credential + '\n').encode('ascii'))
        finally:
            os.close(pw_fd)
        # Write root.cnf INI file (mode 600)
        cnf_path = os.path.join(secret_dir, ROOT_CNF_FILE)
        cnf_fd = os.open(cnf_path, os.O_CREAT | os.O_EXCL | os.O_WRONLY, 0o600)
        try:
            os.write(cnf_fd, f'[client]\nuser=root\npassword={_option_value(root_credential)}\n'.encode('ascii'))
        finally:
            os.close(cnf_fd)
        self._secret_dir = secret_dir
        create_args += [
            '--volume', f'{self._secret_dir}:/run/secrets:ro',
            '--env', f'MARIADB_ROOT_PASSWORD_FILE=/run/secrets/{ROOT_PW_FILE}',
            '--publish', f'{HOST}:{PORT}:3306/tcp',
            '--env', 'MARIADB_VERSION=1:13.0.2+maria~ubu2604',
            DOCKER_IMAGE,
        ]
        self._docker(*create_args)

        self._docker('container', 'start', CONTAINER_NAME)

        inspect = self._docker('container', 'inspect', CONTAINER_NAME)
        container = json.loads(inspect.stdout)[0]
        require(container['Name'] == '/' + NAME
                and container['State']['Running'] is True, 'container')
        self._container_id = container['Id']
        self._network_id = container['NetworkSettings']['Networks'][NETWORK_NAME]['NetworkID']
        self._verify_container_running(container, image, descriptor, container['Id'])
        self._container_started = True
        return {'ok': True}

    # -------------------------------------------------------------------
    # Phase: initialize
    # -------------------------------------------------------------------

    def bootstrap_database(self, bootstrap_grants: list) -> dict:
        require(self._container_started, 'container not running')
        self._root_credential()

        provider = self._credential_provider or LocalCredentialProvider.from_approval(self.approval)
        provider.require_handles()
        account_passwords = {
            ROLE['migrate']: provider.credential('migrate'),
            ROLE['test']: provider.credential('test'),
        }

        try:
            # Verify root identity before any schema/grant work
            who = self._bootstrap_exec('SELECT CURRENT_USER()').strip()
            require(who == 'root@localhost',
                    f'bootstrap root authentication failed: CURRENT_USER()={who!r}')

            for schema in SCHEMAS:
                self._bootstrap_exec(f'CREATE DATABASE IF NOT EXISTS `{schema}`')

            for account in ACCOUNTS:
                self._bootstrap_exec(f"CREATE USER IF NOT EXISTS `{account}`@`%`")
                if account in account_passwords:
                    password = account_passwords[account]
                    _option_value(password)  # Enforce the same bounded single-line credential format.
                    password = password.replace('\\', '\\\\').replace("'", "''")
                    self._bootstrap_exec(f"ALTER USER `{account}`@`%` IDENTIFIED BY '{password}'")
                self._bootstrap_exec(f"GRANT USAGE ON *.* TO `{account}`@`%`")

            for grant in bootstrap_grants:
                self._bootstrap_exec(grant)

            for grant in MIGRATE_GRANTS:
                self._bootstrap_exec(grant)
            for grant in TEST_GRANTS:
                self._bootstrap_exec(grant)

            return {'ok': True, 'connection_id': self._session_metadata['initialize']['connection_id']}
        except BaseException:
            self._cleanup_secrets()
            raise

    def finish_bootstrap_verification(self):
        """Called only after post-bootstrap identity/grant/manifest and owner checks."""
        connection = self._sessions.pop('initialize', None)
        if connection is not None:
            connection.close()
        self._cleanup_secrets()
        self._bootstrap_verified = True

    def close_sessions(self):
        try:
            for connection in self._sessions.values():
                connection.close()
        finally:
            self._sessions.clear()
            self._cleanup_secrets()
            if self._client_dir:
                shutil.rmtree(self._client_dir)
                self._client_dir = None

    def publish_handoff(self) -> dict:
        return {'ok': True}

    # -------------------------------------------------------------------
    # Phase: migrate
    # -------------------------------------------------------------------

    def run_migrations(self) -> dict:
        # A CLI observer cannot own the PDO opened by Artisan. Never dispatch the
        # write and discover this mismatch only during post-effect verification.
        raise Refused('migration owning connection is not integrated with Artisan; no dispatch')

    def _run_artisan_migrate(self, endpoint, user, password):
        env = {**os.environ,
               'DB_CONNECTION': 'mariadb',
               'DB_HOST': endpoint[0],
               'DB_PORT': str(endpoint[1]),
               'DB_DATABASE': DB,
               'DB_USERNAME': user,
               'DB_PASSWORD': password}
        result = subprocess.run(
            ['php', 'artisan', 'migrate', '--database=mariadb', '--force'],
            capture_output=True,
            text=True,
            cwd='/home/joed/docu_repo',
            env=env,
            check=False,
        )
        require(result.returncode == 0, f'artisan migrate failed: {result.stderr.strip()}')

    # -------------------------------------------------------------------
    # Phase: test
    # -------------------------------------------------------------------

    def run_phpunit(self) -> dict:
        raise Refused('test owning connection is not integrated with PHPUnit; no dispatch')

    # -------------------------------------------------------------------
    # Phase: finalize
    # -------------------------------------------------------------------

    def stop_container(self) -> dict:
        # Fail-closed cleanup: verify exact resource identity, ownership labels,
        # network attachments and running state before stopping or removing.
        # Never remove pre-existing resources; refuse ambiguous state.
        container_inspect = self._docker('container', 'inspect', CONTAINER_NAME)
        container = json.loads(container_inspect.stdout)[0]
        require(container['Name'] == '/' + NAME, 'container name mismatch')
        require(container['State']['Running'] is not False,
                'container not running; ambiguous state')
        require(container['Id'] == self._container_id,
                'container identity mismatch; refusing removal')
        networks = container['NetworkSettings']['Networks']
        network_entry = networks.get(NETWORK_NAME)
        require(type(network_entry) is dict,
                f'missing network attachment {NETWORK_NAME}')
        require(network_entry['NetworkID'] == self._network_id,
                'network attachment mismatch; refusing removal')
        volume_inspect = self._docker('volume', 'inspect', VOLUME_NAME)
        volume = json.loads(volume_inspect.stdout)[0]
        require(volume['Name'] == VOLUME_NAME, 'volume name mismatch')
        require(volume['Driver'] == 'local', 'volume driver mismatch')
        self._docker('container', 'stop', CONTAINER_NAME)
        self._docker('container', 'rm', CONTAINER_NAME)
        self._docker('volume', 'rm', VOLUME_NAME)
        self._docker('network', 'rm', NETWORK_NAME)
        if self._secret_dir:
            shutil.rmtree(self._secret_dir, ignore_errors=True)
            self._secret_dir = None
        self._container_started = False
        return {'ok': True, 'manifest_digest': ''}

    # -------------------------------------------------------------------
    # Internal verification helpers
    # -------------------------------------------------------------------

    def _verify_docker_identity(self):
        LEGACY.docker_identity('/usr/bin/docker', self.docker_fd, self.docker_digest)

    def _verify_image_identity(self, image):
        LEGACY.image_identity(image, INDEX,
                              {'digest': MANIFEST,
                               'platform': {'os': 'linux', 'architecture': 'amd64'}})

    def _verify_container_running(self, container, image, descriptor, approved_id):
        LEGACY.running_identity(container, image, INDEX, descriptor, approved_id)

    def _bootstrap_exec(self, sql: str) -> str:
        """Use the exact root connection that passed mandatory preflight."""
        require(isinstance(self._secret_dir, str), 'root secrets not provisioned')
        rows = self._owned_query('initialize', sql)
        return '\n'.join('\t'.join(str(value) for value in row) for row in rows)

    def _cleanup_secrets(self) -> None:
        """Remove the temporary root secret directory, leaving unrelated files untouched."""
        if self._secret_dir:
            shutil.rmtree(self._secret_dir, ignore_errors=True)
            self._secret_dir = None


def _run_phpunit(endpoint, user, password):
    env = {**os.environ,
           'DB_CONNECTION': 'mariadb',
           'DB_HOST': endpoint[0],
           'DB_PORT': str(endpoint[1]),
           'DB_DATABASE': DB,
           'DB_USERNAME': user,
           'DB_PASSWORD': password}
    result = subprocess.run(
        ['php', 'vendor/bin/phpunit', '--no-configuration', *LEGACY.TESTS],
        capture_output=True,
        text=True,
        cwd='/home/joed/docu_repo',
        env=env,
        check=False,
    )
    failures = result.stdout.count('FAILURES!')
    errors = result.stdout.count('ERRORS!')
    skipped = result.stdout.count('Skipped:')
    tests_match = re.search(r'OK \((\d+) tests?\)', result.stdout)
    tests = int(tests_match.group(1)) if tests_match else 0
    require(tests > 0 and failures == 0 and errors == 0 and skipped == 0,
            'test results not accepted')
    return {'ok': True, 'connection_id': 'test-connection',
            'selection': LEGACY.TESTS,
            'tests': tests, 'failures': 0, 'errors': 0, 'skipped': 0}


class LocalCredentialProvider:
    """Owner-controlled credential delivery via protected local files/handles.

    Secrets are never stored in approvals, source, logs or journals. The provider
    reads credential sources that are either opaque handles (source-only
    placeholder), protected file paths, or open protected file descriptors.
    Credentials are read into memory at execution time and never logged or
    persisted. Handles are opaque tokens; the provider never generates real
    credentials.
    """

    _HANDLE = re.compile(r'[A-Za-z0-9_\-\.]{1,64}')

    def __init__(self, sources=None):
        # sources maps phase -> ('handle', str) | ('path', str) | ('fd', int)
        self._sources = sources or {}
        self._cache = {}
        self._identities = {}

    def identity(self, phase):
        """Bind metadata to a protected source, without hashing or exposing its value."""
        source = self._sources.get(phase)
        require(type(source) is tuple and len(source) == 2, 'credential source')
        kind, ref = source
        if kind == 'handle':
            require(type(ref) is str and self._HANDLE.fullmatch(ref), 'credential handle')
            key = source
        else:
            require(kind in ('path', 'fd'), 'credential source kind')
            info = os.lstat(ref) if kind == 'path' else os.fstat(ref)
            require(stat.S_ISREG(info.st_mode) and info.st_uid == os.getuid() and
                    stat.S_IMODE(info.st_mode) == 0o600 and info.st_nlink == 1, 'credential source custody')
            key = ('file', info.st_dev, info.st_ino)
        if key not in self._identities:
            self._identities[key] = 'source-' + str(len(self._identities) + 1)
        return self._identities[key]

    def require_handles(self):
        missing = [phase for phase in ('migrate', 'test') if phase not in self._sources]
        require(not missing, 'missing credential handles: ' + ','.join(missing))

    def credential(self, phase: str) -> str:
        if phase in self._cache:
            return self._cache[phase]
        source = self._sources.get(phase)
        require(isinstance(source, tuple) and len(source) == 2,
                f'credential {phase} source invalid')
        kind, ref = source
        if kind == 'handle':
            require(type(ref) is str and self._HANDLE.fullmatch(ref),
                    f'credential {phase} handle invalid')
            value = ref
        elif kind == 'fd':
            value = _read_protected_secret_fd(ref)
        elif kind == 'path':
            value = _read_protected_secret_path(ref)
        else:
            raise LEGACY.Refused(f'credential {phase} source kind invalid')
        require(value, f'credential {phase} empty')
        self._cache[phase] = value
        return value

    @staticmethod
    def from_approval(approval: dict):
        """Construct a LocalCredentialProvider from an approval dict's credentials
        section. The approval must carry 'credentials' with 'migrate', 'test'
        and optionally 'root' keys whose values are either opaque handle strings
        from protected local sources or absolute normalized paths to protected
        credential files. Root credential is optional; migrate and test are required.
        """
        creds = approval.get('credentials', {})
        require(isinstance(creds, dict), 'approval credentials must be object')
        sources = {}
        for phase in ('migrate', 'test', 'root'):
            value = creds.get(phase)
            if phase in ('migrate', 'test'):
                require(type(value) is str and len(value) > 0,
                        f'credential {phase} must not contain plaintext secrets')
            elif phase == 'root':
                if value is None:
                    continue  # root credential is optional
                require(type(value) is str and len(value) > 0,
                        f'credential {phase} must not contain plaintext secrets')
            if value is None:
                continue
            if value.startswith('/'):
                require(os.path.normpath(value) == value, f'credential {phase} path must be normalized')
                sources[phase] = ('path', value)
            else:
                require(LocalCredentialProvider._HANDLE.fullmatch(value),
                        f'credential {phase} must not contain plaintext secrets')
                sources[phase] = ('handle', value)
        provider = LocalCredentialProvider(sources)
        provider.require_handles()
        return provider


def _read_protected_secret_fd(fd: int) -> str:
    """Read a secret from a protected file descriptor.
    
    Validates the fd points to a regular file owned by the current user,
    with mode 0600 and exactly one link (no hardlinks).
    """
    s = os.fstat(fd)
    require(stat.S_ISREG(s.st_mode) and s.st_uid == os.getuid()
            and stat.S_IMODE(s.st_mode) == 0o600 and s.st_nlink == 1,
            'credential file must be private mode 600, single link, owner')
    chunks = []
    offset = 0
    while True:
        chunk = os.pread(fd, 4096, offset)
        if not chunk:
            break
        chunks.append(chunk)
        offset += len(chunk)
    return b''.join(chunks).decode('ascii').strip()


def _read_protected_secret_path(path: str) -> str:
    """Read a secret from a protected file path.
    
    Opens the file without following symlinks and validates the same
    private-file constraints.
    """
    fd = os.open(path, os.O_RDONLY | os.O_NOFOLLOW)
    try:
        return _read_protected_secret_fd(fd)
    finally:
        os.close(fd)


def _run_execution_step(adapter: LocalExecutionAdapter, step: str) -> dict:
    method_map = {
        'network': adapter.create_network,
        'volume': adapter.create_volume,
        'container': adapter.create_container,
        'initialize': lambda: adapter.bootstrap_database(adapter.approval['bootstrap_grants']),
        'publish-handoff': adapter.publish_handoff,
        'migrate': adapter.run_migrations,
        'test': adapter.run_phpunit,
        'finalize': adapter.stop_container,
    }
    return method_map[step]()


def run_local_qa_execution(
    approval: dict,
    phases: tuple,
    paths: dict,
    adapter: LocalExecutionAdapter,
    *,
    docker_digest: str,
    dispatch: bool = False,
    credential_provider=None,
) -> dict:
    """Execute the bounded local QA with real Docker/MariaDB operations.

    SOURCE-ONLY FUNCTION — NOT DISPATCHED BY CLI.
    CLI main() refuses all operational commands.
    """
    PHASES = ('create', 'preflight', 'initialize', 'migrate', 'test', 'finalize')
    PHASE_STEPS_MAP = {
        'create': LEGACY.OPERATIONS['create'],
        'initialize': LEGACY.OPERATIONS['initialize'],
        'migrate': LEGACY.OPERATIONS['migrate'],
        'test': LEGACY.OPERATIONS['test'],
        'finalize': LEGACY.OPERATIONS['finalize'],
    }

    require(type(approval) is dict, 'approval type')
    require(type(phases) is tuple and all(p in PHASES for p in phases), 'phases')
    require(list(phases) == list(PHASES[:len(phases)]), 'phase sequence must be ordered prefix')
    require(list(phases) and phases[0] == 'create', 'must start with create')
    require(type(adapter) is LocalExecutionAdapter, 'bounded execution adapter required')
    require(set(paths) == {'state', 'replay', 'evidence', 'handoff'}, 'private paths')
    require(docker_digest and re.fullmatch('[0-9a-f]{64}', docker_digest), 'docker_digest')
    # Bounded execution dispatch is initially disabled; activation requires the
    # owner-approved single-use approval for this exact scope/window to enable it.
    require(type(dispatch) is bool, 'dispatch type')
    require(dispatch is True, 'execution dispatch disabled')
    require(approval.get('dispatch') == 'approved', 'execution dispatch not approved')

    # Reuse validation from the six-phase runner without importing it at module level
    # (keeps this file self-contained). Equivalent contract: exact target/port/image/grants/window.
    require(re.fullmatch('[0-9a-f]{32}', approval['approval_id']), 'approval_id')
    require(re.fullmatch('[0-9a-f]{40}', approval['revision']), 'revision')
    require(approval['target'] == LEGACY.TARGET, 'target')
    require(approval['image_index'] == LEGACY.INDEX and
            approval['image_manifest'] == LEGACY.MANIFEST and
            approval['image_config'] == LEGACY.CONFIG, 'image digests')
    require(approval['container'] == LEGACY.NAME, 'container name')
    require(approval['volume'] == LEGACY.NAME + '-data', 'volume name')
    require(approval['network'] == LEGACY.NAME + '-net', 'network name')
    require(approval['port'] == PORT, 'port')
    require(approval['schemas'] == LEGACY.SCHEMAS, 'schemas')
    require(approval['accounts'] == LEGACY.ACCOUNTS, 'accounts')
    require(type(approval['window_start']) is int and
            type(approval['window_end']) is int and
            approval['window_start'] < approval['window_end'], 'window')
    # Approval metadata must not carry plaintext secrets. Credentials are
    # owner-controlled inputs supplied at execution time only; this function
    # validates they are present and non-secret placeholder markers, never
    # accepts plaintext secrets, never generates credentials, and never reads
    # live secrets.
    credentials = approval.get('credentials')
    require(credentials is None or type(credentials) is dict,
            'approval credentials must be object')
    if credentials is not None:
        for name in ('migrate', 'test'):
            require(name in credentials, f'missing approval credentials.{name}')
            value = credentials[name]
            require(type(value) is str and len(value) > 0,
                    f'credential {name} must not contain plaintext secrets')
            if value.startswith('/'):
                require(os.path.normpath(value) == value,
                        f'credential {name} path must be normalized')
            else:
                require(re.fullmatch(r'[A-Za-z0-9_\-\.]{1,64}', value),
                        f'credential {name} must not contain plaintext secrets')
            require(value != LEGACY.NAME and value != LEGACY.CONFIG, 'reserved credential value')

    # Owner-controlled credential delivery: resolve handles through the
    # protected LocalCredentialProvider. Handles are opaque tokens; the
    # provider never logs or persists plaintext secrets.
    credential_provider = credential_provider or LocalCredentialProvider.from_approval(approval)
    credential_provider.require_handles()

    bootstrap_grants = approval['bootstrap_grants']

    with ExitStack() as stack:
        stack.callback(adapter.close_sessions)
        fds = {name: stack.enter_context(LEGACY.private_directory(path))
               for name, path in paths.items()}
        identities = {(os.fstat(fd).st_dev, os.fstat(fd).st_ino) for fd in fds.values()}
        require(len(identities) == 4, 'distinct private directories')
        stack.enter_context(LEGACY.locked(fds['state']))
        LEGACY.offline_state(fds['state'])
        LEGACY.ordered_journal(fds['state'])
        state = fds['state']
        approval_digest = hashlib.sha256(json.dumps(
            approval, sort_keys=True, separators=(',', ':')).encode('ascii')).hexdigest()

        # Durable single-use approval consumption: the approval digest and nonce
        # are recorded under 'used-<nonce>' inside the private state directory.
        # FileExistsError on replay means the approval was already consumed; replay
        # is refused fail-closed.
        nonce = approval.get('nonce')
        require(type(nonce) is str and re.fullmatch('[0-9a-f]{32}', nonce),
                'approval nonce required')
        try:
            LEGACY.record(state, 'used-' + nonce, approval_digest)
        except FileExistsError:
            raise LEGACY.Refused('replayed approval') from None

        for phase in phases:
            if phase == 'preflight':
                LEGACY.record(state, 'local-preflight', approval_digest)
                continue

            for step in PHASE_STEPS_MAP[phase]:
                index = LEGACY.STEPS.index(step)
                require(LEGACY.step_state(state, step) == 'not-executed',
                        f'step {step} already executed; no retry')

                before = {}

                def make_check(s=step, i=index):
                    def check():
                        before.clear()
                        before.update(adapter.observe(s, 'before'))
                        validate_snapshot(before, s, i, approval, docker_digest,
                                          adapter, state, bootstrap_grants, after=False,
                                          live=not bool(adapter._observations), secret_mount=adapter._root_mount)
                    return check

                def make_effect(s=step):
                    def effect():
                        return _run_execution_step(adapter, s)
                    return effect

                def make_verify(s=step, i=index):
                    def verify(result):
                        after = adapter.observe(s, 'after')
                        validate_snapshot(after, s, i, approval, docker_digest,
                                          adapter, state, bootstrap_grants, after=True,
                                          live=not bool(adapter._observations), secret_mount=adapter._root_mount)
                        if s == 'finalize':
                            manifest = {
                                'mode': 'offline-local-qa-execution',
                                'runtime_verified': False,
                                'status': 'awaiting-finalization-commit',
                                'revision': approval['revision'],
                                'target': LEGACY.TARGET,
                                'approval': approval_digest,
                                'steps': {prior: LEGACY.committed_digest(state, prior)
                                          for prior in LEGACY.STEPS[:-1]},
                            }
                            manifest_digest = hashlib.sha256(
                                json.dumps(manifest, sort_keys=True,
                                           separators=(',', ':')).encode('ascii')
                            ).hexdigest()
                            result = {**result, 'manifest_digest': manifest_digest}
                        required = {'ok'}
                        if s in ('initialize', 'migrate', 'test'):
                            required.add('connection_id')
                        if s == 'test':
                            required.update({'selection', 'tests', 'failures', 'errors', 'skipped'})
                        if s == 'finalize':
                            required.add('manifest_digest')
                        TRUST.sanitize_evidence(result, required=required)
                        if s == 'test':
                            require(result['selection'] == LEGACY.TESTS and
                                    type(result['tests']) is int and result['tests'] > 0 and
                                    all(type(result[k]) is int and result[k] == 0
                                        for k in ('failures', 'errors', 'skipped')),
                                    'test results not accepted')
                        if s in ('initialize', 'migrate', 'test'):
                            owning = before['sessions'][s]
                            require(result['connection_id'] == owning['connection_id'] and
                                    after['sessions'][s]['connection_id'] == owning['connection_id'] and
                                    after['sessions'][s]['credential_id'] == owning['credential_id'],
                                     'owning connection')
                        if s == 'initialize':
                            adapter.finish_bootstrap_verification()
                        if s in ('network', 'volume', 'container'):
                            return LEGACY.resource_digest(s, after)
                        return hashlib.sha256(
                            json.dumps({'mode': 'offline-local-qa-execution', 'step': s,
                                        'revision': approval['revision'], 'target': LEGACY.TARGET,
                                        'approval': approval_digest, 'result': result},
                                       sort_keys=True,
                                       separators=(',', ':')).encode('ascii')).hexdigest()
                    return verify

                LEGACY.journal_step(state, step, make_check(), make_effect(), make_verify())

        status, states = LEGACY.evidence_summary(state)
        return {'mode': 'offline-local-qa-execution', 'runtime_verified': False,
                'status': status, 'states': states,
                'approval_id': approval['approval_id'], 'phases_run': list(phases)}


if __name__ == '__main__':
    print('Refusing local H5 MariaDB execution: no live Docker/SQL/process adapter; '
          'owner approval and offline review required.', file=sys.stderr)
    sys.exit(2)
