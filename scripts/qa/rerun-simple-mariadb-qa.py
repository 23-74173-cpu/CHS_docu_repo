#!/usr/bin/env python3
"""One approved retained-container PHPUnit batch; no provisioning or migration."""
import fcntl
import importlib.util
import json
import os
from pathlib import Path
import secrets
import subprocess
import sys
import tempfile
import time
import xml.etree.ElementTree as ET

SPEC = importlib.util.spec_from_file_location("simple_qa", Path(__file__).with_name("simple-mariadb-qa.py"))
QA = importlib.util.module_from_spec(SPEC)
SPEC.loader.exec_module(QA)
CID = "4bdc3f4e422cd837556904ad9d42f2b3b3593c4dde5775fae189994921a5c3ec"
PREVIOUS = Path("/tmp/opencode/h5-simple-g4fhy2al")


def verified_container():
    data = QA.inspect(CID)
    QA.require(data["Id"] == CID and data["Config"]["Image"] == QA.IMAGE, "Retained container/image mismatch")
    mounts = data["Mounts"]
    QA.require(len(mounts) == 2 and any(m["Type"] == "volume" and m["Name"] == QA.NAME + "-data" and m["Destination"] == "/var/lib/mysql" for m in mounts), "Retained volume mismatch")
    QA.require(any(m["Type"] == "bind" and m["Source"] == str(PREVIOUS / "root-password") and m["Destination"] == "/run/qa-root" and not m["RW"] for m in mounts), "Retained credential mount metadata mismatch")
    return data


def run():
    QA.require(sys.argv[1:] == ["run", "--approved"], "Retained rerun requires explicit owner approval: run --approved")
    os.umask(0o077)
    lock = os.open("/tmp/opencode/uim-h5-simple-3317.lock", os.O_RDWR | os.O_NOFOLLOW)
    fcntl.flock(lock, fcntl.LOCK_EX | fcntl.LOCK_NB)
    data = verified_container()
    QA.require(data["State"]["Status"] == "exited" and PREVIOUS.is_dir(), "Retained stopped state/evidence mismatch")
    network = json.loads(QA.docker("network", "inspect", QA.NAME + "-net"))[0]
    QA.require(network["Id"] == data["NetworkSettings"]["Networks"][QA.NAME + "-net"]["NetworkID"] and network["Driver"] == "bridge" and not network["Internal"] and not network["Containers"] and network["Labels"].get("org.uim.qa") == QA.LABEL.split("=", 1)[1], "Retained network mismatch")
    for kind, name in [("network", QA.NAME + "-net"), ("volume", QA.NAME + "-data")]:
        consumers = set(QA.docker("ps", "-a", "--no-trunc", "--filter", kind + "=" + name, "--format", "{{.ID}}").splitlines())
        QA.require(consumers <= {CID}, "Unexpected retained resource consumer")
    volume = json.loads(QA.docker("volume", "inspect", QA.NAME + "-data"))[0]
    QA.require(volume["Driver"] == "local" and volume["Labels"].get("org.uim.qa") == QA.LABEL.split("=", 1)[1], "Retained volume ownership mismatch")
    with QA.socket.socket() as probe:
        probe.bind(("127.0.0.1", 3317))
    # Create-only intent blocks silent replay; it is not an authorization issuer.
    with Path("/tmp/opencode/h5-simple-retained-rerun-intent.json").open("x") as handle:
        json.dump({"container": CID, "operation": "retained-phpunit-once"}, handle)
    runtime = Path(tempfile.mkdtemp(prefix="h5-simple-", dir="/tmp/opencode"))
    for directory in ["app/private", "app/public", "framework/cache", "framework/sessions", "framework/views", "logs"]:
        (runtime / directory).mkdir(parents=True, exist_ok=True, mode=0o700)
    print("Retained QA evidence: " + str(runtime), flush=True)
    try:
        QA.docker("start", CID)
        time.sleep(10)
        verified_container()
        ready = subprocess.run(["/usr/bin/docker", "exec", CID, "healthcheck.sh", "--connect", "--innodb_initialized"], env=QA.ENV, capture_output=True, timeout=15)
        QA.require(ready.returncode == 0, "Single readiness check failed; no retry")
        transport = QA.transport_ready(CID)
        (runtime / "transport.json").write_text(json.dumps(transport))
        password = secrets.token_hex(24)
        # Root credential is consumed only inside the exact retained container.
        rotated = subprocess.run(["/usr/bin/docker", "exec", "-i", CID, "sh", "-c", 'export MYSQL_PWD="$(cat /run/qa-root)"; exec mariadb --user=root'],
                                 input=f"ALTER USER 'uim_h5_simple_phpunit'@'%' IDENTIFIED BY '{password}';\n".encode(), env=QA.ENV, capture_output=True, timeout=30)
        QA.require(rotated.returncode == 0, "Synthetic PHPUnit password rotation failed; no retry")
        env = QA.ENV | {"UIM_SIMPLE_MARIADB_QA": str(runtime), "UIM_SIMPLE_QA_ROLE": "phpunit", "DB_PASSWORD": password}
        result = subprocess.run(["/usr/bin/php", "-d", "zend.exception_ignore_args=1", str(QA.ROOT / "scripts/qa/simple-mariadb-qa.php"), "test"], cwd=QA.ROOT, env=env, capture_output=True, timeout=900)
        (runtime / "test.log").write_bytes(result.stdout + result.stderr)
        QA.require((runtime / "phpunit.xml").is_file(), "PHPUnit produced no result report; preserve private log")
        report = ET.parse(runtime / "phpunit.xml").getroot()
        suite = report.find("testsuite")
        QA.require(suite is not None, "Unexpected PHPUnit report format")
        summary = {key: int(suite.get(key, "0")) for key in ["tests", "assertions", "failures", "errors", "skipped"]}
        summary["exit_code"] = result.returncode
        (runtime / "summary.json").write_text(json.dumps(summary))
        print(json.dumps(summary), flush=True)
        QA.require(result.returncode == 0, "Retained PHPUnit batch failed; stop without repair/retry")
    finally:
        current = verified_container()
        if current["State"]["Running"]:
            QA.docker("stop", "--time", "20", CID)
        QA.require(not verified_container()["State"]["Running"], "Retained container stop not confirmed")
        print("Exact retained H5 container stopped; all resources and previous/new evidence retained.", flush=True)
    os.close(lock)


if __name__ == "__main__":
    try:
        run()
    except Exception as error:
        print("STOP: " + str(error), file=sys.stderr)
        sys.exit(2)
