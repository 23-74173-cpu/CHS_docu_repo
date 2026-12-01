<?php

use App\Providers\AppServiceProvider;
use App\Providers\ProductionConfigurationGuard;

return [
    AppServiceProvider::class,
    ProductionConfigurationGuard::class,
];
