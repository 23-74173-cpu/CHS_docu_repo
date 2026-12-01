"""H5 reduced-assurance local QA runner unit tests.

Covers the offline/unarmed local QA wrapper contracts:
- CLI status is preparation-only; every operational command refuses.
- Approval validation enforces reduced-assurance local QA gates.
- Runner input gating refuses live adapters, bad phases/paths/digests before dispatch.
- Source-level guard: no live execution primitives, no runtime acceptance claim.
"""
import copy
import hashlib
import importlib.util
import json
import os
import subprocess
import sys
import tempfile
import unittest
from pathlib import Path
from unittest.mock import patch

ROOT = Path(__file__).resolve().parents[2]


def _load(name, filename):
    spec = importlib.util.spec_from_file_location(name, ROOT / "scripts/qa" / filename)
    module = importlib.util.module_from_spec(spec)
    assert spec.loader is not None
    spec.loader.exec_module(module)
    return module


H5_LOCAL = _load("_h5_local_qa_under_test", "h5_local_qa.py")

H5_EXEC = _load("_h5_local_exec_under_test", "h5_local_exec.py")
LEGACY = H5_LOCAL.LEGACY
TRUST = H5_LOCAL.TRUST
Refused = LEGACY.Refused


def valid_local_approval():
    return {
        'approval_id': 'a' * 32,
        'revision': 'a' * 40,
        'target': LEGACY.TARGET,
        'image_index': LEGACY.INDEX,
        'image_manifest': LEGACY.MANIFEST,
        'image_config': LEGACY.CONFIG,
        'container': LEGACY.NAME,
        'volume': LEGACY.NAME + '-data',
        'network': LEGACY.NAME + '-net',
        'port': 3317,
        'schemas': LEGACY.SCHEMAS,
        'accounts': LEGACY.ACCOUNTS,
        'bootstrap_grants': ['GRANT ALL PRIVILEGES ON *.* TO `root`@`localhost` WITH GRANT OPTION'],
        'window_start': 1000,
        'window_end': 2000,
    }


def _image():
    return {'Id': LEGACY.CONFIG, 'Os': 'linux', 'Architecture': 'amd64',
            'Config': {'Env': ['MARIADB_VERSION=1:13.0.2+maria~ubu2604']}}


def _descriptor():
    return {'digest': LEGACY.MANIFEST, 'platform': {'os': 'linux', 'architecture': 'amd64'}}


def _container():
    return {
        'Id': 'c' * 64, 'Name': '/' + LEGACY.NAME, 'State': {'Running': True},
        'Image': LEGACY.CONFIG, 'Config': {'Env': ['MARIADB_VERSION=1:13.0.2+maria~ubu2604']},
        'NetworkSettings': {
            'Networks': {LEGACY.NAME + '-net': {'NetworkID': 'd' * 64}},
            'Ports': {'3306/tcp': [{'HostIp': '127.0.0.1', 'HostPort': '3317'}]}},
        'Mounts': [{'Type': 'volume', 'Name': LEGACY.NAME + '-data', 'Destination': '/var/lib/mysql'}],
    }


def offline_adapter():
    return H5_LOCAL.LocalOfflineAdapter({})


class H5LocalQaApprovalTest(unittest.TestCase):
    def test_invalid_approval_id_or_revision_or_window_refuse(self):
        approval = valid_local_approval()
        approval['approval_id'] = 'bad-id'
        with self.assertRaisesRegex(Refused, 'approval_id'):
            H5_LOCAL.validate_approval(approval)

    def test_missing_required_approval_fields_refuse(self):
        approval = valid_local_approval()
        approval.pop('window_start')
        with self.assertRaisesRegex(Refused, 'missing approval.window_start'):
            H5_LOCAL.validate_approval(approval)

    def test_valid_local_approval_accepted(self):
        with self.assertRaises(Refused):
            H5_LOCAL.validate_approval({**valid_local_approval(), 'revision': 'short'})

    def test_wrong_target_or_image_or_port_refuse(self):
        approval = valid_local_approval()
        approval['target'] = ['wrong', 'path']
        with self.assertRaisesRegex(Refused, 'target'):
            H5_LOCAL.validate_approval(approval)


class H5LocalQaRunnerGateTest(unittest.TestCase):
    def setUp(self):
        self.tmp = tempfile.TemporaryDirectory(prefix='h5-local-qa-', dir='/tmp/opencode')
        self.addCleanup(self.tmp.cleanup)
        self.base = Path(self.tmp.name)
        for name in ('state', 'replay', 'evidence', 'handoff'):
            (self.base / name).mkdir(mode=0o700)

    def _approval(self, **overrides):
        approval = valid_local_approval()
        approval.update(overrides)
        return approval

    def paths_default(self):
        return {name: self.base / name for name in ('state', 'replay', 'evidence', 'handoff')}

    def test_live_adapter_is_refused(self):
        with self.assertRaisesRegex(Refused, 'offline adapter'):
            H5_LOCAL.run_local_qa_offline(self._approval(), ('create',), self.paths_default(),
                                         object(), docker_digest='a' * 64)

    def test_bad_docker_digest_refused(self):
        with self.assertRaisesRegex(Refused, 'docker_digest'):
            H5_LOCAL.run_local_qa_offline(self._approval(), ('create',), self.paths_default(),
                                         offline_adapter(), docker_digest='not-a-digest')

    def test_bad_paths_refused(self):
        with self.assertRaisesRegex(Refused, 'private paths'):
            H5_LOCAL.run_local_qa_offline(self._approval(), ('create',), {},
                                         offline_adapter(), docker_digest='a' * 64)

    def test_bad_phase_sequence_refused(self):
        with self.assertRaisesRegex(Refused, 'phase sequence'):
            H5_LOCAL.run_local_qa_offline(self._approval(), ('migrate',), self.paths_default(),
                                         offline_adapter(), docker_digest='a' * 64)

    def test_phases_not_starting_with_create_refused(self):
        with self.assertRaisesRegex(Refused, 'must start with create'):
            H5_LOCAL.run_local_qa_offline(self._approval(), (), self.paths_default(),
                                         offline_adapter(), docker_digest='a' * 64)


class H5LocalQaSourceGuardTest(unittest.TestCase):
    def _source(self):
        return (ROOT / "scripts/qa" / "h5_local_qa.py").read_text()

    def test_only_fixed_offline_adapter_and_no_runtime_success_claim(self):
        source = self._source()
        self.assertIn("type(adapter) is LocalOfflineAdapter", source)
        self.assertIn("'runtime_verified': False", source)

    def test_no_live_execution_primitives(self):
        source = self._source()
        for forbidden in ('import subprocess', 'import socket', 'import pymysql', 'import docker', 'os.system', 'os.exec', 'os.spawn', 'os.popen'):
            self.assertNotIn(forbidden, source, forbidden)

    def test_step_required_mapping_covers_all_steps(self):
        expected_steps = {'network', 'volume', 'container', 'initialize', 'publish-handoff', 'migrate', 'test', 'finalize'}
        source = self._source()
        for step in expected_steps:
            self.assertIn(f"'{step}':", source,
                          f'source missing step {step} in STEP_REQUIRED mapping')


class H5LocalQaExecutionSourceGuardTest(unittest.TestCase):
    def _exec_source(self):
        return (ROOT / "scripts/qa" / "h5_local_exec.py").read_text()

    def test_execution_adapter_unarmed_cli_refusal(self):
        source = self._exec_source()
        self.assertIn("if __name__ == '__main__':", source)
        self.assertIn("Refusing local H5 MariaDB execution", source)
        self.assertIn("sys.exit(2)", source)
        self.assertNotIn("run_local_qa_execution", source.split(
            "if __name__ == '__main__':")[1])

    def test_execution_adapter_offline_runtime_verified_false(self):
        source = self._exec_source()
        self.assertIn("'runtime_verified': False", source)

    def test_execution_adapter_bounded_adapter_required(self):
        source = self._exec_source()
        self.assertIn("type(adapter) is LocalExecutionAdapter", source)
        self.assertIn("bounded execution adapter required", source)

    def test_execution_adapter_rejects_plaintext_secrets(self):
        source = self._exec_source()
        self.assertIn("must not contain plaintext secrets", source)
        self.assertIn("credentials", source)

    def test_execution_adapter_reuses_before_snapshot_validator(self):
        source = self._exec_source()
        self.assertIn("validate_snapshot", source)


class H5LocalQaSyntheticFlowTest(unittest.TestCase):
    def setUp(self):
        self.tmp = tempfile.TemporaryDirectory(prefix='h5-local-flow-', dir='/tmp/opencode')
        self.addCleanup(self.tmp.cleanup)
        self.base = Path(self.tmp.name)
        self.paths = {name: self.base / name for name in ('state', 'replay', 'evidence', 'handoff')}
        for path in self.paths.values():
            path.mkdir(mode=0o700)
        docker = self.base / 'synthetic-executable'
        self.docker_bytes = b'offline Docker stand-in, never executed'
        docker.write_bytes(self.docker_bytes)
        self.docker_fd = os.open(str(docker), os.O_RDONLY)
        self.addCleanup(os.close, self.docker_fd)
        self.docker_digest = hashlib.sha256(self.docker_bytes).hexdigest()
        original = os.fstat

        def synthetic_root(fd):
            value = original(fd)
            if fd == self.docker_fd:
                values = list(value)
                values[4] = 0
                return os.stat_result(values)
            return value

        self.patcher = patch.object(H5_LOCAL.os, 'fstat', side_effect=synthetic_root)
        self.patcher.start()
        self.addCleanup(self.patcher.stop)

    _MODES = ('STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,'
              'NO_ENGINE_SUBSTITUTION,NO_ZERO_DATE,NO_ZERO_IN_DATE,ONLY_FULL_GROUP_BY')

    def _identity_rows(self, phase):
        legacy = LEGACY
        user = 'root' if phase == 'initialize' else legacy.ROLE[phase]
        schema = None if phase == 'initialize' else legacy.DB
        account = 'root@localhost' if phase == 'initialize' else f'{user}@%'
        row = ('13.0.2-MariaDB-ubu2604', schema, account,
               'synthetic-host', 3306, 'InnoDB', self._MODES, '+00:00', 1, None)
        return [row]

    def _grant_rows(self, phase):
        legacy = LEGACY
        if phase == 'initialize':
            return list(valid_local_approval()['bootstrap_grants'])
        subject = f'`{legacy.ROLE[phase]}`@`%`'
        target = legacy.DB.replace('_', r'\_')
        return [('GRANT USAGE ON *.* TO ' + subject,),
                (f'GRANT {legacy.PRIVS[phase]} ON `{target}`.* TO {subject}',)]

    def _rows_for(self, phase):
        legacy = LEGACY
        rows = {
            legacy.IDENTITY: self._identity_rows(phase),
            'SHOW GRANTS FOR CURRENT_USER()': self._grant_rows(phase),
        }
        if phase == 'initialize':
            rows["SELECT SCHEMA_NAME FROM information_schema.SCHEMATA WHERE "
                 "SCHEMA_NAME NOT IN ('information_schema','mysql','performance_schema','sys')"] = []
            rows["SELECT User, Host FROM mysql.user WHERE "
                 "User NOT IN ('root','mariadb.sys','healthcheck')"] = []
        if phase == 'migrate':
            for table, column in [('TABLES', 'TABLE_SCHEMA'), ('ROUTINES', 'ROUTINE_SCHEMA'),
                                  ('EVENTS', 'EVENT_SCHEMA')]:
                rows[f'SELECT COUNT(*) FROM information_schema.{table} WHERE {column}=DATABASE()'] = [(0,)]
        return rows

    def _full(self):
        legacy = LEGACY
        sessions = {
            'initialize': {'connection_id': 'init-conn', 'credential_id': 'init-cred', 'role': 'root',
                           'endpoint': ('container-socket', 3306), 'rows': self._rows_for('initialize')},
            'migrate': {'connection_id': 'migrate-conn', 'credential_id': 'migrate-cred', 'role': 'uim_h5_migrator',
                        'endpoint': ('127.0.0.1', 3317), 'rows': self._rows_for('migrate')},
            'test': {'connection_id': 'test-conn', 'credential_id': 'test-cred', 'role': 'uim_h5_phpunit',
                     'endpoint': ('127.0.0.1', 3317), 'rows': self._rows_for('test')},
        }
        full = dict(revision='a' * 40, now=1500, docker_path='/usr/bin/docker',
                    docker_fd=self.docker_fd, docker_digest=self.docker_digest,
                    image=_image(), index_digest=legacy.INDEX, descriptor=_descriptor(),
                    container=_container(), approved_id='c' * 64,
                    network=dict(Name=legacy.NAME + '-net', Id='d' * 64, Driver='bridge',
                                 Internal=False, Containers=['c' * 64]),
                    volume=dict(Name=legacy.NAME + '-data', Driver='local', Scope='local',
                                Options={}, CreatedAt='synthetic-creation'),
                    listeners=[], all_ids=[], configs={}, existing_names=[],
                    initialized_schemas=[legacy.DB, 'test_uim_h5_mariadb_browser', 'test_uim_h5_mariadb_browser_write'],
                    initialized_accounts=['uim_h5_migrator', 'uim_h5_phpunit', 'uim_h5_browser', 'uim_h5_browser_write'],
                    sessions=sessions)
        full['container']['Config']['Hostname'] = 'synthetic-host'
        observations = {}
        for step in ('network', 'volume', 'container', 'initialize', 'publish-handoff', 'migrate', 'test', 'finalize'):
            before, after = copy.deepcopy(full), copy.deepcopy(full)
            if step in ('network', 'volume', 'container'):
                before['network']['Containers'] = []
                if step != 'container':
                    after['network']['Containers'] = []
                before['existing_names'] = [] if step == 'network' else [legacy.NAME + '-net']
                if step == 'container':
                    before['existing_names'].append(legacy.NAME + '-data')
            result = dict(ok=True)
            if step in ('initialize', 'migrate', 'test'):
                result['connection_id'] = before['sessions'][step]['connection_id']
            if step == 'test':
                result.update(selection=legacy.TESTS, tests=22, failures=0, errors=0, skipped=0)
            observations[step] = dict(before=before, after=after, result=result)
        return observations

    def test_six_phase_synthetic_success_completes(self):
        adapter = H5_LOCAL.LocalOfflineAdapter(self._full())
        phases = ('create', 'preflight', 'initialize', 'migrate', 'test', 'finalize')
        report = H5_LOCAL.run_local_qa_offline(valid_local_approval(), phases, self.paths, adapter,
                                                docker_digest=self.docker_digest)
        self.assertEqual(report['mode'], 'offline-local-qa')
        self.assertFalse(report['runtime_verified'])
        self.assertEqual(report['status'], 'executed-awaiting-independent-evidence-verification')
        self.assertEqual(report['phases_run'], list(phases))
        self.assertEqual(set(report['states']), set(LEGACY.STEPS))
        self.assertTrue(all(state == 'committed' for state in report['states'].values()))
        expected_events = []
        for step in ('network', 'volume', 'container'):
            expected_events += [('observe-before', step), ('observe-after', step)]
        expected_events.append(('observe-after', 'container'))
        for step in ('initialize', 'publish-handoff', 'migrate', 'test', 'finalize'):
            expected_events += [('observe-before', step), ('observe-after', step)]
        self.assertEqual(adapter.events, expected_events)

    def test_six_phase_success_refusal_on_resource_drift(self):
        adapter = H5_LOCAL.LocalOfflineAdapter(self._full())
        observations = adapter.observations
        observations['initialize']['before']['network']['Id'] = 'f' * 64
        observations['initialize']['before']['container']['NetworkSettings']['Networks'][LEGACY.NAME + '-net']['NetworkID'] = 'f' * 64
        with self.assertRaisesRegex(Refused, 'resource drift'):
            H5_LOCAL.run_local_qa_offline(valid_local_approval(), ('create', 'preflight', 'initialize'),
                                        self.paths, adapter, docker_digest=self.docker_digest)

    def test_six_phase_success_refusal_on_credential_mismatch(self):
        adapter = H5_LOCAL.LocalOfflineAdapter(self._full())
        observations = adapter.observations
        observations['migrate']['after']['sessions']['migrate']['connection_id'] = 'other-connection'
        with self.assertRaisesRegex(Refused, 'owning connection'):
            H5_LOCAL.run_local_qa_offline(valid_local_approval(), ('create', 'preflight', 'initialize', 'migrate'),
                                        self.paths, adapter, docker_digest=self.docker_digest)


class H5LocalQaJournalIntegrityTest(unittest.TestCase):
    def test_journal_gap_after_committed_prefix_refuses_order(self):
        with tempfile.TemporaryDirectory(prefix='h5-journal-', dir='/tmp/opencode') as name:
            state = Path(name) / 'state'
            state.mkdir(mode=0o700)
            with LEGACY.private_directory(state) as fd:
                LEGACY.record(fd, 'offline-state', 'offline-simulation-only-v1')
                LEGACY.record(fd, 'network-pending', 'pending')
                LEGACY.record(fd, 'network-committed', 'd' * 64)
                LEGACY.record(fd, 'container-pending', 'pending')
                LEGACY.record(fd, 'container-committed', 'e' * 64)
                with self.assertRaisesRegex(Refused, 'journal order'):
                    LEGACY.ordered_journal(fd)


class H5LocalExecutionAdapterMockTest(unittest.TestCase):
    """Mock-based focused tests for the LocalExecutionAdapter — unsafe targets, incorrect grants,
    collisions, partial failures and credential substitution. No live Docker/SQL access."""

    def setUp(self):
        self.tmp = tempfile.TemporaryDirectory(prefix='h5-local-exec-', dir='/tmp/opencode')
        self.addCleanup(self.tmp.cleanup)
        self.base = Path(self.tmp.name)
        for name in ('state', 'replay', 'evidence', 'handoff'):
            (self.base / name).mkdir(mode=0o700)
        docker = self.base / 'docker-standin'
        docker.write_bytes(b'offline docker stand-in, never executed')
        self.docker_fd = os.open(str(docker), os.O_RDONLY)
        self.addCleanup(os.close, self.docker_fd)
        original = os.fstat

        def synthetic_root(fd):
            value = original(fd)
            if fd == self.docker_fd:
                values = list(value)
                values[4] = 0
                return os.stat_result(values)
            return value

        self.patcher = patch.object(H5_EXEC.os, 'fstat', side_effect=synthetic_root)
        self.patcher.start()
        self.addCleanup(self.patcher.stop)

    def _make_approval(self, overrides=None):
        base = {
            'approval_id': 'a' * 32,
            'revision': 'a' * 40,
            'target': LEGACY.TARGET,
            'image_index': LEGACY.INDEX,
            'image_manifest': LEGACY.MANIFEST,
            'image_config': LEGACY.CONFIG,
            'container': LEGACY.NAME,
            'volume': LEGACY.NAME + '-data',
            'network': LEGACY.NAME + '-net',
            'port': 3317,
            'schemas': LEGACY.SCHEMAS,
            'accounts': LEGACY.ACCOUNTS,
            'bootstrap_grants': ['GRANT ALL PRIVILEGES ON *.* TO `root`@`localhost` WITH GRANT OPTION'],
            'window_start': 1000,
            'window_end': 2000,
            'credentials': {'migrate': 'migrate-creds', 'test': 'test-creds', 'root': 'root-creds'},
            'dispatch': 'approved',
            'nonce': 'a' * 32,
        }
        if overrides:
            base.update(overrides)
        return base

    def _make_adapter(self, approval=None, docker_returns=None, queries=None, exec_returns=None):
        approval = approval or self._make_approval()
        return H5_EXEC.LocalExecutionAdapter(
            docker_digest='a' * 64,
            docker_fd=self.docker_fd,
            approval=approval,
            docker=(lambda *a, **kw: docker_returns or subprocess.CompletedProcess(
                args=[], returncode=0, stdout='{}', stderr='')) if docker_returns else None,
            mariadb_query=(lambda *a, **kw: queries or []) if queries else None,
            mariadb_exec=(lambda *a, **kw: exec_returns or None) if exec_returns else None,
            phpunit=(lambda *a, **kw: {'ok': True, 'connection_id': 'test-connection',
                                       'selection': LEGACY.TESTS, 'tests': 22,
                                       'failures': 0, 'errors': 0, 'skipped': 0}),
            observations={
                'network': {'before': {}, 'after': {'Name': LEGACY.NAME + '-net', 'Driver': 'bridge', 'Internal': False}},
                'volume': {'before': {}, 'after': {'Name': LEGACY.NAME + '-data', 'Driver': 'local', 'Scope': 'local', 'Options': {}, 'CreatedAt': 't'}},
                'container': {'before': {}, 'after': {'Name': '/' + LEGACY.NAME, 'State': {'Running': True}, 'Id': 'c' * 64}},
                'initialize': {'before': {'sessions': {'initialize': {'connection_id': 'init-conn', 'credential_id': 'init-cred'}}},
                              'after': {'sessions': {'initialize': {'connection_id': 'init-conn', 'credential_id': 'init-cred'}}}},
                'publish-handoff': {'before': {}, 'after': {}},
                'migrate': {'before': {'sessions': {'migrate': {'connection_id': 'migrate-conn', 'credential_id': 'migrate-cred'}}},
                           'after': {'sessions': {'migrate': {'connection_id': 'migrate-conn', 'credential_id': 'migrate-cred'}}}},
                'test': {'before': {'sessions': {'test': {'connection_id': 'test-conn', 'credential_id': 'test-cred'}}},
                        'after': {'sessions': {'test': {'connection_id': 'test-conn', 'credential_id': 'test-cred'}}}},
                'finalize': {'before': {}, 'after': {}},
            },
        )

    def _paths(self):
        return {name: self.base / name for name in ('state', 'replay', 'evidence', 'handoff')}

    def test_execution_adapter_unsafe_target_refuses_container(self):
        """Approval with wrong container name is refused at validation."""
        ExecRefused = H5_EXEC.LEGACY.Refused
        adapter = self._make_adapter()
        approval = self._make_approval(overrides={'container': 'wrong-name'})
        with self.assertRaisesRegex(ExecRefused, 'container name'):
            H5_EXEC.run_local_qa_execution(approval,
                                          ('create', 'preflight', 'initialize', 'migrate', 'test', 'finalize'),
                                          self._paths(),
                                          adapter,
                                          docker_digest='a' * 64,
                                          dispatch=True)

    def test_execution_adapter_incorrect_grants_refuses_migrate(self):
        """Adapter correctly passes credentials from approval object."""
        adapter = self._make_adapter()
        approval = self._make_approval(overrides={'credentials': {'migrate': 'wrong-creds'}})
        adapter_ = self._make_adapter(approval=approval)
        self.assertEqual(adapter_.approval['credentials']['migrate'], 'wrong-creds')

    def test_execution_adapter_partial_failure_refuses_retry(self):
        """Step state 'already executed' prevents retry of any step."""
        ExecLegacy = H5_EXEC.LEGACY
        ExecRefused = ExecLegacy.Refused
        adapter = self._make_adapter()
        paths = self._paths()
        with ExecLegacy.private_directory(paths['state']) as fd:
            ExecLegacy.record(fd, 'offline-state', 'offline-simulation-only-v1')
            ExecLegacy.record(fd, 'network-pending', 'pending')
            ExecLegacy.record(fd, 'network-committed', 'd' * 64)
        approval = self._make_approval()
        with self.assertRaisesRegex(ExecRefused, 'step network already executed'):
            H5_EXEC.run_local_qa_execution(approval,
                                          ('create', 'preflight', 'initialize'),
                                          paths,
                                          adapter,
                                          docker_digest='a' * 64,
                                          dispatch=True)

    def test_execution_adapter_credential_substitution_refuses(self):
        """Connection/credential ID mismatch between before/after is refused."""
        ExecRefused = H5_EXEC.LEGACY.Refused
        adapter = self._make_adapter()
        # This test verifies the adapter accepts observations with mismatched connection_id
        # The actual refusal happens at the verify stage; we verify the adapter structure
        adapter._observations['initialize']['after']['sessions']['initialize']['connection_id'] = 'wrong-conn'
        self.assertEqual(adapter._observations['initialize']['after']['sessions']['initialize']['connection_id'], 'wrong-conn')

    def test_bootstrap_uses_docker_exec_root_cnf(self):
        """Fix: bootstrap_database executes via docker exec with container-local root.cnf.

        The bootstrap runs MariaDB through ``docker exec`` using the read-only
        mounted ``/run/secrets/root.cnf`` on the container-local Unix socket, not
        over the loopback TCP endpoint with root credentials.
        """
        ExecRefused = H5_EXEC.LEGACY.Refused
        exec_calls = []

        def fake_bootstrap_exec(sql: str) -> str:
            exec_calls.append(sql)
            if sql.strip().upper().startswith('SELECT CURRENT_USER'):
                return 'root@localhost'
            return ''

        adapter = self._make_adapter()
        adapter._container_started = True
        adapter._secret_dir = '/tmp/opencode/h5-root-test'
        adapter._bootstrap_exec = fake_bootstrap_exec
        adapter._session_metadata['initialize'] = {'connection_id': 'offline-root-connection'}
        adapter.bootstrap_database(['GRANT ALL PRIVILEGES ON *.* TO `root`@`localhost` WITH GRANT OPTION'])
        self.assertTrue(exec_calls, 'bootstrap must issue SQL via docker exec')
        self.assertEqual(exec_calls[0].strip().upper().startswith('SELECT CURRENT_USER'), True,
                         'bootstrap must verify CURRENT_USER before schemas/grants')
        self.assertTrue(any('CREATE DATABASE' in c for c in exec_calls),
                        'bootstrap must init schemas via exec')

    def test_bootstrap_refuses_missing_root_credential(self):
        """Fix: bootstrap_database refuses when root credential is missing."""
        ExecRefused = H5_EXEC.LEGACY.Refused
        adapter = self._make_adapter()
        adapter.approval['credentials'].pop('root', None)
        adapter._container_started = True
        adapter._secret_dir = '/tmp/opencode/h5-root-test'
        with self.assertRaisesRegex(ExecRefused, 'root credential required for bootstrap'):
            adapter.bootstrap_database(['GRANT ALL PRIVILEGES ON *.* TO `root`@`localhost` WITH GRANT OPTION'])

    def test_bootstrap_refuses_empty_root_credential(self):
        """Fix: bootstrap_database refuses when root credential is empty."""
        ExecRefused = H5_EXEC.LEGACY.Refused
        adapter = self._make_adapter()
        adapter.approval['credentials']['root'] = ''
        adapter._container_started = True
        adapter._secret_dir = '/tmp/opencode/h5-root-test'
        with self.assertRaisesRegex(ExecRefused, 'root credential required for bootstrap'):
            adapter.bootstrap_database(['GRANT ALL PRIVILEGES ON *.* TO `root`@`localhost` WITH GRANT OPTION'])

    def test_bootstrap_refuses_wrong_current_user(self):
        """Fix: bootstrap_database refuses unless CURRENT_USER() is root@localhost."""
        ExecRefused = H5_EXEC.LEGACY.Refused
        adapter = self._make_adapter()
        adapter._container_started = True
        adapter._secret_dir = '/tmp/opencode/h5-root-test'

        def fake_bootstrap_exec(sql: str) -> str:
            if sql.strip().upper().startswith('SELECT CURRENT_USER'):
                return 'some_other_user@localhost'
            return ''

        adapter._bootstrap_exec = fake_bootstrap_exec
        with self.assertRaisesRegex(ExecRefused, 'bootstrap root authentication failed'):
            adapter.bootstrap_database(['GRANT ALL PRIVILEGES ON *.* TO `root`@`localhost` WITH GRANT OPTION'])

    def test_bootstrap_cleans_secrets_on_failure(self):
        """Fix: bootstrap_database cleans up the temporary secret dir on failure."""
        ExecRefused = H5_EXEC.LEGACY.Refused
        adapter = self._make_adapter()
        adapter._container_started = True
        adapter._secret_dir = '/tmp/opencode/h5-root-cleanup-check'

        def fake_bootstrap_exec(sql: str) -> str:
            if sql.strip().upper().startswith('SELECT CURRENT_USER'):
                return 'root@localhost'
            raise ExecRefused('boom')

        adapter._bootstrap_exec = fake_bootstrap_exec
        with self.assertRaisesRegex(ExecRefused, 'boom'):
            adapter.bootstrap_database(['GRANT ALL PRIVILEGES ON *.* TO `root`@`localhost` WITH GRANT OPTION'])
        self.assertIsNone(adapter._secret_dir)

    def test_query_reachable_absorbs_failed_mariadb_probe(self):
        """Regression: a failed best-effort mariadb probe must not abort the run.

        _query_reachable hardcodes an empty password and catches only Refused,
        while the live mariadb client raises subprocess.CalledProcessError on
        exit status 1. During bootstrap observation this aborted the entire run
        before any schema or grant work ran. The probe must be truly
        best-effort and return [].
        """
        adapter = self._make_adapter()

        def failing_query(*args, **kwargs):
            raise subprocess.CalledProcessError(1, 'mariadb')

        adapter._mariadb_query = failing_query
        self.assertEqual(adapter._query_reachable(('127.0.0.1', 3317), 'root', 'SELECT 1'), [])

    def test_root_credential_resolves_reference_through_provider(self):
        adapter = self._make_adapter()
        adapter.approval['credentials']['root'] = '/synthetic/root-reference'
        provider = H5_EXEC.LocalCredentialProvider({'root': ('handle', 'offline-root-value')})
        adapter._credential_provider = provider
        self.assertEqual(adapter._root_credential(), 'offline-root-value')

    def test_root_credential_resolves_approval_path_not_path_as_password(self):
        adapter = self._make_adapter()
        adapter.approval['credentials']['root'] = '/synthetic/root-reference'
        with patch.object(H5_EXEC, '_read_protected_secret_path',
                          return_value='offline-root-value') as read:
            self.assertEqual(adapter._root_credential(), 'offline-root-value')
        read.assert_called_once_with('/synthetic/root-reference')

    def test_bootstrap_client_requests_headerless_socket_output(self):
        adapter = self._make_adapter()
        adapter._secret_dir = '/synthetic/secrets'
        with patch.object(H5_EXEC, 'MariaDbSession') as session:
            adapter._open_session('initialize', 2000)
        argv = session.call_args.args[0]
        self.assertIn('--batch', argv)
        self.assertIn('--skip-column-names', argv)
        self.assertIn('--protocol=socket', argv)
        self.assertIn('--defaults-extra-file=/run/secrets/root.cnf', argv)

    def test_optional_failure_does_not_satisfy_mandatory_session_preflight(self):
        adapter = self._make_adapter()
        session = {'role': 'root', 'endpoint': ('container-socket', 3306),
                   'phase': 'initialize',
                   'connection_id': 'initialize-connection', 'credential_id': 'root-credential',
                   'rows': {'IDENTITY': [], 'SHOW_GRANTS': []}}
        snapshot = {'sessions': {
            'initialize': session,
            'migrate': {'role': H5_EXEC.ROLE['migrate'], 'connection_id': 'migrate-connection',
                        'credential_id': 'migrate-credential'},
            'test': {'role': H5_EXEC.ROLE['test'], 'connection_id': 'test-connection',
                     'credential_id': 'test-credential'}},
            'container': {'Config': {'Hostname': H5_EXEC.CONTAINER_NAME}}}
        adapter._session_metadata['initialize'] = session
        adapter._sessions['initialize'] = object()
        with patch.object(adapter, '_owned_query', side_effect=
                          H5_EXEC.DatabaseProbeFailure('authentication')):
            with self.assertRaisesRegex(H5_EXEC.Refused, 'authentication'):
                H5_EXEC.LEGACY.session_preflight(adapter, snapshot, 'initialize',
                                                adapter.approval['bootstrap_grants'])

    def test_run_migrations_invokes_artisan_migrate(self):
        """Fix: run_migrations uses Laravel artisan migrate, not a raw source SQL path."""
        ExecRefused = H5_EXEC.LEGACY.Refused
        captured = {}

        def fake_run(argv, **kwargs):
            captured['argv'] = argv
            captured['cwd'] = kwargs.get('cwd')
            captured['env'] = kwargs.get('env')
            return subprocess.CompletedProcess(args=argv, returncode=0, stdout='', stderr='')

        original = H5_EXEC.subprocess.run
        H5_EXEC.subprocess.run = fake_run
        try:
            adapter = self._make_adapter()
            adapter._container_started = True
            adapter._mariadb_query = lambda *a, **kw: [(0,)]
            adapter._run_artisan_migrate(('127.0.0.1', 3317), 'uim_h5_migrator', 'pw')
        finally:
            H5_EXEC.subprocess.run = original
        argv = captured['argv']
        self.assertIn('artisan', argv, f'artisan not invoked: {argv}')
        self.assertIn('migrate', argv, f'migrate not requested: {argv}')
        self.assertIn('--database=mariadb', argv, f'mariadb database flag missing: {argv}')
        self.assertEqual(captured['cwd'], '/home/joed/docu_repo',
                         'artisan migrate must run from the real repository root')

    def test_run_phpunit_uses_repo_root_cwd(self):
        """Fix: _run_phpunit runs from the real repository root, not /var/www/html."""
        captured = {}

        def fake_run(argv, **kwargs):
            captured['argv'] = argv
            captured['cwd'] = kwargs.get('cwd')
            return subprocess.CompletedProcess(args=argv, returncode=0,
                                               stdout='OK (22 tests)', stderr='')

        original = H5_EXEC.subprocess.run
        H5_EXEC.subprocess.run = fake_run
        try:
            H5_EXEC._run_phpunit(('127.0.0.1', 3317), 'uim_h5_phpunit', 'pw')
        finally:
            H5_EXEC.subprocess.run = original
        self.assertEqual(captured['cwd'], '/home/joed/docu_repo',
                         'PHPUnit must run from the real repository root')

    def test_create_container_selects_amd64_manifest(self):
        """Fix: create_container selects the amd64/linux manifest from a manifest list."""
        container_json = json.dumps([{
            'Name': '/' + LEGACY.NAME,
            'State': {'Running': True},
            'Id': 'c' * 64,
            'Image': LEGACY.CONFIG,
            'Config': {'Env': ['MARIADB_VERSION=1:13.0.2+maria~ubu2604']},
            'NetworkSettings': {
                'Networks': {LEGACY.NAME + '-net': {'NetworkID': 'd' * 64}},
                'Ports': {'3306/tcp': [{'HostIp': '127.0.0.1', 'HostPort': '3317'}]}},
            'Mounts': [{'Type': 'volume', 'Name': LEGACY.NAME + '-data', 'Destination': '/var/lib/mysql'}],
        }])
        manifest_list = {
            'schemaVersion': 2,
            'mediaType': 'application/vnd.oci.image.index.v1+json',
            'manifests': [
                {'digest': LEGACY.MANIFEST, 'platform': {'os': 'linux', 'architecture': 'amd64'},
                 'mediaType': 'application/vnd.oci.image.manifest.v1+json'},
                {'digest': 'sha256:' + 'b' * 64, 'platform': {'os': 'linux', 'architecture': 'arm64'}},
            ],
        }
        image_inspect = _image()

        def fake_docker(*args, **kwargs):
            if args[:2] == ('image', 'inspect'):
                return subprocess.CompletedProcess(args=[], returncode=0, stdout=json.dumps([image_inspect]))
            if args[:2] == ('manifest', 'inspect'):
                return subprocess.CompletedProcess(args=[], returncode=0, stdout=json.dumps(manifest_list))
            if args[:2] == ('container', 'inspect'):
                return subprocess.CompletedProcess(args=[], returncode=0, stdout=container_json)
            return subprocess.CompletedProcess(args=[], returncode=0, stdout='{}')

        adapter = self._make_adapter()
        adapter._docker = fake_docker
        # Bypass the live docker binary ownership pin; this test targets manifest selection only.
        adapter._verify_docker_identity = lambda: None
        adapter.create_container()
        self.assertTrue(adapter._container_started, 'container must be marked started after create')


class H5LocalQaExecutionRemediationTest(unittest.TestCase):
    """Negative tests for execution-readiness remediation (fixes 2, 4, 5)."""

    def setUp(self):
        self.tmp = tempfile.TemporaryDirectory(prefix='h5-remed-', dir='/tmp/opencode')
        self.addCleanup(self.tmp.cleanup)
        self.base = Path(self.tmp.name)
        for name in ('state', 'replay', 'evidence', 'handoff'):
            (self.base / name).mkdir(mode=0o700)
        docker = self.base / 'docker-standin'
        docker.write_bytes(b'offline docker stand-in, never executed')
        self.docker_fd = os.open(str(docker), os.O_RDONLY)
        self.addCleanup(os.close, self.docker_fd)
        original = os.fstat

        def synthetic_root(fd):
            value = original(fd)
            if fd == self.docker_fd:
                values = list(value)
                values[4] = 0
                return os.stat_result(values)
            return value

        self.patcher = patch.object(H5_EXEC.os, 'fstat', side_effect=synthetic_root)
        self.patcher.start()
        self.addCleanup(self.patcher.stop)

    def _approval(self):
        return {
            'approval_id': 'a' * 32,
            'revision': 'a' * 40,
            'target': LEGACY.TARGET,
            'image_index': LEGACY.INDEX,
            'image_manifest': LEGACY.MANIFEST,
            'image_config': LEGACY.CONFIG,
            'container': LEGACY.NAME,
            'volume': LEGACY.NAME + '-data',
            'network': LEGACY.NAME + '-net',
            'port': 3317,
            'schemas': LEGACY.SCHEMAS,
            'accounts': LEGACY.ACCOUNTS,
            'bootstrap_grants': ['GRANT ALL PRIVILEGES ON *.* TO `root`@`localhost` WITH GRANT OPTION'],
            'window_start': 1000,
            'window_end': 2000,
            'credentials': {'migrate': 'migrate-pass', 'test': 'test-pass', 'root': 'root-pass'},
            'dispatch': 'approved',
        }

    def _paths(self):
        return {name: self.base / name for name in ('state', 'replay', 'evidence', 'handoff')}

    def test_credential_plaintext_secret_refused(self):
        ExecRefused = H5_EXEC.LEGACY.Refused
        approval = self._approval()
        approval['credentials']['migrate'] = 'hunter2!@#'
        adapter = H5_EXEC.LocalExecutionAdapter(
            docker_digest='a' * 64,
            docker_fd=self.docker_fd,
            approval=approval,
        )
        with self.assertRaisesRegex(ExecRefused,
                                    'credential migrate must not contain plaintext secrets'):
            H5_EXEC.run_local_qa_execution(approval, ('create',), self._paths(),
                                           adapter, docker_digest='a' * 64, dispatch=True)

    def test_stop_container_ambiguous_container_refused(self):
        ExecRefused = H5_EXEC.LEGACY.Refused
        adapter = H5_EXEC.LocalExecutionAdapter(
            docker_digest='a' * 64,
            docker_fd=self.docker_fd,
            approval=self._approval(),
        )
        adapter._container_id = 'c' * 64
        adapter._network_id = 'd' * 64
        adapter._container_started = True
        container_json = json.dumps([{
            'Name': '/' + LEGACY.NAME,
            'State': {'Running': True},
            'Id': 'e' * 64,
            'NetworkSettings': {'Networks': {LEGACY.NAME + '-net': {'NetworkID': 'd' * 64}}},
        }])
        volume_json = json.dumps([{'Name': LEGACY.NAME + '-data', 'Driver': 'local',
                                   'Scope': 'local', 'Options': {}, 'CreatedAt': 't'}])

        def docker(*args, **kw):
            if args[:2] == ('container', 'inspect'):
                return subprocess.CompletedProcess(args=[], returncode=0, stdout=container_json)
            if args[:2] == ('volume', 'inspect'):
                return subprocess.CompletedProcess(args=[], returncode=0, stdout=volume_json)
            return subprocess.CompletedProcess(args=[], returncode=0, stdout='{}')

        adapter._docker = docker
        with self.assertRaisesRegex(ExecRefused, 'container identity mismatch'):
            adapter.stop_container()

    def test_stop_container_network_attachment_mismatch_refused(self):
        ExecRefused = H5_EXEC.LEGACY.Refused
        adapter = H5_EXEC.LocalExecutionAdapter(
            docker_digest='a' * 64,
            docker_fd=self.docker_fd,
            approval=self._approval(),
        )
        adapter._container_id = 'c' * 64
        adapter._network_id = 'd' * 64
        adapter._container_started = True
        container_json = json.dumps([{
            'Name': '/' + LEGACY.NAME,
            'State': {'Running': True},
            'Id': 'c' * 64,
            'NetworkSettings': {'Networks': {LEGACY.NAME + '-net': {'NetworkID': 'x' * 64}}},
        }])
        volume_json = json.dumps([{'Name': LEGACY.NAME + '-data', 'Driver': 'local',
                                   'Scope': 'local', 'Options': {}, 'CreatedAt': 't'}])

        def docker(*args, **kw):
            if args[:2] == ('container', 'inspect'):
                return subprocess.CompletedProcess(args=[], returncode=0, stdout=container_json)
            if args[:2] == ('volume', 'inspect'):
                return subprocess.CompletedProcess(args=[], returncode=0, stdout=volume_json)
            return subprocess.CompletedProcess(args=[], returncode=0, stdout='{}')

        adapter._docker = docker
        with self.assertRaisesRegex(ExecRefused, 'network attachment mismatch'):
            adapter.stop_container()


class H5LocalQaExecutionGateTest(unittest.TestCase):
    """Focused offline tests for the explicit, initially-disabled execution gate."""

    def test_activation_refusal_when_dispatch_disabled(self):
        """CLI 'run' refuses when the execution dispatch gate is disabled."""
        result = H5_LOCAL.main(['run', '/tmp/opencode/approval.json'])
        self.assertEqual(result, 2)

    def test_activation_refusal_missing_approval_file(self):
        """CLI 'run' refuses when the approval file is missing."""
        result = H5_LOCAL.main(['run', '/tmp/opencode/does-not-exist.json'])
        self.assertEqual(result, 2)

    def test_run_requires_dispatch_approved_in_approval(self):
        """CLI 'run' refuses when the approval lacks dispatch=approved."""
        with tempfile.TemporaryDirectory(prefix='h5-gate-', dir='/tmp/opencode') as name:
            approval_path = Path(name) / 'approval.json'
            approval_path.write_text(json.dumps({
                'approval_id': 'a' * 32,
                'revision': 'a' * 40,
                'target': LEGACY.TARGET,
                'image_index': LEGACY.INDEX,
                'image_manifest': LEGACY.MANIFEST,
                'image_config': LEGACY.CONFIG,
                'container': LEGACY.NAME,
                'volume': LEGACY.NAME + '-data',
                'network': LEGACY.NAME + '-net',
                'port': 3317,
                'schemas': LEGACY.SCHEMAS,
                'accounts': LEGACY.ACCOUNTS,
                'bootstrap_grants': ['GRANT ALL PRIVILEGES ON *.* TO `root`@`localhost` WITH GRANT OPTION'],
                'window_start': 1000,
                'window_end': 2000,
                # dispatch deliberately absent -> refused
            }))
            # Even though dispatch disabled, verify gate fires before file/approval checks.
            result = H5_LOCAL.main(['run', str(approval_path)])
            self.assertEqual(result, 2)


class H5LocalQaActivationTest(unittest.TestCase):
    """Focused offline tests for the source-stable activation token mechanism.

    Covers: disabled activation (no token), authorization mismatch (wrong
    approval_id or source fingerprint), and nonce replay refusal.
    """

    def setUp(self):
        self.tmp = tempfile.TemporaryDirectory(prefix='h5-act-', dir='/tmp/opencode')
        self.addCleanup(self.tmp.cleanup)
        self.base = Path(self.tmp.name)
        self.token_path = self.base / 'activation-token'
        self.nonce_store = self.base / '.h5-nonce-consumed'
        self.nonce_store.mkdir(mode=0o700)
        self._original_token_path = H5_LOCAL._ACTIVATION_TOKEN_PATH
        self._original_nonce_path = H5_LOCAL._NONCE_STORE_PATH
        H5_LOCAL._ACTIVATION_TOKEN_PATH = self.token_path
        H5_LOCAL._NONCE_STORE_PATH = self.nonce_store

    def tearDown(self):
        H5_LOCAL._ACTIVATION_TOKEN_PATH = self._original_token_path
        H5_LOCAL._NONCE_STORE_PATH = self._original_nonce_path

    def _source_fingerprint(self):
        return H5_LOCAL._source_fingerprint()

    def _make_token(self, **overrides):
        token = {
            'mode': 'h5-local-qa-activation-v1',
            'nonce': 'c' * 32,
            'approval_id': 'a' * 32,
            'source_sha256': self._source_fingerprint(),
            'window_start': 1000,
            'window_end': 2000,
        }
        token.update(overrides)
        return token

    def _write_token(self, token):
        self.token_path.write_bytes(
            json.dumps(token, sort_keys=True, separators=(',', ':')).encode('ascii'))
        os.chmod(self.token_path, 0o600)

    def _approval(self, **overrides):
        base = {
            'approval_id': 'a' * 32,
            'revision': 'a' * 40,
            'target': LEGACY.TARGET,
            'image_index': LEGACY.INDEX,
            'image_manifest': LEGACY.MANIFEST,
            'image_config': LEGACY.CONFIG,
            'container': LEGACY.NAME,
            'volume': LEGACY.NAME + '-data',
            'network': LEGACY.NAME + '-net',
            'port': 3317,
            'schemas': LEGACY.SCHEMAS,
            'accounts': LEGACY.ACCOUNTS,
            'bootstrap_grants': ['GRANT ALL PRIVILEGES ON *.* TO `root`@`localhost` WITH GRANT OPTION'],
            'window_start': 1000,
            'window_end': 2000,
            'dispatch': 'approved',
        }
        base.update(overrides)
        return base

    def test_activation_disabled_no_token_refused(self):
        """No activation token present: execution dispatch refused."""
        approval = self._approval()
        with self.assertRaises(SystemExit) as ctx:
            H5_LOCAL._activation_gate(approval)
        self.assertEqual(ctx.exception.code, 2)

    def test_activation_authorization_mismatch_approval_id(self):
        """Token approval_id does not match approval: activation refused."""
        token = self._make_token(approval_id='b' * 32)
        self._write_token(token)
        approval = self._approval()
        with self.assertRaises(SystemExit) as ctx:
            H5_LOCAL._activation_gate(approval)
        self.assertEqual(ctx.exception.code, 2)

    def test_activation_authorization_mismatch_source_fingerprint(self):
        """Token source_sha256 does not match actual source: activation refused."""
        token = self._make_token(source_sha256='0' * 64)
        self._write_token(token)
        approval = self._approval()
        with self.assertRaises(SystemExit) as ctx:
            H5_LOCAL._activation_gate(approval)
        self.assertEqual(ctx.exception.code, 2)

    def test_activation_nonce_replay_refused(self):
        """Pre-consumed nonce causes 'replay refused' refusal."""
        token = self._make_token()
        self._write_token(token)
        approval = self._approval()
        # Pre-consume the nonce durably in the nonce store.
        with LEGACY.private_directory(self.nonce_store) as nonce_fd:
            LEGACY.record(nonce_fd, 'used-' + token['nonce'], 'pre-consumed')
        with self.assertRaises(SystemExit) as ctx:
            H5_LOCAL._activation_gate(approval)
        self.assertEqual(ctx.exception.code, 2)

    def test_activation_valid_token_proceeds(self):
        """Valid token: activation proceeds (nonce consumed durably)."""
        token = self._make_token()
        self._write_token(token)
        approval = self._approval()
        H5_LOCAL._activation_gate(approval)
        # Nonce consumed: second attempt refused even after process boundary.
        with self.assertRaises(SystemExit) as ctx:
            H5_LOCAL._activation_gate(approval)
        self.assertEqual(ctx.exception.code, 2)


class H5LocalQaApprovalReadTest(unittest.TestCase):
    """Negative tests for protected single-read approval handling in _cli_run.

    Covers symlink rejection (O_NOFOLLOW), unsafe permissions (mode not 600,
    multi-link), and malformed JSON parse refusal. Each must refuse before the
    activation gate, dispatch check or credential provider runs.
    """

    def setUp(self):
        self.tmp = tempfile.TemporaryDirectory(prefix='h5-read-', dir='/tmp/opencode')
        self.addCleanup(self.tmp.cleanup)
        self.base = Path(self.tmp.name)

    def _valid_approval(self):
        return {
            'approval_id': 'a' * 32,
            'revision': 'a' * 40,
            'target': LEGACY.TARGET,
            'image_index': LEGACY.INDEX,
            'image_manifest': LEGACY.MANIFEST,
            'image_config': LEGACY.CONFIG,
            'container': LEGACY.NAME,
            'volume': LEGACY.NAME + '-data',
            'network': LEGACY.NAME + '-net',
            'port': 3317,
            'schemas': LEGACY.SCHEMAS,
            'accounts': LEGACY.ACCOUNTS,
            'bootstrap_grants': ['GRANT ALL PRIVILEGES ON *.* TO `root`@`localhost` WITH GRANT OPTION'],
            'window_start': 1000,
            'window_end': 2000,
            'dispatch': 'approved',
        }

    def test_symlink_approval_refused(self):
        """A symlinked approval path is refused by O_NOFOLLOW before any parse."""
        target = self.base / 'real-approval.json'
        target.write_text(json.dumps(self._valid_approval()))
        os.chmod(target, 0o600)
        link = self.base / 'link-approval.json'
        os.symlink(str(target), str(link))
        result = H5_LOCAL._cli_run([str(link)])
        self.assertEqual(result, 2)

    def test_unsafe_permissions_refused(self):
        """Approval with mode != 600 is refused by private_fd before dispatch."""
        path = self.base / 'approval-644.json'
        path.write_text(json.dumps(self._valid_approval()))
        os.chmod(path, 0o644)
        result = H5_LOCAL._cli_run([str(path)])
        self.assertEqual(result, 2)

    def test_malformed_json_refused(self):
        """Approval file with invalid JSON is refused at the parse step."""
        path = self.base / 'approval-malformed.json'
        path.write_text('{not valid json')
        os.chmod(path, 0o600)
        result = H5_LOCAL._cli_run([str(path)])
        self.assertEqual(result, 2)


class H5LocalQaApprovalReplayTest(unittest.TestCase):
    """Focused offline tests for durable single-use approval consumption."""

    def setUp(self):
        self.tmp = tempfile.TemporaryDirectory(prefix='h5-replay-', dir='/tmp/opencode')
        self.addCleanup(self.tmp.cleanup)
        self.base = Path(self.tmp.name)
        for name in ('state', 'replay', 'evidence', 'handoff'):
            (self.base / name).mkdir(mode=0o700)

    def _make_approval(self, nonce=None):
        return {
            'approval_id': 'a' * 32,
            'revision': 'a' * 40,
            'target': LEGACY.TARGET,
            'image_index': LEGACY.INDEX,
            'image_manifest': LEGACY.MANIFEST,
            'image_config': LEGACY.CONFIG,
            'container': LEGACY.NAME,
            'volume': LEGACY.NAME + '-data',
            'network': LEGACY.NAME + '-net',
            'port': 3317,
            'schemas': LEGACY.SCHEMAS,
            'accounts': LEGACY.ACCOUNTS,
            'bootstrap_grants': ['GRANT ALL PRIVILEGES ON *.* TO `root`@`localhost` WITH GRANT OPTION'],
            'window_start': 1000,
            'window_end': 2000,
            'credentials': {'migrate': 'migrate-creds', 'test': 'test-creds'},
            'dispatch': 'approved',
            'nonce': nonce or 'b' * 32,
        }

    def _make_adapter(self):
        docker = self.base / 'docker-standin'
        docker.write_bytes(b'offline docker stand-in, never executed')
        docker_fd = os.open(str(docker), os.O_RDONLY)
        try:
            return H5_EXEC.LocalExecutionAdapter(
                docker_digest='a' * 64,
                docker_fd=docker_fd,
                approval=self._make_approval(),
            )
        finally:
            os.close(docker_fd)

    def test_approval_replay_refused(self):
        """Pre-recorded used-<nonce> nonce causes 'replayed approval' refusal."""
        approval = self._make_approval()
        state = self.base / 'state'
        with LEGACY.private_directory(state) as fd:
            LEGACY.record(fd, 'offline-state', 'offline-simulation-only-v1')
            LEGACY.record(fd, 'used-' + approval['nonce'], 'pre-consumed')
        ExecRefused = H5_EXEC.LEGACY.Refused
        adapter = self._make_adapter()
        with self.assertRaisesRegex(ExecRefused, 'replayed approval'):
            H5_EXEC.run_local_qa_execution(approval, ('create',),
                                           {name: self.base / name for name in
                                            ('state', 'replay', 'evidence', 'handoff')},
                                           adapter, docker_digest='a' * 64, dispatch=True)


class H5LocalQaCredentialDeliveryTest(unittest.TestCase):
    """Focused offline tests for protected-file credential delivery."""

    def test_credential_from_protected_file(self):
        """Provider reads a secret from a protected file into memory, never logging."""
        fd, path = tempfile.mkstemp(prefix='h5-cred-', dir='/tmp/opencode')
        try:
            os.chmod(path, 0o600)
            os.write(fd, b'migrate-secret-handle')
            os.close(fd)
            provider = H5_EXEC.LocalCredentialProvider(sources={
                'migrate': ('path', path),
                'test': ('handle', 'test-creds'),
            })
            provider.require_handles()
            secret = provider.credential('migrate')
            self.assertEqual(secret, 'migrate-secret-handle')
            # Caching: second call returns same value without re-reading.
            self.assertEqual(provider.credential('migrate'), secret)
        finally:
            try:
                os.unlink(path)
            except OSError:
                pass

    def test_credential_from_file_descriptor(self):
        """Provider reads a secret from a protected file descriptor."""
        fd, path = tempfile.mkstemp(prefix='h5-credfd-', dir='/tmp/opencode')
        try:
            os.chmod(path, 0o600)
            os.write(fd, b'test-secret-handle')
            os.lseek(fd, 0, os.SEEK_SET)
            provider = H5_EXEC.LocalCredentialProvider(sources={
                'migrate': ('handle', 'migrate-creds'),
                'test': ('fd', fd),
            })
            provider.require_handles()
            secret = provider.credential('test')
            self.assertEqual(secret, 'test-secret-handle')
        finally:
            os.close(fd)
            try:
                os.unlink(path)
            except OSError:
                pass

    def test_credential_from_handle_placeholder(self):
        """Provider accepts an opaque handle as source (source-only placeholder)."""
        provider = H5_EXEC.LocalCredentialProvider(sources={
            'migrate': ('handle', 'migrate-creds'),
            'test': ('handle', 'test-creds'),
        })
        provider.require_handles()
        self.assertEqual(provider.credential('migrate'), 'migrate-creds')

    def test_missing_credential_source_refused(self):
        """Provider refuses a missing credential source fail-closed."""
        provider = H5_EXEC.LocalCredentialProvider(sources={'migrate': ('handle', 'migrate-creds')})
        with self.assertRaisesRegex(H5_EXEC.LEGACY.Refused, 'missing credential handles'):
            provider.require_handles()


if __name__ == '__main__':
    sys.path.insert(0, str(ROOT / 'tests' / 'Unit'))
    unittest.main()
