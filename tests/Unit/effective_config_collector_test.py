"""Synthetic-only tests for the Phase 8.9 effective-configuration collector.

Every archive here is fabricated in memory. No Docker daemon, image, container, volume,
environment value, database, network or approval record usable against the real
container is created or used. Approval-record success paths run on an in-memory fake
filesystem only; real temporary files are written solely for refusal cases and carry
deliberately invalid content.
"""
import errno
import gzip
import hashlib
import importlib.util
import io
import json
import os
from pathlib import Path
import re
import stat
import sys
import tarfile
import tempfile
from types import SimpleNamespace
import unittest
from unittest.mock import patch

ROOT = Path(__file__).resolve().parents[2]
COLLECTOR = ROOT / 'scripts/qa/effective-config-collector.py'
sys.dont_write_bytecode = True
CANARY = 'SECRETCANARY7f3e'  # must never appear in any rendered output


def load():
    spec = importlib.util.spec_from_file_location('effective_config_collector', COLLECTOR)
    module = importlib.util.module_from_spec(spec)
    spec.loader.exec_module(module)
    return module


C = load()
ENTRYPOINT = b'#!/bin/bash\n# synthetic docker-entrypoint.sh\n'
ENTRYPOINT_SHA = hashlib.sha256(ENTRYPOINT).hexdigest()
MY_CNF = (b'[mysqld]\nskip-host-cache\nskip-name-resolve\ndatadir=/var/lib/mysql\n'
          b'socket=/var/run/mysqld/mysqld.sock\nuser=mysql\n[client]\nsocket=/x\n'
          b'!includedir /etc/mysql/conf.d/\n')
PASSWD = b'root:x:0:0:root:/root:/bin/bash\nmysql:x:999:999::/var/lib/mysql:/bin/bash\n'
EVIL = b'[mysqld]\ninit-file=/' + CANARY.encode() + b'\n'
NOW = 2_000_000_000


def sha(data):
    return 'sha256:' + hashlib.sha256(data).hexdigest()


def layer(entries, fmt=tarfile.PAX_FORMAT):
    """entries: (name, kind, payload, mode). kind: file|dir|symlink|hardlink|fifo."""
    buffer = io.BytesIO()
    with tarfile.open(fileobj=buffer, mode='w', format=fmt) as archive:
        for name, kind, payload, mode in entries:
            info = tarfile.TarInfo(name)
            info.mode, info.uid, info.gid = mode, 0, 0
            if kind == 'file':
                info.size = len(payload)
                archive.addfile(info, io.BytesIO(payload))
                continue
            info.type = {'dir': tarfile.DIRTYPE, 'symlink': tarfile.SYMTYPE,
                         'hardlink': tarfile.LNKTYPE, 'fifo': tarfile.FIFOTYPE}[kind]
            if kind in ('symlink', 'hardlink'):
                info.linkname = payload
            archive.addfile(info)
    return buffer.getvalue()


def patch_name(data, placeholder, replacement):
    """Overwrite a ustar member name in place and fix that header's checksum."""
    data = bytearray(data)
    at = data.index(placeholder)
    start = at - at % 512
    data[at:at + len(replacement)] = replacement
    data[start + 148:start + 156] = b' ' * 8
    data[start + 148:start + 156] = b'%06o\x00 ' % sum(data[start:start + 512])
    return bytes(data)


def base_entries(**replace):
    entries = {
        'etc': ('etc', 'dir', None, 0o755),
        'etc/my.cnf': ('etc/my.cnf', 'file', MY_CNF, 0o644),
        'etc/mysql': ('etc/mysql', 'dir', None, 0o755),
        'etc/mysql/conf.d': ('etc/mysql/conf.d', 'dir', None, 0o755),
        'etc/passwd': ('etc/passwd', 'file', PASSWD, 0o644),
        'usr/local/bin/docker-entrypoint.sh': ('usr/local/bin/docker-entrypoint.sh', 'file', ENTRYPOINT, 0o755),
        'usr/local/bin/gosu': ('usr/local/bin/gosu', 'file', b'\x7fELF gosu', 0o755),
        'docker-entrypoint-initdb.d': ('docker-entrypoint-initdb.d', 'dir', None, 0o755),
        'usr/bin/mysqld': ('usr/bin/mysqld', 'file', b'\x7fELF synthetic ' + CANARY.encode(), 0o755),
    }
    aliases = {'etc__my__cnf': 'etc/my.cnf', 'etc__passwd': 'etc/passwd', 'etc__mysql': 'etc/mysql',
               'etc__mysql__conf_d': 'etc/mysql/conf.d', 'mysqld': 'usr/bin/mysqld'}
    for key, value in replace.items():
        key = aliases.get(key, key)
        if value is None:
            entries.pop(key, None)
        else:
            entries[key] = value
    return list(entries.values())


def with_cnf(text, name='x.cnf', **replace):
    return layer(base_entries(**replace) + [('etc/mysql/conf.d/' + name, 'file', text, 0o644)])


class Image:
    """Fabricate a `docker save`-style OCI archive."""

    def __init__(self, layers=None, compress=True, env=None, platform=('linux', 'amd64'), user=None):
        self.layers = layers if layers is not None else [layer(base_entries())]
        self.compress, self.platform, self.user = compress, platform, user
        self.env = env if env is not None else ['PATH=' + C.REVIEWED_PATH, 'MYSQL_ROOT_PASSWORD_FILE=/run/' + CANARY]
        self.mutate = []

    def build(self):
        blobs, descriptors, diff_ids = {}, [], []
        for raw in self.layers:
            diff_ids.append(sha(raw))
            if callable(self.compress):
                data = self.compress(raw)
            else:
                data = gzip.compress(raw, mtime=0) if self.compress else raw
            media = 'application/vnd.oci.image.layer.v1.tar' + ('+gzip' if self.compress else '')
            blobs[sha(data)] = data
            descriptors.append({'mediaType': media, 'digest': sha(data), 'size': len(data)})
        runtime = {'Env': self.env, 'Entrypoint': ['docker-entrypoint.sh'], 'Cmd': ['mysqld']}
        if self.user is not None:
            runtime['User'] = self.user
        config = {'os': self.platform[0], 'architecture': self.platform[1], 'config': runtime,
                  'rootfs': {'type': 'layers', 'diff_ids': diff_ids}}
        manifest = {'schemaVersion': 2, 'mediaType': 'application/vnd.oci.image.manifest.v1+json',
                    'config': None, 'layers': descriptors}
        index = {'schemaVersion': 2, 'mediaType': 'application/vnd.oci.image.index.v1+json', 'manifests': None}
        state = {'config': config, 'manifest': manifest, 'index': index, 'blobs': blobs,
                 'top': {'oci-layout': {'imageLayoutVersion': '1.0.0'}}, 'extra_members': []}
        for step in self.mutate:
            step(state, 'pre')
        config_bytes = json.dumps(state['config']).encode()
        state['blobs'][sha(config_bytes)] = config_bytes
        state['manifest']['config'] = {'mediaType': 'application/vnd.oci.image.config.v1+json',
                                       'digest': sha(config_bytes), 'size': len(config_bytes)}
        manifest_bytes = json.dumps(state['manifest']).encode()
        state['blobs'][sha(manifest_bytes)] = manifest_bytes
        state['manifest_descriptor'] = {
            'mediaType': 'application/vnd.oci.image.manifest.v1+json', 'digest': sha(manifest_bytes),
            'size': len(manifest_bytes), 'platform': {'os': self.platform[0], 'architecture': self.platform[1]}}
        if state['index']['manifests'] is None:
            state['index']['manifests'] = [state['manifest_descriptor']]
        index_bytes = json.dumps(state['index']).encode()
        state['blobs'][sha(index_bytes)] = index_bytes
        state['top']['index.json'] = {'schemaVersion': 2, 'manifests': [{
            'mediaType': 'application/vnd.oci.image.index.v1+json', 'digest': sha(index_bytes), 'size': len(index_bytes)}]}
        state['ids'] = {'index': sha(index_bytes), 'manifest': sha(manifest_bytes), 'config': sha(config_bytes)}
        for step in self.mutate:
            step(state, 'post')
        out = io.BytesIO()
        with tarfile.open(fileobj=out, mode='w') as archive:
            for name, value in state['top'].items():
                data = value if type(value) is bytes else json.dumps(value).encode()
                info = tarfile.TarInfo(name)
                info.size = len(data)
                archive.addfile(info, io.BytesIO(data))
            for digest, data in state['blobs'].items():
                info = tarfile.TarInfo('blobs/sha256/' + digest[7:])
                info.size = len(data)
                archive.addfile(info, io.BytesIO(data))
            for name, data in state['extra_members']:
                info = tarfile.TarInfo(name)
                info.size = len(data)
                archive.addfile(info, io.BytesIO(data))
        self.ids = state['ids']
        return out.getvalue()


def inspect(**override):
    value = {'id': C.CONTAINER_ID, 'image': None, 'entrypoint': ['docker-entrypoint.sh'],
             'command': ['mysqld', '--default-time-zone=+00:00', '--mysqlx=OFF'], 'user': '',
             'env_mysql_home': False, 'env_home': False, 'env_path_reviewed': True}
    value.update(override)
    return value


def run(image=None, pinned='index', facts=None, limits=None, reviewed=ENTRYPOINT_SHA, archive=None):
    image = image or Image()
    data = image.build()
    if archive is not None:
        data = archive(data)
    pinned_id = image.ids[pinned] if pinned in image.ids else pinned
    facts = facts if facts is not None else inspect()
    if type(facts) is dict and facts.get('image') is None:
        facts = dict(facts, image=pinned_id)
    result = C.evaluate(io.BytesIO(data), facts, limits=limits, reviewed_entrypoint=reviewed, pinned_image=pinned_id)
    return result, C.render(result)


def layers_fs(layers):
    """Reconstructed tree for direct assertions (uses the same synthetic archive)."""
    image = Image(layers=layers)
    top, blobs, _ = C.read_archive(io.BytesIO(image.build()), C.Limits(), float('inf'))
    _kind, manifest, config = C.select_image(top, blobs, image.ids['index'])
    return C.reconstruct(manifest, config, blobs, C.Limits(), float('inf'))


class Refuse:
    PIPE = DEVNULL = None

    def run(self, *a, **k):
        raise AssertionError('process started')

    Popen = run


def approval_record(**override):
    record = {'schema': 'uim-collector-approval/1', 'collector_sha256': hashlib.sha256(COLLECTOR.read_bytes()).hexdigest(),
              'container_id': C.CONTAINER_ID, 'image_id': C.IMAGE_ID, 'entrypoint_sha256': ENTRYPOINT_SHA,
              'nonce': 'ab' * 16, 'expires_at': NOW + 600}
    record.update(override)
    return record


class FakeOps:
    """In-memory approval directory/record; the collector's own source is read for real."""
    DIR, FILE = 9001, 9002
    PATH = '/fake-owner-dir/approval.json'

    def __init__(self, record, mode=0o600, uid=None, nlink=1, dir_mode=0o700, raw=None):
        self.data = raw if raw is not None else json.dumps(record).encode()
        self.mode, self.uid, self.nlink, self.dir_mode = mode, os.getuid() if uid is None else uid, nlink, dir_mode

    def getuid(self):
        return os.getuid()

    def open(self, path, flags, dir_fd=None):
        if dir_fd is None and path == '/fake-owner-dir':
            return self.DIR
        if dir_fd == self.DIR:
            if path == 'approval.json':
                return self.FILE
            raise FileNotFoundError(errno.ENOENT, 'missing')
        assert path == str(COLLECTOR) and dir_fd is None, path
        return os.open(path, flags)

    def fstat(self, fd):
        if fd == self.DIR:
            return SimpleNamespace(st_mode=stat.S_IFDIR | self.dir_mode, st_uid=os.getuid(), st_nlink=2, st_size=0)
        if fd == self.FILE:
            return SimpleNamespace(st_mode=stat.S_IFREG | self.mode, st_uid=self.uid, st_nlink=self.nlink,
                                   st_size=len(self.data))
        return os.fstat(fd)

    def read(self, fd, size):
        return self.data[:size] if fd == self.FILE else os.read(fd, size)

    def close(self, fd):
        if fd not in (self.DIR, self.FILE):
            os.close(fd)


class EffectiveConfigCollectorTest(unittest.TestCase):
    def assertStop(self, outcome, stage):
        result, text = outcome
        self.assertEqual((result['result'], result['stop_stage']), ('STOP', stage), text)
        self.assertNotIn(CANARY, text)
        self.assertNotEqual(json.loads(text)['stop_stage'], 'output_violation', text)

    def assertPass(self, outcome):
        result, text = outcome
        self.assertEqual(result['result'], 'PASS', text)
        self.assertNotIn(CANARY, text)
        return result

    # --- valid layouts
    def test_valid_image_passes_with_fixed_schema_for_every_pinned_id_kind(self):
        for kind in ('index', 'manifest', 'config'):
            result = self.assertPass(run(pinned=kind))
            self.assertEqual(result['id_kind'], kind)
            self.assertEqual(result['datadir'], '/var/lib/mysql')
            self.assertEqual(result['includes'], ['/etc/mysql/conf.d/'])
            self.assertEqual([f['path'] for f in result['option_files']], ['/etc/my.cnf'])
            self.assertEqual(result['directives_present'], ['user'])
            self.assertEqual((result['hook_count'], result['mysql_home'], result['mysql_home_in_datadir']),
                             (0, '/var/lib/mysql', True))
            self.assertEqual((result['path_reviewed'], result['executables_unique'],
                              result['command_override_present'], result['env_key_HOME_present']),
                             (True, True, False, False))
            self.assertEqual(set(json.loads(C.render(result))), set(C.base_result()))

    def test_oci_index_pointing_directly_to_a_manifest(self):
        def direct(state, phase):
            if phase == 'post':
                state['blobs'].pop(state['ids']['index'])
                state['top']['index.json'] = {'schemaVersion': 2, 'manifests': [state['manifest_descriptor']]}
        for kind in ('manifest', 'config'):
            image = Image()
            image.mutate.append(direct)
            self.assertEqual(self.assertPass(run(image, pinned=kind))['id_kind'], kind)
        image = Image()
        image.mutate.append(direct)
        image.build()
        self.assertStop(run(image, pinned=image.ids['index']), 'pinned_id')

    def test_uncompressed_and_streamed_large_layers_both_verify(self):
        self.assertPass(run(Image(compress=False)))
        # json_bytes below the layer size forces the single-pass speculative layer path.
        self.assertPass(run(Image(compress=True), limits=C.Limits(json_bytes=600)))
        self.assertPass(run(Image(compress=False), limits=C.Limits(json_bytes=600)))

    # --- integrity
    def test_blob_name_and_descriptor_and_diff_id_mismatches_stop(self):
        def bad_blob(state, phase):
            if phase == 'post':
                digest = next(iter(state['blobs']))
                state['blobs'][digest] = state['blobs'][digest] + b'tamper'
        image = Image()
        image.mutate.append(bad_blob)
        self.assertStop(run(image), 'blob_digest')

        for size in (lambda s: s + 1, lambda s: True, lambda s: -1, lambda s: float(s)):
            def bad_size(state, phase, size=size):
                if phase == 'pre':
                    state['manifest']['layers'][0]['size'] = size(state['manifest']['layers'][0]['size'])
            image = Image()
            image.mutate.append(bad_size)
            self.assertStop(run(image), 'descriptor')

        def bad_diff(state, phase):
            if phase == 'pre':
                state['config']['rootfs']['diff_ids'][0] = 'sha256:' + '0' * 64
        image = Image()
        image.mutate.append(bad_diff)
        self.assertStop(run(image), 'diff_id')

    def test_missing_blob_and_unpinned_id_stop(self):
        def drop_layer(state, phase):
            if phase == 'post':
                state['blobs'].pop(state['manifest']['layers'][0]['digest'])
        image = Image()
        image.mutate.append(drop_layer)
        self.assertStop(run(image), 'missing_blob')
        self.assertStop(run(pinned='sha256:' + 'a' * 64), 'pinned_id')

    def test_unsupported_archive_formats_stop(self):
        def legacy_only(state, phase):
            if phase == 'post':
                state['top'].pop('oci-layout')
                state['top'].pop('index.json')
                state['top']['manifest.json'] = [{'Config': 'x', 'Layers': []}]
        image = Image()
        image.mutate.append(legacy_only)
        self.assertStop(run(image), 'not_oci_layout')

        def stray(state, phase):
            if phase == 'post':
                state['extra_members'].append(('notes-' + CANARY + '.txt', b'x'))
        image = Image()
        image.mutate.append(stray)
        self.assertStop(run(image), 'archive_member')

        def zstd(state, phase):
            if phase == 'pre':
                state['manifest']['layers'][0]['mediaType'] = 'application/vnd.oci.image.layer.v1.tar+zstd'
        image = Image()
        image.mutate.append(zstd)
        self.assertStop(run(image), 'media_type')

    def test_gzip_multiple_members_accepted_trailing_garbage_padding_and_truncation_stop(self):
        def members(raw):
            return gzip.compress(raw[:700], mtime=0) + gzip.compress(raw[700:], mtime=0)
        for limits in (None, C.Limits(json_bytes=600)):
            with self.subTest(streamed=limits is not None):
                self.assertPass(run(Image(compress=members), limits=limits))
                for tail in (lambda raw: gzip.compress(raw, mtime=0) + b'garbage-' + CANARY.encode(),
                             lambda raw: gzip.compress(raw, mtime=0) + b'\0' * 32,
                             lambda raw: gzip.compress(raw, mtime=0) + b'\x1f',
                             lambda raw: gzip.compress(raw, mtime=0)[:-4],
                             lambda raw: gzip.compress(raw, mtime=0)[:-9] + b'\0' * 5 + gzip.compress(raw, mtime=0)[-4:]):
                    self.assertStop(run(Image(compress=tail), limits=limits), 'layer_format')

    def test_invalid_encoding_in_archive_and_layer_names_stops(self):
        bad_layer = patch_name(layer(base_entries() + [('etc/PLACEHOLDER.cnf', 'file', b'[client]\n', 0o644)],
                                     fmt=tarfile.USTAR_FORMAT), b'PLACEHOLDER', b'\xff\xfe' * 5 + b'\xff')
        self.assertStop(run(Image(layers=[bad_layer])), 'layer_format')
        self.assertStop(run(Image(layers=[bad_layer]), limits=C.Limits(json_bytes=600)), 'layer_format')

        def stray(state, phase):
            if phase == 'post':
                state['extra_members'].append(('PLACEHOLDER', b'x'))
        image = Image()
        image.mutate.append(stray)
        self.assertStop(run(image, archive=lambda data: patch_name(data, b'PLACEHOLDER', b'\xff' * 11)), 'archive_format')

    def test_missing_or_ambiguous_platform_stops(self):
        self.assertStop(run(Image(platform=('linux', 'arm64'))), 'platform')

        def duplicate_platform(state, phase):
            if phase == 'post':
                index = json.loads(state['blobs'][state['ids']['index']])
                index['manifests'].append(dict(index['manifests'][0]))
                data = json.dumps(index).encode()
                state['blobs'][sha(data)] = data
                state['top']['index.json']['manifests'][0].update(digest=sha(data), size=len(data))
                state['ids']['index'] = sha(data)
        image = Image()
        image.mutate.append(duplicate_platform)
        self.assertStop(run(image), 'platform')

    def test_attestation_manifest_for_unknown_platform_is_never_loaded(self):
        def attestation(state, phase):
            if phase == 'post':
                index = json.loads(state['blobs'][state['ids']['index']])
                index['manifests'].append({'mediaType': 'application/vnd.oci.image.manifest.v1+json',
                                           'digest': 'sha256:' + 'b' * 64, 'size': 1,
                                           'platform': {'os': 'unknown', 'architecture': 'unknown'}})
                data = json.dumps(index).encode()
                state['blobs'][sha(data)] = data
                state['top']['index.json']['manifests'][0].update(digest=sha(data), size=len(data))
                state['ids']['index'] = sha(data)
        image = Image()
        image.mutate.append(attestation)
        self.assertPass(run(image))

    # --- reconstruction
    def test_whiteouts_and_opaque_directories_follow_oci_rules(self):
        extra = layer([('etc/mysql/conf.d/evil.cnf', 'file', EVIL, 0o644)])
        self.assertStop(run(Image(layers=[layer(base_entries()), extra])), 'startup_directive')
        whiteout = layer([('etc/mysql/conf.d/.wh.evil.cnf', 'file', b'', 0o644)])
        self.assertPass(run(Image(layers=[layer(base_entries()), extra, whiteout])))
        opaque = layer([('etc/mysql/conf.d/.wh..wh..opq', 'file', b'', 0o644)])
        self.assertPass(run(Image(layers=[layer(base_entries()), extra, opaque])))
        removed = layer([('docker-entrypoint-initdb.d/.wh.' + CANARY + '.sql', 'file', b'', 0o644)])
        hook = layer([('docker-entrypoint-initdb.d/' + CANARY + '.sql', 'file', b'SELECT 1', 0o644)])
        self.assertStop(run(Image(layers=[layer(base_entries()), hook])), 'init_hooks_present')
        self.assertPass(run(Image(layers=[layer(base_entries()), hook, removed])))

    def test_whiteout_followed_by_directory_recreation(self):
        lower = [layer(base_entries()), layer([('etc/mysql/conf.d/evil.cnf', 'file', EVIL, 0o644)])]
        gone = layer([('etc/.wh.mysql', 'file', b'', 0o644)])
        recreated = layer([('etc/mysql', 'dir', None, 0o755), ('etc/mysql/conf.d', 'dir', None, 0o755)])
        self.assertPass(run(Image(layers=lower + [gone, recreated])))
        self.assertNotIn('/etc/mysql/conf.d/evil.cnf', layers_fs(lower + [gone, recreated]))
        again = layer([('etc/mysql', 'dir', None, 0o755), ('etc/mysql/conf.d', 'dir', None, 0o755),
                       ('etc/mysql/conf.d/evil.cnf', 'file', EVIL, 0o644)])
        self.assertStop(run(Image(layers=lower + [gone, again])), 'startup_directive')
        # Same layer: runtimes apply whiteouts in archive order, so the outcome is order-dependent.
        for order in (lambda w, d: w + d, lambda w, d: d + w):
            same = layer(order([('etc/.wh.mysql', 'file', b'', 0o644)],
                               [('etc/mysql', 'dir', None, 0o755), ('etc/mysql/conf.d', 'dir', None, 0o755)]))
            self.assertStop(run(Image(layers=lower + [same])), 'whiteout_conflict')
        beneath = layer([('etc/.wh.mysql', 'file', b'', 0o644), ('etc/mysql/conf.d/ok.cnf', 'file', b'[client]\n', 0o644)])
        self.assertStop(run(Image(layers=lower + [beneath])), 'whiteout_conflict')
        opaque_same = layer([('etc/mysql/conf.d', 'dir', None, 0o755), ('etc/mysql/conf.d/.wh..wh..opq', 'file', b'', 0o644),
                             ('etc/mysql/conf.d/ok.cnf', 'file', b'[mysqld]\nport=1\n', 0o644)])
        self.assertPass(run(Image(layers=lower + [opaque_same])))

    def test_same_layer_whiteout_bare_whiteout_and_duplicate_paths_stop(self):
        same = layer(base_entries() + [('etc/.wh.my.cnf', 'file', b'', 0o644)])
        self.assertStop(run(Image(layers=[same])), 'whiteout_conflict')
        bare = layer(base_entries() + [('etc/.wh.', 'file', b'', 0o644)])
        self.assertStop(run(Image(layers=[bare])), 'invalid_whiteout')
        duplicate = layer(base_entries() + [('etc/my.cnf', 'file', MY_CNF, 0o644)])
        self.assertStop(run(Image(layers=[duplicate])), 'duplicate_path')

    def test_malformed_paths_stop(self):
        for name in ('../escape.cnf', '/etc/abs.cnf', 'etc/../my.cnf', 'etc//double.cnf', 'a/' + 'x' * 300):
            with self.subTest(name=name):
                self.assertStop(run(Image(layers=[layer(base_entries() + [(name, 'file', b'x', 0o644)])])), 'unsafe_path')

    def test_symlinks_resolve_inside_the_tree_and_escapes_stop(self):
        moved = base_entries(etc__my__cnf=None)
        inside = layer(moved + [('opt', 'dir', None, 0o755), ('opt/real.cnf', 'file', MY_CNF, 0o644),
                                ('etc/my.cnf', 'symlink', '../opt/real.cnf', 0o777)])
        self.assertPass(run(Image(layers=[inside])))
        escape = layer(moved + [('etc/my.cnf', 'symlink', '../../../outside.cnf', 0o777)])
        self.assertStop(run(Image(layers=[escape])), 'symlink')
        loop = layer(moved + [('etc/my.cnf', 'symlink', 'my.cnf', 0o777)])
        self.assertStop(run(Image(layers=[loop])), 'symlink')

    def test_writes_beneath_symlinked_or_non_directory_ancestors_stop(self):
        plain = base_entries(etc__mysql=None, etc__mysql__conf_d=None)
        target = [('opt', 'dir', None, 0o755), ('opt/conf', 'dir', None, 0o755), ('opt/conf/conf.d', 'dir', None, 0o755)]
        linked = layer(plain + target + [('etc/mysql', 'symlink', '/opt/conf', 0o777)])
        through = layer([('etc/mysql/conf.d/x.cnf', 'file', EVIL, 0o644)])
        # Review counterexample H5: cross-layer write beneath a lower-layer symlink.
        self.assertStop(run(Image(layers=[linked, through])), 'symlink_ancestor')
        same_layer = layer(plain + target + [('etc/mysql', 'symlink', '/opt/conf', 0o777),
                                             ('etc/mysql/conf.d/x.cnf', 'file', b'[client]\n', 0o644)])
        self.assertStop(run(Image(layers=[same_layer])), 'symlink_ancestor')
        relative = layer(plain + target + [('etc/mysql', 'symlink', '../opt/conf', 0o777)])
        self.assertStop(run(Image(layers=[relative, through])), 'symlink_ancestor')
        file_parent = layer(plain + [('etc/mysql', 'file', b'not a directory', 0o644)])
        self.assertStop(run(Image(layers=[file_parent, through])), 'symlink_ancestor')
        whiteout_below = layer([('etc/mysql/conf.d/.wh.x.cnf', 'file', b'', 0o644)])
        self.assertStop(run(Image(layers=[linked, whiteout_below])), 'symlink_ancestor')
        opaque_below = layer([('etc/mysql/conf.d/.wh..wh..opq', 'file', b'', 0o644)])
        self.assertStop(run(Image(layers=[linked, opaque_below])), 'symlink_ancestor')
        # Content stored at the real target is still found through the symlinked includedir.
        real = layer(plain + target + [('etc/mysql', 'symlink', '/opt/conf', 0o777),
                                       ('opt/conf/conf.d/x.cnf', 'file', EVIL, 0o644)])
        self.assertStop(run(Image(layers=[real])), 'startup_directive')
        self.assertPass(run(Image(layers=[linked])))
        # A directory entry replacing the symlink makes later writes beneath it ordinary.
        replaced = layer([('etc/mysql', 'dir', None, 0o755), ('etc/mysql/conf.d', 'dir', None, 0o755),
                          ('etc/mysql/conf.d/ok.cnf', 'file', b'[mysqld]\nport=1\n', 0o644)])
        self.assertPass(run(Image(layers=[linked, replaced])))
        # A non-directory replacing an implicit directory removes everything beneath it.
        implicit = layer(base_entries(etc__mysql=None, etc__mysql__conf_d=None)
                         + [('etc/mysql/conf.d/x.cnf', 'file', b'[client]\n', 0o644)])
        flattened = layer([('etc/mysql', 'file', b'flat', 0o644)])
        fs = layers_fs([implicit, flattened])
        self.assertFalse([p for p in fs if p.startswith('/etc/mysql/')])
        self.assertStop(run(Image(layers=[implicit, flattened])), 'include_path')

    def test_device_like_and_hardlinked_configuration_is_refused(self):
        fifo = layer(base_entries(etc__my__cnf=('etc/my.cnf', 'fifo', None, 0o644)))
        self.assertStop(run(Image(layers=[fifo])), 'option_file')
        dangling = layer(base_entries(etc__my__cnf=('etc/my.cnf', 'hardlink', 'missing/file', 0o644)))
        self.assertStop(run(Image(layers=[dangling])), 'hardlink')
        harmless = layer(base_entries() + [('usr/bin/other', 'hardlink', 'not/in/layer', 0o755)])
        self.assertPass(run(Image(layers=[harmless])))
        earlier = layer(base_entries() + [('etc/mysql/conf.d/a.cnf', 'file', b'[mysqld]\nport=1\n', 0o644),
                                          ('etc/mysql/conf.d/b.cnf', 'hardlink', 'etc/mysql/conf.d/a.cnf', 0o644)])
        self.assertStop(run(Image(layers=[earlier])), 'includedir_conflict')  # copied content is evaluated

    def test_hardlink_to_a_later_archive_member_stops(self):
        # At extraction the link binds to the lower-layer file, not to the later benign member.
        lower = layer(base_entries() + [('etc/zz.cnf', 'file', EVIL, 0o644)])
        upper = layer([('etc/mysql/conf.d/z.cnf', 'hardlink', 'etc/zz.cnf', 0o644),
                       ('etc/zz.cnf', 'file', b'[client]\n', 0o644)])
        self.assertStop(run(Image(layers=[lower, upper])), 'hardlink')
        later_binary = layer(base_entries() + [('usr/local/sbin/mysqld', 'hardlink', 'usr/sbin/real', 0o755),
                                               ('usr/sbin/real', 'file', b'x', 0o755)])
        self.assertStop(run(Image(layers=[later_binary])), 'hardlink')
        lower_target = layer([('etc/mysql/conf.d/z.cnf', 'hardlink', 'etc/zz.cnf', 0o644)])
        self.assertStop(run(Image(layers=[lower, lower_target])), 'hardlink')

    # --- PATH lookup of the entrypoint, gosu and mysqld
    def test_path_shadowing_of_entrypoint_gosu_and_mysqld_stops(self):
        cases = {
            'earlier entrypoint (H3)': [('usr/local/sbin/docker-entrypoint.sh', 'file', b'#!/bin/sh\n', 0o755)],
            'later entrypoint copy': [('usr/bin/docker-entrypoint.sh', 'file', ENTRYPOINT, 0o755)],
            'mysqld wrapper (H4)': [('usr/local/bin/mysqld', 'file', b'#!/bin/sh\nexec /usr/bin/mysqld --init-file=/x "$@"\n', 0o755)],
            'gosu shadow': [('usr/local/sbin/gosu', 'file', b'#!/bin/sh\n', 0o755)],
            'alias to another file': [('usr/local/sbin/mysqld', 'symlink', '/opt/wrapper', 0o777),
                                      ('opt/wrapper', 'file', b'#!/bin/sh\n', 0o755)],
            'non-executable earlier file': [('usr/local/sbin/mysqld', 'file', b'x', 0o644)],
            'earlier directory': [('usr/local/sbin/mysqld', 'dir', None, 0o755)],
            'unresolved hardlink alias': [('usr/local/sbin/mysqld', 'hardlink', 'not/in/layer', 0o755)],
            'symlinked PATH directory': [('usr/local/sbin', 'symlink', '/opt/evil', 0o777),
                                         ('opt/evil/gosu', 'file', b'#!/bin/sh\n', 0o755)],
        }
        for name, extra in cases.items():
            with self.subTest(name):
                self.assertStop(run(Image(layers=[layer(base_entries() + extra)])), 'path_resolution')
        for name, replace in {'no gosu': {'usr/local/bin/gosu': None}, 'no mysqld': {'mysqld': None},
                              'entrypoint not executable': {'usr/local/bin/docker-entrypoint.sh': (
                                  'usr/local/bin/docker-entrypoint.sh', 'file', ENTRYPOINT, 0o644)},
                              'entrypoint elsewhere': {'usr/local/bin/docker-entrypoint.sh': None,
                                                       'usr/bin/docker-entrypoint.sh': (
                                  'usr/bin/docker-entrypoint.sh', 'file', ENTRYPOINT, 0o755)}}.items():
            with self.subTest(name):
                self.assertStop(run(Image(layers=[layer(base_entries(**replace))])), 'path_resolution')

    def test_path_aliases_to_the_same_real_file_pass(self):
        merged_usr = base_entries(mysqld=None) + [('usr/sbin/mysqld', 'file', b'\x7fELF', 0o755),
                                                  ('sbin', 'symlink', 'usr/sbin', 0o777), ('bin', 'symlink', 'usr/bin', 0o777)]
        self.assertPass(run(Image(layers=[layer(merged_usr)])))
        alias = base_entries() + [('usr/local/sbin/docker-entrypoint.sh', 'symlink', '../bin/docker-entrypoint.sh', 0o777)]
        self.assertPass(run(Image(layers=[layer(alias)])))

    def test_unknown_or_overridden_path_stops(self):
        for env in (['PATH=/usr/local/bin:/usr/bin'], [], ['PATH=' + C.REVIEWED_PATH, 'PATH=' + C.REVIEWED_PATH],
                    ['PATH=' + C.REVIEWED_PATH + ':/opt']):
            with self.subTest(env=env):
                result, text = run(Image(env=env))
                self.assertStop((result, text), 'path_unestablished')
                self.assertFalse(result['path_reviewed'])
        self.assertStop(run(facts=inspect(env_path_reviewed=False)), 'path_unestablished')
        self.assertStop(run(Image(env=['PATH=' + C.REVIEWED_PATH, 7])), 'image_env')

    # --- MySQL resolution
    def test_include_cycles_repeats_depth_and_includedir_conflicts_stop(self):
        cycle = base_entries(etc__my__cnf=('etc/my.cnf', 'file', MY_CNF + b'!include /etc/a.cnf\n', 0o644))
        cycle += [('etc/a.cnf', 'file', b'!include /etc/my.cnf\n', 0o644)]
        self.assertStop(run(Image(layers=[layer(cycle)])), 'include_cycle')
        twice = base_entries(etc__my__cnf=('etc/my.cnf', 'file', MY_CNF + b'!include /etc/a.cnf\n!include /etc/a.cnf\n', 0o644))
        twice += [('etc/a.cnf', 'file', b'[client]\n', 0o644)]
        self.assertStop(run(Image(layers=[layer(twice)])), 'include_repeat')
        conflict = base_entries() + [('etc/mysql/conf.d/a.cnf', 'file', b'[mysqld]\nport=1\n', 0o644),
                                     ('etc/mysql/conf.d/b.cnf', 'file', b'[mysqld]\nport=2\n', 0o644)]
        self.assertStop(run(Image(layers=[layer(conflict)])), 'includedir_conflict')
        ignored = base_entries() + [('etc/mysql/conf.d/readme.txt', 'file', b'[mysqld]\ninit-file=/x\n', 0o644),
                                    ('etc/mysql/conf.d/ok.cnf', 'file', b'[mysqld]\nport=1\n', 0o644)]
        result = self.assertPass(run(Image(layers=[layer(ignored)])))
        self.assertEqual(result['other_keys_count'], 4)  # skip-host-cache, skip-name-resolve, socket, port
        self.assertEqual([f['path'] for f in result['option_files']], ['/etc/my.cnf', '/etc/mysql/conf.d/ok.cnf'])
        deep = base_entries(etc__my__cnf=('etc/my.cnf', 'file', MY_CNF + b'!include /etc/d1.cnf\n', 0o644))
        deep += [('etc/d%d.cnf' % i, 'file', b'!include /etc/d%d.cnf\n' % (i + 1), 0o644) for i in range(1, 10)]
        deep += [('etc/d10.cnf', 'file', b'[client]\n', 0o644)]
        self.assertStop(run(Image(layers=[layer(deep)])), 'include_depth')

    def test_include_whitespace_capitalization_and_location(self):
        def including(line):
            entries = base_entries(etc__my__cnf=('etc/my.cnf', 'file', MY_CNF + line + b'\n', 0o644))
            return Image(layers=[layer(entries + [('etc/a.cnf', 'file', EVIL, 0o644),
                                                  ('opt/a.cnf', 'file', b'[client]\n', 0o644)])])
        for line in (b'!include\t/etc/a.cnf', b'!INCLUDE /etc/a.cnf', b'!Include /etc/a.cnf',
                     b'!includedir\t/etc/mysql/conf.d/', b'!INCLUDEDIR /etc/mysql/conf.d/', b'!include_dir /etc',
                     b'!includ /etc/a.cnf', b'! include /etc/a.cnf'):
            with self.subTest(line=line):
                self.assertStop(run(including(line)), 'option_syntax')
        for line in (b'!include  /etc/a.cnf', b'  !include /etc/a.cnf  ', b'!include /etc/a.cnf\r'):
            with self.subTest(line=line):
                self.assertStop(run(including(line)), 'startup_directive')
        for line in (b'!include /etc/a.cnf # note', b'!include /opt/a.cnf', b'!include /etc/../opt/a.cnf',
                     b'!include etc/a.cnf', b'!include /etc/./a.cnf', b'!include /etc//a.cnf'):
            with self.subTest(line=line):
                self.assertStop(run(including(line)), 'include_path')
        for group in (b'[MYSQLD]', b'[ mysqld ]', b'[Server]', b'[mysqld_safe]'):
            with self.subTest(group=group):
                self.assertStop(run(Image(layers=[with_cnf(group + b'\ninit-file=/x\n')])), 'startup_directive')

    def test_datadir_mismatch_override_and_absence_stop(self):
        override = base_entries() + [('etc/mysql/conf.d/z.cnf', 'file', b'[mysqld]\ndatadir=/srv/' + CANARY.encode() + b'\n', 0o644)]
        self.assertStop(run(Image(layers=[layer(override)])), 'datadir_mismatch')
        same = base_entries() + [('etc/mysql/conf.d/z.cnf', 'file', b'[server]\ndatadir="/var/lib/mysql/" # ok\n', 0o644)]
        self.assertPass(run(Image(layers=[layer(same)])))
        missing = layer(base_entries(etc__my__cnf=('etc/my.cnf', 'file', b'[mysqld]\nuser=mysql\n', 0o644)))
        self.assertStop(run(Image(layers=[missing])), 'datadir_unestablished')
        client_only = base_entries() + [('etc/mysql/conf.d/c.cnf', 'file', b'[client]\ndatadir=/elsewhere\n', 0o644)]
        self.assertPass(run(Image(layers=[layer(client_only)])))
        spelled = with_cnf(b'[mysqld]\nLOOSE_DATADIR = /srv\n')
        self.assertStop(run(Image(layers=[spelled])), 'datadir_mismatch')

    def test_startup_directives_stop_in_any_server_group_spelling(self):
        for line in (b'init-file=/x', b'init_file=/x', b'loose-init-file=/x', b'skip-grant-tables',
                     b'skip_grant_tables', b'skip-persisted-globals-load', b'persisted_globals_load=0',
                     b'INIT-FILE=/x', b'  init-file  =  /x', b'loose-loose-init-file=/x', b'disable-grant-tables',
                     b'enable-persisted-globals-load', b'maximum-init-file=/x', b'defaults-extra-file=/x',
                     b'no-defaults', b'defaults_file=/x', b'print-defaults'):
            for group in (b'mysqld', b'server', b'mysqld-8.0'):
                with self.subTest(line=line, group=group):
                    self.assertStop(run(Image(layers=[with_cnf(b'[' + group + b']\n' + line + b'\n')])), 'startup_directive')
        harmless = with_cnf(b'[client]\ninit-file=/x\ninit-f=/x\n')
        self.assertPass(run(Image(layers=[harmless])))

    def test_ambiguous_abbreviations_of_protected_options_stop(self):
        # Review counterexample H2: mysqld expands unambiguous prefixes, so these are not "other" keys.
        for line in (b'init-f=/x', b'datad=/srv', b'skip-grant', b'init=/x', b'skip_grant', b'loose-init-f=/x',
                     b'persisted=0', b'skip-persisted', b'defaults-e=/x', b'no-def', b'd=/x', b'skip-networ',
                     b'us=root', b'Init-F=/x', b'grant', b'enable-grant'):
            for group in (b'mysqld', b'server'):
                with self.subTest(line=line, group=group):
                    self.assertStop(run(Image(layers=[with_cnf(b'[' + group + b']\n' + line + b'\n')])), 'ambiguous_option')
        for line in (b'init file=/x', b'init-file /x', b'datadir\t/srv', b'=/x', b'-init-file=/x'):
            with self.subTest(line=line):
                self.assertStop(run(Image(layers=[with_cnf(b'[mysqld]\n' + line + b'\n')])), 'option_syntax')
        self.assertPass(run(Image(layers=[with_cnf(b'[mysqld]\nport=1\nsecure-file-priv=/var/lib/mysql-files\n')])))

    def test_unexpected_option_files_world_writable_and_syntax_stop(self):
        for path in ('etc/mysql/my.cnf', 'usr/etc/my.cnf', 'root/.my.cnf', 'usr/local/mysql/etc/my.cnf',
                     'opt/mysql/etc/my.cnf', 'usr/local/etc/my.cnf', 'srv/build/sysconf/my.cnf',
                     'var/lib/mysql/mysqld-auto.cnf', 'var/lib/mysql/.my.cnf', 'home/mysql/.my.cnf'):
            with self.subTest(path=path):
                self.assertStop(run(Image(layers=[layer(base_entries() + [(path, 'file', b'[client]\n', 0o644)])])),
                                'unexpected_option_file')
        link = layer(base_entries() + [('usr/etc', 'symlink', '/etc/mysql', 0o777), ('etc/mysql/my.cnf', 'symlink', '/x', 0o777)])
        self.assertStop(run(Image(layers=[link])), 'unexpected_option_file')
        writable = layer(base_entries(etc__my__cnf=('etc/my.cnf', 'file', MY_CNF, 0o666)))
        self.assertStop(run(Image(layers=[writable])), 'world_writable')
        orphan = layer(base_entries(etc__my__cnf=('etc/my.cnf', 'file', b'datadir=/var/lib/mysql\n', 0o644)))
        self.assertStop(run(Image(layers=[orphan])), 'option_syntax')
        other_home = layer(base_entries(etc__passwd=('etc/passwd', 'file', b'mysql:x:999:999::/home/mysql:/bin/sh\n', 0o644))
                           + [('home/mysql/.my.cnf', 'file', b'[mysqld]\n', 0o600)])
        self.assertStop(run(Image(layers=[other_home])), 'unexpected_option_file')
        bad_home = layer(base_entries(etc__passwd=('etc/passwd', 'file', b'mysql:x:999:999::/a b:/bin/sh\n', 0o644)))
        self.assertStop(run(Image(layers=[bad_home])), 'passwd')

    def test_command_line_overrides_and_unexpected_commands_stop(self):
        # Review counterexample H1 spellings plus abbreviations, short options and positionals.
        for argument in ('--datadir=/x', '--defaults-file=/x', '--defaults-extra-file=/x', '--no-defaults',
                         '--defaults-group-suffix=_x', '--init-file=/x', '-h', '--skip-grant-tables',
                         '--skip_grant_tables', '--defaults_extra_file=/x', '--defaults_file=/x', '--loose-init-file=/x',
                         '--loose-datadir=/x', '--loose_datadir=/x', '--skip-persisted-globals-load',
                         '--persisted-globals-load=OFF', '--init_file=/x', '--DATADIR=/x', '--maximum-datadir=/x',
                         '--print-defaults', '-h/srv', '-hsrv', '-u', '-uroot', '-W', '--', '/srv', 'datadir=/x',
                         '--datad=/x', '--init-f=/x', '--skip-grant', '--default-time', '--port', '3306',
                         '--loose-default-time-zone=+00:00', '--default-time-zone=+00:00 --init-file=/x',
                         '--default-time-zone=' + CANARY + '\n', '--mysqlx=OFF\x00', '--user=root', '--mysqlx',
                         '--mysqlx=', '--skip-name-resolve=1', '--port=3306\n'):
            with self.subTest(argument=argument):
                result, text = run(facts=inspect(command=['mysqld', '--default-time-zone=+00:00', argument]))
                self.assertStop((result, text), 'command_override')
                self.assertTrue(result['command_override_present'])
        self.assertPass(run(facts=inspect(command=['mysqld', '--default_time_zone=+00:00', '--skip-name-resolve'])))
        self.assertPass(run(facts=inspect(command=['mysqld'])))
        self.assertStop(run(facts=inspect(command=['bash', '-c', 'x'])), 'command')
        self.assertStop(run(facts=inspect(command=None)), 'command')
        self.assertStop(run(facts=inspect(command=['mysqld', 3306])), 'command')
        self.assertStop(run(facts=inspect(entrypoint=['/other.sh'])), 'command')

    # --- hooks, environment, entrypoint, identity
    def test_unexpected_init_hooks_and_missing_hook_directory_stop(self):
        hooks = base_entries() + [('docker-entrypoint-initdb.d/' + CANARY + '.sh', 'file', b'echo ' + CANARY.encode(), 0o755)]
        result, text = run(Image(layers=[layer(hooks)]))
        self.assertStop((result, text), 'init_hooks_present')
        self.assertEqual((result['hook_count'], result['hook_types']), (1, ['file']))
        self.assertStop(run(Image(layers=[layer(base_entries(**{'docker-entrypoint-initdb.d': None}))])), 'hook_dir')

    def test_mysql_home_key_presence_in_image_or_container_stops_without_values(self):
        result, text = run(Image(env=['PATH=' + C.REVIEWED_PATH, 'MYSQL_HOME=/srv/' + CANARY]))
        self.assertStop((result, text), 'mysql_home_env')
        self.assertTrue(result['env_key_MYSQL_HOME_present'])
        self.assertStop(run(facts=inspect(env_mysql_home=True)), 'mysql_home_env')
        self.assertStop(run(facts=inspect(env_mysql_home='MYSQL_HOME=' + CANARY)), 'inspect_schema')
        self.assertPass(run(Image(env=['PATH=' + C.REVIEWED_PATH, 'MYSQL_HOMEX=' + CANARY, 'X=MYSQL_HOME'])))

    def test_home_and_runtime_user_are_gated(self):
        # M5: HOME is only established for root without a HOME key (Docker /root, then gosu).
        result, text = run(Image(env=['PATH=' + C.REVIEWED_PATH, 'HOME=/srv/' + CANARY]))
        self.assertStop((result, text), 'home_env')
        self.assertTrue(result['env_key_HOME_present'])
        self.assertStop(run(facts=inspect(env_home=True)), 'home_env')
        for user in ('mysql', '999', '0', 'root'):
            with self.subTest(user=user):
                self.assertStop(run(facts=inspect(user=user)), 'runtime_user')
                self.assertStop(run(Image(user=user)), 'runtime_user')
        self.assertPass(run(Image(user='')))

    def test_inspect_facts_have_an_exact_schema(self):
        facts = inspect()
        facts.pop('env_home')
        self.assertStop(run(facts=facts), 'inspect_schema')
        self.assertStop(run(facts=inspect(extra=CANARY)), 'inspect_schema')
        self.assertStop(run(facts=inspect(env_path_reviewed=1)), 'inspect_schema')
        self.assertStop(run(facts=inspect(user=None)), 'inspect_schema')
        self.assertStop(run(facts=[CANARY]), 'inspect_schema')

    def test_entrypoint_reference_missing_or_mismatched_stops(self):
        self.assertStop(run(reviewed=None), 'entrypoint_reference_missing')
        self.assertStop(run(reviewed='0' * 64), 'entrypoint_mismatch')

    def test_container_identity_mismatch_stops(self):
        self.assertStop(run(facts=inspect(id='f' * 64)), 'container_identity')
        self.assertStop(run(facts=inspect(image='sha256:' + 'e' * 64)), 'container_identity')

    # --- limits and failures
    def test_resource_limits_stop(self):
        cases = {'stream_limit': C.Limits(stream_bytes=2000), 'blob_limit': C.Limits(blobs=2),
                 'member_limit': C.Limits(member_retained=10), 'entry_limit': C.Limits(entries=3),
                 'layer_limit': C.Limits(layers=0), 'retained_limit': C.Limits(retained_total=50)}
        for stage, limits in cases.items():
            with self.subTest(stage=stage):
                self.assertStop(run(limits=limits), stage)
        bomb = layer(base_entries() + [('usr/share/zero', 'file', b'\0' * 3_000_000, 0o644)])
        self.assertStop(run(Image(layers=[bomb]), limits=C.Limits(ratio=1)), 'ratio_limit')
        self.assertStop(run(limits=C.Limits(seconds=-1)), 'time_limit')

    def test_unexpected_exceptions_and_garbage_input_stop_without_detail(self):
        with patch.object(C, 'reconstruct', side_effect=RuntimeError('boom ' + CANARY)):
            self.assertStop(run(), 'internal_error')
        result = C.evaluate(io.BytesIO(b'not a tar ' + CANARY.encode() * 50), dict(inspect(), image=C.IMAGE_ID),
                            reviewed_entrypoint=ENTRYPOINT_SHA)
        self.assertEqual(result['result'], 'STOP')
        self.assertNotIn(CANARY, C.render(result))

    def test_output_allowlist_rejects_free_text_unknown_keys_ranges_and_oversize(self):
        result, _text = run()
        for mutation in ({'datadir': '/var/lib/mysql\n' + CANARY}, {'datadir': '/srv/other'}, {'extra': CANARY},
                         {'stop_stage': CANARY}, {'directives_present': [CANARY]}, {'directives_present': [['x']]},
                         {'includes': ['/etc/ok'] * 400}, {'option_files': [{'path': '/etc/a', 'sha256': CANARY}]},
                         {'option_files': [{'path': '/opt/' + CANARY, 'sha256': '0' * 64}]},
                         {'includes': ['/home/' + CANARY]}, {'mysql_home': '/var/lib/mysql/' + 'x' * 70},
                         {'layer_count': -1}, {'layer_count': 10 ** 6}, {'layer_count': True},
                         {'other_keys_count': True}, {'other_keys_count': 10 ** 9}, {'hook_count': -1},
                         {'hook_count': False}, {'approval_nonce': CANARY}, {'approval_nonce': 7},
                         {'startup_authorized': True}, {'companion_checks_required': []},
                         {'companion_checks_required': list(C.COMPANION_CHECKS)[1:]}, {'path_reviewed': None},
                         {'entrypoint_sha256': 7}, {'hook_types': 'file'}, {'includes': ['/etc/ok\n']},
                         {'mysql_home': '/var/lib/mysql\n'}, {'approval_nonce': 'ab' * 16 + '\n'},
                         {'entrypoint_sha256': '0' * 64 + '\n'}):
            with self.subTest(mutation=list(mutation)):
                rendered = json.loads(C.render({**result, **mutation}))
                self.assertEqual((rendered['result'], rendered['stop_stage']), ('STOP', 'output_violation'))
                self.assertNotIn(CANARY, json.dumps(rendered))
        missing = dict(result)
        missing.pop('schema')
        self.assertEqual(json.loads(C.render(missing))['stop_stage'], 'output_violation')

    def test_pass_never_implies_startup_authorization_and_lists_companion_checks(self):
        result = json.loads(run()[1])
        self.assertEqual(result['result'], 'PASS')
        self.assertIs(result['startup_authorized'], False)
        self.assertEqual(result['companion_checks_required'],
                         ['administrator_volume_marker', 'bind_source_comparison', 'volume_home_my_cnf_absent',
                          'volume_mysqld_auto_cnf_absent', 'owner_startup_authorization'])
        for stage in ('not_approved', 'approval_expired'):
            self.assertEqual(json.loads(C.render(dict(C.base_result(), stop_stage=stage)))['startup_authorized'], False)

    # --- approval record (M3)
    def test_without_an_approval_record_no_process_starts(self):
        self.assertFalse(hasattr(C, 'APPROVED'))
        self.assertFalse(hasattr(C, 'REVIEWED_ENTRYPOINT_SHA256'))
        self.assertEqual(C.collect(runner=Refuse())['stop_stage'], 'not_approved')
        with patch('subprocess.run', side_effect=AssertionError), patch('subprocess.Popen', side_effect=AssertionError), \
                patch('builtins.print') as printed:
            for argv in ([], ['--force'], ['--approval'], ['--approval', '/x', '--force'], ['--approval=/x'],
                         ['--force', '/x'], ['/x', '--approval']):
                with self.subTest(argv=argv):
                    self.assertEqual(C.main(argv), 2)
                    self.assertEqual(json.loads(printed.call_args[0][0])['stop_stage'], 'not_approved')

    def test_approval_record_content_is_validated_before_any_process(self):
        def attempt(ops, clock=NOW):
            return C.collect(FakeOps.PATH, runner=Refuse(), clock=lambda: clock, ops=ops)['stop_stage']
        cases = {
            'approval_expired': [FakeOps(approval_record(expires_at=NOW)), FakeOps(approval_record(expires_at=NOW - 1))],
            'approval_invalid': [
                FakeOps(approval_record(expires_at=NOW + 3601)), FakeOps(approval_record(expires_at=True)),
                FakeOps(approval_record(expires_at=float(NOW + 60))), FakeOps(approval_record(extra=1)),
                FakeOps(approval_record(nonce='short')), FakeOps(approval_record(schema='other')),
                FakeOps(approval_record(nonce='ab' * 16 + '\n')),
                FakeOps(approval_record(entrypoint_sha256=ENTRYPOINT_SHA + '\n')),
                FakeOps(approval_record(entrypoint_sha256=None)), FakeOps(None, raw=b'{"schema":1,"schema":2}'),
                FakeOps(None, raw=b'\xff'), FakeOps(None, raw=b'[]'),
                FakeOps(None, raw=json.dumps(approval_record())[:-1].encode() + b', "nonce": "' + b'cd' * 16 + b'"}')],
            'approval_mismatch': [FakeOps(approval_record(collector_sha256='0' * 64)),
                                  FakeOps(approval_record(container_id='f' * 64)),
                                  FakeOps(approval_record(image_id='sha256:' + 'e' * 64))],
            'approval_unsafe': [FakeOps(approval_record(), mode=0o644), FakeOps(approval_record(), mode=0o400),
                                FakeOps(approval_record(), uid=os.getuid() + 1), FakeOps(approval_record(), nlink=2),
                                FakeOps(approval_record(), dir_mode=0o770), FakeOps(approval_record(), dir_mode=0o707),
                                FakeOps(None, raw=b' ' * 5000)],
        }
        for stage, attempts in cases.items():
            for ops in attempts:
                with self.subTest(stage=stage):
                    self.assertEqual(attempt(ops), stage)
        record = approval_record()
        self.assertEqual(C.load_approval(FakeOps.PATH, NOW, record['collector_sha256'], FakeOps(record)), record)

    def test_approval_record_location_on_the_real_filesystem_is_refused_when_unsafe(self):
        # Content is deliberately invalid: these files could never authorize anything.
        with tempfile.TemporaryDirectory() as directory:
            record = os.path.join(directory, 'approval.json')
            with os.fdopen(os.open(record, os.O_WRONLY | os.O_CREAT | os.O_EXCL, 0o600), 'w') as handle:
                handle.write('{}')
            collect = lambda path: C.collect(path, runner=Refuse(), clock=lambda: NOW)['stop_stage']  # noqa: E731
            self.assertEqual(collect(record), 'approval_invalid')
            os.chmod(record, 0o644)
            self.assertEqual(collect(record), 'approval_unsafe')
            os.chmod(record, 0o600)
            os.symlink(record, os.path.join(directory, 'link.json'))
            self.assertEqual(collect(os.path.join(directory, 'link.json')), 'approval_unsafe')
            os.symlink(directory, directory + '-dirlink')
            try:
                self.assertEqual(collect(directory + '-dirlink/approval.json'), 'approval_unsafe')
            finally:
                os.unlink(directory + '-dirlink')
            os.mkfifo(os.path.join(directory, 'fifo.json'), 0o600)
            self.assertEqual(collect(os.path.join(directory, 'fifo.json')), 'approval_unsafe')
            self.assertEqual(collect(os.path.join(directory, 'absent.json')), 'approval_missing')
            os.chmod(directory, 0o770)
            self.assertEqual(collect(record), 'approval_unsafe')
            os.chmod(directory, 0o700)
        for path in (str(ROOT / 'storage/approval.json'), str(ROOT / 'approval.json'), 'relative.json',
                     '/tmp/../tmp/a.json', '/tmp/a b.json', 7):
            with self.subTest(path=path):
                self.assertEqual(C.collect(path, runner=Refuse(), clock=lambda: NOW)['stop_stage'], 'approval_unsafe')

    def test_adapter_uses_only_the_two_fixed_commands_and_requires_a_clean_exit(self):
        image = Image()
        archive = image.build()
        calls = []

        class Done:
            def __init__(self, code, stdout=b''):
                self.returncode, self.stdout = code, stdout

        class Proc:
            def __init__(self, code):
                self.stdout, self.code, self.returncode = io.BytesIO(archive), code, None

            def wait(self, timeout=None):
                self.returncode = self.code
                return self.code

            def poll(self):
                return self.returncode

            def kill(self):
                self.returncode = -9

        class Runner:
            PIPE, DEVNULL = object(), object()

            def __init__(self, save_code, inspect_code=0):
                self.save_code, self.inspect_code = save_code, inspect_code

            def run(self, argv, **kwargs):
                calls.append(list(argv))
                facts = dict(inspect(), image=C.IMAGE_ID)
                return Done(self.inspect_code, json.dumps(facts).encode())

            def Popen(self, argv, **kwargs):
                calls.append(list(argv))
                self.assert_env = kwargs.get('env')
                return Proc(self.save_code)

        original = C.IMAGE_ID
        try:
            C.IMAGE_ID = image.ids['index']
            ops = FakeOps(approval_record(image_id=C.IMAGE_ID))
            runner = Runner(0)
            result = C.collect(FakeOps.PATH, runner=runner, clock=lambda: NOW, ops=ops)
            self.assertEqual(result['result'], 'PASS', C.render(result))
            self.assertEqual(result['approval_nonce'], 'ab' * 16)
            self.assertIs(json.loads(C.render(result))['startup_authorized'], False)
            self.assertEqual(calls[0][:5], C.INSPECT_ARGV[:5])
            self.assertEqual(calls[1][:-1], C.SAVE_ARGV[:-1])
            self.assertEqual(runner.assert_env, {'PATH': '/usr/bin:/bin', 'LANG': 'C.UTF-8'})
            failed = C.collect(FakeOps.PATH, runner=Runner(1), clock=lambda: NOW, ops=ops)
            self.assertEqual((failed['stop_stage'], failed['approval_nonce']), ('docker_failed', 'ab' * 16))
            self.assertEqual(C.collect(FakeOps.PATH, runner=Runner(0, 1), clock=lambda: NOW, ops=ops)['stop_stage'],
                             'docker_failed')
            expired = C.collect(FakeOps.PATH, runner=Refuse(), clock=lambda: NOW + 601, ops=ops)
            self.assertEqual(expired['stop_stage'], 'approval_expired')
        finally:
            C.IMAGE_ID = original

    def test_static_boundaries(self):
        source = COLLECTOR.read_text()
        for argv in (C.SAVE_ARGV, C.INSPECT_ARGV):
            words = ' '.join(argv[:6])
            for forbidden in (' exec', ' cp', ' export', ' run', ' create', ' start', ' logs', '--privileged'):
                self.assertNotIn(forbidden, words)
        self.assertEqual(C.SAVE_ARGV[3:7], ['image', 'save', '--platform', 'linux/amd64'])
        self.assertEqual(C.INSPECT_ARGV[3:5], ['container', 'inspect'])
        template = C.INSPECT_ARGV[6]
        self.assertNotIn('.Config.Env}}', template.replace('range .Config.Env}}', ''))
        self.assertEqual(template.count('{{json'), 8)
        self.assertNotRegex(template, r'\{\{json \.\}\}|\{\{\.\}\}|\{\{print')
        for module in ('socket', 'urllib', 'http.client', 'requests', 'tempfile', 'shutil'):
            self.assertNotIn('import ' + module, source)
        self.assertNotIn('os.environ', source)
        self.assertNotIn('getenv', source)
        self.assertIsNone(re.search(r'(?<![\w.])open\(', source), 'no direct file open')
        self.assertIsNone(re.search(r'os\.(write|rename|replace|unlink|remove|mkdir|chmod|link|symlink)\b|O_WRONLY|O_RDWR|O_CREAT', source),
                          'the collector never writes, consumes or alters files')
        calls = re.findall(r'runner\.(run|Popen)\(([A-Z_]+)', source)
        self.assertEqual(sorted(calls), [('Popen', 'SAVE_ARGV'), ('run', 'INSPECT_ARGV')])
        self.assertNotRegex(source, r'subprocess\.(run|Popen|call|check_output)\(')
        self.assertIn('NOT single-use', source)


if __name__ == '__main__':
    unittest.main(verbosity=1)
