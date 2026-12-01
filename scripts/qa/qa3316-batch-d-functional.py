#!/usr/bin/env python3
"""Owner-approved entry point for the isolated Batch D PHPUnit lane."""

import base64
import hashlib
import json
import os
import re
import secrets
import stat
import subprocess
import sys
import time
from pathlib import Path


ROOT = Path(__file__).resolve().parents[2]
SECRET_DIR = Path.home() / ".local/share/uim-qa/uim-mysql-qa-3316-20261111"
HANDOFF = "credentials.env"
APPROVAL = "batch-d-functional.approved"
CONTAINER = "uim-mysql-qa-3316-20261111"
PORT = "3316"
DATABASE = "test_uim_qa3316_phpunit"
USERNAME = "uim_qa_phpunit"
PINNED_SOURCES = (
    "scripts/qa/qa3316-batch-d-functional.py",
    "scripts/qa/test-phpunit.sh",
    "scripts/qa/preflight.sh",
)
SESSION_FILTER = (
    "/(test_revoked_session_does_not_resume_when_a_stale_cached_session_id_exists|"
    "test_personal_folder_deletion_is_policy_checked_password_checked_and_audited)/"
)
REQUIRED_HANDOFF = {
    "UIM_QA_CONTAINER",
    "UIM_QA_PORT",
    "UIM_QA_EXPECTED_PORT",
    "UIM_QA_SERVER_UUID",
    "UIM_QA_MYSQL_VERSION",
    "UIM_QA_IMAGE",
    "UIM_QA_PHPUNIT_DB",
    "UIM_QA_PHPUNIT_USERNAME",
    "UIM_QA_PHPUNIT_PASSWORD",
}


class Refusal(Exception):
    pass


CURRENT_STAGE = "startup"


def require(condition, reason):
    if not condition:
        raise Refusal(reason)


def open_private_directory(directory: Path) -> int:
    require(directory.is_absolute() and Path(os.path.normpath(directory)) == directory,
            "private directory path is not canonical and absolute")
    fd = os.open("/", os.O_RDONLY | os.O_DIRECTORY | os.O_NOFOLLOW)
    try:
        for component in directory.parts[1:]:
            next_fd = os.open(component, os.O_RDONLY | os.O_DIRECTORY | os.O_NOFOLLOW, dir_fd=fd)
            os.close(fd)
            fd = next_fd
            info = os.fstat(fd)
            require(info.st_uid in (0, os.getuid()), "private directory path has an unexpected owner")
            require(not (info.st_mode & 0o022) or (info.st_uid == 0 and info.st_mode & stat.S_ISVTX),
                    "private directory path contains a writable component")
        info = os.fstat(fd)
        require(stat.S_ISDIR(info.st_mode) and info.st_uid == os.getuid() and stat.S_IMODE(info.st_mode) == 0o700,
                "private directory must be owner-owned mode 700")
        return fd
    except BaseException:
        os.close(fd)
        raise


def read_private_file(directory: Path, name: str, maximum: int = 65536) -> bytes:
    directory_fd = open_private_directory(directory)
    fd = os.open(name, os.O_RDONLY | os.O_NOFOLLOW | os.O_NONBLOCK, dir_fd=directory_fd)
    os.close(directory_fd)
    try:
        before = os.fstat(fd)
        require(stat.S_ISREG(before.st_mode) and before.st_uid == os.getuid(),
                f"private file {name} must be owner-owned and regular")
        require(stat.S_IMODE(before.st_mode) == 0o600 and before.st_nlink == 1 and before.st_size <= maximum,
                f"private file {name} must be mode 600, singly linked, and within size limit")
        data = os.read(fd, maximum + 1)
        after = os.fstat(fd)
        require(len(data) <= maximum and len(data) == before.st_size, f"private file {name} changed while reading")
        require((before.st_dev, before.st_ino, before.st_size, before.st_mtime_ns) ==
                (after.st_dev, after.st_ino, after.st_size, after.st_mtime_ns),
                f"private file {name} changed while reading")
        return data
    finally:
        os.close(fd)


def parse_handoff(raw: bytes) -> dict[str, str]:
    result: dict[str, str] = {}
    if b"\0" in raw:
        line_number = raw[:raw.index(b"\0")].count(b"\n") + 1
        raise Refusal(f"handoff line {line_number}: NUL byte")
    try:
        text = raw.decode("utf-8-sig")
    except UnicodeDecodeError as error:
        line_number = raw[:error.start].count(b"\n") + 1
        raise Refusal(f"handoff line {line_number}: invalid UTF-8") from error
    text = text.replace("\r\n", "\n")
    if "\r" in text:
        raise Refusal(f"handoff line {text[:text.index(chr(13))].count(chr(10)) + 1}: unsupported line ending")
    for line_number, line in enumerate(text.split("\n"), start=1):
        line = line.lstrip(" \t")
        if not line or line.startswith("#"):
            continue
        if line.startswith("export ") or line.startswith("export\t"):
            line = line[6:].lstrip(" \t")
        if "=" not in line:
            raise Refusal(f"handoff line {line_number}: invalid assignment")
        key, value = line.split("=", 1)
        if not re.fullmatch(r"[A-Z][A-Z0-9_]*", key):
            raise Refusal(f"handoff line {line_number}: invalid key")
        if key in result:
            raise Refusal(f"handoff line {line_number}: duplicate key")
        result[key] = value
    require(REQUIRED_HANDOFF <= result.keys(), "private handoff is missing required QA fields")
    require(result["UIM_QA_CONTAINER"] == CONTAINER, "private handoff container does not match the approved target")
    require(result["UIM_QA_PORT"] == PORT and result["UIM_QA_EXPECTED_PORT"] == PORT,
            "private handoff port does not match loopback 3316")
    require(result["UIM_QA_PHPUNIT_DB"] == DATABASE and result["UIM_QA_PHPUNIT_USERNAME"] == USERNAME,
            "private handoff PHPUnit identity does not match the approved target")
    require(bool(result["UIM_QA_PHPUNIT_PASSWORD"]), "private handoff PHPUnit password is empty")
    require(result["UIM_QA_MYSQL_VERSION"] == "8.0.45", "private handoff MySQL version is not 8.0.45")
    require(result["UIM_QA_IMAGE"].startswith("mysql:8.0.45@sha256:"), "private handoff image is not pinned MySQL 8.0.45")
    require(re.fullmatch(r"mysql:8\.0\.45@sha256:[a-f0-9]{64}", result["UIM_QA_IMAGE"]) is not None,
            "private handoff image digest is malformed")
    require(re.fullmatch(r"[0-9a-fA-F-]{36}", result["UIM_QA_SERVER_UUID"]) is not None,
            "private handoff server UUID is malformed")
    return result


def source_fingerprint() -> str:
    digest = hashlib.sha256()
    for relative in PINNED_SOURCES:
        path = ROOT / relative
        info = path.lstat()
        require(stat.S_ISREG(info.st_mode) and not path.is_symlink(),
                f"pinned source is missing, linked, or not regular: {relative}")
        data = path.read_bytes()
        digest.update(relative.encode("utf-8") + b"\0" + hashlib.sha256(data).digest())
    return digest.hexdigest()


def store_approval(directory: Path, fingerprint: str, response: str) -> None:
    require(response == "APPROVE CHS BATCH D FUNCTIONAL QA LAUNCHER", "owner confirmation did not match")
    require(re.fullmatch(r"[a-f0-9]{64}", fingerprint) is not None, "source fingerprint is invalid")
    directory_fd = open_private_directory(directory)
    try:
        os.stat(APPROVAL, dir_fd=directory_fd, follow_symlinks=False)
    except FileNotFoundError:
        pass
    else:
        os.close(directory_fd)
        raise Refusal("approval record already exists")
    payload = json.dumps({"source_sha256": fingerprint, "approved_at": int(time.time())}, separators=(",", ":")).encode()
    try:
        fd = os.open(APPROVAL, os.O_WRONLY | os.O_CREAT | os.O_EXCL | os.O_NOFOLLOW, 0o600, dir_fd=directory_fd)
        try:
            os.write(fd, payload)
            os.fsync(fd)
        finally:
            os.close(fd)
    finally:
        os.close(directory_fd)


def approve() -> int:
    global CURRENT_STAGE
    CURRENT_STAGE = "interactive owner approval"
    require(sys.stdin.isatty() and sys.stdout.isatty(), "approval requires terminal stdin and stdout")
    CURRENT_STAGE = "source fingerprint verification"
    fingerprint = source_fingerprint()
    sys.stdout.write("Review scripts/qa/qa3316-batch-d-functional.py and its pinned runner/preflight sources.\n")
    sys.stdout.write(f"Source fingerprint: {fingerprint}\n")
    sys.stdout.write("Type exactly: APPROVE CHS BATCH D FUNCTIONAL QA LAUNCHER\n> ")
    sys.stdout.flush()
    response = sys.stdin.readline().rstrip("\n")
    CURRENT_STAGE = "owner approval storage"
    store_approval(SECRET_DIR, fingerprint, response)
    print("Owner approval recorded; credentials were not opened.")
    return 0


def verify_approval() -> None:
    expected = source_fingerprint()
    raw = read_private_file(SECRET_DIR, APPROVAL, 4096)
    try:
        approval = json.loads(raw)
    except (json.JSONDecodeError, UnicodeDecodeError) as error:
        raise Refusal("owner approval record is invalid") from error
    require(isinstance(approval, dict) and approval.get("source_sha256") == expected,
            "owner approval source fingerprint does not match")
    require(type(approval.get("approved_at")) is int and approval["approved_at"] > 0,
            "owner approval timestamp is invalid")


def run(command: list[str], *, timeout: int = 30) -> str:
    try:
        result = subprocess.run(command, check=True, capture_output=True, text=True, timeout=timeout,
                                env={"PATH": "/usr/bin:/bin", "LANG": "C.UTF-8"})
    except (OSError, subprocess.SubprocessError) as error:
        raise Refusal("required QA identity check failed") from error
    return result.stdout.rstrip("\n")


def verify_container(fields: dict[str, str]) -> None:
    info = run(["/usr/bin/docker", "inspect", "--format", "{{.Name}}|{{.State.Running}}|{{.Config.Image}}|{{json .HostConfig.PortBindings}}", CONTAINER])
    parts = info.split("|", 3)
    require(len(parts) == 4 and parts[0] == "/" + CONTAINER and parts[1] == "true",
            "expected QA container is absent or stopped")
    require(parts[2] == fields["UIM_QA_IMAGE"], "QA container image does not match the approved image")
    try:
        bindings = json.loads(parts[3])
    except json.JSONDecodeError as error:
        raise Refusal("QA container port binding is invalid") from error
    require(bindings == {"3306/tcp": [{"HostIp": "127.0.0.1", "HostPort": PORT}]},
            "QA container is not bound exclusively to loopback port 3316")
    require(run(["/usr/bin/docker", "port", CONTAINER, "3306/tcp"]) == f"127.0.0.1:{PORT}",
            "Docker port inspection does not match loopback 3316")


def launch(mode: str) -> int:
    global CURRENT_STAGE
    CURRENT_STAGE = "source approval verification"
    verify_approval()
    CURRENT_STAGE = "private QA handoff validation"
    raw = read_private_file(SECRET_DIR, HANDOFF)
    fields = parse_handoff(raw)
    CURRENT_STAGE = "QA container identity verification"
    verify_container(fields)

    env = {
        "PATH": "/usr/bin:/bin",
        "LANG": "C.UTF-8",
        "APP_ENV": "testing",
        "APP_DEBUG": "false",
        "APP_KEY": "base64:" + base64.b64encode(secrets.token_bytes(32)).decode("ascii"),
        "DB_CONNECTION": "mysql",
        "DB_HOST": "127.0.0.1",
        "DB_PORT": PORT,
        "DB_DATABASE": DATABASE,
        "DB_USERNAME": USERNAME,
        "DB_PASSWORD": fields["UIM_QA_PHPUNIT_PASSWORD"],
        "UIM_QA_ROLE": "phpunit",
        "UIM_QA_PORT": PORT,
        "UIM_QA_EXPECTED_PORT": PORT,
        "UIM_QA_EXPECTED_CURRENT_USER": USERNAME + "@%",
        "UIM_QA_SERVER_UUID": fields["UIM_QA_SERVER_UUID"],
        "UIM_QA_MYSQL_VERSION": fields["UIM_QA_MYSQL_VERSION"],
        "UIM_QA_PHPUNIT_DB": DATABASE,
        "UIM_QA_PHPUNIT_USERNAME": USERNAME,
        "UIM_TEST_DISPOSABLE_DB": DATABASE,
        "UIM_QA_ALLOW_MIGRATIONS": "1",
        "UIM_QA_ALLOW_TESTS": "1",
        "MAIL_MAILER": "array",
        "QUEUE_CONNECTION": "database",
        "UIM_EMAIL_NOTIFICATIONS_ENABLED": "false",
        "SESSION_DRIVER": "array",
        "CACHE_STORE": "array",
        "DATABASE_URL": "",
        "DB_URL": "",
        "DB_SOCKET": "",
    }
    secrets_to_redact = [value for value in fields.values() if value]
    secrets_to_redact.append(env["APP_KEY"])
    if mode == "context":
        env["UIM_QA_BATCHD_CONTEXT_DIAGNOSTIC"] = "1"
        arguments = ["tests/Unit/BatchDFunctionalAcceptanceContextTest.php"]
    elif mode == "session":
        arguments = ["tests/Feature/BatchDProtectedActionsTest.php", "--filter", SESSION_FILTER]
    else:
        arguments = ["tests/Feature/BatchDProtectedActionsTest.php"]

    CURRENT_STAGE = "guarded PHPUnit runner"
    result = subprocess.run([str(ROOT / "scripts/qa/test-phpunit.sh"), *arguments], cwd=ROOT,
                            env=env, capture_output=True, text=True)
    output = result.stdout + result.stderr
    for secret in sorted(set(secrets_to_redact), key=len, reverse=True):
        output = output.replace(secret, "[REDACTED]")
    sys.stdout.write(output)
    return result.returncode


def main() -> int:
    if len(sys.argv) != 2 or sys.argv[1] not in {"approve", "context", "session", "functional"}:
        print("Usage: qa3316-batch-d-functional.py {approve|context|session|functional}", file=sys.stderr)
        return 2
    try:
        if sys.argv[1] == "approve":
            return approve()
        return launch(sys.argv[1])
    except (OSError, Refusal, KeyError, ValueError, subprocess.SubprocessError) as error:
        if isinstance(error, Refusal):
            message = str(error)
        elif isinstance(error, OSError):
            location = Path(error.filename).name if error.filename else "unspecified path"
            message = f"{CURRENT_STAGE} OS failure (errno {error.errno}, {location})"
        elif isinstance(error, KeyError):
            message = f"{CURRENT_STAGE} missing required field {error.args[0]}"
        else:
            message = f"{CURRENT_STAGE} value validation failed"
        print(f"Refusing Batch D QA launch: {message}", file=sys.stderr)
        return 2


if __name__ == "__main__":
    raise SystemExit(main())
