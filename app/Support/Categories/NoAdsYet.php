<?php

namespace App\Support\Categories;

class NoAdsYet implements AdUsage
{
    public function countForCategory(int $categoryId): int
    {
        return 0;
    }
}
