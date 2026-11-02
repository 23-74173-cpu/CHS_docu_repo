#!/usr/bin/env python3
"""Read-only, fail-closed Docker Compose target identification."""
import json
import re
import subprocess
import sys

AUTHORIZED_PROJECT = "chs_uim_production"
SERVICES = {"storage-init", "web", "worker", "scheduler", "mysql"}
ACTIVE = SERVICES - {"storage-init"}
PROTECTED = {"hilom_ehr", "uim-mysql-unified-qa"}

def fail(message):
    print(f"BLOCKED: {message}", file=sys.stderr)
    sys.exit(2)

if len(sys.argv) != 2:
    fail("Usage: verify-deployment-target.py PROJECT")

project = sys.argv[1]
if not re.fullmatch(r"[a-z][a-z0-9_-]{2,62}", project):
    fail("Invalid Compose project identifier")

if project != AUTHORIZED_PROJECT:
    fail("Project is not the explicitly authorized UIM production identity")

if project == "hilom_ehr" or project.startswith(
    ("uim-c2i-", "uim-isolation-", "uim-mysql-", "uim-mariadb-")
):
    fail("Protected or disposable project name")

try:
    ids = subprocess.check_output(
        ["docker", "ps", "-aq",
         "--filter", f"label=com.docker.compose.project={project}"],
        text=True, timeout=15
    ).splitlines()
except (subprocess.CalledProcessError, subprocess.TimeoutExpired):
    fail("Cannot retrieve Docker project inventory")

if not ids:
    fail(f"No containers belong to Compose project {project}")

try:
    containers = json.loads(subprocess.check_output(
        ["docker", "inspect", *ids],
        text=True, timeout=15
    ))
except (subprocess.CalledProcessError, subprocess.TimeoutExpired, ValueError):
    fail("Cannot inspect complete target inventory")

found = {}
for container in containers:
    labels = container["Config"].get("Labels") or {}
    service = labels.get("com.docker.compose.service")
    actual_project = labels.get("com.docker.compose.project")
    name = container["Name"].lstrip("/")

    if actual_project != project or service not in SERVICES:
        fail("Unexpected Compose service identity")

    if name in PROTECTED:
        fail("Protected QA container encountered")

    if service in found:
        fail(f"Duplicate service container: {service}")

    found[service] = container

if not ACTIVE.issubset(found):
    fail(f"Missing core services: {sorted(ACTIVE - found.keys())}")

if set(found) - SERVICES:
    fail("Unexpected service")

# Identity checks are necessary, but not sufficient for live authorization.
for service in ("web", "worker", "scheduler"):
    container = found[service]
    image_reference = container["Config"].get("Image") or ""
    if not image_reference.startswith("chs-uim:"):
        fail(f"{service}: unexpected application image reference")
    if container["State"]["Status"] not in ("running", "exited", "created"):
        fail(f"{service}: unsupported lifecycle state")

if found["mysql"]["State"]["Status"] != "running":
    fail("MySQL must be running for backup planning")

mysql = found["mysql"]
mysql_mounts = [
    m for m in mysql.get("Mounts", [])
    if m.get("Destination") == "/var/lib/mysql"
]
if len(mysql_mounts) != 1:
    fail("Expected exactly one MySQL data mount")

mount = mysql_mounts[0]
if (
    mount.get("Type") != "volume"
    or mount.get("Name") != f"{project}_uim_mysql"
):
    fail("MySQL volume identity mismatch")

for service in ("web", "worker", "scheduler"):
    matches = [
        m for m in found[service].get("Mounts", [])
        if m.get("Destination") == "/app/storage"
    ]
    if len(matches) != 1 or (
        matches[0].get("Type") != "volume"
        or matches[0].get("Name") != f"{project}_uim_storage"
    ):
        fail(f"{service}: storage volume identity mismatch")

print(f"PASS: Exact Compose project: {project}")
print("PASS: Core service identities")
print("PASS: MySQL volume ownership")
print("PASS: Shared application storage identity")
print("PASS: Read-only deployment identity verification")
print("NO SERVICE ACTIONS PERFORMED")
