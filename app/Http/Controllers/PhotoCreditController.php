<?php

namespace App\Http\Controllers;

use App\Models\Car;
use App\Models\CarImage;
use App\Support\DemoPhotos;
use Illuminate\View\View;

/** Credits for the Unsplash demo photos the site currently shows. */
class PhotoCreditController extends Controller
{
    public function __invoke(): View
    {
        // Car photos are grouped by listing (each listing has a set of 3–4 photos of the same car).
        $carListings = Car::query()
            ->whereIn('status', \App\Enums\CarStatus::publicDetail()) // never link to pending, rejected or draft listings
            ->whereHas('images', fn ($q) => $q->where('path', 'like', DemoPhotos::DIR.'/%')->whereNotNull('credit_name'))
            ->with(['images' => fn ($q) => $q->where('path', 'like', DemoPhotos::DIR.'/%')->whereNotNull('credit_name')])
            ->orderBy('make')->orderBy('model')->orderByDesc('year')
            ->get(['id', 'slug', 'title', 'make', 'model', 'year', 'status'])
            ->map(fn (Car $car) => [
                'car' => $car,
                'photos' => $car->images->map(fn (CarImage $image) => [
                    'file' => DemoPhotos::key($image->path),
                    'alt' => $image->alt ?: (DemoPhotos::find($image->path)['alt'] ?? $car->title),
                    'photographer_name' => $image->credit_name,
                    'photographer_profile' => $image->credit_url,
                    'unsplash_page' => $image->source_url,
                ])->values(),
            ]);

        return view('photo-credits', [
            'groups' => DemoPhotos::used(),
            'labels' => DemoPhotos::CATEGORY_LABELS,
            'carListings' => $carListings,
        ]);
    }
}
