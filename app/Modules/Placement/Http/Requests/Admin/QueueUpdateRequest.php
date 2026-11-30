<?php

namespace App\Modules\Placement\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class QueueUpdateRequest extends FormRequest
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
            'position' => ['sometimes', 'integer', 'min:1'],
            'hold_hours' => ['sometimes', 'integer', 'min:1', 'max:720'],
        ];
    }
}
