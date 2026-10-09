<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Google sign-in restrictions
    |--------------------------------------------------------------------------
    |
    | Only verified Google accounts on these domains may sign in or register.
    | Enforced server-side on the OAuth callback (the `hd` hint alone is
    | not enough). Comma-separated env override supported.
    |
    */

    'allowed_domains' => array_filter(array_map(
        'trim',
        explode(',', (string) env('GOOGLE_ALLOWED_DOMAINS', 'g.batstate-u.edu.ph'))
    )),

];
