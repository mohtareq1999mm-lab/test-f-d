<?php

namespace App\Modules\Coupons\Services;

use App\Modules\Core\Models\User;
use App\Modules\Coupons\Domain\Enums\CouponUsageStatus;
use App\Modules\Coupons\Models\Coupon;
use App\Modules\Coupons\Models\CouponBatch;
use App\Modules\Coupons\Models\CouponUsage;
use App\Modules\Coupons\Repositories\Contracts\CouponBatchRepository;
use App\Modules\Coupons\Repositories\Contracts\CouponRepository;
use App\Modules\Coupons\Repositories\Contracts\CouponUsageRepository;
use App\Modules\Packages\Models\Package;
use App\Modules\Payments\Models\PaymentRequest;
use App\Modules\Payments\Services\Coupons\CouponGateway;
use App\Modules\Payments\Services\Coupons\CouponReservation;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Codes are checked, held and spent here. A use is reserved while the payment
 * waits for review, confirmed when the Admin approves it and released when he
 * rejects it, so a code never goes past its limit while a request sits in the
 * queue.
 *
 * Every check runs with the batch and the code row locked, so two people
 * reaching for the last use at the same moment cannot both get it.
 */
class CouponService implements CouponGateway
{
    /** Wrong codes a user may try per window before he is stopped for a while. */
    public const MAX_ATTEMPTS = 5;

    public const ATTEMPT_WINDOW = 3600;

    public function __construct(
        private readonly CouponRepository $coupons,
        private readonly CouponBatchRepository $batches,
        private readonly CouponUsageRepository $usages,
    ) {}

    /**
     * What the code would do to this price, without holding anything.
     *
     * @return array{code: string, price: string, discount: string, total: string}
     */
    public function preview(User $user, Package $package, string $code): array
    {
        $this->guardAttempts($user);

        [$coupon, $batch] = $this->find($code, $user);

        $this->assertUsable($coupon, $batch, $user, $package);

        $price = number_format((float) $package->price, 2, '.', '');
        $discount = $batch->discountFor($price);

        return [
            'code' => $coupon->code,
            'price' => $price,
            'discount' => $discount,
            'total' => number_format(max(0, (float) $price - (float) $discount), 2, '.', ''),
        ];
    }

    public function reserve(string $code, User $user, Package $package, string $price): CouponReservation
    {
        $this->guardAttempts($user);

        [$coupon, $batch] = $this->find($code, $user);

        // Lock the batch first and the code second, always in that order, so
        // two reservations on the same batch cannot deadlock each other.
        $batch = $this->batches->lock($batch);
        $coupon = $this->coupons->lock($coupon);

        $batch->load('packages');

        $this->assertUsable($coupon, $batch, $user, $package);

        $discount = $batch->discountFor($price);

        $usage = $this->usages->create([
            'coupon_id' => $coupon->getKey(),
            'user_id' => $user->getKey(),
            'status' => CouponUsageStatus::Reserved,
            'discount_amount' => $discount,
        ]);

        return new CouponReservation($coupon->code, $discount, (string) $usage->getKey());
    }

    public function attach(CouponReservation $reservation, PaymentRequest $request): void
    {
        $usage = $this->usage($reservation);

        if ($usage !== null) {
            $usage->forceFill(['payment_request_id' => $request->getKey()])->save();
        }
    }

    public function confirm(CouponReservation $reservation): void
    {
        $usage = $this->usage($reservation);

        if ($usage === null || $usage->status !== CouponUsageStatus::Reserved) {
            return;
        }

        $usage->forceFill([
            'status' => CouponUsageStatus::Confirmed,
            'confirmed_at' => now(),
        ])->save();
    }

    public function release(CouponReservation $reservation): void
    {
        $usage = $this->usage($reservation);

        if ($usage === null || $usage->status !== CouponUsageStatus::Reserved) {
            return;
        }

        $usage->forceFill([
            'status' => CouponUsageStatus::Released,
            'released_at' => now(),
        ])->save();
    }

    /**
     * @return array{0: Coupon, 1: CouponBatch}
     */
    private function find(string $code, User $user): array
    {
        $normalized = strtoupper(trim($code));

        $coupon = $this->coupons->findByCode($normalized);

        if ($coupon === null) {
            $this->fail($user, __('coupons.invalid'));
        }

        $batch = $coupon->batch()->with('partner')->first();

        if ($batch === null || $batch->partner === null || ! $batch->partner->is_active) {
            $this->fail($user, __('coupons.invalid'));
        }

        return [$coupon, $batch];
    }

    private function assertUsable(Coupon $coupon, CouponBatch $batch, User $user, Package $package): void
    {
        if ($batch->starts_at->isFuture()) {
            $this->fail($user, __('coupons.not_started'));
        }

        if ($batch->ends_at->isPast()) {
            $this->fail($user, __('coupons.expired'));
        }

        if (! $batch->appliesTo($package)) {
            $this->fail($user, __('coupons.wrong_package'));
        }

        $held = $coupon->usages()
            ->whereIn('status', [CouponUsageStatus::Reserved, CouponUsageStatus::Confirmed])
            ->count();

        if ($held >= $batch->uses_per_code) {
            $this->fail($user, __('coupons.exhausted'));
        }

        $mine = $coupon->usages()
            ->where('user_id', $user->getKey())
            ->whereIn('status', [CouponUsageStatus::Reserved, CouponUsageStatus::Confirmed])
            ->count();

        if ($mine >= $batch->uses_per_user) {
            $this->fail($user, __('coupons.already_used'));
        }

        if ($batch->total_uses !== null) {
            $batchHeld = $this->usages->heldInBatch($batch);

            if ($batchHeld >= $batch->total_uses) {
                $this->fail($user, __('coupons.exhausted'));
            }
        }
    }

    private function usage(CouponReservation $reservation): ?CouponUsage
    {
        if ($reservation->reference === null) {
            return null;
        }

        return $this->usages->find($reservation->reference);
    }

    private function guardAttempts(User $user): void
    {
        if (RateLimiter::tooManyAttempts($this->attemptKey($user), self::MAX_ATTEMPTS)) {
            throw ValidationException::withMessages([
                'coupon_code' => __('coupons.too_many_attempts'),
            ]);
        }
    }

    /**
     * A refused code counts against the user's attempt budget; a good one does
     * not, so a typo does not lock anyone out for an hour.
     */
    private function fail(User $user, string $message): never
    {
        RateLimiter::hit($this->attemptKey($user), self::ATTEMPT_WINDOW);

        throw ValidationException::withMessages(['coupon_code' => $message]);
    }

    private function attemptKey(User $user): string
    {
        return 'coupon-attempts:'.$user->getKey();
    }
}
