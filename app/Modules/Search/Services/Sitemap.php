<?php

namespace App\Modules\Search\Services;

use App\Modules\Ads\Models\Ad;
use App\Modules\Catalog\Models\Category;
use App\Modules\Search\Repositories\Contracts\SearchRepository;
use Illuminate\Support\Facades\Cache;

/**
 * What a search engine should crawl: the categories and the ads a visitor may
 * see right now. Built once a day and thrown away when the day turns.
 */
class Sitemap
{
    public const CACHE_KEY = 'sitemap.urls';

    public function __construct(private readonly SearchRepository $repository) {}

    /**
     * @return array<int, array{url: string, lastmod: string|null, type: string}>
     */
    public function urls(): array
    {
        return Cache::remember(self::CACHE_KEY, now()->addDay(), function (): array {
            $ads = $this->repository->sitemapAds()
                ->map(fn (Ad $ad) => [
                    'url' => '/ads/'.$ad->address(),
                    'lastmod' => $ad->updated_at?->toAtomString(),
                    'type' => 'ad',
                ]);

            $categories = $this->repository->sitemapCategories()
                ->map(fn (Category $category) => [
                    'url' => '/categories/'.$category->slug,
                    'lastmod' => $category->updated_at?->toAtomString(),
                    'type' => 'category',
                ]);

            return $ads->concat($categories)->values()->all();
        });
    }
}
