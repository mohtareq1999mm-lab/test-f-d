<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One row per visitor per ad: the row is the "counted once" rule, and
        // views records how many times that same visitor came back.
        Schema::create('ad_visits', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('ad_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            // u:<user id> for an account, t:<browser token> for a visitor
            // without one. The unique key is what makes ten refreshes one visit.
            $table->string('visitor_key', 80);
            $table->unsignedInteger('views')->default(1);
            $table->timestamp('first_seen_at');
            $table->timestamp('last_seen_at');
            $table->timestamps();

            $table->unique(['ad_id', 'visitor_key']);
        });

        // One reminder per subscription and milestone: the unique key is the
        // guard against a second run sending the same reminder again.
        Schema::create('subscription_reminders', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('subscription_id')->constrained()->cascadeOnDelete();
            $table->string('milestone', 16);
            $table->timestamp('sent_at');
            $table->timestamps();

            $table->unique(['subscription_id', 'milestone']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_reminders');
        Schema::dropIfExists('ad_visits');
    }
};
