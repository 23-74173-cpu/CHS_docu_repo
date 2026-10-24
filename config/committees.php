<?php

return [
    'member_positions' => [
        'Member',
        'Officer',
        'Auditor',
        'Project Head',
        'Facilitating Officer',
        'Secretary General',
        'Secretariat',
    ],

    /*
    |--------------------------------------------------------------------------
    | Operational committees
    |--------------------------------------------------------------------------
    |
    | Only these keys may own assignments, workflow authorities, requests,
    | and documents. `kind` selects the request payload the committee accepts.
    | Unknown keys, disabled entries, and malformed entries fail closed in
    | App\Services\CommitteeRegistry.
    |
    */
    'operational' => [
        'cfim' => [
            'slot' => 1,
            'abbr' => 'CFIM',
            'name' => 'Committee on Financial Integrity and Management',
            'label' => 'CFIM — Committee on Financial Integrity and Management',
            'kind' => 'funds',
            'demo' => false,
            'directory_id' => 'cfim',
        ],
        'chear' => [
            'slot' => 2,
            'abbr' => 'CHEAR',
            'name' => 'Committee on Honing and Enhancing Artistry and Representation',
            'label' => 'CHEAR — Committee on Honing and Enhancing Artistry and Representation',
            'kind' => 'assistance',
            'demo' => false,
            'directory_id' => 'chear',
        ],
        'cads' => [
            'slot' => 3,
            'abbr' => 'CADS',
            'name' => 'Committee on Academic Documents and Support',
            'label' => 'CADS — Committee on Academic Documents and Support',
            'kind' => 'tracking',
            'demo' => false,
            'directory_id' => 'cads',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Demo / unverified slots
    |--------------------------------------------------------------------------
    |
    | These seven mappings keep the existing public directory records
    | (`directory-01` … `directory-07`) separate from operational IDs. They
    | are only loaded when demo committees are explicitly allowed (local and
    | testing by default). Their names, keys, rosters, and authorities are
    | placeholders and must not be presented as verified council identities.
    |
    */
    'demo' => [
        'demo-cams' => [
            'slot' => 4,
            'abbr' => 'CAMS',
            'name' => 'Demo / Unverified Committee Slot 04 (CAMS)',
            'label' => 'CAMS — DEMO / UNVERIFIED slot 04',
            'kind' => 'tracking',
            'demo' => true,
            'directory_id' => 'directory-01',
        ],
        'demo-caress' => [
            'slot' => 5,
            'abbr' => 'CARESS',
            'name' => 'Demo / Unverified Committee Slot 05 (CARESS)',
            'label' => 'CARESS — DEMO / UNVERIFIED slot 05',
            'kind' => 'tracking',
            'demo' => true,
            'directory_id' => 'directory-02',
        ],
        'demo-cast' => [
            'slot' => 6,
            'abbr' => 'CAST',
            'name' => 'Demo / Unverified Committee Slot 06 (CAST)',
            'label' => 'CAST — DEMO / UNVERIFIED slot 06',
            'kind' => 'tracking',
            'demo' => true,
            'directory_id' => 'directory-03',
        ],
        'demo-ccape' => [
            'slot' => 7,
            'abbr' => 'CCAPE',
            'name' => 'Demo / Unverified Committee Slot 07 (CCAPE)',
            'label' => 'CCAPE — DEMO / UNVERIFIED slot 07',
            'kind' => 'tracking',
            'demo' => true,
            'directory_id' => 'directory-04',
        ],
        'demo-cdrrm' => [
            'slot' => 8,
            'abbr' => 'CDRRM',
            'name' => 'Demo / Unverified Committee Slot 08 (CDRRM)',
            'label' => 'CDRRM — DEMO / UNVERIFIED slot 08',
            'kind' => 'tracking',
            'demo' => true,
            'directory_id' => 'directory-05',
        ],
        'demo-core' => [
            'slot' => 9,
            'abbr' => 'CORE',
            'name' => 'Demo / Unverified Committee Slot 09 (CORE)',
            'label' => 'CORE — DEMO / UNVERIFIED slot 09',
            'kind' => 'tracking',
            'demo' => true,
            'directory_id' => 'directory-06',
        ],
        'demo-csdg' => [
            'slot' => 10,
            'abbr' => 'CSDG',
            'name' => 'Demo / Unverified Committee Slot 10 (CSDG)',
            'label' => 'CSDG — DEMO / UNVERIFIED slot 10',
            'kind' => 'tracking',
            'demo' => true,
            'directory_id' => 'directory-07',
        ],
    ],

    /*
    | Demo slots are fail-closed outside local/testing. Set
    | UIM_ALLOW_DEMO_COMMITTEES=true only in an isolated non-production app.
    */
    'allow_demo' => filter_var(
        env('UIM_ALLOW_DEMO_COMMITTEES', in_array(env('APP_ENV', 'production'), ['local', 'testing'], true)),
        FILTER_VALIDATE_BOOL,
    ),
];
