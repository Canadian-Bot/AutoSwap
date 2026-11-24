<?php

namespace App\Http\Controllers;

use App\Enums\CarCondition;
use App\Enums\CarStatus;
use App\Enums\HeroPage;
use App\Models\Car;
use App\Models\HeroSlide;
use App\Models\Post;
use App\Models\Testimonial;
use App\Models\User;
use App\Support\RecentlyViewed;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class HomeController extends Controller
{
    /** Body types shown as tiles on the home page, in display order. */
    public const BODY_TILES = ['SUV', 'Sedan', 'Pickup', 'Bus', 'Hatchback', 'Coupe'];

    /** Budget buckets in naira: [label, min, max]. */
    public const BUDGETS = [
        ['Under ₦5M', null, 5_000_000],
        ['₦5M – ₦10M', 5_000_000, 10_000_000],
        ['₦10M – ₦20M', 10_000_000, 20_000_000],
        ['₦20M+', 20_000_000, null],
    ];

    public function __invoke(): View
    {
        $visible = fn () => Car::query()->publiclyVisible();
        $withCard = ['coverImage', 'seller'];

        $featured = $visible()->featured()->with($withCard)->latest()->limit(6)->get();
        $latest = $visible()->with($withCard)->latest()->limit(8)->get();

        $byCondition = collect(CarCondition::cases())->mapWithKeys(fn (CarCondition $c) => [
            $c->value => $visible()->where('condition', $c->value)->with($withCard)->latest()->limit(4)->get(),
        ]);

        $priceDrops = $visible()->priceDropped()->with($withCard)
            ->orderByRaw('(previous_price - price) * 1.0 / previous_price desc')->limit(4)->get();

        $swapCars = $visible()->where('status', CarStatus::Active)->where('open_to_swap', true)
            ->with($withCard)->latest()->limit(8)->get();

        $makes = $visible()->select('make', DB::raw('count(*) as total'))
            ->groupBy('make')->orderByDesc('total')->orderBy('make')->limit(10)->get();

        $bodyCounts = $visible()->select('body_type', DB::raw('count(*) as total'))
            ->groupBy('body_type')->pluck('total', 'body_type');

        $budgets = collect(self::BUDGETS)->map(function (array $b) use ($visible) {
            [$label, $min, $max] = $b;

            return [
                'label' => $label,
                'min' => $min,
                'max' => $max,
                'count' => $visible()
                    ->when($min, fn ($q) => $q->where('price', '>=', $min * 100))
                    // Same bounds as the /cars filter the tile links to (min and max inclusive).
                    ->when($max, fn ($q) => $q->where('price', '<=', $max * 100))
                    ->count(),
            ];
        });

        $states = $visible()->select('state', DB::raw('count(*) as total'))
            ->groupBy('state')->orderByDesc('total')->orderBy('state')->limit(8)->get();

        $dealers = User::query()->verifiedSellers()
            ->withCount(['cars as listings_count' => fn ($q) => $q->publiclyVisible()])
            ->get()
            ->filter(fn (User $u) => $u->listings_count > 0)
            ->sortByDesc('listings_count')
            ->take(6)
            ->values();

        $stats = [
            'cars' => $visible()->count(),
            'swap' => $visible()->where('open_to_swap', true)->count(),
            'states' => $visible()->distinct()->count('state'),
            'sellers' => $visible()->distinct()->count('user_id'),
        ];

        return view('home', [
            'heroSlides' => HeroSlide::showing(HeroPage::Home),
            'featured' => $featured,
            'latest' => $latest,
            'byCondition' => $byCondition,
            'priceDrops' => $priceDrops,
            'swapCars' => $swapCars,
            'makes' => $makes,
            'bodyTiles' => collect(self::BODY_TILES)->map(fn ($t) => ['type' => $t, 'count' => (int) ($bodyCounts[$t] ?? 0)]),
            'budgets' => $budgets,
            'states' => $states,
            'dealers' => $dealers,
            'stats' => $stats,
            'testimonials' => Testimonial::published()->latest('id')->limit(6)->get(),
            'posts' => Post::published()->latest('published_at')->limit(3)->get(),
            'recentlyViewed' => RecentlyViewed::cars(),
            'stateOptions' => config('autoswap.states'),
            'makeOptions' => $visible()->distinct()->orderBy('make')->pluck('make'),
        ]);
    }
}
