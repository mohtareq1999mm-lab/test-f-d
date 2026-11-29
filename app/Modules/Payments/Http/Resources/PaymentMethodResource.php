<?php

namespace App\Modules\Payments\Http\Resources;

use App\Modules\Payments\Models\PaymentMethod;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A payment method as the user sees it: the name, the instructions and the
 * number to pay into. The admin sees the same, plus whether it is enabled.
 *
 * @mixin PaymentMethod
 */
class PaymentMethodResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'instructions' => $this->instructions,
            'account_number' => $this->account_number,
            'type' => $this->type->value,
            'is_enabled' => (bool) $this->is_enabled,
            'position' => $this->position,
        ];
    }
}
