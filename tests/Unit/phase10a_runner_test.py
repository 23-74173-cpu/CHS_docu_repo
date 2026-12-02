import re
import shlex
import subprocess
import tempfile
import unittest
from pathlib import Path


ROOT = Path(__file__).resolve().parents[2]
RUNNER = (ROOT / "scripts/qa/run-phase-10a-focused.sh").read_text()
SOURCE_IDENTITY_TOOL = ROOT / "scripts/qa/phase10a-source-identity.py"

HANDOFF_FIELDS = (
    "APP_ENV",
    "DB_CONNECTION",
    "DB_HOST",
    "DB_PORT",
    "UIM_QA_EXPECTED_PORT",
    "UIM_QA_CONTAINER",
    "UIM_QA_VOLUME",
    "UIM_QA_NETWORK",
    "UIM_QA_IMAGE",
    "UIM_QA_SERVER_UUID",
    "UIM_QA_MYSQL_VERSION",
    "UIM_QA_PHPUNIT_DB",
    "UIM_QA_PHPUNIT_USERNAME",
    "UIM_QA_PHPUNIT_PASSWORD",
)

CHILD_ALLOWLIST = {
    "PATH",
    "APP_ENV",
    "APP_CONFIG_CACHE",
    "DB_CONNECTION",
    "DB_HOST",
    "DB_PORT",
    "DB_DATABASE",
    "DB_USERNAME",
    "DB_PASSWORD",
    "DATABASE_URL",
    "DB_URL",
    "DB_SOCKET",
    "UIM_QA_ROLE",
    "UIM_QA_PORT",
    "UIM_QA_EXPECTED_PORT",
    "UIM_QA_PHPUNIT_DB",
    "UIM_QA_PHPUNIT_USERNAME",
    "UIM_QA_EXPECTED_CURRENT_USER",
    "UIM_QA_SERVER_UUID",
    "UIM_QA_MYSQL_VERSION",
    "UIM_TEST_DISPOSABLE_DB",
    "APP_KEY",
    "UIM_UNIFIED_QA",
    "UIM_QA_ALLOW_MIGRATIONS",
    "UIM_QA_ALLOW_TESTS",
    "MAIL_MAILER",
    "QUEUE_CONNECTION",
    "UIM_EMAIL_NOTIFICATIONS_ENABLED",
}

EXPECTED_TESTS = (
    "tests/Feature/PruneDocumentOrphansTest.php",
    "tests/Feature/FolderZipAuthorizationTest.php",
    "tests/Feature/PasswordRecoveryTest.php",
    "tests/Feature/CommitteeRequestsTest.php",
    "tests/Feature/CommitteeRequestDetailsTest.php",
    "tests/Feature/CommitteeRequestManagementTest.php",
    "tests/Feature/Phase3BWorkflowTest.php",
    "tests/Feature/AllCommitteeActivationTest.php",
    "tests/Feature/MemberAccountsTest.php",
    "tests/Feature/GuestImportTest.php",
    "tests/Feature/GuestDeliveryTest.php",
    "tests/Feature/MemberEmailWorkflowTest.php",
    "tests/Feature/ContactTest.php",
    "tests/Feature/DocumentWorkflowTest.php",
    "tests/Feature/RequestsTest.php",
    "tests/Feature/RequestWorkspaceTest.php",
    "tests/Feature/FolderDmsTest.php",
    "tests/Feature/DocumentFulfillmentTest.php",
    "tests/Feature/SingleSessionTest.php",
    "tests/Feature/NotificationPrivacyTest.php",
)


def extract_parser():
    match = re.search(
        r'handoff_fields="\$\(/usr/bin/python3 -I - "\$HANDOFF" <<\'PY\'\n(.*?)\nPY\n\)"',
        RUNNER,
        re.DOTALL,
    )
    if match is None:
        raise AssertionError("handoff parser not found")
    return match.group(1)

def extract_runner_validation():
    match = re.search(
        r'(for variable in "\$\{HANDOFF_FIELDS\[@\]\}"; do\n.*?'
        r'\[\[ -z "\$\{UIM_QA_ALLOW_SECURITY_AUDIT_NON_RESET:-\}'
        r'\$\{UIM_QA_BATCHD_FUNCTIONAL:-\}\$\{UIM_QA_BATCHD_CONTEXT_DIAGNOSTIC:-\}" \]\]'
        r' \|\| fail \'conflicting QA execution mode is present\'\n)',
        RUNNER,
        re.DOTALL,
    )
    if match is None:
        raise AssertionError("runner handoff validation block not found")
    return match.group(1)


def extract_diagnostics_capture():
    match = re.search(
        r'/usr/bin/env -i "\$\{PHPUNIT_ENV\[@\]\}" /usr/bin/python3 -I - \\\n'
        r'    "\$PHPUNIT_LOG" "\$PHPUNIT_JUNIT" "\$ROOT/scripts/qa/test-phpunit\.sh" \\\n'
        r'    "\$\{TEST_FILES\[@\]\}" <<\'PY\'\n(.*?)\nPY',
        RUNNER,
        re.DOTALL,
    )
    if match is None:
        raise AssertionError("private PHPUnit diagnostics capture block not found")
    return match.group(1)


def fixture_fields():
    return {
        "APP_ENV": "testing",
        "DB_CONNECTION": "mysql",
        "DB_HOST": "127.0.0.1",
        "DB_PORT": "3316",
        "UIM_QA_EXPECTED_PORT": "3316",
        "UIM_QA_CONTAINER": "uim-mysql-qa-3316-20261111",
        "UIM_QA_VOLUME": "uim-mysql-qa-3316-20261111-data",
        "UIM_QA_NETWORK": "uim-mysql-qa-3316-20261111-net",
        "UIM_QA_IMAGE": "mysql:8.0.45@sha256:" + "b" * 64,
        "UIM_QA_SERVER_UUID": "ce0ac410-ddaf-11f1-b0a3-d6b545af897c",
        "UIM_QA_MYSQL_VERSION": "8.0.45",
        "UIM_QA_PHPUNIT_DB": "test_uim_qa3316_phpunit",
        "UIM_QA_PHPUNIT_USERNAME": "uim_qa_phpunit",
        "UIM_QA_PHPUNIT_PASSWORD": "a" * 32,
    }


def handoff_content(values, extra_lines=()):
    return "".join(
        f"{key}={value}\n" for key, value in (*values.items(), *extra_lines)
    )


class Phase10ARunnerTest(unittest.TestCase):
    def run_source_identity(self, *arguments):
        return subprocess.run(
            ["/usr/bin/python3", "-I", str(SOURCE_IDENTITY_TOOL), *arguments],
            text=True,
            capture_output=True,
            check=False,
            env={"PATH": "/usr/bin:/bin"},
        )

    def run_runner(self, *arguments):
        return subprocess.run(
            ["/bin/bash", str(ROOT / "scripts/qa/run-phase-10a-focused.sh"), *arguments],
            text=True,
            capture_output=True,
            check=False,
            env={"PATH": "/usr/bin:/bin", "HOME": "/tmp"},
        )

    def run_runner_with_home(self, home, *arguments):
        return subprocess.run(
            ["/bin/bash", str(ROOT / "scripts/qa/run-phase-10a-focused.sh"), *arguments],
            text=True,
            capture_output=True,
            check=False,
            env={"PATH": "/usr/bin:/bin", "HOME": str(home)},
        )

    def run_parser(self, content):
        with tempfile.TemporaryDirectory() as directory:
            path = Path(directory) / "credentials.env"
            path.write_text(content)
            path.chmod(0o600)
            return subprocess.run(
                ["/usr/bin/python3", "-I", "-", str(path)],
                input=extract_parser(),
                text=True,
                capture_output=True,
                check=False,
                env={"PATH": "/usr/bin:/bin"},
            )

    def parsed_fields(self, result):
        return dict(line.split("=", 1) for line in result.stdout.splitlines())

    def run_runner_validation(self, values):
        setup = "\n".join(
            (
                "set -euo pipefail",
                "fail() { printf 'Refusing Phase 10A QA: %s\\n' \"$1\" >&2; exit 2; }",
                "EXPECTED_PORT=3316",
                "EXPECTED_DATABASE=test_uim_qa3316_phpunit",
                "EXPECTED_USERNAME=uim_qa_phpunit",
                "EXPECTED_CONTAINER=uim-mysql-qa-3316-20261111",
                "EXPECTED_VERSION=8.0.45",
                "HANDOFF_FIELDS=(" + " ".join(HANDOFF_FIELDS) + ")",
                *(
                    f"{key}={shlex.quote(value)}"
                    for key, value in values.items()
                ),
                extract_runner_validation(),
            )
        )
        return subprocess.run(
            ["/bin/bash", "-c", setup],
            text=True,
            capture_output=True,
            check=False,
            env={"PATH": "/usr/bin:/bin"},
        )

    def test_only_required_phase10a_fields_are_accepted(self):
        values = fixture_fields()
        result = self.run_parser(handoff_content(values))
        self.assertEqual(result.returncode, 0)
        self.assertEqual(self.parsed_fields(result), values)
        self.assertEqual(result.stderr, "")

    def test_uat_pair_is_ignored_and_not_emitted(self):
        values = fixture_fields()
        extras = (
            ("UAT_PASSWORD", "uat-synthetic-sentinel"),
            ("UIM_QA_SEED_PASSWORD", "seed-synthetic-sentinel"),
        )
        result = self.run_parser(handoff_content(values, extras))
        self.assertEqual(result.returncode, 0)
        parsed = self.parsed_fields(result)
        self.assertEqual(set(parsed), set(HANDOFF_FIELDS))
        self.assertNotIn("uat-synthetic-sentinel", result.stdout + result.stderr)
        self.assertNotIn("seed-synthetic-sentinel", result.stdout + result.stderr)

    def test_browser_write_overlay_is_ignored_and_not_emitted(self):
        values = fixture_fields()
        extras = (
            ("UIM_QA_BROWSER_WRITE_DB", "test_uim_qa3316_browser_write"),
            ("UIM_QA_BROWSER_WRITE_USERNAME", "uim_qa_browser_write"),
            ("UIM_QA_BROWSER_WRITE_PASSWORD", "e" * 32),
            ("BROWSER_DB_HOST", "127.0.0.1"),
            ("BROWSER_DB_PORT", "3316"),
            ("BROWSER_DB_DATABASE", "test_uim_qa3316_browser_write"),
            ("BROWSER_DB_USERNAME", "uim_qa_browser_write"),
            ("BROWSER_DB_PASSWORD", "browser-synthetic-sentinel"),
            ("UIM_QA_BROWSER_WRITE_DB", "test_uim_qa3316_browser_write"),
            ("UIM_QA_BROWSER_WRITE_USERNAME", "uim_qa_browser_write"),
            ("UIM_QA_BROWSER_WRITE_PASSWORD", "e" * 32),
        )
        result = self.run_parser(handoff_content(values, extras))
        self.assertEqual(result.returncode, 0)
        self.assertEqual(set(self.parsed_fields(result)), set(HANDOFF_FIELDS))
        self.assertNotIn("browser-synthetic-sentinel", result.stdout + result.stderr)
        self.assertNotIn("write-synthetic-sentinel", result.stdout + result.stderr)

    def test_arbitrary_extra_and_duplicate_ignored_fields_are_ignored(self):
        values = fixture_fields()
        extras = (
            ("UNRELATED_PRIVATE_FIELD", "fabricated-extra"),
            ("BROWSER_DB_HOST", "127.0.0.1"),
            ("BROWSER_DB_HOST", "192.0.2.45"),
            ("UAT_PASSWORD", "synthetic-uat"),
            ("UAT_PASSWORD", "different-synthetic-uat"),
        )
        result = self.run_parser(handoff_content(values, extras))
        self.assertEqual(result.returncode, 0)
        self.assertEqual(set(self.parsed_fields(result)), set(HANDOFF_FIELDS))
        self.assertNotIn("fabricated-extra", result.stdout + result.stderr)
        self.assertNotIn("different-synthetic-uat", result.stdout + result.stderr)

    def test_missing_consumed_field_is_rejected_by_name_only(self):
        values = fixture_fields()
        values.pop("DB_HOST")
        result = self.run_parser(handoff_content(values))
        self.assertEqual(result.returncode, 2)
        self.assertIn("missing private handoff field DB_HOST", result.stderr)
        self.assertNotIn("a" * 32, result.stdout + result.stderr)

    def test_malformed_consumed_password_is_rejected_without_value(self):
        values = fixture_fields()
        values["UIM_QA_PHPUNIT_PASSWORD"] = "synthetic-password-sentinel"
        result = self.run_parser(handoff_content(values))
        self.assertEqual(result.returncode, 2)
        self.assertIn("malformed private handoff field UIM_QA_PHPUNIT_PASSWORD", result.stderr)
        self.assertNotIn("synthetic-password-sentinel", result.stdout + result.stderr)

    def test_consumed_duplicate_with_different_value_is_rejected(self):
        values = fixture_fields()
        result = self.run_parser(
            handoff_content(values, (("DB_HOST", "192.0.2.45"),))
        )
        self.assertEqual(result.returncode, 2)
        self.assertIn("conflicting duplicate private handoff field DB_HOST", result.stderr)
        self.assertNotIn("192.0.2.45", result.stdout + result.stderr)

    def test_identical_consumed_duplicate_is_accepted(self):
        values = fixture_fields()
        result = self.run_parser(
            handoff_content(values, (("DB_HOST", "127.0.0.1"),))
        )
        self.assertEqual(result.returncode, 0)
        self.assertEqual(self.parsed_fields(result), values)

    def test_non_loopback_host_is_rejected_without_value(self):
        values = fixture_fields()
        values["DB_HOST"] = "192.0.2.45"
        parsed = self.run_parser(handoff_content(values))
        self.assertEqual(parsed.returncode, 0)
        result = self.run_runner_validation(self.parsed_fields(parsed))
        self.assertEqual(result.returncode, 2)
        self.assertIn("approved loopback MySQL endpoint", result.stderr)
        self.assertNotIn("192.0.2.45", result.stdout + result.stderr)

    def test_wrong_phpunit_database_is_rejected_by_runner_validation(self):
        values = fixture_fields()
        values["UIM_QA_PHPUNIT_DB"] = "test_uim_other_schema"
        parsed = self.run_parser(handoff_content(values))
        self.assertEqual(parsed.returncode, 0)
        result = self.run_runner_validation(self.parsed_fields(parsed))
        self.assertEqual(result.returncode, 2)
        self.assertIn("handoff schema does not match", result.stderr)
        self.assertNotIn("test_uim_other_schema", result.stdout + result.stderr)

    def test_child_environment_arrays_are_explicit_and_exclude_handoff_extras(self):
        array_source = re.search(
            r"readonly -a PREFLIGHT_ENV=\(\n(.*?)\n\)\n",
            RUNNER,
            re.DOTALL,
        )
        self.assertIsNotNone(array_source)
        phpunit_source = re.search(
            r"readonly -a PHPUNIT_ENV=\(\n(.*?)\n\)\n",
            RUNNER,
            re.DOTALL,
        )
        self.assertIsNotNone(phpunit_source)
        self.assertIn('/usr/bin/env -i "${PREFLIGHT_ENV[@]}"', RUNNER)
        self.assertIn('/usr/bin/env -i "${PHPUNIT_ENV[@]}"', RUNNER)
        self.assertIn("QUEUE_CONNECTION=sync", RUNNER)
        self.assertNotIn("QUEUE_CONNECTION=database", RUNNER)

        setup = "\n".join(
            (
                "set -euo pipefail",
                f"ROOT={ROOT}",
                "EXPECTED_PORT=3316",
                "EXPECTED_DATABASE=test_uim_qa3316_phpunit",
                "EXPECTED_USERNAME=uim_qa_phpunit",
                "UIM_QA_SERVER_UUID=ce0ac410-ddaf-11f1-b0a3-d6b545af897c",
                "EXPECTED_VERSION=8.0.45",
                "phpunit_password=synthetic-db-password",
                "APP_CONFIG_CACHE=/tmp/synthetic-config-cache",
                "app_key=synthetic-app-key",
                array_source.group(0),
                phpunit_source.group(0),
                "/usr/bin/env -i \"${PREFLIGHT_ENV[@]}\" /usr/bin/env | /usr/bin/cut -d= -f1",
                "printf '%s\\n' '__PHPUNIT_ENV__'",
                "/usr/bin/env -i \"${PHPUNIT_ENV[@]}\" /usr/bin/env | /usr/bin/cut -d= -f1",
            )
        )
        result = subprocess.run(
            ["/bin/bash", "-c", setup],
            text=True,
            capture_output=True,
            check=False,
            env={
                "PATH": "/usr/bin:/bin",
                "UAT_PASSWORD": "parent-uat-sentinel",
                "UIM_QA_SEED_PASSWORD": "parent-seed-sentinel",
                "BROWSER_DB_PASSWORD": "parent-browser-sentinel",
                "BROWSER_DB_HOST": "parent-browser-host",
                "BROWSER_DB_PORT": "parent-browser-port",
                "BROWSER_DB_DATABASE": "parent-browser-database",
                "BROWSER_DB_USERNAME": "parent-browser-user",
                "UIM_QA_BROWSER_WRITE_DB": "parent-write-database",
                "UIM_QA_BROWSER_WRITE_USERNAME": "parent-write-user",
                "UIM_QA_BROWSER_WRITE_PASSWORD": "parent-write-password",
                "UNRELATED_PARENT": "parent-extra-sentinel",
            },
        )
        self.assertEqual(result.returncode, 0)
        preflight_output, phpunit_output = result.stdout.split("__PHPUNIT_ENV__\n", 1)
        preflight_keys = {
            line.split("=", 1)[0] for line in preflight_output.splitlines()
        }
        phpunit_keys = {
            line.split("=", 1)[0] for line in phpunit_output.splitlines()
        }
        self.assertTrue(preflight_keys <= CHILD_ALLOWLIST, preflight_keys - CHILD_ALLOWLIST)
        self.assertEqual(phpunit_keys, CHILD_ALLOWLIST, phpunit_keys ^ CHILD_ALLOWLIST)
        for key in (
            "UAT_PASSWORD",
            "UIM_QA_SEED_PASSWORD",
            "BROWSER_DB_HOST",
            "BROWSER_DB_PORT",
            "BROWSER_DB_DATABASE",
            "BROWSER_DB_USERNAME",
            "BROWSER_DB_PASSWORD",
            "UIM_QA_BROWSER_WRITE_DB",
            "UIM_QA_BROWSER_WRITE_USERNAME",
            "UIM_QA_BROWSER_WRITE_PASSWORD",
            "UNRELATED_PARENT",
        ):
            self.assertNotIn(key, preflight_keys | phpunit_keys)
        for sentinel in (
            "parent-uat-sentinel",
            "parent-seed-sentinel",
            "parent-browser-sentinel",
            "parent-browser-host",
            "parent-browser-database",
            "parent-browser-user",
            "parent-write-database",
            "parent-write-user",
            "parent-write-password",
            "parent-extra-sentinel",
            "synthetic-db-password",
            "synthetic-app-key",
        ):
            self.assertNotIn(sentinel, result.stdout + result.stderr)
        for key in ("UAT_PASSWORD", "BROWSER_DB_PASSWORD", "UNRELATED_PARENT"):
            self.assertNotIn(key + "=", result.stdout)

    def test_missing_source_identity_argument_is_refused(self):
        result = self.run_runner()
        self.assertEqual(result.returncode, 2)
        self.assertIn("one approved source identity argument is required", result.stderr)

    def test_malformed_source_identity_argument_is_refused(self):
        result = self.run_runner("not-a-sha256")
        self.assertEqual(result.returncode, 2)
        self.assertIn("approved source identity must be 64 hexadecimal characters", result.stderr)

    def test_mismatched_source_identity_is_refused_with_both_hashes(self):
        result = self.run_runner("0" * 64)
        self.assertEqual(result.returncode, 2)
        self.assertRegex(
            result.stderr,
            r"source identity mismatch \(approved=0{64}, current=[0-9a-f]{64}\)",
        )

    def test_matching_source_identity_is_accepted_by_gate(self):
        identity = self.run_source_identity("identity", str(ROOT))
        self.assertEqual(identity.returncode, 0, identity.stderr)
        current_hash = re.search(r"^identity_sha256=([0-9a-f]{64})$", identity.stdout, re.MULTILINE)
        self.assertIsNotNone(current_hash)
        result = self.run_source_identity("verify", str(ROOT), current_hash.group(1).upper())
        self.assertEqual(result.returncode, 0, result.stderr)
        self.assertEqual(result.stdout, "")

    def test_matching_source_identity_passes_runner_gate_before_safe_fixture_refusal(self):
        identity = self.run_source_identity("identity", str(ROOT))
        self.assertEqual(identity.returncode, 0, identity.stderr)
        current_hash = re.search(r"^identity_sha256=([0-9a-f]{64})$", identity.stdout, re.MULTILINE)
        self.assertIsNotNone(current_hash)
        with tempfile.TemporaryDirectory() as directory:
            result = self.run_runner_with_home(directory, current_hash.group(1).upper())
        self.assertEqual(result.returncode, 2)
        self.assertIn("private QA directory is missing or non-canonical", result.stderr)
        self.assertNotIn("source identity mismatch", result.stderr)

    def test_source_identity_gate_and_fixed_20_file_selection_remain_pinned(self):
        self.assertIn('[[ $# -eq 1 ]] || fail', RUNNER)
        self.assertIn('[[ "$APPROVED_SOURCE_IDENTITY" =~ ^[a-fA-F0-9]{64}$ ]]', RUNNER)
        self.assertIn('"$SOURCE_IDENTITY_TOOL" verify "$ROOT" "$APPROVED_SOURCE_IDENTITY"', RUNNER)
        self.assertNotIn("APPROVED_BASELINE", RUNNER)
        self.assertNotIn("PATCHED_BASELINE", RUNNER)
        handoff_fields = re.search(
            r"readonly -a HANDOFF_FIELDS=\(\n(.*?)\n\)",
            RUNNER,
            re.DOTALL,
        )
        self.assertIsNotNone(handoff_fields)
        self.assertEqual(tuple(handoff_fields.group(1).split()), HANDOFF_FIELDS)
        tests_match = re.search(
            r"readonly -a TEST_FILES=\(\n(.*?)\n\)",
            RUNNER,
            re.DOTALL,
        )
        self.assertIsNotNone(tests_match)
        self.assertEqual(tuple(tests_match.group(1).split()), EXPECTED_TESTS)
        self.assertEqual(
            RUNNER.count('/usr/bin/env -i "${PHPUNIT_ENV[@]}" /usr/bin/python3 -I -'),
            1,
        )
        self.assertIn('[runner, "--log-junit", junit_path, *test_files]', RUNNER)
        self.assertNotIn('"$@"', RUNNER)

    def test_phpunit_output_is_private_redacted_and_junit_remains_machine_readable(self):
        with tempfile.TemporaryDirectory() as directory:
            root = Path(directory)
            log_path = root / "phase10a-focused-phpunit.log"
            junit_path = root / "phase10a-focused-phpunit.junit.xml"
            fake_runner = root / "fake-phpunit"
            fake_runner.write_text(
                "#!/usr/bin/python3\n"
                "import os, sys\n"
                "report = sys.argv[sys.argv.index('--log-junit') + 1]\n"
                "with open(report, 'wb') as stream:\n"
                "    stream.write((os.environ['DB_USERNAME'] + os.environ['DB_PASSWORD'] + os.environ['APP_KEY']).encode())\n"
                "print('assertion response body: ' + os.environ['DB_PASSWORD'])\n"
                "print('database user: ' + os.environ['DB_USERNAME'])\n"
                "print('generated key: ' + os.environ['APP_KEY'])\n"
                "print('selected: ' + sys.argv[-1])\n"
                "raise SystemExit(7)\n"
            )
            fake_runner.chmod(0o700)
            result = subprocess.run(
                [
                    "/usr/bin/python3",
                    "-I",
                    "-",
                    str(log_path),
                    str(junit_path),
                    str(fake_runner),
                    "tests/Feature/Synthetic.php",
                ],
                input=extract_diagnostics_capture(),
                text=True,
                capture_output=True,
                check=False,
                env={
                    "PATH": "/usr/bin:/bin",
                    "DB_USERNAME": "synthetic-db-user",
                    "DB_PASSWORD": "synthetic-db-password",
                    "APP_KEY": "synthetic-app-key",
                },
            )
            self.assertEqual(result.returncode, 7)
            self.assertEqual(result.stdout, "")
            self.assertEqual(result.stderr, "")
            self.assertEqual(log_path.stat().st_mode & 0o777, 0o600)
            self.assertEqual(junit_path.stat().st_mode & 0o777, 0o600)
            log = log_path.read_text()
            junit = junit_path.read_text()
            for secret in ("synthetic-db-user", "synthetic-db-password", "synthetic-app-key"):
                self.assertNotIn(secret, log)
                self.assertNotIn(secret, junit)
            self.assertIn("assertion response body: [REDACTED]", log)
            self.assertIn("database user: [REDACTED]", log)
            self.assertIn("generated key: [REDACTED]", log)
            self.assertIn("[REDACTED][REDACTED][REDACTED]", junit)
            self.assertIn("tests/Feature/Synthetic.php", log)


if __name__ == "__main__":
    unittest.main()
