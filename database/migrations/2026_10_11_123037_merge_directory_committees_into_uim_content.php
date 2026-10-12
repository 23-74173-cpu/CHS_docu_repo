<?php

use App\Models\SiteContent;
use App\Services\UimContent;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $directoryCommittees = collect(UimContent::provisionalDirectoryCommittees())
            ->keyBy('id');

        $content = SiteContent::where('key', UimContent::KEY_COMMITTEES)->first();

        if ($content === null) {
            return;
        }

        foreach (['draft', 'published'] as $column) {
            $committees = collect($content->{$column} ?? [])->keyBy('id');

            foreach ($directoryCommittees as $id => $committee) {
                if (! $committees->has($id)) {
                    $committees->put($id, $committee);
                }
            }

            $content->{$column} = $committees
                ->sortBy(fn (array $committee): int => (int) ($committee['display_order'] ?? 999))
                ->values()
                ->all();
        }

        $content->save();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Directory records may have been edited after this migration ran;
        // removing them would destroy published CMS content.
    }
};
