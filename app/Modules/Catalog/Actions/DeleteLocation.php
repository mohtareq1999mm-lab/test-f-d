<?php

namespace App\Modules\Catalog\Actions;

use App\Modules\Catalog\Models\Location;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DeleteLocation
{
    public function __construct(
        private readonly AuditLogger $audit,
    ) {}

    public function execute(Location $location, ?User $actor = null): void
    {
        if ($location->children()->exists()) {
            throw ValidationException::withMessages([
                'location' => __('admin.location_has_children'),
            ]);
        }

        $old = ['name' => $location->name, 'parent_id' => $location->parent_id];

        DB::transaction(function () use ($location, $old, $actor) {
            $location->delete();

            $this->audit->record('location.deleted', Location::class, $old, [], $actor);
        });
    }
}
