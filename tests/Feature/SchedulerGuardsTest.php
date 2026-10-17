<?php

namespace Tests\Feature;

use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Console\Kernel as ConsoleKernel;
use Tests\TestCase;

/**
 * Configuration guard: the expiry jobs both overlap-guarded and one-server.
 *
 * This asserts the schedule configuration only. A real "two schedulers, one
 * run per window" check belongs in the deployment/infra verification, not a
 * single-process test.
 */
class SchedulerGuardsTest extends TestCase
{
    public function test_expiry_commands_are_overlap_and_one_server_guarded(): void
    {
        // Boot the console kernel so routes/console.php registers its events.
        $this->app->make(ConsoleKernel::class)->bootstrap();

        $events = collect($this->app->make(Schedule::class)->events());

        foreach (['shares:expire', 'guest-deliveries:expire'] as $command) {
            $event = $events->first(
                fn (Event $event): bool => str_contains((string) $event->command, $command),
            );

            $this->assertNotNull($event, "{$command} is not scheduled.");
            $this->assertTrue($event->withoutOverlapping, "{$command} lacks withoutOverlapping().");
            $this->assertTrue($event->onOneServer, "{$command} lacks onOneServer().");
        }
    }
}
