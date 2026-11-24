<?php

namespace App\Livewire\My;

use App\Models\Offer;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
#[Title('My Offers')]
class Offers extends Component
{
    use WithPagination;

    public string $filter = 'all';

    public function mount(): void
    {
        $this->filter = request()->query('filter', 'all');
    }

    public function withdraw(int $offerId): void
    {
        $offer = Offer::where('buyer_id', Auth::id())->findOrFail($offerId);

        abort_unless($offer->canBeWithdrawn(), 403, 'This offer cannot be withdrawn.');

        $offer->update([
            'status' => 'withdrawn',
            'responded_at' => now(),
        ]);

        $this->dispatch('notify', message: 'Offer withdrawn.', type: 'success');
    }

    public function acceptCounter(int $offerId): void
    {
        $offer = Offer::where('buyer_id', Auth::id())->findOrFail($offerId);

        abort_unless($offer->isCountered(), 403, 'This offer has not been countered.');

        $offer->update([
            'status' => 'accepted',
            'responded_at' => now(),
        ]);

        // If it's a swap, both cars become reserved
        if ($offer->isSwap()) {
            $offer->car->update(['status' => \App\Enums\CarStatus::Reserved]);
            if ($offer->offeredCar) {
                $offer->offeredCar->update(['status' => \App\Enums\CarStatus::Reserved]);
            }
        } else {
            $offer->car->update(['status' => \App\Enums\CarStatus::Reserved]);
        }

        $this->dispatch('notify', message: 'Counter offer accepted!', type: 'success');
    }

    public function rejectCounter(int $offerId): void
    {
        $offer = Offer::where('buyer_id', Auth::id())->findOrFail($offerId);

        abort_unless($offer->isCountered(), 403, 'This offer has not been countered.');

        $offer->update([
            'status' => 'rejected',
            'responded_at' => now(),
        ]);

        $this->dispatch('notify', message: 'Counter offer rejected.', type: 'success');
    }

    public function render()
    {
        $query = Offer::query()
            ->where('buyer_id', Auth::id())
            ->with([
                'car.seller',
                'car.coverPhoto',
                'offeredCar.coverPhoto',
            ])
            ->latest();

        if ($this->filter !== 'all') {
            $query->where('status', $this->filter);
        }

        $offers = $query->paginate(10);

        // Transform offers for the view
        $offers->getCollection()->transform(function ($offer) {
            $offer->car_title = $offer->car->title;
            $offer->car_url = route('cars.show', $offer->car);
            $offer->seller_name = $offer->car->seller->name;
            $offer->created_at_human = $offer->created_at->diffForHumans();
            $offer->amount_formatted = \App\Support\Naira::format($offer->amount);
            $offer->responded_at_human = $offer->responded_at?->diffForHumans();

            if ($offer->isSwap()) {
                $offer->offered_car_title = $offer->offeredCar?->title ?? 'Removed';
                $offer->offered_car_url = $offer->offeredCar ? route('cars.show', $offer->offeredCar) : '#';
                $offer->offered_car_value = $offer->offeredCar
                    ? \App\Support\Naira::format($offer->offeredCar->price)
                    : 'Unknown';
                $offer->topup_amount = $offer->amount; // amount is the top-up in kobo for swaps
                $offer->topup_amount_label = \App\Support\Naira::format($offer->amount);
                $offer->topup_direction_label = $offer->getTopupDirectionLabel();
            }

            if ($offer->isCountered()) {
                $offer->counter_amount_formatted = \App\Support\Naira::format($offer->counter_amount ?? 0);
            }

            return $offer;
        });

        return view('livewire.my.offers', [
            'offers' => $offers,
        ]);
    }
}