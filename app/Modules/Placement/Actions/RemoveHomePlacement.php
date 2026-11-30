<?php

namespace App\Modules\Placement\Actions;

use App\Modules\Core\Models\User;
use App\Modules\Core\Services\AuditLogger;
use App\Modules\Placement\Models\HomePlacement;

/**
 * Taking an ad off the home page. The record of it stays in the audit log.
 */
class RemoveHomePlacement
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function execute(HomePlacement $placement, User $admin): void
    {
        $old = ['ad_id' => $placement->ad_id, 'ends_at' => $placement->ends_at->toIso8601String()];

        $placement->delete();

        $this->audit->record('home.placement_removed', $placement, $old, [], $admin);
    }
}
