<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('category_fields', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->foreignId('field_type_id')->constrained()->restrictOnDelete();
            $table->string('key', 60);
            $table->json('label');
            $table->json('placeholder')->nullable();
            $table->boolean('is_required')->default(false);
            $table->boolean('is_filterable')->default(false);
            $table->unsignedInteger('position')->default(0);
            // A removed field is hidden, never deleted: the values already saved
            // on ads stay where they are.
            $table->boolean('is_hidden')->default(false);
            $table->timestamp('hidden_at')->nullable();
            $table->unsignedInteger('max_files')->nullable();
            $table->unsignedInteger('max_size_kb')->nullable();
            $table->boolean('allows_link')->default(false);
            $table->timestamps();

            $table->unique(['category_id', 'key']);
            $table->index(['category_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('category_fields');
    }
};
