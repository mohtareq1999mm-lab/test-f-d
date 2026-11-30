<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Epic 8: where a paid ad is shown beyond its own page. The queue that rotates
 * the top of a category, the sections and slider the Admin builds the home page
 * from, and the static pages he edits without a developer.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ad_queue_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            // One place per ad: an ad sits in its own category's queue only.
            $table->foreignId('ad_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedInteger('position');
            // How long this ad holds the first place; null means the platform
            // setting.
            $table->unsignedInteger('hold_hours')->nullable();
            // When the current turn at the top ends.
            $table->timestamp('holds_until')->nullable();
            // True when the Admin put the ad at this position himself.
            $table->boolean('arranged')->default(false);
            $table->timestamps();

            $table->index(['category_id', 'position']);
        });

        Schema::create('home_sections', function (Blueprint $table) {
            $table->id();
            $table->string('type', 32);
            $table->unsignedInteger('position')->default(0);
            $table->boolean('is_visible')->default(true);
            $table->timestamp('visible_from')->nullable();
            $table->timestamp('visible_until')->nullable();
            $table->json('title')->nullable();
            $table->json('body')->nullable();
            // What the section needs beyond its text: a link, the categories it
            // shows, and so on.
            $table->json('settings')->nullable();
            $table->timestamps();

            $table->index(['is_visible', 'position']);
        });

        Schema::create('home_placements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ad_id')->constrained()->cascadeOnDelete();
            // Null on an Admin override: the placement does not belong to a
            // package and outlives one.
            $table->foreignId('subscription_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('starts_at');
            $table->timestamp('ends_at');
            $table->unsignedInteger('position')->default(0);
            $table->boolean('is_override')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['starts_at', 'ends_at']);
            $table->index(['subscription_id', 'is_override']);
        });

        Schema::create('pages', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            // page, terms or privacy: only the last two keep versions.
            $table->string('type', 16)->default('page');
            $table->json('title');
            $table->json('body');
            $table->boolean('is_published')->default(false);
            $table->unsignedInteger('current_version')->default(1);
            $table->timestamps();

            $table->index(['type', 'is_published']);
        });

        Schema::create('page_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('page_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('version');
            $table->json('title');
            $table->json('body');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['page_id', 'version']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('page_versions');
        Schema::dropIfExists('pages');
        Schema::dropIfExists('home_placements');
        Schema::dropIfExists('home_sections');
        Schema::dropIfExists('ad_queue_entries');
    }
};
