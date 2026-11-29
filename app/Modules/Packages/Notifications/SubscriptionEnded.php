<?php

namespace App\Modules\Packages\Notifications;

use App\Modules\Packages\Models\Subscription;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * The package ended and its ads stopped. Sent once, by the reminder job.
 */
class SubscriptionEnded extends Notification
{
    use Queueable;

    public function __construct(public readonly Subscription $subscription) {}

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
            'type' => 'subscription.ended',
            'subscription_id' => $this->subscription->getKey(),
            'message' => __('notifications.package_ended_line', ['package' => $this->packageName()]),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('notifications.package_ended_subject'))
            ->line(__('notifications.package_ended_line', ['package' => $this->packageName()]));
    }

    private function packageName(): string
    {
        $name = $this->subscription->package?->name ?? [];

        return (string) ($name[app()->getLocale()] ?? $name['ar'] ?? '');
    }
}
