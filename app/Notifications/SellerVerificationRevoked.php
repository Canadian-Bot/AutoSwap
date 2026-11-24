<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/** An admin removed the user's verified-seller status; their live and pending listings were taken down. */
class SellerVerificationRevoked extends Notification
{
    public function __construct(public int $listingsTakenDown) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        $listings = $this->listingsTakenDown === 1 ? '1 listing was' : "{$this->listingsTakenDown} listings were";

        return [
            'kind' => 'seller_revoked',
            'title' => 'Seller verification revoked',
            'message' => "Your seller verification was revoked and {$listings} taken down. Contact support.",
            'url' => route('my.listings', absolute: false),
        ];
    }
}
