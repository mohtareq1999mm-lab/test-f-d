<?php

namespace App\Modules\Ads\Http\Requests;

use App\Modules\Ads\Domain\Enums\AdFunding;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MyAdMediaLimitsRequest extends FormRequest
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
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')],
            'funding' => ['nullable', Rule::enum(AdFunding::class)],
        ];
    }
}
