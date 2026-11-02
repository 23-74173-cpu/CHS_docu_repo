#!/usr/bin/env python3
"""Validate fictional backup event sequences.

Offline only: does not authorize backup execution or inspect runtime state.
"""
import json
import sys
from pathlib import Path

STAGES = (
    "deployment_verified",
    "lock_acquired",
    "destination_verified",
    "original_states_recorded",
    "http_admission_blocked",
    "http_drained",
    "scheduler_drained",
    "worker_drained",
    "other_writers_excluded",
    "mysql_running_verified",
    "database_export_verified",
    "files_captured_verified",
    "manifest_verified",
    "encrypted_snapshot_verified",
    "service_states_restored",
    "recovery_verified",
    "completed",
)

def fail(reason):
    raise SystemExit("BLOCKED: " + reason)

def validate(data):
    if not isinstance(data, dict):
        fail("Expected an object")

    if set(data) != {"kind", "mode", "events", "execution_authorized"}:
        fail("Unexpected or missing fields")

    if data["kind"] != "uim-backup-sequence-v1":
        fail("Unsupported sequence version")

    if data["mode"] != "synthetic":
        fail("Only fictional sequences are accepted")

    if data["execution_authorized"] is not False:
        fail("Execution authorization must be false")

    events = data["events"]
    if not isinstance(events, list) or not events:
        fail("Missing sequence events")

    if len(events) != len(STAGES):
        fail("Incomplete or excessive sequence")

    for index, event in enumerate(events):
        if not isinstance(event, dict) or set(event) != {"stage", "result"}:
            fail(f"Invalid event at position {index}")

        if event["stage"] != STAGES[index]:
            fail(f"Invalid stage order at position {index}")

        if event["result"] != "verified":
            fail(f"Stage not verified: {event['stage']}")

    return True

def main():
    if len(sys.argv) != 2:
        fail("Usage: validate-backup-sequence.py FILE.json")

    path = Path(sys.argv[1])

    if path.is_symlink() or not path.is_file():
        fail("Missing or unsafe fixture")

    try:
        data = json.loads(path.read_text(encoding="utf-8"))
    except (ValueError, OSError):
        fail("Invalid JSON")

    validate(data)
    print("PASS: Fictional sequence satisfies the offline stage contract")
    print("PASS: Production execution remains unauthorized")
    print("NOTE: No operational stage has been independently verified")

if __name__ == "__main__":
    main()
