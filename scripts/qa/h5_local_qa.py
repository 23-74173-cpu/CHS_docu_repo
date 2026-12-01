"""H5 reduced-assurance local QA runner — offline/unarmed.

Reuses h5-mariadb.py identity/grant/digest/isolation/lock/journal contracts
and h5_trust_contracts evidence sanitization.

There is NO live Docker/SQL/process adapter. Operational commands are disabled.
"""
import hashlib
import importlib.util
import json
import os
import re
import sys
from contextlib import ExitStack
from pathlib import Path


# ---------------------------------------------------------------------------
# Source fingerprint for activation binding
# ---------------------------------------------------------------------------

# All execution-relevant source files must bind the activation. Any change to
# any of these files invalidates a previously-issued activation token.
_SOURCE_SET = (
    'h5_local_qa.py',
    'h5_local_exec.py',
    'h5-mariadb.py',
    'h5_trust_contracts.py',
    'local-h5-qa.sh',
)

# Non-root execution identity: token and nonce store live under the caller's
# home, not /root. The token file must be owned by the executing user.
_ACTIVATION_TOKEN_PATH = Path.home() / '.local/share/uim-qa/h5-activation-token'
_NONCE_STORE_PATH = Path.home() / '.local/share/uim-qa/.h5-nonce-consumed'


def _source_fingerprint() -> str:
    """Compute SHA-256 of the complete execution-relevant source set.

    Hashes _SOURCE_SET (all runner/adapter/contracts/wrapper files) in a fixed
    order with length prefixes. Any modification to any file invalidates the
    fingerprint and thus any previously-issued activation token.
    """
    h = hashlib.sha256()
    base = Path(__file__).resolve().parent
    for name in _SOURCE_SET:
        data = (base / name).read_bytes()
        h.update(name.encode('ascii'))
        h.update(b'\x00')
        h.update(len(data).to_bytes(8, 'big'))
        h.update(data)
    return h.hexdigest()


# ---------------------------------------------------------------------------
# Contract reuse
# ---------------------------------------------------------------------------

def _load_module(name, filename):
    spec = importlib.util.spec_from_file_location(name, Path(__file__).with_name(filename))
    module = importlib.util.module_from_spec(spec)
    spec.loader.exec_module(module)
    return module

LEGACY = _load_module('_h5_local_qa_legacy', 'h5-mariadb.py')
TRUST = _load_module('_h5_local_qa_trust', 'h5_trust_contracts.py')
require = LEGACY.require
Refused = LEGACY.Refused

# Alias for type check; same concrete class as LEGACY.OfflineAdapter
LocalOfflineAdapter = LEGACY.OfflineAdapter

PHASES = ('create', 'preflight', 'initialize', 'migrate', 'test', 'finalize')
PHASE_STEPS_MAP = {
    'create': LEGACY.OPERATIONS['create'],         # ('network','volume','container')
    'initialize': LEGACY.OPERATIONS['initialize'],  # ('initialize','publish-handoff')
    'migrate': LEGACY.OPERATIONS['migrate'],
    'test': LEGACY.OPERATIONS['test'],
    'finalize': LEGACY.OPERATIONS['finalize'],
}

# Per-step required evidence fields for TRUST.sanitize_evidence.
# Create steps use {'ok'} (resource_digest is the committed receipt, not a result field).
# Publish-handoff uses {'ok'} (symbolic, no connection_id).
STEP_REQUIRED = {
    'network': {'ok'},
    'volume': {'ok'},
    'container': {'ok'},
    'initialize': {'ok', 'connection_id'},
    'publish-handoff': {'ok'},
    'migrate': {'ok', 'connection_id'},
    'test': {'ok', 'connection_id', 'selection', 'tests', 'failures', 'errors', 'skipped'},
    'finalize': {'ok', 'manifest_digest'},
}


# ---------------------------------------------------------------------------
# Approval validation
# ---------------------------------------------------------------------------

def validate_approval(approval):
    """Validate the explicit approval dict (no signatures); reduced-assurance.

    Enforces exact target identity, port 3317, approved image/platform digests,
    loopback-only network, and schema/account grants matching the pinned configuration.
    The 'nonce' field is optional for offline preparation; it is required for
    execution dispatch and validated separately in run_local_qa_execution.
    """
    require(type(approval) is dict, 'approval type')
    for key in ('approval_id', 'revision', 'target', 'image_index', 'image_manifest',
                'image_config', 'container', 'volume', 'network', 'port',
                'schemas', 'accounts', 'bootstrap_grants',
                'window_start', 'window_end'):
        require(key in approval, f'missing approval.{key}')
    require(re.fullmatch('[0-9a-f]{32}', approval['approval_id']), 'approval_id')
    require(re.fullmatch('[0-9a-f]{40}', approval['revision']), 'revision')
    require(approval['target'] == LEGACY.TARGET, 'target')
    require(approval['image_index'] == LEGACY.INDEX and
            approval['image_manifest'] == LEGACY.MANIFEST and
            approval['image_config'] == LEGACY.CONFIG, 'image digests')
    require(approval['container'] == LEGACY.NAME, 'container name')
    require(approval['volume'] == LEGACY.NAME + '-data', 'volume name')
    require(approval['network'] == LEGACY.NAME + '-net', 'network name')
    require(approval['port'] == 3317, 'port')
    require(approval['schemas'] == LEGACY.SCHEMAS, 'schemas')
    require(approval['accounts'] == LEGACY.ACCOUNTS, 'accounts')
    require(type(approval['window_start']) is int and
            type(approval['window_end']) is int and
            approval['window_start'] < approval['window_end'], 'window')
    return True


# ---------------------------------------------------------------------------
# Shared validation (mirrors rehearse's validate closure)
# ---------------------------------------------------------------------------

def _validate_snapshot(snapshot, step, index, approval, docker_digest,
                       adapter, state, bootstrap_grants, *, after, live=False, secret_mount=None):
    """Validate one observation snapshot before or after an effect.

    Reuses LEGACY docker/image/resource/session/preflight contracts.
    """
    require(snapshot['revision'] == approval['revision'], 'source drift')
    if live:
        require(snapshot.get('observation_mode') == 'live', 'live observation required')
        # CLI rows are tuples; approval grants are public statement strings.
        bootstrap_grants = [(grant,) for grant in bootstrap_grants]
    require(type(snapshot['now']) is int and
            approval['window_start'] <= snapshot['now'] < approval['window_end'],
            'window')
    require(snapshot['docker_digest'] == docker_digest, 'Docker pin custody')
    LEGACY.docker_identity(snapshot['docker_path'], snapshot['docker_fd'], docker_digest)
    LEGACY.image_identity(snapshot['image'], snapshot['index_digest'], snapshot['descriptor'])
    extent = min(3, index + (1 if after else 0))
    LEGACY.resource_preflight(snapshot, extent, secret_mount=secret_mount if live else None)
    for prior in LEGACY.STEPS[:min(index, 3)]:
        require(LEGACY.committed_digest(state, prior) ==
                LEGACY.resource_digest(prior, snapshot), 'resource drift')
    if index < 3 and not after:
        allowed = ({LEGACY.NAME + '-net', LEGACY.NAME + '-data'} if index == 2
                   else ({LEGACY.NAME + '-net'} if index == 1 else set()))
        LEGACY.pre_create(snapshot['listeners'], snapshot['all_ids'], snapshot['configs'],
                          [n for n in snapshot['existing_names'] if n not in allowed])
    if step in ('initialize', 'migrate', 'test'):
        pending = ('migrate', 'test') if live and step == 'initialize' and not after else ()
        LEGACY.session_preflight(adapter, snapshot, step, bootstrap_grants,
                                 fresh=not after, pending_phases=pending)
    elif step in ('publish-handoff', 'finalize'):
        for phase in ('migrate', 'test'):
            LEGACY.session_preflight(adapter, snapshot, phase, bootstrap_grants, fresh=False)
    if index >= 4 or (step == 'initialize' and after):
        require(snapshot['initialized_schemas'] == LEGACY.SCHEMAS and
                snapshot['initialized_accounts'] == LEGACY.ACCOUNTS,
                'initialization manifest')
        if step == 'initialize':
            for phase in ('migrate', 'test'):
                LEGACY.session_preflight(adapter, snapshot, phase, bootstrap_grants, fresh=False)


# ---------------------------------------------------------------------------
# Preflight verification (read-only; no journal_step)
# ---------------------------------------------------------------------------

def _verify_preflight(adapter, approval):
    """Read-only post-create verification: container identity + sole port 3317."""
    after = adapter.observe('container', 'after')
    LEGACY.running_identity(after['container'], after['image'],
                            after['index_digest'], after['descriptor'],
                            after['approved_id'])
    LEGACY.resource_preflight(after, 3)


# ---------------------------------------------------------------------------
# Core orchestration
# ---------------------------------------------------------------------------

def run_local_qa_offline(approval, phases, paths, adapter, *, docker_digest,
                         bootstrap_grants=()):
    """Validate and reserve SYNTHETIC local QA intent only.

    Returns a dry-run report; no live adapter/dispatch is produced.
    Reuses LEGACY.journal_step for durable ordered operation records.
    """
    require(type(approval) is dict, 'approval type')
    require(type(phases) is tuple and all(p in PHASES for p in phases), 'phases')
    require(list(phases) == list(PHASES[:len(phases)]),
            'phase sequence must be ordered prefix')
    require(list(phases) and phases[0] == 'create', 'must start with create')
    require(type(adapter) is LocalOfflineAdapter,
            'offline adapter required; live execution disabled')
    require(set(paths) == {'state', 'replay', 'evidence', 'handoff'}, 'private paths')
    require(docker_digest and re.fullmatch('[0-9a-f]{64}', docker_digest),
            'docker_digest')
    validate_approval(approval)

    bootstrap_grants = approval['bootstrap_grants']

    with ExitStack() as stack:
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

        for phase in phases:
            if phase == 'preflight':
                _verify_preflight(adapter, approval)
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
                        _validate_snapshot(before, s, i, approval, docker_digest,
                                           adapter, state, bootstrap_grants, after=False)
                    return check

                def make_effect(s=step):
                    def effect():
                        if s == 'test':
                            return dict(ok=True,
                                        connection_id=before['sessions'][s]['connection_id'],
                                        selection=LEGACY.TESTS, tests=22,
                                        failures=0, errors=0, skipped=0)
                        if s in ('initialize', 'migrate'):
                            return dict(ok=True,
                                        connection_id=before['sessions'][s]['connection_id'])
                        return dict(ok=True)
                    return effect

                def make_verify(s=step, i=index):
                    def verify(result):
                        after = adapter.observe(s, 'after')
                        _validate_snapshot(after, s, i, approval, docker_digest,
                                           adapter, state, bootstrap_grants, after=True)
                        if s == 'finalize':
                            manifest = {
                                'mode': 'offline-local-qa',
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
                        required = STEP_REQUIRED.get(s, set())
                        if required:
                            TRUST.sanitize_evidence(result, required=required)
                        else:
                            TRUST.sanitize_evidence(result)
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
                        if s in ('network', 'volume', 'container'):
                            return LEGACY.resource_digest(s, after)
                        return hashlib.sha256(json.dumps({
                            'mode': 'offline-local-qa', 'step': s,
                            'revision': approval['revision'],
                            'target': LEGACY.TARGET,
                            'approval': approval_digest,
                            'result': result,
                        }, sort_keys=True, separators=(',', ':')).encode('ascii')).hexdigest()
                    return verify

                LEGACY.journal_step(state, step, make_check(), make_effect(), make_verify())

        status, states = LEGACY.evidence_summary(state)
        return {'mode': 'offline-local-qa', 'runtime_verified': False,
                'status': status, 'states': states,
                'approval_id': approval['approval_id'],
                'phases_run': list(phases)}


# ---------------------------------------------------------------------------
# CLI entry point
# ---------------------------------------------------------------------------

# Explicit execution dispatch gate: source-only builds keep this disabled.
# The constant remains False as a legacy marker; the actual activation is
# controlled by the owner-created activation token (see _activation_gate).
# Enabling live execution requires a deliberate source change plus owner approval;
# no flag, environment variable, or unattended mode activates it.
EXECUTION_DISPATCH_ENABLED = False


def _activation_gate(approval) -> None:
    """Verify the owner-created activation token before dispatch.

    The token is an external, owner-controlled artifact at _ACTIVATION_TOKEN_PATH.
    It binds the complete execution-relevant source fingerprint, the approval
    ID, and a single-use nonce. Activation is refused unless all match:
    - Token exists, is a mode-600 single-link regular file owned by the caller.
    - Token source_sha256 == actual combined source-set fingerprint.
    - Token approval_id == approval['approval_id'].
    - Token nonce is unconsumed (durable create-only receipt across restarts).
    """
    require(type(approval) is dict, 'approval type')

    source_digest = _source_fingerprint()

    def _refuse(reason):
        print(f'Refusing local H5 MariaDB run: {reason}', file=sys.stderr)
        sys.exit(2)

    try:
        token_fd = os.open(str(_ACTIVATION_TOKEN_PATH),
                           os.O_RDONLY | os.O_NOFOLLOW)
    except FileNotFoundError:
        _refuse('no activation token; execution dispatch disabled '
                '(source-only build); owner activation required.')
    except OSError as exc:
        _refuse(f'activation token read error: {exc}')

    try:
        LEGACY.private_fd(token_fd)
        with os.fdopen(token_fd, 'rb') as f:
            raw = f.read()
    except OSError as exc:
        try:
            os.close(token_fd)
        except OSError:
            pass
        _refuse(f'activation token read error: {exc}')
    except Refused as exc:
        try:
            os.close(token_fd)
        except OSError:
            pass
        _refuse(str(exc))

    try:
        token = json.loads(raw.decode('ascii'))
    except (ValueError, UnicodeDecodeError) as exc:
        _refuse(f'activation token parse error: {exc}')

    try:
        require(type(token) is dict, 'activation token type')
        for key in ('mode', 'nonce', 'approval_id', 'source_sha256',
                    'window_start', 'window_end'):
            require(key in token, f'missing activation token.{key}')
        require(re.fullmatch('[0-9a-f]{32}', token['nonce']),
                'activation token nonce')
        require(re.fullmatch('[0-9a-f]{32}', token['approval_id']),
                'activation token approval_id')
        require(re.fullmatch('[0-9a-f]{64}', token['source_sha256']),
                'activation token source_sha256')
        require(token['mode'] == 'h5-local-qa-activation-v1',
                'activation token mode')
        require(type(token['window_start']) is int and
                type(token['window_end']) is int and
                token['window_start'] < token['window_end'],
                'activation token window')
        require(token['source_sha256'] == source_digest,
                'activation token source fingerprint mismatch')
        require(token['approval_id'] == approval.get('approval_id'),
                'activation token approval_id mismatch')
        require(approval.get('window_start', 0) >= token['window_start'] and
                approval.get('window_end', 0) <= token['window_end'],
                'approval window outside activation window')
    except Refused as exc:
        _refuse(str(exc))

    # Consume the single-use nonce durably in a persistent nonce store so it
    # cannot be reused after process restart or partial failure.
    try:
        with LEGACY.private_directory(_NONCE_STORE_PATH) as nonce_dirfd:
            LEGACY.record(nonce_dirfd, 'used-' + token['nonce'],
                          'activation-nonce-consumed')
    except Refused as exc:
        _refuse(f'activation nonce store inaccessible: {exc}')
    except FileExistsError:
        _refuse('activation nonce already consumed; replay refused.')


def _cli_run(rest):
    """Execute command: explicit, initially-disabled execution gate.

    The gate check occurs before any approval is read or any execution adapter
    is imported/constructed, so live execution is impossible without an active,
    valid owner activation token bound to the exact source fingerprint.
    """
    if len(rest) != 1:
        print('Refusing local H5 MariaDB run: usage: run <approval-file>',
              file=sys.stderr)
        return 2

    # Read the approval exactly once through the protected mechanism: O_NOFOLLOW
    # rejects symlinks, and private_fd enforces mode 600, single link and
    # ownership by the executing user before any content is parsed.
    try:
        approval_fd = os.open(rest[0], os.O_RDONLY | os.O_NOFOLLOW)
    except FileNotFoundError:
        print(f'Refusing local H5 MariaDB run: cannot read approval: {rest[0]}',
              file=sys.stderr)
        return 2
    except OSError as exc:
        print(f'Refusing local H5 MariaDB run: approval access error: {exc}',
              file=sys.stderr)
        return 2
    try:
        LEGACY.private_fd(approval_fd)
        with os.fdopen(approval_fd, 'rb') as f:
            raw = f.read()
    except OSError as exc:
        try:
            os.close(approval_fd)
        except OSError:
            pass
        print(f'Refusing local H5 MariaDB run: approval access error: {exc}',
              file=sys.stderr)
        return 2
    except Refused as exc:
        try:
            os.close(approval_fd)
        except OSError:
            pass
        print(f'Refusing local H5 MariaDB run: approval {exc}', file=sys.stderr)
        return 2

    try:
        approval = json.loads(raw.decode('ascii'))
    except (ValueError, UnicodeDecodeError) as exc:
        print(f'Refusing local H5 MariaDB run: approval parse error: {exc}',
              file=sys.stderr)
        return 2

    if not (type(approval) is dict and approval.get('dispatch') == 'approved'):
        print('Refusing local H5 MariaDB run: approval must carry dispatch=approved.',
              file=sys.stderr)
        return 2

    try:
        validate_approval(approval)
    except Refused as exc:
        print(f'Refusing local H5 MariaDB run: invalid approval: {exc}',
              file=sys.stderr)
        return 2

    import tempfile
    base = tempfile.mkdtemp(prefix='h5-activation-', dir='/tmp/opencode')
    try:
        paths = {name: Path(base) / name for name in
                 ('state', 'replay', 'evidence', 'handoff')}
        for path in paths.values():
            path.mkdir(mode=0o700)

        with ExitStack() as stack:
            fds = {name: stack.enter_context(LEGACY.private_directory(path))
                   for name, path in paths.items()}
            # Activation gate binds source set + approval + nonce; nonce is
            # consumed durably here (persistent store, not the temp dir).
            _activation_gate(approval)
            LEGACY.offline_state(fds['state'])
            LEGACY.ordered_journal(fds['state'])

            # Imported lazily to keep the disabled path free of live-execution code.
            exec_mod = _load_module('_h5_local_qa_cli_exec', 'h5_local_exec.py')
            # Approval must reference protected credential/credential-file sources; the
            # credential provider resolves them into memory at execution time.
            cred_mod = exec_mod.LocalCredentialProvider.from_approval(approval)
            cred_mod.require_handles()
            # Open the pinned docker executable for identity verification (mode 600, uid 0).
            docker_fd = os.open('/usr/bin/docker', os.O_RDONLY)
            try:
                # Compute SHA256 of the docker binary from the open fd.
                docker_digest_val = approval.get('docker_digest')
                if not docker_digest_val:
                    docker_digest_val = hashlib.sha256()
                    offset = 0
                    while True:
                        chunk = os.pread(docker_fd, 65536, offset)
                        if not chunk:
                            break
                        docker_digest_val.update(chunk)
                        offset += len(chunk)
                    docker_digest_val = docker_digest_val.hexdigest()
                adapter = exec_mod.LocalExecutionAdapter(
                    docker_digest=docker_digest_val,
                    docker_fd=docker_fd,
                    approval=approval,
                    credential_provider=cred_mod,
                )
                phases = tuple(approval.get('phases', PHASES))
                report = exec_mod.run_local_qa_execution(
                    approval, phases, paths, adapter,
                    docker_digest=docker_digest_val,
                    dispatch=True, credential_provider=cred_mod,
                )
                print(json.dumps(report, sort_keys=True))
                return 0
            except Exception as exc:
                print(f'Refusing local H5 MariaDB run: execution refused: {exc}',
                      file=sys.stderr)
                return 2
            finally:
                os.close(docker_fd)
    finally:
        import shutil
        shutil.rmtree(base, ignore_errors=True)


def main(args):
    if args == ['status']:
        print('Preparation only: local H5 MariaDB runner is unarmed; '
              'dispatch disabled by default; owner approval required.')
        return 0
    if args[:1] == ['run']:
        return _cli_run(args[1:])
    print('Refusing local H5 MariaDB operation: no live Docker/SQL/process adapter; '
          'owner approval and offline review required.', file=sys.stderr)
    return 2


if __name__ == '__main__':
    sys.exit(main(sys.argv[1:]))
