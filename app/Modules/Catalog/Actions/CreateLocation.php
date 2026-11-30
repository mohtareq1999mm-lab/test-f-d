<?php

namespace App\Modules\Catalog\Actions;

use App\Modules\Catalog\Models\Location;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\AuditLogger;
use Illuminate\Support\Facades\DB;

/**
 * @param  array<string, mixed>  $data
 */
class CreateLocation
{
    public function __construct(
        private readonly AuditLogger $audit,
    ) {}

    public function execute(array $data, ?User $actor = null): Location
    {
        if (($data['parent_id'] ?? null) !== null) {
            Location::query()->findOrFail($data['parent_id']);
        }

        return DB::transaction(function () use ($data, $actor) {
            $location = Location::create([
                'parent_id' => $data['parent_id'] ?? null,
                'name' => $data['name'],
                'slug' => $data['slug'],
                'is_hidden' => (bool) ($data['is_hidden'] ?? false),
            ]);

            $this->audit->record('location.created', $location, [], [
                'name' => $location->name,
                'parent_id' => $location->parent_id,
            ], $actor);

            return $location->refresh();
        });
    }
}
