@props(['title' => null, 'description' => null])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head', ['title' => $title, 'description' => $description])
    </head>
    <body class="min-h-screen bg-zinc-50 text-zinc-900 antialiased dark:bg-zinc-950 dark:text-zinc-100">
        <a href="#main" class="sr-only z-50 rounded-lg bg-brand-700 px-4 py-2 text-white focus:not-sr-only focus:fixed focus:top-3 focus:left-3">Skip to content</a>

        {{-- Header --}}
        <header x-data="{ open: false }" class="sticky top-0 z-40 border-b border-zinc-200/70 bg-white/80 backdrop-blur-xl dark:border-zinc-800/80 dark:bg-zinc-950/75">
            <div class="mx-auto flex h-16 max-w-7xl items-center gap-6 px-4 sm:px-6 lg:px-8">
                <a href="{{ route('home') }}" class="flex shrink-0 items-center gap-2" aria-label="{{ config('app.name') }} home">
                    <x-app-logo />
                </a>

                <nav class="hidden items-center gap-1 text-sm font-medium md:flex" aria-label="Main">
                    <a href="{{ route('cars.index') }}" class="rounded-lg px-3 py-2 text-zinc-600 hover:bg-zinc-100 hover:text-zinc-900 dark:text-zinc-300 dark:hover:bg-zinc-800 dark:hover:text-white">Buy a car</a>
                    <a href="{{ route('home') }}#swap" class="rounded-lg px-3 py-2 text-zinc-600 hover:bg-zinc-100 hover:text-zinc-900 dark:text-zinc-300 dark:hover:bg-zinc-800 dark:hover:text-white">Swap</a>
                    <a href="{{ route('home') }}#tools" class="rounded-lg px-3 py-2 text-zinc-600 hover:bg-zinc-100 hover:text-zinc-900 dark:text-zinc-300 dark:hover:bg-zinc-800 dark:hover:text-white">Price guide</a>
                    <a href="{{ route('guides.index') }}" class="rounded-lg px-3 py-2 text-zinc-600 hover:bg-zinc-100 hover:text-zinc-900 dark:text-zinc-300 dark:hover:bg-zinc-800 dark:hover:text-white">Guides</a>
                    <a href="{{ route('about') }}" class="rounded-lg px-3 py-2 text-zinc-600 hover:bg-zinc-100 hover:text-zinc-900 dark:text-zinc-300 dark:hover:bg-zinc-800 dark:hover:text-white">About</a>
                </nav>

                <div class="ml-auto flex items-center gap-2">
                    {{-- Theme toggle: light / dark (system preference is the default) --}}
                    <button type="button" x-data
                            x-on:click="$flux.dark = ! $flux.dark"
                            class="inline-flex size-9 items-center justify-center rounded-lg text-zinc-500 hover:bg-zinc-100 hover:text-zinc-900 dark:text-zinc-400 dark:hover:bg-zinc-800 dark:hover:text-white"
                            aria-label="Toggle dark mode">
                        <flux:icon.moon variant="mini" class="size-5 dark:hidden" />
                        <flux:icon.sun variant="mini" class="hidden size-5 dark:block" />
                    </button>

                    {{-- Sell: guests are sent to log in and then back to /sell. --}}
                    <a href="{{ route('sell.start') }}" class="hidden items-center gap-1.5 rounded-lg border border-brand-600/30 px-3 py-1.5 text-sm font-semibold text-brand-700 hover:bg-brand-50 md:inline-flex dark:border-brand-400/30 dark:text-brand-300 dark:hover:bg-brand-400/10" data-test="header-sell">
                        <flux:icon.plus variant="micro" class="size-4" /> Sell
                    </a>

                    @auth
                        {{-- Visibility is set on wrappers: flux:button's own inline-flex class would override a "hidden" class on the button. --}}
                        <span class="sm:hidden" data-test="header-dashboard-icon"><flux:button href="{{ route('dashboard') }}" variant="primary" size="sm" icon="squares-2x2" square aria-label="Dashboard" /></span>
                        <span class="hidden sm:inline-flex"><flux:button href="{{ route('dashboard') }}" variant="primary" size="sm" icon="squares-2x2">Dashboard</flux:button></span>
                    @else
                        <a href="{{ route('login') }}" class="hidden rounded-lg px-3 py-2 text-sm font-medium text-zinc-700 hover:bg-zinc-100 sm:inline-block dark:text-zinc-200 dark:hover:bg-zinc-800">Log in</a>
                        @if (Route::has('register'))
                            <span class="hidden sm:inline-flex"><flux:button href="{{ route('register') }}" variant="primary" size="sm">Register</flux:button></span>
                        @endif
                    @endauth

                    <button type="button" x-on:click="open = !open" class="inline-flex size-9 items-center justify-center rounded-lg text-zinc-600 hover:bg-zinc-100 md:hidden dark:text-zinc-300 dark:hover:bg-zinc-800"
                            :aria-expanded="open.toString()" aria-controls="mobile-nav" aria-label="Open menu">
                        <flux:icon.bars-3 x-show="!open" class="size-6" />
                        <flux:icon.x-mark x-show="open" x-cloak class="size-6" />
                    </button>
                </div>
            </div>

            {{-- Mobile menu --}}
            <nav id="mobile-nav" x-show="open" x-cloak x-transition.origin.top class="border-t border-zinc-200 bg-white px-4 py-4 md:hidden dark:border-zinc-800 dark:bg-zinc-950" aria-label="Mobile">
                <div class="grid gap-1 text-sm font-medium">
                    <a href="{{ route('cars.index') }}" class="rounded-lg px-3 py-2.5 hover:bg-zinc-100 dark:hover:bg-zinc-800">Buy a car</a>
                    <a href="{{ route('home') }}#swap" x-on:click="open = false" class="rounded-lg px-3 py-2.5 hover:bg-zinc-100 dark:hover:bg-zinc-800">Swap</a>
                    <a href="{{ route('home') }}#tools" x-on:click="open = false" class="rounded-lg px-3 py-2.5 hover:bg-zinc-100 dark:hover:bg-zinc-800">Price guide</a>
                    <a href="{{ route('guides.index') }}" class="rounded-lg px-3 py-2.5 hover:bg-zinc-100 dark:hover:bg-zinc-800">Guides</a>
                    <a href="{{ route('about') }}" class="rounded-lg px-3 py-2.5 hover:bg-zinc-100 dark:hover:bg-zinc-800">About</a>
                    <a href="{{ route('sell.start') }}" class="rounded-lg px-3 py-2.5 font-semibold text-brand-700 hover:bg-zinc-100 dark:text-brand-300 dark:hover:bg-zinc-800" data-test="mobile-sell">Sell your car</a>
                    <div class="mt-2 grid grid-cols-2 gap-2 border-t border-zinc-200 pt-3 dark:border-zinc-800">
                        @auth
                            <flux:button href="{{ route('dashboard') }}" variant="primary" class="col-span-2">Dashboard</flux:button>
                        @else
                            <flux:button href="{{ route('login') }}">Log in</flux:button>
                            <flux:button href="{{ route('register') }}" variant="primary">Register</flux:button>
                        @endauth
                    </div>
                </div>
            </nav>
        </header>

        <main id="main">
            {{ $slot }}
        </main>

        {{-- Footer --}}
        <footer class="border-t border-zinc-200 bg-white dark:border-zinc-800 dark:bg-zinc-950">
            <div class="mx-auto grid max-w-7xl gap-10 px-4 py-14 sm:px-6 md:grid-cols-2 lg:grid-cols-5 lg:px-8">
                <div class="lg:col-span-2">
                    <a href="{{ route('home') }}" class="inline-flex items-center gap-2"><x-app-logo /></a>
                    <p class="mt-4 max-w-sm text-sm leading-relaxed text-zinc-600 dark:text-zinc-400">
                        Buy, sell and swap cars across Nigeria's 36 states and the FCT. Reserve with a deposit, pay in naira through Paystack, and keep every conversation in one place.
                    </p>
                    <p class="mt-4 inline-flex items-center gap-2 rounded-full border border-zinc-200 px-3 py-1 text-xs text-zinc-600 dark:border-zinc-800 dark:text-zinc-400">
                        <flux:icon.lock-closed variant="micro" class="size-3.5 text-brand-600" /> Secure payments by Paystack
                    </p>
                    @if (filled(config('autoswap.support_email')) || filled(config('autoswap.support_phone')))
                        <ul class="mt-4 space-y-1.5 text-sm text-zinc-600 dark:text-zinc-400" data-test="footer-contact">
                            @if (filled(config('autoswap.support_email')))
                                <li class="flex items-center gap-2"><flux:icon.envelope variant="micro" class="size-4" /><a class="hover:text-brand-700 dark:hover:text-brand-400" href="mailto:{{ config('autoswap.support_email') }}">{{ config('autoswap.support_email') }}</a></li>
                            @endif
                            @if (filled(config('autoswap.support_phone')))
                                <li class="flex items-center gap-2"><flux:icon.phone variant="micro" class="size-4" /><a class="hover:text-brand-700 dark:hover:text-brand-400" href="tel:{{ preg_replace('/[^0-9+]/', '', config('autoswap.support_phone')) }}">{{ config('autoswap.support_phone') }}</a></li>
                            @endif
                        </ul>
                    @endif
                </div>
                <div>
                    <h3 class="text-sm font-semibold text-zinc-900 dark:text-white">Marketplace</h3>
                    <ul class="mt-4 space-y-2.5 text-sm text-zinc-600 dark:text-zinc-400">
                        <li><a class="hover:text-brand-700 dark:hover:text-brand-400" href="{{ route('cars.index') }}">Browse cars</a></li>
                        <li><a class="hover:text-brand-700 dark:hover:text-brand-400" href="{{ route('cars.index', ['open_to_swap' => 1]) }}">Cars open to swap</a></li>
                        <li><a class="hover:text-brand-700 dark:hover:text-brand-400" href="{{ route('cars.index', ['condition' => 'brand_new']) }}">Brand new cars</a></li>
                        <li><a class="hover:text-brand-700 dark:hover:text-brand-400" href="{{ route('sell.start') }}">Sell your car</a></li>
                    </ul>
                </div>
                <div>
                    <h3 class="text-sm font-semibold text-zinc-900 dark:text-white">Tools &amp; guides</h3>
                    <ul class="mt-4 space-y-2.5 text-sm text-zinc-600 dark:text-zinc-400">
                        <li><a class="hover:text-brand-700 dark:hover:text-brand-400" href="{{ route('home') }}#tools">What is my car worth?</a></li>
                        <li><a class="hover:text-brand-700 dark:hover:text-brand-400" href="{{ route('home') }}#swap">Swap value checker</a></li>
                        <li><a class="hover:text-brand-700 dark:hover:text-brand-400" href="{{ route('home') }}#tools">Car loan calculator</a></li>
                        <li><a class="hover:text-brand-700 dark:hover:text-brand-400" href="{{ route('guides.index') }}">Buying guides</a></li>
                        <li><a class="hover:text-brand-700 dark:hover:text-brand-400" href="{{ route('about') }}">About AutoSwap</a></li>
                    </ul>
                </div>
                <div>
                    <h3 class="text-sm font-semibold text-zinc-900 dark:text-white">Account</h3>
                    <ul class="mt-4 space-y-2.5 text-sm text-zinc-600 dark:text-zinc-400">
                        @auth
                            <li><a class="hover:text-brand-700 dark:hover:text-brand-400" href="{{ route('dashboard') }}">Dashboard</a></li>
                            <li><a class="hover:text-brand-700 dark:hover:text-brand-400" href="{{ route('settings.profile') }}">Settings</a></li>
                        @else
                            <li><a class="hover:text-brand-700 dark:hover:text-brand-400" href="{{ route('login') }}">Log in</a></li>
                            <li><a class="hover:text-brand-700 dark:hover:text-brand-400" href="{{ route('register') }}">Create an account</a></li>
                        @endauth
                        <li><a class="hover:text-brand-700 dark:hover:text-brand-400" href="{{ route('home') }}#alerts">Car alerts</a></li>
                    </ul>
                </div>
            </div>
            <div class="border-t border-zinc-200 dark:border-zinc-800">
                <div class="mx-auto flex max-w-7xl flex-col gap-2 px-4 py-6 text-xs text-zinc-500 sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-8">
                    <p>&copy; {{ now()->year }} {{ config('app.name') }}. All prices in Nigerian Naira (₦).</p>
                    <p>
                        Estimates and calculators on this site are guides, not offers or appraisals.
                        <span class="mx-1 text-zinc-300 dark:text-zinc-700" aria-hidden="true">·</span>
                        <a href="{{ route('photo-credits') }}" class="font-medium text-zinc-600 underline-offset-2 hover:text-brand-700 hover:underline dark:text-zinc-400 dark:hover:text-brand-400">Photo credits</a>
                    </p>
                </div>
            </div>
        </footer>

        {{-- Floating WhatsApp support button (hidden when AUTOSWAP_WHATSAPP is empty) --}}
        @php($siteWhatsapp = \App\Support\WhatsApp::site('Hello AutoSwap, I need help with'))
        @php($liveChatOn = config('autoswap.live_chat.enabled') && filled(config('autoswap.live_chat.code')))
        @if ($siteWhatsapp)
            {{-- Live chat widgets sit bottom-right, so WhatsApp moves left when one is on. --}}
            <a href="{{ $siteWhatsapp }}" target="_blank" rel="noopener"
               class="fixed {{ $liveChatOn ? 'left-5' : 'right-5' }} bottom-5 z-50 inline-flex items-center gap-2 rounded-full bg-[#25D366] py-3 pr-5 pl-4 font-semibold text-white shadow-lg shadow-black/20 transition hover:-translate-y-0.5 hover:shadow-xl focus:ring-4 focus:ring-[#25D366]/40 focus:outline-none"
               aria-label="Chat with AutoSwap on WhatsApp" data-test="whatsapp-float">
                <svg viewBox="0 0 24 24" class="size-6" fill="currentColor" aria-hidden="true"><path d="M17.5 14.4c-.3-.1-1.8-.9-2-1-.3-.1-.5-.1-.7.1-.2.3-.8 1-.9 1.2-.2.2-.3.2-.6.1-.3-.1-1.3-.5-2.4-1.5-.9-.8-1.5-1.8-1.7-2.1-.2-.3 0-.5.1-.6l.4-.5c.2-.2.2-.3.3-.5.1-.2 0-.4 0-.5l-.9-2.2c-.2-.6-.5-.5-.7-.5h-.6c-.2 0-.5.1-.8.4-.3.3-1 1-1 2.5s1.1 2.9 1.2 3.1c.1.2 2.1 3.2 5.1 4.5.7.3 1.3.5 1.7.6.7.2 1.4.2 1.9.1.6-.1 1.8-.7 2-1.4.2-.7.2-1.3.2-1.4-.1-.1-.3-.2-.6-.3zM12 21.8c-1.8 0-3.5-.5-5-1.4l-.4-.2-3.7 1 1-3.6-.2-.4A9.8 9.8 0 1 1 12 21.8zm8.4-18.2A11.8 11.8 0 0 0 1.7 17.8L0 24l6.3-1.7a11.8 11.8 0 0 0 5.7 1.4A11.8 11.8 0 0 0 20.4 3.6z"/></svg>
                <span class="hidden sm:inline">Chat with us</span>
            </a>
        @endif

        @stack('scripts')
        @fluxScripts
        <x-live-chat />
    </body>
</html>
