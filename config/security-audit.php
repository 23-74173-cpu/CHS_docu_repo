<?php

return [
    // Operator-provisioned logical dataset identity; never generated per
    // request. Required in production: a missing or malformed value refuses
    // boot (App\Providers\ProductionConfigurationGuard) because every
    // protected mutation would otherwise fail closed at runtime. Generate the
    // value once per dataset with a UUID v4/v7 tool and keep it in the
    // operator's secret store; never commit a real value.
    'origin_uuid' => env('SECURITY_AUDIT_ORIGIN_UUID'),
];
