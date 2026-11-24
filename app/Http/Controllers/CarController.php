<?php

namespace App\Http\Controllers;

use App\Enums\CarStatus;
use App\Models\Car;
use App\Services\CarStats;
use App\Services\CarValuation;
use App\Services\FavoriteService;
use App\Support\RecentlyViewed;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Car detail page. The browse page is the Livewire component App\Livewire\CarBrowse.
 */
class CarController extends Controller
{
    public function show(Car $car, CarValuation $valuation, CarStats $stats, FavoriteService $favorites): View
    {
        $user = auth()->user();
        $isOwner = $user && $car->user_id === $user->id;

        // Active, reserved and sold cars are public (sold shows a banner). Pending, rejected and draft
        // listings only load for the owner and admins (CarPolicy::view); everyone else gets a 404.
        abort_unless(Gate::forUser($user)->allows('view', $car), 404);

        if (! $car->isHidden()) {
            // Owners and admins (who open cars to moderate them) don't count as views.
            if (! $isOwner && ! $user?->is_admin) {
                $car->increment('views');
                $stats->recordView($car);
            }
            RecentlyViewed::push($car);
        }

        $car->load(['images', 'seller' => fn ($q) => $q->withCount([
            'cars as active_listings_count' => fn ($c) => $c->publiclyVisible(),
        ])]);

        $card = ['coverImage', 'seller'];

        $similar = Car::query()->publiclyVisible()->with($card)
            ->whereKeyNot($car->id)
            ->where('user_id', '!=', $car->user_id)
            ->where(fn ($q) => $q->where('make', $car->make)->orWhere('body_type', $car->body_type))
            ->orderByRaw('abs(price - ?)', [$car->price])
            ->limit(4)->get();

        $moreFromSeller = Car::query()->publiclyVisible()->with($card)
            ->where('user_id', $car->user_id)->whereKeyNot($car->id)
            ->latest()->limit(4)->get();

        $depositPercent = max(1, min(100, (int) config('paystack.deposit_percent', 10)));

        return view('cars.show', [
            'car' => $car,
            'isOwner' => $isOwner,
            'isSaved' => $user && ! $isOwner && $favorites->isSaved($user, $car),
            'similar' => $similar,
            'moreFromSeller' => $moreFromSeller,
            'depositPercent' => $depositPercent,
            'depositAmount' => intdiv($car->price * $depositPercent, 100),
            'swapOptions' => $user && ! $isOwner && $car->open_to_swap ? $this->swapOptions($valuation) : collect(),
            'paymentsConfigured' => filled(config('paystack.secret_key')) && filled(config('paystack.public_key')),
        ]);
    }

    /**
     * The signed-in user's own active listings, with an estimated value for the swap summary
     * (valuation median when there is enough data, otherwise their asking price).
     *
     * @return Collection<int, array{id:int, title:string, price:int, value:int, estimated:bool, cover:?string}>
     */
    private function swapOptions(CarValuation $valuation): Collection
    {
        return auth()->user()->cars()
            ->where('status', CarStatus::Active)
            ->with('coverImage')
            ->latest()
            ->get()
            ->map(function (Car $mine) use ($valuation) {
                $estimate = $valuation->estimate($mine->make, $mine->model, $mine->year, $mine->condition);

                return [
                    'id' => $mine->id,
                    'title' => $mine->title,
                    'price' => $mine->price,
                    'value' => $estimate?->median ?? $mine->price,
                    'estimated' => $estimate !== null,
                    'cover' => $mine->coverThumbUrl(),
                ];
            });
    }
}
