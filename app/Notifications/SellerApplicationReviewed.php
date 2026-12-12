<?php

namespace App\Notifications;

use App\Models\SellerApplication;
use App\Notifications\Concerns\EmailsInBackground;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/** "Seller application approved/rejected". In-app immediately, email in the background. */
class SellerApplicationReviewed extends Notification implements ShouldQueue
{
    use EmailsInBackground;

    public function __construct(public SellerApplication $application) {}

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        $approved = $this->application->status === SellerApplication::APPROVED;

        return [
            'kind' => $approved ? 'seller_approved' : 'seller_rejected',
            'title' => $approved ? 'Seller application approved' : 'Seller application not approved',
            'message' => $approved
                ? 'You are now a verified seller. You can list your car.'
                : 'Your seller application was not approved: '.$this->application->admin_note,
            'url' => route('sell.start', absolute: false),
        ];
    }
}
