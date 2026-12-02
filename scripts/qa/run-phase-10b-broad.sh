#!/usr/bin/env bash
set -Eeuo pipefail
set +x
umask 077
PATH=/usr/bin:/bin
export PATH

fail() {
    printf 'Refusing Phase 10B QA: %s\n' "$1" >&2
    exit 2
}

readonly MIN_AVAILABLE_MB_DEFAULT=3072
readonly MIN_AVAILABLE_MB_MAX=6144
MIN_AVAILABLE_MB="${UIM_QA_PHASE10B_MIN_AVAILABLE_MB:-$MIN_AVAILABLE_MB_DEFAULT}"
[[ "$MIN_AVAILABLE_MB" =~ ^[0-9]{4}$ ]] \
    && (( 10#$MIN_AVAILABLE_MB >= MIN_AVAILABLE_MB_DEFAULT && 10#$MIN_AVAILABLE_MB <= MIN_AVAILABLE_MB_MAX )) \
    || fail "minimum available memory must be between $MIN_AVAILABLE_MB_DEFAULT and $MIN_AVAILABLE_MB_MAX MiB"

check_available_memory() {
    local available_kb available_mb
    available_kb="$(awk '
        $1 == "MemAvailable:" {
            count++
            if (NF != 3 || $2 !~ /^[0-9]+$/ || $3 != "kB") exit 2
            value = $2
        }
        END {
            if (count != 1) exit 2
            print value
        }
    ' /proc/meminfo 2>/dev/null)" || fail 'cannot read a valid MemAvailable value from /proc/meminfo'
    [[ "$available_kb" =~ ^[0-9]+$ ]] || fail 'MemAvailable reading is malformed'
    available_mb=$((available_kb / 1024))
    (( available_mb >= MIN_AVAILABLE_MB )) \
        || fail "available memory is below the required ${MIN_AVAILABLE_MB} MiB"
}

readonly RUNNER_RELATIVE='scripts/qa/run-phase-10b-broad.sh'
readonly SECRET_DIRECTORY_SUFFIX='.local/share/uim-qa/uim-mysql-qa-3316-20261111'
readonly EXPECTED_CONTAINER='uim-mysql-qa-3316-20261111'
readonly EXPECTED_PORT='3316'
readonly EXPECTED_DATABASE='test_uim_qa3316_phpunit'
readonly EXPECTED_USERNAME='uim_qa_phpunit'
readonly EXPECTED_VERSION='8.0.45'
readonly CHUNK_SIZE=25

readonly -a HANDOFF_FIELDS=(
    APP_ENV
    DB_CONNECTION
    DB_HOST
    DB_PORT
    UIM_QA_EXPECTED_PORT
    UIM_QA_CONTAINER
    UIM_QA_VOLUME
    UIM_QA_NETWORK
    UIM_QA_IMAGE
    UIM_QA_SERVER_UUID
    UIM_QA_MYSQL_VERSION
    UIM_QA_PHPUNIT_DB
    UIM_QA_PHPUNIT_USERNAME
    UIM_QA_PHPUNIT_PASSWORD
)

# ErrorPagesTest remains excluded after a premature PHP process end despite both
# expected 500s being handled and logged; the cause is unresolved from retained evidence.
# Phase7PerformanceEvidenceTest creates 5,000 rows and captures three full export bodies;
# host memory exhaustion makes it unsuitable for the broad run.
readonly -a TEST_FILES=(
    tests/Feature/AdminAnalyticsTest.php
    tests/Feature/AdministratorSafeguardsTest.php
    tests/Feature/AuthPortalsTest.php
    tests/Feature/BackupWriteGuardIntegrationTest.php
    tests/Feature/CommitteeImportTest.php
    tests/Feature/CommitteeRequestDetailsTest.php
    tests/Feature/CommitteeRequestManagementTest.php
    tests/Feature/CommitteeRequestsTest.php
    tests/Feature/ContactTest.php
    tests/Feature/DebugShareTest.php
    tests/Feature/DeploymentConfigTest.php
    tests/Feature/DirectDocumentShareMigrationTest.php
    tests/Feature/DocumentFulfillmentTest.php
    tests/Feature/DocumentWorkflowTest.php
    tests/Feature/DocumentsTest.php
    tests/Feature/DocumentsWorkspaceShellTest.php
    tests/Feature/ExampleTest.php
    tests/Feature/FolderDmsTest.php
    tests/Feature/FolderZipAuthorizationTest.php
    tests/Feature/FrontendConventionsTest.php
    tests/Feature/FulfillmentUiTest.php
    tests/Feature/GoogleAuthTest.php
    tests/Feature/GuestDeliveryTest.php
    tests/Feature/GuestEligibilityTest.php
    tests/Feature/GuestFormRedirectTest.php
    tests/Feature/GuestImportTest.php
    tests/Feature/GuestRequestSchemaTest.php
    tests/Feature/GuestReviewTest.php
    tests/Feature/GuestTrackingNumberTest.php
    tests/Feature/LandingLoginVisibilityTest.php
    tests/Feature/LazyLoadingTest.php
    tests/Feature/LoadingEffectsTest.php
    tests/Feature/LogoCarouselTest.php
    tests/Feature/LogoTest.php
    tests/Feature/MemberAccountsTest.php
    tests/Feature/MemberDashboardTest.php
    tests/Feature/MemberEmailWorkflowTest.php
    tests/Feature/MyRequestsTest.php
    tests/Feature/NotificationBellTest.php
    tests/Feature/NotificationPrivacyTest.php
    tests/Feature/OperationalCommitteeTest.php
    tests/Feature/PasswordPolicyTest.php
    tests/Feature/PasswordRecoveryTest.php
    tests/Feature/PersonalFolderTest.php
    tests/Feature/Phase3BConcurrencyTest.php
    tests/Feature/Phase3BWorkflowTest.php
    tests/Feature/Phase7ClosureSecurityTest.php
    tests/Feature/Phase8WorkspaceUiTest.php
    tests/Feature/PhaseFiveSearchTasksTest.php
    tests/Feature/PhaseFourVersioningTest.php
    tests/Feature/PhaseSixExportTest.php
    tests/Feature/PortalIndicatorsTest.php
    tests/Feature/ProfilePhotoTest.php
    tests/Feature/PruneDocumentOrphansTest.php
    tests/Feature/PublishingTest.php
    tests/Feature/RedesignSmokeTest.php
    tests/Feature/RequestWorkspaceTest.php
    tests/Feature/RequestsTest.php
    tests/Feature/SchedulerGuardsTest.php
    tests/Feature/SecurityAuditPolicyTest.php
    tests/Feature/SecurityAuditTest.php
    tests/Feature/SecurityHeadersTest.php
    tests/Feature/SidebarShellTest.php
    tests/Feature/SingleSessionTest.php
    tests/Feature/TopbarChipTest.php
    tests/Feature/TrustedProxyTest.php
    tests/Feature/UiPrimitivesTest.php
    tests/Feature/UnifiedLoginTest.php
    tests/Unit/ActorStepUpTest.php
    tests/Unit/AuthorityDeltaTest.php
    tests/Unit/BackupMaintenanceGateTest.php
    tests/Unit/BackupWriteGuardTest.php
    tests/Unit/BatchCStateTest.php
    tests/Unit/BatchDFunctionalAcceptanceContextTest.php
    tests/Unit/CommitteeRequestDraftTest.php
    tests/Unit/ContactDirectoryTest.php
    tests/Unit/DashboardActivityPaginationTest.php
    tests/Unit/DatabaseCompatibilityTest.php
    tests/Unit/DisposableDatabaseGuardTest.php
    tests/Unit/DocumentOrphanInspectionTest.php
    tests/Unit/DocumentUploadFailureTest.php
    tests/Unit/ExampleTest.php
    tests/Unit/FolderZipAuthorizationTest.php
    tests/Unit/FormRecoveryTest.php
    tests/Unit/FreshQaBaselineSourceTest.php
    tests/Unit/FulfillmentQueueBoundaryTest.php
    tests/Unit/H0DemoEnvironmentTest.php
    tests/Unit/H4ConvenienceBladeTest.php
    tests/Unit/LocalQaDatabaseTest.php
    tests/Unit/MemberAssignmentDeltaTest.php
    tests/Unit/MemberEmailTest.php
    tests/Unit/PasswordRecoveryBladeTest.php
    tests/Unit/ProductionConfigurationTest.php
    tests/Unit/ProfilePhotoChangeTest.php
    tests/Unit/ProtectedActionEventsTest.php
    tests/Unit/ProtectedCommandLifecycleTest.php
    tests/Unit/ProtectedDenialTest.php
    tests/Unit/ProtectedGrantStateTest.php
    tests/Unit/Qa3316A1CheckTest.php
    tests/Unit/Qa3316A3ProvisionTest.php
    tests/Unit/Qa3316A5BaselineTest.php
    tests/Unit/Qa3316AccountCheckTest.php
    tests/Unit/Qa3316AuditProfileTest.php
    tests/Unit/Qa3316AuditWitnessTest.php
    tests/Unit/Qa3316BatchDArmingTest.php
    tests/Unit/Qa3316BatchDBaselineTest.php
    tests/Unit/Qa3316BatchDHeadCustodyTest.php
    tests/Unit/Qa3316BatchDLifecycleTest.php
    tests/Unit/Qa3316BatchDOwnerTokenTest.php
    tests/Unit/Qa3316BatchDStateTest.php
    tests/Unit/Qa3316BatchDStatementBoundaryTest.php
    tests/Unit/Qa3316BatchDTest.php
    tests/Unit/Qa3316BatchDWitnessTest.php
    tests/Unit/QaAuditEvidenceVaultTest.php
    tests/Unit/QaPreflightGrantContractTest.php
    tests/Unit/QaStoragePathTest.php
    tests/Unit/RecoveryExceptionRedactionTest.php
    tests/Unit/SecretariatScopeTest.php
    tests/Unit/SecurityAuditEventDataTest.php
    tests/Unit/SecurityAuditGeneratedDataTest.php
    tests/Unit/StorageCleanupCommandTest.php
    tests/Unit/ToastBladeTest.php
    tests/Unit/UimContentTest.php
)

readonly -a ISOLATED_TEST_FILES=(
    tests/Feature/ErrorPagesTest.php
    tests/Feature/Phase7PerformanceEvidenceTest.php
)

[[ $# -eq 1 || ( $# -eq 3 && "$2" == --single ) ]] || fail 'provide one approved source identity and optionally --single with an explicitly isolated test file'
readonly APPROVED_SOURCE_IDENTITY="$1"
[[ "$APPROVED_SOURCE_IDENTITY" =~ ^[a-fA-F0-9]{64}$ ]] || fail 'approved source identity must be 64 hexadecimal characters'
SINGLE_TEST_FILE=''
if [[ $# -eq 3 ]]; then
    SINGLE_TEST_FILE="$3"
    [[ " ${ISOLATED_TEST_FILES[*]} " == *" $SINGLE_TEST_FILE "* ]] || fail 'single-file mode accepts only the explicitly excluded Phase 10B files'
fi
[[ -n "${HOME:-}" && "$HOME" == "$(realpath -e -- "$HOME" 2>/dev/null)" ]] || fail 'HOME must be an existing canonical directory'

SCRIPT_PATH="$(realpath -e -- "${BASH_SOURCE[0]}" 2>/dev/null)" || fail 'runner path is unavailable'
ROOT="$(cd -- "$(dirname -- "$SCRIPT_PATH")/../.." && pwd -P)" || fail 'repository root is unavailable'
[[ "$SCRIPT_PATH" == "$ROOT/$RUNNER_RELATIVE" ]] || fail 'runner must be invoked from its canonical repository path'

if [[ -z "${UIM_PHASE10B_CLEAN_ENV:-}" ]]; then
    exec /usr/bin/env -i \
        PATH=/usr/bin:/bin \
        HOME="$HOME" \
        LANG=C \
        UIM_PHASE10B_CLEAN_ENV=1 \
        "UIM_QA_PHASE10B_MIN_AVAILABLE_MB=$MIN_AVAILABLE_MB" \
        /bin/bash -p "$SCRIPT_PATH" "$@"
fi
[[ "${UIM_PHASE10B_CLEAN_ENV}" == 1 ]] || fail 'internal environment marker is invalid'
unset UIM_PHASE10B_CLEAN_ENV
readonly SCRIPT_PATH ROOT APPROVED_SOURCE_IDENTITY
readonly RUN_HOME="$HOME"
readonly MIN_AVAILABLE_MB
readonly -f fail
if [[ -n "$SINGLE_TEST_FILE" ]]; then
    SELECTED_TEST_FILES=("$SINGLE_TEST_FILE")
    RUN_PREFIX="phase10b-broad-single-$(basename -- "$SINGLE_TEST_FILE" .php)"
else
    SELECTED_TEST_FILES=("${TEST_FILES[@]}")
    RUN_PREFIX='phase10b-broad'
fi
readonly -a SELECTED_TEST_FILES
readonly RUN_PREFIX

readonly SOURCE_IDENTITY_TOOL="$ROOT/scripts/qa/phase10a-source-identity.py"
[[ -f "$SOURCE_IDENTITY_TOOL" && ! -L "$SOURCE_IDENTITY_TOOL" ]] || fail 'source identity tool is unavailable or unsafe'
runner_hash_before="$(/usr/bin/sha256sum -- "$SCRIPT_PATH" 2>/dev/null)" || fail 'cannot verify runner file'
runner_hash_before="${runner_hash_before%% *}"
identity_tool_hash_before="$(/usr/bin/sha256sum -- "$SOURCE_IDENTITY_TOOL" 2>/dev/null)" || fail 'cannot verify source identity tool'
identity_tool_hash_before="${identity_tool_hash_before%% *}"
/usr/bin/python3 -I "$SOURCE_IDENTITY_TOOL" verify "$ROOT" "$APPROVED_SOURCE_IDENTITY" || exit 2
check_available_memory
runner_hash_after="$(/usr/bin/sha256sum -- "$SCRIPT_PATH" 2>/dev/null)" || fail 'cannot reverify runner file'
identity_tool_hash_after="$(/usr/bin/sha256sum -- "$SOURCE_IDENTITY_TOOL" 2>/dev/null)" || fail 'cannot reverify source identity tool'
[[ "${runner_hash_after%% *}" == "$runner_hash_before" ]] || fail 'runner changed during source verification'
[[ "${identity_tool_hash_after%% *}" == "$identity_tool_hash_before" ]] || fail 'source identity tool changed during source verification'

for relative in "${SELECTED_TEST_FILES[@]}"; do
    test_path="$ROOT/$relative"
    [[ -f "$test_path" && ! -L "$test_path" ]] || fail 'a pinned PHPUnit test file is missing or unsafe'
    [[ "$(realpath -e -- "$test_path" 2>/dev/null)" == "$test_path" ]] || fail 'a pinned PHPUnit test path is non-canonical'
done
[[ " ${TEST_FILES[*]} " != *'tests/Feature/BatchDProtectedActionsTest.php'* ]] || fail 'Batch D selection is prohibited'
[[ " ${TEST_FILES[*]} " != *'tests/Feature/ErrorPagesTest.php'* ]] || fail 'ErrorPagesTest is isolated after an unresolved premature PHP process end'
[[ " ${TEST_FILES[*]} " != *'tests/Feature/Phase7PerformanceEvidenceTest.php'* ]] || fail 'Phase7PerformanceEvidenceTest is isolated because it creates 5000 rows and captures large exports under host memory pressure'
[[ " ${TEST_FILES[*]} " != *'tests/Feature/UatAuthorizationTest.php'* ]] || fail 'UAT fixture selection is prohibited'
[[ " ${TEST_FILES[*]} " != *'tests/Feature/UatEnvironmentTest.php'* ]] || fail 'UAT environment selection is prohibited'
[[ " ${TEST_FILES[*]} " != *'tests/Feature/AllCommitteeActivationTest.php'* ]] || fail 'demo committee fixture selection is prohibited'
[[ " ${TEST_FILES[*]} " != *'tests/Feature/DemoDataSeederTest.php'* ]] || fail 'demo seeder selection is prohibited'
[[ " ${TEST_FILES[*]} " != *'tests/Feature/DemoLoginTest.php'* ]] || fail 'demo login fixture selection is prohibited'
[[ " ${TEST_FILES[*]} " != *'tests/Unit/DisposableWorkspaceQaSeederTest.php'* ]] || fail 'cross-target seeder guard selection is prohibited'
[[ " ${TEST_FILES[*]} " != *'tests/Unit/DocumentsTestPreflightTest.php'* ]] || fail 'cross-target preflight stub selection is prohibited'

readonly SECRET_DIRECTORY="$RUN_HOME/$SECRET_DIRECTORY_SUFFIX"
[[ "$SECRET_DIRECTORY" == "$(realpath -e -- "$SECRET_DIRECTORY" 2>/dev/null)" ]] || fail 'private QA directory is missing or non-canonical'
[[ -d "$SECRET_DIRECTORY" && ! -L "$SECRET_DIRECTORY" ]] || fail 'private QA directory is missing or unsafe'
[[ "$(stat -c '%a:%u' -- "$SECRET_DIRECTORY" 2>/dev/null)" == "700:$(id -u)" ]] || fail 'private QA directory ownership or mode is invalid'
[[ ! -e "$SECRET_DIRECTORY/credentials.env.pending" && ! -L "$SECRET_DIRECTORY/credentials.env.pending" ]] || fail 'pending private credential handoff exists'
[[ ! -e "$SECRET_DIRECTORY/provision.sql" && ! -L "$SECRET_DIRECTORY/provision.sql" ]] || fail 'pending QA provisioning SQL exists'
readonly CHUNK_COUNT=$(( (${#SELECTED_TEST_FILES[@]} + CHUNK_SIZE - 1) / CHUNK_SIZE ))
for ((chunk_number = 1; chunk_number <= CHUNK_COUNT; chunk_number++)); do
    printf -v chunk_label '%02d' "$chunk_number"
    for extension in log junit.xml junit.xml.pending; do
        output_path="$SECRET_DIRECTORY/$RUN_PREFIX-chunk$chunk_label.$extension"
        [[ ! -e "$output_path" && ! -L "$output_path" ]] || fail 'a private Phase 10B chunk output already exists'
    done
done

readonly HANDOFF="$SECRET_DIRECTORY/credentials.env"
[[ -f "$HANDOFF" && ! -L "$HANDOFF" ]] || fail 'private credential handoff is missing or unsafe'
[[ "$(stat -c '%a:%u:%h:%s' -- "$HANDOFF" 2>/dev/null)" =~ ^600:$(id -u):1:[0-9]+$ ]] || fail 'private credential handoff ownership, mode, or link count is invalid'
handoff_size="$(stat -c '%s' -- "$HANDOFF" 2>/dev/null)" || fail 'cannot validate private credential handoff'
(( handoff_size > 0 && handoff_size <= 65536 )) || fail 'private credential handoff size is invalid'

handoff_fields="$(/usr/bin/python3 -I - "$HANDOFF" <<'PY'
import re
import sys
from pathlib import Path

consumed = {
    "APP_ENV",
    "DB_CONNECTION",
    "DB_HOST",
    "DB_PORT",
    "UIM_QA_EXPECTED_PORT",
    "UIM_QA_CONTAINER",
    "UIM_QA_VOLUME",
    "UIM_QA_NETWORK",
    "UIM_QA_IMAGE",
    "UIM_QA_SERVER_UUID",
    "UIM_QA_MYSQL_VERSION",
    "UIM_QA_PHPUNIT_DB",
    "UIM_QA_PHPUNIT_USERNAME",
    "UIM_QA_PHPUNIT_PASSWORD",
}
values = {}
try:
    content = Path(sys.argv[1]).read_bytes()
    text = content.decode("ascii")
except (OSError, UnicodeDecodeError):
    print("Refusing Phase 10B QA: private handoff is unreadable or malformed", file=sys.stderr)
    raise SystemExit(2)
if "\r" in text:
    print("Refusing Phase 10B QA: private handoff contains malformed line endings", file=sys.stderr)
    raise SystemExit(2)

for number, line in enumerate(text.splitlines(), start=1):
    if not line or line.startswith("#"):
        continue
    match = re.fullmatch(r"([A-Z][A-Z0-9_]*)=(.*)", line)
    if match is None:
        print(f"Refusing Phase 10B QA: malformed private handoff line {number}", file=sys.stderr)
        raise SystemExit(2)
    key, value = match.groups()
    if key not in consumed:
        continue
    if re.fullmatch(r"[A-Za-z0-9._:/@+-]+", value) is None:
        print(f"Refusing Phase 10B QA: malformed private handoff field {key}", file=sys.stderr)
        raise SystemExit(2)
    if key == "UIM_QA_PHPUNIT_PASSWORD" and re.fullmatch(r"[a-f0-9]{32}", value) is None:
        print(f"Refusing Phase 10B QA: malformed private handoff field {key}", file=sys.stderr)
        raise SystemExit(2)
    if key in values:
        if value != values[key]:
            print(f"Refusing Phase 10B QA: conflicting duplicate private handoff field {key}", file=sys.stderr)
            raise SystemExit(2)
        continue
    values[key] = value

missing = sorted(consumed - values.keys())
if missing:
    print(f"Refusing Phase 10B QA: missing private handoff field {missing[0]}", file=sys.stderr)
    raise SystemExit(2)
for key in sorted(consumed):
    print(f"{key}={values[key]}")
PY
)" || exit 2

while IFS='=' read -r variable value; do
    [[ -n "$variable" ]] || continue
    case " ${HANDOFF_FIELDS[*]} " in
        *" $variable "*) ;;
        *) fail 'credential parser returned an unexpected field name' ;;
    esac
    printf -v "$variable" '%s' "$value"
done <<< "$handoff_fields"
unset handoff_fields

for variable in "${HANDOFF_FIELDS[@]}"; do
    [[ -v "$variable" ]] || fail "missing required handoff field: $variable"
done
set -Eeuo pipefail
set +x
umask 077
IFS=$' \t\n'
trap - EXIT ERR DEBUG RETURN
PATH=/usr/bin:/bin
export PATH

[[ "${APP_ENV:-}" == testing ]] || fail 'handoff APP_ENV does not match testing mode'
[[ "${DB_CONNECTION:-}" == mysql && "${DB_HOST:-}" == 127.0.0.1 ]] || fail 'handoff database endpoint is not the approved loopback MySQL endpoint'
[[ "${DB_PORT:-}" == "$EXPECTED_PORT" && "${UIM_QA_EXPECTED_PORT:-}" == "$EXPECTED_PORT" ]] || fail 'handoff database port is not the approved port'
[[ "${UIM_QA_CONTAINER:-}" == "$EXPECTED_CONTAINER" ]] || fail 'handoff container does not match the approved QA container'
[[ "${UIM_QA_MYSQL_VERSION:-}" == "$EXPECTED_VERSION" ]] || fail 'handoff MySQL version does not match the approved version'
[[ "${UIM_QA_PHPUNIT_DB:-}" == "$EXPECTED_DATABASE" ]] || fail 'handoff schema does not match the disposable PHPUnit schema'
[[ "${UIM_QA_PHPUNIT_USERNAME:-}" == "$EXPECTED_USERNAME" ]] || fail 'handoff account does not match the approved PHPUnit account'
[[ -n "${UIM_QA_PHPUNIT_PASSWORD:-}" ]] || fail 'handoff PHPUnit credential is missing'
[[ "${UIM_QA_SERVER_UUID:-}" =~ ^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$ ]] || fail 'handoff server identity is malformed'
[[ "${UIM_QA_IMAGE:-}" =~ ^mysql:8\.0\.45@sha256:[0-9a-f]{64}$ ]] || fail 'handoff MySQL image reference is not digest-pinned'
[[ "${UIM_QA_VOLUME:-}" == "${EXPECTED_CONTAINER}-data" ]] || fail 'handoff data volume does not match the approved QA container'
[[ "${UIM_QA_NETWORK:-}" == "${EXPECTED_CONTAINER}-net" ]] || fail 'handoff network does not match the approved QA container'
[[ -z "${DATABASE_URL:-}${DB_URL:-}${DB_SOCKET:-}" ]] || fail 'database URL or socket overrides are prohibited'
[[ -z "${UIM_QA_ALLOW_SECURITY_AUDIT_NON_RESET:-}${UIM_QA_BATCHD_FUNCTIONAL:-}${UIM_QA_BATCHD_CONTEXT_DIAGNOSTIC:-}" ]] || fail 'conflicting QA execution mode is present'

phpunit_password="$UIM_QA_PHPUNIT_PASSWORD"
unset UIM_QA_PHPUNIT_PASSWORD

command -v docker >/dev/null 2>&1 || fail 'Docker is required to verify the approved QA container'
container_name="$(docker --host unix:///var/run/docker.sock inspect --format '{{.Name}}' "$EXPECTED_CONTAINER" 2>/dev/null)" || fail 'approved QA container is unavailable'
container_id="$(docker --host unix:///var/run/docker.sock inspect --format '{{.Id}}' "$EXPECTED_CONTAINER" 2>/dev/null)" || fail 'cannot verify approved QA container identity'
container_state="$(docker --host unix:///var/run/docker.sock inspect --format '{{.State.Running}}' "$EXPECTED_CONTAINER" 2>/dev/null)" || fail 'cannot verify approved QA container state'
container_image="$(docker --host unix:///var/run/docker.sock inspect --format '{{.Config.Image}}' "$EXPECTED_CONTAINER" 2>/dev/null)" || fail 'cannot verify approved QA container image'
container_volume="$(docker --host unix:///var/run/docker.sock inspect --format '{{range .Mounts}}{{if eq .Destination "/var/lib/mysql"}}{{.Name}}{{end}}{{end}}' "$EXPECTED_CONTAINER" 2>/dev/null)" || fail 'cannot verify approved QA data volume'
container_networks="$(docker --host unix:///var/run/docker.sock inspect --format '{{range $name, $network := .NetworkSettings.Networks}}{{$name}}={{$network.NetworkID}} {{end}}' "$EXPECTED_CONTAINER" 2>/dev/null)" || fail 'cannot verify approved QA network'
container_ports="$(docker --host unix:///var/run/docker.sock inspect --format '{{json .HostConfig.PortBindings}}' "$EXPECTED_CONTAINER" 2>/dev/null)" || fail 'cannot verify approved QA port binding'
[[ "$container_name" == "/$EXPECTED_CONTAINER" && "$container_state" == true ]] || fail 'approved QA container is stopped or has an unexpected identity'
[[ "$container_id" =~ ^[0-9a-f]{64}$ ]] || fail 'approved QA container identity is malformed'
[[ "$container_image" == "$UIM_QA_IMAGE" ]] || fail 'approved QA container image does not match the private handoff'
[[ "$container_volume" == "${EXPECTED_CONTAINER}-data" ]] || fail 'approved QA data volume mismatch'
network_id="$(docker --host unix:///var/run/docker.sock network inspect --format '{{.Id}}' "${EXPECTED_CONTAINER}-net" 2>/dev/null)" || fail 'approved QA network is unavailable'
network_properties="$(docker --host unix:///var/run/docker.sock network inspect --format '{{.Driver}} {{.Internal}} {{.Scope}}' "${EXPECTED_CONTAINER}-net" 2>/dev/null)" || fail 'cannot verify approved QA network properties'
network_members="$(docker --host unix:///var/run/docker.sock network inspect --format '{{range $id, $member := .Containers}}{{$id}} {{end}}' "${EXPECTED_CONTAINER}-net" 2>/dev/null)" || fail 'cannot verify approved QA network membership'
[[ "$network_id" =~ ^[0-9a-f]{64}$ && "$network_properties" == 'bridge false local' ]] || fail 'approved QA network properties do not match'
[[ "$container_networks" == "${EXPECTED_CONTAINER}-net=$network_id " && "$network_members" == "$container_id " ]] || fail 'approved QA container is not the sole member of its dedicated network'
if ! printf '%s' "$container_ports" | /usr/bin/python3 -I -c '
import json
import sys

try:
    ports = json.load(sys.stdin)
except (json.JSONDecodeError, TypeError):
    raise SystemExit(2)
expected = [{"HostIp": "127.0.0.1", "HostPort": "3316"}]
raise SystemExit(0 if ports == {"3306/tcp": expected} else 2)
'; then
    fail 'approved QA container is not published only on loopback port 3316'
fi

readonly APP_CONFIG_CACHE="$ROOT/storage/qa/phpunit-config.php"
[[ ! -e "$APP_CONFIG_CACHE" && ! -L "$APP_CONFIG_CACHE" ]] || fail 'Laravel configuration cache exists'
[[ ! -e "$ROOT/bootstrap/cache/config.php" && ! -L "$ROOT/bootstrap/cache/config.php" ]] || fail 'repository Laravel configuration cache exists'

readonly -a PREFLIGHT_ENV=(
    PATH=/usr/bin:/bin
    APP_ENV=testing
    DB_CONNECTION=mysql
    DB_HOST=127.0.0.1
    "DB_PORT=$EXPECTED_PORT"
    "DB_DATABASE=$EXPECTED_DATABASE"
    "DB_USERNAME=$EXPECTED_USERNAME"
    UIM_QA_ROLE=phpunit
    "UIM_QA_PORT=$EXPECTED_PORT"
    "UIM_QA_EXPECTED_PORT=$EXPECTED_PORT"
    "UIM_QA_PHPUNIT_DB=$EXPECTED_DATABASE"
    "UIM_QA_PHPUNIT_USERNAME=$EXPECTED_USERNAME"
    "UIM_QA_EXPECTED_CURRENT_USER=${EXPECTED_USERNAME}@%"
    "UIM_QA_SERVER_UUID=$UIM_QA_SERVER_UUID"
    "UIM_QA_MYSQL_VERSION=$EXPECTED_VERSION"
    "UIM_TEST_DISPOSABLE_DB=$EXPECTED_DATABASE"
    "APP_CONFIG_CACHE=$APP_CONFIG_CACHE"
    DATABASE_URL=
    DB_URL=
    DB_SOCKET=
)

readonly CHILD_LAUNCHER='
import os
import sys

try:
    mode = sys.argv[1]
    separator = sys.argv.index("--", 2)
    entries = sys.argv[2:separator]
    command = sys.argv[separator + 1:]
except (IndexError, ValueError):
    raise SystemExit(2)

allowed = {
    "PATH", "APP_ENV", "DB_CONNECTION", "DB_HOST", "DB_PORT", "DB_DATABASE",
    "DB_USERNAME", "DATABASE_URL", "DB_URL", "DB_SOCKET", "UIM_QA_ROLE",
    "UIM_QA_PORT", "UIM_QA_EXPECTED_PORT", "UIM_QA_PHPUNIT_DB",
    "UIM_QA_PHPUNIT_USERNAME", "UIM_QA_EXPECTED_CURRENT_USER",
    "UIM_QA_SERVER_UUID", "UIM_QA_MYSQL_VERSION", "UIM_TEST_DISPOSABLE_DB",
    "APP_CONFIG_CACHE", "UIM_UNIFIED_QA", "UIM_QA_ALLOW_MIGRATIONS",
    "UIM_QA_ALLOW_TESTS", "UIM_QA_PHASE10B_CHUNKED",
    "UIM_QA_EXPECTED_SOURCE_IDENTITY", "UIM_QA_PHASE10B_MIN_AVAILABLE_MB",
    "HOME", "UIM_QA_PHASE10B_OUTPUT_DIR", "UIM_QA_PHASE10B_PREFIX",
    "UIM_QA_PHASE10B_CHUNK_SIZE", "APP_MAINTENANCE_DRIVER", "BCRYPT_ROUNDS",
    "BROADCAST_CONNECTION", "CACHE_STORE", "MAIL_MAILER", "QUEUE_CONNECTION",
    "SESSION_DRIVER", "UIM_BROWSER_CHECK_ROUTES",
    "UIM_EMAIL_NOTIFICATIONS_ENABLED", "PULSE_ENABLED", "TELESCOPE_ENABLED",
    "NIGHTWATCH_ENABLED",
}

environment = {}
for entry in entries:
    key, separator, value = entry.partition("=")
    if not separator or key not in allowed or key in {"DB_PASSWORD", "APP_KEY"}:
        raise SystemExit(2)
    if key in environment:
        raise SystemExit(2)
    environment[key] = value

password = os.environ.get("DB_PASSWORD")
if not password or mode not in {"preflight", "phpunit"} or not command:
    raise SystemExit(2)
environment["DB_PASSWORD"] = password
if mode == "phpunit":
    app_key = os.environ.get("APP_KEY")
    if not app_key or "HOME" not in environment:
        raise SystemExit(2)
    environment["APP_KEY"] = app_key
elif "APP_KEY" in os.environ:
    raise SystemExit(2)

os.execve(command[0], command, environment)
'

run_isolated() {
    local mode="$1"
    shift
    local -a child_environment=()
    while [[ $# -gt 0 && "$1" != -- ]]; do
        child_environment+=("$1")
        shift
    done
    [[ $# -gt 0 ]] || fail 'isolated child command separator is missing'
    shift
    [[ $# -gt 0 ]] || fail 'isolated child command is missing'

    if [[ "$mode" == phpunit ]]; then
        DB_PASSWORD="$phpunit_password" APP_KEY="$app_key" \
            /usr/bin/python3 -I -c "$CHILD_LAUNCHER" "$mode" \
            "${child_environment[@]}" -- "$@"
    elif [[ "$mode" == preflight ]]; then
        DB_PASSWORD="$phpunit_password" \
            /usr/bin/python3 -I -c "$CHILD_LAUNCHER" "$mode" \
            "${child_environment[@]}" -- "$@"
    else
        fail 'isolated child mode is invalid'
    fi
}

check_available_memory
run_isolated preflight "${PREFLIGHT_ENV[@]}" -- "$ROOT/scripts/qa/preflight.sh"

command -v openssl >/dev/null 2>&1 || fail 'OpenSSL is required to create the temporary test key'
app_key="base64:$(/usr/bin/openssl rand -base64 32)" || fail 'temporary test key generation failed'
readonly -a PHPUNIT_ENV=(
    "${PREFLIGHT_ENV[@]}"
    UIM_UNIFIED_QA=1
    UIM_QA_ALLOW_MIGRATIONS=1
    UIM_QA_ALLOW_TESTS=1
    UIM_QA_PHASE10B_CHUNKED=1
    "UIM_QA_EXPECTED_SOURCE_IDENTITY=$APPROVED_SOURCE_IDENTITY"
    "UIM_QA_PHASE10B_MIN_AVAILABLE_MB=$MIN_AVAILABLE_MB"
    "HOME=$RUN_HOME"
    "UIM_QA_PHASE10B_OUTPUT_DIR=$SECRET_DIRECTORY"
    "UIM_QA_PHASE10B_PREFIX=$RUN_PREFIX"
    "UIM_QA_PHASE10B_CHUNK_SIZE=$CHUNK_SIZE"
    APP_MAINTENANCE_DRIVER=file
    BCRYPT_ROUNDS=4
    BROADCAST_CONNECTION=null
    CACHE_STORE=array
    MAIL_MAILER=array
    QUEUE_CONNECTION=sync
    SESSION_DRIVER=array
    UIM_BROWSER_CHECK_ROUTES=true
    UIM_EMAIL_NOTIFICATIONS_ENABLED=false
    PULSE_ENABLED=false
    TELESCOPE_ENABLED=false
    NIGHTWATCH_ENABLED=false
)

if ! printf '%s\n' "${PHPUNIT_ENV[@]}" | /usr/bin/python3 -I -c '
import sys
required = {
    "APP_ENV=testing",
    "APP_MAINTENANCE_DRIVER=file",
    "BCRYPT_ROUNDS=4",
    "BROADCAST_CONNECTION=null",
    "CACHE_STORE=array",
    "MAIL_MAILER=array",
    "QUEUE_CONNECTION=sync",
    "SESSION_DRIVER=array",
    "UIM_BROWSER_CHECK_ROUTES=true",
    "PULSE_ENABLED=false",
    "TELESCOPE_ENABLED=false",
    "NIGHTWATCH_ENABLED=false",
}
fields = set(sys.stdin.read().splitlines())
raise SystemExit(0 if required <= fields else 2)
'; then
    fail 'Phase 10B child environment does not match offline PHPUnit settings'
fi

check_available_memory
if run_isolated phpunit "${PHPUNIT_ENV[@]}" -- "$ROOT/scripts/qa/test-phpunit.sh" "${SELECTED_TEST_FILES[@]}"; then
    phpunit_status=0
else
    phpunit_status=$?
fi
printf 'Phase 10B chunk logs and JUnit reports: %s/%s-chunkNN.{log,junit.xml}\n' "$SECRET_DIRECTORY" "$RUN_PREFIX"
(( phpunit_status == 0 )) || exit "$phpunit_status"
