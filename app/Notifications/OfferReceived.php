<?php

namespace App\Notifications;

use App\Models\Car;
use App\Models\Offer;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/** Sent to seller when a new offer (purchase or swap) is received. Database channel. */
class OfferReceived extends Notification
{
    use Queueable;

    public function __construct(
        public Offer $offer,
        public Car $car
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $isSwap = $this->offer->isSwap();
        $carTitle = $this->car->title;
        $buyerName = $this->offer->buyer->name;

        return [
            'kind' => $isSwap ? 'swap_received' : 'offer_received',
            'title' => $isSwap ? 'Swap proposal received' : 'New offer received',
            'message' => $isSwap
                ? "{$buyerName} proposed a swap for your {$carTitle}."
                : "{$buyerName} made an offer of " . \App\Support\Naira::format($this->offer->amount) . " for your {$carTitle}.",
            'offer_id' => $this->offer->id,
            'car_id' => $this->car->id,
            'url' => route('my.offers', absolute: false),
        ];
    }
}