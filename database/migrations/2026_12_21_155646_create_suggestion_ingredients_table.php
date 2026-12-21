<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('suggestion_ingredients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('suggestion_id')->constrained('recipe_suggestions')->cascadeOnDelete();
            $table->foreignId('ingredient_id')->constrained()->restrictOnDelete();
            $table->string('quantity', 100);
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();

            $table->index('suggestion_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('suggestion_ingredients');
    }
};
