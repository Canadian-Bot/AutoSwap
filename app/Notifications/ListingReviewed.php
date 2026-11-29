<?php

namespace App\Notifications;

use App\Models\Car;
use App\Notifications\Concerns\EmailsInBackground;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/** "Listing approved" / "Listing rejected: reason". In-app immediately, email in the background. */
class ListingReviewed extends Notification implements ShouldQueue
{
    use EmailsInBackground;

    public function __construct(public Car $car, public bool $approved, public ?string $reason = null) {}

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'kind' => $this->approved ? 'listing_approved' : 'listing_rejected',
            'title' => $this->approved ? 'Listing approved' : 'Listing rejected',
            'message' => $this->approved
                ? "Your {$this->car->title} is now live on AutoSwap."
                : "Your {$this->car->title} was not approved: {$this->reason}",
            'car_id' => $this->car->id,
            'url' => $this->approved
                ? route('cars.show', $this->car, absolute: false)
                : route('sell.edit', $this->car, absolute: false),
        ];
    }
}
