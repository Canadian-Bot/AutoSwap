<?php

namespace App\Http\Controllers;

use App\Models\Car;
use App\Services\FavoriteService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** POST /cars/{car}/favorite: save, unsave or toggle a car (the car page's Save button). */
class FavoriteController extends Controller
{
    public function __invoke(Request $request, Car $car, FavoriteService $favorites): JsonResponse
    {
        $data = $request->validate(['saved' => ['sometimes', 'boolean']]);

        $saved = $favorites->set($request->user(), $car, array_key_exists('saved', $data) ? (bool) $data['saved'] : null);

        return response()->json([
            'saved' => $saved,
            'count' => $favorites->count($request->user()),
        ]);
    }
}
