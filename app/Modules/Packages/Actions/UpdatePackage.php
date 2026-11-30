<?php

namespace App\Modules\Packages\Actions;

use App\Modules\Core\Models\User;
use App\Modules\Core\Services\AuditLogger;
use App\Modules\Packages\Models\Package;
use Illuminate\Support\Facades\DB;

/**
 * @param  array<string, mixed>  $data
 */
class UpdatePackage
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly SyncSlots $syncSlots,
    ) {}

    public function execute(Package $package, array $data, User $admin): Package
    {
        $old = [
            'price' => (string) $package->price,
            'ads_count' => $package->ads_count,
            'period_days' => $package->period_days,
            'is_active' => $package->is_active,
        ];

        return DB::transaction(function () use ($package, $data, $admin, $old) {
            $package->fill(collect($data)->only([
                'name', 'slug', 'price', 'ads_count', 'period_days', 'home_ads_count',
                'top_of_category', 'related_ads', 'is_active', 'position',
            ])->all());

            $package->save();

            if (array_key_exists('ads_count', $data)) {
                $this->syncSlots->execute($package, (int) $data['ads_count']);
            }

            if (array_key_exists('category_ids', $data)) {
                $package->categories()->sync($data['category_ids'] ?? []);
            }

            $this->audit->record('package.updated', $package, $old, [
                'price' => (string) $package->price,
                'ads_count' => $package->ads_count,
                'period_days' => $package->period_days,
                'is_active' => $package->is_active,
            ], $admin);

            return $package->refresh()->load(['slots', 'categories']);
        });
    }
}
