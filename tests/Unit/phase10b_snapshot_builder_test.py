import hashlib
import importlib.util
import json
import os
import stat
import tempfile
import unittest
from pathlib import Path
from unittest.mock import patch


ROOT = Path(__file__).resolve().parents[2]
MODULE_PATH = ROOT / "scripts/qa/phase10b-snapshot.py"
SPEC = importlib.util.spec_from_file_location("phase10b_snapshot", MODULE_PATH)
snapshot = importlib.util.module_from_spec(SPEC)
SPEC.loader.exec_module(snapshot)


class Phase10BSnapshotBuilderTest(unittest.TestCase):
    def setUp(self):
        self.temporary = tempfile.TemporaryDirectory()
        self.addCleanup(self.temporary.cleanup)
        base = Path(self.temporary.name)
        self.source = base / "source"
        self.source.mkdir()
        for directory in (
            "app",
            "scripts/qa",
            "tests/Feature",
            "tests/Unit",
            "vendor",
        ):
            (self.source / directory).mkdir(parents=True, exist_ok=True)
        (self.source / "README.txt").write_text("runtime source\n")
        (self.source / "app" / "entry.php").write_text("<?php return 1;\n")
        (self.source / "vendor" / "autoload.php").write_text("<?php\n")

        self.files = [
            *(f"tests/Feature/F{number:02d}.php" for number in range(68)),
            *(f"tests/Unit/U{number:02d}.php" for number in range(55)),
        ]
        for relative in self.files:
            path = self.source / relative
            path.parent.mkdir(parents=True, exist_ok=True)
            path.write_text("<?php\n")

        self.policy = {
            "schema_version": 1,
            "policy_manifest": "scripts/qa/phase10b-snapshot-policy.json",
            "included_roots": ["app", "scripts", "tests", "vendor"],
            "included_files": ["README.txt"],
            "excluded_top_level": [".env", "node_modules", "storage"],
            "excluded_paths": ["app/ignored"],
            "excluded_name_patterns": [".env", ".env.*", "*.sqlite", "*.secret"],
            "allowed_internal_symlinks": {},
            "generated_content": {
                "app/generated": "included and hashed in this synthetic fixture"
            },
            "selection_manifest": "scripts/qa/phase10b-selection.json",
        }
        self.selection = {
            "schema_version": 1,
            "feature_count": 68,
            "unit_count": 55,
            "chunk_sizes": [25, 25, 25, 25, 23],
            "prohibited_paths": ["tests/Feature/Blocked.php"],
            "files": self.files,
        }
        (self.source / self.policy["policy_manifest"]).write_text(
            json.dumps(self.policy, sort_keys=True)
        )
        (self.source / self.policy["selection_manifest"]).write_text(
            json.dumps(self.selection, sort_keys=True)
        )
        self.runtime_root = base / "runtime"
        self.runtime_root.mkdir()
        self.runtime = self.make_runtime_manifest()
        self.destination = base / "staging-snapshot"

    def runtime_file(self, name, content):
        path = self.runtime_root / name
        path.write_bytes(content)
        if name in {
            "awk",
            "basename",
            "bash",
            "chmod",
            "dirname",
            "env",
            "flock",
            "id",
            "mkdir",
            "mktemp",
            "php",
            "python3",
            "realpath",
            "rm",
            "sha256sum",
            "stat",
        }:
            path.chmod(0o700)
        return {
            "path": str(path.resolve()),
            "sha256": hashlib.sha256(content).hexdigest(),
        }

    def make_runtime_manifest(self):
        binary = self.runtime_file("php", b"synthetic php binary")
        ini = self.runtime_file("php.ini", b"synthetic php config")
        extension = self.runtime_file("pdo_mysql.so", b"synthetic extension")
        library = self.runtime_file("libc.so", b"synthetic shared library")
        executable_names = (
                "awk",
                "basename",
                "bash",
                "chmod",
                "dirname",
                "env",
                "flock",
                "id",
                "mkdir",
                "mktemp",
                "php",
                "python3",
                "realpath",
                "rm",
                "sha256sum",
                "stat",
        )
        executables = []
        for name in executable_names:
            identity = (
                binary
                if name == "php"
                else self.runtime_file(name, f"synthetic {name}".encode())
            )
            executables.append(
                {"name": name, "version": "1", **identity}
            )
        return {
            "schema_version": 1,
            "runtime_id": "sha256:" + "a" * 64,
            "runtime_artifact": {"kind": "rootfs", "sha256": "a" * 64},
            "platform": {
                "id": "synthetic-linux",
                "version": "1",
                "architecture": "x86_64",
                "kernel": "synthetic",
            },
            "php": {
                "version": "8.5.11",
                "sapi": "cli",
                "binary": binary,
                "ini_files": [ini],
                "extensions": [
                    {
                        "name": "pdo_mysql",
                        "version": "8.5.11",
                        **extension,
                    }
                ],
            },
            "executables": executables,
            "shared_libraries": [library],
        }

    def build(self):
        return snapshot.build_snapshot(
            self.source,
            self.destination,
            self.policy,
            self.selection,
            self.runtime,
        )

    def test_repository_policy_and_selection_are_classified_without_reading_env_files(self):
        policy = snapshot.validate_policy(snapshot.load_json(snapshot.POLICY_PATH))
        selection = snapshot.validate_selection(
            snapshot.load_json(ROOT / policy["selection_manifest"])
        )
        root_fd = os.open(ROOT, os.O_RDONLY | os.O_DIRECTORY)
        try:
            snapshot._validate_top_level(root_fd, policy)
        finally:
            os.close(root_fd)

        for directory in policy["included_roots"]:
            self.assertTrue((ROOT / directory).is_dir())
        for relative in policy["included_files"]:
            info = (ROOT / relative).lstat()
            self.assertTrue(stat.S_ISREG(info.st_mode), relative)
        for relative in selection["files"]:
            info = (ROOT / relative).lstat()
            self.assertTrue(stat.S_ISREG(info.st_mode), relative)

    def test_build_verifies_source_vendor_runtime_and_fixed_selection(self):
        (self.source / "app" / "ignored-by-git.txt").write_text("untracked input\n")
        metadata = self.build()
        verified = snapshot.verify_snapshot(self.destination, self.runtime)

        self.assertEqual(metadata["identity"], verified["identity"])
        self.assertRegex(metadata["identity"], r"^sha256:[0-9a-f]{64}$")
        paths = {entry["path"] for entry in metadata["entries"]}
        self.assertIn("vendor/autoload.php", paths)
        self.assertIn("app/ignored-by-git.txt", paths)
        self.assertIn("README.txt", paths)
        self.assertNotIn(".env", paths)
        self.assertEqual(len(self.selection["files"]), 123)

    def test_snapshot_tampering_is_rejected(self):
        self.build()
        target = self.destination / "app" / "entry.php"
        target.chmod(0o600)
        target.write_text("<?php return 2;\n")

        with self.assertRaisesRegex(snapshot.SnapshotError, "canonical manifest"):
            snapshot.verify_snapshot(self.destination, self.runtime)

    def test_missing_snapshot_file_is_rejected(self):
        self.build()
        (self.destination / "vendor" / "autoload.php").unlink()

        with self.assertRaisesRegex(snapshot.SnapshotError, "canonical manifest"):
            snapshot.verify_snapshot(self.destination, self.runtime)

    def test_unexpected_source_symlink_is_rejected(self):
        (self.source / "app" / "outside").symlink_to(self.runtime_root / "php")

        with self.assertRaisesRegex(snapshot.SnapshotError, "unexpected symlink"):
            self.build()

    def test_allowlisted_symlink_cannot_escape_source(self):
        link = self.source / "app" / "escape"
        link.symlink_to("../../outside")
        self.policy["allowed_internal_symlinks"] = {"app/escape": "../../outside"}

        with self.assertRaisesRegex(snapshot.SnapshotError, "escapes the source boundary"):
            snapshot.inventory(self.source, self.policy)

    def test_path_traversal_in_policy_is_rejected(self):
        self.policy["included_roots"] = ["../outside"]

        with self.assertRaisesRegex(snapshot.SnapshotError, "normalized relative path"):
            snapshot.validate_policy(self.policy)

    def test_duplicate_manifest_paths_are_rejected(self):
        self.policy["included_roots"].append("app")

        with self.assertRaisesRegex(snapshot.SnapshotError, "duplicate paths"):
            snapshot.validate_policy(self.policy)

    def test_snapshot_identity_metadata_mismatch_is_rejected(self):
        self.build()
        metadata_path = self.destination / snapshot.METADATA_NAME
        metadata = json.loads(metadata_path.read_text())
        metadata["identity"] = "sha256:" + "0" * 64
        metadata_path.chmod(0o600)
        metadata_path.write_text(json.dumps(metadata))

        with self.assertRaisesRegex(snapshot.SnapshotError, "identity does not match"):
            snapshot.verify_snapshot(self.destination, self.runtime)

    def test_source_mutation_during_copy_is_rejected(self):
        original_copy = snapshot._copy_file

        def mutate_before_copy(source_fd, destination_path, record):
            source_path = self.source / record["path"]
            source_path.chmod(0o600)
            source_path.write_text("mutated while snapshotting\n")
            return original_copy(source_fd, destination_path, record)

        with patch.object(snapshot, "_copy_file", side_effect=mutate_before_copy):
            with self.assertRaisesRegex(snapshot.SnapshotError, "changed before snapshot copy"):
                self.build()

    def test_selection_manifest_mismatch_is_rejected(self):
        changed_selection = dict(self.selection)
        changed_selection["files"] = list(self.selection["files"])
        changed_selection["files"][0] = "tests/Feature/Replacement.php"

        with self.assertRaisesRegex(snapshot.SnapshotError, "selection file differs"):
            snapshot.build_snapshot(
                self.source,
                self.destination,
                self.policy,
                changed_selection,
                self.runtime,
            )

    def test_existing_destination_is_never_overwritten(self):
        self.destination.mkdir()
        marker = self.destination / "keep.txt"
        marker.write_text("preserve")

        with self.assertRaisesRegex(snapshot.SnapshotError, "already exists"):
            self.build()
        self.assertEqual(marker.read_text(), "preserve")


if __name__ == "__main__":
    unittest.main()
