<?php

namespace App\Modules\Coupons\Http\Resources;

use App\Modules\Coupons\Models\Partner;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A partner with its batches and what its codes are doing, so the Admin can
 * report to the business without opening every batch.
 *
 * @mixin Partner
 */
class PartnerResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'is_active' => (bool) $this->is_active,
            'note' => $this->note,
            'batches_count' => $this->whenCounted('batches'),
            'coupons' => $this->when(isset($this->coupons_count), fn () => [
                'total' => $this->coupons_count['total'] ?? 0,
                'unused' => $this->coupons_count['unused'] ?? 0,
                'reserved' => $this->coupons_count['reserved'] ?? 0,
                'used' => $this->coupons_count['used'] ?? 0,
                'expired' => $this->coupons_count['expired'] ?? 0,
            ]),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
