"""H5 MariaDB offline unit tests for the current h5-mariadb.py security contracts.

Covers the prioritized negative test categories:
- Forged, expired, replayed and mismatched approvals (consume)
- Wrong MariaDB account, version and grants (database_preflight)
- Image/platform and Docker executable substitution (running_identity, docker_identity)
- Wrong migration account (database_preflight phase validation)
- Partial provisioning and ambiguous recovery (journal_step, step_state, evidence_summary)
- Misleading evidence finalization (evidence_summary)

Authorization boundary tests use real ephemeral Ed25519 keys and synthetic receipts.
Docker/MySQL observations are mocked; no live infrastructure is required.
"""

import hashlib
import copy
import io
import importlib.util
import os
import stat
import tempfile
import unittest
from pathlib import Path
from unittest.mock import MagicMock, patch

ROOT = Path(__file__).resolve().parents[2]
SPEC = importlib.util.spec_from_file_location("h5_mariadb", ROOT / "scripts/qa/h5-mariadb.py")
MODULE = importlib.util.module_from_spec(SPEC)
assert SPEC.loader is not None
SPEC.loader.exec_module(MODULE)

from cryptography.exceptions import InvalidSignature
from cryptography.hazmat.primitives.asymmetric.ed25519 import Ed25519PrivateKey


class H5AuthorizationTest(unittest.TestCase):
    """Real signatures, synthetic time/source/target, no operational adapter."""

    def setUp(self):
        self.directory = tempfile.TemporaryDirectory(prefix="h5-auth-", dir="/tmp/opencode")
        self.addCleanup(self.directory.cleanup)
        self.path = Path(self.directory.name)
        self.fd = os.open(self.path, os.O_RDONLY | os.O_DIRECTORY)
        self.addCleanup(os.close, self.fd)
        self.issuer = Ed25519PrivateKey.generate()
        self.key = self.issuer.public_key()
        self.claims = dict(nonce="a" * 32, revision="a" * 40,
                           target=copy.deepcopy(MODULE.TARGET), scope="create", start=1000, end=2000)

    def sign(self, claims, issuer=None, prefix=b"UIM/H5/v1\0"):
        return (issuer or self.issuer).sign(prefix + MODULE.encoded(claims))

    def consume(self, claims=..., **overrides):
        claims = self.claims if claims is ... else claims
        args = dict(public_key=self.key, claims=claims, signature=self.sign(claims),
                    revision="a" * 40, scope=claims.get("scope", "create") if isinstance(claims, dict) else "create",
                    now=1500, dirfd=self.fd)
        args.update(overrides)
        return MODULE.consume(**args)

    def reject(self, reason, claims=..., **overrides):
        with self.assertRaisesRegex(MODULE.Refused, reason):
            self.consume(claims, **overrides)
        self.assertEqual(list(self.path.iterdir()), [])

    def test_all_valid_operation_scopes(self):
        for index, scope in enumerate(("create", "initialize", "migrate", ["test", *MODULE.TESTS], "finalize")):
            with self.subTest(scope=scope):
                claims = dict(self.claims, scope=scope, nonce=f"{index:032x}")
                self.consume(claims)
                receipt = self.path / ("used-" + claims["nonce"])
                self.assertEqual(receipt.read_text(), hashlib.sha256(MODULE.encoded(claims)).hexdigest() + "\n")
                self.assertEqual(stat.S_IMODE(receipt.stat().st_mode), 0o600)

    def test_invalid_scopes_and_nonexact_test_selections(self):
        for scope in ("test", "delete", "status", "CREATE", ["create"], [], None,
                      ["test"], ["test", *MODULE.TESTS[:-1]],
                      ["test", *reversed(MODULE.TESTS)], ["test", *MODULE.TESTS, "extra"]):
            with self.subTest(scope=scope):
                self.reject("scope", dict(self.claims, scope=scope))

    def test_operation_scope_mismatch(self):
        self.reject("scope", scope="initialize")

    def test_every_target_component_is_bound(self):
        for index in range(len(MODULE.TARGET)):
            claims = copy.deepcopy(self.claims)
            claims["target"][index] += "-wrong"
            with self.subTest(component=index):
                self.reject("target", claims)

    def test_revision_mismatch_and_malformed_revision(self):
        for revision in ("b" * 40, "A" * 40, "a" * 39, "a" * 41, None, 123):
            with self.subTest(revision=revision):
                self.reject("source", revision=revision)
        self.reject("source", dict(self.claims, revision="b" * 40))

    def test_missing_trusted_key(self):
        self.reject("no trusted issuer", public_key=None)

    def test_forged_signature_wrong_issuer_and_domain(self):
        attacker = Ed25519PrivateKey.generate()
        for signature in (b"forged", self.sign(self.claims, attacker),
                          self.sign(self.claims, prefix=b"UIM/other/v1\0")):
            with self.subTest(signature_length=len(signature)):
                self.reject("invalid signature", signature=signature)
        self.reject("invalid signature", public_key=attacker.public_key())

    def test_signed_claims_cannot_be_tampered(self):
        signature = self.sign(self.claims)
        changes = dict(nonce="b" * 32, revision="b" * 40, target=[], scope="finalize", start=900, end=2100)
        for field, value in changes.items():
            with self.subTest(field=field):
                self.reject("invalid signature", dict(self.claims, **{field: value}), signature=signature)

    def test_extra_key_cannot_select_issuer(self):
        self.reject("approval fields", dict(self.claims, public_key="attacker-controlled"))

    def test_missing_and_extra_fields(self):
        for field in self.claims:
            claims = dict(self.claims)
            del claims[field]
            with self.subTest(field=field):
                self.reject("approval fields", claims, scope="create")
        self.reject("approval fields", dict(self.claims, extra=True))

    def test_non_mapping_claims_refused(self):
        for claims in (None, [], "approval", 1):
            with self.subTest(claims=claims):
                self.reject("approval fields", claims=claims, scope="create",
                            signature=self.sign(claims))

    def test_window_boundaries(self):
        for now in (999, 2000, 2001):
            with self.subTest(now=now):
                self.reject("window", now=now)
        self.consume(now=1000)
        self.consume(dict(self.claims, nonce="b" * 32), now=1999)

    def test_window_limit_and_invalid_types(self):
        for start, end in ((1000, 4601), (2000, 2000), (2001, 2000),
                           (True, 2000), (1000, False), (1000.0, 2000), ("1000", 2000)):
            with self.subTest(start=start, end=end):
                self.reject("window", dict(self.claims, start=start, end=end))
        for now in (True, 1500.0, "1500", float("nan")):
            with self.subTest(now=now):
                self.reject("window", now=now)
        self.consume(dict(self.claims, end=4600))

    def test_invalid_nonce_types_and_formats(self):
        for nonce in (None, 123, [], "a" * 31, "a" * 33, "A" * 32, "../nonce"):
            with self.subTest(nonce=nonce):
                self.reject("nonce", dict(self.claims, nonce=nonce))

    def test_replay_rejected_after_reopening_directory(self):
        self.consume()
        with MODULE.private_directory(self.path) as reopened:
            with self.assertRaisesRegex(MODULE.Refused, "replayed approval"):
                self.consume(dirfd=reopened)
        with self.assertRaisesRegex(MODULE.Refused, "replayed approval"):
            self.consume(dict(self.claims, scope="finalize"))

    def test_incomplete_nonce_reservation_blocks_replay(self):
        (self.path / ("used-" + self.claims["nonce"])).touch(mode=0o600)
        with self.assertRaisesRegex(MODULE.Refused, "replayed approval"):
            self.consume()

    def test_receipt_syncs_file_then_directory(self):
        fsync = os.fsync
        seen = []
        def observe(fd):
            seen.append(stat.S_ISDIR(os.fstat(fd).st_mode))
            return fsync(fd)
        with patch.object(MODULE.os, "fsync", side_effect=observe):
            self.consume()
        self.assertEqual(seen, [False, True])

    def test_sync_failure_never_accepts_or_releases_nonce(self):
        for index, outcomes in enumerate(([OSError("file sync")], [None, OSError("directory sync")])):
            claims = dict(self.claims, nonce=f"{index:032x}")
            with self.subTest(sync=index):
                with patch.object(MODULE.os, "fsync", side_effect=outcomes):
                    with self.assertRaises(OSError):
                        self.consume(claims)
                with self.assertRaisesRegex(MODULE.Refused, "replayed approval"):
                    self.consume(claims)

    def test_nonce_symlink_cannot_overwrite_another_file(self):
        sentinel = self.path / "sentinel"
        sentinel.write_text("unchanged")
        (self.path / ("used-" + self.claims["nonce"])).symlink_to(sentinel)
        with self.assertRaisesRegex(MODULE.Refused, "replayed approval"):
            self.consume()
        self.assertEqual(sentinel.read_text(), "unchanged")

    def test_competing_consumers_only_one_accepts(self):
        from concurrent.futures import ThreadPoolExecutor
        def attempt(_):
            try:
                self.consume()
                return "accepted"
            except MODULE.Refused as error:
                return str(error)
        with ThreadPoolExecutor(max_workers=4) as pool:
            outcomes = list(pool.map(attempt, range(8)))
        self.assertEqual(outcomes.count("accepted"), 1)
        self.assertEqual(outcomes.count("replayed approval"), 7)

    def test_nonprivate_replay_directory_refused(self):
        self.path.chmod(0o755)
        self.reject("replay directory")

    def test_all_operational_dispatch_is_disabled_even_with_flags(self):
        commands = ("create", "preflight", "initialize", "migrate", "test", "finalize",
                    "network", "volume", "container", "publish-handoff", "dispose", "unknown")
        with patch.dict(os.environ, {"H5_MARIADB_EXECUTE": "1", "H5_APPROVAL_ID": "synthetic"}), \
                patch.object(MODULE, "consume", side_effect=AssertionError("unexpected adapter")), \
                patch("sys.stderr", new_callable=io.StringIO):
            for family in ([], ["provision"], ["test"]):
                for command in commands:
                    with self.subTest(family=family, command=command):
                        self.assertEqual(MODULE.main([*family, command]), 2)
            self.assertEqual(MODULE.main([]), 2)
            self.assertEqual(MODULE.main(["provision", "status", "create"]), 2)

    def test_status_is_preparation_only(self):
        for family in ("provision", "test"):
            with patch("sys.stdout", new_callable=io.StringIO) as output:
                self.assertEqual(MODULE.main([family, "status"]), 0)
            self.assertIn("Preparation only", output.getvalue())

    def test_shell_wrappers_only_forward_to_disabled_dispatch(self):
        for name, family in (("provision-h5-mariadb.sh", "provision"), ("test-h5-mariadb.sh", "test")):
            with self.subTest(wrapper=name):
                lines = (ROOT / "scripts/qa" / name).read_text().splitlines()
                self.assertEqual(lines, ["#!/bin/bash -p", "set -eu",
                    'case "$0" in */*) dir=${0%/*} ;; *) exit 2 ;; esac',
                    f'exec /usr/bin/python3 -I -B "$dir/h5-mariadb.py" {family} "$@"'])


class H5MariaDbWrapperTest(unittest.TestCase):
    """Offline unit tests for H5 MariaDB security contracts."""

    def setUp(self):
        self._tmpdir = tempfile.mkdtemp(prefix="uim-h5-test-")
        self._dirfd = os.open(self._tmpdir, os.O_RDONLY)

    def tearDown(self):
        os.close(self._dirfd)
        import shutil

        shutil.rmtree(self._tmpdir, ignore_errors=True)

    # ------------------------------------------------------------------
    # consume(): signature verification, nonce tracking, approval scope
    # ------------------------------------------------------------------

    def _valid_claims(self):
        return {
            "nonce": "a" * 32,
            "revision": "a" * 40,
            "target": MODULE.TARGET,
            "scope": "create",
            "start": 1000,
            "end": 2000,
        }

    def test_consume_rejects_no_public_key(self):
        with self.assertRaises(MODULE.Refused) as ctx:
            MODULE.consume(None, self._valid_claims(), b"sig", "a" * 40, "create", 1500, 99)
        self.assertIn("no trusted issuer", str(ctx.exception))

    def test_consume_rejects_invalid_signature(self):
        mock_pubkey = MagicMock()
        mock_pubkey.verify.side_effect = InvalidSignature()
        with self.assertRaises(MODULE.Refused) as ctx:
            MODULE.consume(mock_pubkey, self._valid_claims(), b"sig", "a" * 40, "create", 1500, 99)
        self.assertIn("invalid signature", str(ctx.exception))

    def test_consume_rejects_wrong_claim_fields(self):
        mock_pubkey = MagicMock()
        mock_pubkey.verify.return_value = None
        bad_claims = self._valid_claims()
        del bad_claims["target"]
        with self.assertRaises(MODULE.Refused) as ctx:
            MODULE.consume(mock_pubkey, bad_claims, b"", "a" * 40, "create", 1500, 99)
        self.assertIn("approval fields", str(ctx.exception))

    def test_consume_rejects_bad_revision_format(self):
        mock_pubkey = MagicMock()
        mock_pubkey.verify.return_value = None
        with self.assertRaises(MODULE.Refused) as ctx:
            MODULE.consume(mock_pubkey, self._valid_claims(), b"", "bad", "create", 1500, 99)
        self.assertIn("source", str(ctx.exception))

    def test_consume_rejects_revision_mismatch(self):
        mock_pubkey = MagicMock()
        mock_pubkey.verify.return_value = None
        claims = self._valid_claims()
        claims["revision"] = "a" * 40
        with self.assertRaises(MODULE.Refused) as ctx:
            MODULE.consume(mock_pubkey, claims, b"", "b" * 40, "create", 1500, 99)
        self.assertIn("source", str(ctx.exception))

    def test_consume_rejects_bad_scope(self):
        mock_pubkey = MagicMock()
        mock_pubkey.verify.return_value = None
        claims = self._valid_claims()
        claims["scope"] = "delete"
        with self.assertRaises(MODULE.Refused) as ctx:
            MODULE.consume(mock_pubkey, claims, b"", "a" * 40, "delete", 1500, 99)
        self.assertIn("scope", str(ctx.exception))

    def test_consume_rejects_scope_mismatch(self):
        mock_pubkey = MagicMock()
        mock_pubkey.verify.return_value = None
        claims = self._valid_claims()
        claims["scope"] = "create"
        with self.assertRaises(MODULE.Refused) as ctx:
            MODULE.consume(mock_pubkey, claims, b"", "a" * 40, "initialize", 1500, 99)
        self.assertIn("scope", str(ctx.exception))

    def test_consume_rejects_expired_window(self):
        mock_pubkey = MagicMock()
        mock_pubkey.verify.return_value = None
        claims = self._valid_claims()
        claims["start"] = 1000
        claims["end"] = 2000
        with self.assertRaises(MODULE.Refused) as ctx:
            MODULE.consume(mock_pubkey, claims, b"", "a" * 40, "create", 2000, 99)
        self.assertIn("window", str(ctx.exception))

    def test_consume_rejects_too_long_window(self):
        mock_pubkey = MagicMock()
        mock_pubkey.verify.return_value = None
        claims = self._valid_claims()
        claims["start"] = 1000
        claims["end"] = 1000 + 3601
        with self.assertRaises(MODULE.Refused) as ctx:
            MODULE.consume(mock_pubkey, claims, b"", "a" * 40, "create", 1500, 99)
        self.assertIn("window", str(ctx.exception))

    def test_consume_rejects_bad_nonce_format(self):
        mock_pubkey = MagicMock()
        mock_pubkey.verify.return_value = None
        claims = self._valid_claims()
        claims["nonce"] = "xyz"
        with self.assertRaises(MODULE.Refused) as ctx:
            MODULE.consume(mock_pubkey, claims, b"", "a" * 40, "create", 1500, 99)
        self.assertIn("nonce", str(ctx.exception))

    def test_consume_accepts_valid_scope_and_records_nonce(self):
        mock_pubkey = MagicMock()
        mock_pubkey.verify.return_value = None
        MODULE.consume(mock_pubkey, self._valid_claims(), b"", "a" * 40, "create", 1500, self._dirfd)
        self.assertTrue((Path(self._tmpdir) / ("used-" + "a" * 32)).is_file())

    # ------------------------------------------------------------------
    # private_directory(): path validation
    # ------------------------------------------------------------------

    def test_private_directory_accepts_valid_path(self):
        with MODULE.private_directory(self._tmpdir) as fd:
            s = os.fstat(fd)
            self.assertEqual(stat.S_IMODE(s.st_mode), 0o700)

    def test_private_directory_rejects_relative_path(self):
        with self.assertRaises(MODULE.Refused) as ctx:
            with MODULE.private_directory("relative/path"):
                pass
        self.assertIn("path", str(ctx.exception))

    def test_private_directory_rejects_dotdot_path(self):
        with self.assertRaises(MODULE.Refused) as ctx:
            with MODULE.private_directory("/tmp/../etc"):
                pass
        self.assertIn("path", str(ctx.exception))

    # ------------------------------------------------------------------
    # private_fd(): file ownership and permission checks
    # ------------------------------------------------------------------

    def test_private_fd_accepts_valid_file(self):
        fd = os.open(
            os.path.join(self._tmpdir, "test-receipt"),
            os.O_WRONLY | os.O_CREAT | os.O_EXCL,
            0o600,
        )
        try:
            MODULE.private_fd(fd)
        finally:
            os.close(fd)

    def test_private_fd_rejects_wrong_mode(self):
        fd = os.open(
            os.path.join(self._tmpdir, "bad-receipt"),
            os.O_WRONLY | os.O_CREAT | os.O_EXCL,
            0o644,
        )
        try:
            with self.assertRaises(MODULE.Refused) as ctx:
                MODULE.private_fd(fd)
            self.assertIn("private file", str(ctx.exception))
        finally:
            os.close(fd)

    # ------------------------------------------------------------------
    # record(): receipt writing
    # ------------------------------------------------------------------

    def test_record_writes_receipt(self):
        MODULE.record(self._dirfd, "test-record", "hello-world")
        fd = os.open(
            os.path.join(self._tmpdir, "test-record"),
            os.O_RDONLY | os.O_NOFOLLOW,
        )
        with os.fdopen(fd, "rb") as f:
            content = f.read()
        self.assertEqual(content, b"hello-world\n")

    def test_record_rejects_bad_name(self):
        with self.assertRaises(MODULE.Refused) as ctx:
            MODULE.record(self._dirfd, "bad name", "content")
        self.assertIn("receipt name", str(ctx.exception))

    def test_record_rejects_duplicate_name(self):
        fd = os.open(
            os.path.join(self._tmpdir, "dup"),
            os.O_WRONLY | os.O_CREAT | os.O_EXCL,
            0o600,
        )
        os.close(fd)
        with self.assertRaises(FileExistsError):
            MODULE.record(self._dirfd, "dup", "content")

    # ------------------------------------------------------------------
    # step_state(): step state detection from journal
    # ------------------------------------------------------------------

    def test_step_state_not_executed(self):
        self.assertEqual(MODULE.step_state(self._dirfd, "network"), "not-executed")

    def test_step_state_pending(self):
        fd = os.open(
            os.path.join(self._tmpdir, "network-pending"),
            os.O_WRONLY | os.O_CREAT | os.O_EXCL,
            0o600,
        )
        os.close(fd)
        self.assertEqual(MODULE.step_state(self._dirfd, "network"), "pending")

    def test_step_state_committed(self):
        fd = os.open(
            os.path.join(self._tmpdir, "network-pending"),
            os.O_WRONLY | os.O_CREAT | os.O_EXCL,
            0o600,
        )
        os.close(fd)
        digest = "a" * 64
        # A positive fixture must observe successful file AND directory fsync;
        # writing bytes alone is no longer proof of an acknowledged commit.
        MODULE.record(self._dirfd, "network-committed", digest)
        self.assertEqual(MODULE.step_state(self._dirfd, "network"), "committed")

    def test_step_state_recovery(self):
        fd = os.open(
            os.path.join(self._tmpdir, "network-recovery"),
            os.O_WRONLY | os.O_CREAT | os.O_EXCL,
            0o600,
        )
        os.close(fd)
        self.assertEqual(MODULE.step_state(self._dirfd, "network"), "recovery-required")

    def test_step_state_failed(self):
        fd = os.open(
            os.path.join(self._tmpdir, "network-failed"),
            os.O_WRONLY | os.O_CREAT | os.O_EXCL,
            0o600,
        )
        os.close(fd)
        self.assertEqual(MODULE.step_state(self._dirfd, "network"), "failed")

    def test_step_state_committed_orphan_receipt(self):
        fd = os.open(
            os.path.join(self._tmpdir, "network-committed"),
            os.O_WRONLY | os.O_CREAT | os.O_EXCL,
            0o600,
        )
        with os.fdopen(fd, "w") as f:
            f.write("a" * 64 + "\n")
        with self.assertRaises(MODULE.Refused) as ctx:
            MODULE.step_state(self._dirfd, "network")
        self.assertIn("orphan receipt", str(ctx.exception))

    # ------------------------------------------------------------------
    # evidence_summary(): status classification
    # ------------------------------------------------------------------

    def _write_journal_receipt(self, step, name, content):
        MODULE.record(self._dirfd, name, content.rstrip("\n"))

    def test_evidence_summary_all_committed(self):
        for step in MODULE.STEPS:
            self._write_journal_receipt(step, f"{step}-pending", "pending")
            self._write_journal_receipt(f"{step}-committed", f"{step}-committed", "a" * 64 + "\n")
        status, states = MODULE.evidence_summary(self._dirfd)
        self.assertEqual(status, "executed-awaiting-independent-evidence-verification")
        self.assertTrue(all(state == "committed" for state in states.values()))

    def test_evidence_summary_partial(self):
        step = MODULE.STEPS[0]
        self._write_journal_receipt(step, f"{step}-pending", "pending")
        self._write_journal_receipt(f"{step}-committed", f"{step}-committed", "a" * 64 + "\n")
        status, states = MODULE.evidence_summary(self._dirfd)
        self.assertEqual(status, "partial")

    def test_evidence_summary_failed(self):
        fd = os.open(
            os.path.join(self._tmpdir, f"{MODULE.STEPS[0]}-failed"),
            os.O_WRONLY | os.O_CREAT | os.O_EXCL,
            0o600,
        )
        os.close(fd)
        status, states = MODULE.evidence_summary(self._dirfd)
        self.assertEqual(status, "failed")

    def test_evidence_summary_recovery_required(self):
        fd = os.open(
            os.path.join(self._tmpdir, f"{MODULE.STEPS[0]}-recovery"),
            os.O_WRONLY | os.O_CREAT | os.O_EXCL,
            0o600,
        )
        os.close(fd)
        status, states = MODULE.evidence_summary(self._dirfd)
        self.assertEqual(status, "recovery-required")

    def test_evidence_summary_preparation(self):
        status, states = MODULE.evidence_summary(self._dirfd)
        self.assertEqual(status, "preparation")

    def test_evidence_summary_pending_blocks_success(self):
        for step in MODULE.STEPS:
            self._write_journal_receipt(step, f"{step}-pending", "pending")
            self._write_journal_receipt(f"{step}-committed", f"{step}-committed", "a" * 64 + "\n")
        # Remove last step committed receipt to leave it pending
        os.unlink(os.path.join(self._tmpdir, f"{MODULE.STEPS[-1]}-committed"))
        status, states = MODULE.evidence_summary(self._dirfd)
        self.assertEqual(status, "recovery-required")

    # ------------------------------------------------------------------
    # database_preflight(): phase, version, grants
    # ------------------------------------------------------------------

    def test_database_preflight_bootstrap_success(self):
        def query(sql):
            if "SELECT VERSION" in sql:
                return [
                    (
                        "13.0.2-MariaDB-ubu2604", None, "root@localhost",
                        "localhost", 3306, "InnoDB",
                        "STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION,NO_ZERO_DATE,NO_ZERO_IN_DATE,ONLY_FULL_GROUP_BY",
                        "+00:00", 1, None,
                    )
                ]
            if "SHOW GRANTS" in sql:
                return [("GRANT ALL PRIVILEGES ON *.* TO `root`@`localhost` WITH GRANT OPTION",)]
            if "SELECT SCHEMA_NAME" in sql:
                return []
            if "SELECT User, Host" in sql:
                return []
            return []

        MODULE.database_preflight(
            query, "initialize", "localhost", ("container-socket", 3306),
            bootstrap_grants=(("GRANT ALL PRIVILEGES ON *.* TO `root`@`localhost` WITH GRANT OPTION",),)
        )

    def test_database_preflight_bootstrap_wrong_version(self):
        def query(sql):
            if "SELECT VERSION" in sql:
                return [
                    (
                        "10.5.0-MariaDB", None, "root@localhost",
                        "localhost", 3306, "InnoDB",
                        "STRICT_TRANS_TABLES", "+00:00", 1, None,
                    )
                ]
            return []

        with self.assertRaises(MODULE.Refused) as ctx:
            MODULE.database_preflight(
                query, "initialize", "localhost", ("container-socket", 3306),
                bootstrap_grants=("GRANT ALL",)
            )
        self.assertIn("database identity", str(ctx.exception))

    def test_database_preflight_wrong_endpoint(self):
        with self.assertRaises(MODULE.Refused) as ctx:
            MODULE.database_preflight(
                lambda sql: [], "initialize", "localhost", ("127.0.0.1", 3317),
                bootstrap_grants=("GRANT ALL",)
            )
        self.assertIn("database endpoint", str(ctx.exception))

    def test_database_preflight_migrate_wrong_grants(self):
        def query(sql):
            if "SELECT VERSION" in sql:
                return [
                    (
                        "13.0.2-MariaDB-ubu2604", MODULE.DB, "uim_h5_migrator@%",
                        "localhost", 3306, "InnoDB",
                        "STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION,NO_ZERO_DATE,NO_ZERO_IN_DATE,ONLY_FULL_GROUP_BY",
                        "+00:00", 1, None,
                    )
                ]
            if "SHOW GRANTS" in sql:
                return [("GRANT SELECT ON *.* TO `uim_h5_migrator`@`%`",)]
            return []

        with self.assertRaises(MODULE.Refused) as ctx:
            MODULE.database_preflight(query, "migrate", "localhost", ("127.0.0.1", 3317))
        self.assertIn("effective grants", str(ctx.exception))

    def test_database_preflight_test_wrong_account(self):
        def query(sql):
            if "SELECT VERSION" in sql:
                return [
                    (
                        "13.0.2-MariaDB-ubu2604", MODULE.DB, "wrong_user@%",
                        "localhost", 3306, "InnoDB",
                        "STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION,NO_ZERO_DATE,NO_ZERO_IN_DATE,ONLY_FULL_GROUP_BY",
                        "+00:00", 1, None,
                    )
                ]
            return []

        with self.assertRaises(MODULE.Refused) as ctx:
            MODULE.database_preflight(query, "test", "localhost", ("127.0.0.1", 3317))
        self.assertIn("database identity", str(ctx.exception))

    # ------------------------------------------------------------------
    # running_identity(): container identity verification
    # ------------------------------------------------------------------

    def _make_container(self, **overrides):
        container = {
            "Id": "c" * 64,
            "Name": "/" + MODULE.NAME,
            "State": {"Running": True},
            "Image": MODULE.CONFIG,
            "Config": {"Env": ["MARIADB_VERSION=1:13.0.2+maria~ubu2604"]},
            "NetworkSettings": {
                "Networks": {MODULE.NAME + "-net": {"NetworkID": "d" * 64}},
                "Ports": {"3306/tcp": [{"HostIp": "127.0.0.1", "HostPort": "3317"}]},
            },
            "Mounts": [
                {"Type": "volume", "Name": MODULE.NAME + "-data", "Destination": "/var/lib/mysql"}
            ],
        }
        container.update(overrides)
        return container

    def _make_image(self, **overrides):
        image = {
            "Id": MODULE.CONFIG,
            "Os": "linux",
            "Architecture": "amd64",
            "Config": {"Env": ["MARIADB_VERSION=1:13.0.2+maria~ubu2604"]},
        }
        image.update(overrides)
        return image

    def _make_descriptor(self, **overrides):
        descriptor = {
            "digest": MODULE.MANIFEST,
            "platform": {"os": "linux", "architecture": "amd64"},
        }
        descriptor.update(overrides)
        return descriptor

    def test_running_identity_accepts_valid_container(self):
        MODULE.running_identity(
            self._make_container(), self._make_image(), MODULE.INDEX, self._make_descriptor(), "c" * 64
        )

    def test_running_identity_rejects_wrong_container_name(self):
        container = self._make_container()
        container["Name"] = "/wrong-container"
        with self.assertRaises(MODULE.Refused) as ctx:
            MODULE.running_identity(container, self._make_image(), MODULE.INDEX, self._make_descriptor(), "c" * 64)
        self.assertIn("container", str(ctx.exception))

    def test_running_identity_rejects_not_running(self):
        container = self._make_container()
        container["State"] = {"Running": False}
        with self.assertRaises(MODULE.Refused) as ctx:
            MODULE.running_identity(container, self._make_image(), MODULE.INDEX, self._make_descriptor(), "c" * 64)
        self.assertIn("container", str(ctx.exception))

    def test_running_identity_rejects_wrong_image_digest(self):
        with self.assertRaises(MODULE.Refused) as ctx:
            MODULE.running_identity(
                self._make_container(), self._make_image(), "wrong-digest", self._make_descriptor(), "c" * 64
            )
        self.assertIn("registry platform", str(ctx.exception))

    def test_running_identity_rejects_wrong_platform(self):
        descriptor = self._make_descriptor()
        descriptor["platform"] = {"os": "linux", "architecture": "arm64"}
        with self.assertRaises(MODULE.Refused) as ctx:
            MODULE.running_identity(
                self._make_container(), self._make_image(), MODULE.INDEX, descriptor, "c" * 64
            )
        self.assertIn("registry platform", str(ctx.exception))

    def test_running_identity_rejects_wrong_container_image(self):
        container = self._make_container()
        container["Image"] = "sha256:wrong"
        with self.assertRaises(MODULE.Refused) as ctx:
            MODULE.running_identity(
                container, self._make_image(), MODULE.INDEX, self._make_descriptor(), "c" * 64
            )
        self.assertIn("running image", str(ctx.exception))

    def test_running_identity_rejects_wrong_network(self):
        container = self._make_container()
        container["NetworkSettings"]["Networks"] = {"wrong-net": {}}
        with self.assertRaises(MODULE.Refused) as ctx:
            MODULE.running_identity(
                container, self._make_image(), MODULE.INDEX, self._make_descriptor(), "c" * 64
            )
        self.assertIn("network", str(ctx.exception))

    def test_running_identity_rejects_wrong_volume(self):
        container = self._make_container()
        container["Mounts"] = [
            {"Type": "volume", "Name": "wrong-volume", "Destination": "/wrong/path"}
        ]
        with self.assertRaises(MODULE.Refused) as ctx:
            MODULE.running_identity(
                container, self._make_image(), MODULE.INDEX, self._make_descriptor(), "c" * 64
            )
        self.assertIn("volume", str(ctx.exception))

    def test_running_identity_rejects_wrong_container_id(self):
        with self.assertRaises(MODULE.Refused) as ctx:
            MODULE.running_identity(
                self._make_container(), self._make_image(), MODULE.INDEX, self._make_descriptor(), "d" * 64
            )
        self.assertIn("container", str(ctx.exception))

    # ------------------------------------------------------------------
    # docker_identity(): Docker executable hash verification
    # ------------------------------------------------------------------

    def _make_fake_stat(self, uid=0, mode=0o100644):
        """Create a fake stat result for Docker ownership checks."""
        import stat as stat_module

        fake_stat = MagicMock()
        fake_stat.st_mode = stat_module.S_IFREG | mode
        fake_stat.st_uid = uid
        return fake_stat

    def test_docker_identity_accepts_valid_binary(self):
        content = b"fake docker binary content"
        fd = os.open(
            os.path.join(self._tmpdir, "fake-docker"),
            os.O_WRONLY | os.O_CREAT | os.O_EXCL,
            0o600,
        )
        os.write(fd, content)
        os.close(fd)
        read_fd = os.open(os.path.join(self._tmpdir, "fake-docker"), os.O_RDONLY)
        try:
            digest = hashlib.sha256(content).hexdigest()
            with patch("os.fstat", return_value=self._make_fake_stat()):
                MODULE.docker_identity("/usr/bin/docker", read_fd, digest)
        finally:
            os.close(read_fd)

    def test_docker_identity_rejects_wrong_path(self):
        with self.assertRaises(MODULE.Refused) as ctx:
            MODULE.docker_identity("/wrong/docker", 99, "a" * 64)
        self.assertIn("no trusted Docker pin", str(ctx.exception))

    def test_docker_identity_rejects_no_expected_digest(self):
        with self.assertRaises(MODULE.Refused) as ctx:
            MODULE.docker_identity("/usr/bin/docker", 99, "")
        self.assertIn("no trusted Docker pin", str(ctx.exception))

    def test_docker_identity_rejects_bad_digest_format(self):
        with self.assertRaises(MODULE.Refused) as ctx:
            MODULE.docker_identity("/usr/bin/docker", 99, "bad")
        self.assertIn("no trusted Docker pin", str(ctx.exception))

    def test_docker_identity_rejects_substitution(self):
        content = b"fake docker binary content"
        fd = os.open(
            os.path.join(self._tmpdir, "sub-docker"),
            os.O_WRONLY | os.O_CREAT | os.O_EXCL,
            0o600,
        )
        os.write(fd, content)
        os.close(fd)
        read_fd = os.open(os.path.join(self._tmpdir, "sub-docker"), os.O_RDONLY)
        try:
            with patch("os.fstat", return_value=self._make_fake_stat()):
                with self.assertRaises(MODULE.Refused) as ctx:
                    MODULE.docker_identity("/usr/bin/docker", read_fd, "b" * 64)
                self.assertIn("Docker substitution", str(ctx.exception))
        finally:
            os.close(read_fd)

    # ------------------------------------------------------------------
    # pre_create(): port and config validation
    # ------------------------------------------------------------------

    def test_pre_create_accepts_valid_config(self):
        MODULE.pre_create([], [], [], [])

    def test_pre_create_rejects_occupied_port(self):
        with self.assertRaises(MODULE.Refused) as ctx:
            MODULE.pre_create([3317], [], [], [])
        self.assertIn("incomplete or occupied port inventory", str(ctx.exception))

    def test_pre_create_rejects_port_binding(self):
        configs = {
            "cid1": {
                "HostConfig": {
                    "PortBindings": {"3306/tcp": [{"HostPort": "3317"}]}
                }
            }
        }
        with self.assertRaises(MODULE.Refused) as ctx:
            MODULE.pre_create([], ["cid1"], configs, [])
        self.assertIn("reserved port", str(ctx.exception))

    def test_pre_create_rejects_resource_collision(self):
        with self.assertRaises(MODULE.Refused) as ctx:
            MODULE.pre_create([], [], {}, [MODULE.NAME])
        self.assertIn("resource collision", str(ctx.exception))


if __name__ == "__main__":
    unittest.main()
