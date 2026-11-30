<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * What search and ordering need on the ad itself: its price, whether the Admin
 * pinned it, where it stands in the paid queue, its reviews, and the text the
 * keyword search matches against.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ads', function (Blueprint $table) {
            // The price field of the approved content, copied here so sorting
            // and range filters are one query.
            $table->decimal('price', 12, 2)->nullable()->index();
            // Admin-pinned ads come first on a category page.
            $table->boolean('is_pinned')->default(false)->index();
            // Where the paid queue put the ad (Epic 8); lower comes first, and
            // null means the ad is not in the queue.
            $table->unsignedInteger('queue_rank')->nullable();
            // Kept on the ad for sorting and for the search engine (Epic 9
            // writes them when a review is left).
            $table->unsignedInteger('reviews_count')->default(0);
            $table->unsignedInteger('good_reviews_count')->default(0);
            $table->decimal('rating_avg', 3, 2)->default(0);
        });

        Schema::table('ad_contents', function (Blueprint $table) {
            // The normalized title, description and field values, written when
            // the version is created: what a keyword search matches and what
            // the relevance order reads.
            $table->longText('search_text')->nullable();
            // The normalized title on its own: a word in the title is a better
            // match than the same word buried in the description.
            $table->longText('title_text')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('ads', function (Blueprint $table) {
            $table->dropColumn(['price', 'is_pinned', 'queue_rank', 'reviews_count', 'good_reviews_count', 'rating_avg']);
        });

        Schema::table('ad_contents', function (Blueprint $table) {
            $table->dropColumn(['search_text', 'title_text']);
        });
    }
};
