<?php

namespace App\Modules\Catalog\Repositories\Eloquent;

use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Repositories\Contracts\CategoryRepository;
use Illuminate\Database\Eloquent\Collection;

class EloquentCategoryRepository implements CategoryRepository
{
    public function adminTree(): Collection
    {
        return Category::query()
            ->whereNull('parent_id')
            ->with('childrenRecursive')
            ->orderBy('position')
            ->get();
    }

    public function visibleTree(): Collection
    {
        return Category::query()
            ->visible()
            ->whereNull('parent_id')
            ->with('visibleChildren')
            ->orderBy('position')
            ->get();
    }

    public function forHome(array $ids): Collection
    {
        return Category::query()
            ->visible()
            ->when($ids !== [], fn ($query) => $query->whereIn('id', $ids))
            ->when($ids === [], fn ($query) => $query->whereNull('parent_id'))
            ->orderBy('position')
            ->with('visibleChildren')
            ->get();
    }

    public function findOrFail(int|string $id): Category
    {
        return Category::query()->findOrFail($id);
    }

    public function create(array $attributes): Category
    {
        return Category::create($attributes);
    }

    public function nextPosition(?int $parentId): int
    {
        return (int) Category::query()
            ->where('parent_id', $parentId)
            ->max('position') + 1;
    }

    public function inLevel(?int $parentId, array $ids): Collection
    {
        return Category::query()
            ->where('parent_id', $parentId)
            ->whereIn('id', $ids)
            ->get();
    }

    public function setPosition(int|string $id, int $position): void
    {
        Category::query()->whereKey($id)->update(['position' => $position]);
    }
}
