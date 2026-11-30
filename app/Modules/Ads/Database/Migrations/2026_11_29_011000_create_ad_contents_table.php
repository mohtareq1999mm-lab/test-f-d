<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One row per version of the ad's content. The approved row is what
        // visitors read; an edit is a new pending row, so the live version stays
        // exactly as it was until the Admin approves the new one.
        Schema::create('ad_contents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ad_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('version')->default(1);
            $table->string('status', 20)->default('pending')->index();
            $table->json('title');
            $table->json('description')->nullable();
            $table->string('slug')->nullable();
            // A video may be a link instead of an upload.
            $table->string('video_link', 2048)->nullable();
            $table->text('rejection_reason')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->unique(['ad_id', 'version']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ad_contents');
    }
};
