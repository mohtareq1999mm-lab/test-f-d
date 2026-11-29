<?php

namespace App\Modules\Payments\Notifications;

use App\Modules\Payments\Models\PaymentRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * The payment was not accepted. The reason travels with the message: a
 * rejection the user cannot read is a rejection he will send again blindly.
 */
class PaymentRejected extends Notification
{
    use Queueable;

    public function __construct(public readonly PaymentRequest $paymentRequest) {}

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
            'type' => 'payment.rejected',
            'payment_request_id' => $this->paymentRequest->getKey(),
            'reason' => $this->paymentRequest->rejection_reason,
            'message' => __('payments.notification_rejected', [
                'reason' => (string) $this->paymentRequest->rejection_reason,
            ]),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('payments.notification_rejected_subject'))
            ->line(__('payments.notification_rejected_line'))
            ->line(__('payments.notification_rejected_reason', ['reason' => (string) $this->paymentRequest->rejection_reason]));
    }
}
