"""Mandatory H5 observations using synthetic Docker/SQL transports only."""
import copy
import importlib.util
import json
import subprocess
import unittest
from pathlib import Path
from unittest.mock import Mock, patch


spec = importlib.util.spec_from_file_location(
    'h5_live_under_test', Path(__file__).resolve().parents[2] / 'scripts/qa/h5_local_exec.py')
H5 = importlib.util.module_from_spec(spec)
spec.loader.exec_module(H5)


def approval():
    return {'revision': 'a' * 40, 'window_start': 1000, 'window_end': 2000,
            'credentials': {'root': 'root-fixture', 'migrate': 'migrate-fixture',
                            'test': 'test-fixture'},
            'bootstrap_grants': list(H5.BOOTSTRAP_GRANTS)}


class Connection:
    def __init__(self, number, phase):
        self.number, self.phase = number, phase
        self.calls = []
        self.closed = False

    def query(self, sql):
        self.calls.append(sql)
        if sql == 'SELECT CONNECTION_ID()':
            return [(self.number,)]
        if sql == H5.LEGACY.IDENTITY:
            return [('13.0.2-MariaDB-ubu2604', None if self.phase == 'initialize' else H5.DB,
                     'root@localhost' if self.phase == 'initialize' else H5.ROLE[self.phase] + '@%',
                     H5.NAME, 3306, 'InnoDB',
                     'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION,'
                     'NO_ZERO_DATE,NO_ZERO_IN_DATE,ONLY_FULL_GROUP_BY', '+00:00', 1, None)]
        if sql == 'SHOW GRANTS FOR CURRENT_USER()':
            return [(g,) for g in (H5.BOOTSTRAP_GRANTS if self.phase == 'initialize' else
                                  H5.MIGRATE_GRANTS if self.phase == 'migrate' else H5.TEST_GRANTS)]
        if sql == 'SELECT CURRENT_USER()':
            return [('root@localhost',)]
        if 'COUNT(*)' in sql:
            return [(0,)]
        return []

    def close(self):
        self.closed = True


class LiveObservationTest(unittest.TestCase):
    def setUp(self):
        self.process = patch.object(H5.subprocess, 'run', side_effect=AssertionError('no live process'))
        self.process.start()
        self.addCleanup(self.process.stop)
        self.popen = patch.object(H5.subprocess, 'Popen', side_effect=AssertionError('no live process'))
        self.popen.start()
        self.addCleanup(self.popen.stop)
        self.clock = patch.object(H5.time, 'time', return_value=1500)
        self.clock.start()
        self.addCleanup(self.clock.stop)
        self.adapter = H5.LocalExecutionAdapter('a' * 64, -1, approval(), docker=Mock())
        self.adapter._container_id = 'c' * 64
        self.adapter._network_id = 'd' * 64
        self.adapter._container_started = True
        self.adapter._secret_dir = '/synthetic/root-secrets'
        self.connections = {phase: Connection(i, phase)
                            for i, phase in enumerate(('initialize', 'migrate', 'test'), 31)}
        self.factory = patch.object(self.adapter, '_open_session',
                                    side_effect=lambda phase, deadline: self.connections[phase],
                                    create=True)
        self.factory_mock = self.factory.start()
        self.addCleanup(self.factory.stop)

    def test_phase_binding_and_owning_connection_survive_multiple_queries(self):
        sessions = self.adapter._observe_sessions('initialize', 'after')
        for phase, session in sessions.items():
            self.adapter.query(session, H5.LEGACY.IDENTITY)
            self.adapter.query(session, 'SHOW GRANTS FOR CURRENT_USER()')
            self.assertEqual(session['phase'], phase)
            self.assertEqual(session['connection_id'], 'c' * 64 + ':' + str(self.connections[phase].number))
        again = self.adapter._observe_sessions('migrate', 'before')
        self.assertEqual(again, sessions)
        self.assertEqual(self.factory_mock.call_count, 3)

    def test_prebootstrap_pending_accounts_are_not_claimed_as_connections(self):
        sessions = self.adapter._observe_sessions('initialize', 'before')
        self.assertIsNone(sessions['migrate']['connection_id'])
        self.assertIsNone(sessions['test']['connection_id'])
        self.assertEqual(self.factory_mock.call_count, 1)
        with self.assertRaisesRegex(H5.Refused, 'not connected'):
            self.adapter.query(sessions['test'], H5.LEGACY.IDENTITY)

    def test_phase_endpoint_role_database_and_credential_substitution_refuse(self):
        session = self.adapter._observe_sessions('initialize', 'after')['test']
        for key, value in [('phase', 'migrate'), ('role', H5.ROLE['migrate']),
                           ('endpoint', ('127.0.0.1', 3316)), ('database', 'mysql'),
                           ('credential_id', 'substituted'), ('connection_id', 'substituted')]:
            with self.subTest(key=key), self.assertRaises(H5.Refused):
                self.adapter.query({**session, key: value}, H5.LEGACY.IDENTITY)

    def test_changed_server_connection_is_not_adopted(self):
        session = self.adapter._observe_sessions('initialize', 'before')['initialize']
        self.connections['initialize'].number += 1
        with self.assertRaisesRegex(H5.Refused, 'owning connection'):
            self.adapter.query(session, H5.LEGACY.IDENTITY)

    def test_bootstrap_uses_owner_and_preserves_secrets_until_verification(self):
        self.adapter._observe_sessions('initialize', 'before')
        with patch.object(self.adapter, '_cleanup_secrets') as cleanup:
            result = self.adapter.bootstrap_database(H5.BOOTSTRAP_GRANTS)
            self.assertEqual(result['connection_id'], 'c' * 64 + ':31')
            cleanup.assert_not_called()
            self.adapter.finish_bootstrap_verification()
            cleanup.assert_called_once()
        self.assertTrue(self.connections['initialize'].closed)
        self.assertTrue(any(sql.startswith('CREATE DATABASE') for sql in self.connections['initialize'].calls))

    def test_readiness_retries_only_initial_startup(self):
        with patch.object(self.adapter, '_open_session', side_effect=[
                H5.DatabaseProbeFailure('startup'), self.connections['initialize']]) as start, \
                patch.object(H5.time, 'sleep'):
            self.adapter._observe_sessions('initialize', 'before')
        self.assertEqual(start.call_count, 2)

    def test_authentication_unexpected_and_deadline_fail_closed(self):
        for kind in ('authentication', 'unexpected'):
            with self.subTest(kind=kind), patch.object(self.adapter, '_open_session',
                    side_effect=H5.DatabaseProbeFailure(kind)) as start, \
                    self.assertRaisesRegex(H5.Refused, kind):
                self.adapter._observe_sessions('initialize', 'before')
            self.assertEqual(start.call_count, 1)
        with patch.object(self.adapter, '_open_session',
                          side_effect=H5.DatabaseProbeFailure('startup')), \
                patch.object(H5.time, 'sleep'), \
                patch.object(H5.time, 'monotonic', side_effect=[0, 0, 31]), \
                self.assertRaisesRegex(H5.Refused, 'readiness deadline'):
            self.adapter._observe_sessions('initialize', 'before')

    def test_existing_connection_failure_is_never_retried(self):
        session = self.adapter._observe_sessions('initialize', 'before')['initialize']
        self.connections['initialize'].query = Mock(side_effect=H5.DatabaseProbeFailure('startup'))
        with self.assertRaises(H5.Refused):
            self.adapter.query(session, H5.LEGACY.IDENTITY)
        self.assertEqual(self.factory_mock.call_count, 1)

    def test_migration_and_test_effects_refuse_unowned_subprocesses(self):
        with patch.object(self.adapter, '_run_artisan_migrate') as migrate, \
                patch.object(self.adapter, '_phpunit') as phpunit:
            for effect in (self.adapter.run_migrations, self.adapter.run_phpunit):
                with self.assertRaisesRegex(H5.Refused, 'owning connection'):
                    effect()
            migrate.assert_not_called()
            phpunit.assert_not_called()


class ProbeProtocolTest(unittest.TestCase):
    def test_error_classification_is_numeric_and_sanitized(self):
        for stderr, kind in [
                ('ERROR 2002 (HY000): socket unavailable (2)', 'startup'),
                ('ERROR 2003 (HY000): connection refused (111)', 'startup'),
                ('ERROR 1045 (28000): access denied private-detail', 'authentication'),
                ('ERROR 1698 (28000): access denied', 'authentication'),
                ('ERROR 2013 (HY000): connection lost', 'unexpected'),
                ('ERROR 2002 (HY000): permission denied (13)', 'unexpected'),
                ('docker exec failed private-detail', 'unexpected')]:
            with self.subTest(stderr=stderr):
                error = H5.DatabaseProbeFailure.from_stderr(stderr)
                self.assertEqual(error.kind, kind)
                self.assertNotIn('private-detail', str(error))

    def test_cli_rows_are_typed_only_for_known_probe_columns(self):
        row = ('13.0.2-MariaDB-ubu2604\tNULL\troot@localhost\thost\t3306\tInnoDB\t'
               'STRICT_TRANS_TABLES\t+00:00\t1\tNULL\n')
        values = H5._decode_rows(H5.LEGACY.IDENTITY, row)[0]
        self.assertIsNone(values[1])
        self.assertIsNone(values[9])
        self.assertEqual((values[4], values[8]), (3306, 1))
        self.assertEqual(H5._decode_rows('SELECT CONNECTION_ID()', '42\n'), [(42,)])
        self.assertEqual(H5._decode_rows('SHOW GRANTS FOR CURRENT_USER()', 'NULL\n'), [('NULL',)])


if __name__ == '__main__':
    unittest.main()
