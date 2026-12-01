"""Stage B: release-manifest and observation contracts — offline, synthetic."""
import importlib.util
import unittest
from pathlib import Path

SOURCE = Path(__file__).resolve().parent.parent.parent / 'scripts/qa/h5_trust_contracts.py'
SPEC = importlib.util.spec_from_file_location('h5_trust', SOURCE)
TRUST = importlib.util.module_from_spec(SPEC)
SPEC.loader.exec_module(TRUST)


class StageBReleaseObservationTest(unittest.TestCase):
    """Positive and negative offline tests for release manifest and Docker/
    MariaDB observation contracts — no live adapters, no real credentials."""

    def setUp(self):
        self.T = TRUST

    # ── Release manifest helpers ──

    def _release_manifest(self, revision='a'*40):
        body = {
            'revision': revision,
            'executables': {'php': 'b'*64},
            'dependencies': {'composer': 'c'*64},
            'migrations': ['database/migrations/x.php'],
            'tests': ['tests/Feature/SecurityAuditTest.php'],
            'config': {'app_env': 'testing'},
            'docker': {'image_index': 'd'*64, 'manifest': 'e'*64, 'config': 'f'*64},
        }
        return {**body, 'identity': self.T.digest(body)}

    # ── Release manifest positive ──

    def test_canonical_release_accepts_valid_manifest(self):
        m = self._release_manifest()
        body_digest = self.T.canonical_release(m)
        self.assertEqual(m['identity'], body_digest)

    def test_verify_release_manifest_passes_with_matching_identity(self):
        m = self._release_manifest()
        result = self.T.verify_release_manifest(m, m['identity'])
        self.assertEqual(result, m['identity'])

    def test_verify_release_unchanged_same_manifest(self):
        m = self._release_manifest()
        result = self.T.verify_release_unchanged(m, m)
        self.assertEqual(result, m['identity'])

    # ── Release manifest negative ──

    def test_canonical_release_refuses_missing_field(self):
        m = self._release_manifest()
        del m['executables']
        with self.assertRaises(self.T.Refused):
            self.T.canonical_release(m)

    def test_canonical_release_refuses_extra_field(self):
        m = self._release_manifest()
        m['extra'] = 'bad'
        with self.assertRaises(self.T.Refused):
            self.T.canonical_release(m)

    def test_canonical_release_refuses_nonhex_digest(self):
        m = self._release_manifest()
        m['executables']['php'] = 'b'*63
        with self.assertRaises(self.T.Refused):
            self.T.canonical_release(m)

    def test_canonical_release_refuses_duplicate_paths(self):
        m = self._release_manifest()
        m['migrations'] = ['x.php', 'x.php']
        with self.assertRaises(self.T.Refused):
            self.T.canonical_release(m)

    def test_canonical_release_refuses_identity_mismatch(self):
        m = self._release_manifest()
        m['identity'] = 'z'*64
        with self.assertRaises(self.T.Refused):
            self.T.canonical_release(m)

    def test_verify_release_manifest_refuses_wrong_expected(self):
        m = self._release_manifest()
        with self.assertRaises(self.T.Refused):
            self.T.verify_release_manifest(m, 'z'*64)

    def test_verify_release_manifest_refuses_altered_entry(self):
        m = self._release_manifest()
        m['executables']['php'] = '0'*64
        with self.assertRaises(self.T.Refused):
            self.T.verify_release_manifest(m, m['identity'])

    def test_verify_release_unchanged_refuses_tampered(self):
        m1 = self._release_manifest()
        m2 = dict(m1)
        m2['executables']['php'] = '0'*64
        with self.assertRaisesRegex(self.T.Refused, 'release identity'):
            self.T.verify_release_unchanged(m1, m2)

    # ── Docker observation helpers ──

    def _docker_snapshot(self):
        return {
            'revision': 'a'*40, 'host': 'e'*64, 'daemon': 'synthetic-daemon',
            'executable': {'path': '/usr/bin/docker', 'digest': 'b'*64,
                           'uid': 0, 'mode': 0o755, 'device': 1, 'inode': 2},
            'image': {'Id': self.T.LEGACY.CONFIG, 'Os': 'linux', 'Architecture': 'amd64',
                      'Config': {'Env': ['MARIADB_VERSION=1:13.0.2+maria~ubu2604']}},
            'index_digest': self.T.LEGACY.INDEX,
            'descriptor': {'digest': self.T.LEGACY.MANIFEST, 'platform': {'os': 'linux', 'architecture': 'amd64'}},
            'container': {'Id': 'c'*64, 'Name': '/' + self.T.LEGACY.NAME,
                          'State': {'Running': True}, 'Image': self.T.LEGACY.CONFIG,
                          'NetworkSettings': {
                              'Networks': {self.T.LEGACY.NAME + '-net': {'NetworkID': 'd'*64}},
                              'Ports': {'3306/tcp': [{'HostIp': '127.0.0.1', 'HostPort': '3317'}]}},
                          'Mounts': [{'Type': 'volume', 'Name': self.T.LEGACY.NAME + '-data',
                                      'Destination': '/var/lib/mysql'}]},
            'network': {'Name': self.T.LEGACY.NAME + '-net', 'Id': 'd'*64, 'Driver': 'bridge',
                        'Internal': False, 'Containers': ['c'*64]},
            'volume': {'Name': self.T.LEGACY.NAME + '-data', 'Driver': 'local', 'Scope': 'local',
                       'Options': {}, 'CreatedAt': 'synthetic'},
            'listeners': [], 'all_ids': [], 'configs': {}, 'existing_names': [],
            'present': True, 'approved_id': 'c'*64,
        }

    # ── Docker observation positive ──

    def test_verify_docker_observation_positive(self):
        snap = self._docker_snapshot()
        result = self.T.verify_docker_observation(snap)
        self.assertEqual(len(result), 64)

    # ── Docker observation negative ──

    def test_verify_docker_observation_missing_field(self):
        snap = self._docker_snapshot()
        del snap['network']
        with self.assertRaisesRegex(self.T.Refused, 'missing Docker observation'):
            self.T.verify_docker_observation(snap)

    def test_verify_docker_observation_executable_substitution(self):
        snap = self._docker_snapshot()
        snap['executable']['digest'] = 'z'*64
        with self.assertRaisesRegex(self.T.Refused, 'docker executable path/digest'):
            self.T.verify_docker_observation(snap)

    def test_verify_docker_observation_executable_ownership(self):
        snap = self._docker_snapshot()
        snap['executable']['uid'] = 1000
        with self.assertRaisesRegex(self.T.Refused, 'docker executable ownership'):
            self.T.verify_docker_observation(snap)

    def test_verify_docker_observation_image_substitution(self):
        snap = self._docker_snapshot()
        snap['image']['Id'] = '0'*64
        with self.assertRaisesRegex(self.T.Refused, 'running image'):
            self.T.verify_docker_observation(snap)

    def test_verify_docker_observation_platform_substitution(self):
        snap = self._docker_snapshot()
        snap['descriptor']['platform']['architecture'] = 'arm64'
        with self.assertRaisesRegex(self.T.Refused, 'registry platform'):
            self.T.verify_docker_observation(snap)

    def test_verify_docker_observation_container_name_substitution(self):
        snap = self._docker_snapshot()
        snap['container']['Name'] = '/other'
        with self.assertRaisesRegex(self.T.Refused, 'container'):
            self.T.verify_docker_observation(snap)

    def test_verify_docker_observation_network_driver_substitution(self):
        snap = self._docker_snapshot()
        snap['network']['Driver'] = 'null'
        with self.assertRaisesRegex(self.T.Refused, 'network identity'):
            self.T.verify_docker_observation(snap)

    def test_verify_docker_observation_volume_name_substitution(self):
        snap = self._docker_snapshot()
        snap['volume']['Name'] = 'other-volume'
        with self.assertRaisesRegex(self.T.Refused, 'volume identity'):
            self.T.verify_docker_observation(snap)

    def test_verify_docker_observation_port_substitution(self):
        snap = self._docker_snapshot()
        snap['container']['NetworkSettings']['Ports'] = {'3306/tcp': [{'HostIp': '127.0.0.1', 'HostPort': '9999'}]}
        with self.assertRaisesRegex(self.T.Refused, 'network'):
            self.T.verify_docker_observation(snap)

    # ── MariaDB observation helpers ──

    def _mariadb_rows(self):
        version = '13.0.2-MariaDB-ubu2604'
        schema = self.T.LEGACY.DB
        account = 'uim_h5_phpunit@%'
        host = 'synthetic-host'
        port = 3306
        engine = 'InnoDB'
        modes = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION,NO_ZERO_DATE,NO_ZERO_IN_DATE,ONLY_FULL_GROUP_BY'
        zone = '+00:00'
        checks = 1
        role = None
        target = schema.replace('_', r'\_')
        grants = [
            ('GRANT USAGE ON *.* TO `uim_h5_phpunit`@`%`',),
            ('GRANT SELECT, INSERT, UPDATE, DELETE, CREATE TEMPORARY TABLES ON `' + target + '`.* TO `uim_h5_phpunit`@`%`',),
        ]
        return {
            self.T.LEGACY.IDENTITY: [(version, schema, account, host, port, engine, modes, zone, checks, role)],
            'SHOW GRANTS FOR CURRENT_USER()': grants,
            'SELECT CONNECTION_ID()': [(7,)],
        }

    def _mariadb_query(self, sql):
        return self._mariadb_rows().get(sql, [])

    # ── MariaDB observation positive ──

    def test_verify_mariadb_observation_positive(self):
        result = self.T.verify_mariadb_observation(
            self._mariadb_query, 'test', 'synthetic-host', ('127.0.0.1', 3317),
            number=7, connection_id='opaque-1')
        self.assertEqual(result, {'number': 7, 'connection_id': 'opaque-1'})

    def test_verify_mariadb_observation_bootstrap_phase(self):
        rows = self._mariadb_rows()
        rows[self.T.LEGACY.IDENTITY] = [
            ('13.0.2-MariaDB-ubu2604', None, 'root@localhost', 'synthetic-host', 3306,
             'InnoDB', 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION,NO_ZERO_DATE,NO_ZERO_IN_DATE,ONLY_FULL_GROUP_BY',
             '+00:00', 1, None)]
        rows['SHOW GRANTS FOR CURRENT_USER()'] = [('GRANT ALL PRIVILEGES ON *.* TO `root`@`localhost`',)]
        rows['SELECT CONNECTION_ID()'] = [(1,)]
        query = lambda sql: rows.get(sql, [])
        result = self.T.verify_mariadb_observation(
            query, 'initialize', 'synthetic-host', ('container-socket', 3306),
            number=1, connection_id='root-opaque',
            bootstrap_grants=[('GRANT ALL PRIVILEGES ON *.* TO `root`@`localhost`',)], fresh=True)
        self.assertEqual(result, {'number': 1, 'connection_id': 'root-opaque'})

    # ── MariaDB observation negative ──

    def test_verify_mariadb_observation_wrong_endpoint(self):
        with self.assertRaisesRegex(self.T.Refused, 'database endpoint identity'):
            self.T.verify_mariadb_observation(
                self._mariadb_query, 'test', 'synthetic-host', ('10.0.0.1', 3306),
                number=7, connection_id='opaque-1')

    def test_verify_mariadb_observation_wrong_version(self):
        rows = self._mariadb_rows()
        rows[self.T.LEGACY.IDENTITY] = [('wrong-version',) + rows[self.T.LEGACY.IDENTITY][0][1:]]
        query = lambda sql: rows.get(sql, [])
        with self.assertRaisesRegex(self.T.Refused, 'database identity'):
            self.T.verify_mariadb_observation(
                query, 'test', 'synthetic-host', ('127.0.0.1', 3317),
                number=7, connection_id='opaque-1')

    def test_verify_mariadb_observation_wrong_schema(self):
        rows = self._mariadb_rows()
        rows[self.T.LEGACY.IDENTITY] = [
            (rows[self.T.LEGACY.IDENTITY][0][0], 'wrong_schema') + rows[self.T.LEGACY.IDENTITY][0][2:]]
        query = lambda sql: rows.get(sql, [])
        with self.assertRaisesRegex(self.T.Refused, 'database identity'):
            self.T.verify_mariadb_observation(
                query, 'test', 'synthetic-host', ('127.0.0.1', 3317),
                number=7, connection_id='opaque-1')

    def test_verify_mariadb_observation_wrong_grants(self):
        rows = self._mariadb_rows()
        rows['SHOW GRANTS FOR CURRENT_USER()'] = [('GRANT ALL PRIVILEGES ON *.* TO `uim_h5_phpunit`@`%`',)]
        query = lambda sql: rows.get(sql, [])
        with self.assertRaisesRegex(self.T.Refused, 'effective grants'):
            self.T.verify_mariadb_observation(
                query, 'test', 'synthetic-host', ('127.0.0.1', 3317),
                number=7, connection_id='opaque-1')

    def test_verify_mariadb_observation_wrong_connection_number(self):
        with self.assertRaisesRegex(self.T.Refused, 'owning connection id'):
            self.T.verify_mariadb_observation(
                self._mariadb_query, 'test', 'synthetic-host', ('127.0.0.1', 3317),
                number=99, connection_id='opaque-1')

    def test_verify_mariadb_observation_missing_row(self):
        query = lambda sql: []
        with self.assertRaisesRegex(self.T.Refused, 'identity count'):
            self.T.verify_mariadb_observation(
                query, 'test', 'synthetic-host', ('127.0.0.1', 3317),
                number=7, connection_id='opaque-1')

    # ── Drift verification ──

    def test_verify_drift_unchanged(self):
        before = {'revision': 'a'*40, 'docker_digest': 'b'*64, 'resource_binding': 'c'*64}
        after = {'revision': 'a'*40, 'docker_digest': 'b'*64, 'resource_binding': 'c'*64}
        self.assertTrue(self.T.verify_drift(before, after))

    def test_verify_drift_rejected_revision_change(self):
        before = {'revision': 'a'*40, 'docker_digest': 'b'*64, 'resource_binding': 'c'*64}
        after = {'revision': 'd'*40, 'docker_digest': 'b'*64, 'resource_binding': 'c'*64}
        with self.assertRaisesRegex(self.T.Refused, 'observation drift: revision'):
            self.T.verify_drift(before, after)

    def test_verify_drift_rejected_docker_digest_change(self):
        before = {'revision': 'a'*40, 'docker_digest': 'b'*64, 'resource_binding': 'c'*64}
        after = {'revision': 'a'*40, 'docker_digest': 'z'*64, 'resource_binding': 'c'*64}
        with self.assertRaisesRegex(self.T.Refused, 'observation drift: docker_digest'):
            self.T.verify_drift(before, after)

    def test_verify_drift_rejected_resource_binding_change(self):
        before = {'revision': 'a'*40, 'docker_digest': 'b'*64, 'resource_binding': 'c'*64}
        after = {'revision': 'a'*40, 'docker_digest': 'b'*64, 'resource_binding': 'f'*64}
        with self.assertRaisesRegex(self.T.Refused, 'observation drift: resource_binding'):
            self.T.verify_drift(before, after)

    def test_verify_drift_rejected_missing_field(self):
        before = {'revision': 'a'*40, 'docker_digest': 'b'*64, 'resource_binding': 'c'*64}
        after = {'revision': 'a'*40, 'docker_digest': 'b'*64}
        with self.assertRaisesRegex(self.T.Refused, 'missing drift field'):
            self.T.verify_drift(before, after)

    # ── Provider interfaces remain non-operational ──

    def test_release_provider_refuses_by_default(self):
        provider = self.T.ReleaseProvider()
        with self.assertRaisesRegex(self.T.Refused, 'no trusted release verifier'):
            provider.measure('a'*40)
        with self.assertRaisesRegex(self.T.Refused, 'no trusted release verifier'):
            provider.verify_manifest({}, 'a'*64)

    def test_observation_provider_refuses_by_default(self):
        provider = self.T.ObservationProvider()
        with self.assertRaisesRegex(self.T.Refused, 'no trusted observation provider'):
            provider.observe()
        with self.assertRaisesRegex(self.T.Refused, 'no trusted observation provider'):
            provider.observe_docker()
        with self.assertRaisesRegex(self.T.Refused, 'no trusted observation provider'):
            provider.observe_mariadb('test')
        with self.assertRaisesRegex(self.T.Refused, 'no trusted observation provider'):
            provider.verify_drift({}, {})

    def test_trusted_adapter_refuses_release_and_observation(self):
        adapter = self.T.TrustedAdapter()
        with self.assertRaisesRegex(self.T.Refused, 'unavailable trusted-adapter dependency'):
            adapter.verify_release({}, 'a'*64)
        with self.assertRaisesRegex(self.T.Refused, 'unavailable trusted-adapter dependency'):
            adapter.observe_docker()
        with self.assertRaisesRegex(self.T.Refused, 'unavailable trusted-adapter dependency'):
            adapter.observe_mariadb('test')
        with self.assertRaisesRegex(self.T.Refused, 'unavailable trusted-adapter dependency'):
            adapter.verify_drift({}, {})


if __name__ == '__main__':
    unittest.main()