<?php

namespace App\Modules\Ads\Actions;

use App\Modules\Ads\Domain\Enums\AdContentStatus;
use App\Modules\Ads\Domain\Enums\AdStatus;
use App\Modules\Ads\Models\Ad;
use App\Modules\Ads\Notifications\AdRejected;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RejectAd
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function execute(Ad $ad, User $admin, string $reason): Ad
    {
        $content = $ad->pendingContent;

        if ($content === null) {
            throw ValidationException::withMessages(['ad' => __('ads.nothing_to_review')]);
        }

        return DB::transaction(function () use ($ad, $content, $admin, $reason) {
            $hadApproved = $ad->approvedContent()->exists();
            $old = ['status' => $ad->status->value];

            $content->forceFill([
                'status' => AdContentStatus::Rejected,
                'rejection_reason' => $reason,
                'reviewed_by' => $admin->getKey(),
                'reviewed_at' => now(),
            ])->save();

            if ($hadApproved) {
                // A rejected edit keeps the approved version live.
                $ad->forceFill(['rejection_reason' => $reason])->save();
            } else {
                $ad->forceFill([
                    'status' => AdStatus::Rejected,
                    'rejection_reason' => $reason,
                    'free_cycle_started_on' => null,
                ])->save();
            }

            $this->audit->record('ad.rejected', $ad, $old, [
                'status' => $ad->status->value,
                'reason' => $reason,
                'edit_rejected' => $hadApproved,
            ], $admin);

            $ad->user->notify(new AdRejected($ad, $reason, $hadApproved));

            return $ad->refresh();
        });
    }
}
