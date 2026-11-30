<?php

namespace App\Modules\Search\Repositories\Eloquent;

use App\Modules\Ads\Models\Ad;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Location;
use App\Modules\Search\Repositories\Contracts\SearchRepository;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class EloquentSearchRepository implements SearchRepository
{
    public function visibleAds(): Builder
    {
        return Ad::query()
            ->visible()
            ->with(['category', 'location', 'approvedContent']);
    }

    public function findCategory(int|string $id): Category
    {
        return Category::query()->findOrFail($id);
    }

    public function findLocation(int|string $id): Location
    {
        return Location::query()->findOrFail($id);
    }

    public function sitemapAds(): Collection
    {
        return Ad::query()
            ->visible()
            ->orderByDesc('updated_at')
            ->get();
    }

    public function sitemapCategories(): Collection
    {
        return Category::query()
            ->visible()
            ->orderBy('position')
            ->get();
    }

    public function rebuildIndex(int $chunk): int
    {
        Ad::removeAllFromSearch();

        $count = 0;

        Ad::query()
            ->visible()
            ->with('approvedContent')
            ->chunkById($chunk, function ($ads) use (&$count): void {
                $count += $ads->count();
                $ads->searchable();
            });

        return $count;
    }
}
