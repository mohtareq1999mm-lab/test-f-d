<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('category_field_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_field_id')->constrained()->cascadeOnDelete();
            $table->string('value', 80);
            $table->json('name');
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();

            $table->unique(['category_field_id', 'value']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('category_field_options');
    }
};
