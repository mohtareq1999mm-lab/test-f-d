<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Each ad inside a package is a slot with its own media limits, so a
     * package can sell three ads where one allows fifteen images and the
     * others allow five.
     */
    public function up(): void
    {
        Schema::create('package_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('package_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('position');
            $table->unsignedInteger('max_images')->default(10);
            $table->unsignedInteger('max_image_kb')->default(5120);
            $table->unsignedInteger('max_video_files')->default(1);
            $table->unsignedInteger('max_video_kb')->default(51200);
            $table->timestamps();

            $table->unique(['package_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('package_slots');
    }
};
