<?php

namespace App\Http\Controllers\Auth;

use App\Models\User;

class AdminLoginController extends PortalLoginController
{
    protected function role(): string
    {
        return User::ROLE_ADMIN;
    }

    protected function loginView(): string
    {
        return 'auth.admin-login';
    }

    protected function dashboardRoute(): string
    {
        return 'admin.dashboard';
    }

    protected function loginRoute(): string
    {
        return 'admin.login';
    }
}
