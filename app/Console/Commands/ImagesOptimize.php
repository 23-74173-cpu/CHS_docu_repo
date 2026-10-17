<?php

namespace App\Console\Commands;

use App\Models\SiteContent;
use App\Services\PortraitCrop;
use App\Services\UimContent;
use Illuminate\Console\Command;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;

/**
 * One-time backfill: generate 3:4 portrait derivatives for already-uploaded
 * photos and point draft slots at the cropped copies.
 *
 * Dry-run by default (lists what would change). Pass --apply to write files
 * and update draft rows. Do NOT run against production data: run it where
 * the uploads live, verify the admin thumbnails show the cropped result,
 * then Publish through the normal flow.
 */
class ImagesOptimize extends Command
{
    protected $signature = 'images:optimize {--apply : Write derivatives and update draft slots}';

    protected $description = 'Backfill 3:4 portrait crops for already-uploaded photos (dry-run unless --apply)';

    public function handle(): int
    {
        if (! PortraitCrop::supported()) {
            $this->error('ext-gd with JPEG support is not available; nothing to do.');

            return 1;
        }

        $targets = [];
        foreach (['leaders', 'committees'] as $key) {
            $row = SiteContent::where('key', $key)->first();
            $draft = $row?->draft;
            if (is_string($draft)) {
                $draft = json_decode($draft, true);
            }
            if (! is_array($draft)) {
                continue;
            }
            $walk = function ($node, $path) use (&$walk, &$targets, $key) {
                if (is_array($node)) {
                    if (isset($node['photo']) && is_string($node['photo']) && $node['photo'] !== '') {
                        $targets[] = [$key, $path, $node['photo']];
                    }
                    foreach ($node as $k => $v) {
                        $walk($v, [...$path, $k]);
                    }
                }
            };
            $walk($draft, []);
        }

        $prefix = '/storage/'.UimContent::IMAGE_DIR.'/';
        $targets = array_values(array_filter($targets, fn ($t) => str_starts_with($t[2], $prefix)
            && ! str_contains($t[2], '-portrait-600x800.')
            && ! str_contains($t[2], '-portrait-300x400.')));

        if ($targets === []) {
            $this->info('No raw uploaded portraits found in drafts.');

            return 0;
        }

        $apply = (bool) $this->option('apply');
        $rows = [];
        foreach ($targets as [$key, $path, $url]) {
            $relative = UimContent::IMAGE_DIR.'/'.basename(parse_url($url, PHP_URL_PATH) ?? '');
            if (! Storage::disk('public')->exists($relative)) {
                $rows[] = [$key, $url, 'source file missing'];

                continue;
            }
            if (! $apply) {
                $rows[] = [$key, $url, 'would crop'];

                continue;
            }
            $tmp = tempnam(sys_get_temp_dir(), 'backfill');
            file_put_contents($tmp, Storage::disk('public')->get($relative));
            $upload = new UploadedFile($tmp, basename($relative), null, null, true);
            $crop = PortraitCrop::process($upload, 'backfill:'.$key);
            @unlink($tmp);
            if ($crop === null) {
                $rows[] = [$key, $url, 'crop failed'];

                continue;
            }
            $row = SiteContent::where('key', $key)->first();
            $draft = $row->draft;
            if (is_string($draft)) {
                $draft = json_decode($draft, true);
            }
            $ref = &$draft;
            foreach ($path as $seg) {
                $ref = &$ref[$seg];
            }
            $old = $ref['photo'];
            $ref['photo'] = $crop['path'];
            unset($ref);
            $row->draft = $draft;
            $row->save();
            UimContent::deleteStoredFile($old);
            $rows[] = [$key, $url, 'cropped → '.$crop['path']];
        }

        $this->table(['content', 'slot photo', $apply ? 'result' : 'dry-run'], $rows);
        if (! $apply) {
            $this->line('Dry-run only. Re-run with --apply to write files and update drafts.');
        } else {
            Artisan::call('cache:clear');
            $this->line('Drafts updated and caches cleared. Verify thumbnails, then Publish.');
        }

        return 0;
    }
}
