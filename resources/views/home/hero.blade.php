@php
    $heroCar = $featured->first();
    $hasSlides = $heroSlides->isNotEmpty();
@endphp
{{-- Background slides come from Admin → Hero slides; with none active, the default green design shows. --}}
<x-hero-slider page="home" :slides="$heroSlides" label="AutoSwap highlights">
    <div class="mx-auto grid max-w-7xl items-center gap-12 px-4 {{ $hasSlides ? 'pt-20' : 'pt-14' }} pb-16 sm:px-6 lg:grid-cols-12 lg:gap-8 lg:px-8 lg:pt-20 lg:pb-24">
        <div class="lg:col-span-7">
            <p class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/5 px-3 py-1 text-xs font-medium text-brand-200 {{ $hasSlides ? 'bg-black/30 backdrop-blur' : '' }}">
                <span class="size-1.5 rounded-full bg-brand-400"></span>
                Nigeria's marketplace for buying, selling and swapping cars
            </p>
            <x-hero-caption :slides="$heroSlides" class="mt-6 {{ $hasSlides ? 'lg:min-h-[15.5rem]' : '' }}">
                <h1 id="hero-heading" class="font-display text-4xl leading-[1.05] font-extrabold tracking-tight sm:text-5xl lg:text-6xl {{ $hasSlides ? '[text-shadow:0_2px_24px_rgb(0_0_0/0.35)]' : '' }}">
                    Buy it. Sell it.<br>
                    <span class="bg-gradient-to-r from-brand-300 via-brand-400 to-amber-300 bg-clip-text text-transparent">Swap it.</span>
                </h1>
                <p class="mt-5 max-w-xl text-lg {{ $hasSlides ? 'text-zinc-200' : 'text-zinc-300' }}">
                    Tokunbo, Nigerian used or brand new, from Lagos to Kano. Trade up with a cash top-up, and reserve with a secure Paystack deposit.
                </p>
            </x-hero-caption>

            {{-- Quick search --}}
            <form action="{{ route('cars.index') }}" method="GET" role="search" x-data="heroSearch('{{ route('api.suggest') }}')"
                  x-on:click.outside="open = false"
                  class="relative mt-8 rounded-2xl bg-white p-2 text-zinc-900 shadow-2xl shadow-black/40 ring-1 ring-white/10 dark:bg-zinc-900 dark:text-white">
                <div class="grid gap-2 md:grid-cols-[1.6fr_1fr_1fr_auto]">
                    <div class="relative">
                        <label for="hero-q" class="sr-only">Make or model</label>
                        <flux:icon.magnifying-glass class="pointer-events-none absolute top-1/2 left-3 size-5 -translate-y-1/2 text-zinc-400" />
                        <input id="hero-q" type="text" x-model="term" :name="make ? null : 'q'" autocomplete="off"
                               x-on:input.debounce.200ms="fetchSuggestions()" x-on:focus="open = items.length > 0"
                               x-on:keydown.arrow-down.prevent="move(1)" x-on:keydown.arrow-up.prevent="move(-1)"
                               x-on:keydown.enter="if (open && active >= 0) { $event.preventDefault(); choose(items[active]) }"
                               x-on:keydown.escape="open = false"
                               role="combobox" aria-autocomplete="list" aria-controls="hero-suggestions" :aria-expanded="open.toString()"
                               placeholder="Make or model, e.g. Camry"
                               class="h-12 w-full rounded-xl border-0 bg-zinc-100 pr-3 pl-10 text-sm placeholder:text-zinc-500 focus:ring-2 focus:ring-brand-600 focus:outline-none dark:bg-zinc-800">
                        <template x-if="make"><input type="hidden" name="make" :value="make"></template>
                        <template x-if="model"><input type="hidden" name="model" :value="model"></template>

                        <ul id="hero-suggestions" x-show="open" x-cloak x-transition.opacity role="listbox"
                            class="absolute inset-x-0 top-full z-30 mt-2 max-h-72 overflow-auto rounded-xl border border-zinc-200 bg-white p-1 shadow-xl dark:border-zinc-700 dark:bg-zinc-900">
                            <template x-for="(item, i) in items" :key="item.label">
                                <li role="option" :aria-selected="(i === active).toString()" x-on:mousedown.prevent="choose(item)" x-on:mouseenter="active = i"
                                    :class="i === active ? 'bg-brand-50 text-brand-900 dark:bg-brand-400/10 dark:text-brand-200' : ''"
                                    class="flex cursor-pointer items-center justify-between rounded-lg px-3 py-2 text-sm">
                                    <span><span class="font-semibold" x-text="item.make"></span> <span x-text="item.model"></span></span>
                                    <span class="text-xs text-zinc-500" x-text="item.count + (item.count === 1 ? ' car' : ' cars')"></span>
                                </li>
                            </template>
                        </ul>
                    </div>

                    <div>
                        <label for="hero-max" class="sr-only">Maximum price</label>
                        <select id="hero-max" name="max_price" class="h-12 w-full rounded-xl border-0 bg-zinc-100 px-3 text-sm focus:ring-2 focus:ring-brand-600 focus:outline-none dark:bg-zinc-800">
                            <option value="">Any price</option>
                            @foreach ([5, 10, 15, 20, 30, 50, 100] as $m)
                                <option value="{{ $m * 1_000_000 }}">Up to ₦{{ $m }}M</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="hero-state" class="sr-only">State</label>
                        <select id="hero-state" name="state" class="h-12 w-full rounded-xl border-0 bg-zinc-100 px-3 text-sm focus:ring-2 focus:ring-brand-600 focus:outline-none dark:bg-zinc-800">
                            <option value="">All states</option>
                            @foreach ($stateOptions as $s)
                                <option value="{{ $s }}">{{ $s }}</option>
                            @endforeach
                        </select>
                    </div>

                    <button type="submit" class="inline-flex h-12 items-center justify-center gap-2 rounded-xl bg-brand-600 px-6 text-sm font-semibold text-white transition hover:bg-brand-700 focus:ring-4 focus:ring-brand-500/40 focus:outline-none">
                        <flux:icon.magnifying-glass variant="mini" class="size-4" /> Search
                    </button>
                </div>
            </form>

            @if ($makeOptions->isNotEmpty())
                <div class="mt-4 flex flex-wrap items-center gap-2 text-sm text-zinc-400">
                    <span>Popular:</span>
                    @foreach ($makes->take(5) as $m)
                        <a href="{{ route('cars.index', ['make' => $m->make]) }}" class="rounded-full border border-white/10 px-3 py-1 text-zinc-200 transition hover:border-brand-400/60 hover:text-white {{ $hasSlides ? 'bg-black/30 backdrop-blur' : '' }}">{{ $m->make }}</a>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Hero car (only on the default design; with slides, the slide image is the visual) --}}
        <div class="relative hidden lg:col-span-5 lg:block">
            @if ($heroCar && ! $hasSlides)
                <a href="{{ route('cars.show', $heroCar) }}" class="group relative block rotate-2 overflow-hidden rounded-3xl border border-white/10 bg-zinc-900 shadow-2xl shadow-black/50 transition duration-500 hover:rotate-0">
                    @if ($heroCar->coverUrl())
                        <img src="{{ $heroCar->coverUrl() }}" alt="{{ $heroCar->title }}" class="aspect-[4/3] w-full object-cover">
                    @else
                        <x-car-placeholder :car="$heroCar" class="aspect-[4/3] w-full" />
                    @endif
                    <div class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-black/85 via-black/40 to-transparent p-6">
                        <p class="text-xs font-semibold tracking-widest text-brand-300 uppercase">Featured</p>
                        <p class="mt-1 font-display text-xl font-bold">{{ $heroCar->title }}</p>
                        <x-naira :kobo="$heroCar->price" class="mt-1 block text-lg font-semibold text-white/90" />
                    </div>
                </a>
                <div class="absolute -top-6 -left-6 rounded-2xl border border-white/10 bg-zinc-900/90 p-4 shadow-xl backdrop-blur">
                    <p class="flex items-center gap-2 text-sm font-semibold"><flux:icon.lock-closed variant="mini" class="size-4 text-brand-400" /> Reserve with a deposit</p>
                    <p class="mt-1 text-xs text-zinc-400">Secure payments by Paystack</p>
                </div>
            @endif
        </div>
    </div>

    {{-- Live stats (real counts) --}}
    <div class="border-t border-white/10 {{ $hasSlides ? 'bg-black/45 backdrop-blur-md' : 'bg-black/20' }}">
        <dl class="mx-auto grid max-w-7xl grid-cols-2 divide-white/10 px-4 sm:px-6 md:grid-cols-4 md:divide-x lg:px-8" data-test="live-stats">
            @foreach ([
                ['Cars listed', $stats['cars']],
                ['Open to swap', $stats['swap']],
                ['States covered', $stats['states']],
                ['Active sellers', $stats['sellers']],
            ] as [$label, $value])
                <div class="px-2 py-6 text-center md:px-6">
                    <dt class="text-xs tracking-wide uppercase {{ $hasSlides ? 'text-zinc-300' : 'text-zinc-400' }}">{{ $label }}</dt>
                    <dd class="mt-1 font-display text-3xl font-bold text-white tabular-nums">{{ number_format($value) }}</dd>
                </div>
            @endforeach
        </dl>
    </div>
</x-hero-slider>
