<?php

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;
use Laravel\Boost\Support\Config;

// Boost es una herramienta opcional del equipo; no debe bloquear la instalación inicial.
require __DIR__.'/../vendor/autoload.php';
if (! class_exists(Config::class) || ! is_file(__DIR__.'/../boost.json')) {
    exit(0);
}
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (! $app->make(Config::class)->isValid()) {
    exit(0);
}
$codigo = Artisan::call('boost:update', ['--ansi' => true, '--no-discover' => true]);
echo Artisan::output();
exit($codigo);
