<?php

namespace App\Modules\Accounts\Repositories\Contracts;

use App\Modules\Accounts\Models\FreeGrant;
use Illuminate\Database\Eloquent\Collection;

interface FreeGrantRepository
{
    /**
     * Grants that are queued or still running.
     *
     * @return Collection<int, FreeGrant>
     */
    public function unfinished(): Collection;

    public function latest(): ?FreeGrant;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): FreeGrant;
}
