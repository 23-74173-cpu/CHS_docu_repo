#!/usr/bin/env bash
set -Eeuo pipefail
umask 077

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
PROJECT="${1:-}"

if [[ ! "$PROJECT" =~ ^uim-762-[a-f0-9]{16,24}$ ]]; then
  echo "BLOCKED: Expected unique disposable project identifier" >&2
  exit 2
fi

command -v docker >/dev/null ||
  { echo "BLOCKED: Docker unavailable"; exit 2; }

docker info >/dev/null 2>&1 ||
  { echo "BLOCKED: Docker daemon unavailable"; exit 2; }

WORK="$(mktemp -d -t uim-state-inspect-XXXXXXXX)"
trap 'rm -rf -- "$WORK"' EXIT

mapfile -t IDS < <(
  docker ps -aq \
    --filter "label=com.docker.compose.project=$PROJECT"
)

if [[ "${#IDS[@]}" -ne 4 ]]; then
  echo "BLOCKED: Expected exactly four containers" >&2
  exit 2
fi

docker inspect "${IDS[@]}" > "$WORK/inspect.json"

python3 "$ROOT/scripts/backup/capture-service-state.py" \
  "$WORK/inspect.json" "$PROJECT"
