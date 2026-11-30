<?php

namespace App\Modules\Placement\Repositories\Eloquent;

use App\Modules\Placement\Models\HomeSection;
use App\Modules\Placement\Repositories\Contracts\HomeSectionRepository;
use Illuminate\Database\Eloquent\Collection;

class EloquentHomeSectionRepository implements HomeSectionRepository
{
    public function ordered(): Collection
    {
        return HomeSection::query()->orderBy('position')->orderBy('id')->get();
    }

    public function visibleNow(): Collection
    {
        return HomeSection::query()
            ->visibleNow()
            ->orderBy('position')
            ->orderBy('id')
            ->get();
    }

    public function create(array $attributes): HomeSection
    {
        return HomeSection::query()->create($attributes);
    }

    public function nextPosition(): int
    {
        return (int) HomeSection::query()->max('position') + 1;
    }

    public function positions(): array
    {
        return HomeSection::query()->orderBy('position')->pluck('position', 'id')->all();
    }

    public function moveTo(array $ids): void
    {
        foreach ($ids as $index => $id) {
            HomeSection::query()->whereKey($id)->update(['position' => $index + 1]);
        }
    }
}
