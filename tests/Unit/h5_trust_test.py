"""Stage A: synthetic signatures/providers only; no protected paths or live adapters."""
import copy
import importlib.util
import json
import os
import subprocess
import sys
import unittest
from pathlib import Path
from unittest.mock import patch

import h5_mariadb_test as old
import h5_runtime_test as runtime

SOURCE = old.ROOT / 'scripts/qa/h5_trust_contracts.py'
if SOURCE.exists():
    SPEC = importlib.util.spec_from_file_location('h5_trust', SOURCE)
    TRUST = importlib.util.module_from_spec(SPEC)
    SPEC.loader.exec_module(TRUST)
else:
    TRUST = None


class TrustContractTest(unittest.TestCase):
    def setUp(self):
        self.assertIsNotNone(TRUST, 'Stage A trust-contract module is missing')
        self.make_fixture()

    def make_fixture(self, operation='test', mode='execute'):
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
        lock = dict(boot=self.launch['boot'], challenge=self.launch['challenge'],
                    pid=123, start_ticks=456, executable='3'*64, device=1, inode=4)
        plan = [dict(name=operation, steps=list(h5.OPERATIONS[operation]),
                     argv=h5.TESTS[:] if operation == 'test' else [],
                     timeout=60, effects=list(TRUST.EFFECTS[operation]))]
        resource = h5.resource_digest('container', self.docker)
        if operation == 'create':
            self.docker['present'] = False
            resource = 'absent'
        recovery = None
        if mode == 'read-only-recovery':
            plan = [dict(name='inspect', steps=['resource-identity', 'journal-head'],
                         argv=[], timeout=60, effects=[])]
            recovery = dict(original_approval='4'*64, resource_binding=resource,
                            custody_head='5'*64, independent_head='5'*64)
        target = dict(identity=h5.TARGET[:], schemas=h5.SCHEMAS[:],
                      accounts={'initialize': 'root@localhost', 'migrate': 'uim_h5_migrator@%',
                                'test': 'uim_h5_phpunit@%', 'browser': 'uim_h5_browser@%',
                                'browser_write': 'uim_h5_browser_write@%'}, custody_policy='6'*64)
        self.policy = dict(epoch=1, key_id='synthetic-owner', source=dict(revision='a'*40, release_manifest='7'*64),
            target=target, launch=self.launch, operations=plan, resource_binding=resource,
            tests=dict(paths=h5.TESTS[:], cases=['synthetic-security', 'synthetic-folder', 'synthetic-personal']),
            mode=mode, recovery=recovery, lock=lock, docker_executable=self.docker['executable'],
            clock=dict(authority='synthetic-clock', max_offset=2, max_age=30, max_ticket_age=30, skew=2),
            bootstrap_grants=runtime.session('initialize')['rows']['SHOW GRANTS FOR CURRENT_USER()'])
        self.claims = dict(version=2, algorithm='Ed25519', key_id='synthetic-owner', policy_epoch=1,
            approval_id='8'*32, nonce='9'*32, issuer_sequence=1, issued_at=1500,
            not_before=1400, expires_at=2000,
            source=copy.deepcopy(self.policy['source']), target=copy.deepcopy(target),
            launch=copy.deepcopy(self.launch), operations=copy.deepcopy(plan),
            tests=copy.deepcopy(self.policy['tests']), resource_binding=resource,
            mode=mode, recovery=recovery, state=dict(custody_id='a'*64, head='5'*64, sequence=0),
            policy_digest=TRUST.digest(self.policy))
        self.source_value = dict(**self.policy['source'], sealed=True, identity='b'*64)
        self.clock_value = dict(utc=1500, boottime=500, boot=self.launch['boot'],
                                authority='synthetic-clock', offset=0, age=0, confident=True)
        state_value = dict(custody_id='a'*64, head='5'*64, sequence=0, present=True,
                           uncertain=False, lock=copy.deepcopy(lock), lock_held=True)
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
        self.database = TRUST.SyntheticMariaDb(connections)
        self.providers = TRUST.SyntheticTrust(policy=self.policy,
            keys={'synthetic-owner': self.key.public_key()}, revoked=set(),
            source=self.source, clock=self.clock, state=self.state, anchor=self.anchor,
            docker=TRUST.SyntheticValue(self.docker), database=self.database)
        self.connections = connections

    def assess(self, claims=None, *, payload=None, signature=None, providers=...):
        claims = self.claims if claims is None else claims
        payload = TRUST.canonical(claims) if payload is None else payload
        signature = self.key.sign(TRUST.DOMAIN + payload) if signature is None else signature
        return TRUST.assess_offline(payload, signature,
            self.providers if providers is ... else providers, connections=self.connections)

    def test_valid_v2_returns_no_execution_authority(self):
        result = self.assess()
        self.assertEqual(result['mode'], 'offline-contract')
        self.assertFalse(result['execution_authorized'])
        self.assertFalse(result['durable_recovery_verified'])
        self.assertIn(self.claims['nonce'], self.state.used)

    def test_all_existing_operation_scopes_are_bound(self):
        for operation in ('create', 'initialize', 'migrate', 'test', 'finalize'):
            with self.subTest(operation=operation):
                self.make_fixture(operation)
                self.assertFalse(self.assess()['execution_authorized'])

    def test_forged_wrong_issuer_and_cross_domain_signatures_refuse(self):
        payload = TRUST.canonical(self.claims)
        attacker = old.Ed25519PrivateKey.generate()
        for signature in (b'forged', attacker.sign(TRUST.DOMAIN+payload), self.key.sign(b'UIM/H5/v1\0'+payload)):
            with self.subTest(signature_length=len(signature)), self.assertRaises(TRUST.Refused):
                self.assess(signature=signature)
        self.assertEqual(self.state.used, set())

    def test_revoked_unknown_and_stale_policy_keys_refuse(self):
        self.providers.revoked.add('synthetic-owner')
        with self.assertRaisesRegex(TRUST.Refused, 'issuer'):
            self.assess()
        self.providers.revoked.clear()
        for changes in ({'key_id': 'unknown'}, {'policy_epoch': 0}, {'algorithm': 'none'}, {'version': 1}):
            with self.subTest(changes=changes), self.assertRaises(TRUST.Refused):
                self.assess(dict(self.claims, **changes))

    def test_noncanonical_duplicate_unknown_and_noninteger_claims_refuse(self):
        valid = TRUST.canonical(self.claims)
        variants = [b' '+valid, json.dumps(self.claims).encode(),
                    valid[:-1]+b',"version":2}', valid.replace(b'"version":2', b'"version":2.0'),
                    valid.replace(b'"version":2', b'"version":true'), b'{"value":NaN}', b'[]', b'{}',
                    b'x'*65537, b'\xff']
        for payload in variants:
            with self.subTest(length=len(payload)), self.assertRaises(TRUST.Refused):
                self.assess(payload=payload)
        with self.assertRaises(TRUST.Refused):
            self.assess(dict(self.claims, public_key='caller-key'))

    def test_each_source_target_launch_and_plan_component_is_exact(self):
        changes = [('source', 'revision', 'b'*40), ('source', 'release_manifest', 'b'*64),
                   ('launch', 'host', 'b'*64), ('launch', 'daemon', 'other'),
                   ('launch', 'challenge', 'b'*64), ('launch', 'boot', 'b'*32),
                   ('launch', 'session', 'b'*32), ('target', 'custody_policy', 'b'*64)]
        for section, field, value in changes:
            claims = copy.deepcopy(self.claims)
            claims[section][field] = value
            with self.subTest(section=section, field=field), self.assertRaises(TRUST.Refused):
                self.assess(claims)
        for field, value in (('operations', []), ('tests', {'paths': [], 'cases': []}),
                             ('resource_binding', 'b'*64), ('policy_digest', 'b'*64)):
            with self.subTest(field=field), self.assertRaises(TRUST.Refused):
                self.assess(dict(self.claims, **{field: value}))

    def test_test_options_and_effects_cannot_be_extended(self):
        for field, value in (('argv', [*old.MODULE.TESTS, '--filter=one']), ('effects', ['reset-database']),
                             ('steps', ['migrate', 'test']), ('timeout', True)):
            claims = copy.deepcopy(self.claims)
            claims['operations'][0][field] = value
            with self.subTest(field=field), self.assertRaises(TRUST.Refused):
                self.assess(claims)

    def test_expired_future_overlong_and_stale_issued_windows_refuse(self):
        for changes in ({'expires_at': 1500}, {'not_before': 1501}, {'expires_at': 5001},
                        {'issued_at': 1000}, {'issued_at': 1503}, {'expires_at': True}):
            with self.subTest(changes=changes), self.assertRaises(TRUST.Refused):
                self.assess(dict(self.claims, **changes))

    def test_absent_and_self_declared_live_providers_cannot_authorize(self):
        for provider in (None, object(), {'independently_trusted': True}, self.providers):
            with self.subTest(provider=type(provider).__name__), self.assertRaises(TRUST.Refused):
                TRUST.authorize_live(provider)
        with self.assertRaises(TRUST.Refused):
            self.assess(providers=None)

    def test_provider_interfaces_deny_by_default(self):
        for interface in (TRUST.SourceProvider, TRUST.ClockProvider, TRUST.ProtectedStateProvider,
                          TRUST.AnchorProvider, TRUST.DockerObservationProvider, TRUST.MariaDbObservationProvider):
            with self.subTest(interface=interface.__name__), self.assertRaises(TRUST.Refused):
                interface().read()

    def test_missing_source_clock_state_anchor_or_observers_refuse(self):
        for name in ('source', 'clock', 'state', 'anchor', 'docker', 'database'):
            provider = getattr(self.providers, name)
            setattr(self.providers, name, None)
            with self.subTest(provider=name), self.assertRaises(TRUST.Refused):
                self.assess()
            setattr(self.providers, name, provider)
        self.assertEqual(self.state.used, set())

    def test_source_measurement_and_preflight_source_drift_refuse(self):
        for field, value in (('revision', 'b'*40), ('release_manifest', 'b'*64), ('sealed', False)):
            self.providers.source = TRUST.SyntheticValue(dict(self.source_value, **{field: value}))
            with self.subTest(field=field), self.assertRaises(TRUST.Refused):
                self.assess()
        self.providers.source = TRUST.SyntheticValue(self.source_value,
            later=[dict(self.source_value, identity='c'*64)])
        with self.assertRaisesRegex(TRUST.Refused, 'source'):
            self.assess()

    def test_untrusted_clock_offset_age_and_boot_refuse(self):
        for field, value in (('confident', False), ('authority', 'other'), ('offset', 3),
                             ('age', 31), ('boot', 'b'*32), ('utc', True), ('boottime', -1)):
            self.providers.clock = TRUST.SyntheticValue(dict(self.clock_value, **{field: value}))
            with self.subTest(field=field), self.assertRaises(TRUST.Refused):
                self.assess()

    def test_clock_regression_expiry_and_monotonic_deadline_refuse(self):
        for changes in ({'utc': 1499}, {'boottime': 499}, {'utc': 2000, 'boottime': 1000},
                        {'utc': 1501, 'boottime': 560}, {'utc': 1501, 'boottime': 561}):
            self.providers.clock = TRUST.SyntheticValue(self.clock_value, later=[dict(self.clock_value, **changes)])
            with self.subTest(changes=changes), self.assertRaises(TRUST.Refused):
                self.assess()

    def test_same_nonce_replay_and_issuer_sequence_rollback_refuse(self):
        self.assess()
        with self.assertRaises(TRUST.Refused):
            self.assess()
        self.assertEqual(len(self.state.used), 1)
        self.make_fixture()
        for sequence in (0, 2, True):
            with self.subTest(sequence=sequence), self.assertRaises(TRUST.Refused):
                self.assess(dict(self.claims, issuer_sequence=sequence))

    def test_missing_or_rolled_back_state_never_auto_initializes(self):
        for field, value in (('present', False), ('head', 'b'*64), ('sequence', -1), ('uncertain', True)):
            original = self.state.value[field]
            self.state.value[field] = value
            with self.subTest(field=field), self.assertRaises(TRUST.Refused):
                self.assess()
            self.state.value[field] = original
        self.assess()
        self.state.value.update(head='5'*64, sequence=0)
        self.state.used.clear()
        self.anchor.value.update(head='b'*64, sequence=1)
        with self.assertRaises(TRUST.Refused):
            self.assess()

    def test_stale_or_divergent_independent_anchor_refuses(self):
        for field, value in (('present', False), ('head', 'b'*64), ('sequence', 1)):
            self.providers.anchor = TRUST.SyntheticAnchor(dict(self.anchor.value, **{field: value}))
            with self.subTest(field=field), self.assertRaises(TRUST.Refused):
                self.assess()

    def test_lock_loss_and_owner_substitution_refuse(self):
        self.state.value['lock_held'] = False
        with self.assertRaises(TRUST.Refused):
            self.assess()
        self.state.value['lock_held'] = True
        self.state.value['lock']['start_ticks'] += 1
        with self.assertRaises(TRUST.Refused):
            self.assess()

    def test_restart_cannot_adopt_existing_session(self):
        self.assess()
        restarted = self.state.restart()
        self.providers.state = restarted
        # Rebind all ordinary freshness checks so only restart uncertainty rejects.
        self.anchor.value.update({key: restarted.value[key] for key in ('custody_id', 'head', 'sequence')})
        self.claims['state'] = {key: restarted.value[key] for key in ('custody_id', 'head', 'sequence')}
        self.claims.update(nonce='a'*32, approval_id='b'*32,
                           issuer_sequence=restarted.value['sequence']+1)
        with self.assertRaisesRegex(TRUST.Refused, 'state requires read-only recovery'):
            self.assess()
        self.assertTrue(restarted.value['uncertain'])
        self.assertEqual(len(self.anchor.intents), 1)
        # The original acknowledged, non-restarted state accepts this same ticket.
        self.providers.state = self.state
        self.assertFalse(self.assess()['execution_authorized'])

    def test_ambiguous_write_and_double_sync_marker_failure_burn_nonce(self):
        for faults in ({'file-sync'}, {'directory-sync'}, {'directory-sync', 'recovery-marker'}):
            self.make_fixture()
            self.state.faults = faults
            with self.subTest(faults=faults), self.assertRaises(TRUST.Refused):
                self.assess()
            self.assertIn(self.claims['nonce'], self.state.used)
            self.assertTrue(self.state.value['uncertain'])
            self.state.faults = set()
            with self.assertRaises(TRUST.Refused):
                self.assess(dict(self.claims, nonce='a'*32))

    def test_read_only_recovery_requires_anchor_and_never_clears_uncertainty(self):
        self.make_fixture(mode='read-only-recovery')
        self.state.value['uncertain'] = True
        result = self.assess()
        self.assertTrue(result['read_only'])
        self.assertFalse(result['execution_authorized'])
        self.assertTrue(self.state.value['uncertain'])
        self.make_fixture(mode='read-only-recovery')
        self.providers.anchor = None
        with self.assertRaises(TRUST.Refused):
            self.assess()

    def test_recovery_cannot_request_writes_shell_or_clear(self):
        self.make_fixture(mode='read-only-recovery')
        for name in ('migrate', 'test', 'shell', 'clear', 'dispose'):
            claims = copy.deepcopy(self.claims)
            claims['operations'][0]['name'] = name
            with self.subTest(operation=name), self.assertRaises(TRUST.Refused):
                self.assess(claims)

    def test_docker_network_container_image_or_executable_substitution_refuses(self):
        for mutate in (
            lambda d: d.update(host='b'*64),
            lambda d: d.update(daemon='other-daemon'),
            lambda d: d['container'].update(Id='b'*64),
            lambda d: d['network'].update(Id='b'*64),
            lambda d: d['image'].update(Id='sha256:'+'b'*64),
            lambda d: d['executable'].update(inode=99),
            lambda d: d['container']['NetworkSettings']['Networks'][old.MODULE.NAME+'-net'].update(NetworkID='b'*64),
        ):
            snapshot = copy.deepcopy(self.docker)
            mutate(snapshot)
            self.providers.docker = TRUST.SyntheticValue(snapshot)
            with self.subTest(snapshot_id=snapshot['container']['Id']), self.assertRaises(TRUST.Refused):
                self.assess()

    def test_wrong_database_account_grants_and_endpoint_refuse(self):
        for change in ('account', 'grants', 'endpoint', 'container'):
            self.make_fixture()
            connection = self.connections['test']
            if change == 'account':
                row = list(connection.data['rows'][old.MODULE.IDENTITY][0])
                row[2] = 'root@localhost'
                connection.data['rows'][old.MODULE.IDENTITY] = [tuple(row)]
            elif change == 'grants':
                connection.data['rows']['SHOW GRANTS FOR CURRENT_USER()'].append(('GRANT ALL ON *.*',))
            elif change == 'endpoint':
                connection.data['endpoint'] = ('127.0.0.1', 3316)
            else:
                connection.data['container_id'] = 'b'*64
            with self.subTest(change=change), self.assertRaises(TRUST.Refused):
                self.assess()

    def test_equal_string_id_does_not_replace_actual_owning_connection(self):
        substitute = TRUST.SyntheticConnection(copy.deepcopy(self.connections['test'].data))
        self.connections = {**self.connections, 'test': substitute}
        with self.assertRaisesRegex(TRUST.Refused, 'owning connection'):
            self.assess()

    def test_migration_and_test_credentials_cannot_alias(self):
        self.connections['test'].data['credential_id'] = self.connections['migrate'].data['credential_id']
        with self.assertRaisesRegex(TRUST.Refused, 'credential'):
            self.assess()

    def test_database_connection_id_observation_must_match_handle(self):
        self.connections['test'].data['rows']['SELECT CONNECTION_ID()'] = [(999,)]
        with self.assertRaisesRegex(TRUST.Refused, 'connection'):
            self.assess()

    def test_operational_flags_never_enable_stage_a(self):
        with patch.dict(os.environ, {'H5_MARIADB_EXECUTE': '1', 'H5_TRUSTED': '1'}):
            with self.assertRaises(TRUST.Refused):
                TRUST.authorize_live(self.providers)
            self.assertFalse(self.assess()['execution_authorized'])

    def test_local_state_rollback_cannot_replay_even_before_anchor_head_seal(self):
        original = copy.deepcopy(self.state.value)
        self.assess()
        self.state.value = original
        self.state.used.clear()
        # Independent intent retention, not automatic copying of the local head,
        # must reject this original ticket even while the old head is still sealed.
        with self.assertRaisesRegex(TRUST.Refused, 'independent intent'):
            self.assess()

    def test_independent_intent_failure_blocks_local_reservation(self):
        self.anchor.fail_reservation = True
        with self.assertRaises(TRUST.Refused):
            self.assess()
        self.assertEqual(self.state.used, set())
        self.assertTrue(self.anchor.uncertain)

    def test_post_reservation_source_or_clock_drift_quarantines_burned_intent(self):
        for provider in ('source', 'clock'):
            self.make_fixture()
            if provider == 'source':
                self.providers.source = TRUST.SyntheticValue(self.source_value,
                    later=[self.source_value, dict(self.source_value, identity='c'*64)])
            else:
                self.providers.clock = TRUST.SyntheticValue(self.clock_value,
                    later=[self.clock_value, dict(self.clock_value, utc=2000, boottime=1000)])
            with self.subTest(provider=provider), self.assertRaises(TRUST.Refused):
                self.assess()
            self.assertIn(self.claims['nonce'], self.state.used)
            self.assertTrue(self.state.value['uncertain'])

    def test_post_reservation_observation_substitution_is_not_accepted(self):
        substituted = copy.deepcopy(self.docker)
        substituted['container']['Id'] = 'b'*64
        self.providers.docker = TRUST.SyntheticValue(self.docker, later=[substituted])
        with self.assertRaises(TRUST.Refused):
            self.assess()
        self.assertIn(self.claims['nonce'], self.state.used)
        self.assertTrue(self.state.value['uncertain'])

    def test_new_launch_cannot_reuse_ticket_after_both_fixture_stores_are_lost(self):
        local_before = copy.deepcopy(self.state.value)
        anchor_before = copy.deepcopy(self.anchor.value)
        payload = TRUST.canonical(self.claims)
        signature = self.key.sign(TRUST.DOMAIN+payload)
        self.assess(payload=payload, signature=signature)
        self.providers.state = TRUST.SyntheticState(local_before)
        self.providers.anchor = TRUST.SyntheticAnchor(anchor_before)
        self.policy['launch']['challenge'] = 'b'*64
        self.policy['lock']['challenge'] = 'b'*64
        self.providers.state.value['lock']['challenge'] = 'b'*64
        self.providers.policy = copy.deepcopy(self.policy)
        with self.assertRaises(TRUST.Refused):
            self.assess(payload=payload, signature=signature)

    def test_default_provider_objects_cannot_self_attest_availability(self):
        self.providers.source = TRUST.SourceProvider()
        with self.assertRaisesRegex(TRUST.Refused, 'no independently trusted source'):
            self.assess()

    def test_signed_target_cannot_broaden_to_mysql_even_with_bad_fixture_policy(self):
        self.policy['target']['identity'][3] = '127.0.0.1:3316'
        self.providers.policy = copy.deepcopy(self.policy)
        self.claims['target'] = copy.deepcopy(self.policy['target'])
        self.claims['policy_digest'] = TRUST.digest(self.policy)
        with self.assertRaisesRegex(TRUST.Refused, 'H5 target'):
            self.assess()

    def test_read_only_recovery_cannot_smuggle_write_effects_in_fixture_policy(self):
        self.make_fixture(mode='read-only-recovery')
        self.policy['operations'][0]['effects'] = ['migrate']
        self.providers.policy = copy.deepcopy(self.policy)
        self.claims['operations'] = copy.deepcopy(self.policy['operations'])
        self.claims['policy_digest'] = TRUST.digest(self.policy)
        with self.assertRaisesRegex(TRUST.Refused, 'read-only recovery'):
            self.assess()

    def test_module_direct_invocation_refuses_instead_of_becoming_an_adapter(self):
        child = subprocess.run([sys.executable, '-I', '-B', str(SOURCE), 'create'],
                               capture_output=True, text=True, timeout=10)
        self.assertEqual(child.returncode, 2)
        self.assertEqual(child.stdout, '')

    def test_separate_opaque_handles_must_not_share_one_observed_connection_number(self):
        self.make_fixture('finalize')
        first, second = self.connections['migrate'], self.connections['test']
        second.data['number'] = first.data['number']
        second.data['rows']['SELECT CONNECTION_ID()'] = [(first.data['number'],)]
        with self.assertRaisesRegex(TRUST.Refused, 'separate.*connection'):
            self.assess()

    def test_consecutive_utc_reading_regression_quarantines_reservation(self):
        self.providers.clock = TRUST.SyntheticValue(self.clock_value, later=[
            dict(self.clock_value, utc=1505, boottime=505),
            dict(self.clock_value, utc=1501, boottime=506)])
        with self.assertRaisesRegex(TRUST.Refused, 'clock regression'):
            self.assess()
        self.assertIn(self.claims['nonce'], self.state.used)
        self.assertTrue(self.state.value['uncertain'])

    def test_consecutive_boottime_regression_quarantines_reservation(self):
        self.providers.clock = TRUST.SyntheticValue(self.clock_value, later=[
            dict(self.clock_value, utc=1501, boottime=530),
            dict(self.clock_value, utc=1502, boottime=520)])
        with self.assertRaisesRegex(TRUST.Refused, 'clock regression'):
            self.assess()
        self.assertTrue(self.state.value['uncertain'])

    def test_original_deadline_is_not_extended_by_intermediate_reading(self):
        self.providers.clock = TRUST.SyntheticValue(self.clock_value, later=[
            dict(self.clock_value, utc=1501, boottime=550),
            dict(self.clock_value, utc=1502, boottime=560)])
        with self.assertRaisesRegex(TRUST.Refused, 'monotonic deadline'):
            self.assess()
        self.assertTrue(self.state.value['uncertain'])

    def test_consecutive_readings_before_original_deadline_are_accepted(self):
        self.providers.clock = TRUST.SyntheticValue(self.clock_value, later=[
            dict(self.clock_value, utc=1501, boottime=530),
            dict(self.clock_value, utc=1502, boottime=559)])
        self.assertFalse(self.assess()['execution_authorized'])
        self.assertFalse(self.state.value['uncertain'])

    def recovery_inspection(self, step):
        self.make_fixture(mode='read-only-recovery')
        self.policy['operations'][0]['steps'] = [step]
        self.providers.policy = copy.deepcopy(self.policy)
        self.claims['operations'] = copy.deepcopy(self.policy['operations'])
        self.claims['policy_digest'] = TRUST.digest(self.policy)

    def test_audit_prefix_requires_supplied_owning_connection(self):
        self.recovery_inspection('audit-prefix')
        self.connections = {}
        with self.assertRaisesRegex(TRUST.Refused, 'owning connection'):
            self.assess()
        self.assertEqual(self.anchor.intents, {})

    def test_each_database_recovery_inspection_checks_all_identity_boundaries(self):
        for step in ('database-identity', 'audit-prefix'):
            for fault in ('account', 'schema', 'version', 'grants', 'endpoint', 'container', 'number', 'handle'):
                self.recovery_inspection(step)
                connection = self.connections['test']
                if fault in ('account', 'schema', 'version'):
                    row = list(connection.data['rows'][old.MODULE.IDENTITY][0])
                    index, value = {'account': (2, 'root@localhost'), 'schema': (1, 'chs_uim_test'),
                                    'version': (0, '8.0.45')}[fault]
                    row[index] = value
                    connection.data['rows'][old.MODULE.IDENTITY] = [tuple(row)]
                elif fault == 'grants':
                    connection.data['rows']['SHOW GRANTS FOR CURRENT_USER()'].append(('GRANT ALL ON *.*',))
                elif fault == 'endpoint':
                    connection.data['endpoint'] = ('127.0.0.1', 3316)
                elif fault == 'container':
                    connection.data['container_id'] = 'b'*64
                elif fault == 'number':
                    connection.data['rows']['SELECT CONNECTION_ID()'] = [(999,)]
                else:
                    self.connections['test'] = TRUST.SyntheticConnection(connection.data)
                with self.subTest(step=step, fault=fault), self.assertRaises(TRUST.Refused):
                    self.assess()
                self.assertEqual(self.anchor.intents, {})

    def test_database_recovery_inspections_accept_valid_read_only_binding(self):
        for step in ('database-identity', 'audit-prefix'):
            self.recovery_inspection(step)
            self.state.value['uncertain'] = True
            with self.subTest(step=step):
                result = self.assess()
                self.assertTrue(result['read_only'])
                self.assertFalse(result['execution_authorized'])
                self.assertTrue(self.state.value['uncertain'])

    def source_custody_fault(self, change, *, read_number=2):
        original = self.source.read
        calls = []
        def read():
            calls.append(1)
            if len(calls) == read_number:
                change()
            return original()
        with patch.object(self.source, 'read', side_effect=read):
            with self.assertRaises(TRUST.Refused):
                self.assess()

    def test_late_lock_loss_refuses_before_independent_reservation(self):
        self.source_custody_fault(lambda: self.state.value.update(lock_held=False))
        self.assertEqual(self.state.used, set())
        self.assertEqual(self.anchor.intents, {})

    def test_late_anchor_loss_refuses_before_independent_reservation(self):
        self.source_custody_fault(lambda: self.anchor.value.update(present=False))
        self.assertEqual(self.state.used, set())
        self.assertEqual(self.anchor.intents, {})

    def test_custody_owner_head_and_anchor_changes_during_preflight_refuse(self):
        for location, field, value in (
            ('lock', 'start_ticks', 457), ('lock', 'inode', 5), ('state', 'head', 'b'*64),
            ('state', 'uncertain', True), ('anchor', 'head', 'b'*64),
            ('anchor', 'sequence', 1), ('anchor', 'custody_id', 'b'*64), ('anchor', 'uncertain', True),
        ):
            self.make_fixture()
            def change():
                if location == 'lock':
                    self.state.value['lock'][field] = value
                elif location == 'state':
                    self.state.value[field] = value
                elif field == 'uncertain':
                    self.anchor.uncertain = value
                else:
                    self.anchor.value[field] = value
            with self.subTest(location=location, field=field):
                self.source_custody_fault(change)
                self.assertEqual(self.state.used, set())
                self.assertEqual(self.anchor.intents, {})

    def test_anchor_reservation_rechecks_its_current_snapshot(self):
        original = self.anchor.reserve_intent
        def reserve(*args, **kwargs):
            self.anchor.value['present'] = False
            return original(*args, **kwargs)
        with patch.object(self.anchor, 'reserve_intent', side_effect=reserve):
            with self.assertRaises(TRUST.Refused):
                self.assess()
        self.assertEqual(self.anchor.intents, {})
        self.assertEqual(self.state.used, set())

    def test_changes_after_independent_intent_burn_it_without_local_reservation(self):
        for location in ('lock', 'anchor'):
            self.make_fixture()
            original = self.anchor.reserve_intent
            def reserve(*args, **kwargs):
                result = original(*args, **kwargs)
                if location == 'lock':
                    self.state.value['lock_held'] = False
                else:
                    self.anchor.value['present'] = False
                return result
            with self.subTest(location=location), patch.object(self.anchor, 'reserve_intent', side_effect=reserve):
                with self.assertRaises(TRUST.Refused):
                    self.assess()
            self.assertEqual(len(self.anchor.intents), 1)
            self.assertEqual(self.state.used, set())
            self.assertTrue(self.state.value['uncertain'])

    def test_local_reservation_rechecks_lock_ownership_inside_its_guard(self):
        original = self.state.reserve
        def reserve(*args, **kwargs):
            self.state.value['lock_held'] = False
            return original(*args, **kwargs)
        with patch.object(self.state, 'reserve', side_effect=reserve):
            with self.assertRaises(TRUST.Refused):
                self.assess()
        self.assertEqual(len(self.anchor.intents), 1)
        self.assertEqual(self.state.used, set())
        self.assertTrue(self.state.value['uncertain'])

    def test_post_reservation_custody_loss_quarantines_without_recycling_intent(self):
        for location in ('lock', 'anchor', 'intent'):
            self.make_fixture()
            def change():
                if location == 'lock':
                    self.state.value['lock_held'] = False
                elif location == 'anchor':
                    self.anchor.value['present'] = False
                else:
                    self.anchor.intents.clear()
            with self.subTest(location=location):
                self.source_custody_fault(change, read_number=3)
                self.assertIn(self.claims['nonce'], self.state.used)
                self.assertTrue(self.state.value['uncertain'])
                # A fresh nonce cannot silently turn this uncertain session healthy.
                with self.assertRaises(TRUST.Refused):
                    self.assess(dict(self.claims, nonce='a'*32))

    def test_late_refusal_remains_latched_if_recovery_marker_also_fails(self):
        self.state.faults = {'recovery-marker'}
        self.source_custody_fault(lambda: self.state.value.update(lock_held=False), read_number=3)
        self.assertIn(self.claims['nonce'], self.state.used)
        self.assertEqual(len(self.anchor.intents), 1)
        self.assertTrue(self.state.value['uncertain'])

    def test_lock_identity_does_not_accept_boolean_as_numeric_device(self):
        self.state.value['lock']['device'] = True  # True == 1 in Python, not in the contract.
        with self.assertRaisesRegex(TRUST.Refused, 'lock ownership'):
            self.assess()
        self.assertEqual(self.anchor.intents, {})

    def test_lost_local_acknowledgement_cannot_recycle_independent_intent(self):
        self.source_custody_fault(self.state.used.clear, read_number=3)
        self.assertTrue(self.state.value['uncertain'])
        self.assertIn(self.claims['nonce'], self.anchor.used)
        self.assertEqual(len(self.anchor.intents), 1)
        with self.assertRaises(TRUST.Refused):
            self.assess(dict(self.claims, nonce='a'*32))


if __name__ == '__main__':
    unittest.main()
