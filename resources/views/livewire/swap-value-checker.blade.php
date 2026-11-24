<div class="grid gap-8 lg:grid-cols-5">
    <div class="rounded-3xl border border-white/10 bg-white/5 p-6 backdrop-blur sm:p-8 lg:col-span-2">
        <h3 class="font-display text-xl font-bold text-white">Swap value checker</h3>
        <p class="mt-1 text-sm text-brand-100/80">Enter your car. We estimate its value and find cars open to swap within about ±30% of it.</p>

        <form wire:submit="check" class="mt-6 space-y-5 [&_[data-flux-label]]:text-white [&_[data-flux-error]]:text-rose-300">
            @include('partials.car-value-fields', ['prefix' => 'svc'])
            <flux:button type="submit" variant="primary" class="w-full" icon="arrows-right-left">
                <span wire:loading.remove wire:target="check">Find swap matches</span>
                <span wire:loading wire:target="check">Matching…</span>
            </flux:button>
        </form>
        <p class="mt-4 text-xs text-brand-100/60">Estimates use listings on AutoSwap. Final values depend on inspection and negotiation.</p>
    </div>

    <div class="lg:col-span-3" aria-live="polite">
        @if (! $checked)
            <div class="flex h-full min-h-64 flex-col items-center justify-center rounded-3xl border border-dashed border-white/15 p-8 text-center">
                <flux:icon.arrows-right-left class="size-10 text-brand-300/70" />
                <p class="mt-4 max-w-sm text-sm text-brand-100/70">Your estimated value and matching swap cars will appear here, with the cash top-up and who pays it.</p>
            </div>
        @elseif (! $estimate)
            <div class="rounded-3xl bg-white p-6 dark:bg-zinc-900" data-test="swap-not-enough">
                <h4 class="font-semibold text-zinc-900 dark:text-white">Not enough data yet</h4>
                <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">We can't estimate a {{ $year }} {{ $make }} {{ $model }} from current listings. You can still browse <a href="{{ route('cars.index', ['open_to_swap' => 1]) }}" class="font-medium text-brand-700 underline dark:text-brand-400">all cars open to swap</a>.</p>
            </div>
        @else
            <div class="rounded-3xl bg-white p-6 shadow-xl dark:bg-zinc-900" data-test="swap-result">
                <div class="flex flex-wrap items-end justify-between gap-3 border-b border-zinc-100 pb-4 dark:border-zinc-800">
                    <div>
                        <p class="text-xs font-semibold tracking-wider text-zinc-500 uppercase">Estimated value of your {{ $year }} {{ $make }} {{ $model }}</p>
                        <x-naira :kobo="$estimate['median']" class="mt-1 block font-display text-3xl font-bold text-zinc-900 dark:text-white" />
                    </div>
                    <p class="text-xs text-zinc-500">Range <x-naira :kobo="$estimate['low']" /> to <x-naira :kobo="$estimate['high']" /> · {{ $estimate['sample_size'] }} comparables</p>
                </div>

                @if ($this->matches->isEmpty())
                    <p class="py-8 text-center text-sm text-zinc-600 dark:text-zinc-400">No cars open to swap within ±30% of this value right now.</p>
                @else
                    <ul class="divide-y divide-zinc-100 dark:divide-zinc-800">
                        @foreach ($this->matches as $match)
                            @php($car = $match['car'])
                            <li class="flex items-center gap-4 py-3" wire:key="swap-match-{{ $car->id }}">
                                <a href="{{ route('cars.show', $car) }}" class="block h-14 w-20 shrink-0 overflow-hidden rounded-lg bg-zinc-100 dark:bg-zinc-800">
                                    @if ($car->coverThumbUrl())
                                        <img src="{{ $car->coverThumbUrl() }}" alt="" class="size-full object-cover" loading="lazy" decoding="async">
                                    @else
                                        <x-car-placeholder :car="$car" class="size-full" />
                                    @endif
                                </a>
                                <div class="min-w-0 flex-1">
                                    <a href="{{ route('cars.show', $car) }}" class="block truncate font-medium text-zinc-900 hover:text-brand-700 dark:text-white dark:hover:text-brand-400">{{ $car->title }}</a>
                                    <p class="text-xs text-zinc-500">{{ $car->city }}, {{ $car->state }} · <x-naira :kobo="$car->price" /></p>
                                </div>
                                <div class="shrink-0 text-right text-xs">
                                    @if ($match['topup']['direction'] === 'buyer_pays')
                                        <span class="block font-semibold text-amber-700 dark:text-amber-400">You add <x-naira :kobo="$match['topup']['amount']" /></span>
                                        <span class="text-zinc-500">estimated top-up</span>
                                    @elseif ($match['topup']['direction'] === 'seller_pays')
                                        <span class="block font-semibold text-brand-700 dark:text-brand-400">Seller adds <x-naira :kobo="$match['topup']['amount']" /></span>
                                        <span class="text-zinc-500">estimated top-up</span>
                                    @else
                                        <span class="font-semibold text-zinc-700 dark:text-zinc-300">Even swap</span>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
                <p class="mt-3 text-xs text-zinc-500">Top-ups are estimates based on our value estimate and the listed price.</p>
            </div>
        @endif
    </div>
</div>
