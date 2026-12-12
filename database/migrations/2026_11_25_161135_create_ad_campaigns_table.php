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
        Schema::create('ad_campaigns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('target_url')->nullable(); // Where clicking the ad goes
            $table->enum('placement', ['home_hero', 'home_sidebar', 'browse_top', 'browse_sidebar', 'search_results', 'car_detail'])->default('browse_top');
            $table->enum('status', ['draft', 'pending', 'active', 'paused', 'completed', 'rejected'])->default('draft');
            $table->decimal('budget', 12, 2)->default(0); // Total budget in naira
            $table->decimal('daily_budget', 12, 2)->default(0); // Daily spend cap in naira
            $table->decimal('spent', 12, 2)->default(0); // Amount spent so far
            $table->integer('impressions')->default(0);
            $table->integer('clicks')->default(0);
            $table->date('starts_at')->nullable();
            $table->date('ends_at')->nullable();
            $table->json('targeting')->nullable(); // Make, model, city, state, price range, etc.
            $table->string('image_path')->nullable(); // Ad creative image
            $table->string('paystack_reference')->nullable(); // Payment reference
            $table->timestamp('paid_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['status', 'starts_at', 'ends_at']);
            $table->index('placement');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ad_campaigns');
    }
};