<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Media limits belong to the ad's slot inside the package, not to the category
 * (Product Owner decision, Nov 29): the same category allows more files when
 * the seller buys a bigger slot. The two columns go; `allows_link` stays,
 * because whether a video may be a link is a property of the category form.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('category_fields', function (Blueprint $table) {
            $table->dropColumn(['max_files', 'max_size_kb']);
        });
    }

    public function down(): void
    {
        Schema::table('category_fields', function (Blueprint $table) {
            $table->unsignedInteger('max_files')->nullable();
            $table->unsignedInteger('max_size_kb')->nullable();
        });
    }
};
