<?php

namespace Database\Factories;

use App\Models\CommitteeRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<CommitteeRequest>
 */
class CommitteeRequestFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'committee_key' => 'cfim',
            'kind' => CommitteeRequest::KIND_FUNDS,
            'source' => CommitteeRequest::SOURCE_INTERNAL,
            'submission_key' => (string) Str::uuid(),
            'created_by' => User::factory(),
            'subject' => fake()->sentence(4),
            'payload' => [],
            'status' => CommitteeRequest::STATUS_PENDING,
            'workflow_stage' => CommitteeRequest::STAGE_SUBMITTED,
        ];
    }
}
