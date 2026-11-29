<?php

namespace App\Modules\Ads\Notifications;

use App\Modules\Ads\Models\Ad;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * The owner hears the outcome of a review. Notifications are stored for the
 * account so the API can show them without depending on a mail server.
 */
class AdApproved extends Notification
{
    use Queueable;

    public function __construct(
        public readonly Ad $ad,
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
            'type' => 'ad.approved',
            'ad_id' => $this->ad->getKey(),
            'was_edit' => $this->wasEdit,
            'message' => $this->wasEdit
                ? __('ads.notification_edit_approved')
                : __('ads.notification_approved'),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $title = $this->title();

        return (new MailMessage)
            ->subject($this->wasEdit
                ? __('notifications.ad_edit_approved_subject')
                : __('notifications.ad_approved_subject'))
            ->line($this->wasEdit
                ? __('notifications.ad_edit_approved_line', ['title' => $title])
                : __('notifications.ad_approved_line', ['title' => $title]));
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
