<?php

namespace App\Http\Controllers\Auth;

use App\Models\User;

class MemberLoginController extends PortalLoginController
{
    protected function role(): string
    {
        return User::ROLE_MEMBER;
    }

    protected function loginView(): string
    {
        return 'auth.member-login';
    }

    protected function dashboardRoute(): string
    {
        return 'member.dashboard';
    }

    protected function loginRoute(): string
    {
        return 'member.login';
    }
}
