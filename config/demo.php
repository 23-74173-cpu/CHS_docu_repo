<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Local demo dataset
    |--------------------------------------------------------------------------
    |
    | Password for every demo account. Set DEMO_PASSWORD in your local .env
    | (gitignored, never committed). The seeder refuses to run without a
    | sufficiently long value so no shared default ever ships in source.
    |
    */
    'password' => env('DEMO_PASSWORD'),

    // Fail-closed placeholder. A trusted owner approval verifier must set this
    // at runtime after target, collision, and backup checks; no environment
    // variable may self-approve an existing development database.
    'existing_target_approval_validated' => false,

    // Reserved TLD: demo addresses can never reach a real mailbox.
    'email_domain' => 'example.test',

    // One-click demo sign-in on the login page. Off by default; enabling it
    // only takes effect in local/testing and the controller still 404s for
    // anything that is not a demo.* account.
    'shortcuts' => (bool) env('DEMO_LOGIN_SHORTCUTS', false),

    // Accounts shown in the login-page shortcut picker (identifiers only;
    // no credential ever appears in markup).
    'shortcut_accounts' => [
        'Administration' => [
            ['email' => 'demo.adviser@example.test', 'name' => 'Demo Adviser', 'role' => 'Adviser', 'initials' => 'DA'],
            ['email' => 'demo.president@example.test', 'name' => 'Demo President', 'role' => 'President', 'initials' => 'DP'],
            ['email' => 'demo.vp.internal@example.test', 'name' => 'Demo VP Internal', 'role' => 'VP Internal', 'initials' => 'VI'],
            ['email' => 'demo.vp.external@example.test', 'name' => 'Demo VP External', 'role' => 'VP External', 'initials' => 'VE'],
            ['email' => 'demo.legacy@example.test', 'name' => 'Demo Legacy Admin', 'role' => 'Legacy Admin', 'initials' => 'DL'],
        ],
        'CFIM' => [
            ['email' => 'demo.cfim.member@example.test', 'name' => 'Demo CFIM Member', 'role' => 'Member', 'initials' => 'CM'],
            ['email' => 'demo.cfim.head@example.test', 'name' => 'Demo CFIM Project Head', 'role' => 'Project Head', 'initials' => 'CH'],
            ['email' => 'demo.cfim.officer@example.test', 'name' => 'Demo CFIM Facilitating Officer', 'role' => 'Facilitating Officer', 'initials' => 'CO'],
        ],
        'CHEAR' => [
            ['email' => 'demo.chear.member@example.test', 'name' => 'Demo CHEAR Member', 'role' => 'Member', 'initials' => 'HM'],
            ['email' => 'demo.chear.head@example.test', 'name' => 'Demo CHEAR Project Head', 'role' => 'Project Head', 'initials' => 'HH'],
            ['email' => 'demo.chear.officer@example.test', 'name' => 'Demo CHEAR Facilitating Officer', 'role' => 'Facilitating Officer', 'initials' => 'HO'],
        ],
        'CADS' => [
            ['email' => 'demo.cads.member@example.test', 'name' => 'Demo CADS Member', 'role' => 'Member', 'initials' => 'AM'],
            ['email' => 'demo.cads.head@example.test', 'name' => 'Demo CADS Project Head', 'role' => 'Project Head', 'initials' => 'AH'],
            ['email' => 'demo.cads.officer@example.test', 'name' => 'Demo CADS Facilitating Officer', 'role' => 'Facilitating Officer', 'initials' => 'AO'],
        ],
        'Cross-committee' => [
            ['email' => 'demo.cross@example.test', 'name' => 'Demo Cross-Committee Member', 'role' => 'CFIM + CHEAR', 'initials' => 'CC'],
        ],
    ],

    // Local-only manifest of every record the demo seeder creates, used by
    // `demo:remove` to delete exactly those rows and nothing else.
    'manifest_path' => env('DEMO_MANIFEST_PATH', storage_path('app/demo-manifest.json')),
];
