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
        $operationalOrder = collect(array_keys(config('committees.operational', [])))
            ->flip()
            ->map(fn (int $order): int => $order + 1)
            ->all();
        $content = SiteContent::where('key', UimContent::KEY_COMMITTEES)->first();

        if ($content === null) {
            return;
        }

        foreach (['draft', 'published'] as $column) {
            $content->{$column} = collect($content->{$column} ?? [])
                ->values()
                ->map(function (array $committee, int $index) use ($operationalOrder): array {
                    $id = (string) ($committee['id'] ?? '');
                    $committee['directory_only'] ??= ! array_key_exists($id, $operationalOrder);
                    $committee['provisional'] ??= false;
                    $committee['display_order'] ??= $operationalOrder[$id] ?? ($index + 1);
                    $committee['head'] ??= null;
                    $committee['members'] ??= [];

                    return $committee;
                })
                ->sortBy(fn (array $committee): int => (int) $committee['display_order'])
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
        // Metadata normalization is intentionally forward-only; removing these
        // fields would make later CMS edits unsafe and discard no content.
    }
};
