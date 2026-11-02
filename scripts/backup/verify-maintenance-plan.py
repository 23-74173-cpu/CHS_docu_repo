#!/usr/bin/env python3
"""Validate a fictional maintenance plan. No Docker actions."""
import json
import sys
from pathlib import Path

REQUIRED = {
    "authorized_project",
    "maintenance_approved",
    "new_requests_blocked",
    "web_requests_drained",
    "queue_jobs_drained",
    "scheduler_stopped",
    "web_stopped",
    "worker_stopped",
    "other_writers_excluded",
    "mysql_running",
    "storage_location_verified",
    "recovery_plan_recorded",
}

def fail(message):
    print(f"BLOCKED: {message}", file=sys.stderr)
    sys.exit(2)

if len(sys.argv) != 2:
    fail("Expected one maintenance plan file")

path = Path(sys.argv[1])
if not path.is_file() or path.is_symlink():
    fail("Missing or symlinked maintenance plan")

try:
    plan = json.loads(path.read_text())
except (ValueError, OSError):
    fail("Invalid maintenance plan")

if not isinstance(plan, dict) or set(plan) != REQUIRED:
    fail("Unexpected maintenance fields")

if plan["authorized_project"] != "chs_uim_production":
    fail("Unauthorized project")

for field in REQUIRED - {"authorized_project"}:
    if plan[field] is not True:
        fail(f"Required condition not verified: {field}")

print("PASS: All declared maintenance conditions satisfied")
print("NOTE: Input is fictional and not runtime evidence")
print("NO SERVICE ACTIONS PERFORMED")
