"""H5 library-only rehearsal; synthetic observations, no Docker/SQL/process adapter."""
import copy
import hashlib
import os
import stat
import tempfile
import unittest
from pathlib import Path
from unittest.mock import patch

import h5_mariadb_test as contracts

H5 = contracts.MODULE


def session(phase):
    user = 'root' if phase == 'initialize' else H5.ROLE[phase]
    identity = ('13.0.2-MariaDB-ubu2604', None if phase == 'initialize' else H5.DB,
                'root@localhost' if phase == 'initialize' else user+'@%',
                'synthetic-host', 3306, 'InnoDB',
                'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION,NO_ZERO_DATE,NO_ZERO_IN_DATE,ONLY_FULL_GROUP_BY',
                '+00:00', 1, None)
    grants = [('GRANT ALL PRIVILEGES ON *.* TO `root`@`localhost` WITH GRANT OPTION',)] if phase == 'initialize' else [
        (f'GRANT USAGE ON *.* TO `{user}`@`%`',),
        (f'GRANT {H5.PRIVS[phase]} ON `{H5.DB.replace("_", chr(92)+"_")}`.* TO `{user}`@`%`',)]
    rows = {H5.IDENTITY: [identity], 'SHOW GRANTS FOR CURRENT_USER()': grants}
    if phase == 'initialize':
        rows["SELECT SCHEMA_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME NOT IN ('information_schema','mysql','performance_schema','sys')"] = []
        rows["SELECT User, Host FROM mysql.user WHERE User NOT IN ('root','mariadb.sys','healthcheck')"] = []
    if phase == 'migrate':
        for table, column in [('TABLES', 'TABLE_SCHEMA'), ('ROUTINES', 'ROUTINE_SCHEMA'), ('EVENTS', 'EVENT_SCHEMA')]:
            rows[f'SELECT COUNT(*) FROM information_schema.{table} WHERE {column}=DATABASE()'] = [(0,)]
    return dict(role=user, credential_id=phase+'-synthetic', connection_id=phase+'-connection',
                endpoint=('container-socket', 3306) if phase == 'initialize' else ('127.0.0.1', 3317), rows=rows)


class H5RuntimeTest(unittest.TestCase):
    def setUp(self):
        self.tmp = tempfile.TemporaryDirectory(prefix='h5-runtime-', dir='/tmp/opencode')
        self.addCleanup(self.tmp.cleanup)
        self.base = Path(self.tmp.name)
        self.paths = {name: self.base / name for name in ('state', 'replay', 'evidence', 'handoff')}
        for path in self.paths.values():
            path.mkdir(mode=0o700)
        docker = self.base / 'synthetic-executable'
        docker.write_bytes(b'offline Docker stand-in, never executed')
        self.docker_fd = os.open(docker, os.O_RDONLY)
        self.addCleanup(os.close, self.docker_fd)
        self.pin = hashlib.sha256(docker.read_bytes()).hexdigest()
        self.issuer = contracts.Ed25519PrivateKey.generate()
        self.counter = 0
        original = os.fstat
        def synthetic_root(fd):
            value = original(fd)
            if fd == self.docker_fd:
                values = list(value)
                values[4] = 0
                return os.stat_result(values)
            return value
        self.patcher = patch.object(H5.os, 'fstat', side_effect=synthetic_root)
        self.patcher.start()
        self.addCleanup(self.patcher.stop)
        helper = contracts.H5MariaDbWrapperTest()
        self.full = dict(revision='a'*40, now=1500, docker_path='/usr/bin/docker',
            docker_fd=self.docker_fd, docker_digest=self.pin,
            image=helper._make_image(), index_digest=H5.INDEX, descriptor=helper._make_descriptor(),
            container=helper._make_container(), approved_id='c'*64,
            network=dict(Name=H5.NAME+'-net', Id='d'*64, Driver='bridge', Internal=False, Containers=['c'*64]),
            volume=dict(Name=H5.NAME+'-data', Driver='local', Scope='local', Options={}, CreatedAt='synthetic-creation'),
            listeners=[], all_ids=[], configs={}, existing_names=[],
            initialized_schemas=[H5.DB, 'test_uim_h5_mariadb_browser', 'test_uim_h5_mariadb_browser_write'],
            initialized_accounts=['uim_h5_migrator', 'uim_h5_phpunit', 'uim_h5_browser', 'uim_h5_browser_write'],
            sessions={phase: session(phase) for phase in ('initialize', 'migrate', 'test')})
        self.full['container']['Config']['Hostname'] = 'synthetic-host'
        self.observations = {}
        for step in ('network', 'volume', 'container', 'initialize', 'publish-handoff', 'migrate', 'test', 'finalize'):
            before, after = copy.deepcopy(self.full), copy.deepcopy(self.full)
            if step in ('network', 'volume', 'container'):
                before['network']['Containers'] = []
                if step != 'container':
                    after['network']['Containers'] = []
                before['existing_names'] = [] if step == 'network' else [H5.NAME+'-net']
                if step == 'container':
                    before['existing_names'].append(H5.NAME+'-data')
            result = dict(ok=True)
            if step in ('initialize', 'migrate', 'test'):
                result['connection_id'] = before['sessions'][step]['connection_id']
            if step == 'test':
                result.update(selection=H5.TESTS[:], tests=22, failures=0, errors=0, skipped=0)
            self.observations[step] = dict(before=before, after=after, result=result)

    def adapter(self):
        self.assertTrue(hasattr(H5, 'OfflineAdapter'), 'missing fixed offline adapter')
        return H5.OfflineAdapter(copy.deepcopy(self.observations))

    def run_operation(self, operation, adapter=None, **changes):
        self.counter += 1
        scope = ['test', *H5.TESTS] if operation == 'test' else operation
        claims = dict(nonce=f'{self.counter:032x}', revision='a'*40, target=H5.TARGET[:],
                      scope=scope, start=1000, end=2000)
        approval = dict(public_key=self.issuer.public_key(), claims=claims,
                        signature=self.issuer.sign(b'UIM/H5/v1\0'+H5.encoded(claims)),
                        revision='a'*40, now=1500)
        approval.update(changes)
        return H5.rehearse(operation, self.paths, approval, adapter or self.adapter(),
                           docker_digest=self.pin,
                           bootstrap_grants=session('initialize')['rows']['SHOW GRANTS FOR CURRENT_USER()'])

    def advance(self, until='test'):
        for operation in ('create', 'initialize', 'migrate', 'test'):
            self.run_operation(operation)
            if operation == until:
                break

    def states(self):
        with H5.private_directory(self.paths['state']) as fd:
            return H5.evidence_summary(fd)

    def test_full_sequence_is_explicitly_simulation_not_runtime_success(self):
        self.advance()
        result = self.run_operation('finalize')
        self.assertEqual(result['mode'], 'offline-simulation')
        self.assertFalse(result['runtime_verified'])
        self.assertEqual(result['status'], 'executed-awaiting-independent-evidence-verification')
        self.assertEqual(set(result['states'].values()), {'committed'})

    def test_create_orders_checks_before_each_simulated_effect(self):
        adapter = self.adapter()
        self.run_operation('create', adapter)
        for step in ('network', 'volume', 'container'):
            events = [event for event in adapter.events if event[1] == step]
            self.assertEqual([event[0] for event in events], ['observe-before', 'simulate', 'observe-after'])

    def test_no_adapter_or_custom_effect_adapter_is_accepted(self):
        for adapter in (None, object(), lambda: None):
            with self.subTest(adapter=type(adapter).__name__):
                with self.assertRaisesRegex(H5.Refused, 'offline adapter'):
                    H5.rehearse('create', self.paths, {}, adapter, docker_digest=self.pin)

    def test_missing_observation_check_refuses_before_effect(self):
        del self.observations['network']['before']['descriptor']
        adapter = self.adapter()
        with self.assertRaises((KeyError, H5.Refused)):
            self.run_operation('create', adapter)
        self.assertNotIn(('simulate', 'network'), adapter.events)

    def test_bad_docker_pin_refuses_before_simulation(self):
        self.observations['network']['before']['docker_digest'] = '0'*64
        with self.assertRaises(H5.Refused):
            self.run_operation('create')

    def test_bad_platform_refuses_before_simulation(self):
        self.observations['network']['before']['descriptor']['platform']['architecture'] = 'arm64'
        with self.assertRaisesRegex(H5.Refused, 'registry platform'):
            self.run_operation('create')

    def collision(self, field, value):
        adapter = self.adapter()
        adapter.observations['network']['before'][field] = value
        with self.assertRaises(H5.Refused):
            self.run_operation('create', adapter)
        self.assertFalse(any(event[0] == 'simulate' for event in adapter.events))

    def test_port_collision_refuses(self):
        self.collision('listeners', [3317])

    def test_named_volume_collision_refuses(self):
        self.collision('existing_names', [H5.NAME+'-data'])

    def test_wrong_container_identity_marks_recovery(self):
        self.observations['container']['after']['container']['Id'] = 'e'*64
        with self.assertRaisesRegex(H5.Refused, 'container'):
            self.run_operation('create')
        self.assertEqual(self.states()[1]['container'], 'recovery-required')

    def test_extra_network_attachment_marks_recovery(self):
        self.observations['container']['after']['network']['Containers'].append('e'*64)
        with self.assertRaisesRegex(H5.Refused, 'network attachments'):
            self.run_operation('create')
        self.assertEqual(self.states()[0], 'recovery-required')

    def test_wrong_volume_identity_marks_recovery(self):
        self.observations['volume']['after']['volume']['Driver'] = 'nfs'
        with self.assertRaisesRegex(H5.Refused, 'volume identity'):
            self.run_operation('create')

    def test_later_operations_cannot_skip_prerequisites(self):
        for operation in ('initialize', 'migrate', 'test', 'finalize'):
            with self.subTest(operation=operation):
                with self.assertRaises(H5.Refused):
                    self.run_operation(operation)

    def test_unsafe_paths_and_aliases_refuse_before_authorization(self):
        self.paths['handoff'] = self.paths['state']
        with self.assertRaisesRegex(H5.Refused, 'distinct private directories'):
            self.run_operation('create')
        self.assertFalse(list(self.paths['replay'].iterdir()))

    def test_lock_is_nonblocking_and_precedes_nonce_consumption(self):
        with H5.private_directory(self.paths['state']) as fd, H5.locked(fd):
            with self.assertRaises(BlockingIOError):
                self.run_operation('create')
        self.assertFalse(list(self.paths['replay'].iterdir()))

    def test_missing_issuer_never_reaches_simulation(self):
        adapter = self.adapter()
        with self.assertRaisesRegex(H5.Refused, 'no trusted issuer'):
            self.run_operation('create', adapter, public_key=None)
        self.assertEqual(adapter.events, [])

    def test_stale_source_and_expiry_rechecked_before_each_effect(self):
        self.observations['volume']['before']['now'] = 2000
        with self.assertRaisesRegex(H5.Refused, 'window'):
            self.run_operation('create')
        self.assertEqual(self.states()[1]['network'], 'committed')
        self.assertEqual(self.states()[1]['volume'], 'failed')

    def test_source_drift_refuses_next_operation(self):
        self.advance('create')
        self.observations['initialize']['before']['revision'] = 'b'*40
        with self.assertRaisesRegex(H5.Refused, 'source'):
            self.run_operation('initialize')

    def database_rejection(self, mutate):
        self.advance('migrate')
        adapter = self.adapter()
        rows = adapter.observations['test']['before']['sessions']['test']['rows']
        mutate(rows)
        with self.assertRaises(H5.Refused):
            self.run_operation('test', adapter)
        self.assertNotIn(('simulate', 'test'), adapter.events)

    def test_bad_database_identity_blocks_test(self):
        def mutate(rows):
            value = list(rows[H5.IDENTITY][0])
            value[2] = 'root@localhost'
            rows[H5.IDENTITY] = [tuple(value)]
        self.database_rejection(mutate)

    def test_excessive_grants_block_test(self):
        self.database_rejection(lambda rows: rows['SHOW GRANTS FOR CURRENT_USER()'].append(
            ('GRANT ALL PRIVILEGES ON *.* TO `uim_h5_phpunit`@`%`',)))

    def test_non_strict_sql_mode_blocks_test(self):
        def mutate(rows):
            value = list(rows[H5.IDENTITY][0])
            value[6] = 'STRICT_TRANS_TABLES'
            rows[H5.IDENTITY] = [tuple(value)]
        self.database_rejection(mutate)

    def test_credentials_and_owning_connection_cannot_be_swapped(self):
        self.advance('create')
        self.observations['initialize']['before']['sessions']['test']['credential_id'] = 'migrate-synthetic'
        with self.assertRaisesRegex(H5.Refused, 'separate credentials'):
            self.run_operation('initialize')

    def test_result_from_another_database_connection_is_uncertain(self):
        self.advance('create')
        self.observations['initialize']['result']['connection_id'] = 'other-connection'
        with self.assertRaisesRegex(H5.Refused, 'owning connection'):
            self.run_operation('initialize')
        self.assertEqual(self.states()[1]['initialize'], 'recovery-required')

    def test_partial_create_is_not_retried_under_fresh_approval(self):
        self.observations['volume']['result'] = {'ok': False}
        with self.assertRaises(H5.Refused):
            self.run_operation('create')
        adapter = self.adapter()
        with self.assertRaises(H5.Refused):
            self.run_operation('create', adapter)
        self.assertEqual(adapter.events, [])

    def test_failed_test_run_cannot_be_finalized_as_success(self):
        self.advance('migrate')
        self.observations['test']['result']['failures'] = 1
        with self.assertRaises(H5.Refused):
            self.run_operation('test')
        with self.assertRaises(H5.Refused):
            self.run_operation('finalize')

    def test_unknown_or_raw_result_fields_never_enter_evidence(self):
        self.observations['network']['result']['raw_output'] = 'synthetic-sensitive-output'
        with self.assertRaises(H5.Refused):
            self.run_operation('create')
        for path in self.paths['state'].iterdir():
            self.assertNotIn('synthetic-sensitive-output', path.read_text())

    def test_incomplete_journal_and_forged_order_do_not_finalize(self):
        (self.paths['state'] / 'test-pending').write_text('pending\n')
        with self.assertRaises(H5.Refused):
            self.run_operation('finalize')

    def test_normalized_read_only_probe_rejects_write_sql(self):
        adapter = self.adapter()
        with self.assertRaisesRegex(H5.Refused, 'read-only probe'):
            adapter.query(session('test'), 'DELETE FROM documents')

    def test_state_directory_is_reserved_for_offline_receipts(self):
        self.run_operation('create')
        adapter = self.adapter()
        with self.assertRaisesRegex(H5.Refused, 'offline state'):
            # Fresh approval must not adopt an unidentified/live state directory.
            (self.paths['state'] / 'offline-state').unlink()
            self.run_operation('initialize', adapter)
        self.assertEqual(adapter.events, [])

    def test_evidence_write_failure_requires_recovery_not_committed_finalization(self):
        self.advance()
        original = H5.record
        def fail_evidence(fd, name, text):
            if name == 'offline-finalization':
                raise OSError('synthetic evidence failure')
            return original(fd, name, text)
        with patch.object(H5, 'record', side_effect=fail_evidence):
            with self.assertRaises(OSError):
                self.run_operation('finalize')
        self.assertEqual(self.states()[1]['finalize'], 'recovery-required')

    def test_initialized_schema_and_account_manifest_must_be_exact(self):
        self.advance('create')
        self.observations['initialize']['after']['initialized_schemas'] = [H5.DB]
        with self.assertRaisesRegex(H5.Refused, 'initialization manifest'):
            self.run_operation('initialize')
        self.assertEqual(self.states()[1]['initialize'], 'recovery-required')

    def test_success_with_zero_tests_is_rejected(self):
        self.advance('migrate')
        self.observations['test']['result']['tests'] = 0
        with self.assertRaisesRegex(H5.Refused, 'test results'):
            self.run_operation('test')

    def test_resource_substitution_between_operations_is_rejected(self):
        self.advance('create')
        self.observations['initialize']['before']['network']['Id'] = 'f'*64
        # Keep the observations internally consistent to exercise the independent
        # prior-receipt binding, rather than only the new attachment-ID join.
        self.observations['initialize']['before']['container']['NetworkSettings']['Networks'][H5.NAME+'-net']['NetworkID'] = 'f'*64
        with self.assertRaisesRegex(H5.Refused, 'resource drift'):
            self.run_operation('initialize')

    def test_post_migration_schema_need_not_be_empty(self):
        self.advance('initialize')
        rows = self.observations['migrate']['after']['sessions']['migrate']['rows']
        for sql in rows:
            if sql.startswith('SELECT COUNT(*)'):
                rows[sql] = [(53,)]
        self.run_operation('migrate')

    def test_migrator_cannot_run_on_nonempty_initial_schema(self):
        self.advance('initialize')
        rows = self.observations['migrate']['before']['sessions']['migrate']['rows']
        for sql in rows:
            if sql.startswith('SELECT COUNT(*)'):
                rows[sql] = [(1,)]
        with self.assertRaisesRegex(H5.Refused, 'schema not empty'):
            self.run_operation('migrate')

    def test_unknown_select_probe_is_not_a_read_only_allowlist_entry(self):
        adapter = self.adapter()
        probe = session('test')
        sql = "SELECT 1 INTO OUTFILE 'synthetic-path'"
        probe['rows'][sql] = []
        with self.assertRaisesRegex(H5.Refused, 'read-only probe'):
            adapter.query(probe, sql)

    def test_bad_database_version_engine_utc_checks_and_role_refuse(self):
        for index, value in ((0, '8.0.45'), (1, 'chs_uim_test'), (3, 'wrong-host'),
                             (4, 3316), (5, 'MyISAM'), (7, 'SYSTEM'), (8, 0), (9, 'admin')):
            snapshot = copy.deepcopy(self.full)
            row = list(snapshot['sessions']['test']['rows'][H5.IDENTITY][0])
            row[index] = value
            snapshot['sessions']['test']['rows'][H5.IDENTITY] = [tuple(row)]
            with self.subTest(column=index), self.assertRaisesRegex(H5.Refused, 'database identity'):
                H5.session_preflight(self.adapter(), snapshot, 'test', ())

    def test_mode_unsafe_handoff_directory_refuses(self):
        self.paths['handoff'].chmod(0o755)
        with self.assertRaisesRegex(H5.Refused, 'private directory'):
            self.run_operation('create')

    def test_symlink_directory_refuses(self):
        link = self.base / 'symlink-handoff'
        link.symlink_to(self.paths['handoff'], target_is_directory=True)
        self.paths['handoff'] = link
        with self.assertRaises(OSError):
            self.run_operation('create')

    def test_docker_writable_executable_refuses(self):
        (self.base / 'synthetic-executable').chmod(0o666)
        with self.assertRaisesRegex(H5.Refused, 'Docker ownership'):
            self.run_operation('create')

    def test_stopped_container_reserved_port_refuses(self):
        before = self.observations['network']['before']
        before.update(all_ids=['stopped'], configs={'stopped': {'HostConfig': {
            'PortBindings': {'3306/tcp': [{'HostIp': '127.0.0.1', 'HostPort': '3317'}]}}}})
        with self.assertRaisesRegex(H5.Refused, 'reserved port'):
            self.run_operation('create')

    def test_bind_mount_is_not_hidden_by_expected_volume(self):
        self.observations['container']['after']['container']['Mounts'].append(
            {'Type': 'bind', 'Source': 'synthetic', 'Destination': '/extra'})
        with self.assertRaisesRegex(H5.Refused, 'unexpected mounts'):
            self.run_operation('create')

    def test_simulation_dispatch_exception_is_recovery_required(self):
        del self.observations['network']['result']
        with self.assertRaises(KeyError):
            self.run_operation('create')
        self.assertEqual(self.states()[1]['network'], 'recovery-required')

    def test_pending_reservation_sync_failure_prevents_dispatch(self):
        original = H5.record
        def fail_pending(fd, name, text):
            if name == 'network-pending':
                raise OSError('synthetic pending sync failure')
            return original(fd, name, text)
        adapter = self.adapter()
        with patch.object(H5, 'record', side_effect=fail_pending):
            with self.assertRaises(OSError):
                self.run_operation('create', adapter)
        self.assertEqual(adapter.events, [])

    def test_finalization_manifest_does_not_independently_claim_committed_success(self):
        import json
        self.advance()
        self.run_operation('finalize')
        report = json.loads((self.paths['evidence'] / 'offline-finalization').read_text())
        self.assertEqual(report['status'], 'awaiting-finalization-commit')
        self.assertFalse(report['runtime_verified'])
        self.assertEqual(set(report['receipts']), set(H5.STEPS[:-1]))

    def test_out_of_order_future_commit_blocks_all_new_simulations(self):
        with H5.private_directory(self.paths['state']) as fd:
            H5.offline_state(fd)
            H5.record(fd, 'test-pending', 'pending')
            H5.record(fd, 'test-committed', 'a'*64)
        adapter = self.adapter()
        with self.assertRaisesRegex(H5.Refused, 'journal order'):
            self.run_operation('create', adapter)
        self.assertEqual(adapter.events, [])

    def test_unresolved_future_reservation_blocks_all_new_simulations(self):
        with H5.private_directory(self.paths['state']) as fd:
            H5.offline_state(fd)
            H5.record(fd, 'test-pending', 'pending')
        adapter = self.adapter()
        with self.assertRaisesRegex(H5.Refused, 'journal requires recovery'):
            self.run_operation('create', adapter)
        self.assertEqual(adapter.events, [])


if __name__ == '__main__':
    unittest.main()
