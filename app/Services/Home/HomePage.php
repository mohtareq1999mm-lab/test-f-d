<?php

namespace App\Services\Home;

use App\Models\HomeSection;
use App\Modules\Ads\Http\Resources\AdCardResource;
use App\Modules\Catalog\Http\Resources\CategoryResource;
use App\Modules\Catalog\Models\Category;
use App\Services\Placement\HomePlacements;

/**
 * The home page as the Admin built it: the sections that are visible now, in
 * his order, each with the content its type needs. Nothing here is cached in
 * the application, so a change shows without a new release.
 */
class HomePage
{
    public function __construct(private readonly HomePlacements $placements) {}

    /**
     * @return array<int, array<string, mixed>>
     */
    public function sections(): array
    {
        return HomeSection::query()
            ->visibleNow()
            ->orderBy('position')
            ->orderBy('id')
            ->get()
            ->map(fn (HomeSection $section) => $this->payload($section))
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(HomeSection $section): array
    {
        $base = [
            'id' => $section->getKey(),
            'type' => $section->type,
            'title' => $section->title,
            'position' => $section->position,
        ];

        return match ($section->type) {
            'banner' => $base + [
                'body' => $section->body,
                'image' => $section->getFirstMediaUrl(HomeSection::COLLECTION_IMAGE) ?: null,
                'link' => $section->settings['link'] ?? null,
            ],
            'categories' => $base + ['categories' => $this->categories($section)],
            'ads_slider' => $base + ['ads' => $this->sliderAds()],
            default => $base + ['body' => $section->body],
        };
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function categories(HomeSection $section): array
    {
        $ids = $section->settings['category_ids'] ?? null;

        $categories = Category::query()
            ->visible()
            ->when(is_array($ids) && $ids !== [], fn ($query) => $query->whereIn('id', $ids))
            ->when(! is_array($ids) || $ids === [], fn ($query) => $query->whereNull('parent_id'))
            ->orderBy('position')
            ->with('visibleChildren')
            ->get();

        return CategoryResource::collection($categories)->resolve();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function sliderAds(): array
    {
        return AdCardResource::collection($this->placements->slider()->map->ad->values())->resolve();
    }
}
