<?php

namespace App\Modules\Ads\Notifications;

use App\Modules\Ads\Models\Ad;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AdRejected extends Notification
{
    use Queueable;

    public function __construct(
        public readonly Ad $ad,
        public readonly string $reason,
        public readonly bool $wasEdit = false,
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
            'type' => 'ad.rejected',
            'ad_id' => $this->ad->getKey(),
            'reason' => $this->reason,
            'was_edit' => $this->wasEdit,
            'message' => $this->wasEdit
                ? __('ads.notification_edit_rejected')
                : __('ads.notification_rejected'),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $title = $this->title();

        return (new MailMessage)
            ->subject($this->wasEdit
                ? __('notifications.ad_edit_rejected_subject')
                : __('notifications.ad_rejected_subject'))
            ->line($this->wasEdit
                ? __('notifications.ad_edit_rejected_line', ['title' => $title])
                : __('notifications.ad_rejected_line', ['title' => $title]))
            ->line(__('notifications.ad_reason', ['reason' => $this->reason]));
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
