# Phase 8.9 — pre-startup procedures (prepared, NOT executed, NOT an approval)

Target: Option B container `264d81d10e5243c62ca74e4167389039e126dfde24fd95b069fb9f1205a613cd`
(`uim-mysql-local-b4d-20261106`), volume `uim-mysql-local-b4d-20261106-data`, image
`mysql:8.0.45`. Both procedures are read-only: no container start, no helper container,
no volume mount, no file contents, no secrets, no database connection. They emit only
stage-labelled JSON booleans/metadata. Record results by pasting the JSON lines; never
paste paths, raw stderr, environment or file contents.

Status reminder: Phase 8.9 incomplete; startup NOT authorized; Phase 8.10 pending.

## 1. Administrator volume-marker check (supersedes the 6 November candidate script)

**Who:** the authorized host administrator (the volume root is root-owned; uid 1000 gets
EACCES). **When:** with the container `exited`, and again immediately before any separately
approved start (checks are not atomic against a concurrent privileged actor).

What it adds over the 6 November script: volume-root metadata (not just the marker), an
expected-owner check, and metadata-only corroboration that system tablespace files exist.
It still opens no file, lists no directory and follows no symlink.

```bash
sudo /usr/bin/python3 -I -B - <<'PY'
import json, os, stat, subprocess
C = '264d81d10e5243c62ca74e4167389039e126dfde24fd95b069fb9f1205a613cd'
V = 'uim-mysql-local-b4d-20261106-data'
ROOT = '/var/lib/docker/volumes/' + V + '/_data'
OWNER = (999, 999)   # official mysql image's mysql user/group; any other value is STOP
D = ['/usr/bin/timeout', '10s', '/usr/bin/docker', '--host', 'unix:///var/run/docker.sock']
def out(**k): print(json.dumps(k))
def inspect(label, args):
    try:
        p = subprocess.run(D + args, capture_output=True, text=True, timeout=11, env={'PATH': '/usr/bin:/bin', 'LANG': 'C.UTF-8'})
    except (OSError, subprocess.TimeoutExpired) as e:
        out(check=label, result='ERROR', error_type=type(e).__name__); raise SystemExit(2)
    if p.returncode:
        out(check=label, result='ERROR', exit=p.returncode); raise SystemExit(2)
    try: return json.loads(p.stdout)
    except ValueError: out(check=label, result='ERROR', error='invalid JSON'); raise SystemExit(2)
c = inspect('container', ['container', 'inspect', '--format',
    '{"id":{{json .Id}},"name":{{json .Name}},"running":{{json .State.Running}},"status":{{json .State.Status}},"labels":{{json .Config.Labels}},"mounts":{{json .Mounts}}}', C])
v = inspect('volume', ['volume', 'inspect', '--format',
    '{"name":{{json .Name}},"driver":{{json .Driver}},"created":{{json .CreatedAt}},"labels":{{json .Labels}},"mountpoint":{{json .Mountpoint}}}', V])
users = subprocess.run(D + ['ps', '-aq', '--no-trunc', '--filter', 'volume=' + V], capture_output=True, text=True, timeout=11).stdout.split()
mounts = c.get('mounts') or []
data = [m for m in mounts if m.get('Destination') == '/var/lib/mysql']
identity = (c.get('id') == C and c.get('name') == '/uim-mysql-local-b4d-20261106'
    and c.get('running') is False and c.get('status') == 'exited'
    and (c.get('labels') or {}).get('chs-uim.local-qa') == 'option-b-20261106'
    and v.get('name') == V and v.get('driver') == 'local' and v.get('created') == '2026-11-06T10:23:57+08:00'
    and (v.get('labels') or {}).get('chs-uim.local-qa') == 'option-b-20261106' and v.get('mountpoint') == ROOT
    and len(mounts) == 2 and len(data) == 1 and data[0].get('Type') == 'volume'
    and data[0].get('Name') == V and data[0].get('Source') == ROOT and users == [C])
out(check='target_identity', result='PASS' if identity else 'FAIL', stopped=c.get('running') is False, sole_volume_user=users == [C])
if not identity: raise SystemExit(2)
def meta(label, path, want):
    try: st = os.lstat(path)
    except OSError as e:
        out(check=label, result='ABSENT_OR_DENIED', errno=e.errno); return None
    kind = 'symlink' if stat.S_ISLNK(st.st_mode) else 'directory' if stat.S_ISDIR(st.st_mode) else 'file' if stat.S_ISREG(st.st_mode) else 'other'
    ok = kind == want and (st.st_uid, st.st_gid) == OWNER and os.path.realpath(path) == path
    out(check=label, result='PASS' if ok else 'FAIL', type=kind, uid=st.st_uid, gid=st.st_gid, mode=oct(stat.S_IMODE(st.st_mode)), contained=os.path.realpath(path) == path)
    return ok
results = [meta('volume_root', ROOT, 'directory'), meta('init_marker', ROOT + '/mysql', 'directory'),
           meta('system_tablespace_ibdata1', ROOT + '/ibdata1', 'file'), meta('dictionary_mysql_ibd', ROOT + '/mysql.ibd', 'file')]
overall = all(r is True for r in results)
out(check='overall', result='PASS' if overall else 'STOP')
raise SystemExit(0 if overall else 2)
PY
```

**Record:** the six JSON lines, the UTC time, and the operator's role. **PASS requires** every
line `PASS`: exact stopped target, sole volume user, a real (non-symlink) root and `mysql`
marker directory contained in the expected volume, `ibdata1`/`mysql.ibd` regular files, all
owned 999:999. **Any** `FAIL`, `ABSENT_OR_DENIED`, `ERROR` or owner mismatch is STOP: do not
retry, repair, chown, or start. A PASS shows initialization-shaped metadata only; it is **not**
an integrity check and does not prove the data is consistent.

## 2. Bind-source comparison (diagnosable replacement; owner-run)

The 7 November STOP came from an uncommitted command that mapped every failure to one
message, so its cause is undetermined. This replacement reports each predicate as its own
stage. It does not require `running`: the configured source is inspectable while the
container is stopped, so it can run **before** any start (mode `pre-start`) and be rerun
after an approved start (mode `post-start`, which additionally requires `running`).

```bash
UIM_BIND_MODE=pre-start /usr/bin/python3 -I -B - <<'PY'
import getpass, json, os, stat, subprocess, sys
C = '264d81d10e5243c62ca74e4167389039e126dfde24fd95b069fb9f1205a613cd'
V = 'uim-mysql-local-b4d-20261106-data'
SECRET_DEST = '/run/secrets/mysql_root_password'
MODE = os.environ.get('UIM_BIND_MODE')
def out(**k): print(json.dumps(k))
if MODE not in ('pre-start', 'post-start'):
    out(stage='mode', result='FAIL'); raise SystemExit(2)
if not sys.stdin.isatty():
    out(stage='tty', result='FAIL', note='run interactively; heredoc stdin is not a TTY, use: python3 -I -B /path/to/this.py'); raise SystemExit(2)
expected = getpass.getpass('Approved expected secret source path (hidden): ')
out(stage='input', result='PASS' if expected.startswith('/') and '\n' not in expected else 'FAIL')
if not expected.startswith('/'): raise SystemExit(2)
try:
    p = subprocess.run(['/usr/bin/timeout', '10s', '/usr/bin/docker', '--host', 'unix:///var/run/docker.sock', 'container', 'inspect',
        '--format', '{"id":{{json .Id}},"running":{{json .State.Running}},"mounts":{{json .Mounts}}}', C],
        capture_output=True, text=True, timeout=11, env={'PATH': '/usr/bin:/bin', 'LANG': 'C.UTF-8'})
    c = json.loads(p.stdout) if p.returncode == 0 else None
except (OSError, subprocess.TimeoutExpired, ValueError):
    c = None
out(stage='docker_inspect', result='PASS' if c else 'FAIL')
if not c: raise SystemExit(2)
mounts = c.get('mounts') or []
secret = [m for m in mounts if m.get('Destination') == SECRET_DEST]
data = [m for m in mounts if m.get('Destination') == '/var/lib/mysql']
checks = {
    'container_id': c.get('id') == C,
    'state': (c.get('running') is True) if MODE == 'post-start' else (c.get('running') in (True, False)),
    'mount_count_2': len(mounts) == 2,
    'data_volume': len(data) == 1 and data[0].get('Type') == 'volume' and data[0].get('Name') == V,
    'secret_bind_readonly': len(secret) == 1 and secret[0].get('Type') == 'bind' and secret[0].get('RW') is False,
    'source_equals_expected': len(secret) == 1 and secret[0].get('Source') == expected,
}
try:
    st = os.lstat(expected)
    checks['host_file_regular_not_symlink'] = stat.S_ISREG(st.st_mode)
    checks['host_file_mode_0600_owner_self'] = stat.S_IMODE(st.st_mode) == 0o600 and st.st_uid == os.getuid() and st.st_nlink == 1
except OSError:
    checks['host_file_regular_not_symlink'] = checks['host_file_mode_0600_owner_self'] = False
for name, ok in checks.items():
    out(stage=name, result='PASS' if ok else 'FAIL')
del expected
out(stage='overall', mode=MODE, running=c.get('running'), result='PASS' if all(checks.values()) else 'STOP')
raise SystemExit(0 if all(checks.values()) else 2)
PY
```

Because `getpass` needs a real TTY, save the script body to a private file outside the
checkout (for example under the existing private QA directory) and run it as
`UIM_BIND_MODE=pre-start /usr/bin/python3 -I -B <file>`; the heredoc form above will report
`tty FAIL` by design. **Record:** the stage JSON lines and UTC time only. The path is entered
hidden, compared in memory and never printed; the file itself is only `lstat`ed, never read.
Any `FAIL` names the failing predicate — record it and STOP; do not rerun the old opaque
command, repair, or infer the expected path from inspection.

## 3. Still required before a start can be requested

1. Owner decision: approve the reviewed allowlist-only effective-configuration collector
   (the `docker cp` observations of 11 November are preliminary), or formally accept them.
2. Section 1 result: all PASS.
3. Section 2 result in `pre-start` mode: all PASS.
4. Then, and only then, a separate request to start the exact container ID with the bounded
   readiness wait and the single identity/settings query already specified in
   `docs/phase8-option-b-local-qa.md`, followed by Section 2 in `post-start` mode.

A start **will write** the volume even when it is initialized (InnoDB redo/undo and
temporary tablespaces, possible crash recovery, server-state files such as `auto.cnf` if
missing, and upgrade steps if the data-directory version differs). It is not reversible and
is not a read-only verification.
