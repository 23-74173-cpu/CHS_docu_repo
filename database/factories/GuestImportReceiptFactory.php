<?php

namespace Database\Factories;

use App\Models\GuestImportReceipt;
use App\Models\GuestRequest;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GuestImportReceipt>
 */
class GuestImportReceiptFactory extends Factory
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
            'guest_request_id' => GuestRequest::factory(),
            'signed_at' => now()->timestamp,
        ];
    }
}
