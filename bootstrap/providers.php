<?php

use App\Providers\AppServiceProvider;
use App\Providers\FortifyServiceProvider;
use Laravel\Octane\OctaneServiceProvider;

return [
    AppServiceProvider::class,
    FortifyServiceProvider::class,
    OctaneServiceProvider::class,
];
