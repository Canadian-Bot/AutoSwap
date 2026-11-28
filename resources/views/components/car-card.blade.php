@props(['car', 'compact' => false])
@php
    /** @var \App\Models\Car $car */
    $image = $car->cover();
    // Cards always use the small thumbnail (falls back to the full image for uploads without one).
    $cover = $image?->thumb_url;
    $isPhoto = $image && ! str_ends_with(strtolower($image->path), '.svg');
    $drop = $car->priceDropPercent();
@endphp
{{-- Inside a `group/results` wrapper with data-view="list", the card switches to a horizontal row (sm and up). --}}
<article {{ $attributes->class('group relative flex flex-col overflow-hidden rounded-2xl border border-zinc-200 bg-white shadow-sm transition duration-300 hover:-translate-y-1 hover:border-brand-600/40 hover:shadow-xl hover:shadow-brand-900/10 sm:group-data-[view=list]/results:flex-row dark:border-zinc-800 dark:bg-zinc-900 dark:hover:border-brand-400/40 dark:hover:shadow-black/40') }}>
    <a href="{{ route('cars.show', $car) }}" class="relative block aspect-[3/2] overflow-hidden bg-zinc-100 sm:group-data-[view=list]/results:w-72 sm:group-data-[view=list]/results:shrink-0 dark:bg-zinc-800" aria-label="{{ $car->title }}">
        @if ($cover)
            <img src="{{ $cover }}" alt="{{ $image->alt ?: $car->title }}" loading="lazy" decoding="async" width="400" height="267"
                 class="size-full object-cover transition duration-500 group-hover:scale-105" data-test="car-card-image">
            @if ($isPhoto)
                {{-- Light scrims keep the badges and the condition chip readable on bright photos --}}
                <div class="pointer-events-none absolute inset-x-0 top-0 h-16 bg-gradient-to-b from-black/35 to-transparent" aria-hidden="true"></div>
                <div class="pointer-events-none absolute inset-x-0 bottom-0 h-12 bg-gradient-to-t from-black/30 to-transparent" aria-hidden="true"></div>
            @endif
        @else
            <x-car-placeholder :car="$car" class="size-full transition duration-500 group-hover:scale-105" />
        @endif

        {{-- Badges (top-left) --}}
        <div class="absolute top-3 left-3 flex flex-wrap gap-1.5">
            @if ($car->isReserved())
                <span class="rounded-full bg-amber-400 px-2.5 py-1 text-[11px] font-bold tracking-wide text-amber-950 uppercase shadow">Reserved</span>
            @endif
            @if ($drop)
                <span class="inline-flex items-center gap-1 rounded-full bg-rose-600 px-2.5 py-1 text-[11px] font-bold text-white shadow">
                    <flux:icon.arrow-trending-down variant="micro" class="size-3.5" /> Price drop {{ $drop }}%
                </span>
            @endif
            @if ($car->open_to_swap)
                <span class="inline-flex items-center gap-1 rounded-full bg-white/95 px-2.5 py-1 text-[11px] font-semibold text-brand-800 shadow dark:bg-zinc-950/90 dark:text-brand-300">
                    <flux:icon.arrows-right-left variant="micro" class="size-3.5" /> Swap
                </span>
            @endif
            @if ($car->isCurrentlyFeatured())
                <span class="inline-flex items-center gap-1 rounded-full bg-amber-500 px-2.5 py-1 text-[11px] font-bold text-white shadow">
                    <flux:icon.star variant="micro" class="size-3.5" /> Featured
                </span>
            @endif
            @if ($car->relationLoaded('seller') && $car->seller?->isKycVerified())
                <span class="inline-flex items-center gap-1 rounded-full bg-emerald-500 px-2.5 py-1 text-[11px] font-bold text-white shadow">
                    <flux:icon.shield-check variant="micro" class="size-3.5" /> KYC Verified
                </span>
            @endif
        </div>

        <span class="absolute right-3 bottom-3 rounded-md bg-zinc-950/70 px-2 py-0.5 text-[11px] font-medium text-white backdrop-blur">
            {{ $car->condition->shortLabel() }}
        </span>
    </a>

    <div class="flex flex-1 flex-col gap-3 p-4">
        <div class="flex items-start justify-between gap-3">
            <h3 class="font-display text-base leading-snug font-semibold text-zinc-900 dark:text-white">
                <a href="{{ route('cars.show', $car) }}" class="after:absolute after:inset-0 focus:outline-none">{{ $car->title }}</a>
            </h3>
        </div>

        <div class="flex items-baseline gap-2">
            <x-naira :kobo="$car->price" class="font-display text-xl font-bold text-brand-700 dark:text-brand-400" />
            @if ($drop)
                <x-naira :kobo="$car->previous_price" class="text-sm text-zinc-400 line-through" />
            @endif
        </div>

        @unless ($compact)
            <dl class="grid grid-cols-3 gap-2 text-xs text-zinc-600 dark:text-zinc-400">
                <div class="rounded-lg bg-zinc-50 px-2 py-1.5 text-center dark:bg-zinc-800/70">
                    <dt class="sr-only">Mileage</dt>
                    <dd class="truncate">{{ number_format($car->mileage_km) }} km</dd>
                </div>
                <div class="rounded-lg bg-zinc-50 px-2 py-1.5 text-center dark:bg-zinc-800/70">
                    <dt class="sr-only">Transmission</dt>
                    <dd class="truncate">{{ $car->transmission->label() }}</dd>
                </div>
                <div class="rounded-lg bg-zinc-50 px-2 py-1.5 text-center dark:bg-zinc-800/70">
                    <dt class="sr-only">Fuel</dt>
                    <dd class="truncate">{{ $car->fuel_type }}</dd>
                </div>
            </dl>
        @endunless

        <div class="mt-auto flex items-center justify-between gap-2 border-t border-zinc-100 pt-3 text-xs text-zinc-500 dark:border-zinc-800 dark:text-zinc-400">
            <span class="inline-flex min-w-0 items-center gap-1">
                <flux:icon.map-pin variant="micro" class="size-3.5 shrink-0" />
                <span class="truncate">{{ $car->city }}, {{ $car->state }}</span>
            </span>
            @if ($car->relationLoaded('seller') && $car->seller?->isVerifiedSeller())
                <span class="relative z-10 inline-flex shrink-0 items-center gap-1 font-medium text-brand-700 dark:text-brand-400" title="AutoSwap verified seller">
                    <flux:icon.check-badge variant="micro" class="size-4" /> Verified seller
                </span>
            @endif
        </div>
    </div>
</article>
