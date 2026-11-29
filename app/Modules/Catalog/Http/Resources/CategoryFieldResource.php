<?php

namespace App\Modules\Catalog\Http\Resources;

use App\Modules\Catalog\Models\CategoryField;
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
            'allows_link' => $this->allows_link,
            'options' => $this->whenLoaded('options', fn () => $this->options->map(fn ($option) => [
                'value' => $option->value,
                'name' => $option->name,
                'position' => $option->position,
            ])),
        ];
    }
}
