#!/usr/bin/env python3
"""Compute or verify the first-party runtime/test inventory identity."""

import hashlib
import os
import re
import stat
import subprocess
import sys
from pathlib import Path

ROOTS = (
    ".github/workflows/",
    "app/",
    "bootstrap/",
    "config/",
    "database/",
    "public/",
    "resources/",
    "routes/",
    "scripts/",
    "tests/",
)
ROOT_FILES = {
    "artisan",
    "composer.json",
    "composer.lock",
    "package.json",
    "package-lock.json",
    "phpunit.xml",
    "vite.config.js",
    "vite.config.ts",
    "postcss.config.js",
    "tailwind.config.js",
    "tsconfig.json",
}
EXCLUDED_DIRS = (
    "vendor/",
    "node_modules/",
    "storage/",
    "public/build/",
    "bootstrap/cache/",
    "artifacts/",
    "graphify-analysis/graphify-out/",
)
EXCLUDED_SUFFIXES = (
    ".sql",
    ".sql.gz",
    ".dump",
    ".sqlite",
    ".sqlite3",
    ".db",
    ".pem",
    ".key",
)


def allowed(path: str) -> bool:
    name = Path(path).name
    if path.startswith(EXCLUDED_DIRS) or path.startswith(
        (".git/", "docs/", "docs_dev/")
    ):
        return False
    if name == ".env" or name.startswith(".env."):
        return False
    if path.lower().endswith(EXCLUDED_SUFFIXES):
        return False
    return path in ROOT_FILES or path.startswith(ROOTS)


def status_map(root: Path) -> dict[str, str]:
    raw = subprocess.check_output(
        ["git", "status", "--porcelain=v1", "-z", "--untracked-files=all"],
        cwd=root,
    )
    items = raw.split(b"\0")
    result: dict[str, str] = {}
    index = 0
    while index < len(items) and items[index]:
        row = items[index].decode("utf-8", "surrogateescape")
        code, path = row[:2], row[3:]
        if "R" in code or "C" in code:
            index += 1
        result[path] = code
        index += 1
    return result


def inventory(root: Path) -> tuple[str, int]:
    statuses = status_map(root)
    paths = (
        subprocess.check_output(
            ["git", "ls-files", "-co", "--exclude-standard", "-z"], cwd=root
        )
        .decode("utf-8", "surrogateescape")
        .split("\0")
    )
    records: list[tuple[str, str, str, str]] = []
    for relative in sorted(set(filter(None, paths))):
        if not allowed(relative):
            continue
        path = root / relative
        try:
            info = path.lstat()
        except FileNotFoundError:
            continue
        if not stat.S_ISREG(info.st_mode):
            records.append((relative, "nonregular", statuses.get(relative, "  "), "0" * 64))
            continue
        digest = hashlib.sha256()
        with path.open("rb") as stream:
            for block in iter(lambda: stream.read(1024 * 1024), b""):
                digest.update(block)
        records.append((relative, "file", statuses.get(relative, "  "), digest.hexdigest()))
    for relative, code in statuses.items():
        if code == " D" and allowed(relative):
            records.append((relative, "deleted", code, "-"))
    records.sort()
    manifest = "".join(
        f"{path}\t{kind}\t{status}\t{digest}\n"
        for path, kind, status, digest in records
    ).encode()

    return hashlib.sha256(manifest).hexdigest(), len(records)


def main() -> int:
    if len(sys.argv) not in (3, 4):
        print(
            "Usage: phase10a-source-identity.py identity ROOT | "
            "phase10a-source-identity.py verify ROOT SHA256",
            file=sys.stderr,
        )
        return 2

    operation = sys.argv[1]
    root = Path(sys.argv[2]).resolve()
    if operation not in {"identity", "verify"} or (
        operation == "identity" and len(sys.argv) != 3
    ) or (operation == "verify" and len(sys.argv) != 4):
        print("Refusing Phase 10A QA: invalid source identity arguments", file=sys.stderr)
        return 2

    expected = sys.argv[3].lower() if operation == "verify" else None
    if expected is not None and re.fullmatch(r"[0-9a-fA-F]{64}", expected) is None:
        print(
            "Refusing Phase 10A QA: approved source identity must be 64 hexadecimal characters",
            file=sys.stderr,
        )
        return 2

    try:
        current, entries = inventory(root)
    except (OSError, subprocess.CalledProcessError) as error:
        print(
            f"Refusing Phase 10A QA: source identity could not be computed ({error.__class__.__name__})",
            file=sys.stderr,
        )
        return 2

    if operation == "identity":
        print(f"identity_sha256={current}")
        print(f"entries={entries}")
        return 0

    if expected != current:
        print(
            f"Refusing Phase 10A QA: source identity mismatch "
            f"(approved={expected}, current={current})",
            file=sys.stderr,
        )
        return 2

    return 0


if __name__ == "__main__":
    raise SystemExit(main())
