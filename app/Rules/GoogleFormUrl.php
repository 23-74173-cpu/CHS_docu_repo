<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

class GoogleFormUrl implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)
            || preg_match('/[\x00-\x20\x7f\\\\]|%(?:0[0-9a-f]|1[0-9a-f]|7f|5c)/i', $value)
            || filter_var($value, FILTER_VALIDATE_URL) === false) {
            $fail('Use an HTTPS Google Forms URL from docs.google.com/forms/ or forms.gle.');

            return;
        }

        $parts = parse_url($value);
        $path = $parts['path'] ?? '';
        if (($parts['scheme'] ?? '') !== 'https'
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['port'])
            || ! ((($parts['host'] ?? '') === 'docs.google.com' && str_starts_with($path, '/forms/'))
                || (($parts['host'] ?? '') === 'forms.gle' && strlen($path) > 1))) {
            $fail('Use an HTTPS Google Forms URL from docs.google.com/forms/ or forms.gle.');
        }
    }
}
