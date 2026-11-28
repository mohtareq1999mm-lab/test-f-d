<?php

namespace App\Notifications;

use App\Models\Ad;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * The owner hears the outcome of a review. Notifications are stored for the
 * account so the API can show them without depending on a mail server.
 */
class AdApproved extends Notification
{
    use Queueable;

    public function __construct(public readonly Ad $ad) {}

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
            'type' => 'ad.approved',
            'ad_id' => $this->ad->getKey(),
            'message' => __('ads.notification_approved'),
        ];
    }
}
