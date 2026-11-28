<?php

namespace App\Http\Controllers;

use App\Models\Car;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Reveals a seller's/dealer's phone number when a buyer taps "Show phone number".
 * The number isn't printed in the page HTML, so it can't be scraped from listings in bulk (route is throttled).
 */
class SellerPhoneController extends Controller
{
    public function __invoke(Request $request, Car $car): JsonResponse
    {
        $user = $request->user();
        $canSeeHidden = $user && ($user->id === $car->user_id || $user->isAdmin());
        abort_if($car->status->isHidden() && ! $canSeeHidden, 404);

        $seller = $car->seller;
        abort_if(! $seller || $seller->isSuspended(), 404);

        $phone = $seller->phone ?: $seller->whatsapp;
        abort_unless($phone, 404);

        return response()->json([
            'phone' => $phone,
            'tel' => 'tel:'.preg_replace('/[^0-9+]/', '', $phone),
        ])->header('Cache-Control', 'private, no-store')->header('X-Robots-Tag', 'noindex');
    }
}
