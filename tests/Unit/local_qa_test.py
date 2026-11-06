"""Option B offline contracts: no Docker, MySQL, real secrets or live QA locks."""
import copy
import importlib.util
import io
import os
from pathlib import Path
import stat
import sys
import tempfile
import unittest
from unittest.mock import patch
from types import SimpleNamespace

sys.dont_write_bytecode = True
ROOT = Path(__file__).resolve().parents[2]


class LocalQaTest(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        path = ROOT / 'scripts/qa/local-qa.py'
        if not path.is_file():
            raise AssertionError('Separate Option B runner is missing')
        spec = importlib.util.spec_from_file_location('local_qa', path)
        cls.qa = importlib.util.module_from_spec(spec)
        spec.loader.exec_module(cls.qa)

    def state(self):
        return dict(self.qa.TARGET, purpose='owner-local-option-b-only',
                    container_id='a' * 64, image_id='sha256:' + 'b' * 64,
                    network_id='c' * 64, server_uuid='019a52bc-0000-4000-8000-000000000003',
                    volume_created_at='2026-11-06T00:00:00Z', account_host='172.30.90.1',
                    password='0123456789abcdef' * 4,
                    relay={'unit': 'uim-option-b-3315.service', 'invocation_id': 'd' * 32,
                           'pid': 200, 'start_ticks': 12345, 'exe_path': '/usr/bin/socat1',
                           'exe_device': 32, 'exe_inode': 123456})

    def container(self):
        state = self.state()
        return dict(id=state['container_id'], name='/' + state['container'],
                    image=state['image'], image_id=state['image_id'], running=True,
                    labels={self.qa.LABEL: self.qa.MARKER}, privileged=False,
                    network_mode=state['network'], networks={state['network']: {
                        'NetworkID': state['network_id'], 'IPAddress': '172.30.90.2',
                        'Gateway': '', 'GlobalIPv6Address': ''}},
                    ports={'3306/tcp': None, '33060/tcp': None},
                    configured_ports={'3306/tcp': [{'HostIp': '127.0.0.1', 'HostPort': '3315'}]},
                    dns=[], dns_search=[], dns_options=[], extra_hosts=None,
                    mounts=[{'Type': 'volume', 'Name': state['volume'], 'Destination': '/var/lib/mysql', 'RW': True},
                            {'Type': 'bind', 'Source': '/synthetic/private/mysql-root-password',
                             'Destination': '/run/secrets/mysql_root_password', 'RW': False}],
                    memory=805306368, swap=805306368, cpus=1000000000, pids=256,
                    restart='no', command=['mysqld', *self.qa.SERVER_OPTIONS])

    def resources(self, created_at):
        state = self.state()
        volume = {'Name': state['volume'], 'Driver': 'local', 'Options': None,
                  'CreatedAt': created_at, 'Labels': {self.qa.LABEL: self.qa.MARKER}}
        network = {'Id': state['network_id'], 'Name': state['network'], 'Internal': True,
                   'Driver': 'bridge', 'EnableIPv6': False, 'Options': {},
                   'IPAM': {'Config': [{'Subnet': '172.30.90.0/28', 'Gateway': '172.30.90.1'}]},
                   'Labels': {self.qa.LABEL: self.qa.MARKER},
                   'Containers': {state['container_id']: {}}}
        return volume, network, [state['container_id']]

    def relay(self):
        pin = self.state()['relay']
        argv = ['/usr/bin/env', '-i', 'PATH=/usr/bin:/bin', 'LANG=C.UTF-8', '/usr/bin/socat',
                '-T', '10', 'TCP4-LISTEN:3315,bind=127.0.0.1,range=127.0.0.1/32,reuseaddr,fork,max-children=2',
                'TCP4:172.30.90.2:3306,bind=172.30.90.1,connect-timeout=3']
        group = '/user.slice/user-1000.slice/user@1000.service/app.slice/uim-option-b-3315.service'
        properties = dict(Id=pin['unit'], LoadState='loaded', ActiveState='active', SubState='running',
                          Transient='yes', Type='exec', MainPID='200', InvocationID=pin['invocation_id'],
                          ControlGroup=group, Restart='no', RuntimeMaxUSec='10min', TimeoutStopUSec='5s',
                          KillMode='control-group', SendSIGKILL='yes',
                          NoNewPrivileges='yes', TasksMax='8', StandardInput='null', StandardOutput='null',
                          StandardError='null', UMask='0077', ExecMainStartTimestampMonotonic='1000000',
                          ExecStart='{ path=/usr/bin/env ; argv[]=' + ' '.join(argv) + ' ; ignore_errors=no ; start_time=n/a ; }')
        return dict(unit=properties, now_us=2000000,
                    installed=dict(path=pin['exe_path'], device=32, inode=123456),
                    process=dict(pid=200, uids=[1000]*4, start_ticks=12345,
                                 exe_path=pin['exe_path'], exe_device=32, exe_inode=123456,
                                 argv=argv[4:], cgroup=group),
                    cgroup_pids=[200],
                    listeners='LISTEN 0 5 127.0.0.1:3315 0.0.0.0:* users:(("socat",pid=200,fd=5))\n')

    def test_timestamp_state_accepts_z_offsets_and_fractional_seconds(self):
        for value in ['2026-11-06T02:23:57Z', '2026-11-06T10:23:57+08:00',
                      '2026-11-05T21:23:57-05:00', '2026-11-06T02:23:57+00:00',
                      '2026-11-06T02:23:57.123456789Z', '2026-11-06t02:23:57z']:
            with self.subTest(timestamp=value):
                self.qa.validate_state(self.state() | {'volume_created_at': value})

    def test_equivalent_creation_instants_match_in_either_direction(self):
        pairs = [
            ('2026-11-06T02:23:57Z', '2026-11-06T10:23:57+08:00'),
            ('2026-11-06T02:23:57Z', '2026-11-05T21:23:57-05:00'),
            ('2026-11-06T02:23:57.123456789Z', '2026-11-06T10:23:57.123456789+08:00'),
            ('2026-11-06T02:23:57.1Z', '2026-11-06T02:23:57.100000000+00:00'),
        ]
        for left, right in pairs:
            for expected, observed in [(left, right), (right, left)]:
                with self.subTest(expected=expected, observed=observed):
                    state = self.state() | {'volume_created_at': expected}
                    self.qa.validate_resources(state, *self.resources(observed))

    def test_different_creation_instants_are_not_equal_even_below_microsecond_precision(self):
        expected = '2026-11-06T02:23:57.123456789Z'
        for observed in ['2026-11-06T02:23:58.123456789Z',
                         '2026-11-06T02:23:57.123456788Z',
                         '2026-11-06T02:23:57.123456789+08:00']:
            with self.subTest(observed=observed), self.assertRaises(self.qa.Refused):
                self.qa.validate_resources(self.state() | {'volume_created_at': expected}, *self.resources(observed))

    def test_malformed_or_timezone_free_creation_timestamps_refuse_on_both_sides(self):
        invalid = [None, 123, b'2026-11-06T02:23:57Z', '', '2026-11-06',
                   '2026-11-06T02:23:57', '2026-11-06 02:23:57Z', '20261106T022357Z',
                   '2026-11-06T02:23:57+0800', '2026-11-06T02:23:57+08',
                   '2026-11-06T02:23:57+08:60', '2026-11-06T02:23:57+24:00',
                   '2026-11-06T02:23:57+08:00:30', '2026-02-30T02:23:57Z',
                   '2026-13-06T02:23:57Z', '2026-11-06T24:23:57Z',
                   '2026-11-06T02:60:57Z', '2026-11-06T02:23:60Z',
                   '2026-11-06T02:23:57.Z', '2026-11-06T02:23:57,1Z',
                   '2026-11-06T02:23:57Z\n', ' 2026-11-06T02:23:57Z',
                   '2026-11-06T02:23:57Z ', '2026-11-06T02:23:57+00:00junk']
        for value in invalid:
            with self.subTest(claim=value), self.assertRaises(self.qa.Refused):
                self.qa.validate_state(self.state() | {'volume_created_at': value})
            with self.subTest(observation=value), self.assertRaises(self.qa.Refused):
                self.qa.validate_resources(self.state(), *self.resources(value))

    def test_fixed_target_and_private_state_are_exact(self):
        self.qa.validate_state(self.state())
        for key, value in [('host', 'localhost'), ('port', '3313'), ('port', '3314'),
                           ('database', 'chs_uim'), ('database', 'chs_uim_test'),
                           ('username', 'root'), ('container', 'historical'), ('volume', 'historical'),
                           ('image', 'mysql:latest'), ('account_host', '%'), ('purpose', 'production'),
                           ('password', ''), ('password', 'password'), ('password', 'a' * 64),
                           ('password', 'mysql://secret'), ('server_uuid', 'unknown'),
                           ('container_id', 'short'), ('image_id', 'mysql:8.0.45')]:
            with self.subTest(key=key), self.assertRaises(self.qa.Refused):
                self.qa.validate_state(self.state() | {key: value})
        for key in self.state():
            state = self.state()
            del state[key]
            with self.subTest(missing=key), self.assertRaises(self.qa.Refused):
                self.qa.validate_state(state)
        with self.assertRaises(self.qa.Refused):
            self.qa.validate_state(self.state() | {'root_password': 'never accepted'})

    def test_confirmation_is_exact_interactive_and_operation_specific(self):
        state = self.state()
        answer = self.qa.phrase('baseline', state)
        self.assertIn(state['container_id'], answer)
        self.assertIn('127.0.0.1:3315', answer)
        self.assertIn(state['database'], answer)
        self.qa.validate_confirmation('baseline', state, answer, terminal=True)
        for value, terminal in [('', True), ('yes', True), (answer, False),
                                (answer + ' ', True), (self.qa.phrase('inspect', state), True)]:
            with self.subTest(value=value), self.assertRaises(self.qa.Refused):
                self.qa.validate_confirmation('baseline', state, value, terminal=terminal)

    def test_unattended_or_unknown_operations_refuse_before_private_or_process_access(self):
        with patch.object(self.qa.os, 'isatty', return_value=False), \
             patch.object(self.qa, 'read_state', side_effect=AssertionError('private read')), \
             patch.object(self.qa.subprocess, 'run', side_effect=AssertionError('process')):
            for operation in ['baseline', 'inspect', 'ledger', 'dispose', 'reset', '--yes', 'batch-d', 'portal']:
                self.assertEqual(2, self.qa.main([operation, '/synthetic/private/state.json']))

    def test_batch_d_and_portal_remain_unarmed_before_private_access(self):
        with patch.object(self.qa.os, 'isatty', return_value=True), \
             patch.object(self.qa, 'read_state', side_effect=AssertionError('private read')):
            for operation in ['batch-d', 'portal']:
                self.assertEqual(2, self.qa.main([operation, '/synthetic/private/state.json']))

    def test_native_publication_cannot_substitute_for_the_relay_contract(self):
        actual = self.container()
        actual['ports'] = {'3306/tcp': [{'HostIp': '127.0.0.1', 'HostPort': '3315'}], '33060/tcp': None}
        with self.assertRaises(self.qa.Refused):
            self.qa.validate_container(self.state(), actual, '/synthetic/private')

    def test_relay_validator_is_an_explicit_fail_closed_boundary(self):
        self.assertTrue(callable(getattr(self.qa, 'validate_relay', None)),
                        'A native-port assertion is not a relay identity validator')

    def test_exact_relay_observation_matches_the_private_pin(self):
        self.qa.validate_relay(self.state(), self.relay())

    def test_relay_private_pin_rejects_missing_or_substituted_identities(self):
        for key, value in [('unit', 'uim-option-b-3315-probe-02.service'), ('pid', True),
                           ('pid', 1), ('start_ticks', 0), ('exe_path', '/tmp/socat'),
                           ('exe_device', 0), ('exe_inode', False), ('invocation_id', '0'*32)]:
            state = copy.deepcopy(self.state())
            state['relay'][key] = value
            with self.subTest(key=key), self.assertRaises(self.qa.Refused):
                self.qa.validate_state(state)
        for key in self.state()['relay']:
            state = copy.deepcopy(self.state())
            del state['relay'][key]
            with self.subTest(missing=key), self.assertRaises(self.qa.Refused):
                self.qa.validate_state(state)

    def test_wrong_inactive_expired_or_substituted_unit_refuses(self):
        changes = [('Id', 'foreign.service'), ('LoadState', 'not-found'), ('ActiveState', 'inactive'),
                   ('SubState', 'dead'), ('Transient', 'no'), ('Type', 'simple'), ('MainPID', '201'),
                   ('InvocationID', 'e'*32), ('ControlGroup', '/foreign'), ('Restart', 'always'),
                   ('RuntimeMaxUSec', 'infinity'), ('TimeoutStopUSec', '1min'), ('NoNewPrivileges', 'no'),
                   ('KillMode', 'none'), ('KillMode', 'process'), ('SendSIGKILL', 'no'),
                   ('TasksMax', 'infinity'), ('StandardOutput', 'journal'), ('StandardError', 'journal'),
                   ('StandardInput', 'tty'), ('UMask', '0022'), ('ExecMainStartTimestampMonotonic', '0'),
                   ('ExecStart', '{ path=/bin/sh ; argv[]=/bin/sh -c evil ; ignore_errors=no ; }')]
        for key, value in changes:
            observation = copy.deepcopy(self.relay())
            observation['unit'][key] = value
            with self.subTest(key=key), self.assertRaises(self.qa.Refused):
                self.qa.validate_relay(self.state(), observation)
        for now in [0, 300000000, 601000001]:
            with self.subTest(now=now), self.assertRaises(self.qa.Refused):
                self.qa.validate_relay(self.state(), self.relay() | {'now_us': now})

    def test_runtime_uid_executable_inode_argv_cgroup_or_pid_drift_refuses(self):
        changes = [('pid', 201), ('uids', [0]*4), ('uids', [1000,0,1000,1000]),
                   ('start_ticks', 999), ('exe_path', '/usr/bin/socat'), ('exe_device', 99),
                   ('exe_inode', 99), ('argv', ['socat', 'TCP4:production:3306']), ('cgroup', '/other')]
        for key, value in changes:
            observation = copy.deepcopy(self.relay())
            observation['process'][key] = value
            with self.subTest(key=key), self.assertRaises(self.qa.Refused):
                self.qa.validate_relay(self.state(), observation)
        for patching in [{'cgroup_pids': []}, {'cgroup_pids': [200,201]},
                         {'installed': {'path':'/usr/bin/socat1', 'device':32, 'inode':999}}]:
            with self.subTest(patching=patching), self.assertRaises(self.qa.Refused):
                self.qa.validate_relay(self.state(), self.relay() | patching)

    def test_wildcard_ipv6_additional_missing_or_foreign_listener_refuses(self):
        good = self.relay()['listeners']
        bad = ['', good*2, good.replace('127.0.0.1:3315', '0.0.0.0:3315'),
               good.replace('127.0.0.1:3315', '[::]:3315'), good.replace(':3315 ', ':3314 '),
               good.replace('pid=200', 'pid=201'), good.replace('"socat"', '"foreign"'),
               good.replace('LISTEN', 'ESTAB'), good.replace('users:', 'unknown:')]
        for listener in bad:
            with self.subTest(listener=listener), self.assertRaises(self.qa.Refused):
                self.qa.validate_relay(self.state(), self.relay() | {'listeners': listener})

    def test_exact_upstream_and_source_binding_are_not_free_form(self):
        for original, replacement in [('172.30.90.2:3306', '172.30.90.3:3306'),
                                      ('bind=172.30.90.1', 'bind=0.0.0.0'),
                                      ('bind=127.0.0.1', 'bind=0.0.0.0'),
                                      ('3315,', '3314,')]:
            observation = copy.deepcopy(self.relay())
            observation['process']['argv'] = [arg.replace(original, replacement) for arg in observation['process']['argv']]
            observation['unit']['ExecStart'] = observation['unit']['ExecStart'].replace(original, replacement)
            with self.subTest(original=original), self.assertRaises(self.qa.Refused):
                self.qa.validate_relay(self.state(), observation)

    def test_installed_executable_collector_rejects_wrong_owner_writable_and_setid_files(self):
        # Synthetic stat observations only: never open the installed executable.
        for mutation in [{'st_uid':1000}, {'st_mode':stat.S_IFREG | 0o777},
                         {'st_mode':stat.S_IFREG | 0o4755}, {'st_mode':stat.S_IFIFO | 0o755}]:
            info = dict(st_uid=0, st_mode=stat.S_IFREG | 0o755, st_dev=32, st_ino=123456)
            info.update(mutation)
            with self.subTest(mutation=mutation), \
                 patch.object(Path, 'resolve', return_value=Path('/usr/bin/socat1')), \
                 patch.object(Path, 'lstat', return_value=SimpleNamespace(st_uid=0, st_mode=stat.S_IFREG | 0o755)), \
                 patch.object(Path, 'stat', return_value=SimpleNamespace(st_dev=32, st_ino=123456)), \
                 patch.object(self.qa.os, 'open', return_value=99), \
                 patch.object(self.qa.os, 'close'), \
                 patch.object(self.qa.os, 'fstat', return_value=SimpleNamespace(**info)), \
                 self.assertRaises(self.qa.Refused):
                self.qa.installed_relay()

    def test_installed_executable_collector_accepts_only_pinned_safe_metadata(self):
        info = SimpleNamespace(st_uid=0, st_mode=stat.S_IFREG | 0o755, st_dev=32, st_ino=123456)
        with patch.object(Path, 'resolve', return_value=Path('/usr/bin/socat1')), \
             patch.object(Path, 'lstat', return_value=info), patch.object(Path, 'stat', return_value=info), \
             patch.object(self.qa.os, 'open', return_value=99), patch.object(self.qa.os, 'close'), \
             patch.object(self.qa.os, 'fstat', return_value=info):
            self.assertEqual(self.relay()['installed'], self.qa.installed_relay())

    def test_collector_detects_substitution_between_observations_without_connecting(self):
        good = self.relay()
        for drift in ['unit', 'installed', 'process']:
            unit = copy.deepcopy(good['unit'])
            changed_unit = unit | {'InvocationID':'e'*32}
            installed = good['installed']
            process = good['process']
            with self.subTest(drift=drift), \
                 patch.object(self.qa.os, 'getuid', return_value=1000), \
                 patch.object(self.qa, 'relay_unit', side_effect=[unit, changed_unit if drift=='unit' else unit]), \
                 patch.object(self.qa, 'installed_relay', side_effect=[installed, installed | {'inode':999} if drift=='installed' else installed]), \
                 patch.object(self.qa, 'relay_process', side_effect=[process, process | {'start_ticks':999} if drift=='process' else process]), \
                 patch.object(self.qa, 'run', return_value=good['listeners'].encode()), \
                 patch.object(Path, 'read_text', return_value='200\n'), \
                 patch.object(self.qa.time, 'monotonic_ns', return_value=2000000000), \
                 self.assertRaises(self.qa.Refused):
                self.qa.inspect_relay(self.state())

    def test_lost_relay_refuses_before_php_dispatch(self):
        with patch.object(self.qa, 'inspect_relay', side_effect=self.qa.Refused), \
             patch.object(self.qa, 'run', side_effect=AssertionError('PHP dispatched')):
            with self.assertRaises(self.qa.Refused):
                self.qa.database('inspect', self.state(), 99)

    def test_database_dispatch_checks_relay_before_and_after_child(self):
        with patch.object(self.qa, 'inspect_relay') as inspect, \
             patch.object(self.qa, 'run', return_value=b'{"local_qa":"inspect","verified":true}') as run:
            self.qa.database('inspect', self.state(), 99)
            self.assertEqual([((self.state(),), {}), ((self.state(),), {'minimum_remaining_us':0})],
                             [(call.args, call.kwargs) for call in inspect.call_args_list])
            self.assertEqual(1, run.call_count)
            self.assertEqual((99,), run.call_args.kwargs['pass_fds'])

    def test_network_dns_ip_and_native_mapping_drift_refuse(self):
        changes = [{'dns':['8.8.8.8']}, {'dns_search':['external.invalid']},
                   {'dns_options':['ndots:5']}, {'extra_hosts':['other:1.2.3.4']},
                   {'configured_ports':{}}, {'ports':{'3306/tcp':None}}]
        for field,value in [('IPAddress','172.30.90.3'), ('Gateway','172.30.90.1'), ('GlobalIPv6Address','::1')]:
            nets = copy.deepcopy(self.container()['networks'])
            nets[self.state()['network']][field] = value
            changes.append({'networks':nets})
        for change in changes:
            with self.subTest(change=change), self.assertRaises(self.qa.Refused):
                self.qa.validate_container(self.state(), self.container() | change, '/synthetic/private')

    def test_container_publication_mounts_identity_and_network_are_exact(self):
        self.qa.validate_container(self.state(), self.container(), '/synthetic/private')
        changes = [{'id': 'd' * 64}, {'image_id': 'sha256:' + 'd' * 64}, {'running': False},
                   {'name': '/historical'}, {'privileged': True}, {'network_mode': 'host'},
                   {'networks': {}}, {'labels': {}}, {'memory': 0}, {'restart': 'always'},
                   {'command': ['mysqld', '--init-file=/evil.sql']}]
        for host in ['0.0.0.0', '::', '::1', 'localhost']:
            changes.append({'ports': {'3306/tcp': [{'HostIp': host, 'HostPort': '3315'}], '33060/tcp': None}})
        ports = self.container()['ports']
        changes += [{'ports': ports | {'3306/tcp': [{'HostIp': '127.0.0.1', 'HostPort': '3314'}]}},
                    {'ports': ports | {'3306/tcp': []}},
                    {'ports': ports | {'33060/tcp': [{'HostIp': '127.0.0.1', 'HostPort': '33060'}]}}]
        for change in changes:
            with self.subTest(change=change), self.assertRaises(self.qa.Refused):
                self.qa.validate_container(self.state(), self.container() | change, '/synthetic/private')
        for mutation in ['extra', 'wrong_volume', 'writable_secret', 'wrong_secret', 'wrong_network']:
            actual = copy.deepcopy(self.container())
            if mutation == 'extra':
                actual['mounts'].append({'Type': 'bind', 'Destination': '/var/run/docker.sock'})
            elif mutation == 'wrong_volume':
                actual['mounts'][0]['Name'] = 'production'
            elif mutation == 'writable_secret':
                actual['mounts'][1]['RW'] = True
            elif mutation == 'wrong_secret':
                actual['mounts'][1]['Source'] = '/production/secret'
            else:
                actual['networks']['bridge'] = {'NetworkID': 'f' * 64}
            with self.subTest(mutation=mutation), self.assertRaises(self.qa.Refused):
                self.qa.validate_container(self.state(), actual, '/synthetic/private')

    def test_volume_and_network_cannot_be_shared_or_replaced(self):
        state = self.state()
        volume = {'Name': state['volume'], 'Driver': 'local', 'Options': None,
                  'CreatedAt': state['volume_created_at'], 'Labels': {self.qa.LABEL: self.qa.MARKER}}
        _, network, _ = self.resources(state['volume_created_at'])
        self.qa.validate_resources(state, volume, network, [state['container_id']])
        for change in [{'Name': 'historical'}, {'Driver': 'nfs'}, {'Options': {'device': '/production'}},
                       {'CreatedAt': 'different'}, {'Labels': {}}]:
            with self.subTest(volume=change), self.assertRaises(self.qa.Refused):
                self.qa.validate_resources(state, volume | change, network, [state['container_id']])
        for change in [{'Internal': False}, {'Id': 'f' * 64}, {'Containers': {}},
                       {'Containers': {state['container_id']: {}, 'f' * 64: {}}}]:
            with self.subTest(network=change), self.assertRaises(self.qa.Refused):
                self.qa.validate_resources(state, volume, network | change, [state['container_id']])
        with self.assertRaises(self.qa.Refused):
            self.qa.validate_resources(state, volume, network, [state['container_id'], 'f' * 64])

    def test_cleanup_needs_a_second_exact_confirmation_and_never_uses_force(self):
        state = self.state()
        phrase = self.qa.phrase('dispose', state)
        with self.assertRaises(self.qa.Refused):
            self.qa.cleanup_commands(state, phrase, terminal=True)
        commands = self.qa.cleanup_commands(state, self.qa.disposal_phrase(state), terminal=True)
        self.assertEqual([['stop', '--time=10', state['container_id']], ['rm', state['container_id']],
                          ['volume', 'rm', state['volume']], ['network', 'rm', state['network_id']]], commands)
        self.assertNotIn('--force', str(commands))
        with self.assertRaises(self.qa.Refused):
            self.qa.cleanup_commands(state | {'volume': 'production'}, self.qa.disposal_phrase(state), terminal=True)

    def test_environment_injection_and_secret_overrides_are_rejected(self):
        for key in ['DB_HOST', 'DB_PASSWORD', 'DATABASE_URL', 'PHPRC', 'PYTHONPATH',
                    'LD_PRELOAD', 'BASH_ENV', 'DOCKER_HOST', 'UIM_QA_ALLOW_TESTS', 'APP_CONFIG_CACHE']:
            with self.subTest(key=key), self.assertRaises(self.qa.Refused):
                self.qa.validate_environment({key: 'synthetic-private-sentinel'})

    def test_state_file_metadata_refuses_symlinks_public_modes_and_duplicates(self):
        with tempfile.TemporaryDirectory(dir='/tmp/opencode', prefix='local-qa-state-') as directory:
            # Pure file-reader tests allow this explicit fixture root; CLI never does.
            path = Path(directory) / 'state.json'
            path.write_text('{"purpose":"x","purpose":"y"}')
            path.chmod(0o600)
            with self.assertRaises(self.qa.Refused):
                self.qa.read_private_json(path)
            path.write_text('{}')
            path.chmod(0o644)
            with self.assertRaises(self.qa.Refused):
                self.qa.read_private_json(path)
            link = Path(directory) / 'link.json'
            link.symlink_to(path)
            with self.assertRaises(self.qa.Refused):
                self.qa.read_private_json(link)


if __name__ == '__main__':
    unittest.main()
