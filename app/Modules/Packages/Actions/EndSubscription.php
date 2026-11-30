<?php

namespace App\Modules\Packages\Actions;

use App\Modules\Ads\Domain\Enums\AdStatus;
use App\Modules\Core\Services\AuditLogger;
use App\Modules\Packages\Domain\Enums\SubscriptionStatus;
use App\Modules\Packages\Models\Subscription;
use Illuminate\Support\Facades\DB;

/**
 * Ending is idempotent: a subscription that already ended changes nothing,
 * so the daily job can run twice.
 */
class EndSubscription
{
    public function __construct(
        private readonly AuditLogger $audit,
    ) {}

    public function execute(Subscription $subscription): bool
    {
        if ($subscription->status === SubscriptionStatus::Ended) {
            return false;
        }

        return DB::transaction(function () use ($subscription) {
            $old = ['status' => $subscription->status->value];

            $subscription->forceFill([
                'status' => SubscriptionStatus::Ended,
                'ended_at' => now(),
            ])->save();

            // Every ad under it stops at once; a paused or pending one too, so
            // nothing comes back after the period ended.
            $subscription->ads()->whereIn('status', [
                AdStatus::Live, AdStatus::Paused, AdStatus::Pending,
            ])->update(['status' => AdStatus::Expired]);

            $this->audit->record('subscription.ended', $subscription, $old, [
                'status' => SubscriptionStatus::Ended->value,
            ]);

            return true;
        });
    }
}
