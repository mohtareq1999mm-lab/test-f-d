<?php

namespace App\Modules\Placement\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class HomePlacementStoreRequest extends FormRequest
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
            'ad_id' => ['required', 'integer', 'exists:ads,id'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'is_override' => ['sometimes', 'boolean'],
        ];
    }
}
