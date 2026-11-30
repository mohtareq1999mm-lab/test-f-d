<?php

namespace App\Modules\Placement\Actions;

use App\Modules\Core\Models\User;
use App\Modules\Core\Services\AuditLogger;
use App\Modules\Placement\Models\HomePlacement;
use Illuminate\Validation\ValidationException;

/**
 * Changing a placement's hours or its place in the slider. Hours are rounded to
 * the hour, and an end that is not after the start is refused.
 */
class UpdateHomePlacement
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(HomePlacement $placement, array $data, User $admin): HomePlacement
    {
        $old = [
            'starts_at' => $placement->starts_at->toIso8601String(),
            'ends_at' => $placement->ends_at->toIso8601String(),
            'position' => $placement->position,
        ];

        if (array_key_exists('starts_at', $data)) {
            $placement->starts_at = $data['starts_at']->copy()->startOfHour();
        }

        if (array_key_exists('ends_at', $data)) {
            $placement->ends_at = $data['ends_at']->copy()->startOfHour();
        }

        if ($placement->ends_at->lessThanOrEqualTo($placement->starts_at)) {
            throw ValidationException::withMessages(['ends_at' => __('home.end_after_start')]);
        }

        if (array_key_exists('position', $data)) {
            $placement->position = (int) $data['position'];
        }

        $placement->save();

        $this->audit->record('home.placement_updated', $placement, $old, [
            'starts_at' => $placement->starts_at->toIso8601String(),
            'ends_at' => $placement->ends_at->toIso8601String(),
            'position' => $placement->position,
        ], $admin);

        return $placement->refresh();
    }
}
