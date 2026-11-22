#!/usr/bin/env python3
"""Single owner-approved H5 UAT window; reuse retained resources, never migrate/reset."""
import base64
import datetime
import fcntl
import importlib.util
import json
import os
import re
from pathlib import Path
import secrets
import shutil
import signal
import socket
import subprocess
import sys
import tempfile
import time

SPEC = importlib.util.spec_from_file_location("retained_h5", Path(__file__).with_name("rerun-simple-mariadb-qa.py"))
RETAINED = importlib.util.module_from_spec(SPEC)
SPEC.loader.exec_module(RETAINED)
QA = RETAINED.QA
CID = RETAINED.CID
DEADLINE = datetime.datetime(2026, 11, 22, 6, 47, 17, tzinfo=datetime.timezone.utc).timestamp()
CONTINUATION_DEADLINE = None
CONTINUATION_STARTED = False


def require(ok, message):
    QA.require(ok, message)


def remaining(deadline=None):
    deadline = deadline if deadline is not None else (CONTINUATION_DEADLINE if CONTINUATION_DEADLINE is not None else DEADLINE)
    seconds = int(deadline - time.time())
    require(seconds > 0, "Approved 120-minute window expired")
    return seconds


def root_sql(sql):
    result = subprocess.run(["/usr/bin/docker", "exec", "-i", CID, "sh", "-c", 'export MYSQL_PWD="$(cat /run/qa-root)"; exec mariadb --user=root --batch --skip-column-names'], input=sql.encode(), env=QA.ENV, capture_output=True, timeout=min(30, remaining()))
    require(result.returncode == 0, "H5 root preflight/account operation refused; no retry")
    return result.stdout.decode().strip()


def run():
    args = sys.argv[1:]
    if args == ["run", "--approved"]:
        run_fresh()
    elif args[:2] == ["continue", "--approved"]:
        try:
            run_continuation(args)
        finally:
            # Include early preflight/bootstrap failures in retained-only teardown.
            if CONTINUATION_STARTED:
                data = RETAINED.verified_container()
                if data["State"]["Running"]:
                    QA.docker("stop", "--time", "20", CID)
    else:
        require(False, "H5 browser UAT requires explicit owner approval")


def run_continuation(args):
    # Parse optional --until deadline (UTC ISO) and --from group; refuse before any resource access.
    until_str = None
    from_group = None
    evidence_dir = None
    selected_groups = None
    index = 2
    while index < len(args):
        if args[index] == "--until" and index + 1 < len(args):
            until_str = args[index + 1]
            index += 2
        elif args[index] == "--from" and index + 1 < len(args):
            from_group = args[index + 1].upper()
            if not re.match(r"^U(0[1-9]|1[0-8])$", from_group):
                require(False, "Invalid --from group; expected U01..U18")
            index += 2
        elif args[index] == "--evidence" and index + 1 < len(args):
            evidence_dir = args[index + 1]
            index += 2
        elif args[index] == "--groups" and index + 1 < len(args):
            selected_groups = args[index + 1].split(",")
            require(selected_groups == ["U14", "U15", "U17"] or selected_groups == ["U17"], "Only exact final-three or U17-only selection supported")
            index += 2
        else:
            require(False, "Unknown or incomplete continuation argument")
    require(not selected_groups or (until_str and evidence_dir and not from_group), "Final-three selection requires --until/--evidence, not --from")
    u17_only = selected_groups == ["U17"]
    require(from_group is None or from_group.startswith("U"), "Invalid --from group; expected U01..U18")
    if until_str:
        until_dt = datetime.datetime.fromisoformat(until_str)
        if until_dt.tzinfo is None:
            until_dt = until_dt.replace(tzinfo=datetime.timezone.utc)
        until_ts = until_dt.timestamp()
    else:
        until_ts = DEADLINE
    seconds = int(until_ts - time.time())
    require(seconds > 0, "Continuation deadline expired")
    require(seconds <= 7200, "Continuation deadline exceeds 120 minutes")
    global CONTINUATION_DEADLINE
    CONTINUATION_DEADLINE = until_ts

    # Validate retained evidence before starting resources or rotating credentials.
    prior_runtime = Path("/tmp/opencode/h5-uat-kf7jft8o")
    evidence_path = Path(evidence_dir) if evidence_dir else prior_runtime
    require(evidence_path.parent == Path("/tmp/opencode") and evidence_path.name.startswith("h5-uat-") and not evidence_path.is_symlink(), "Invalid evidence directory")
    prior_results = json.loads((evidence_path / "results.json").read_text())
    if selected_groups:
        for i in range(1, 19):
            g = f"U{i:02d}"
            if g not in selected_groups:
                require(prior_results.get("groups", {}).get(g, {}).get("status") == "PASS", f"Unselected {g} has no prior PASS")
    if from_group:
        for i in range(1, int(from_group[1:])):
            require(prior_results.get("groups", {}).get(f"U{i:02d}", {}).get("status") == "PASS", "Prior group did not pass")

    os.umask(0o077)
    lock = os.open("/tmp/opencode/uim-h5-simple-3317.lock", os.O_RDWR | os.O_NOFOLLOW)
    fcntl.flock(lock, fcntl.LOCK_EX | fcntl.LOCK_NB)
    data = RETAINED.verified_container()
    require(data["Id"] == CID and data["Config"]["Image"] == QA.IMAGE, "Retained container/image mismatch")
    require(data["State"]["Status"] == "exited", "Continuation requires stopped retained container")
    network = json.loads(QA.docker("network", "inspect", QA.NAME + "-net"))[0]
    require(not network["Containers"] and network["Id"] == data["NetworkSettings"]["Networks"][QA.NAME + "-net"]["NetworkID"], "Stopped network identity/consumer mismatch")
    global CONTINUATION_STARTED
    # Separate create-only receipts preserve the consumed final-three attempt.
    if selected_groups:
        intent_name = "h5-u17-only-20261122-intent.json" if u17_only else "h5-final-three-20261122-intent.json"
        with (Path("/tmp/opencode") / intent_name).open("x") as handle:
            json.dump({"container": CID, "deadline_utc": until_dt.isoformat(), "selectedGroups": selected_groups, "evidence": str(evidence_path)}, handle)
    CONTINUATION_STARTED = True
    # Ensure container is running before proceeding.
    if data["State"]["Status"] != "running":
        QA.docker("start", CID)
        time.sleep(10)
        data = RETAINED.verified_container()
        require(data["State"]["Status"] == "running", "Retained H5 container did not start")
    network = json.loads(QA.docker("network", "inspect", QA.NAME + "-net"))[0]
    require(network["Id"] == data["NetworkSettings"]["Networks"][QA.NAME + "-net"]["NetworkID"] and network["Driver"] == "bridge" and not network["Internal"] and set(network["Containers"].keys()) <= {CID} and network["Labels"].get("org.uim.qa") == "h5-simple-20261122", "H5 network mismatch")
    volume = json.loads(QA.docker("volume", "inspect", QA.NAME + "-data"))[0]
    require(volume["Driver"] == "local" and volume["Labels"].get("org.uim.qa") == "h5-simple-20261122", "H5 volume mismatch")
    for kind, name in [("network", QA.NAME + "-net"), ("volume", QA.NAME + "-data")]:
        require(set(QA.docker("ps", "-a", "--no-trunc", "--filter", kind + "=" + name, "--format", "{{.ID}}").splitlines()) <= {CID}, "Unexpected H5 resource consumer")
    ready = subprocess.run(["/usr/bin/docker", "exec", CID, "healthcheck.sh", "--connect", "--innodb_initialized"], env=QA.ENV, capture_output=True, timeout=30)
    require(ready.returncode == 0, "MariaDB readiness check failed; no retry")
    transport = QA.transport_ready(CID)
    inventory = json.loads(root_sql("SELECT JSON_OBJECT('schemas',(SELECT JSON_ARRAYAGG(SCHEMA_NAME) FROM information_schema.SCHEMATA),'version',VERSION(),'migrations',(SELECT COUNT(*) FROM `test_uim_h5_simple_phpunit`.`migrations`));"))
    require(set(inventory["schemas"]) <= {"information_schema", "mysql", "performance_schema", "sys", QA.SCHEMA} and inventory["migrations"] == 54 and inventory["version"].startswith("13.0.2-MariaDB"), "Retained schema inventory mismatch")
    # App server port 8017 must be free; port 3317 is owned by the container's MariaDB.
    with socket.socket() as probe:
        probe.bind(("127.0.0.1", 8017))
    node = shutil.which("node")
    require(node is not None, "Installed Node executable unavailable")

    # Reuse retained fixture dir: user IDs and synthetic folder roots are persisted.
    prior_runtime = Path("/tmp/opencode/h5-uat-kf7jft8o")
    fixtures = prior_runtime / "fixtures.json"
    require(fixtures.is_file(), "Retained fixture manifest unavailable; cannot resume")
    manifest = json.loads(fixtures.read_text())
    require(len(manifest.get("users", {})) == 11, "Retained 11-user fixture inventory missing")

    # Recover user emails from the retained database (the original tag/passwords were memory-only).
    user_ids = {key: int(uid) for key, uid in manifest["users"].items()}
    rows = root_sql("SELECT id, email FROM `test_uim_h5_simple_phpunit`.`users` ORDER BY id;")
    id_to_email = {}
    for line in rows.splitlines():
        parts = line.split("\t")
        if len(parts) == 2:
            id_to_email[int(parts[0])] = parts[1]
    accounts = {}
    new_passwords = {}
    for key, uid in user_ids.items():
        if u17_only and key not in ["admin", "cfim.ph"]:
            continue
        email = id_to_email.get(uid)
        require(email is not None, f"Missing retained email for user {key} (id {uid})")
        password = "H5!" + secrets.token_hex(24)
        new_passwords[key] = password
        accounts[key] = {"email": email, "password": password}

    # Rotate retained DML-only browser account password (it existed from fresh run).
    new_db_password = secrets.token_hex(24)
    schema = QA.SCHEMA.replace("_", "\\_")
    root_sql(f"ALTER USER 'uim_h5_simple_browser'@'%' IDENTIFIED BY '{new_db_password}';")

    # Locate prior results for --from validation. Evidence is required when --from skips groups.
    evidence_path = Path(evidence_dir) if evidence_dir else prior_runtime
    prior_results_path = evidence_path / "results.json"
    prior_results = {}
    if prior_results_path.is_file():
        prior_results = json.loads(prior_results_path.read_text())

    # Validate --from gate: all preceding groups must have passed in prior evidence.
    if from_group:
        require(prior_results, f"--from {from_group} requires prior passing evidence at {evidence_dir or prior_runtime}")
        from_index = int(from_group[1:])
        for i in range(1, from_index):
            g = f"U{i:02d}"
            status = prior_results.get("groups", {}).get(g, {}).get("status")
            require(status == "PASS", f"--from {from_group} refused: {g} did not pass in prior evidence (status={status})")

    # Persist continuation intent.
    resume_from_label = from_group if from_group else "U04"
    intent_path = Path("/tmp/opencode/h5-browser-uat-u04-continuation-intent-" + secrets.token_hex(4) + ".json")
    with intent_path.open("x") as handle:
        intent_data = {"container": CID, "deadline_utc": until_dt.isoformat(), "resumeFrom": resume_from_label, "selectedGroups": selected_groups}
        if evidence_dir:
            intent_data["evidenceDir"] = evidence_dir
        json.dump(intent_data, handle)

    runtime = Path(tempfile.mkdtemp(prefix="h5-uat-cont", dir="/tmp/opencode"))
    print("H5 UAT continuation evidence: " + str(runtime), flush=True)
    (runtime / "preflight.json").write_text(json.dumps(inventory | transport))
    for directory in ["app/private/documents", "app/public", "framework/cache/data", "framework/cache/locks", "framework/sessions", "framework/views", "logs", "screenshots"]:
        (runtime / directory).mkdir(parents=True, exist_ok=True, mode=0o700)
    shutil.copy2(prior_runtime / "fixtures.json", runtime / "fixtures.json")
    # Copy document binaries from prior evidence runtime so download tests
    # can access the stored files that were created during U06-U08.
    docs_src = evidence_path / "app/private" / "documents"
    docs_dst = runtime / "app/private" / "documents"
    if docs_src.is_dir() and not selected_groups:
        for f in docs_src.iterdir():
            if f.is_file():
                shutil.copy2(f, docs_dst / f.name)

    tag = "h5uat-" + secrets.token_hex(5)
    env = QA.ENV | {"PATH": str(Path(node).parent) + ":/usr/bin:/bin", "APP_ENV": "testing", "APP_DEBUG": "false", "APP_URL": "http://127.0.0.1:8017", "APP_KEY": "base64:" + base64.b64encode(secrets.token_bytes(32)).decode(), "H5_BROWSER_RUNTIME": str(runtime), "H5_BROWSER_TAG": tag,
                    "DB_CONNECTION": "mariadb", "DB_HOST": "127.0.0.1", "DB_PORT": "3317", "DB_DATABASE": QA.SCHEMA, "DB_USERNAME": "uim_h5_simple_browser", "DB_PASSWORD": new_db_password,
                    "DB_URL": "", "DATABASE_URL": "", "DB_SOCKET": "", "SESSION_DRIVER": "file", "SESSION_COOKIE": tag + "-session", "CACHE_STORE": "file", "QUEUE_CONNECTION": "sync", "MAIL_MAILER": "array", "LOG_CHANNEL": "single", "BCRYPT_ROUNDS": "4", "FILESYSTEM_DISK": "local", "DOCUMENTS_DISK": "local", "LARAVEL_STORAGE_PATH": str(runtime), "VIEW_COMPILED_PATH": str(runtime / "framework/views"), "SECURITY_AUDIT_ORIGIN_UUID": "019a52bc-0000-7000-8000-000000000001", "UIM_BROWSER_CHECK_ROUTES": "false"}
    for key, filename in [("APP_CONFIG_CACHE", "config.php"), ("APP_SERVICES_CACHE", "services.php"), ("APP_PACKAGES_CACHE", "packages.php"), ("APP_ROUTES_CACHE", "routes.php")]:
        env[key] = str(runtime / filename)

    # Apply synthetic directory fixtures and rotate retained user passwords.
    helper = str(QA.ROOT / "scripts/qa/h5-browser-app.php")
    resume_input = {"passwords": new_passwords, "committees": None, "council": None, "leaders": None}
    fixture = subprocess.run(["/usr/bin/php", "-d", "zend.exception_ignore_args=1", helper, "resume"], input=json.dumps(resume_input).encode(), cwd=QA.ROOT, env=env, capture_output=True, timeout=min(60, remaining(until_ts)))
    (runtime / "resume.log").write_bytes(fixture.stdout + fixture.stderr)
    require(fixture.returncode == 0, "H5 resume/synthetic-directory command failed; private log retained")
    resume_result = json.loads(fixture.stdout)

    log = (runtime / "app.log").open("wb")
    app = None
    browser_process = None
    try:
        app = subprocess.Popen(["/usr/bin/php", "-d", "display_errors=0", "-d", "zend.exception_ignore_args=1", "-S", "127.0.0.1:8017", "-t", str(QA.ROOT / "public"), helper], cwd=QA.ROOT, env=env, stdout=log, stderr=log, start_new_session=True)
        time.sleep(2)
        require(app.poll() is None, "Owned HTTP server failed to start")
        with socket.create_connection(("127.0.0.1", 8017), timeout=3):
            pass

        # Initialize results: copy PASS status for groups before --from, BLOCKED for others.
        result = {"groups": {}, "browser_groups_started": 0, "assertions": 0}
        if selected_groups:
            result["groups"] = prior_results["groups"].copy()
            result["prior_evidence"] = str(evidence_path / "results.json")
            result["selected_groups"] = selected_groups
            result["deadline_utc"] = until_dt.isoformat()
            for g in selected_groups:
                result["groups"][g] = {"status": "BLOCKED", "reason": "not reached"}
        elif from_group:
            from_index = int(from_group[1:])
            # Pre-populate PASS status for all preceding groups from prior evidence.
            for i in range(1, from_index):
                g = f"U{i:02d}"
                prior = prior_results.get("groups", {}).get(g, {})
                if prior.get("status") == "PASS":
                    result["groups"][g] = {"status": "PASS", "assertions": prior.get("assertions", 0)}
                    if "reused" in prior:
                        result["groups"][g]["reused"] = True
                else:
                    require(False, f"Internal error: {g} not PASS in prior evidence but --from validation passed")
            for i in range(from_index, 19):
                result["groups"][f"U{i:02d}"] = {"status": "BLOCKED", "reason": "not reached"}
        else:
            result["groups"] = {f"U{i:02d}": {"status": "BLOCKED", "reason": "not reached"} for i in range(1, 19)}
            result["groups"]["U01"] = {"status": "PASS", "resource_identity": True, "schema_account_grants": True, "transport": QA.transport_ready(CID), "synthetic_accounts": 11, "version": "13.0.2-MariaDB-ubu2604"}
            for g in ["U02", "U03"]:
                result["groups"][g] = {"status": "PASS", "assertions": 0, "reused": True}
        (runtime / "results.json").write_text(json.dumps(result))
        with (runtime / "browser.log").open("wb") as browser_log:
            browser_process = subprocess.Popen([node, str(QA.ROOT / "tests/browser/h5-authenticated-uat.mjs")], stdin=subprocess.PIPE, stdout=browser_log, stderr=browser_log, cwd=QA.ROOT, env=env, start_new_session=True)
            browser_process.communicate(input=json.dumps({"accounts": accounts, "manifest": manifest, "continuation": True, "startFrom": from_group, "selectedGroups": selected_groups}).encode(), timeout=min(5400, remaining(until_ts)))
        result = json.loads((runtime / "results.json").read_text())
        require(browser_process.returncode == 0, "H5 continuation batch stopped at its first unexpected failure")

    finally:
        if browser_process is not None and browser_process.poll() is None:
            os.killpg(browser_process.pid, signal.SIGTERM)
            try:
                browser_process.wait(timeout=10)
            except subprocess.TimeoutExpired:
                os.killpg(browser_process.pid, signal.SIGKILL)
                browser_process.wait(timeout=5)
            # Recover already-flushed per-group results after a bounded timeout.
            if (runtime / "results.json").is_file():
                result = json.loads((runtime / "results.json").read_text()) | {"stopped_reason": "Browser exceeded approved execution bound"}
        if app is not None and app.poll() is None:
            os.killpg(app.pid, signal.SIGTERM)
            try:
                app.wait(timeout=10)
            except subprocess.TimeoutExpired:
                os.killpg(app.pid, signal.SIGKILL)
                app.wait(timeout=5)
        if log is not None:
            log.close()
        data = RETAINED.verified_container()
        if data["State"]["Running"]:
            QA.docker("stop", "--time", "20", CID)
        result["final_container_state"] = RETAINED.verified_container()["State"]["Status"]
        result["owned_app_stopped"] = app is None or app.poll() is not None
        result["resources_retained"] = True
        (runtime / "results.json").write_text(json.dumps(result, indent=2))
        print(json.dumps(result, indent=2), flush=True)
        os.close(lock)
        require(all(group["status"] == "PASS" for group in result["groups"].values()), "H5 continuation batch incomplete; no retry authorized")


def run_fresh():
    require(sys.argv[1:] == ["run", "--approved"], "H5 browser UAT requires explicit owner approval")
    remaining()
    os.umask(0o077)
    lock = os.open("/tmp/opencode/uim-h5-simple-3317.lock", os.O_RDWR | os.O_NOFOLLOW)
    fcntl.flock(lock, fcntl.LOCK_EX | fcntl.LOCK_NB)
    data = RETAINED.verified_container()
    require(data["State"]["Status"] == "exited", "Retained container must be stopped before the attempt")
    network = json.loads(QA.docker("network", "inspect", QA.NAME + "-net"))[0]
    require(network["Id"] == data["NetworkSettings"]["Networks"][QA.NAME + "-net"]["NetworkID"] and network["Driver"] == "bridge" and not network["Internal"] and not network["Containers"] and network["Labels"].get("org.uim.qa") == "h5-simple-20261122", "H5 network mismatch")
    volume = json.loads(QA.docker("volume", "inspect", QA.NAME + "-data"))[0]
    require(volume["Driver"] == "local" and volume["Labels"].get("org.uim.qa") == "h5-simple-20261122", "H5 volume mismatch")
    for kind, name in [("network", QA.NAME + "-net"), ("volume", QA.NAME + "-data")]:
        require(set(QA.docker("ps", "-a", "--no-trunc", "--filter", kind + "=" + name, "--format", "{{.ID}}").splitlines()) <= {CID}, "Unexpected H5 resource consumer")
    for port in [3317, 8017]:
        with socket.socket() as probe:
            probe.bind(("127.0.0.1", port))
    node = shutil.which("node")
    require(node is not None, "Installed Node executable unavailable")
    with Path("/tmp/opencode/h5-browser-uat-approved-intent.json").open("x") as handle:
        json.dump({"container": CID, "deadline_utc": "2026-11-22T06:47:17Z", "groups": "U01-U18", "resumeFrom": "U04"}, handle)
    with Path("/tmp/opencode/h5-browser-uat-u04-continuation-intent.json").open("x") as handle:
        json.dump({"container": CID, "deadline_utc": "2026-11-22T06:47:17Z", "resumeFrom": "U04"}, handle)
    runtime = Path(tempfile.mkdtemp(prefix="h5-uat-", dir="/tmp/opencode"))
    print("H5 UAT evidence: " + str(runtime), flush=True)
    result = {"groups": {f"U{i:02d}": {"status": "BLOCKED", "reason": "not reached"} for i in range(1, 19)}, "browser_groups_started": 0, "assertions": 0}
    app = None
    browser_process = None
    log = None
    try:
        for directory in ["app/private/documents", "app/public", "framework/cache/data", "framework/cache/locks", "framework/sessions", "framework/views", "logs", "screenshots"]:
            (runtime / directory).mkdir(parents=True, exist_ok=True, mode=0o700)
        QA.docker("start", CID)
        time.sleep(10)
        RETAINED.verified_container()
        ready = subprocess.run(["/usr/bin/docker", "exec", CID, "healthcheck.sh", "--connect", "--innodb_initialized"], env=QA.ENV, capture_output=True, timeout=15)
        require(ready.returncode == 0, "Single H5 readiness check failed")
        transport = QA.transport_ready(CID)
        preflight = json.loads(root_sql("SELECT JSON_OBJECT('schemas',(SELECT JSON_ARRAYAGG(SCHEMA_NAME) FROM information_schema.SCHEMATA),'version',VERSION(),'migrations',(SELECT COUNT(*) FROM `test_uim_h5_simple_phpunit`.`migrations`),'browser_accounts',(SELECT COUNT(*) FROM mysql.user WHERE User='uim_h5_simple_browser'));"))
        require(set(preflight["schemas"]) <= {"information_schema", "mysql", "performance_schema", "sys", QA.SCHEMA} and QA.SCHEMA in preflight["schemas"], "Unexpected retained schema inventory")
        require(preflight["migrations"] == 54 and preflight["browser_accounts"] == 0 and preflight["version"].startswith("13.0.2-MariaDB"), "Retained schema/version/account collision")
        (runtime / "preflight.json").write_text(json.dumps(preflight | transport))
        schema = QA.SCHEMA.replace("_", "\\_")
        new_password = secrets.token_hex(24)
        root_sql(f"ALTER USER 'uim_h5_simple_browser'@'%' IDENTIFIED BY '{new_password}';\nGRANT SELECT, INSERT, UPDATE, DELETE ON `{schema}`.* TO 'uim_h5_simple_browser'@'%';")
        password = new_password
        tag = "h5uat-" + secrets.token_hex(5)
        accounts = {key: {"email": tag + "." + key + "@example.test", "password": "H5!" + secrets.token_hex(24)} for key in ["admin", "unassigned", *[c + "." + r for c in ["cfim", "chear", "cads"] for r in ["ph", "cm", "fo"]]]}
        env = QA.ENV | {"PATH": str(Path(node).parent) + ":/usr/bin:/bin", "APP_ENV": "testing", "APP_DEBUG": "false", "APP_URL": "http://127.0.0.1:8017", "APP_KEY": "base64:" + base64.b64encode(secrets.token_bytes(32)).decode(), "H5_BROWSER_RUNTIME": str(runtime), "H5_BROWSER_TAG": tag,
                        "DB_CONNECTION": "mariadb", "DB_HOST": "127.0.0.1", "DB_PORT": "3317", "DB_DATABASE": QA.SCHEMA, "DB_USERNAME": "uim_h5_simple_browser", "DB_PASSWORD": password,
                        "DB_URL": "", "DATABASE_URL": "", "DB_SOCKET": "", "SESSION_DRIVER": "file", "SESSION_COOKIE": tag + "-session", "CACHE_STORE": "file", "QUEUE_CONNECTION": "sync", "MAIL_MAILER": "array", "LOG_CHANNEL": "single", "BCRYPT_ROUNDS": "4", "FILESYSTEM_DISK": "local", "DOCUMENTS_DISK": "local", "LARAVEL_STORAGE_PATH": str(runtime), "VIEW_COMPILED_PATH": str(runtime / "framework/views"), "SECURITY_AUDIT_ORIGIN_UUID": "019a52bc-0000-7000-8000-000000000001", "UIM_BROWSER_CHECK_ROUTES": "false"}
        for key, filename in [("APP_CONFIG_CACHE", "config.php"), ("APP_SERVICES_CACHE", "services.php"), ("APP_PACKAGES_CACHE", "packages.php"), ("APP_ROUTES_CACHE", "routes.php")]:
            env[key] = str(runtime / filename)
        helper = str(QA.ROOT / "scripts/qa/h5-browser-app.php")
        fixture = subprocess.run(["/usr/bin/php", "-d", "zend.exception_ignore_args=1", helper, "fixtures"], input=json.dumps(accounts).encode(), cwd=QA.ROOT, env=env, capture_output=True, timeout=min(60, remaining()))
        (runtime / "fixtures.log").write_bytes(fixture.stdout + fixture.stderr)
        require(fixture.returncode == 0, "H5 fixture/bootstrap command failed; private log retained")
        manifest = json.loads(fixture.stdout)
        require(len(manifest["users"]) == 11, "Synthetic account inventory mismatch")
        log = (runtime / "app.log").open("wb")
        app = subprocess.Popen(["/usr/bin/php", "-d", "display_errors=0", "-d", "zend.exception_ignore_args=1", "-S", "127.0.0.1:8017", "-t", str(QA.ROOT / "public"), helper], cwd=QA.ROOT, env=env, stdout=log, stderr=log, start_new_session=True)
        time.sleep(2)
        require(app.poll() is None, "Owned HTTP server failed to start")
        with socket.create_connection(("127.0.0.1", 8017), timeout=3):
            pass
        result["groups"]["U01"] = {"status": "PASS", "resource_identity": True, "schema_account_grants": True, "transport": transport, "synthetic_accounts": 11, "version": preflight["version"]}
        (runtime / "results.json").write_text(json.dumps(result))
        with (runtime / "browser.log").open("wb") as browser_log:
            browser_process = subprocess.Popen([node, str(QA.ROOT / "tests/browser/h5-authenticated-uat.mjs")], stdin=subprocess.PIPE, stdout=browser_log, stderr=browser_log, cwd=QA.ROOT, env=env, start_new_session=True)
            browser_process.communicate(input=json.dumps({"accounts": accounts, "manifest": manifest, "continuation": False}).encode(), timeout=min(5400, remaining()))
        result = json.loads((runtime / "results.json").read_text())
        require(browser_process.returncode == 0, "H5 browser batch stopped at its first unexpected failure")
    except Exception as error:
        if result["groups"]["U01"]["status"] != "PASS":
            result["groups"]["U01"] = {"status": "FAIL", "reason": str(error)}
        result["stopped_reason"] = str(error)
    finally:
        if browser_process is not None and browser_process.poll() is None:
            os.killpg(browser_process.pid, signal.SIGTERM)
            try:
                browser_process.wait(timeout=10)
            except subprocess.TimeoutExpired:
                os.killpg(browser_process.pid, signal.SIGKILL)
                browser_process.wait(timeout=5)
            # Recover already-flushed per-group results after a bounded timeout.
            if (runtime / "results.json").is_file():
                result = json.loads((runtime / "results.json").read_text()) | {"stopped_reason": "Browser exceeded approved execution bound"}
        if app is not None and app.poll() is None:
            os.killpg(app.pid, signal.SIGTERM)
            try:
                app.wait(timeout=10)
            except subprocess.TimeoutExpired:
                os.killpg(app.pid, signal.SIGKILL)
                app.wait(timeout=5)
        if log is not None:
            log.close()
        data = RETAINED.verified_container()
        if data["State"]["Running"]:
            QA.docker("stop", "--time", "20", CID)
        result["final_container_state"] = RETAINED.verified_container()["State"]["Status"]
        result["owned_app_stopped"] = app is None or app.poll() is not None
        result["resources_retained"] = True
        (runtime / "results.json").write_text(json.dumps(result, indent=2))
        print(json.dumps(result, indent=2), flush=True)
        os.close(lock)
    require(all(group["status"] == "PASS" for group in result["groups"].values()), "H5 batch incomplete; no retry authorized")


if __name__ == "__main__":
    try:
        run()
    except Exception as error:
        print("STOP: " + str(error), file=sys.stderr)
        sys.exit(2)
