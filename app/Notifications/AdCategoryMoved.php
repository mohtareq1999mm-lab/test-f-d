<?php

namespace App\Notifications;

use App\Models\Ad;
use App\Models\Category;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class AdCategoryMoved extends Notification
{
    use Queueable;

    public function __construct(
        public readonly Ad $ad,
        public readonly Category $category,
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
            'type' => 'ad.category_moved',
            'ad_id' => $this->ad->getKey(),
            'category_id' => $this->category->getKey(),
            'message' => __('ads.notification_category_moved'),
        ];
    }
}
