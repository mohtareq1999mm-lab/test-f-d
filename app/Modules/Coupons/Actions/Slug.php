<?php

namespace App\Modules\Coupons\Actions;

use App\Modules\Coupons\Models\Partner;
use Illuminate\Support\Str;

/**
 * @param  array<string, mixed>  $name
 */
class Slug
{
    public function execute(array $name): string
    {
        $base = Str::slug((string) ($name['en'] ?? $name['ar'] ?? 'partner'));

        if ($base === '') {
            $base = 'partner';
        }

        $slug = $base;
        $suffix = 1;

        while (Partner::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.(++$suffix);
        }

        return $slug;
    }
}
