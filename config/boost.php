<?php

return [
    // Browser instrumentation injects an inline script, incompatible with the
    // enforcing nonce CSP. Keep Boost's browser logger available locally but
    // disable its injection in testing where CSP regression checks run.
    'browser_logs_watcher' => filter_var(
        env('BOOST_BROWSER_LOGS_WATCHER', env('APP_ENV') !== 'testing'),
        FILTER_VALIDATE_BOOL,
    ),
];
