<?php

namespace App\Support;

class NotificationLinks
{
    public static function local(mixed $value): ?string
    {
        if (! is_string($value) || $value === '' || preg_match('/[\\\\\x00-\x20\x7f]/', $value)) {
            return null;
        }
        if (str_starts_with($value, '/') && ! str_starts_with($value, '//')) {
            return $value;
        }
        $origin = request()->getSchemeAndHttpHost();

        return str_starts_with($value, $origin.'/') ? substr($value, strlen($origin)) : null;
    }
}
