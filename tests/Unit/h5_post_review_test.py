"""Two post-review regressions; synthetic filesystem faults and resource snapshots only."""
import copy
import importlib.util
import os
import stat
import tempfile
import unittest
from pathlib import Path
from unittest.mock import patch

import h5_mariadb_test as contracts
import h5_runtime_test as runtime

H5 = contracts.MODULE


def fresh_verifier():
    spec = importlib.util.spec_from_file_location('h5_unwitnessed', contracts.ROOT / 'scripts/qa/h5-mariadb.py')
    module = importlib.util.module_from_spec(spec)
    spec.loader.exec_module(module)
    return module


class JournalRecoveryTest(unittest.TestCase):
    def setUp(self):
        self.directory = tempfile.TemporaryDirectory(prefix='h5-journal-review-', dir='/tmp/opencode')
        self.addCleanup(self.directory.cleanup)
        self.path = Path(self.directory.name)
        self.fd = os.open(self.path, os.O_RDONLY | os.O_DIRECTORY)
        self.addCleanup(os.close, self.fd)

    def assert_quarantined(self):
        self.assertIn(H5.step_state(self.fd, 'network'), ('pending', 'recovery-required'))
        self.assertEqual(H5.evidence_summary(self.fd)[0], 'recovery-required')
        with self.assertRaises(H5.Refused):
            H5.ordered_journal(self.fd)
        with self.assertRaises(H5.Refused):
            H5.committed_digest(self.fd, 'network')
        later_effect = []
        with self.assertRaises(H5.Refused):
            H5.journal_step(self.fd, 'volume', lambda: None,
                            lambda: later_effect.append('unsafe'), lambda _: 'b'*64)
        self.assertEqual(later_effect, [])
        restarted = fresh_verifier()
        self.assertIn(restarted.step_state(self.fd, 'network'), ('pending', 'recovery-required'))
        with self.assertRaises(restarted.Refused):
            restarted.ordered_journal(self.fd)

    def fault(self, sync_number, error=OSError):
        original_sync, original_open = os.fsync, os.open
        calls, effects = [], []
        def sync(fd):
            calls.append(fd)
            if len(calls) == sync_number:
                raise error('synthetic interrupted sync')
            return original_sync(fd)
        def opened(name, *args, **kwargs):
            if name in ('network-recovery', 'network-failed'):
                raise OSError('synthetic terminal marker failure')
            return original_open(name, *args, **kwargs)
        with patch.object(H5.os, 'fsync', side_effect=sync), patch.object(H5.os, 'open', side_effect=opened):
            with self.assertRaises((OSError, KeyboardInterrupt)):
                H5.journal_step(self.fd, 'network', lambda: None,
                                lambda: effects.append('simulated'), lambda _: 'a'*64)
        self.assertEqual(effects, [] if sync_number <= 2 else ['simulated'])
        if sync_number >= 3:
            self.assertEqual(H5.step_state(self.fd, 'network'), 'recovery-required')
        self.assert_quarantined()

    def test_pending_file_sync_failure_prevents_dispatch(self):
        self.fault(1)

    def test_pending_directory_sync_failure_prevents_dispatch(self):
        self.fault(2)

    def test_commit_file_sync_and_recovery_marker_failures_do_not_commit(self):
        self.fault(3)

    def test_commit_directory_sync_and_recovery_marker_failures_do_not_commit(self):
        self.fault(4)

    def test_interruption_during_commit_sync_is_not_success(self):
        self.fault(4, KeyboardInterrupt)

    def test_partial_terminal_write_is_preserved_and_blocks_continuation(self):
        original = H5.record
        def interrupted(fd, name, text):
            if name == 'network-committed':
                receipt = os.open(name, os.O_WRONLY | os.O_CREAT | os.O_EXCL, 0o600, dir_fd=fd)
                try:
                    os.write(receipt, b'partial')
                finally:
                    os.close(receipt)
                raise KeyboardInterrupt('synthetic partial write')
            return original(fd, name, text)
        with patch.object(H5, 'record', side_effect=interrupted):
            with self.assertRaises(KeyboardInterrupt):
                H5.journal_step(self.fd, 'network', lambda: None, lambda: None, lambda _: 'a'*64)
        self.assertEqual((self.path / 'network-committed').read_bytes(), b'partial')
        with self.assertRaises((H5.Refused, FileExistsError)):
            H5.journal_step(self.fd, 'network', lambda: None,
                            lambda: self.fail('must not replay'), lambda _: 'a'*64)

    def test_successful_commit_is_usable_only_with_current_process_acknowledgement(self):
        H5.journal_step(self.fd, 'network', lambda: None, lambda: None, lambda _: 'a'*64)
        self.assertEqual(H5.step_state(self.fd, 'network'), 'committed')
        with H5.private_directory(self.path) as reopened:
            self.assertEqual(H5.committed_digest(reopened, 'network'), 'a'*64)
        restarted = fresh_verifier()
        self.assertEqual(restarted.step_state(self.fd, 'network'), 'recovery-required')
        with self.assertRaises(restarted.Refused):
            restarted.ordered_journal(self.fd)

    def test_receipt_modification_invalidates_successful_acknowledgement(self):
        H5.journal_step(self.fd, 'network', lambda: None, lambda: None, lambda _: 'a'*64)
        (self.path / 'network-committed').write_text('b'*64+'\n')
        self.assert_quarantined()

    def test_forked_process_identity_cannot_inherit_commit_acknowledgements(self):
        H5.journal_step(self.fd, 'network', lambda: None, lambda: None, lambda _: 'a'*64)
        parent = os.getpid()
        with patch.object(H5.os, 'getpid', return_value=parent+1):
            self.assertEqual(H5.step_state(self.fd, 'network'), 'recovery-required')
            with self.assertRaises(H5.Refused):
                H5.ordered_journal(self.fd)
        self.assertEqual(H5.step_state(self.fd, 'network'), 'committed')

    def test_disk_only_valid_receipt_is_not_evidence_of_successful_sync(self):
        (self.path / 'network-pending').write_text('pending\n')
        receipt = self.path / 'network-committed'
        receipt.write_text('a'*64+'\n')
        receipt.chmod(0o600)
        self.assert_quarantined()


class ReviewedRuntimeTest(unittest.TestCase):
    def setUp(self):
        self.fixture = runtime.H5RuntimeTest('runTest')
        self.fixture.setUp()
        self.addCleanup(self.fixture.doCleanups)

    def test_matching_container_network_id_is_accepted(self):
        snapshot = copy.deepcopy(self.fixture.full)
        snapshot['container']['NetworkSettings']['Networks'][H5.NAME+'-net']['NetworkID'] = snapshot['network']['Id']
        H5.resource_preflight(snapshot, 3)

    def test_missing_malformed_or_inconsistent_container_network_id_is_rejected(self):
        for value in (None, '', 123, 'wrong', 'e'*64):
            snapshot = copy.deepcopy(self.fixture.full)
            attachment = snapshot['container']['NetworkSettings']['Networks'][H5.NAME+'-net']
            if value is None:
                attachment.pop('NetworkID', None)
            else:
                attachment['NetworkID'] = value
            with self.subTest(network_id=value), self.assertRaisesRegex(H5.Refused, 'attachment network identity'):
                H5.resource_preflight(snapshot, 3)

    def test_inconsistent_network_after_container_creation_requires_recovery(self):
        attachment = self.fixture.observations['container']['after']['container']['NetworkSettings']['Networks'][H5.NAME+'-net']
        attachment['NetworkID'] = 'e'*64
        with self.assertRaisesRegex(H5.Refused, 'attachment network identity'):
            self.fixture.run_operation('create')
        self.assertEqual(self.fixture.states()[1]['container'], 'recovery-required')

    def test_matched_but_substituted_network_ids_do_not_match_operation_receipt(self):
        self.fixture.advance('create')
        before = self.fixture.observations['initialize']['before']
        before['network']['Id'] = 'e'*64
        before['container']['NetworkSettings']['Networks'][H5.NAME+'-net']['NetworkID'] = 'e'*64
        adapter = self.fixture.adapter()
        with self.assertRaisesRegex(H5.Refused, 'resource drift'):
            self.fixture.run_operation('initialize', adapter)
        self.assertNotIn(('simulate', 'initialize'), adapter.events)

    def fail_terminal_commit(self, operation):
        self.fixture.advance('migrate' if operation == 'test' else 'test')
        record, sync, opened = H5.record, os.fsync, os.open
        active = []
        def tracking(fd, name, text):
            active.append(name)
            try:
                return record(fd, name, text)
            finally:
                active.pop()
        def failing_sync(fd):
            if active and active[-1] == operation+'-committed' and stat.S_ISDIR(os.fstat(fd).st_mode):
                raise OSError('synthetic terminal commit-directory sync failure')
            return sync(fd)
        def failing_open(name, *args, **kwargs):
            if name == operation+'-recovery':
                raise OSError('synthetic recovery-marker failure')
            return opened(name, *args, **kwargs)
        with patch.object(H5, 'record', side_effect=tracking), \
                patch.object(H5.os, 'fsync', side_effect=failing_sync), \
                patch.object(H5.os, 'open', side_effect=failing_open):
            with self.assertRaises(OSError):
                self.fixture.run_operation(operation)

    def test_uncertain_terminal_sync_blocks_new_approval_and_finalization(self):
        self.fail_terminal_commit('test')
        self.assertEqual(self.fixture.states()[1]['test'], 'recovery-required')
        for operation in ('test', 'finalize'):
            adapter = self.fixture.adapter()
            with self.subTest(operation=operation), self.assertRaises(H5.Refused):
                self.fixture.run_operation(operation, adapter)
            self.assertEqual(adapter.events, [])
        self.assertFalse((self.fixture.paths['evidence'] / 'offline-finalization').exists())

    def test_uncertain_final_commit_preserves_evidence_without_success_or_retry(self):
        import json
        self.fail_terminal_commit('finalize')
        self.assertEqual(self.fixture.states()[0], 'recovery-required')
        self.assertEqual(self.fixture.states()[1]['finalize'], 'recovery-required')
        report = json.loads((self.fixture.paths['evidence'] / 'offline-finalization').read_text())
        self.assertEqual(report['status'], 'awaiting-finalization-commit')
        adapter = self.fixture.adapter()
        with self.assertRaises(H5.Refused):
            self.fixture.run_operation('finalize', adapter)
        self.assertEqual(adapter.events, [])


if __name__ == '__main__':
    unittest.main()
