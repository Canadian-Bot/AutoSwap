<?php

namespace App\Services;

use App\Enums\CarStatus;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;

/**
 * The one place that decides what a Paystack result does to a payment and its car.
 * Used by the payment/featured callbacks and webhooks and by the admin "re-check" action, so every path
 * behaves the same. Idempotent: a payment that already succeeded is never applied twice or downgraded.
 */
class PaymentFulfillment
{
    /**
     * Apply a successful charge. Returns false if nothing changed (already paid, or underpaid → failed).
     *
     * @param  array<string, mixed>  $response  Paystack verify response or webhook "data"
     */
    public function succeed(Payment $payment, array $response = []): bool
    {
        return DB::transaction(function () use ($payment, $response) {
            $payment = Payment::query()->whereKey($payment->getKey())->lockForUpdate()->firstOrFail();

            if ($payment->status === 'success') {
                return false;
            }

            // Paystack reports the charged amount in kobo, as we store it. Refuse short payments.
            $charged = $response['data']['amount'] ?? $response['amount'] ?? null;
            if ($charged !== null && (int) $charged < (int) $payment->amount) {
                $payment->update(['status' => 'failed', 'paystack_response' => $response]);

                return false;
            }

            $payment->update(['status' => 'success', 'paid_at' => now(), 'paystack_response' => $response]);

            $car = $payment->car()->lockForUpdate()->first();
            if ($car) {
                match ($payment->type) {
                // Paid boosts wait for an admin on Admin › Featured; the 30 days start when it's approved.
                'featured' => $car->forceFill(['featured_status' => 'pending', 'featured_paid_at' => now(), 'featured_rejection_reason' => null])->save(),
                    'deposit' => $car->update(['status' => CarStatus::Reserved]),
                    default => $car->update(['status' => CarStatus::Sold]),
                };
            }

            $offer = $payment->offer;
            if ($offer && $offer->isPending()) {
                $offer->update(['status' => 'accepted', 'responded_at' => now()]);
            }

            return true;
        });
    }

    /**
     * Record a failed/abandoned charge. Never downgrades a payment that already succeeded.
     *
     * @param  array<string, mixed>  $response
     */
    public function fail(Payment $payment, string $status, array $response = []): void
    {
        $status = $status === 'abandoned' ? 'abandoned' : 'failed';

        Payment::query()->whereKey($payment->getKey())->where('status', '!=', 'success')
            ->update(['status' => $status, 'paystack_response' => json_encode($response)]);

        $payment->refresh();
    }

    /**
     * Ask Paystack for the current state of a payment and apply it.
     * Returns 'success' | 'failed' | 'abandoned' | 'pending' (still open on Paystack) | 'error' (couldn't reach Paystack).
     */
    public function recheck(Payment $payment, Paystack $paystack): string
    {
        $result = $paystack->verifyTransaction($payment->paystack_reference);

        if (! ($result['status'] ?? false)) {
            return 'error';
        }

        $gateway = $result['data']['status'] ?? 'failed';

        if ($gateway === 'success') {
            $this->succeed($payment, $result);

            return $payment->fresh()->status;
        }

        if (in_array($gateway, ['failed', 'abandoned', 'reversed'], true)) {
            $this->fail($payment, $gateway, $result);

            return $payment->status;
        }

        return 'pending'; // ongoing, pending, queued, processing…
    }
}
