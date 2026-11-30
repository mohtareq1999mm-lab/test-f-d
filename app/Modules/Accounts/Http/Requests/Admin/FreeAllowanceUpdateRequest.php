<?php

namespace App\Modules\Accounts\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class FreeAllowanceUpdateRequest extends FormRequest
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
            'ads_count' => ['sometimes', 'integer', 'min:1', 'max:50'],
            'duration_days' => ['sometimes', 'integer', 'min:1', 'max:3650'],
            'renews_monthly' => ['sometimes', 'boolean'],
            'auto_grant' => ['sometimes', 'boolean'],
            'home_ads_count' => ['sometimes', 'integer', 'min:0', 'max:50'],
            'top_of_category' => ['sometimes', 'boolean'],
            'related_ads' => ['sometimes', 'boolean'],
            'places' => ['sometimes', 'array'],
            'places.*.id' => ['required', 'integer', 'exists:free_places,id'],
            'places.*.max_images' => ['sometimes', 'integer', 'min:0', 'max:50'],
            'places.*.max_image_kb' => ['sometimes', 'integer', 'min:1', 'max:51200'],
            'places.*.max_video_files' => ['sometimes', 'integer', 'min:0', 'max:10'],
            'places.*.max_video_kb' => ['sometimes', 'integer', 'min:1', 'max:512000'],
        ];
    }
}
