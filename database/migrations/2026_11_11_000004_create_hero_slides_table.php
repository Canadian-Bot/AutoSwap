<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hero_slides', function (Blueprint $table) {
            $table->id();
            $table->string('page', 32)->comment('App\Enums\HeroPage value');
            $table->string('image_path')->comment('Path on the public disk');
            $table->string('heading')->nullable();
            $table->string('subheading', 500)->nullable();
            $table->string('button_label', 60)->nullable();
            $table->string('button_url')->nullable();
            $table->unsignedTinyInteger('overlay')->default(40)->comment('Overlay darkness, 0-80 (%)');
            $table->unsignedInteger('position')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['page', 'is_active', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hero_slides');
    }
};
