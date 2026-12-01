"""H5 review contracts. There is intentionally no host/SQL/process execution adapter."""
import fcntl
import hashlib
import json
import os
import re
import stat
import sys
import copy
from contextlib import ExitStack, contextmanager
from pathlib import Path


class Refused(ValueError):
    pass


def require(ok, reason):
    if not ok:
        raise Refused(reason)


NAME = 'uim-h5-mariadb-20261121'
DB = 'test_uim_h5_mariadb_phpunit'
INDEX = 'sha256:54f493ea0d60b621a5bff84e5b20100f8b86b6efa6b79158e04756c5194a5e4d'
MANIFEST = 'sha256:4817c4f8ac0c9141f6fe42337ec256b7a88dc9461e37be725528688066567e9d'
CONFIG = 'sha256:9606a92b7a4a4fb20c177fbb90fd08d7b60b8aa7a25c22107c6fafcc7d430c2f'
TESTS = ['tests/Feature/' + x + 'Test.php' for x in ('SecurityAudit', 'FolderDms', 'PersonalFolder')]
STEPS = ('network', 'volume', 'container', 'initialize', 'publish-handoff', 'migrate', 'test', 'finalize')
TARGET = [NAME, NAME+'-net', NAME+'-data', '127.0.0.1:3317', DB, INDEX, MANIFEST, CONFIG]

# Offline, process-local acknowledgements only. Disk receipts cannot prove that
# their writer observed a successful directory fsync. Never reconstruct this map
# from files: restart/fork adoption requires independent durable recovery custody.
_COMMIT_ACKNOWLEDGEMENTS = {}


def journal_identity(dirfd, step):
    directory = os.fstat(dirfd)
    return os.getpid(), directory.st_dev, directory.st_ino, step


def receipt_identity(fd):
    receipt = os.fstat(fd)
    return (receipt.st_dev, receipt.st_ino, receipt.st_mode, receipt.st_uid,
            receipt.st_nlink, receipt.st_size, receipt.st_mtime_ns, receipt.st_ctime_ns)


def encoded(obj):
    return json.dumps(obj, separators=(',', ':'), sort_keys=True, allow_nan=False).encode('ascii')


def consume(public_key, claims, signature, revision, scope, now, dirfd):
    """Offline verifier contract, not an execution grant.

    Key, integer UTC time, clean source revision and durable replay directory must
    come from independent custody, never from the approval or caller environment.
    Local ownership checks cannot establish that provenance or prevent owner rollback.
    """
    require(public_key is not None, 'no trusted issuer')
    from cryptography.exceptions import InvalidSignature
    try:
        public_key.verify(signature, b'UIM/H5/v1\0' + encoded(claims))
    except InvalidSignature:
        raise Refused('invalid signature') from None
    require(type(claims) is dict and set(claims) ==
            {'nonce','revision','target','scope','start','end'}, 'approval fields')
    require(type(revision) is str and re.fullmatch('[0-9a-f]{40}', revision)
            and revision == claims['revision'], 'source')
    require(claims['target'] == TARGET, 'target')
    require(claims['scope'] == scope and scope in
            ('create', 'initialize', 'migrate', ['test', *TESTS], 'finalize'), 'scope')
    start, end = claims['start'], claims['end']
    require(type(start) is type(end) is type(now) is int
            and start <= now < end <= start+3600, 'window')
    require(type(claims['nonce']) is str and re.fullmatch('[0-9a-f]{32}', claims['nonce']), 'nonce')
    custody = os.fstat(dirfd)
    require(stat.S_ISDIR(custody.st_mode) and custody.st_uid == os.getuid()
            and stat.S_IMODE(custody.st_mode) == 0o700, 'replay directory')
    try:
        record(dirfd, 'used-'+claims['nonce'], hashlib.sha256(encoded(claims)).hexdigest())
    except FileExistsError:
        raise Refused('replayed approval') from None


@contextmanager
def private_directory(path):
    """Walk from / by descriptor. Never create, chmod or follow user-selected ancestors."""
    path = Path(path)
    require(path.is_absolute() and len(path.parts)>1 and '..' not in path.parts, 'path')
    flags = os.O_DIRECTORY | os.O_NOFOLLOW | os.O_RDONLY
    fd = os.open('/', flags)
    try:
        for component in path.parts[1:]:
            child = os.open(component, flags, dir_fd=fd)
            os.close(fd)
            fd = child
            s = os.fstat(fd)
            require(s.st_uid in (0, os.getuid()) and (not s.st_mode & 0o022 or
                    (s.st_uid == 0 and s.st_mode & stat.S_ISVTX)), 'unsafe ancestor')
        require(s.st_uid == os.getuid() and stat.S_IMODE(s.st_mode)==0o700, 'private directory')
        yield fd
    finally:
        os.close(fd)


def private_fd(fd):
    s = os.fstat(fd)
    require(stat.S_ISREG(s.st_mode) and s.st_nlink == 1 and s.st_uid == os.getuid()
            and stat.S_IMODE(s.st_mode) == 0o600, 'private file')


@contextmanager
def locked(dirfd):
    fd = os.open('3317.lock', os.O_RDWR|os.O_CREAT|os.O_NONBLOCK|os.O_NOFOLLOW, 0o600, dir_fd=dirfd)
    try:
        private_fd(fd)
        fcntl.flock(fd, fcntl.LOCK_EX|fcntl.LOCK_NB)
        yield
    finally:
        os.close(fd)


def record(dirfd, name, text):
    require(re.fullmatch('[a-z0-9-]+', name), 'receipt name')
    committed = name in {step+'-committed' for step in STEPS}
    fd = os.open(name, os.O_WRONLY|os.O_CREAT|os.O_EXCL|os.O_NOFOLLOW, 0o600, dir_fd=dirfd)
    with os.fdopen(fd, 'wb') as f:
        f.write((text+'\n').encode('ascii'))
        f.flush()
        os.fsync(fd)
        if committed:
            identity = receipt_identity(fd)
    os.fsync(dirfd)
    if committed:
        # Publish only after BOTH fsync calls return. A visible file, even a
        # complete one, is insufficient when either sync/interruption is uncertain.
        _COMMIT_ACKNOWLEDGEMENTS[journal_identity(dirfd, name.removesuffix('-committed'))] = (
            identity, (text+'\n').encode('ascii'))


def journal_step(dirfd, step, check, effect, verify):
    """One create-only reservation per step, even if the writer dies before the outcome record."""
    require(step in STEPS, 'unknown step')
    for prior in STEPS[:STEPS.index(step)]:
        require(step_state(dirfd, prior) == 'committed', 'prior step not committed')
    record(dirfd, step+'-pending', 'pending')
    try:
        check()
    except BaseException:
        record(dirfd, step+'-failed', 'failed-before-dispatch')
        raise
    try:
        result = effect()
        # Only a verified evidence digest is journalled; never raw DB/command output.
        digest = verify(result)
        require(re.fullmatch('[0-9a-f]{64}', digest), 'missing verified observation')
        record(dirfd, step+'-committed', digest)
    except BaseException:
        _COMMIT_ACKNOWLEDGEMENTS.pop(journal_identity(dirfd, step), None)
        record(dirfd, step+'-recovery', 'recovery-required')
        raise


def step_state(dirfd, step):
    names = set(os.listdir(dirfd))
    if step+'-recovery' in names:
        return 'recovery-required'
    if step+'-failed' in names:
        return 'failed'
    if step+'-committed' in names:
        require(step+'-pending' in names, 'orphan receipt')
        fd = os.open(step+'-committed', os.O_RDONLY|os.O_NONBLOCK|os.O_NOFOLLOW, dir_fd=dirfd)
        with os.fdopen(fd, 'rb') as f:
            private_fd(f.fileno())
            value = f.read(66)
            acknowledged = _COMMIT_ACKNOWLEDGEMENTS.get(journal_identity(dirfd, step))
            if acknowledged != (receipt_identity(f.fileno()), value):
                return 'recovery-required'
            require(re.fullmatch(b'[0-9a-f]{64}\n', value), 'incomplete receipt')
        return 'committed'
    return 'pending' if step+'-pending' in names else 'not-executed'


def evidence_summary(dirfd):
    states = {step: step_state(dirfd, step) for step in STEPS}
    # Even fully populated local journals do not independently attest success.
    if 'pending' in states.values() or 'recovery-required' in states.values():
        status = 'recovery-required'
    elif 'failed' in states.values():
        status = 'failed'
    elif all(state == 'committed' for state in states.values()):
        status = 'executed-awaiting-independent-evidence-verification'
    elif 'committed' in states.values():
        status = 'partial'
    else:
        status = 'preparation'
    return status, states


def pre_create(listeners, all_ids, configs, existing_names):
    require(3317 not in listeners and set(all_ids) == set(configs), 'incomplete or occupied port inventory')
    require(not set(existing_names).intersection(TARGET[:3]), 'resource collision')
    for cid in all_ids:  # includes stopped containers, not just NetworkSettings of live ones
        for bindings in configs[cid]['HostConfig']['PortBindings'].values():
            for binding in bindings or []:
                require(binding['HostPort'] != '3317', 'reserved port')


def running_identity(container, image, index_digest, descriptor, approved_id):
    require(re.fullmatch('[0-9a-f]{64}', approved_id) and container['Id'] == approved_id
            and container['Name'] == '/'+NAME and container['State']['Running'] is True, 'container')
    require(index_digest == INDEX and descriptor['digest'] == MANIFEST and
            descriptor['platform'] == {'os':'linux','architecture':'amd64'}, 'registry platform')
    require(container['Image'] == image['Id'] == CONFIG and image['Os']=='linux' and
            image['Architecture']=='amd64' and [v for v in image['Config']['Env'] if
            v.startswith('MARIADB_VERSION=')] == ['MARIADB_VERSION=1:13.0.2+maria~ubu2604'], 'running image')
    require(set(container['NetworkSettings']['Networks']) == {NAME+'-net'} and
            container['NetworkSettings']['Ports'] == {'3306/tcp':[{'HostIp':'127.0.0.1','HostPort':'3317'}]}, 'network')
    volumes = [(m['Name'],m['Destination']) for m in container['Mounts'] if m['Type']=='volume']
    require(volumes == [(NAME+'-data','/var/lib/mysql')], 'volume')


def docker_identity(path, fd, expected_digest):
    """Check the already-open executable, not a PATH lookup or later pathname reopen."""
    require(path == '/usr/bin/docker' and expected_digest and re.fullmatch('[0-9a-f]{64}', expected_digest), 'no trusted Docker pin')
    s = os.fstat(fd)
    require(stat.S_ISREG(s.st_mode) and s.st_uid == 0 and not s.st_mode & 0o022, 'Docker ownership')
    digest = hashlib.sha256()
    offset = 0
    while chunk := os.pread(fd, 65536, offset):
        digest.update(chunk)
        offset += len(chunk)
    require(digest.hexdigest() == expected_digest, 'Docker substitution')


PRIVS = {'migrate':'ALL PRIVILEGES', 'test':'SELECT, INSERT, UPDATE, DELETE, CREATE TEMPORARY TABLES'}
ROLE = {'migrate':'uim_h5_migrator', 'test':'uim_h5_phpunit'}
IDENTITY = ('SELECT VERSION(), DATABASE(), CURRENT_USER(), @@hostname, @@port, '
            '@@session.default_storage_engine, @@session.sql_mode, @@session.time_zone, '
            '@@session.check_constraint_checks, CURRENT_ROLE()')


def database_preflight(query, phase, hostname, endpoint, *, bootstrap_grants=(), fresh=True):
    """query must be the owning read-only probe on the same authenticated connection."""
    bootstrap = phase == 'initialize'
    require((bootstrap and endpoint == ('container-socket',3306)) or
            (phase in ROLE and endpoint == ('127.0.0.1',3317)), 'database endpoint')
    user = 'root' if bootstrap else ROLE[phase]
    rows = query(IDENTITY)
    require(len(rows)==1, 'identity count')
    version, schema, account, host, port, engine, modes, zone, checks, role = rows[0]
    require(version == '13.0.2-MariaDB-ubu2604' and schema == (None if bootstrap else DB)
            and account == ('root@localhost' if bootstrap else user+'@%')
            and hostname and host == hostname and port == 3306 and engine == 'InnoDB' and
            zone == '+00:00' and checks == 1 and role is None, 'database identity')
    require(set(modes.split(',')) == {'STRICT_TRANS_TABLES','ERROR_FOR_DIVISION_BY_ZERO',
            'NO_ENGINE_SUBSTITUTION','NO_ZERO_DATE','NO_ZERO_IN_DATE','ONLY_FULL_GROUP_BY'}, 'SQL mode')
    if bootstrap:
        # Initial administrative grants must be independently baselined for the pinned image.
        require(bootstrap_grants and sorted(query('SHOW GRANTS FOR CURRENT_USER()')) == sorted(bootstrap_grants), 'bootstrap grants')
        if fresh:
            require(query("SELECT SCHEMA_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME NOT IN ('information_schema','mysql','performance_schema','sys')") == [], 'unexpected existing schema')
            require(query("SELECT User, Host FROM mysql.user WHERE User NOT IN ('root','mariadb.sys','healthcheck')") == [], 'unexpected existing account')
        return user
    target = DB.replace('_', r'\_')
    subject = f'`{user}`@`%`'
    expected = [f'GRANT USAGE ON *.* TO {subject}', f'GRANT {PRIVS[phase]} ON `{target}`.* TO {subject}']
    require(sorted(query('SHOW GRANTS FOR CURRENT_USER()')) == sorted([(g,) for g in expected]), 'effective grants')
    if phase == 'migrate' and fresh:
        for table, column in [('TABLES','TABLE_SCHEMA'),('ROUTINES','ROUTINE_SCHEMA'),('EVENTS','EVENT_SCHEMA')]:
            require(query(f'SELECT COUNT(*) FROM information_schema.{table} WHERE {column}=DATABASE()') == [(0,)], 'schema not empty')
    return user


OPERATIONS = {'create': STEPS[:3], 'initialize': STEPS[3:5],
              'migrate': ('migrate',), 'test': ('test',), 'finalize': ('finalize',)}
SCHEMAS = [DB, 'test_uim_h5_mariadb_browser', 'test_uim_h5_mariadb_browser_write']
ACCOUNTS = ['uim_h5_migrator', 'uim_h5_phpunit', 'uim_h5_browser', 'uim_h5_browser_write']
READ_ONLY_PROBES = {IDENTITY, 'SHOW GRANTS FOR CURRENT_USER()',
    "SELECT SCHEMA_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME NOT IN ('information_schema','mysql','performance_schema','sys')",
    "SELECT User, Host FROM mysql.user WHERE User NOT IN ('root','mariadb.sys','healthcheck')",
    *(f'SELECT COUNT(*) FROM information_schema.{table} WHERE {column}=DATABASE()'
      for table, column in [('TABLES', 'TABLE_SCHEMA'), ('ROUTINES', 'ROUTINE_SCHEMA'), ('EVENTS', 'EVENT_SCHEMA')])}


class OfflineAdapter:
    """Fixed synthetic observations, NOT a live adapter or arbitrary effect callbacks.

    Only rehearsal uses this class. It cannot open a connection, execute a process,
    load credentials, or mutate Docker/SQL. It copies fixture data and logs phases.
    """
    def __init__(self, observations):
        self.observations = copy.deepcopy(observations)
        self.events = []

    def observe(self, step, phase):
        self.events.append(('observe-'+phase, step))
        return copy.deepcopy(self.observations[step][phase])

    def simulate(self, step):
        self.events.append(('simulate', step))
        return copy.deepcopy(self.observations[step]['result'])

    def query(self, session, sql):
        require(sql in READ_ONLY_PROBES and sql in session['rows'], 'read-only probe')
        return copy.deepcopy(session['rows'][sql])


def image_identity(image, index_digest, descriptor):
    require(index_digest == INDEX and descriptor['digest'] == MANIFEST and
            descriptor['platform'] == {'os': 'linux', 'architecture': 'amd64'}, 'registry platform')
    require(image['Id'] == CONFIG and image['Os'] == 'linux' and image['Architecture'] == 'amd64'
            and [v for v in image['Config']['Env'] if v.startswith('MARIADB_VERSION=')]
            == ['MARIADB_VERSION=1:13.0.2+maria~ubu2604'], 'running image')


def resource_digest(step, snapshot):
    """Stable synthetic resource binding; do not hash credential or raw SQL data."""
    if step == 'network':
        evidence = {key: snapshot['network'][key] for key in ('Name', 'Id', 'Driver', 'Internal')}
    elif step == 'volume':
        evidence = snapshot['volume']
    else:
        evidence = {'id': snapshot['container']['Id'], 'image': CONFIG,
                    'network': snapshot['network']['Id'], 'volume': snapshot['volume']}
    return hashlib.sha256(encoded({'step': step, 'revision': snapshot['revision'],
                                  'target': TARGET, 'observation': evidence})).hexdigest()


def committed_digest(dirfd, step):
    require(step_state(dirfd, step) == 'committed', 'prior step not committed')
    fd = os.open(step+'-committed', os.O_RDONLY|os.O_NONBLOCK|os.O_NOFOLLOW, dir_fd=dirfd)
    with os.fdopen(fd, 'rb') as receipt:
        private_fd(receipt.fileno())
        value = receipt.read(66)
        require(re.fullmatch(b'[0-9a-f]{64}\n', value), 'incomplete receipt')
        return value.decode('ascii').strip()


def offline_state(dirfd):
    """Never adopt unlabelled journals, or let simulated receipts impersonate live state."""
    names = set(os.listdir(dirfd))
    if names <= {'3317.lock'}:
        record(dirfd, 'offline-state', 'offline-simulation-only-v1')
    require('offline-state' in set(os.listdir(dirfd)), 'offline state marker missing')
    fd = os.open('offline-state', os.O_RDONLY|os.O_NONBLOCK|os.O_NOFOLLOW, dir_fd=dirfd)
    with os.fdopen(fd, 'rb') as marker:
        private_fd(marker.fileno())
        require(marker.read(64) == b'offline-simulation-only-v1\n', 'offline state marker invalid')


def ordered_journal(dirfd):
    gap = False
    for step in STEPS:
        state = step_state(dirfd, step)
        require(state in ('committed', 'not-executed'), 'journal requires recovery; no retry')
        if state == 'not-executed':
            gap = True
        else:
            require(not gap, 'journal order')


def resource_preflight(snapshot, extent, *, secret_mount=None):
    if extent >= 1:
        network = snapshot['network']
        require(network['Name'] == NAME+'-net' and re.fullmatch('[0-9a-f]{64}', network['Id'])
                and network['Driver'] == 'bridge' and network['Internal'] is False, 'network identity')
        expected = [snapshot['approved_id']] if extent >= 3 else []
        require(network['Containers'] == expected, 'network attachments')
    if extent >= 2:
        volume = snapshot['volume']
        require(set(volume) == {'Name', 'Driver', 'Scope', 'Options', 'CreatedAt'}
                and volume['Name'] == NAME+'-data' and volume['Driver'] == 'local'
                and volume['Scope'] == 'local' and volume['Options'] == {}
                and type(volume['CreatedAt']) is str and volume['CreatedAt'], 'volume identity')
    if extent >= 3:
        running_identity(snapshot['container'], snapshot['image'], snapshot['index_digest'],
                          snapshot['descriptor'], snapshot['approved_id'])
        attachment = snapshot['container']['NetworkSettings']['Networks'][NAME+'-net']
        require(type(attachment) is dict and type(attachment.get('NetworkID')) is str
                and attachment['NetworkID'] == snapshot['network']['Id'], 'attachment network identity')
        mounts = snapshot['container']['Mounts']
        if secret_mount is None:
            require(len(mounts) == 1, 'unexpected mounts')
        else:
            # Local execution additionally requires its own exact read-only root
            # defaults mount. Never hide it from the observation or allow others.
            require(type(secret_mount) is str and secret_mount.startswith('/tmp/opencode/h5-root-')
                    and os.path.normpath(secret_mount) == secret_mount, 'secret mount custody')
            binds = [m for m in mounts if m['Type'] == 'bind']
            require(len(mounts) == 2 and len(binds) == 1 and
                    binds[0]['Source'] == secret_mount and binds[0]['Destination'] == '/run/secrets'
                    and binds[0]['RW'] is False and binds[0]['Propagation'] == 'rprivate',
                    'unexpected mounts')


def session_preflight(adapter, snapshot, phase, bootstrap_grants, *, fresh=True, pending_phases=()):
    sessions = snapshot['sessions']
    require(set(sessions) == {'initialize', 'migrate', 'test'}, 'credential roles')
    require(pending_phases in ((), ('migrate', 'test')) and
            (not pending_phases or (phase == 'initialize' and fresh)), 'pending credential phases')
    require(all(sessions[p]['connection_id'] is None for p in pending_phases), 'pending connection identity')
    connected = [s['connection_id'] for p, s in sessions.items() if p not in pending_phases]
    require(len({s['credential_id'] for s in sessions.values()}) == 3 and
            all(type(cid) is str and cid for cid in connected) and
            len(set(connected)) == 3 - len(pending_phases), 'separate credentials')
    for name, session in sessions.items():
        require(session['role'] == ('root' if name == 'initialize' else ROLE[name]), 'credential role')
    session = sessions[phase]
    # Migration emptiness is a precondition, not a valid post-migration invariant.
    query = lambda sql: adapter.query(session, sql)
    database_preflight(query, phase, snapshot['container']['Config']['Hostname'],
                       session['endpoint'], bootstrap_grants=bootstrap_grants, fresh=fresh)
    return session


def rehearse(operation, paths, approval, adapter, *, docker_digest, bootstrap_grants=()):
    """Library-only safeguard integration over synthetic data. Never called by main().

    Production trust/custody and observation adapters do not exist. This function
    deliberately accepts only the fixed OfflineAdapter, not a duck-typed live driver.
    Its local filesystem effects are synthetic authorization/journal/evidence receipts.
    """
    require(type(adapter) is OfflineAdapter, 'offline adapter required; live execution disabled')
    require(operation in OPERATIONS, 'unknown operation')
    require(set(paths) == {'state', 'replay', 'evidence', 'handoff'}, 'private paths')
    scope = ['test', *TESTS] if operation == 'test' else operation
    with ExitStack() as stack:
        fds = {name: stack.enter_context(private_directory(path)) for name, path in paths.items()}
        identities = {(os.fstat(fd).st_dev, os.fstat(fd).st_ino) for fd in fds.values()}
        require(len(identities) == 4, 'distinct private directories')
        stack.enter_context(locked(fds['state']))
        offline_state(fds['state'])
        consume(**approval, scope=scope, dirfd=fds['replay'])
        ordered_journal(fds['state'])
        steps = OPERATIONS[operation]
        state = fds['state']
        for step in steps:
            require(step_state(state, step) == 'not-executed', 'step already reserved; no retry')
        for step in steps:
            before = {}
            def check():
                before.update(adapter.observe(step, 'before'))
                validate(before, after=False)
            def validate(snapshot, *, after):
                require(snapshot['revision'] == approval['revision'], 'source drift')
                require(type(snapshot['now']) is int and approval['claims']['start'] <= snapshot['now']
                        < approval['claims']['end'], 'window')
                require(snapshot['docker_digest'] == docker_digest, 'Docker pin custody')
                docker_identity(snapshot['docker_path'], snapshot['docker_fd'], docker_digest)
                image_identity(snapshot['image'], snapshot['index_digest'], snapshot['descriptor'])
                index = STEPS.index(step)
                extent = min(3, index + (1 if after else 0))
                resource_preflight(snapshot, extent)
                for prior in STEPS[:min(index, 3)]:
                    require(committed_digest(state, prior) == resource_digest(prior, snapshot), 'resource drift')
                if index < 3 and not after:
                    allowed = {NAME+'-net', NAME+'-data'} if index == 2 else ({NAME+'-net'} if index == 1 else set())
                    pre_create(snapshot['listeners'], snapshot['all_ids'], snapshot['configs'],
                               [name for name in snapshot['existing_names'] if name not in allowed])
                if step in ('initialize', 'migrate', 'test'):
                    session_preflight(adapter, snapshot, step, bootstrap_grants, fresh=not after)
                elif step in ('publish-handoff', 'finalize'):
                    for phase in ('migrate', 'test'):
                        session_preflight(adapter, snapshot, phase, bootstrap_grants, fresh=False)
                if index >= 4 or (step == 'initialize' and after):
                    require(snapshot['initialized_schemas'] == SCHEMAS
                            and snapshot['initialized_accounts'] == ACCOUNTS, 'initialization manifest')
                    if step == 'initialize':
                        for phase in ('migrate', 'test'):
                            session_preflight(adapter, snapshot, phase, bootstrap_grants, fresh=False)
            def verify(result):
                require(type(result) is dict and result.get('ok') is True, 'unsuccessful or uncertain effect')
                allowed = {'ok', 'connection_id'} if step in ('initialize', 'migrate') else {'ok'}
                if step == 'test':
                    allowed = {'ok', 'connection_id', 'selection', 'tests', 'failures', 'errors', 'skipped'}
                    require(result['selection'] == TESTS and type(result['tests']) is int and result['tests'] > 0
                            and all(type(result[k]) is int and result[k] == 0
                                    for k in ('failures', 'errors', 'skipped')), 'test results not accepted')
                require(set(result) == allowed, 'unrecognized evidence fields')
                after = adapter.observe(step, 'after')
                validate(after, after=True)
                if step in ('initialize', 'migrate', 'test'):
                    owning = before['sessions'][step]
                    require(result['connection_id'] == owning['connection_id']
                            and after['sessions'][step]['connection_id'] == owning['connection_id']
                            and after['sessions'][step]['credential_id'] == owning['credential_id'], 'owning connection')
                if step in STEPS[:3]:
                    return resource_digest(step, after)
                if step == 'finalize':
                    # Persist evidence BEFORE the final commit receipt. A copy of this
                    # manifest alone must not claim the final commit or runtime success.
                    manifest = {'mode': 'offline-simulation', 'runtime_verified': False,
                        'status': 'awaiting-finalization-commit', 'revision': approval['revision'],
                        'target': TARGET, 'receipts': {prior: committed_digest(state, prior)
                                                     for prior in STEPS[:-1]}}
                    record(fds['evidence'], 'offline-finalization', encoded(manifest).decode('ascii'))
                    result = {**result, 'manifest_digest': hashlib.sha256(encoded(manifest)).hexdigest()}
                return hashlib.sha256(encoded({'mode': 'offline-simulation', 'step': step,
                    'revision': approval['revision'], 'target': TARGET,
                    'approval': hashlib.sha256(encoded(approval['claims'])).hexdigest(), 'result': result})).hexdigest()
            journal_step(state, step, check, lambda: adapter.simulate(step), verify)
        status, states = evidence_summary(state)
        report = {'mode': 'offline-simulation', 'runtime_verified': False, 'status': status, 'states': states}
        return report


def main(args):
    if args in (['provision','status'], ['test','status']):
        print('Preparation only: no H5 infrastructure, migrations or tests verified.')
        return 0
    print('Refusing H5 MariaDB operation: no independently configured issuer, custody or live adapter.', file=sys.stderr)
    return 2


if __name__ == '__main__':
    sys.exit(main(sys.argv[1:]))
