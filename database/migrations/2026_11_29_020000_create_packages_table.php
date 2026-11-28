<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('packages', function (Blueprint $table) {
            $table->id();
            $table->json('name');
            $table->string('slug')->unique();
            $table->decimal('price', 10, 2)->default(0);
            $table->unsignedInteger('ads_count');
            $table->unsignedInteger('period_days');
            // Rights: how many of the package's ads may show on the home page,
            // whether its ads may sit at the top of a category, and whether they
            // may appear among related ads.
            $table->unsignedInteger('home_ads_count')->default(0);
            $table->boolean('top_of_category')->default(false);
            $table->boolean('related_ads')->default(false);
            // A package the Admin stopped selling keeps its current subscribers.
            $table->boolean('is_active')->default(true);
            $table->boolean('is_free')->default(false);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();

            $table->index(['is_active', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('packages');
    }
};
