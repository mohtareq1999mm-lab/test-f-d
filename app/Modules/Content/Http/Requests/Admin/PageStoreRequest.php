<?php

namespace App\Modules\Content\Http\Requests\Admin;

use App\Modules\Content\Models\Page;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PageStoreRequest extends FormRequest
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
            'slug' => ['required', 'string', 'max:120', 'alpha_dash', Rule::unique('pages', 'slug')],
            'type' => ['sometimes', Rule::in(Page::TYPES)],
            'title' => ['required', 'array'],
            'title.ar' => ['required', 'string', 'max:160'],
            'title.en' => ['nullable', 'string', 'max:160'],
            'body' => ['required', 'array'],
            'body.ar' => ['required', 'string'],
            'body.en' => ['nullable', 'string'],
            'is_published' => ['sometimes', 'boolean'],
        ];
    }
}
