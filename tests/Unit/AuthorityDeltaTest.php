<?php

namespace Tests\Unit;

use App\Support\AuthorityDelta;
use PHPUnit\Framework\TestCase;

final class AuthorityDeltaTest extends TestCase
{
    public function test_no_op_order_changes_do_not_require_step_up(): void
    {
        $this->assertTrue(class_exists(AuthorityDelta::class), 'Authority delta projection is missing.');
        $rows = [['stage' => 'review', 'user_id' => '1', 'active' => true], ['stage' => 'approval', 'user_id' => '2', 'active' => true]];
        $this->assertSame([], AuthorityDelta::chunks('cfim', $rows, [1], [2]));
    }

    public function test_new_activation_and_deactivation_are_bounded_and_not_fictitious_before_rows(): void
    {
        $this->assertTrue(class_exists(AuthorityDelta::class));
        $rows = [['stage' => 'review', 'user_id' => '99', 'active' => true]];
        $chunks = AuthorityDelta::chunks('cfim', $rows, range(1, 70), [100]);
        $seen = 0;
        foreach ($chunks as $chunk) {
            $this->assertLessThanOrEqual(32, count($chunk['before']['authorities']));
            $this->assertLessThanOrEqual(32, count($chunk['after']['authorities']));
            foreach ($chunk['before']['authorities'] as $row) {
                $this->assertSame('99', $row['user_id']);
            }
            $seen += count($chunk['after']['authorities']);
        }
        $this->assertSame(72, $seen);
    }
}
