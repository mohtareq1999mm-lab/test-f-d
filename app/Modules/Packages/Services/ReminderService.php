<?php

namespace App\Modules\Packages\Services;

use App\Modules\Core\Support\BusinessClock;
use App\Modules\Packages\Models\SubscriptionReminder;
use App\Modules\Packages\Notifications\SubscriptionEnded;
use App\Modules\Packages\Notifications\SubscriptionEndingSoon;
use App\Modules\Packages\Repositories\Contracts\SubscriptionRepository;

/**
 * The milestone reminders: a week left, a day left, and the day it ended. The
 * date is a Cairo date, and the row in subscription_reminders is what makes a
 * second run silent.
 */
class ReminderService
{
    public function __construct(
        private readonly BusinessClock $clock,
        private readonly SubscriptionRepository $repository,
    ) {}

    public function sendDue(): int
    {
        $timezone = config('core.timezone');
        $today = $this->clock->now()->copy()->setTimezone($timezone)->startOfDay();

        $subscriptions = $this->repository->remindable();

        $sent = 0;

        foreach ($subscriptions as $subscription) {
            $end = $subscription->ends_at->copy()->setTimezone($timezone)->startOfDay();
            $daysLeft = (int) $today->diffInDays($end, false);

            $milestone = match (true) {
                $daysLeft < 0 => SubscriptionReminder::MILESTONE_ENDED,
                $daysLeft <= 1 => SubscriptionReminder::MILESTONE_DAY,
                $daysLeft <= 7 => SubscriptionReminder::MILESTONE_WEEK,
                default => null,
            };

            if ($milestone === null) {
                continue;
            }

            $record = SubscriptionReminder::firstOrCreate(
                ['subscription_id' => $subscription->getKey(), 'milestone' => $milestone],
                ['sent_at' => now()],
            );

            if (! $record->wasRecentlyCreated) {
                continue;
            }

            $notification = $milestone === SubscriptionReminder::MILESTONE_ENDED
                ? new SubscriptionEnded($subscription)
                : new SubscriptionEndingSoon($subscription, max($daysLeft, 0));

            $subscription->user->notify($notification->locale($subscription->user->locale ?? config('core.default_locale')));

            $sent++;
        }

        return $sent;
    }
}
