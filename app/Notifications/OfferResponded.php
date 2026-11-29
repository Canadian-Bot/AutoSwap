<?php

namespace App\Notifications;

use App\Models\Car;
use App\Models\Offer;
use App\Notifications\Concerns\EmailsInBackground;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/** Sent to the buyer when the seller accepts, rejects or counters their offer. In-app now, email in the background. */
class OfferResponded extends Notification implements ShouldQueue
{
    use EmailsInBackground;

    public function __construct(
        public Offer $offer,
        public Car $car,
        public string $action // accepted, rejected, countered
    ) {}

    public function toArray(object $notifiable): array
    {
        $isSwap = $this->offer->isSwap();
        $carTitle = $this->car->title;

        $messages = [
            'accepted' => $isSwap
                ? "Your swap proposal for {$carTitle} was accepted!"
                : 'Your offer of '.\App\Support\Naira::format($this->offer->amount)." for {$carTitle} was accepted!",
            'rejected' => $isSwap
                ? "Your swap proposal for {$carTitle} was not accepted."
                : 'Your offer of '.\App\Support\Naira::format($this->offer->amount)." for {$carTitle} was not accepted.",
            'countered' => $isSwap
                ? "The seller countered your swap proposal for {$carTitle}."
                : "The seller countered your offer for {$carTitle} with ".\App\Support\Naira::format($this->offer->counter_amount ?? 0).'.',
        ];

        return [
            'kind' => $isSwap ? 'swap_responded' : 'offer_responded',
            'title' => match ($this->action) {
                'accepted' => $isSwap ? 'Swap proposal accepted' : 'Offer accepted',
                'rejected' => $isSwap ? 'Swap proposal declined' : 'Offer declined',
                'countered' => $isSwap ? 'Swap proposal countered' : 'Offer countered',
                default => 'Offer update',
            },
            'message' => $messages[$this->action] ?? 'The seller responded to your offer.',
            'offer_id' => $this->offer->id,
            'car_id' => $this->car->id,
            'action' => $this->action,
            'url' => route('my.offers', absolute: false),
        ];
    }
}
