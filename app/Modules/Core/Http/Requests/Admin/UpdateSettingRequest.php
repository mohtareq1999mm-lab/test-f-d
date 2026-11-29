<?php

namespace App\Modules\Core\Http\Requests\Admin;

use App\Modules\Core\Models\Setting;
use Illuminate\Foundation\Http\FormRequest;

class UpdateSettingRequest extends FormRequest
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
        /** @var Setting $setting */
        $setting = $this->route('setting');

        $typeRules = match ($setting->type) {
            'integer' => ['integer'],
            'boolean' => ['boolean'],
            'json' => ['array'],
            default => ['string', 'max:2000'],
        };

        return [
            'value' => array_merge(['present'], $typeRules),
        ];
    }
}
