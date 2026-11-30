<?php

namespace App\Modules\Payments\Services;

use App\Modules\Core\Models\User;
use App\Modules\Payments\Actions\ApprovePaymentRequest;
use App\Modules\Payments\Actions\RejectPaymentRequest;
use App\Modules\Payments\Actions\SubmitPaymentRequest;
use App\Modules\Payments\Models\PaymentRequest;
use Illuminate\Http\UploadedFile;

/**
 * A purchase is manual: the user picks a package and a method, pays outside the
 * platform, uploads the proof, and waits. Approval does everything at once -
 * subscription, coupon, invoice, notification, audit - or nothing at all.
 *
 * The three decisions live in Actions; this keeps the names the controllers
 * and the tests already call.
 */
class PaymentRequestService
{
    public function __construct(
        private readonly SubmitPaymentRequest $submitRequest,
        private readonly ApprovePaymentRequest $approveRequest,
        private readonly RejectPaymentRequest $rejectRequest,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function submit(User $user, array $data, ?UploadedFile $proof = null): PaymentRequest
    {
        return $this->submitRequest->execute($user, $data, $proof);
    }

    public function approve(PaymentRequest $request, User $admin): PaymentRequest
    {
        return $this->approveRequest->execute($request, $admin);
    }

    public function reject(PaymentRequest $request, User $admin, string $reason): PaymentRequest
    {
        return $this->rejectRequest->execute($request, $admin, $reason);
    }
}
