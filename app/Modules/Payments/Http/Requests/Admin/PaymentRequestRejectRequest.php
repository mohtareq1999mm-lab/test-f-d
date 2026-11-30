<?php

namespace App\Modules\Payments\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class PaymentRequestRejectRequest extends FormRequest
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
            'reason' => ['required', 'string', 'max:1000'],
        ];
    }
}
