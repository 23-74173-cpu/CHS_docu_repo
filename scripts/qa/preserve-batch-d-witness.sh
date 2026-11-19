#!/bin/bash -p
# Phase 8.10 E0: preserve Batch D witness documents under owner custody (R-E0-4).
#
# SAFE HOST PREPARATION ONLY. This script never connects to a database, Docker or the
# application. It copies the runner's staging documents into the owner-only witness evidence
# directory, writes a SHA-256 manifest, and never deletes or rewrites the source. Default is a
# dry run; --apply requires root and is the owner's host action.
#
# The destination directory is created by scripts/qa/prepare-batch-d-custody.sh:
#   /var/lib/uim-qa/batch-d-witness-evidence
# owned by uimqahead:uimqahead, mode 0700. The runner cannot read or write it.
set +x
set -euo pipefail
set -C
umask 077

[[ "$-" == *p* ]] || { builtin printf '%s\n' 'Refusing: invoke /bin/bash -p from a trusted clean OS launcher.' >&2; exit 2; }
PATH=/usr/bin:/bin
export PATH

APPLY=0
SOURCE_DIR=''
OWNER_USER="${UIM_QA_BATCHD_HEAD_OWNER_USER:-uimqahead}"
OWNER_GROUP="${UIM_QA_BATCHD_HEAD_OWNER_GROUP:-}"
BASE_DIR="${UIM_QA_BATCHD_CUSTODY_BASE:-/var/lib/uim-qa}"

while [[ $# -gt 0 ]]; do
    case "$1" in
        --apply) APPLY=1 ;;
        --dry-run) APPLY=0 ;;
        --source-dir) SOURCE_DIR="${2:?missing source directory}"; shift ;;
        --owner-user) OWNER_USER="${2:?missing owner user}"; shift ;;
        --owner-group) OWNER_GROUP="${2:?missing owner group}"; shift ;;
        --base-dir) BASE_DIR="${2:?missing base directory}"; shift ;;
        *) builtin printf 'Refusing: unknown argument %s\n' "$1" >&2; exit 2 ;;
    esac
    shift
done

require() { [[ "$1" == 1 ]] || { builtin printf 'Refusing: %s\n' "$2" >&2; exit 2; }; }
uid_of() { getent passwd "$1" | cut -d: -f3; }
gid_of() { getent group "$1" | cut -d: -f3; }
owner_of() { stat -c '%u' "$1"; }
mode_of() { stat -c '%a' "$1"; }

require "$([[ -n "$SOURCE_DIR" && "$SOURCE_DIR" == /* && "$SOURCE_DIR" != / ]] && echo 1 || echo 0)" "--source-dir must be an absolute path"
require "$([[ "$BASE_DIR" == /* && "$BASE_DIR" != / ]] && echo 1 || echo 0)" "--base-dir must be an absolute path"
case "$BASE_DIR/" in
    /tmp/*|/var/tmp/*|/dev/shm/*|/run/*|/proc/*|/sys/*) require 0 "volatile custody base refused: $BASE_DIR" ;;
esac

OWNER_UID="$(uid_of "$OWNER_USER" || true)"
require "$([[ -n "$OWNER_UID" && "$OWNER_UID" -ge 1 && "$OWNER_UID" -ne 0 ]] && echo 1 || echo 0)" "owner user $OWNER_USER must exist and be non-root"
[[ -n "$OWNER_GROUP" ]] || OWNER_GROUP="$(id -gn "$OWNER_USER")"
require "$([[ -n "$(gid_of "$OWNER_GROUP" || true)" ]] && echo 1 || echo 0)" "owner group $OWNER_GROUP must exist"
require "$([[ -d "$BASE_DIR" && ! -L "$BASE_DIR" ]] && echo 1 || echo 0)" "custody base must be a real directory: $BASE_DIR"
BASE_UID="$(owner_of "$BASE_DIR")"
BASE_MODE="$(mode_of "$BASE_DIR")"
require "$([[ "$BASE_UID" == 0 || "$BASE_UID" == "$OWNER_UID" ]] && echo 1 || echo 0)" "custody base must be root- or owner-owned"
require "$([[ $(( 8#$BASE_MODE & 8#022 )) -eq 0 ]] && echo 1 || echo 0)" "custody base must not be group/world writable"

WITNESS_DIR="$BASE_DIR/batch-d-witness-evidence"
require "$([[ -d "$WITNESS_DIR" && ! -L "$WITNESS_DIR" ]] && echo 1 || echo 0)" "witness evidence directory must be a real directory: $WITNESS_DIR"
require "$([[ "$(owner_of "$WITNESS_DIR")" == "$OWNER_UID" && "$(mode_of "$WITNESS_DIR")" == 700 ]] && echo 1 || echo 0)" "witness evidence directory must be owner-only 0700"

require "$([[ -d "$SOURCE_DIR" && ! -L "$SOURCE_DIR" ]] && echo 1 || echo 0)" "source directory must be a real directory: $SOURCE_DIR"
RESULT="$SOURCE_DIR/result.json"
require "$([[ -f "$RESULT" && ! -L "$RESULT" && "$(stat -c '%h' "$RESULT")" == 1 ]] && echo 1 || echo 0)" "result.json must be a single-link regular file"

# Read only the binding fields. The owner reviews the complete documents separately.
BINDING="$(/usr/bin/php -n -r '
$p = $argv[1];
$r = json_decode(file_get_contents($p), true, 64, JSON_THROW_ON_ERROR);
if (!is_array($r) || !is_int($r["case"] ?? null) || $r["case"] < 1 || $r["case"] > 51) { fwrite(STDERR, "invalid case\n"); exit(2); }
$raw = $r["attempt"] ?? null;
if (is_int($raw)) {
    if ($raw < 0 || $raw > 9) { fwrite(STDERR, "invalid attempt\n"); exit(2); }
    $label = "c".str_pad((string) $r["case"], 2, "0", STR_PAD_LEFT).($raw === 0 ? "" : "r".$raw);
} elseif (is_string($raw) && preg_match("/\\Ac(?:0[1-9]|[1-4][0-9]|5[01])(?:r[1-9])?\\z/D", $raw) === 1) {
    $label = $raw;
    if ((int) substr($label, 1, 2) !== $r["case"]) { fwrite(STDERR, "attempt/case mismatch\n"); exit(2); }
} else { fwrite(STDERR, "invalid attempt\n"); exit(2); }
if (!is_string($r["run_uuid"] ?? null) || preg_match("/\\A[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}\\z/D", $r["run_uuid"]) !== 1) { fwrite(STDERR, "invalid run_uuid\n"); exit(2); }
$suffix = str_contains($label, "r") ? "r".substr($label, strpos($label, "r") + 1) : "";
$expectedSchema = "test_uim_qa3316_batchd_c".str_pad((string) $r["case"], 2, "0", STR_PAD_LEFT).$suffix;
if (!is_string($r["schema"] ?? null) || $r["schema"] !== $expectedSchema) { fwrite(STDERR, "invalid schema\n"); exit(2); }
fwrite(STDOUT, $r["case"]."\t".$label."\t".$r["run_uuid"]."\t".$r["schema"]."\n");
' "$RESULT")"
IFS=$'\t' read -r CASE ATTEMPT RUN_UUID SCHEMA <<< "$BINDING"
require "$([[ -n "$CASE" && -n "$ATTEMPT" && -n "$RUN_UUID" && -n "$SCHEMA" ]] && echo 1 || echo 0)" "result.json binding fields could not be read"

TARGET="$WITNESS_DIR/case-${CASE}-attempt-${ATTEMPT}-${RUN_UUID}"
require "$([[ ! -e "$TARGET" && ! -L "$TARGET" ]] && echo 1 || echo 0)" "destination already exists; accepted evidence is never overwritten: $TARGET"

FILES=('result.json' 'witness-handoff.json' 'baseline.json' 'contract.json' 'evidence.json' 'probe.json' 'observation.json')
PRESENT=()
MISSING=()
for name in "${FILES[@]}"; do
    path="$SOURCE_DIR/$name"
    if [[ -e "$path" || -L "$path" ]]; then
        require "$([[ -f "$path" && ! -L "$path" && "$(stat -c '%h' "$path")" == 1 ]] && echo 1 || echo 0)" "$name must be a single-link regular file"
        bytes="$(stat -c '%s' "$path")"
        require "$([[ "$bytes" -le 16777216 ]] && echo 1 || echo 0)" "$name is larger than 16 MiB"
        PRESENT+=("$name")
    else
        MISSING+=("$name")
    fi
done
require "$([[ ${#PRESENT[@]} -gt 0 ]] && echo 1 || echo 0)" "no witness documents are present"

PRESERVED_AT="$(date -u +%Y-%m-%dT%H:%M:%SZ)"
run() {
    local cmd="$1"
    builtin printf '  %q' "$cmd"
    shift
    for arg in "$@"; do builtin printf ' %q' "$arg"; done
    builtin printf '\n'
    if (( APPLY )); then "$cmd" "$@"; fi
}

builtin printf 'Batch D witness preservation (%s)\n' "$([[ $APPLY == 1 ]] && echo apply || echo dry-run)"
builtin printf '  source=%s\n  target=%s\n  owner=%s:%s\n' "$SOURCE_DIR" "$TARGET" "$OWNER_USER" "$OWNER_GROUP"
builtin printf '  case=%s attempt=%s schema=%s run=%s\n' "$CASE" "$ATTEMPT" "$SCHEMA" "$RUN_UUID"
builtin printf '  present=%s\n  missing=%s\n' "${PRESENT[*]}" "${MISSING[*]:-none}"

if (( APPLY )); then
    require "$([[ "$(id -u)" == 0 ]] && echo 1 || echo 0)" "--apply requires root; run this script as the owner/root"
    run install -d -o "$OWNER_USER" -g "$OWNER_GROUP" -m 0700 "$TARGET"
    for name in "${PRESENT[@]}"; do
        # set -C makes the redirection itself refuse to overwrite an existing file.
        ( set -C; cat -- "$SOURCE_DIR/$name" > "$TARGET/$name" )
        chown "$OWNER_USER:$OWNER_GROUP" "$TARGET/$name"
        chmod 0600 "$TARGET/$name"
    done
    (
        cd "$TARGET"
        sha256sum -- "${PRESENT[@]}" > SHA256SUMS
    )
    chown "$OWNER_USER:$OWNER_GROUP" "$TARGET/SHA256SUMS"
    chmod 0600 "$TARGET/SHA256SUMS"
    {
        builtin printf '{\n'
        builtin printf '  "format": "uim-qa3316-batchd-witness-preservation-v1",\n'
        builtin printf '  "case": %s,\n' "$CASE"
        builtin printf '  "attempt": "%s",\n' "$ATTEMPT"
        builtin printf '  "schema": "%s",\n' "$SCHEMA"
        builtin printf '  "run_uuid": "%s",\n' "$RUN_UUID"
        builtin printf '  "preserved_at": "%s",\n' "$PRESERVED_AT"
        builtin printf '  "preserved_by": "%s",\n' "$OWNER_USER"
        builtin printf '  "present": ['
        first=1
        for name in "${PRESENT[@]}"; do
            (( first )) || builtin printf ', '
            builtin printf '"%s"' "$name"
            first=0
        done
        builtin printf '],\n  "missing": ['
        first=1
        for name in "${MISSING[@]}"; do
            (( first )) || builtin printf ', '
            builtin printf '"%s"' "$name"
            first=0
        done
        builtin printf ']\n}\n'
    } > "$TARGET/manifest.json"
    chown "$OWNER_USER:$OWNER_GROUP" "$TARGET/manifest.json"
    chmod 0600 "$TARGET/manifest.json"
    sync
    builtin printf 'Preserved %s document(s) for case %s.\n' "${#PRESENT[@]}" "$CASE"
    builtin printf 'Manifest SHA-256: %s\n' "$(sha256sum "$TARGET/manifest.json" | cut -d' ' -f1)"
else
    builtin printf 'Dry run only. Re-run with --apply as root after the owner approves preservation.\n'
fi
