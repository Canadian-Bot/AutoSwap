<?php

namespace App\Policies;

use App\Models\Offer;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class OfferPolicy
{
    public function view(User $user, Offer $offer): bool
    {
        // Seller (car owner) can view
        // Buyer can view
        // Admin can view
        return $user->id === $offer->buyer_id
            || $user->id === $offer->car->user_id
            || $user->isAdmin();
    }

    public function create(User $user, Offer $offer): bool
    {
        // Only the buyer can create an offer on a car
        // (This is checked in the controller)
        return true;
    }

    public function update(User $user, Offer $offer): bool
    {
        // Only the seller can respond (accept/reject/counter)
        return $user->id === $offer->car->user_id;
    }

    public function acceptCounter(User $user, Offer $offer): bool
    {
        // Only the buyer can accept a counter offer
        return $user->id === $offer->buyer_id;
    }

    public function rejectCounter(User $user, Offer $offer): bool
    {
        // Only the buyer can reject a counter offer
        return $user->id === $offer->buyer_id;
    }

    public function withdraw(User $user, Offer $offer): bool
    {
        // Only the buyer can withdraw their offer
        return $user->id === $offer->buyer_id;
    }
}