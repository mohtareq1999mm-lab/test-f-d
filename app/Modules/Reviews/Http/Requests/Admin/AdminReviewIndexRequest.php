<?php

namespace App\Modules\Reviews\Http\Requests\Admin;

use App\Modules\Reviews\Domain\Enums\ReviewStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdminReviewIndexRequest extends FormRequest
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
            'status' => ['nullable', Rule::enum(ReviewStatus::class)],
            'ad_id' => ['nullable', 'integer'],
        ];
    }
}
