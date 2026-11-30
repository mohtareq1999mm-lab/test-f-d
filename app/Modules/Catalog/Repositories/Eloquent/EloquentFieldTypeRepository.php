<?php

namespace App\Modules\Catalog\Repositories\Eloquent;

use App\Modules\Catalog\Models\FieldType;
use App\Modules\Catalog\Repositories\Contracts\FieldTypeRepository;
use Illuminate\Database\Eloquent\Collection;

class EloquentFieldTypeRepository implements FieldTypeRepository
{
    public function allOrdered(): Collection
    {
        return FieldType::query()->orderBy('id')->get();
    }

    public function idByKey(string $key): int|string|null
    {
        return FieldType::query()->where('key', $key)->value('id');
    }
}
