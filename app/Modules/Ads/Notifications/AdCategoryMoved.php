<?php

namespace App\Modules\Ads\Notifications;

use App\Modules\Ads\Models\Ad;
use App\Modules\Catalog\Models\Category;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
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
        return ['database', 'mail'];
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

    public function toMail(object $notifiable): MailMessage
    {
        $name = $this->category->name ?? [];

        return (new MailMessage)
            ->subject(__('notifications.ad_category_moved_subject'))
            ->line(__('notifications.ad_category_moved_line', [
                'title' => $this->title(),
                'category' => (string) ($name[app()->getLocale()] ?? $name['ar'] ?? ''),
            ]));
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
