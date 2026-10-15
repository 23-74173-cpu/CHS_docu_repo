<?php

namespace Database\Factories;

use App\Models\GuestRequest;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GuestRequest>
 */
class GuestRequestFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'form_id' => 'fake-form-'.fake()->uuid(),
            'google_response_id' => 'fake-response-'.fake()->uuid(),
            'committee_key' => 'cfim',
            'requester_name' => fake()->name(),
            'requester_email' => fake()->safeEmail(),
            'email_verified' => false,
            'eligibility_status' => 'unverified',
            'request_type' => 'assistance',
            'details' => fake()->paragraph(),
            'submitted_at' => now(),
            'raw_payload' => ['test_fixture' => true],
            'source' => 'Google Forms / Guest',
            'status' => GuestRequest::PENDING_REVIEW,
        ];
    }
}
