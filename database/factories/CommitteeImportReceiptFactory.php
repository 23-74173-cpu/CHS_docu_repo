<?php

namespace Database\Factories;

use App\Models\CommitteeImportReceipt;
use App\Models\CommitteeRequest;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CommitteeImportReceipt>
 */
class CommitteeImportReceiptFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'signature_hash' => hash('sha256', fake()->uuid()),
            'committee_request_id' => CommitteeRequest::factory(),
            'signed_at' => now()->timestamp,
        ];
    }
}
