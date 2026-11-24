<?php

namespace App\Http\Controllers;

use App\Models\Car;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Make + model suggestions for the hero search box. */
class SuggestController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $term = trim((string) $request->query('q', ''));

        if (mb_strlen($term) < 2 || mb_strlen($term) > 60) {
            return response()->json(['data' => []]);
        }

        // Every word must match the make or the model, so "toyota cam" finds Toyota Camry.
        $words = preg_split('/\s+/', mb_strtolower($term)) ?: [];

        $rows = Car::query()->publiclyVisible()
            ->select('make', 'model', DB::raw('count(*) as total'))
            ->where(function ($q) use ($words) {
                foreach ($words as $word) {
                    $like = '%'.str_replace(['%', '_'], '', $word).'%';
                    $q->where(fn ($w) => $w->whereRaw('lower(make) like ?', [$like])->orWhereRaw('lower(model) like ?', [$like]));
                }
            })
            ->groupBy('make', 'model')
            ->orderByDesc('total')->orderBy('make')->orderBy('model')
            ->limit(8)
            ->get();

        return response()->json([
            'data' => $rows->map(fn ($r) => [
                'make' => $r->make,
                'model' => $r->model,
                'label' => "{$r->make} {$r->model}",
                'count' => (int) $r->total,
                'url' => route('cars.index', ['make' => $r->make, 'model' => $r->model]),
            ])->values(),
        ]);
    }
}
