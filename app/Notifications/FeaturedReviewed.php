<?php

namespace App\Notifications;

use App\Models\Car;
use Illuminate\Notifications\Notification;

/** Tells a seller their paid featured request was approved (live for 30 days) or rejected (refund). */
class FeaturedReviewed extends Notification
{
    public function __construct(public Car $car, public bool $approved, public ?string $reason = null) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'kind' => $this->approved ? 'featured_approved' : 'featured_rejected',
            'title' => $this->approved ? 'Featured listing approved' : 'Featured request declined',
            'message' => $this->approved
                ? "Your {$this->car->title} is featured at the top of AutoSwap until {$this->car->featured_until?->format('j M Y')}."
                : "We couldn't feature your {$this->car->title}: {$this->reason} Your payment will be refunded.",
            'car_id' => $this->car->id,
            'url' => route('my.listings', absolute: false),
        ];
    }
}
