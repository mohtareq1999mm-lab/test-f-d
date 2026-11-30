<?php

namespace App\Modules\Core\Repositories\Eloquent;

use App\Modules\Core\Models\Setting;
use App\Modules\Core\Repositories\Contracts\SettingRepository;

class EloquentSettingRepository implements SettingRepository
{
    public function allRows(): array
    {
        return Setting::query()->get()->map(fn (Setting $setting) => $setting->getAttributes())->all();
    }

    public function findByKey(string $key): Setting
    {
        return Setting::query()->where('key', $key)->firstOrFail();
    }
}
