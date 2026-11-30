<?php

namespace App\Modules\Reviews\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class AdminReportSuspendRequest extends FormRequest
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
        return ['note' => ['nullable', 'string', 'max:1000']];
    }
}
