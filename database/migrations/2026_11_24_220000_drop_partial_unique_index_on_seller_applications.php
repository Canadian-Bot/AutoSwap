<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Drop the partial unique index if it exists (SQLite doesn't support DROP INDEX IF EXISTS before 3.38.0)
        if (in_array(DB::getDriverName(), ['sqlite', 'pgsql'], true)) {
            try {
                DB::statement("DROP INDEX IF EXISTS seller_applications_one_pending");
            } catch (\Throwable) {
                // Index might not exist, ignore
            }
        }
    }

    public function down(): void
    {
        // Recreate the partial unique index
        if (in_array(DB::getDriverName(), ['sqlite', 'pgsql'], true)) {
            DB::statement("CREATE UNIQUE INDEX seller_applications_one_pending ON seller_applications (user_id) WHERE status = 'pending'");
        }
    }
};