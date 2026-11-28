<?php

namespace App\Http\Controllers;

use App\Models\AdCampaign;
use App\Services\PaystackService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AdCampaignController extends Controller
{
    public function __construct(
        private PaystackService $paystack
    ) {}

    /**
     * Initialize Paystack payment for an ad campaign.
     */
    public function initialize(AdCampaign $campaign): JsonResponse
    {
        abort_unless($campaign->user_id === Auth::id(), 403);
        abort_unless($campaign->status === AdCampaign::STATUS_DRAFT, 403, 'Only draft campaigns can be paid for.');

        // Validate required fields
        $campaign->validateRequiredFields();

        $amount = (int) round($campaign->budget * 100); // Convert to kobo

        if ($amount < 10000) { // Minimum ₦100
            throw ValidationException::withMessages([
                'budget' => 'Minimum ad budget is ₦100.',
            ]);
        }

        $reference = 'ad_' . $campaign->id . '_' . time() . '_' . bin2hex(random_bytes(4));

        try {
            $response = $this->paystack->initializeTransaction([
                'amount' => $amount,
                'email' => Auth::user()->email,
                'reference' => $reference,
                'callback_url' => route('ad.payment.callback', $campaign),
                'metadata' => [
                    'campaign_id' => $campaign->id,
                    'type' => 'ad_campaign',
                ],
            ]);

            $campaign->update([
                'paystack_reference' => $reference,
            ]);

            return response()->json([
                'success' => true,
                'authorization_url' => $response['data']['authorization_url'] ?? null,
                'reference' => $reference,
            ]);
        } catch (\Throwable $e) {
            report($e);
            return response()->json([
                'success' => false,
                'message' => 'Failed to initialize payment. Please try again.',
            ], 500);
        }
    }

    /**
     * Handle Paystack callback after payment.
     */
    public function callback(Request $request, AdCampaign $campaign): \Illuminate\Http\RedirectResponse
    {
        $reference = $request->query('reference') ?? $campaign->paystack_reference;

        if (! $reference) {
            return redirect()->route('my.ad-campaigns')
                ->with('error', 'Payment reference not found.');
        }

        try {
            $verification = $this->paystack->verifyTransaction($reference);

            if ($verification['data']['status'] === 'success') {
                $campaign->update([
                    'status' => AdCampaign::STATUS_PENDING,
                    'paid_at' => now(),
                ]);

                return redirect()->route('my.ad-campaigns')
                    ->with('status', 'Payment successful! Your ad campaign is now pending review.');
            }

            return redirect()->route('my.ad-campaigns')
                ->with('error', 'Payment was not successful. Please try again.');
        } catch (\Throwable $e) {
            report($e);
            return redirect()->route('my.ad-campaigns')
                ->with('error', 'Failed to verify payment. Please contact support.');
        }
    }

    /**
     * Handle Paystack webhook for ad payments.
     */
    public function webhook(Request $request): JsonResponse
    {
        $payload = $request->getContent();
        $signature = $request->header('x-paystack-signature');

        if (! $this->paystack->verifyWebhookSignature($payload, $signature)) {
            return response()->json(['error' => 'Invalid signature'], 400);
        }

        $event = json_decode($payload, true);

        if (($event['event'] ?? '') === 'charge.success') {
            $data = $event['data'] ?? [];
            $reference = $data['reference'] ?? '';
            $metadata = $data['metadata'] ?? [];

            if (str_starts_with($reference, 'ad_') && ($metadata['type'] ?? '') === 'ad_campaign') {
                $campaignId = $metadata['campaign_id'] ?? null;

                if ($campaignId) {
                    $campaign = AdCampaign::find($campaignId);

                    if ($campaign && $campaign->status === AdCampaign::STATUS_DRAFT) {
                        $campaign->update([
                            'status' => AdCampaign::STATUS_PENDING,
                            'paid_at' => now(),
                        ]);
                    }
                }
            }
        }

        return response()->json(['status' => 'ok']);
    }
}