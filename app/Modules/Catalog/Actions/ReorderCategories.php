<?php

namespace App\Modules\Catalog\Actions;

use App\Modules\Catalog\Models\Category;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * @param  array<int, int>  $ids
 */
class ReorderCategories
{
    public function __construct(
        private readonly AuditLogger $audit,
    ) {}

    public function execute(?int $parentId, array $ids, ?User $actor = null): void
    {
        $categories = Category::query()
            ->where('parent_id', $parentId)
            ->whereIn('id', $ids)
            ->get();

        if ($categories->count() !== count($ids)) {
            throw ValidationException::withMessages([
                'ids' => __('admin.reorder_same_level'),
            ]);
        }

        DB::transaction(function () use ($ids, $actor, $parentId) {
            // Positions are written here rather than through the package, so
            // the order stays inside one level of the tree.
            foreach (array_values($ids) as $index => $id) {
                Category::query()->whereKey($id)->update(['position' => $index + 1]);
            }

            $this->audit->record('category.reordered', Category::class, [], [
                'parent_id' => $parentId,
                'ids' => $ids,
            ], $actor);
        });
    }
}
