<?php

namespace App\Modules\Payments\Providers;

use App\Modules\Payments\Repositories\Contracts\InvoiceRepository;
use App\Modules\Payments\Repositories\Contracts\PaymentRequestRepository;
use App\Modules\Payments\Repositories\Eloquent\EloquentInvoiceRepository;
use App\Modules\Payments\Repositories\Eloquent\EloquentPaymentRequestRepository;
use Illuminate\Support\ServiceProvider;

/**
 * The Payments module: the payment requests an advertiser sends, the methods
 * they can pay with, the invoices issued for a paid request, and the coupon
 * handshake a purchase goes through before it is priced.
 */
class PaymentsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(PaymentRequestRepository::class, EloquentPaymentRequestRepository::class);
        $this->app->bind(InvoiceRepository::class, EloquentInvoiceRepository::class);
    }

    public function boot(): void
    {
        //
    }
}
