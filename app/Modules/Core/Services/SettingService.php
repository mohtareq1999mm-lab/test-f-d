<?php

namespace App\Modules\Core\Services;

use App\Modules\Core\Models\Setting;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\AuditLogger;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Settings live in the database so an admin can change behaviour without a
 * release, are cached for reads, and every change is audited with the old and
 * new value.
 */
class SettingService
{
    private const CACHE_KEY = 'settings.all';

    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @return Collection<string, Setting>
     */
    public function all(): Collection
    {
        return Cache::rememberForever(self::CACHE_KEY, fn () => Setting::query()->get()->keyBy('key'));
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $setting = $this->all()->get($key);

        return $setting === null ? $default : ($setting->typedValue() ?? $default);
    }

    public function set(string $key, mixed $value, ?User $actor = null): Setting
    {
        $setting = Setting::query()->where('key', $key)->firstOrFail();

        $old = $setting->typedValue();

        $setting->storeTypedValue($value);
        $setting->updated_by = $actor?->getKey() ?? auth('api')->id();
        $setting->save();

        Cache::forget(self::CACHE_KEY);

        $this->audit->record('setting.updated', $setting, ['value' => $old], ['value' => $setting->typedValue()]);

        return $setting->refresh();
    }
}
