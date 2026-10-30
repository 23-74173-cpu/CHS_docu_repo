<?php

namespace App\Services;

use App\Models\Folder;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Creates the stable private roots that the folder tree depends on.
 *
 * Roots are virtual database rows; no filesystem directory is created for a
 * folder. Existing documents are backfilled to their committee root by the
 * additive migration.
 */
final class FolderProvisioner
{
    public static function ensureAll(?User $actor = null): void
    {
        DB::transaction(function () use ($actor): void {
            foreach (CommitteeRegistry::keys() as $committeeKey) {
                self::ensureCommitteeRoot($committeeKey, $actor);
            }

            self::ensureSharedRoot($actor);
        });
    }

    public static function ensureCommitteeRoot(string $committeeKey, ?User $actor = null): ?Folder
    {
        if (! CommitteeRegistry::isKnown($committeeKey)) {
            return null;
        }

        $name = self::committeeRootName($committeeKey);
        $existing = Folder::query()
            ->whereNull('parent_id')
            ->where('scope', Folder::SCOPE_COMMITTEE)
            ->where('committee_key', $committeeKey)
            ->first();

        if ($existing) {
            return $existing;
        }

        return Folder::create([
            'scope' => Folder::SCOPE_COMMITTEE,
            'committee_key' => $committeeKey,
            'root_owner_key' => 0,
            'parent_id' => null,
            'name' => $name,
            'name_normalized' => self::normalizeName($name),
            'depth' => 0,
            'created_by' => $actor?->id,
        ]);
    }

    public static function ensureSharedRoot(?User $actor = null): Folder
    {
        $existing = Folder::query()
            ->whereNull('parent_id')
            ->where('scope', Folder::SCOPE_SHARED)
            ->first();

        if ($existing) {
            return $existing;
        }

        return Folder::create([
            'scope' => Folder::SCOPE_SHARED,
            'committee_key' => null,
            'root_owner_key' => 0,
            'parent_id' => null,
            'name' => 'Council Shared',
            'name_normalized' => self::normalizeName('Council Shared'),
            'depth' => 0,
            'created_by' => $actor?->id,
        ]);
    }

    public static function committeeRootName(string $committeeKey): string
    {
        $abbr = CommitteeRegistry::abbr($committeeKey);

        return CommitteeRegistry::isDemo($committeeKey)
            ? $abbr.' — DEMO / UNVERIFIED'
            : $abbr.' — Committee Files';
    }

    public static function normalizeName(string $name): string
    {
        return mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', $name)));
    }
}
