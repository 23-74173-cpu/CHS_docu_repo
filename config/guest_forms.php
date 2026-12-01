<?php

return [
    // Owner-confirmed no-guest policy: close new anonymous intake by default.
    // Historical guest records, attachments and tracking remain readable; this
    // only refuses new imported submissions before any write. Reversible via
    // environment configuration during a reviewed transition window.
    'accept_new_intake' => (bool) env('GUEST_FORMS_ACCEPT_NEW_INTAKE', false),
    // Retirement is staged: new anonymous intake is already closed, while
    // existing guest cases keep their already-granted downloads, tracking and
    // decision delivery. Turning this off stops new delivery/receipt grants
    // only; queued and active obligations still complete. Default stays true
    // because revoking legacy delivery is an explicit owner decision.
    'legacy_delivery_enabled' => (bool) env('GUEST_FORMS_LEGACY_DELIVERY_ENABLED', true),
    'timestamp_tolerance' => 300,
    'max_body_bytes' => 8 * 1024 * 1024,
    'attachment_max_bytes' => 5 * 1024 * 1024,
    'delivery_minutes' => (int) env('GUEST_DELIVERY_MINUTES', 1440),
    'download_limit' => (int) env('GUEST_DOWNLOAD_LIMIT', 3),
    'forms' => [
        'cfim' => [
            'id' => env('GUEST_CFIM_FORM_ID'),
            'secret' => env('GUEST_CFIM_FORM_SECRET'),
            'verified_email' => (bool) env('GUEST_CFIM_VERIFIED_EMAIL', false),
            'pipeline' => 'committee',
            // Localhost testing only: when set and APP_ENV is local/testing,
            // /request/cfim redirects here instead of the published CMS URL.
            // Ignored elsewhere and still validated fail-closed.
            'url_override' => env('GUEST_CFIM_FORM_URL_OVERRIDE'),
        ],
        'chear' => [
            'id' => env('GUEST_CHEAR_FORM_ID'),
            'secret' => env('GUEST_CHEAR_FORM_SECRET'),
            'verified_email' => (bool) env('GUEST_CHEAR_VERIFIED_EMAIL', false),
            'url_override' => env('GUEST_CHEAR_FORM_URL_OVERRIDE'),
        ],
        'cads' => [
            'id' => env('GUEST_CADS_FORM_ID'),
            'secret' => env('GUEST_CADS_FORM_SECRET'),
            'verified_email' => (bool) env('GUEST_CADS_VERIFIED_EMAIL', false),
            'source' => 'Google Forms / CADS Document Tracking',
            // Official public responder URL. CMS-published content takes
            // precedence; this is only the safe fallback until an editor
            // publishes a different responder URL.
            'public_url' => 'https://docs.google.com/forms/d/e/1FAIpQLSfKDHKEbmxctI6aeyDRXf1nImqwydUXLci0EmEZIrsM_4umVg/viewform?usp=header',
            'url_override' => env('GUEST_CADS_FORM_URL_OVERRIDE'),
        ],
    ],
];
