#!/usr/bin/env python3
"""Source-only maintenance readiness assessment.

Never controls Docker or activates Laravel maintenance mode.
"""
from pathlib import Path
import sys

def require(path):
    p = Path(path)
    if not p.is_file():
        raise SystemExit(f"BLOCKED: Missing {path}")
    return p.read_text()

bootstrap = require("bootstrap/app.php")
guard = require("app/Http/Middleware/BackupWriteGuard.php")
worker = require("docker/start-worker.sh")
scheduler = require("docker/start-scheduler.sh")
web = require("docker/start-web.sh")
compose = require("compose.production.yml")

checks = {
    "HTTP guard registered": "prepend(BackupWriteGuard::class)" in bootstrap,
    "Maintenance marker defined": "backup-write-gate" in guard,
    "HTTP unsafe methods rejected": "HTTP_SERVICE_UNAVAILABLE" in guard,
    "Web uses exec": "exec frankenphp" in web,
    "Worker uses exec": "exec php artisan queue:work" in worker,
    "Scheduler uses exec": "exec php artisan schedule:work" in scheduler,
    "Worker timeout below retry interval":
        "--timeout=120" in worker and
        "DB_QUEUE_RETRY_AFTER" in worker,
    "Web shutdown grace declared":
        "stop_grace_period: 60s" in compose,
    "Worker and scheduler grace declared":
        compose.count("stop_grace_period: 150s") >= 2,
}

for name, result in checks.items():
    print(f"{'PASS' if result else 'FAIL'}: {name}")

if not all(checks.values()):
    sys.exit("BLOCKED: Maintenance source readiness incomplete")

print()
print("=== OPERATIONS NOT YET VERIFIED ===")
for missing in (
    "Runtime authorization and deployment identity",
    "New request admission disabled at external edge",
    "All in-flight HTTP requests drained",
    "Active queue jobs completed before worker stop",
    "Active scheduler commands completed",
    "Other CLI/external writers excluded",
    "Database and file consistency established",
    "Original service states durably recorded",
    "Failure recovery and service restoration tested",
):
    print(f"PENDING: {missing}")

print()
print("RESULT: SOURCE READINESS PASS; OPERATIONAL READINESS NO-GO")
