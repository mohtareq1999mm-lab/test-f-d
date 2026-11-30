<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The answers to the category's fields, held by the content version that
        // asked them. A value is never deleted when a field is hidden or the ad
        // moves category: it simply stops being shown.
        Schema::create('ad_field_values', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ad_content_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_field_id')->constrained()->cascadeOnDelete();
            $table->json('value');
            $table->timestamps();

            $table->unique(['ad_content_id', 'category_field_id']);
            $table->index('category_field_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ad_field_values');
    }
};
