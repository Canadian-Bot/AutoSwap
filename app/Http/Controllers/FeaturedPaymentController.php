<?php

namespace App\Http\Controllers;

use App\Models\Car;
use App\Models\Payment;
use App\Services\PaymentFulfillment;
use App\Services\Paystack;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class FeaturedPaymentController extends Controller
{
    private Paystack $paystack;

    private PaymentFulfillment $fulfillment;

    public function __construct(Paystack $paystack, PaymentFulfillment $fulfillment)
    {
        $this->paystack = $paystack;
        $this->fulfillment = $fulfillment;
    }

    /**
     * Initialize a featured listing payment for a car.
     */
    public function initialize(Request $request, Car $car)
    {
        $user = Auth::user();

        // Car must be active and publicly visible
        abort_unless($car->status->isPubliclyVisible(), 403, 'This car is not available for featured placement.');

        // Can't pay for own car if not the owner
        abort_if($car->user_id !== $user->id, 403, 'You can only feature your own listings.');

        // Car must not already be featured
        abort_if($car->isCurrentlyFeatured(), 403, 'This car is already featured.');
        abort_if($car->isFeaturePending(), 403, 'This car is already waiting for featured approval.');

        // Seller must be verified
        abort_unless($user->isVerifiedSeller(), 403, 'Only verified sellers can feature listings.');

        $data = $request->validate([
            'agree' => ['required', 'accepted'],
        ]);

        // Get featured price from config
        $amount = config('autoswap.featured_price', 50000) * 100; // Convert to kobo

        // Generate unique reference
        $reference = $this->paystack->generateReference('FEAT');

        // Create payment record
        $payment = Payment::create([
            'user_id' => $user->id,
            'car_id' => $car->id,
            'type' => 'featured',
            'amount' => $amount,
            'paystack_reference' => $reference,
            'status' => 'initialized',
        ]);

        // Initialize Paystack transaction
        $callbackUrl = route('featured.payment.callback', ['reference' => $reference], true);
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
                'type' => 'featured',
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
     * Paystack callback after featured payment attempt.
     */
    public function callback(Request $request)
    {
        $reference = $request->query('reference');
        $trxref = $request->query('trxref');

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
            $this->fulfillment->fail($payment, 'failed', $result);

            return view('payments.callback', [
                'success' => false,
                'message' => 'Payment verification failed. Please contact support.',
                'payment' => $payment,
            ]);
        }

        $transaction = $result['data'];
        $gatewayStatus = $transaction['status'] ?? 'failed';

        if ($gatewayStatus === 'success') {
            // Features the car for 30 days; no-op if the webhook already applied it.
            $this->fulfillment->succeed($payment, $result);
            $payment->refresh();

            if ($payment->status !== 'success') {
                return view('payments.callback', [
                    'success' => false,
                    'message' => 'The amount paid did not match. Please contact support.',
                    'payment' => $payment,
                ]);
            }

            return view('payments.callback', [
                'success' => true,
                'message' => 'Payment received! Our team will review your featured request shortly. Your 30 days start once it is approved.',
                'payment' => $payment,
            ]);
        }

        // Payment failed or abandoned
        $this->fulfillment->fail($payment, $gatewayStatus, $result);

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

        // Same handling as the main webhook: behaviour depends on the payment's type, not on which URL was hit.
        if ($eventType === 'charge.success') {
            $this->fulfillment->succeed($payment, $data);
        } else {
            $this->fulfillment->fail($payment, 'failed', $data);
        }

        return response()->json(['message' => 'Webhook processed'], 200);
    }
}