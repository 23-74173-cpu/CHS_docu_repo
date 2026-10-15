<?php

namespace Database\Factories;

use App\Models\Document;
use App\Models\GuestDeliveryGrant;
use App\Models\GuestRequest;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GuestDeliveryGrant>
 */
class GuestDeliveryGrantFactory extends Factory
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
            'document_id' => fn (): int => Document::create([
                'committee_key' => 'cfim',
                'title' => 'Fictional fixture document',
                'original_name' => 'fixture.txt',
                'stored_path' => 'fixtures/'.fake()->uuid().'.txt',
                'mime_type' => 'text/plain',
                'size' => 12,
                'hash' => hash('sha256', 'fictional fixture'),
            ])->id,
            'recipient_email' => fake()->safeEmail(),
            'token_hash' => hash('sha256', fake()->uuid()),
            'expires_at' => now()->addDay(),
            'download_limit' => 3,
            'download_count' => 0,
        ];
    }
}
