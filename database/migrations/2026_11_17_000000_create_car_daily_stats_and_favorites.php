<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Dashboard data: per-car daily views/saves (for the charts) and favourites ("Saved cars").
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('car_daily_stats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('car_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->unsignedInteger('views')->default(0);
            $table->unsignedInteger('saves')->default(0);

            $table->unique(['car_id', 'date']);
            $table->index('date');
        });

        Schema::create('favorites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('car_id')->constrained()->cascadeOnDelete();
            // Asking price (kobo) when the car was saved, for "price dropped since you saved it".
            $table->unsignedBigInteger('price_at_save');
            $table->timestamps();

            $table->unique(['user_id', 'car_id']);
            $table->index('car_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('favorites');
        Schema::dropIfExists('car_daily_stats');
    }
};
