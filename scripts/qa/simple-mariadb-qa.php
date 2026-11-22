<?php

use App\Support\IsolatedQaContactProvider;
use Illuminate\Cache\ArrayStore;
use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\Connection;
use Illuminate\Database\Connectors\ConnectionFactory;
use Illuminate\Database\DatabaseManager;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Migrations\DatabaseMigrationRepository;
use Illuminate\Database\Migrations\Migrator;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Http;

require_once dirname(__DIR__, 2).'/vendor/autoload.php';

/** Separate conventional functional-QA context; no imports of the H5 coordinators. */
final class SimpleMariaDbQa
{
    public const SCHEMA = 'test_uim_h5_simple_phpunit';

    public const CLASSES = ['Tests\\Feature\\SecurityAuditTest', 'Tests\\Feature\\FolderDmsTest', 'PersonalFolderTest'];

    public static function check(bool $condition): void
    {
        if (! $condition) {
            throw new RuntimeException('Simple MariaDB QA boundary refused; preserve partial state.');
        }
    }

    public static function runtime(): string
    {
        $path = (string) getenv('UIM_SIMPLE_MARIADB_QA');
        self::check(preg_match('~\A/tmp/opencode/h5-simple-[a-zA-Z0-9_]+\z~D', $path) === 1);
        self::check(realpath($path) === $path && (fileperms($path) & 0777) === 0700 && fileowner($path) === posix_getuid());

        return $path;
    }

    /** @return array<string, mixed> */
    public static function configuration(): array
    {
        $role = getenv('UIM_SIMPLE_QA_ROLE');
        self::check(in_array($role, ['migrator', 'phpunit'], true));
        self::check(is_string(getenv('DB_PASSWORD')) && preg_match('/\A[0-9a-f]{48}\z/D', getenv('DB_PASSWORD')) === 1);

        return ['default' => 'mariadb', 'migrations' => ['table' => 'migrations', 'update_date_on_publish' => true], 'connections' => ['mariadb' => [
            'driver' => 'mariadb', 'host' => '127.0.0.1', 'port' => '3317',
            'database' => self::SCHEMA, 'username' => 'uim_h5_simple_'.$role, 'password' => getenv('DB_PASSWORD'),
            'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci', 'prefix' => '',
            'strict' => true, 'timezone' => '+00:00', 'engine' => 'InnoDB',
        ]]];
    }

    public static function assertConnection(Connection $connection): void
    {
        self::check($connection->getConfig() === self::configuration()['connections']['mariadb'] + ['name' => 'mariadb']);
        $identity = $connection->selectOne('SELECT DATABASE() db, CURRENT_USER() account, VERSION() version, @@session.time_zone tz, @@session.check_constraint_checks checks, @@session.sql_mode modes');
        self::check($identity->db === self::SCHEMA && $identity->account === 'uim_h5_simple_'.getenv('UIM_SIMPLE_QA_ROLE').'@%');
        self::check(str_starts_with($identity->version, '13.0.2-MariaDB') && $identity->tz === '+00:00' && (int) $identity->checks === 1);
        self::check(in_array('STRICT_TRANS_TABLES', explode(',', $identity->modes), true));
        $scoped = false;
        foreach ($connection->select('SHOW GRANTS FOR CURRENT_USER()') as $row) {
            $grant = str_replace('\\_', '_', (string) array_values((array) $row)[0]);
            self::check(! str_contains($grant, 'WITH GRANT OPTION'));
            if (str_contains($grant, ' ON `'.self::SCHEMA.'`.* TO ')) {
                $scoped = true;
                if (getenv('UIM_SIMPLE_QA_ROLE') === 'phpunit') {
                    self::check(str_starts_with($grant, 'GRANT SELECT, INSERT, UPDATE, DELETE, DROP ON '));
                }
            } else {
                self::check(str_starts_with($grant, 'GRANT USAGE ON *.* TO '));
            }
        }
        self::check($scoped);
    }

    public static function application(string $class): Application
    {
        self::check(in_array($class, self::CLASSES, true) && getenv('UIM_SIMPLE_QA_ROLE') === 'phpunit');
        $runtime = self::runtime();
        $app = require dirname(__DIR__, 2).'/bootstrap/app.php';
        $app->useEnvironmentPath($runtime);
        $app->useStoragePath($runtime);
        $app->afterBootstrapping(LoadConfiguration::class, function ($app): void {
            $app['config']->set('database', self::configuration());
        });
        $app->make(Kernel::class)->bootstrap();
        self::check($app->environment('testing') && ! $app->configurationIsCached());
        Http::preventStrayRequests();
        $connection = $app['db']->connection();
        self::assertConnection($connection);
        $expected = array_map(fn ($path) => basename($path, '.php'), glob(dirname(__DIR__, 2).'/database/migrations/*.php'));
        sort($expected);
        $actual = $connection->table('migrations')->orderBy('migration')->pluck('migration')->all();
        self::check($actual === $expected);
        // Already migrated by the distinct account; avoid the trait's migrate:fresh.
        RefreshDatabaseState::$migrated = true;

        return $app;
    }

    public static function migrate(): void
    {
        self::check(getenv('UIM_SIMPLE_QA_ROLE') === 'migrator');
        $container = new Container;
        Container::setInstance($container);
        $container->instance('env', 'testing');
        $container->instance('config', new Repository([
            'app' => ['env' => 'testing'], 'database' => self::configuration(),
            'cache' => ['default' => 'array'], 'committees' => require dirname(__DIR__, 2).'/config/committees.php',
        ]));
        $container['config']->set('committees.allow_demo', false);
        $manager = new DatabaseManager($container, new ConnectionFactory($container));
        $container->instance('db', $manager);
        $container->bind('db.schema', fn () => $manager->connection()->getSchemaBuilder());
        $container->instance('cache', new Illuminate\Cache\Repository(new ArrayStore));
        Facade::setFacadeApplication($container);
        Model::setConnectionResolver($manager);
        Model::unsetEventDispatcher();
        $connection = $manager->connection();
        self::assertConnection($connection);
        self::check($connection->getSchemaBuilder()->getTables() === []);
        $repository = new DatabaseMigrationRepository($manager, 'migrations');
        $migrator = new Migrator($repository, $manager, new Filesystem);
        $repository->createRepository();
        IsolatedQaContactProvider::scope($container, function () use ($migrator): void {
            $migrator->run([dirname(__DIR__, 2).'/database/migrations']);
        });
        self::check($connection->table('users')->count() === 0);
        foreach ($connection->table('council_contacts')->pluck('email') as $email) {
            self::check(str_ends_with($email, '@example.invalid'));
        }
        echo 'Laravel migrations applied: '.count($repository->getRan()).PHP_EOL;
    }
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    try {
        $runtime = SimpleMariaDbQa::runtime();
        date_default_timezone_set('UTC');
        foreach (['APP_ENV' => 'testing', 'APP_KEY' => 'base64:'.base64_encode(random_bytes(32)),
            'APP_CONFIG_CACHE' => $runtime.'/config.php', 'APP_SERVICES_CACHE' => $runtime.'/services.php',
            'APP_PACKAGES_CACHE' => $runtime.'/packages.php', 'APP_ROUTES_CACHE' => $runtime.'/routes.php',
            'VIEW_COMPILED_PATH' => $runtime.'/framework/views', 'CACHE_STORE' => 'array',
            'MAIL_MAILER' => 'array', 'QUEUE_CONNECTION' => 'sync', 'SESSION_DRIVER' => 'array',
            'LOG_CHANNEL' => 'single', 'BCRYPT_ROUNDS' => '4', 'DB_CONNECTION' => 'mariadb',
            'DB_HOST' => '127.0.0.1', 'DB_PORT' => '3317', 'DB_DATABASE' => SimpleMariaDbQa::SCHEMA,
        ] as $key => $value) {
            putenv($key.'='.$value);
            $_ENV[$key] = $_SERVER[$key] = $value;
        }
        if (($argv[1] ?? '') === 'migrate') {
            SimpleMariaDbQa::migrate();
        } else {
            SimpleMariaDbQa::check(($argv[1] ?? '') === 'test');
            exit((new PHPUnit\TextUI\Application)->run(['phpunit', '--no-configuration', '--do-not-cache-result',
                '--log-junit', $runtime.'/phpunit.xml',
                dirname(__DIR__, 2).'/tests/Feature/SecurityAuditTest.php',
                dirname(__DIR__, 2).'/tests/Feature/FolderDmsTest.php',
                dirname(__DIR__, 2).'/tests/Feature/PersonalFolderTest.php',
            ]));
        }
    } catch (Throwable $error) {
        fwrite(STDERR, 'Simple MariaDB QA stopped: '.$error::class.' code '.$error->getCode()."; preserve private logs and resources.\n");
        exit(2);
    }
}
