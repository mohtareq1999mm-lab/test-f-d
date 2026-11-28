<?php

namespace App\Notifications;

use App\Models\Ad;
use Illuminate\Bus\Queueable;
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
        return ['database'];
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
}
