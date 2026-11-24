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
        Schema::create('offers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('car_id')->constrained()->cascadeOnDelete();
            $table->foreignId('buyer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('offered_car_id')->nullable()->constrained('cars')->nullOnDelete();
            $table->enum('type', ['purchase', 'swap'])->index();
            $table->unsignedBigInteger('amount');
            $table->enum('topup_direction', ['buyer_pays', 'seller_pays'])->nullable();
            $table->text('message')->nullable();
            $table->enum('status', ['pending', 'accepted', 'rejected', 'countered', 'withdrawn'])->default('pending')->index();
            $table->text('counter_message')->nullable();
            $table->unsignedBigInteger('counter_amount')->nullable();
            $table->timestamp('responded_at')->nullable();
            $table->timestamps();

            $table->index(['car_id', 'status']);
            $table->index(['buyer_id', 'status']);
            $table->index(['offered_car_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('offers');
    }
};