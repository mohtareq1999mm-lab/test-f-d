<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A purchase request: the user picked a package, paid outside the platform and
 * uploaded proof. It stays pending until the Admin acts on it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('package_id')->constrained()->restrictOnDelete();
            $table->foreignId('payment_method_id')->nullable()->constrained()->nullOnDelete();

            // What the user was shown when he asked: a later price change does
            // not rewrite his request.
            $table->json('package_name');
            $table->decimal('price', 10, 2);
            $table->decimal('discount_amount', 10, 2)->default(0);
            $table->decimal('total_amount', 10, 2);

            // Coupons arrive in Epic 6; the code, the handle the coupon system
            // gave back and the discount it allowed are kept here so the
            // approval can confirm it and the rejection can release it.
            $table->string('coupon_code')->nullable();
            $table->string('coupon_reference')->nullable();

            $table->string('status')->default('pending');
            $table->text('note')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignId('subscription_id')->nullable()->constrained()->nullOnDelete();
            // The invoice is written after this row exists, so the link is a
            // plain column; invoices.payment_request_id carries the constraint.
            $table->unsignedBigInteger('invoice_id')->nullable()->index();
            $table->timestamps();

            $table->index(['user_id', 'package_id', 'status']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_requests');
    }
};
