<?php

use App\Http\Controllers\Api\V1\AdContactController;
use App\Http\Controllers\Api\V1\AdController;
use App\Http\Controllers\Api\V1\Admin\AdController as AdminAdController;
use App\Http\Controllers\Api\V1\Admin\AdminReportController;
use App\Http\Controllers\Api\V1\Admin\AdminReportReasonController;
use App\Http\Controllers\Api\V1\Admin\AdminReviewController;
use App\Http\Controllers\Api\V1\Admin\AuditLogController;
use App\Http\Controllers\Api\V1\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Api\V1\Admin\CategoryFieldController as AdminCategoryFieldController;
use App\Http\Controllers\Api\V1\Admin\CouponBatchController as AdminCouponBatchController;
use App\Http\Controllers\Api\V1\Admin\CouponController as AdminCouponController;
use App\Http\Controllers\Api\V1\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Api\V1\Admin\FieldTypeController as AdminFieldTypeController;
use App\Http\Controllers\Api\V1\Admin\FreeAllowanceController as AdminFreeAllowanceController;
use App\Http\Controllers\Api\V1\Admin\HomePlacementController as AdminHomePlacementController;
use App\Http\Controllers\Api\V1\Admin\HomeSectionController as AdminHomeSectionController;
use App\Http\Controllers\Api\V1\Admin\LocationController as AdminLocationController;
use App\Http\Controllers\Api\V1\Admin\PackageController as AdminPackageController;
use App\Http\Controllers\Api\V1\Admin\PageController as AdminPageController;
use App\Http\Controllers\Api\V1\Admin\PartnerController as AdminPartnerController;
use App\Http\Controllers\Api\V1\Admin\PaymentMethodController as AdminPaymentMethodController;
use App\Http\Controllers\Api\V1\Admin\PaymentRequestController as AdminPaymentRequestController;
use App\Http\Controllers\Api\V1\Admin\QueueController as AdminQueueController;
use App\Http\Controllers\Api\V1\Admin\RoleController;
use App\Http\Controllers\Api\V1\Admin\SettingController;
use App\Http\Controllers\Api\V1\Admin\SubscriptionController as AdminSubscriptionController;
use App\Http\Controllers\Api\V1\Admin\UserController;
use App\Http\Controllers\Api\V1\Auth\GoogleController;
use App\Http\Controllers\Api\V1\Auth\LoginController;
use App\Http\Controllers\Api\V1\Auth\MeController;
use App\Http\Controllers\Api\V1\Auth\PasswordResetController;
use App\Http\Controllers\Api\V1\Auth\RegisterController;
use App\Http\Controllers\Api\V1\Auth\SessionController;
use App\Http\Controllers\Api\V1\CategoryController;
use App\Http\Controllers\Api\V1\ConfigController;
use App\Http\Controllers\Api\V1\HomeController;
use App\Http\Controllers\Api\V1\LocationController;
use App\Http\Controllers\Api\V1\My\CouponPreviewController as MyCouponPreviewController;
use App\Http\Controllers\Api\V1\My\InvoiceController as MyInvoiceController;
use App\Http\Controllers\Api\V1\My\PaymentRequestController as MyPaymentRequestController;
use App\Http\Controllers\Api\V1\MyAdController;
use App\Http\Controllers\Api\V1\MyDashboardController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\PackageController;
use App\Http\Controllers\Api\V1\PageController;
use App\Http\Controllers\Api\V1\PaymentMethodController;
use App\Http\Controllers\Api\V1\ReportController;
use App\Http\Controllers\Api\V1\ReviewController;
use App\Http\Controllers\Api\V1\SearchController;
use App\Http\Controllers\Api\V1\SitemapController;
use App\Http\Controllers\Api\V1\SubscriptionController;
use App\Support\Admin\AdminPermissions;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API routes (v1)
|--------------------------------------------------------------------------
|
| The platform is API only. Every route here is versioned under /api/v1 and
| answers JSON; there is no Blade front end for these features.
|
*/

Route::prefix('auth')->group(function (): void {
    Route::post('register', [RegisterController::class, 'store'])->middleware('throttle:verification');
    Route::post('register/verify', [RegisterController::class, 'verify']);
    Route::post('register/resend', [RegisterController::class, 'resend'])->middleware('throttle:verification');
    Route::post('login', [LoginController::class, 'store'])->middleware('throttle:login');
    Route::post('google', [GoogleController::class, 'store']);
    Route::post('refresh', [SessionController::class, 'refresh']);
    Route::post('logout', [SessionController::class, 'destroy'])->middleware('auth:api');
    Route::post('password/forgot', [PasswordResetController::class, 'forgot'])->middleware('throttle:verification');
    Route::post('password/reset', [PasswordResetController::class, 'reset']);
});

Route::middleware(['auth:api', 'active', 'session.current', 'user.locale'])->group(function (): void {
    Route::get('me', [MeController::class, 'show']);
    Route::patch('me/profile', [MeController::class, 'updateProfile']);
    Route::patch('me/locale', [MeController::class, 'updateLocale']);
    Route::patch('me/password', [MeController::class, 'changePassword']);

    // Contact details are for logged-in users only; the numbers are never in the
    // ad's public body.
    Route::get('ads/{ad}/contact', [AdContactController::class, 'show']);

    Route::post('ads/{ad}/contact-events', [AdContactController::class, 'store']);
    Route::post('ads/{ad}/reviews', [ReviewController::class, 'store']);
    Route::patch('reviews/{review}', [ReviewController::class, 'update']);
    Route::post('ads/{ad}/reports', [ReportController::class, 'store']);

    Route::get('my/subscriptions', [SubscriptionController::class, 'index']);

    // Buying a package: the request, its proof, and the invoices it produces.
    Route::get('my/payment-requests', [MyPaymentRequestController::class, 'index']);
    Route::post('my/payment-requests', [MyPaymentRequestController::class, 'store']);
    Route::get('my/payment-requests/{paymentRequest}', [MyPaymentRequestController::class, 'show']);
    Route::get('my/payment-requests/{paymentRequest}/proof', [MyPaymentRequestController::class, 'proof']);
    Route::get('my/invoices', [MyInvoiceController::class, 'index']);
    Route::get('my/invoices/{invoice}', [MyInvoiceController::class, 'show']);
    Route::get('my/invoices/{invoice}/pdf', [MyInvoiceController::class, 'download']);

    // What a coupon does to a price, before the user pays.
    Route::post('my/coupons/preview', [MyCouponPreviewController::class, 'store'])->middleware('throttle:coupon');
    Route::get('my/dashboard', [MyDashboardController::class, 'show']);
    Route::get('notifications', [NotificationController::class, 'index']);
    Route::post('notifications/read-all', [NotificationController::class, 'readAll']);
    Route::post('notifications/{notification}/read', [NotificationController::class, 'read']);
    Route::get('my/ads/allowance', [MyAdController::class, 'allowance']);
    Route::get('my/ads/{ad}', [MyAdController::class, 'show'])->whereNumber('ad');
    Route::get('my/ads', [MyAdController::class, 'index']);
    Route::post('my/ads', [MyAdController::class, 'store']);
    Route::patch('my/ads/{ad}', [MyAdController::class, 'update']);
    Route::post('my/ads/{ad}/pause', [MyAdController::class, 'pause']);
    Route::post('my/ads/{ad}/resume', [MyAdController::class, 'resume']);
    Route::post('my/ads/{ad}/package', [MyAdController::class, 'moveToPackage']);
    Route::post('my/ads/{ad}/free', [MyAdController::class, 'moveToFreeAllowance']);
    Route::delete('my/ads/{ad}', [MyAdController::class, 'destroy']);
});

Route::get('config', [ConfigController::class, 'show']);
Route::get('categories', [CategoryController::class, 'index']);
Route::get('categories/{category}/form', [CategoryController::class, 'form']);
Route::get('locations', [LocationController::class, 'index']);
Route::get('packages', [PackageController::class, 'index']);
Route::get('payment-methods', [PaymentMethodController::class, 'index']);

// Visitors browse without an account, and only ever see approved, live ads.
Route::get('search', [SearchController::class, 'index']);
Route::get('search/filters', [SearchController::class, 'filters']);
Route::get('ads', [AdController::class, 'index']);
Route::get('ads/{ad}/reviews', [ReviewController::class, 'index']);
Route::get('report-reasons', [ReportController::class, 'reasons']);
// The home page the Admin built, the pages he wrote, and what a search engine
// may crawl.
Route::get('home', [HomeController::class, 'index']);
Route::get('pages/{slug}', [PageController::class, 'show']);
Route::get('sitemap', [SitemapController::class, 'index']);
Route::get('ads/{address}', [AdController::class, 'show'])->where('address', '[0-9][^/]*');

Route::prefix('admin')->middleware(['auth:api', 'active', 'session.current', 'user.locale'])->group(function (): void {
    Route::get('roles', [RoleController::class, 'index'])->middleware('permission:roles.manage');
    Route::post('roles', [RoleController::class, 'store'])->middleware('permission:roles.manage');
    Route::patch('roles/{role}', [RoleController::class, 'update'])->middleware('permission:roles.manage');
    Route::delete('roles/{role}', [RoleController::class, 'destroy'])->middleware('permission:roles.manage');

    Route::get('permissions', fn () => response()->json(['data' => AdminPermissions::all()]))
        ->middleware('permission:roles.manage');

    Route::get('dashboard', [AdminDashboardController::class, 'index'])->middleware('permission:ads.manage');
    Route::get('users', [UserController::class, 'index'])->middleware('permission:users.manage');
    Route::put('users/{user}/roles', [UserController::class, 'assignRoles'])->middleware('permission:users.manage');
    Route::post('users/{user}/suspend', [UserController::class, 'suspend'])->middleware('permission:users.manage');

    Route::get('settings', [SettingController::class, 'index'])->middleware('permission:settings.manage');
    Route::patch('settings/{setting}', [SettingController::class, 'update'])->middleware('permission:settings.manage');

    Route::get('audit-logs', [AuditLogController::class, 'index'])->middleware('permission:audit.view');

    Route::get('categories', [AdminCategoryController::class, 'index'])->middleware('permission:content.manage');
    Route::post('categories', [AdminCategoryController::class, 'store'])->middleware('permission:content.manage');
    Route::post('categories/reorder', [AdminCategoryController::class, 'reorder'])->middleware('permission:content.manage');
    Route::patch('categories/{category}', [AdminCategoryController::class, 'update'])->middleware('permission:content.manage');
    Route::delete('categories/{category}', [AdminCategoryController::class, 'destroy'])->middleware('permission:content.manage');

    Route::get('field-types', [AdminFieldTypeController::class, 'index'])->middleware('permission:content.manage');
    Route::post('categories/{category}/fields', [AdminCategoryFieldController::class, 'store'])->middleware('permission:content.manage');
    Route::patch('category-fields/{field}', [AdminCategoryFieldController::class, 'update'])->middleware('permission:content.manage');
    Route::delete('category-fields/{field}', [AdminCategoryFieldController::class, 'destroy'])->middleware('permission:content.manage');

    Route::get('locations', [AdminLocationController::class, 'index'])->middleware('permission:content.manage');
    Route::post('locations', [AdminLocationController::class, 'store'])->middleware('permission:content.manage');
    Route::post('locations/reorder', [AdminLocationController::class, 'reorder'])->middleware('permission:content.manage');
    Route::patch('locations/{location}', [AdminLocationController::class, 'update'])->middleware('permission:content.manage');
    Route::delete('locations/{location}', [AdminLocationController::class, 'destroy'])->middleware('permission:content.manage');

    Route::get('packages', [AdminPackageController::class, 'index'])->middleware('permission:packages.manage');
    Route::post('packages', [AdminPackageController::class, 'store'])->middleware('permission:packages.manage');
    Route::patch('packages/{package}', [AdminPackageController::class, 'update'])->middleware('permission:packages.manage');
    Route::get('free-allowance', [AdminFreeAllowanceController::class, 'show'])->middleware('permission:settings.manage');
    Route::patch('free-allowance', [AdminFreeAllowanceController::class, 'update'])->middleware('permission:settings.manage');
    Route::post('free-allowance/renew', [AdminFreeAllowanceController::class, 'renew'])->middleware('permission:settings.manage');
    Route::get('payment-methods', [AdminPaymentMethodController::class, 'index'])->middleware('permission:payments.manage');
    Route::post('payment-methods', [AdminPaymentMethodController::class, 'store'])->middleware('permission:payments.manage');
    Route::patch('payment-methods/{paymentMethod}', [AdminPaymentMethodController::class, 'update'])->middleware('permission:payments.manage');
    Route::get('partners', [AdminPartnerController::class, 'index'])->middleware('permission:coupons.manage');
    Route::post('partners', [AdminPartnerController::class, 'store'])->middleware('permission:coupons.manage');
    Route::patch('partners/{partner}', [AdminPartnerController::class, 'update'])->middleware('permission:coupons.manage');
    Route::get('coupon-batches', [AdminCouponBatchController::class, 'index'])->middleware('permission:coupons.manage');
    Route::post('coupon-batches', [AdminCouponBatchController::class, 'store'])->middleware('permission:coupons.manage');
    Route::get('coupon-batches/{couponBatch}', [AdminCouponBatchController::class, 'show'])->middleware('permission:coupons.manage');
    Route::get('coupons', [AdminCouponController::class, 'index'])->middleware('permission:coupons.manage');
    Route::get('coupons/{coupon}', [AdminCouponController::class, 'show'])->middleware('permission:coupons.manage');
    Route::get('payment-requests', [AdminPaymentRequestController::class, 'index'])->middleware('permission:payments.manage');
    Route::get('payment-requests/{paymentRequest}/proof', [AdminPaymentRequestController::class, 'proof'])->middleware('permission:payments.manage');
    Route::post('payment-requests/{paymentRequest}/approve', [AdminPaymentRequestController::class, 'approve'])->middleware('permission:payments.manage');
    Route::post('payment-requests/{paymentRequest}/reject', [AdminPaymentRequestController::class, 'reject'])->middleware('permission:payments.manage');
    Route::get('subscriptions', [AdminSubscriptionController::class, 'index'])->middleware('permission:packages.manage');
    Route::post('subscriptions', [AdminSubscriptionController::class, 'store'])->middleware('permission:packages.manage');

    // The category queue and the home page: what a paid ad gets beyond its page.
    Route::get('categories/{category}/queue', [AdminQueueController::class, 'index'])->middleware('permission:placement.manage');
    Route::patch('queue/{entry}', [AdminQueueController::class, 'update'])->middleware('permission:placement.manage');
    Route::patch('ads/{ad}/pin', [AdminQueueController::class, 'pin'])->middleware('permission:placement.manage');

    Route::get('home-sections', [AdminHomeSectionController::class, 'index'])->middleware('permission:placement.manage');
    Route::post('home-sections', [AdminHomeSectionController::class, 'store'])->middleware('permission:placement.manage');
    Route::post('home-sections/reorder', [AdminHomeSectionController::class, 'reorder'])->middleware('permission:placement.manage');
    Route::patch('home-sections/{homeSection}', [AdminHomeSectionController::class, 'update'])->middleware('permission:placement.manage');
    Route::delete('home-sections/{homeSection}', [AdminHomeSectionController::class, 'destroy'])->middleware('permission:placement.manage');

    Route::get('home-placements', [AdminHomePlacementController::class, 'index'])->middleware('permission:placement.manage');
    Route::get('home-placements/eligible', [AdminHomePlacementController::class, 'eligible'])->middleware('permission:placement.manage');
    Route::post('home-placements', [AdminHomePlacementController::class, 'store'])->middleware('permission:placement.manage');
    Route::patch('home-placements/{placement}', [AdminHomePlacementController::class, 'update'])->middleware('permission:placement.manage');
    Route::delete('home-placements/{placement}', [AdminHomePlacementController::class, 'destroy'])->middleware('permission:placement.manage');

    Route::get('pages', [AdminPageController::class, 'index'])->middleware('permission:content.manage');
    Route::post('pages', [AdminPageController::class, 'store'])->middleware('permission:content.manage');
    Route::patch('pages/{page}', [AdminPageController::class, 'update'])->middleware('permission:content.manage');
    Route::post('pages/{page}/publish', [AdminPageController::class, 'publish'])->middleware('permission:content.manage');

    Route::get('ads', [AdminAdController::class, 'index'])->middleware('permission:ads.manage');
    Route::post('ads/{ad}/approve', [AdminAdController::class, 'approve'])->middleware('permission:ads.manage');
    Route::post('ads/{ad}/reject', [AdminAdController::class, 'reject'])->middleware('permission:ads.manage');
    Route::patch('ads/{ad}/category', [AdminAdController::class, 'moveCategory'])->middleware('permission:ads.manage');
    Route::post('ads/{ad}/suspend', [AdminAdController::class, 'suspend'])->middleware('permission:ads.manage');
    Route::post('ads/{ad}/reinstate', [AdminAdController::class, 'reinstate'])->middleware('permission:ads.manage');

    Route::get('reviews', [AdminReviewController::class, 'index'])->middleware('permission:ads.manage');
    Route::post('reviews/bulk-approve', [AdminReviewController::class, 'bulkApprove'])->middleware('permission:ads.manage');
    Route::post('reviews/bulk-reject', [AdminReviewController::class, 'bulkReject'])->middleware('permission:ads.manage');
    Route::post('reviews/{review}/approve', [AdminReviewController::class, 'approve'])->middleware('permission:ads.manage');
    Route::post('reviews/{review}/reject', [AdminReviewController::class, 'reject'])->middleware('permission:ads.manage');

    Route::get('reports', [AdminReportController::class, 'index'])->middleware('permission:ads.manage');
    Route::post('reports/{report}/handle', [AdminReportController::class, 'handle'])->middleware('permission:ads.manage');
    Route::post('reports/{report}/suspend', [AdminReportController::class, 'suspend'])->middleware('permission:ads.manage');

    Route::get('report-reasons', [AdminReportReasonController::class, 'index'])->middleware('permission:content.manage');
    Route::post('report-reasons', [AdminReportReasonController::class, 'store'])->middleware('permission:content.manage');
    Route::patch('report-reasons/{reportReason}', [AdminReportReasonController::class, 'update'])->middleware('permission:content.manage');
    Route::delete('report-reasons/{reportReason}', [AdminReportReasonController::class, 'destroy'])->middleware('permission:content.manage');
});
