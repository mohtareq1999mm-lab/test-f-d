<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // What a visitor did with the advertiser's contact details: showed the
        // number, opened WhatsApp, or pressed call. Three separate events, so the
        // numbers mean something.
        Schema::create('ad_contact_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ad_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 20);
            $table->timestamps();

            $table->index(['ad_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ad_contact_events');
    }
};
