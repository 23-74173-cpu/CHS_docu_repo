"""Offline stage-2 tests: extracted guard only, mocks and isolated synthetic processes."""
import contextlib
import hashlib
import io
import os
from pathlib import Path
import re
import runpy
import subprocess
from types import SimpleNamespace
import unittest
from unittest.mock import mock_open, patch


ROOT = Path(__file__).resolve().parents[2]
DOC = ROOT / 'docs/phase8-10-a1-preflight-authorization.md'


class HostProcessTest(unittest.TestCase):
    def setUp(self):
        text = DOC.read_text()
        self.assertTrue("<<'A1_HOST_PY'" in text, 'stage 2 must inspect PIDs without publishing source-bearing arguments')
        self.code = text.split("<<'A1_HOST_PY'\n", 1)[1].split('\nA1_HOST_PY', 1)[0]
        self.ns = {'__name__': 'offline_fixture'}
        exec(compile(self.code, '<stage-2 guard>', 'exec'), self.ns)
        self.output = io.StringIO()
        self.pid = 12345

    def inspect(self, outputs=None, identity=None, args=None, parent=None):
        completed = outputs or [subprocess.CompletedProcess([], 0, b'12345\n', b'')] * 2
        with patch.object(self.ns['os'], 'getppid', return_value=self.pid if parent is None else parent), \
                patch.dict(self.ns, {'bash_identity': identity or (lambda pid: (99, 100))}), \
                patch.object(self.ns['subprocess'], 'run', side_effect=completed) as query, \
                contextlib.redirect_stdout(self.output), contextlib.redirect_stderr(self.output):
            rc = self.ns['inspect_host']([str(self.pid)] if args is None else args)
        if rc:
            self.assertEqual(rc, 2)
            self.assertRegex(self.output.getvalue(), r'^A-1 REFUSED \[HOST-[a-z-]+\]: ')
        for call in query.call_args_list:
            command = call.args[0]
            self.assertEqual(command[:2], ['/usr/bin/pgrep', '-f'])
            self.assertEqual(command[2], r'test-phpunit\.sh|test-browser\.sh|prepare-browser|test-security-audit\.sh|test-batch-d\.sh|artisan serve|playwright')
            self.assertNotIn('-a', command)
            self.assertTrue(call.kwargs['capture_output'])
        return rc

    def test_exact_self_only_is_excluded(self):
        self.assertEqual(self.inspect(), 0)

    def test_other_matching_pid_is_never_excluded(self):
        self.assertEqual(self.inspect([subprocess.CompletedProcess([], 0, b'12345\n12344\n', b'')]), 2)
        self.assertIn('HOST-qa-process', self.output.getvalue())

    def test_malformed_duplicate_and_argument_output_refuse_without_echo(self):
        for raw in [b'', b'0\n', b'-2\n', b'012345\n', b'12345', b'12345\n\n', b' 12345\n', b'12345\n12345\n', b'12345 MYSQL_PWD=synthetic-private\n', b'12345\x00\n']:
            with self.subTest(raw=raw):
                self.output = io.StringIO()
                self.assertEqual(self.inspect([subprocess.CompletedProcess([], 0, raw, b'')]), 2)
                self.assertNotIn('synthetic-private', self.output.getvalue())

    def test_query_errors_signals_and_unexpected_stderr_refuse(self):
        for rc, out, err in [(2, b'', b'synthetic-private'), (3, b'', b''), (-15, b'', b''), (1, b'12345\n', b''), (0, b'12345\n', b'synthetic-private')]:
            with self.subTest(rc=rc, err=err):
                self.output = io.StringIO()
                self.assertEqual(self.inspect([subprocess.CompletedProcess([], rc, out, err)]), 2)
                self.assertNotIn('synthetic-private', self.output.getvalue())

    def test_missing_self_and_no_matches_are_inconsistent(self):
        for result in [subprocess.CompletedProcess([], 1, b'', b''), subprocess.CompletedProcess([], 0, b'54321\n', b'')]:
            self.output = io.StringIO()
            self.assertEqual(self.inspect([result]), 2)

    def test_missing_identity_wrong_parent_and_unavailable_proc_refuse(self):
        for args in [[], [''], ['0'], ['012345'], ['12345', '12346']]:
            self.output = io.StringIO()
            self.assertEqual(self.inspect(args=args), 2)
        self.output = io.StringIO()
        self.assertEqual(self.inspect(parent=12344), 2)
        self.output = io.StringIO()
        def unavailable(pid):
            raise FileNotFoundError('synthetic-private')
        self.assertEqual(self.inspect(identity=unavailable), 2)
        self.assertNotIn('synthetic-private', self.output.getvalue())

    def test_start_time_changes_and_second_observation_changes_refuse(self):
        values = iter([(99, 100), (99, 101)])
        self.assertEqual(self.inspect(identity=lambda pid: next(values)), 2)
        self.output = io.StringIO()
        self.assertEqual(self.inspect([subprocess.CompletedProcess([], 0, b'12345\n', b''), subprocess.CompletedProcess([], 1, b'', b'')]), 2)

    def test_timeout_and_missing_query_executable_refuse(self):
        for error in [subprocess.TimeoutExpired('fixture', 3), FileNotFoundError('synthetic-private')]:
            self.output = io.StringIO()
            self.assertEqual(self.inspect([error]), 2)
            self.assertNotIn('synthetic-private', self.output.getvalue())

    def test_recorder_is_byte_identical_to_refused_revision(self):
        # Pinned from be9138e5681606434789c7486159a39dc0d147a6, without requiring
        # a Git checkout when the review ZIP is extracted.
        def recorder(text):
            return text.split("<<'A1_RECORDER_PY'", 1)[1].split('\n', 1)[1].split('\nA1_RECORDER_PY', 1)[0]
        digest = lambda text: hashlib.sha256(text.encode()).hexdigest()
        self.assertEqual(digest(recorder(DOC.read_text())), 'd1e5c30bf8cb567f88447483a11f4f6e11900742ba4c680c1b4b9ec0645c6bec')
        # Prefix stays pinned to be9138e; tail pin includes only the later V-1 binding
        # correction. a1_v1_binding_test reconstructs the full 28ca0ce script byte-for-byte
        # after removing exactly that authorized delta, preserving every other guard.
        def outside_host(text):
            script = re.findall(r'```bash\n(.*?)```', text, re.S)[0]
            before, host = script.split("echo '== 2 host'", 1)
            after = host.split("echo '== 3 Docker daemon and context (A1-02)'", 1)[1]
            return before, after
        self.assertEqual(tuple(map(digest, outside_host(DOC.read_text()))), (
            'bed159b27c5c208a6e2e8bd7d8928279327a37f7de7e70b4788342de8bc98fc9',
            '170b3cdb7adf6e9f806d2eb5aa83b35fb2af90ea87e0990262a170f66d374835'))

    def test_proc_identity_rejects_wrong_owner_executable_pid_and_state(self):
        uid = os.getuid()
        fields = [b'S', b'12344'] + [b'0'] * 17 + [b'100']
        good = b'12345 (synthetic) ' + b' '.join(fields)
        meta = lambda owner=uid, inode=2: SimpleNamespace(st_uid=owner, st_dev=1, st_ino=inode)
        for stats, raw in [([meta(uid + 1)], good), ([meta(), meta(), meta(inode=3)], good),
                           ([meta(), meta(), meta()], good.replace(b'12345 (', b'12346 (')),
                           ([meta(), meta(), meta()], good.replace(b') S ', b') Z '))]:
            with self.subTest(raw=raw), patch.object(self.ns['os'], 'stat', side_effect=stats), patch('builtins.open', mock_open(read_data=raw)):
                with self.assertRaises(self.ns['HostRefusal']):
                    self.ns['bash_identity'](12345)

    def fixture(self, other=False, secret=False, malformed=False):
        # Reuse the real recorder harness, but supply ONLY stage 2 and synthetic commands.
        case = runpy.run_path(str(ROOT / 'tests/Unit/a1_evidence_test.py'))['EvidenceTest']()
        case.setUp()
        self.addCleanup(case.doCleanups)
        definitions = self.code.split("if __name__ == '__main__':", 1)[0]
        # Scope the real process query to this newly-created fixture session. Production
        # has no such filter; this prevents tests from inspecting unrelated host processes.
        scoped = definitions + '\nreal_run = subprocess.run\ndef fixture_run(command, **kwargs):\n    return real_run(command + ["-s", str(os.getsid(0))], **kwargs)\nsubprocess.run = fixture_run\nsys.exit(inspect_host(sys.argv[1:]))\n'
        if malformed:
            scoped = definitions + '\nsubprocess.run = lambda *a, **k: subprocess.CompletedProcess([], 0, b"12345 MYSQL_PWD=synthetic-private-value\\n", b"synthetic-private-value")\nsys.exit(inspect_host(sys.argv[1:]))\n'
        body = ': "playwright MYSQL_PWD=synthetic-source-only"\n'
        if other:
            body += 'trap "wait" EXIT\n/bin/bash -c "exec -a playwright sleep 3" &\n'
        body += '/usr/bin/python3 -I - "$BASHPID" <<\'FIXTURE_HOST\'\n' + scoped + '\nFIXTURE_HOST\n'
        if secret:
            body += "echo 'MYSQL_PWD=synthetic-private-value'\n"
        rc = case.run_body(body)
        raw = (case.ev / 'a1.txt').read_text()
        self.assertNotIn('synthetic-source-only', raw)
        self.assertNotIn('synthetic-private-value', raw)
        return case, rc, raw

    def test_real_source_bearing_bash_self_is_excluded_without_logging_arguments(self):
        case, rc, raw = self.fixture()
        self.assertEqual(rc, 0)
        self.assertIn('host: no other matching QA process', raw)
        self.assertNotIn('-c', raw)
        self.assertIn('checks-passed', (case.ev / 'result.txt').read_text())

    def test_real_second_matching_process_refuses_with_finalized_nonsecret_evidence(self):
        case, rc, raw = self.fixture(other=True)
        self.assertEqual(rc, 2)
        self.assertIn('HOST-qa-process', raw)
        self.assertIn('refused', (case.ev / 'result.txt').read_text())

    def test_real_synthetic_assignment_still_redacts_and_refuses(self):
        case, rc, raw = self.fixture(secret=True)
        self.assertEqual(rc, 2)
        self.assertIn('[REDACTED]', raw)
        self.assertFalse((case.ev / 'result.txt').exists())

    def test_query_arguments_and_stderr_are_not_written_to_evidence(self):
        case, rc, raw = self.fixture(malformed=True)
        self.assertEqual(rc, 2)
        self.assertIn('HOST-process-query', raw)
        self.assertNotIn('MYSQL_PWD', raw)
        self.assertNotIn('[REDACTED]', raw, 'query output was rejected before reaching the recorder')
        self.assertIn('refused', (case.ev / 'result.txt').read_text())


if __name__ == '__main__':
    unittest.main()
