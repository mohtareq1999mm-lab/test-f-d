<?php

namespace App\Support\Categories;

use App\Models\Category;
use App\Models\CategoryField;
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
            : $category->parent->fields()->with('options')->where('is_hidden', false)->get();

        $own = $category->fields()->with('options')->where('is_hidden', false)->get();

        return $inherited->concat($own)->values();
    }
}
