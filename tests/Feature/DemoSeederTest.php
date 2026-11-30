<?php

use App\Modules\Ads\Domain\Enums\AdStatus;
use App\Modules\Ads\Models\Ad;
use App\Modules\Catalog\Models\Category;
use App\Modules\Core\Models\User;
use App\Modules\Packages\Models\Subscription;
use Database\Seeders\DemoSeeder;

it('fills the platform with Arabic demo data and can run twice', function () {
    $this->seed(DemoSeeder::class);
    $this->seed(DemoSeeder::class);

    expect(User::query()->where('email', DemoSeeder::ADMIN_EMAIL)->count())->toBe(1)
        ->and(Category::query()->count())->toBe(7)
        ->and(Ad::query()->where('status', AdStatus::Live)->count())->toBe(101)
        ->and(Ad::query()->where('status', AdStatus::Pending)->count())->toBe(2)
        ->and(Ad::query()->where('status', AdStatus::Rejected)->count())->toBe(1);

    $this->getJson('/api/v1/home')->assertOk()->assertJsonCount(4, 'data');
    expect(Subscription::query()->where('status', 'active')->count())->toBe(1);

    $this->getJson('/api/v1/pages/terms')->assertOk();
    $this->getJson('/api/v1/pages/draft-offer')->assertNotFound();
    $this->getJson('/api/v1/report-reasons')->assertOk()->assertJsonCount(4, 'data');

    $this->getJson('/api/v1/ads')->assertOk()->assertJsonCount(20, 'data');
});

it('refuses to run in production', function () {
    app()->instance('env', 'production');

    (new DemoSeeder)->run();
})->throws(RuntimeException::class);

it('shows the owner the title of a rejected ad', function () {
    $this->seed(DemoSeeder::class);

    $owner = User::where('email', 'hala@4deal.test')->firstOrFail();
    $token = auth('api')->login($owner);

    $rows = $this->withHeader('Authorization', 'Bearer '.$token)->getJson('/api/v1/my/ads')->assertOk()->json('data');
    $rejected = collect($rows)->firstWhere('status', 'rejected');

    expect($rejected['title'])->not->toBeNull();
});
