"""Only refusal/static preparation checks; no Docker, PHP app or DB invocation."""
import importlib.util
from pathlib import Path
import unittest
from unittest.mock import MagicMock, patch

ROOT = Path(__file__).resolve().parents[2]
SPEC = importlib.util.spec_from_file_location("simple_qa", ROOT / "scripts/qa/simple-mariadb-qa.py")
QA = importlib.util.module_from_spec(SPEC)
SPEC.loader.exec_module(QA)


class SimpleMariaDbPreparationTest(unittest.TestCase):
    def test_missing_confirmation_refuses_before_process_or_files(self):
        with patch.object(QA.sys, "argv", ["qa"]), patch.object(QA.subprocess, "run") as process:
            with self.assertRaisesRegex(RuntimeError, "explicit owner approval"):
                QA.run()
            process.assert_not_called()

    def test_unapplied_integration_refuses_before_docker(self):
        with patch.object(QA.sys, "argv", ["qa", "run", "--approved"]), patch.object(Path, "read_text", return_value="original TestCase"), patch.object(QA.subprocess, "run") as process:
            with self.assertRaisesRegex(RuntimeError, "Unapplied TestCase"):
                QA.run()
            process.assert_not_called()

    def test_fixed_selection_and_no_old_runner_dispatch(self):
        self.assertEqual(QA.TESTS, ["tests/Feature/SecurityAuditTest.php", "tests/Feature/FolderDmsTest.php", "tests/Feature/PersonalFolderTest.php"])
        source = (ROOT / "scripts/qa/simple-mariadb-qa.php").read_text()
        for test in QA.TESTS:
            self.assertIn(test, source)
        for old in ["h5_local_exec", "h5_local_qa", "h5-mariadb.py", "SecurityAuditQa::"]:
            self.assertNotIn(old, source)
        self.assertIn("IsolatedQaContactProvider::scope", source)
        self.assertIn("new Migrator(", source)
        self.assertIn("--no-configuration", source)

    def test_check_constraint_assertion_retains_both_payloads_and_exact_driver_codes(self):
        source = (ROOT / "tests/Feature/SecurityAuditTest.php").read_text()
        method = source.split('public function test_mysql_check_rejects_non_object_and_oversize_json(): void', 1)[1].split('public function test_schema_has_no_foreign_keys_and_uses_innodb', 1)[0]
        self.assertIn("match (DB::connection()->getDriverName())", method)
        self.assertIn("'mysql' => 3819", method)
        self.assertIn("'mariadb' => 4025", method)
        self.assertIn("default => throw new LogicException", method)
        self.assertIn("foreach (['[]', json_encode(['synthetic_padding' => str_repeat('x', 16385)], JSON_THROW_ON_ERROR)] as $badJson)", method)
        self.assertIn("DB::table('security_audit_events')->insert($row)", method)
        self.assertIn("self::fail('Expected enforced database JSON constraint.')", method)
        self.assertIn("self::assertSame($expectedCheckCode, $exception->errorInfo[1])", method)
        self.assertNotIn("break;", method)
        self.assertNotIn("return;", method)

    def test_retained_rerun_refuses_before_access_without_approval_and_never_migrates(self):
        path = ROOT / "scripts/qa/rerun-simple-mariadb-qa.py"
        self.assertTrue(path.is_file(), "Retained-only rerun entry is not prepared")
        spec = importlib.util.spec_from_file_location("retained_qa", path)
        module = importlib.util.module_from_spec(spec)
        spec.loader.exec_module(module)
        with patch.object(module.sys, "argv", ["qa"]), patch.object(module.QA, "docker") as docker:
            with self.assertRaisesRegex(RuntimeError, "explicit owner approval"):
                module.run()
            docker.assert_not_called()
        source = path.read_text()
        self.assertIn("4bdc3f4e422cd837556904ad9d42f2b3b3593c4dde5775fae189994921a5c3ec", source)
        self.assertIn('"scripts/qa/simple-mariadb-qa.php"), "test"', source)
        self.assertIn("ALTER USER 'uim_h5_simple_phpunit'@'%'", source)
        for forbidden in ['"migrate"', 'QA.docker("rm"', 'QA.docker("create"', 'QA.docker("network", "create"']:
            self.assertNotIn(forbidden, source)

    def test_conventional_bridge_and_transport_gate_precede_database_work(self):
        source = (ROOT / "scripts/qa/simple-mariadb-qa.py").read_text()
        self.assertNotIn('"--internal"', source)
        self.assertIn('"--driver", "bridge"', source)
        self.assertLess(source.index('transport = transport_ready(container)'), source.index('initialized = subprocess.run'))

    def test_missing_or_unsafe_running_binding_refuses_before_tcp(self):
        self.assertTrue(callable(getattr(QA, "transport_ready", None)), "Missing running-port/TCP readiness gate")
        expected = [{"HostIp": "127.0.0.1", "HostPort": "3317"}]
        cases = [
            {"State": {"Running": False}, "NetworkSettings": {"Ports": {"3306/tcp": expected}}},
            {"State": {"Running": True}, "NetworkSettings": {"Ports": {"3306/tcp": None}}},
            {"State": {"Running": True}, "NetworkSettings": {"Ports": {"3306/tcp": [{"HostIp": "0.0.0.0", "HostPort": "3317"}]}}},
            {"State": {"Running": True}, "NetworkSettings": {"Ports": {"3306/tcp": expected, "33060/tcp": expected}}},
        ]
        for data in cases:
            with self.subTest(data=data), patch.object(QA, "inspect", return_value=data), patch.object(QA.socket, "create_connection") as connect:
                with self.assertRaisesRegex(RuntimeError, "running.*publication"):
                    QA.transport_ready("synthetic-container")
                connect.assert_not_called()

    def test_host_tcp_failure_reports_errno_without_retry(self):
        self.assertTrue(callable(getattr(QA, "transport_ready", None)), "Missing running-port/TCP readiness gate")
        data = {"State": {"Running": True}, "NetworkSettings": {"Ports": {"3306/tcp": [{"HostIp": "127.0.0.1", "HostPort": "3317"}]}}}
        with patch.object(QA, "inspect", return_value=data), patch.object(QA.socket, "create_connection", side_effect=ConnectionRefusedError(111, "Connection refused")) as connect:
            with self.assertRaisesRegex(RuntimeError, "111.*Connection refused"):
                QA.transport_ready("synthetic-container")
            connect.assert_called_once_with(("127.0.0.1", 3317), timeout=3)

    def test_valid_running_binding_requires_successful_host_tcp(self):
        self.assertTrue(callable(getattr(QA, "transport_ready", None)), "Missing running-port/TCP readiness gate")
        data = {"State": {"Running": True}, "NetworkSettings": {"Ports": {"3306/tcp": [{"HostIp": "127.0.0.1", "HostPort": "3317"}]}}}
        with patch.object(QA, "inspect", return_value=data), patch.object(QA.socket, "create_connection", return_value=MagicMock()) as connect:
            result = QA.transport_ready("synthetic-container")
            connect.assert_called_once_with(("127.0.0.1", 3317), timeout=3)
            self.assertEqual(result, {"running_loopback_binding": True, "host_tcp_ready": True})


if __name__ == "__main__":
    unittest.main()
