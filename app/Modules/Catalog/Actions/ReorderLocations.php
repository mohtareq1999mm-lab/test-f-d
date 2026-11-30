<?php

namespace App\Modules\Catalog\Actions;

use App\Modules\Catalog\Models\Location;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * @param  array<int, int>  $ids
 */
class ReorderLocations
{
    public function __construct(
        private readonly AuditLogger $audit,
    ) {}

    public function execute(?int $parentId, array $ids, ?User $actor = null): void
    {
        $locations = Location::query()
            ->where('parent_id', $parentId)
            ->whereIn('id', $ids)
            ->get();

        if ($locations->count() !== count($ids)) {
            throw ValidationException::withMessages([
                'ids' => __('admin.reorder_same_level'),
            ]);
        }

        DB::transaction(function () use ($ids, $actor, $parentId) {
            foreach (array_values($ids) as $index => $id) {
                Location::query()->whereKey($id)->update(['position' => $index + 1]);
            }

            $this->audit->record('location.reordered', Location::class, [], [
                'parent_id' => $parentId,
                'ids' => $ids,
            ], $actor);
        });
    }
}
