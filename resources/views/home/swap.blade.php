<section id="swap" class="relative isolate scroll-mt-16 overflow-hidden bg-brand-950 py-16 text-white sm:py-24" aria-labelledby="swap-heading">
    <div class="absolute inset-0 -z-10 bg-road-grid opacity-70"></div>
    <div class="absolute -top-40 -right-40 -z-10 size-[32rem] rounded-full bg-brand-500/20 blur-3xl"></div>

    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="mb-10 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div class="max-w-2xl">
                <p class="mb-2 text-xs font-semibold tracking-[0.18em] text-brand-300 uppercase">Swap showcase</p>
                <h2 id="swap-heading" class="font-display text-3xl font-bold tracking-tight sm:text-4xl">Trade your car, not your savings</h2>
                <p class="mt-3 text-brand-100/80">These sellers will take a car in exchange. Settle any difference with a cash top-up.</p>
            </div>
            <a href="{{ route('cars.index', ['open_to_swap' => 1]) }}" class="inline-flex shrink-0 items-center gap-1.5 text-sm font-semibold text-brand-300 hover:text-white">
                All {{ $stats['swap'] }} swap-ready cars <flux:icon.arrow-right variant="micro" class="size-4" />
            </a>
        </div>

        @if ($swapCars->isNotEmpty())
            <div class="scrollbar-none -mx-4 flex snap-x snap-mandatory gap-5 overflow-x-auto px-4 pb-4" data-test="swap-showcase">
                @foreach ($swapCars as $car)
                    <div class="flex w-72 shrink-0 snap-start flex-col">
                        <x-car-card :car="$car" compact class="flex-1" />
                        @if ($car->swap_preferences)
                            <p class="mt-2 line-clamp-2 px-1 text-xs text-brand-100/70">
                                <span class="font-semibold text-brand-200">Wants:</span> {{ $car->swap_preferences }}
                            </p>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif

        <div class="mt-14">
            <livewire:swap-value-checker />
        </div>
    </div>
</section>
