<section id="alerts" class="relative isolate scroll-mt-16 overflow-hidden bg-gradient-to-br from-brand-800 via-brand-900 to-brand-950 py-16 text-white sm:py-24" aria-labelledby="alerts-heading">
    <div class="absolute inset-0 -z-10 bg-road-grid opacity-50"></div>
    <div class="mx-auto grid max-w-7xl gap-12 px-4 sm:px-6 lg:grid-cols-2 lg:px-8">
        {{-- Car alerts --}}
        <div>
            <p class="mb-2 text-xs font-semibold tracking-[0.18em] text-brand-300 uppercase">Car alerts</p>
            <h2 id="alerts-heading" class="font-display text-3xl font-bold tracking-tight">Can't find it yet?</h2>
            <p class="mt-3 mb-8 max-w-lg text-brand-100/80">Tell us what you're looking for and we'll save your alert for when a matching car is listed.</p>
            <livewire:car-alert-form />
        </div>

        {{-- Install the app (PWA) --}}
        <div class="relative flex items-center" data-test="app-banner">
            @php($photo = \App\Support\DemoPhotos::section('app'))
            <div class="w-full overflow-hidden rounded-3xl border border-white/10 bg-white/5 backdrop-blur {{ $photo ? '' : 'p-8 sm:p-10' }}">
                @if ($photo)
                    <div class="relative aspect-[16/7] overflow-hidden">
                        <img src="{{ $photo['thumb'] }}" srcset="{{ $photo['thumb'] }} 400w, {{ $photo['url'] }} 1200w" sizes="(min-width: 1024px) 600px, 100vw"
                             alt="{{ $photo['alt'] }}" title="Photo: {{ $photo['name'] }} / Unsplash" width="400" height="175" loading="lazy" decoding="async"
                             class="size-full object-cover">
                        <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-brand-950/80 via-brand-950/10 to-transparent" aria-hidden="true"></div>
                        <x-photo-credit :name="$photo['name']" :profile="$photo['profile']" :source="$photo['source']" size="text-[10px]" class="absolute right-4 bottom-2 text-white/70" />
                    </div>
                @endif
                <div class="flex flex-col gap-8 sm:flex-row sm:items-center {{ $photo ? 'p-8 sm:p-10' : '' }}">
                    {{-- Phone mock (only without the photo) --}}
                    @unless ($photo)
                    <div class="mx-auto w-36 shrink-0 rounded-[2rem] border-4 border-white/20 bg-zinc-950 p-2 shadow-2xl sm:mx-0" aria-hidden="true">
                        <div class="mx-auto mb-2 h-1.5 w-12 rounded-full bg-white/20"></div>
                        <div class="space-y-2 rounded-2xl bg-zinc-900 p-2">
                            <div class="h-14 rounded-lg bg-gradient-to-br from-brand-500 to-brand-700"></div>
                            <div class="h-2 w-3/4 rounded bg-white/20"></div>
                            <div class="h-2 w-1/2 rounded bg-brand-400/60"></div>
                            <div class="h-14 rounded-lg bg-gradient-to-br from-amber-400 to-orange-600"></div>
                            <div class="h-2 w-2/3 rounded bg-white/20"></div>
                        </div>
                    </div>
                    @endunless
                    {{-- Installable web app (PWA): one-tap install on Android/desktop, Add to Home Screen steps on iPhone --}}
                    <div x-data="pwaInstall()">
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-brand-400/20 px-3 py-1 text-xs font-semibold text-brand-200">
                            <flux:icon.device-phone-mobile variant="micro" class="size-3.5" /> Free · no app store needed
                        </span>
                        <h3 class="mt-3 font-display text-2xl font-bold">Get the AutoSwap app</h3>
                        <p class="mt-2 text-sm text-brand-100/80">Add AutoSwap to your home screen: it opens full screen like an app, loads fast on slow networks and keeps your chats one tap away.</p>

                        <p x-show="installed" x-cloak class="mt-5 inline-flex items-center gap-2 text-sm font-semibold text-brand-200" data-test="app-installed">
                            <flux:icon.check-circle variant="mini" class="size-5" /> You're using the AutoSwap app
                        </p>
                        <button type="button" x-show="canInstall && ! installed" x-cloak x-on:click="install()" data-test="install-app"
                                class="mt-5 inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-sm font-semibold text-brand-900 transition hover:bg-brand-50">
                            <flux:icon.arrow-down-tray variant="mini" class="size-4" /> Install the app
                        </button>
                        <p x-show="isIos && ! installed" x-cloak class="mt-5 rounded-xl bg-white/10 px-4 py-3 text-sm text-brand-50" data-test="ios-install-steps">
                            On iPhone: tap <flux:icon.arrow-up-on-square variant="mini" class="inline size-4 align-text-bottom" /> <strong>Share</strong>, then <strong>Add to Home Screen</strong>.
                        </p>
                        <p x-show="! canInstall && ! isIos && ! installed" class="mt-5 text-sm text-brand-100/70" data-test="install-hint">
                            Open your browser menu and choose <strong>Install app</strong> or <strong>Add to Home screen</strong>.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
