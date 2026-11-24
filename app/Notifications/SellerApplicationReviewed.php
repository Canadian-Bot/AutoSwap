<?php

namespace App\Notifications;

use App\Models\SellerApplication;
use Illuminate\Notifications\Notification;

/** "Seller application approved/rejected". Database channel only (no mail is configured). */
class SellerApplicationReviewed extends Notification
{
    public function __construct(public SellerApplication $application) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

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
