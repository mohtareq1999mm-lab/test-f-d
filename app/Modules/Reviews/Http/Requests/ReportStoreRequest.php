<?php

namespace App\Modules\Reviews\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReportStoreRequest extends FormRequest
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
            'report_reason_id' => ['nullable', 'integer', 'exists:report_reasons,id'],
            'note' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
