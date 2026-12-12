<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * KYC documents used to be stored on the public disk (anyone with the URL could open them).
 * Move any existing files to the private disk. Paths stay the same, so no column changes. Idempotent.
 */
return new class extends Migration
{
    public function up(): void
    {
        $public = Storage::disk('public');
        $private = Storage::disk('local');

        DB::table('seller_applications')
            ->select(['id_card_path', 'selfie_path', 'proof_of_address_path'])
            ->get()
            ->flatMap(fn ($row) => [$row->id_card_path, $row->selfie_path, $row->proof_of_address_path])
            ->filter()
            ->each(function (string $path) use ($public, $private) {
                if ($public->exists($path)) {
                    if (! $private->exists($path)) {
                        $private->put($path, $public->get($path));
                    }
                    $public->delete($path);
                }
            });

        // Anything left in the old public folder (orphaned uploads) is removed too.
        $public->deleteDirectory('seller-kyc');
    }

    public function down(): void
    {
        // Intentionally not reversed: identity documents must not become public again.
    }
};
