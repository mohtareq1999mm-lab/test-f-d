<?php

namespace App\Modules\Ads\Actions;

use App\Modules\Ads\Domain\Enums\AdStatus;
use App\Modules\Ads\Models\Ad;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Deleting is the owner's choice, and only for an ad that is not live. The
 * place comes back, and the ad, its media and its reviews are removed a
 * month later.
 */
class DeleteAd
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function execute(Ad $ad, ?User $actor = null): void
    {
        // A live ad cannot be removed from under the visitors; pause it first,
        // and a paused one can be deleted.
        if ($ad->status === AdStatus::Live) {
            throw ValidationException::withMessages(['ad' => __('ads.live_cannot_be_deleted')]);
        }

        DB::transaction(function () use ($ad, $actor) {
            $ad->delete();

            $this->audit->record('ad.deleted', $ad, ['status' => $ad->status->value], ['deleted' => true], $actor);
        });
    }
}
