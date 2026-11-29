<?php

namespace App\Modules\Coupons\Http\Resources;

use App\Modules\Coupons\Models\Coupon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One code: where it stands and, when it was used, who spent it and when.
 *
 * @mixin Coupon
 */
class CouponResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'state' => $this->state(),
            'batch' => $this->whenLoaded('batch', fn () => [
                'id' => $this->batch?->getKey(),
                'name' => $this->batch?->name,
                'partner_id' => $this->batch?->partner_id,
            ]),
            'uses' => [
                'confirmed' => $this->confirmedUses(),
                'reserved' => $this->reservedUses(),
            ],
            'usages' => $this->whenLoaded('usages', fn () => $this->usages->map(fn ($usage) => [
                'user' => [
                    'id' => $usage->user?->getKey(),
                    'name' => $usage->user?->name,
                    'email' => $usage->user?->email,
                ],
                'status' => $usage->status->value,
                'discount_amount' => (string) $usage->discount_amount,
                'payment_request_id' => $usage->payment_request_id,
                'confirmed_at' => $usage->confirmed_at?->toIso8601String(),
                'released_at' => $usage->released_at?->toIso8601String(),
            ])->all()),
        ];
    }
}
