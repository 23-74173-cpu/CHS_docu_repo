<?php

namespace App\Exceptions;

use Illuminate\Validation\ValidationException;

final class ActorVerificationException extends ValidationException
{
    public string $reasonCode;

    public static function rejected(string $field, string $reason): self
    {
        $exception = self::withMessages([$field => 'Enter your current UIM password. Accounts without a usable local password cannot perform this action. No recovery bypass is available.']);
        $exception->reasonCode = $reason;

        return $exception;
    }
}
