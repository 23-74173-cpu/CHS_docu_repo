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
        self.assertIn("one approved source identity argument is required", missing.stderr)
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
        self.assertEqual(len(selection), 124)
        self.assertIn("tests/Feature/Phase3BConcurrencyTest.php", actual)
        self.assertIn("tests/Unit/BatchDFunctionalAcceptanceContextTest.php", actual)
        self.assertNotIn("tests/Feature/ErrorPagesTest.php", actual)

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
        self.assertIn("stderr=subprocess.PIPE", RUNNER)
        self.assertIn("if result.stderr:", RUNNER)
        self.assertIn('output += b"\\n[PHPUnit stderr]\\n" + result.stderr', RUNNER)
        self.assertIn("log_file.write(output)", RUNNER)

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
                "APP_KEY",
                "UIM_UNIFIED_QA",
                "UIM_QA_ALLOW_MIGRATIONS",
                "UIM_QA_ALLOW_TESTS",
            }
        )

        self.assertEqual(names, CHILD_ALLOWLIST)
        self.assertIn('/usr/bin/env -i "${PHPUNIT_ENV[@]}"', RUNNER)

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
                "phpunit_password=synthetic-password-value",
                "APP_CONFIG_CACHE=/tmp/synthetic-cache",
                "app_key=synthetic-app-key",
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
        self.assertEqual(child_names, CHILD_ALLOWLIST)
        for value in injected.values():
            self.assertNotIn(value, result.stdout + result.stderr)
        self.assertNotIn("synthetic-password-value", result.stdout + result.stderr)
        self.assertNotIn("synthetic-app-key", result.stdout + result.stderr)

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
        self.assertIn("phase10b-broad-phpunit.log", RUNNER)
        self.assertIn("phase10b-broad-phpunit.junit.xml", RUNNER)
        self.assertIn('[[ ! -e "$PHPUNIT_LOG" && ! -L "$PHPUNIT_LOG" ]]', RUNNER)
        self.assertIn('[[ ! -e "$PHPUNIT_JUNIT" && ! -L "$PHPUNIT_JUNIT" ]]', RUNNER)
        self.assertNotIn("retry", RUNNER.lower())
        self.assertIn('"$EXPECTED_DATABASE"', RUNNER)
        self.assertIn("UIM_QA_EXPECTED_CURRENT_USER", RUNNER)
        self.assertIn("ErrorPagesTest is isolated after an unresolved premature PHP process end", RUNNER)


if __name__ == "__main__":
    unittest.main()
