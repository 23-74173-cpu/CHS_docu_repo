# Phase 8.9 — pre-startup procedures (prepared, NOT executed, NOT an approval)

> **SUPERSEDED — NOT VERIFIED (owner decision, 11 November 2026).** The Option B startup
> approach these procedures served is no longer the active Phase 8.9 path. It was replaced
> by the fresh disposable 3316 environment (see `docs/QA_UNIFIED_ENVIRONMENT.md` and the
> decision entry at the top of `docs/uim-remaining-work-progress.md`). None of the checks
> below was completed or passed. The §4 collector is preserved but inactive; its last
> (same-agent) review returned CHANGES REQUIRED. This document is kept as history only. It
> is not authority to run these procedures or to start the Option B container.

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

## 4. Effective-configuration collector — corrected after review, NOT re-reviewed, NOT approved, NOT run

- Implementation: `scripts/qa/effective-config-collector.py`
  (SHA-256 `753e1a47a815f44850a6daee84fe26d73af808bc4d95804d2a4d98bcb8772f86` at writing; the
  reviewed `5875d808…f620` revision returned CHANGES REQUIRED). Synthetic tests:
  `tests/Unit/effective_config_collector_test.py`
  (`python3 -I -B tests/Unit/effective_config_collector_test.py`). Output schema `uim-effective-config/2`.
- **A collector PASS is not startup authorization.** Every result carries
  `startup_authorized: false` and the fixed `companion_checks_required` list
  (`administrator_volume_marker`, `bind_source_comparison`, `volume_home_my_cnf_absent`,
  `volume_mysqld_auto_cnf_absent`, `owner_startup_authorization`); the formatter rejects any
  other value. The volume-side checks (`$DATADIR/mysqld-auto.cnf`, `.my.cnf` in a mysql home
  inside the datadir) and Sections 1–3 stay required after a PASS.
- **Disabled by default; approval record (owner-controlled, separately reviewable).** There is no
  approval flag in the source. `main()` accepts only `--approval <path>`; anything else is
  `STOP not_approved` and starts no process. Before any process, `load_approval` requires: an
  absolute path outside the checkout; a parent directory owned by the invoking user and not
  group/world-writable, opened with `O_NOFOLLOW`; the record opened with `O_NOFOLLOW|O_NONBLOCK`,
  a regular file owned by the user, mode exactly `0600`, one link, ≤ 4 KiB; JSON with exactly
  `schema` (`uim-collector-approval/1`), `collector_sha256` (must equal the collector file's
  digest, re-read at run time), `container_id`, `image_id` (both the pinned constants),
  `entrypoint_sha256` (reviewer-supplied upstream entrypoint digest), `nonce` (32 hex, echoed as
  `approval_nonce`) and integer `expires_at` with `now < expires_at ≤ now + 3600`; duplicate keys
  refused. **Expiry is the only built-in bound: the record is NOT single-use.** The collector never
  writes, renames or deletes it; the owner deletes it after the run and records the nonce, and a
  copy could be replayed until expiry. No live record has been created.
- **Command line (H1, L1).** The container `Cmd` must be `mysqld` followed only by exact
  allowlisted long options (`COMMAND_OPTIONS_ALLOWED`, `_` ≡ `-`): value options as `--name=value`,
  flags (`skip-name-resolve`, `skip-host-cache`) bare. Abbreviations, `loose-`/`skip-`/`maximum-`
  forms, any single-dash or positional argument and every defaults/datadir/init-file/
  grant-tables/persisted-globals option are `STOP command_override`. **The reviewer must confirm
  the allowlist against the real container's `Cmd`;** anything outside it STOPs.
- **Option files (H2).** In `[mysqld*]`/`[server*]` groups, keys must be `[a-z0-9-]` after
  case/underscore folding; a key that is a strict prefix of a protected option (init-file,
  datadir, user, skip-grant-tables/grant-tables, persisted-globals-load, skip-networking,
  defaults options) is `STOP ambiguous_option`; defaults options inside a file are
  `startup_directive`. Only `!include ` / `!includedir ` with one space are recognized; tab, case
  or other `!` variants are `option_syntax`; include targets must be clean paths under `/etc/`.
- **PATH (H3/H4).** Image config and container env must each carry exactly
  `PATH=/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin` (`REVIEWED_PATH`, an assumed
  upstream value the reviewer confirms; the container side is a boolean computed inside the inspect
  template), otherwise `path_unestablished`. `docker-entrypoint.sh`, `gosu` and `mysqld` must each
  resolve to exactly one real, executable regular file across all PATH directories (aliases to the
  same file are fine; shadows, wrappers, divergent aliases, directories or unresolved hardlinks are
  `path_resolution`), and the entrypoint must be the hashed `/usr/local/bin/docker-entrypoint.sh`.
- **Layer reconstruction (H5).** Any entry, whiteout or opaque marker beneath a symlink or
  non-directory present at that point (lower layer or earlier in the same layer) is
  `STOP symlink_ancestor`; a non-directory replacing an explicit or implicit directory removes its
  descendants; a same-layer whiteout at or above a same-layer entry is `whiteout_conflict`; a
  hardlink to a later member is `hardlink`. Gzip layers are read member by member: complete
  members are accepted, trailing garbage, zero padding and truncation are `layer_format`; tar or
  name-encoding errors are `layer_format` / `archive_format`.
- **SYSCONFDIR (M2)** is not guessed: any `my.cnf`, `.my.cnf` or `mysqld-auto.cnf` anywhere in the
  image other than `/etc/my.cnf` is `unexpected_option_file`, on top of the explicit
  `/etc/mysql/my.cnf`, `/usr/etc/my.cnf`, `/usr/local/etc/my.cnf`, `/usr/local/mysql/etc/my.cnf`,
  `/opt/mysql/etc/my.cnf`, `/root/.my.cnf` checks. A SYSCONFDIR file supplied only by a runtime
  mount is outside the image and is covered by the bind-source comparison, not by the collector.
- **HOME (M5).** Instead of assuming gosu's HOME behaviour, the collector requires no `HOME` key in
  image or container env and an empty user in both (`home_env`, `runtime_user`). HOME is then
  `/root` before gosu and `/root` or the passwd home afterwards; `/root/.my.cnf` and an image-side
  home are covered by the scan, a home inside the datadir by `volume_home_my_cnf_absent`.
- **Inspect template (M4) remains UNVERIFIED** for the installed Docker CLI (`split`, variable
  reassignment, `and`/`not`). Facts must match an exact key/type schema (`inspect_schema`); a
  failing or malformed template is `docker_failed` / `inspect_schema`, never a PASS.
- **Output (L2, L3).** Option-file and include paths must match `/etc/…` patterns; the mysql home
  a short clean path; counts are range-checked integers (booleans rejected); all regexes anchor
  with `\Z`; STOP stages come from the fixed `STAGES` set only.
- Verification at writing (offline, synthetic only): 43 test methods OK; all 13 reproduced review
  counterexamples (7 H1, 3 H2, H3, H4, H5) were PASS on the reviewed revision and are now STOP
  with the categories above; in-memory mutation check 46/46 new and 11/11 earlier safeguards
  detected. This is self-verification by the implementer, not an independent review.
- The post-start `@@datadir`/`@@init_file`/`variables_info` confirmation is a proposal for the
  Stage 2 settings query only; it is not implemented here and requires a separately authorized start.
