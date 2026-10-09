<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

/**
 * Validates a committee document upload against config/documents.php:
 * allow-listed extension, non-blocked, and a server-detected MIME type
 * that matches the extension (never trust the client-provided MIME).
 */
class AllowedDocument implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile) {
            return;
        }

        $allowed = config('documents.allowed_extensions', []);
        $blocked = config('documents.blocked_extensions', []);
        $mimeMap = config('documents.mime_map', []);

        $ext = strtolower($value->getClientOriginalExtension());

        if ($ext === '' || in_array($ext, $blocked, true) || ! in_array($ext, $allowed, true)) {
            $fail('This file type is not allowed. Allowed types: '.implode(', ', $allowed).'.');

            return;
        }

        $realMime = (string) $value->getMimeType();
        $expected = $mimeMap[$ext] ?? [];

        if ($expected !== [] && ! in_array($realMime, $expected, true)) {
            $fail('The file contents do not match its .'.$ext.' extension (detected: '.$realMime.').');

            return;
        }
    }
}
