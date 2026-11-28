<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => is_string($this->email) ? mb_strtolower(trim($this->email)) : $this->email,
            'mobile' => is_string($this->mobile) ? preg_replace('/[^0-9+]/', '', $this->mobile) : $this->mobile,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'mobile' => ['required', 'string', 'regex:/^\+?[0-9]{8,15}$/', 'unique:users,mobile'],
            'password' => ['required', 'string', Password::min(8)->letters()->numbers()],
            'area' => ['required', 'string', 'max:100'],
            'terms_version' => ['required', 'string', 'in:'.config('ads.terms.current_version')],
        ];
    }
}
