@php
    $url = route('cars.show', $car);
    $imageUrls = $car->images->map->url()->values()->all();
    $priceNaira = round($car->price / 100, 2);
    $ld = [
        '@context' => 'https://schema.org',
        '@type' => 'Car',
        'name' => $car->title,
        'url' => $url,
        'description' => Str::limit((string) $car->description, 300),
        'brand' => ['@type' => 'Brand', 'name' => $car->make],
        'model' => $car->model,
        'vehicleModelDate' => (string) $car->year,
        'mileageFromOdometer' => ['@type' => 'QuantitativeValue', 'value' => $car->mileage_km, 'unitCode' => 'KMT'],
        'itemCondition' => $car->condition === \App\Enums\CarCondition::BrandNew ? 'https://schema.org/NewCondition' : 'https://schema.org/UsedCondition',
        'vehicleTransmission' => $car->transmission->label(),
        'fuelType' => $car->fuel_type,
        'bodyType' => $car->body_type,
        'color' => $car->color,
        'image' => $imageUrls,
        'offers' => [
            '@type' => 'Offer',
            'url' => $url,
            'price' => $priceNaira,
            'priceCurrency' => 'NGN',
            'availability' => match (true) {
                $car->isSold() => 'https://schema.org/SoldOut',
                $car->isReserved() => 'https://schema.org/LimitedAvailability',
                default => 'https://schema.org/InStock',
            },
            'areaServed' => ['@type' => 'State', 'name' => $car->state],
            'seller' => ['@type' => $car->seller?->isVerifiedSeller() ? 'Organization' : 'Person', 'name' => $car->seller?->name],
        ],
    ];
    if ($car->vin) {
        // Only expose the masked VIN publicly.
        $ld['vehicleIdentificationNumber'] = $car->maskedVin();
    }
@endphp
@push('head')
    <link rel="canonical" href="{{ $url }}">
    <meta property="og:type" content="product">
    <meta property="og:site_name" content="{{ config('app.name') }}">
    <meta property="og:title" content="{{ $car->title }} · {{ $car->formattedPrice() }}">
    <meta property="og:description" content="{{ $metaDescription }}">
    <meta property="og:url" content="{{ $url }}">
    @if ($imageUrls)
        <meta property="og:image" content="{{ $imageUrls[0] }}">
    @endif
    <meta property="product:price:amount" content="{{ $priceNaira }}">
    <meta property="product:price:currency" content="NGN">
    <meta name="twitter:card" content="summary_large_image">
    <script type="application/ld+json">{!! json_encode(array_filter($ld, fn ($v) => $v !== null && $v !== []), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
@endpush
