@php
    /** @var \App\Models\Car $car */
    $seller = $car->seller;
    $isSold = $car->isSold();
    $isReserved = $car->isReserved();
    $drop = $car->priceDropPercent();
    $guestHref = auth()->guest() ? route('login.intended', ['to' => route('cars.show', $car, absolute: false)]) : null;
    $canAct = ! $isOwner && ! $isSold;
    $whatsappSeller = $seller?->whatsappUrl("Hello, I'm interested in your {$car->title} listed on AutoSwap for ".$car->formattedPrice().'. '.route('cars.show', $car));
    $pageTitle = "{$car->title} for {$car->formattedPrice()} in {$car->city}, {$car->state}";
    $metaDescription = Str::limit("{$car->condition->label()} {$car->title}, ".number_format($car->mileage_km)." km, {$car->transmission->label()}, {$car->fuel_type}. ".$car->description, 155);
@endphp
<x-layouts.public :title="$pageTitle" :description="$metaDescription">
    @include('cars.partials.seo')

    <div class="mx-auto max-w-7xl px-4 pt-6 pb-28 sm:px-6 lg:px-8 lg:pb-16" data-test="car-detail">
        <nav class="mb-5 flex flex-wrap items-center gap-1.5 text-sm text-zinc-500" aria-label="Breadcrumb">
            <a href="{{ route('home') }}" class="hover:text-zinc-800 dark:hover:text-zinc-200">Home</a>
            <flux:icon.chevron-right variant="micro" class="size-3.5" />
            <a href="{{ route('cars.index') }}" class="hover:text-zinc-800 dark:hover:text-zinc-200">Cars</a>
            <flux:icon.chevron-right variant="micro" class="size-3.5" />
            <a href="{{ route('cars.index', ['make' => $car->make]) }}" class="hover:text-zinc-800 dark:hover:text-zinc-200">{{ $car->make }}</a>
            <flux:icon.chevron-right variant="micro" class="size-3.5" />
            <span class="text-zinc-800 dark:text-zinc-200" aria-current="page">{{ $car->model }}</span>
        </nav>

        @if ($isSold)
            <div class="mb-6 flex items-start gap-3 rounded-2xl border border-zinc-300 bg-zinc-100 p-4 dark:border-zinc-700 dark:bg-zinc-900" role="status" data-test="sold-banner">
                <flux:icon.check-badge class="size-6 shrink-0 text-zinc-500" />
                <div>
                    <p class="font-semibold text-zinc-900 dark:text-white">This car has been sold</p>
                    <p class="text-sm text-zinc-600 dark:text-zinc-400">It's no longer available. <a href="{{ route('cars.index', ['make' => $car->make, 'model' => $car->model]) }}" class="font-medium text-brand-700 underline dark:text-brand-400">See other {{ $car->make }} {{ $car->model }}s</a> or browse the similar cars below.</p>
                </div>
            </div>
        @endif

        @if ($car->isHidden())
            {{-- Only the owner and admins get here (CarPolicy::view). --}}
            @php($statusTone = match ($car->status) {
                \App\Enums\CarStatus::Rejected => 'border-red-200 bg-red-50 text-red-900 dark:border-red-400/20 dark:bg-red-400/10 dark:text-red-200',
                \App\Enums\CarStatus::Pending => 'border-amber-200 bg-amber-50 text-amber-900 dark:border-amber-400/20 dark:bg-amber-400/10 dark:text-amber-200',
                default => 'border-zinc-300 bg-zinc-100 text-zinc-800 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-200',
            })
            <div class="mb-6 flex items-start gap-3 rounded-2xl border p-4 text-sm {{ $statusTone }}" role="status" data-test="status-banner">
                <flux:icon.eye-slash class="size-5 shrink-0" />
                <div class="min-w-0 flex-1">
                    <p class="font-semibold">{{ $car->status->label() }} · not visible to buyers</p>
                    <p class="mt-0.5">
                        @switch($car->status)
                            @case(\App\Enums\CarStatus::Pending) Waiting for review{{ $car->submitted_at ? ' since '.$car->submitted_at->diffForHumans() : '' }}. It goes live once approved. @break
                            @case(\App\Enums\CarStatus::Rejected) Not approved: {{ $car->rejection_reason }} @break
                            @default This is a draft. Submit it for review when you're ready.
                        @endswitch
                    </p>
                    @if (! $isOwner && auth()->user()?->can('admin'))
                        <a href="{{ route('admin.listings') }}" class="mt-2 inline-flex items-center gap-1 font-semibold underline" data-test="admin-review-link">Review in Admin › Listings</a>
                    @endif
                </div>
            </div>
        @endif

        @if ($isOwner)
            <div class="mb-6 flex items-start gap-3 rounded-2xl border border-sky-200 bg-sky-50 p-4 text-sm text-sky-900 dark:border-sky-400/20 dark:bg-sky-400/10 dark:text-sky-200" data-test="owner-note">
                <flux:icon.information-circle class="size-5 shrink-0" />
                <p>This is your listing ({{ $car->status->label() }}). Buyers see offer, swap and payment buttons here. {{ number_format($car->views) }} views so far.</p>
            </div>
        @endif

        <div class="lg:grid lg:grid-cols-[minmax(0,1fr)_23rem] lg:gap-10">
            {{-- Gallery --}}
            <div class="lg:col-start-1">
                @include('cars.partials.gallery')
            </div>

            {{-- Sidebar: price, actions, seller --}}
            <aside class="mt-6 lg:col-start-2 lg:row-span-2 lg:row-start-1 lg:mt-0" aria-label="Price and actions">
                <div class="space-y-5 lg:sticky lg:top-24">
                    <div class="rounded-3xl border border-zinc-200 bg-white p-6 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
                        <div class="flex flex-wrap gap-1.5" data-test="badges">
                            <flux:badge size="sm" color="zinc">{{ $car->condition->label() }}</flux:badge>
                            @if ($isSold)
                                <flux:badge size="sm" color="zinc">Sold</flux:badge>
                            @elseif ($isReserved)
                                <flux:badge size="sm" color="amber">Reserved</flux:badge>
                            @endif
                            @if ($car->open_to_swap)
                                <flux:badge size="sm" color="green" icon="arrows-right-left">Open to swap</flux:badge>
                            @endif
                            @if ($drop)
                                <flux:badge size="sm" color="rose" icon="arrow-trending-down">Price drop {{ $drop }}%</flux:badge>
                            @endif
                            @if ($seller?->isVerifiedSeller())
                                <flux:badge size="sm" color="emerald" icon="check-badge">Verified seller</flux:badge>
                            @endif
                            @if ($seller?->isKycVerified())
                                <flux:badge size="sm" color="emerald" icon="shield-check">KYC Verified</flux:badge>
                            @endif
                        </div>

                        <h1 class="mt-4 font-display text-2xl leading-tight font-bold text-zinc-900 dark:text-white">{{ $car->title }}</h1>
                        <p class="mt-1 flex items-center gap-1 text-sm text-zinc-500"><flux:icon.map-pin variant="micro" class="size-4" /> {{ $car->city }}, {{ $car->state }}</p>

                        <div class="mt-5 flex flex-wrap items-baseline gap-x-3 gap-y-1">
                            <x-naira :kobo="$car->price" class="font-display text-3xl font-extrabold text-brand-700 dark:text-brand-400" data-test="price" />
                            @if ($drop)
                                <x-naira :kobo="$car->previous_price" class="text-zinc-400 line-through" data-test="previous-price" />
                                <span class="text-sm font-semibold text-rose-600 dark:text-rose-400">−{{ $drop }}%</span>
                            @endif
                        </div>

                        @if ($isReserved && ! $isOwner)
                            <div class="mt-4 rounded-xl bg-amber-50 p-3 text-sm text-amber-900 dark:bg-amber-400/10 dark:text-amber-200" data-test="reserved-note">
                                <p class="font-semibold">Reserved — deposit paid</p>
                                <p class="mt-0.5">Another buyer has paid a deposit, so payments are paused. You can still make an offer in case the sale falls through.</p>
                            </div>
                        @endif

                        <div class="mt-6" data-test="actions">
                            @include('cars.partials.actions')
                        </div>
                    </div>

                    {{-- Seller --}}
                    @if ($seller)
                        {{-- Keep PHP one-liners in this file: mixing one-line and block PHP directives confuses Blade's parser. --}}
                        @php($sellerKind = $seller->latestSellerApplication()?->seller_type === 'dealer' ? 'Dealer' : 'Seller')
                        @php($hasPhone = (bool) ($seller->phone ?: $seller->whatsapp))
                        <div class="rounded-3xl border border-zinc-200 bg-white p-6 dark:border-zinc-800 dark:bg-zinc-900" data-test="seller-card">
                            <p class="text-xs font-semibold tracking-wider text-zinc-500 uppercase" data-test="seller-kind">{{ $sellerKind }}</p>
                            <div class="mt-3 flex items-center gap-3">
                                <span class="flex size-12 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-brand-600 to-brand-800 font-display font-bold text-white">{{ Str::upper(Str::substr($seller->initials(), 0, 2)) }}</span>
                                <div class="min-w-0">
                                    <p class="flex items-center gap-1 truncate font-semibold text-zinc-900 dark:text-white">
                                        {{ $seller->name }}
                                        @if ($seller->isVerifiedSeller())
                                            <flux:icon.check-badge variant="mini" class="size-5 shrink-0 text-brand-600 dark:text-brand-400" />
                                            <span class="sr-only">Verified seller</span>
                                        @endif
                                        @if ($seller->isKycVerified())
                                            <flux:icon.shield-check variant="mini" class="size-5 shrink-0 text-emerald-600 dark:text-emerald-400" />
                                            <span class="sr-only">KYC Verified</span>
                                        @endif
                                    </p>
                                    <p class="text-xs text-zinc-500">Member since {{ $seller->created_at->format('M Y') }} · {{ $seller->active_listings_count }} active {{ Str::plural('listing', $seller->active_listings_count) }}</p>
                                </div>
                            </div>
                            <div class="mt-4 grid gap-2">
                                {{-- Call the seller/dealer directly: the number is fetched on tap, not printed in the page. --}}
                                @if ($hasPhone && ! $isOwner)
                                    <div x-data="{ phone: null, tel: null, loading: false, failed: false,
                                                  async reveal() {
                                                      this.loading = true; this.failed = false;
                                                      try {
                                                          const res = await fetch(@js(route('cars.phone', $car)), { headers: { Accept: 'application/json' } });
                                                          if (! res.ok) throw new Error();
                                                          ({ phone: this.phone, tel: this.tel } = await res.json());
                                                      } catch (e) { this.failed = true; } finally { this.loading = false; }
                                                  } }">
                                        <button type="button" x-show="! phone" x-on:click="reveal()" :disabled="loading" data-test="show-phone"
                                                class="inline-flex h-10 w-full items-center justify-center gap-2 rounded-lg bg-brand-600 px-3 text-sm font-semibold text-white transition hover:bg-brand-700 disabled:opacity-70">
                                            <flux:icon.phone variant="micro" class="size-4" />
                                            <span x-text="loading ? 'Loading…' : 'Show phone number'">Show phone number</span>
                                        </button>
                                        <a x-show="phone" x-cloak :href="tel" data-test="call-seller"
                                           class="inline-flex h-10 w-full items-center justify-center gap-2 rounded-lg bg-brand-600 px-3 text-sm font-semibold text-white transition hover:bg-brand-700">
                                            <flux:icon.phone variant="micro" class="size-4" /> Call <span x-text="phone" class="font-mono"></span>
                                        </a>
                                        <p x-show="failed" x-cloak class="mt-1 text-center text-xs text-red-600">Couldn't load the number. Try again in a minute.</p>
                                    </div>
                                @endif
                                <flux:button href="{{ route('cars.index', ['seller' => $seller->id]) }}" size="sm" icon="squares-2x2">View all listings from this {{ strtolower($sellerKind) }}</flux:button>
                                @if ($whatsappSeller && ! $isOwner)
                                    <a href="{{ $whatsappSeller }}" target="_blank" rel="noopener" data-test="seller-whatsapp"
                                       class="inline-flex h-8 items-center justify-center gap-2 rounded-lg bg-[#25D366] px-3 text-sm font-semibold text-white transition hover:brightness-95 focus-visible:ring-2 focus-visible:ring-[#25D366]/50 focus-visible:outline-none">
                                        <svg viewBox="0 0 24 24" class="size-4" fill="currentColor" aria-hidden="true"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2zm5.3 14.1c-.2.6-1.3 1.2-1.8 1.3-.5.1-1.1.1-1.8-.1-.4-.1-.9-.3-1.6-.6-2.8-1.2-4.6-4-4.7-4.2-.1-.2-1.1-1.5-1.1-2.9s.7-2.1 1-2.3c.2-.3.5-.4.7-.4h.5c.2 0 .4 0 .6.5l.8 2c.1.1.1.3 0 .5l-.3.5-.4.4c-.1.1-.3.3-.1.6.2.3.7 1.2 1.5 1.9 1 .9 1.9 1.2 2.2 1.3.3.1.4.1.6-.1l.8-1c.2-.3.4-.2.6-.1l1.9.9c.3.1.5.2.5.3.1.1.1.7-.1 1.3z"/></svg>
                                        Chat seller on WhatsApp
                                    </a>
                                @endif
                            </div>

                            @if (session('report_status'))
                                <p class="mt-4 rounded-xl bg-brand-50 p-3 text-sm text-brand-800 dark:bg-brand-400/10 dark:text-brand-300" role="status" data-test="report-thanks">{{ session('report_status') }}</p>
                            @elseif (! $isOwner)
                                <div class="mt-4 border-t border-zinc-100 pt-3 text-center dark:border-zinc-800">
                                    @auth
                                        <flux:modal.trigger name="report">
                                            <button type="button" class="inline-flex items-center gap-1 text-xs text-zinc-500 hover:text-red-600 dark:hover:text-red-400" data-test="report-link">
                                                <flux:icon.flag variant="micro" class="size-3.5" /> Report this listing or seller
                                            </button>
                                        </flux:modal.trigger>
                                    @else
                                        <a href="{{ $guestHref }}" class="inline-flex items-center gap-1 text-xs text-zinc-500 hover:text-red-600" data-test="report-link-guest">
                                            <flux:icon.flag variant="micro" class="size-3.5" /> Log in to report this listing
                                        </a>
                                    @endauth
                                </div>
                            @endif
                        </div>
                    @endif

                    <x-ad-slot placement="car_detail" variant="card"
                               :context="['make' => $car->make, 'model' => $car->model, 'city' => $car->city, 'state' => $car->state, 'price' => intdiv($car->price, 100)]" />
                </div>
            </aside>

            {{-- Details --}}
            <div class="mt-10 space-y-10 lg:col-start-1 lg:mt-8">
                <section aria-labelledby="specs-heading" data-test="specs">
                    <h2 id="specs-heading" class="font-display text-xl font-bold text-zinc-900 dark:text-white">Key specs</h2>
                    <dl class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3">
                        @foreach ([
                            ['calendar', 'Year', $car->year],
                            ['map', 'Mileage', number_format($car->mileage_km).' km'],
                            ['cog-6-tooth', 'Transmission', $car->transmission->label()],
                            ['fire', 'Fuel', $car->fuel_type],
                            ['truck', 'Body', $car->body_type],
                            ['swatch', 'Colour', $car->color ?: 'Not stated'],
                            ['sparkles', 'Condition', $car->condition->label()],
                            ['map-pin', 'Location', "{$car->city}, {$car->state}"],
                            ['finger-print', 'VIN', $car->maskedVin() ?? 'Not provided'],
                        ] as [$icon, $label, $value])
                            <div class="rounded-2xl border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-900">
                                <dt class="flex items-center gap-1.5 text-xs text-zinc-500"><flux:icon :icon="$icon" variant="micro" class="size-4" /> {{ $label }}</dt>
                                <dd class="mt-1 font-semibold break-words text-zinc-900 dark:text-white" @if ($label === 'VIN') data-test="vin" title="Full VIN is shared by the seller on request" @endif>{{ $value }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </section>

                @if ($car->description)
                    <section aria-labelledby="desc-heading">
                        <h2 id="desc-heading" class="font-display text-xl font-bold text-zinc-900 dark:text-white">Description</h2>
                        <p class="mt-3 leading-relaxed whitespace-pre-line text-zinc-700 dark:text-zinc-300">{{ $car->description }}</p>
                    </section>
                @endif

                @if ($car->open_to_swap)
                    <section class="relative overflow-hidden rounded-3xl bg-brand-950 p-6 text-white sm:p-8" aria-labelledby="swap-heading" data-test="swap-card">
                        <div class="absolute inset-0 bg-road-grid opacity-60"></div>
                        <div class="relative">
                            <p class="inline-flex items-center gap-1.5 rounded-full bg-brand-400/15 px-3 py-1 text-xs font-semibold text-brand-300"><flux:icon.arrows-right-left variant="micro" class="size-3.5" /> Open to swap</p>
                            <h2 id="swap-heading" class="mt-3 font-display text-xl font-bold">The seller will consider a swap</h2>
                            <p class="mt-2 text-brand-100/85">{{ $car->swap_preferences ?: 'No specific preferences given. Propose your car and a top-up if needed.' }}</p>
                            <p class="mt-4 text-sm text-brand-100/70">Not sure what your car is worth? <a href="{{ route('home') }}#swap" class="font-semibold text-brand-200 underline">Use the swap value checker</a>.</p>
                        </div>
                    </section>
                @endif

                <div class="grid gap-6 md:grid-cols-2">
                    <section class="rounded-3xl border border-zinc-200 bg-white p-6 dark:border-zinc-800 dark:bg-zinc-900" aria-labelledby="safety-heading" data-test="safety">
                        <h2 id="safety-heading" class="flex items-center gap-2 font-display text-lg font-bold text-zinc-900 dark:text-white"><flux:icon.shield-check class="size-5 text-brand-600 dark:text-brand-400" /> Buy safely</h2>
                        <ul class="mt-4 space-y-2.5 text-sm text-zinc-600 dark:text-zinc-400">
                            <li class="flex gap-2"><flux:icon.check variant="mini" class="size-5 shrink-0 text-brand-600 dark:text-brand-400" /> Inspect the car in daylight with a mechanic you trust.</li>
                            <li class="flex gap-2"><flux:icon.check variant="mini" class="size-5 shrink-0 text-brand-600 dark:text-brand-400" /> Match the VIN on the papers, dashboard and door pillar.</li>
                            <li class="flex gap-2"><flux:icon.check variant="mini" class="size-5 shrink-0 text-brand-600 dark:text-brand-400" /> Pay through AutoSwap with Paystack, never cash to a stranger.</li>
                        </ul>
                        <a href="{{ route('guides.index') }}" class="mt-4 inline-flex items-center gap-1 text-sm font-semibold text-brand-700 dark:text-brand-400">Read our buying guides <flux:icon.arrow-right variant="micro" class="size-4" /></a>
                    </section>

                    @include('cars.partials.loan')
                </div>
            </div>
        </div>

        @if ($moreFromSeller->isNotEmpty())
            <section class="mt-16" aria-labelledby="more-heading" data-test="more-from-seller">
                <x-section-heading id="more-heading" :title="'More from '.$seller->name" :href="route('cars.index', ['seller' => $seller->id])" link-label="All their cars" />
                <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($moreFromSeller as $c)
                        <x-car-card :car="$c" compact />
                    @endforeach
                </div>
            </section>
        @endif

        @if ($similar->isNotEmpty())
            <section class="mt-16" aria-labelledby="similar-heading" data-test="similar">
                <x-section-heading id="similar-heading" title="Similar cars" :href="route('cars.index', ['body_type' => $car->body_type])" link-label="More {{ $car->body_type }}s" />
                <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($similar as $c)
                        <x-car-card :car="$c" compact />
                    @endforeach
                </div>
            </section>
        @endif
    </div>

    {{-- Mobile bottom action bar --}}
    <div class="fixed inset-x-0 bottom-0 z-30 border-t border-zinc-200 bg-white/95 px-4 py-3 backdrop-blur lg:hidden dark:border-zinc-800 dark:bg-zinc-950/95" data-test="mobile-action-bar">
        <div class="mx-auto flex max-w-xl items-center gap-3">
            <div class="min-w-0 flex-1">
                <x-naira :kobo="$car->price" class="block truncate font-display text-lg font-bold text-zinc-900 dark:text-white" />
                <p class="truncate text-xs text-zinc-500">{{ $isSold ? 'Sold' : ($isReserved ? 'Reserved' : 'Deposit '.\App\Support\Naira::format($depositAmount)) }}</p>
            </div>
            @if ($isOwner)
                <flux:button disabled size="sm" icon="pencil-square">Edit (soon)</flux:button>
            @elseif ($isSold)
                <flux:button disabled size="sm">Sold</flux:button>
            @else
                {{-- Sized so price + both buttons fit a 375px screen --}}
                <div class="w-20 shrink-0 sm:w-28"><x-car-action modal="make-offer" :guest-href="$guestHref" size="sm">Offer</x-car-action></div>
                <div class="w-28 shrink-0 sm:w-32"><x-car-action modal="pay-deposit" :guest-href="$guestHref" :disabled="$isReserved" variant="primary" size="sm">Pay deposit</x-car-action></div>
            @endif
        </div>
    </div>

    @if (auth()->check() && $canAct)
        @include('cars.partials.modals')

        @if (auth()->check() && ! $isOwner && $seller)
            <flux:modal name="report" class="w-full max-w-md" data-test="modal-report">
                <form method="POST" action="{{ route('reports.store') }}" class="space-y-5"
                      x-data="{ target: '{{ old('target_type', 'car') }}' }">
                    @csrf
                    <div>
                        <flux:heading size="lg">Report a problem</flux:heading>
                        <flux:subheading>Reports are private. Our team reviews every one.</flux:subheading>
                    </div>

                    <fieldset class="space-y-2">
                        <legend class="mb-1 text-sm font-medium text-zinc-800 dark:text-white">What are you reporting?</legend>
                        <label class="flex items-center gap-2 text-sm"><input type="radio" name="target_type" value="car" x-model="target" class="accent-brand-600"> This listing ({{ $car->title }})</label>
                        <label class="flex items-center gap-2 text-sm"><input type="radio" name="target_type" value="user" x-model="target" class="accent-brand-600"> The seller ({{ $seller->name }})</label>
                        <input type="hidden" name="target_id" :value="target === 'car' ? {{ $car->id }} : {{ $seller->id }}" value="{{ $car->id }}">
                    </fieldset>

                    <flux:select name="reason" label="Reason" required>
                        @foreach (\App\Models\Report::REASONS as $value => $label)
                            <flux:select.option value="{{ $value }}" :selected="old('reason') === $value">{{ $label }}</flux:select.option>
                        @endforeach
                    </flux:select>
                    <flux:textarea name="details" label="Details (optional)" rows="3" placeholder="What happened? Include anything that helps us check, e.g. the seller asked for payment outside AutoSwap.">{{ old('details') }}</flux:textarea>
                    @error('details') <p class="text-sm text-red-600">{{ $message }}</p> @enderror

                    <div class="flex justify-end gap-2">
                        <flux:modal.close><flux:button variant="ghost">Cancel</flux:button></flux:modal.close>
                        <flux:button type="submit" variant="danger" icon="flag">Send report</flux:button>
                    </div>
                </form>
            </flux:modal>
            @if ($errors->hasAny(['reason', 'details', 'target_type', 'target_id']))
                {{-- Re-open the form after a failed submission so the error is visible. --}}
                <div x-data x-init="$nextTick(() => $flux.modal('report').show())"></div>
            @endif
        @endif
    @endif

    {{-- Toast for "coming soon" actions --}}
    <div x-data="{ show: false, message: '', t: null }"
         x-on:notify.window="message = $event.detail.message; show = true; clearTimeout(t); t = setTimeout(() => show = false, 4500)"
         class="pointer-events-none fixed inset-x-0 bottom-24 z-[70] flex justify-center px-4 lg:bottom-8" role="status" aria-live="polite">
        <div x-show="show" x-cloak x-transition.opacity.duration.200ms
             class="pointer-events-auto flex max-w-md items-start gap-3 rounded-2xl bg-zinc-900 px-5 py-4 text-sm text-white shadow-2xl ring-1 ring-white/10 dark:bg-white dark:text-zinc-900" data-test="toast">
            <flux:icon.sparkles variant="mini" class="mt-0.5 size-5 shrink-0 text-brand-400 dark:text-brand-600" />
            <p x-text="message"></p>
            <button type="button" x-on:click="show = false" class="ml-2 opacity-70 hover:opacity-100" aria-label="Dismiss"><flux:icon.x-mark variant="micro" class="size-4" /></button>
        </div>
    </div>
</x-layouts.public>
