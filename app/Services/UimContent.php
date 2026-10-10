<?php

namespace App\Services;

use App\Models\SiteContent;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

/**
 * Draft/published store for the public landing page.
 *
 * Content keys mirror the frontend DATA shape (email-free; member emails
 * are never stored here and never reach the public JSON payload).
 * The live site reads `published` only; editors change `draft`.
 */
class UimContent
{
    public const KEY_COUNCIL = 'council';

    public const KEY_LEADERS = 'leaders';

    public const KEY_COMMITTEES = 'committees';

    public const KEY_FOOTER = 'footer';

    public const KEY_NAVIGATION = 'navigation';

    public const IMAGE_DIR = 'uim';

    public const MAX_IMAGE_KB = 4096;

    public static function keys(): array
    {
        return [
            self::KEY_COUNCIL => 'Council and hero',
            self::KEY_LEADERS => 'Leadership',
            self::KEY_COMMITTEES => 'Committees',
            self::KEY_FOOTER => 'Footer',
            self::KEY_NAVIGATION => 'Navigation',
        ];
    }

    /** All known committee identifiers (CMS ids double as membership keys). */
    public static function knownCommitteeIds(): array
    {
        if (app()->environment('testing')) {
            return self::uncachedKnownCommitteeIds();
        }

        return Cache::remember(self::knownCommitteesCacheKey(), now()->addMinutes(5), fn () => self::uncachedKnownCommitteeIds());
    }

    private static function uncachedKnownCommitteeIds(): array
    {
        try {
            $committees = self::draftOf(self::KEY_COMMITTEES) ?? self::defaultCommittees();
        } catch (\Throwable) {
            $committees = self::defaultCommittees();
        }

        return collect($committees)->map(fn ($c) => $c['id'] ?? null)->filter()->values()->all();
    }

    /** Fail closed: unknown or null keys grant nothing. */
    public static function isKnownCommitteeKey(?string $key): bool
    {
        return is_string($key) && $key !== '' && in_array($key, self::knownCommitteeIds(), true);
    }

    /** Seed-parity defaults (must match the Blade FALLBACK_DATA). */
    public static function defaultFor(string $key): mixed
    {
        return match ($key) {
            self::KEY_COUNCIL => [
                'shortName' => 'CHS SC · UIM',
                'welcome' => 'Welcome to the College of Health Sciences Student Council',
                'title' => 'Unified Internal Mechanism',
                'tagline' => 'Ne Quis Post Tergum',
                'email' => 'conahssc.nasugbu@g.batstate-u.edu.ph',
                'address' => 'BatStateU, Nasugbu',
                'heroBackground' => '',
            ],
            self::KEY_LEADERS => [
                ['role' => 'Adviser', 'name' => 'Adviser Name', 'photo' => '/assets/people/adviser.webp'],
                ['role' => 'Higher Executive', 'name' => 'Higher Executive Name', 'photo' => '/assets/people/exec-1.webp'],
                ['role' => 'Higher Executive', 'name' => 'Higher Executive Name', 'photo' => '/assets/people/exec-2.webp'],
            ],
            self::KEY_COMMITTEES => self::defaultCommittees(),
            self::KEY_FOOTER => [
                'note' => '© 2026 CHS Student Council, Unified Internal Mechanism. All rights reserved.',
            ],
            self::KEY_NAVIGATION => [
                ['label' => 'Committees', 'href' => '#committees'],
                ['label' => 'Leadership', 'href' => '#leadership'],
                ['label' => 'Contact', 'href' => '#contact'],
            ],
            default => null,
        };
    }

    public static function defaultCommittees(): array
    {
        $row = fn ($name, $position, $rank) => ['name' => $name, 'position' => $position, 'rank' => $rank, 'photo' => ''];

        $committees = [
            [
                'id' => 'cfim', 'abbr' => 'CFIM',
                'name' => 'Committee on Financial Integrity and Management',
                'logo' => '/assets/logos/cfim.svg',
                'blurb' => 'Fund requests and financial support documents.',
                'form' => 'funds',
                'head' => ['name' => 'Executive Officer Name', 'position' => 'Executive Officer', 'photo' => '/assets/people/cfim-eo.webp'],
                'members' => [
                    $row('Deputy Name', 'Deputy Officer', 2),
                    $row('Secretary Name', 'Secretary', 3),
                    $row('Treasurer Name', 'Treasurer', 4),
                    $row('Member One', 'Member', 5),
                    $row('Member Two', 'Member', 5),
                ],
            ],
            [
                'id' => 'chear', 'abbr' => 'CHEAR',
                'name' => 'Committee on Honing and Enhancing Artistry and Representation',
                'logo' => '/assets/logos/chear.svg',
                'blurb' => 'Assistance requests.',
                'form' => 'assistance',
                'head' => ['name' => 'Executive Officer Name', 'position' => 'Executive Officer', 'photo' => '/assets/people/chear-eo.webp'],
                'members' => [
                    $row('Deputy Name', 'Deputy Officer', 2),
                    $row('Secretary Name', 'Secretary', 3),
                    $row('Member One', 'Member', 5),
                    $row('Member Two', 'Member', 5),
                ],
            ],
            [
                'id' => 'cads', 'abbr' => 'CADS',
                'name' => 'Committee on Academic Documents and Support',
                'logo' => '/assets/logos/cads.svg',
                'blurb' => 'Document tracking.',
                'form' => 'tracking',
                'head' => ['name' => 'Executive Officer Name', 'position' => 'Executive Officer', 'photo' => '/assets/people/cads-eo.webp'],
                'members' => [
                    $row('Deputy Name', 'Deputy Officer', 2),
                    $row('Secretary Name', 'Secretary', 3),
                    $row('Archivist Name', 'Archivist', 4),
                    $row('Member One', 'Member', 5),
                ],
            ],
        ];

        foreach (['Student Welfare', 'Community Extension', 'Public Relations', 'Sports and Wellness', 'Research and Innovation', 'Discipline and Order', 'Events and Logistics', 'Faith and Formation', 'Alumni Linkage'] as $i => $n) {
            $committees[] = [
                'id' => 'com-'.str_pad((string) ($i + 4), 2, '0', STR_PAD_LEFT),
                'abbr' => 'COM-'.str_pad((string) ($i + 4), 2, '0', STR_PAD_LEFT),
                'name' => 'Committee on '.$n,
                'logo' => '',
                'blurb' => '',
                'form' => null,
                'head' => ['name' => 'Executive Officer Name', 'position' => 'Executive Officer', 'photo' => ''],
                'members' => [
                    $row('Deputy Name', 'Deputy Officer', 2),
                    $row('Secretary Name', 'Secretary', 3),
                    $row('Treasurer Name', 'Treasurer', 4),
                    $row('Member One', 'Member', 5),
                    $row('Member Two', 'Member', 5),
                ],
            ];
        }

        return $committees;
    }

    public static function get(string $key): ?SiteContent
    {
        return SiteContent::where('key', $key)->first();
    }

    public static function draftOf(string $key): mixed
    {
        if (app()->environment('testing')) {
            return self::uncachedDraftOf($key);
        }

        return Cache::remember(self::draftCacheKey($key), now()->addMinutes(5), fn () => self::uncachedDraftOf($key));
    }

    public static function publishedOf(string $key): mixed
    {
        if (app()->environment('testing')) {
            return self::uncachedPublishedOf($key);
        }

        return Cache::remember(self::publishedCacheKey($key), now()->addMinutes(5), fn () => self::uncachedPublishedOf($key));
    }

    /**
     * Public payload for the landing page. Email addresses are stripped
     * defensively even though roster data is stored email-free.
     */
    public static function publishedPayload(): array
    {
        if (! app()->environment('testing')) {
            return Cache::remember('uim.published-payload', now()->addMinutes(5), fn () => self::uncachedPublishedPayload());
        }

        return self::uncachedPublishedPayload();
    }

    private static function uncachedPublishedPayload(): array
    {
        return [
            'council' => self::publishedOf(self::KEY_COUNCIL),
            'leaders' => self::publishedOf(self::KEY_LEADERS),
            'committees' => self::stripEmails(self::publishedOf(self::KEY_COMMITTEES) ?? []),
            'footer' => self::publishedOf(self::KEY_FOOTER),
            'navigation' => self::publishedOf(self::KEY_NAVIGATION),
        ];
    }

    public static function draftPayload(): array
    {
        return [
            'council' => self::draftOf(self::KEY_COUNCIL),
            'leaders' => self::draftOf(self::KEY_LEADERS),
            'committees' => self::stripEmails(self::draftOf(self::KEY_COMMITTEES) ?? []),
            'footer' => self::draftOf(self::KEY_FOOTER),
            'navigation' => self::draftOf(self::KEY_NAVIGATION),
        ];
    }

    public static function hasUnpublishedChanges(): bool
    {
        return SiteContent::query()->get()->contains(function (SiteContent $row): bool {
            return $row->draft !== null && $row->draft !== $row->published;
        });
    }

    public static function hasPlaceholderContent(): bool
    {
        $payload = self::draftPayload();
        $values = [];
        $flatten = function (mixed $value) use (&$flatten, &$values): void {
            if (is_array($value)) {
                foreach ($value as $child) {
                    $flatten($child);
                }
            } elseif (is_string($value)) {
                $values[] = $value;
            }
        };
        $flatten($payload);

        foreach ($values as $value) {
            if (preg_match('/(?:adviser|executive officer|deputy|secretary|treasurer|archivist) name\b/i', $value)) {
                return true;
            }
        }

        return false;
    }

    public static function stripEmails(mixed $value): mixed
    {
        if (is_array($value)) {
            unset($value['email']);
            foreach ($value as $k => $v) {
                $value[$k] = self::stripEmails($v);
            }
        }

        return $value;
    }

    public static function saveDraft(string $key, mixed $data, User $user): SiteContent
    {
        $row = SiteContent::firstOrNew(['key' => $key]);
        $row->draft = $data;
        $row->updated_by = $user->id;
        $row->save();
        self::forgetCaches($key);

        return $row;
    }

    /**
     * Copy every edited draft to published atomically.
     *
     * @return int number of keys published
     */
    public static function publishAll(User $user): int
    {
        return DB::transaction(function () use ($user) {
            $count = 0;
            foreach (SiteContent::whereNotNull('draft')->get() as $row) {
                if ($row->draft !== $row->published) {
                    $row->published = $row->draft;
                    $row->published_by = $user->id;
                    $row->published_at = now();
                    $row->save();
                    $count++;
                }
            }

            self::forgetCaches();

            return $count;
        });
    }

    /**
     * Resolve an image slot to [contentKey, pathSegments].
     * Slots: hero | leader:{i} | logo:{committeeId} | head:{committeeId} | member:{committeeId}:{i}
     *
     * @return array{0: string, 1: array<int|string>}|null
     */
    public static function resolveSlot(string $slot): ?array
    {
        if ($slot === 'hero') {
            return [self::KEY_COUNCIL, ['heroBackground']];
        }
        if (preg_match('/^leader:(\d+)$/', $slot, $m)) {
            return [self::KEY_LEADERS, [(int) $m[1], 'photo']];
        }
        if (preg_match('/^logo:([a-z0-9-]+)$/', $slot, $m)) {
            return [self::KEY_COMMITTEES, ['committee:'.$m[1], 'logo']];
        }
        if (preg_match('/^head:([a-z0-9-]+)$/', $slot, $m)) {
            return [self::KEY_COMMITTEES, ['committee:'.$m[1], 'head', 'photo']];
        }
        if (preg_match('/^member:([a-z0-9-]+):([a-f0-9]{16})$/', $slot, $m)) {
            return [self::KEY_COMMITTEES, ['committee:'.$m[1], 'member-id:'.$m[2], 'photo']];
        }
        if (preg_match('/^member:([a-z0-9-]+):(\d+)$/', $slot, $m)) {
            return [self::KEY_COMMITTEES, ['committee:'.$m[1], 'members', (int) $m[2], 'photo']];
        }

        return null;
    }

    public static function readSlotPath(string $key, array $segments): string
    {
        $data = self::draftOf($key);
        foreach ($segments as $seg) {
            if (is_string($seg) && str_starts_with($seg, 'committee:')) {
                $id = substr($seg, 10);
                $data = collect($data)->firstWhere('id', $id);
            } elseif (is_string($seg) && str_starts_with($seg, 'member-id:')) {
                $memberId = substr($seg, 10);
                $data = collect($data)->first(fn ($member) => self::memberPhotoId('', $member) === $memberId);
            } elseif (is_array($data) && array_key_exists($seg, $data)) {
                $data = $data[$seg];
            } else {
                return '';
            }
            if ($data === null) {
                return '';
            }
        }

        return is_string($data) ? $data : '';
    }

    /**
     * Write an image path (or clear it) into the draft. Returns old path.
     */
    public static function writeSlotPath(string $key, array $segments, ?string $path, User $user): string
    {
        $data = self::draftOf($key);
        if (! is_array($data)) {
            $data = self::defaultFor($key);
        }
        $old = '';
        $ref = &$data;
        $last = count($segments) - 1;
        foreach ($segments as $i => $seg) {
            if (is_string($seg) && str_starts_with($seg, 'committee:')) {
                $id = substr($seg, 10);
                $idx = collect($data)->search(fn ($c) => ($c['id'] ?? null) === $id);
                if ($idx === false) {
                    throw new \InvalidArgumentException('Unknown committee.');
                }
                $ref = &$ref[$idx];

                continue;
            }
            if (is_string($seg) && str_starts_with($seg, 'member-id:')) {
                $memberId = substr($seg, 10);
                $idx = collect($ref)->search(fn ($member) => self::memberPhotoId('', $member) === $memberId);
                if ($idx === false) {
                    throw new \InvalidArgumentException('Unknown member image slot.');
                }
                $ref = &$ref[$idx];

                continue;
            }
            if ($i === $last) {
                $old = is_string($ref[$seg] ?? null) ? $ref[$seg] : '';
                $ref[$seg] = $path ?? '';
            } else {
                if (! isset($ref[$seg]) || ! is_array($ref[$seg])) {
                    throw new \InvalidArgumentException('Unknown slot.');
                }
                $ref = &$ref[$seg];
            }
        }
        unset($ref);
        self::saveDraft($key, $data, $user);

        return $old;
    }

    /** Delete a stored upload. Only paths inside the uim/ prefix qualify. */
    public static function deleteStoredFile(?string $path): void
    {
        // Stored slots may hold either a root-relative path (/storage/uim/…)
        // or an absolute URL (Storage::url() prefixes APP_URL). Normalize
        // to a path before matching, so cleanup never silently skips.
        $path = (string) $path;
        if (str_contains($path, '://')) {
            $path = parse_url($path, PHP_URL_PATH) ?? '';
        }
        if (! $path || ! str_starts_with($path, '/storage/'.self::IMAGE_DIR.'/')) {
            return;
        }
        $relative = self::IMAGE_DIR.'/'.basename($path);
        if (Storage::disk('public')->exists($relative)) {
            Storage::disk('public')->delete($relative);
        }
    }

    public static function memberPhotoId(string $committeeId, array $member): string
    {
        return substr(sha1(($member['name'] ?? '').'|'.($member['position'] ?? '')), 0, 16);
    }

    public static function memberPhotoSlot(string $committeeId, array $member): string
    {
        return 'member:'.$committeeId.':'.self::memberPhotoId($committeeId, $member);
    }

    private static function uncachedDraftOf(string $key): mixed
    {
        $row = self::get($key);

        return $row?->draft ?? $row?->published ?? self::defaultFor($key);
    }

    private static function uncachedPublishedOf(string $key): mixed
    {
        return self::get($key)?->published ?? self::defaultFor($key);
    }

    private static function forgetCaches(?string $key = null): void
    {
        if (app()->environment('testing')) {
            return;
        }

        Cache::forget(self::knownCommitteesCacheKey());
        Cache::forget('uim.published-payload');

        if ($key) {
            Cache::forget(self::draftCacheKey($key));
            Cache::forget(self::publishedCacheKey($key));
        } else {
            foreach (array_keys(self::keys()) as $contentKey) {
                Cache::forget(self::draftCacheKey($contentKey));
                Cache::forget(self::publishedCacheKey($contentKey));
            }
        }
    }

    private static function knownCommitteesCacheKey(): string
    {
        return 'uim.known-committee-ids';
    }

    private static function draftCacheKey(string $key): string
    {
        return 'uim.draft.'.$key;
    }

    private static function publishedCacheKey(string $key): string
    {
        return 'uim.published.'.$key;
    }
}
