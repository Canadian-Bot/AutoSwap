<?php

namespace App\Http\Controllers;

use App\Models\Car;
use App\Models\Offer;
use App\Models\Payment;
use App\Services\PaymentFulfillment;
use App\Services\Paystack;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PaymentController extends Controller
{
    private Paystack $paystack;

    private PaymentFulfillment $fulfillment;

    public function __construct(Paystack $paystack, PaymentFulfillment $fulfillment)
    {
        $this->paystack = $paystack;
        $this->fulfillment = $fulfillment;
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
            'type' => ['required', Rule::in(['deposit', 'full'])], // featured boosts go through FeaturedPaymentController
            'offer_id' => ['nullable', 'exists:offers,id'],
            'agree' => ['required', 'accepted'],
        ]);

        // If offer_id provided, verify it belongs to the user and is accepted
        $offer = null;
        if (!empty($data['offer_id'])) {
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
            $this->fulfillment->fail($payment, 'failed', $result);

            return view('payments.callback', [
                'success' => false,
                'message' => 'Payment verification failed. Please contact support.',
                'payment' => $payment,
            ]);
        }

        $transaction = $result['data'];
        $gatewayStatus = $transaction['status'] ?? 'failed'; // success, failed, abandoned

        if ($gatewayStatus === 'success') {
            // Reserves (deposit) or sells (full) the car; no-op if already applied (e.g. by the webhook).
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
                'message' => $payment->isDeposit() ? 'Deposit paid successfully! The car is now reserved for you.' : 'Payment completed! The car is now yours.',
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

        // Handles every payment type (deposit, full and featured), since Paystack sends all events to one URL.
        if ($eventType === 'charge.success') {
            $this->fulfillment->succeed($payment, $data);
        } else {
            $this->fulfillment->fail($payment, 'failed', $data);
        }

        return response()->json(['message' => 'Webhook processed'], 200);
    }
}