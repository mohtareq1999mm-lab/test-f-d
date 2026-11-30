<?php

namespace App\Modules\Payments\Actions;

use App\Modules\Core\Models\User;
use App\Modules\Core\Services\AuditLogger;
use App\Modules\Packages\Models\Package;
use App\Modules\Payments\Domain\Enums\PaymentRequestStatus;
use App\Modules\Payments\Models\PaymentMethod;
use App\Modules\Payments\Models\PaymentRequest;
use App\Modules\Payments\Repositories\Contracts\PaymentRequestRepository;
use App\Modules\Payments\Services\Coupons\CouponGateway;
use App\Modules\Payments\Services\Coupons\CouponReservation;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The user picks a package and a method, pays outside the platform and sends
 * the proof. The request waits until an Admin decides.
 */
class SubmitPaymentRequest
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly CouponGateway $coupons,
        private readonly PaymentRequestRepository $repository,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(User $user, array $data, ?UploadedFile $proof = null): PaymentRequest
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
            $pending = $this->repository->hasPending((int) $user->getKey(), (int) $package->getKey());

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

            $request = $this->repository->create([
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
