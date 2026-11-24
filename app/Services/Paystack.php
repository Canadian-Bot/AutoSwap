<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class Paystack
{
    private string $baseUrl;
    private string $secretKey;
    private string $publicKey;

    public function __construct()
    {
        $this->baseUrl = config('services.paystack.base_url', 'https://api.paystack.co');
        $this->secretKey = config('services.paystack.secret_key');
        $this->publicKey = config('services.paystack.public_key');
    }

    /**
     * Initialize a transaction on Paystack.
     *
     * @param array{
     *     amount: int,
     *     email: string,
     *     reference: string,
     *     callback_url: string,
     *     metadata: array,
     *     channels?: array,
     * } $data
     * @return array{status: bool, data: array, message: string}
     */
    public function initializeTransaction(array $data): array
    {
        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $this->secretKey,
            'Content-Type' => 'application/json',
        ])->post($this->baseUrl . '/transaction/initialize', $data);

        if (!$response->successful()) {
            return [
                'status' => false,
                'data' => [],
                'message' => $response->json('message') ?? 'Failed to initialize transaction',
            ];
        }

        return $response->json();
    }

    /**
     * Verify a transaction on Paystack.
     *
     * @return array{status: bool, data: array, message: string}
     */
    public function verifyTransaction(string $reference): array
    {
        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $this->secretKey,
        ])->get($this->baseUrl . '/transaction/verify/' . $reference);

        if (!$response->successful()) {
            return [
                'status' => false,
                'data' => [],
                'message' => $response->json('message') ?? 'Failed to verify transaction',
            ];
        }

        return $response->json();
    }

    /**
     * Verify a webhook signature.
     */
    public function verifyWebhookSignature(string $payload, string $signature): bool
    {
        $expected = hash_hmac('sha512', $payload, $this->secretKey);
        return hash_equals($expected, $signature);
    }

    /**
     * Generate a unique reference for a transaction.
     */
    public function generateReference(string $prefix = 'ASW'): string
    {
        return $prefix . '_' . Str::upper(Str::random(16));
    }

    public function getPublicKey(): string
    {
        return $this->publicKey;
    }
}