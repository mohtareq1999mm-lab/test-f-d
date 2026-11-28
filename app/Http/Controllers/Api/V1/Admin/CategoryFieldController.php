<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryFieldResource;
use App\Models\Category;
use App\Models\CategoryField;
use App\Services\Categories\CategoryFieldService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CategoryFieldController extends Controller
{
    public function __construct(private readonly CategoryFieldService $fields) {}

    public function store(Request $request, Category $category): JsonResponse
    {
        $data = $request->validate([
            'field_type' => ['required', 'string', Rule::exists('field_types', 'key')],
            // A key taken by a hidden field is free again: storing it brings that
            // field back instead of duplicating it.
            'key' => ['required', 'string', 'max:60', 'alpha_dash', Rule::unique('category_fields', 'key')
                ->where('category_id', $category->id)
                ->where('is_hidden', false)],
            'label' => ['required', 'array'],
            'label.ar' => ['required', 'string', 'max:120'],
            'label.en' => ['nullable', 'string', 'max:120'],
            'placeholder' => ['sometimes', 'nullable', 'array'],
            'is_required' => ['sometimes', 'boolean'],
            'is_filterable' => ['sometimes', 'boolean'],
            'allows_link' => ['sometimes', 'boolean'],
            'max_files' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'max_size_kb' => ['sometimes', 'integer', 'min:1', 'max:1048576'],
            'options' => ['sometimes', 'array'],
            'options.*.value' => ['required', 'string', 'max:80'],
            'options.*.name' => ['required', 'array'],
            'options.*.name.ar' => ['required', 'string', 'max:120'],
            'options.*.name.en' => ['nullable', 'string', 'max:120'],
        ]);

        $field = $this->fields->create($category, $data, $request->user());

        return response()->json(['data' => new CategoryFieldResource($field)], 201);
    }

    public function update(Request $request, CategoryField $field): JsonResponse
    {
        $data = $request->validate([
            'label' => ['sometimes', 'array'],
            'label.ar' => ['required_with:label', 'string', 'max:120'],
            'label.en' => ['nullable', 'string', 'max:120'],
            'placeholder' => ['sometimes', 'nullable', 'array'],
            'is_required' => ['sometimes', 'boolean'],
            'is_filterable' => ['sometimes', 'boolean'],
            'is_hidden' => ['sometimes', 'boolean'],
            'allows_link' => ['sometimes', 'boolean'],
            'max_files' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'max_size_kb' => ['sometimes', 'integer', 'min:1', 'max:1048576'],
            'options' => ['sometimes', 'array'],
            'options.*.value' => ['required', 'string', 'max:80'],
            'options.*.name' => ['required', 'array'],
            'options.*.name.ar' => ['required', 'string', 'max:120'],
            'options.*.name.en' => ['nullable', 'string', 'max:120'],
        ]);

        $updated = $this->fields->update($field, $data, $request->user());

        return response()->json(['data' => new CategoryFieldResource($updated)]);
    }

    public function destroy(Request $request, CategoryField $field): JsonResponse
    {
        $hidden = $this->fields->hide($field, $request->user());

        return response()->json([
            'data' => new CategoryFieldResource($hidden),
            'message' => __('admin.category_field_hidden'),
        ]);
    }
}
