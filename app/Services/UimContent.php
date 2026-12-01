<?php

namespace App\Services;

use App\Models\DocumentRequest;
use App\Models\SiteContent;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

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

    /**
     * Hero logo carousel slides: visible entries only, in display order.
     * Config-backed today so a future CMS can swap the source without
     * touching the carousel component or its callers.
     */
    public static function carouselSlides(): array
    {
        return collect(config('landing.logo_carousel', []))
            ->where('visible', true)
            ->sortBy('order')
            ->values()
            ->all();
    }

    /** All committee identifiers authorized for operational access. */
    public static function knownCommitteeIds(): array
    {
        return CommitteeRegistry::keys();
    }

    /** @return array<string, string> */
    public static function operationalCommitteeOptions(): array
    {
        return CommitteeRegistry::options();
    }

    /** Fail closed: unknown or null keys grant nothing. */
    public static function isKnownCommitteeKey(?string $key): bool
    {
        return CommitteeRegistry::isKnown($key);
    }

    /** @return array<string, string> */
    public static function requestTypeOptions(?string $committeeKey): array
    {
        $options = [
            DocumentRequest::TYPE_DOCUMENT_ACCESS => 'General document access',
        ];
        $committee = collect(self::publishedOf(self::KEY_COMMITTEES))->firstWhere('id', $committeeKey);
        $form = is_array($committee) ? ($committee['form'] ?? null) : null;

        if (is_string($form) && $form !== '' && ! isset($options[$form]) && $form !== DocumentRequest::TYPE_OTHER) {
            $options[$form] = self::requestTypeLabel($form);
        }

        $options[DocumentRequest::TYPE_OTHER] = 'Other';

        return $options;
    }

    public static function requestTypeLabel(?string $type): string
    {
        return match ($type) {
            null, '', DocumentRequest::TYPE_DOCUMENT_ACCESS => 'General document access',
            DocumentRequest::TYPE_OTHER => 'Other',
            default => Str::headline($type),
        };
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
                'contact_key' => 'council',
                'address' => 'BatStateU, Nasugbu',
                'heroBackground' => '',
                'logo' => '',
            ],
            self::KEY_LEADERS => [
                ['role' => 'Adviser', 'name' => 'Mr. Marwin Paul B. Balboa', 'photo' => '/assets/people/balboa.webp', 'contact_key' => 'balboa'],
                ['role' => 'President', 'name' => 'Pepino, Carl Steven, Tengco', 'photo' => '/assets/people/pepino.webp', 'contact_key' => 'pepino'],
                ['role' => 'VP Internal Affairs', 'name' => 'Villacrusis, JC Zylene, Castillo', 'photo' => '/assets/people/villacrusis.webp', 'contact_key' => 'villacrusis'],
                ['role' => 'VP External Affairs', 'name' => 'Falces, Robbie Andrei, Del Valle', 'photo' => '/assets/people/falces.webp', 'contact_key' => 'falces'],
            ],
            self::KEY_COMMITTEES => self::defaultCommittees(),
            self::KEY_FOOTER => [
                'note' => '© 2026 CHS Student Council, Unified Internal Mechanism. All rights reserved.',
            ],
            self::KEY_NAVIGATION => [
                ['label' => 'Home', 'href' => '#top'],
                ['label' => 'About', 'href' => '#about'],
                ['label' => 'Committees', 'href' => '#committees'],
                ['label' => 'Requests', 'href' => '#contact'],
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
                'directory_only' => false, 'display_order' => 1,
                'logo' => '/assets/logos/cfim.webp',
                'blurb' => 'Fund requests and financial support documents.',
                'form' => 'funds',
                'head' => ['name' => 'Panganiban, Reychelle Claire, Sobrevilla', 'position' => 'CFIM Head', 'photo' => '/assets/people/panganiban-head.webp'],
                'members' => [
                    ['name' => 'De Ocampo, Alliah Jeanne, Espiritu', 'position' => 'Finance Officer', 'rank' => 1, 'photo' => '/assets/people/de-ocampo.webp'],
                    ['name' => 'Sanchez, Riane Myles, Vivas', 'position' => 'Deputy Finance Officer', 'rank' => 1, 'photo' => '/assets/people/sanchez.webp'],
                    ['name' => 'Binauhan, Lhenjamin, Pangindian', 'position' => 'Auditor', 'rank' => 1, 'photo' => '/assets/people/binauhan.webp'],
                    ['name' => 'Tabiolo, Jean Clouie, Mendoza', 'position' => 'CFIM Member', 'rank' => 5, 'photo' => '/assets/people/tabiolo.webp'],
                    ['name' => 'Macalalad, Sairylle, Pedraza', 'position' => 'CFIM Member', 'rank' => 5, 'photo' => '/assets/people/macalalad.webp'],
                    ['name' => 'Banaag, Precious, Macalindong', 'position' => 'CFIM Member', 'rank' => 5, 'photo' => '/assets/people/banaag.webp'],
                ],
            ],
            [
                'id' => 'chear', 'abbr' => 'CHEAR',
                'name' => 'Committee on Honing and Enhancing Artistry and Representation',
                'directory_only' => false, 'display_order' => 2,
                'logo' => '/assets/logos/chear.webp',
                'blurb' => 'Assistance requests.',
                'form' => 'assistance',
                'head' => ['name' => 'Caponpon, Janher, Bartolome', 'position' => 'CHEAR Head', 'photo' => '/assets/people/caponpon-head.webp'],
                'members' => [
                    $row('Villacrusis, JC Zylene, Castillo', 'Facilitating Officer', 1),
                    ['name' => 'Bachillar, Carl David, Magsino', 'position' => 'CHEAR Member', 'rank' => 5, 'photo' => '/assets/people/bachillar.webp'],
                    ['name' => 'Panaligan, Alliyah Carla, Busalla', 'position' => 'CHEAR Member', 'rank' => 5, 'photo' => '/assets/people/panaligan.webp'],
                    ['name' => 'Ellao, Florencio Cyner, Macalindong', 'position' => 'CHEAR Member', 'rank' => 5, 'photo' => '/assets/people/ellao.webp'],
                ],
            ],
            [
                'id' => 'cads', 'abbr' => 'CADS',
                'name' => 'Committee on Academic Documents and Support',
                'directory_only' => false, 'display_order' => 3,
                'logo' => '/assets/logos/cads.webp',
                'blurb' => 'Document tracking.',
                'form' => 'tracking',
                'head' => ['name' => 'Griño, Alliah Mie, Abiado', 'position' => 'CADS Head', 'photo' => '/assets/people/grino-head.webp'],
                'members' => [
                    ['name' => 'Balondo, Lance Josef, Carumba', 'position' => 'Secretary General / Facilitating Officer', 'rank' => 1, 'photo' => '/assets/people/balondo.webp'],
                    ['name' => 'Emam, Rania, Maruhom', 'position' => 'Deputy Secretary', 'rank' => 1, 'photo' => '/assets/people/emam.webp'],
                    ['name' => 'Dabu, Latria-Nicole, Landicho', 'position' => 'CADS Member', 'rank' => 5, 'photo' => '/assets/people/dabu.webp'],
                    ['name' => 'Pantoja, Rhain Huone, Diaz', 'position' => 'CADS Member', 'rank' => 5, 'photo' => '/assets/people/pantoja.webp'],
                    ['name' => 'Mendoza, Krizel Ann, Miranda', 'position' => 'CADS Member', 'rank' => 5, 'photo' => '/assets/people/mendoza-cads.webp'],
                ],
            ],
        ];

        foreach (self::provisionalDirectoryCommittees() as $committee) {
            $committees[] = $committee;
        }

        foreach ($committees as &$committee) {
            $committee['google_form_url'] = null;
            if (is_array($committee['head'] ?? null)) {
                $committee['head']['contact_key'] ??= ContactDirectory::keyForName($committee['head']['name'] ?? null);
            }

            foreach ($committee['members'] as &$member) {
                $member['member_id'] ??= self::memberPhotoId($committee['id'], $member);
                $member['contact_key'] ??= ContactDirectory::keyForName($member['name'] ?? null);
            }
            unset($member);
        }
        unset($committee);

        return collect($committees)->sortBy('display_order')->values()->all();
    }

    /**
     * Directory committee identities (abbreviation + logo) confirmed against
     * the official logo files; full names stay provisional until the council
     * verifies them. Keep these records editable rather than inventing
     * official descriptions, portraits, or additional metadata.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function provisionalDirectoryCommittees(): array
    {
        $identities = [
            ['abbr' => 'CAMS', 'logo' => '/assets/logos/cams.jpeg'],
            ['abbr' => 'CARESS', 'logo' => '/assets/logos/caress.jpeg'],
            ['abbr' => 'CAST', 'logo' => '/assets/logos/cast.jpeg'],
            ['abbr' => 'CCAPE', 'logo' => '/assets/logos/ccape.jpeg'],
            ['abbr' => 'CDRRM', 'logo' => '/assets/logos/cdrrm.jpeg'],
            ['abbr' => 'CORE', 'logo' => '/assets/logos/core.jpeg'],
            ['abbr' => 'CSDG', 'logo' => '/assets/logos/csdg.jpeg'],
        ];

        return collect(range(1, 7))->map(function (int $number) use ($identities): array {
            $suffix = str_pad((string) $number, 2, '0', STR_PAD_LEFT);
            $identity = $identities[$number - 1];

            return [
                'id' => 'directory-'.$suffix,
                'abbr' => $identity['abbr'],
                'name' => 'Council Directory Committee '.$suffix,
                'blurb' => '',
                'logo' => $identity['logo'],
                'form' => null,
                'directory_only' => true,
                'provisional' => true,
                'display_order' => 3 + $number,
                'head' => null,
                'members' => [],
            ];
        })->all();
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
        return ContactDirectory::attachRecipientIds([
            'council' => self::publishedOf(self::KEY_COUNCIL),
            'leaders' => self::stripEmails(self::publishedOf(self::KEY_LEADERS) ?? []),
            'committees' => self::stripEmails(self::publishedOf(self::KEY_COMMITTEES) ?? []),
            'footer' => self::publishedOf(self::KEY_FOOTER),
            'navigation' => self::publishedOf(self::KEY_NAVIGATION),
        ]);
    }

    public static function draftPayload(): array
    {
        return ContactDirectory::attachRecipientIds([
            'council' => self::draftOf(self::KEY_COUNCIL),
            'leaders' => self::stripEmails(self::draftOf(self::KEY_LEADERS) ?? []),
            'committees' => self::stripEmails(self::draftOf(self::KEY_COMMITTEES) ?? []),
            'footer' => self::draftOf(self::KEY_FOOTER),
            'navigation' => self::draftOf(self::KEY_NAVIGATION),
        ]);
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
        if ($slot === 'logo:council') {
            return [self::KEY_COUNCIL, ['logo']];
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
                $idx = collect($ref)->search(
                    fn ($member) => is_array($member) && self::memberPhotoId('', $member) === $memberId
                );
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

    /** Delete an unreferenced stored upload. Only paths inside uim/ qualify. */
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
        foreach (SiteContent::query()->get(['draft', 'published']) as $content) {
            if (self::referencesMediaPath($content->draft, $path)
                || self::referencesMediaPath($content->published, $path)) {
                return;
            }
        }

        if (Storage::disk('public')->exists($relative)) {
            Storage::disk('public')->delete($relative);
        }
    }

    public static function referencesMediaPath(mixed $value, string $path): bool
    {
        if (is_string($value)) {
            if (str_contains($value, '://')) {
                $value = parse_url($value, PHP_URL_PATH) ?: '';
            }
            if (str_contains($path, '://')) {
                $path = parse_url($path, PHP_URL_PATH) ?: '';
            }

            return $value === $path;
        }
        if (! is_array($value)) {
            return false;
        }

        foreach ($value as $item) {
            if (self::referencesMediaPath($item, $path)) {
                return true;
            }
        }

        return false;
    }

    public static function memberPhotoId(string $committeeId, array $member): string
    {
        if (isset($member['member_id']) && is_string($member['member_id']) && $member['member_id'] !== '') {
            return $member['member_id'];
        }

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

    private static function draftCacheKey(string $key): string
    {
        return 'uim.draft.'.$key;
    }

    private static function publishedCacheKey(string $key): string
    {
        return 'uim.published.'.$key;
    }
}
