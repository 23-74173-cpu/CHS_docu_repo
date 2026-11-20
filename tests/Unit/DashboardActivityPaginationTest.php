<?php

namespace Tests\Unit;

use App\Models\CommitteeRequest;
use App\Models\User;
use App\Services\DashboardMetrics;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use Illuminate\Database\ConnectionResolver;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\MySqlConnection;
use Illuminate\Pagination\Paginator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Compile queries in pretend mode; no app boot, configuration files or PDO. */
final class DashboardActivityPaginationTest extends TestCase
{
    public static function roles(): array
    {
        return [[true], [false]];
    }

    #[DataProvider('roles')]
    public function test_activity_pages_preserve_existing_role_scopes(bool $executive): void
    {
        $previousContainer = Container::getInstance();
        $previousResolver = Model::getConnectionResolver();
        $container = new Container;
        $container->instance('config', new Repository(['committees' => ['allow_demo' => false, 'operational' => [
            'cfim' => ['abbr' => 'CFIM', 'name' => 'Synthetic committee', 'kind' => CommitteeRequest::KIND_FUNDS],
        ]]]));
        Container::setInstance($container);
        $connection = new class(static fn () => throw new \RuntimeException('Database access forbidden'), 'offline') extends MySqlConnection
        {
            protected function escapeString($value): string
            {
                // Pretend-mode diagnostic quoting only; never resolve a PDO.
                return "'".str_replace("'", "''", $value)."'";
            }
        };
        $resolver = new ConnectionResolver(['offline' => $connection]);
        $resolver->setDefaultConnection('offline');
        Model::setConnectionResolver($resolver);
        Paginator::currentPageResolver(static fn () => 2);
        Paginator::currentPathResolver(static fn () => '/admin/dashboard');
        Paginator::queryStringResolver(static fn () => ['from' => '2026-11-01', 'to' => '2026-11-21']);

        try {
            $user = new User;
            $user->forceFill(['id' => 42, 'role' => User::ROLE_ADMIN, 'admin_role' => $executive ? User::ADMIN_ROLE_EXECUTIVE : User::ADMIN_ROLE_ADVISER]);
            $queries = $connection->pretend(function () use ($user): void {
                $page = DashboardMetrics::paginatedActivity($user);
                self::assertSame(2, $page->currentPage());
                self::assertSame(6, $page->perPage());
                self::assertStringContainsString('activity_page=1', $page->previousPageUrl());
                self::assertStringContainsString('from=2026-11-01', $page->previousPageUrl());
                self::assertStringEndsWith('#dashboard-audit-trail', $page->previousPageUrl());
            });
            $sql = implode("\n", array_column($queries, 'query'));
            if ($executive) {
                self::assertStringContainsString('assigned_to', $sql);
                self::assertStringContainsString('created_by', $sql);
                self::assertStringContainsString('decided_by', $sql);
                self::assertStringNotContainsString('document_activities', $sql);
            } else {
                self::assertStringContainsString('union all', $sql);
                self::assertStringContainsString('document_activities', $sql);
                self::assertStringContainsString('committee_key', $sql);
                self::assertContains('cfim', $queries[0]['bindings']);
            }
            self::assertStringContainsString('limit 7 offset 6', $sql);
            self::assertStringContainsString('`created_at` desc, `source` desc, `id` desc', $sql);
        } finally {
            if ($previousResolver) {
                Model::setConnectionResolver($previousResolver);
            } else {
                Model::unsetConnectionResolver();
            }
            Container::setInstance($previousContainer);
            Paginator::currentPageResolver(static fn () => 1);
            Paginator::currentPathResolver(static fn () => '/');
            Paginator::queryStringResolver(static fn () => []);
        }
    }

    public function test_member_cannot_use_the_admin_activity_feed(): void
    {
        $user = new User;
        $user->forceFill(['role' => User::ROLE_MEMBER]);
        $this->expectException(AuthorizationException::class);
        DashboardMetrics::paginatedActivity($user);
    }
}
