#!/usr/bin/env python3
"""Build and verify a user-owned Phase 10B staging snapshot."""

import argparse
import fnmatch
import hashlib
import json
import os
import posixpath
import re
import stat
import sys
from pathlib import Path, PurePosixPath


FORMAT_VERSION = 1
METADATA_NAME = "UIM_SNAPSHOT.json"
POLICY_PATH = Path(__file__).resolve().with_name("phase10b-snapshot-policy.json")
HEX_256 = re.compile(r"[0-9a-f]{64}")
POLICY_KEYS = {
    "schema_version",
    "policy_manifest",
    "included_roots",
    "included_files",
    "excluded_top_level",
    "excluded_paths",
    "excluded_name_patterns",
    "allowed_internal_symlinks",
    "generated_content",
    "selection_manifest",
}
SELECTION_KEYS = {
    "schema_version",
    "feature_count",
    "unit_count",
    "chunk_sizes",
    "prohibited_paths",
    "files",
}
RUNTIME_KEYS = {
    "schema_version",
    "runtime_id",
    "runtime_artifact",
    "platform",
    "php",
    "executables",
    "shared_libraries",
}


class SnapshotError(Exception):
    pass


def refuse(message):
    raise SnapshotError(message)


def canonical_json(value):
    return json.dumps(
        value,
        ensure_ascii=True,
        sort_keys=True,
        separators=(",", ":"),
    ).encode("ascii")


def digest_bytes(value):
    return hashlib.sha256(value).hexdigest()


def digest_file_descriptor(fd):
    digest = hashlib.sha256()
    size = 0
    while True:
        block = os.read(fd, 1024 * 1024)
        if not block:
            break
        digest.update(block)
        size += len(block)
    return digest.hexdigest(), size


def load_json(path):
    candidate = Path(path)
    try:
        info = candidate.lstat()
        resolved = candidate.resolve(strict=True)
    except OSError as error:
        refuse(f"cannot read a valid JSON manifest ({error.__class__.__name__})")
    if (
        not candidate.is_absolute()
        or str(resolved) != str(candidate)
        or not stat.S_ISREG(info.st_mode)
        or info.st_nlink != 1
    ):
        refuse("JSON manifest path is not a canonical regular file")
    try:
        content = candidate.read_bytes()
    except OSError as error:
        refuse(f"cannot read a valid JSON manifest ({error.__class__.__name__})")
    return load_json_bytes(content)


def load_json_bytes(content):
    def unique_pairs(pairs):
        result = {}
        for key, value in pairs:
            if key in result:
                refuse("JSON contains a duplicate key")
            result[key] = value
        return result

    try:
        return json.loads(
            content.decode("utf-8"),
            object_pairs_hook=unique_pairs,
        )
    except SnapshotError:
        raise
    except (OSError, UnicodeError, json.JSONDecodeError) as error:
        refuse(f"cannot read a valid JSON manifest ({error.__class__.__name__})")


def safe_relative(value, *, allow_root=False):
    if not isinstance(value, str) or not value or "\x00" in value or "\\" in value:
        refuse("manifest path is empty or malformed")
    try:
        value.encode("utf-8", "strict")
    except UnicodeError:
        refuse("manifest path is not valid UTF-8")
    path = PurePosixPath(value)
    if (
        path.is_absolute()
        or any(part in ("", ".", "..") for part in path.parts)
        or path.as_posix() != value
        or (not allow_root and value == ".")
    ):
        refuse("manifest path is not a normalized relative path")
    return value


def validate_unique_paths(values, label, *, allow_root=False):
    if not isinstance(values, list) or not values:
        refuse(f"{label} must be a non-empty list")
    checked = [safe_relative(value, allow_root=allow_root) for value in values]
    if len(checked) != len(set(checked)):
        refuse(f"{label} contains duplicate paths")
    return checked


def validate_policy(policy):
    if not isinstance(policy, dict) or set(policy) != POLICY_KEYS:
        refuse("source policy has missing or unexpected fields")
    if policy["schema_version"] != FORMAT_VERSION:
        refuse("source policy version is unsupported")
    roots = validate_unique_paths(policy["included_roots"], "included roots")
    files = validate_unique_paths(policy["included_files"], "included files")
    excluded_top = validate_unique_paths(
        policy["excluded_top_level"], "excluded top-level entries"
    )
    excluded_paths = validate_unique_paths(
        policy["excluded_paths"], "excluded paths"
    )
    selection_path = safe_relative(policy["selection_manifest"])
    policy_path = safe_relative(policy["policy_manifest"])
    patterns = policy["excluded_name_patterns"]
    if (
        not isinstance(patterns, list)
        or not patterns
        or any(not isinstance(item, str) or not item or "/" in item for item in patterns)
        or len(patterns) != len(set(patterns))
    ):
        refuse("excluded name patterns are malformed")
    symlinks = policy["allowed_internal_symlinks"]
    if not isinstance(symlinks, dict):
        refuse("internal symlink allowlist is malformed")
    for link, target in symlinks.items():
        safe_relative(link)
        if not isinstance(target, str) or not target or target.startswith("/"):
            refuse("internal symlink target is not relative")
        if link in excluded_paths:
            refuse("a symlink cannot be both excluded and allowlisted")
    generated = policy["generated_content"]
    if not isinstance(generated, dict) or not generated:
        refuse("generated-content policy is missing")
    for path, decision in generated.items():
        safe_relative(path)
        if not isinstance(decision, str) or not decision.strip():
            refuse("generated-content policy is malformed")

    for path in roots + files + [selection_path, policy_path]:
        if path in excluded_top:
            refuse("an included path conflicts with a top-level exclusion")
        if path.split("/", 1)[0] in roots and path in roots:
            continue
        if path.split("/", 1)[0] in excluded_top:
            refuse("an included path conflicts with a top-level exclusion")
    for index, left in enumerate(roots):
        for right in roots[index + 1 :]:
            if left.startswith(right + "/") or right.startswith(left + "/"):
                refuse("included roots overlap")
    for path in files:
        if any(path == root or path.startswith(root + "/") for root in roots):
            refuse("an exact included file overlaps an included root")
        if path in excluded_paths:
            refuse("an exact included file conflicts with an exclusion")
    if set(roots) & set(excluded_paths):
        refuse("an included root conflicts with an exclusion")
    if set(files) & set(excluded_paths):
        refuse("an included file conflicts with an exclusion")
    if selection_path not in files and not any(
        selection_path.startswith(root + "/") for root in roots
    ):
        refuse("selection manifest is outside included source")
    if policy_path not in files and not any(
        policy_path.startswith(root + "/") for root in roots
    ):
        refuse("source policy is outside included source")
    return policy


def validate_selection(selection):
    if not isinstance(selection, dict) or set(selection) != SELECTION_KEYS:
        refuse("test-selection manifest has missing or unexpected fields")
    if selection["schema_version"] != FORMAT_VERSION:
        refuse("test-selection manifest version is unsupported")
    files = validate_unique_paths(selection["files"], "test selection")
    if any(
        re.fullmatch(r"tests/(?:Feature|Unit)/[A-Za-z0-9_-]+\.php", path) is None
        for path in files
    ):
        refuse("test selection contains an invalid test path")
    if len(files) != 123:
        refuse("test selection must contain exactly 123 paths")
    feature_count = sum(path.startswith("tests/Feature/") for path in files)
    unit_count = sum(path.startswith("tests/Unit/") for path in files)
    if (
        selection["feature_count"] != 68
        or selection["unit_count"] != 55
        or feature_count != 68
        or unit_count != 55
    ):
        refuse("test-selection composition must remain 68 Feature and 55 Unit paths")
    if selection["chunk_sizes"] != [25, 25, 25, 25, 23]:
        refuse("test-selection chunk boundaries are not the approved five chunks")
    if sum(selection["chunk_sizes"]) != len(files):
        refuse("test-selection chunk boundaries do not cover the selection")
    prohibited = validate_unique_paths(
        selection["prohibited_paths"], "prohibited test paths"
    )
    if set(files) & set(prohibited):
        refuse("test selection includes a prohibited test path")
    return selection


def _validate_runtime_file(item, *, require_role=False):
    keys = {"path", "sha256"}
    if require_role:
        keys.add("role")
    if not isinstance(item, dict) or set(item) != keys:
        refuse("runtime file identity has missing or unexpected fields")
    path = item["path"]
    expected = item["sha256"]
    if (
        not isinstance(path, str)
        or not os.path.isabs(path)
        or not isinstance(expected, str)
        or HEX_256.fullmatch(expected) is None
    ):
        refuse("runtime file identity is malformed")
    candidate = Path(path)
    try:
        resolved = candidate.resolve(strict=True)
        info = candidate.lstat()
    except OSError:
        refuse("a required runtime identity file is unavailable")
    if (
        str(resolved) != path
        or stat.S_ISLNK(info.st_mode)
        or not stat.S_ISREG(info.st_mode)
        or info.st_nlink != 1
    ):
        refuse("runtime identity path is not a canonical regular file")
    digest = hashlib.sha256()
    try:
        fd = os.open(candidate, os.O_RDONLY | getattr(os, "O_NOFOLLOW", 0))
        try:
            before = os.fstat(fd)
            if (before.st_dev, before.st_ino) != (info.st_dev, info.st_ino):
                refuse("runtime identity file changed before hashing")
            while True:
                block = os.read(fd, 1024 * 1024)
                if not block:
                    break
                digest.update(block)
            after = os.fstat(fd)
        finally:
            os.close(fd)
    except OSError:
        refuse("cannot verify a required runtime identity file")
    if (
        before.st_dev,
        before.st_ino,
        before.st_size,
        before.st_mtime_ns,
        before.st_ctime_ns,
    ) != (
        after.st_dev,
        after.st_ino,
        after.st_size,
        after.st_mtime_ns,
        after.st_ctime_ns,
    ):
        refuse("runtime identity file changed while being verified")
    if digest.hexdigest() != expected:
        refuse("runtime file digest does not match the runtime manifest")
    if require_role and item["role"] not in {
        "php_binary",
        "php_configuration",
        "php_extension",
        "shared_library",
        "runtime_executable",
    }:
        refuse("runtime file role is unsupported")
    return path


def validate_runtime(runtime):
    if not isinstance(runtime, dict) or set(runtime) != RUNTIME_KEYS:
        refuse("runtime manifest has missing or unexpected fields")
    if runtime["schema_version"] != FORMAT_VERSION:
        refuse("runtime manifest version is unsupported")
    if not isinstance(runtime["runtime_id"], str) or not runtime["runtime_id"].strip():
        refuse("runtime identity label is missing")
    artifact = runtime["runtime_artifact"]
    if (
        not isinstance(artifact, dict)
        or set(artifact) != {"kind", "sha256"}
        or artifact["kind"] not in {"rootfs", "oci-image"}
        or not isinstance(artifact["sha256"], str)
        or HEX_256.fullmatch(artifact["sha256"]) is None
        or runtime["runtime_id"] != "sha256:" + artifact["sha256"]
    ):
        refuse("runtime artifact must be bound to a complete SHA-256 identity")
    platform = runtime["platform"]
    if not isinstance(platform, dict) or set(platform) != {
        "id",
        "version",
        "architecture",
        "kernel",
    }:
        refuse("runtime platform identity is incomplete")
    if any(not isinstance(value, str) or not value.strip() for value in platform.values()):
        refuse("runtime platform identity is malformed")
    php = runtime["php"]
    if not isinstance(php, dict) or set(php) != {
        "version",
        "sapi",
        "binary",
        "ini_files",
        "extensions",
    }:
        refuse("PHP runtime identity is incomplete")
    if any(not isinstance(php[key], str) or not php[key].strip() for key in ("version", "sapi")):
        refuse("PHP runtime version or SAPI is malformed")
    _validate_runtime_file({**php["binary"], "role": "php_binary"}, require_role=True)
    if not isinstance(php["ini_files"], list) or not php["ini_files"]:
        refuse("PHP configuration files must be explicitly identified")
    for item in php["ini_files"]:
        if not isinstance(item, dict):
            refuse("PHP configuration identity is malformed")
        _validate_runtime_file({**item, "role": "php_configuration"}, require_role=True)
    extensions = php["extensions"]
    if not isinstance(extensions, list) or not extensions:
        refuse("PHP extensions must be explicitly identified")
    extension_names = set()
    for extension in extensions:
        if (
            not isinstance(extension, dict)
            or set(extension) != {"name", "version", "path", "sha256"}
            or not isinstance(extension["name"], str)
            or not extension["name"].strip()
            or not isinstance(extension["version"], str)
            or not extension["version"].strip()
            or extension["name"] in extension_names
        ):
            refuse("PHP extension identity is malformed or duplicated")
        extension_names.add(extension["name"])
        _validate_runtime_file(
            {
                "path": extension["path"],
                "sha256": extension["sha256"],
                "role": "php_extension",
            },
            require_role=True,
        )
    executables = runtime["executables"]
    if not isinstance(executables, list) or not executables:
        refuse("runtime executable closure must be explicitly identified")
    executable_names = set()
    executable_paths = set()
    for executable in executables:
        if (
            not isinstance(executable, dict)
            or set(executable) != {"name", "version", "path", "sha256"}
            or not isinstance(executable["name"], str)
            or not executable["name"].strip()
            or not isinstance(executable["version"], str)
            or not executable["version"].strip()
            or executable["name"] in executable_names
        ):
            refuse("runtime executable identity is malformed or duplicated")
        path = _validate_runtime_file(
            {
                "path": executable["path"],
                "sha256": executable["sha256"],
                "role": "runtime_executable",
            },
            require_role=True,
        )
        if not Path(path).stat().st_mode & 0o111:
            refuse("runtime executable is not marked executable")
        if path in executable_paths:
            refuse("runtime executable paths must be unique")
        executable_names.add(executable["name"])
        executable_paths.add(path)
    required_executables = {
        "awk",
        "basename",
        "bash",
        "chmod",
        "dirname",
        "env",
        "flock",
        "id",
        "mkdir",
        "mktemp",
        "php",
        "python3",
        "realpath",
        "rm",
        "sha256sum",
        "stat",
    }
    if not required_executables.issubset(executable_names):
        refuse("runtime manifest omits an executable required by the Phase 10B runner")
    libraries = runtime["shared_libraries"]
    if not isinstance(libraries, list) or not libraries:
        refuse("shared runtime libraries must be explicitly identified")
    library_paths = set()
    for item in libraries:
        if not isinstance(item, dict):
            refuse("shared runtime library identity is malformed")
        path = _validate_runtime_file({**item, "role": "shared_library"}, require_role=True)
        if path in library_paths:
            refuse("shared runtime library list contains a duplicate path")
        library_paths.add(path)
    return runtime


def _mode(info):
    if info.st_mode & (stat.S_ISUID | stat.S_ISGID | stat.S_ISVTX):
        refuse("set-id or sticky source entries are not permitted")
    return stat.S_IMODE(info.st_mode)


def _excluded(path, policy):
    if any(path == item or path.startswith(item + "/") for item in policy["excluded_paths"]):
        return True
    name = path.rsplit("/", 1)[-1]
    if name == ".env.example":
        return False
    return any(fnmatch.fnmatchcase(name, pattern) for pattern in policy["excluded_name_patterns"])


def _symlink_target_path(path, target):
    normalized = posixpath.normpath(posixpath.join(posixpath.dirname(path), target))
    return safe_relative(normalized)


def _included_roots(policy):
    return policy["included_roots"]


def _expected_top_level(policy):
    names = set(policy["included_roots"])
    names.update(path.split("/", 1)[0] for path in policy["included_files"])
    names.update(policy["excluded_top_level"])
    return names


def _validate_top_level(root_fd, policy, *, snapshot=False):
    actual = set(os.listdir(root_fd))
    expected = _expected_top_level(policy)
    if snapshot:
        expected.add(METADATA_NAME)
    unexpected = actual - expected
    missing = (set(policy["included_roots"]) | {
        path.split("/", 1)[0] for path in policy["included_files"]
    }) - actual
    if unexpected:
        refuse("source contains an unclassified top-level entry")
    if missing:
        refuse("source is missing a required top-level entry")


def _stat_record(path, info, *, digest=None, target=None):
    if stat.S_ISDIR(info.st_mode):
        kind = "directory"
        size = 0
    elif stat.S_ISREG(info.st_mode):
        kind = "file"
        size = info.st_size
    elif stat.S_ISLNK(info.st_mode):
        kind = "symlink"
        size = info.st_size
    else:
        refuse("special filesystem entries are not permitted")
    record = {
        "path": path,
        "type": kind,
        "mode": f"{_mode(info):04o}",
        "size": size,
        "sha256": digest,
    }
    if target is not None:
        record["target"] = target
    return record


def _open_directory_at(parent_fd, name):
    flags = os.O_RDONLY | os.O_DIRECTORY | getattr(os, "O_NOFOLLOW", 0)
    try:
        return os.open(name, flags, dir_fd=parent_fd)
    except OSError:
        refuse("source directory changed or contains an unsafe symlink")


def _hash_file_at(parent_fd, name, expected_info=None):
    flags = os.O_RDONLY | getattr(os, "O_NOFOLLOW", 0)
    try:
        fd = os.open(name, flags, dir_fd=parent_fd)
    except OSError:
        refuse("source file changed or is an unsafe symlink")
    try:
        before = os.fstat(fd)
        if not stat.S_ISREG(before.st_mode) or before.st_nlink != 1:
            refuse("regular source files must not be hard-linked")
        if expected_info is not None and (
            before.st_dev != expected_info.st_dev or before.st_ino != expected_info.st_ino
        ):
            refuse("source file changed during inventory")
        digest, size = digest_file_descriptor(fd)
        after = os.fstat(fd)
        if (
            before.st_dev,
            before.st_ino,
            before.st_size,
            before.st_mtime_ns,
            before.st_ctime_ns,
        ) != (
            after.st_dev,
            after.st_ino,
            after.st_size,
            after.st_mtime_ns,
            after.st_ctime_ns,
        ):
            refuse("source file changed while being hashed")
        if size != before.st_size:
            refuse("source file size changed while being hashed")
        return digest, size, before
    finally:
        os.close(fd)


def _readlink_at(parent_fd, name):
    try:
        target = os.readlink(name, dir_fd=parent_fd)
        target.encode("utf-8", "strict")
        return target
    except (OSError, UnicodeError):
        refuse("source symlink target is unreadable or not UTF-8")


def _walk_directory(root_fd, prefix, policy, entries):
    current_fd = root_fd if not prefix else None
    owned_fd = False
    if prefix:
        components = prefix.split("/")
        current_fd = os.dup(root_fd)
        owned_fd = True
        for component in components:
            next_fd = _open_directory_at(current_fd, component)
            os.close(current_fd)
            current_fd = next_fd
    try:
        for name in sorted(os.listdir(current_fd)):
            path = f"{prefix}/{name}" if prefix else name
            safe_relative(path)
            if _excluded(path, policy):
                continue
            info = os.stat(name, dir_fd=current_fd, follow_symlinks=False)
            if stat.S_ISDIR(info.st_mode):
                child_fd = _open_directory_at(current_fd, name)
                try:
                    child_info = os.fstat(child_fd)
                    if (info.st_dev, info.st_ino) != (child_info.st_dev, child_info.st_ino):
                        refuse("source directory changed during inventory")
                    entries.append(_stat_record(path, child_info))
                    _walk_directory(root_fd, path, policy, entries)
                finally:
                    os.close(child_fd)
            elif stat.S_ISREG(info.st_mode):
                digest, size, stable_info = _hash_file_at(current_fd, name, info)
                record = _stat_record(path, stable_info, digest=digest)
                record["size"] = size
                entries.append(record)
            elif stat.S_ISLNK(info.st_mode):
                target = _readlink_at(current_fd, name)
                if policy["allowed_internal_symlinks"].get(path) != target:
                    refuse("source contains an unexpected symlink")
                if target.startswith("/") or _symlink_escapes(path, target):
                    refuse("allowlisted symlink escapes the source boundary")
                digest = digest_bytes(target.encode("utf-8"))
                entries.append(_stat_record(path, info, digest=digest, target=target))
            else:
                refuse("source contains an unsupported filesystem entry")
    finally:
        if owned_fd:
            os.close(current_fd)


def _symlink_escapes(path, target):
    components = path.split("/")[:-1]
    for part in target.split("/"):
        if part in ("", "."):
            continue
        if part == "..":
            if not components:
                return True
            components.pop()
        else:
            components.append(part)
    return False


def _open_parent(root_fd, relative):
    parts = relative.split("/")
    current_fd = os.dup(root_fd)
    for component in parts[:-1]:
        next_fd = _open_directory_at(current_fd, component)
        os.close(current_fd)
        current_fd = next_fd
    return current_fd, parts[-1]


def read_json_relative(root, relative):
    root_fd = os.open(
        root,
        os.O_RDONLY | os.O_DIRECTORY | getattr(os, "O_NOFOLLOW", 0),
    )
    try:
        parent_fd, name = _open_parent(root_fd, safe_relative(relative))
        try:
            fd = os.open(
                name,
                os.O_RDONLY | getattr(os, "O_NOFOLLOW", 0),
                dir_fd=parent_fd,
            )
            try:
                info = os.fstat(fd)
                if not stat.S_ISREG(info.st_mode) or info.st_nlink != 1:
                    refuse("pinned JSON manifest is not a private regular source file")
                chunks = []
                while True:
                    block = os.read(fd, 65536)
                    if not block:
                        break
                    chunks.append(block)
                return load_json_bytes(b"".join(chunks))
            finally:
                os.close(fd)
        finally:
            os.close(parent_fd)
    finally:
        os.close(root_fd)


def inventory(root, policy, *, snapshot=False):
    policy = validate_policy(policy)
    root = Path(root)
    try:
        root_fd = os.open(
            root,
            os.O_RDONLY | os.O_DIRECTORY | getattr(os, "O_NOFOLLOW", 0),
        )
    except OSError:
        refuse("source or snapshot root is unavailable or unsafe")
    entries = []
    try:
        _validate_top_level(root_fd, policy, snapshot=snapshot)
        for included_root in policy["included_roots"]:
            info = os.stat(included_root, dir_fd=root_fd, follow_symlinks=False)
            if not stat.S_ISDIR(info.st_mode):
                refuse("an included source root is not a real directory")
            directory_fd = _open_directory_at(root_fd, included_root)
            try:
                stable_info = os.fstat(directory_fd)
                if (info.st_dev, info.st_ino) != (stable_info.st_dev, stable_info.st_ino):
                    refuse("included source root changed during inventory")
                entries.append(_stat_record(included_root, stable_info))
                _walk_directory(root_fd, included_root, policy, entries)
            finally:
                os.close(directory_fd)

        included_roots = policy["included_roots"]
        for relative in policy["included_files"]:
            safe_relative(relative)
            if _excluded(relative, policy):
                refuse("an exact included file matches a sensitive exclusion")
            parent_fd, name = _open_parent(root_fd, relative)
            try:
                info = os.stat(name, dir_fd=parent_fd, follow_symlinks=False)
                if not stat.S_ISREG(info.st_mode):
                    refuse("an exact included path is not a regular file")
                digest, size, stable_info = _hash_file_at(parent_fd, name, info)
                record = _stat_record(relative, stable_info, digest=digest)
                record["size"] = size
                entries.append(record)
            finally:
                os.close(parent_fd)

        # Record parent directories for explicitly included files, without traversing
        # unrelated children below those directories.
        known = {entry["path"] for entry in entries}
        for relative in policy["included_files"]:
            parts = relative.split("/")[:-1]
            for length in range(1, len(parts) + 1):
                parent = "/".join(parts[:length])
                if parent in known:
                    continue
                if any(parent == root_name or parent.startswith(root_name + "/") for root_name in included_roots):
                    continue
                parent_fd, name = _open_parent(root_fd, parent)
                try:
                    info = os.stat(name, dir_fd=parent_fd, follow_symlinks=False)
                    if not stat.S_ISDIR(info.st_mode):
                        refuse("included file parent is not a directory")
                    child_fd = _open_directory_at(parent_fd, name)
                    try:
                        stable_info = os.fstat(child_fd)
                        if (info.st_dev, info.st_ino) != (stable_info.st_dev, stable_info.st_ino):
                            refuse("included file parent changed during inventory")
                        entries.append(_stat_record(parent, stable_info))
                        known.add(parent)
                    finally:
                        os.close(child_fd)
                finally:
                    os.close(parent_fd)
    finally:
        os.close(root_fd)

    entries.sort(key=lambda item: item["path"])
    paths = [entry["path"] for entry in entries]
    if len(paths) != len(set(paths)):
        refuse("canonical inventory contains duplicate paths")
    entry_types = {entry["path"]: entry["type"] for entry in entries}
    for entry in entries:
        if entry["type"] == "symlink":
            target_path = _symlink_target_path(entry["path"], entry["target"])
            if entry_types.get(target_path) not in {"file", "directory"}:
                refuse("allowlisted symlink target is not an included file or directory")
    return entries


def load_config(source, policy_path):
    policy = validate_policy(load_json(policy_path))
    if canonical_json(read_json_relative(source, policy["policy_manifest"])) != canonical_json(policy):
        refuse("source policy file differs from the policy used for inventory")
    selection = validate_selection(read_json_relative(source, policy["selection_manifest"]))
    for path in selection["files"]:
        if not any(path == root or path.startswith(root + "/") for root in policy["included_roots"]):
            refuse("selected test is outside the included source boundary")
    included = set(
        entry["path"]
        for entry in inventory(source, policy)
        if entry["type"] == "file"
    )
    if not set(selection["files"]).issubset(included):
        refuse("a selected test is absent from the source inventory")
    if set(selection["files"]) & set(selection["prohibited_paths"]):
        refuse("a prohibited test is present in the pinned selection")
    return policy, selection


def _runtime_digest(runtime):
    validate_runtime(runtime)
    return digest_bytes(canonical_json(runtime))


def _snapshot_identity(policy, selection, runtime, entries):
    identity_input = {
        "format_version": FORMAT_VERSION,
        "policy_sha256": digest_bytes(canonical_json(policy)),
        "selection_sha256": digest_bytes(canonical_json(selection)),
        "runtime_sha256": _runtime_digest(runtime),
        "entries": entries,
    }
    return "sha256:" + digest_bytes(canonical_json(identity_input))


def _copy_file(source_fd, destination_path, record):
    parent_fd, name = _open_parent(source_fd, record["path"])
    source_file_fd = None
    try:
        source_file_fd = os.open(
            name,
            os.O_RDONLY | getattr(os, "O_NOFOLLOW", 0),
            dir_fd=parent_fd,
        )
        before = os.fstat(source_file_fd)
        if (
            not stat.S_ISREG(before.st_mode)
            or before.st_nlink != 1
            or f"{_mode(before):04o}" != record["mode"]
        ):
            refuse("source file changed before snapshot copy")
        output_fd = os.open(
            destination_path,
            os.O_WRONLY | os.O_CREAT | os.O_EXCL | getattr(os, "O_NOFOLLOW", 0),
            int(record["mode"], 8),
        )
        digest = hashlib.sha256()
        size = 0
        try:
            while True:
                block = os.read(source_file_fd, 1024 * 1024)
                if not block:
                    break
                digest.update(block)
                size += len(block)
                view = memoryview(block)
                while view:
                    written = os.write(output_fd, view)
                    view = view[written:]
            os.fsync(output_fd)
            os.fchmod(output_fd, int(record["mode"], 8))
        finally:
            os.close(output_fd)
        after = os.fstat(source_file_fd)
        if (
            (before.st_dev, before.st_ino, before.st_size, before.st_mtime_ns, before.st_ctime_ns)
            != (after.st_dev, after.st_ino, after.st_size, after.st_mtime_ns, after.st_ctime_ns)
            or size != record["size"]
            or digest.hexdigest() != record["sha256"]
        ):
            refuse("source file changed during snapshot copy")
    except OSError:
        refuse("snapshot file copy failed")
    finally:
        if source_file_fd is not None:
            os.close(source_file_fd)
        os.close(parent_fd)


def _copy_entries(source, destination, entries):
    source_fd = os.open(
        source,
        os.O_RDONLY | os.O_DIRECTORY | getattr(os, "O_NOFOLLOW", 0),
    )
    try:
        for record in entries:
            target = destination / record["path"]
            if record["type"] == "directory":
                target.mkdir(mode=0o700, parents=True, exist_ok=True)
            elif record["type"] == "file":
                target.parent.mkdir(mode=0o700, parents=True, exist_ok=True)
                _copy_file(source_fd, target, record)
            elif record["type"] == "symlink":
                target.parent.mkdir(mode=0o700, parents=True, exist_ok=True)
                os.symlink(record["target"], target)
            else:
                refuse("canonical inventory contains an unsupported entry")
        for record in sorted(
            (item for item in entries if item["type"] == "directory"),
            key=lambda item: item["path"].count("/"),
            reverse=True,
        ):
            os.chmod(destination / record["path"], int(record["mode"], 8), follow_symlinks=False)
    finally:
        os.close(source_fd)


def _metadata(policy, selection, runtime, entries):
    return {
        "format_version": FORMAT_VERSION,
        "identity": _snapshot_identity(policy, selection, runtime, entries),
        "policy": policy,
        "selection": selection,
        "runtime": runtime,
        "entries": entries,
    }


def build_snapshot(source, destination, policy, selection, runtime):
    source_argument = Path(source)
    source = source_argument.resolve(strict=True)
    destination = Path(destination)
    policy = validate_policy(policy)
    selection = validate_selection(selection)
    validate_runtime(runtime)
    if (
        not source_argument.is_absolute()
        or str(source) != str(source_argument)
        or not destination.is_absolute()
    ):
        refuse("source and destination paths must be absolute and canonical")
    destination_parent = destination.parent
    try:
        canonical_parent = destination_parent.resolve(strict=True)
    except OSError:
        refuse("snapshot destination parent is unavailable")
    if str(canonical_parent) != str(destination_parent):
        refuse("snapshot destination parent must not traverse symlinks")
    destination = canonical_parent / destination.name
    if destination.exists() or destination.is_symlink():
        refuse("snapshot destination already exists")
    if destination == source or destination.is_relative_to(source) or source.is_relative_to(destination):
        refuse("snapshot destination overlaps the source tree")

    if canonical_json(read_json_relative(source, policy["policy_manifest"])) != canonical_json(policy):
        refuse("source policy file differs from the policy used for inventory")
    if canonical_json(read_json_relative(source, policy["selection_manifest"])) != canonical_json(selection):
        refuse("source selection file differs from the selection used for inventory")
    initial = inventory(source, policy)
    if not set(selection["files"]).issubset(
        {record["path"] for record in initial if record["type"] == "file"}
    ):
        refuse("test selection is not covered by the source inventory")
    try:
        destination.mkdir(mode=0o700)
    except OSError:
        refuse("cannot create a new staging snapshot destination")

    _copy_entries(source, destination, initial)
    final_source = inventory(source, policy)
    if initial != final_source:
        refuse("source changed while the staging snapshot was being constructed")
    if canonical_json(read_json_relative(source, policy["policy_manifest"])) != canonical_json(policy):
        refuse("source policy changed while the staging snapshot was being constructed")
    if canonical_json(read_json_relative(source, policy["selection_manifest"])) != canonical_json(selection):
        refuse("source selection changed while the staging snapshot was being constructed")
    validate_runtime(runtime)
    copied = inventory(destination, policy)
    if copied != initial:
        refuse("staging snapshot does not match the canonical source inventory")

    metadata = _metadata(policy, selection, runtime, initial)
    metadata_path = destination / METADATA_NAME
    fd = os.open(
        metadata_path,
        os.O_WRONLY | os.O_CREAT | os.O_EXCL | getattr(os, "O_NOFOLLOW", 0),
        0o400,
    )
    try:
        payload = canonical_json(metadata) + b"\n"
        view = memoryview(payload)
        while view:
            written = os.write(fd, view)
            view = view[written:]
        os.fsync(fd)
    finally:
        os.close(fd)
    directory_fd = os.open(destination, os.O_RDONLY | os.O_DIRECTORY)
    try:
        os.fsync(directory_fd)
    finally:
        os.close(directory_fd)
    return metadata


def verify_snapshot(snapshot, runtime):
    snapshot_argument = Path(snapshot)
    try:
        snapshot = snapshot_argument.resolve(strict=True)
    except OSError:
        refuse("snapshot path is unavailable")
    if (
        not snapshot_argument.is_absolute()
        or str(snapshot) != str(snapshot_argument)
        or snapshot_argument.is_symlink()
    ):
        refuse("snapshot path must be absolute and canonical")
    metadata_path = snapshot / METADATA_NAME
    try:
        info = metadata_path.lstat()
    except OSError:
        refuse("snapshot metadata is missing")
    if not stat.S_ISREG(info.st_mode) or stat.S_ISLNK(info.st_mode):
        refuse("snapshot metadata is unsafe")
    metadata = load_json(metadata_path)
    if not isinstance(metadata, dict) or set(metadata) != {
        "format_version",
        "identity",
        "policy",
        "selection",
        "runtime",
        "entries",
    }:
        refuse("snapshot metadata has missing or unexpected fields")
    if metadata["format_version"] != FORMAT_VERSION:
        refuse("snapshot metadata version is unsupported")
    policy = validate_policy(metadata["policy"])
    selection = validate_selection(metadata["selection"])
    validate_runtime(runtime)
    if canonical_json(runtime) != canonical_json(metadata["runtime"]):
        refuse("runtime manifest differs from the one bound to the snapshot")
    actual = inventory(snapshot, policy, snapshot=True)
    if actual != metadata["entries"]:
        refuse("snapshot content differs from its canonical manifest")
    expected_identity = _snapshot_identity(policy, selection, runtime, actual)
    if metadata["identity"] != expected_identity:
        refuse("snapshot identity does not match its canonical inputs")
    if canonical_json(read_json_relative(snapshot, policy["policy_manifest"])) != canonical_json(policy):
        refuse("snapshot policy file differs from its identity metadata")
    if canonical_json(read_json_relative(snapshot, policy["selection_manifest"])) != canonical_json(selection):
        refuse("snapshot selection file differs from its identity metadata")
    if not set(selection["files"]).issubset(
        {record["path"] for record in actual if record["type"] == "file"}
    ):
        refuse("snapshot is missing a selected test")
    return metadata


def main(argv=None):
    parser = argparse.ArgumentParser(description=__doc__)
    subparsers = parser.add_subparsers(dest="command", required=True)
    build_parser = subparsers.add_parser("build")
    build_parser.add_argument("--source", required=True)
    build_parser.add_argument("--destination", required=True)
    build_parser.add_argument("--runtime-manifest", required=True)
    verify_parser = subparsers.add_parser("verify")
    verify_parser.add_argument("--snapshot", required=True)
    verify_parser.add_argument("--runtime-manifest", required=True)
    try:
        args = parser.parse_args(argv)
        runtime = validate_runtime(load_runtime_manifest(args.runtime_manifest))
        if args.command == "build":
            source = Path(args.source).resolve(strict=True)
            policy, selection = load_config(source, POLICY_PATH)
            metadata = build_snapshot(
                source,
                args.destination,
                policy,
                selection,
                runtime,
            )
        else:
            metadata = verify_snapshot(args.snapshot, runtime)
        print(f"snapshot_identity={metadata['identity']}")
        print(f"inventory_entries={len(metadata['entries'])}")
        print(f"runtime_identity_sha256={_runtime_digest(runtime)}")
        print("snapshot_status=verified_staging_only")
        return 0
    except (SnapshotError, OSError, ValueError, TypeError) as error:
        print(f"Refusing Phase 10B snapshot operation: {error}", file=sys.stderr)
        return 2


def load_runtime_manifest(path):
    candidate = Path(path)
    if (
        candidate.name != "phase10b-runtime-identity.json"
        or candidate.is_symlink()
        or not candidate.is_file()
    ):
        refuse("runtime manifest must be a regular phase10b-runtime-identity.json file")
    try:
        info = candidate.lstat()
    except OSError:
        refuse("runtime manifest is unavailable")
    if info.st_nlink != 1:
        refuse("runtime manifest must not be hard-linked")
    return load_json(candidate)


if __name__ == "__main__":
    raise SystemExit(main())
