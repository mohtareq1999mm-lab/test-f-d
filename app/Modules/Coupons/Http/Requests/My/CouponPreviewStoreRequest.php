<?php

namespace App\Modules\Coupons\Http\Requests\My;

use Illuminate\Foundation\Http\FormRequest;

class CouponPreviewStoreRequest extends FormRequest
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
            'package_id' => ['required', 'integer', 'exists:packages,id'],
            'coupon_code' => ['required', 'string', 'max:64'],
        ];
    }
}
