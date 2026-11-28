<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * payments.type was enum('deposit','full'), but featured-listing checkouts store type "featured",
 * so every featured checkout failed with a constraint error. Allowed values are enforced in Payment::TYPES.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->string('type', 20)->change();
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->enum('type', ['deposit', 'full'])->change();
        });
    }
};
