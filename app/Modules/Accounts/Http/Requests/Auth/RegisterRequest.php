<?php

namespace App\Modules\Accounts\Http\Requests\Auth;

use App\Modules\Content\Services\PageService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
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
            // The published Terms page decides the version a new account
            // accepts; until the Admin publishes one, the configured version
            // stands.
            'terms_version' => ['required', 'string', Rule::in([$this->currentTermsVersion()])],
        ];
    }

    private function currentTermsVersion(): string
    {
        $version = app(PageService::class)->currentVersion('terms');

        return $version === null
            ? (string) config('accounts.terms.current_version')
            : (string) $version;
    }
}
