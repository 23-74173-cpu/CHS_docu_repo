#!/usr/bin/env python3
"""Synthetic shutdown rehearsal. No Docker or database access."""
import os
import signal
import subprocess
import sys
import tempfile
import time
from pathlib import Path

CHILD = r'''
import signal
import sys
import time

role = sys.argv[1]
running = True

def stop(signum, frame):
    global running
    print(f"{role}: SIGTERM received", flush=True)
    running = False

signal.signal(signal.SIGTERM, stop)
print(f"{role}: READY", flush=True)

while running:
    time.sleep(0.05)

time.sleep(0.15)
print(f"{role}: GRACEFUL_EXIT", flush=True)
'''

def launch(role):
    process = subprocess.Popen(
        [sys.executable, "-u", "-c", CHILD, role],
        stdout=subprocess.PIPE,
        stderr=subprocess.PIPE,
        text=True,
        start_new_session=True,
    )
    return process

def terminate(process):
    if process.poll() is not None:
        return

    os.killpg(process.pid, signal.SIGTERM)
    try:
        process.wait(timeout=5)
    except subprocess.TimeoutExpired:
        os.killpg(process.pid, signal.SIGKILL)
        process.wait()
        raise RuntimeError("Synthetic process failed to stop gracefully")

def main():
    processes = {}
    try:
        print("[1/4] Start fictional service processes")
        for role in ("web", "worker", "scheduler", "mysql"):
            processes[role] = launch(role)

        time.sleep(0.3)

        for role, process in processes.items():
            if process.poll() is not None:
                raise RuntimeError(f"{role} exited unexpectedly")
            print(f"PASS: {role} simulated running")

        print("[2/4] Stop synthetic application writers")
        for role in ("web", "scheduler", "worker"):
            process = processes[role]
            terminate(process)
            output, errors = process.communicate(timeout=5)

            if process.returncode != 0 or "GRACEFUL_EXIT" not in output:
                raise RuntimeError(
                    f"{role} failed graceful shutdown: {errors}"
                )
            print(f"PASS: {role} gracefully stopped")

        print("[3/4] Verify database remains available")
        if processes["mysql"].poll() is not None:
            raise RuntimeError("Synthetic MySQL stopped unexpectedly")
        print("PASS: Synthetic MySQL remains running")

        print("[4/4] Clean up synthetic database process")
        terminate(processes["mysql"])
        output, errors = processes["mysql"].communicate(timeout=5)

        if processes["mysql"].returncode != 0:
            raise RuntimeError(f"Cleanup failed: {errors}")
        if "GRACEFUL_EXIT" not in output:
            raise RuntimeError("Synthetic MySQL exit not verified")

        print("PASS: All synthetic processes cleaned up")
        print("PASS: DISPOSABLE SHUTDOWN REHEARSAL")

    finally:
        for process in processes.values():
            if process.poll() is None:
                try:
                    os.killpg(process.pid, signal.SIGKILL)
                except ProcessLookupError:
                    pass
                process.wait()

if __name__ == "__main__":
    main()
