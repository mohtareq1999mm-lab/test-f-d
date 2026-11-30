<?php

namespace App\Modules\Catalog\Actions;

use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\FieldType;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\AuditLogger;
use Illuminate\Support\Facades\DB;

/**
 * @param  array<string, mixed>  $data
 */
class CreateCategory
{
    public function __construct(
        private readonly AuditLogger $audit,
    ) {}

    public function execute(array $data, ?User $actor = null): Category
    {
        $parentId = $data['parent_id'] ?? null;

        if ($parentId !== null) {
            Category::query()->findOrFail($parentId);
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
            // subcategory inherits its parent's, so only a top level category
            // gets its own automatically.
            if ($category->isRoot()) {
                $category->fields()->create([
                    'field_type_id' => FieldType::query()->where('key', 'images')->value('id'),
                    'key' => 'images',
                    'label' => ['ar' => 'الصور', 'en' => 'Images'],
                    'is_required' => true,
                    'position' => 1,
                ]);
            }

            $this->audit->record('category.created', $category, [], [
                'name' => $category->name,
                'parent_id' => $category->parent_id,
            ], $actor);

            return $category->refresh();
        });
    }
}
