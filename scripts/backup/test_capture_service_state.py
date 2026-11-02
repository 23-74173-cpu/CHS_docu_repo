#!/usr/bin/env python3
"""Regression tests for preserving Docker service lifecycle states."""
import json
import subprocess
import sys
import tempfile
import unittest
from pathlib import Path


SCRIPT = Path(__file__).with_name("capture-service-state.py")
PROJECT = "uim-762-state-test"


def containers(*, paused_service=None):
    result = []

    for service in ("web", "worker", "scheduler", "mysql"):
        is_paused = service == paused_service
        result.append({
            "Name": f"/{PROJECT}-{service}-1",
            "Config": {
                "Labels": {
                    "com.docker.compose.project": PROJECT,
                    "com.docker.compose.service": service,
                },
            },
            "State": {
                "Status": "paused" if is_paused else "running",
                "Running": True,
                "Paused": is_paused,
            },
        })

    return result


class CaptureServiceStateTest(unittest.TestCase):
    def run_capture(self, records):
        with tempfile.TemporaryDirectory(prefix="uim-state-test-") as directory:
            fixture = Path(directory) / "inspect.json"
            fixture.write_text(json.dumps(records), encoding="utf-8")
            return subprocess.run(
                [sys.executable, str(SCRIPT), str(fixture), PROJECT],
                check=False,
                capture_output=True,
                text=True,
            )

    def test_paused_application_service_is_preserved_for_recovery(self):
        result = self.run_capture(containers(paused_service="worker"))

        self.assertEqual(0, result.returncode, result.stderr)
        state = json.loads(result.stdout)
        self.assertEqual("paused", state["original_states"]["worker"])
        self.assertNotIn("worker", state["maintenance_stop_order"])
        self.assertNotIn("worker", state["restore_order"])

    def test_paused_database_is_rejected_as_unsafe_for_backup(self):
        result = self.run_capture(containers(paused_service="mysql"))

        self.assertNotEqual(0, result.returncode)
        self.assertIn("Database must be running", result.stderr)


if __name__ == "__main__":
    unittest.main()
