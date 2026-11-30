<?php

namespace App\Modules\Catalog\Actions;

use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Support\AdUsage;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * A category that ads point at can be hidden but never removed.
 */
class DeleteCategory
{
    public function __construct(
        private readonly AdUsage $ads,
        private readonly AuditLogger $audit,
    ) {}

    public function execute(Category $category, ?User $actor = null): void
    {
        if ($this->ads->countForCategory($category->getKey()) > 0) {
            throw ValidationException::withMessages([
                'category' => __('admin.category_has_ads_hide_instead'),
            ]);
        }

        if ($category->children()->exists()) {
            throw ValidationException::withMessages([
                'category' => __('admin.category_has_children'),
            ]);
        }

        $old = ['name' => $category->name, 'parent_id' => $category->parent_id];

        DB::transaction(function () use ($category, $old, $actor) {
            $category->delete();

            $this->audit->record('category.deleted', Category::class, $old, [], $actor);
        });
    }
}
