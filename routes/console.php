<?php

use App\Services\Central\CentralDatabaseHealthCheck;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('central:health', function (CentralDatabaseHealthCheck $healthCheck) {
    $this->table(['Check', 'Value'], collect($healthCheck->check())
        ->map(fn ($value, $key) => [$key, is_bool($value) ? ($value ? 'yes' : 'no') : $value])
        ->all());
})->purpose('Check Central Platform database identity, TLS, and timezone');

Artisan::command('central:migrate', function () {
    return $this->call('migrate', [
        '--database' => 'central_migration',
        '--path' => 'database/migrations/central',
    ]);
})->purpose('Run only the Central Platform database migrations');
