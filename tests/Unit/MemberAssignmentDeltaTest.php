<?php

namespace Tests\Unit;

use App\Support\MemberAssignmentDelta;
use PHPUnit\Framework\TestCase;

final class MemberAssignmentDeltaTest extends TestCase
{
    private function state(array $before, array $desired, ?string $legacy = null): array
    {
        $this->assertTrue(class_exists(MemberAssignmentDelta::class), 'Persisted assignment comparison is missing.');

        return MemberAssignmentDelta::compare($before, $legacy, 'Member', $desired, ['cfim', 'chear']);
    }

    private function row(string $key = 'cfim', string $position = 'Member', bool $active = true, ?string $expiry = null): array
    {
        return ['committee_key' => $key, 'position' => $position, 'active' => $active, 'expires_at' => $expiry];
    }

    public function test_unchanged_and_undo_have_no_sensitive_delta(): void
    {
        $this->assertFalse($this->state([$this->row()], [$this->row()])['changed']);
    }

    public function test_remove_all_is_detected_from_persisted_state(): void
    {
        $this->assertTrue($this->state([$this->row()], [])['changed']);
    }

    public function test_addition_reactivation_and_expiry_reset_are_sensitive(): void
    {
        $this->assertTrue($this->state([], [$this->row()])['changed']);
        $this->assertTrue($this->state([$this->row(active: false)], [$this->row()])['changed']);
        $this->assertTrue($this->state([$this->row(expiry: '2030-01-01T00:00:00.000000Z')], [$this->row()])['changed']);
    }

    public function test_legacy_membership_is_compared_only_when_no_assignment_rows_exist(): void
    {
        $this->assertTrue($this->state([], [], 'cfim')['changed']);
        $this->assertFalse($this->state([], [$this->row()], 'cfim')['changed']);
        $this->assertFalse($this->state([$this->row(active: false)], [], 'cfim')['changed']);
    }

    public function test_order_does_not_create_a_privilege_delta(): void
    {
        $rows = [$this->row(), $this->row('chear')];
        $this->assertFalse($this->state($rows, array_reverse($rows))['changed']);
    }

    public function test_custom_position_change_is_sensitive_without_leaking_custom_text_to_audit(): void
    {
        $state = $this->state([$this->row(position: 'Synthetic custom A')], [$this->row(position: 'Synthetic custom B')]);
        $this->assertTrue($state['changed']);
        $this->assertSame('custom', $state['before']['assignments'][0]['position']);
        $this->assertNotSame($state['before'], $state['after']);
        $this->assertStringNotContainsString('Synthetic custom', json_encode([$state['before'], $state['after']]));
    }

    public function test_unknown_persisted_committee_fails_closed(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->state([$this->row('unknown')], []);
    }

    public function test_custom_expiry_reset_is_sensitive_but_not_a_custom_text_change(): void
    {
        $state = $this->state([$this->row(position: 'Synthetic custom', expiry: '2030-01-01T00:00:00.000000Z')], [$this->row(position: 'Synthetic custom')]);
        $this->assertTrue($state['changed']);
        $this->assertFalse($state['after']['custom_position_changed']);
    }
}
