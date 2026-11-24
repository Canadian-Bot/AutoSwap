<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Photo credits for the demo Unsplash photos (car photos, hero slides and guide covers),
 * plus a small thumbnail and alt text for car photos.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('car_images', function (Blueprint $table) {
            $table->string('thumb_path')->nullable()->after('path');
            $table->string('alt')->nullable()->after('thumb_path');
            $table->string('credit_name')->nullable();
            $table->string('credit_url')->nullable()->comment('Photographer profile');
            $table->string('source_url')->nullable()->comment('Original photo page');
        });

        Schema::table('hero_slides', function (Blueprint $table) {
            $table->string('credit_name')->nullable();
            $table->string('credit_url')->nullable()->comment('Photographer profile');
            $table->string('source_url')->nullable()->comment('Original photo page');
        });

        // posts already has a `cover` column (path on the public disk).
        Schema::table('posts', function (Blueprint $table) {
            $table->string('cover_credit_name')->nullable()->after('cover');
            $table->string('cover_credit_url')->nullable()->after('cover_credit_name');
            $table->string('cover_source_url')->nullable()->after('cover_credit_url');
        });
    }

    public function down(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->dropColumn(['cover_credit_name', 'cover_credit_url', 'cover_source_url']);
        });

        Schema::table('hero_slides', function (Blueprint $table) {
            $table->dropColumn(['credit_name', 'credit_url', 'source_url']);
        });

        Schema::table('car_images', function (Blueprint $table) {
            $table->dropColumn(['thumb_path', 'alt', 'credit_name', 'credit_url', 'source_url']);
        });
    }
};
