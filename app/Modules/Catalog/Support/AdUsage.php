<?php

namespace App\Modules\Catalog\Support;

/**
 * How many ads point at a category. The category rules need the answer before
 * the ads table exists: Epic 3 binds the real counter, and until then every
 * category reports zero.
 */
interface AdUsage
{
    public function countForCategory(int $categoryId): int;
}
