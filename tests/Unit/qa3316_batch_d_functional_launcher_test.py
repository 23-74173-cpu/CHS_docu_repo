import importlib.util
import json
import os
import tempfile
import unittest
from pathlib import Path


ROOT = Path(__file__).resolve().parents[2]
SPEC = importlib.util.spec_from_file_location(
    "batch_d_launcher", ROOT / "scripts/qa/qa3316-batch-d-functional.py"
)
launcher = importlib.util.module_from_spec(SPEC)
SPEC.loader.exec_module(launcher)


def handoff(**overrides):
    fields = {
        "APP_ENV": "testing",
        "DB_CONNECTION": "mysql",
        "DB_HOST": "127.0.0.1",
        "DB_PORT": "3316",
        "UIM_QA_VOLUME": "uim-mysql-qa-3316-20261111-data",
        "UIM_QA_NETWORK": "uim-mysql-qa-3316-20261111-net",
        "UIM_QA_CONTAINER": "uim-mysql-qa-3316-20261111",
        "UIM_QA_PORT": "3316",
        "UIM_QA_EXPECTED_PORT": "3316",
        "UIM_QA_SERVER_UUID": "ce0ac410-ddaf-11f1-b0a3-d6b545af897c",
        "UIM_QA_MYSQL_VERSION": "8.0.45",
        "UIM_QA_IMAGE": "mysql:8.0.45@sha256:" + "a" * 64,
        "UIM_QA_PHPUNIT_DB": "test_uim_qa3316_phpunit",
        "UIM_QA_BROWSER_DB": "test_uim_qa3316_browser",
        "UIM_QA_BROWSER_WRITE_DB": "test_uim_qa3316_browser_write",
        "UIM_QA_PHPUNIT_USERNAME": "uim_qa_phpunit",
        "UIM_QA_BROWSER_USERNAME": "uim_qa_browser",
        "UIM_QA_BROWSER_WRITE_USERNAME": "uim_qa_browser_write",
        "UIM_QA_PHPUNIT_PASSWORD": "synthetic-not-a-secret",
        "UIM_QA_BROWSER_PASSWORD": "synthetic-browser-password",
        "UIM_QA_BROWSER_WRITE_PASSWORD": "synthetic-browser-write-password",
        "UAT_PASSWORD": "synthetic-uat-password",
        "UIM_QA_SEED_PASSWORD": "synthetic-seed-password",
    }
    fields.update(overrides)
    return "".join(f"{key}={value}\n" for key, value in fields.items()).encode()


class BatchDFunctionalLauncherTest(unittest.TestCase):
    def test_git_status_parser_preserves_leading_space_for_dotenv(self):
        self.assertEqual(launcher.status_paths(" M .env.example\n"), {".env.example"})

    def test_h0_candidate_pins_only_the_approved_preflight_revision(self):
        self.assertEqual(set(launcher.H0_PREFLIGHT_SHA256), {
            "scripts/qa/preflight.sh",
            "scripts/qa/test-phpunit.sh",
        })
        self.assertEqual(launcher.H0_PREFLIGHT_SHA256["scripts/qa/preflight.sh"], "cd99e658bbdc6d91058cb62c3b4158ed22838683a3f569e546600be271c07d7d")
        self.assertEqual(launcher.H0_PREFLIGHT_SHA256["scripts/qa/test-phpunit.sh"], "47caf0e6368c01e89f4f8543a64896601048a91c61791c2bf2a35b7b19737366")

    def test_owner_approval_creates_first_record_without_requiring_a_prior_record(self):
        with tempfile.TemporaryDirectory() as parent:
            directory = Path(parent) / "private"
            directory.mkdir(mode=0o700)
            os.chmod(directory, 0o700)

            launcher.store_approval(directory, "a" * 64, "APPROVE CHS BATCH D FUNCTIONAL QA LAUNCHER")

            approval = json.loads(launcher.read_private_file(directory, launcher.APPROVAL))
            self.assertEqual(approval["source_sha256"], "a" * 64)
            self.assertEqual(os.stat(directory / launcher.APPROVAL).st_mode & 0o777, 0o600)
            with self.assertRaisesRegex(launcher.Refusal, "approval record already exists"):
                launcher.store_approval(directory, "a" * 64, "APPROVE CHS BATCH D FUNCTIONAL QA LAUNCHER")

    def test_owner_approval_refuses_wrong_confirmation_without_creating_record(self):
        with tempfile.TemporaryDirectory() as parent:
            directory = Path(parent) / "private"
            directory.mkdir(mode=0o700)
            os.chmod(directory, 0o700)

            with self.assertRaisesRegex(launcher.Refusal, "confirmation did not match"):
                launcher.store_approval(directory, "a" * 64, "no")

            self.assertFalse((directory / launcher.APPROVAL).exists())

    def test_accepts_only_the_fixed_phpunit_handoff_identity(self):
        fields = launcher.parse_handoff(handoff())
        self.assertEqual(fields["UIM_QA_PHPUNIT_USERNAME"], "uim_qa_phpunit")

    def test_rejects_other_port_schema_and_container(self):
        for change in (
            {"UIM_QA_PORT": "3306"},
            {"UIM_QA_PHPUNIT_DB": "chs_uim_test"},
            {"UIM_QA_CONTAINER": "other-container"},
        ):
            with self.subTest(change=change), self.assertRaises(launcher.Refusal):
                launcher.parse_handoff(handoff(**change))

    def test_rejects_duplicate_handoff_keys(self):
        with self.assertRaises(launcher.Refusal):
            launcher.parse_handoff(handoff() + b"UIM_QA_PORT=3316\n")

    def test_accepts_provisioner_format_with_crlf_and_utf8_bom(self):
        raw = b"\xef\xbb\xbf" + handoff().replace(b"\n", b"\r\n")
        fields = launcher.parse_handoff(raw)
        self.assertEqual(fields["UIM_QA_CONTAINER"], "uim-mysql-qa-3316-20261111")

    def test_accepts_shell_export_assignment_lines_without_evaluating_them(self):
        raw = b"\n".join(b"export " + line for line in handoff().splitlines())
        fields = launcher.parse_handoff(raw)
        self.assertEqual(fields["UIM_QA_PHPUNIT_DB"], "test_uim_qa3316_phpunit")

    def test_reports_malformed_assignment_line_without_echoing_value(self):
        raw = handoff() + b"NOT AN ASSIGNMENT\n"
        with self.assertRaisesRegex(launcher.Refusal, r"line 24: invalid assignment") as error:
            launcher.parse_handoff(raw)
        self.assertNotIn(b"synthetic-not-a-secret", str(error.exception).encode())

    def test_reports_duplicate_line_without_echoing_value(self):
        raw = handoff() + b"UIM_QA_PORT=private-value\n"
        with self.assertRaisesRegex(launcher.Refusal, r"line 24: duplicate key") as error:
            launcher.parse_handoff(raw)
        self.assertNotIn("private-value", str(error.exception))

    def test_reports_invalid_utf8_and_nul_by_line_without_echoing_bytes(self):
        with self.assertRaisesRegex(launcher.Refusal, r"line 3: invalid UTF-8"):
            launcher.parse_handoff(handoff().replace(b"DB_HOST=127.0.0.1", b"DB_HOST=\xff"))
        with self.assertRaisesRegex(launcher.Refusal, r"line 3: NUL byte"):
            launcher.parse_handoff(handoff().replace(b"DB_HOST=127.0.0.1", b"DB_HOST=\0"))


if __name__ == "__main__":
    unittest.main()
