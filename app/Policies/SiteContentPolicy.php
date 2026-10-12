<?php

namespace App\Policies;

use App\Models\SiteContent;
use App\Models\User;

class SiteContentPolicy
{
    public function manage(User $user, ?SiteContent $content = null): bool
    {
        return $user->canManageSensitiveAdministration();
    }
}
