<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use SensitiveParameter;
use SensitiveParameterValue;
use Symfony\Component\HttpFoundation\Response;

/** Secret input hygiene only; does not authenticate, authorize or verify an action. */
final class CaptureActorPassword
{
    public const ATTRIBUTE = '_uim_actor_password_input';

    public function handle(#[SensitiveParameter] Request $request, Closure $next): Response
    {
        $body = $request->request->all();
        if (array_key_exists('actor_password', $body)) {
            $request->attributes->set(self::ATTRIBUTE, new SensitiveParameterValue($body['actor_password']));
        }
        unset($body);
        $request->request->remove('actor_password');
        $request->query->remove('actor_password');
        try {
            return $next($request);
        } finally {
            $request->attributes->remove(self::ATTRIBUTE);
        }
    }
}
