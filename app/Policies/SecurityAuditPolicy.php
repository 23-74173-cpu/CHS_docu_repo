<?php

namespace App\Policies;

use App\Models\SecurityAuditEvent;
use App\Models\User;
use App\Services\SecurityAuditContext;

final class SecurityAuditPolicy
{
    public function viewAny(?User $user): bool
    {
        if ($user === null || ! $user->exists || ! SecurityAuditContext::isId((string) $user->getKey())) {
            return false;
        }

        // Re-read persisted identity; neither stale session roles nor dirty attributes grant access.
        $current = $user->newQuery()->whereKey($user->getKey())->first(['id', 'role', 'admin_role']);

        return $current?->isSuperAdmin() === true;
    }

    public function view(?User $user, SecurityAuditEvent $event): bool
    {
        return $this->viewAny($user);
    }

    public function export(?User $user): bool
    {
        return $this->viewAny($user);
    }

    public function create(?User $user): bool
    {
        return false;
    }

    public function update(?User $user, SecurityAuditEvent $event): bool
    {
        return false;
    }

    public function delete(?User $user, SecurityAuditEvent $event): bool
    {
        return false;
    }

    public function forceDelete(?User $user, SecurityAuditEvent $event): bool
    {
        return false;
    }

    public function restore(?User $user, SecurityAuditEvent $event): bool
    {
        return false;
    }

    public function deleteAny(?User $user): bool
    {
        return false;
    }

    public function forceDeleteAny(?User $user): bool
    {
        return false;
    }
}
