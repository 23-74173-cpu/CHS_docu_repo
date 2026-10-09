<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Public login link visibility
    |--------------------------------------------------------------------------
    |
    | When false (default), the public landing page shows no login links,
    | but /login and the portal routes keep working when visited directly.
    | Set SITE_SHOW_LOGIN_LINK=true to restore the links without code changes.
    |
    */

    'show_login_link' => (bool) env('SITE_SHOW_LOGIN_LINK', false),

];
