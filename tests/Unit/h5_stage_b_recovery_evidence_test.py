"""Stage B3: recovery, evidence and credential contracts — offline, synthetic.

No real credentials, signing keys, Docker/DB connections, privileged resources or
trust installation. All fixtures are synthetic and every contract remains fail-closed.
"""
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


class RecoveryEvidenceTest(unittest.TestCase):
    """Focused offline positive/negative tests for Stage B3 contracts."""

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
            source=dict(revision='a'*40, release_manifest='7'*64),
            target=target, launch=self.launch, operations=self.plan, resource_binding=self.resource,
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

    def _rewire(self):
        self.providers = TRUST.SyntheticTrust(policy=self.policy,
            keys={'synthetic-owner': self.key.public_key()}, revoked=set(),
            source=self.source, clock=self.clock, state=self.state, anchor=self.anchor,
            docker=TRUST.SyntheticValue(self.docker), database=self.database)

    # ---- credential identities ----

    def test_credential_identities_positive(self):
        result = TRUST.verify_credential_identities(self.connections)
        self.assertEqual(set(result), {'initialize', 'migrate', 'test'})
        self.assertEqual(result['initialize'], 'initialize-synthetic')
        self.assertEqual(result['migrate'], 'migrate-synthetic')
        self.assertEqual(result['test'], 'test-synthetic')

    def test_credential_identities_duplicate_credential_refuses(self):
        connections = dict(self.connections)
        connections['test'] = TRUST.SyntheticConnection(
            dict(connections['test'].data, credential_id='migrate-synthetic'))
        with self.assertRaisesRegex(TRUST.Refused, 'credential identity collision'):
            TRUST.verify_credential_identities(connections)

    def test_credential_identities_duplicate_number_refuses(self):
        connections = dict(self.connections)
        connections['test'] = TRUST.SyntheticConnection(
            dict(connections['test'].data, number=2))
        with self.assertRaisesRegex(TRUST.Refused, 'connection number collision'):
            TRUST.verify_credential_identities(connections)

    def test_credential_identities_wrong_role_refuses(self):
        connections = dict(self.connections)
        connections['migrate'] = TRUST.SyntheticConnection(
            dict(connections['migrate'].data, role='uim_h5_phpunit'))
        with self.assertRaisesRegex(TRUST.Refused, 'credential role mismatch'):
            TRUST.verify_credential_identities(connections)

    def test_credential_identities_wrong_endpoint_refuses(self):
        connections = dict(self.connections)
        connections['test'] = TRUST.SyntheticConnection(
            dict(connections['test'].data, endpoint=('container-socket', 3306)))
        with self.assertRaisesRegex(TRUST.Refused, 'credential endpoint mismatch'):
            TRUST.verify_credential_identities(connections)

    def test_credential_identities_missing_phase_refuses(self):
        with self.assertRaisesRegex(TRUST.Refused, 'missing credential phase'):
            TRUST.verify_credential_identities({'initialize': self.connections['initialize']})

    # ---- lock ownership ----

    def test_lock_ownership_positive(self):
        TRUST.verify_lock_ownership(self.state.value, self.lock,
                                    self.launch['boot'], self.launch['challenge'])

    def test_lock_ownership_not_held_refuses(self):
        state = dict(self.state.value, lock_held=False)
        with self.assertRaisesRegex(TRUST.Refused, 'lock not held'):
            TRUST.verify_lock_ownership(state, self.lock,
                                        self.launch['boot'], self.launch['challenge'])

    def test_lock_ownership_boot_mismatch_refuses(self):
        with self.assertRaisesRegex(TRUST.Refused, 'lock boot/challenge mismatch'):
            TRUST.verify_lock_ownership(self.state.value, self.lock,
                                        'wrong-boot', self.launch['challenge'])

    # ---- replay protection ----

    def test_replay_protection_positive(self):
        TRUST.verify_replay_protection(self.anchor, self.state, 'fresh-nonce', 1)

    def test_replay_protection_anchor_nonce_refuses(self):
        self.anchor.used.add('reused')
        with self.assertRaisesRegex(TRUST.Refused, 'independent intent replay'):
            TRUST.verify_replay_protection(self.anchor, self.state, 'reused', 1)

    def test_replay_protection_sequence_gap_refuses(self):
        with self.assertRaisesRegex(TRUST.Refused, 'issuer sequence rollback/gap'):
            TRUST.verify_replay_protection(self.anchor, self.state, 'fresh-nonce', 3)

    # ---- restart / rollback ----

    def test_restart_recovery_requires_uncertain_state(self):
        self.state.quarantine()
        restarted = TRUST.verify_restart_recovery(self.state)
        self.assertTrue(restarted.value['uncertain'])
        self.assertEqual(restarted.used, set())

    def test_restart_recovery_refuses_ununcertain_state(self):
        with self.assertRaisesRegex(TRUST.Refused, 'restart requires read-only recovery'):
            TRUST.verify_restart_recovery(self.state)

    def test_assessment_after_restart_refuses(self):
        quarantined = TRUST.SyntheticState(dict(custody_id='a'*64, head='5'*64, sequence=0,
            present=True, uncertain=True, lock=copy.deepcopy(self.lock), lock_held=True))
        self.providers = TRUST.SyntheticTrust(policy=self.policy,
            keys={'synthetic-owner': self.key.public_key()}, revoked=set(),
            source=self.source, clock=self.clock, state=quarantined, anchor=self.anchor,
            docker=TRUST.SyntheticValue(self.docker), database=self.database)
        with self.assertRaisesRegex(TRUST.Refused, 'state requires read-only recovery'):
            self.assess(self.claims)

    # ---- ambiguous commits ----

    def test_ambiguous_commit_without_ack_refuses(self):
        self.state.quarantine()
        with self.assertRaisesRegex(TRUST.Refused, 'fsync acknowledgement missing'):
            TRUST.verify_ambiguous_commit(self.state, has_acknowledgement=False)

    def test_ambiguous_commit_with_ack_still_refuses(self):
        self.state.quarantine()
        with self.assertRaisesRegex(TRUST.Refused, 'recovery-marker failed'):
            TRUST.verify_ambiguous_commit(self.state, has_acknowledgement=True)

    def test_ambiguous_commit_requires_quarantine(self):
        with self.assertRaisesRegex(TRUST.Refused, 'ambiguous state requires quarantine'):
            TRUST.verify_ambiguous_commit(self.state, has_acknowledgement=True)

    # ---- recovery authorization ----

    def _recovery_claims(self):
        recovery = dict(original_approval='4'*64, resource_binding=self.resource,
                        custody_head='5'*64, independent_head='5'*64)
        return dict(version=2, algorithm='Ed25519', key_id='synthetic-owner', policy_epoch=1,
            approval_id='8'*32, nonce='9'*32, issuer_sequence=1, issued_at=1500,
            not_before=1400, expires_at=2000,
            source=copy.deepcopy(self.policy['source']), target=copy.deepcopy(self.policy['target']),
            launch=copy.deepcopy(self.launch),
            operations=[dict(name='inspect', steps=['resource-identity', 'journal-head'],
                             argv=[], timeout=60, effects=[])],
            tests=copy.deepcopy(self.policy['tests']), resource_binding=self.resource,
            mode='read-only-recovery', recovery=recovery,
            state=dict(custody_id='a'*64, head='5'*64, sequence=0),
            policy_digest=TRUST.digest(self.policy))

    def test_recovery_authorization_positive(self):
        claims = self._recovery_claims()
        TRUST.verify_recovery_authorization(claims, '5'*64, '5'*64, self.resource, '4'*64)

    def test_recovery_authorization_wrong_mode_refuses(self):
        claims = self._recovery_claims()
        claims['mode'] = 'execute'
        with self.assertRaisesRegex(TRUST.Refused, 'recovery mode required'):
            TRUST.verify_recovery_authorization(claims, '5'*64, '5'*64, self.resource, '4'*64)

    def test_recovery_authorization_original_approval_mismatch_refuses(self):
        claims = self._recovery_claims()
        claims['recovery']['original_approval'] = '9'*64
        with self.assertRaisesRegex(TRUST.Refused, 'original approval mismatch'):
            TRUST.verify_recovery_authorization(claims, '5'*64, '5'*64, self.resource, '4'*64)

    def test_recovery_authorization_custody_head_mismatch_refuses(self):
        claims = self._recovery_claims()
        with self.assertRaisesRegex(TRUST.Refused, 'custody head mismatch'):
            TRUST.verify_recovery_authorization(claims, 'wrong', '5'*64, self.resource, '4'*64)

    def test_recovery_authorization_non_inspect_operation_refuses(self):
        claims = self._recovery_claims()
        claims['operations'] = [dict(name='test', steps=[], argv=[], timeout=60, effects=[])]
        with self.assertRaisesRegex(TRUST.Refused, 'recovery operation scope'):
            TRUST.verify_recovery_authorization(claims, '5'*64, '5'*64, self.resource, '4'*64)

    # ---- evidence sanitization ----

    def test_sanitize_evidence_positive(self):
        evidence = {'ok': True, 'connection_id': 'opaque',
                    'selection': ['tests/Feature/SecurityAuditTest.php'],
                    'tests': 3, 'failures': 0, 'errors': 0, 'skipped': 0,
                    'manifest_digest': 'b'*64}
        TRUST.sanitize_evidence(evidence)

    def test_sanitize_evidence_rejects_credential_field(self):
        with self.assertRaisesRegex(TRUST.Refused, 'unrecognized evidence fields'):
            TRUST.sanitize_evidence({'ok': True, 'credential_id': 'root-synthetic'})

    def test_sanitize_evidence_rejects_password_field(self):
        with self.assertRaisesRegex(TRUST.Refused, 'unrecognized evidence fields'):
            TRUST.sanitize_evidence({'ok': True, 'password': 'hunter2'})

    def test_sanitize_evidence_rejects_non_dict(self):
        with self.assertRaisesRegex(TRUST.Refused, 'evidence type'):
            TRUST.sanitize_evidence(['ok'])

    def test_sanitize_evidence_rejects_bad_connection_id(self):
        with self.assertRaisesRegex(TRUST.Refused, 'opaque connection id'):
            TRUST.sanitize_evidence({'ok': True, 'connection_id': 123})

    # ---- evidence completeness ----

    def test_evidence_completeness_all_committed_is_not_success(self):
        states = {step: 'committed' for step in TRUST.LEGACY.STEPS}
        status = TRUST.verify_evidence_completeness(states)
        self.assertEqual(status, 'executed-awaiting-independent-evidence-verification')
        self.assertNotEqual(status, 'success')

    def test_evidence_completeness_pending_is_recovery(self):
        states = {step: 'committed' for step in TRUST.LEGACY.STEPS}
        states['test'] = 'pending'
        self.assertEqual(TRUST.verify_evidence_completeness(states), 'recovery-required')

    def test_evidence_completeness_failed(self):
        states = {step: 'committed' for step in TRUST.LEGACY.STEPS}
        states['migrate'] = 'failed'
        self.assertEqual(TRUST.verify_evidence_completeness(states), 'failed')

    def test_evidence_completeness_partial(self):
        states = {step: 'committed' for step in TRUST.LEGACY.STEPS[:3]}
        states.update({step: 'not-executed' for step in TRUST.LEGACY.STEPS[3:]})
        self.assertEqual(TRUST.verify_evidence_completeness(states), 'partial')

    def test_evidence_completeness_preparation(self):
        states = {step: 'not-executed' for step in TRUST.LEGACY.STEPS}
        self.assertEqual(TRUST.verify_evidence_completeness(states), 'preparation')

    def test_evidence_completeness_non_dict_refuses(self):
        with self.assertRaisesRegex(TRUST.Refused, 'step states'):
            TRUST.verify_evidence_completeness(['committed'])

    # ---- integration: no execution authority ----

    def test_valid_assessment_returns_no_execution_authority(self):
        result = self.assess()
        self.assertEqual(result['mode'], 'offline-contract')
        self.assertFalse(result['execution_authorized'])
        self.assertFalse(result['durable_recovery_verified'])
        self.assertIn(self.claims['nonce'], self.state.used)

    def test_read_only_recovery_assessment_returns_no_effects(self):
        claims = self._recovery_claims()
        claims['state'] = dict(custody_id='a'*64, head='5'*64, sequence=0)
        claims['policy_digest'] = TRUST.digest(dict(self.policy,
            mode='read-only-recovery',
            operations=claims['operations'],
            recovery=dict(original_approval='4'*64, resource_binding=self.resource,
                          custody_head='5'*64, independent_head='5'*64)))
        policy = dict(self.policy, mode='read-only-recovery',
                      operations=claims['operations'],
                      recovery=dict(original_approval='4'*64, resource_binding=self.resource,
                                    custody_head='5'*64, independent_head='5'*64))
        self.providers = TRUST.SyntheticTrust(policy=policy,
            keys={'synthetic-owner': self.key.public_key()}, revoked=set(),
            source=self.source, clock=self.clock, state=self.state, anchor=self.anchor,
            docker=TRUST.SyntheticValue(self.docker), database=self.database)
        result = self.assess(claims)
        self.assertTrue(result['read_only'])
        self.assertFalse(result['execution_authorized'])


if __name__ == '__main__':
    unittest.main()