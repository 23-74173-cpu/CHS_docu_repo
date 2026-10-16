<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateGoogleFormImport
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $raw = $request->getContent();
        abort_if(strlen($raw) > (int) config('guest_forms.max_body_bytes'), 413, 'Import payload too large.');
        abort_unless($request->isJson(), 415, 'JSON is required.');

        $id = $request->header('X-UIM-Form-Id', '');
        $timestamp = $request->header('X-UIM-Timestamp', '');
        $signature = $request->header('X-UIM-Signature', '');
        abort_unless(ctype_digit($timestamp) && strlen($timestamp) <= 12
            && abs(time() - (int) $timestamp) <= (int) config('guest_forms.timestamp_tolerance')
            && preg_match('/\A[a-f0-9]{64}\z/D', $signature), 401, 'Invalid import authentication.');

        $matches = collect(config('guest_forms.forms'))->filter(fn (array $form): bool => is_string($form['id'] ?? null) && $form['id'] !== '' && hash_equals($form['id'], $id));
        abort_unless($matches->count() === 1, 401, 'Invalid import authentication.');
        $form = $matches->first();
        $secret = $form['secret'] ?? null;
        abort_unless(is_string($secret) && strlen($secret) >= 32
            && hash_equals(hash_hmac('sha256', $timestamp.'.'.$raw, $secret), $signature), 401, 'Invalid import authentication.');

        // The established signature covers timestamp/body, so keys must be per-form.
        $sharedKeys = collect(config('guest_forms.forms'))->filter(fn (array $candidate): bool => is_string($candidate['id'] ?? null) && $candidate['id'] !== ''
            && is_string($candidate['secret'] ?? null) && hash_equals($secret, $candidate['secret']));
        abort_unless($sharedKeys->count() === 1, 401, 'Invalid import authentication.');

        $request->attributes->set('guest_form', [
            'id' => $id,
            'committee_key' => $matches->keys()->first(),
            'verified_email' => (bool) ($form['verified_email'] ?? false),
            'pipeline' => (string) ($form['pipeline'] ?? 'guest'),
            'source' => (string) ($form['source'] ?? 'Google Forms / Guest'),
            'signature_hash' => hash('sha256', $id.'.'.$signature),
            'signed_at' => (int) $timestamp,
        ]);

        return $next($request);
    }
}
