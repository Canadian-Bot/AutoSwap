<?php

namespace App\Http\Controllers;

use App\Models\Car;
use App\Models\Offer;
use App\Models\Payment;
use App\Services\Paystack;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PaymentController extends Controller
{
    private Paystack $paystack;

    public function __construct(Paystack $paystack)
    {
        $this->paystack = $paystack;
    }

    /**
     * Initialize a payment (deposit or full) for a car.
     */
    public function initialize(Request $request, Car $car)
    {
        $user = Auth::user();

        // Car must be active and publicly visible
        abort_unless($car->status->isPubliclyVisible(), 403, 'This car is not available for payment.');

        // Can't pay for own car
        abort_if($car->user_id === $user->id, 403, 'You cannot pay for your own listing.');

        $data = $request->validate([
            'type' => ['required', Rule::in(Payment::TYPES)],
            'offer_id' => ['nullable', 'exists:offers,id'],
            'agree' => ['required', 'accepted'],
        ]);

        // If offer_id provided, verify it belongs to the user and is accepted
        $offer = null;
        if ($data['offer_id']) {
            $offer = Offer::where('buyer_id', $user->id)
                ->where('car_id', $car->id)
                ->where('status', 'accepted')
                ->findOrFail($data['offer_id']);
        }

        // Determine amount
        $amount = $data['type'] === 'deposit'
            ? (int) round($car->price * (config('autoswap.deposit_percent', 20) / 100))
            : $car->price;

        // Minimum amount check
        if ($amount < 10000) { // ₦100 minimum
            return response()->json([
                'success' => false,
                'message' => 'Payment amount is too small.',
            ], 400);
        }

        // Generate unique reference
        $reference = $this->paystack->generateReference();

        // Create payment record
        $payment = Payment::create([
            'user_id' => $user->id,
            'car_id' => $car->id,
            'offer_id' => $offer?->id,
            'type' => $data['type'],
            'amount' => $amount,
            'paystack_reference' => $reference,
            'status' => 'initialized',
        ]);

        // Initialize Paystack transaction
        $callbackUrl = route('payment.callback', ['reference' => $reference], true);
        $result = $this->paystack->initializeTransaction([
            'amount' => $amount,
            'email' => $user->email,
            'reference' => $reference,
            'callback_url' => $callbackUrl,
            'metadata' => [
                'payment_id' => $payment->id,
                'car_id' => $car->id,
                'car_title' => $car->title,
                'user_id' => $user->id,
                'type' => $data['type'],
                'offer_id' => $offer?->id,
            ],
            'channels' => ['card', 'bank', 'ussd', 'qr', 'mobile_money', 'bank_transfer'],
        ]);

        if (!$result['status']) {
            $payment->update([
                'status' => 'failed',
                'paystack_response' => $result,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to initialize payment. Please try again.',
            ], 500);
        }

        // Update payment with access code
        $payment->update([
            'paystack_access_code' => $result['data']['access_code'] ?? null,
            'paystack_response' => $result,
        ]);

        return response()->json([
            'success' => true,
            'authorization_url' => $result['data']['authorization_url'],
            'reference' => $reference,
            'payment_id' => $payment->id,
        ]);
    }

    /**
     * Paystack callback after payment attempt.
     */
    public function callback(Request $request)
    {
        $reference = $request->query('reference');
        $trxref = $request->query('trxref'); // Paystack also sends this

        $ref = $reference ?? $trxref;

        if (!$ref) {
            return view('payments.callback', [
                'success' => false,
                'message' => 'Invalid payment reference.',
            ]);
        }

        $payment = Payment::where('paystack_reference', $ref)->first();

        if (!$payment) {
            return view('payments.callback', [
                'success' => false,
                'message' => 'Payment record not found.',
            ]);
        }

        // Verify transaction with Paystack
        $result = $this->paystack->verifyTransaction($ref);

        if (!$result['status']) {
            $payment->update([
                'status' => 'failed',
                'paystack_response' => $result,
            ]);

            return view('payments.callback', [
                'success' => false,
                'message' => 'Payment verification failed. Please contact support.',
                'payment' => $payment,
            ]);
        }

        $transaction = $result['data'];
        $gatewayStatus = $transaction['status'] ?? 'failed'; // success, failed, abandoned

        if ($gatewayStatus === 'success') {
            $payment->update([
                'status' => 'success',
                'paid_at' => now(),
                'paystack_response' => $result,
            ]);

            // Update car status based on payment type
            DB::transaction(function () use ($payment, $car) {
                $car = $payment->car()->lockForUpdate()->first();

                if ($payment->isDeposit()) {
                    // Deposit paid - reserve the car
                    $car->update(['status' => \App\Enums\CarStatus::Reserved]);
                } else {
                    // Full payment - mark as sold
                    $car->update(['status' => \App\Enums\CarStatus::Sold]);
                }

                // If there's an associated offer, update it
                if ($payment->offer_id) {
                    $offer = $payment->offer;
                    if ($offer && $offer->isPending()) {
                        // The offer should already be accepted, but just in case
                        $offer->update([
                            'status' => 'accepted',
                            'responded_at' => now(),
                        ]);
                    }
                }
            });

            return view('payments.callback', [
                'success' => true,
                'message' => $payment->isDeposit() ? 'Deposit paid successfully! The car is now reserved for you.' : 'Payment completed! The car is now yours.',
                'payment' => $payment,
            ]);
        }

        // Payment failed or abandoned
        $payment->update([
            'status' => $gatewayStatus === 'abandoned' ? 'abandoned' : 'failed',
            'paystack_response' => $result,
        ]);

        return view('payments.callback', [
            'success' => false,
            'message' => $gatewayStatus === 'abandoned' ? 'Payment was not completed. You can try again.' : 'Payment failed. Please try again or contact support.',
            'payment' => $payment,
        ]);
    }

    /**
     * Paystack webhook for server-to-server notifications.
     */
    public function webhook(Request $request)
    {
        $signature = $request->header('x-paystack-signature');
        $payload = $request->getContent();

        // Verify webhook signature
        if (!$signature || !$this->paystack->verifyWebhookSignature($payload, $signature)) {
            return response()->json(['message' => 'Invalid signature'], 400);
        }

        $event = json_decode($payload, true);
        $eventType = $event['event'] ?? null;

        // We only care about charge.success and charge.failed
        if (!in_array($eventType, ['charge.success', 'charge.failed'])) {
            return response()->json(['message' => 'Event ignored'], 200);
        }

        $data = $event['data'] ?? [];
        $reference = $data['reference'] ?? null;

        if (!$reference) {
            return response()->json(['message' => 'No reference in webhook'], 400);
        }

        $payment = Payment::where('paystack_reference', $reference)->first();

        if (!$payment) {
            return response()->json(['message' => 'Payment not found'], 404);
        }

        // Update payment status based on webhook
        if ($eventType === 'charge.success') {
            $payment->update([
                'status' => 'success',
                'paid_at' => now(),
                'paystack_response' => $data,
            ]);

            // Update car status
            $car = $payment->car;
            if ($car) {
                if ($payment->isDeposit()) {
                    $car->update(['status' => \App\Enums\CarStatus::Reserved]);
                } else {
                    $car->update(['status' => \App\Enums\CarStatus::Sold]);
                }
            }
        } else {
            $payment->update([
                'status' => 'failed',
                'paystack_response' => $data,
            ]);
        }

        return response()->json(['message' => 'Webhook processed'], 200);
    }
}