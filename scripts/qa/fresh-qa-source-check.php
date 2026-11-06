<?php

/** Source-only fixed-profile child. No application, credential, lock or PDO dispatch. */
try {
    require __DIR__.'/security-audit-bootstrap.php';
    SecurityAuditRuntime::assertStartup();
    SecurityAuditRuntime::approveSources();
    SecurityAuditRuntime::verifySources();
    require dirname(__DIR__, 2).'/vendor/autoload.php';
    require __DIR__.'/fresh-qa-baseline.php';
    $paths = FreshQaBaseline::review(dirname(__DIR__, 2));
    if (count($paths) !== 52) {
        throw new RuntimeException('Invalid source selection.');
    }
    SecurityAuditRuntime::verifySources();
    exit(0);
} catch (Throwable) {
    fwrite(STDERR, "Fresh QA source check refused.\n");
    exit(2);
}
