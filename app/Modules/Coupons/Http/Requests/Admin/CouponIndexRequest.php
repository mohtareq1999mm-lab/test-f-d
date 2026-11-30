<?php

namespace App\Modules\Coupons\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class CouponIndexRequest extends FormRequest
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
            'partner_id' => ['nullable', 'integer', 'exists:partners,id'],
            'batch_id' => ['nullable', 'integer', 'exists:coupon_batches,id'],
            'status' => ['nullable', 'string', 'in:unused,reserved,used,expired,all'],
        ];
    }
}
