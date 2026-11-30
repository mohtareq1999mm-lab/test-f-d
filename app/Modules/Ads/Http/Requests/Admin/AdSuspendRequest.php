<?php

namespace App\Modules\Ads\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class AdSuspendRequest extends FormRequest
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
            'reason' => ['required', 'string', 'max:500'],
        ];
    }
}
