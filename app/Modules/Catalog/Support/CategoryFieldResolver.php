<?php

namespace App\Modules\Catalog\Support;

use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\CategoryField;
use Illuminate\Support\Collection;

/**
 * The fields an ad form shows for a category: the fields of the parent first,
 * then the category's own. Hidden fields are left out, so a field the Admin
 * removed stops being asked without touching the values already saved on ads.
 */
class CategoryFieldResolver
{
    /**
     * @return Collection<int, CategoryField>
     */
    public function forCategory(Category $category): Collection
    {
        $inherited = $category->parent === null
            ? collect()
            : $category->parent->fields()->with(['options', 'fieldType'])->where('is_hidden', false)->get();

        // The subcategory cannot remove an inherited field, so a key the parent
        // already asks is answered once, by the parent's field.
        $inheritedKeys = $inherited->pluck('key');

        $own = $category->fields()
            ->with(['options', 'fieldType'])
            ->where('is_hidden', false)
            ->get()
            ->reject(fn (CategoryField $field) => $inheritedKeys->contains($field->key));

        return $inherited->concat($own)->values();
    }
}
