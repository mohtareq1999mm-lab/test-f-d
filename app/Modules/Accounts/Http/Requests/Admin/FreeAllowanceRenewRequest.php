<?php

namespace App\Modules\Accounts\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class FreeAllowanceRenewRequest extends FormRequest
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
            'force' => ['sometimes', 'boolean'],
        ];
    }
}
