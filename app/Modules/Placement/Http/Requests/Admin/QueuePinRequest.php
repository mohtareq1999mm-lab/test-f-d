<?php

namespace App\Modules\Placement\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class QueuePinRequest extends FormRequest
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
        return ['pinned' => ['required', 'boolean']];
    }
}
