<?php

use App\Modules\Accounts\Providers\AccountsServiceProvider;
use App\Modules\Ads\Providers\AdsServiceProvider;
use App\Modules\Analytics\Providers\AnalyticsServiceProvider;
use App\Modules\Catalog\Providers\CatalogServiceProvider;
use App\Modules\Content\Providers\ContentServiceProvider;
use App\Modules\Core\Providers\CoreServiceProvider;
use App\Modules\Coupons\Providers\CouponsServiceProvider;
use App\Modules\Packages\Providers\PackagesServiceProvider;
use App\Modules\Payments\Providers\PaymentsServiceProvider;
use App\Modules\Placement\Providers\PlacementServiceProvider;
use App\Modules\Reviews\Providers\ReviewsServiceProvider;
use App\Modules\Search\Providers\SearchServiceProvider;
use App\Providers\AppServiceProvider;

return [
    AppServiceProvider::class,
    CoreServiceProvider::class,
    AccountsServiceProvider::class,
    CatalogServiceProvider::class,
    AdsServiceProvider::class,
    ReviewsServiceProvider::class,
    PackagesServiceProvider::class,
    PaymentsServiceProvider::class,
    CouponsServiceProvider::class,
    SearchServiceProvider::class,
    PlacementServiceProvider::class,
    ContentServiceProvider::class,
    AnalyticsServiceProvider::class,
];
