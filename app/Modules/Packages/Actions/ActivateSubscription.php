<?php

namespace App\Modules\Packages\Actions;

use App\Modules\Core\Services\AuditLogger;
use App\Modules\Core\Support\BusinessClock;
use App\Modules\Packages\Domain\Enums\SubscriptionStatus;
use App\Modules\Packages\Models\Subscription;

/**
 * The clock starts here, when the first ad under the subscription is
 * approved and live.
 */
class ActivateSubscription
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly BusinessClock $clock,
        private readonly PeriodEnd $periodEnd,
    ) {}

    public function execute(Subscription $subscription): Subscription
    {
        if ($subscription->status !== SubscriptionStatus::Approved) {
            return $subscription;
        }

        $startsAt = $this->clock->now();

        $subscription->forceFill([
            'status' => SubscriptionStatus::Active,
            'starts_at' => $startsAt,
            'ends_at' => $this->periodEnd->execute($subscription->package, $startsAt),
        ])->save();

        $this->audit->record('subscription.started', $subscription, ['status' => SubscriptionStatus::Approved->value], [
            'status' => SubscriptionStatus::Active->value,
            'ends_at' => $subscription->ends_at?->toIso8601String(),
        ]);

        return $subscription->refresh();
    }
}
