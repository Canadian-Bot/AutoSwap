<section class="py-16 sm:py-24" aria-label="Browse by state and verified dealers">
    <div class="mx-auto grid max-w-7xl gap-12 px-4 sm:px-6 lg:grid-cols-5 lg:px-8">
        {{-- Browse by state --}}
        <div class="lg:col-span-2">
            <x-section-heading eyebrow="Browse by state" title="Cars near you" class="!mb-6" />
            @php($maxState = max(1, (int) $states->max('total')))
            <ul class="space-y-2" data-test="states">
                @foreach ($states as $s)
                    <li>
                        <a href="{{ route('cars.index', ['state' => $s->state]) }}" class="group relative flex items-center justify-between overflow-hidden rounded-xl border border-zinc-200 bg-white px-4 py-3 transition hover:border-brand-600/40 dark:border-zinc-800 dark:bg-zinc-900">
                            <span class="absolute inset-y-0 left-0 bg-brand-50 transition-all group-hover:bg-brand-100 dark:bg-brand-400/10 dark:group-hover:bg-brand-400/15" style="width: {{ round($s->total / $maxState * 100) }}%"></span>
                            <span class="relative flex items-center gap-2 font-medium text-zinc-900 dark:text-white">
                                <flux:icon.map-pin variant="mini" class="size-4 text-brand-600 dark:text-brand-400" /> {{ $s->state }}
                            </span>
                            <span class="relative text-sm text-zinc-600 tabular-nums dark:text-zinc-400">{{ $s->total }} {{ Str::plural('car', $s->total) }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>

        {{-- Verified dealers --}}
        <div class="lg:col-span-3">
            <x-section-heading eyebrow="Verified dealers" title="Sellers we've checked"
                subtitle="Verified sellers have had their identity and business details confirmed by AutoSwap." class="!mb-6" />
            @if ($dealers->isEmpty())
                <p class="text-zinc-500">No verified sellers yet.</p>
            @else
                <div class="grid gap-4 sm:grid-cols-2" data-test="dealers">
                    @foreach ($dealers as $dealer)
                        <a href="{{ route('cars.index', ['seller' => $dealer->id]) }}" class="group flex items-center gap-4 rounded-2xl border border-zinc-200 bg-white p-4 transition hover:-translate-y-0.5 hover:border-brand-600/40 hover:shadow-lg dark:border-zinc-800 dark:bg-zinc-900">
                            <span class="flex size-12 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-brand-600 to-brand-800 font-display font-bold text-white">
                                {{ Str::upper(Str::substr($dealer->initials(), 0, 2)) }}
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="flex items-center gap-1.5">
                                    <span class="truncate font-semibold text-zinc-900 group-hover:text-brand-700 dark:text-white dark:group-hover:text-brand-400">{{ $dealer->name }}</span>
                                    <flux:icon.check-badge variant="mini" class="size-5 shrink-0 text-brand-600 dark:text-brand-400" aria-label="Verified" />
                                </span>
                                <span class="block text-xs text-zinc-500">Member since {{ $dealer->created_at->format('M Y') }}</span>
                            </span>
                            <span class="shrink-0 rounded-full bg-zinc-100 px-3 py-1 text-xs font-semibold text-zinc-700 dark:bg-zinc-800 dark:text-zinc-300">
                                {{ $dealer->listings_count }} {{ Str::plural('car', $dealer->listings_count) }}
                            </span>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</section>
