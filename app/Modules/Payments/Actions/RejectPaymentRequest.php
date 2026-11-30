<?php

namespace App\Modules\Payments\Actions;

use App\Modules\Core\Models\User;
use App\Modules\Core\Services\AuditLogger;
use App\Modules\Payments\Domain\Enums\PaymentRequestStatus;
use App\Modules\Payments\Models\PaymentRequest;
use App\Modules\Payments\Notifications\PaymentRejected;
use App\Modules\Payments\Services\Coupons\CouponGateway;
use App\Modules\Payments\Services\Coupons\CouponReservation;
use Illuminate\Support\Facades\DB;

/**
 * A rejection needs a reason, the user reads it, and the coupon use goes back
 * so the code is not spent on a payment that never happened.
 */
class RejectPaymentRequest
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly LockPendingRequest $lockPending,
        private readonly CouponGateway $coupons,
    ) {}

    public function execute(PaymentRequest $request, User $admin, string $reason): PaymentRequest
    {
        return DB::transaction(function () use ($request, $admin, $reason) {
            $locked = $this->lockPending->execute($request);

            $reservation = CouponReservation::fromRequest($locked);

            if ($reservation !== null) {
                $this->coupons->release($reservation);
            }

            $locked->forceFill([
                'status' => PaymentRequestStatus::Rejected,
                'rejection_reason' => $reason,
                'reviewed_by' => $admin->getKey(),
                'reviewed_at' => now(),
            ])->save();

            $locked->user->notify(new PaymentRejected($locked->refresh()));

            $this->audit->record('payment_request.rejected', $locked, ['status' => PaymentRequestStatus::Pending->value], [
                'status' => PaymentRequestStatus::Rejected->value,
                'rejection_reason' => $reason,
            ], $admin);

            return $locked->refresh();
        });
    }
}
