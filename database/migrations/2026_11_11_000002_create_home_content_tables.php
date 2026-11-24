<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('testimonials', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('city');
            $table->string('role'); // buyer | seller | swapper
            $table->text('quote');
            $table->unsignedTinyInteger('rating')->default(5);
            $table->boolean('published')->default(true);
            $table->timestamps();
        });

        Schema::create('car_alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('email')->index();
            $table->string('make')->nullable();
            $table->string('model')->nullable();
            $table->unsignedBigInteger('max_price')->nullable()->comment('Kobo');
            $table->string('state')->nullable();
            $table->timestamp('last_notified_at')->nullable();
            $table->timestamps();
        });

        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('excerpt', 500);
            $table->longText('body');
            $table->string('cover')->nullable();
            $table->timestamp('published_at')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('posts');
        Schema::dropIfExists('car_alerts');
        Schema::dropIfExists('testimonials');
    }
};
