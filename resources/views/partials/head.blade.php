<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<meta name="description" content="{{ $description ?? 'Buy, sell and swap cars across Nigeria. Secure deposits and payments in naira with Paystack.' }}" />

<title>{{ isset($title) ? $title.' · '.config('app.name') : config('app.name').': buy, sell and swap cars in Nigeria' }}</title>

<link rel="icon" href="/favicon.ico" sizes="any">

<link rel="preconnect" href="https://fonts.bunny.net">
<link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600|bricolage-grotesque:600,700,800" rel="stylesheet" />

@vite(['resources/css/app.css', 'resources/js/app.js'])
@fluxAppearance

@stack('head')
