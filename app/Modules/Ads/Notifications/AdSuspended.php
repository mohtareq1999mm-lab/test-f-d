<?php

namespace App\Modules\Ads\Notifications;

use App\Modules\Ads\Models\Ad;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AdSuspended extends Notification
{
    use Queueable;

    public function __construct(
        public readonly Ad $ad,
        public readonly string $reason,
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
            'type' => 'ad.suspended',
            'ad_id' => $this->ad->getKey(),
            'reason' => $this->reason,
            'message' => __('ads.notification_suspended'),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('notifications.ad_suspended_subject'))
            ->line(__('notifications.ad_suspended_line', ['title' => $this->title()]));
    }

    private function title(): string
    {
        $content = $this->ad->approvedContent ?? $this->ad->pendingContent;
        $title = $content?->title ?? [];

        if (is_string($title)) {
            return $title;
        }

        return (string) ($title[app()->getLocale()] ?? $title['ar'] ?? '');
    }
}
