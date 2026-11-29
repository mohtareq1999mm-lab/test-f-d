<?php

namespace App\Modules\Packages\Notifications;

use App\Modules\Packages\Models\Subscription;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * A package the Admin gave. The account sees it in the app and hears about it
 * by email, because nobody paid for it and nothing else would announce it.
 */
class SubscriptionGifted extends Notification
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
            'type' => 'subscription.gifted',
            'subscription_id' => $this->subscription->getKey(),
            'package_id' => $this->subscription->package_id,
            'message' => __('packages.notification_gifted', ['package' => $this->packageName()]),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('packages.notification_gifted_subject'))
            ->line(__('packages.notification_gifted_line', ['package' => $this->packageName()]))
            ->line(__('packages.notification_gifted_dates', [
                'starts' => $this->subscription->starts_at?->toDateString(),
                'ends' => $this->subscription->endsOn(),
            ]));
    }

    private function packageName(): string
    {
        $name = $this->subscription->package?->name ?? [];

        return (string) ($name[app()->getLocale()] ?? $name['ar'] ?? '');
    }
}
