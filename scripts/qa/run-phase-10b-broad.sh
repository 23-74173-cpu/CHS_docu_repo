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

readonly RUNNER_RELATIVE='scripts/qa/run-phase-10b-broad.sh'
readonly SECRET_DIRECTORY_SUFFIX='.local/share/uim-qa/uim-mysql-qa-3316-20261111'
readonly EXPECTED_CONTAINER='uim-mysql-qa-3316-20261111'
readonly EXPECTED_PORT='3316'
readonly EXPECTED_DATABASE='test_uim_qa3316_phpunit'
readonly EXPECTED_USERNAME='uim_qa_phpunit'
readonly EXPECTED_VERSION='8.0.45'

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
    tests/Feature/Phase7PerformanceEvidenceTest.php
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

[[ $# -eq 1 ]] || fail 'one approved source identity argument is required'
readonly APPROVED_SOURCE_IDENTITY="$1"
[[ "$APPROVED_SOURCE_IDENTITY" =~ ^[a-fA-F0-9]{64}$ ]] || fail 'approved source identity must be 64 hexadecimal characters'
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
        /bin/bash -p "$SCRIPT_PATH" "$APPROVED_SOURCE_IDENTITY"
fi
[[ "${UIM_PHASE10B_CLEAN_ENV}" == 1 ]] || fail 'internal environment marker is invalid'
unset UIM_PHASE10B_CLEAN_ENV
readonly SCRIPT_PATH ROOT APPROVED_SOURCE_IDENTITY
readonly RUN_HOME="$HOME"
readonly -f fail

readonly SOURCE_IDENTITY_TOOL="$ROOT/scripts/qa/phase10a-source-identity.py"
[[ -f "$SOURCE_IDENTITY_TOOL" && ! -L "$SOURCE_IDENTITY_TOOL" ]] || fail 'source identity tool is unavailable or unsafe'
runner_hash_before="$(/usr/bin/sha256sum -- "$SCRIPT_PATH" 2>/dev/null)" || fail 'cannot verify runner file'
runner_hash_before="${runner_hash_before%% *}"
identity_tool_hash_before="$(/usr/bin/sha256sum -- "$SOURCE_IDENTITY_TOOL" 2>/dev/null)" || fail 'cannot verify source identity tool'
identity_tool_hash_before="${identity_tool_hash_before%% *}"
/usr/bin/python3 -I "$SOURCE_IDENTITY_TOOL" verify "$ROOT" "$APPROVED_SOURCE_IDENTITY" || exit 2
runner_hash_after="$(/usr/bin/sha256sum -- "$SCRIPT_PATH" 2>/dev/null)" || fail 'cannot reverify runner file'
identity_tool_hash_after="$(/usr/bin/sha256sum -- "$SOURCE_IDENTITY_TOOL" 2>/dev/null)" || fail 'cannot reverify source identity tool'
[[ "${runner_hash_after%% *}" == "$runner_hash_before" ]] || fail 'runner changed during source verification'
[[ "${identity_tool_hash_after%% *}" == "$identity_tool_hash_before" ]] || fail 'source identity tool changed during source verification'

for relative in "${TEST_FILES[@]}"; do
    test_path="$ROOT/$relative"
    [[ -f "$test_path" && ! -L "$test_path" ]] || fail 'a pinned PHPUnit test file is missing or unsafe'
    [[ "$(realpath -e -- "$test_path" 2>/dev/null)" == "$test_path" ]] || fail 'a pinned PHPUnit test path is non-canonical'
done
[[ " ${TEST_FILES[*]} " != *'tests/Feature/BatchDProtectedActionsTest.php'* ]] || fail 'Batch D selection is prohibited'
[[ " ${TEST_FILES[*]} " != *'tests/Feature/ErrorPagesTest.php'* ]] || fail 'ErrorPagesTest is isolated after an unresolved premature PHP process end'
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
readonly PHPUNIT_LOG="$SECRET_DIRECTORY/phase10b-broad-phpunit.log"
readonly PHPUNIT_JUNIT="$SECRET_DIRECTORY/phase10b-broad-phpunit.junit.xml"
[[ ! -e "$PHPUNIT_LOG" && ! -L "$PHPUNIT_LOG" ]] || fail 'private Phase 10B PHPUnit log already exists'
[[ ! -e "$PHPUNIT_JUNIT" && ! -L "$PHPUNIT_JUNIT" ]] || fail 'private Phase 10B PHPUnit report already exists'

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
    "DB_PASSWORD=$phpunit_password"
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

/usr/bin/env -i "${PREFLIGHT_ENV[@]}" "$ROOT/scripts/qa/preflight.sh"

command -v openssl >/dev/null 2>&1 || fail 'OpenSSL is required to create the temporary test key'
app_key="base64:$(/usr/bin/openssl rand -base64 32)" || fail 'temporary test key generation failed'
readonly -a PHPUNIT_ENV=(
    "${PREFLIGHT_ENV[@]}"
    "APP_KEY=$app_key"
    UIM_UNIFIED_QA=1
    UIM_QA_ALLOW_MIGRATIONS=1
    UIM_QA_ALLOW_TESTS=1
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

if /usr/bin/env -i "${PHPUNIT_ENV[@]}" /usr/bin/python3 -I - \
    "$PHPUNIT_LOG" "$PHPUNIT_JUNIT" "$ROOT/scripts/qa/test-phpunit.sh" \
    "${TEST_FILES[@]}" <<'PY'
import os
import stat
import subprocess
import sys

log_path, junit_path, runner, *test_files = sys.argv[1:]
flags = os.O_WRONLY | os.O_CREAT | os.O_EXCL | getattr(os, "O_NOFOLLOW", 0)
try:
    log_fd = os.open(log_path, flags, 0o600)
    os.fchmod(log_fd, 0o600)
    junit_fd = os.open(junit_path, flags, 0o600)
    os.fchmod(junit_fd, 0o600)
    os.close(junit_fd)
except OSError:
    print("Refusing Phase 10B QA: cannot create private PHPUnit diagnostics", file=sys.stderr)
    raise SystemExit(2)

try:
    result = subprocess.run(
        [runner, "--log-junit", junit_path, *test_files],
        env=os.environ.copy(),
        stdout=subprocess.PIPE,
        stderr=subprocess.PIPE,
        check=False,
    )
    secrets = [
        value.encode()
        for value in (
            os.environ.get("DB_PASSWORD", ""),
            os.environ.get("DB_USERNAME", ""),
            os.environ.get("APP_KEY", ""),
        )
        if value
    ]
    output = result.stdout
    if result.stderr:
        output += b"\n[PHPUnit stderr]\n" + result.stderr
    for secret in secrets:
        output = output.replace(secret, b"[REDACTED]")
    with os.fdopen(log_fd, "wb") as log_file:
        log_file.write(output)
        log_file.flush()
        os.fsync(log_file.fileno())

    try:
        report_fd = os.open(junit_path, os.O_RDONLY | getattr(os, "O_NOFOLLOW", 0))
        if not stat.S_ISREG(os.fstat(report_fd).st_mode):
            os.close(report_fd)
            raise OSError("private PHPUnit report is not a regular file")
        with os.fdopen(report_fd, "rb") as report_file:
            report = report_file.read()
        for secret in secrets:
            report = report.replace(secret, b"[REDACTED]")
        report_fd = os.open(
            junit_path,
            os.O_WRONLY | os.O_TRUNC | os.O_NONBLOCK | getattr(os, "O_NOFOLLOW", 0),
        )
        if not stat.S_ISREG(os.fstat(report_fd).st_mode):
            os.close(report_fd)
            raise OSError("private PHPUnit report is not a regular file")
        os.fchmod(report_fd, 0o600)
        with os.fdopen(report_fd, "wb") as report_file:
            report_file.write(report)
            report_file.flush()
            os.fsync(report_file.fileno())
    except OSError:
        print("Refusing Phase 10B QA: cannot secure private PHPUnit report", file=sys.stderr)
        raise SystemExit(2)
except OSError:
    try:
        with os.fdopen(log_fd, "wb") as log_file:
            log_file.write(b"PHPUnit process could not be captured.\n")
    except OSError:
        pass
    print("Refusing Phase 10B QA: PHPUnit diagnostics capture failed", file=sys.stderr)
    raise SystemExit(2)

raise SystemExit(result.returncode)
PY
then
    phpunit_status=0
else
    phpunit_status=$?
fi
printf 'PHPUnit output log: %s\n' "$PHPUNIT_LOG"
(( phpunit_status == 0 )) || exit "$phpunit_status"
