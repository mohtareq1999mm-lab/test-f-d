<?php

namespace App\Modules\Accounts\Repositories\Eloquent;

use App\Modules\Accounts\Domain\Enums\GrantStatus;
use App\Modules\Accounts\Models\FreeGrant;
use App\Modules\Accounts\Repositories\Contracts\FreeGrantRepository;
use Illuminate\Database\Eloquent\Collection;

class EloquentFreeGrantRepository implements FreeGrantRepository
{
    public function unfinished(): Collection
    {
        return FreeGrant::query()
            ->whereIn('status', [GrantStatus::Queued, GrantStatus::Running])
            ->get();
    }

    public function latest(): ?FreeGrant
    {
        return FreeGrant::query()->latest('id')->first();
    }

    public function create(array $attributes): FreeGrant
    {
        return FreeGrant::create($attributes);
    }
}
