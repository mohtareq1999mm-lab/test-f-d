<?php

namespace App\Modules\Coupons\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class PartnerIndexRequest extends FormRequest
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
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
