"""Phase 8.10 E2 offline dispatch tests for the Batch D owner helper.

No MySQL, Docker, PHPUnit, root shell, real custody tree or runner is touched. A fake
process runner records the exact argv/user/environment/pass_fds the helper would dispatch,
and the filesystem is a private temporary directory owned by the test user.
"""
import importlib.util
import json
import os
from pathlib import Path
import shutil
import stat
import sys
import tempfile
import unittest
from unittest import mock

sys.dont_write_bytecode = True
ROOT = Path(__file__).resolve().parents[2]
SOURCE = ROOT / "scripts/qa/qa3316-batch-d-owner-helper.py"


class FakeRunner:
    def __init__(self, responder=None):
        self.calls = []
        self.responder = responder or (lambda call: call.completed())

    def run(self, argv, *, user=None, env=None, input=None, pass_fds=(), timeout=120):
        call = Call(tuple(argv), user, dict(env or {}), input, tuple(pass_fds), timeout)
        self.calls.append(call)
        return self.responder(call)


class Call:
    def __init__(self, argv, user, env, input, pass_fds, timeout):
        self.argv = argv
        self.user = user
        self.env = env
        self.input = input
        self.pass_fds = pass_fds
        self.timeout = timeout

    def joined(self):
        return " ".join(self.argv)

    def completed(self, code=0, stdout="{}", stderr=""):
        from types import SimpleNamespace
        return SimpleNamespace(argv=self.argv, returncode=code, stdout=stdout, stderr=stderr)


class BatchDOwnerHelperTest(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        if not SOURCE.is_file():
            raise AssertionError("Batch D owner helper is missing")
        spec = importlib.util.spec_from_file_location("qa3316_batch_d_owner_helper", SOURCE)
        cls.helper = importlib.util.module_from_spec(spec)
        sys.modules[spec.name] = cls.helper
        spec.loader.exec_module(cls.helper)

    def setUp(self):
        self.root = tempfile.mkdtemp(prefix="bd-helper-test-")
        base = os.path.join(self.root, "custody")
        os.mkdir(base, 0o700)
        self.private = os.path.join(base, "private")
        os.mkdir(self.private, 0o700)
        self.approvals = os.path.join(self.private, "approvals")
        os.mkdir(self.approvals, 0o700)
        self.inbox = os.path.join(self.private, "witness-inbox")
        os.mkdir(self.inbox, 0o700)
        self.executions = os.path.join(self.private, "executions")
        os.mkdir(self.executions, 0o700)
        self.private_tmp = os.path.join(self.private, "tmp")
        os.mkdir(self.private_tmp, 0o700)
        self.heads = os.path.join(base, "heads")
        os.mkdir(self.heads, 0o755)
        self.digests = os.path.join(base, "digests")
        os.mkdir(self.digests, 0o700)
        self.evidence = os.path.join(base, "evidence")
        os.mkdir(self.evidence, 0o700)
        self.state = os.path.join(self.root, "state")
        os.mkdir(self.state, 0o700)
        self.runtime = os.path.join(self.root, "runtime")
        os.mkdir(self.runtime, 0o700)
        self.config = self.helper.Config(
            root=str(ROOT), base=base, head_dir=self.heads, digest_dir=self.digests,
            witness_evidence=self.evidence, private=self.private, approvals=self.approvals,
            inbox_root=self.inbox, executions=self.executions, state_dir=self.state,
            runtime_root=self.runtime, container="uim-mysql-qa-3316-20261111",
            image="mysql:8.0.45@sha256:" + "a" * 64,
            runner=self.helper.Identity("runner", os.getuid(), os.getgid()),
            owner=self.helper.Identity("owner", os.getuid(), os.getgid()),
        )
        self.outputs = []
        self.helper_instance = self.helper.Helper(self.config, runner=FakeRunner(),
                                                  out=self.outputs.append, err=self.outputs.append)

    def tearDown(self):
        shutil.rmtree(self.root, ignore_errors=True)

    def test_parse_arguments_and_case_ranges(self):
        command, options, apply = self.helper.parse_arguments(
            ["pilot", "--cases=1-3", "--authorization=E2-PILOT-01-03", "--apply"])
        self.assertEqual(command, "pilot")
        self.assertEqual(options, {"cases": "1-3", "authorization": "E2-PILOT-01-03"})
        self.assertTrue(apply)
        self.assertEqual(self.helper.parse_cases("1-3"), (1, 3))
        self.assertEqual(self.helper.parse_cases("5"), (5, 5))
        for arguments in (["pilot", "--cases=1-3", "--cases=2-4"], ["pilot", "--cases="],
                          ["pilot", "--unknown"], ["pilot", "bare"]):
            with self.assertRaises(self.helper.HelperError):
                self.helper.parse_arguments(arguments)
        with self.assertRaises(self.helper.HelperError):
            self.helper.parse_cases("a-b")

    def test_mint_token_has_a_one_hour_owner_window(self):
        token = self.helper_instance.mint_token(
            "TRANSITION", "created", 1, 0, self.helper_instance.schema(1, 0),
            "11111111-1111-4111-8111-111111111111", "a" * 64, "E2-TEST-1")["token"]
        issued = self.helper.parse_utc(token["issued_at"])
        expires = self.helper.parse_utc(token["expires_at"])
        self.assertEqual(expires - issued, 3600)
        self.assertEqual(token["owner_uid"], os.getuid())
        self.assertEqual(token["kind"], "TRANSITION")
        self.assertEqual(token["transition"], "created")
        self.assertRegex(token["approval_id"], r"^[a-zA-Z0-9_-]{8,80}$")

    def test_subprocess_runner_separates_owner_and_runner(self):
        captured = {}

        def fake_run(command, **kwargs):
            captured["command"] = command
            captured["kwargs"] = kwargs
            return mock.Mock(returncode=0, stdout="ok", stderr="")

        runner = self.helper.SubprocessRunner(str(ROOT))
        identity = self.helper.Identity("runner", 1234, 5678)
        with mock.patch("subprocess.run", side_effect=fake_run):
            completed = runner.run(["php", "-v"], user=identity, env={"X": "1"}, pass_fds=(3,))
        self.assertEqual(completed.returncode, 0)
        self.assertEqual(captured["command"][0], "/usr/bin/setpriv")
        self.assertIn("--reuid=1234", captured["command"])
        self.assertIn("--regid=5678", captured["command"])
        self.assertIn("--no-new-privs", captured["command"])
        self.assertEqual(captured["command"][-2:], ["php", "-v"])
        self.assertEqual(captured["kwargs"]["env"], {"PATH": "/usr/bin:/bin", "LANG": "C.UTF-8",
                                                     "LC_ALL": "C.UTF-8", "X": "1"})
        self.assertEqual(captured["kwargs"]["pass_fds"], (3,))

    def test_owner_cli_runs_as_owner_and_state_cli_as_runner(self):
        owner_calls = []
        state_calls = []
        owner = self.helper.Identity("owner", os.getuid(), os.getgid())
        runner = self.helper.Identity("runner", os.getuid(), os.getgid())

        def responder(call):
            if "qa3316-batch-d-state-cli.php" in call.joined():
                state_calls.append(call)
                return call.completed(stdout=json.dumps({"head": "a" * 32 + ":1:" + "b" * 64}))
            owner_calls.append(call)
            return call.completed(stdout="a" * 64)

        helper = self.helper.Helper(self.config, runner=FakeRunner(responder),
                                    out=self.outputs.append, err=self.outputs.append)
        helper.owner_cli(["--command=fingerprint"])
        self.assertEqual(len(owner_calls), 1)
        self.assertIsNone(owner_calls[0].user)
        self.assertIn("qa3316-batch-d-owner-cli.php", owner_calls[0].joined())
        self.assertEqual(owner_calls[0].env["UIM_QA_BATCHD_HEAD_OWNER_UID"], str(owner.uid))
        self.assertEqual(owner_calls[0].env["UIM_QA_BATCHD_RUNNER_UID"], str(runner.uid))

        minted = helper.mint_token("TRANSITION", "created", 1, 0, helper.schema(1, 0),
                                   "11111111-1111-4111-8111-111111111111", "a" * 64, "E2-TEST-1")
        with helper.token_fd(minted["path"]) as fd:
            helper.state_cli([f"--action=advance", f"--token-fd={fd}"], fd)
        self.assertEqual(len(state_calls), 1)
        self.assertEqual(state_calls[0].user.name, "runner")
        self.assertIn("qa3316-batch-d-state-cli.php", state_calls[0].joined())
        self.assertEqual(len(state_calls[0].pass_fds), 1)
        self.assertGreaterEqual(state_calls[0].pass_fds[0], 3)
        self.assertEqual(state_calls[0].env["UIM_QA_BATCHD_OWNER_UID"], str(owner.uid))

    def test_append_and_witness_commands_run_as_owner(self):
        calls = []

        def responder(call):
            calls.append(call)
            if "qa3316-batch-d-head-append.php" in call.joined():
                return call.completed(stdout=json.dumps({"line_digest": "c" * 64,
                                                         "head": "a" * 32 + ":1:" + "b" * 64, "sequence": 0}))
            return call.completed(stdout="{}")

        helper = self.helper.Helper(self.config, runner=FakeRunner(responder),
                                    out=self.outputs.append, err=self.outputs.append)
        minted = helper.mint_token("TRANSITION", "created", 1, 0, helper.schema(1, 0),
                                   "11111111-1111-4111-8111-111111111111", "a" * 64, "E2-TEST-1")
        with helper.token_fd(minted["path"]) as fd:
            helper.append_cli([f"--token-fd={fd}"], fd)
        self.assertIn("qa3316-batch-d-head-append.php", calls[-1].joined())
        self.assertEqual(calls[-1].user.name, "owner")

    def test_accept_source_requires_the_measured_fingerprint(self):
        helper = self.helper.Helper(self.config, runner=FakeRunner(
            lambda call: call.completed(stdout="a" * 64)), out=self.outputs.append,
            err=self.outputs.append)
        helper.accept_source("a" * 64, "E2-TEST-1", False)
        self.assertIn("DRY accept-source", self.outputs[-1])
        with self.assertRaises(self.helper.HelperError):
            helper.accept_source("b" * 64, "E2-TEST-1", False)
        self.assertFalse(os.path.exists(self.config.accepted_sources))

    def test_baseline_failure_stops_before_owner_validation(self):
        calls = []

        def responder(call):
            calls.append(call)
            return call.completed(code=2, stdout="", stderr="baseline refused")

        helper = self.helper.Helper(self.config, runner=FakeRunner(responder),
                                    out=self.outputs.append, err=self.outputs.append)
        with self.assertRaises(self.helper.HelperError):
            helper.run_baseline(1, 0, self.runtime, "a" * 64,
                                "11111111-1111-4111-8111-111111111111", "E2-TEST-1", "b" * 64)
        self.assertEqual(len(calls), 1)
        self.assertIn("qa3316-batch-d-bootstrap.php", calls[0].joined())
        self.assertNotIn("validate-baseline", " ".join(call.joined() for call in calls))

    def test_case_flow_stops_after_a_failed_grant_without_later_transitions(self):
        calls = []

        def responder(call):
            calls.append(call)
            joined = call.joined()
            if "qa3316-batch-d-state-cli.php" in joined:
                return call.completed(stdout=json.dumps({"head": "a" * 32 + ":1:" + "b" * 64}))
            if "qa3316-batch-d-head-append.php" in joined:
                return call.completed(stdout=json.dumps({"line_digest": "c" * 64,
                                                         "head": "a" * 32 + ":1:" + "b" * 64, "sequence": 0}))
            if "qa3316-batch-d-owner-cli.php" in joined and "--command=sql" in joined:
                return call.completed(stdout="SELECT 1;")
            return call.completed(stdout="{}")

        helper = self.helper.Helper(self.config, runner=FakeRunner(responder),
                                    out=self.outputs.append, err=self.outputs.append)
        helper.schema_exists = lambda schema: False
        helper.create_runtime = lambda case, attempt: self.runtime
        helper.grants = lambda account: ["GRANT USAGE ON *.* TO `x`@`%`"]
        helper.admin_sql = mock.Mock(side_effect=self.helper.HelperError("grant refused"))
        with self.assertRaises(self.helper.HelperError):
            helper.case_flow(1, "E2-TEST-1", {"UIM_QA_PHPUNIT_USERNAME": "uim_qa3316_batchd",
                                             "UIM_QA_PHPUNIT_PASSWORD": "b" * 64},
                             {"UIM_QA_WITNESS_USERNAME": "uim_qa3316_batchd_ro",
                              "UIM_QA_WITNESS_PASSWORD": "c" * 64},
                             "a" * 64, "a" * 32 + ":0:" + "b" * 64, 0, self.helper.GENESIS, "",
                             "run-1")
        joined = " ".join(call.joined() for call in calls)
        self.assertIn("--action=begin", joined)
        self.assertIn("qa3316-batch-d-head-append.php", joined)
        self.assertNotIn("--transition=granted", joined)
        self.assertNotIn("validate-runner-granted", joined)
        self.assertNotIn("qa3316-batch-d-bootstrap.php", joined)

    def test_subprocess_runner_accepts_bytes_input_in_text_mode(self):
        runner = self.helper.SubprocessRunner(str(ROOT))
        completed = runner.run(["/bin/cat"], input=b"SELECT 1;\n")
        self.assertEqual(completed.returncode, 0)
        self.assertEqual(completed.stdout, "SELECT 1;\n")

    def test_state_init_writes_the_owner_head_after_the_runner_initialize(self):
        head = "a" * 32 + ":0:" + "b" * 64
        calls = []

        def responder(call):
            calls.append(call)
            if "qa3316-batch-d-state-cli.php" in call.joined():
                return call.completed(stdout=json.dumps({"head": head, "generation": 0}))
            return call.completed(stdout="{}")

        helper = self.helper.Helper(self.config, runner=FakeRunner(responder),
                                    out=self.outputs.append, err=self.outputs.append)
        helper.preflight = lambda *, require_ledger: ({}, {}, "a" * 64, False)
        helper.init_state("E2-TEST-1", True)
        record = json.loads(Path(self.config.state_head).read_text())
        self.assertEqual(record["ledger_head"], head)
        self.assertEqual(record["generation"], 0)
        self.assertEqual(record["authorization"], "E2-TEST-1")
        self.assertEqual(len(calls), 1)
        self.assertIn("--action=initialize", calls[0].joined())
        self.assertIn("--token-fd=", calls[0].joined())
        self.assertEqual(calls[0].user.name, "runner")

    def test_unexpected_error_detail_is_single_line_and_bounded(self):
        detail = self.helper.safe_exception_detail(AttributeError("'bytes' object has no attribute 'encode'\nnext"))
        self.assertIn("AttributeError", detail)
        self.assertNotIn("\n", detail)
        self.assertLessEqual(len(detail), 240)

    def test_admin_sql_requests_raw_mysql_output(self):
        calls = []

        def responder(call):
            calls.append(call)
            return call.completed(stdout="GRANT SELECT ON `test\\_uim\\_qa3316\\_batchd\\_c01`.*")

        helper = self.helper.Helper(self.config, runner=FakeRunner(responder),
                                    out=self.outputs.append, err=self.outputs.append)
        output = helper.admin_sql("SHOW GRANTS FOR 'uim_qa3316_batchd'@'%';")
        self.assertIn("\\_", output)
        self.assertIn("-N -B -r", calls[0].joined())
        self.assertEqual(calls[0].input, b"SHOW GRANTS FOR 'uim_qa3316_batchd'@'%';")

    def test_state_inspect_runs_as_runner_without_a_token(self):
        head = "a" * 32 + ":1:" + "b" * 64
        calls = []

        def responder(call):
            calls.append(call)
            return call.completed(stdout=json.dumps({"head": head, "entries": [], "active": None}))

        helper = self.helper.Helper(self.config, runner=FakeRunner(responder),
                                    out=self.outputs.append, err=self.outputs.append)
        self.assertEqual(helper.state_inspect(head)["head"], head)
        self.assertIn("--action=inspect", calls[0].joined())
        self.assertEqual(calls[0].user.name, "runner")
        self.assertEqual(calls[0].pass_fds, ())

    def test_recover_case_closes_a_created_case_without_retrying_it(self):
        ledger_id = "a" * 32
        tail = {"format": "uim-qa3316-batchd-head-v1", "ledger_id": ledger_id, "sequence": 0,
                "previous": self.helper.GENESIS, "head": ledger_id + ":1:" + "b" * 64, "from": "",
                "run_uuid": "11111111-1111-4111-8111-111111111111",
                "approval_id": "BD-TRANSITION-C01a0-20261119T115205Z-c5c024f3",
                "approved_at": "2026-11-19T11:52:05Z", "line_digest": "c" * 64}
        ledger = {"head": tail["head"], "entries": [{"schema": self.helper_instance.schema(1, 0), "state": "created"}],
                  "active": {"schema": self.helper_instance.schema(1, 0), "run_uuid": tail["run_uuid"]}}
        calls = []
        append_count = 0

        def responder(call):
            nonlocal append_count
            calls.append(call)
            joined = call.joined()
            if "qa3316-batch-d-state-cli.php" in joined:
                if "--action=recover" in joined:
                    return call.completed(stdout=json.dumps({"head": ledger_id + ":2:" + "d" * 64}))
                if "--action=advance" in joined:
                    return call.completed(stdout=json.dumps({"head": ledger_id + ":3:" + "e" * 64}))
            if "qa3316-batch-d-head-append.php" in joined:
                append_count += 1
                return call.completed(stdout=json.dumps({"sequence": append_count,
                                                         "line_digest": ("d" if append_count == 1 else "e") * 64,
                                                         "head": ledger_id + f":{append_count + 1}:" + ("d" if append_count == 1 else "e") * 64}))
            if "qa3316-batch-d-owner-cli.php" in joined and "--kind=revoke" in joined:
                return call.completed(stdout="REVOKE_RUNNER;")
            if "qa3316-batch-d-owner-cli.php" in joined and "--kind=witness-revoke" in joined:
                return call.completed(stdout="REVOKE_WITNESS;")
            return call.completed(stdout="{}")

        helper = self.helper.Helper(self.config, runner=FakeRunner(responder),
                                    out=self.outputs.append, err=self.outputs.append)
        helper.require_root = lambda: None
        helper.recovery_preflight = lambda case, attempt, runtime, inbox: ({}, {}, "a" * 64, tail, ledger)
        helper.admin_sql = mock.Mock()
        helper.grants = lambda account: ["GRANT USAGE ON *.* TO `x`@`%`"]
        revoked_checks = {"runner": 0, "witness": 0}

        def validate(command, grants, case=None, attempt=None):
            if command == "validate-runner-revoked":
                revoked_checks["runner"] += 1
                if revoked_checks["runner"] == 1:
                    raise self.helper.HelperError("granted")
            if command == "validate-witness-observer":
                revoked_checks["witness"] += 1
                if revoked_checks["witness"] == 1:
                    raise self.helper.HelperError("granted")

        helper.validate_grants = validate
        helper.recover_case(1, 0, "E2-RECOVERY-C01-20261119-01", "/tmp/opencode/runtime", "/var/lib/uim-qa/private/inbox",
                            True)
        state_calls = [call for call in calls if "qa3316-batch-d-state-cli.php" in call.joined()]
        append_calls = [call for call in calls if "qa3316-batch-d-head-append.php" in call.joined()]
        self.assertEqual(len(state_calls), 2)
        self.assertIn("--action=recover", state_calls[0].joined())
        self.assertIn(f"--expected-head={tail['head']}", state_calls[0].joined())
        self.assertIn("--action=advance", state_calls[1].joined())
        self.assertIn("--transition=failed-revoked", state_calls[1].joined())
        self.assertIn("--grants-stdin=1", state_calls[1].joined())
        self.assertEqual(len(append_calls), 2)
        self.assertIn("--transition=failed", append_calls[0].joined())
        self.assertIn("--transition=failed-revoked", append_calls[1].joined())
        self.assertIn(f"--from={tail['head']}", append_calls[0].joined())
        self.assertIn("--sequence=1", append_calls[0].joined())
        self.assertIn("--sequence=2", append_calls[1].joined())
        self.assertEqual([call.args[0] for call in helper.admin_sql.call_args_list], ["REVOKE_RUNNER;", "REVOKE_WITNESS;"])
        self.assertIn("recovery=closed", self.outputs[-1])
        self.assertNotIn("qa3316-batch-d-bootstrap.php", " ".join(call.joined() for call in calls))
        self.assertNotIn("test-batch-d.sh", " ".join(call.joined() for call in calls))

    def test_recover_case_resumes_after_the_first_journal_append(self):
        ledger_id = "a" * 32
        run_uuid = "11111111-1111-4111-8111-111111111111"
        tail = {"format": "uim-qa3316-batchd-head-v1", "ledger_id": ledger_id, "sequence": 1,
                "previous": "b" * 64, "head": ledger_id + ":2:" + "c" * 64, "from": "",
                "run_uuid": run_uuid, "approval_id": "BD-TRANSITION-C01a0-20261119T115205Z-c5c024f3",
                "approved_at": "2026-11-19T11:52:05Z", "line_digest": "d" * 64}
        schema = self.helper_instance.schema(1, 0)
        ledger = {"head": tail["head"], "entries": [{"schema": schema, "state": "failed"}],
                  "active": {"schema": schema, "run_uuid": run_uuid}}
        calls = []

        def responder(call):
            calls.append(call)
            joined = call.joined()
            if "qa3316-batch-d-state-cli.php" in joined:
                if "--action=recover" in joined:
                    raise AssertionError("a failed case must not be recovered twice")
                if "--action=advance" in joined:
                    return call.completed(stdout=json.dumps({"head": ledger_id + ":3:" + "e" * 64}))
            if "qa3316-batch-d-head-append.php" in joined:
                return call.completed(stdout=json.dumps({"sequence": 2, "line_digest": "f" * 64,
                                                         "head": ledger_id + ":3:" + "e" * 64}))
            return call.completed(stdout="{}")

        helper = self.helper.Helper(self.config, runner=FakeRunner(responder),
                                    out=self.outputs.append, err=self.outputs.append)
        helper.require_root = lambda: None
        helper.recovery_preflight = lambda case, attempt, runtime, inbox: ({}, {}, "a" * 64, tail, ledger)
        helper.grants = lambda account: (["GRANT USAGE ON *.* TO `x`@`%`"] if account == self.helper.RUNNER
                                         else ["GRANT PROCESS ON *.* TO `x`@`%`"])
        helper.validate_grants = mock.Mock()
        helper.admin_sql = mock.Mock()
        helper.recover_case(1, 0, "E2-RECOVERY-C01-20261119-01", "/tmp/opencode/runtime",
                            "/var/lib/uim-qa/private/inbox", True)
        state_calls = [call for call in calls if "qa3316-batch-d-state-cli.php" in call.joined()]
        append_calls = [call for call in calls if "qa3316-batch-d-head-append.php" in call.joined()]
        self.assertEqual(len(state_calls), 1)
        self.assertIn("--action=advance", state_calls[0].joined())
        self.assertIn("--transition=failed-revoked", state_calls[0].joined())
        self.assertEqual(len(append_calls), 1)
        self.assertIn("--transition=failed-revoked", append_calls[0].joined())
        self.assertIn("--sequence=2", append_calls[0].joined())
        self.assertIn(f"--from={tail['head']}", append_calls[0].joined())
        self.assertIn(f"--previous={tail['line_digest']}", append_calls[0].joined())
        helper.admin_sql.assert_not_called()
        helper.validate_grants.assert_any_call("validate-runner-revoked", ["GRANT USAGE ON *.* TO `x`@`%`"], 1, 0)
        helper.validate_grants.assert_any_call("validate-witness-observer", ["GRANT PROCESS ON *.* TO `x`@`%`"], 1, 0)
        self.assertIn("recovery=closed", self.outputs[-1])
        self.assertNotIn("qa3316-batch-d-bootstrap.php", " ".join(call.joined() for call in calls))

    def test_pilot_resumes_from_the_journal_tail_and_refuses_an_active_case(self):
        ledger_id = "a" * 32
        state_head = ledger_id + ":0:" + "b" * 64
        tail = {"ledger_id": ledger_id, "sequence": 0, "head": ledger_id + ":1:" + "c" * 64,
                "line_digest": "d" * 64, "run_uuid": "11111111-1111-4111-8111-111111111111"}
        schema = self.helper_instance.schema(1, 0)
        ledger = {"head": tail["head"], "entries": [{"schema": schema, "state": "revoked"}], "active": None}
        helper = self.helper.Helper(self.config, runner=FakeRunner(), out=self.outputs.append, err=self.outputs.append)
        helper.require_root = lambda: None
        helper.read_private_json = lambda *args, **kwargs: {"ledger_head": state_head}
        helper.journal_tail = lambda: tail
        helper.state_inspect = lambda head: ledger
        helper.preflight = mock.Mock(return_value=({}, {}, "a" * 64, True))
        helper.case_flow = mock.Mock(return_value=(tail["head"], 1, tail["line_digest"], tail["head"], 0))
        helper.pilot(2, 2, "E2-RESUME", True)
        self.assertEqual(helper.case_flow.call_args.args[5], tail["head"])
        helper.preflight.assert_called_once_with(require_ledger=True, resume=True, expected_schemas=[schema])

        active = {"head": tail["head"], "entries": [{"schema": schema, "state": "created"}],
                  "active": {"schema": schema, "run_uuid": tail["run_uuid"]}}
        helper.state_inspect = lambda head: active
        helper.preflight.reset_mock()
        with self.assertRaises(self.helper.HelperError):
            helper.pilot(1, 1, "E2-RESUME", True)
        helper.preflight.assert_not_called()

    def test_private_witness_handoff_is_owner_only_and_never_printed(self):
        helper = self.helper.Helper(self.config, runner=FakeRunner(),
                                    out=self.outputs.append, err=self.outputs.append)
        path = helper.write_inbox_handoff(
            self.inbox, 1, 0, helper.schema(1, 0), "11111111-1111-4111-8111-111111111111",
            "a" * 64, "BD-WITNESS-C01a0-20261119T000000Z-abcdef12", "2026-11-19T01:00:00Z",
            {"UIM_QA_PHPUNIT_USERNAME": "uim_qa3316_batchd", "UIM_QA_PHPUNIT_PASSWORD": "b" * 64},
            {"UIM_QA_WITNESS_USERNAME": "uim_qa3316_batchd_ro", "UIM_QA_WITNESS_PASSWORD": "c" * 64},
            False)
        info = os.lstat(path)
        self.assertEqual(stat.S_IMODE(info.st_mode), 0o600)
        self.assertEqual(info.st_uid, os.getuid())
        self.assertEqual(info.st_nlink, 1)
        document = json.loads(Path(path).read_text())
        self.assertEqual(document["witness_password"], "c" * 64)
        self.assertNotIn("c" * 64, "\n".join(self.outputs))
        self.assertNotIn("b" * 64, "\n".join(self.outputs))


if __name__ == "__main__":
    unittest.main()
