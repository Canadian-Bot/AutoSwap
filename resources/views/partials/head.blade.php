<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover" />
<meta name="description" content="{{ $description ?? 'Buy, sell and swap cars across Nigeria. Secure deposits and payments in naira with Paystack.' }}" />

<title>{{ isset($title) ? $title.' · '.config('app.name') : config('app.name').': buy, sell and swap cars in Nigeria' }}</title>

<link rel="icon" href="/favicon.ico" sizes="any">

{{-- Installable app (PWA): manifest, home-screen icon and status bar colour. Service worker: resources/js/app.js --}}
<link rel="manifest" href="/manifest.webmanifest">
<meta name="theme-color" content="#047843">
<link rel="apple-touch-icon" href="/icons/apple-touch-icon.png">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="AutoSwap">
<meta name="apple-mobile-web-app-status-bar-style" content="default">

<link rel="preconnect" href="https://fonts.bunny.net">
<link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600|bricolage-grotesque:600,700,800" rel="stylesheet" />

@vite(['resources/css/app.css', 'resources/js/app.js'])
@fluxAppearance

@stack('head')
