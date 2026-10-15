<?php

namespace Database\Factories;

use App\Models\GuestDeliveryAttempt;
use App\Models\GuestDeliveryGrant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GuestDeliveryAttempt>
 */
class GuestDeliveryAttemptFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'guest_delivery_grant_id' => GuestDeliveryGrant::factory(),
            'guest_request_id' => fn (array $attributes): int => GuestDeliveryGrant::findOrFail($attributes['guest_delivery_grant_id'])->guest_request_id,
            'status' => 'queued',
            'queued_at' => now(),
        ];
    }
}
