#!/usr/bin/env python3
"""Validate backup destination policy only. Never connects remotely."""
import json
import re
import sys
from pathlib import Path

KEYS = {
    "format_version", "environment", "destination_type",
    "repository", "encryption_source",
    "retention", "off_host", "execution_authorized"
}

def fail(message):
    raise SystemExit("BLOCKED: " + message)

def validate(obj):
    if not isinstance(obj, dict) or set(obj) != KEYS:
        fail("Invalid configuration fields")
    if obj["format_version"] != 1:
        fail("Unsupported policy version")
    if obj["execution_authorized"] is not False:
        fail("This validator never authorizes execution")
    if obj["environment"] not in ("synthetic", "production"):
        fail("Invalid environment")

    kind = obj["destination_type"]
    repo = obj["repository"]
    if kind not in ("local-test", "sftp", "s3"):
        fail("Unsupported destination type")
    if not isinstance(repo, str) or not repo or len(repo) > 512:
        fail("Invalid repository identifier")
    if any(c.isspace() or ord(c) < 32 for c in repo):
        fail("Repository identifier contains whitespace/control characters")
    if any(c in repo for c in ("@", "..", "://")):
        fail("Repository identifier requires manual security review")

    if kind == "local-test":
        if not re.fullmatch(r"/tmp/uim-backup-test-[A-Za-z0-9_-]+", repo):
            fail("Invalid disposable local destination")
        if obj["off_host"] is not False:
            fail("Local destination cannot be off-host")
    elif kind == "sftp":
        if not re.fullmatch(r"sftp:[A-Za-z0-9.-]+:/[A-Za-z0-9_./-]+", repo):
            fail("Invalid SFTP identifier")
        if obj["off_host"] is not True:
            fail("SFTP destination must be marked off-host")
    elif kind == "s3":
        if not re.fullmatch(r"s3:https?[^ ]*", repo):
            fail("S3 endpoint requires separate trusted review")

    if obj["encryption_source"] != "password-file":
        fail("Use a protected password file; never inline a password")

    retention = obj["retention"]
    if not isinstance(retention, dict) or set(retention) != {
        "daily", "weekly", "monthly"
    }:
        fail("Invalid retention structure")
    for key, minimum in (("daily", 7), ("weekly", 4), ("monthly", 3)):
        value = retention[key]
        if type(value) is not int or not minimum <= value <= 365:
            fail(f"Invalid {key} retention")

    if obj["environment"] == "production":
        if kind == "local-test" or obj["off_host"] is not True:
            fail("Production requires an independently hosted destination")

    return True

def main():
    if len(sys.argv) != 2:
        fail("Usage: validate-remote-backup-policy.py POLICY.json")

    path = Path(sys.argv[1])
    if path.is_symlink() or not path.is_file():
        fail("Missing or unsafe policy file")
    try:
        config = json.loads(path.read_text(encoding="utf-8"))
    except (OSError, ValueError):
        fail("Invalid policy JSON")
    validate(config)
    print("PASS: Offline destination policy valid")
    print("NOTE: Destination ownership, access and recoverability NOT verified")
    print("NOTE: No backup execution authorized")

if __name__ == "__main__":
    main()
