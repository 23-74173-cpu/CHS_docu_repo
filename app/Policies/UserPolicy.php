<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    /** Members may update their own profile; admins may manage anyone. */
    public function update(User $user, User $model): bool
    {
        return $user->canManageSensitiveAdministration() || $user->id === $model->id;
    }

    public function manageMembers(User $user): bool
    {
        return $user->canManageSensitiveAdministration();
    }

    public function manageWorkflowAuthorities(User $user): bool
    {
        return $user->isSuperAdmin();
    }
}
