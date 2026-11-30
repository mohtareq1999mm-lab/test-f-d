<?php

namespace App\Modules\Core\Repositories\Contracts;

use App\Modules\Core\Models\Setting;

interface SettingRepository
{
    /**
     * Every setting row as plain attributes, ready to be cached.
     *
     * @return array<int, array<string, mixed>>
     */
    public function allRows(): array;

    public function findByKey(string $key): Setting;
}
