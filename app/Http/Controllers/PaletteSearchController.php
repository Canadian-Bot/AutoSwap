<?php

namespace App\Http\Controllers;

use App\Models\Car;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Dashboard command palette (Ctrl/⌘ K): the signed-in user's own listings (any status) plus public cars,
 * matched by title. Never returns other people's hidden (draft, pending, rejected) cars.
 */
class PaletteSearchController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $term = trim((string) $request->query('q', ''));

        if (mb_strlen($term) < 2 || mb_strlen($term) > 60) {
            return response()->json(['mine' => [], 'cars' => []]);
        }

        $user = $request->user();
        $words = array_filter(preg_split('/\s+/', mb_strtolower($term)) ?: []);
        $match = function ($q) use ($words) {
            foreach ($words as $word) {
                $q->whereRaw('lower(title) like ?', ['%'.str_replace(['%', '_'], '', $word).'%']);
            }
        };

        $mine = $user->cars()->where($match)->latest('updated_at')->limit(5)->get(['id', 'slug', 'title', 'status', 'user_id']);

        $cars = Car::query()->publiclyVisible()->where('user_id', '!=', $user->id)->where($match)
            ->orderByDesc('featured')->latest()->limit(6)->get(['id', 'slug', 'title', 'price', 'city', 'status']);

        return response()->json([
            'mine' => $mine->map(fn (Car $c) => [
                'title' => $c->title,
                'hint' => 'Your listing · '.$c->status->label(),
                'url' => $user->can('update', $c) ? route('sell.edit', $c, absolute: false) : route('cars.show', $c, absolute: false),
            ])->values(),
            'cars' => $cars->map(fn (Car $c) => [
                'title' => $c->title,
                'hint' => $c->formattedPrice().' · '.$c->city,
                'url' => route('cars.show', $c, absolute: false),
            ])->values(),
        ]);
    }
}
