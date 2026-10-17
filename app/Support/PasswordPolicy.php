<?php

namespace App\Support;

use Illuminate\Validation\Rules\Password;

final class PasswordPolicy
{
    /**
     * Validation for passwords that are newly created, reset, or changed.
     * Existing hashes remain valid until their owner chooses a new password.
     */
    public static function rule(): Password
    {
        return Password::min(12)->uncompromised();
    }
}
