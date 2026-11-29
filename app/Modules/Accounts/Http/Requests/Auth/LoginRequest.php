<?php

namespace App\Modules\Accounts\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $identifier = $this->input('identifier');

        $this->merge([
            'identifier' => is_string($identifier)
                ? (filter_var(trim($identifier), FILTER_VALIDATE_EMAIL)
                    ? mb_strtolower(trim($identifier))
                    : preg_replace('/[^0-9+]/', '', $identifier))
                : $identifier,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'identifier' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ];
    }
}
