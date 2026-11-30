<?php

namespace App\Modules\Coupons\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class CouponBatchStoreRequest extends FormRequest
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
            'partner_id' => ['required', 'integer', 'exists:partners,id'],
            'name' => ['required', 'array'],
            'name.ar' => ['required', 'string', 'max:120'],
            'name.en' => ['nullable', 'string', 'max:120'],
            'quantity' => ['required', 'integer', 'min:1', 'max:5000'],
            'prefix' => ['required', 'string', 'regex:/^[A-Za-z]{3}$/'],
            'digits' => ['nullable', 'integer', 'min:6', 'max:12'],
            'discount_type' => ['required', 'string', 'in:percent,fixed'],
            'discount_value' => ['required', 'numeric', 'min:0'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'total_uses' => ['nullable', 'integer', 'min:1'],
            'uses_per_code' => ['nullable', 'integer', 'min:1', 'max:100'],
            'uses_per_user' => ['nullable', 'integer', 'min:1', 'max:100'],
            'package_ids' => ['nullable', 'array'],
            'package_ids.*' => ['integer', 'exists:packages,id'],
        ];
    }
}
