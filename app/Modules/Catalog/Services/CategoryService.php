<?php

namespace App\Modules\Catalog\Services;

use App\Modules\Catalog\Actions\CreateCategory;
use App\Modules\Catalog\Actions\DeleteCategory;
use App\Modules\Catalog\Actions\ReorderCategories;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Repositories\Contracts\CategoryRepository;
use App\Modules\Catalog\Support\AdUsage;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\AuditLogger;
use Illuminate\Validation\ValidationException;

/**
 * The category tree: as deep as the Admin builds it, ordered inside each level,
 * hidden rather than deleted once ads point at a category, and never moved
 * inside itself.
 */
class CategoryService
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly AdUsage $ads,
        private readonly CreateCategory $createCategory,
        private readonly DeleteCategory $deleteCategory,
        private readonly ReorderCategories $reorderCategories,
        private readonly CategoryRepository $categories,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, ?User $actor = null): Category
    {
        return $this->createCategory->execute($data, $actor);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Category $category, array $data, ?User $actor = null): Category
    {
        $old = [
            'name' => $category->name,
            'slug' => $category->slug,
            'parent_id' => $category->parent_id,
            'is_hidden' => $category->is_hidden,
        ];

        $attributes = array_filter([
            'name' => $data['name'] ?? null,
            'slug' => $data['slug'] ?? null,
        ], fn ($value) => $value !== null);

        if (array_key_exists('parent_id', $data)) {
            $parentId = $this->resolveParent($category, $data['parent_id']);

            if ($parentId !== $category->parent_id) {
                $attributes['parent_id'] = $parentId;
                // A moved category goes to the end of its new level instead of
                // keeping a position that belongs to the old one.
                $attributes['position'] = $this->categories->nextPosition($parentId);
            }
        }

        if (array_key_exists('is_hidden', $data)) {
            $attributes['is_hidden'] = (bool) $data['is_hidden'];
            $attributes['hidden_at'] = $data['is_hidden'] ? now() : null;
        }

        $category->forceFill($attributes)->save();

        $this->audit->record('category.updated', $category, $old, [
            'name' => $category->name,
            'slug' => $category->slug,
            'parent_id' => $category->parent_id,
            'is_hidden' => $category->is_hidden,
        ], $actor);

        return $category->refresh();
    }

    /**
     * A category that ads point at can be hidden but never removed.
     */
    public function delete(Category $category, ?User $actor = null): void
    {
        $this->deleteCategory->execute($category, $actor);
    }

    /**
     * @param  array<int, int>  $ids
     */
    public function reorder(?int $parentId, array $ids, ?User $actor = null): void
    {
        $this->reorderCategories->execute($parentId, $ids, $actor);
    }

    /**
     * With a tree of any depth, a node moved under its own child would cut that
     * branch off the tree for good. The move is refused before it happens.
     */
    private function resolveParent(Category $category, ?int $parentId): ?int
    {
        if ($parentId === null) {
            return null;
        }

        if ($parentId === (int) $category->getKey() || in_array($parentId, $category->descendantIds(), true)) {
            throw ValidationException::withMessages([
                'parent_id' => __('admin.category_cannot_move_inside_itself'),
            ]);
        }

        $this->categories->findOrFail($parentId);

        return $parentId;
    }
}
