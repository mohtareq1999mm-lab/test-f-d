<?php

namespace App\Modules\Reviews\Http\Resources;

use App\Modules\Reviews\Models\ReportReason;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ReportReason
 */
class ReportReasonResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'is_active' => (bool) $this->is_active,
            'position' => (int) $this->position,
        ];
    }
}
