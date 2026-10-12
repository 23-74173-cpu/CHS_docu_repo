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
            $row = SiteContent::firstOrNew(['key' => $key]);
            $defaults = UimContent::defaultFor($key);

            if ($row->draft === null) {
                $row->draft = $defaults;
            }
            if ($row->published === null) {
                $row->published = $defaults;
            }

            $row->save();
        }
    }
}
