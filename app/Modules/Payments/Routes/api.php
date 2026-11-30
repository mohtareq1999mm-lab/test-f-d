<?php

use App\Modules\Payments\Http\Controllers\Admin\PaymentMethodController as AdminPaymentMethodController;
use App\Modules\Payments\Http\Controllers\Admin\PaymentRequestController as AdminPaymentRequestController;
use App\Modules\Payments\Http\Controllers\My\InvoiceController as MyInvoiceController;
use App\Modules\Payments\Http\Controllers\My\PaymentRequestController as MyPaymentRequestController;
use App\Modules\Payments\Http\Controllers\PaymentMethodController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Payments module: API routes (v1)
|--------------------------------------------------------------------------
|
| Loaded by the module provider under the api/v1 prefix and the api middleware.
|
*/

Route::middleware(['auth:api', 'active', 'session.current', 'user.locale'])->group(function (): void {
    // Buying a package: the request, its proof, and the invoices it produces.
    Route::get('my/payment-requests', [MyPaymentRequestController::class, 'index']);
    Route::post('my/payment-requests', [MyPaymentRequestController::class, 'store']);
    Route::get('my/payment-requests/{paymentRequest}', [MyPaymentRequestController::class, 'show']);
    Route::get('my/payment-requests/{paymentRequest}/proof', [MyPaymentRequestController::class, 'proof']);
    Route::get('my/invoices', [MyInvoiceController::class, 'index']);
    Route::get('my/invoices/{invoice}', [MyInvoiceController::class, 'show']);
    Route::get('my/invoices/{invoice}/pdf', [MyInvoiceController::class, 'download']);
});

Route::get('payment-methods', [PaymentMethodController::class, 'index']);

Route::prefix('admin')->middleware(['auth:api', 'active', 'session.current', 'user.locale'])->group(function (): void {
    Route::get('payment-methods', [AdminPaymentMethodController::class, 'index'])->middleware('permission:payments.manage');
    Route::post('payment-methods', [AdminPaymentMethodController::class, 'store'])->middleware('permission:payments.manage');
    Route::patch('payment-methods/{paymentMethod}', [AdminPaymentMethodController::class, 'update'])->middleware('permission:payments.manage');
    Route::get('payment-requests', [AdminPaymentRequestController::class, 'index'])->middleware('permission:payments.manage');
    Route::get('payment-requests/{paymentRequest}/proof', [AdminPaymentRequestController::class, 'proof'])->middleware('permission:payments.manage');
    Route::post('payment-requests/{paymentRequest}/approve', [AdminPaymentRequestController::class, 'approve'])->middleware('permission:payments.manage');
    Route::post('payment-requests/{paymentRequest}/reject', [AdminPaymentRequestController::class, 'reject'])->middleware('permission:payments.manage');
});
