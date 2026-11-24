<section class="py-16 sm:py-24" aria-labelledby="how-heading">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-2xl text-center">
            <p class="mb-2 text-xs font-semibold tracking-[0.18em] text-brand-700 uppercase dark:text-brand-400">How it works</p>
            <h2 id="how-heading" class="font-display text-3xl font-bold tracking-tight text-zinc-900 sm:text-4xl dark:text-white">Three ways to get moving</h2>
            <p class="mt-3 text-zinc-600 dark:text-zinc-400">Whether you're buying your first car, cashing out, or trading up, it all happens in one place.</p>
        </div>

        <div class="mt-12 grid gap-6 md:grid-cols-3">
            @foreach ([
                ['buy', 'Buy', 'magnifying-glass', 'bg-brand-600', [
                    'Filter by make, budget, state and condition.',
                    'Chat with the seller and book an inspection.',
                    'Pay a deposit to reserve, or pay in full with Paystack.',
                ], route('cars.index'), 'Browse cars'],
                ['sell', 'Sell', 'tag', 'bg-amber-500', [
                    'List your car in minutes with up to 10 photos.',
                    'Get offers and messages from serious buyers.',
                    'Accept the best offer. Payments are verified before the car is marked sold.',
                ], route('sell.start'), 'List your car'],
                ['swap', 'Swap', 'arrows-right-left', 'bg-sky-600', [
                    'Mark your listing "open to swap" and say what you want.',
                    'Offer your car plus or minus a cash top-up.',
                    'Agree, inspect both cars, settle the top-up and hand over.',
                ], '#swap', 'Check your swap value'],
            ] as [$key, $title, $icon, $bg, $steps, $href, $cta])
                @php($photo = \App\Support\DemoPhotos::section($key))
                <div class="group relative flex flex-col overflow-hidden rounded-3xl border border-zinc-200 bg-white p-7 transition hover:shadow-xl dark:border-zinc-800 dark:bg-zinc-900" data-test="how-{{ $key }}">
                    @if ($photo)
                        <div class="relative -mx-7 -mt-7 aspect-[16/7] overflow-hidden bg-zinc-100 dark:bg-zinc-800">
                            <img src="{{ $photo['thumb'] }}" srcset="{{ $photo['thumb'] }} 400w, {{ $photo['url'] }} 1200w" sizes="(min-width: 1280px) 400px, (min-width: 768px) 33vw, 100vw"
                                 alt="{{ $photo['alt'] }}" title="Photo: {{ $photo['name'] }} / Unsplash" width="400" height="175" loading="lazy" decoding="async"
                                 class="size-full object-cover transition duration-700 group-hover:scale-105">
                            <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-black/45 via-black/5 to-transparent" aria-hidden="true"></div>
                            <x-photo-credit :name="$photo['name']" :profile="$photo['profile']" :source="$photo['source']" size="text-[10px]" class="absolute right-3 bottom-2 text-white/75" />
                        </div>
                    @endif
                    <span class="relative flex size-12 items-center justify-center rounded-2xl {{ $bg }} text-white shadow-lg {{ $photo ? '-mt-6 ring-4 ring-white dark:ring-zinc-900' : '' }}">
                        <flux:icon :icon="$icon" class="size-6" />
                    </span>
                    <h3 class="mt-5 font-display text-2xl font-bold text-zinc-900 dark:text-white">{{ $title }}</h3>
                    <ol class="mt-4 flex-1 space-y-3">
                        @foreach ($steps as $i => $step)
                            <li class="flex gap-3 text-sm text-zinc-600 dark:text-zinc-400">
                                <span class="flex size-6 shrink-0 items-center justify-center rounded-full bg-zinc-100 text-xs font-bold text-zinc-700 dark:bg-zinc-800 dark:text-zinc-300">{{ $i + 1 }}</span>
                                <span class="pt-0.5">{{ $step }}</span>
                            </li>
                        @endforeach
                    </ol>
                    <a href="{{ $href }}" class="mt-6 inline-flex items-center gap-1.5 text-sm font-semibold text-brand-700 hover:text-brand-800 dark:text-brand-400 dark:hover:text-brand-300">
                        {{ $cta }} <flux:icon.arrow-right variant="micro" class="size-4 transition group-hover:translate-x-0.5" />
                    </a>
                </div>
            @endforeach
        </div>
    </div>
</section>
