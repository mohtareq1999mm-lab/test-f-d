<?php

namespace App\Modules\Catalog\Support;

class NoAdsYet implements AdUsage
{
    public function countForCategory(int $categoryId): int
    {
        return 0;
    }
}
