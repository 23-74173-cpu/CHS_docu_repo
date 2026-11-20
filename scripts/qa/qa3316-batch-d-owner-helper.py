#!/usr/bin/python3 -I
"""Phase 8.10 E2: owner-side Batch D execution helper.

This module is the reviewed, consolidated owner path for the isolated 3316 Batch D target.
It never arms the runner, never bypasses a guard and never retries. Every live action is
preceded by an explicit owner approval token, a target/source preflight and the existing
runner/lock/custody checks. The runner receives only an inherited owner-token descriptor for
the ledger transitions it is allowed to make; it can never read the token path or mint one.

Run through scripts/qa/qa3316-batch-d-owner-helper.sh from a trusted root shell. The helper
supports --dry-run for every live subcommand and has no database connection of its own.
"""

from __future__ import annotations

import base64
import dataclasses
import datetime as dt
import grp
import json
import os
import pwd
import re
import secrets
import subprocess
import sys
import time
import uuid
from typing import Any, Callable, Iterable, Mapping, Sequence

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
PHP = "/usr/bin/php"
PYTHON = "/usr/bin/python3"
DOCKER = "/usr/bin/docker"
SETPRIV = "/usr/bin/setpriv"
BASH = "/bin/bash"
STATE_CLI = os.path.join(ROOT, "scripts/qa/qa3316-batch-d-state-cli.php")
APPEND_CLI = os.path.join(ROOT, "scripts/qa/qa3316-batch-d-head-append.php")
OWNER_CLI = os.path.join(ROOT, "scripts/qa/qa3316-batch-d-owner-cli.php")
WITNESS_CLI = os.path.join(ROOT, "scripts/qa/qa3316-batch-d-witness-cli.php")
BOOTSTRAP = os.path.join(ROOT, "scripts/qa/qa3316-batch-d-bootstrap.php")
CONTRACT = os.path.join(ROOT, "scripts/qa/qa3316-batch-d-contract.php")
INSTANCE_LOCK = os.path.join(ROOT, "scripts/qa/qa-instance-lock.py")
RUNNER_WRAPPER = os.path.join(ROOT, "scripts/qa/test-batch-d.sh")
PRESERVER = os.path.join(ROOT, "scripts/qa/preserve-batch-d-witness.sh")

CONTAINER = "uim-mysql-qa-3316-20261111"
IMAGE = "mysql:8.0.45@sha256:4af1f8815716546f5b12410f7621f37f93db8dd11a184706ef59111930b8c2ff"
HOST = "127.0.0.1"
PORT = "3316"
BASE_SCHEMA = "test_uim_qa3316_batchd"
RUNNER = "uim_qa3316_batchd"
WITNESS = "uim_qa3316_batchd_ro"
ACCOUNT_HOST = "%"
SERVER_UUID = "ce0ac410-ddaf-11f1-b0a3-d6b545af897c"
MYSQL_VERSION = "8.0.45"
GENESIS = "0" * 64
SOURCE_KEYS = ("UIM_QA_PHPUNIT_USERNAME", "UIM_QA_PHPUNIT_PASSWORD")
WITNESS_KEYS = ("UIM_QA_WITNESS_USERNAME", "UIM_QA_WITNESS_PASSWORD")
TOKEN_KEYS = ["format", "approval_id", "kind", "case", "attempt", "schema", "transition", "run_uuid",
              "source_sha256", "owner_uid", "issued_at", "expires_at", "nonce", "authorization"]
HANDOFF_KEYS = ["format", "case", "attempt", "schema", "run_uuid", "source_sha256", "approval_id",
                "expires_at", "witness_username", "witness_password", "runner_username", "runner_password",
                "result", "witness_handoff", "baseline", "contract", "at"]


class HelperError(RuntimeError):
    pass


def require(condition: bool, message: str = "guard") -> None:
    if not condition:
        raise HelperError(message)


def safe_exception_detail(error: Exception) -> str:
    detail = " ".join(f"{type(error).__name__}: {error}".split())
    return detail[:240]


def utc(now: float | None = None) -> str:
    return dt.datetime.fromtimestamp(time.time() if now is None else now, dt.timezone.utc).strftime("%Y-%m-%dT%H:%M:%SZ")


def utc_compact(now: float | None = None) -> str:
    return dt.datetime.fromtimestamp(time.time() if now is None else now, dt.timezone.utc).strftime("%Y%m%dT%H%M%SZ")


def parse_utc(value: str) -> float:
    require(isinstance(value, str) and len(value) == 20 and value.endswith("Z"), "UTC timestamp")
    return dt.datetime.strptime(value, "%Y-%m-%dT%H:%M:%SZ").replace(tzinfo=dt.timezone.utc).timestamp()


@dataclasses.dataclass(frozen=True)
class Identity:
    name: str
    uid: int
    gid: int


@dataclasses.dataclass(frozen=True)
class Stat:
    uid: int
    gid: int
    mode: int
    size: int
    nlink: int
    is_dir: bool
    is_file: bool
    is_link: bool


@dataclasses.dataclass(frozen=True)
class Completed:
    argv: tuple[str, ...]
    returncode: int
    stdout: str
    stderr: str


@dataclasses.dataclass(frozen=True)
class Config:
    root: str
    base: str
    head_dir: str
    digest_dir: str
    witness_evidence: str
    private: str
    approvals: str
    inbox_root: str
    executions: str
    state_dir: str
    runtime_root: str
    container: str
    image: str
    runner: Identity
    owner: Identity

    @property
    def runner_handoff(self) -> str:
        return os.path.join(self.private, "batch-d-runner.json")

    @property
    def witness_handoff(self) -> str:
        return os.path.join(self.private, "batch-d-witness.json")

    @property
    def state_head(self) -> str:
        return os.path.join(self.private, "state-head.json")

    @property
    def accepted_sources(self) -> str:
        return os.path.join(self.private, "accepted-sources.jsonl")

    @property
    def private_tmp(self) -> str:
        return os.path.join(self.private, "tmp")


def config_from_environment() -> Config:
    runner_name = os.environ.get("UIM_QA_BATCHD_RUNNER_USER", "joed")
    owner_name = os.environ.get("UIM_QA_BATCHD_HEAD_OWNER_USER", "uimqahead")
    runner = pwd.getpwnam(runner_name)
    owner = pwd.getpwnam(owner_name)
    require(runner.pw_uid != 0 and owner.pw_uid != 0 and runner.pw_uid != owner.pw_uid, "account separation")
    base = os.environ.get("UIM_QA_BATCHD_CUSTODY_BASE", "/var/lib/uim-qa")
    require(base.startswith("/") and base != "/" and "\0" not in base, "custody base")

    return Config(
        root=ROOT,
        base=base,
        head_dir=os.path.join(base, "batch-d-heads"),
        digest_dir=os.path.join(base, "batch-d-accepted-digests"),
        witness_evidence=os.path.join(base, "batch-d-witness-evidence"),
        private=os.path.join(base, "private"),
        approvals=os.path.join(base, "private", "approvals"),
        inbox_root=os.path.join(base, "private", "witness-inbox"),
        executions=os.path.join(base, "private", "executions"),
        state_dir=os.path.join(os.path.expanduser("~" + runner_name), ".local", "share", "uim-qa", "batch-d-state"),
        runtime_root="/tmp/opencode",
        container=CONTAINER,
        image=IMAGE,
        runner=Identity(runner_name, runner.pw_uid, runner.pw_gid),
        owner=Identity(owner_name, owner.pw_uid, owner.pw_gid),
    )


class LocalFS:
    def stat(self, path: str) -> Stat:
        info = os.lstat(path)
        mode = info.st_mode
        return Stat(info.st_uid, info.st_gid, mode & 0o7777, info.st_size, info.st_nlink,
                    os.path.isdir(path), os.path.isfile(path), os.path.islink(path))

    def exists(self, path: str) -> bool:
        return os.path.lexists(path)

    def read_bytes(self, path: str) -> bytes:
        with open(path, "rb") as handle:
            return handle.read()

    def listdir(self, path: str) -> list[str]:
        return sorted(os.listdir(path))

    def realpath(self, path: str) -> str:
        return os.path.realpath(path)

    def _fsync_dir(self, directory: str) -> None:
        fd = os.open(directory, os.O_RDONLY | os.O_DIRECTORY | os.O_NOFOLLOW)
        try:
            os.fsync(fd)
        finally:
            os.close(fd)

    def write_once(self, path: str, data: bytes, mode: int, uid: int, gid: int) -> None:
        fd = os.open(path, os.O_WRONLY | os.O_CREAT | os.O_EXCL | os.O_NOFOLLOW, mode)
        try:
            os.fchmod(fd, mode)
            os.fchown(fd, uid, gid)
            offset = 0
            while offset < len(data):
                offset += os.write(fd, data[offset:])
            os.fsync(fd)
        finally:
            os.close(fd)
        self._fsync_dir(os.path.dirname(path))

    def append_line(self, path: str, data: bytes, mode: int, uid: int, gid: int) -> None:
        if not self.exists(path):
            self.write_once(path, data, mode, uid, gid)
            return
        info = self.stat(path)
        require(info.is_file and not info.is_link and info.nlink == 1 and info.uid == uid and info.mode == mode, "append target")
        fd = os.open(path, os.O_WRONLY | os.O_APPEND | os.O_NOFOLLOW)
        try:
            offset = 0
            while offset < len(data):
                offset += os.write(fd, data[offset:])
            os.fsync(fd)
        finally:
            os.close(fd)
        self._fsync_dir(os.path.dirname(path))

    def mkdir(self, path: str, mode: int, uid: int, gid: int) -> None:
        os.mkdir(path, mode)
        os.chmod(path, mode)
        os.chown(path, uid, gid)
        self._fsync_dir(os.path.dirname(path))

    def copy(self, source: str, target: str, mode: int, uid: int, gid: int) -> None:
        self.write_once(target, self.read_bytes(source), mode, uid, gid)

    def unlink(self, path: str) -> None:
        os.unlink(path)
        self._fsync_dir(os.path.dirname(path))


class SubprocessRunner:
    def __init__(self, cwd: str):
        self.cwd = cwd

    def run(self, argv: Sequence[str], *, user: Identity | None = None, env: Mapping[str, str] | None = None,
            input: bytes | str | None = None, pass_fds: Sequence[int] = (), timeout: int = 120) -> Completed:
        command = list(argv)
        if user is not None:
            command = [SETPRIV, f"--reuid={user.uid}", f"--regid={user.gid}", "--clear-groups",
                       "--inh-caps=-all", "--no-new-privs", "--", *command]
        clean = {"PATH": "/usr/bin:/bin", "LANG": "C.UTF-8", "LC_ALL": "C.UTF-8"}
        if env:
            clean.update({key: str(value) for key, value in env.items()})
        # subprocess text mode requires str input; callers pass UTF-8 SQL/JSON bytes.
        if isinstance(input, bytes):
            input = input.decode("utf-8")
        completed = subprocess.run(command, cwd=self.cwd, env=clean, input=input, pass_fds=tuple(pass_fds),
                                   capture_output=True, text=True, timeout=timeout)
        return Completed(tuple(command), completed.returncode, completed.stdout, completed.stderr)


class Helper:
    def __init__(self, config: Config, runner: Any | None = None, fs: Any | None = None,
                 clock: Callable[[], float] = time.time, out: Callable[[str], None] = print,
                 err: Callable[[str], None] = lambda value: print(value, file=sys.stderr)):
        self.config = config
        self.runner = runner if runner is not None else SubprocessRunner(config.root)
        self.fs = fs if fs is not None else LocalFS()
        self.clock = clock
        self.out = out
        self.err = err

    # ----- common guards -------------------------------------------------

    def require_root(self) -> None:
        require(os.geteuid() == 0, "run the owner helper as root from a trusted shell")

    def require_private_dir(self, path: str, identity: Identity, mode: int = 0o700) -> None:
        info = self.fs.stat(path)
        require(info.is_dir and not info.is_link and info.uid == identity.uid and info.mode == mode, f"private directory {path}")

    def require_owner_dir(self, path: str, identity: Identity, mode: int) -> None:
        info = self.fs.stat(path)
        require(info.is_dir and not info.is_link and info.uid == identity.uid and info.mode == mode, f"owner directory {path}")

    def read_private_json(self, path: str, identity: Identity, keys: Sequence[str]) -> dict[str, Any]:
        info = self.fs.stat(path)
        require(info.is_file and not info.is_link and info.nlink == 1 and info.uid == identity.uid
                and info.mode == 0o600 and 0 < info.size <= 4096, f"private file {path}")
        document = json.loads(self.fs.read_bytes(path))
        require(isinstance(document, dict) and list(document.keys()) == list(keys), f"private document {path}")
        return document

    def read_handoffs(self) -> tuple[dict[str, Any], dict[str, Any]]:
        runner = self.read_private_json(self.config.runner_handoff, self.config.owner, SOURCE_KEYS)
        witness = self.read_private_json(self.config.witness_handoff, self.config.owner, WITNESS_KEYS)
        require(runner[SOURCE_KEYS[0]] == RUNNER and witness[WITNESS_KEYS[0]] == WITNESS, "handoff accounts")
        for document, key in ((runner, SOURCE_KEYS[1]), (witness, WITNESS_KEYS[1])):
            require(isinstance(document[key], str) and len(document[key]) == 64
                    and all(character in "0123456789abcdef" for character in document[key]), "handoff secret shape")
        return runner, witness

    # ----- commands ------------------------------------------------------

    def fingerprint(self) -> str:
        completed = self.owner_cli(["--command=fingerprint"])
        value = completed.stdout.strip()
        require(len(value) == 64 and all(character in "0123456789abcdef" for character in value), "fingerprint output")
        return value

    def accepted_source(self) -> str | None:
        if not self.fs.exists(self.config.accepted_sources):
            return None
        info = self.fs.stat(self.config.accepted_sources)
        require(info.is_file and not info.is_link and info.uid == self.config.owner.uid and info.mode == 0o600, "accepted source file")
        lines = [line for line in self.fs.read_bytes(self.config.accepted_sources).decode("utf-8").splitlines() if line]
        require(bool(lines), "accepted source journal")
        document = json.loads(lines[-1])
        require(isinstance(document, dict) and list(document.keys()) == ["format", "source_sha256", "accepted_at", "authorization"], "accepted source record")
        require(document["format"] == "uim-qa3316-batchd-accepted-source-v1", "accepted source format")
        require(isinstance(document["source_sha256"], str) and len(document["source_sha256"]) == 64, "accepted source digest")
        return document["source_sha256"]

    def accept_source(self, sha: str, authorization: str, apply: bool) -> None:
        measured = self.fingerprint()
        require(sha == measured, "the accepted source must equal the measured fingerprint")
        require(8 <= len(authorization) <= 120 and all(character.isalnum() or character in "._:-" for character in authorization), "authorization reference")
        if not apply:
            self.out(f"DRY accept-source sha256={sha} authorization={authorization}")
            return
        self.require_root()
        self.require_private_dir(self.config.private, self.config.owner)
        record = {"format": "uim-qa3316-batchd-accepted-source-v1", "source_sha256": sha,
                  "accepted_at": utc(self.clock()), "authorization": authorization}
        self.fs.append_line(self.config.accepted_sources,
                            (json.dumps(record, separators=(",", ":")) + "\n").encode("utf-8"), 0o600,
                            self.config.owner.uid, self.config.owner.gid)
        self.out(f"accepted-source sha256={sha}")

    def status(self) -> None:
        measured = self.fingerprint()
        accepted = self.accepted_source()
        self.out(f"fingerprint={measured}")
        self.out(f"accepted_source={accepted or 'none'}")
        self.out(f"accepted_source_matches={'yes' if accepted == measured else 'no'}")
        if self.fs.exists(self.config.state_head):
            head = self.read_private_json(self.config.state_head, self.config.owner,
                                          ["format", "ledger_head", "generation", "approval_id", "expires_at", "initialized_at", "authorization"])
            self.out(f"ledger_head={head['ledger_head']} generation={head['generation']}")
        else:
            self.out("ledger_head=none")
        if os.geteuid() == 0:
            tail = self.journal_tail()
            self.out(f"journal_tail={'empty' if tail is None else tail['head']}")
            if tail is not None:
                try:
                    ledger = self.state_inspect(tail["head"])
                    active = ledger["active"]
                    self.out(f"ledger_state={ledger['head']} active={active['schema'] if active else 'none'}")
                    self.out("ledger_entries=" + ",".join(f"{entry['schema']}:{entry['state']}" for entry in ledger["entries"]))
                except HelperError as error:
                    self.out(f"ledger_state=unavailable ({error})")
        else:
            self.out("journal_tail=root-required")

    # ----- owner CLI / runner plumbing ----------------------------------

    def _base_env(self) -> dict[str, str]:
        return {"UIM_QA_BATCHD_HEAD_OWNER_UID": str(self.config.owner.uid),
                "UIM_QA_BATCHD_RUNNER_UID": str(self.config.runner.uid)}

    def owner_cli(self, arguments: Sequence[str], *, user: Identity | None = None,
                  env: Mapping[str, str] | None = None, timeout: int = 60) -> Completed:
        command = [PHP, "-n", "-d", "display_errors=0", "-d", "log_errors=0", OWNER_CLI, *arguments]
        merged = self._base_env()
        if env:
            merged.update(env)
        completed = self.runner.run(command, user=user, env=merged, timeout=timeout)
        if completed.returncode != 0:
            label = arguments[0] if arguments else "owner validation"
            raise HelperError(self._failure_text(f"owner validation {label}", completed))
        return completed

    def state_cli(self, arguments: Sequence[str], token_fd: int, *, stdin: bytes | None = None) -> Completed:
        command = [PHP, "-n", "-d", "display_errors=0", "-d", "log_errors=0", STATE_CLI, *arguments]
        env = {"UIM_QA_BATCHD_OWNER_UID": str(self.config.owner.uid)}
        completed = self.runner.run(command, user=self.config.runner, env=env, input=stdin, pass_fds=(token_fd,), timeout=60)
        if completed.returncode != 0:
            raise HelperError(self._failure_text("state transition", completed))
        return completed

    def state_inspect(self, head: str) -> dict[str, Any]:
        """Read-only ledger inspection as the runner; no token or write is involved."""
        command = [PHP, "-n", "-d", "display_errors=0", "-d", "log_errors=0", STATE_CLI,
                   "--action=inspect", f"--state-dir={self.config.state_dir}", f"--expected-head={head}"]
        env = {"UIM_QA_BATCHD_OWNER_UID": str(self.config.owner.uid)}
        completed = self.runner.run(command, user=self.config.runner, env=env, timeout=60)
        if completed.returncode != 0:
            raise HelperError(self._failure_text("state inspection", completed))
        document = json.loads(completed.stdout)
        require(isinstance(document, dict) and list(document.keys()) == ["head", "entries", "active"], "ledger state")
        require(document["head"] == head and isinstance(document["entries"], list), "ledger state")
        require(all(isinstance(entry, dict) and list(entry.keys()) == ["schema", "state"]
                    for entry in document["entries"]), "ledger entries")
        active = document["active"]
        require(active is None or (isinstance(active, dict) and list(active.keys()) == ["schema", "run_uuid"]),
                "ledger active case")
        return document

    def append_cli(self, arguments: Sequence[str], token_fd: int) -> dict[str, Any]:
        command = [PHP, "-n", "-d", "display_errors=0", "-d", "log_errors=0", APPEND_CLI, *arguments]
        completed = self.runner.run(command, user=self.config.owner, env=self._base_env(), pass_fds=(token_fd,), timeout=60)
        if completed.returncode != 0:
            raise HelperError(self._failure_text("head append", completed))
        return json.loads(completed.stdout)

    def witness_cli(self, arguments: Sequence[str], token_fd: int, timeout: int = 120) -> Completed:
        command = [PHP, "-n", "-d", "display_errors=0", "-d", "log_errors=0", WITNESS_CLI, *arguments]
        env = {"UIM_QA_BATCHD_HEAD_OWNER_UID": str(self.config.owner.uid)}
        completed = self.runner.run(command, user=self.config.owner, env=env, pass_fds=(token_fd,), timeout=timeout)
        if completed.returncode not in (0, 3):
            raise HelperError(self._failure_text("witness operation", completed))
        return completed

    def journal_tail(self) -> dict[str, Any] | None:
        completed = self.owner_cli(["--command=journal-tail", f"--head-dir={self.config.head_dir}"],
                                   user=self.config.runner)
        text = completed.stdout.strip()
        if text == "null":
            return None
        document = json.loads(text)
        require(isinstance(document, dict) and list(document.keys()) == ["format", "ledger_id", "sequence", "previous",
                                                                         "head", "from", "run_uuid", "approval_id", "approved_at", "line_digest"],
                "journal tail")
        return document

    def _failure_text(self, what: str, completed: Completed) -> str:
        stderr = completed.stderr.strip().splitlines()
        detail = stderr[-1] if stderr else ""
        return f"{what} refused (exit {completed.returncode}){': ' + detail if detail else ''}"

    # ----- approval tokens ----------------------------------------------

    def mint_token(self, kind: str, transition: str, case: int, attempt: int, schema: str, run_uuid: str,
                   source: str, authorization: str, ttl: int = 3600, label: str = "") -> dict[str, Any]:
        require(8 <= len(authorization) <= 120 and all(character.isalnum() or character in "._:-" for character in authorization),
                "authorization reference")
        now = self.clock()
        issued = utc(now)
        expiry = utc(now + ttl)
        approval = f"BD-{kind}-{label or 'C'+format(case, '02d')+'a'+str(attempt)}-{utc_compact(now)}-{secrets.token_hex(4)}"
        require(8 <= len(approval) <= 80, "approval id")
        token = {"format": "uim-qa3316-batchd-owner-token-v1", "approval_id": approval, "kind": kind,
                 "case": case, "attempt": attempt, "schema": schema, "transition": transition, "run_uuid": run_uuid,
                 "source_sha256": source, "owner_uid": self.config.owner.uid, "issued_at": issued,
                 "expires_at": expiry, "nonce": secrets.token_hex(16), "authorization": authorization}
        path = os.path.join(self.config.approvals, approval + ".json")
        require(not self.fs.exists(path), "approval id collision")
        self.fs.write_once(path, json.dumps(token, separators=(",", ":")).encode("utf-8"), 0o600,
                           self.config.owner.uid, self.config.owner.gid)
        self.out(f"approval={approval} kind={kind} transition={transition} expires={expiry}")
        return {"token": token, "path": path}

    def token_fd(self, path: str):
        class _Fd:
            def __init__(self, outer: Helper, token_path: str):
                self.outer = outer
                self.fd = -1
                self.path = token_path

            def __enter__(self) -> int:
                self.fd = os.open(self.path, os.O_RDONLY | os.O_NOFOLLOW)
                info = os.fstat(self.fd)
                require(info.st_uid == self.outer.config.owner.uid and (info.st_mode & 0o777) == 0o600
                        and info.st_nlink == 1, "owner token descriptor")
                return self.fd

            def __exit__(self, *_: Any) -> None:
                if self.fd >= 0:
                    os.close(self.fd)
                    self.fd = -1

        return _Fd(self, path)

    # ----- target / preflight -------------------------------------------

    def docker(self, arguments: Sequence[str], timeout: int = 30) -> str:
        completed = self.runner.run([DOCKER, *arguments], timeout=timeout)
        if completed.returncode != 0:
            raise HelperError(self._failure_text("docker", completed))
        return completed.stdout

    def admin_sql(self, sql: str, *, timeout: int = 30) -> str:
        require("\0" not in sql and len(sql) <= 65536, "admin SQL")
        # --raw (-r) is required: batch mode otherwise escapes the backslashes in schema
        # identifiers returned by SHOW GRANTS, so the owner validators see `\\_` instead of `\_`.
        completed = self.runner.run([DOCKER, "exec", "-i", self.config.container, "sh", "-ec",
                                     'MYSQL_PWD="$(cat /run/secrets/mysql_root_password)" exec mysql -uroot --connect-timeout=3 -N -B -r'],
                                    input=sql.encode("utf-8"), timeout=timeout)
        if completed.returncode != 0:
            raise HelperError(self._failure_text("admin SQL", completed))
        return completed.stdout

    def admin_lines(self, sql: str) -> list[str]:
        return [line for line in self.admin_sql(sql).splitlines() if line]

    def query_scalar(self, sql: str) -> str:
        lines = self.admin_lines(sql)
        require(len(lines) == 1, "admin scalar")
        return lines[0].strip()

    def grants(self, account: str) -> list[str]:
        require(account in (RUNNER, WITNESS), "account")
        return self.admin_lines(f"SHOW GRANTS FOR '{account}'@'{ACCOUNT_HOST}';")

    def ensure_private_dirs(self) -> None:
        self.require_private_dir(self.config.private, self.config.owner)
        for path in (self.config.approvals, self.config.inbox_root, self.config.executions, self.config.private_tmp):
            if not self.fs.exists(path):
                self.fs.mkdir(path, 0o700, self.config.owner.uid, self.config.owner.gid)
            self.require_private_dir(path, self.config.owner)

    def validate_grants(self, command: str, grants: list[str], case: int | None = None, attempt: int | None = None) -> None:
        self.ensure_private_dirs()
        self.require_private_dir(self.config.private_tmp, self.config.owner)
        path = os.path.join(self.config.private_tmp, f"grants-{secrets.token_hex(8)}.json")
        self.fs.write_once(path, json.dumps(grants, separators=(",", ":")).encode("utf-8"), 0o600,
                           self.config.owner.uid, self.config.owner.gid)
        try:
            arguments = [f"--command={command}", f"--grants-file={path}"]
            if case is not None:
                arguments.append(f"--case={case}")
            if attempt is not None:
                arguments.append(f"--attempt={attempt}")
            self.owner_cli(arguments)
        finally:
            self.fs.unlink(path)

    def target_preflight(self) -> tuple[dict[str, Any], dict[str, Any], str]:
        """Target, accounts, custody, source and session checks shared by pilot and recovery."""
        self.require_root()
        image = self.docker(["inspect", "--format", "{{.Config.Image}}", self.config.container]).strip()
        require(image == self.config.image, "container image")
        running = self.docker(["inspect", "--format", "{{.State.Running}}", self.config.container]).strip()
        require(running == "true", "container running")
        ports = [line.strip() for line in self.docker(["port", self.config.container]).splitlines() if "->" in line]
        require(len(ports) == 1 and ports[0].endswith(f"{HOST}:{PORT}"), "container port")
        identity = self.admin_lines("SELECT @@server_uuid, VERSION();")
        require(len(identity) == 1 and identity[0].split("\t") == [SERVER_UUID, MYSQL_VERSION], "server identity")
        accounts = self.admin_lines(f"SELECT user, host, plugin, account_locked, password_expired FROM mysql.user WHERE user IN ('{RUNNER}', '{WITNESS}');")
        require(len(accounts) == 2, "target accounts")
        for line in accounts:
            fields = line.split("\t")
            require(len(fields) == 5 and fields[0] in (RUNNER, WITNESS) and fields[1] == ACCOUNT_HOST
                    and fields[2] == "caching_sha2_password" and fields[3] == "N" and fields[4] == "N", "account state")
        sessions = int(self.query_scalar(f"SELECT COUNT(*) FROM information_schema.PROCESSLIST WHERE USER IN ('{RUNNER}', '{WITNESS}');"))
        require(sessions == 0, "no runner/witness session")
        runner_handoff, witness_handoff = self.read_handoffs()
        self.require_private_dir(self.config.private, self.config.owner)
        self.require_private_dir(self.config.approvals, self.config.owner)
        self.require_private_dir(self.config.private_tmp, self.config.owner)
        self.require_private_dir(self.config.inbox_root, self.config.owner)
        self.require_private_dir(self.config.executions, self.config.owner)
        self.require_owner_dir(self.config.head_dir, self.config.owner, 0o755)
        self.require_private_dir(self.config.digest_dir, self.config.owner)
        self.require_private_dir(self.config.witness_evidence, self.config.owner)
        self.require_private_dir(self.config.state_dir, self.config.runner)
        source = self.fingerprint()
        accepted = self.accepted_source()
        require(accepted == source, "the accepted source must equal the measured fingerprint")

        return runner_handoff, witness_handoff, source

    def preflight(self, *, require_ledger: bool, resume: bool = False,
                  expected_schemas: Sequence[str] | None = None) -> tuple[dict[str, Any], dict[str, Any], str, bool]:
        runner_handoff, witness_handoff, source = self.target_preflight()
        self.validate_grants("validate-runner-revoked", self.grants(RUNNER))
        witness_grants = self.grants(WITNESS)
        if witness_grants == [f"GRANT USAGE ON *.* TO `{WITNESS}`@`{ACCOUNT_HOST}`"]:
            observer_ready = False
        else:
            self.validate_grants("validate-witness-observer", witness_grants)
            observer_ready = True
        schemas = self.admin_lines(f"SELECT SCHEMA_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME LIKE '{BASE_SCHEMA}\\_c%' ORDER BY SCHEMA_NAME;")
        if resume:
            require(expected_schemas is not None and schemas == sorted(expected_schemas), "case schemas")
        else:
            require(schemas == [], "no case schema may exist before a pilot")
        batch_runtimes = [name for name in self.fs.listdir(self.config.runtime_root) if name.startswith("batch-d-qa-")]
        if resume:
            for name in batch_runtimes:
                match = re.fullmatch(r"batch-d-qa-c([0-9]{2})a([0-9])_[0-9a-f]{12}", name)
                require(match is not None, "unexpected Batch D runtime directory")
                require(self.schema(int(match.group(1)), int(match.group(2))) in sorted(expected_schemas or []),
                        "runtime schema")
        else:
            require(batch_runtimes == [], "no stale Batch D runtime directory")
        if require_ledger:
            head = self.read_private_json(self.config.state_head, self.config.owner,
                                          ["format", "ledger_head", "generation", "approval_id", "expires_at", "initialized_at", "authorization"])
            require(head["generation"] == 0 and head["format"] == "uim-qa3316-batchd-state-head-v1", "initialized ledger")
            require(self.fs.exists(os.path.join(self.config.state_dir, "ledger.json")), "ledger")
            require(not self.fs.exists(os.path.join(self.config.state_dir, "ledger.json.next")), "interrupted ledger write")
            tail = self.journal_tail()
            require(tail is None or tail["ledger_id"] == head["ledger_head"].split(":", 1)[0], "journal ledger")
            require((tail is not None) == resume, "ledger resume state")
        else:
            require(not resume, "fresh state")
            require(not self.fs.exists(os.path.join(self.config.state_dir, "ledger.json")), "fresh state directory")
            require(not self.fs.exists(os.path.join(self.config.state_dir, "ledger.json.next")), "fresh state directory")
            require(not self.fs.exists(self.config.state_head), "fresh state head")
            require(self.journal_tail() is None, "fresh head journal")

        return runner_handoff, witness_handoff, source, observer_ready

    def recovery_preflight(self, case: int, attempt: int, runtime: str, inbox: str
                           ) -> tuple[dict[str, Any], dict[str, Any], str, dict[str, Any], dict[str, Any]]:
        """Fail-closed checks for an interrupted case that is about to be closed failed-revoked."""
        runner_handoff, witness_handoff, source = self.target_preflight()
        state = self.read_private_json(self.config.state_head, self.config.owner,
                                       ["format", "ledger_head", "generation", "approval_id", "expires_at", "initialized_at", "authorization"])
        require(state["generation"] == 0 and state["format"] == "uim-qa3316-batchd-state-head-v1", "initialized ledger")
        require(self.fs.exists(os.path.join(self.config.state_dir, "ledger.json")), "ledger")
        require(not self.fs.exists(os.path.join(self.config.state_dir, "ledger.json.next")), "interrupted ledger write")
        tail = self.journal_tail()
        require(tail is not None, "interrupted head journal")
        require(tail["ledger_id"] == state["ledger_head"].split(":", 1)[0], "journal ledger")
        schema = self.schema(case, attempt)
        ledger = self.state_inspect(tail["head"])
        entries = ledger["entries"]
        require(all(isinstance(entry, dict) and list(entry.keys()) == ["schema", "state"] for entry in entries), "ledger entries")
        schemas = self.admin_lines(f"SELECT SCHEMA_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME LIKE '{BASE_SCHEMA}\\_c%' ORDER BY SCHEMA_NAME;")
        require(schemas == sorted(entry["schema"] for entry in entries), "case schemas")
        require(schema in schemas, "interrupted schema")
        active = ledger["active"]
        require(active is not None and active["schema"] == schema, "active interrupted case")
        require(active["run_uuid"] == tail["run_uuid"], "active run does not match the journal")
        entry = next((item for item in entries if item["schema"] == schema), None)
        require(entry is not None and entry["state"] not in ("revoked", "failed-revoked"), "case already terminal")
        require(os.path.dirname(runtime) == self.config.runtime_root, "runtime location")
        match = re.fullmatch(r"batch-d-qa-c([0-9]{2})a([0-9])_[0-9a-f]{12}", os.path.basename(runtime))
        require(match is not None and self.schema(int(match.group(1)), int(match.group(2))) == schema, "runtime name")
        self.require_private_dir(runtime, self.config.runner)
        require(os.path.dirname(inbox) == self.config.inbox_root, "inbox location")
        require(os.path.basename(inbox).startswith(f"case-{case:02d}-"), "inbox name")
        self.require_private_dir(inbox, self.config.owner)
        batch_runtimes = [name for name in self.fs.listdir(self.config.runtime_root) if name.startswith("batch-d-qa-")]
        for name in batch_runtimes:
            match = re.fullmatch(r"batch-d-qa-c([0-9]{2})a([0-9])_[0-9a-f]{12}", name)
            require(match is not None, "unexpected Batch D runtime directory")
            require(self.schema(int(match.group(1)), int(match.group(2))) in schemas, "runtime schema")
        require(os.path.basename(runtime) in batch_runtimes, "interrupted runtime evidence")

        return runner_handoff, witness_handoff, source, tail, ledger

    def _grants_match(self, command: str, grants: list[str], case: int | None = None,
                      attempt: int | None = None) -> bool:
        """Return whether the owner validator accepts this grant set; never mutates it."""
        try:
            self.validate_grants(command, grants, case, attempt)
            return True
        except HelperError:
            return False

    def recover_case(self, case: int, attempt: int, authorization: str, runtime: str, inbox: str, apply: bool) -> None:
        """Close an interrupted active case through the supported recover() transition; never retry it."""
        require(1 <= case <= 51 and 0 <= attempt <= 9, "case/attempt")
        if not apply:
            self.out(f"DRY recover-case case={case} attempt={attempt} runtime={runtime} inbox={inbox}")
            self.out("DRY sequence: preflight, recover(created|granted|running|ran|witnessed -> failed), "
                     "revoke runner, failed-revoked, witness revoke; no retry")
            return
        self.require_root()
        _, _, source, tail, ledger = self.recovery_preflight(case, attempt, runtime, inbox)
        schema = self.schema(case, attempt)

        # Fail before any ledger write if either account holds an unexpected grant set. A
        # resumed recovery may already have revoked one or both accounts.
        runner_grants = self.grants(RUNNER)
        runner_revoked = self._grants_match("validate-runner-revoked", runner_grants, case, attempt)
        if not runner_revoked:
            self.validate_grants("validate-runner-granted", runner_grants, case, attempt)
        witness_grants = self.grants(WITNESS)
        witness_revoked = self._grants_match("validate-witness-observer", witness_grants, case, attempt)
        if not witness_revoked:
            self.validate_grants("validate-witness-case", witness_grants, case, attempt)

        entry = next(item for item in ledger["entries"] if item["schema"] == schema)
        if entry["state"] == "failed":
            # The case already reached `failed` (a failed case or a recovery that was
            # interrupted after its first journal append). Adopt the active run and close it.
            active = ledger["active"]
            require(active is not None and active["schema"] == schema, "active failed case")
            new_run_uuid = active["run_uuid"]
            head = tail["head"]
            sequence, previous, from_head = tail["sequence"] + 1, tail["line_digest"], tail["head"]
        else:
            new_run_uuid = str(uuid.uuid4())
            recovery = self.mint_token("TRANSITION", "failed", case, attempt, schema, new_run_uuid, source,
                                       authorization, label="RECOVERY")
            with self.token_fd(recovery["path"]) as fd:
                arguments = [f"--action=recover", f"--state-dir={self.config.state_dir}",
                             f"--expected-head={tail['head']}",
                             f"--approval-id={recovery['token']['approval_id']}",
                             f"--expires-at={recovery['token']['expires_at']}", f"--token-fd={fd}"]
                completed = self.state_cli(arguments, fd)
            head = json.loads(completed.stdout)["head"]
            appended = self.append_transition(recovery["token"], recovery["path"], case, attempt, schema,
                                              new_run_uuid, head, "failed", tail["sequence"] + 1,
                                              tail["line_digest"], tail["head"])
            sequence, previous, from_head = appended["sequence"] + 1, appended["line_digest"], head

        if runner_revoked:
            revoked_grants = runner_grants
        else:
            self.admin_sql(self.owner_cli(["--command=sql", "--kind=revoke", f"--case={case}",
                                           f"--attempt={attempt}"]).stdout)
            revoked_grants = self.grants(RUNNER)
            self.validate_grants("validate-runner-revoked", revoked_grants)

        terminal = self.mint_token("TERMINAL", "failed-revoked", case, attempt, schema, new_run_uuid, source,
                                   authorization)
        with self.token_fd(terminal["path"]) as fd:
            arguments = [f"--action=advance", f"--state-dir={self.config.state_dir}", f"--expected-head={head}",
                         f"--transition=failed-revoked", f"--approval-id={terminal['token']['approval_id']}",
                         f"--expires-at={terminal['token']['expires_at']}", f"--token-fd={fd}", "--grants-stdin=1"]
            completed = self.state_cli(arguments, fd, stdin=json.dumps(revoked_grants).encode("utf-8"))
        head = json.loads(completed.stdout)["head"]
        appended = self.append_transition(terminal["token"], terminal["path"], case, attempt, schema, new_run_uuid,
                                          head, "failed-revoked", sequence, previous, from_head)
        tail_sequence = appended["sequence"]

        if not witness_revoked:
            self.admin_sql(self.owner_cli(["--command=sql", "--kind=witness-revoke", f"--case={case}",
                                           f"--attempt={attempt}"]).stdout)
            self.validate_grants("validate-witness-observer", self.grants(WITNESS))
        self.out(f"recovery=closed case={case} attempt={attempt} schema={schema} state=failed-revoked "
                 f"ledger_head={head} journal_tail_sequence={tail_sequence} runtime={runtime} inbox={inbox}")

    # ----- state / journal ----------------------------------------------

    def append_transition(self, token: dict[str, Any], token_path: str, case: int, attempt: int, schema: str,
                          run_uuid: str, head: str, transition: str, sequence: int, previous: str,
                          from_head: str) -> dict[str, Any]:
        arguments = [f"--head-dir={self.config.head_dir}", f"--digest-dir={self.config.digest_dir}",
                     f"--ledger-id={head.split(':', 1)[0]}", f"--sequence={sequence}", f"--previous={previous}",
                     f"--from={from_head}", f"--head={head}", f"--run-uuid={run_uuid}",
                     f"--approval-id={token['approval_id']}", f"--expires-at={token['expires_at']}",
                     f"--transition={transition}", f"--case={case}", f"--attempt={attempt}", f"--schema={schema}"]
        with self.token_fd(token_path) as fd:
            arguments.append(f"--token-fd={fd}")
            return self.append_cli(arguments, fd)

    def init_state(self, authorization: str, apply: bool) -> None:
        if not apply:
            self.out("DRY state-init: initialize the Batch D ledger and owner head journal under a STATE_INIT token")
            return
        _, _, source, _ = self.preflight(require_ledger=False)
        minted = self.mint_token("STATE_INIT", "initialize", 0, 0, "", "", source, authorization, label="STATE-INIT")
        token, path = minted["token"], minted["path"]
        with self.token_fd(path) as fd:
            arguments = [f"--action=initialize", f"--state-dir={self.config.state_dir}",
                         f"--approval-id={token['approval_id']}", f"--expires-at={token['expires_at']}", f"--token-fd={fd}"]
            completed = self.state_cli(arguments, fd)
        head = json.loads(completed.stdout)["head"]
        record = {"format": "uim-qa3316-batchd-state-head-v1", "ledger_head": head, "generation": 0,
                  "approval_id": token["approval_id"], "expires_at": token["expires_at"],
                  "initialized_at": utc(self.clock()), "authorization": authorization}
        self.fs.write_once(self.config.state_head, json.dumps(record, separators=(",", ":")).encode("utf-8"), 0o600,
                           self.config.owner.uid, self.config.owner.gid)
        self.out(f"state-init head={head} approval={token['approval_id']}")

    # ----- case execution -----------------------------------------------

    def schema_exists(self, schema: str) -> bool:
        return self.query_scalar(f"SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = '{schema}';") != "0"

    def create_runtime(self, case: int, attempt: int) -> str:
        path = os.path.join(self.config.runtime_root, f"batch-d-qa-c{case:02d}a{attempt}_{secrets.token_hex(6)}")
        require(not self.fs.exists(path), "runtime collision")
        self.fs.mkdir(path, 0o700, self.config.runner.uid, self.config.runner.gid)
        return path

    def write_launch(self, runtime: str, case: int, attempt: int, schema: str, baseline_approval: str,
                     baseline_expires: str, source: str, head: str, run_uuid: str) -> None:
        launch = {"case": case, "attempt": attempt, "schema": schema,
                  "retry_schema": None if attempt == 0 else schema, "approval_id": baseline_approval,
                  "expires_at": baseline_expires, "source_sha256": source, "ledger_head": head, "run_uuid": run_uuid}
        self.fs.write_once(os.path.join(runtime, "launch.json"),
                           json.dumps(launch, separators=(",", ":")).encode("utf-8"), 0o600,
                           self.config.runner.uid, self.config.runner.gid)

    def run_baseline(self, case: int, attempt: int, runtime: str, source: str, run_uuid: str,
                     authorization: str, runner_password: str) -> tuple[str, str]:
        minted = self.mint_token("BASELINE", "baseline", case, attempt, self.schema(case, attempt), run_uuid,
                                 source, authorization)
        token, path = minted["token"], minted["path"]
        with self.token_fd(path) as fd:
            arguments = [PYTHON, "-I", INSTANCE_LOCK, "acquire", "exclusive", PORT, "--",
                         PHP, "-n", "-d", "auto_prepend_file=", "-d", "auto_append_file=", "-d", "display_errors=0",
                         "-d", "log_errors=0", BOOTSTRAP, f"--case={case}", f"--attempt={attempt}", f"--runtime={runtime}",
                         f"--approval-id={token['approval_id']}", f"--expires-at={token['expires_at']}",
                         f"--source-sha256={source}", f"--run-uuid={run_uuid}", f"--token-fd={fd}"]
            env = {"DB_PASSWORD": runner_password, "UIM_QA_BATCHD_OWNER_UID": str(self.config.owner.uid)}
            completed = self.runner.run(arguments, user=self.config.runner, env=env, pass_fds=(fd,), timeout=180)
        if completed.returncode != 0:
            raise HelperError(self._failure_text("baseline", completed))
        self.owner_cli(["--command=validate-baseline", f"--runtime={runtime}", f"--case={case}", f"--attempt={attempt}",
                        f"--source={source}", f"--approval-id={token['approval_id']}", f"--expires-at={token['expires_at']}"])
        return token["approval_id"], token["expires_at"]

    def run_case(self, case: int, attempt: int, runtime: str, source: str, schema: str, run_uuid: str,
                 baseline_approval: str, baseline_expires: str, runner_password: str, app_key: str) -> Completed:
        env = {"UIM_QA_BATCHD_APPROVAL_ID": baseline_approval, "UIM_QA_BATCHD_EXPIRES_AT": baseline_expires,
               "UIM_QA_BATCHD_SOURCE_SHA256": source, "UIM_QA_BATCHD_RUNTIME_DIR": runtime,
               "UIM_QA_BATCHD_STATE_DIR": self.config.state_dir, "UIM_QA_BATCHD_HEAD_DIR": self.config.head_dir,
               "UIM_QA_BATCHD_HEAD_OWNER_UID": str(self.config.owner.uid), "UIM_QA_BATCHD_APP_KEY": app_key,
               "DB_HOST": HOST, "DB_PORT": PORT, "DB_USERNAME": RUNNER, "DB_DATABASE": schema, "DB_PASSWORD": runner_password}
        return self.runner.run([BASH, "-p", RUNNER_WRAPPER, str(case)], user=self.config.runner, env=env, timeout=900)

    def schema(self, case: int, attempt: int) -> str:
        return f"{BASE_SCHEMA}_c{case:02d}" + ("" if attempt == 0 else f"r{attempt}")

    def copy_runtime_documents(self, runtime: str, inbox: str) -> None:
        for name in ("result.json", "witness-handoff.json", "baseline.json", "contract.json"):
            source = os.path.join(runtime, name)
            if name == "contract.json":
                continue
            require(self.fs.exists(source), f"runtime document {name}")
            self.fs.copy(source, os.path.join(inbox, name), 0o600, self.config.owner.uid, self.config.owner.gid)

    def write_inbox_handoff(self, inbox: str, case: int, attempt: int, schema: str, run_uuid: str, source: str,
                            approval_id: str, expires: str, runner_handoff: dict[str, Any], witness_handoff: dict[str, Any],
                            contract: bool) -> str:
        path = os.path.join(self.config.private, "witness-window-" + secrets.token_hex(8) + ".json")
        document = {"format": "uim-qa3316-batchd-witness-window-v1", "case": case, "attempt": attempt, "schema": schema,
                    "run_uuid": run_uuid, "source_sha256": source, "approval_id": approval_id, "expires_at": expires,
                    "witness_username": witness_handoff[WITNESS_KEYS[0]], "witness_password": witness_handoff[WITNESS_KEYS[1]],
                    "runner_username": runner_handoff[SOURCE_KEYS[0]], "runner_password": runner_handoff[SOURCE_KEYS[1]],
                    "result": os.path.join(inbox, "result.json"),
                    "witness_handoff": os.path.join(inbox, "witness-handoff.json"),
                    "baseline": os.path.join(inbox, "baseline.json"),
                    "contract": os.path.join(inbox, "contract.json") if contract else None, "at": utc(self.clock())}
        self.fs.write_once(path, json.dumps(document, separators=(",", ":")).encode("utf-8"), 0o600,
                           self.config.owner.uid, self.config.owner.gid)
        return path

    def witness_operation(self, mode: str, inbox: str, handoff_path: str, token: dict[str, Any], token_path: str,
                          case: int, attempt: int, schema: str, run_uuid: str, source: str,
                          extra: Sequence[str] = ()) -> Completed:
        names = {"collect": "evidence.json", "probe": "probe.json", "observe": "observation.json"}
        out = os.path.join(inbox, names[mode])
        arguments = [f"--mode={mode}", f"--inbox={inbox}", f"--out={out}", f"--handoff-file={handoff_path}",
                     f"--case={case}", f"--attempt={attempt}", f"--schema={schema}", f"--run-uuid={run_uuid}",
                     f"--approval-id={token['approval_id']}", f"--expires-at={token['expires_at']}",
                     f"--source-sha256={source}", *extra]
        with self.token_fd(token_path) as fd:
            arguments.append(f"--token-fd={fd}")
            completed = self.witness_cli(arguments, fd)
        if completed.returncode != 0:
            raise HelperError(f"witness {mode} did not produce complete evidence")
        return completed

    def contract_available(self, case: int) -> bool:
        manifest = json.loads(self.fs.read_bytes(os.path.join(self.config.root, "scripts/qa/qa3316-batch-d-event-contracts.json")))
        require(isinstance(manifest, dict) and manifest.get("format") == "uim-qa3316-batchd-event-contract-manifest-v1"
                and isinstance(manifest.get("cases"), dict), "event contract manifest")
        return str(case) in manifest["cases"]

    def generate_contract(self, case: int, attempt: int, schema: str, source: str, inbox: str,
                          authorization: str) -> bool:
        if not self.contract_available(case):
            return False
        minted = self.mint_token("CONTRACT", "contract", case, attempt, schema, str(uuid.uuid4()), source, authorization)
        token = minted["token"]
        label = f"c{case:02d}" + ("" if attempt == 0 else f"r{attempt}")
        out = os.path.join(inbox, "contract.json")
        command = [PHP, "-n", "-d", "display_errors=0", "-d", "log_errors=0", CONTRACT,
                   f"--case={case}", f"--attempt={label}", f"--schema={schema}", f"--source-sha256={source}",
                   f"--approval-id={token['approval_id']}", f"--out={out}"]
        completed = self.runner.run(command, user=self.config.owner, env={}, timeout=60)
        if completed.returncode != 0:
            raise HelperError(self._failure_text("contract", completed))
        self.owner_cli(["--command=validate-contract", f"--contract={out}", f"--case={case}",
                        f"--attempt={attempt}", f"--schema={schema}", f"--source={source}"])
        return True

    def case_flow(self, case: int, authorization: str, runner_handoff: dict[str, Any], witness_handoff: dict[str, Any],
                  source: str, head: str, sequence: int, previous: str, from_head: str,
                  case_run_id: str) -> tuple[str, int, str, str, int]:
        attempt = 0
        schema = self.schema(case, attempt)
        require(not self.schema_exists(schema), "case schema already exists")
        run_uuid = str(uuid.uuid4())
        runtime = self.create_runtime(case, attempt)
        inbox = os.path.join(self.config.inbox_root, f"case-{case:02d}-{case_run_id}")
        self.fs.mkdir(inbox, 0o700, self.config.owner.uid, self.config.owner.gid)
        self.out(f"case={case} runtime={runtime} inbox={inbox} run_uuid={run_uuid}")

        # created: ledger begin, then owner head.
        created = self.mint_token("TRANSITION", "created", case, attempt, schema, run_uuid, source, authorization)
        with self.token_fd(created["path"]) as fd:
            arguments = [f"--action=begin", f"--state-dir={self.config.state_dir}", f"--expected-head={head}",
                         f"--approval-id={created['token']['approval_id']}", f"--expires-at={created['token']['expires_at']}",
                         f"--token-fd={fd}", "--grants-stdin=1"]
            completed = self.state_cli(arguments, fd, stdin=json.dumps(self.grants(RUNNER)).encode("utf-8"))
        head = json.loads(completed.stdout)["head"]
        appended = self.append_transition(created["token"], created["path"], case, attempt, schema, run_uuid, head,
                                          "created", sequence, previous, from_head)
        sequence, previous, from_head = appended["sequence"] + 1, appended["line_digest"], head

        # granted: admin grant, then ledger/head.
        self.admin_sql(self.owner_cli(["--command=sql", "--kind=grant", f"--case={case}", f"--attempt={attempt}"]).stdout)
        self.validate_grants("validate-runner-granted", self.grants(RUNNER), case, attempt)
        self.validate_grants("validate-witness-case", self.grants(WITNESS), case, attempt)
        granted = self.mint_token("TRANSITION", "granted", case, attempt, schema, run_uuid, source, authorization)
        with self.token_fd(granted["path"]) as fd:
            arguments = [f"--action=advance", f"--state-dir={self.config.state_dir}", f"--expected-head={head}",
                         f"--transition=granted", f"--approval-id={granted['token']['approval_id']}",
                         f"--expires-at={granted['token']['expires_at']}", f"--token-fd={fd}"]
            completed = self.state_cli(arguments, fd)
        head = json.loads(completed.stdout)["head"]
        appended = self.append_transition(granted["token"], granted["path"], case, attempt, schema, run_uuid, head,
                                          "granted", sequence, previous, from_head)
        sequence, previous, from_head = appended["sequence"] + 1, appended["line_digest"], head

        # baseline: D-3 loader, then launch running.
        baseline_approval, baseline_expires = self.run_baseline(case, attempt, runtime, source, run_uuid, authorization,
                                                                 runner_handoff[SOURCE_KEYS[1]])
        running = self.mint_token("TRANSITION", "running", case, attempt, schema, run_uuid, source, authorization)
        with self.token_fd(running["path"]) as fd:
            arguments = [f"--action=advance", f"--state-dir={self.config.state_dir}", f"--expected-head={head}",
                         f"--transition=running", f"--approval-id={running['token']['approval_id']}",
                         f"--expires-at={running['token']['expires_at']}", f"--token-fd={fd}"]
            completed = self.state_cli(arguments, fd)
        head = json.loads(completed.stdout)["head"]
        appended = self.append_transition(running["token"], running["path"], case, attempt, schema, run_uuid, head,
                                          "running", sequence, previous, from_head)
        sequence, previous, from_head = appended["sequence"] + 1, appended["line_digest"], head
        self.write_launch(runtime, case, attempt, schema, baseline_approval, baseline_expires, source, head, run_uuid)

        # The one case run. A nonzero PHPUnit result is a recorded case failure; a missing
        # result is an unexpected runner refusal and stops the batch without a revoke.
        app_key = "base64:" + base64.b64encode(secrets.token_bytes(32)).decode("ascii")
        completed = self.run_case(case, attempt, runtime, source, schema, run_uuid, baseline_approval, baseline_expires,
                                  runner_handoff[SOURCE_KEYS[1]], app_key)
        result_path = os.path.join(runtime, "result.json")
        require(self.fs.exists(result_path), "runner did not write result.json; stop without revoke")
        result_doc = self.owner_cli(["--command=validate-result", f"--runtime={runtime}", f"--case={case}",
                                     f"--attempt={attempt}", f"--schema={schema}", f"--run-uuid={run_uuid}",
                                     f"--source={source}", f"--head-before={head}"])
        result_info = json.loads(result_doc.stdout)
        head_after = result_info["head_after"]
        status = int(result_info["exit_status"])
        transition = "ran" if status == 0 else "failed"
        completed_token = self.mint_token("TRANSITION", transition, case, attempt, schema, run_uuid, source, authorization)
        appended = self.append_transition(completed_token["token"], completed_token["path"], case, attempt, schema,
                                          run_uuid, head_after, transition, sequence, previous, from_head)
        sequence, previous, from_head = appended["sequence"] + 1, appended["line_digest"], head_after
        head = head_after
        self.copy_runtime_documents(runtime, inbox)
        has_contract = self.generate_contract(case, attempt, schema, source, inbox, authorization)
        contract_path = os.path.join(inbox, "contract.json")

        evidence_status = "NOT VERIFIED"
        event_completeness = "NOT VERIFIED"
        if status == 0:
            witness = self.mint_token("WITNESS", "collect", case, attempt, schema, run_uuid, source, authorization)
            handoff = self.write_inbox_handoff(inbox, case, attempt, schema, run_uuid, source, witness["token"]["approval_id"],
                                               witness["token"]["expires_at"], runner_handoff, witness_handoff, has_contract)
            try:
                self.witness_operation("collect", inbox, handoff, witness["token"], witness["path"], case, attempt,
                                       schema, run_uuid, source)
            finally:
                self.fs.unlink(handoff)
            self.owner_cli(["--command=validate-evidence", f"--inbox={inbox}"])
            evidence = json.loads(self.fs.read_bytes(os.path.join(inbox, "evidence.json")))
            require(isinstance(evidence.get("claims"), dict), "witness claims")
            event_completeness = evidence["claims"].get("event_completeness")
            require(event_completeness in ("VERIFIED AGAINST CONTRACT", "NOT VERIFIED"), "event completeness")
            witnessed = self.mint_token("TRANSITION", "witnessed", case, attempt, schema, run_uuid, source, authorization)
            with self.token_fd(witnessed["path"]) as fd:
                arguments = [f"--action=advance", f"--state-dir={self.config.state_dir}", f"--expected-head={head}",
                             f"--transition=witnessed", f"--approval-id={witnessed['token']['approval_id']}",
                             f"--expires-at={witnessed['token']['expires_at']}", f"--token-fd={fd}"]
                completed = self.state_cli(arguments, fd)
            head = json.loads(completed.stdout)["head"]
            appended = self.append_transition(witnessed["token"], witnessed["path"], case, attempt, schema, run_uuid,
                                              head, "witnessed", sequence, previous, from_head)
            sequence, previous, from_head = appended["sequence"] + 1, appended["line_digest"], head
            evidence_status = "COLLECTED"

        # D-4: revoke the runner, render the receipt, probe, observe, terminal, then revoke
        # the witness grant. No automatic retry, no session kill, no schema drop.
        self.admin_sql(self.owner_cli(["--command=sql", "--kind=revoke", f"--case={case}", f"--attempt={attempt}"]).stdout)
        revoked_grants = self.grants(RUNNER)
        self.validate_grants("validate-runner-revoked", revoked_grants)
        self.require_private_dir(self.config.private_tmp, self.config.owner)
        grants_path = os.path.join(self.config.private_tmp, f"revoked-{secrets.token_hex(8)}.json")
        self.fs.write_once(grants_path, json.dumps(revoked_grants, separators=(",", ":")).encode("utf-8"), 0o600,
                           self.config.owner.uid, self.config.owner.gid)
        try:
            receipt_text = self.owner_cli(["--command=revocation", f"--inbox={inbox}", f"--grants-file={grants_path}"]).stdout
        finally:
            self.fs.unlink(grants_path)
        self.fs.write_once(os.path.join(inbox, "revocation.json"), receipt_text.encode("utf-8"), 0o600,
                           self.config.owner.uid, self.config.owner.gid)

        probe = self.mint_token("PROBE", "probe", case, attempt, schema, run_uuid, source, authorization)
        handoff = self.write_inbox_handoff(inbox, case, attempt, schema, run_uuid, source, probe["token"]["approval_id"],
                                           probe["token"]["expires_at"], runner_handoff, witness_handoff, has_contract)
        try:
            self.witness_operation("probe", inbox, handoff, probe["token"], probe["path"], case, attempt, schema,
                                   run_uuid, source)
        finally:
            self.fs.unlink(handoff)
        self.owner_cli(["--command=validate-probe", f"--inbox={inbox}",
                        f"--revocation={os.path.join(inbox, 'revocation.json')}"])

        observe = self.mint_token("OBSERVE", "observe", case, attempt, schema, run_uuid, source, authorization)
        handoff = self.write_inbox_handoff(inbox, case, attempt, schema, run_uuid, source, observe["token"]["approval_id"],
                                           observe["token"]["expires_at"], runner_handoff, witness_handoff, has_contract)
        try:
            extra = [f"--probe={os.path.join(inbox, 'probe.json')}",
                     f"--revocation={os.path.join(inbox, 'revocation.json')}"]
            if status == 0:
                extra.append(f"--evidence={os.path.join(inbox, 'evidence.json')}")
            self.witness_operation("observe", inbox, handoff, observe["token"], observe["path"], case, attempt,
                                   schema, run_uuid, source, extra)
        finally:
            self.fs.unlink(handoff)
        self.owner_cli(["--command=validate-observation", f"--inbox={inbox}",
                        f"--revocation={os.path.join(inbox, 'revocation.json')}"])

        terminal_transition = "revoked" if status == 0 else "failed-revoked"
        terminal = self.mint_token("TERMINAL", terminal_transition, case, attempt, schema, run_uuid, source, authorization)
        state = self.owner_cli(["--command=terminal", f"--inbox={inbox}"]).stdout.strip()
        require(state == terminal_transition, "terminal state")
        with self.token_fd(terminal["path"]) as fd:
            arguments = [f"--action=advance", f"--state-dir={self.config.state_dir}", f"--expected-head={head}",
                         f"--transition={terminal_transition}", f"--approval-id={terminal['token']['approval_id']}",
                         f"--expires-at={terminal['token']['expires_at']}", f"--token-fd={fd}", "--grants-stdin=1"]
            completed = self.state_cli(arguments, fd, stdin=json.dumps(revoked_grants).encode("utf-8"))
        head = json.loads(completed.stdout)["head"]
        appended = self.append_transition(terminal["token"], terminal["path"], case, attempt, schema, run_uuid, head,
                                          terminal_transition, sequence, previous, from_head)
        sequence, previous, from_head = appended["sequence"] + 1, appended["line_digest"], head

        # The witness grant is revoked only after the terminal state.
        self.admin_sql(self.owner_cli(["--command=sql", "--kind=witness-revoke", f"--case={case}", f"--attempt={attempt}"]).stdout)
        self.validate_grants("validate-witness-observer", self.grants(WITNESS))
        preserved = self.preserve(inbox)
        self.record_case(case_run_id, case, attempt, schema, run_uuid, source, status, evidence_status, event_completeness,
                         inbox, preserved, head, sequence)
        self.out(f"case={case} status={'pass' if status == 0 else 'failed'} witness={evidence_status} "
                 f"event_completeness={event_completeness} terminal={terminal_transition} preserved={preserved}")
        return head, sequence, previous, from_head, status

    def preserve(self, inbox: str) -> str:
        completed = self.runner.run([BASH, "-p", PRESERVER, f"--source-dir={inbox}", "--apply",
                                     f"--owner-user={self.config.owner.name}"],
                                    env={"UIM_QA_BATCHD_CUSTODY_BASE": self.config.base}, timeout=120)
        if completed.returncode != 0:
            raise HelperError(self._failure_text("preservation", completed))
        lines = [line for line in completed.stdout.splitlines() if "target=" in line]
        require(bool(lines), "preservation target")
        return lines[-1].split("target=", 1)[1].strip()

    def record_case(self, case_run_id: str, case: int, attempt: int, schema: str, run_uuid: str, source: str,
                    status: int, witness_status: str, event_completeness: str, inbox: str, preserved: str, head: str,
                    sequence: int) -> None:
        directory = os.path.join(self.config.executions, case_run_id)
        if not self.fs.exists(directory):
            self.fs.mkdir(directory, 0o700, self.config.owner.uid, self.config.owner.gid)
        record = {"format": "uim-qa3316-batchd-case-record-v1", "case": case, "attempt": attempt, "schema": schema,
                  "run_uuid": run_uuid, "source_sha256": source, "exit_status": status,
                  "witness_status": witness_status, "event_completeness": event_completeness,
                  "deployment_append_only": "NOT VERIFIED",
                  "inbox": inbox, "preserved": preserved, "ledger_head": head, "journal_sequence": sequence,
                  "recorded_at": utc(self.clock())}
        self.fs.write_once(os.path.join(directory, f"case-{case:02d}.json"),
                           json.dumps(record, separators=(",", ":")).encode("utf-8"), 0o600,
                           self.config.owner.uid, self.config.owner.gid)

    def pilot(self, first: int, last: int, authorization: str, apply: bool) -> None:
        require(1 <= first <= last <= 51, "case range")
        if not apply:
            self.out(f"DRY pilot cases={first}-{last} authorization={authorization}")
            self.out("DRY sequence: preflight, state head, per case: created -> grant -> baseline -> running -> run -> ran/failed -> witness -> revoke -> probe -> observe -> terminal -> witness revoke -> preserve")
            return
        self.require_root()
        state = self.read_private_json(self.config.state_head, self.config.owner,
                                       ["format", "ledger_head", "generation", "approval_id", "expires_at", "initialized_at", "authorization"])
        tail = self.journal_tail()
        head = state["ledger_head"] if tail is None else tail["head"]
        require(tail is None or tail["ledger_id"] == head.split(":", 1)[0], "journal ledger")
        ledger = self.state_inspect(head)
        require(ledger["active"] is None, "interrupted case; run recover-case and stop")
        entries = ledger["entries"]
        require(all(entry["state"] == "revoked" for entry in entries),
                "a prior case is not cleanly revoked; stop or use the separately approved recovery path")
        runner_handoff, witness_handoff, source, observer_ready = self.preflight(
            require_ledger=True, resume=tail is not None, expected_schemas=[entry["schema"] for entry in entries])
        if not observer_ready:
            self.admin_sql(self.owner_cli(["--command=sql", "--kind=observer"]).stdout)
            self.validate_grants("validate-witness-observer", self.grants(WITNESS))
            self.out("witness-observer-grant=applied (Q-14)")
        sequence, previous, from_head = (0, GENESIS, "") if tail is None else (tail["sequence"] + 1, tail["line_digest"], tail["head"])
        case_run_id = utc_compact(self.clock()) + "-" + secrets.token_hex(4)
        for case in range(first, last + 1):
            head, sequence, previous, from_head, status = self.case_flow(
                case, authorization, runner_handoff, witness_handoff, source, head, sequence, previous, from_head,
                case_run_id)
            if status != 0:
                raise HelperError(f"case {case} failed; stop and preserve the run")


def parse_cases(value: str) -> tuple[int, int]:
    if "-" in value:
        first, last = value.split("-", 1)
    else:
        first = last = value
    require(first.isdigit() and last.isdigit(), "case range")
    return int(first), int(last)


def parse_arguments(argv: Sequence[str]) -> tuple[str, dict[str, str], bool]:
    command = argv[0] if argv else ""
    options: dict[str, str] = {}
    apply = False
    for argument in argv[1:]:
        if argument == "--apply":
            apply = True
        elif argument == "--dry-run":
            apply = False
        elif argument.startswith("--") and "=" in argument:
            key, value = argument[2:].split("=", 1)
            require(key not in options and key and value != "", "argument")
            options[key] = value
        else:
            raise HelperError("unknown argument")
    return command, options, apply


def main(argv: Sequence[str]) -> int:
    try:
        config = config_from_environment()
        helper = Helper(config)
        command, options, apply = parse_arguments(argv)
        if command == "status":
            helper.status()
        elif command == "accept-source":
            require("sha" in options and "authorization" in options, "accept-source arguments")
            helper.accept_source(options["sha"], options["authorization"], apply)
        elif command == "state-init":
            require("authorization" in options, "state-init arguments")
            helper.init_state(options["authorization"], apply)
        elif command == "recover-case":
            require(all(key in options for key in ("case", "runtime", "inbox", "authorization")), "recover-case arguments")
            require(re.fullmatch(r"(?:[1-9]|[1-4][0-9]|5[01])", options["case"]) is not None, "recover-case case")
            require(re.fullmatch(r"[0-9]", options.get("attempt", "0")) is not None, "recover-case attempt")
            helper.recover_case(int(options["case"]), int(options.get("attempt", "0")), options["authorization"],
                                options["runtime"], options["inbox"], apply)
        elif command == "pilot":
            require("cases" in options and "authorization" in options, "pilot arguments")
            first, last = parse_cases(options["cases"])
            helper.pilot(first, last, options["authorization"], apply)
        elif command == "preflight":
            if not apply:
                helper.out("DRY preflight: target/accounts/grants/private custody/source/state checks")
            else:
                helper.preflight(require_ledger=True)
                helper.out("preflight=pass")
        else:
            raise HelperError("unknown command")
        return 0
    except HelperError as error:
        print(f"Refusing Batch D owner helper: {error}. Stop and preserve the run.", file=sys.stderr)
        return 2
    except Exception as error:
        print(f"Refusing Batch D owner helper: unexpected error ({safe_exception_detail(error)}). "
              "Stop and preserve the run.", file=sys.stderr)
        return 2


if __name__ == "__main__":
    sys.exit(main(sys.argv[1:]))
