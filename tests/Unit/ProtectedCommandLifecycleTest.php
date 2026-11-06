<?php

namespace Tests\Unit;

use App\Enums\SecurityAuditAction;
use App\Models\User;
use App\Services\ActorStepUp;
use App\Services\ProtectedActionEvents;
use App\Services\ProtectedCommandScope;
use App\Services\SecurityAudit;
use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository;
use Illuminate\Config\Repository as Config;
use Illuminate\Database\Connection;
use Illuminate\Hashing\BcryptHasher;
use Illuminate\Http\Request;
use PHPUnit\Framework\TestCase;

final class ProtectedCommandLifecycleTest extends TestCase
{
    private function scope(int $level = 0, bool $lostConnection = false): ProtectedCommandScope
    {
        $connection = $this->createMock(Connection::class);
        $connection->method('transactionLevel')->willReturn($level);
        if ($lostConnection) {
            $connection->method('getPdo')->willThrowException(new \PDOException('Synthetic post-commit connection failure'));
        } else {
            $connection->method('getPdo')->willReturn(new class extends \PDO
            {
                public function __construct() {}

                public function inTransaction(): bool
                {
                    return false;
                }
            });
        }
        $connection->expects($this->never())->method('table');
        $actor = new User;
        $actor->setRawAttributes(['id' => 1, 'role' => 'member']);
        $config = new Config;

        return new ProtectedCommandScope(Request::create('/synthetic', 'POST'), $actor, $connection,
            new ActorStepUp(new BcryptHasher(['rounds' => 4]), new Repository(new ArrayStore)),
            new ProtectedActionEvents($config), new SecurityAudit($config));
    }

    public function test_rollback_never_runs_commit_effect_and_cannot_later_commit(): void
    {
        $scope = $this->scope();
        $commits = 0;
        $rollbacks = 0;
        $scope->afterCommit(function () use (&$commits): bool {
            $commits++;

            return true;
        });
        $scope->afterRollback(function () use (&$rollbacks): bool {
            $rollbacks++;

            return true;
        });
        $this->assertTrue($scope->finish(false));
        $this->assertSame(0, $commits);
        $this->assertSame(1, $rollbacks);
        $this->expectException(\LogicException::class);
        $scope->finish(true);
    }

    public function test_repeated_finish_does_not_repeat_irreversible_effects(): void
    {
        $scope = $this->scope();
        $calls = 0;
        $scope->afterCommit(function () use (&$calls): bool {
            $calls++;

            return false;
        });
        $this->assertFalse($scope->finish(true));
        $this->assertFalse($scope->finish(true));
        $this->assertSame(1, $calls);
    }

    public function test_external_effect_refuses_before_running_inside_a_database_transaction(): void
    {
        $scope = $this->scope(1);
        $actor = new User;
        $this->expectException(\LogicException::class);
        $scope->effect($actor, 'unused', 'profile_media_cleanup', fn () => $this->fail('Effect ran before commit.'));
    }

    public function test_no_caller_can_record_success_without_command_verification(): void
    {
        $scope = $this->scope();
        $this->expectException(\LogicException::class);
        $scope->record(SecurityAuditAction::AccountDeleted, new User, ['role' => 'member'], ['deleted' => true]);
    }

    public function test_effect_requires_a_committed_verified_intent_before_running(): void
    {
        $scope = $this->scope();
        $this->expectException(\LogicException::class);
        $scope->effect(new User, 'unissued-intent', 'profile_media_cleanup', fn () => $this->fail('Unverified effect ran.'));
    }

    public function test_post_commit_connection_inspection_failure_reports_pending_without_running_cleanup(): void
    {
        $scope = $this->scope(lostConnection: true);
        $scope->afterCommit(fn () => $this->fail('Cleanup must not run on an unverifiable connection.'));
        $this->assertFalse($scope->finish(true));
        $this->assertFalse($scope->finish(true));
        $this->expectException(\LogicException::class);
        $scope->finish(false);
    }
}
