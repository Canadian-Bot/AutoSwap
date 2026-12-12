<div x-data="{
        filtersOpen: false,
        view: 'grid',
        init() { try { this.view = localStorage.getItem('autoswap.carView') === 'list' ? 'list' : 'grid'; } catch (e) {} },
        setView(v) { this.view = v; try { localStorage.setItem('autoswap.carView', v); } catch (e) {} },
     }"
     x-on:keydown.escape.window="filtersOpen = false">

    {{-- Hero banner (admin-managed slides or the default title banner); static, so Livewire never re-renders it --}}
    <div wire:ignore>
        <x-page-hero page="cars" eyebrow="Marketplace" title="Browse cars"
                     subtitle="Tokunbo, Nigerian used and brand new cars from sellers across Nigeria." />
    </div>

    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <div class="lg:grid lg:grid-cols-[17rem_1fr] lg:gap-8">

            {{-- Mobile backdrop --}}
            <div x-show="filtersOpen" x-cloak x-transition.opacity class="fixed inset-0 z-40 bg-black/50 lg:hidden" x-on:click="filtersOpen = false" aria-hidden="true"></div>

            {{-- Filters: slide-over on mobile, sticky sidebar on desktop --}}
            <aside id="car-filters" aria-label="Filters"
                   class="fixed inset-y-0 right-0 z-50 flex w-full max-w-sm flex-col bg-white shadow-2xl transition-transform duration-300 max-lg:translate-x-full lg:sticky lg:top-24 lg:z-auto lg:max-h-[calc(100vh-7rem)] lg:w-auto lg:max-w-none lg:self-start lg:bg-transparent lg:shadow-none dark:bg-zinc-900 lg:dark:bg-transparent"
                   :class="filtersOpen ? 'max-lg:!translate-none' : ''"
                   x-trap.noscroll="filtersOpen && window.innerWidth < 1024">
                <div class="flex items-center justify-between border-b border-zinc-200 px-5 py-4 lg:hidden dark:border-zinc-800">
                    <h2 class="font-display text-lg font-bold">Filters</h2>
                    <button type="button" x-on:click="filtersOpen = false" class="flex size-9 items-center justify-center rounded-lg hover:bg-zinc-100 dark:hover:bg-zinc-800" aria-label="Close filters">
                        <flux:icon.x-mark class="size-5" />
                    </button>
                </div>

                <div class="flex-1 space-y-5 overflow-y-auto px-5 py-5 lg:rounded-2xl lg:border lg:border-zinc-200 lg:bg-white lg:p-5 dark:lg:border-zinc-800 dark:lg:bg-zinc-900">
                    <flux:input wire:model.live.debounce.400ms="q" label="Keyword" placeholder="e.g. Camry 2018" icon="magnifying-glass" clearable />

                    <flux:select wire:model.live="make" label="Make">
                        <flux:select.option value="">Any make</flux:select.option>
                        @foreach ($this->makes as $m)
                            <flux:select.option value="{{ $m }}">{{ $m }}</flux:select.option>
                        @endforeach
                    </flux:select>

                    <flux:select wire:model.live="model" label="Model" :disabled="$make === ''" data-test="model-select">
                        <flux:select.option value="">{{ $make === '' ? 'Choose a make first' : 'Any model' }}</flux:select.option>
                        @foreach ($this->models as $m)
                            <flux:select.option value="{{ $m }}">{{ $m }}</flux:select.option>
                        @endforeach
                    </flux:select>

                    <fieldset>
                        <legend class="mb-2 text-sm font-medium text-zinc-800 dark:text-white">Price (₦)</legend>
                        <div class="grid grid-cols-2 gap-2">
                            <flux:input wire:model.live.debounce.600ms="min_price" type="number" min="0" step="100000" inputmode="numeric" placeholder="Min" aria-label="Minimum price in naira" />
                            <flux:input wire:model.live.debounce.600ms="max_price" type="number" min="0" step="100000" inputmode="numeric" placeholder="Max" aria-label="Maximum price in naira" />
                        </div>
                    </fieldset>

                    <fieldset>
                        <legend class="mb-2 text-sm font-medium text-zinc-800 dark:text-white">Year</legend>
                        <div class="grid grid-cols-2 gap-2">
                            <flux:select wire:model.live="year_min" aria-label="From year">
                                <flux:select.option value="">From</flux:select.option>
                                @foreach ($years as $y)
                                    <flux:select.option value="{{ $y }}">{{ $y }}</flux:select.option>
                                @endforeach
                            </flux:select>
                            <flux:select wire:model.live="year_max" aria-label="To year">
                                <flux:select.option value="">To</flux:select.option>
                                @foreach ($years as $y)
                                    <flux:select.option value="{{ $y }}">{{ $y }}</flux:select.option>
                                @endforeach
                            </flux:select>
                        </div>
                    </fieldset>

                    <flux:select wire:model.live="condition" label="Condition">
                        <flux:select.option value="">Any condition</flux:select.option>
                        @foreach ($conditions as $value => $label)
                            <flux:select.option value="{{ $value }}">{{ $label }}</flux:select.option>
                        @endforeach
                    </flux:select>

                    <flux:select wire:model.live="body_type" label="Body type">
                        <flux:select.option value="">Any body type</flux:select.option>
                        @foreach ($bodyTypes as $b)
                            <flux:select.option value="{{ $b }}">{{ $b }}</flux:select.option>
                        @endforeach
                    </flux:select>

                    <div class="grid grid-cols-2 gap-2">
                        <flux:select wire:model.live="transmission" label="Gearbox">
                            <flux:select.option value="">Any</flux:select.option>
                            @foreach ($transmissions as $value => $label)
                                <flux:select.option value="{{ $value }}">{{ $label }}</flux:select.option>
                            @endforeach
                        </flux:select>
                        <flux:select wire:model.live="fuel_type" label="Fuel">
                            <flux:select.option value="">Any</flux:select.option>
                            @foreach ($fuelTypes as $f)
                                <flux:select.option value="{{ $f }}">{{ $f }}</flux:select.option>
                            @endforeach
                        </flux:select>
                    </div>

                    <flux:select wire:model.live="state" label="State">
                        <flux:select.option value="">All states</flux:select.option>
                        @foreach ($states as $s)
                            <flux:select.option value="{{ $s }}">{{ $s }}</flux:select.option>
                        @endforeach
                    </flux:select>

                    <div class="space-y-3 border-t border-zinc-100 pt-4 dark:border-zinc-800">
                        <flux:switch wire:model.live="open_to_swap" label="Open to swap only" />
                        <flux:switch wire:model.live="price_drop" label="Price drops only" />
                    </div>

                    <x-ad-slot placement="browse_sidebar" :context="['make' => $make, 'state' => $state]" variant="card"
                               class="hidden lg:flex" wire:key="ad-side-{{ md5($make.$state) }}" />
                </div>

                <div class="flex gap-2 border-t border-zinc-200 px-5 py-4 lg:hidden dark:border-zinc-800">
                    <flux:button wire:click="clearFilters" class="flex-1">Clear</flux:button>
                    <flux:button variant="primary" x-on:click="filtersOpen = false" class="flex-1">Show {{ number_format($cars->total()) }} {{ Str::plural('car', $cars->total()) }}</flux:button>
                </div>
            </aside>

            {{-- Results --}}
            <section aria-labelledby="results-heading" class="min-w-0">
                <div class="flex flex-wrap items-center gap-3">
                    <h2 id="results-heading" class="mr-auto font-medium text-zinc-700 dark:text-zinc-300" data-test="results-count" aria-live="polite">
                        <span class="font-display text-xl font-bold text-zinc-900 dark:text-white">{{ number_format($cars->total()) }}</span>
                        {{ Str::plural('car', $cars->total()) }} found
                    </h2>

                    <button type="button" x-on:click="filtersOpen = true" aria-controls="car-filters" :aria-expanded="filtersOpen.toString()"
                            class="inline-flex items-center gap-2 rounded-lg border border-zinc-200 bg-white px-3 py-2 text-sm font-medium lg:hidden dark:border-zinc-700 dark:bg-zinc-900">
                        <flux:icon.adjustments-horizontal variant="mini" class="size-4" /> Filters
                        @if (count($chips))
                            <span class="rounded-full bg-brand-600 px-1.5 text-xs font-semibold text-white" data-test="filter-count">{{ count($chips) }}</span>
                        @endif
                    </button>

                    <label for="sort" class="sr-only">Sort by</label>
                    <select id="sort" wire:model.live="sort" class="h-10 rounded-lg border border-zinc-200 bg-white px-3 text-sm focus:ring-2 focus:ring-brand-600 focus:outline-none dark:border-zinc-700 dark:bg-zinc-900">
                        @foreach ($sorts as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>

                    <div class="hidden rounded-lg border border-zinc-200 bg-white p-0.5 sm:flex dark:border-zinc-700 dark:bg-zinc-900" role="group" aria-label="Layout">
                        <button type="button" x-on:click="setView('grid')" :aria-pressed="(view === 'grid').toString()"
                                :class="view === 'grid' ? 'bg-zinc-100 text-zinc-900 dark:bg-zinc-800 dark:text-white' : 'text-zinc-500'"
                                class="flex size-9 items-center justify-center rounded-md" aria-label="Grid view">
                            <flux:icon.squares-2x2 variant="mini" class="size-4" />
                        </button>
                        <button type="button" x-on:click="setView('list')" :aria-pressed="(view === 'list').toString()"
                                :class="view === 'list' ? 'bg-zinc-100 text-zinc-900 dark:bg-zinc-800 dark:text-white' : 'text-zinc-500'"
                                class="flex size-9 items-center justify-center rounded-md" aria-label="List view">
                            <flux:icon.list-bullet variant="mini" class="size-4" />
                        </button>
                    </div>
                </div>

                @if (count($chips))
                    <div class="mt-4 flex flex-wrap items-center gap-2" data-test="active-filters">
                        @foreach ($chips as $chip)
                            <button type="button" wire:click="removeFilter('{{ $chip['key'] }}')" wire:key="chip-{{ $chip['key'] }}"
                                    class="inline-flex items-center gap-1 rounded-full bg-brand-50 py-1 pr-2 pl-3 text-xs font-medium text-brand-800 hover:bg-brand-100 focus-visible:ring-2 focus-visible:ring-brand-600 focus-visible:outline-none dark:bg-brand-400/10 dark:text-brand-300 dark:hover:bg-brand-400/20"
                                    aria-label="Remove filter {{ $chip['label'] }}">
                                {{ $chip['label'] }} <flux:icon.x-mark variant="micro" class="size-3.5" />
                            </button>
                        @endforeach
                        <button type="button" wire:click="clearFilters" class="text-xs font-medium text-zinc-500 underline hover:text-zinc-800 dark:hover:text-zinc-200">Clear all</button>
                    </div>
                @endif

                <div class="relative mt-6">
                    {{-- Loading overlay --}}
                    <div wire:loading.delay.flex class="absolute inset-0 z-10 hidden items-start justify-center rounded-2xl bg-zinc-50/60 pt-24 backdrop-blur-[1px] dark:bg-zinc-950/60">
                        <span class="inline-flex items-center gap-2 rounded-full bg-white px-4 py-2 text-sm font-medium shadow-lg dark:bg-zinc-900">
                            <flux:icon.arrow-path class="size-4 animate-spin" /> Updating results…
                        </span>
                    </div>

                    @if ($cars->isEmpty())
                        <div class="rounded-3xl border border-dashed border-zinc-300 bg-white px-6 py-14 text-center dark:border-zinc-700 dark:bg-zinc-900" data-test="empty-state">
                            <flux:icon.magnifying-glass class="mx-auto size-10 text-zinc-400" />
                            <h3 class="mt-4 font-display text-lg font-bold text-zinc-900 dark:text-white">No cars match your search</h3>
                            <p class="mx-auto mt-2 max-w-md text-sm text-zinc-600 dark:text-zinc-400">Try widening your price range, removing a filter or choosing a nearby state.</p>
                            <div class="mt-6 flex flex-wrap justify-center gap-2">
                                @if (count($chips))
                                    <flux:button wire:click="clearFilters" icon="x-mark">Clear all filters</flux:button>
                                @endif
                                <flux:button href="{{ route('home') }}#alerts" variant="primary" icon="bell">Create an alert</flux:button>
                            </div>
                            @if ($popularMakes->isNotEmpty())
                                <p class="mt-8 text-xs text-zinc-500">Popular right now:
                                    @foreach ($popularMakes as $pm)
                                        <a href="{{ route('cars.index', ['make' => $pm]) }}" class="ml-1 font-medium text-brand-700 underline dark:text-brand-400">{{ $pm }}</a>
                                    @endforeach
                                </p>
                            @endif
                        </div>
                    @else
                        {{-- Sponsored: keyword searches get the search-results slot, plain browsing the top banner. --}}
                        <x-ad-slot :placement="$q !== '' ? 'search_results' : 'browse_top'" :context="['make' => $make, 'state' => $state]"
                                   class="mb-6" wire:key="ad-{{ $q !== '' ? 'search' : 'top' }}-{{ md5($make.$state.$q) }}" />
                        <div class="group/results grid gap-6 sm:grid-cols-2 xl:grid-cols-3" :class="view === 'list' && 'sm:!grid-cols-1'" :data-view="view" data-test="results">
                            @foreach ($cars as $car)
                                <x-car-card :car="$car" wire:key="car-{{ $car->id }}" />
                            @endforeach
                        </div>

                        <div class="mt-10">{{ $cars->links() }}</div>
                    @endif
                </div>
            </section>
        </div>
    </div>
</div>
