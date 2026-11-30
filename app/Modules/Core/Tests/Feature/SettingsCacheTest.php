<?php

use App\Modules\Core\Database\Seeders\SettingsSeeder;
use App\Modules\Core\Services\SettingService;
use Illuminate\Support\Facades\Cache;

it('reads settings back from a cache store that serializes', function () {
    config(['cache.default' => 'file', 'cache.stores.file.path' => storage_path('framework/testing/cache-'.uniqid())]);
    Cache::purge('file');

    $this->seed(SettingsSeeder::class);

    $service = app(SettingService::class);

    $service->all();
    Cache::forget('unrelated');

    expect($service->get('general.currency'))->toBe('EGP')
        ->and($service->get('free.ads_count'))->toBe(5);
});
