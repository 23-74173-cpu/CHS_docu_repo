<?php

namespace Database\Factories;

use App\Models\GuestRequest;
use App\Models\GuestRequestAttachment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GuestRequestAttachment>
 */
class GuestRequestAttachmentFactory extends Factory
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
            'drive_file_id' => 'fake-drive-file-'.fake()->uuid(),
            'name' => 'fixture.txt',
            'status' => 'unavailable',
        ];
    }
}
