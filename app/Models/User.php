<?php

namespace App\Models;

use App\Services\UimContent;
use Database\Factories\UserFactory;
use Illuminate\Auth\MustVerifyEmail as MustVerifyEmailTrait;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role', 'admin_role', 'admin_position', 'committee_key', 'position', 'photo_path', 'google_id', 'avatar'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    public const ROLE_ADMIN = 'admin';

    public const ROLE_MEMBER = 'member';

    public const ADMIN_ROLE_ADVISER = 'adviser';

    public const ADMIN_ROLE_EXECUTIVE = 'executive';

    public const ADMIN_POSITION_PRESIDENT = 'president';

    public const ADMIN_POSITION_VP_INTERNAL = 'vp_internal';

    public const ADMIN_POSITION_VP_EXTERNAL = 'vp_external';

    /** @use HasFactory<UserFactory> */
    use HasFactory, MustVerifyEmailTrait, Notifiable;

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isSuperAdmin(): bool
    {
        return $this->isAdmin() && $this->admin_role === self::ADMIN_ROLE_ADVISER;
    }

    public function isExecutiveAdmin(): bool
    {
        return $this->isAdmin() && $this->admin_role === self::ADMIN_ROLE_EXECUTIVE;
    }

    /** Legacy admins remain operational during the explicit transition period. */
    public function isLegacyAdmin(): bool
    {
        return $this->isAdmin() && $this->admin_role === null;
    }

    public function canManageSensitiveAdministration(): bool
    {
        return $this->isSuperAdmin() || $this->isLegacyAdmin();
    }

    public function canBypassCommitteeScope(): bool
    {
        return $this->canManageSensitiveAdministration();
    }

    public function isExecutivePosition(string $position): bool
    {
        return $this->isExecutiveAdmin() && $this->admin_position === $position;
    }

    public function administrativeTitle(): ?string
    {
        return match ($this->admin_position) {
            self::ADMIN_POSITION_PRESIDENT => 'President',
            self::ADMIN_POSITION_VP_INTERNAL => 'Vice President for Internal Affairs',
            self::ADMIN_POSITION_VP_EXTERNAL => 'Vice President for External Affairs',
            default => $this->isSuperAdmin() ? 'Adviser' : null,
        };
    }

    public function isMember(): bool
    {
        return $this->role === self::ROLE_MEMBER;
    }

    /**
     * @return HasMany<UserCommitteeAssignment, $this>
     */
    public function committeeAssignments(): HasMany
    {
        return $this->hasMany(UserCommitteeAssignment::class);
    }

    /**
     * @return HasMany<CommitteeWorkflowAuthority, $this>
     */
    public function workflowAuthorities(): HasMany
    {
        return $this->hasMany(CommitteeWorkflowAuthority::class);
    }

    /**
     * @return HasMany<UserCommitteeAssignment, $this>
     */
    public function activeCommitteeAssignments(): HasMany
    {
        return $this->committeeAssignments()->active();
    }

    /**
     * @return HasMany<Folder, $this>
     */
    public function personalFolders(): HasMany
    {
        return $this->hasMany(Folder::class, 'owner_id')->where('scope', Folder::SCOPE_PERSONAL);
    }

    /**
     * @return HasMany<FolderPlacement, $this>
     */
    public function folderPlacements(): HasMany
    {
        return $this->hasMany(FolderPlacement::class);
    }

    /** @return array<int, string> */
    public function committeeKeys(): array
    {
        try {
            $assignments = $this->relationLoaded('committeeAssignments')
                ? $this->committeeAssignments
                : $this->committeeAssignments()->get();

            $keys = $assignments
                ->filter(fn (UserCommitteeAssignment $assignment): bool => $assignment->active
                    && ($assignment->expires_at === null || $assignment->expires_at->isFuture()))
                ->pluck('committee_key')->filter(
                    fn (string $key): bool => UimContent::isKnownCommitteeKey($key)
                )->unique()->values()->all();

            if ($assignments->isNotEmpty()) {
                return $keys;
            }
        } catch (\Throwable) {
            // Legacy fields remain a safe fallback while the assignment table is unavailable.
        }

        return UimContent::isKnownCommitteeKey($this->committee_key)
            ? [(string) $this->committee_key]
            : [];
    }

    public function belongsToCommittee(?string $committeeKey): bool
    {
        return $committeeKey !== null && in_array($committeeKey, $this->committeeKeys(), true);
    }

    public function canAccessCommittee(?string $committeeKey): bool
    {
        return $this->isAdmin() || $this->belongsToCommittee($committeeKey);
    }

    public function canManageCommittee(?string $committeeKey): bool
    {
        return $this->canAccessCommittee($committeeKey);
    }

    public function positionForCommittee(string $committeeKey): ?string
    {
        try {
            $assignment = $this->activeCommitteeAssignments()->where('committee_key', $committeeKey)->first();

            return $assignment?->position;
        } catch (\Throwable) {
            return $this->committee_key === $committeeKey ? $this->position : null;
        }
    }

    public function isSecretariat(): bool
    {
        return $this->hasSecretariatPosition(null);
    }

    /**
     * Secretariat authority is committee-scoped: a position held in another
     * committee must not grant remarks access to this request's committee.
     */
    public function isSecretariatFor(string $committeeKey): bool
    {
        return $committeeKey !== '' && $this->hasSecretariatPosition($committeeKey);
    }

    private function hasSecretariatPosition(?string $committeeKey): bool
    {
        $positions = [];
        try {
            $assignments = $this->relationLoaded('committeeAssignments')
                ? $this->committeeAssignments
                : $this->committeeAssignments()->get();
            $active = $assignments
                ->filter(fn (UserCommitteeAssignment $assignment): bool => $assignment->active
                    && ($assignment->expires_at === null || $assignment->expires_at->isFuture()));
            if ($committeeKey !== null) {
                $active = $active->filter(fn (UserCommitteeAssignment $assignment): bool => $assignment->committee_key === $committeeKey);
            }
            $positions = $active->pluck('position')->all();
            if ($assignments->isEmpty() && ($committeeKey === null || $this->committee_key === $committeeKey)) {
                $positions[] = $this->position;
            }
        } catch (\Throwable) {
            if ($committeeKey === null || $this->committee_key === $committeeKey) {
                $positions[] = $this->position;
            }
        }

        return collect($positions)->filter()->contains(function (string $position): bool {
            $normalized = strtolower($position);

            return str_contains($normalized, 'secretariat')
                || str_contains($normalized, 'secretary general');
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
