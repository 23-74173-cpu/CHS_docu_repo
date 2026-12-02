#!/usr/bin/env python3
import fcntl
import hashlib
import os
import re
import stat
import subprocess
import sys
import tempfile
import xml.etree.ElementTree as ET
from pathlib import Path


CHUNK_SIZE = 25
OUTPUT_FLAGS = os.O_WRONLY | os.O_CREAT | os.O_EXCL | getattr(os, "O_NOFOLLOW", 0)
READ_FLAGS = os.O_RDONLY | getattr(os, "O_NOFOLLOW", 0)


def refuse(message):
    print(f"Refusing Phase 10B chunk runner: {message}", file=sys.stderr)
    raise SystemExit(2)


def check_available_memory():
    try:
        minimum_text = os.environ["UIM_QA_PHASE10B_MIN_AVAILABLE_MB"]
    except KeyError:
        refuse("minimum available-memory threshold is missing or malformed")
    if re.fullmatch(r"[0-9]{4}", minimum_text) is None:
        refuse("minimum available-memory threshold is outside the permitted range")
    minimum = int(minimum_text)
    if not 3072 <= minimum <= 6144:
        refuse("minimum available-memory threshold is outside the permitted range")
    try:
        rows = [
            line.split()
            for line in Path("/proc/meminfo").read_text(encoding="ascii").splitlines()
            if line.startswith("MemAvailable:")
        ]
    except (OSError, UnicodeError):
        refuse("cannot read /proc/meminfo")
    if len(rows) != 1 or len(rows[0]) != 3 or rows[0][2] != "kB":
        refuse("MemAvailable reading is missing or malformed")
    if re.fullmatch(r"[0-9]+", rows[0][1]) is None:
        refuse("MemAvailable reading is missing or malformed")
    available_mb = int(rows[0][1]) // 1024
    if available_mb < minimum:
        refuse(f"available memory is below the required {minimum} MiB")


def verify_wrapper_context(root):
    expected = {
        "UIM_QA_PHASE10B_CHUNKED": "1",
        "UIM_QA_ROLE": "phpunit",
        "DB_CONNECTION": "mysql",
        "DB_HOST": "127.0.0.1",
        "DB_PORT": "3316",
        "DB_DATABASE": "test_uim_qa3316_phpunit",
        "DB_USERNAME": "uim_qa_phpunit",
        "UIM_QA_PHPUNIT_DB": "test_uim_qa3316_phpunit",
        "UIM_QA_PHPUNIT_USERNAME": "uim_qa_phpunit",
        "UIM_TEST_DISPOSABLE_DB": "test_uim_qa3316_phpunit",
    }
    if any(os.environ.get(name) != value for name, value in expected.items()):
        refuse("required guarded PHPUnit wrapper context is missing")
    if re.fullmatch(r"[a-fA-F0-9]{64}", os.environ.get("UIM_QA_EXPECTED_SOURCE_IDENTITY", "")) is None:
        refuse("approved source identity is missing or malformed")
    if not os.environ.get("HOME"):
        refuse("controlled HOME is missing from the PHPUnit environment")

    try:
        instance_lock_descriptor = int(os.environ["UIM_QA_INSTANCE_LOCK_FD"])
    except (KeyError, ValueError):
        refuse("instance-wide QA lock descriptor is missing")

    instance_lock = subprocess.run(
        [
            "/usr/bin/python3",
            "-I",
            str(root / "scripts/qa/qa-instance-lock.py"),
            "verify",
            "shared",
            "3316",
        ],
        cwd=root,
        env=os.environ.copy(),
        pass_fds=(instance_lock_descriptor,),
        capture_output=True,
        check=False,
    )
    if instance_lock.returncode != 0:
        refuse("instance-wide QA lock is not held")

    try:
        descriptor = int(os.environ["UIM_QA_LOCK_FD"])
        info = os.fstat(descriptor)
        identity = "\n".join(
            ("mysql", "127.0.0.1", "3316", "test_uim_qa3316_phpunit")
        )
        lock_path = Path("/tmp") / f"uim-qa-phpunit-locks-{os.getuid()}" / (
            hashlib.sha256(identity.encode("ascii")).hexdigest() + ".lock"
        )
        if (
            not stat.S_ISREG(info.st_mode)
            or info.st_uid != os.getuid()
            or stat.S_IMODE(info.st_mode) != 0o600
            or info.st_nlink != 1
            or os.readlink(f"/proc/self/fd/{descriptor}") != str(lock_path)
        ):
            refuse("disposable-schema QA lock descriptor is invalid")
        probe = os.open(lock_path, os.O_RDWR | getattr(os, "O_NOFOLLOW", 0))
        try:
            fcntl.flock(probe, fcntl.LOCK_EX | fcntl.LOCK_NB)
        except BlockingIOError:
            pass
        else:
            fcntl.flock(probe, fcntl.LOCK_UN)
            refuse("disposable-schema QA lock is not held")
        finally:
            os.close(probe)
    except (KeyError, OSError, ValueError):
        refuse("disposable-schema QA lock is unavailable")


def verify_source_identity(root):
    verification = subprocess.run(
        [
            "/usr/bin/python3",
            "-I",
            str(root / "scripts/qa/phase10a-source-identity.py"),
            "verify",
            str(root),
            os.environ["UIM_QA_EXPECTED_SOURCE_IDENTITY"],
        ],
        cwd=root,
        env=os.environ.copy(),
        capture_output=True,
        check=False,
    )
    if verification.returncode != 0:
        refuse("source identity changed before a Phase 10B test chunk")


def private_regular(path, *, expected_mode=0o600):
    info = path.lstat()
    if (
        not stat.S_ISREG(info.st_mode)
        or info.st_uid != os.getuid()
        or stat.S_IMODE(info.st_mode) != expected_mode
        or info.st_nlink != 1
    ):
        raise OSError("unsafe private output")


def redact_file(path, secrets):
    private_regular(path)
    fd, temporary_name = tempfile.mkstemp(prefix=".phase10b-redact-", dir=path.parent)
    temporary_path = Path(temporary_name)
    try:
        os.fchmod(fd, 0o600)
        with (
            os.fdopen(fd, "wb") as destination,
            os.fdopen(os.open(path, READ_FLAGS), "rb") as source,
        ):
            private_regular(path)
            stream_redacted(source, destination, secrets)
        private_regular(path)
        os.replace(temporary_path, path)
        private_regular(path)
    finally:
        try:
            temporary_path.unlink()
        except FileNotFoundError:
            pass


def junit_is_complete(path):
    try:
        root_name = None
        depth = 0
        for event, element in ET.iterparse(path, events=("start", "end")):
            if event == "start":
                if depth == 0:
                    root_name = element.tag
                depth += 1
            else:
                depth -= 1
                element.clear()
        return root_name == "testsuites" and depth == 0
    except ET.ParseError:
        return False


def contains_bytes(path, markers):
    overlap = max(map(len, markers)) - 1
    pending = b""
    with path.open("rb") as handle:
        while chunk := handle.read(65536):
            buffered = pending + chunk
            if any(marker in buffered for marker in markers):
                return True
            pending = buffered[-overlap:] if overlap else b""
    return False


def publish_no_replace(source, destination):
    private_regular(source)
    os.link(source, destination, follow_symlinks=False)
    source.unlink()
    private_regular(destination)


def stream_redacted(source, destination, secrets):
    overlap = max((len(secret) for secret in secrets), default=1) - 1
    pending = b""
    while True:
        chunk = source.read(65536)
        buffered = pending + chunk
        boundary = len(buffered) if not chunk else max(0, len(buffered) - overlap)
        for secret in secrets:
            start = 0
            while True:
                match = buffered.find(secret, start)
                if match < 0:
                    break
                end = match + len(secret)
                if match < boundary < end:
                    boundary = match
                start = match + 1
            if chunk:
                for prefix_length in range(1, min(len(secret), len(buffered) + 1)):
                    if buffered.endswith(secret[:prefix_length]):
                        boundary = min(boundary, len(buffered) - prefix_length)
        ready, pending = buffered[:boundary], buffered[boundary:]
        for secret in secrets:
            ready = ready.replace(secret, b"[REDACTED]")
        destination.write(ready)
        destination.flush()
        if not chunk:
            break
    destination.flush()
    os.fsync(destination.fileno())


def main():
    if len(sys.argv) < 5:
        refuse("expected private output directory, prefix, chunk size and pinned test files")

    root = Path(__file__).resolve().parents[2]
    verify_wrapper_context(root)
    output_directory = Path(sys.argv[1])
    prefix = sys.argv[2]
    try:
        chunk_size = int(sys.argv[3])
    except ValueError:
        refuse("chunk size is invalid")
    test_files = sys.argv[4:]

    if chunk_size != CHUNK_SIZE:
        refuse("chunk size must remain pinned at 25 files")
    if re.fullmatch(r"phase10b-broad(?:-single-[A-Za-z0-9]+)?", prefix) is None:
        refuse("output prefix is invalid")
    if not output_directory.is_absolute() or output_directory.resolve(strict=True) != output_directory:
        refuse("private output directory is not canonical")
    info = output_directory.stat()
    if not stat.S_ISDIR(info.st_mode) or info.st_uid != os.getuid() or stat.S_IMODE(info.st_mode) != 0o700:
        refuse("private output directory ownership or mode is invalid")
    if not test_files or len(test_files) != len(set(test_files)):
        refuse("test selection is empty or contains duplicates")
    check_available_memory()

    canonical_files = []
    for relative in test_files:
        if re.fullmatch(r"tests/(?:Feature|Unit)/[A-Za-z0-9_-]+\.php", relative) is None:
            refuse("test selection contains an invalid path")
        path = root / relative
        if not path.is_file() or path.is_symlink() or path.resolve(strict=True) != path:
            refuse("test selection contains a missing or unsafe file")
        canonical_files.append(relative)

    chunks = [
        canonical_files[index:index + CHUNK_SIZE]
        for index in range(0, len(canonical_files), CHUNK_SIZE)
    ]
    outputs = []
    for number in range(1, len(chunks) + 1):
        label = f"{number:02d}"
        log_path = output_directory / f"{prefix}-chunk{label}.log"
        junit_path = output_directory / f"{prefix}-chunk{label}.junit.xml"
        pending_junit_path = output_directory / f"{prefix}-chunk{label}.junit.xml.pending"
        for output_path in (log_path, junit_path, pending_junit_path):
            if output_path.exists() or output_path.is_symlink():
                refuse("a chunk output already exists")
        outputs.append((log_path, junit_path, pending_junit_path))

    secrets = [
        value.encode()
        for value in (
            os.environ.get("DB_PASSWORD", ""),
            os.environ.get("DB_USERNAME", ""),
            os.environ.get("APP_KEY", ""),
        )
        if value
    ]
    overall_status = 0

    for number, (files, (log_path, junit_path, pending_junit_path)) in enumerate(zip(chunks, outputs), start=1):
        verify_wrapper_context(root)
        verify_source_identity(root)
        check_available_memory()
        log_fd = junit_fd = None
        try:
            log_fd = os.open(log_path, OUTPUT_FLAGS, 0o600)
            os.fchmod(log_fd, 0o600)
            junit_fd = os.open(pending_junit_path, OUTPUT_FLAGS, 0o600)
            os.fchmod(junit_fd, 0o600)
            os.close(junit_fd)
            junit_fd = None
        except OSError:
            if log_fd is not None:
                os.close(log_fd)
            if junit_fd is not None:
                os.close(junit_fd)
            refuse("cannot create private chunk outputs")

        log_handle = os.fdopen(log_fd, "w+b")
        command = [
            str(root / "vendor/bin/phpunit"),
            "--testdox",
            "--log-junit",
            str(pending_junit_path),
            *files,
        ]
        try:
            process = subprocess.Popen(
                command,
                cwd=root,
                env=os.environ.copy(),
                stdout=subprocess.PIPE,
                stderr=subprocess.STDOUT,
            )
        except OSError:
            status = 127
            log_handle.write(b"\nPHPUnit process could not be started.\n")
        else:
            try:
                with process.stdout:
                    stream_redacted(process.stdout, log_handle, secrets)
            except OSError:
                if process.poll() is None:
                    process.kill()
                process.wait()
                raise
            else:
                status = process.wait()

        log_handle.flush()
        os.fsync(log_handle.fileno())
        log_handle.close()
        crashed = status < 0 or contains_bytes(
            log_path,
            (b"Premature end of PHP process", b"Fatal error:"),
        )
        outcome = "CRASHED" if crashed else ("PASSED" if status == 0 else "FAILED")

        try:
            private_regular(pending_junit_path)
            redact_file(pending_junit_path, secrets)
            if junit_is_complete(pending_junit_path):
                publish_no_replace(pending_junit_path, junit_path)
            else:
                outcome = "CRASHED" if crashed else "FAILED"
                overall_status = 1
        except OSError:
            refuse(f"chunk {number:02d} report could not be secured")

        log_fd = os.open(
            log_path,
            os.O_WRONLY | os.O_APPEND | getattr(os, "O_NOFOLLOW", 0),
        )
        try:
            private_regular(log_path)
            log_handle = os.fdopen(log_fd, "ab")
        except OSError:
            os.close(log_fd)
            raise
        with log_handle:
            log_handle.write(
                f"\nPhase 10B chunk {number:02d}: {outcome} (exit {status})\n".encode()
            )
            log_handle.flush()
            os.fsync(log_handle.fileno())
        try:
            redact_file(log_path, secrets)
        except OSError:
            refuse(f"chunk {number:02d} log could not be secured")
        print(f"Phase 10B chunk {number:02d}: {outcome} (exit {status}); {len(files)} files")
        if status != 0 or crashed or outcome != "PASSED":
            overall_status = 1

    return overall_status


if __name__ == "__main__":
    raise SystemExit(main())
