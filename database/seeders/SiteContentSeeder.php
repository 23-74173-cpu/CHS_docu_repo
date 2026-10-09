<?php

namespace Database\Seeders;

use App\Models\SiteContent;
use App\Services\UimContent;
use Illuminate\Database\Seeder;

/**
 * Seeds published landing content from the same defaults the public
 * fallback uses, so the first publish is a no-op and no content is lost.
 */
class SiteContentSeeder extends Seeder
{
    public function run(): void
    {
        foreach (UimContent::keys() as $key => $label) {
            SiteContent::updateOrCreate(
                ['key' => $key],
                ['draft' => UimContent::defaultFor($key), 'published' => UimContent::defaultFor($key)]
            );
        }
    }
}
