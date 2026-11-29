<?php

namespace App\Modules\Payments\Notifications;

use App\Modules\Payments\Models\Invoice;
use App\Modules\Payments\Models\PaymentRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * The payment was accepted: the package is now the user's, and the invoice
 * number is in the message so he can find it without asking.
 */
class PaymentApproved extends Notification
{
    use Queueable;

    public function __construct(
        public readonly PaymentRequest $paymentRequest,
        public readonly Invoice $invoice,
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
            'type' => 'payment.approved',
            'payment_request_id' => $this->paymentRequest->getKey(),
            'invoice_id' => $this->invoice->getKey(),
            'invoice_number' => $this->invoice->number,
            'message' => __('payments.notification_approved', [
                'package' => $this->invoice->packageName(),
                'number' => $this->invoice->number,
            ]),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('payments.notification_approved_subject'))
            ->line(__('payments.notification_approved_line', ['package' => $this->invoice->packageName()]))
            ->line(__('payments.notification_approved_invoice', ['number' => $this->invoice->number]))
            ->line(__('payments.notification_approved_total', [
                'total' => $this->invoice->total_amount,
                'currency' => $this->invoice->currency,
            ]));
    }
}
