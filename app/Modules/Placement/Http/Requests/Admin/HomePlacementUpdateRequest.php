<?php

namespace App\Modules\Placement\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class HomePlacementUpdateRequest extends FormRequest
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
            'starts_at' => ['sometimes', 'date'],
            'ends_at' => ['sometimes', 'date'],
            'position' => ['sometimes', 'integer', 'min:0'],
        ];
    }
}
