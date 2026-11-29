<?php

namespace App\Modules\Accounts\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->mobile)) {
            $this->merge(['mobile' => preg_replace('/[^0-9+]/', '', $this->mobile)]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'mobile' => [
                'required',
                'string',
                'regex:/^\+?[0-9]{8,15}$/',
                Rule::unique('users', 'mobile')->ignore($this->user()?->getKey()),
            ],
            'area' => ['required', 'string', 'max:100'],
            'location_id' => [
                'sometimes',
                'nullable',
                'integer',
                // Only an area is a place an account can pick: it must have a parent.
                Rule::exists('locations', 'id')->whereNotNull('parent_id'),
            ],
            'name' => ['sometimes', 'nullable', 'string', 'max:255'],
        ];
    }
}
