"""Phase 8.9 effective MySQL configuration collector (Option B). Fail-closed, read-only.

Three separable parts, reviewable independently:
  1. Pure offline parser/resolver: OCI image archive stream -> reconstructed allowlisted
     image view -> PATH and MySQL option-file resolution. No I/O beyond the given stream.
  2. Restricted Docker adapter: exactly `docker save --platform linux/amd64 <pinned id>`
     and one selected-field `container inspect` template (key-name presence and fixed
     comparisons only). DISABLED by default: nothing runs without `--approval <path>` naming
     an owner-authored, time-bounded approval record outside the checkout (section 4 of the
     procedures). The record is NOT single-use; expiry is the only built-in bound.
  3. Fixed-schema formatter: allowlisted keys/types/patterns/ranges, <= 4 KiB, no free text.

Anything the collector cannot establish accurately is STOP. A PASS is evidence about the
image and container configuration only: it never authorizes a start, and the volume-side
companion checks it lists stay required. It never starts, creates, execs into or copies
from a container, never reads the volume, logs, secrets or env values, never uses the
network and never writes the archive to disk.
See docs/phase8-9-pre-startup-procedures.md section 4.
"""
import errno
import hashlib
import io
import json
import os
import re
import stat
import subprocess
import sys
import tarfile
import threading
import time
import zlib

# ---------------------------------------------------------------- pinned constants
CONTAINER_ID = '264d81d10e5243c62ca74e4167389039e126dfde24fd95b069fb9f1205a613cd'
IMAGE_ID = 'sha256:4af1f8815716546f5b12410f7621f37f93db8dd11a184706ef59111930b8c2ff'
PLATFORM = ('linux', 'amd64')
EXPECTED_DATADIR = '/var/lib/mysql'
# Assumed upstream PATH (base image default); the reviewer confirms it. Image config and
# container env must both carry exactly this value, otherwise PATH lookup is unestablished.
REVIEWED_PATH = '/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin'

ENTRYPOINT_PATH = '/usr/local/bin/docker-entrypoint.sh'
# Looked up through PATH by Docker, the entrypoint and gosu respectively.
PATH_EXECUTABLES = ('docker-entrypoint.sh', 'gosu', 'mysqld')
HOOK_DIR = '/docker-entrypoint-initdb.d'
GLOBAL_FILES = ['/etc/my.cnf', '/etc/mysql/my.cnf']
# SYSCONFDIR for this build is UNKNOWN and is not guessed: any my.cnf, .my.cnf or
# mysqld-auto.cnf anywhere in the image other than /etc/my.cnf is STOP. The list below
# names the well-known candidates explicitly (symlink-aware) on top of that scan.
EXTRA_FILES_MUST_BE_ABSENT = ['/etc/mysql/my.cnf', '/usr/etc/my.cnf', '/usr/local/etc/my.cnf',
                              '/usr/local/mysql/etc/my.cnf', '/opt/mysql/etc/my.cnf', '/root/.my.cnf']
OPTION_FILE_NAMES = ('my.cnf', '.my.cnf', 'mysqld-auto.cnf')
# Exact long options (after '_' -> '-') the container command line may carry. Anything
# else (abbreviations, loose-/skip-/enable- forms, short options, positionals) is STOP.
# The reviewer confirms this list against the real container's Cmd.
COMMAND_OPTIONS_ALLOWED = frozenset({
    'default-time-zone', 'mysqlx', 'character-set-server', 'collation-server', 'skip-name-resolve',
    'skip-host-cache', 'bind-address', 'port', 'max-connections', 'log-error-verbosity', 'sql-mode'})
# Flags take no value; every other allowlisted option must carry '=value' in the same
# argument, because a bare value-taking option would consume the next argument.
COMMAND_FLAGS = frozenset({'skip-name-resolve', 'skip-host-cache'})
COMMAND_OPTION = re.compile(r'^--([a-z0-9][a-z0-9_-]{0,63})(?:(=)([A-Za-z0-9+:._,/-]{1,128}))?\Z')
STOP_DIRECTIVES = {'init-file', 'skip-grant-tables', 'persisted-globals-load'}
TRACKED_DIRECTIVES = STOP_DIRECTIVES | {'datadir', 'skip-networking', 'user'}
# mysqld accepts any unambiguous prefix of a long option, in option files too. A relevant
# key that is a strict prefix of one of these names cannot be resolved here: STOP.
PROTECTED_OPTIONS = TRACKED_DIRECTIVES | {'grant-tables', 'networking', 'no-defaults', 'defaults-file',
                                         'defaults-extra-file', 'defaults-group-suffix', 'print-defaults'}
OPTION_KEY = re.compile(r'^[a-z0-9][a-z0-9-]{0,63}\Z')

MEDIA = {
    'index': {'application/vnd.oci.image.index.v1+json',
              'application/vnd.docker.distribution.manifest.list.v2+json'},
    'manifest': {'application/vnd.oci.image.manifest.v1+json',
                 'application/vnd.docker.distribution.manifest.v2+json'},
    'config': {'application/vnd.oci.image.config.v1+json',
               'application/vnd.docker.container.image.v1+json'},
    'layer_tar': {'application/vnd.oci.image.layer.v1.tar',
                  'application/vnd.docker.image.rootfs.diff.tar'},
    'layer_gzip': {'application/vnd.oci.image.layer.v1.tar+gzip',
                   'application/vnd.docker.image.rootfs.diff.tar.gzip'},
}
TOP_LEVEL_ALLOWED = {'oci-layout', 'index.json', 'manifest.json', 'repositories'}
BLOB_NAME = re.compile(r'^blobs/sha256/([0-9a-f]{64})\Z')
DIGEST = re.compile(r'^sha256:[0-9a-f]{64}\Z')
SAFE_PATH = re.compile(r'^/[A-Za-z0-9/._-]{1,255}\Z')
# Paths that may appear in the output: option files and includes under /etc only.
OUTPUT_PATH = re.compile(r'^/etc/[A-Za-z0-9._-]{1,64}(/[A-Za-z0-9._-]{1,64}){0,3}/?\Z')
HOME_PATH = re.compile(r'^/[A-Za-z0-9._-]{1,64}(/[A-Za-z0-9._-]{1,64}){0,3}\Z')
HOOK_TYPES = ('file', 'directory', 'symlink', 'other')
# Checks the collector cannot perform; a PASS leaves every one of them required.
COMPANION_CHECKS = ('administrator_volume_marker', 'bind_source_comparison', 'volume_home_my_cnf_absent',
                    'volume_mysqld_auto_cnf_absent', 'owner_startup_authorization')
INSPECT_KEYS = {'id', 'image', 'entrypoint', 'command', 'user', 'env_mysql_home', 'env_home', 'env_path_reviewed'}


class Limits:
    def __init__(self, **overrides):
        self.stream_bytes = 2 * 1024 ** 3
        self.blobs = 64
        self.layers = 32
        self.json_bytes = 1024 ** 2
        self.layer_uncompressed = 1536 * 1024 ** 2
        self.ratio = 100
        self.member_retained = 64 * 1024
        self.retained_total = 4 * 1024 ** 2
        self.entries = 200_000
        self.include_depth = 8
        self.option_files = 32
        self.symlink_hops = 8
        self.seconds = 300
        self.output_bytes = 4096
        for key, value in overrides.items():
            if not hasattr(self, key):
                raise AttributeError(key)
            setattr(self, key, value)


class Stop(Exception):
    """Carries only a fixed stage code; never archive data, paths or values."""
    def __init__(self, stage):
        super().__init__(stage)
        self.stage = stage


def require(condition, stage):
    if not condition:
        raise Stop(stage)


# ---------------------------------------------------------------- 1. pure parser
class _Reader(io.RawIOBase):
    """Counting/hashing reader with byte and deadline limits."""
    def __init__(self, raw, limit, deadline, stage):
        self.raw, self.limit, self.deadline, self.stage = raw, limit, deadline, stage
        self.count = 0
        self.hash = hashlib.sha256()

    def readable(self):
        return True

    def readinto(self, buffer):
        require(time.monotonic() <= self.deadline, 'time_limit')
        data = self.raw.read(len(buffer))
        if not data:
            return 0
        self.count += len(data)
        require(self.count <= self.limit, self.stage)
        self.hash.update(data)
        buffer[:len(data)] = data
        return len(data)

    def drain(self):
        while self.read(1024 * 1024):
            pass


class _Gunzip(io.RawIOBase):
    """Multi-member gzip, as strict as Go's multistream reader: every member must be
    complete with a valid trailer, and bytes after a member must start another member
    (zero padding and trailing garbage are STOP)."""
    CHUNK = 64 * 1024

    def __init__(self, raw):
        self.raw, self.z, self.tail = raw, zlib.decompressobj(31), b''

    def readable(self):
        return True

    def readinto(self, buffer):
        size = min(len(buffer), self.CHUNK)
        while True:
            if self.z.eof:
                rest = self.z.unused_data
                while len(rest) < 2:
                    more = self.raw.read(self.CHUNK)
                    if not more:
                        break
                    rest += more
                if not rest:
                    return 0
                require(rest[:2] == b'\x1f\x8b', 'layer_format')
                self.z, self.tail = zlib.decompressobj(31), rest
            if not self.tail:
                self.tail = self.raw.read(self.CHUNK)
                require(self.tail, 'layer_format')  # truncated member
            try:
                out = self.z.decompress(self.tail, size)
            except zlib.error:
                raise Stop('layer_format') from None
            self.tail = self.z.unconsumed_tail
            if out:
                buffer[:len(out)] = out
                return len(out)


def _normalize(name):
    """Tar member name -> '/'-rooted path, or None for the root entry. STOP if unsafe."""
    require('\x00' not in name and len(name) <= 4096, 'unsafe_path')
    name = name[2:] if name.startswith('./') else name
    name = name.rstrip('/')
    if name in ('', '.'):
        return None
    require(not name.startswith('/'), 'unsafe_path')
    parts = name.split('/')
    require(all(p not in ('', '.', '..') and len(p) <= 255 for p in parts), 'unsafe_path')
    return '/' + '/'.join(parts)


def _ancestors(path):
    parts, current = path.split('/')[1:-1], ''
    for part in parts:
        current += '/' + part
        yield current


def _retain(path):
    return (path.endswith('.cnf') or path in ('/etc/passwd', ENTRYPOINT_PATH)
            or path in GLOBAL_FILES or path in EXTRA_FILES_MUST_BE_ABSENT)


def _kind(info):
    if info.isreg():
        return 'file'
    if info.isdir():
        return 'directory'
    if info.issym():
        return 'symlink'
    if info.islnk():
        return 'hardlink'
    return 'other'


def parse_layer(raw, limits, deadline, budget):
    """Parse one uncompressed layer tar stream into whiteouts and entries (no extraction)."""
    try:
        return _parse_layer(raw, limits, deadline, budget)
    except (tarfile.TarError, UnicodeError, EOFError):
        raise Stop('layer_format') from None


def _parse_layer(raw, limits, deadline, budget):
    entries, whiteouts, opaque, seen = {}, set(), set(), set()
    with tarfile.open(fileobj=raw, mode='r|', encoding='utf-8', errors='strict') as archive:
        for info in archive:
            require(time.monotonic() <= deadline, 'time_limit')
            budget['entries'] += 1
            require(budget['entries'] <= limits.entries, 'entry_limit')
            path = _normalize(info.name)
            if path is None:
                continue
            require(path not in seen, 'duplicate_path')
            seen.add(path)
            parent, _, base = path.rpartition('/')
            parent = parent or '/'
            if base.startswith('.wh.'):
                require(base != '.wh.', 'invalid_whiteout')
                if base == '.wh..wh..opq':
                    opaque.add(parent)
                else:
                    whiteouts.add((parent.rstrip('/') + '/' + base[4:]).replace('//', '/'))
                continue
            entry = {'type': _kind(info), 'mode': info.mode, 'uid': info.uid, 'gid': info.gid,
                     'link': info.linkname if info.issym() or info.islnk() else None, 'data': None,
                     'order': len(entries)}
            if entry['link'] is not None:
                require('\x00' not in entry['link'] and len(entry['link']) <= 4096, 'unsafe_path')
            if info.isreg() and _retain(path):
                require(info.size <= limits.member_retained, 'member_limit')
                budget['retained'] += info.size
                require(budget['retained'] <= limits.retained_total, 'retained_limit')
                handle = archive.extractfile(info)
                entry['data'] = handle.read(limits.member_retained + 1)
                require(len(entry['data']) == info.size, 'member_limit')
            entries[path] = entry
    # Whiteouts apply to lower layers only, but runtimes apply them in archive order; a
    # same-layer entry at or beneath a whiteout has an order-dependent fate: STOP.
    for path in whiteouts:
        prefix = path + '/'
        require(not any(p == path or p.startswith(prefix) for p in entries), 'whiteout_conflict')
    return {'entries': entries, 'whiteouts': whiteouts, 'opaque': opaque}


def _parse_layer_bytes(data, media, limits, deadline, budget):
    stream = io.BytesIO(data)
    if media in MEDIA['layer_gzip']:
        stream = _Gunzip(stream)
    reader = _Reader(stream, limits.layer_uncompressed, deadline, 'layer_limit')
    layer = parse_layer(reader, limits, deadline, budget)
    reader.drain()
    require(reader.count <= limits.ratio * max(len(data), 1) + 1024 ** 2, 'ratio_limit')
    return layer, 'sha256:' + reader.hash.hexdigest()


def read_archive(stream, limits, deadline):
    """Single streaming pass over a `docker save` tar. Returns top-level files and blobs."""
    try:
        return _read_archive(stream, limits, deadline)
    except (tarfile.TarError, UnicodeError, EOFError):
        raise Stop('archive_format') from None


def _read_archive(stream, limits, deadline):
    top, blobs, total = {}, {}, _Reader(stream, limits.stream_bytes, deadline, 'stream_limit')
    budget = {'entries': 0, 'retained': 0}
    with tarfile.open(fileobj=total, mode='r|', encoding='utf-8', errors='strict') as archive:
        for info in archive:
            name = info.name[2:] if info.name.startswith('./') else info.name
            name = name.rstrip('/')
            if info.isdir() and name in ('', 'blobs', 'blobs/sha256'):
                continue
            require(info.isreg(), 'archive_member')
            match = BLOB_NAME.match(name)
            if match:
                digest = 'sha256:' + match.group(1)
                require(digest not in blobs, 'duplicate_blob')
                require(len(blobs) < limits.blobs, 'blob_limit')
                handle = archive.extractfile(info)
                reader = _Reader(handle, limits.stream_bytes, deadline, 'stream_limit')
                if info.size <= limits.json_bytes:
                    data = reader.read()
                    require(len(data) == info.size, 'archive_member')
                    blobs[digest] = {'data': data, 'size': info.size}
                else:
                    blobs[digest] = {'data': None, 'size': info.size,
                                     'stream': _speculative_layer(reader, limits, deadline, budget)}
                    reader.drain()
                require('sha256:' + reader.hash.hexdigest() == digest, 'blob_digest')
                continue
            require(name in TOP_LEVEL_ALLOWED and name not in top, 'archive_member')
            require(info.size <= limits.json_bytes, 'json_limit')
            top[name] = archive.extractfile(info).read()
    return top, blobs, budget


def _speculative_layer(reader, limits, deadline, budget):
    """Large blobs can only be layers; parse them during the single pass, keep metadata only."""
    head = reader.read(512)
    rest = io.BufferedReader(_Prefixed(head, reader))
    if head[:2] == b'\x1f\x8b':
        inner, media = _Gunzip(rest), 'gzip'
    elif len(head) >= 262 and head[257:262] == b'ustar':
        inner, media = rest, 'tar'
    else:
        return {'media': None}
    counter = _Reader(inner, limits.layer_uncompressed, deadline, 'layer_limit')
    layer = parse_layer(counter, limits, deadline, budget)
    counter.drain()
    return {'media': media, 'layer': layer, 'diff_id': 'sha256:' + counter.hash.hexdigest(),
            'uncompressed': counter.count}


class _Prefixed(io.RawIOBase):
    def __init__(self, head, raw):
        self.head, self.raw = head, raw

    def readable(self):
        return True

    def readinto(self, buffer):
        if self.head:
            size = min(len(buffer), len(self.head))
            buffer[:size], self.head = self.head[:size], self.head[size:]
            return size
        return self.raw.readinto(buffer)


def _json(blobs, digest, stage):
    require(type(digest) is str and DIGEST.match(digest) and digest in blobs
            and blobs[digest]['data'] is not None, stage)
    try:
        value = json.loads(blobs[digest]['data'].decode('utf-8'))
    except (UnicodeDecodeError, ValueError):
        raise Stop(stage) from None
    require(type(value) is dict, stage)
    return value


def _size(value):
    return type(value) is int and 0 <= value <= 2 ** 62


def select_image(top, blobs, pinned):
    """Resolve the pinned ID to exactly one linux/amd64 manifest + config. Returns id_kind too."""
    require('oci-layout' in top and 'index.json' in top, 'not_oci_layout')
    try:
        layout = json.loads(top['oci-layout'].decode('utf-8'))
        root = json.loads(top['index.json'].decode('utf-8'))
    except (UnicodeDecodeError, ValueError):
        raise Stop('not_oci_layout') from None
    require(type(layout) is dict and type(layout.get('imageLayoutVersion')) is str, 'not_oci_layout')
    require(type(root) is dict and type(root.get('manifests')) is list, 'not_oci_layout')

    def manifests_of(index, ancestors, depth=0):
        require(depth <= 2, 'index_depth')
        for descriptor in index.get('manifests', []):
            require(type(descriptor) is dict and type(descriptor.get('digest')) is str
                    and DIGEST.match(descriptor['digest']), 'descriptor')
            require('size' not in descriptor or _size(descriptor['size']), 'descriptor')
            plat = descriptor.get('platform')
            if type(plat) is dict and (plat.get('os'), plat.get('architecture')) != PLATFORM:
                continue  # declared other platform (incl. attestations): never loaded
            media = descriptor.get('mediaType')
            if media in MEDIA['index']:
                child = _json(blobs, descriptor['digest'], 'missing_blob')
                yield from manifests_of(child, ancestors | {descriptor['digest']}, depth + 1)
            elif media in MEDIA['manifest']:
                yield descriptor, ancestors
            else:
                raise Stop('media_type')

    candidates = []
    for descriptor, ancestors in manifests_of(root, frozenset()):
        manifest = _json(blobs, descriptor['digest'], 'missing_blob')
        config_descriptor = manifest.get('config') or {}
        require(type(config_descriptor) is dict and config_descriptor.get('mediaType') in MEDIA['config'], 'media_type')
        config = _json(blobs, config_descriptor.get('digest'), 'missing_blob')
        if (config.get('os'), config.get('architecture')) == PLATFORM:
            candidates.append((descriptor['digest'], ancestors, manifest, config_descriptor['digest'], config))
    require(len(candidates) == 1, 'platform')
    digest, ancestors, manifest, config_digest, config = candidates[0]
    if pinned == digest:
        kind = 'manifest'
    elif pinned in ancestors:
        kind = 'index'
    elif pinned == config_digest:
        kind = 'config'
    else:
        raise Stop('pinned_id')
    return kind, manifest, config


def _require_directory_ancestors(fs, path):
    # A write beneath a symlink or non-directory lands wherever the runtime resolves it;
    # that is not reconstructed here, so it is STOP (this also keeps resolve() sound).
    for ancestor in _ancestors(path):
        entry = fs.get(ancestor)
        require(entry is None or entry['type'] == 'directory', 'symlink_ancestor')


def reconstruct(manifest, config, blobs, limits, deadline):
    """Apply layers in diff_ids order with OCI whiteout semantics. Returns path -> entry."""
    layers = manifest.get('layers')
    rootfs = config.get('rootfs') or {}
    require(type(layers) is list and 0 < len(layers) <= limits.layers, 'layer_limit')
    require(type(rootfs) is dict and rootfs.get('type') == 'layers'
            and type(rootfs.get('diff_ids')) is list, 'rootfs')
    require(len(rootfs['diff_ids']) == len(layers), 'rootfs')
    budget = {'entries': 0, 'retained': 0}
    fs = {}
    for descriptor, diff_id in zip(layers, rootfs['diff_ids']):
        require(type(descriptor) is dict and type(descriptor.get('digest')) is str
                and DIGEST.match(descriptor['digest']), 'descriptor')
        media = descriptor.get('mediaType')
        require(media in MEDIA['layer_tar'] | MEDIA['layer_gzip'], 'media_type')
        blob = blobs.get(descriptor['digest'])
        require(blob is not None, 'missing_blob')
        require(_size(descriptor.get('size')) and descriptor['size'] == blob['size'], 'descriptor')
        if blob['data'] is not None:
            layer, actual = _parse_layer_bytes(blob['data'], media, limits, deadline, budget)
        else:
            parsed = blob['stream']
            want = 'gzip' if media in MEDIA['layer_gzip'] else 'tar'
            require(parsed.get('media') == want, 'media_type')
            require(parsed['uncompressed'] <= limits.ratio * max(blob['size'], 1) + 1024 ** 2, 'ratio_limit')
            layer, actual = parsed['layer'], parsed['diff_id']
        require(actual == diff_id, 'diff_id')
        for directory in layer['opaque']:
            _require_directory_ancestors(fs, directory + '/x')
            prefix = directory.rstrip('/') + '/'
            for path in [p for p in fs if p.startswith(prefix)]:
                del fs[path]
        for path in layer['whiteouts']:
            _require_directory_ancestors(fs, path)
            prefix = path + '/'
            for lower in [p for p in fs if p == path or p.startswith(prefix)]:
                del fs[lower]
        entries = layer['entries']
        for path, entry in entries.items():  # archive order
            _require_directory_ancestors(fs, path)
            if entry['type'] != 'directory':
                # Replacing a directory (explicit or implicit) removes everything beneath it.
                prefix = path + '/'
                for lower in [p for p in fs if p.startswith(prefix)]:
                    del fs[lower]
            if entry['type'] == 'hardlink':
                target = _normalize(entry['link'])
                linked = entries.get(target) if target is not None else None
                # A link to a later member binds to whatever exists at extraction time
                # (possibly a lower-layer file), not to that member: STOP.
                require(linked is None or linked['order'] < entry['order'], 'hardlink')
                if linked is not None and linked['type'] == 'file':
                    entry = dict(linked, mode=entry['mode'], order=entry['order'])
                else:
                    # Unresolvable hardlinks are tolerated only where configuration can't live.
                    require(not _retain(path), 'hardlink')
                    entry = dict(entry, type='other')
            fs[path] = entry
    return fs


def resolve(fs, path, limits, hops=0):
    """Resolve symlinks inside the image tree only. Returns (real path, entry) or (path, None)."""
    require(hops <= limits.symlink_hops, 'symlink')
    parts, current = path.strip('/').split('/'), ''
    for index, part in enumerate(parts):
        require(part not in ('', '.', '..'), 'symlink')
        current = current + '/' + part
        entry = fs.get(current)
        if entry is None:
            continue  # tar archives may omit parent directory entries (implicit directories)
        if entry['type'] == 'symlink':
            link = entry['link']
            base = link if link.startswith('/') else current.rsplit('/', 1)[0] + '/' + link
            stack = []
            for piece in base.split('/'):
                if piece in ('', '.'):
                    continue
                if piece == '..':
                    require(stack, 'symlink')
                    stack.pop()
                else:
                    stack.append(piece)
            remainder = parts[index + 1:]
            return resolve(fs, '/' + '/'.join(stack + remainder), limits, hops + 1)
    return current, fs.get(current)


def resolve_executables(fs, limits):
    """Each PATH-looked-up executable must exist under exactly one real path across every
    REVIEWED_PATH directory (earlier shadows, wrappers and divergent aliases are STOP)."""
    found = {}
    for name in PATH_EXECUTABLES:
        reals = set()
        for directory in REVIEWED_PATH.split(':'):
            real, entry = resolve(fs, directory + '/' + name, limits)
            if entry is None:
                continue
            require(entry['type'] == 'file' and entry['mode'] & 0o111, 'path_resolution')
            reals.add(real)
        require(len(reals) == 1, 'path_resolution')
        found[name] = reals.pop()
    require(found['docker-entrypoint.sh'] == ENTRYPOINT_PATH, 'path_resolution')
    return found


# ---------------------------------------------------------------- MySQL resolution
def _option_name(raw):
    """Option-file key -> canonical name. STOP on keys mysqld could expand to a protected option."""
    key = raw.strip().lower().replace('_', '-')
    require(OPTION_KEY.match(key), 'option_syntax')
    changed = True
    while changed:
        changed = False
        for prefix in ('loose-', 'maximum-'):
            if key.startswith(prefix):
                key, changed = key[len(prefix):], True
    candidates = [key] + [key[len(p):] for p in ('skip-', 'enable-', 'disable-') if key.startswith(p)]
    for candidate in candidates:
        if candidate in PROTECTED_OPTIONS:
            return {'grant-tables': 'skip-grant-tables', 'networking': 'skip-networking'}.get(candidate, candidate)
    for candidate in candidates:
        require(not any(name.startswith(candidate) for name in PROTECTED_OPTIONS), 'ambiguous_option')
    return key


def _relevant_group(group):
    # Conservative: the fetched manual pages do not enumerate mysqld's groups.
    return group is not None and (group.startswith('mysqld') or group.startswith('server'))


def _read_option_file(fs, path, limits):
    real, entry = resolve(fs, path, limits)
    require(entry is not None and entry['type'] == 'file', 'option_file')
    require(not entry['mode'] & 0o002, 'world_writable')
    require(entry['data'] is not None, 'option_file')
    try:
        return real, entry['data'].decode('utf-8')
    except UnicodeDecodeError:
        raise Stop('option_file') from None


def check_command(command):
    """True when every argument is an exact allowlisted long option; STOP otherwise."""
    require(type(command) is list and command[:1] == ['mysqld'], 'command')
    for argument in command[1:]:
        require(type(argument) is str, 'command')
        match = COMMAND_OPTION.match(argument)
        require(match, 'command_override')
        name = match.group(1).replace('_', '-')
        require(name in COMMAND_OPTIONS_ALLOWED, 'command_override')
        require((match.group(2) is None) == (name in COMMAND_FLAGS), 'command_override')


def _include_target(raw):
    target = raw.strip()
    require(OUTPUT_PATH.match(target), 'include_path')
    require(all(p not in ('', '.', '..') for p in target.strip('/').split('/')), 'include_path')
    return target


def resolve_mysql(fs, command, entrypoint, env_mysql_home, limits):
    """Emulate MySQL 8.0 option-file handling conservatively. STOP on anything unestablished."""
    require(entrypoint == ['docker-entrypoint.sh'], 'command')
    check_command(command)
    require(env_mysql_home is False, 'mysql_home_env')
    for path in EXTRA_FILES_MUST_BE_ABSENT:
        require(resolve(fs, path, limits)[1] is None, 'unexpected_option_file')
    require(all(p == '/etc/my.cnf' for p in fs if p.rsplit('/', 1)[1] in OPTION_FILE_NAMES),
            'unexpected_option_file')

    state = {'datadir': None, 'includes': [], 'flags': set(), 'other': 0,
             'files': [], 'visited': set()}

    def value_of(raw):
        raw = raw.strip()
        if raw[:1] in ('"', "'"):
            end = raw.find(raw[0], 1)
            require(end > 0, 'option_syntax')
            rest = raw[end + 1:].strip()
            require(rest == '' or rest.startswith('#'), 'option_syntax')
            return raw[1:end]
        return raw.split('#', 1)[0].strip()  # MySQL allows trailing '#' comments

    def process(path, depth, stack):
        """Process one file (and its includes); return the relevant keys it set."""
        require(depth <= limits.include_depth, 'include_depth')
        real, text = _read_option_file(fs, path, limits)
        require(real not in stack, 'include_cycle')
        require(real not in state['visited'], 'include_repeat')
        state['visited'].add(real)
        require(len(state['visited']) <= limits.option_files, 'include_depth')
        state['files'].append({'path': path, 'sha256': hashlib.sha256(text.encode()).hexdigest()})
        keys, group = set(), None
        for raw_line in text.splitlines():
            line = raw_line.strip()
            if not line or line[0] in '#;':
                continue
            # Exactly '!include ' / '!includedir ' (one space); any other '!' line, including
            # tab or case variants mysqld may treat differently, is STOP below.
            if line.startswith('!include ') or line.startswith('!includedir '):
                directive, _, target = line.partition(' ')
                target = _include_target(target)
                state['includes'].append(target)
                if directive == '!include':
                    keys |= process(target, depth + 1, stack | {real})
                    continue
                real_dir, entry = resolve(fs, target, limits)
                require(entry is not None and entry['type'] == 'directory', 'include_path')
                prefix = real_dir.rstrip('/') + '/'
                logical = target.rstrip('/') + '/'
                # MySQL guarantees no read order inside an includedir: any key set by two
                # files there has an unknowable winner, so it is STOP.
                owners = {}
                for child in sorted(p for p in fs if p.startswith(prefix) and '/' not in p[len(prefix):]):
                    if not child.endswith('.cnf'):
                        continue
                    child_keys = process(logical + child[len(prefix):], depth + 1, stack | {real})
                    require(not (child_keys & set(owners)), 'includedir_conflict')
                    owners.update(dict.fromkeys(child_keys, child))
                    keys |= child_keys
                continue
            require(not line.startswith('!'), 'option_syntax')
            if line.startswith('['):
                require(line.endswith(']') and len(line) > 2, 'option_syntax')
                group = line[1:-1].strip().lower()
                continue
            require(group is not None, 'option_syntax')
            if not _relevant_group(group):
                continue
            key, _, value = line.partition('=')
            base = _option_name(key)
            keys.add(base)
            if base in STOP_DIRECTIVES:
                state['flags'].add(base)
            elif base == 'datadir':
                value = value_of(value).rstrip('/')
                require(SAFE_PATH.match(value or '/'), 'datadir_value')
                state['datadir'] = value
            elif base in ('skip-networking', 'user'):
                state['flags'].add(base)
            elif base in PROTECTED_OPTIONS:
                raise Stop('startup_directive')  # defaults-* options inside an option file
            else:
                state['other'] += 1
        return keys

    require(resolve(fs, '/etc/my.cnf', limits)[1] is not None, 'option_file')
    process('/etc/my.cnf', 0, frozenset())
    require(not (state['flags'] & STOP_DIRECTIVES), 'startup_directive')
    require(state['datadir'] is not None, 'datadir_unestablished')
    require(state['datadir'] == EXPECTED_DATADIR, 'datadir_mismatch')
    return state


def classify(fs, limits):
    """mysql user home and init-hook directory, metadata only."""
    _real, passwd = resolve(fs, '/etc/passwd', limits)
    require(passwd is not None and passwd['type'] == 'file' and passwd['data'] is not None, 'passwd')
    homes = [line.split(':')[5] for line in passwd['data'].decode('utf-8', 'replace').splitlines()
             if line.startswith('mysql:') and line.count(':') == 6]
    require(len(homes) == 1 and HOME_PATH.match(homes[0].rstrip('/') or '/'), 'passwd')
    home = homes[0].rstrip('/')
    in_datadir = home == EXPECTED_DATADIR or home.startswith(EXPECTED_DATADIR + '/')
    # Outside the volume the image scan in resolve_mysql covers <home>/.my.cnf; inside it,
    # the companion check volume_home_my_cnf_absent does.
    real_hooks, hooks = resolve(fs, HOOK_DIR, limits)
    require(hooks is not None and hooks['type'] == 'directory', 'hook_dir')
    prefix = real_hooks + '/'
    types = sorted({fs[p]['type'] if fs[p]['type'] in HOOK_TYPES else 'other'
                    for p in fs if p.startswith(prefix)})
    count = sum(1 for p in fs if p.startswith(prefix))
    return home, in_datadir, count, types


def _env_keys(env):
    require(type(env) is list and all(type(item) is str for item in env), 'image_env')
    return [item.split('=', 1)[0] for item in env]


def evaluate(stream, inspect, limits=None, reviewed_entrypoint=None, pinned_image=None, now=time.monotonic):
    """Pure core: archive stream + selected inspect facts -> result dict (PASS or STOP)."""
    limits = limits or Limits()
    pinned_image = pinned_image or IMAGE_ID
    deadline = now() + limits.seconds
    result = base_result()
    try:
        require(type(inspect) is dict and set(inspect) == INSPECT_KEYS, 'inspect_schema')
        require(inspect['id'] == CONTAINER_ID and inspect['image'] == pinned_image, 'container_identity')
        require(all(type(inspect[k]) is bool for k in ('env_mysql_home', 'env_home', 'env_path_reviewed')),
                'inspect_schema')
        require(type(inspect['user']) is str, 'inspect_schema')
        top, blobs, _budget = read_archive(stream, limits, deadline)
        kind, manifest, config = select_image(top, blobs, pinned_image)
        result['id_kind'] = kind
        fs = reconstruct(manifest, config, blobs, limits, deadline)
        result['chain_verified'] = True
        result['layer_count'] = len(manifest['layers'])
        runtime = config.get('config') or {}
        require(type(runtime) is dict, 'image_env')
        image_env = runtime.pop('Env', None) or []  # values are discarded right here
        keys = _env_keys(image_env)
        image_path_reviewed = [item for item in image_env if item.split('=', 1)[0] == 'PATH'] == ['PATH=' + REVIEWED_PATH]
        del image_env
        result['env_key_MYSQL_HOME_present'] = 'MYSQL_HOME' in keys or inspect['env_mysql_home']
        result['env_key_HOME_present'] = 'HOME' in keys or inspect['env_home']
        result['path_reviewed'] = image_path_reviewed and inspect['env_path_reviewed']
        result['command_override_present'] = True
        check_command(inspect['command'])
        result['command_override_present'] = False
        # Root without HOME: Docker supplies /root before gosu; afterwards HOME is /root or the
        # passwd home. Both are covered (image scan, or the volume companion check).
        require(inspect['user'] == '' and runtime.get('User') in (None, ''), 'runtime_user')
        require(not result['env_key_HOME_present'], 'home_env')
        require(result['path_reviewed'], 'path_unestablished')
        resolve_executables(fs, limits)
        result['executables_unique'] = True
        _real, entry = resolve(fs, ENTRYPOINT_PATH, limits)
        require(entry is not None and entry['type'] == 'file' and entry['data'] is not None, 'entrypoint')
        result['entrypoint_sha256'] = hashlib.sha256(entry['data']).hexdigest()
        require(reviewed_entrypoint is not None, 'entrypoint_reference_missing')
        result['entrypoint_matches_reviewed'] = result['entrypoint_sha256'] == reviewed_entrypoint
        require(result['entrypoint_matches_reviewed'], 'entrypoint_mismatch')
        home, in_datadir, hook_count, hook_types = classify(fs, limits)
        result.update(mysql_home=home, mysql_home_in_datadir=in_datadir, hook_count=hook_count, hook_types=hook_types)
        state = resolve_mysql(fs, inspect['command'], inspect['entrypoint'],
                              result['env_key_MYSQL_HOME_present'], limits)
        result.update(datadir=state['datadir'], includes=state['includes'][:16],
                      option_files=state['files'][:16], other_keys_count=state['other'],
                      directives_present=sorted(state['flags']))
        require(hook_count == 0, 'init_hooks_present')
        result['result'], result['stop_stage'] = 'PASS', None
    except Stop as stop:
        result['result'], result['stop_stage'] = 'STOP', stop.stage
    except Exception:  # noqa: BLE001 - every unexpected failure is a fixed-code STOP
        result['result'], result['stop_stage'] = 'STOP', 'internal_error'
    return result


# ---------------------------------------------------------------- 3. formatter
STAGES = frozenset({
    'container_identity', 'inspect_schema', 'not_approved', 'approval_missing', 'approval_unsafe',
    'approval_invalid', 'approval_expired', 'approval_mismatch', 'docker_failed', 'time_limit',
    'stream_limit', 'blob_limit', 'json_limit', 'layer_limit', 'ratio_limit', 'member_limit',
    'retained_limit', 'entry_limit', 'archive_member', 'archive_format', 'layer_format', 'duplicate_blob',
    'blob_digest', 'not_oci_layout', 'descriptor', 'index_depth', 'media_type', 'missing_blob', 'platform',
    'pinned_id', 'rootfs', 'diff_id', 'unsafe_path', 'duplicate_path', 'invalid_whiteout',
    'whiteout_conflict', 'symlink_ancestor', 'hardlink', 'symlink', 'image_env', 'runtime_user', 'home_env',
    'path_unestablished', 'path_resolution', 'entrypoint', 'entrypoint_reference_missing',
    'entrypoint_mismatch', 'passwd', 'hook_dir', 'command', 'command_override', 'mysql_home_env',
    'unexpected_option_file', 'option_file', 'world_writable', 'include_path', 'include_cycle',
    'include_repeat', 'include_depth', 'includedir_conflict', 'option_syntax', 'ambiguous_option',
    'datadir_value', 'startup_directive', 'datadir_unestablished', 'datadir_mismatch',
    'init_hooks_present', 'internal_error', 'output_violation'})


def base_result():
    return {'schema': 'uim-effective-config/2', 'container_id': CONTAINER_ID, 'image_id': IMAGE_ID,
            'approval_nonce': None, 'id_kind': None, 'chain_verified': False, 'layer_count': 0,
            'path_reviewed': False, 'executables_unique': False, 'entrypoint_sha256': None,
            'entrypoint_matches_reviewed': False, 'command_override_present': None,
            'env_key_MYSQL_HOME_present': None, 'env_key_HOME_present': None, 'option_files': [],
            'includes': [], 'datadir': None, 'directives_present': [], 'other_keys_count': 0,
            'mysql_home': None, 'mysql_home_in_datadir': None, 'hook_count': None, 'hook_types': [],
            'companion_checks_required': list(COMPANION_CHECKS), 'startup_authorized': False,
            'result': 'STOP', 'stop_stage': 'internal_error'}


def _count(value, upper):
    return type(value) is int and 0 <= value <= upper


def _valid(result):
    hexes = re.compile(r'^[0-9a-f]{64}\Z')
    checks = [
        set(result) == set(base_result()),
        result['schema'] == 'uim-effective-config/2',
        result['container_id'] == CONTAINER_ID and result['image_id'] == IMAGE_ID,
        result['approval_nonce'] is None or (type(result['approval_nonce']) is str
                                             and re.match(r'^[0-9a-f]{32}\Z', result['approval_nonce'])),
        result['id_kind'] in (None, 'index', 'manifest', 'config'),
        all(type(result[k]) is bool for k in ('chain_verified', 'entrypoint_matches_reviewed',
                                              'path_reviewed', 'executables_unique')),
        _count(result['layer_count'], 64) and _count(result['other_keys_count'], 10_000),
        result['entrypoint_sha256'] is None or (type(result['entrypoint_sha256']) is str
                                                and hexes.match(result['entrypoint_sha256'])),
        all(type(result[k]) in (bool, type(None)) for k in
            ('command_override_present', 'env_key_MYSQL_HOME_present', 'env_key_HOME_present',
             'mysql_home_in_datadir')),
        type(result['option_files']) is list and type(result['includes']) is list,
        type(result['directives_present']) is list and type(result['hook_types']) is list,
        len(result['option_files']) <= 16 and len(result['includes']) <= 16,
        len(result['directives_present']) <= len(TRACKED_DIRECTIVES) and len(result['hook_types']) <= len(HOOK_TYPES),
        all(type(f) is dict and set(f) == {'path', 'sha256'} and type(f['path']) is str
            and OUTPUT_PATH.match(f['path']) and type(f['sha256']) is str and hexes.match(f['sha256'])
            for f in result['option_files']),
        all(type(p) is str and OUTPUT_PATH.match(p) for p in result['includes']),
        result['datadir'] in (None, EXPECTED_DATADIR),
        all(type(d) is str for d in result['directives_present'])
        and set(result['directives_present']) <= TRACKED_DIRECTIVES,
        result['mysql_home'] is None or (type(result['mysql_home']) is str and HOME_PATH.match(result['mysql_home'])),
        result['hook_count'] is None or _count(result['hook_count'], 200_000),
        all(type(t) is str for t in result['hook_types']) and set(result['hook_types']) <= set(HOOK_TYPES),
        result['companion_checks_required'] == list(COMPANION_CHECKS),
        result['startup_authorized'] is False,
        result['result'] in ('PASS', 'STOP'),
        (result['result'] == 'PASS') == (result['stop_stage'] is None),
        result['stop_stage'] is None or (type(result['stop_stage']) is str and result['stop_stage'] in STAGES),
    ]
    return all(bool(check) for check in checks)


def render(result, limits=None):
    limits = limits or Limits()
    try:
        text = json.dumps(result, sort_keys=True, separators=(',', ':'))
        if _valid(result) and len(text.encode()) <= limits.output_bytes:
            return text
    except (TypeError, ValueError, KeyError):
        pass
    safe = base_result()
    safe['stop_stage'] = 'output_violation'
    return json.dumps(safe, sort_keys=True, separators=(',', ':'))


# ---------------------------------------------------------------- approval record
APPROVAL_SCHEMA = 'uim-collector-approval/1'
APPROVAL_KEYS = {'schema', 'collector_sha256', 'container_id', 'image_id', 'entrypoint_sha256',
                 'nonce', 'expires_at'}
APPROVAL_MAX_SECONDS = 3600
CHECKOUT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))


def collector_sha256(ops=os):
    """SHA-256 of this source file as it is on disk now (re-read, not assumed)."""
    fd = ops.open(os.path.abspath(__file__), os.O_RDONLY | os.O_NOFOLLOW | os.O_CLOEXEC)
    try:
        data = ops.read(fd, 4 * 1024 ** 2 + 1)
    finally:
        ops.close(fd)
    require(len(data) <= 4 * 1024 ** 2, 'approval_mismatch')
    return hashlib.sha256(data).hexdigest()


def _unique_pairs(pairs):
    keys = [key for key, _ in pairs]
    require(len(keys) == len(set(keys)), 'approval_invalid')
    return dict(pairs)


def load_approval(path, now, own_sha256, ops=os):
    """Owner-authored approval record -> dict, or STOP with a fixed approval_* stage.

    Requirements: absolute path outside the checkout in a directory owned by the caller and
    not group/world-writable; final component not a symlink (O_NOFOLLOW); a regular file
    owned by the caller, mode exactly 0600, one link, <= 4 KiB; exact keys; this file's
    digest, the pinned IDs, a 32-hex nonce and now < expires_at <= now + 3600.
    Time-bounded only: the collector does not consume or invalidate the record.
    """
    require(type(path) is str and SAFE_PATH.match(path), 'approval_unsafe')
    require(all(p not in ('', '.', '..') for p in path.strip('/').split('/')), 'approval_unsafe')
    directory, _, name = path.rpartition('/')
    directory = directory or '/'
    checkout = os.path.realpath(CHECKOUT)
    real_directory = os.path.realpath(directory)
    require(real_directory != checkout and not real_directory.startswith(checkout + '/'), 'approval_unsafe')
    try:
        dfd = ops.open(directory, os.O_RDONLY | os.O_DIRECTORY | os.O_NOFOLLOW | os.O_CLOEXEC)
    except OSError as error:
        raise Stop('approval_missing' if error.errno == errno.ENOENT else 'approval_unsafe') from None
    try:
        info = ops.fstat(dfd)
        require(stat.S_ISDIR(info.st_mode) and info.st_uid == ops.getuid()
                and not stat.S_IMODE(info.st_mode) & 0o022, 'approval_unsafe')
        try:
            fd = ops.open(name, os.O_RDONLY | os.O_NOFOLLOW | os.O_NONBLOCK | os.O_CLOEXEC, dir_fd=dfd)
        except OSError as error:
            raise Stop('approval_missing' if error.errno == errno.ENOENT else 'approval_unsafe') from None
        try:
            info = ops.fstat(fd)
            require(stat.S_ISREG(info.st_mode) and info.st_uid == ops.getuid()
                    and stat.S_IMODE(info.st_mode) == 0o600 and info.st_nlink == 1
                    and info.st_size <= 4096, 'approval_unsafe')
            data = ops.read(fd, 4097)
        finally:
            ops.close(fd)
    finally:
        ops.close(dfd)
    require(len(data) <= 4096, 'approval_unsafe')
    try:
        record = json.loads(data.decode('utf-8'), object_pairs_hook=_unique_pairs)
    except (UnicodeDecodeError, ValueError):
        raise Stop('approval_invalid') from None
    require(type(record) is dict and set(record) == APPROVAL_KEYS, 'approval_invalid')
    hexes = re.compile(r'^[0-9a-f]{64}\Z')
    require(record['schema'] == APPROVAL_SCHEMA, 'approval_invalid')
    require(all(type(record[k]) is str for k in APPROVAL_KEYS - {'expires_at'}), 'approval_invalid')
    require(hexes.match(record['collector_sha256']) and hexes.match(record['entrypoint_sha256'])
            and re.match(r'^[0-9a-f]{32}\Z', record['nonce']), 'approval_invalid')
    require(type(record['expires_at']) is int and 0 < record['expires_at'] < 2 ** 40, 'approval_invalid')
    require(type(now) in (int, float) and record['expires_at'] > now, 'approval_expired')
    require(record['expires_at'] <= now + APPROVAL_MAX_SECONDS, 'approval_invalid')
    require(record['collector_sha256'] == own_sha256 and record['container_id'] == CONTAINER_ID
            and record['image_id'] == IMAGE_ID, 'approval_mismatch')
    return record


# ---------------------------------------------------------------- 2. Docker adapter
DOCKER = ['/usr/bin/docker', '--host', 'unix:///var/run/docker.sock']
SAVE_ARGV = DOCKER + ['image', 'save', '--platform', 'linux/amd64', IMAGE_ID]
# Emits fixed JSON fields plus booleans computed inside Docker from env KEY names and one
# fixed PATH comparison. Env values never leave the Docker CLI. The template relies on
# `split` and variable reassignment, which are UNVERIFIED for the installed CLI: a failing
# or malformed template is docker_failed / inspect_schema STOP. Needs its own review.
INSPECT_ARGV = DOCKER + ['container', 'inspect', '--format',
    '{{$m := false}}{{$h := false}}{{$p := false}}{{$d := false}}'
    '{{range .Config.Env}}{{$k := index (split . "=") 0}}'
    '{{if eq $k "MYSQL_HOME"}}{{$m = true}}{{end}}{{if eq $k "HOME"}}{{$h = true}}{{end}}'
    '{{if eq $k "PATH"}}{{if $p}}{{$d = true}}{{end}}{{$p = eq . "PATH=' + REVIEWED_PATH + '"}}{{end}}{{end}}'
    '{"id":{{json .Id}},"image":{{json .Image}},"entrypoint":{{json .Config.Entrypoint}},'
    '"command":{{json .Config.Cmd}},"user":{{json .Config.User}},"env_mysql_home":{{json $m}},'
    '"env_home":{{json $h}},"env_path_reviewed":{{json (and $p (not $d))}}}', CONTAINER_ID]
CHILD_ENV = {'PATH': '/usr/bin:/bin', 'LANG': 'C.UTF-8'}


def collect(approval_path=None, limits=None, runner=subprocess, clock=time.time, ops=os):
    """Real collection. Refuses before any process unless a valid approval record is given."""
    limits = limits or Limits()
    if approval_path is None:
        return dict(base_result(), stop_stage='not_approved')
    try:
        approval = load_approval(approval_path, clock(), collector_sha256(ops), ops)
    except Stop as stop:
        return dict(base_result(), stop_stage=stop.stage)
    except Exception:  # noqa: BLE001
        return dict(base_result(), stop_stage='approval_invalid')
    nonce = approval['nonce']
    try:
        inspected = runner.run(INSPECT_ARGV, capture_output=True, timeout=15, env=CHILD_ENV, check=False)
        if inspected.returncode != 0:
            raise Stop('docker_failed')
        inspect = json.loads(inspected.stdout.decode('utf-8'))
    except Exception:  # noqa: BLE001
        return dict(base_result(), stop_stage='docker_failed', approval_nonce=nonce)
    process = runner.Popen(SAVE_ARGV, stdout=runner.PIPE, stderr=runner.DEVNULL, env=CHILD_ENV)
    watchdog = threading.Timer(limits.seconds, process.kill)  # a silent hang cannot block reads
    watchdog.start()
    try:
        result = evaluate(process.stdout, inspect, limits, approval['entrypoint_sha256'], IMAGE_ID)
        trailing = process.stdout.read(1024 * 1024)  # tar end-of-archive may precede EOF
        clean_exit = not trailing and process.wait(timeout=60) == 0
    except Exception:  # noqa: BLE001
        result, clean_exit = dict(base_result(), stop_stage='docker_failed'), False
    finally:
        watchdog.cancel()
        if process.poll() is None:
            process.kill()
            process.wait(timeout=15)
    if not clean_exit and result['result'] == 'PASS':
        result = dict(base_result(), stop_stage='docker_failed')
    result['approval_nonce'] = nonce
    return result


def main(argv):
    if len(argv) != 2 or argv[0] != '--approval':
        print(render(dict(base_result(), stop_stage='not_approved')))
        return 2
    result = collect(argv[1])
    print(render(result))
    return 0 if result['result'] == 'PASS' else 2


if __name__ == '__main__':
    sys.excepthook = lambda *_: print(render(dict(base_result(), stop_stage='internal_error')))
    raise SystemExit(main(sys.argv[1:]))
