<?php

namespace App\Modules\Catalog\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class CategoryFieldUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'label' => ['sometimes', 'array'],
            'label.ar' => ['required_with:label', 'string', 'max:120'],
            'label.en' => ['nullable', 'string', 'max:120'],
            'placeholder' => ['sometimes', 'nullable', 'array'],
            'is_required' => ['sometimes', 'boolean'],
            'is_filterable' => ['sometimes', 'boolean'],
            'is_hidden' => ['sometimes', 'boolean'],
            'allows_link' => ['sometimes', 'boolean'],
            'options' => ['sometimes', 'array'],
            'options.*.value' => ['required', 'string', 'max:80'],
            'options.*.name' => ['required', 'array'],
            'options.*.name.ar' => ['required', 'string', 'max:120'],
            'options.*.name.en' => ['nullable', 'string', 'max:120'],
        ];
    }
}
