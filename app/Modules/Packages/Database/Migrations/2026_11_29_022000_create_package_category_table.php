<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The restricted categories a package unlocks. A category is restricted by
     * the Admin; a package that lists it lets its subscribers post there.
     */
    public function up(): void
    {
        Schema::create('package_category', function (Blueprint $table) {
            $table->foreignId('package_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->primary(['package_id', 'category_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('package_category');
    }
};
