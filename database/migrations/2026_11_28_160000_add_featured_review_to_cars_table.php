<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Paid featured requests wait for admin approval: pending → approved (30 days) or rejected (refund). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cars', function (Blueprint $table) {
            $table->string('featured_status', 20)->nullable()->index();
            $table->string('featured_rejection_reason', 500)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('cars', function (Blueprint $table) {
            $table->dropIndex(['featured_status']);
            $table->dropColumn(['featured_status', 'featured_rejection_reason']);
        });
    }
};
