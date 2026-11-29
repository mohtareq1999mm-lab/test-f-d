<?php

use App\Modules\Ads\Enums\AdStatus;
use App\Modules\Ads\Models\Ad;
use App\Modules\Catalog\Models\Category;
use App\Modules\Core\Models\User;
use App\Modules\Packages\Models\Subscription;
use Database\Seeders\DemoSeeder;

it('fills the platform with Arabic demo data and can run twice', function () {
    $this->seed(DemoSeeder::class);
    $this->seed(DemoSeeder::class);

    expect(User::query()->where('email', DemoSeeder::ADMIN_EMAIL)->count())->toBe(1)
        ->and(Category::query()->count())->toBe(3)
        ->and(Ad::query()->where('status', AdStatus::Live)->count())->toBe(9)
        ->and(Ad::query()->where('status', AdStatus::Pending)->count())->toBe(2)
        ->and(Ad::query()->where('status', AdStatus::Rejected)->count())->toBe(1);

    $this->getJson('/api/v1/home')->assertOk()->assertJsonCount(4, 'data');
    expect(Subscription::query()->where('status', 'active')->count())->toBe(1);

    $this->getJson('/api/v1/pages/terms')->assertOk();
    $this->getJson('/api/v1/pages/draft-offer')->assertNotFound();
    $this->getJson('/api/v1/report-reasons')->assertOk()->assertJsonCount(4, 'data');

    $this->getJson('/api/v1/ads')->assertOk()->assertJsonCount(9, 'data');
});

it('refuses to run in production', function () {
    app()->instance('env', 'production');

    (new DemoSeeder)->run();
})->throws(RuntimeException::class);
