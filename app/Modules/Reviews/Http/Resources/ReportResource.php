<?php

namespace App\Modules\Reviews\Http\Resources;

use App\Modules\Reviews\Models\Report;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Report
 */
class ReportResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'ad_id' => $this->ad_id,
            'reason' => $this->whenLoaded('reason', fn () => $this->reason === null ? null : [
                'id' => $this->reason->id,
                'name' => $this->reason->name,
            ]),
            'note' => $this->note,
            'status' => $this->status->value,
            'handler_note' => $this->handler_note,
            'handled_at' => $this->handled_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
