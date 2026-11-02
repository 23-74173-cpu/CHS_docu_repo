#!/usr/bin/env python3
"""Convert Docker inspect metadata into a validated service-state plan.

Offline only. Never invokes Docker or changes a service.
"""
import json
import sys
from pathlib import Path

SERVICES = {"web", "worker", "scheduler", "mysql"}
VALID_STATES = {"running", "paused", "exited", "created"}

def fail(message):
    print(f"BLOCKED: {message}", file=sys.stderr)
    sys.exit(2)

if len(sys.argv) != 3:
    fail("Usage: capture-service-state.py INSPECT_JSON PROJECT")

path = Path(sys.argv[1])
project = sys.argv[2]

if not project.startswith("uim-762-"):
    fail("Only disposable rehearsal identities are accepted")

if not path.is_file() or path.is_symlink():
    fail("Missing or unsafe input file")

try:
    containers = json.loads(path.read_text())
except (ValueError, OSError):
    fail("Invalid Docker inspection data")

if not isinstance(containers, list) or len(containers) != 4:
    fail("Expected exactly four fictional containers")

states = {}

for item in containers:
    if not isinstance(item, dict):
        fail("Invalid container record")

    config = item.get("Config") or {}
    labels = config.get("Labels") or {}
    service = labels.get("com.docker.compose.service")
    actual_project = labels.get("com.docker.compose.project")
    name = item.get("Name", "")

    if actual_project != project:
        fail("Compose project mismatch")

    if service not in SERVICES or service in states:
        fail("Missing, duplicate, or unexpected service")

    if not isinstance(name, str) or not name.startswith(
        "/" + project + "-" + service + "-"
    ):
        fail("Container name mismatch")

    state_data = item.get("State") or {}
    status = state_data.get("Status")
    running = state_data.get("Running")
    paused = state_data.get("Paused", False)

    if (
        status not in VALID_STATES
        or type(running) is not bool
        or type(paused) is not bool
    ):
        fail("Unsupported lifecycle state")

    if running != (status in {"running", "paused"}) or paused != (status == "paused"):
        fail("Inconsistent Docker lifecycle metadata")

    states[service] = status

if set(states) != SERVICES:
    fail("Incomplete service inventory")

if states["mysql"] != "running":
    fail("Database must be running")

result = {
    "project": project,
    "original_states": states,
    "maintenance_stop_order": [
        s for s in ("web", "scheduler", "worker")
        if states[s] == "running"
    ],
    "restore_order": [
        s for s in ("worker", "scheduler", "web")
        if states[s] == "running"
    ],
    "database_action": "keep_running",
    "execution_authorized": False,
}

print(json.dumps(result, indent=2, sort_keys=True))
