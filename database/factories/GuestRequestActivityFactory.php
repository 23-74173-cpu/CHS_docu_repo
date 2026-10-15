<?php

namespace Database\Factories;

use App\Models\GuestRequest;
use App\Models\GuestRequestActivity;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GuestRequestActivity>
 */
class GuestRequestActivityFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'guest_request_id' => GuestRequest::factory(),
            'action' => 'imported',
            'to_status' => GuestRequest::PENDING_REVIEW,
            'meta' => ['test_fixture' => true],
        ];
    }
}
