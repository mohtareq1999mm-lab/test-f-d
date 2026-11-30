<?php

namespace App\Modules\Search\Http\Requests;

use App\Modules\Search\Services\AdSearchService;
use Illuminate\Foundation\Http\FormRequest;

class SearchIndexRequest extends FormRequest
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
            'q' => ['nullable', 'string', 'max:120'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'location_id' => ['nullable', 'integer', 'exists:locations,id'],
            'filters' => ['nullable', 'array'],
            'sort' => ['nullable', 'string', 'in:'.implode(',', AdSearchService::SORTS)],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ];
    }
}
