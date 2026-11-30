<?php

namespace App\Modules\Payments\Actions;

use App\Modules\Core\Models\User;
use App\Modules\Core\Services\AuditLogger;
use App\Modules\Packages\Domain\Enums\SubscriptionSource;
use App\Modules\Packages\Services\SubscriptionService;
use App\Modules\Payments\Domain\Enums\PaymentRequestStatus;
use App\Modules\Payments\Models\PaymentRequest;
use App\Modules\Payments\Notifications\PaymentApproved;
use App\Modules\Payments\Services\Coupons\CouponGateway;
use App\Modules\Payments\Services\Coupons\CouponReservation;
use App\Modules\Payments\Services\InvoiceService;
use Illuminate\Support\Facades\DB;

/**
 * Everything the approval promises happens inside one transaction, so a
 * failure halfway leaves no subscription, no invoice and no confirmed coupon
 * behind.
 */
class ApprovePaymentRequest
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly LockPendingRequest $lockPending,
        private readonly SubscriptionService $subscriptions,
        private readonly InvoiceService $invoices,
        private readonly CouponGateway $coupons,
    ) {}

    public function execute(PaymentRequest $request, User $admin): PaymentRequest
    {
        return DB::transaction(function () use ($request, $admin) {
            $locked = $this->lockPending->execute($request);

            $subscription = $this->subscriptions->create(
                $locked->user,
                $locked->package,
                SubscriptionSource::Payment,
                $admin,
            );

            $locked->forceFill(['subscription_id' => $subscription->getKey()])->save();

            $invoice = $this->invoices->issue($locked, $admin);

            $reservation = CouponReservation::fromRequest($locked);

            if ($reservation !== null) {
                $this->coupons->confirm($reservation);
            }

            $locked->forceFill([
                'status' => PaymentRequestStatus::Approved,
                'reviewed_by' => $admin->getKey(),
                'reviewed_at' => now(),
                'invoice_id' => $invoice->getKey(),
            ])->save();

            $locked->user->notify(new PaymentApproved($locked->refresh(), $invoice));

            $this->audit->record('payment_request.approved', $locked, ['status' => PaymentRequestStatus::Pending->value], [
                'status' => PaymentRequestStatus::Approved->value,
                'subscription_id' => $subscription->getKey(),
                'invoice_id' => $invoice->getKey(),
                'invoice_number' => $invoice->number,
            ], $admin);

            return $locked->refresh();
        });
    }
}
