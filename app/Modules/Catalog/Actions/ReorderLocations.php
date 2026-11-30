<?php

namespace App\Modules\Catalog\Actions;

use App\Modules\Catalog\Models\Location;
use App\Modules\Catalog\Repositories\Contracts\LocationRepository;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReorderLocations
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly LocationRepository $locations,
    ) {}

    public function execute(?int $parentId, array $ids, ?User $actor = null): void
    {
        $items = $this->locations->inLevel($parentId, $ids);

        if ($items->count() !== count($ids)) {
            throw ValidationException::withMessages([
                'ids' => __('admin.reorder_same_level'),
            ]);
        }

        DB::transaction(function () use ($ids, $actor, $parentId) {
            foreach (array_values($ids) as $index => $id) {
                $this->locations->setPosition($id, $index + 1);
            }

            $this->audit->record('location.reordered', Location::class, [], [
                'parent_id' => $parentId,
                'ids' => $ids,
            ], $actor);
        });
    }
}
