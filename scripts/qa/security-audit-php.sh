#!/bin/bash -p
set +x
set -euo pipefail
[[ "$-" == *p* && "${UIM_QA_ALLOW_SECURITY_AUDIT_NON_RESET:-}" == 1 ]] || exit 2
while IFS= read -r key; do
    case "$key" in
        PHP*|PYTHON*|LD_*|DYLD_*|BASH_ENV|ENV|GCONV_PATH|LOCPATH|GLIBC_TUNABLES) exit 2 ;;
    esac
done < <(builtin compgen -e)
case "$*" in
    'integrity'|'helper apply-and-test'|'helper verify-existing'|'preflight'|'tests') ;;
    # A-5 runner baseline only; the witness never passes this runner gate.
    'a5 baseline') ;;
    *) exit 2 ;;
esac
ROOT="$(builtin cd -- "${BASH_SOURCE[0]%/*}/../.." && builtin pwd -P)"
# -n ignores all php.ini/scan directories. No caller-supplied -d/-c/-z options.
# Explicit system modules retain the required Laravel/PHPUnit/MySQL functionality.
exec /usr/bin/php -n \
    -d auto_prepend_file= -d auto_append_file= \
    -d opcache.enable_cli=0 -d opcache.jit=0 \
    -d zend.exception_ignore_args=1 -d display_errors=0 \
    -d extension=/usr/lib/php/modules/bcmath.so \
    -d extension=/usr/lib/php/modules/curl.so \
    -d extension=/usr/lib/php/modules/iconv.so \
    -d extension=/usr/lib/php/modules/intl.so \
    -d extension=/usr/lib/php/modules/pdo_mysql.so \
    "$ROOT/scripts/qa/security-audit-bootstrap.php" "$@"
