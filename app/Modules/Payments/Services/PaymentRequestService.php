<?php

namespace App\Modules\Payments\Services;

use App\Modules\Core\Models\User;
use App\Modules\Core\Services\AuditLogger;
use App\Modules\Packages\Enums\SubscriptionSource;
use App\Modules\Packages\Models\Package;
use App\Modules\Packages\Services\SubscriptionService;
use App\Modules\Payments\Enums\PaymentRequestStatus;
use App\Modules\Payments\Models\PaymentMethod;
use App\Modules\Payments\Models\PaymentRequest;
use App\Modules\Payments\Notifications\PaymentApproved;
use App\Modules\Payments\Notifications\PaymentRejected;
use App\Modules\Payments\Services\Coupons\CouponGateway;
use App\Modules\Payments\Services\Coupons\CouponReservation;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * A purchase is manual: the user picks a package and a method, pays outside the
 * platform, uploads the proof, and waits. Approval does everything at once -
 * subscription, coupon, invoice, notification, audit - or nothing at all.
 */
class PaymentRequestService
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly CouponGateway $coupons,
        private readonly SubscriptionService $subscriptions,
        private readonly InvoiceService $invoices,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function submit(User $user, array $data, ?UploadedFile $proof = null): PaymentRequest
    {
        $package = Package::query()->findOrFail($data['package_id']);

        if (! $package->is_active) {
            throw ValidationException::withMessages(['package_id' => __('payments.package_not_on_sale')]);
        }

        $method = PaymentMethod::query()->find($data['payment_method_id'] ?? null);

        if ($method === null || ! $method->is_enabled) {
            throw ValidationException::withMessages(['payment_method_id' => __('payments.method_not_available')]);
        }

        $price = $this->money($package->price);

        // The coupon hold, the pending check, the request and its proof sit in
        // one transaction: a refused proof or a second waiting request takes
        // the hold back with it, so no use of a code is spent on nothing.
        return DB::transaction(function () use ($user, $package, $method, $data, $proof, $price) {
            $pending = PaymentRequest::query()
                ->forUser($user->getKey())
                ->where('package_id', $package->getKey())
                ->pending()
                ->lockForUpdate()
                ->exists();

            if ($pending) {
                throw ValidationException::withMessages(['package_id' => __('payments.pending_exists')]);
            }

            $reservation = $this->reserve($data['coupon_code'] ?? null, $user, $package, $price);
            $discount = $reservation === null ? '0.00' : $this->money($reservation->discount);
            $total = $this->money(max(0, (float) $price - (float) $discount));

            // A free request (a full-discount coupon) has nothing to prove.
            if ($proof === null && (float) $total > 0) {
                throw ValidationException::withMessages(['proof' => __('payments.proof_required')]);
            }

            $request = PaymentRequest::create([
                'user_id' => $user->getKey(),
                'package_id' => $package->getKey(),
                'payment_method_id' => $method->getKey(),
                'package_name' => $package->name,
                'price' => $price,
                'discount_amount' => $discount,
                'total_amount' => $total,
                'coupon_code' => $reservation?->code,
                'coupon_reference' => $reservation?->reference,
                'status' => PaymentRequestStatus::Pending,
                'note' => $data['note'] ?? null,
            ]);

            if ($reservation !== null) {
                $this->coupons->attach($reservation, $request);
            }

            if ($proof !== null) {
                $request->addMedia($proof)->toMediaCollection(PaymentRequest::COLLECTION_PROOF);
            }

            $this->audit->record('payment_request.submitted', $request, [], [
                'package_id' => $package->getKey(),
                'total_amount' => $total,
                'coupon_code' => $reservation?->code,
            ], $user);

            return $request->refresh();
        });
    }

    /**
     * Everything the approval promises happens inside one transaction, so a
     * failure halfway leaves no subscription, no invoice and no confirmed
     * coupon behind.
     */
    public function approve(PaymentRequest $request, User $admin): PaymentRequest
    {
        return DB::transaction(function () use ($request, $admin) {
            $locked = $this->lockPending($request);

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

    /**
     * A rejection needs a reason, the user reads it, and the coupon use goes
     * back so the code is not spent on a payment that never happened.
     */
    public function reject(PaymentRequest $request, User $admin, string $reason): PaymentRequest
    {
        return DB::transaction(function () use ($request, $admin, $reason) {
            $locked = $this->lockPending($request);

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

    private function lockPending(PaymentRequest $request): PaymentRequest
    {
        $locked = PaymentRequest::query()->lockForUpdate()->findOrFail($request->getKey());

        if (! $locked->isPending()) {
            throw ValidationException::withMessages(['status' => __('payments.already_reviewed')]);
        }

        return $locked;
    }

    private function reserve(?string $code, User $user, Package $package, string $price): ?CouponReservation
    {
        if ($code === null || trim($code) === '') {
            return null;
        }

        return $this->coupons->reserve(trim($code), $user, $package, $price);
    }

    private function money(mixed $value): string
    {
        return number_format((float) $value, 2, '.', '');
    }
}
