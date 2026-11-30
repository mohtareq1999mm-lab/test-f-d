<?php

namespace App\Modules\Content\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class PageUpdateRequest extends FormRequest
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
            'title' => ['sometimes', 'array'],
            'title.ar' => ['required_with:title', 'string', 'max:160'],
            'title.en' => ['nullable', 'string', 'max:160'],
            'body' => ['sometimes', 'array'],
            'body.ar' => ['required_with:body', 'string'],
            'body.en' => ['nullable', 'string'],
        ];
    }
}
