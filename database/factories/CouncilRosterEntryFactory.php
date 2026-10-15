<?php

namespace Database\Factories;

use App\Models\CouncilRosterEntry;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CouncilRosterEntry>
 */
class CouncilRosterEntryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'committee_key' => 'cfim',
            'active' => true,
        ];
    }
}
