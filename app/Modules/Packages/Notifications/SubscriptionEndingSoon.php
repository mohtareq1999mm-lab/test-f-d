<?php

namespace App\Modules\Packages\Notifications;

use App\Modules\Packages\Models\Subscription;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * The package is about to end. The days left are in the message so the user
 * does not have to count them from a date.
 */
class SubscriptionEndingSoon extends Notification
{
    use Queueable;

    public function __construct(
        public readonly Subscription $subscription,
        public readonly int $daysLeft,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'subscription.ending',
            'subscription_id' => $this->subscription->getKey(),
            'days_left' => $this->daysLeft,
            'ends_at' => $this->subscription->ends_at?->toIso8601String(),
            'message' => __('notifications.package_ending_line', [
                'days' => $this->daysLeft,
                'package' => $this->packageName(),
            ]),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('notifications.package_ending_subject'))
            ->line(__('notifications.package_ending_line', [
                'days' => $this->daysLeft,
                'package' => $this->packageName(),
            ]))
            ->line(__('notifications.package_ending_date', [
                'date' => $this->subscription->endsOn(),
            ]));
    }

    private function packageName(): string
    {
        $name = $this->subscription->package?->name ?? [];

        return (string) ($name[app()->getLocale()] ?? $name['ar'] ?? '');
    }
}
