<?php

namespace App\Modules\Payments\Http\Resources;

use App\Modules\Payments\Models\PaymentRequest;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A purchase request: what was asked for, what it costs, where it stands and -
 * when there is one - the link to the proof. The proof link points at the admin
 * route for someone with the payments permission, and at the owner route for
 * everyone else.
 *
 * @mixin PaymentRequest
 */
class PaymentRequestResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $viewer = $request->user();
        $isReviewer = $viewer !== null && $viewer->can('payments.manage');
        $proof = $this->proof();

        return [
            'id' => $this->id,
            'status' => $this->status->value,
            'package' => [
                'id' => $this->package_id,
                'name' => $this->package_name,
            ],
            'payment_method' => $this->whenLoaded('paymentMethod', fn () => [
                'id' => $this->paymentMethod?->getKey(),
                'name' => $this->paymentMethod?->name,
                'account_number' => $this->paymentMethod?->account_number,
            ]),
            'price' => (string) $this->price,
            'discount_amount' => (string) $this->discount_amount,
            'total_amount' => (string) $this->total_amount,
            'coupon_code' => $this->coupon_code,
            'note' => $this->note,
            'rejection_reason' => $this->rejection_reason,
            'proof' => $proof === null ? null : [
                'file_name' => $proof->file_name,
                'mime_type' => $proof->mime_type,
                'size' => $proof->size,
                'url' => url($isReviewer
                    ? "/api/v1/admin/payment-requests/{$this->id}/proof"
                    : "/api/v1/my/payment-requests/{$this->id}/proof"),
            ],
            'subscription_id' => $this->subscription_id,
            'invoice' => $this->whenLoaded('invoice', fn () => $this->invoice === null ? null : [
                'id' => $this->invoice->getKey(),
                'number' => $this->invoice->number,
            ]),
            'user' => $this->whenLoaded('user', fn () => [
                'id' => $this->user?->getKey(),
                'name' => $this->user?->name,
                'email' => $this->user?->email,
            ]),
            'created_at' => $this->created_at?->toIso8601String(),
            'reviewed_at' => $this->reviewed_at?->toIso8601String(),
        ];
    }
}
