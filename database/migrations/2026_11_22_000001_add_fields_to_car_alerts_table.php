<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('car_alerts', function (Blueprint $table) {
            $table->unsignedBigInteger('min_price')->nullable()->after('model')->comment('Kobo');
            $table->unsignedSmallInteger('year_from')->nullable()->after('max_price');
            $table->unsignedSmallInteger('year_to')->nullable()->after('year_from');
            $table->boolean('active')->default(true)->after('state');
        });
    }

    public function down(): void
    {
        Schema::table('car_alerts', function (Blueprint $table) {
            $table->dropColumn(['min_price', 'year_from', 'year_to', 'active']);
        });
    }
};