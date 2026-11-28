<?php

namespace App\Services\Categories;

use App\Models\Category;
use App\Models\FieldType;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Settings\SettingService;
use App\Support\Categories\AdUsage;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The category tree: two levels, ordered per level, hidden rather than deleted
 * once ads point at a category.
 */
class CategoryService
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly AdUsage $ads,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, ?User $actor = null): Category
    {
        $parentId = $data['parent_id'] ?? null;

        if ($parentId !== null) {
            $parent = Category::query()->findOrFail($parentId);

            if (! $parent->isMain()) {
                throw ValidationException::withMessages([
                    'parent_id' => __('admin.categories_two_levels'),
                ]);
            }
        }

        return DB::transaction(function () use ($data, $actor) {
            $category = Category::create([
                'parent_id' => $data['parent_id'] ?? null,
                'name' => $data['name'],
                'slug' => $data['slug'],
                'is_hidden' => (bool) ($data['is_hidden'] ?? false),
                'hidden_at' => ($data['is_hidden'] ?? false) ? now() : null,
            ]);

            // Every category has an image field (Product Owner decision), and a
            // subcategory inherits its parent's, so only a main category gets
            // its own automatically.
            if ($category->isMain()) {
                $category->fields()->create([
                    'field_type_id' => FieldType::query()->where('key', 'images')->value('id'),
                    'key' => 'images',
                    'label' => ['ar' => 'الصور', 'en' => 'Images'],
                    'is_required' => true,
                    'position' => 1,
                    'max_files' => (int) app(SettingService::class)->get('content.media_max_images', 10),
                    'max_size_kb' => (int) app(SettingService::class)->get('content.media_max_image_kb', 5120),
                ]);
            }

            $this->audit->record('category.created', $category, [], [
                'name' => $category->name,
                'parent_id' => $category->parent_id,
            ], $actor);

            return $category->refresh();
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Category $category, array $data, ?User $actor = null): Category
    {
        $old = [
            'name' => $category->name,
            'slug' => $category->slug,
            'is_hidden' => $category->is_hidden,
        ];

        $attributes = array_filter([
            'name' => $data['name'] ?? null,
            'slug' => $data['slug'] ?? null,
        ], fn ($value) => $value !== null);

        if (array_key_exists('is_hidden', $data)) {
            $attributes['is_hidden'] = (bool) $data['is_hidden'];
            $attributes['hidden_at'] = $data['is_hidden'] ? now() : null;
        }

        $category->forceFill($attributes)->save();

        $this->audit->record('category.updated', $category, $old, [
            'name' => $category->name,
            'slug' => $category->slug,
            'is_hidden' => $category->is_hidden,
        ], $actor);

        return $category->refresh();
    }

    /**
     * A category that ads point at can be hidden but never removed.
     */
    public function delete(Category $category, ?User $actor = null): void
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

    /**
     * @param  array<int, int>  $ids
     */
    public function reorder(?int $parentId, array $ids, ?User $actor = null): void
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
