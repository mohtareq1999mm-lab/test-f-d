<?php

namespace App\Services\Packages;

use App\Models\Package;
use App\Models\PackageSlot;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Settings\SettingService;
use App\Support\Media\MediaLimits;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * A package is a counter plus rights. Every ad it sells is a slot with its own
 * media limits, so the Admin can sell three ads that are not all the same size.
 */
class PackageService
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly SettingService $settings,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $admin): Package
    {
        // The free package is the one place the free allowance lives, so a
        // second price-zero package would leave the platform with two answers.
        if ((float) ($data['price'] ?? 0) === 0.0 && Package::query()->where('is_free', true)->exists()) {
            throw ValidationException::withMessages(['price' => __('packages.free_package_exists')]);
        }

        return DB::transaction(function () use ($data, $admin) {
            $package = Package::create([
                'name' => $data['name'],
                'slug' => $data['slug'] ?? $this->slug($data['name']),
                'price' => $data['price'] ?? 0,
                'ads_count' => $data['ads_count'],
                'period_days' => $data['period_days'],
                'home_ads_count' => $data['home_ads_count'] ?? 0,
                'top_of_category' => (bool) ($data['top_of_category'] ?? false),
                'related_ads' => (bool) ($data['related_ads'] ?? false),
                'is_active' => (bool) ($data['is_active'] ?? true),
                'is_free' => (float) ($data['price'] ?? 0) === 0.0,
                'position' => $data['position'] ?? (int) Package::query()->max('position') + 1,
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
        $old = [
            'price' => (string) $package->price,
            'ads_count' => $package->ads_count,
            'period_days' => $package->period_days,
            'is_active' => $package->is_active,
            'auto_grant' => $package->auto_grant,
        ];

        return DB::transaction(function () use ($package, $data, $admin, $old) {
            // Handing a package to every new registration only makes sense for
            // the free one; a paid package is bought, not switched on.
            if (array_key_exists('auto_grant', $data) && (bool) $data['auto_grant'] && ! $package->is_free) {
                throw ValidationException::withMessages(['auto_grant' => __('packages.auto_grant_only_free')]);
            }

            $package->fill(collect($data)->only([
                'name', 'slug', 'price', 'ads_count', 'period_days', 'home_ads_count',
                'top_of_category', 'related_ads', 'is_active', 'auto_grant', 'position',
            ])->all());

            if (array_key_exists('price', $data)) {
                // The free package stays the free package: a price on it would
                // leave the platform without one, and the allowance would fall
                // back to the old settings.
                if ($package->is_free && (float) $data['price'] > 0) {
                    throw ValidationException::withMessages(['price' => __('packages.free_package_price')]);
                }

                if ((float) $data['price'] === 0.0
                    && Package::query()->where('is_free', true)->whereKeyNot($package->getKey())->exists()) {
                    throw ValidationException::withMessages(['price' => __('packages.free_package_exists')]);
                }

                $package->is_free = (float) $data['price'] === 0.0;
            }

            $package->save();

            if (array_key_exists('ads_count', $data)) {
                $this->syncSlots($package, (int) $data['ads_count']);
            }

            if (array_key_exists('category_ids', $data)) {
                $package->categories()->sync($data['category_ids'] ?? []);
            }

            $this->audit->record('package.updated', $package, $old, [
                'price' => (string) $package->price,
                'ads_count' => $package->ads_count,
                'period_days' => $package->period_days,
                'is_active' => $package->is_active,
                'auto_grant' => $package->auto_grant,
            ], $admin);

            return $package->refresh()->load(['slots', 'categories']);
        });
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
        $existing = $package->slots()->get()->keyBy('position');

        foreach (range(1, $count) as $position) {
            if ($existing->has($position)) {
                continue;
            }

            $limits = MediaLimits::fromSettings($this->settings);

            PackageSlot::create([
                'package_id' => $package->getKey(),
                'position' => $position,
                'max_images' => $limits->maxImages,
                'max_image_kb' => $limits->maxImageKb,
                'max_video_files' => $limits->maxVideoFiles,
                'max_video_kb' => $limits->maxVideoKb,
            ]);
        }

        $package->slots()->where('position', '>', $count)->delete();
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

        while (Package::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }
}
