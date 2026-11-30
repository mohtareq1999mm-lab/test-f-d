<?php

namespace App\Modules\Content\Repositories\Eloquent;

use App\Modules\Content\Models\Page;
use App\Modules\Content\Models\PageVersion;
use App\Modules\Content\Repositories\Contracts\PageRepository;
use Illuminate\Database\Eloquent\Collection;

class EloquentPageRepository implements PageRepository
{
    public function allBySlug(): Collection
    {
        return Page::query()->orderBy('slug')->get();
    }

    public function findPublishedBySlug(string $slug): Page
    {
        return Page::query()->where('slug', $slug)->where('is_published', true)->firstOrFail();
    }

    public function currentVersion(string $type): ?int
    {
        return Page::query()
            ->where('type', $type)
            ->where('is_published', true)
            ->latest('id')
            ->value('current_version');
    }

    public function create(array $attributes): Page
    {
        return Page::query()->create($attributes);
    }

    public function saveVersion(Page $page, array $values): PageVersion
    {
        return PageVersion::query()->updateOrCreate(
            ['page_id' => $page->getKey(), 'version' => $page->current_version],
            $values,
        );
    }
}
