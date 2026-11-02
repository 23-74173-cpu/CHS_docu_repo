#!/usr/bin/env python3
"""Create and verify an integrity manifest for a backup payload."""
import hashlib
import json
import os
import stat
import sys
from pathlib import Path

REQUIRED = {
    "database/backup.sql",
    "storage/app/private/documents",
    "storage/app/public",
}

def fail(message):
    print(f"BLOCKED: {message}", file=sys.stderr)
    sys.exit(2)

def sha256(path):
    digest = hashlib.sha256()
    with path.open("rb") as stream:
        for chunk in iter(lambda: stream.read(1024 * 1024), b""):
            digest.update(chunk)
    return digest.hexdigest()

def inspect(root):
    if root.is_symlink() or not root.is_dir():
        fail("Invalid payload root")

    paths = {}
    directories = set()

    for base, dirs, files in os.walk(root, followlinks=False):
        base_path = Path(base)
        for name in dirs:
            child = base_path / name
            if not stat.S_ISDIR(child.lstat().st_mode):
                fail(f"Unsafe directory: {child}")
            directories.add(child.relative_to(root).as_posix())

        for name in files:
            child = base_path / name
            if not stat.S_ISREG(child.lstat().st_mode):
                fail(f"Unsafe file: {child}")

            relative = child.relative_to(root).as_posix()
            paths[relative] = {
                "size": child.stat().st_size,
                "sha256": sha256(child),
            }

    if "database/backup.sql" not in paths:
        fail("Missing database dump")

    if paths["database/backup.sql"]["size"] == 0:
        fail("Database dump is empty")

    if not REQUIRED.difference({"database/backup.sql"}).issubset(directories):
        fail("Missing document or public storage directory")

    return dict(sorted(paths.items()))

def main():
    if len(sys.argv) != 4 or sys.argv[1] not in {"create", "verify"}:
        fail("Usage: backup-manifest.py create|verify PAYLOAD MANIFEST")

    mode, root_arg, manifest_arg = sys.argv[1:]
    root = Path(root_arg).absolute()
    manifest = Path(manifest_arg).absolute()

    if manifest == root or root in manifest.parents:
        fail("Manifest must be outside the payload directory")

    files = inspect(root)

    if mode == "create":
        if manifest.exists() or manifest.is_symlink():
            fail("Refusing to overwrite existing manifest")

        data = {
            "format_version": 1,
            "hash_algorithm": "sha256",
            "files": files,
        }

        with manifest.open("x", encoding="utf-8") as out:
            json.dump(data, out, indent=2, sort_keys=True)
            out.write("\n")

        print(f"PASS: Manifest created for {len(files)} files")
        return

    if manifest.is_symlink() or not manifest.is_file():
        fail("Missing or unsafe manifest")

    try:
        data = json.loads(manifest.read_text())
    except (OSError, ValueError):
        fail("Invalid manifest")

    if (
        not isinstance(data, dict)
        or set(data) != {"format_version", "hash_algorithm", "files"}
        or data["format_version"] != 1
        or data["hash_algorithm"] != "sha256"
        or not isinstance(data["files"], dict)
    ):
        fail("Unsupported manifest format")

    if data["files"] != files:
        fail("Backup payload does not match recorded manifest")

    print(f"PASS: All {len(files)} backup files verified")
    print("PASS: No unexpected or missing files")

if __name__ == "__main__":
    main()
