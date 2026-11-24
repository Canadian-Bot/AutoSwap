{{-- Shop by condition (tabs), body type and budget --}}
<section class="py-16 sm:py-20" aria-labelledby="condition-heading">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        @php($conditions = \App\Enums\CarCondition::cases())
        <div x-data="{ tab: '{{ $conditions[0]->value }}' }">
            <div class="mb-8 flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
                <div>
                    <p class="mb-2 text-xs font-semibold tracking-[0.18em] text-brand-700 uppercase dark:text-brand-400">Shop by condition</p>
                    <h2 id="condition-heading" class="font-display text-2xl font-bold tracking-tight text-zinc-900 sm:text-3xl dark:text-white">New, Tokunbo or Nigerian used?</h2>
                </div>
                <div role="tablist" aria-label="Condition" class="inline-flex self-start rounded-xl bg-zinc-200/70 p-1 dark:bg-zinc-800">
                    @foreach ($conditions as $c)
                        <button type="button" role="tab" id="tab-{{ $c->value }}" aria-controls="panel-{{ $c->value }}"
                                x-on:click="tab = '{{ $c->value }}'"
                                :aria-selected="(tab === '{{ $c->value }}').toString()"
                                :class="tab === '{{ $c->value }}' ? 'bg-white text-zinc-900 shadow-sm dark:bg-zinc-950 dark:text-white' : 'text-zinc-600 hover:text-zinc-900 dark:text-zinc-400 dark:hover:text-white'"
                                class="rounded-lg px-3 py-2 text-sm font-medium transition sm:px-4">
                            {{ $c->shortLabel() }}
                        </button>
                    @endforeach
                </div>
            </div>

            @foreach ($conditions as $c)
                <div role="tabpanel" id="panel-{{ $c->value }}" aria-labelledby="tab-{{ $c->value }}"
                     x-show="tab === '{{ $c->value }}'" @if (! $loop->first) x-cloak @endif data-test="condition-{{ $c->value }}">
                    @if ($byCondition[$c->value]->isEmpty())
                        <p class="rounded-2xl border border-dashed border-zinc-300 p-10 text-center text-zinc-500 dark:border-zinc-700">No {{ strtolower($c->label()) }} cars listed right now.</p>
                    @else
                        <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                            @foreach ($byCondition[$c->value] as $car)
                                <x-car-card :car="$car" compact />
                            @endforeach
                        </div>
                    @endif
                    <div class="mt-6 text-center">
                        <a href="{{ route('cars.index', ['condition' => $c->value]) }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-brand-700 hover:text-brand-800 dark:text-brand-400 dark:hover:text-brand-300">
                            View all {{ strtolower($c->label()) }} cars <flux:icon.arrow-right variant="micro" class="size-4" />
                        </a>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-20 grid gap-12 lg:grid-cols-2">
            {{-- Body type --}}
            <div>
                <x-section-heading eyebrow="Browse by body type" title="What are you driving?" class="!mb-6" />
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3" data-test="body-types">
                    @foreach ($bodyTiles as $tile)
                        <a href="{{ route('cars.index', ['body_type' => $tile['type']]) }}"
                           class="group flex flex-col items-center gap-2 rounded-2xl border border-zinc-200 bg-white px-3 py-5 text-center transition hover:-translate-y-0.5 hover:border-brand-600/40 hover:shadow-lg dark:border-zinc-800 dark:bg-zinc-900 dark:hover:border-brand-400/40">
                            <x-body-type-icon :type="$tile['type']" class="h-8 w-16 text-zinc-700 transition group-hover:text-brand-600 dark:text-zinc-300 dark:group-hover:text-brand-400" />
                            <span class="font-semibold text-zinc-900 dark:text-white">{{ $tile['type'] }}</span>
                            <span class="text-xs text-zinc-500">{{ $tile['count'] }} {{ Str::plural('car', $tile['count']) }}</span>
                        </a>
                    @endforeach
                </div>
            </div>

            {{-- Budget --}}
            <div>
                <x-section-heading eyebrow="Browse by budget" title="Shop within your budget" class="!mb-6" />
                <div class="grid grid-cols-2 gap-3" data-test="budgets">
                    @foreach ($budgets as $b)
                        <a href="{{ route('cars.index', array_filter(['min_price' => $b['min'], 'max_price' => $b['max']])) }}"
                           class="group relative overflow-hidden rounded-2xl border border-zinc-200 bg-white p-5 transition hover:-translate-y-0.5 hover:border-brand-600/40 hover:shadow-lg dark:border-zinc-800 dark:bg-zinc-900 dark:hover:border-brand-400/40">
                            <flux:icon.banknotes class="absolute -right-3 -bottom-3 size-20 text-zinc-100 transition group-hover:text-brand-100 dark:text-zinc-800 dark:group-hover:text-brand-400/10" />
                            <span class="relative block font-display text-xl font-bold text-zinc-900 dark:text-white">{{ $b['label'] }}</span>
                            <span class="relative mt-1 block text-sm text-zinc-500">{{ $b['count'] }} {{ Str::plural('car', $b['count']) }} available</span>
                        </a>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</section>
