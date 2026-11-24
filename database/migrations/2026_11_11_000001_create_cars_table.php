<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cars', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('slug')->unique();
            $table->string('title');
            $table->string('make')->index();
            $table->string('model')->index();
            $table->unsignedSmallInteger('year')->index();
            $table->unsignedBigInteger('price')->index()->comment('Kobo');
            $table->unsignedBigInteger('previous_price')->nullable()->comment('Kobo, set when the price was reduced');
            $table->unsignedInteger('mileage_km')->default(0)->index();
            $table->string('condition')->index();
            $table->string('transmission')->index();
            $table->string('fuel_type')->index();
            $table->string('body_type')->index();
            $table->string('color')->nullable();
            $table->string('state')->index();
            $table->string('city');
            $table->string('vin')->nullable();
            $table->text('description')->nullable();
            $table->boolean('open_to_swap')->default(false)->index();
            $table->text('swap_preferences')->nullable();
            $table->boolean('featured')->default(false)->index();
            $table->string('status')->default('active')->index();
            $table->unsignedInteger('views')->default(0);
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });

        Schema::create('car_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('car_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->unsignedTinyInteger('position')->default(0);
            $table->timestamps();

            $table->index(['car_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('car_images');
        Schema::dropIfExists('cars');
    }
};
