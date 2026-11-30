<?php

namespace App\Modules\Reviews\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class AdminReviewBulkRejectRequest extends FormRequest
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
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:reviews,id'],
            'reason' => ['nullable', 'string', 'max:500'],
        ];
    }
}
