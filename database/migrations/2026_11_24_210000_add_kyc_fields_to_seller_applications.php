<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('seller_applications', function (Blueprint $table) {
            // KYC document fields (stored as file paths)
            $table->string('id_card_path')->nullable()->after('about');
            $table->string('selfie_path')->nullable()->after('id_card_path');
            $table->string('proof_of_address_path')->nullable()->after('selfie_path');

            // KYC status separate from application status
            $table->string('kyc_status', 20)->default('pending')->after('status');
            // pending | verified | rejected | resubmit

            $table->text('kyc_admin_note')->nullable()->after('kyc_status');
            $table->foreignId('kyc_reviewed_by')->nullable()->after('kyc_admin_note')->constrained('users')->nullOnDelete();
            $table->timestamp('kyc_reviewed_at')->nullable()->after('kyc_reviewed_by');
        });
    }

    public function down(): void
    {
        // SQLite doesn't support dropping columns directly; use a workaround
        if (DB::getDriverName() === 'sqlite') {
            // For SQLite, recreate the table without the columns
            DB::statement('PRAGMA foreign_keys = OFF');
            Schema::table('seller_applications', function (Blueprint $table) {
                $table->dropConstrainedForeignId('kyc_reviewed_by');
            });

            // Get existing columns to keep
            $columns = DB::select("PRAGMA table_info(seller_applications)");
            $keepColumns = array_filter($columns, fn ($c) => !in_array($c->name, [
                'id_card_path', 'selfie_path', 'proof_of_address_path',
                'kyc_status', 'kyc_admin_note', 'kyc_reviewed_by', 'kyc_reviewed_at'
            ], true));

            $createSql = 'CREATE TABLE seller_applications_new (';
            foreach ($keepColumns as $col) {
                $createSql .= $col->name . ' ' . $col->type;
                if ($col->notnull) $createSql .= ' NOT NULL';
                if ($col->dflt_value !== null) $createSql .= ' DEFAULT ' . $col->dflt_value;
                if ($col->pk) $createSql .= ' PRIMARY KEY';
                $createSql .= ', ';
            }
            $createSql = rtrim($createSql, ', ') . ')';

            DB::statement($createSql);
            $cols = implode(', ', array_map(fn ($c) => $c->name, $keepColumns));
            DB::statement("INSERT INTO seller_applications_new ($cols) SELECT $cols FROM seller_applications");
            DB::statement('DROP TABLE seller_applications');
            DB::statement('ALTER TABLE seller_applications_new RENAME TO seller_applications');
            DB::statement('PRAGMA foreign_keys = ON');
        } else {
            Schema::table('seller_applications', function (Blueprint $table) {
                $table->dropConstrainedForeignId('kyc_reviewed_by');
                $table->dropColumn([
                    'id_card_path',
                    'selfie_path',
                    'proof_of_address_path',
                    'kyc_status',
                    'kyc_admin_note',
                    'kyc_reviewed_by',
                    'kyc_reviewed_at',
                ]);
            });
        }
    }
};