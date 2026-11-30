<?php

namespace App\Modules\Ads\Http\Requests;

use App\Modules\Ads\Models\AdContactEvent;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdContactStoreRequest extends FormRequest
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
            'type' => ['required', 'string', Rule::in([
                AdContactEvent::TYPE_REVEAL,
                AdContactEvent::TYPE_WHATSAPP,
                AdContactEvent::TYPE_CALL,
            ])],
        ];
    }
}
