<?php

namespace Tests\Unit;

use App\Services\ContactDirectory;
use App\Support\IsolatedQaContactProvider;
use Illuminate\Cache\ArrayStore;
use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\ConnectionResolverInterface;
use Illuminate\Database\Connectors\ConnectionFactory;
use Illuminate\Database\Connectors\MySqlConnector;
use Illuminate\Database\Console\Migrations\MigrateCommand;
use Illuminate\Database\DatabaseManager;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Migrations\MigrationRepositoryInterface;
use Illuminate\Database\Migrations\Migrator;
use Illuminate\Database\Schema\SchemaState;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Facade;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;
use RuntimeException;

#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class FreshQaBaselineSourceTest extends TestCase
{
    private ?Container $previous;

    protected function setUp(): void
    {
        $this->previous = Container::getInstance();
        $this->assertTrue(class_exists(IsolatedQaContactProvider::class), 'Scoped provider is not implemented.');
        require_once dirname(__DIR__, 2).'/scripts/qa/fresh-qa-baseline.php';
    }

    protected function tearDown(): void
    {
        Container::setInstance($this->previous);
    }

    private function isolated(): Container
    {
        $container = new Container;
        $container->instance('env', 'testing');
        $container->instance('config', new Repository([
            'app' => ['env' => 'testing'],
            'cache' => ['default' => 'array'],
            'committees' => ['allow_demo' => false],
        ]));
        Container::setInstance($container);

        return $container;
    }

    public function test_synthetic_records_are_deterministic_and_preserve_recipient_shape(): void
    {
        $container = $this->isolated();
        $read = fn (): array => IsolatedQaContactProvider::scope($container, ContactDirectory::authoritative(...));
        $rows = $read();
        $this->assertSame($rows, $read());
        $this->assertCount(4, $rows);
        $this->assertSame('council', $rows[0]['key']);
        $this->assertCount(4, array_unique(array_column($rows, 'key')));
        foreach ($rows as $row) {
            $this->assertStringEndsWith('@example.invalid', $row['email']);
            $this->assertStringStartsWith('SYNTHETIC QA', $row['name']);
            $this->assertSame('verified', $row['status']);
            $this->assertSame('SYNTHETIC QA ONLY — not a real contact.', $row['verification_note']);
            $this->assertNotEmpty($row['assignments']);
        }
        IsolatedQaContactProvider::scope($container, function () use ($rows): void {
            $this->assertSame('qa-cfim', ContactDirectory::keyForName($rows[1]['name']));
            $this->assertNull(ContactDirectory::keyForName('not-a-contact'));
        });
    }

    public function test_unscoped_isolated_container_cannot_fall_back_to_real_contacts(): void
    {
        $this->isolated();
        $this->expectException(RuntimeException::class);
        ContactDirectory::authoritative();
    }

    public function test_unchanged_sync_upserts_only_synthetic_rows_without_a_database(): void
    {
        $container = $this->isolated();
        $database = new class
        {
            public array $rows = [];

            public function table(string $table): self
            {
                if ($table !== 'council_contacts') {
                    throw new RuntimeException('Unexpected table.');
                }

                return $this;
            }

            public function upsert(array $rows, array $unique, array $updates): void
            {
                if ($unique !== ['key'] || ! in_array('assignments', $updates, true)) {
                    throw new RuntimeException('Recipient upsert contract changed.');
                }
                $this->rows = $rows;
            }
        };
        $cache = new class
        {
            public function forget(string $key): void {}
        };
        $previous = Facade::getFacadeApplication();
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($container);
        $container->instance('db', $database);
        $container->instance('cache', $cache);
        try {
            IsolatedQaContactProvider::scope($container, ContactDirectory::sync(...));
            $this->assertCount(4, $database->rows);
            foreach ($database->rows as $row) {
                $this->assertStringEndsWith('@example.invalid', $row['email']);
                $this->assertSame('verified', $row['status']);
                $this->assertIsArray(json_decode($row['assignments'], true, flags: JSON_THROW_ON_ERROR));
                $this->assertNotNull($row['created_at']);
            }
        } finally {
            Facade::clearResolvedInstances();
            Facade::setFacadeApplication($previous);
        }
    }

    public function test_scope_is_removed_after_exception_without_allowing_fallback(): void
    {
        $container = $this->isolated();
        try {
            IsolatedQaContactProvider::scope($container, function (): void {
                throw new RuntimeException('synthetic failure');
            });
        } catch (RuntimeException $exception) {
            $this->assertSame('synthetic failure', $exception->getMessage());
        }
        $this->expectException(RuntimeException::class);
        ContactDirectory::authoritative();
    }

    public function test_application_containers_cannot_activate_synthetic_contacts(): void
    {
        // Exercise the real type without its constructor/providers/application boot.
        $container = (new \ReflectionClass(Application::class))->newInstanceWithoutConstructor();
        $container->instance('env', 'testing');
        Container::setInstance($container);
        $this->expectException(RuntimeException::class);
        IsolatedQaContactProvider::scope($container, fn () => null);
    }

    public function test_production_environment_is_rejected_before_callback(): void
    {
        $container = $this->isolated();
        $container->instance('env', 'production');
        $this->expectException(RuntimeException::class);
        IsolatedQaContactProvider::scope($container, fn () => $this->fail('Must not execute.'));
    }

    public function test_provider_revalidates_context_on_every_read(): void
    {
        $container = $this->isolated();
        $this->expectException(RuntimeException::class);
        IsolatedQaContactProvider::scope($container, function () use ($container): void {
            $container['config']->set('cache.default', 'database');
            ContactDirectory::authoritative();
        });
    }

    public function test_container_switch_does_not_restore_real_directory_inside_scope(): void
    {
        $container = $this->isolated();
        $this->expectException(RuntimeException::class);
        IsolatedQaContactProvider::scope($container, function (): void {
            Container::setInstance(new class extends Container {});
            ContactDirectory::authoritative();
        });
    }

    public function test_nested_scope_is_rejected(): void
    {
        $container = $this->isolated();
        $this->expectException(RuntimeException::class);
        IsolatedQaContactProvider::scope($container, fn () => IsolatedQaContactProvider::scope($container, fn () => null));
    }

    public function test_an_isolated_process_cannot_return_to_real_contacts_after_scope(): void
    {
        $container = $this->isolated();
        IsolatedQaContactProvider::scope($container, ContactDirectory::authoritative(...));
        Container::setInstance(new class extends Container {});
        $this->expectException(RuntimeException::class);
        ContactDirectory::authoritative();
    }

    public function test_normal_application_default_is_not_overridden(): void
    {
        Container::setInstance((new \ReflectionClass(Application::class))->newInstanceWithoutConstructor());
        $this->assertNull(IsolatedQaContactProvider::current());
        $source = file_get_contents(dirname(__DIR__, 2).'/app/Services/ContactDirectory.php');
        $start = strpos($source, '        return [', strpos($source, 'public static function authoritative'));
        $end = strpos($source, '    public static function sync():');
        $this->assertSame('47129b1cc95ba93df22a5246492e9fb78e2867d4abe8aef794b99faab76ad0ea', hash('sha256', substr($source, $start, $end - $start)));
        $syncEnd = strpos($source, '    public static function syncCmsRoles():');
        $this->assertSame('d7a705a48738eab99e1440f31c89b8ea9c84eb4565a167e80b3f1a759bbc7740', hash('sha256', substr($source, $end, $syncEnd - $end)));
    }

    public function test_demo_committee_configuration_cannot_activate_provider(): void
    {
        $container = $this->isolated();
        $container['config']->set('committees.allow_demo', true);
        $this->expectException(RuntimeException::class);
        IsolatedQaContactProvider::scope($container, fn () => $this->fail('Must not execute.'));
    }

    public function test_exact_manifest_is_checked_without_executing_migrations(): void
    {
        $files = \FreshQaBaseline::review(dirname(__DIR__, 2));
        $this->assertCount(52, $files);
        $this->assertStringEndsWith('/0001_01_01_000000_create_users_table.php', $files[0]);
        $this->assertStringEndsWith('/2026_10_31_000001_create_user_pinned_folders_table.php', $files[51]);
        foreach ($files as $file) {
            $this->assertNotContains($file, get_included_files());
            $this->assertStringNotContainsString('security_audit_events', $file);
        }
    }

    public function test_manifest_selection_cannot_accept_directory_or_extra_path(): void
    {
        $this->expectException(RuntimeException::class);
        \FreshQaBaseline::assertSelection(['/database/migrations']);
    }

    public function test_actual_migrator_expands_only_the_exact_manifest_without_database_access(): void
    {
        $repository = $this->createMock(MigrationRepositoryInterface::class);
        $resolver = $this->createMock(ConnectionResolverInterface::class);
        $resolver->expects($this->never())->method('connection');
        $repository->expects($this->never())->method('getRan');
        $migrator = new Migrator($repository, $resolver, new Filesystem);
        $paths = \FreshQaBaseline::review(dirname(__DIR__, 2));
        $this->assertSame($paths, array_values($migrator->getMigrationFiles($paths)));
    }

    public function test_global_migration_skip_list_is_rejected(): void
    {
        Migrator::withoutMigrations(['synthetic_skip.php']);
        try {
            $this->expectException(RuntimeException::class);
            \FreshQaBaseline::review(dirname(__DIR__, 2));
        } finally {
            Migrator::withoutMigrations([]);
        }
    }

    public function test_loaded_schema_import_command_is_rejected(): void
    {
        $this->assertTrue(class_exists(MigrateCommand::class));
        $this->expectException(RuntimeException::class);
        \FreshQaBaseline::review(dirname(__DIR__, 2));
    }

    public function test_loaded_schema_state_is_rejected(): void
    {
        $this->assertTrue(class_exists(SchemaState::class));
        $this->expectException(RuntimeException::class);
        \FreshQaBaseline::review(dirname(__DIR__, 2));
    }

    private function withFixture(\Closure $operation): void
    {
        $root = sys_get_temp_dir().'/fresh-qa-manifest-'.bin2hex(random_bytes(6));
        mkdir($root, 0700);
        mkdir($root.'/database', 0700);
        mkdir($root.'/database/migrations', 0700);
        $manifest = json_decode(file_get_contents(dirname(__DIR__, 2).'/scripts/qa/fresh-qa-baseline-manifest.json'), true, flags: JSON_THROW_ON_ERROR);
        foreach (array_keys($manifest) as $relative) {
            copy(dirname(__DIR__, 2).'/'.$relative, $root.'/'.$relative);
        }
        try {
            $operation($root);
        } finally {
            foreach (glob($root.'/database/migrations/*') as $file) {
                unlink($file);
            }
            rmdir($root.'/database/migrations');
            rmdir($root.'/database');
            rmdir($root);
        }
    }

    public function test_changed_migration_is_rejected_before_any_include(): void
    {
        $this->withFixture(function (string $root): void {
            file_put_contents($root.'/database/migrations/0001_01_01_000000_create_users_table.php', '<?php /* synthetic altered source */');
            $this->expectException(RuntimeException::class);
            \FreshQaBaseline::review($root);
        });
    }

    public function test_unapproved_migration_is_rejected(): void
    {
        $this->withFixture(function (string $root): void {
            file_put_contents($root.'/database/migrations/unapproved.php', '<?php /* synthetic extra source */');
            $this->expectException(RuntimeException::class);
            \FreshQaBaseline::review($root);
        });
    }

    public function test_missing_migration_is_rejected(): void
    {
        $this->withFixture(function (string $root): void {
            unlink($root.'/database/migrations/0001_01_01_000000_create_users_table.php');
            $this->expectException(RuntimeException::class);
            \FreshQaBaseline::review($root);
        });
    }

    public function test_migration_symlink_is_rejected(): void
    {
        $this->withFixture(function (string $root): void {
            $relative = '/database/migrations/0001_01_01_000000_create_users_table.php';
            unlink($root.$relative);
            symlink(dirname(__DIR__, 2).$relative, $root.$relative);
            $this->expectException(RuntimeException::class);
            \FreshQaBaseline::review($root);
        });
    }

    public function test_dump_directory_is_checked_without_reading_dump_contents(): void
    {
        $directory = sys_get_temp_dir().'/fresh-qa-schema-'.bin2hex(random_bytes(6));
        mkdir($directory, 0700);
        try {
            \FreshQaBaseline::assertSchemaDirectory($directory);
            file_put_contents($directory.'/unexpected.sql', 'synthetic sentinel');
            $this->expectException(RuntimeException::class);
            \FreshQaBaseline::assertSchemaDirectory($directory);
        } finally {
            @unlink($directory.'/unexpected.sql');
            rmdir($directory);
        }
    }

    public function test_schema_directory_symlink_is_rejected(): void
    {
        $path = sys_get_temp_dir().'/fresh-qa-link-'.bin2hex(random_bytes(6));
        symlink('/nonexistent-synthetic-target', $path);
        try {
            $this->expectException(RuntimeException::class);
            \FreshQaBaseline::assertSchemaDirectory($path);
        } finally {
            unlink($path);
        }
    }

    public function test_live_execution_token_has_no_public_issuer(): void
    {
        $class = new \ReflectionClass(\FreshQaBaselineAuthorization::class);
        $this->assertTrue($class->isFinal());
        $this->assertTrue($class->getConstructor()->isPrivate());
        $this->assertSame([], $class->getMethods(\ReflectionMethod::IS_PUBLIC));
    }

    public function test_reflection_can_construct_a_token_but_cannot_bypass_initializer_wiring(): void
    {
        // Visibility is an API convention, not an authorization/security boundary.
        $token = (new \ReflectionClass(\FreshQaBaselineAuthorization::class))->newInstanceWithoutConstructor();
        $resolver = $this->createMock(ConnectionResolverInterface::class);
        $resolver->expects($this->never())->method('connection');
        $this->expectException(RuntimeException::class);
        \FreshQaBaseline::initialize($token, $this->isolated(), $resolver);
    }

    public function test_effective_session_mode_is_checked_on_the_owning_write_connection(): void
    {
        $modes = explode(',', 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION');
        $connection = $this->createMock(ConnectionInterface::class);
        $connection->expects($this->once())->method('selectOne')
            ->with('SELECT @@SESSION.sql_mode AS sql_mode, @@SESSION.time_zone AS time_zone', [], false)
            ->willReturn((object) ['sql_mode' => implode(',', array_reverse($modes)), 'time_zone' => '+00:00']);
        \FreshQaBaseline::assertSession($connection);
    }

    public function test_installed_laravel_strict_default_matches_the_session_contract_without_connecting(): void
    {
        $pdo = $this->createMock(\PDO::class);
        $pdo->expects($this->once())->method('getAttribute')->with(\PDO::ATTR_SERVER_VERSION)->willReturn('8.0.45');
        $method = new \ReflectionMethod(MySqlConnector::class, 'getSqlMode');
        $mode = $method->invoke(new MySqlConnector, $pdo, ['strict' => true]);
        $this->assertSame('ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION', $mode);
        $connection = $this->createMock(ConnectionInterface::class);
        $connection->expects($this->once())->method('selectOne')->willReturn((object) ['sql_mode' => $mode, 'time_zone' => '+00:00']);
        \FreshQaBaseline::assertSession($connection);
    }

    public function test_invalid_effective_session_modes_and_non_utc_timezone_refuse(): void
    {
        $mode = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION';
        foreach ([null, (object) [], (object) ['sql_mode' => $mode],
            (object) ['sql_mode' => $mode, 'time_zone' => 'SYSTEM'],
            (object) ['sql_mode' => $mode, 'time_zone' => '+08:00'],
            ...array_map(fn ($value) => (object) ['sql_mode' => $value, 'time_zone' => '+00:00'], [null, '', 'NO_ENGINE_SUBSTITUTION', 'STRICT_TRANS_TABLES,NO_ENGINE_SUBSTITUTION', $mode.',ANSI_QUOTES', $mode.',ONLY_FULL_GROUP_BY', strtolower($mode), ...array_map(fn ($remove) => implode(',', array_diff(explode(',', $mode), [$remove])), explode(',', $mode))]),
        ] as $row) {
            $connection = $this->createMock(ConnectionInterface::class);
            $connection->expects($this->once())->method('selectOne')->willReturn($row);
            $refused = false;
            try {
                \FreshQaBaseline::assertSession($connection);
            } catch (RuntimeException) {
                $refused = true;
            }
            $this->assertTrue($refused, 'Invalid effective session was accepted.');
        }
    }

    public function test_empty_schema_assertion_checks_all_persistent_object_types_without_writes(): void
    {
        $connection = $this->createMock(ConnectionInterface::class);
        $connection->expects($this->exactly(4))->method('selectOne')
            ->willReturnCallback(function (string $sql, array $bindings, bool $read): object {
                static $index = 0;
                $table = ['TABLES' => 'TABLE_SCHEMA', 'ROUTINES' => 'ROUTINE_SCHEMA', 'TRIGGERS' => 'TRIGGER_SCHEMA', 'EVENTS' => 'EVENT_SCHEMA'];
                $name = array_keys($table)[$index++];
                $this->assertSame('SELECT COUNT(*) AS object_count FROM information_schema.'.$name.' WHERE '.$table[$name].' = ?', $sql);
                $this->assertSame(['test_uim_b4a_fresh_20261105'], $bindings);
                $this->assertFalse($read);

                return (object) ['object_count' => '0'];
            });
        $connection->expects($this->never())->method('statement');
        $connection->expects($this->never())->method('insert');
        \FreshQaBaseline::assertEmptySchema($connection);
    }

    public function test_nonempty_or_unreadable_schema_refuses_even_without_a_migrations_table(): void
    {
        for ($type = 0; $type < 4; $type++) {
            foreach ([1, '1', null, false, -1, 'unknown'] as $count) {
                $connection = $this->createMock(ConnectionInterface::class);
                $rows = array_fill(0, $type, (object) ['object_count' => 0]);
                $rows[] = (object) ['object_count' => $count];
                $connection->expects($this->exactly($type + 1))->method('selectOne')->willReturnOnConsecutiveCalls(...$rows);
                $connection->expects($this->never())->method('statement');
                $refused = false;
                try {
                    \FreshQaBaseline::assertEmptySchema($connection);
                } catch (RuntimeException) {
                    $refused = true;
                }
                $this->assertTrue($refused, 'Nonempty or unreadable schema accepted.');
            }
        }
    }

    public function test_initializer_rejects_unbound_or_foreign_database_wiring_without_connecting(): void
    {
        $container = $this->isolated();
        $resolver = $this->createMock(ConnectionResolverInterface::class);
        $resolver->expects($this->never())->method('connection');
        $this->expectException(RuntimeException::class);
        \FreshQaBaseline::assertWiring($container, $resolver);
    }

    public function test_minimal_wiring_and_target_checks_do_not_connect_or_boot_an_application(): void
    {
        $container = $this->isolated();
        $config = $container['config'];
        $config->set('database', [
            'default' => 'mysql',
            'connections' => ['mysql' => [
                'driver' => 'mysql', 'host' => '127.0.0.1', 'port' => '3315',
                'database' => 'test_uim_b4a_fresh_20261105', 'username' => 'uim_b4a_fresh',
                'strict' => true, 'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci', 'timezone' => '+00:00',
            ]],
        ]);
        $resolver = new DatabaseManager($container, new ConnectionFactory($container));
        $container->instance('db', $resolver);
        $container->instance('cache', new \Illuminate\Cache\Repository(new ArrayStore));
        Facade::setFacadeApplication($container);
        Model::setConnectionResolver($resolver);
        \FreshQaBaseline::assertWiring($container, $resolver);
        $this->assertSame([], $resolver->getConnections());
        foreach (['port' => '3314', 'host' => 'localhost', 'database' => 'not_disposable', 'username' => 'root', 'url' => 'mysql://synthetic.invalid', 'options' => [1 => 'not allowed']] as $key => $value) {
            $original = $config->get('database.connections.mysql');
            $config->set('database.connections.mysql.'.$key, $value);
            $refused = false;
            try {
                \FreshQaBaseline::assertWiring($container, $resolver);
            } catch (RuntimeException) {
                $refused = true;
            } finally {
                $config->set('database.connections.mysql', $original);
            }
            $this->assertTrue($refused, 'An unapproved target/override was accepted.');
            $this->assertSame([], $resolver->getConnections());
        }
        foreach ([['strict', false], ['strict', null], ['strict', 1], ['modes', []], ['modes', null], ['modes', ['STRICT_TRANS_TABLES']], ['charset', 'utf8'], ['collation', 'utf8mb4_0900_ai_ci'], ['timezone', 'SYSTEM'], ['version', '5.7.0']] as [$key, $value]) {
            $original = $config->get('database.connections.mysql');
            $config->set('database.connections.mysql.'.$key, $value);
            $refused = false;
            try {
                \FreshQaBaseline::assertWiring($container, $resolver);
            } catch (RuntimeException) {
                $refused = true;
            } finally {
                $config->set('database.connections.mysql', $original);
            }
            $this->assertTrue($refused, 'Unapproved SQL/session configuration accepted: '.$key);
            $this->assertSame([], $resolver->getConnections());
        }
    }
}
