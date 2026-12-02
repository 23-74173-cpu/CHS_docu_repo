import importlib.util
import io
import os
import re
import subprocess
import tempfile
import unittest
from pathlib import Path


ROOT = Path(__file__).resolve().parents[2]
RUNNER_PATH = ROOT / "scripts/qa/run-phase-10b-broad.sh"
RUNNER = RUNNER_PATH.read_text()
EXPECTED_EXCLUSIONS = {
    "tests/Feature/BatchDProtectedActionsTest.php",
    "tests/Feature/ErrorPagesTest.php",
    "tests/Feature/Phase7PerformanceEvidenceTest.php",
    "tests/Feature/UatAuthorizationTest.php",
    "tests/Feature/UatEnvironmentTest.php",
    "tests/Feature/AllCommitteeActivationTest.php",
    "tests/Feature/DemoDataSeederTest.php",
    "tests/Feature/DemoLoginTest.php",
    "tests/Unit/DisposableWorkspaceQaSeederTest.php",
    "tests/Unit/DocumentsTestPreflightTest.php",
}
HANDOFF_FIELDS = {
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
}
CHILD_ALLOWLIST = {
    "PATH",
    "APP_ENV",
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
    "APP_CONFIG_CACHE",
    "APP_KEY",
    "UIM_QA_PHASE10B_CHUNKED",
    "UIM_QA_EXPECTED_SOURCE_IDENTITY",
    "UIM_QA_PHASE10B_MIN_AVAILABLE_MB",
    "HOME",
    "UIM_QA_PHASE10B_OUTPUT_DIR",
    "UIM_QA_PHASE10B_PREFIX",
    "UIM_QA_PHASE10B_CHUNK_SIZE",
    "APP_MAINTENANCE_DRIVER",
    "BCRYPT_ROUNDS",
    "BROADCAST_CONNECTION",
    "CACHE_STORE",
    "UIM_UNIFIED_QA",
    "UIM_QA_ALLOW_MIGRATIONS",
    "UIM_QA_ALLOW_TESTS",
    "MAIL_MAILER",
    "QUEUE_CONNECTION",
    "SESSION_DRIVER",
    "UIM_BROWSER_CHECK_ROUTES",
    "UIM_EMAIL_NOTIFICATIONS_ENABLED",
    "PULSE_ENABLED",
    "TELESCOPE_ENABLED",
    "NIGHTWATCH_ENABLED",
}


def extract_parser():
    match = re.search(
        r'handoff_fields="\$\(/usr/bin/python3 -I - "\$HANDOFF" <<\'PY\'\n(.*?)\nPY\n\)"',
        RUNNER,
        re.DOTALL,
    )
    if match is None:
        raise AssertionError("handoff parser not found")
    return match.group(1)


def extract_test_files():
    match = re.search(r"readonly -a TEST_FILES=\(\n(.*?)\n\)\n", RUNNER, re.DOTALL)
    if match is None:
        raise AssertionError("pinned PHPUnit selection not found")
    return re.findall(r"^\s+(tests/[A-Za-z0-9_./-]+\.php)\s*$", match.group(1), re.MULTILINE)


def extract_child_env():
    match = re.search(r"readonly -a PHPUNIT_ENV=\(\n(.*?)\n\)\n", RUNNER, re.DOTALL)
    if match is None:
        raise AssertionError("explicit PHPUnit environment not found")
    return match.group(1)


def extract_child_launcher():
    match = re.search(
        r"readonly CHILD_LAUNCHER='\n(.*?)\n'\n\nrun_isolated\(\)",
        RUNNER,
        re.DOTALL,
    )
    if match is None:
        raise AssertionError("isolated child launcher not found")
    return match.group(1)


def handoff_content(values, extra_lines=()):
    return "".join(
        f"{key}={value}\n" for key, value in (*values.items(), *extra_lines)
    )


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
        "UIM_QA_PHPUNIT_PASSWORD": "d" * 32,
    }


class Phase10BRunnerTest(unittest.TestCase):
    def run_runner(self, *arguments):
        return subprocess.run(
            ["/bin/bash", str(RUNNER_PATH), *arguments],
            text=True,
            capture_output=True,
            check=False,
            env={"PATH": "/usr/bin:/bin", "HOME": "/tmp"},
        )

    def run_parser(self, content):
        with tempfile.TemporaryDirectory() as directory:
            path = Path(directory) / "handoff.txt"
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

    def test_identity_is_refused_when_missing_or_malformed(self):
        missing = self.run_runner()
        malformed = self.run_runner("not-a-sha256")

        self.assertEqual(missing.returncode, 2)
        self.assertIn("one approved source identity", missing.stderr)
        self.assertEqual(malformed.returncode, 2)
        self.assertIn("64 hexadecimal characters", malformed.stderr)
        self.assertNotIn("credentials.env", missing.stdout + missing.stderr)
        self.assertNotIn("credentials.env", malformed.stdout + malformed.stderr)

    def test_mismatched_identity_refuses_before_private_handoff_or_preflight(self):
        result = self.run_runner("0" * 64)

        self.assertEqual(result.returncode, 2)
        self.assertIn("source identity mismatch", result.stderr)
        self.assertNotIn("credentials.env", result.stdout + result.stderr)
        self.assertNotIn("preflight", result.stdout.lower() + result.stderr.lower())

    def test_pinned_selection_contains_only_phpunit_files_and_excludes_blocked_classes(self):
        selection = extract_test_files()
        actual = set(selection)
        expected = {
            path.relative_to(ROOT).as_posix()
            for suite in ("Feature", "Unit")
            for path in (ROOT / "tests" / suite).glob("*.php")
            if path.relative_to(ROOT).as_posix() not in EXPECTED_EXCLUSIONS
        }

        self.assertEqual(len(selection), len(actual), "selection must not contain duplicates")
        self.assertEqual(actual, expected)
        self.assertTrue(EXPECTED_EXCLUSIONS.isdisjoint(actual))
        self.assertEqual(len(selection), 123)
        self.assertIn("tests/Feature/Phase3BConcurrencyTest.php", actual)
        self.assertIn("tests/Unit/BatchDFunctionalAcceptanceContextTest.php", actual)
        self.assertNotIn("tests/Feature/ErrorPagesTest.php", actual)
        self.assertNotIn("tests/Feature/Phase7PerformanceEvidenceTest.php", actual)

    def test_isolated_mode_only_accepts_the_two_explicitly_excluded_files(self):
        match = re.search(
            r"readonly -a ISOLATED_TEST_FILES=\(\n(.*?)\n\)\n", RUNNER, re.DOTALL
        )
        self.assertIsNotNone(match)
        isolated = set(
            re.findall(r"^\s+(tests/[A-Za-z0-9_./-]+\.php)\s*$", match.group(1), re.MULTILINE)
        )
        self.assertEqual(
            isolated,
            {
                "tests/Feature/ErrorPagesTest.php",
                "tests/Feature/Phase7PerformanceEvidenceTest.php",
            },
        )
        self.assertIn('"$2" == --single', RUNNER)

    def test_performance_test_exclusion_is_reasoned_and_single_run_is_documented(self):
        self.assertIn(
            "Phase7PerformanceEvidenceTest is isolated because it creates 5000 rows",
            RUNNER,
        )
        self.assertIn(
            "unresolved premature PHP process end",
            RUNNER,
        )
        blockers = (ROOT / "docs/REMAINING_BLOCKERS.md").read_text()
        self.assertIn("host memory pressure", blockers)
        self.assertIn("191 MB free", blockers)
        self.assertIn(
            "--single tests/Feature/Phase7PerformanceEvidenceTest.php",
            blockers,
        )
        self.assertIn("--single tests/Feature/ErrorPagesTest.php", blockers)

    def test_memory_gate_is_bounded_and_fails_closed_before_reset_and_each_chunk(self):
        helper = (ROOT / "scripts/qa/phase10b-run-chunks.py").read_text()
        wrapper = (ROOT / "scripts/qa/test-phpunit.sh").read_text()
        self.assertIn("MIN_AVAILABLE_MB_DEFAULT=3072", RUNNER)
        self.assertIn("MIN_AVAILABLE_MB_MAX=6144", RUNNER)
        self.assertIn("MemAvailable:", RUNNER)
        self.assertIn("phase10b_check_memory", wrapper)
        self.assertLess(
            wrapper.index("phase10b_check_memory\nphp artisan migrate:fresh"),
            wrapper.index("php artisan migrate:fresh"),
        )
        self.assertIn("check_available_memory()", helper)
        self.assertIn("check_available_memory()\n", helper)
        self.assertIn("check_available_memory()\n        log_fd", helper)

    def test_source_identity_is_rechecked_before_preflight_reset_and_chunks(self):
        wrapper = (ROOT / "scripts/qa/test-phpunit.sh").read_text()
        helper = (ROOT / "scripts/qa/phase10b-run-chunks.py").read_text()
        self.assertIn('"$UIM_QA_EXPECTED_SOURCE_IDENTITY"', wrapper)
        self.assertLess(
            wrapper.index("phase10b_verify_source\nphase10b_check_memory\n\"$ROOT/scripts/qa/preflight.sh\""),
            wrapper.index('"$ROOT/scripts/qa/preflight.sh"'),
        )
        self.assertLess(
            wrapper.index("phase10b_verify_source\nphase10b_check_memory\nphp artisan migrate:fresh"),
            wrapper.index("php artisan migrate:fresh"),
        )
        self.assertIn('"UIM_QA_EXPECTED_SOURCE_IDENTITY=$APPROVED_SOURCE_IDENTITY"', RUNNER)
        self.assertIn("verify_source_identity(root)", helper)

    def test_chunking_is_pinned_to_25_files_and_each_chunk_runs_with_testdox(self):
        helper_path = ROOT / "scripts/qa/phase10b-run-chunks.py"
        helper = helper_path.read_text()
        self.assertIn("readonly CHUNK_SIZE=25", RUNNER)
        self.assertIn("chunk_size != CHUNK_SIZE", helper)
        self.assertIn("canonical_files[index:index + CHUNK_SIZE]", helper)
        self.assertIn('"--testdox"', helper)
        self.assertIn('"--log-junit"', helper)
        self.assertIn("if status != 0 or crashed or outcome != \"PASSED\":", helper)
        self.assertIn("overall_status = 1", helper)
        self.assertIn("verify_wrapper_context(root)", helper)
        self.assertIn("pass_fds=(instance_lock_descriptor,)", helper)
        self.assertIn("LOCK_EX | fcntl.LOCK_NB", helper)
        self.assertIn("for number, (files, (log_path, junit_path, pending_junit_path))", helper)
        self.assertIn("verify_source_identity(root)", helper)
        result_handling = helper[helper.index('print(f"Phase 10B chunk'):helper.index("return overall_status")]
        self.assertNotIn("break", result_handling)
        self.assertIn("phase10b-run-chunks.py", (ROOT / "scripts/qa/test-phpunit.sh").read_text())

        selection = extract_test_files()
        chunks = [selection[index:index + 25] for index in range(0, len(selection), 25)]
        self.assertEqual([len(chunk) for chunk in chunks], [25, 25, 25, 25, 23])

    def test_child_phpunit_settings_match_phpunit_xml(self):
        import xml.etree.ElementTree as ET

        phpunit_xml = (ROOT / "phpunit.xml").read_text()
        xml_root = ET.fromstring(phpunit_xml)
        xml_env = {
            entry.attrib["name"]: entry.attrib["value"]
            for entry in xml_root.findall("./php/env")
        }
        child_env = extract_child_env()
        for name in (
            "APP_MAINTENANCE_DRIVER",
            "BCRYPT_ROUNDS",
            "BROADCAST_CONNECTION",
            "CACHE_STORE",
            "MAIL_MAILER",
            "QUEUE_CONNECTION",
            "SESSION_DRIVER",
            "UIM_BROWSER_CHECK_ROUTES",
            "PULSE_ENABLED",
            "TELESCOPE_ENABLED",
            "NIGHTWATCH_ENABLED",
        ):
            self.assertIn(f"{name}={xml_env[name]}", child_env)
        self.assertNotIn("QUEUE_CONNECTION=database", child_env)

    def test_phpunit_stderr_is_captured_and_written_to_private_log(self):
        helper = (ROOT / "scripts/qa/phase10b-run-chunks.py").read_text()
        self.assertIn("stderr=subprocess.STDOUT", helper)
        self.assertIn("contains_bytes(", helper)
        self.assertIn("stream_redacted(process.stdout, log_handle, secrets)", helper)
        self.assertIn("redact_file(pending_junit_path, secrets)", helper)
        self.assertIn("Premature end of PHP process", helper)
        self.assertIn('outcome = "CRASHED"', helper)
        self.assertIn("junit_is_complete(pending_junit_path)", helper)
        self.assertIn("publish_no_replace(pending_junit_path, junit_path)", helper)
        self.assertNotIn("write_missing_junit", helper)
        self.assertIn("junit.xml.pending", RUNNER)

    def test_child_environment_is_allowlisted_and_has_no_inherited_extras(self):
        preflight = re.search(
            r"readonly -a PREFLIGHT_ENV=\(\n(.*?)\n\)\n", RUNNER, re.DOTALL
        ).group(1)
        names = set(
            re.findall(
                r"^\s*(?:\"?([A-Z][A-Z0-9_]*)=)",
                preflight + "\n" + extract_child_env(),
                re.MULTILINE,
            )
        )
        names.update(
            {
                "UIM_UNIFIED_QA",
                "UIM_QA_ALLOW_MIGRATIONS",
                "UIM_QA_ALLOW_TESTS",
            }
        )
        self.assertEqual(names | {"DB_PASSWORD", "APP_KEY"}, CHILD_ALLOWLIST)
        self.assertIn("os.execve(command[0], command, environment)", RUNNER)
        self.assertIn('DB_PASSWORD="$phpunit_password" APP_KEY="$app_key"', RUNNER)
        self.assertNotRegex(RUNNER, r'"(?:DB_PASSWORD|APP_KEY)=[^"]*"')

        injected = {
            "UAT_PASSWORD": "uat-no-print-sentinel",
            "BROWSER_DB_PASSWORD": "browser-no-print-sentinel",
            "DATABASE_URL": "network-no-print-sentinel",
            "UNRELATED_PARENT": "parent-no-print-sentinel",
        }
        source = "\n".join(
            (
                "set -euo pipefail",
                "ROOT=/repo",
                "EXPECTED_PORT=3316",
                "EXPECTED_DATABASE=test_uim_qa3316_phpunit",
                "EXPECTED_USERNAME=uim_qa_phpunit",
                "UIM_QA_SERVER_UUID=ce0ac410-ddaf-11f1-b0a3-d6b545af897c",
                "EXPECTED_VERSION=8.0.45",
                "SECRET_DIRECTORY=/tmp/synthetic-qa",
                "RUN_PREFIX=phase10b-broad",
                "CHUNK_SIZE=25",
                "APPROVED_SOURCE_IDENTITY=" + "a" * 64,
                "MIN_AVAILABLE_MB=3072",
                "RUN_HOME=/synthetic/home",
                "APP_CONFIG_CACHE=/tmp/synthetic-cache",
                re.search(r"readonly -a PREFLIGHT_ENV=\(\n.*?\n\)\n", RUNNER, re.DOTALL).group(0),
                f"readonly -a PHPUNIT_ENV=(\n{extract_child_env()}\n)",
                '/usr/bin/env -i "${PHPUNIT_ENV[@]}" /usr/bin/env | /usr/bin/cut -d= -f1',
            )
        )
        result = subprocess.run(
            ["/bin/bash", "-c", source],
            text=True,
            capture_output=True,
            check=False,
            env={"PATH": "/usr/bin:/bin", **injected},
        )
        child_names = set(result.stdout.splitlines())

        self.assertEqual(result.returncode, 0)
        self.assertEqual(child_names, CHILD_ALLOWLIST - {"DB_PASSWORD", "APP_KEY"})
        for value in injected.values():
            self.assertNotIn(value, result.stdout + result.stderr)
        self.assertNotIn("synthetic-password-sentinel", result.stdout + result.stderr)
        self.assertNotIn("synthetic-app-key-sentinel", result.stdout + result.stderr)

    def test_secure_launcher_passes_home_and_secrets_only_through_environment(self):
        launcher = extract_child_launcher()
        secret_password = "synthetic-password-sentinel"
        secret_key = "synthetic-app-key-sentinel"
        entries = [
            "PATH=/usr/bin:/bin",
            "APP_ENV=testing",
            "HOME=/synthetic/home",
            "UIM_QA_EXPECTED_SOURCE_IDENTITY=" + "a" * 64,
            "UIM_QA_PHASE10B_MIN_AVAILABLE_MB=3072",
        ]
        child_code = (
            "import os; "
            "print('credential-present' if os.environ.get('DB_PASSWORD') else 'credential-missing'); "
            "print('key=' + str(bool(os.environ.get('APP_KEY')))); "
            "print('home=' + os.environ.get('HOME', '')); "
            "print('leak=' + str('UNRELATED_PARENT' in os.environ))"
        )
        arguments = [
            "/usr/bin/python3",
            "-I",
            "-c",
            launcher,
            "phpunit",
            *entries,
            "--",
            "/usr/bin/python3",
            "-I",
            "-c",
            child_code,
        ]
        result = subprocess.run(
            arguments,
            text=True,
            capture_output=True,
            check=False,
            env={
                "PATH": "/usr/bin:/bin",
                "DB_PASSWORD": secret_password,
                "APP_KEY": secret_key,
                "UNRELATED_PARENT": "should-not-cross",
            },
        )
        self.assertEqual(result.returncode, 0)
        self.assertEqual(
            result.stdout.splitlines(),
            ["credential-present", "key=True", "home=/synthetic/home", "leak=False"],
        )
        self.assertFalse(any(secret_password in argument for argument in result.args))
        self.assertFalse(any(secret_key in argument for argument in result.args))

    def test_stream_redaction_catches_secrets_split_across_chunks(self):
        helper_path = ROOT / "scripts/qa/phase10b-run-chunks.py"
        spec = importlib.util.spec_from_file_location("phase10b_chunk_helper", helper_path)
        helper = importlib.util.module_from_spec(spec)
        spec.loader.exec_module(helper)

        password = b"synthetic-password-sentinel"
        key = b"synthetic-app-key-sentinel"
        source = b"x" * 65530 + password + b" middle " + key + b" tail"
        with tempfile.TemporaryFile() as destination:
            helper.stream_redacted(io.BytesIO(source), destination, (password, key))
            destination.seek(0)
            captured = destination.read()

        self.assertNotIn(password, captured)
        self.assertNotIn(key, captured)
        self.assertIn(b"[REDACTED]", captured)
        self.assertIn(b"tail", captured)

    def test_unknown_handoff_fields_are_ignored_and_never_emitted(self):
        values = fixture_fields()
        unknown = (
            ("UAT_PASSWORD", "uat-secret-synthetic-sentinel"),
            ("BROWSER_DB_PASSWORD", "browser-secret-synthetic-sentinel"),
            ("UNRELATED_PRIVATE_FIELD", "unknown-secret-synthetic-sentinel"),
        )
        result = self.run_parser(handoff_content(values, unknown))
        emitted_fields = {
            line.split("=", 1)[0] for line in result.stdout.splitlines() if "=" in line
        }

        self.assertEqual(result.returncode, 0)
        self.assertEqual(emitted_fields, HANDOFF_FIELDS)
        for _, value in unknown:
            self.assertNotIn(value, result.stdout + result.stderr)
        self.assertNotIn("UAT_PASSWORD", result.stdout + result.stderr)
        self.assertNotIn("BROWSER_DB_PASSWORD", result.stdout + result.stderr)

    def test_parser_refuses_malformed_or_conflicting_consumed_values_without_printing_them(self):
        values = fixture_fields()
        values["UIM_QA_PHPUNIT_PASSWORD"] = "bad-private-value-synthetic"
        malformed = self.run_parser(handoff_content(values))
        duplicate = self.run_parser(
            handoff_content(fixture_fields(), (("DB_HOST", "198.51.100.4"),))
        )

        self.assertEqual(malformed.returncode, 2)
        self.assertIn("malformed private handoff field UIM_QA_PHPUNIT_PASSWORD", malformed.stderr)
        self.assertNotIn("bad-private-value-synthetic", malformed.stdout + malformed.stderr)
        self.assertEqual(duplicate.returncode, 2)
        self.assertIn("conflicting duplicate private handoff field DB_HOST", duplicate.stderr)
        self.assertNotIn("198.51.100.4", duplicate.stdout + duplicate.stderr)

    def test_runner_has_single_fixed_reset_owner_and_separate_private_outputs(self):
        self.assertEqual(RUNNER.count('"$ROOT/scripts/qa/test-phpunit.sh"'), 1)
        self.assertIn("$RUN_PREFIX-chunk$chunk_label.$extension", RUNNER)
        self.assertIn("%s-chunkNN.{log,junit.xml}", RUNNER)
        self.assertIn("migrate:fresh", (ROOT / "scripts/qa/test-phpunit.sh").read_text())
        self.assertIn("UIM_QA_PHASE10B_CHUNKED=1", RUNNER)
        self.assertIn("phase10b-run-chunks.py", (ROOT / "scripts/qa/test-phpunit.sh").read_text())
        self.assertNotIn("retry", RUNNER.lower())
        self.assertIn('"$EXPECTED_DATABASE"', RUNNER)
        self.assertIn("UIM_QA_EXPECTED_CURRENT_USER", RUNNER)
        self.assertIn("ErrorPagesTest is isolated after an unresolved premature PHP process end", RUNNER)
        self.assertIn("Phase7PerformanceEvidenceTest is isolated because it creates 5000 rows", RUNNER)

    def test_schema_inventory_is_explicitly_account_scoped_in_documentation(self):
        blockers = (ROOT / "docs/REMAINING_BLOCKERS.md").read_text()
        self.assertIn("scoped to the authenticated PHPUnit account", blockers)
        self.assertIn("only visible non-system schema", blockers)
        self.assertIn("subject to MySQL's privilege-filtered schema visibility", blockers)


if __name__ == "__main__":
    unittest.main()
