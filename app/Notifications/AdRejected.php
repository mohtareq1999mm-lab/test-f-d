<?php

namespace App\Notifications;

use App\Models\Ad;
use Illuminate\Bus\Queueable;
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
        return ['database'];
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
}
