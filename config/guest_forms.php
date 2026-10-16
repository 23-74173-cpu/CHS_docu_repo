<?php

return [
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
        ],
        'chear' => [
            'id' => env('GUEST_CHEAR_FORM_ID'),
            'secret' => env('GUEST_CHEAR_FORM_SECRET'),
            'verified_email' => (bool) env('GUEST_CHEAR_VERIFIED_EMAIL', false),
        ],
        'cads' => [
            'id' => env('GUEST_CADS_FORM_ID'),
            'secret' => env('GUEST_CADS_FORM_SECRET'),
            'verified_email' => (bool) env('GUEST_CADS_VERIFIED_EMAIL', false),
        ],
    ],
];
