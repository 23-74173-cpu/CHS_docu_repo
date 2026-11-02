#!/usr/bin/env python3
"""Synthetic-only service recovery planning. No Docker actions."""
import json
import sys
from pathlib import Path

EXPECTED = {"web", "worker", "scheduler", "mysql"}
STATES = {"running", "exited", "created", "paused"}

def fail(message):
    print(f"BLOCKED: {message}", file=sys.stderr)
    sys.exit(2)

if len(sys.argv) != 2:
    fail("Expected one synthetic state file")

path = Path(sys.argv[1])
if not path.is_file() or path.is_symlink():
    fail("Missing or symlinked input")

data = json.loads(path.read_text())

if not isinstance(data, dict) or set(data) != EXPECTED:
    fail("Unexpected service inventory")

if any(not isinstance(value, str) or value not in STATES
       for value in data.values()):
    fail("Unexpected service state")

if data["mysql"] != "running":
    fail("Database must be running before backup")

print("=== SYNTHETIC SERVICE RECOVERY PLAN ===")

for name in ("web", "worker", "scheduler", "mysql"):
    state = data[name]

    if name == "mysql":
        action = "KEEP RUNNING — database export dependency"
    elif state == "running":
        action = "DRAIN AND STOP; RESTORE ONLY AFTER SAFE RELEASE"
    elif state == "paused":
        action = "PRESERVE PAUSED STATE; REQUIRE REVIEW"
    else:
        action = "PRESERVE ORIGINAL NONRUNNING STATE"

    print(f"{name}: {state} => {action}")

print("PASS: Synthetic recovery plan validated")
print("NO SERVICE ACTIONS PERFORMED")
