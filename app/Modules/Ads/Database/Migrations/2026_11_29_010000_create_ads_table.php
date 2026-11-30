<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->foreignId('location_id')->nullable()->constrained()->nullOnDelete();
            // pending, live, paused, rejected, expired, suspended
            $table->string('status', 20)->default('pending')->index();
            // free or package
            $table->string('funding_source', 20)->default('free');
            // The month of the free allowance this ad took its place from, so a
            // place is never counted twice and never comes back in its own cycle.
            $table->date('free_cycle_started_on')->nullable();
            // The readable address: /ads/123-apartment-for-rent. Kept on the ad
            // because it is the approved title that names it.
            $table->string('slug')->nullable()->index();
            $table->boolean('contact_whatsapp')->default(false);
            $table->boolean('contact_phone')->default(false);
            $table->string('whatsapp_number', 20)->nullable();
            $table->string('phone_number', 20)->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamp('expires_at')->nullable()->index();
            $table->text('rejection_reason')->nullable();
            $table->text('suspension_reason')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['user_id', 'status']);
            $table->index(['status', 'published_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ads');
    }
};
