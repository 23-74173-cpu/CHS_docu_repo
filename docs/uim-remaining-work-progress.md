# UIM remaining-work consolidated progress

Updated: 6 November 2026. Authority: `../UIM_OPENCODE_COMPLETE_REMAINING_WORK_MASTER.md`, read in full (484 lines, including Appendix A). This report is not an execution approval.

## Current checkpoint

**Stage N — transport source amendment and independent source review complete; live acceptance still BLOCKED.** Corrected relay feasibility was previously verified and its service terminated. This source-only continuation adds the exact supervised-relay guard and offline negative coverage; independent re-review is READY within scope. No relay, Docker or database operation was performed in this continuation. A separate runtime approval remains necessary. Preserve prior SQL/probe evidence; no implied Stage 3 authority.

Repository: branch `main`, HEAD `cdb461e` (`feat(landing): add standalone council website concepts`). Extensive pre-existing tracked/untracked work is preserved. Historical handoff branch/revision and stopped-container statements are not current evidence.

## Dependency checklist

| Stage | Status | Evidence / next gate |
|---|---|---|
| Runbook and agent instructions | PASS | Entire master and Appendix A read; root AGENTS and current QA/handoff references inspected. |
| Prior Stage 2 SQL settings | PASS (prior approved observation) | One corrected local-socket SELECT passed on MySQL 8.0.45; UUID `11189543-d98b-11f1-97a2-7615e3afc9c6`; six SQL modes, UTC, InnoDB and security settings matched. No new SELECT. |
| N: guards/options/proposal | PASS (source scope) | Exact transport amendment implemented; 27 Python / 4 Node / 43 pure PHP checks pass; independent re-review READY. Historical experiment failure preserved. |
| N: live reachability/isolation | PARTIAL | Earlier corrected feasibility PASS. Source is not live acceptance; no service activated here. New fixed-service/runtime/target approval packet below. |
| DB: schema/accounts/grants | NOT STARTED | Depends on N; exact SQL/preflight and separate approval required. |
| DB: 52-migration baseline | NOT STARTED | Source plan exists; reconcile manifest and obtain separate execution approval. |
| DB: audit ledger | NOT STARTED | Separate migration/grants/acceptance approval; no inferred append-only runtime enforcement. |
| D: 27 methods / 51 cases | PARTIAL | Source-only finite case plan exists; bootstrap/provisioning/review and runtime results pending. Both preboot refusals remain. |
| U: synthetic role/portal acceptance | NOT STARTED | Separate isolated app/storage/population and serving/browser-write approvals needed. |
| A: independent master audit | NOT STARTED | After prerequisite stages; read-only A–K plus 12/20/20 matrices; stop at report before remediation. |
| R: approved remediation | BLOCKED | Requires audit report and distinct owner approval. |
| F: readiness handoff/sign-off | BLOCKED | Runtime evidence, independent audit, closure and owner acceptance pending; no deployment authority. |

## Source findings so far

- `scripts/qa/local-qa.py:20–29,63–78,152–192`: fixed loopback 3315/schema/user; sole internal network and DB container; exact Docker runtime publication required. A host relay alone is rejected by the unchanged runner. No silent metadata substitution is permissible.
- `scripts/qa/local-qa-database.php:36–52,64–101,143–181`: TCP loopback 3315, exact schema/UUID/version and `uim_local_b4d@172.30.90.1`; exactly USAGE plus ten schema-scoped privileges. No socket/URL transport option or wildcard account fallback.
- `scripts/qa/local-qa-batch-d.php:24–55,73–104`: finite `_c01`–`_c51` data-only plan, inherited TCP tuple and unconditional application refusal. Per-case schemas are not yet accepted by the runner/grants.
- `tests/TestCase.php:32–39,68–101,103–127,135–151`: approved-port/disposable-schema checks require uncached testing MySQL at literal `127.0.0.1`; URL/socket overrides refuse. Normal boot also provisions folders. Direct Feature invocation is not a transport experiment or safe fallback.
- Graph query ran against the existing explicit graph path without regeneration. Its broad/truncated result did not establish the QA-script contracts; direct source inspection is authoritative here.
- `docs/phase8-option-b-local-qa.md` still describes pre-startup status. Preserve its historical procedures; this consolidated report carries current-stage evidence instead of multiplying status documents.

## Changes and verification log

- This execution has created only this report; no product, test, runner, migration or security guard edits.
- Read-only discovery: `git status --short --untracked-files=normal`, `git log -1 --format='%h %s'`, `git branch --show-current` (all exit 0); explicit graph query (exit 0, truncated results); targeted file/contract reads.
- Prior observed networking: exact running container, requested loopback mapping but null runtime ports, no host 3315 listener, internal-only bridge without runtime gateway. Fresh scoped observation and option comparison follow below.
- `/usr/bin/python3 -I -B tests/Unit/local_qa_test.py`: **13 tests PASS**, exit 0. Expected refusal messages are negative-test output; no live runner operation occurs.
- `node --test tests/browser/local-qa-source.test.mjs`: **3 tests PASS**, exit 0. Text-only checks preserve strict-launcher separation, baseline guards and both Batch D refusals. No Feature discovery/app boot.
- Text-only recount: 27 Batch D test methods and original unconditional preboot refusal present. The source plan still specifies 51 cases; no runtime discovery/execution. Manifest contains 52 source entries; content/hash reconciliation remains a Stage DB preflight, not established by the count.
- Final report validation: whitespace PASS, four proposed Bash blocks pass `bash -n`, embedded probe passes Python AST parsing, manifest entry count 52 confirmed (exit 0). These are syntax/static checks only; none of the proposed relay/probe commands ran.

## Fresh Stage N configuration observations

Read-only observation on 6 November 2026; all listed Docker/host inspection commands exited 0. No credential content, TCP connection, SQL, startup/restart or networking change.

| Check | Observed |
|---|---|
| Local Docker daemon | `unix:///var/run/docker.sock`; ID `e56c273e-6898-425b-94c9-b6493afa0c67`; Engine 29.9.1; iptables backend; userland proxy enabled |
| Exact running container | `264d81d10e5243c62ca74e4167389039e126dfde24fd95b069fb9f1205a613cd`; approved name/label/image index; restart count 0 |
| Sole internal network | `a4498be70c367c1dcd09f607d2721d63d45b246ff7044c56329525c1139ab4cf`; bridge; Internal=true; IPv6=false; no driver options; only approved DB container |
| IP/runtime gateway | `172.30.90.2/28`; runtime Gateway empty. IPAM bridge address `.1` is not a container default route. |
| Requested/runtime ports | HostConfig requests only `127.0.0.1:3315 -> 3306`; runtime `3306/tcp` and `33060/tcp` both null |
| Actual host listener | `ss -H -ltnp 'sport = :3315'`: empty |
| Host route | `172.30.90.2` via `br-a4498be70c36`, source `172.30.90.1`; bridge UP with `.1/28` |
| Storage/resources | Exact sole-use local named volume, creation `2026-11-06T10:23:57+08:00`, approved label; two expected mounts, root secret read-only; 768 MiB memory/swap total, 1 CPU, 256 PIDs, restart=no, not privileged, exact server flags |
| Relay prerequisites | UID 1000; installed socat 1.8.1.3; help documents TCP4, bind/range/fork/max-children/connect-timeout; user systemd manager running; proposed unit LoadState=not-found |

Root cause is the internal-only/default-gateway publication limitation, consistent with the earlier approved diagnostic and [Moby maintainer explanation](https://github.com/moby/moby/discussions/53256#discussioncomment-19241747). No additional reproduction container was created. Earlier firewall read attempts were permission-denied; **firewall rules and actual relay reachability remain NOT VERIFIED**. A host route alone is not proof of reachability. No sudo/capability escalation is proposed.

### Four transport options

| Option | Compatibility and risks | Disposition |
|---|---|---|
| A. UID-1000 host loopback TCP relay | Preserves PHP endpoint, schema/user and upstream source `.1` intent; no Docker change/default route/new network. Current native-publication assertion still refuses. Requires separately reviewed explicit relay contract and listener/process/upstream identity checks. Any local process could attempt MySQL authentication; existing localhost trust/credential restrictions still matter. | **Selected for a 120-second, non-authenticating feasibility experiment only.** |
| B. Additional gateway-capable Docker network | Could enable native publication, but expands egress, network membership and possibly source host; violates current sole-network checks. Existing internal-network identity cannot simply be redefined as non-internal. | Reject for this bounded proposal; greater isolation change, no automatic network connect/restart. |
| C. Separate internal runner/app container | No host DB port needed, but new reviewed PHP/browser image, mounts/storage/keys, network member and different TCP/grant identities; existing host harness and sole-container guard need changes. | Possible later architecture, not the minimum change; no image/dependency/container provision now. |
| D. Unix socket / docker exec | Root socket already verified server settings but is not an approved application transport. Tests explicitly reject sockets; mounting/exporting a socket or running app tooling inside the DB image expands access and changes identity/runtime assumptions. | Not a shortcut for Feature/portal acceptance; keep only separately approved bootstrap use. |

### Guard-contract disposition — no source changes yet

Old invariant: exact native `NetworkSettings.Ports` mapping plus sole internal DB network. Docker does not realize this combination here. A successful relay probe does **not** satisfy that invariant.

Proposed future invariant, only after explicit architectural disposition and source review: require the native mappings to remain exactly unbound (and HostConfig to retain the exact original request), plus independently verify a specific UID-1000 supervised unit/executable/arguments, sole IPv4 loopback listener, exact upstream IP/source binding, unchanged DB/container/network/volume/limits, and later authenticated UUID/schema/user/grants under the shared lock. No `native OR anything-listening` fallback; no env flag to select arbitrary transport. Preserve fixed loopback 3315 and all PHP target/grant/TTY/source/lock checks. Guard adoption needs negative tests for wrong host/port/schema/user/network/container/unit/owner/executable/upstream, extra listeners, shared resources, expired/stopped relay and native-publication drift. Do not launch the runner with patched/mock metadata or bypass it for the experiment.

## Exact next approval packet: Stage N relay feasibility only

**Historical approved packet — one launch executed, then stopped; no greeting probe executed.** The owner separately approved this exact experiment. That permission does not authorize a relaunch, permanent transport or a schema stage. The commands below preserve the reviewed proposal; actual results and the next boundary are recorded at the end.

Targets:

- Existing exact DB container/network IDs above, unchanged; upstream `172.30.90.2:3306`, explicit source `172.30.90.1`.
- New transient user unit `uim-option-b-3315-probe.service`, UID 1000, bound only to `127.0.0.1:3315`, maximum lifetime 120 seconds. No enablement/autostart/restart, credentials, root privileges, persistent unit file, Docker proxy/container or external endpoint.

### Preflight (read-only, immediately before launch)

Recheck exact daemon, container/image/running state, all mounts/limits/flags, sole labelled internal network/IP, exclusive volume identity, empty listener state, route source `.1`, UID and absent unit. Reject collisions/drift; do not replace an existing unit/process or reuse another endpoint. Representative bounded commands (the complete resource comparison above remains mandatory):

```bash
/usr/bin/id -u
/usr/bin/docker --host unix:///var/run/docker.sock container inspect --format '{{.Id}} {{.State.Running}} {{json .HostConfig.PortBindings}} {{json .NetworkSettings.Ports}} {{json .NetworkSettings.Networks}}' 264d81d10e5243c62ca74e4167389039e126dfde24fd95b069fb9f1205a613cd
/usr/bin/docker --host unix:///var/run/docker.sock network inspect --format '{{.Id}} {{.Internal}} {{json .Containers}} {{json .IPAM.Config}}' a4498be70c367c1dcd09f607d2721d63d45b246ff7044c56329525c1139ab4cf
/usr/bin/ss -H -ltnp 'sport = :3315'
/usr/bin/ip -j -4 route get 172.30.90.2
/usr/bin/env -i PATH=/usr/bin:/bin XDG_RUNTIME_DIR=/run/user/1000 /usr/bin/systemctl --user show uim-option-b-3315-probe.service --property=LoadState --value
```

### One proposed launch

```bash
/usr/bin/env -i PATH=/usr/bin:/bin XDG_RUNTIME_DIR=/run/user/1000 \
  /usr/bin/systemd-run --user --unit=uim-option-b-3315-probe.service \
  --property=Type=exec --property=RuntimeMaxSec=120s \
  --property=Restart=no --property=KillMode=control-group \
  --property=TimeoutStopSec=5s --property=NoNewPrivileges=yes \
  --property=UMask=0077 --property=TasksMax=8 \
  --property=StandardInput=null --property=StandardOutput=null \
  --property=StandardError=null \
  /usr/bin/env -i PATH=/usr/bin:/bin LANG=C.UTF-8 \
  /usr/bin/socat -T 10 \
  TCP4-LISTEN:3315,bind=127.0.0.1,range=127.0.0.1/32,reuseaddr,fork,max-children=2 \
  TCP4:172.30.90.2:3306,bind=172.30.90.1,connect-timeout=3
```

No payload logging flags (`-v`, `-x`, `-r`, `-R`) or shell subprocess addresses. Unit definition/property checks and launch return code are recorded below; complete listener/process acceptance did not finish. If any property is unsupported, fail closed without stripping it or relaunching. Unit error state may be inspected via exit-code properties; no raw application/startup logs.

### Acceptance checks included in the requested experiment

1. Within 10 seconds require the exact new unit active, UID 1000, expected ExecStart, cgroup/main process and lifecycle properties. Use only selected `systemctl --user show` properties and `ss`; do not print process environments. Verify exactly one IPv4 127.0.0.1:3315 listener, no wildcard/IPv6/other-interface 3315 listener. No inference from the command text alone.
2. Make exactly one AF_INET TCP connection to loopback 3315, timeout 3 seconds per I/O and 15-second outer bound. Read at most a 4-byte header plus 4096-byte initial packet; require protocol 10 and version `8.0.45`. Print only a boolean/version, never the packet (it contains an authentication challenge). Send **no bytes**, no username/password/auth response, no SQL; close afterwards. This verifies transport/greeting, not authenticated UUID or application grants. Briefly hold the connection for a concurrent `ss` check of the relay upstream source `.1` and destination `.2:3306`.
3. Recompare exact Docker/network/volume/resource metadata; native Ports must remain null, no new network/default gateway/DNS configuration. Read-only routing metadata may be inspected; do not probe external destinations or claim a complete egress/firewall penetration test.
4. Terminate only this newly created, identity-verified unit (or let its 120-second lifetime expire); verify no listener and no relay descendants. Never stop an unrelated pre-existing unit. Explicit cleanup command, after ownership/ExecStart verification:

```bash
/usr/bin/env -i PATH=/usr/bin:/bin XDG_RUNTIME_DIR=/run/user/1000 \
  /usr/bin/systemctl --user stop uim-option-b-3315-probe.service
```

Exact proposed read-only observation and one-connection probe commands, **not run** (the probe is allowed only after all preflight/unit/listener checks pass):

```bash
/usr/bin/env -i PATH=/usr/bin:/bin XDG_RUNTIME_DIR=/run/user/1000 \
  /usr/bin/systemctl --user show uim-option-b-3315-probe.service \
  --property=ActiveState,SubState,MainPID,ControlGroup,ExecStart,Restart,RuntimeMaxUSec,KillMode,TimeoutStopUSec,NoNewPrivileges,TasksMax,ExecMainCode,ExecMainStatus
/usr/bin/ss -H -ltnp 'sport = :3315'
/usr/bin/timeout 15s /usr/bin/python3 -I -B - <<'PY'
import json
import socket
import subprocess

def receive(connection, size):
    data = bytearray()
    while len(data) < size:
        chunk = connection.recv(size - len(data))
        if not chunk:
            raise RuntimeError('Incomplete greeting')
        data.extend(chunk)
    return bytes(data)

try:
    with socket.socket(socket.AF_INET, socket.SOCK_STREAM) as connection:
        connection.settimeout(3)
        connection.connect(('127.0.0.1', 3315))  # Exactly one connect; sends no data.
        header = receive(connection, 4)
        length = int.from_bytes(header[:3], 'little')
        if header[3] != 0 or not 6 <= length <= 4096:
            raise RuntimeError('Unexpected greeting header')
        packet = receive(connection, length)
        end = packet.find(b'\0', 1)
        if packet[0] != 10 or end == -1 or packet[1:end] != b'8.0.45':
            raise RuntimeError('Unexpected protocol/version')
        result = subprocess.run(
            ['/usr/bin/ss', '-H', '-tnp', 'dst', '172.30.90.2', 'dport', '=', ':3306'],
            capture_output=True, text=True, timeout=3,
            env={'PATH': '/usr/bin:/bin', 'LANG': 'C.UTF-8'}, check=True)
        lines = result.stdout.splitlines()
        if len(lines) != 1 or '172.30.90.1:' not in lines[0] or '172.30.90.2:3306' not in lines[0]:
            raise RuntimeError('Upstream endpoint observation mismatch')
        print(json.dumps({'transport_greeting': 'PASS', 'protocol': 10,
                          'version': '8.0.45', 'upstream_socket': lines[0],
                          'authentication_or_sql': False}))
except (OSError, RuntimeError, subprocess.SubprocessError) as error:
    print(json.dumps({'transport_greeting': 'FAIL', 'error_type': type(error).__name__,
                      'raw_packet_disclosed': False, 'automatic_retry': False}))
    raise SystemExit(2)
PY
```

Observe relay process ownership through the unit's systemd cgroup/MainPID and selected `ps -o pid=,uid=,comm= -p <verified-MainPID>` metadata, not `/proc/*/environ`. Recheck listener absence and exact resource comparisons after stopping. Probe header/version does not prove server UUID; authenticated downstream identity remains a separately approved future check.

The service manager's control-group stop covers listener children, with TERM then the configured 5-second kill bound. There is no unit/file/resource deletion, reset-failed, lingering enablement, database rollback or Docker cleanup.

### Expected effects, risks and failure behavior

Opens one host-loopback listener temporarily; the single greeting probe can increment MySQL connection/aborted-connection counters or create a normal server diagnostic entry, but performs no authentication or SQL/schema/account/data mutation. No secret file is consumed. A relay forwards MySQL protocol, not authentication or authorization; same-host access remains a trusted-host limitation. Host firewall may prevent the upstream connection despite the observed route. No firewall changes, sudo, retries, alternative address, recreation or default-network fallback are authorized by this proposal.

On a launch/probe/identity mismatch, stop verification, terminate only the newly created relay if its identity is proven, preserve DB/container/network/volume and report the bounded failure. If unit identity is ambiguous, do not kill a guessed process; report and rely on its configured lifetime where established. Never blindly replay.

Even a successful experiment leaves **Stage 2 PARTIAL** until the explicit relay contract is reviewed, fail-closed source/negative tests are complete, and a separately approved supervised runtime is accepted. Do not use an expired probe listener for Stage DB. Subsequent schema/account/grant initialization, baseline, ledger, Batch D and portal operations each keep their own approval boundaries.

## Approval boundary

Both experiment approvals and the source-only amendment approval have been consumed; **no relay activation, authentication or Stage 3 operation is authorized by this work**. The next proposed approval is the fixed-service/runtime evidence packet below. Full independent master audit and four readiness verdicts remain pending; this report is progress tracking, not that audit.

## Stage N approved experiment — actual result, 6 November 2026

Owner approval: “Stage N: Loopback Relay Feasibility Test Only,” one supervised UID-1000 relay for no more than 120 seconds, at most one greeting, termination of only that new relay, no authentication/SQL or Docker changes.

| Check | Result / actual evidence |
|---|---|
| Immediate preflight | **PASS.** UID 1000; exact root-owned local Docker socket/daemon ID; exact running container/image/labels/flags/limits/mounts; sole approved internal network/IP; sole-use volume/creation timestamp; empty 3315 listener; route source `.1`; proposed unit absent. |
| Relay creation | **PASS for launch command only:** exactly one documented `systemd-run` invocation, exit 0. No property removed or command fallback. |
| Unit definition/lifecycle | Checked expected transient ExecStart, Restart=no, RuntimeMaxSec=120s, KillMode=control-group, stop grace 5s, NoNewPrivileges=yes, TasksMax=8, active/running state. |
| Listener/process acceptance | **FAIL / NOT ACCEPTED.** A listener appeared, but the combined MainPID owner/executable check refused before the listener-address/PID acceptance check and before sanitized PID/address evidence was emitted. Requested bind was `127.0.0.1:3315`; do not describe that configured address as a verified runtime result. Runtime listener UID/address acceptance remains unestablished. |
| Single greeting / upstream | **NOT RUN:** zero probe invocations and zero authentication/SQL. No transport-feasibility PASS. |
| Failure handling | **PASS.** Stopped only the new transient unit after revalidating its exact definition and InvocationID. Stop exit 0; no retry or guessed process kill. |
| Bounded termination | **PASS.** No 3315 listener; unit MainPID=0; service cgroup absent or contains no processes. Entire failed experiment plus final Docker comparison took **0.332 seconds**. |
| Docker isolation after stop | **PASS.** Exact selected container/network/volume snapshot equals preflight, including unchanged running/start/restart state, image/labels, memberships/IP/gateway, native/configured publication, DNS/extra-host settings, mounts, resources and sole volume users. MySQL remains running, restart count 0. |
| Independent post-stop observation | `systemctl --user show`: LoadState=loaded, ActiveState=failed, SubState=failed, MainPID=0; `ss` on 3315 empty; both read commands exit 0. The failed transient unit record was deliberately retained; no reset-failed, deletion or relaunch. |

The experiment's orchestrator exited **2**, not a passing connectivity result. Its reason was `Relay process owner/executable mismatch`; the probe was never reached. No credentials, private data or handshake/authentication challenge were read, printed, hashed or copied. No database DDL/DML, migration, Feature test, browser, application server, Docker mutation, Git publication or deployment occurred. A plain relay listener was briefly opened and then terminated as authorized.

### Confirmed verifier defect and evidence limits

Read-only installed-path metadata after termination shows:

```text
/usr/bin/socat -> socat1
canonical executable: /usr/bin/socat1
canonical owner: UID 0
canonical mode: 0755
```

The ad-hoc verifier compared the resolved `/proc/<MainPID>/exe` path against literal `/usr/bin/socat`. That literal-path assumption is wrong on this installation: the approved launcher path is a symlink. No executable contents or hashes were read. The compound check did not emit its individual UID/executable observations, so do not fabricate that missing per-process evidence or claim the relay's runtime ownership was fully accepted. This is a verifier compatibility defect, **not evidence of MySQL unreachability**, and not proof of connectivity either.

Smallest proposed correction for a separately approved experiment: before launching, pin the installed launcher link and root-owned non-writable canonical `/usr/bin/socat1` identity; compare the running executable's canonical path **and device/inode** against that pinned file, while still requiring runtime UID 1000 and the exact unit/argv/listener/cgroup. Emit each metadata verdict separately before refusal. Do not accept arbitrary basenames/paths or remove executable validation. No application code or QA isolation guard has been changed.

### Proposed permanent QA transport contract — not adopted

Retain literal loopback `127.0.0.1:3315`, upstream `172.30.90.2:3306`, source `172.30.90.1`, exact existing container/network/volume identities and sole internal membership. Use a specifically reviewed UID-1000 user service with a separately approved finite lifetime, no restart/autostart, exact canonical executable/arguments and no payload logging. Require the relay present for the full later approved operation; its disappearance must refuse new runner work. Retain all private-input/TTY/source/grant/shared-lock checks, then independently verify the exact UUID/schema/account/grants through that transport under separate database approval.

Native Docker ports must remain exactly null; a relay is not a native mapping. Replacing the native-publication requirement needs an explicit reviewed transport invariant with independent unit/listener/upstream observations, **not** an OR fallback, forged metadata, environment bypass or generic listening-port check. Broader firewall/egress assurances, actual grant-host behavior, session handling and continued supervised operation remain unverified. The trusted-host limitation includes same-user/root/Docker administrators and other local MySQL clients.

Required fail-closed tests before permanent adoption:

- Approved root-owned launcher symlink resolves to the pinned canonical file; reject wrong UID, canonical target/device/inode, writable/untrusted launcher/target and executable replacement.
- Reject wrong/stale/inactive/expired service, changed InvocationID, executable/argv/upstream/source binding, cgroup or ownership; missing/multiple/foreign listener processes refuse.
- Reject wildcard, IPv6, alternate-address/port or additional 3315 listeners; reject unintended native mappings and network/IP/DNS/gateway drift.
- Preserve wrong host/port/schema/user/UUID/grant rejection, shared volume/network refusal, non-TTY/unsafe private inputs and lock contention behavior; no arbitrary schemas or Batch D arming.
- Exercise isolated offline negatives first; reviewed live observation must still prove the real listener/upstream and exact process identity. Synthetic checks cannot grant runtime acceptance.

### Historical second-experiment approval packet — now executed once

**Do not adopt the permanent contract or advance to Stage 3.** The original probe unit now has a retained failed record, so the original absent-unit preflight cannot simply be replayed. No reset-failed or reuse is authorized.

Request separate approval only for the verifier's canonical-file/UID metadata correction and **one** new 120-second experiment under fresh unit name `uim-option-b-3315-probe-02.service`. All earlier targets, socat arguments, service properties and the one greeting command stay identical; only the transient unit name changes in the preflight/show/launch/stop commands. Require this new name absent before launch, preserve the first unit record, and never reset/reuse either on failure. The proposed launch is exactly:

```bash
/usr/bin/env -i PATH=/usr/bin:/bin XDG_RUNTIME_DIR=/run/user/1000 \
  /usr/bin/systemd-run --user --unit=uim-option-b-3315-probe-02.service \
  --property=Type=exec --property=RuntimeMaxSec=120s \
  --property=Restart=no --property=KillMode=control-group \
  --property=TimeoutStopSec=5s --property=NoNewPrivileges=yes \
  --property=UMask=0077 --property=TasksMax=8 \
  --property=StandardInput=null --property=StandardOutput=null \
  --property=StandardError=null \
  /usr/bin/env -i PATH=/usr/bin:/bin LANG=C.UTF-8 \
  /usr/bin/socat -T 10 \
  TCP4-LISTEN:3315,bind=127.0.0.1,range=127.0.0.1/32,reuseaddr,fork,max-children=2 \
  TCP4:172.30.90.2:3306,bind=172.30.90.1,connect-timeout=3
```

Its only proposed termination is:

```bash
/usr/bin/env -i PATH=/usr/bin:/bin XDG_RUNTIME_DIR=/run/user/1000 \
  /usr/bin/systemctl --user stop uim-option-b-3315-probe-02.service
```

The corrected observation check must validate each process identity component and record the actual listener address/UID before the sole greeting probe. Stop on any mismatch; no additional launch/authentication/SQL, security-guard edit or persistent service. This packet was subsequently explicitly approved and executed once, as recorded next. Expected effects/risks, exact DB/network/volume targets, no-secret handling, bounded termination and no-repair failure behavior were unchanged from the original packet.

## Stage N corrected experiment — PASS for feasibility only, 6 November 2026

Owner approval: “Stage N: Corrected Relay Feasibility Experiment,” exactly one new `uim-option-b-3315-probe-02.service` launch, corrected canonical/device/inode/UID observation, one greeting only after pre-probe checks, and termination. No permanent adoption, authentication, SQL, tests or QA-guard changes.

| Required check | Result / actual evidence |
|---|---|
| Fresh resource preflight | **PASS.** Exact approved daemon/container/image/labels; MySQL running, restart count 0; sole approved internal network/IP; exclusive volume, exact mounts/resources/server flags; free 3315, expected bridge route source `.1`, new unit absent. |
| Executable pin before launch | **PASS.** `/usr/bin/socat` resolves to `/usr/bin/socat1`; root-owned mode 0755 canonical regular executable; device **32**, inode **3123319**. Launcher/target ancestors checked root-owned and not group/world-writable; executable bytes/hashes not read. |
| Exactly one launch | **PASS**, exit **0**. Exact approved unit name/properties/socat arguments; no fallback, dropped property, restart or relaunch. |
| Runtime UID | **PASS.** MainPID **95290**, observed UID **1000**; real/effective/saved/filesystem UIDs all 1000. |
| Canonical executable path | **PASS.** Running `/proc/95290/exe` resolves to pinned `/usr/bin/socat1`; checked separately from UID. |
| Device/inode identity | **PASS.** Running executable device **32**, inode **3123319**, equal to prelaunch pin. Launcher/canonical-file metadata unchanged; checked separately from path. |
| Unit/arguments/ownership | **PASS.** Exact runtime argv including upstream/source binding; process belongs to `/user.slice/user-1000.slice/user@1000.service/app.slice/uim-option-b-3315-probe-02.service`. InvocationID **2bf2462c9d324f28a48c59483f19a402**; transient, no restart, 120-second maximum runtime, 5-second stop grace, control-group kill, NoNewPrivileges and TasksMax=8 verified. |
| Loopback listener | **PASS.** Exactly one observed 3315 listener at **127.0.0.1:3315**, owned by verified socat MainPID 95290 / UID 1000; no wildcard/IPv6/other-interface 3315 listener in host socket inspection. |
| Docker before greeting | **PASS.** Selected resource snapshot equal to preflight after process/listener checks and before opening the sole connection. |
| Upstream connectivity | **PASS.** During the greeting connection, `ss` observed `ESTAB 172.30.90.1:43097 -> 172.30.90.2:3306`, socat child PID **95377**, fd 5. No alternate destination or source fallback. |
| One MySQL greeting | **PASS**, probe exit **0**. Exactly one AF_INET connection; protocol **10**, version **8.0.45**, bounded header/packet receive. Probe sent **zero application bytes**; no username/password/authentication response or SQL. Raw greeting/authentication challenge was not disclosed or retained. |
| Docker during/after | **PASS.** Exact selected container/network/volume snapshots equal before/during/after: no restart/start-time change, image/label/mount/resource/volume-use drift, network membership/IP/default-gateway/DNS changes or publication change. Native ports remain null; MySQL remains running, restart count 0. |
| Termination | **PASS.** Stopped only the new definition/InvocationID-verified unit; stop exit **0**. No service cgroup processes remain; 3315 listener absent. Final unit state loaded/failed/failed, MainPID=0; failed transient record retained, not reset/reused/deleted. |

The orchestrator exited **0**. Duration from launch through the in-experiment checks was **0.228 seconds**; total including preflight, stop and final resource comparison was **0.571 seconds**, below the 120-second maximum. This proves explicit stop and process/port release, **not a 120-second expiry/failure-injection test**.

Only the ad-hoc process verifier was corrected in this execution; no application, runner, QA isolation guard, migration or test source changed. This consolidated report is the only project file updated. No tests were executed, no credentials/private data were accessed or exposed, and no SQL/schema/account/grant/ledger change, Docker mutation, application server, browser, deployment, Git staging/commit/push or automatic retry occurred. The greeting can increment normal server connection counters or produce an aborted-connection diagnostic; it is not schema/application-data DML.

### Remaining blockers / limits

- Feasibility is now demonstrated; **permanent transport and Stage 2 isolation acceptance are not**. No relay is currently listening; the unchanged runner still rejects absent native Docker publication.
- The greeting identifies a protocol/version, not authenticated server UUID/schema/account/grants. Earlier socket SQL settings remain prior evidence, not a new downstream authentication test.
- Continued supervision, timer-expiry behavior, operation-duration sizing, listener-loss during an operation and adversarial negative cases require reviewed source/test work and later bounded runtime approval.
- No complete firewall/egress security audit, hostile local-user/root/Docker-admin protection, real grant-host acceptance, database/Feature/portal result or production-readiness claim follows from this probe. Same-host trust limitations remain.
- Preserve both probe unit records and all existing Docker resources. No permission to reset/relaunch either probe, install a lasting service or advance to Stage 3.

### Historical source-only amendment approval scope — now completed

Request separate approval to adopt **the proposed invariant in source only**, not a running relay: amend only the Option B transport guard to require exact null native ports plus independently verified fixed-endpoint UID-1000 supervised relay identity/canonical file/device/inode/argv/cgroup/listener/upstream, retaining all existing container/network/volume/resource, fixed host/port/schema/user, source/private-input/TTY/shared-lock and later authenticated UUID/grant checks. Do not add an environment override, arbitrary transport selector, generic listening-port acceptance or native/relay fallback.

Proposed bounded files: `scripts/qa/local-qa.py`, `tests/Unit/local_qa_test.py`, `tests/browser/local-qa-source.test.mjs`, this consolidated report, and the affected contract references in `AGENTS.md`, `docs/agents/qa-and-commands.md`, `docs/phase8-option-b-local-qa.md`. No strict-launcher/source-v3/Batch A/default TestCase/Feature preboot or PHP database-grant guard changes. Add the fail-closed cases already listed in this report and perform focused **offline** checks, then independent source review before requesting any lasting-runtime approval. Resolve a concrete finite service identity/lifetime in that review, not by reusing a short-lived probe as an accepted production-style service.

That source approval authorized **no live service, credential access, authentication, SQL, schema/account/grant/baseline/ledger/Feature/browser/Stage 3 operation**. The owner subsequently explicitly approved only the source amendments, offline tests and independent source review recorded next.

## Option B transport source amendment — 6 November 2026

Owner-approved scope: source-only fixed relay transport and negative tests, plus independent source review. No product/audit remediation, runtime operations, additional dependencies or protected runner changes.

### Files modified (exact seven-file scope)

1. `scripts/qa/local-qa.py`: closed relay pin/observation/collector contract, explicit null native ports plus unchanged requested binding, stricter exact bridge/IP/DNS observations, fresh relay checks before and after the unchanged bounded PHP subprocess.
2. `tests/Unit/local_qa_test.py`: 27 offline tests, including exact valid synthetic observation and negative identity/service/listener/resource/lifetime cases; mocked executable metadata and second-observation drift; refusal before PHP dispatch and pre/post-child wiring. Existing consent/private inputs/resource tests preserved under the new sole-transport contract.
3. `tests/browser/local-qa-source.test.mjs`: four text-only guards; no browser/HTTP/bootstrap. Preserves unarmed Feature/Batch D gates and asserts fixed service, null ports, termination properties and dispatch integration.
4. `AGENTS.md`: records new transport invariant and independent/runtime limits.
5. `docs/agents/qa-and-commands.md`: current contract and source-only execution boundary.
6. `docs/phase8-option-b-local-qa.md`: current contract/private pin shape preceding historical procedures; no blanket operational authority.
7. This consolidated report: evidence, findings/reconciliation and next approval packet. Earlier evidence is preserved, not silently relabelled as current runtime results.

No change to PHP database helper/config/grant parsing, strict launcher/source-v3/Batch A infrastructure, `tests/TestCase.php`, prepared Feature preboot refusal, baseline manifest, migrations, production configuration or unrelated worktree files. The nine named protected source files snapshotted during this continuation are rechecked separately; no secret file/hash was involved.

### Adopted source invariant (not a running service)

- Only `uim-option-b-3315.service`, UID 1000, transient **600 seconds**, no restart, `KillMode=control-group`, `SendSIGKILL=yes`, five-second stop bound, NoNewPrivileges=yes, TasksMax=8, null streams and umask 0077.
- Private state now requires exact relay unit/invocation/PID/start ticks/canonical `/usr/bin/socat1` device/inode. Old state or unknown/extra relay fields refuse. The fixed `env -i ... /usr/bin/socat` argv is checked both in unit metadata and the process. No auto-discovery can refresh private pins.
- Root-owned non-group/world-writable launcher/ancestors and canonical executable, no set-ID executable; actual UID set, canonical path/device/inode, exact cgroup and sole process checked. Metadata collection is read-only and repeated to reject replacement during observation. No service launcher or TCP/probe code was added to the runner.
- Exactly one host TCP 3315 listener, IPv4 literal loopback, owned by the pinned MainPID; wildcard/IPv6/extra/missing/foreign listener refuses. Idle collector verifies fixed upstream/source **argv**, not a live upstream socket. Authenticated target identity remains the PHP guard's job under separate approval; no implicit greeting/SQL probe.
- Native ports must both be null, original configured loopback request exact; sole internal network, exact subnet/IP, no default gateway/IPv6/DNS/host overrides, exact two mounts, exclusive volume, labels/resource/server flags continue to be required.
- Require **>330 seconds remaining** before a maximum-300-second PHP child, including its owner prompt; revalidate after the child without demanding a new 330-second budget. Loss/drift refuses; a post-child failure is ambiguous and cannot authorize replay/rollback. These are snapshots, not a continuous service/DB atomicity guarantee.
- Existing fixed schema/user/UUID/grants, private-state ownership, real TTY consent, no unattended mode, source selection and shared nonblocking lock remain unchanged. Batch D and portal remain unarmed.

### Independent source review and finding closure

Fresh independent reviewer session `ses_e511fbf9affebhhcWYb2K3Ds5V` used read-only source inspection only; no tests/services/database/credentials. It first returned **CHANGES REQUIRED** for incomplete termination-property validation and collector/dispatch coverage. Review was scoped, not another full master audit.

| Finding | Evidence / resolution |
|---|---|
| N-S1, P2: runtime timer did not require cgroup/forced termination | Three synthetic subcases reproduced acceptance of KillMode=none/process and SendSIGKILL=no. Added exact properties to the collector/validator and negative tests; all three now refuse. |
| N-S2, coverage gap: pure observation tests did not exercise collectors/dispatch | Added mocked wrong-owner/writable/set-ID/FIFO executable checks, valid collector metadata, second-read service/file/process drift, pre-PHP refusal and pre/post-dispatch tests. No actual installed executable/private input/Docker access in tests. |

Targeted independent re-review returned **READY — source acceptance only**, no remaining source blocker identified within reviewed Python/Node files and trusted-local-OS/same-principal boundary. It explicitly did not execute/confirm tests or grant runtime acceptance; the parent-owned execution evidence follows. Runtime expiry, actual transport/grants and unreviewed modules remain outside that verdict.

### Offline verification and exact results

Red-before-green:

- Initial two regressions failed before implementation: native publication was still accepted; relay validator was absent (2 failures, exit 1).
- Independent-review regressions failed before correction for KillMode=none, KillMode=process and SendSIGKILL=no (three failing subcases, exit 1).

Final target-code checks ran in an OS-enforced bubblewrap sandbox: network/PID/user/etc. namespaces isolated (`--unshare-all`), empty allowlisted environment, checkout/toolchain read-only, `.env` hidden with `/dev/null`, storage/bootstrap-cache/Git hidden by tmpfs, no Docker socket/home/credentials mounted, writable scratch only on bounded 64-MiB `/tmp`, wall/CPU/address-space/process/file-size/fd limits. Initial RLIMIT_NPROC=512 attempt failed creating its namespace **before code ran**; using ceiling 2048 succeeded. No unrestricted fallback or live test was used for final checks. The first pre-review 21 Python / 3 Node pass preceded that sandbox change and is not the final evidence.

Reproducible final sandbox prefix (run only the approved offline selection; example commands below are historical verification evidence, not runtime authority):

```bash
sandbox() {
  /usr/bin/timeout 60s /usr/bin/prlimit --as=4294967296 --cpu=45 --nproc=2048 --nofile=256 --fsize=16777216 -- \
    /usr/bin/bwrap --unshare-all --new-session --die-with-parent \
    --ro-bind /usr /usr --symlink usr/bin /bin --symlink usr/lib /lib --symlink usr/lib /lib64 \
    --proc /proc --dev /dev --size 67108864 --tmpfs /tmp --dir /tmp/opencode \
    --ro-bind /home/joed/docu_repo /work --ro-bind /dev/null /work/.env \
    --tmpfs /work/storage --tmpfs /work/bootstrap/cache --tmpfs /work/.git --chdir /work \
    --clearenv --setenv PATH /usr/bin:/bin --setenv LANG C.UTF-8 --setenv HOME /tmp \
    --setenv TMPDIR /tmp/opencode -- "$@"
}
sandbox /usr/bin/python3 -I -B tests/Unit/local_qa_test.py
sandbox /usr/bin/node --test tests/browser/local-qa-source.test.mjs
sandbox /usr/bin/php -d sys_temp_dir=/tmp/opencode vendor/bin/phpunit --no-configuration \
  --bootstrap vendor/autoload.php --do-not-cache-result --display-phpunit-notices \
  tests/Unit/LocalQaDatabaseTest.php tests/Unit/FreshQaBaselineSourceTest.php
```

Actual per-command ceilings were 45 seconds/CPU30/2 GiB for Python, 45 seconds/CPU30/4 GiB for Node and 60 seconds/CPU45/2 GiB for PHP; nproc2048/fd256/file16MiB/scratch64MiB for all. No dependency installation, app boot, PDO connection, migration inclusion/execution, browser or build. Final results:

| Selection | Result |
|---|---|
| Offline Python | **27 tests PASS**, exit 0; expected refusal text comes from negative cases. |
| Node source checks | **4 tests PASS**, exit 0. |
| Pure PHP LocalQaDatabaseTest + FreshQaBaselineSourceTest | **43 tests / 516 assertions PASS**, exit 0; **one PHPUnit notice** at unchanged `LocalQaDatabaseTest.php:62`: four mocks have no configured expectations. Rerun with `--display-phpunit-notices` confirmed this non-failing test-quality notice; not suppressed/fixed outside scope. |

Final static validation (exit 0): Python AST on both changed Python files, Node syntax on the changed source guard, `php -n -l` on both unchanged Option B PHP helpers, seven-file whitespace checks, and Bash syntax on all ten report command blocks **PASS**. Syntax checks did not execute the documented live commands. Tracked-scope `git diff --check` **PASS**; SHA-256 comparison of nine named protected public source files against the continuation snapshot confirms byte-identical content. No credential/private input was read or hashed. No Pint write needed: no PHP source was modified. Passing source/offline checks do not demonstrate live expiry, runtime MySQL grants, Feature/portal or production readiness.

### Next exact approval packet — bounded activation + authenticated target observation only

**NOT EXECUTED; requires a fresh explicit owner reply.** Request one launch of the new fixed service for at most 600 seconds, metadata/listener verification with the reviewed collectors, **one** authenticated read-only SELECT through the existing container's local root socket, and termination of only that newly created service. No persistent unit/enablement/restart, no state/secret creation, no application schema/account/grants or migration. A 600-second lifetime is the fixed source contract, not permission to leave it running for subsequent stages.

Preflight: exact daemon/container/network/volume/image/resources/route tuple from the earlier packets; UID 1000; canonical executable root-owned safe metadata pin; 3315 listener absent; `uim-option-b-3315.service` LoadState=not-found. Preserve both historical probe records. Reject collisions/drift/unsupported properties without reset/retry. Read-only selected unit/process/listener/resource metadata only; never inspect process environments or raw logs. New service identity has not yet been observed or privately pinned; no existing runner may be launched with a fabricated state.

Exact proposed service launch:

```bash
/usr/bin/env -i PATH=/usr/bin:/bin XDG_RUNTIME_DIR=/run/user/1000 \
  /usr/bin/systemd-run --user --unit=uim-option-b-3315.service \
  --property=Type=exec --property=RuntimeMaxSec=600s --property=Restart=no \
  --property=KillMode=control-group --property=SendSIGKILL=yes --property=TimeoutStopSec=5s \
  --property=NoNewPrivileges=yes --property=UMask=0077 --property=TasksMax=8 \
  --property=StandardInput=null --property=StandardOutput=null --property=StandardError=null \
  /usr/bin/env -i PATH=/usr/bin:/bin LANG=C.UTF-8 \
  /usr/bin/socat -T 10 \
  TCP4-LISTEN:3315,bind=127.0.0.1,range=127.0.0.1/32,reuseaddr,fork,max-children=2 \
  TCP4:172.30.90.2:3306,bind=172.30.90.1,connect-timeout=3
```

Observe fixed service properties/actual UID/canonical/device/inode/start-tick/cgroup/argv/listener; match reviewed contract before any root-socket query. Do not run the Option B runner: its actual private state and restricted account do not exist yet. Public process pins may be recorded as sanitized metadata only; no private state file or runner password consumed.

The proposed authenticated query intentionally uses **root@localhost via the container Unix socket**, not remote root through the relay. Its new purpose is UUID/account/schema-inventory prerequisite evidence, not repeating the already-passed full configuration query. Password bytes are consumed only inside the verified container and never printed, hashed, put in host argv or copied. One 15-second bounded invocation, with no authentication retries:

```bash
/usr/bin/timeout 15s /usr/bin/docker --host unix:///var/run/docker.sock exec --interactive \
  264d81d10e5243c62ca74e4167389039e126dfde24fd95b069fb9f1205a613cd \
  /usr/bin/env -i PATH=/usr/bin:/bin HOME=/nonexistent/chs-uim-client-diagnostic \
  MYSQL_TEST_LOGIN_FILE=/dev/null MYSQL_HISTFILE=/dev/null \
  /bin/sh -ec 'set +x; MYSQL_PWD="$(cat /run/secrets/mysql_root_password)"; export MYSQL_PWD; exec mysql --no-defaults --protocol=SOCKET --socket=/var/run/mysqld/mysqld.sock --user=root --batch --raw --skip-column-names --connect-timeout=5' <<'SQL'
SELECT VERSION(), @@server_uuid, CURRENT_USER(), CURRENT_ROLE(),
       (SELECT COUNT(*) FROM information_schema.SCHEMATA
        WHERE SCHEMA_NAME NOT IN ('information_schema','mysql','performance_schema','sys')),
       (SELECT COUNT(*) FROM mysql.user
        WHERE User NOT IN ('root','mysql.infoschema','mysql.session','mysql.sys')),
       (SELECT COUNT(*) FROM mysql.user WHERE User='root' AND Host <> 'localhost');
SQL
```

Acceptance: one row only; version8.0.45, UUID `11189543-d98b-11f1-97a2-7615e3afc9c6`, root@localhost, role NONE, all three counts zero. Query only aggregate account/schema inventory, not auth strings/password fields, schema contents or real-user data. Capture sanitized matched values/exit only; suppress raw error output. Counts or UUID mismatch means STOP, preserve resources, no repair or retry. This approved inventory, if later run, does not prove restricted grants that have not been created.

Finally recompare exact Docker/host metadata and stop **only** the new verified invocation:

```bash
/usr/bin/env -i PATH=/usr/bin:/bin XDG_RUNTIME_DIR=/run/user/1000 \
  /usr/bin/systemctl --user stop uim-option-b-3315.service
/usr/bin/ss -H -ltnp 'sport = :3315'
```

Verify MainPID=0/no cgroup processes/no listener; preserve any failed unit record and all MySQL resources. No reset-failed, deletion, restart, additional probe, dummy authentication or remote-root grant. Runtime timer-expiry and loss-during-operation cases remain separate later acceptance: explicit stop is not proof of timer expiry. On ambiguous unit identity never stop a guessed foreign process; report and rely only on the established finite lifetime.

**Important downstream-authentication boundary:** no `uim_local_b4d@172.30.90.1` account/schema exists. Authenticated SQL **through the relay** cannot be honestly proposed as the next read-only check without separately approved account provisioning, and root must not be broadened to make it work. This packet therefore establishes only supervised activation + authenticated socket target observation. Restricted downstream identity/grants need a separate Stage 3 proposal/approval; no claim of full transport/DB acceptance should conceal that remaining gate. Stop after this packet if approved; do not execute Stage 3 from its result.

## GitHub checkpoint preparation — synchronization only, 6 November 2026

Owner requested repository synchronization, explicit file review/staging, and a stop
before commit or push. No application changes, infrastructure activation or release
is part of this operation.

- Branch `main`, upstream `origin/main`, HEAD/observed remote tip
  `cdb461e23f1a6c657da252b5b41ae22d6c8b0364`. Fresh `git ls-remote` matched;
  local ahead/behind 0/0, no unmerged paths, merge/rebase/cherry-pick/revert markers,
  index lock or active local hooks. No fetch/merge/rebase/reset/history rewrite.
- Verified fetch/push URL `https://github.com/23-74173-cpu/CHS_docu_repo.git`, no embedded
  credential/query. GitHub authenticated login `23-74173-cpu`; repository owner matches,
  private/not archived, admin/push permissions true. Effective GitHub credential
  helper is GitHub CLI; no credential-store file or token was read/printed.
- GitHub reports one active workflow, `.github/workflows/tests.yml`: tests, static
  analysis, browser smoke and Docker **build**, triggered by push/PR; no deployment
  step. Pages=false and repository webhooks empty. Those observations are not a
  complete inventory of external GitHub App/provider auto-deploy integrations; owner
  confirmation of no such main-branch deployment integration is needed before push.
- Starting index empty. 43 tracked modified paths and 757 untracked paths inventoried;
  no tracked deletion. Proposed explicit checkpoint: **133 files**: 43 security/runtime/
  ledger source, 20 Blade UI/forms, 14 QA scripts, 28 tests, 28 instructions/reports/
  manual analysis documents. This includes the additive ledger migration **source**,
  prepared/unarmed Feature tests and current transport amendment; committing them
  does not execute them or confer runtime acceptance.
- Exclude and preserve: 611 generated `graphify-analysis/graphify-out/` files,
  43 `uim-landing-assets/previews/` artifacts, 11 local `.opencode/` files, and
  `UIM_UIUX_CONFIRMATION_LOADING_AUDIT.md` plus
  `UIM_UIUX_CONFIRMATION_LOADING_AUDIT_UPDATED.md` (newer audit documents whose
  inclusion is not confirmed). No excluded file is deleted/edited. Private secrets,
  `.env`, SQL dumps, runtime logs/storage and private QA state are not candidates.
- All 135 non-generated candidate files were scanned without printing potential
  secret values. No private-key/provider-token/JWT/credential-URL signatures or
  sensitive runtime filenames found. Thirteen literal-assignment locations were
  reviewed as synthetic test fixtures, documentation placeholders or environment
  references. This is a bounded secret-pattern/content review, not a guarantee that
  arbitrary undisclosed secrets cannot exist. Tracked code/UI diffs and untracked
  source declarations/document titles were reviewed for checkpoint relevance.
- Existing verification remains source-only: 27 Python tests, 4 Node guards,
  43 pure PHP tests/516 assertions; one unchanged PHPUnit mock-expectation notice;
  independent relay-source review READY. No full-suite, current-commit CI, live
  baseline/ledger/Batch D, Phase 8.10 portal, complete independent master audit or
  production/staging readiness claim. Push-triggered CI may fail: default discovery
  encounters deliberately unarmed Feature gates. Do not weaken them for a checkpoint.
- Proposed message: `chore: checkpoint UIM security, QA and UI audit progress`.
  Proposed destination: `origin`, `refs/heads/main:refs/heads/main`, ordinary
  fast-forward only. No tag/release/force/rebase/deployment workflow dispatch.

Explicit staging completed: **133 reviewed files**, no pre-existing staged work altered.
Staged secret-signature scan found no hits; selected working content matched the index.
`git diff --cached --check` returned **2** for six pre-existing two-space Markdown
line breaks only: lines 3–5 of `UIM_MASTER_SECURITY_PRODUCTION_READINESS_AUDIT_OPENCODE.md`
and lines 130–132 of the master runbook. These source-authored/verbatim audit texts
were preserved, not automatically reformatted. No application code was changed by
this Git preparation. Proposed scope is approximately 21,100 added lines across the
accumulated checkpoint, not just the seven-file latest relay amendment.

**STOP for owner approval of the commit and push**, including confirmation about
external auto-deploy integrations. No commit or push has occurred in this preparation.
