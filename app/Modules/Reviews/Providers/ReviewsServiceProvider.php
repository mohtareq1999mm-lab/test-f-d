<?php

namespace App\Modules\Reviews\Providers;

use Illuminate\Support\ServiceProvider;

/**
 * The Reviews module: a visitor's rating of an ad, and the reports that send an
 * ad, a review or a user to the moderators.
 */
class ReviewsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        //
    }
}
