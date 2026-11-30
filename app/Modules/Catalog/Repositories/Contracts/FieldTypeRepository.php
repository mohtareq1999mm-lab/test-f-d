<?php

namespace App\Modules\Catalog\Repositories\Contracts;

use App\Modules\Catalog\Models\FieldType;
use Illuminate\Database\Eloquent\Collection;

interface FieldTypeRepository
{
    /**
     * @return Collection<int, FieldType>
     */
    public function allOrdered(): Collection;

    public function idByKey(string $key): int|string|null;
}
