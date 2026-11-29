<?php

namespace App\Modules\Coupons\Services;

use App\Modules\Core\Models\User;
use App\Modules\Core\Services\AuditLogger;
use App\Modules\Core\Support\BusinessClock;
use App\Modules\Coupons\Enums\DiscountType;
use App\Modules\Coupons\Models\Coupon;
use App\Modules\Coupons\Models\CouponBatch;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * A batch is created once and its codes are generated at that moment: the
 * prefix plus random digits, unique across the platform.
 */
class CouponBatchService
{
    /** Codes are inserted in chunks so a thousand of them stay one quick query. */
    private const CHUNK = 500;

    public function __construct(
        private readonly AuditLogger $audit,
        private readonly BusinessClock $clock,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $admin): CouponBatch
    {
        return DB::transaction(function () use ($data, $admin) {
            $batch = CouponBatch::create([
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
        $needed = $batch->quantity;
        $made = 0;
        $guard = 0;

        while ($made < $needed && $guard++ < 100) {
            $size = min(self::CHUNK, $needed - $made);
            $codes = $this->draw($batch, $size);

            $taken = Coupon::query()->whereIn('code', $codes)->pluck('code')->all();
            $codes = array_values(array_diff($codes, $taken));

            if ($codes === []) {
                continue;
            }

            $now = now();

            Coupon::query()->insert(array_map(fn (string $code) => [
                'coupon_batch_id' => $batch->getKey(),
                'code' => $code,
                'created_at' => $now,
                'updated_at' => $now,
            ], $codes));

            $made += count($codes);
        }

        return $made;
    }

    /**
     * @return array<int, string>
     */
    private function draw(CouponBatch $batch, int $size): array
    {
        $ceiling = (10 ** $batch->digits) - 1;
        $codes = [];

        while (count($codes) < $size) {
            $digits = str_pad((string) random_int(0, $ceiling), $batch->digits, '0', STR_PAD_LEFT);
            $codes[$batch->prefix.$digits] = true;
        }

        return array_keys($codes);
    }

    /**
     * The Admin picks calendar dates in business time: the batch starts at the
     * beginning of its first day and ends at the end of its last day.
     */
    private function startOfDay(string $date): CarbonImmutable
    {
        return $this->clock->toUtc(CarbonImmutable::parse($date)->toDateString().' 00:00:00');
    }

    private function endOfDay(string $date): CarbonImmutable
    {
        return $this->clock->toUtc(CarbonImmutable::parse($date)->toDateString().' 23:59:59');
    }
}
