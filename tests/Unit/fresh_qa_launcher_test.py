"""Source-only launcher contracts. No credentials, database, Docker or QA-lock access."""
import importlib.util
import os
from pathlib import Path
import tempfile
import unittest
import sys
from unittest.mock import patch

ROOT = Path(__file__).resolve().parents[2]
sys.dont_write_bytecode = True


class FreshQaLauncherTest(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        path = ROOT / 'scripts/qa/fresh-qa-launcher.py'
        if not path.is_file():
            raise AssertionError('Narrow fresh-QA launcher is missing.')
        spec = importlib.util.spec_from_file_location('fresh_qa_launcher', path)
        cls.module = importlib.util.module_from_spec(spec)
        spec.loader.exec_module(cls.module)

    def intent(self):
        return {
            'operation': 'initialize-non-ledger-baseline', 'host': '127.0.0.1',
            'port': '3315', 'database': 'test_uim_b4a_fresh_20261105',
            'username': 'uim_b4a_fresh', 'container': 'uim-mysql-b4a-fresh-20261105',
            'volume': 'uim-mysql-b4a-fresh-20261105-data', 'mysql_version': '8.0.45',
            'server_uuid': '019a52bc-0000-4000-8000-000000000001',
            'account_host': '192.0.2.1', 'source_sha256': 'a' * 64,
            'bootstrap_sha256': 'b' * 64,
            'network': 'uim-mysql-b4a-fresh-20261105-net',
            'container_id': 'c' * 64, 'image_id': 'sha256:' + 'd' * 64, 'network_id': 'e' * 64,
            'isolation_attestation_reference': 'SYNTHETIC-ISOLATION-NOT-APPROVAL',
            'manifest_sha256': '2ec866c7c991afb5c61fab1f974aeb1bdee176ba4de20ad6556c04304c53f7f4',
            'approval_reference': 'SYNTHETIC-NOT-APPROVAL', 'issued_at': 1000, 'expires_at': 1200,
        }

    def observed(self):
        identity = self.intent()
        return {
            'database': identity['database'], 'server_uuid': identity['server_uuid'],
            'version': '8.0.45', 'current_user': 'uim_b4a_fresh@192.0.2.1',
            'current_role': 'NONE', 'partial_revokes': 0,
            'sql_mode': 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION',
            'event_scheduler': 'OFF', 'local_infile': 0,
            'global_time_zone': '+00:00', 'session_time_zone': '+00:00',
            'schema_charset': 'utf8mb4', 'schema_collation': 'utf8mb4_unicode_ci',
            'table_count': 0, 'other_application_schema_count': 0,
            'routine_count': 0, 'trigger_count': 0, 'event_count': 0,
            'grants': [
                'GRANT USAGE ON *.* TO `uim_b4a_fresh`@`192.0.2.1`',
                'GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, DROP, INDEX, REFERENCES, CREATE TEMPORARY TABLES ON `test\\_uim\\_b4a\\_fresh\\_20261105`.* TO `uim_b4a_fresh`@`192.0.2.1`',
            ],
        }

    def isolation(self):
        claims = self.intent()
        return {
            'attestation_reference': claims['isolation_attestation_reference'],
            'container': claims['container'], 'container_id': claims['container_id'],
            'image': 'mysql:8.0.45', 'image_id': claims['image_id'], 'volume': claims['volume'],
            'network': claims['network'], 'network_id': claims['network_id'],
            'network_internal': True, 'network_members': [claims['container_id']],
            'container_networks': [claims['network_id']], 'running': True,
            'published_ports': {'3306/tcp': [{'HostIp': '127.0.0.1', 'HostPort': '3315'}], '33060/tcp': None},
            'server_uuid': claims['server_uuid'],
            'issued_at': claims['issued_at'], 'expires_at': claims['expires_at'],
        }

    def validate(self, observed):
        self.module.validate_observations(self.intent(), observed, isolation=self.isolation(), now=1100)

    def test_claim_validation_is_not_an_authorization_issuer(self):
        self.module.validate_intent(self.intent(), now=1100)
        with self.assertRaises(self.module.Refused):
            self.module.require_external_authorization()

    def test_live_mode_refuses_before_source_private_inputs_lock_or_process(self):
        with patch.object(self.module, 'source_check', side_effect=AssertionError('source invoked')), \
             patch.object(self.module.subprocess, 'run', side_effect=AssertionError('process invoked')), \
             patch.object(self.module.os, 'open', side_effect=AssertionError('file/lock opened')):
            self.assertEqual(2, self.module.main(['apply-baseline'], {}))

    def test_wrong_targets_and_extra_secret_or_override_fields_refuse(self):
        for field, value in [('host', 'localhost'), ('port', '3314'), ('port', '3306'),
                             ('database', 'chs_uim'), ('username', 'root'),
                             ('container', 'historical'), ('volume', 'historical'),
                             ('mysql_version', '8.0'), ('account_host', '%'),
                             ('account_host', '127.0.0.1'), ('account_host', '169.254.1.1'),
                             ('manifest_sha256', 'f' * 64), ('password', 'synthetic'), ('DB_URL', 'mysql://synthetic')]:
            with self.subTest(field=field, value=value), self.assertRaises(self.module.Refused):
                self.module.validate_intent(self.intent() | {field: value}, now=1100)

    def test_missing_expired_future_and_malformed_claims_refuse(self):
        for field in self.intent():
            value = self.intent()
            del value[field]
            with self.subTest(missing=field), self.assertRaises(self.module.Refused):
                self.module.validate_intent(value, now=1100)
        for change in [{'expires_at': 1099}, {'issued_at': 1101}, {'expires_at': 2000},
                       {'expires_at': True}, {'server_uuid': 'unknown'}, {'source_sha256': 'not-a-digest'},
                       {'container_id': 'short'}, {'network_id': None}, {'image_id': 'mysql:8.0.45'},
                       {'isolation_attestation_reference': ''}]:
            with self.subTest(change=change), self.assertRaises(self.module.Refused):
                self.module.validate_intent(self.intent() | change, now=1100)

    def test_injection_environment_refuses_and_does_not_expose_values(self):
        for key in ['PHP_INI_SCAN_DIR', 'LD_PRELOAD', 'PYTHONPATH', 'BASH_ENV', 'DB_URL', 'DB_PASSWORD', 'UIM_QA_SECRET_DIR']:
            with self.subTest(key=key), self.assertRaises(self.module.Refused) as raised:
                self.module.validate_environment({key: 'synthetic private sentinel'})
            self.assertNotIn('sentinel', str(raised.exception))

    def test_observed_identity_and_empty_schema_are_exact(self):
        self.validate(self.observed())
        for change in [{'database': 'chs_uim'}, {'server_uuid': '019a52bc-0000-4000-8000-000000000002'},
                       {'version': '8.0.46'}, {'current_user': 'root@localhost'}, {'current_role': 'role'},
                       {'partial_revokes': 1}, {'table_count': 1}, {'other_application_schema_count': 1},
                       {'sql_mode': ''}, {'sql_mode': 'STRICT_TRANS_TABLES,NO_ENGINE_SUBSTITUTION,ALLOW_INVALID_DATES'},
                       {'grants': ['GRANT ALL PRIVILEGES ON *.* TO `root`@`localhost`']}]:
            with self.subTest(change=change), self.assertRaises(self.module.Refused):
                self.validate(self.observed() | change)

    def test_missing_unexpected_and_conflicting_sql_observations_refuse(self):
        for field in self.observed():
            missing = self.observed()
            del missing[field]
            with self.subTest(missing=field), self.assertRaises(self.module.Refused):
                self.validate(missing)
        for change in [
            {'unexpected': 'value'}, {'event_scheduler': 'ON'}, {'event_scheduler': 'DISABLED'},
            {'event_scheduler': 0}, {'local_infile': 1}, {'local_infile': False}, {'local_infile': 'OFF'},
            {'global_time_zone': 'SYSTEM'}, {'session_time_zone': 'UTC'},
            {'global_time_zone': '+08:00'}, {'session_time_zone': '+08:00'},
            {'schema_charset': 'utf8'}, {'schema_collation': 'utf8mb4_0900_ai_ci'},
            {'routine_count': 1}, {'trigger_count': 1}, {'event_count': 1},
        ]:
            with self.subTest(change=change), self.assertRaises(self.module.Refused):
                self.validate(self.observed() | change)

    def test_exact_laravel_mysql8_session_modes_are_order_independent(self):
        modes = self.observed()['sql_mode'].split(',')
        self.validate(self.observed() | {'sql_mode': ','.join(reversed(modes))})
        invalid = [*(','.join(mode for mode in modes if mode != removed) for removed in modes), ','.join(modes + [modes[0]]),
                   'STRICT_TRANS_TABLES,NO_ENGINE_SUBSTITUTION', ','.join(modes + ['ANSI_QUOTES']),
                   ','.join(modes).lower(), None]
        for value in invalid:
            with self.subTest(mode=value), self.assertRaises(self.module.Refused):
                self.validate(self.observed() | {'sql_mode': value})

    def test_sql_observations_alone_never_establish_container_isolation(self):
        with self.assertRaises(self.module.Refused):
            self.module.validate_observations(self.intent(), self.observed(), now=1100)
        for field in self.isolation():
            missing = self.isolation()
            del missing[field]
            with self.subTest(missing=field), self.assertRaises(self.module.Refused):
                self.module.validate_observations(self.intent(), self.observed(), isolation=missing, now=1100)

    def test_isolation_evidence_must_match_independent_intent_exactly(self):
        changes = [
            {'unexpected': True}, {'attestation_reference': 'different'},
            {'container': 'historical'}, {'container_id': 'f' * 64}, {'image': 'mysql:latest'},
            {'image_id': 'sha256:' + 'f' * 64}, {'volume': 'historical'},
            {'network': 'bridge'}, {'network_id': 'f' * 64}, {'network_internal': False},
            {'network_internal': 1}, {'network_members': ['f' * 64]},
            {'network_members': [self.intent()['container_id'], 'f' * 64]},
            {'container_networks': [self.intent()['network_id'], 'f' * 64]},
            {'container_networks': []}, {'running': False},
            {'server_uuid': '019a52bc-0000-4000-8000-000000000002'},
            {'issued_at': 999}, {'expires_at': 1300},
        ]
        for host in ['0.0.0.0', '::', '::1', 'localhost', '192.0.2.1']:
            changes.append({'published_ports': {'3306/tcp': [{'HostIp': host, 'HostPort': '3315'}], '33060/tcp': None}})
        ports = self.isolation()['published_ports']
        changes += [
            {'published_ports': {}}, {'published_ports': ports | {'33060/tcp': [{'HostIp': '127.0.0.1', 'HostPort': '33060'}]}},
            {'published_ports': ports | {'3306/tcp': [{'HostIp': '127.0.0.1', 'HostPort': '3314'}]}},
            {'published_ports': ports | {'3306/tcp': ports['3306/tcp'] * 2}},
        ]
        for change in changes:
            with self.subTest(change=change), self.assertRaises(self.module.Refused):
                self.module.validate_observations(self.intent(), self.observed(), isolation=self.isolation() | change, now=1100)

    def test_wildcard_schema_role_and_grant_option_refuse(self):
        grants = self.observed()['grants']
        for invalid in [grants[1].replace('\\_', '_'), grants[1] + ' WITH GRANT OPTION',
                        grants[1].replace('SELECT,', 'ALL PRIVILEGES,'), grants[1] + ';',
                        grants[1].replace('192.0.2.1', '%')]:
            with self.subTest(grant=invalid), self.assertRaises(self.module.Refused):
                self.validate(self.observed() | {'grants': [grants[0], invalid]})

    def test_lock_identity_matches_existing_runner_contract(self):
        import hashlib
        expected = hashlib.sha256(b'mysql\n127.0.0.1\n3315\ntest_uim_b4a_fresh_20261105').hexdigest() + '.lock'
        self.assertEqual(expected, self.module.lock_filename())

    def test_nonblocking_lock_is_exclusive_releases_on_failure_and_keeps_inode(self):
        with tempfile.TemporaryDirectory(dir='/tmp/opencode', prefix='fresh-qa-lock-fixture-') as directory:
            os.chmod(directory, 0o700)
            lock = Path(directory) / self.module.lock_filename()
            with self.assertRaisesRegex(RuntimeError, 'synthetic'):
                with self.module.exclusive_lock(Path(directory)):
                    with self.assertRaises(self.module.Refused):
                        with self.module.exclusive_lock(Path(directory)):
                            self.fail('Second lock acquired')
                    raise RuntimeError('synthetic')
            inode = lock.stat().st_ino
            with self.module.exclusive_lock(Path(directory)):
                self.assertEqual(inode, lock.stat().st_ino)

    def test_lock_symlink_and_wrong_directory_permissions_refuse(self):
        with tempfile.TemporaryDirectory(dir='/tmp/opencode', prefix='fresh-qa-lock-fixture-') as directory:
            path = Path(directory)
            (path / self.module.lock_filename()).symlink_to(path / 'nonexistent-synthetic')
            with self.assertRaises(self.module.Refused):
                with self.module.exclusive_lock(path):
                    self.fail('Symlink accepted')
            (path / self.module.lock_filename()).unlink()
            os.chmod(path, 0o755)
            with self.assertRaises(self.module.Refused):
                with self.module.exclusive_lock(path):
                    self.fail('Unsafe directory accepted')


if __name__ == '__main__':
    unittest.main()
