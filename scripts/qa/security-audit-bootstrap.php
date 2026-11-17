<?php

/** No Composer/Laravel code may load before this isolated, independently pinned gate. */
final class SecurityAuditRuntime
{
    public const ROOTS = ['app', 'bootstrap', 'config', 'database', 'resources', 'routes', 'scripts/qa', 'tests', 'vendor'];

    public const REQUIRED = [
        'composer.json', 'composer.lock', 'artisan', 'bootstrap/app.php', 'bootstrap/providers.php',
        'config/app.php', 'config/database.php', 'config/cache.php', 'config/session.php',
        'config/queue.php', 'config/logging.php', 'routes/console.php', 'routes/web.php', 'routes/api.php',
        'scripts/qa/security-audit-bootstrap.php', 'scripts/qa/security-audit-php.sh',
        'scripts/qa/security-audit-console.php', 'scripts/qa/test-security-audit.sh', 'scripts/qa/preflight.sh',
        'tests/TestCase.php', 'tests/Feature/SecurityAuditTest.php', 'tests/Feature/SecurityAuditPolicyTest.php',
        'vendor/autoload.php', 'vendor/bin/phpunit', 'vendor/phpunit/phpunit/phpunit', 'vendor/composer/autoload_real.php',
        'vendor/composer/autoload_static.php', 'vendor/composer/installed.json',
    ];

    public const MODULES = ['bcmath', 'curl', 'iconv', 'intl', 'pdo_mysql'];

    public const BUILTIN = ['Core', 'date', 'lexbor', 'uri', 'pcre', 'zlib', 'ctype', 'json', 'SPL',
        'fileinfo', 'filter', 'hash', 'session', 'mbstring', 'Zend OPcache', 'pcntl', 'standard',
        'libxml', 'PDO', 'openssl', 'posix', 'random', 'readline', 'Reflection', 'dom', 'SimpleXML',
        'tokenizer', 'Phar', 'xml', 'xmlreader', 'xmlwriter', 'mysqlnd'];

    /** @var array<string, string> */
    private static array $approved = [];

    private static function check(bool $condition): void
    {
        if (! $condition) {
            throw new RuntimeException('Isolated QA runtime/source verification refused.');
        }
    }

    /** @param array<string, string> $environment */
    public static function assertEnvironment(array $environment): void
    {
        foreach ($environment as $key => $value) {
            self::check(! preg_match('/\A(?:PHP|PYTHON|LD_|DYLD_)/', $key));
            self::check(! in_array($key, ['BASH_ENV', 'ENV', 'GCONV_PATH', 'LOCPATH', 'GLIBC_TUNABLES'], true));
        }
    }

    public static function assertStartup(): void
    {
        self::assertEnvironment(getenv());
        self::check(PHP_SAPI === 'cli' && realpath(PHP_BINARY) === realpath('/usr/bin/php'));
        self::check(php_ini_loaded_file() === false && php_ini_scanned_files() === false);
        self::check(ini_get('auto_prepend_file') === '' && ini_get('auto_append_file') === '');
        self::check(ini_get('opcache.enable_cli') === '0' && ini_get('opcache.jit') === '0');
        self::check(ini_get('zend.exception_ignore_args') === '1');
        foreach (['PDO', 'dom', 'SimpleXML', 'mbstring', 'tokenizer', 'xml', 'xmlwriter', 'posix', ...self::MODULES] as $extension) {
            self::check(extension_loaded($extension));
        }
        // Other dynamic modules are not an implicit part of the approved runtime.
        $loaded = get_loaded_extensions();
        $expected = [...self::BUILTIN, ...self::MODULES];
        sort($loaded);
        sort($expected);
        self::check($loaded === $expected);
    }

    /** @return array<string, string> Relative path => content SHA-256, sorted bytewise. */
    public static function sourceManifest(string $root): array
    {
        clearstatcache(true);
        self::check(realpath($root) === $root && is_dir($root));
        $files = [];
        foreach (self::ROOTS as $directory) {
            $path = $root.'/'.$directory;
            self::check(is_dir($path) && ! is_link($path) && realpath($path) === $path);
            $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST);
            foreach ($iterator as $entry) {
                self::check(! $entry->isLink());
                $name = substr($entry->getPathname(), strlen($root) + 1);
                // Refuse misplaced private inputs without reading or excluding them.
                self::check(preg_match('~(?:\A|/)(?:\.env(?:\.[^/]*)?|credentials\.env(?:\.[^/]*)?|\.auth|storage)(?:/|\z)~', $name) === 0);
                self::check(preg_match('/[\x00-\x1f\x7f]/', $name) === 0);
                if ($entry->isDir()) {
                    continue;
                }
                self::check($entry->isFile());
                // Inventory all regular bytes, not a filename/execute-bit heuristic.
                $files[$name] = self::sourceDigest($entry->getPathname());
            }
        }
        foreach (self::REQUIRED as $name) {
            $path = $root.'/'.$name;
            self::check(is_file($path) && ! is_link($path) && realpath($path) === $path);
            $files[$name] = self::sourceDigest($path);
        }
        ksort($files, SORT_STRING);

        return $files;
    }

    private static function sourceDigest(string $path): string
    {
        self::check(is_readable($path));
        $digest = @hash_file('sha256', $path);
        self::check(is_string($digest) && preg_match('/\A[a-f0-9]{64}\z/D', $digest) === 1);

        return $digest;
    }

    /** @param array<string, string> $manifest */
    public static function manifestFingerprint(array $manifest): string
    {
        ksort($manifest, SORT_STRING);
        $context = hash_init('sha256');
        hash_update($context, "uim-qa-source-v3\n");
        foreach ($manifest as $name => $digest) {
            self::check(is_string($name) && preg_match('/\A[a-f0-9]{64}\z/D', $digest) === 1);
            hash_update($context, $name."\0".$digest."\n");
        }

        return hash_final($context);
    }

    public static function fingerprint(string $root): string
    {
        return self::manifestFingerprint(self::sourceManifest($root));
    }

    public static function approveSources(): void
    {
        $expected = getenv('UIM_QA_APPROVED_SOURCE_SHA256');
        self::check(is_string($expected) && preg_match('/\A[a-f0-9]{64}\z/D', $expected) === 1);
        self::$approved = self::sourceManifest(dirname(__DIR__, 2));
        self::check(hash_equals($expected, self::manifestFingerprint(self::$approved)));
    }

    /** @param array<string, string> $approved */
    public static function assertSourceSnapshot(string $root, array $approved): void
    {
        self::check($approved !== []);
        $current = self::sourceManifest($root);
        ksort($approved, SORT_STRING);
        self::check($current === $approved);
    }

    /** Recheck the whole immutable closure before a migration or executable dispatch. */
    public static function verifySources(): void
    {
        self::assertSourceSnapshot(dirname(__DIR__, 2), self::$approved);
        self::verifyIncluded();
    }

    /** Only Laravel-generated PHP array data, never arbitrary runtime PHP. */
    public static function assertGeneratedData(string $path): void
    {
        self::check(is_file($path) && ! is_link($path) && fileowner($path) === posix_getuid() && (fileperms($path) & 0777) === 0600);
        foreach (token_get_all(file_get_contents($path), TOKEN_PARSE) as $token) {
            if (is_array($token)) {
                self::check(in_array($token[0], [T_OPEN_TAG, T_RETURN, T_ARRAY, T_CONSTANT_ENCAPSED_STRING, T_LNUMBER, T_WHITESPACE, T_DOUBLE_ARROW], true)
                    || ($token[0] === T_STRING && in_array(strtolower($token[1]), ['true', 'false', 'null'], true)));
            } else {
                self::check(in_array($token, ['(', ')', '[', ']', ',', ';'], true));
            }
        }
    }

    /** @param array<string, string> $manifest @param list<string> $included */
    public static function assertIncluded(string $root, array $manifest, array $included): void
    {
        foreach ($included as $path) {
            if (str_starts_with($path, 'phar://')) {
                self::check(preg_match('~\Aphar://(.+?\.phar)(?:/|$)~D', $path, $match) === 1);
                $path = $match[1];
            }
            $resolved = realpath($path);
            self::check($resolved !== false);
            $runtime = getenv('UIM_QA_SECURITY_AUDIT_RUNTIME_DIR');
            if (is_string($runtime) && in_array($resolved, [$runtime.'/packages.php', $runtime.'/services.php'], true)) {
                self::assertGeneratedData($resolved);

                continue;
            }
            self::check(str_starts_with($resolved, $root.'/'));
            $name = substr($resolved, strlen($root) + 1);
            self::check(isset($manifest[$name]) && hash_equals($manifest[$name], hash_file('sha256', $resolved)));
        }
    }

    public static function verifyIncluded(): void
    {
        self::check(self::$approved !== []);
        self::assertIncluded(dirname(__DIR__, 2), self::$approved, get_included_files());
    }
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    ini_set('display_errors', '0');
    try {
        SecurityAuditRuntime::assertStartup();
        SecurityAuditRuntime::approveSources();
        $arguments = array_slice($argv, 1);
        // Used before handoff/lock access. Never autoload, bootstrap or open PDO.
        if ($arguments === ['integrity']) {
            exit(0);
        }
        require dirname(__DIR__, 2).'/vendor/autoload.php';
        require __DIR__.'/security-audit-console.php';
        SecurityAuditRuntime::verifyIncluded();
        register_shutdown_function(static function (): void {
            try {
                SecurityAuditRuntime::verifyIncluded();
            } catch (Throwable) {
                fwrite(STDERR, "QA dependency boundary refused; private evidence retained.\n");
                exit(2);
            }
        });
        if ($arguments === ['tests']) {
            SecurityAuditQa::runTests();
        } elseif ($arguments === ['preflight']) {
            SecurityAuditQa::preflight();
        } elseif (count($arguments) === 2 && $arguments[0] === 'helper' && in_array($arguments[1], ['apply-and-test', 'verify-existing'], true)) {
            SecurityAuditQa::run(['run', $arguments[1]]);
        } elseif (count($arguments) === 2 && $arguments[0] === 'a5' && in_array($arguments[1], ['baseline', 'witness-pre-run', 'witness-post-run', 'witness-post-verify'], true)) {
            // Phase 8.10 A-5/A-7: reviewed baseline load or witness collection; approves nothing.
            require __DIR__.'/qa3316-a5-baseline.php';
            SecurityAuditRuntime::verifyIncluded();
            Qa3316A5Baseline::dispatch($arguments[1]);
        } else {
            throw new RuntimeException('Unsupported QA dispatch.');
        }
    } catch (Throwable) {
        fwrite(STDERR, "Isolated QA bootstrap refused; no retry or cleanup attempted.\n");
        exit(2);
    }
}
