#!/bin/bash -p
# Phase 8.10 E0: prepare the separate Batch D ledger-head custody account and directory.
#
# SAFE HOST PREPARATION ONLY. This script never connects to a database, Docker or the
# application. It creates no credentials and writes no journal line. Default is a dry run;
# --apply requires root and is the owner's host action. The runner must remain a different,
# non-root UID and must be able to read the journal but never write it.
#
# The custody directory is deliberately NOT under the runner's home: every ancestor must be
# owned by root or the custody owner, so a runner-owned $HOME ancestor is refused by the
# validator. The recommended base is /var/lib/uim-qa.
set +x
set -euo pipefail

[[ "$-" == *p* ]] || { builtin printf '%s\n' 'Refusing: invoke /bin/bash -p from a trusted clean OS launcher.' >&2; exit 2; }
PATH=/usr/bin:/bin
export PATH

APPLY=0
RUNNER_USER="${UIM_QA_RUNNER_USER:-joed}"
OWNER_USER="${UIM_QA_BATCHD_HEAD_OWNER_USER:-uimqahead}"
OWNER_GROUP="${UIM_QA_BATCHD_HEAD_OWNER_GROUP:-uimqahead}"
BASE_DIR="${UIM_QA_BATCHD_CUSTODY_BASE:-/var/lib/uim-qa}"
HEAD_DIR="$BASE_DIR/batch-d-heads"
DIGEST_DIR="$BASE_DIR/batch-d-accepted-digests"
WITNESS_DIR="$BASE_DIR/batch-d-witness-evidence"
PRIVATE_DIR="$BASE_DIR/private"
JOURNAL="$HEAD_DIR/heads.jsonl"

while [[ $# -gt 0 ]]; do
    case "$1" in
        --apply) APPLY=1 ;;
        --dry-run) APPLY=0 ;;
        --runner-user) RUNNER_USER="${2:?missing runner user}"; shift ;;
        --owner-user) OWNER_USER="${2:?missing owner user}"; shift ;;
        --owner-group) OWNER_GROUP="${2:?missing owner group}"; shift ;;
        --base-dir) BASE_DIR="${2:?missing base dir}"; shift ;;
        *) builtin printf 'Refusing: unknown argument %s\n' "$1" >&2; exit 2 ;;
    esac
    shift
done

HEAD_DIR="$BASE_DIR/batch-d-heads"
DIGEST_DIR="$BASE_DIR/batch-d-accepted-digests"
WITNESS_DIR="$BASE_DIR/batch-d-witness-evidence"
PRIVATE_DIR="$BASE_DIR/private"
JOURNAL="$HEAD_DIR/heads.jsonl"

require() { [[ "$1" == 1 ]] || { builtin printf 'Refusing: %s\n' "$2" >&2; exit 2; }; }
uid_of() { getent passwd "$1" | cut -d: -f3; }
gid_of() { getent group "$1" | cut -d: -f3; }
mode_of() { stat -c '%a' "$1"; }
owner_of() { stat -c '%u' "$1"; }
group_of() { stat -c '%g' "$1"; }

RUNNER_UID="$(uid_of "$RUNNER_USER" || true)"
require "$([[ -n "$RUNNER_UID" && "$RUNNER_UID" -ge 1 && "$RUNNER_UID" -ne 0 ]] && echo 1 || echo 0)" "runner user $RUNNER_USER must exist and be non-root"

OWNER_UID="$(uid_of "$OWNER_USER" || true)"
if [[ -n "$OWNER_UID" ]]; then
    require "$([[ "$OWNER_UID" -ge 1 && "$OWNER_UID" -ne 0 && "$OWNER_UID" != "$RUNNER_UID" ]] && echo 1 || echo 0)" "existing owner $OWNER_USER must be non-root and different from $RUNNER_USER"
    OWNER_GROUP="$(id -gn "$OWNER_USER")"
fi

# The base, head and digest paths must not be symlinks and must not sit in volatile storage.
for path in "$BASE_DIR" "$HEAD_DIR" "$DIGEST_DIR" "$WITNESS_DIR" "$PRIVATE_DIR"; do
    require "$([[ "$path" == /* && "$path" != / ]] && echo 1 || echo 0)" "absolute path required: $path"
    case "$path/" in
        /tmp/*|/var/tmp/*|/dev/shm/*|/run/*|/proc/*|/sys/*) require 0 "volatile path refused: $path" ;;
    esac
done

# Existing ancestors: root or the owner, no group/world write unless a root-owned sticky dir.
path=''
for part in $(printf '%s' "$BASE_DIR" | tr '/' ' '); do
    path="$path/$part"
    [[ -e "$path" ]] || continue
    require "$([[ ! -L "$path" && -d "$path" ]] && echo 1 || echo 0)" "ancestor must be a real directory: $path"
    anc_uid="$(owner_of "$path")"
    anc_mode="$(mode_of "$path")"
    require "$([[ "$anc_uid" == 0 || "$anc_uid" == "${OWNER_UID:-0}" ]] && echo 1 || echo 0)" "ancestor must be root- or owner-owned: $path"
    if (( 8#$anc_mode & 8#022 )); then
        require "$([[ "$anc_uid" == 0 && $(( 8#$anc_mode & 8#1000 )) -ne 0 ]] && echo 1 || echo 0)" "ancestor is group/world writable and not root-sticky: $path"
    fi
done

# Existing custody paths must already satisfy the validator; never repair or rewrite them.
if [[ -e "$HEAD_DIR" || -L "$HEAD_DIR" ]]; then
    require "$([[ ! -L "$HEAD_DIR" && -d "$HEAD_DIR" ]] && echo 1 || echo 0)" "head directory must be a real directory"
    require "$([[ "$(owner_of "$HEAD_DIR")" == "${OWNER_UID:-0}" ]] && echo 1 || echo 0)" "head directory must be owned by the configured owner"
    hmode="$(mode_of "$HEAD_DIR")"
    require "$([[ $(( 8#$hmode & 8#7022 )) -eq 0 ]] && echo 1 || echo 0)" "head directory mode must not be group/world writable or set-id/sticky"
fi
if [[ -e "$DIGEST_DIR" || -L "$DIGEST_DIR" ]]; then
    require "$([[ ! -L "$DIGEST_DIR" && -d "$DIGEST_DIR" ]] && echo 1 || echo 0)" "digest directory must be a real directory"
    require "$([[ "$(owner_of "$DIGEST_DIR")" == "${OWNER_UID:-0}" && "$(mode_of "$DIGEST_DIR")" == 700 ]] && echo 1 || echo 0)" "digest directory must be owner-only 0700"
fi
if [[ -e "$WITNESS_DIR" || -L "$WITNESS_DIR" ]]; then
    require "$([[ ! -L "$WITNESS_DIR" && -d "$WITNESS_DIR" ]] && echo 1 || echo 0)" "witness evidence directory must be a real directory"
    require "$([[ "$(owner_of "$WITNESS_DIR")" == "${OWNER_UID:-0}" && "$(mode_of "$WITNESS_DIR")" == 700 ]] && echo 1 || echo 0)" "witness evidence directory must be owner-only 0700"
fi
if [[ -e "$PRIVATE_DIR" || -L "$PRIVATE_DIR" ]]; then
    require "$([[ ! -L "$PRIVATE_DIR" && -d "$PRIVATE_DIR" ]] && echo 1 || echo 0)" "private handoff directory must be a real directory"
    require "$([[ "$(owner_of "$PRIVATE_DIR")" == "${OWNER_UID:-0}" && "$(mode_of "$PRIVATE_DIR")" == 700 ]] && echo 1 || echo 0)" "private handoff directory must be owner-only 0700"
fi
if [[ -e "$JOURNAL" || -L "$JOURNAL" ]]; then
    require "$([[ ! -L "$JOURNAL" && -f "$JOURNAL" && "$(stat -c '%h' "$JOURNAL")" == 1 ]] && echo 1 || echo 0)" "journal must be a single-link regular file"
    require "$([[ "$(owner_of "$JOURNAL")" == "${OWNER_UID:-0}" ]] && echo 1 || echo 0)" "journal must be owned by the configured owner"
    jmode="$(mode_of "$JOURNAL")"
    require "$([[ $(( 8#$jmode & 8#7133 )) -eq 0 ]] && echo 1 || echo 0)" "journal mode must not be group/world writable or executable/set-id"
fi

run() {
    local cmd="$1"
    builtin printf '  %q' "$cmd"
    shift
    for arg in "$@"; do builtin printf ' %q' "$arg"; done
    builtin printf '\n'
    if (( APPLY )); then "$cmd" "$@"; fi
}

builtin printf 'Batch D custody preparation (%s)\n' "$([[ $APPLY == 1 ]] && echo apply || echo dry-run)"
builtin printf '  runner=%s (uid=%s)\n' "$RUNNER_USER" "$RUNNER_UID"
builtin printf '  owner=%s (uid=%s group=%s)\n' "$OWNER_USER" "${OWNER_UID:-<new>}" "$OWNER_GROUP"
builtin printf '  head=%s\n  digests=%s\n  witness=%s\n  private=%s\n  journal=%s\n' "$HEAD_DIR" "$DIGEST_DIR" "$WITNESS_DIR" "$PRIVATE_DIR" "$JOURNAL"

if (( APPLY )); then
    require "$([[ "$(id -u)" == 0 ]] && echo 1 || echo 0)" "--apply requires root; run this script as the owner/root"
fi

if [[ -z "$OWNER_UID" ]]; then
    if ! getent group "$OWNER_GROUP" >/dev/null; then
        run groupadd --system "$OWNER_GROUP"
    fi
    run useradd --system --gid "$OWNER_GROUP" --home-dir "$BASE_DIR" --no-create-home --shell /usr/sbin/nologin "$OWNER_USER"
    if (( APPLY )); then
        OWNER_UID="$(uid_of "$OWNER_USER" || true)"
        require "$([[ -n "$OWNER_UID" && "$OWNER_UID" -ge 1 && "$OWNER_UID" -ne 0 && "$OWNER_UID" != "$RUNNER_UID" ]] && echo 1 || echo 0)" "owner account was not created safely"
    else
        OWNER_UID='<new>'
    fi
fi

[[ -d "$BASE_DIR" ]] || run install -d -o root -g root -m 0755 "$BASE_DIR"
[[ -d "$HEAD_DIR" ]] || run install -d -o "$OWNER_USER" -g "$OWNER_GROUP" -m 0755 "$HEAD_DIR"
[[ -d "$DIGEST_DIR" ]] || run install -d -o "$OWNER_USER" -g "$OWNER_GROUP" -m 0700 "$DIGEST_DIR"
[[ -d "$WITNESS_DIR" ]] || run install -d -o "$OWNER_USER" -g "$OWNER_GROUP" -m 0700 "$WITNESS_DIR"
[[ -d "$PRIVATE_DIR" ]] || run install -d -o "$OWNER_USER" -g "$OWNER_GROUP" -m 0700 "$PRIVATE_DIR"
[[ -e "$JOURNAL" ]] || run install -o "$OWNER_USER" -g "$OWNER_GROUP" -m 0644 /dev/null "$JOURNAL"

if (( APPLY )); then
    # access(2), so ACL and group paths count. The runner must read, never write.
    runuser -u "$RUNNER_USER" -- test -r "$HEAD_DIR"
    runuser -u "$RUNNER_USER" -- test -r "$JOURNAL"
    runuser -u "$RUNNER_USER" -- test ! -w "$HEAD_DIR"
    runuser -u "$RUNNER_USER" -- test ! -w "$JOURNAL"
    runuser -u "$RUNNER_USER" -- test ! -r "$WITNESS_DIR"
    runuser -u "$RUNNER_USER" -- test ! -w "$WITNESS_DIR"
    runuser -u "$RUNNER_USER" -- test ! -r "$PRIVATE_DIR"
    runuser -u "$RUNNER_USER" -- test ! -w "$PRIVATE_DIR"
    builtin printf 'Verified: runner can read and cannot write the custody directory or journal.\n'
    builtin printf 'UIM_QA_BATCHD_HEAD_OWNER_UID=%s\n' "$OWNER_UID"
    builtin printf 'UIM_QA_BATCHD_HEAD_DIR=%s\n' "$HEAD_DIR"
    builtin printf 'UIM_QA_BATCHD_ACCEPTED_DIGEST_DIR=%s\n' "$DIGEST_DIR"
    builtin printf 'UIM_QA_BATCHD_WITNESS_EVIDENCE_DIR=%s\n' "$WITNESS_DIR"
    builtin printf 'UIM_QA_BATCHD_PRIVATE_DIR=%s\n' "$PRIVATE_DIR"
    builtin printf 'The journal is intentionally empty; the owner appends the first approved head line.\n'
else
    builtin printf 'Dry run only. Re-run with --apply as root after the owner approves Q-10.\n'
fi
