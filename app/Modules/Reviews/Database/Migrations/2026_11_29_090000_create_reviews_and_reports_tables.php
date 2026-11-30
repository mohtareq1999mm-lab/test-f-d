<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reviews', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('ad_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // The ad's stars are required; the advertiser's are optional.
            $table->unsignedTinyInteger('ad_rating');
            $table->unsignedTinyInteger('advertiser_rating')->nullable();
            $table->text('comment')->nullable();
            $table->string('status')->default('pending');
            $table->string('rejection_reason')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            // One review per user per ad.
            $table->unique(['ad_id', 'user_id']);
            $table->index(['ad_id', 'status']);
        });

        Schema::create('report_reasons', function (Blueprint $table): void {
            $table->id();
            $table->json('name');
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('reports', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('ad_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('report_reason_id')->nullable()->constrained()->nullOnDelete();
            $table->text('note')->nullable();
            $table->string('status')->default('open');
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('handled_at')->nullable();
            $table->text('handler_note')->nullable();
            $table->timestamps();

            $table->index(['ad_id', 'status']);
            $table->index(['user_id', 'status']);
        });

        Schema::table('ads', function (Blueprint $table): void {
            // The advertiser's stars, averaged over the approved reviews of all
            // their ads. Kept on each ad so the rating box needs no join.
            $table->decimal('advertiser_rating_avg', 3, 2)->default(0)->after('rating_avg');
        });
    }

    public function down(): void
    {
        Schema::table('ads', function (Blueprint $table): void {
            $table->dropColumn('advertiser_rating_avg');
        });

        Schema::dropIfExists('reports');
        Schema::dropIfExists('report_reasons');
        Schema::dropIfExists('reviews');
    }
};
