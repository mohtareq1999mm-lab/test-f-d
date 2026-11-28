<?php

namespace App\Http\Resources;

use App\Models\CategoryField;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin CategoryField
 */
class CategoryFieldResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'category_id' => $this->category_id,
            'key' => $this->key,
            'type' => $this->whenLoaded('fieldType', fn () => $this->fieldType->key),
            'label' => $this->label,
            'placeholder' => $this->placeholder,
            'is_required' => $this->is_required,
            'is_filterable' => $this->is_filterable,
            'position' => $this->position,
            'is_hidden' => $this->is_hidden,
            'max_files' => $this->max_files,
            'max_size_kb' => $this->max_size_kb,
            'allows_link' => $this->allows_link,
            'options' => $this->whenLoaded('options', fn () => $this->options->map(fn ($option) => [
                'value' => $option->value,
                'name' => $option->name,
                'position' => $option->position,
            ])),
        ];
    }
}
