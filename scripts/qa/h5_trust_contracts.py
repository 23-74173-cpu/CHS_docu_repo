"""H5 Stage A contracts. Synthetic assessments are NEVER execution authority.

No provider is independently installed/configured here. There is no filesystem,
Docker, SQL, signing-service or process adapter, and no CLI entry point. Stage B
must establish provider provenance outside this module and remain separately gated.
"""
import copy
import hashlib
import importlib.util
import json
import re
import threading
from pathlib import Path

from cryptography.exceptions import InvalidSignature
from cryptography.hazmat.primitives.asymmetric.ed25519 import Ed25519PublicKey

_spec = importlib.util.spec_from_file_location('_h5_stage_a_legacy', Path(__file__).with_name('h5-mariadb.py'))
LEGACY = importlib.util.module_from_spec(_spec)
_spec.loader.exec_module(LEGACY)
Refused = LEGACY.Refused
require = LEGACY.require
DOMAIN = b'UIM/H5/v2\0'
MAX_BYTES = 65536
MAX_INTEGER = 2**53-1
EFFECTS = {
    'create': ('create-network', 'create-volume', 'create-container'),
    'initialize': ('initialize-accounts', 'publish-private-handoff'),
    'migrate': ('apply-reviewed-migrations',),
    'test': ('run-exact-tests',),
    'finalize': ('seal-evidence',),
}
# Every admitted inspection declares its database dependencies. Unknown names
# refuse in the schema; a DB inspection cannot silently fall into an empty phase.
RECOVERY_PHASES = {'resource-identity': (), 'journal-head': (),
                   'database-identity': ('test',), 'audit-prefix': ('test',)}
FIELDS = {'version', 'algorithm', 'key_id', 'policy_epoch', 'approval_id', 'nonce',
          'issuer_sequence', 'issued_at', 'not_before', 'expires_at', 'source',
          'target', 'launch', 'operations', 'tests', 'resource_binding', 'mode',
          'recovery', 'state', 'policy_digest'}


def _bytes(value):
    return json.dumps(value, sort_keys=True, separators=(',', ':'), ensure_ascii=True, allow_nan=False).encode('ascii')


def digest(value):
    """Hash synthetic/public policy material, never credentials or raw SQL results."""
    return hashlib.sha256(_bytes(value)).hexdigest()


def _json_tree(value):
    if value is None or type(value) is bool:
        return
    if type(value) is int:
        require(abs(value) <= MAX_INTEGER, 'integer range')
    elif type(value) is str:
        require(value.isascii(), 'ASCII contract strings required')
    elif type(value) is list:
        for item in value:
            _json_tree(item)
    elif type(value) is dict:
        for key, item in value.items():
            require(type(key) is str and key.isascii(), 'object key')
            _json_tree(item)
    else:
        raise Refused('JSON contract types')


def canonical(claims):
    _json_tree(claims)
    return _bytes(claims)


def _same(left, right):
    # Preserve JSON types too: Python's True == 1 must not match lock metadata.
    return canonical(left) == canonical(right)


def _pairs(pairs):
    result = {}
    for key, value in pairs:
        require(key not in result, 'duplicate approval field')
        result[key] = value
    return result


def decode(payload):
    require(type(payload) is bytes and 0 < len(payload) <= MAX_BYTES, 'approval size/type')
    try:
        claims = json.loads(payload.decode('ascii'), object_pairs_hook=_pairs)
        require(canonical(claims) == payload, 'noncanonical approval')
    except (UnicodeError, ValueError, TypeError, RecursionError):
        raise Refused('invalid/noncanonical approval') from None
    require(type(claims) is dict and set(claims) == FIELDS, 'approval fields')
    return claims


def _integer(value, minimum=0):
    return type(value) is int and minimum <= value <= MAX_INTEGER


def _hex(value, length):
    return type(value) is str and re.fullmatch('[0-9a-f]{'+str(length)+'}', value) is not None


class SourceProvider:
    def read(self):
        raise Refused('no independently trusted source provider configured')


class ClockProvider:
    def read(self):
        raise Refused('no independently trusted clock provider configured')


class ProtectedStateProvider:
    def read(self):
        raise Refused('no independently protected state provider configured')

    def reserve(self, *args, **kwargs):
        raise Refused('no independently protected reservation provider configured')


class AnchorProvider:
    def read(self):
        raise Refused('no independent retained state anchor configured')

    def reserve_intent(self, *args, **kwargs):
        raise Refused('no independent intent register configured')


class DockerObservationProvider:
    def read(self):
        raise Refused('no trusted Docker observation provider configured')


class MariaDbObservationProvider:
    def read(self):
        raise Refused('no trusted owning MariaDB connection provider configured')


class CustodianProvider:
    """Root-owned one-shot custodian boundary; no operational custodian exists."""
    def launch(self, *args, **kwargs):
        raise Refused('no trusted custodian configured')
    def reserve(self, *args, **kwargs):
        raise Refused('no trusted custodian reservation configured')
    def dispatch(self, *args, **kwargs):
        raise Refused('no trusted custodian dispatch configured')


class AuthorizationProvider:
    """Owner-controlled signing/revocation custody; no live issuer is configured."""
    def key(self, key_id):
        raise Refused('no trusted authorization key configured')
    def verify(self, key_id, signature, payload):
        raise Refused('no trusted authorization provider configured')


class ReleaseProvider:
    """Immutable reviewed-release measurement; no live release verifier exists."""
    def measure(self, revision):
        raise Refused('no trusted release verifier configured')

    def verify_manifest(self, manifest, expected_identity):
        """Verify canonical release manifest against expected sealed identity.

        Manifest schema (canonical JSON, sorted keys):
        {
          "revision": "<40-hex>",
          "executables": {"<name>": "<64-hex-digest>", ...},
          "dependencies": {"<name>": "<64-hex-digest>", ...},
          "migrations": ["<path>", ...],
          "tests": ["<path>", ...],
          "config": {"<key>": "<value>", ...},
          "docker": {"image_index": "<64-hex>", "manifest": "<64-hex>", "config": "<64-hex>"},
          "identity": "<64-hex>"  # SHA-256 of canonical manifest
        }

        Rejects: missing fields, extra fields, mismatched digests, non-hex values,
        wrong revision, identity mismatch, unknown executable/dependency names.
        """
        raise Refused('no trusted release verifier configured')


class ObservationProvider:
    """Trusted Docker/MariaDB collector boundary; no live collector exists."""
    def observe(self, *args, **kwargs):
        raise Refused('no trusted observation provider configured')

    def observe_docker(self):
        """Return synthetic Docker observation structure.

        Expected schema:
        {
          "host": "<64-hex>",
          "daemon": "<string>",
          "executable": {"path": "/usr/bin/docker", "digest": "<64-hex>", "uid": 0, "mode": <int>, "device": <int>, "inode": <int>},
          "image": {"Id": "<64-hex>", "Os": "linux", "Architecture": "amd64", "Config": {"Env": [...MARIADB_VERSION=...]}},
          "index_digest": "<64-hex>",
          "descriptor": {"digest": "<64-hex>", "platform": {"os": "linux", "architecture": "amd64"}},
          "container": {"Id": "<64-hex>", "Name": "/<name>", "State": {"Running": true}, "Image": "<64-hex>",
                        "NetworkSettings": {"Networks": {"<net>": {"NetworkID": "<64-hex>"}}, "Ports": {"3306/tcp": [{"HostIp": "127.0.0.1", "HostPort": "3317"}]}},
                        "Mounts": [{"Type": "volume", "Name": "<vol>", "Destination": "/var/lib/mysql"}]},
          "network": {"Name": "<net>", "Id": "<64-hex>", "Driver": "bridge", "Internal": false, "Containers": ["<64-hex>"]},
          "volume": {"Name": "<vol>", "Driver": "local", "Scope": "local", "Options": {}, "CreatedAt": "<string>"},
          "listeners": [], "all_ids": [], "configs": {}, "existing_names": [],
          "present": true,
          "approved_id": "<64-hex>"
        }
        """
        raise Refused('no trusted observation provider configured')

    def observe_mariadb(self, phase):
        """Return synthetic MariaDB observation for phase in {'initialize', 'migrate', 'test'}.

        Expected schema:
        {
          "credential_id": "<opaque>",
          "connection_id": "<opaque>",
          "number": <int>,
          "endpoint": ("127.0.0.1", 3317) | ("container-socket", 3306),
          "rows": {"SELECT VERSION(), ...": [(<version>, <schema>, <account>, <host>, <port>, <engine>, <modes>, <zone>, <checks>, <role>), ...], ...}
        }

        Rows must satisfy database_preflight requirements for the phase.
        """
        raise Refused('no trusted observation provider configured')

    def verify_drift(self, before, after):
        """Verify no source/observation drift between preflight and postcheck.

        Rejects if: revision differs, docker_digest differs, resource digests differ,
        connection identities differ, schema/account manifests differ, or any
        observed identity field changes between before and after snapshots.
        """
        raise Refused('no trusted observation provider configured')


class TrustedAdapter:
    """Aggregate unarmed adapter; no operational member is configured by default.

    Constructing with no members leaves every dependency unavailable; the first
    operational call refuses. Supplying a member never grants execution authority:
    Stage B authorization remains a separate owner gate and authorize_live() still refuses.
    """
    DEPENDENCIES = ('custodian', 'authorization', 'release', 'observation',
                    'source', 'clock', 'state', 'anchor', 'docker', 'database')

    def __init__(self, **members):
        require(not (set(members) - set(self.DEPENDENCIES)), 'unknown trusted-adapter dependency')
        for name in self.DEPENDENCIES:
            setattr(self, name, members.get(name))

    def require_available(self):
        for name in self.DEPENDENCIES:
            require(getattr(self, name) is not None, 'unavailable trusted-adapter dependency: ' + name)

    def launch(self, *args, **kwargs):
        self.require_available()
        return self.custodian.launch(*args, **kwargs)

    def reserve(self, *args, **kwargs):
        self.require_available()
        return self.custodian.reserve(*args, **kwargs)

    def dispatch(self, *args, **kwargs):
        self.require_available()
        return self.custodian.dispatch(*args, **kwargs)

    def verify_release(self, manifest, expected_identity):
        self.require_available()
        return self.release.verify_manifest(manifest, expected_identity)

    def observe_docker(self):
        self.require_available()
        return self.observation.observe_docker()

    def observe_mariadb(self, phase):
        self.require_available()
        return self.observation.observe_mariadb(phase)

    def verify_drift(self, before, after):
        self.require_available()
        return self.observation.verify_drift(before, after)


# ---------------------------------------------------------------------------
# Stage B offline contracts. Pure functions over synthetic data; they do not
# read credentials, open Docker/SQL, or dispatch anything. ReleaseProvider and
# ObservationProvider remain non-operational and always refuse.
# ---------------------------------------------------------------------------
RELEASE_FIELDS = {'revision', 'executables', 'dependencies', 'migrations', 'tests',
                  'config', 'docker', 'identity'}
RELEASE_DOCKER_FIELDS = {'image_index', 'manifest', 'config'}
DOCKER_OBSERVATION_FIELDS = {'revision', 'host', 'daemon', 'executable', 'image',
                             'index_digest', 'descriptor', 'container', 'network',
                             'volume', 'listeners', 'all_ids', 'configs',
                             'existing_names', 'present', 'approved_id'}


def canonical_release(manifest):
    """Validate a canonical release manifest and return its body digest.

    Rejects missing/extra top-level fields, non-ASCII/empty names, malformed
    digests, empty or duplicate path lists, and an identity that is not the
    SHA-256 digest of the remaining canonical body.
    """
    require(type(manifest) is dict and set(manifest) == RELEASE_FIELDS, 'release manifest fields')
    require(_hex(manifest['revision'], 40), 'release revision')
    for group in ('executables', 'dependencies'):
        entries = manifest[group]
        require(type(entries) is dict and entries, 'release ' + group)
        for name, value in entries.items():
            require(type(name) is str and name.isascii() and name, 'release ' + group + ' name')
            require(_hex(value, 64), 'release ' + group + ' digest')
    for group in ('migrations', 'tests'):
        paths = manifest[group]
        require(type(paths) is list and paths
                and all(type(path) is str and path and path.isascii() for path in paths)
                and len(set(paths)) == len(paths), 'release ' + group)
    require(type(manifest['config']) is dict, 'release config')
    docker = manifest['docker']
    require(type(docker) is dict and set(docker) == RELEASE_DOCKER_FIELDS
            and all(_hex(docker[key], 64) for key in RELEASE_DOCKER_FIELDS), 'release docker artifacts')
    body = {key: value for key, value in manifest.items() if key != 'identity'}
    body_digest = digest(body)
    require(_hex(manifest['identity'], 64) and manifest['identity'] == body_digest, 'release identity')
    return body_digest


def verify_release_manifest(manifest, expected_identity):
    """Verify a canonical manifest against the independently signed release digest.

    Rejects tampered/altered manifests (identity mismatch) and any digest that does
    not equal the signed `source.release_manifest` value.
    """
    require(_hex(expected_identity, 64), 'expected release identity')
    body_digest = canonical_release(manifest)
    require(body_digest == expected_identity, 'release manifest does not match approval')
    return body_digest


def verify_release_unchanged(before, after):
    """Reject a release that changes between preflight and postcheck."""
    canonical_release(before)
    canonical_release(after)
    require(_same(before, after), 'release changed during preflight')
    return before['identity']


def verify_docker_executable(executable, expected):
    """Validate the pinned Docker executable identity (path/ownership/digest)."""
    require(type(executable) is dict
            and set(executable) == {'path', 'digest', 'uid', 'mode', 'device', 'inode'},
            'docker executable fields')
    require(executable['path'] == '/usr/bin/docker' and _hex(executable['digest'], 64),
            'docker executable path/digest')
    require(type(executable['uid']) is int and executable['uid'] == 0, 'docker executable ownership')
    require(_integer(executable['mode']) and not executable['mode'] & 0o022, 'docker executable mode')
    require(_integer(executable['device']) and _integer(executable['inode'], 1), 'docker executable inode')
    require(_same(executable, expected), 'docker executable substitution')
    return executable['digest']


def verify_docker_observation(snapshot, *, expected_executable=None):
    """Validate Docker image/platform and container/network/volume/port identity.

    Missing observation fields refuse; substituted executable, image, platform,
    container, network, volume or port identity refuse via the pinned H5 checks.
    """
    require(type(snapshot) is dict and DOCKER_OBSERVATION_FIELDS <= set(snapshot),
            'missing Docker observation')
    reference = snapshot['executable'] if expected_executable is None else expected_executable
    verify_docker_executable(snapshot['executable'], reference)
    LEGACY.image_identity(snapshot['image'], snapshot['index_digest'], snapshot['descriptor'])
    if snapshot['present'] is True:
        LEGACY.resource_preflight(snapshot, 3)
        return LEGACY.resource_digest('container', snapshot)
    require(snapshot['present'] is False, 'docker presence flag')
    LEGACY.pre_create(snapshot['listeners'], snapshot['all_ids'], snapshot['configs'], snapshot['existing_names'])
    return digest({'resource': 'absent', 'executable': snapshot['executable'], 'daemon': snapshot['daemon']})


def verify_mariadb_observation(query, phase, hostname, endpoint, *, number, connection_id,
                               bootstrap_grants=(), fresh=True):
    """Validate MariaDB version/schema/account/grants and owning connection identity.

    `query` must be the read-only probe on the same synthetic owning handle; version,
    schema, account, host, port, engine, SQL mode, timezone, CHECK enforcement and
    exact grants are enforced. Missing rows refuse rather than fall through.
    """
    require(endpoint in (('container-socket', 3306), ('127.0.0.1', 3317)), 'database endpoint identity')
    require(_integer(number, 1), 'owning connection number')
    require(type(connection_id) is str and connection_id, 'owning connection handle')
    LEGACY.database_preflight(query, phase, hostname, endpoint, bootstrap_grants=bootstrap_grants, fresh=fresh)
    require(query('SELECT CONNECTION_ID()') == [(number,)], 'owning connection id')
    return {'number': number, 'connection_id': connection_id}


def verify_drift(before, after, fields=('revision', 'docker_digest', 'resource_binding')):
    """Reject source/observation drift between preflight and postcheck."""
    require(type(before) is dict and type(after) is dict, 'observation drift inputs')
    for field in fields:
        require(field in before and field in after, 'missing drift field: ' + field)
        require(_same(before[field], after[field]), 'observation drift: ' + field)
    return True


# ---------------------------------------------------------------------------
# Stage B3: recovery, evidence, credential contracts — all offline/fail-closed.
# ---------------------------------------------------------------------------

# Credential roles and endpoints pinned to H5 target boundary.
CREDENTIAL_ROLES = {
    'initialize': ('root', ('container-socket', 3306)),
    'migrate': ('uim_h5_migrator', ('127.0.0.1', 3317)),
    'test': ('uim_h5_phpunit', ('127.0.0.1', 3317)),
}
CREDENTIAL_PHASES = ('initialize', 'migrate', 'test')


def verify_credential_identities(connections, phases=CREDENTIAL_PHASES):
    """Validate three separate credential/connection identities with correct
    roles and endpoints. Returns dict of credential_id by phase.

    Rejects: missing phases, duplicate credential_ids, duplicate connection_ids,
    duplicate connection numbers, wrong role per phase, wrong endpoint.
    """
    require(type(connections) is dict and all(p in connections for p in phases),
            'missing credential phase')
    credential_ids = []
    connection_ids = []
    numbers = []
    for phase in phases:
        conn = connections[phase]
        require(type(conn) is SyntheticConnection, 'connection type')
        data = conn.data
        require(type(data) is dict, 'connection data')
        require(data['role'] == CREDENTIAL_ROLES[phase][0], 'credential role mismatch')
        require(data['endpoint'] == CREDENTIAL_ROLES[phase][1], 'credential endpoint mismatch')
        require(_integer(data['number'], 1), 'connection number')
        require(type(data['connection_id']) is str and data['connection_id'], 'connection id')
        require(type(data['credential_id']) is str and data['credential_id'], 'credential id')
        credential_ids.append(data['credential_id'])
        connection_ids.append(data['connection_id'])
        numbers.append(data['number'])
    require(len(set(credential_ids)) == len(phases), 'credential identity collision')
    require(len(set(connection_ids)) == len(phases), 'connection identity collision')
    require(len(set(numbers)) == len(phases), 'connection number collision')
    return {phase: connections[phase].data['credential_id'] for phase in phases}


def verify_lock_ownership(state, expected_lock, boot, challenge):
    """Validate protected lock: held, matches expected policy lock, and
    boot/challenge match launch identity."""
    require(type(state) is dict and state.get('lock_held') is True, 'lock not held')
    require(_same(state.get('lock'), expected_lock), 'lock policy mismatch')
    require(state['lock'].get('boot') == boot and state['lock'].get('challenge') == challenge,
            'lock boot/challenge mismatch')
    return state['lock']


def verify_replay_protection(anchor, state, nonce, issuer_sequence):
    """Validate nonce not reused and issuer sequence advances exactly.
    Rejects replayed nonce, sequence gaps/rollback, and missing acknowledgements.
    """
    require(nonce not in anchor.used, 'independent intent replay')
    require(nonce not in state.used, 'local reservation replay')
    require(issuer_sequence == state.value['sequence'] + 1, 'issuer sequence rollback/gap')
    return True


def verify_restart_recovery(state):
    """After restart, state must require read-only recovery; no automatic resume.
    Returns the restarted state for read-only assessment.
    """
    require(state.value.get('uncertain') is True, 'restart requires read-only recovery')
    return state.restart()


def verify_ambiguous_commit(state, has_acknowledgement):
    """Ambiguous commits (missing fsync ack or recovery-marker failure) stop
    effects and quarantine. Even a complete receipt is not replayable.
    """
    require(state.value.get('uncertain') is True, 'ambiguous state requires quarantine')
    if not has_acknowledgement:
        raise Refused('ambiguous commit: fsync acknowledgement missing')
    raise Refused('ambiguous commit: recovery-marker failed')


def verify_recovery_authorization(claims, state_head, anchor_head, resource_binding, original_approval):
    """Recovery claims must bind original approval, resource, custody head, and
    independent head. Mode must be read-only-recovery; effects must be empty.
    """
    require(claims['mode'] == 'read-only-recovery', 'recovery mode required')
    recovery = claims['recovery']
    require(type(recovery) is dict and set(recovery) ==
            {'original_approval', 'resource_binding', 'custody_head', 'independent_head'}
            and all(_hex(v, 64) for v in recovery.values()), 'recovery binding')
    require(recovery['original_approval'] == original_approval, 'original approval mismatch')
    require(recovery['resource_binding'] == resource_binding, 'resource binding mismatch')
    require(recovery['custody_head'] == state_head, 'custody head mismatch')
    require(recovery['independent_head'] == anchor_head, 'independent head mismatch')
    require(claims['resource_binding'] == resource_binding, 'resource binding mismatch')
    for op in claims['operations']:
        require(op['name'] == 'inspect' and op['argv'] == [] and op['effects'] == [],
                'recovery operation scope')
    return True


EVIDENCE_ALLOWED = {'ok', 'connection_id', 'selection', 'tests', 'failures', 'errors',
                   'skipped', 'manifest_digest'}
EVIDENCE_REQUIRED = {
    'create': {'ok', 'resource_digest'},
    'initialize': {'ok', 'connection_id'},
    'migrate': {'ok', 'connection_id'},
    'test': {'ok', 'connection_id', 'selection', 'tests', 'failures', 'errors', 'skipped'},
    'finalize': {'ok', 'manifest_digest'},
}


def sanitize_evidence(evidence, required=None):
    """Return evidence with only allowed fields; never credentials, authentication
    clauses, proof values, or raw command/SQL output. Rejects unrecognized fields.

    When `required` is supplied, the evidence must contain exactly that set of
    fields (post-execution step evidence); without it, any subset of the allowlist is
    accepted (generic filtered evidence). Assessment (`assess_offline`) is
    pre-dispatch reservation-only and produces no evidence, so evidence validation is
    performed by the offline execution/rehearsal path only.
    """
    require(type(evidence) is dict, 'evidence type')
    allowed = EVIDENCE_ALLOWED
    require(set(evidence) <= allowed, 'unrecognized evidence fields')
    if required is not None:
        require(set(evidence) == set(required), 'missing or extra evidence fields')
    for key, value in evidence.items():
        require(type(key) is str and key.isascii(), 'evidence key')
        if key == 'connection_id':
            require(type(value) is str and value, 'opaque connection id')
        elif key == 'selection':
            require(type(value) is list and all(type(x) is str for x in value), 'selection')
        elif key in ('tests', 'failures', 'errors', 'skipped'):
            require(_integer(value, 0), 'test counts')
        elif key == 'manifest_digest':
            require(_hex(value, 64), 'manifest digest')
    return evidence


def verify_evidence_completeness(step_states):
    """Before terminal success classification, all steps must be committed with
    verified digests and evidence persisted. Returns status; 'executed-awaiting-
    independent-evidence-verification' is NOT success.
    """
    require(type(step_states) is dict, 'step states')
    statuses = {step: state for step, state in step_states.items()}
    if any(s in ('pending', 'recovery-required') for s in statuses.values()):
        return 'recovery-required'
    if any(s == 'failed' for s in statuses.values()):
        return 'failed'
    if all(s == 'committed' for s in statuses.values()):
        return 'executed-awaiting-independent-evidence-verification'
    if any(s == 'committed' for s in statuses.values()):
        return 'partial'
    return 'preparation'


def authorize_live(providers=None):
    raise Refused('Stage A cannot authorize execution; independently trusted providers unavailable')


class SyntheticValue:
    """Scripted in-memory observations; never a statement of real provenance."""
    def __init__(self, value, *, later=()):
        self.value = copy.deepcopy(value)
        self.later = copy.deepcopy(list(later))
        self.reads = 0

    def read(self):
        index = self.reads
        self.reads += 1
        value = self.value if index == 0 or not self.later else self.later[min(index-1, len(self.later)-1)]
        return copy.deepcopy(value)


class SyntheticAnchor(SyntheticValue, AnchorProvider):
    """Separate memory model of retained intent; never copied from the local head.

    A local reservation rollback cannot erase this register. Loss/rollback of BOTH
    authorities is not solved here; real independent custody remains a Stage B gate.
    """
    def __init__(self, value):
        super().__init__(value)
        self.intents = {}
        self.used = set()
        self.uncertain = False
        self.fail_reservation = False
        self._lock = threading.Lock()

    def read(self):
        return {**super().read(), 'uncertain': self.uncertain}

    def reserve_intent(self, claims, approval_digest, *, expected):
        with self._lock:
            require(type(expected) is dict and _same(self.read(), expected), 'independent anchor changed before reservation')
            require(not self.uncertain, 'independent intent register uncertain')
            identity = (claims['key_id'], claims['policy_epoch'], claims['issuer_sequence'])
            require(identity not in self.intents and claims['nonce'] not in self.used, 'independent intent replay')
            self.used.add(claims['nonce'])
            self.intents[identity] = approval_digest
            if self.fail_reservation:
                self.uncertain = True
                raise Refused('independent intent durability uncertain')


class SyntheticState(ProtectedStateProvider):
    """Atomic memory model, not storage custody or an implementation of fsync.

    Fault names model reservation-file sync, directory sync and recovery-marker
    failure. The pre-existing filesystem regressions cover actual helper I/O paths.
    A restart always loses execution acknowledgement and requires read-only recovery.
    """
    def __init__(self, value):
        self.value = copy.deepcopy(value)
        self.used = set()
        self.faults = set()
        self.events = []
        self._lock = threading.Lock()

    def read(self):
        return copy.deepcopy(self.value)

    def restart(self):
        restarted = SyntheticState(self.value)
        restarted.used = set(self.used)
        restarted.value['uncertain'] = True
        return restarted

    def quarantine(self):
        self.value['uncertain'] = True
        self.events.append('recovery-marker')
        if 'recovery-marker' in self.faults:
            raise Refused('ambiguous state; recovery-marker persistence failed')

    def reserve(self, nonce, sequence, approval_digest, head, *, expected, read_only=False):
        with self._lock:
            require(type(expected) is dict and _same(self.read(), expected), 'protected state/lock changed before reservation')
            require(self.value['present'] is True, 'missing protected state')
            require(not self.value['uncertain'] or read_only, 'state requires read-only recovery')
            require(self.value['head'] == head, 'state changed/rolled back')
            require(nonce not in self.used, 'replayed approval')
            require(sequence == self.value['sequence']+1, 'issuer sequence')
            self.used.add(nonce)  # A failed reservation never releases/recycles it.
            self.events.append('reserve')
            try:
                for event in ('file-sync', 'directory-sync'):
                    self.events.append(event)
                    if event in self.faults:
                        raise Refused('ambiguous reservation sync')
                self.value['head'] = digest({'previous': head, 'approval': approval_digest, 'sequence': sequence})
                self.value['sequence'] = sequence
            except BaseException:
                self.quarantine()  # latch first, even if the simulated marker also fails
                raise


class SyntheticConnection:
    """Opaque synthetic handle; equal strings are not interchangeable connections."""
    def __init__(self, data):
        self.data = copy.deepcopy(data)


class SyntheticMariaDb(MariaDbObservationProvider):
    def __init__(self, connections):
        self.connections = dict(connections)

    def read(self):
        return {phase: connection for phase, connection in self.connections.items()}

    def query(self, phase, connection, sql):
        require(connection is self.connections[phase], 'owning connection substitution')
        require(sql in LEGACY.READ_ONLY_PROBES | {'SELECT CONNECTION_ID()'}, 'read-only probe')
        require(sql in connection.data['rows'], 'missing database observation')
        return copy.deepcopy(connection.data['rows'][sql])


class SyntheticTrust:
    """Explicit fixture bundle. No flag/property can promote this to live authority."""
    def __init__(self, *, policy, keys, revoked, source, clock, state, anchor, docker, database):
        self.policy = copy.deepcopy(policy)
        self.keys = dict(keys)
        self.revoked = set(revoked)
        self.source, self.clock, self.state, self.anchor = source, clock, state, anchor
        self.docker, self.database = docker, database


def _approval(claims, signature, payload, trust):
    policy = trust.policy
    require(type(claims['version']) is int and claims['version'] == 2
            and claims['algorithm'] == 'Ed25519', 'approval version/algorithm')
    key_id = claims['key_id']
    require(type(key_id) is str and key_id == policy['key_id'] and key_id not in trust.revoked
            and key_id in trust.keys and isinstance(trust.keys[key_id], Ed25519PublicKey), 'issuer key/revocation')
    require(_integer(claims['policy_epoch'], 1) and claims['policy_epoch'] == policy['epoch'], 'issuer policy epoch')
    try:
        require(type(signature) is bytes, 'signature bytes')
        trust.keys[key_id].verify(signature, DOMAIN+payload)
    except (InvalidSignature, TypeError, ValueError):
        raise Refused('invalid issuer signature') from None
    require(all(_hex(claims[key], 32) for key in ('approval_id', 'nonce')), 'approval identity')
    require(_integer(claims['issuer_sequence'], 1), 'issuer sequence')
    require(claims['policy_digest'] == digest(policy), 'approved policy binding')
    for key in ('source', 'target', 'launch', 'operations', 'tests', 'resource_binding', 'mode', 'recovery'):
        require(claims[key] == policy[key], 'exact '+key+' binding')
    require(set(claims['source']) == {'revision', 'release_manifest'}
            and _hex(claims['source']['revision'], 40) and _hex(claims['source']['release_manifest'], 64), 'source manifest')
    launch = claims['launch']
    require(set(launch) == {'host', 'daemon', 'boot', 'challenge', 'session'}
            and _hex(launch['host'], 64) and _hex(launch['boot'], 32)
            and _hex(launch['challenge'], 64) and _hex(launch['session'], 32)
            and type(launch['daemon']) is str and launch['daemon'], 'launch identity')
    target = claims['target']
    require(set(target) == {'identity', 'schemas', 'accounts', 'custody_policy'}
            and target['identity'] == LEGACY.TARGET and target['schemas'] == LEGACY.SCHEMAS
            and target['accounts'] == {'initialize': 'root@localhost', 'migrate': LEGACY.ROLE['migrate']+'@%',
                                      'test': LEGACY.ROLE['test']+'@%', 'browser': 'uim_h5_browser@%',
                                      'browser_write': 'uim_h5_browser_write@%'}
            and _hex(target['custody_policy'], 64), 'H5 target boundary')
    require(set(claims['tests']) == {'paths', 'cases'} and claims['tests']['paths'] == LEGACY.TESTS
            and type(claims['tests']['cases']) is list and claims['tests']['cases']
            and all(type(case) is str and case for case in claims['tests']['cases'])
            and len(set(claims['tests']['cases'])) == len(claims['tests']['cases']), 'exact test inventory')
    require(type(claims['operations']) is list and claims['operations'], 'operation plan')
    read_only = claims['mode'] == 'read-only-recovery'
    require(read_only or claims['mode'] == 'execute', 'approval mode')
    seen = []
    for operation in claims['operations']:
        require(type(operation) is dict and set(operation) == {'name', 'steps', 'argv', 'timeout', 'effects'}, 'operation fields')
        require(_integer(operation['timeout'], 1) and operation['timeout'] <= 3600, 'operation timeout')
        name = operation['name']
        if read_only:
            require(name == 'inspect' and operation['argv'] == [] and operation['effects'] == []
                    and type(operation['steps']) is list and operation['steps']
                    and len(set(operation['steps'])) == len(operation['steps'])
                    and set(operation['steps']) <= set(RECOVERY_PHASES),
                    'read-only recovery plan')
        else:
            require(name in EFFECTS and operation['steps'] == list(LEGACY.OPERATIONS[name])
                    and operation['effects'] == list(EFFECTS[name])
                    and operation['argv'] == (LEGACY.TESTS if name == 'test' else []), 'finite operation scope')
        require(name not in seen, 'duplicate operation')
        seen.append(name)
    if not read_only:
        require(seen == sorted(seen, key=lambda name: list(EFFECTS).index(name)), 'operation order')
        require(claims['recovery'] is None, 'unexpected recovery authority')
    else:
        recovery = claims['recovery']
        require(type(recovery) is dict and set(recovery) ==
                {'original_approval', 'resource_binding', 'custody_head', 'independent_head'}
                and all(_hex(value, 64) for value in recovery.values())
                and recovery['resource_binding'] == claims['resource_binding'], 'recovery binding')
    require(claims['resource_binding'] == 'absent' or _hex(claims['resource_binding'], 64), 'resource binding')
    return read_only


def _source(trust, claims):
    source = trust.source.read()
    require(source['sealed'] is True and _hex(source['identity'], 64)
            and all(source[key] == value for key, value in claims['source'].items()), 'trusted source measurement')
    return source


def _clock(trust, claims, previous=None, *, deadline=None):
    sample, policy = trust.clock.read(), trust.policy['clock']
    require(sample['confident'] is True and sample['authority'] == policy['authority']
            and sample['boot'] == claims['launch']['boot'], 'clock authority/boot')
    require(all(_integer(sample[key]) for key in ('utc', 'boottime', 'age'))
            and type(sample['offset']) is int and abs(sample['offset']) <= policy['max_offset']
            and sample['age'] <= policy['max_age'], 'clock confidence/bounds')
    start, end, issued = claims['not_before'], claims['expires_at'], claims['issued_at']
    require(all(_integer(value) for value in (start, end, issued))
            and start <= sample['utc'] < end <= start+3600 and issued < end
            and issued <= sample['utc']+policy['skew']
            and sample['utc']-issued <= policy['max_ticket_age'], 'approval window/issued time')
    if previous is not None:
        require(sample['utc'] >= previous['utc'] and sample['boottime'] >= previous['boottime'], 'clock regression')
        require(_integer(deadline, 1) and sample['boottime'] < deadline, 'monotonic deadline')
    return sample


def _state(trust, claims, read_only):
    state, anchor = trust.state.read(), trust.anchor.read()
    require(state['present'] is True and anchor['present'] is True, 'missing protected state/anchor')
    require(anchor['uncertain'] is False, 'independent intent/anchor uncertain')
    require(type(claims['state']) is dict and set(claims['state']) == {'custody_id', 'head', 'sequence'}
            and _hex(claims['state']['custody_id'], 64) and _hex(claims['state']['head'], 64)
            and _integer(claims['state']['sequence']), 'state claim')
    for key, value in claims['state'].items():
        require(type(state[key]) is type(value) and state[key] == value
                and type(anchor[key]) is type(value) and anchor[key] == value, 'state/independent anchor rollback')
    require(type(state['uncertain']) is bool and (not state['uncertain'] or read_only), 'state requires read-only recovery')
    require(state['lock_held'] is True and _same(state['lock'], trust.policy['lock'])
            and state['lock']['boot'] == claims['launch']['boot']
            and state['lock']['challenge'] == claims['launch']['challenge'], 'protected lock ownership')
    require(claims['issuer_sequence'] == state['sequence']+1, 'issuer sequence rollback/gap')
    if read_only:
        require(claims['recovery']['custody_head'] == state['head']
                and claims['recovery']['independent_head'] == anchor['head'], 'recovery anchor')
    return state, anchor


def _unchanged_custody(trust, claims, read_only, expected_state, expected_anchor):
    state, anchor = _state(trust, claims, read_only)
    require(_same(state, expected_state) and _same(anchor, expected_anchor), 'custody changed during preflight')
    return state, anchor


def _reserved_custody(trust, claims, approval_digest, expected_state, expected_anchor):
    """Check only the expected own head advance; never adopt new external state.

    These are synthetic memory locks/snapshots, not independent live custody.
    Intent retention and ownership must still hold after all scripted observations.
    """
    with trust.anchor._lock, trust.state._lock:
        require(_same(trust.anchor.read(), expected_anchor), 'independent anchor changed after reservation')
        require(_same(trust.state.read(), expected_state), 'protected state/lock changed after reservation')
        identity = (claims['key_id'], claims['policy_epoch'], claims['issuer_sequence'])
        require(trust.anchor.intents.get(identity) == approval_digest
                and claims['nonce'] in trust.anchor.used, 'independent intent acknowledgement lost')
        require(claims['nonce'] in trust.state.used, 'local reservation acknowledgement lost')


def _observations(trust, claims, connections, read_only):
    snapshot = trust.docker.read()
    require(snapshot['host'] == claims['launch']['host'] and snapshot['daemon'] == claims['launch']['daemon'],
            'Docker host/daemon substitution')
    require(snapshot['executable'] == trust.policy['docker_executable'], 'Docker executable substitution')
    executable = snapshot['executable']
    require(executable['path'] == '/usr/bin/docker' and _hex(executable['digest'], 64)
            and type(executable['uid']) is int and executable['uid'] == 0
            and _integer(executable['mode']) and not executable['mode'] & 0o022
            and _integer(executable['device']) and _integer(executable['inode'], 1), 'Docker executable safety')
    LEGACY.image_identity(snapshot['image'], snapshot['index_digest'], snapshot['descriptor'])
    if claims['resource_binding'] == 'absent':
        require(not read_only and [op['name'] for op in claims['operations']] == ['create']
                and snapshot['present'] is False, 'resource absence scope')
        LEGACY.pre_create(snapshot['listeners'], snapshot['all_ids'], snapshot['configs'], snapshot['existing_names'])
        return digest({'resource': 'absent', 'executable': executable, 'daemon': snapshot['daemon']})
    require(snapshot['present'] is True, 'missing resource observations')
    LEGACY.resource_preflight(snapshot, 3)
    require(LEGACY.resource_digest('container', snapshot) == claims['resource_binding'], 'resource identity substitution')
    phases = {op['name'] for op in claims['operations']} & {'initialize', 'migrate', 'test'}
    if any(op['name'] == 'finalize' for op in claims['operations']):
        phases |= {'migrate', 'test'}
    if read_only:
        phases = {phase for op in claims['operations'] for step in op['steps']
                  for phase in RECOVERY_PHASES[step]}
    owning = trust.database.read()
    require(set(owning) == {'initialize', 'migrate', 'test'}
            and all(type(conn) is SyntheticConnection for conn in owning.values())
            and len({conn.data['credential_id'] for conn in owning.values()}) == 3, 'separate credential identities')
    require(all(_integer(conn.data['number'], 1) for conn in owning.values())
            and len({conn.data['number'] for conn in owning.values()}) == 3
            and len({conn.data['connection_id'] for conn in owning.values()}) == 3, 'separate connection identities')
    observed_connections = {}
    for phase in phases:
        require(connections is not None and phase in connections and connections[phase] is owning[phase], 'actual owning connection')
        connection = connections[phase]
        require(type(connection) is SyntheticConnection and connection.data['container_id'] == snapshot['container']['Id'], 'connection target binding')
        query = lambda sql: trust.database.query(phase, connection, sql)
        LEGACY.database_preflight(query, phase, snapshot['container']['Config']['Hostname'],
            connection.data['endpoint'], bootstrap_grants=[tuple(row) for row in trust.policy['bootstrap_grants']],
            fresh=not read_only)
        require(query('SELECT CONNECTION_ID()') == [(connection.data['number'],)], 'connection handle ID')
        require(_integer(connection.data['number'], 1), 'connection number')
        observed_connections[phase] = {key: connection.data[key] for key in ('number', 'connection_id', 'credential_id')}
    return digest({'resource': claims['resource_binding'], 'executable': executable,
                   'daemon': snapshot['daemon'], 'connections': observed_connections})


def assess_offline(payload, signature, providers=None, *, connections=None):
    """Validate and reserve SYNTHETIC intent only. Returns no effect/dispatch permit."""
    require(type(providers) is SyntheticTrust, 'no synthetic trust providers configured; live authorization unavailable')
    trust = providers
    require(all(getattr(trust, name) is not None for name in ('source', 'clock', 'state', 'anchor', 'docker', 'database')),
            'missing trusted-provider contract')
    require(type(trust.state) is SyntheticState and type(trust.database) is SyntheticMariaDb
            and type(trust.anchor) is SyntheticAnchor,
            'only synthetic state/observations supported')
    claims = decode(payload)
    read_only = _approval(claims, signature, payload, trust)
    source, clock = _source(trust, claims), _clock(trust, claims)
    deadline = clock['boottime'] + min(claims['expires_at']-clock['utc'],
                                     sum(op['timeout'] for op in claims['operations']))
    state, anchor = _state(trust, claims, read_only)
    observations = _observations(trust, claims, connections, read_only)
    require(_source(trust, claims) == source, 'source changed during preflight')
    clock = _clock(trust, claims, clock, deadline=deadline)
    approval_digest = hashlib.sha256(payload).hexdigest()
    _unchanged_custody(trust, claims, read_only, state, anchor)
    trust.anchor.reserve_intent(claims, approval_digest, expected=anchor)
    try:
        # Losing custody after the independent intent burns that intent, but
        # cannot permit a local reservation or a successful assessment.
        _unchanged_custody(trust, claims, read_only, state, anchor)
        trust.state.reserve(claims['nonce'], claims['issuer_sequence'], approval_digest, state['head'],
                            expected=state, read_only=read_only)
        reserved_state = {**state,
            'head': digest({'previous': state['head'], 'approval': approval_digest, 'sequence': claims['issuer_sequence']}),
            'sequence': claims['issuer_sequence']}
        _reserved_custody(trust, claims, approval_digest, reserved_state, anchor)
        require(_observations(trust, claims, connections, read_only) == observations, 'observation/connection changed after reservation')
        require(_source(trust, claims) == source, 'source changed after reservation')
        clock = _clock(trust, claims, clock, deadline=deadline)
        _reserved_custody(trust, claims, approval_digest, reserved_state, anchor)
    except BaseException:
        if not trust.state.value['uncertain']:
            trust.state.quarantine()
        raise
    return {'mode': 'offline-contract', 'execution_authorized': False, 'read_only': read_only,
            'durable_recovery_verified': False, 'approval_digest': approval_digest,
            'reservation_head': reserved_state['head'], 'independent_anchor_update_required': True}


if __name__ == '__main__':
    raise SystemExit(2)  # Library contracts only; no operational command dispatch.
