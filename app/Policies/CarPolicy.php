<?php

namespace App\Policies;

use App\Enums\CarStatus;
use App\Models\Car;
use App\Models\User;

class CarPolicy
{
    /** Public statuses (active, reserved, sold) for everyone; pending, rejected and drafts for the owner and admins. */
    public function view(?User $user, Car $car): bool
    {
        if (! $car->isHidden()) {
            return true;
        }

        return $user !== null && ($user->id === $car->user_id || $user->is_admin);
    }

    /** Only verified sellers can list a car. */
    public function create(User $user): bool
    {
        return $user->isVerifiedSeller();
    }

    /**
     * A verified owner can edit, except reserved cars (a buyer has paid a deposit) and sold cars.
     * See lockedReason() for the message shown to the owner.
     */
    public function update(User $user, Car $car): bool
    {
        return $user->id === $car->user_id
            && $user->isVerifiedSeller()
            && ! in_array($car->status, [CarStatus::Reserved, CarStatus::Sold], true);
    }

    /**
     * The owner can delete a draft, pending, rejected or live listing (never a reserved or sold one,
     * which have a buyer attached). Taking your own car down does not need an active verification.
     */
    public function delete(User $user, Car $car): bool
    {
        return $user->id === $car->user_id
            && in_array($car->status, [CarStatus::Inactive, CarStatus::Pending, CarStatus::Rejected, CarStatus::Active], true);
    }

    /** The owner marks a live or reserved car as sold. */
    public function markSold(User $user, Car $car): bool
    {
        return $user->id === $car->user_id
            && in_array($car->status, [CarStatus::Active, CarStatus::Reserved], true);
    }

    /** Save a car to "Saved cars": live (active or reserved) cars that are not your own. */
    public function favorite(User $user, Car $car): bool
    {
        return $user->id !== $car->user_id
            && in_array($car->status->value, CarStatus::publiclyVisible(), true);
    }

    /** Approve or reject a listing. */
    public function approve(User $user): bool
    {
        return (bool) $user->is_admin;
    }

    /** Why the owner can't edit their own car, or null when they can (or it isn't theirs). */
    public static function lockedReason(User $user, Car $car): ?string
    {
        if ($user->id !== $car->user_id) {
            return null;
        }

        return match (true) {
            $car->status === CarStatus::Reserved => 'This car is reserved by a buyer; contact support to change it.',
            $car->status === CarStatus::Sold => 'This car has been sold, so it can no longer be edited.',
            ! $user->isVerifiedSeller() => "Your seller verification is not active, so you can't edit listings. Contact support.",
            default => null,
        };
    }
}
