<?php

namespace App\Modules\Packages\Services;

use App\Modules\Core\Models\User;
use App\Modules\Core\Services\AuditLogger;
use App\Modules\Core\Services\SettingService;
use App\Modules\Packages\Actions\SyncSlots;
use App\Modules\Packages\Actions\UpdatePackage;
use App\Modules\Packages\Models\Package;
use App\Modules\Packages\Repositories\Contracts\PackageRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * A package is a counter plus rights. Every ad it sells is a slot with its own
 * media limits, so the Admin can sell three ads that are not all the same size.
 */
class PackageService
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly SettingService $settings,
        private readonly PackageRepository $repository,
        private readonly SyncSlots $syncSlots,
        private readonly UpdatePackage $updatePackage,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $admin): Package
    {
        return DB::transaction(function () use ($data, $admin) {
            $package = $this->repository->create([
                'name' => $data['name'],
                'slug' => $data['slug'] ?? $this->slug($data['name']),
                'price' => $data['price'] ?? 0,
                'ads_count' => $data['ads_count'],
                'period_days' => $data['period_days'],
                'home_ads_count' => $data['home_ads_count'] ?? 0,
                'top_of_category' => (bool) ($data['top_of_category'] ?? false),
                'related_ads' => (bool) ($data['related_ads'] ?? false),
                'is_active' => (bool) ($data['is_active'] ?? true),
                'position' => $data['position'] ?? $this->repository->nextPosition(),
            ]);

            $this->syncSlots($package, (int) $data['ads_count']);

            if (array_key_exists('category_ids', $data)) {
                $package->categories()->sync($data['category_ids'] ?? []);
            }

            $this->audit->record('package.created', $package, [], [
                'ads_count' => $package->ads_count,
                'period_days' => $package->period_days,
                'price' => (string) $package->price,
            ], $admin);

            return $package->refresh()->load(['slots', 'categories']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Package $package, array $data, User $admin): Package
    {
        return $this->updatePackage->execute($package, $data, $admin);
    }

    /**
     * Stopping the sale keeps every current subscriber until their period ends.
     */
    public function stopSelling(Package $package, User $admin): Package
    {
        return $this->update($package, ['is_active' => false], $admin);
    }

    /**
     * Slots follow the package's ad count. Slots that stay keep their own media
     * limits; a new one starts from the platform defaults.
     */
    public function syncSlots(Package $package, int $count): void
    {
        $this->syncSlots->execute($package, $count);
    }

    /**
     * @param  array<string, mixed>  $name
     */
    private function slug(array $name): string
    {
        $base = Str::slug((string) ($name['en'] ?? $name['ar'] ?? 'package'));
        $base = $base === '' ? 'package' : $base;
        $slug = $base;
        $suffix = 2;

        while ($this->repository->slugExists($slug)) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }
}
