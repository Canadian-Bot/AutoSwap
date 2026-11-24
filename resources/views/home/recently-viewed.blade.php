@if ($recentlyViewed->isNotEmpty())
    <section class="border-b border-zinc-200 bg-white py-8 dark:border-zinc-800 dark:bg-zinc-900/40" aria-labelledby="recent-heading" data-test="recently-viewed">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="mb-4 flex items-center gap-2">
                <flux:icon.clock variant="mini" class="size-5 text-zinc-400" />
                <h2 id="recent-heading" class="text-sm font-semibold text-zinc-900 dark:text-white">Recently viewed</h2>
            </div>
            <div class="scrollbar-none -mx-4 flex snap-x gap-3 overflow-x-auto px-4 pb-1">
                @foreach ($recentlyViewed as $car)
                    <a href="{{ route('cars.show', $car) }}" class="group flex w-64 shrink-0 snap-start items-center gap-3 rounded-xl border border-zinc-200 bg-white p-2 pr-4 transition hover:border-brand-600/40 dark:border-zinc-800 dark:bg-zinc-900">
                        <span class="block h-14 w-20 shrink-0 overflow-hidden rounded-lg bg-zinc-100 dark:bg-zinc-800">
                            @if ($car->coverThumbUrl())
                                <img src="{{ $car->coverThumbUrl() }}" alt="" class="size-full object-cover" loading="lazy" decoding="async">
                            @else
                                <x-car-placeholder :car="$car" class="size-full" />
                            @endif
                        </span>
                        <span class="min-w-0">
                            <span class="block truncate text-sm font-medium text-zinc-900 group-hover:text-brand-700 dark:text-white dark:group-hover:text-brand-400">{{ $car->title }}</span>
                            <x-naira :kobo="$car->price" class="text-sm text-zinc-500" />
                        </span>
                    </a>
                @endforeach
            </div>
        </div>
    </section>
@endif
