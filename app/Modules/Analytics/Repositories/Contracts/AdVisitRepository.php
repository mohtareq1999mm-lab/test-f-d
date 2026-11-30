<?php

namespace App\Modules\Analytics\Repositories\Contracts;

use App\Modules\Analytics\Models\AdVisit;
use Illuminate\Support\Collection;

interface AdVisitRepository
{
    public function find(int|string $adId, string $visitorKey): ?AdVisit;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): AdVisit;

    /**
     * Visit rows per ad.
     *
     * @param  array<int, int|string>  $adIds
     * @return Collection<int|string, mixed>
     */
    public function visitorTotals(array $adIds): Collection;

    /**
     * Contact events per ad and type, with the number of distinct people.
     *
     * @param  array<int, int|string>  $adIds
     * @return Collection<int|string, Collection<int, mixed>>
     */
    public function contactEventTotals(array $adIds): Collection;
}
