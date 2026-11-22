#!/usr/bin/env python3
"""One disposable functional-QA batch. Never imports the custom H5 runner."""
import fcntl
import json
import os
from pathlib import Path
import secrets
import socket
import subprocess
import sys
import tempfile
import time
import xml.etree.ElementTree as ET

ROOT = Path(__file__).resolve().parents[2]
NAME = "uim-h5-simple-20261122"
SCHEMA = "test_uim_h5_simple_phpunit"
IMAGE = "mariadb:13.0.2@sha256:54f493ea0d60b621a5bff84e5b20100f8b86b6efa6b79158e04756c5194a5e4d"
LABEL = "org.uim.qa=h5-simple-20261122"
TESTS = ["tests/Feature/SecurityAuditTest.php", "tests/Feature/FolderDmsTest.php", "tests/Feature/PersonalFolderTest.php"]
ENV = {"PATH": "/usr/bin:/bin", "HOME": str(Path.home()), "LANG": "C.UTF-8"}


def require(ok, message):
    if not ok:
        raise RuntimeError(message)


def docker(*args):
    result = subprocess.run(["/usr/bin/docker", *args], env=ENV, capture_output=True, timeout=180)
    require(result.returncode == 0, "Docker operation failed; preserve resources. No automatic retry.")
    return result.stdout.decode().strip()


def inspect(container):
    data = json.loads(docker("inspect", container))[0]
    require(data["Name"] == "/" + NAME and data["Config"]["Labels"].get("org.uim.qa") == LABEL.split("=", 1)[1], "Container identity mismatch")
    require(data["HostConfig"]["PortBindings"] == {"3306/tcp": [{"HostIp": "127.0.0.1", "HostPort": "3317"}]}, "Port publication mismatch")
    require(set(data["NetworkSettings"]["Networks"]) == {NAME + "-net"}, "Unexpected network attachment")
    return data


def transport_ready(container):
    data = inspect(container)
    expected = {"3306/tcp": [{"HostIp": "127.0.0.1", "HostPort": "3317"}]}
    require(data["State"]["Running"] and data["NetworkSettings"]["Ports"] == expected,
            "Missing or unsafe running-container port publication; refusing database work")
    try:
        with socket.create_connection(("127.0.0.1", 3317), timeout=3):
            pass
    except OSError as error:
        raise RuntimeError(f"Host TCP readiness failed: {error}; refusing database work, no retry") from None
    return {"running_loopback_binding": True, "host_tcp_ready": True}


def run():
    # This flag confirms an operator action; it does NOT create owner authorization.
    require(sys.argv[1:] == ["run", "--approved"], "Usage after explicit owner approval: run --approved")
    require("SimpleMariaDbQa::application" in (ROOT / "tests/TestCase.php").read_text(), "Unapplied TestCase integration: request owner exception before provisioning")
    os.umask(0o077)
    lock = os.open("/tmp/opencode/uim-h5-simple-3317.lock", os.O_CREAT | os.O_RDWR | os.O_NOFOLLOW, 0o600)
    fcntl.flock(lock, fcntl.LOCK_EX | fcntl.LOCK_NB)
    with socket.socket() as probe:
        probe.bind(("127.0.0.1", 3317))
    # Enumerate metadata only, never logs, container environments or existing QA data.
    require(NAME not in docker("ps", "-a", "--format", "{{.Names}}").splitlines(), "Container collision")
    require(NAME + "-data" not in docker("volume", "ls", "--format", "{{.Name}}").splitlines(), "Volume collision")
    require(NAME + "-net" not in docker("network", "ls", "--format", "{{.Name}}").splitlines(), "Network collision")
    docker("pull", "--platform", "linux/amd64", IMAGE)
    image = json.loads(docker("image", "inspect", IMAGE))[0]
    require(image["Architecture"] == "amd64" and image["Os"] == "linux", "Wrong image platform")
    runtime = Path(tempfile.mkdtemp(prefix="h5-simple-", dir="/tmp/opencode"))
    for directory in ["app/private", "app/public", "framework/cache", "framework/sessions", "framework/views", "logs"]:
        (runtime / directory).mkdir(parents=True, exist_ok=True, mode=0o700)
    passwords = {role: secrets.token_hex(24) for role in ["root", "migrator", "phpunit"]}
    (runtime / "root-password").write_text(passwords["root"])
    sql = f"CREATE DATABASE `{SCHEMA}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;\n"
    for role, grants in [("migrator", "ALL PRIVILEGES"), ("phpunit", "SELECT, INSERT, UPDATE, DELETE, DROP")]:
        sql += f"CREATE USER 'uim_h5_simple_{role}'@'%' IDENTIFIED BY '{passwords[role]}';\n"
        # Escape schema wildcards in database-level GRANT names.
        grant_schema = SCHEMA.replace("_", "\\_")
        sql += f"GRANT {grants} ON `{grant_schema}`.* TO 'uim_h5_simple_{role}'@'%';\n"
    docker("network", "create", "--driver", "bridge", "--label", LABEL, NAME + "-net")
    docker("volume", "create", "--label", LABEL, NAME + "-data")
    container = docker("create", "--name", NAME, "--label", LABEL, "--platform", "linux/amd64",
                       "--network", NAME + "-net", "--publish", "127.0.0.1:3317:3306",
                       "--mount", f"type=volume,src={NAME}-data,dst=/var/lib/mysql",
                       "--mount", f"type=bind,src={runtime}/root-password,dst=/run/qa-root,readonly",
                       "--env", "MARIADB_ROOT_PASSWORD_FILE=/run/qa-root", IMAGE,
                       "--bind-address=0.0.0.0", "--default-time-zone=+00:00", "--event-scheduler=OFF")
    require(inspect(container)["Image"] == image["Id"], "Image identity mismatch")
    try:
        docker("start", container)
        for _ in range(60):
            ready = subprocess.run(["/usr/bin/docker", "exec", container, "healthcheck.sh", "--connect", "--innodb_initialized"], env=ENV, capture_output=True, timeout=10)
            if ready.returncode == 0:
                break
            time.sleep(2)
        else:
            raise RuntimeError("MariaDB readiness timeout; do not print credential-bearing container logs")
        transport = transport_ready(container)
        (runtime / "transport.json").write_text(json.dumps(transport))
        print(json.dumps(transport), flush=True)
        initialized = subprocess.run(["/usr/bin/docker", "exec", "-i", container, "sh", "-c",
                                      'export MYSQL_PWD="$(cat /run/qa-root)"; exec mariadb --user=root'],
                                     input=sql.encode(), env=ENV, capture_output=True, timeout=30)
        require(initialized.returncode == 0, "Schema/account initialization failed; preserve state")
        print("Disposable QA ready; private artifacts: " + str(runtime), flush=True)
        for mode, role in [("migrate", "migrator"), ("test", "phpunit")]:
            inspect(container)
            env = ENV | {"UIM_SIMPLE_MARIADB_QA": str(runtime), "UIM_SIMPLE_QA_ROLE": role,
                         "DB_PASSWORD": passwords[role]}
            result = subprocess.run(["/usr/bin/php", "-d", "zend.exception_ignore_args=1",
                                     str(ROOT / "scripts/qa/simple-mariadb-qa.php"), mode],
                                    cwd=ROOT, env=env, capture_output=True, timeout=900)
            # Raw errors may include query bindings; retain privately, do not echo them.
            (runtime / (mode + ".log")).write_bytes(result.stdout + result.stderr)
            print(f"{mode}: exit {result.returncode}; private log retained", flush=True)
            if mode == "test" and (runtime / "phpunit.xml").is_file():
                report = ET.parse(runtime / "phpunit.xml").getroot()
                cases = report.findall(".//testcase")
                summary = {"tests": len(cases), "failures": len(report.findall(".//testcase/failure")),
                           "errors": len(report.findall(".//testcase/error")), "skipped": len(report.findall(".//testcase/skipped"))}
                summary["failed_cases"] = [case.get("name") for case in cases if case.find("failure") is not None or case.find("error") is not None]
                (runtime / "summary.json").write_text(json.dumps(summary))
                print(json.dumps(summary), flush=True)
            require(result.returncode == 0, mode + " failed; stop and review sanitized results before any retry")
    finally:
        inspect(container)
        docker("stop", "--time", "20", container)
        print("Exact QA container stopped; volume/network/evidence retained. No disposal performed.", flush=True)
    os.close(lock)


if __name__ == "__main__":
    try:
        run()
    except Exception as error:
        print("STOP: " + str(error), file=sys.stderr)
        sys.exit(2)
