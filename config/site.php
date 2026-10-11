<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Public login link visibility
    |--------------------------------------------------------------------------
    |
    | The public landing page is the entry point for this internal platform,
    | so the login links are visible by default. Set SITE_SHOW_LOGIN_LINK=false
    | when a deployment intentionally needs to hide them.
    |
    */

    'show_login_link' => (bool) env('SITE_SHOW_LOGIN_LINK', true),

];
