<?php

namespace App\Modules\Reviews\Http\Requests\Admin;

use App\Modules\Reviews\Domain\Enums\ReportStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdminReportIndexRequest extends FormRequest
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
            'status' => ['nullable', Rule::enum(ReportStatus::class)],
            'ad_id' => ['nullable', 'integer'],
        ];
    }
}
