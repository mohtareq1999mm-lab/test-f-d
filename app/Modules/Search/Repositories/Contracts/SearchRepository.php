<?php

namespace App\Modules\Search\Repositories\Contracts;

use App\Modules\Ads\Models\Ad;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Location;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Where the search module reads ads, categories and locations.
 */
interface SearchRepository
{
    /**
     * The visible ads with what a result card shows, ready for filters.
     *
     * @return Builder<Ad>
     */
    public function visibleAds(): Builder;

    public function findCategory(int|string $id): Category;

    public function findLocation(int|string $id): Location;

    /**
     * @return Collection<int, Ad>
     */
    public function sitemapAds(): Collection;

    /**
     * @return Collection<int, Category>
     */
    public function sitemapCategories(): Collection;

    /**
     * Drop the whole search copy and write every visible ad again.
     */
    public function rebuildIndex(int $chunk): int;
}
