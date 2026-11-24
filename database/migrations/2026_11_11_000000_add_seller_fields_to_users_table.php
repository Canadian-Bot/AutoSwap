<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 32)->nullable()->after('email');
            $table->string('whatsapp', 32)->nullable()->after('phone');
            $table->timestamp('verified_at')->nullable()->index()->after('whatsapp')
                ->comment('Seller identity/dealer verification (not email verification)');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['verified_at']);
            $table->dropColumn(['phone', 'whatsapp', 'verified_at']);
        });
    }
};
