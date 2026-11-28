<?php

namespace App\Http\Controllers;

use App\Models\SellerApplication;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * Streams a seller's identity document to an admin. The route is behind the `admin` middleware;
 * files sit on the private disk, so there is no public URL to share or guess.
 */
class KycDocumentController extends Controller
{
    public function __invoke(SellerApplication $application, string $document): Response
    {
        abort_unless(in_array($document, SellerApplication::KYC_DOCUMENTS, true), 404);

        $path = $application->{$document.'_path'};
        $disk = Storage::disk(SellerApplication::KYC_DISK);
        abort_unless($path && $disk->exists($path), 404);

        return $disk->response($path, basename($path), [
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; img-src 'self'; style-src 'unsafe-inline'",
            'X-Robots-Tag' => 'noindex, nofollow',
        ], 'inline');
    }
}
