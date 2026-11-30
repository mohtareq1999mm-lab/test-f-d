<?php

namespace App\Modules\Ads\Actions;

use App\Modules\Ads\Models\Ad;
use App\Modules\Ads\Notifications\AdCategoryMoved;
use App\Modules\Catalog\Models\Category;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\AuditLogger;

class MoveAdCategory
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function execute(Ad $ad, Category $category, User $admin): Ad
    {
        $old = ['category_id' => $ad->category_id];

        $ad->forceFill(['category_id' => $category->getKey()])->save();

        $this->audit->record('ad.category_moved', $ad, $old, ['category_id' => $category->getKey()], $admin);

        $ad->user->notify(new AdCategoryMoved($ad, $category));

        return $ad->refresh();
    }
}
