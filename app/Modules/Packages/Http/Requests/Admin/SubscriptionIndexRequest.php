<?php

namespace App\Modules\Packages\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class SubscriptionIndexRequest extends FormRequest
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
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
        ];
    }
}
