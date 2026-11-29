<?php

namespace App\Modules\Payments\Http\Resources;

use App\Modules\Payments\Models\Invoice;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The invoice as the user reads it: the frozen numbers, the discount line when
 * a coupon was used, and the link to the PDF.
 *
 * @mixin Invoice
 */
class InvoiceResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $pdf = $this->getMedia(Invoice::COLLECTION_PDF)->first();

        return [
            'id' => $this->id,
            'number' => $this->number,
            'package_name' => $this->package_name,
            'price' => (string) $this->price,
            'discount_amount' => (string) $this->discount_amount,
            'total_amount' => (string) $this->total_amount,
            'currency' => $this->currency,
            'coupon_code' => $this->coupon_code,
            'issued_at' => $this->issued_at?->toIso8601String(),
            'user' => $this->whenLoaded('user', fn () => [
                'id' => $this->user?->getKey(),
                'name' => $this->user_name,
                'email' => $this->user_email,
            ]),
            'pdf' => $pdf === null ? null : [
                'file_name' => $pdf->file_name,
                'size' => $pdf->size,
                'url' => url("/api/v1/my/invoices/{$this->id}/pdf"),
            ],
        ];
    }
}
