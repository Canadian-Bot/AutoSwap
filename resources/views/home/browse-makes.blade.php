<section class="py-16 sm:py-20" aria-labelledby="makes-heading">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <x-section-heading id="makes-heading" eyebrow="Browse by make" title="Popular makes right now" :href="route('cars.index')" link-label="All cars" />

        @if ($makes->isEmpty())
            <p class="text-zinc-500">No cars listed yet.</p>
        @else
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5" data-test="makes">
                @foreach ($makes as $m)
                    @php([$from, $to] = \App\Support\CarCoverSvg::palette($m->make))
                    <a href="{{ route('cars.index', ['make' => $m->make]) }}"
                       class="group flex items-center gap-3 rounded-2xl border border-zinc-200 bg-white p-4 transition hover:-translate-y-0.5 hover:border-brand-600/40 hover:shadow-lg dark:border-zinc-800 dark:bg-zinc-900 dark:hover:border-brand-400/40">
                        <span class="flex size-11 shrink-0 items-center justify-center rounded-xl font-display text-sm font-bold text-white shadow-inner"
                              style="background: linear-gradient(135deg, {{ $from }}, {{ $to }})" aria-hidden="true">
                            {{ Str::upper(Str::substr(str_replace(['-', ' '], '', $m->make), 0, 2)) }}
                        </span>
                        <span class="min-w-0">
                            <span class="block truncate font-semibold text-zinc-900 group-hover:text-brand-700 dark:text-white dark:group-hover:text-brand-400">{{ $m->make }}</span>
                            <span class="text-xs text-zinc-500">{{ $m->total }} {{ Str::plural('car', $m->total) }}</span>
                        </span>
                    </a>
                @endforeach
            </div>
        @endif
    </div>
</section>
