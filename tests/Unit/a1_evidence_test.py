"""Offline A1-05: extract only the recorder; execute synthetic shell bodies, never A-1."""
import contextlib
import hashlib
import io
import os
from pathlib import Path
import signal
import subprocess
import tempfile
import unittest
from unittest.mock import patch


ROOT = Path(__file__).resolve().parents[2]
DOC = ROOT / 'docs/phase8-10-a1-preflight-authorization.md'


class EvidenceTest(unittest.TestCase):
    def setUp(self):
        text = DOC.read_text()
        self.assertTrue("<<'A1_RECORDER_PY'" in text, 'A1-05 requires a checked recorder, not process substitution')
        code = text.split("<<'A1_RECORDER_PY'", 1)[1].split('\n', 1)[1].split('\nA1_RECORDER_PY', 1)[0]
        self.ns = {'__name__': 'offline_fixture'}
        exec(compile(code, '<embedded A1 recorder>', 'exec'), self.ns)
        self.tmp = tempfile.TemporaryDirectory(prefix='a1-evidence-', dir='/tmp/opencode')
        self.addCleanup(self.tmp.cleanup)
        self.home = Path(self.tmp.name) / 'home'
        self.parent = self.home / '.local/share/uim-qa'
        self.parent.mkdir(parents=True, mode=0o700)
        self.ev = self.parent / 'a1-fixture'
        self.script = Path(self.tmp.name) / 'fixture.sh'
        self.output = io.StringIO()

    def run_body(self, body='echo stdout; echo stderr >&2', fault=None):
        self.script.write_text('\n# A1_BODY\nset -euo pipefail\n' + body + '\n')
        with patch.dict(os.environ, {'HOME': str(self.home), 'PATH': '/usr/bin:/bin', 'LANG': 'C'}, clear=True), contextlib.redirect_stdout(self.output), contextlib.redirect_stderr(self.output):
            if fault:
                with fault:
                    rc = self.ns['record'](str(self.script), [], 'a1-fixture')
            else:
                rc = self.ns['record'](str(self.script), [], 'a1-fixture')
        if rc == 2:
            self.assertRegex(self.output.getvalue(), r'A-1 REFUSED \[[A-Za-z0-9-]+\]: ')
            self.assertNotIn('READ-ONLY CHECKS COMPLETE', self.output.getvalue())
        return rc

    def test_success_is_durable_and_digest_verified(self):
        self.assertEqual(self.run_body(), 0)
        raw = (self.ev / 'a1.txt').read_bytes()
        self.assertEqual(raw, b'stdout\nstderr\n')
        receipt = (self.ev / 'result.txt').read_text()
        self.assertIn('checks-passed', receipt)
        self.assertIn(hashlib.sha256(raw).hexdigest(), receipt)
        for name in ['a1.txt', 'INCOMPLETE', 'result.txt']:
            self.assertEqual((self.ev / name).stat().st_mode & 0o777, 0o600)
        self.assertEqual(self.ev.stat().st_mode & 0o777, 0o700)

    def test_refusal_preserves_both_streams_and_status(self):
        self.assertEqual(self.run_body("echo partial; echo 'A-1 REFUSED [FIXTURE-denied]: synthetic refusal' >&2; exit 2"), 2)
        self.assertIn('FIXTURE-denied', (self.ev / 'a1.txt').read_text())
        self.assertIn('refused', (self.ev / 'result.txt').read_text())

    def test_startup_failure_never_starts_child(self):
        with patch.object(self.ns['subprocess'], 'Popen') as child:
            self.assertEqual(self.run_body(fault=patch.object(self.ns['os'], 'fsync', side_effect=OSError('synthetic'))), 2)
            child.assert_not_called()

    def test_child_startup_failure_is_incomplete(self):
        self.assertEqual(self.run_body(fault=patch.object(self.ns['subprocess'], 'Popen', side_effect=OSError('synthetic'))), 2)
        self.assertTrue((self.ev / 'INCOMPLETE').exists())
        self.assertFalse((self.ev / 'result.txt').exists())

    def test_flush_and_receipt_directory_sync_failures_refuse(self):
        original = os.fsync
        for stage in ['log-flush', 'receipt-directory']:
            with self.subTest(stage=stage):
                if self.ev.exists():
                    self.ev.rename(self.parent / ('prior-' + stage))
                def fail(fd):
                    target = os.readlink('/proc/self/fd/' + str(fd))
                    if stage == 'log-flush' and target.endswith('/a1.txt') and os.fstat(fd).st_size:
                        raise OSError('synthetic flush failure')
                    if stage == 'receipt-directory' and target == str(self.ev) and (self.ev / 'result.txt').exists():
                        raise OSError('synthetic directory sync failure')
                    return original(fd)
                self.assertEqual(self.run_body(fault=patch.object(self.ns['os'], 'fsync', side_effect=fail)), 2)
                self.assertTrue((self.ev / 'INCOMPLETE').exists())

    def test_short_writes_are_completed_and_zero_writes_refuse(self):
        original = os.write
        def short(fd, data):
            return original(fd, data[:1])
        self.assertEqual(self.run_body(fault=patch.object(self.ns['os'], 'write', side_effect=short)), 0)
        self.ev.rename(self.parent / 'prior-short')
        self.output = io.StringIO()
        self.assertEqual(self.run_body(fault=patch.object(self.ns['os'], 'write', return_value=0)), 2)

    def test_readback_corruption_refuses(self):
        original = self.ns['verify_log']
        def corrupt(fd, expected, directory):
            os.lseek(fd, 0, os.SEEK_SET)
            os.write(fd, b'X')
            original(fd, expected, directory)
        self.assertEqual(self.run_body(fault=patch.dict(self.ns, {'verify_log': corrupt})), 2)
        self.assertFalse((self.ev / 'result.txt').exists())

    def test_close_failure_refuses_before_receipt(self):
        original = os.close
        def fail(fd):
            target = os.readlink('/proc/self/fd/' + str(fd))
            original(fd)
            if target.endswith('/a1.txt'):
                raise OSError('synthetic close failure')
        self.assertEqual(self.run_body(fault=patch.object(self.ns['os'], 'close', side_effect=fail)), 2)
        self.assertFalse((self.ev / 'result.txt').exists())

    def test_write_failure_preserves_partial_and_never_finalizes(self):
        original = self.ns['write_all']
        def fail(fd, data):
            if b'stdout' in data:
                original(fd, b'partial\n')
                raise OSError('synthetic write failure')
            return original(fd, data)
        self.assertEqual(self.run_body(fault=patch.dict(self.ns, {'write_all': fail})), 2)
        self.assertEqual((self.ev / 'a1.txt').read_bytes(), b'partial\n')
        self.assertFalse((self.ev / 'result.txt').exists())

    def test_finalization_failures_never_report_success(self):
        for operation in ['verify_log', 'finish']:
            with self.subTest(operation=operation):
                if self.ev.exists():
                    # New fixture name; never reuse/overwrite a run.
                    self.ev.rename(self.parent / ('prior-' + operation))
                self.assertEqual(self.run_body(fault=patch.dict(self.ns, {operation: lambda *a: (_ for _ in ()).throw(OSError('synthetic'))})), 2)
                self.assertTrue((self.ev / 'INCOMPLETE').exists())
                self.assertIn('stdout', (self.ev / 'a1.txt').read_text())

    def test_interruption_and_unexpected_child_death_are_incomplete(self):
        for sig in ['TERM', 'KILL']:
            with self.subTest(sig=sig):
                if self.ev.exists():
                    self.ev.rename(self.parent / ('prior-' + sig))
                self.assertEqual(self.run_body('echo partial; kill -' + sig + ' $$'), 2)
                self.assertTrue((self.ev / 'INCOMPLETE').exists())
                self.assertFalse((self.ev / 'result.txt').exists())

    def test_supervisor_interruption_and_uncatchable_death_preserve_incomplete(self):
        for sig in ['TERM', 'KILL']:
            with self.subTest(sig=sig):
                if self.ev.exists():
                    self.ev.rename(self.parent / ('supervisor-prior-' + sig))
                code = DOC.read_text().split("<<'A1_RECORDER_PY'", 1)[1].split('\n', 1)[1].split('\nA1_RECORDER_PY', 1)[0]
                self.script.write_text('\n# A1_BODY\nset -euo pipefail\necho partial; sleep 0.05; kill -' + sig + ' "$PPID"\n')
                runner = Path(self.tmp.name) / 'runner.py'
                runner.write_text(code.split("if __name__ == '__main__':", 1)[0] + '\nsys.exit(record(sys.argv[1], [], "a1-fixture"))\n')
                result = subprocess.run(['/usr/bin/python3', '-I', str(runner), str(self.script)], env={'HOME': str(self.home), 'PATH': '/usr/bin:/bin', 'LANG': 'C'}, capture_output=True, timeout=5)
                self.assertEqual(result.returncode, 2 if sig == 'TERM' else -signal.SIGKILL)
                self.assertNotIn(b'READ-ONLY CHECKS COMPLETE', result.stdout + result.stderr)
                self.assertTrue((self.ev / 'INCOMPLETE').exists())
                self.assertIn('partial', (self.ev / 'a1.txt').read_text())
                self.assertFalse((self.ev / 'result.txt').exists())

    def test_existing_directory_file_and_symlink_are_never_overwritten(self):
        for kind in ['directory', 'file', 'symlink']:
            with self.subTest(kind=kind):
                if kind == 'directory':
                    self.ev.mkdir()
                elif kind == 'file':
                    self.ev.write_text('keep')
                else:
                    self.ev.symlink_to(self.script)
                self.assertEqual(self.run_body(), 2)
                if kind == 'file':
                    self.assertEqual(self.ev.read_text(), 'keep')
                if kind == 'directory':
                    self.ev.rmdir()
                else:
                    self.ev.unlink()

    def test_symlink_ancestor_and_unsafe_permissions_refuse(self):
        self.parent.chmod(0o777)
        self.assertEqual(self.run_body(), 2)
        self.parent.chmod(0o700)
        moved = self.parent.with_name('other')
        self.parent.rename(moved)
        self.parent.symlink_to(moved, target_is_directory=True)
        self.assertEqual(self.run_body(), 2)
        self.assertFalse(self.ev.exists())

    def test_secret_bearing_lines_are_redacted_and_refused(self):
        self.assertEqual(self.run_body("echo safe; printf 'DB_PASS'; printf 'WORD=synthetic-private-value\\n'; echo 'Authorization: Bearer synthetic-token' >&2"), 2)
        raw = (self.ev / 'a1.txt').read_text()
        self.assertNotIn('synthetic-private-value', raw)
        self.assertNotIn('synthetic-token', raw)
        self.assertNotIn('synthetic-private-value', self.output.getvalue())
        self.assertNotIn('synthetic-token', self.output.getvalue())
        self.assertIn('[REDACTED]', raw)
        self.assertFalse((self.ev / 'result.txt').exists())

    def test_nonzero_child_status_is_never_hidden(self):
        self.assertEqual(self.run_body('echo partial; exit 17'), 2)
        self.assertFalse((self.ev / 'result.txt').exists())


if __name__ == '__main__':
    unittest.main()
