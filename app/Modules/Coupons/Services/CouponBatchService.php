<?php

namespace App\Modules\Coupons\Services;

use App\Modules\Core\Models\User;
use App\Modules\Core\Services\AuditLogger;
use App\Modules\Core\Support\BusinessClock;
use App\Modules\Coupons\Actions\Draw;
use App\Modules\Coupons\Actions\EndOfDay;
use App\Modules\Coupons\Actions\GenerateCoupons;
use App\Modules\Coupons\Actions\StartOfDay;
use App\Modules\Coupons\Domain\Enums\DiscountType;
use App\Modules\Coupons\Models\CouponBatch;
use App\Modules\Coupons\Repositories\Contracts\CouponBatchRepository;
use App\Modules\Coupons\Repositories\Contracts\CouponRepository;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * A batch is created once and its codes are generated at that moment: the
 * prefix plus random digits, unique across the platform.
 */
class CouponBatchService
{
    /** Codes are inserted in chunks so a thousand of them stay one quick query. */
    public function __construct(
        private readonly CouponBatchRepository $batches,
        private readonly CouponRepository $coupons,
        private readonly AuditLogger $audit,
        private readonly BusinessClock $clock,
        private readonly Draw $draw,
        private readonly StartOfDay $startOfDay,
        private readonly EndOfDay $endOfDay,
        private readonly GenerateCoupons $generateCoupons,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $admin): CouponBatch
    {
        return DB::transaction(function () use ($data, $admin) {
            $batch = $this->batches->create([
                'partner_id' => $data['partner_id'],
                'name' => $data['name'],
                'quantity' => (int) $data['quantity'],
                'prefix' => strtoupper((string) $data['prefix']),
                'digits' => max(6, (int) ($data['digits'] ?? 6)),
                'discount_type' => DiscountType::from((string) $data['discount_type']),
                'discount_value' => $data['discount_value'],
                'starts_at' => $this->startOfDay($data['starts_at']),
                'ends_at' => $this->endOfDay($data['ends_at']),
                'total_uses' => $data['total_uses'] ?? null,
                'uses_per_code' => max(1, (int) ($data['uses_per_code'] ?? 1)),
                'uses_per_user' => max(1, (int) ($data['uses_per_user'] ?? 1)),
                'created_by' => $admin->getKey(),
            ]);

            if (! empty($data['package_ids'])) {
                $batch->packages()->sync($data['package_ids']);
            }

            $generated = $this->generate($batch);

            $this->audit->record('coupon_batch.created', $batch, [], [
                'partner_id' => $batch->partner_id,
                'quantity' => $batch->quantity,
                'generated' => $generated,
                'discount_type' => $batch->discount_type->value,
                'discount_value' => (string) $batch->discount_value,
                'uses_per_code' => $batch->uses_per_code,
                'uses_per_user' => $batch->uses_per_user,
            ], $admin);

            return $batch->refresh();
        });
    }

    /**
     * Generates every code of the batch, skipping any code the platform
     * already holds and drawing a new one in its place.
     */
    public function generate(CouponBatch $batch): int
    {
        return $this->generateCoupons->execute($batch);
    }

    /**
     * @return array<int, string>
     */
    private function draw(CouponBatch $batch, int $size): array
    {
        return $this->draw->execute($batch, $size);
    }

    /**
     * The Admin picks calendar dates in business time: the batch starts at the
     * beginning of its first day and ends at the end of its last day.
     */
    private function startOfDay(string $date): CarbonImmutable
    {
        return $this->startOfDay->execute($date);
    }

    private function endOfDay(string $date): CarbonImmutable
    {
        return $this->endOfDay->execute($date);
    }
}
