<?php

return [
    /*
    | Nigerian states (36 + FCT) used for listing locations.
    */
    'states' => [
        'Abia', 'Adamawa', 'Akwa Ibom', 'Anambra', 'Bauchi', 'Bayelsa', 'Benue', 'Borno',
        'Cross River', 'Delta', 'Ebonyi', 'Edo', 'Ekiti', 'Enugu', 'FCT - Abuja', 'Gombe',
        'Imo', 'Jigawa', 'Kaduna', 'Kano', 'Katsina', 'Kebbi', 'Kogi', 'Kwara', 'Lagos',
        'Nasarawa', 'Niger', 'Ogun', 'Ondo', 'Osun', 'Oyo', 'Plateau', 'Rivers', 'Sokoto',
        'Taraba', 'Yobe', 'Zamfara',
    ],

    'makes' => [
        'Acura', 'Audi', 'BMW', 'Ford', 'Honda', 'Hyundai', 'Infiniti', 'Kia', 'Land Rover',
        'Lexus', 'Mazda', 'Mercedes-Benz', 'Mitsubishi', 'Nissan', 'Peugeot', 'Toyota', 'Volkswagen',
    ],

    'fuel_types' => ['Petrol', 'Diesel', 'Hybrid', 'Electric', 'CNG'],

    'body_types' => ['Sedan', 'SUV', 'Crossover', 'Hatchback', 'Pickup', 'Coupe', 'Minivan', 'Bus'],

    'max_images' => 10,

    // Site support WhatsApp number (e.g. 2348012345678). Empty hides the WhatsApp button.
    'whatsapp' => env('AUTOSWAP_WHATSAPP', ''),

    // Support contact shown in the footer (empty hides it). Editable on Admin › Site settings.
    'support_email' => env('AUTOSWAP_SUPPORT_EMAIL', ''),
    'support_phone' => env('AUTOSWAP_SUPPORT_PHONE', ''),

    // Third-party live chat widget (Tawk.to, Crisp, Tidio…). Pasted on Admin › Site settings by a super admin.
    'live_chat' => [
        'enabled' => false,
        'on_account_pages' => false,
        'code' => '',
    ],

    // Hero slideshow autoplay interval in seconds (clamped to 3-15 by the component).
    'hero_interval' => (int) env('AUTOSWAP_HERO_INTERVAL', 6),

    /*
    | Price guide / swap value checker. Comparable listings are normalised to the target car before
    | the estimate is worked out: price * (1 - depreciation_per_year) ^ (comparable year - target year),
    | then one condition_step per condition level of difference (Brand new > Tokunbo > Nigerian used).
    */
    'valuation' => [
        'depreciation_per_year' => 0.10,
        'condition_step' => 0.15,
    ],

    // Deposit percentage for car reservations (e.g., 20 means 20% deposit)
    'deposit_percent' => (int) env('PAYSTACK_DEPOSIT_PERCENT', 20),

    // Featured listing price in naira (30 days)
    'featured_price' => (int) env('AUTOSWAP_FEATURED_PRICE', 50000),

    // Paid ads are charged per click (naira) against the campaign budget.
    // Views and clicks count once per visitor per day.
    'ads' => [
        'cost_per_click' => (float) env('AUTOSWAP_AD_COST_PER_CLICK', 100),
    ],
];
