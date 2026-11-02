#!/usr/bin/env python3
"""Fail-closed static verification for UIM's Compose template."""

import re
import sys
from pathlib import Path

def fail(message):
    print(f"BLOCKED: {message}", file=sys.stderr)
    sys.exit(1)

if len(sys.argv) != 2:
    fail("Expected exactly one Compose file")

path = Path(sys.argv[1])
if not path.is_file() or path.is_symlink():
    fail("Compose file missing or symlinked")

source = path.read_text()

services = {}
for match in re.finditer(
    r"(?m)^  ([a-z][a-z0-9-]*):\s*$",
    source.split("\nvolumes:", 1)[0],
):
    services[match.group(1)] = match.start()

expected = {
    "storage-init",
    "web",
    "worker",
    "scheduler",
    "mysql",
}
if set(services) != expected:
    fail("Unexpected Compose service inventory")

sections = {}
ordered = sorted(services.items(), key=lambda item: item[1])

for i, (name, position) in enumerate(ordered):
    end = (
        ordered[i + 1][1]
        if i + 1 < len(ordered)
        else source.find("\nvolumes:")
    )
    if end < 0:
        fail("Missing top-level volume section")
    sections[name] = source[position:end]

for name, duration in {
    "web": "60s",
    "worker": "150s",
    "scheduler": "150s",
    "mysql": "120s",
}.items():
    if not re.search(
        rf"(?m)^    stop_grace_period: {duration}$",
        sections[name],
    ):
        fail(f"Shutdown configuration mismatch: {name}")

for name in ("web", "worker", "scheduler"):
    section = sections[name]
    for required in (
        "uim_storage:/app/storage",
        "DB_HOST: mysql",
        "DOCUMENTS_DISK: local",
        ".env.production",
    ):
        if required not in section:
            fail(f"Missing {required} in {name}")

if "uim_storage:/app/storage" not in sections["storage-init"]:
    fail("Storage initializer volume mismatch")

if not all(
    marker in sections["web"]
    for marker in (
        "healthcheck:",
        "http://127.0.0.1:8080/up",
        "start_period: 30s",
    )
):
    fail("Web application health check is missing or incomplete")

if "uim_mysql:/var/lib/mysql" not in sections["mysql"]:
    fail("MySQL persistent volume mismatch")

if '"127.0.0.1:8080:8080"' not in sections["web"]:
    fail("Web loopback binding changed")

if re.search(r"(?m)^    ports:\s*$", sections["mysql"]):
    fail("MySQL host port exposure detected")

if re.search(
    r"(?m)^    ports:\s*$",
    sections["worker"] + sections["scheduler"],
):
    fail("Unexpected worker/scheduler port exposure")

dockerfile = path.parent / "Dockerfile"
php_ini = path.parent / "docker/php.ini"
worker_script = path.parent / "docker/start-worker.sh"
queue_config = path.parent / "config/queue.php"

for required_file in (dockerfile, php_ini, worker_script, queue_config):
    if not required_file.is_file():
        fail(f"Runtime declaration file missing: {required_file.name}")

extension_install = re.search(
    r"(?m)^RUN install-php-extensions\s+([^\n]+)", dockerfile.read_text()
)
if not extension_install or not {
    "gd",
    "pdo_mysql",
    "zip",
    "pcntl",
}.issubset(set(extension_install.group(1).split())):
    fail("Required PHP extension installation declaration missing")

php_settings = php_ini.read_text()
for setting, value in {
    "upload_max_filesize": "25M",
    "post_max_size": "30M",
    "memory_limit": "256M",
}.items():
    if not re.search(rf"(?m)^{setting}\s*=\s*{re.escape(value)}\s*$", php_settings):
        fail(f"PHP runtime setting mismatch: {setting}")

worker_timeout = re.search(r"--timeout=(\d+)", worker_script.read_text())
retry_after = re.search(
    r"DB_QUEUE_RETRY_AFTER',\s*(\d+)", queue_config.read_text()
)
if not worker_timeout or not retry_after or int(worker_timeout.group(1)) >= int(retry_after.group(1)):
    fail("Database queue retry interval must exceed the worker timeout")

for script in ("start-web.sh", "start-worker.sh", "start-scheduler.sh"):
    source = (path.parent / "docker" / script).read_text()
    if not re.search(r"(?m)^exec\s+", source):
        fail(f"Startup script does not exec its service process: {script}")

print("PASS: Required PHP extensions, limits, and queue timing")
print("PASS: Startup scripts exec service processes")

if "MYSQL_ROOT_PASSWORD:" not in sections["mysql"]:
    fail("MySQL root credential setting missing")

print("PASS: Expected service inventory")
print("PASS: Persistent storage mappings")
print("PASS: Database configuration declarations")
print("PASS: Web loopback binding")
print("PASS: No published MySQL/worker/scheduler ports")
print("PASS: Shutdown grace periods")
print("PASS: Static Compose safety guard")
