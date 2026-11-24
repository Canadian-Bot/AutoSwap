<?php

namespace App\Notifications;

use App\Models\Car;
use App\Models\Offer;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/** Sent to buyer when seller responds to their offer (accept/reject/counter). Database channel. */
class OfferResponded extends Notification
{
    use Queueable;

    public function __construct(
        public Offer $offer,
        public Car $car,
        public string $action // accepted, rejected, countered
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $isSwap = $this->offer->isSwap();
        $carTitle = $this->car->title;

        $messages = [
            'accepted' => $isSwap
                ? "Your swap proposal for {$carTitle} was accepted!"
                : "Your offer of " . \App\Support\Naira::format($this->offer->amount) . " for {$carTitle} was accepted!",
            'rejected' => $isSwap
                ? "Your swap proposal for {$carTitle} was not accepted."
                : "Your offer of " . \App\Support\Naira::format($this->offer->amount) . " for {$carTitle} was not accepted.",
            'countered' => $isSwap
                ? "The seller countered your swap proposal for {$carTitle}."
                : "The seller countered your offer for {$carTitle} with " . \App\Support\Naira::format($this->offer->counter_amount ?? 0) . ".",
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