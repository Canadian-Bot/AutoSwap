<?php

return [
    'public_key' => env('PAYSTACK_PUBLIC_KEY'),
    'secret_key' => env('PAYSTACK_SECRET_KEY'),
    'base_url' => env('PAYSTACK_BASE_URL', 'https://api.paystack.co'),
    // Percentage of the price charged as a reservation deposit.
    'deposit_percent' => (int) env('PAYSTACK_DEPOSIT_PERCENT', 10),
];
