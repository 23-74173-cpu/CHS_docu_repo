<?php

use App\Models\SiteContent;
use App\Services\ContactDirectory;
use App\Services\UimContent;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $keys = [UimContent::KEY_COUNCIL, UimContent::KEY_LEADERS, UimContent::KEY_COMMITTEES];

        SiteContent::query()->whereIn('key', $keys)->each(function (SiteContent $content): void {
            foreach (['draft', 'published'] as $column) {
                $data = $content->{$column};
                if (! is_array($data)) {
                    continue;
                }

                if ($content->key === UimContent::KEY_COUNCIL) {
                    $data['contact_key'] ??= 'council';
                }

                if ($content->key === UimContent::KEY_LEADERS) {
                    foreach ($data as &$leader) {
                        $leader['contact_key'] ??= ContactDirectory::keyForName($leader['name'] ?? null);
                    }
                    unset($leader);
                }

                if ($content->key === UimContent::KEY_COMMITTEES) {
                    foreach ($data as &$committee) {
                        $committee['head']['contact_key'] ??= ContactDirectory::keyForName($committee['head']['name'] ?? null);
                        foreach ($committee['members'] ?? [] as &$member) {
                            $member['member_id'] ??= UimContent::memberPhotoId($committee['id'] ?? '', $member);
                            $member['contact_key'] ??= ContactDirectory::keyForName($member['name'] ?? null);
                        }
                        unset($member);
                    }
                    unset($committee);
                }

                $content->{$column} = $data;
            }
            $content->save();
        });
    }

    public function down(): void
    {
        // Identity keys are retained because removing them would reintroduce
        // positional/name-based identity on rollback.
    }
};
