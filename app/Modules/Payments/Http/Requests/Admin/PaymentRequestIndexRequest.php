<?php

namespace App\Modules\Payments\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class PaymentRequestIndexRequest extends FormRequest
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
            'status' => ['nullable', 'string', 'in:pending,approved,rejected,all'],
            'package_id' => ['nullable', 'integer', 'exists:packages,id'],
            'payment_method_id' => ['nullable', 'integer', 'exists:payment_methods,id'],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ];
    }
}
