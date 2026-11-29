<?php

namespace App\Modules\Coupons\Http\Resources;

use App\Modules\Coupons\Models\CouponBatch;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One deal: what it gives, when it runs, its limits, and how its codes stand.
 *
 * @mixin CouponBatch
 */
class CouponBatchResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'partner' => $this->whenLoaded('partner', fn () => [
                'id' => $this->partner?->getKey(),
                'name' => $this->partner?->name,
            ]),
            'name' => $this->name,
            'quantity' => $this->quantity,
            'prefix' => $this->prefix,
            'digits' => $this->digits,
            'discount_type' => $this->discount_type->value,
            'discount_value' => (string) $this->discount_value,
            'starts_at' => $this->starts_at?->toIso8601String(),
            'ends_at' => $this->ends_at?->toIso8601String(),
            'total_uses' => $this->total_uses,
            'uses_per_code' => $this->uses_per_code,
            'uses_per_user' => $this->uses_per_user,
            'packages' => $this->whenLoaded('packages', fn () => $this->packages->map(fn ($package) => [
                'id' => $package->getKey(),
                'name' => $package->name,
            ])->all()),
            'codes' => $this->when(isset($this->code_counts), fn () => $this->code_counts),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
