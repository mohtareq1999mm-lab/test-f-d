<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A batch is one deal: a partner, a quantity of codes, a discount, dates, the
 * limits and the packages the codes work on. Its codes are generated once and
 * never regenerated.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coupon_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('partner_id')->constrained()->cascadeOnDelete();
            $table->json('name');
            $table->unsignedInteger('quantity');
            $table->char('prefix', 3);
            $table->unsignedTinyInteger('digits')->default(6);
            $table->string('discount_type');
            $table->decimal('discount_value', 10, 2);
            $table->timestamp('starts_at');
            $table->timestamp('ends_at');

            // null means the batch has no overall cap.
            $table->unsignedInteger('total_uses')->nullable();
            $table->unsignedInteger('uses_per_code')->default(1);
            $table->unsignedInteger('uses_per_user')->default(1);

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // No rows here means the batch works on every package.
        Schema::create('coupon_batch_package', function (Blueprint $table) {
            $table->foreignId('coupon_batch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('package_id')->constrained()->cascadeOnDelete();
            $table->primary(['coupon_batch_id', 'package_id']);
        });

        Schema::create('coupons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coupon_batch_id')->constrained()->cascadeOnDelete();
            $table->string('code')->unique();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coupons');
        Schema::dropIfExists('coupon_batch_package');
        Schema::dropIfExists('coupon_batches');
    }
};
