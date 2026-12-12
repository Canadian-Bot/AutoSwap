<?php

namespace App\Http\Controllers;

use App\Models\Car;
use App\Models\Offer;
use App\Models\User;
use App\Notifications\OfferReceived;
use App\Notifications\OfferResponded;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class OfferController extends Controller
{
    /**
     * Create a new offer (purchase or swap).
     */
    public function store(Request $request, Car $car)
    {
        $user = Auth::user();

        // Car must be active and publicly visible
        abort_unless($car->status->isPubliclyVisible(), 403, 'This car is not available for offers.');

        // Can't make offer on own car
        abort_if($car->user_id === $user->id, 403, 'You cannot make an offer on your own listing.');

        $data = $request->validate([
            'type' => ['required', Rule::in(Offer::TYPES)],
            'amount' => ['required', 'integer', 'min:1000000'], // min ₦10,000 in kobo
            'topup_direction' => ['nullable', Rule::in(Offer::TOUP_DIRECTIONS)],
            'message' => ['nullable', 'string', 'max:1000'],
            'offered_car_id' => ['nullable', 'exists:cars,id'],
        ], [
            'amount.min' => 'Offer must be at least ₦10,000.',
            'offered_car_id.exists' => 'The selected car does not exist.',
        ]);

        // Additional validation for swap type
        if ($data['type'] === 'swap') {
            // Car must be open to swap
            abort_unless($car->open_to_swap, 403, 'This car is not open to swap offers.');

            // Must provide offered_car_id
            $request->validate([
                'offered_car_id' => ['required', 'exists:cars,id'],
            ]);

            $offeredCar = Car::findOrFail($data['offered_car_id']);

            // Offered car must belong to the buyer
            abort_if($offeredCar->user_id !== $user->id, 403, 'You can only offer your own cars.');

            // Offered car must be active
            abort_unless($offeredCar->status === \App\Enums\CarStatus::Active, 403, 'Your offered car must be an active listing.');

            // Offered car must also be open to swap (optional but good practice)
            // Can't offer the same car
            abort_if($offeredCar->id === $car->id, 403, 'You cannot swap a car for itself.');

            // Must provide topup_direction
            $request->validate([
                'topup_direction' => ['required', Rule::in(Offer::TOUP_DIRECTIONS)],
            ]);
        }

        // For purchase offers, amount should be reasonable (not more than 2x asking price)
        if ($data['type'] === 'purchase') {
            $maxOffer = $car->price * 2;
            if ($data['amount'] > $maxOffer) {
                return response()->json([
                    'success' => false,
                    'message' => 'That is more than double the asking price. Please check the amount.',
                    'errors' => [
                        'amount' => ['That is more than double the asking price. Please check the amount.'],
                    ],
                ], 422);
            }
        }

        $offer = Offer::create([
            'car_id' => $car->id,
            'buyer_id' => $user->id,
            'offered_car_id' => $data['offered_car_id'] ?? null,
            'type' => $data['type'],
            'amount' => $data['amount'],
            'topup_direction' => $data['topup_direction'] ?? null,
            'message' => $data['message'] ?? null,
            'status' => 'pending',
        ]);

        // Notify seller
        $car->seller->notify(new OfferReceived($offer, $car));

        return response()->json([
            'success' => true,
            'message' => $data['type'] === 'swap' ? 'Swap proposal sent!' : 'Offer sent!',
            'offer' => $offer->load('car', 'buyer', 'offeredCar'),
        ]);
    }

    /**
     * Seller responds to an offer (accept, reject, counter).
     */
    public function update(Request $request, Offer $offer)
    {
        $user = Auth::user();

        // Only the seller (car owner) can respond
        abort_unless($offer->car->user_id === $user->id, 403, 'Only the seller can respond to this offer.');

        // Can only respond to pending offers
        abort_unless($offer->canBeRespondedTo(), 403, 'This offer has already been responded to.');

        $data = $request->validate([
            'action' => ['required', Rule::in(['accept', 'reject', 'counter'])],
            'counter_amount' => ['nullable', 'integer', 'min:1000000'],
            'counter_message' => ['nullable', 'string', 'max:1000'],
        ]);

        $action = $data['action'];

        if ($action === 'accept') {
            $offer->update([
                'status' => 'accepted',
                'responded_at' => now(),
            ]);

            // If it's a swap, we might want to update car statuses
            if ($offer->isSwap()) {
                // Both cars become reserved pending completion
                $offer->car->update(['status' => \App\Enums\CarStatus::Reserved]);
                if ($offer->offeredCar) {
                    $offer->offeredCar->update(['status' => \App\Enums\CarStatus::Reserved]);
                }
            } else {
                // Purchase offer accepted - car becomes reserved
                $offer->car->update(['status' => \App\Enums\CarStatus::Reserved]);
            }

            $offer->buyer->notify(new OfferResponded($offer, $offer->car, 'accepted'));

            return response()->json([
                'success' => true,
                'message' => 'Offer accepted!',
                'offer' => $offer->fresh(),
            ]);
        }

        if ($action === 'reject') {
            $offer->update([
                'status' => 'rejected',
                'responded_at' => now(),
            ]);

            $offer->buyer->notify(new OfferResponded($offer, $offer->car, 'rejected'));

            return response()->json([
                'success' => true,
                'message' => 'Offer rejected.',
                'offer' => $offer->fresh(),
            ]);
        }

        if ($action === 'counter') {
            $request->validate([
                'counter_amount' => ['required', 'integer', 'min:1000000'],
            ]);

            $offer->update([
                'status' => 'countered',
                'counter_amount' => $data['counter_amount'],
                'counter_message' => $data['counter_message'] ?? null,
                'responded_at' => now(),
            ]);

            $offer->buyer->notify(new OfferResponded($offer, $offer->car, 'countered'));

            return response()->json([
                'success' => true,
                'message' => 'Counter offer sent!',
                'offer' => $offer->fresh(),
            ]);
        }

        return response()->json(['success' => false, 'message' => 'Invalid action.'], 400);
    }

    /**
     * Buyer withdraws their offer.
     */
    public function destroy(Offer $offer)
    {
        $user = Auth::user();

        // Only the buyer can withdraw
        abort_unless($offer->buyer_id === $user->id, 403, 'Only the buyer can withdraw this offer.');

        // Can only withdraw pending offers
        abort_unless($offer->canBeWithdrawn(), 403, 'This offer cannot be withdrawn.');

        $offer->update([
            'status' => 'withdrawn',
            'responded_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Offer withdrawn.',
            'offer' => $offer->fresh(),
        ]);
    }

    /**
     * Buyer accepts a counter offer.
     */
    public function acceptCounter(Request $request, Offer $offer)
    {
        $user = Auth::user();

        // Only the buyer can accept
        abort_unless($offer->buyer_id === $user->id, 403, 'Only the buyer can accept this counter offer.');

        // Can only accept countered offers
        abort_unless($offer->isCountered(), 403, 'This offer has not been countered.');

        $offer->update([
            'status' => 'accepted',
            'responded_at' => now(),
        ]);

        // If it's a swap, both cars become reserved
        if ($offer->isSwap()) {
            $offer->car->update(['status' => \App\Enums\CarStatus::Reserved]);
            if ($offer->offeredCar) {
                $offer->offeredCar->update(['status' => \App\Enums\CarStatus::Reserved]);
            }
        } else {
            $offer->car->update(['status' => \App\Enums\CarStatus::Reserved]);
        }

        $offer->seller->notify(new OfferResponded($offer, $offer->car, 'accepted'));

        return response()->json([
            'success' => true,
            'message' => 'Counter offer accepted!',
            'offer' => $offer->fresh(),
        ]);
    }

    /**
     * Buyer rejects a counter offer.
     */
    public function rejectCounter(Request $request, Offer $offer)
    {
        $user = Auth::user();

        // Only the buyer can reject
        abort_unless($offer->buyer_id === $user->id, 403, 'Only the buyer can reject this counter offer.');

        // Can only reject countered offers
        abort_unless($offer->isCountered(), 403, 'This offer has not been countered.');

        $offer->update([
            'status' => 'rejected',
            'responded_at' => now(),
        ]);

        $offer->seller->notify(new OfferResponded($offer, $offer->car, 'rejected'));

        return response()->json([
            'success' => true,
            'message' => 'Counter offer rejected.',
            'offer' => $offer->fresh(),
        ]);
    }
}