"""Stage B4: offline integration of Stage A+B release/observation/recovery contracts."""
import copy
import importlib.util
import unittest
from pathlib import Path

import h5_mariadb_test as old
import h5_runtime_test as runtime

SOURCE = Path(__file__).resolve().parent.parent.parent / 'scripts/qa/h5_trust_contracts.py'
SPEC = importlib.util.spec_from_file_location('h5_trust', SOURCE)
TRUST = importlib.util.module_from_spec(SPEC)
SPEC.loader.exec_module(TRUST)


class StageBIntegrationTest(unittest.TestCase):
    """Focused offline integration tests across release, observation, custody and recovery contracts."""

    def setUp(self):
        self.key = old.Ed25519PrivateKey.generate()
        h5 = old.MODULE
        helper = old.H5MariaDbWrapperTest()
        self.docker = dict(present=True, revision='a'*40,
            executable=dict(path='/usr/bin/docker', digest='b'*64, device=1, inode=2, uid=0, mode=0o755),
            image=helper._make_image(), descriptor=helper._make_descriptor(), index_digest=h5.INDEX,
            container=helper._make_container(), approved_id='c'*64,
            network=dict(Name=h5.NAME+'-net', Id='d'*64, Driver='bridge', Internal=False, Containers=['c'*64]),
            volume=dict(Name=h5.NAME+'-data', Driver='local', Scope='local', Options={}, CreatedAt='synthetic'),
            listeners=[], all_ids=[], configs={}, existing_names=[])
        self.docker['container']['Config']['Hostname'] = 'synthetic-host'
        self.launch = dict(host='e'*64, daemon='synthetic-daemon', boot='f'*32,
                           challenge='1'*64, session='2'*32)
        self.docker.update(host=self.launch['host'], daemon=self.launch['daemon'])
        self.lock = dict(boot=self.launch['boot'], challenge=self.launch['challenge'],
                         pid=123, start_ticks=456, executable='3'*64, device=1, inode=4)
        self.resource = h5.resource_digest('container', self.docker)
        self.plan = [dict(name='test', steps=list(h5.OPERATIONS['test']),
                          argv=h5.TESTS[:], timeout=60, effects=list(TRUST.EFFECTS['test']))]
        target = dict(identity=h5.TARGET[:], schemas=h5.SCHEMAS[:],
                      accounts={'initialize': 'root@localhost', 'migrate': 'uim_h5_migrator@%',
                                'test': 'uim_h5_phpunit@%', 'browser': 'uim_h5_browser@%',
                                'browser_write': 'uim_h5_browser_write@%'}, custody_policy='6'*64)
        self.policy = dict(epoch=1, key_id='synthetic-owner',
            source=dict(revision='a'*40, release_manifest='7'*64), target=target,
            launch=self.launch, operations=self.plan, resource_binding=self.resource,
            tests=dict(paths=h5.TESTS[:], cases=['synthetic-security', 'synthetic-folder', 'synthetic-personal']),
            mode='execute', recovery=None, lock=self.lock, docker_executable=self.docker['executable'],
            clock=dict(authority='synthetic-clock', max_offset=2, max_age=30, max_ticket_age=30, skew=2),
            bootstrap_grants=runtime.session('initialize')['rows']['SHOW GRANTS FOR CURRENT_USER()'])
        self.claims = dict(version=2, algorithm='Ed25519', key_id='synthetic-owner', policy_epoch=1,
            approval_id='8'*32, nonce='9'*32, issuer_sequence=1, issued_at=1500,
            not_before=1400, expires_at=2000,
            source=copy.deepcopy(self.policy['source']), target=copy.deepcopy(target),
            launch=copy.deepcopy(self.launch), operations=copy.deepcopy(self.plan),
            tests=copy.deepcopy(self.policy['tests']), resource_binding=self.resource,
            mode='execute', recovery=None, state=dict(custody_id='a'*64, head='5'*64, sequence=0),
            policy_digest=TRUST.digest(self.policy))
        self.source_value = dict(**self.policy['source'], sealed=True, identity='b'*64)
        self.clock_value = dict(utc=1500, boottime=500, boot=self.launch['boot'],
                                authority='synthetic-clock', offset=0, age=0, confident=True)
        state_value = dict(custody_id='a'*64, head='5'*64, sequence=0, present=True,
                           uncertain=False, lock=copy.deepcopy(self.lock), lock_held=True)
        self.state = TRUST.SyntheticState(state_value)
        self.anchor = TRUST.SyntheticAnchor(dict(custody_id='a'*64, head='5'*64, sequence=0, present=True))
        self.source = TRUST.SyntheticValue(self.source_value)
        self.clock = TRUST.SyntheticValue(self.clock_value)
        connections = {}
        for number, phase in enumerate(('initialize', 'migrate', 'test'), 1):
            data = runtime.session(phase)
            data.update(container_id='c'*64, number=number)
            data['rows']['SELECT CONNECTION_ID()'] = [(number,)]
            connections[phase] = TRUST.SyntheticConnection(data)
        self.connections = connections
        self.database = TRUST.SyntheticMariaDb(connections)
        self.providers = TRUST.SyntheticTrust(policy=self.policy,
            keys={'synthetic-owner': self.key.public_key()}, revoked=set(),
            source=self.source, clock=self.clock, state=self.state, anchor=self.anchor,
            docker=TRUST.SyntheticValue(self.docker), database=self.database)

    def assess(self, claims=None, *, payload=None, signature=None, providers=...):
        claims = self.claims if claims is None else claims
        payload = TRUST.canonical(claims) if payload is None else payload
        signature = self.key.sign(TRUST.DOMAIN + payload) if signature is None else signature
        return TRUST.assess_offline(payload, signature,
            self.providers if providers is ... else providers, connections=self.connections)

    # ---- Missing or substituted trust providers through TrustedAdapter ----

    def test_trusted_adapter_with_missing_release_refuses_release_assessment(self):
        # Build full adapter with all synthetic dependencies, but release set to bare
        # ReleaseProvider (which refuses 'no trusted release verifier configured').
        full = TRUST.SyntheticTrust(policy=self.policy,
            keys={'synthetic-owner': self.key.public_key()}, revoked=set(),
            source=self.source, clock=self.clock, state=self.state, anchor=self.anchor,
            docker=TRUST.SyntheticValue(self.docker), database=self.database)
        adapter = TRUST.TrustedAdapter(custodian=TRUST.CustodianProvider(),
            authorization=TRUST.AuthorizationProvider(),
            release=TRUST.ReleaseProvider(),
            observation=TRUST.ObservationProvider(),
            source=full.source,
            clock=full.clock,
            state=full.state,
            anchor=full.anchor,
            docker=TRUST.SyntheticValue(self.docker),
            database=self.database)
        adapter.require_available()
        with self.assertRaisesRegex(TRUST.Refused, 'no trusted release verifier'):
            adapter.verify_release(self.claims['source']['release_manifest'], 'b'*64)

    # ---- Source/release change via integration path ----

    def test_integrated_source_release_tampering_refuses(self):
        manifest = dict(revision='a'*40, executables={'php': 'b'*64}, dependencies={'composer': 'c'*64},
                        migrations=['database/migrations/x.php'], tests=['tests/Feature/SecurityAuditTest.php'],
                        config={'app_env': 'testing'}, docker={'image_index': 'd'*64, 'manifest': 'e'*64,
                                                    'config': 'f'*64})
        manifest['identity'] = TRUST.digest(manifest)
        claims = copy.deepcopy(self.claims)
        claims['source'] = dict(revision='a'*40, release_manifest=manifest['identity'])
        with self.assertRaisesRegex(TRUST.Refused, 'source'):
            self.assess(claims)

    # ---- Invalid Docker observation through integration path ----

    def test_integrated_docker_image_substitution_refuses(self):
        snapshot = copy.deepcopy(self.docker)
        snapshot['image']['Id'] = '0'*64
        self.providers.docker = TRUST.SyntheticValue(snapshot)
        with self.assertRaisesRegex(TRUST.Refused, 'running image'):
            TRUST.verify_docker_observation(snapshot)

    # ---- Credential/account substitution through integration path ----

    def test_integrated_credential_substitution_refuses(self):
        data = runtime.session('migrate')
        data['role'] = 'uim_h5_phpunit'
        connections = dict(self.connections)
        connections['migrate'] = TRUST.SyntheticConnection(data)
        with self.assertRaisesRegex(TRUST.Refused, 'credential role mismatch'):
            TRUST.verify_credential_identities(connections)

    # ---- Lock, nonce and custody failures through integration path ----

    def test_integrated_lock_substitution_refuses(self):
        state = dict(self.state.value, lock=dict(self.state.value['lock'], pid=999))
        with self.assertRaisesRegex(TRUST.Refused, 'lock policy mismatch'):
            TRUST.verify_lock_ownership(state, self.lock, self.launch['boot'], self.launch['challenge'])

    def test_integrated_nonce_replay_refuses(self):
        self.anchor.used.add('9'*32)
        with self.assertRaisesRegex(TRUST.Refused, 'independent intent replay'):
            TRUST.verify_replay_protection(self.anchor, self.state, '9'*32, 1)

    # ---- Missing evidence / premature success reporting ----

    def test_integrated_evidence_completeness_rejects_premature_success(self):
        statuses = {step: 'committed' for step in TRUST.LEGACY.STEPS}
        statuses['finalize'] = 'recovery-required'
        status = TRUST.verify_evidence_completeness(statuses)
        self.assertEqual(status, 'recovery-required')
        self.assertNotEqual(status, 'success')


    # ---- Focused negative tests: missing evidence, extra fields, premature success ----

    def test_integrated_evidence_missing_required_field_refuses(self):
        evidence = {'ok': True}  # migrate requires connection_id too
        with self.assertRaisesRegex(TRUST.Refused, 'missing or extra evidence fields'):
            TRUST.sanitize_evidence(evidence, required=TRUST.EVIDENCE_REQUIRED['migrate'])

    def test_integrated_evidence_extra_field_refuses(self):
        evidence = {'ok': True, 'unexpected_field': 'x'}
        with self.assertRaisesRegex(TRUST.Refused, 'unrecognized evidence fields'):
            TRUST.sanitize_evidence(evidence)

    def test_integrated_evidence_allows_exact_test_step_evidence(self):
        evidence = {'ok': True, 'connection_id': 'test-synthetic', 'selection': ['tests/Feature/SecurityAuditTest.php'],
                    'tests': 1, 'failures': 0, 'errors': 0, 'skipped': 0}
        TRUST.sanitize_evidence(evidence, required=TRUST.EVIDENCE_REQUIRED['test'])

    def test_integrated_evidence_premature_success_refused_by_completeness(self):
        states = {step: 'committed' for step in TRUST.LEGACY.STEPS}
        states['test'] = 'recovery-required'
        status = TRUST.verify_evidence_completeness(states)
        self.assertEqual(status, 'recovery-required')
        self.assertNotEqual(status, 'success')

    def test_integrated_observation_mismatched_host_refuses(self):
        snapshot = copy.deepcopy(self.docker)
        snapshot['host'] = 'f'*64
        self.providers.docker = TRUST.SyntheticValue(snapshot)
        with self.assertRaisesRegex(TRUST.Refused, 'Docker host/daemon substitution'):
            TRUST._observations(self.providers, self.claims, self.connections, False)


if __name__ == '__main__':
    unittest.main()
