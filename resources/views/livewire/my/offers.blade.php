{{-- My Offers: view and manage your purchase offers and swap proposals --}}
<div>
    <flux:heading class="mb-6">My Offers</flux:heading>

    <div class="mb-4 flex flex-wrap gap-2" x-data="{ filter: 'all' }" x-init="filter = new URLSearchParams(window.location.search).get('filter') || 'all'">
        <template x-for="tab in ['all', 'pending', 'accepted', 'rejected', 'countered', 'withdrawn']" :key="tab">
            <a :href="'?filter=' + tab"
               :class="['px-3 py-1.5 rounded-lg text-sm font-medium transition-colors', filter === tab ? 'bg-brand-600 text-white' : 'bg-zinc-100 text-zinc-700 hover:bg-zinc-200 dark:bg-zinc-800 dark:text-zinc-300 dark:hover:bg-zinc-700']"
               x-text="tab.charAt(0).toUpperCase() + tab.slice(1)"></a>
        </template>
    </div>

    @if ($offers->isEmpty())
        <div class="text-center py-12">
            <flux:icon.shopping-bag class="mx-auto size-12 text-zinc-300 dark:text-zinc-600" />
            <flux:heading size="lg" class="mt-4">No offers yet</flux:heading>
            <flux:subheading class="mt-2">When you make an offer or propose a swap, it will appear here.</flux:subheading>
            <div class="mt-6 flex justify-center gap-2">
                <flux:button href="{{ route('cars.index') }}" variant="primary" icon="magnifying-glass">Browse cars</flux:button>
            </div>
        </div>
    @else
        <div class="space-y-4" data-test="offers-list">
            @foreach ($offers as $offer)
                <div class="rounded-xl border border-zinc-200 bg-white p-5 shadow-xs dark:border-zinc-700 dark:bg-zinc-900"
                     :class="offer.status === 'pending' ? 'ring-2 ring-brand-500/50' : ''"
                     wire:key="offer-{{ $offer->id }}">

                    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-3 flex-wrap">
                                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium"
                                      :class="[
                                          offer.status === 'pending' && 'bg-amber-100 text-amber-800 dark:bg-amber-900/30 dark:text-amber-400',
                                          offer.status === 'accepted' && 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400',
                                          offer.status === 'rejected' && 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-400',
                                          offer.status === 'countered' && 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-400',
                                          offer.status === 'withdrawn' && 'bg-zinc-100 text-zinc-700 dark:bg-zinc-800 dark:text-zinc-400',
                                      ]">
                                    {{ ucfirst($offer->status) }}
                                </span>

                                <span class="text-sm font-medium text-zinc-600 dark:text-zinc-400">
                                    {{ $offer->type === 'swap' ? 'Swap proposal' : 'Purchase offer' }}
                                </span>
                            </div>

                            <div class="mt-2 flex items-center gap-4 text-sm text-zinc-600 dark:text-zinc-400 flex-wrap">
                                <a href="{{ $offer->car_url }}" class="font-medium text-zinc-900 hover:text-brand-600 dark:text-white dark:hover:text-brand-400">
                                    {{ $offer->car_title }}
                                </a>
                                <span>·</span>
                                <span>{{ $offer->seller_name }} · {{ $offer->created_at_human }}</span>
                            </div>

                            @if ($offer->type === 'swap' && $offer->offeredCar)
                                <div class="mt-2 flex items-center gap-2 text-sm text-zinc-600 dark:text-zinc-400">
                                    <flux:icon.arrows-right-left class="size-4" />
                                    <span>Offered: </span>
                                    <a href="{{ $offer->offered_car_url }}" class="font-medium text-zinc-900 hover:text-brand-600 dark:text-white dark:hover:text-brand-400">
                                        {{ $offer->offered_car_title }}
                                    </a>
                                    <span class="text-zinc-500">({{ $offer->offered_car_value }})</span>
                                    @if ($offer->topup_amount > 0)
                                        <span>+{{ $offer->topup_amount_label }} from {{ $offer->topup_direction_label }}</span>
                                    @endif
                                </div>
                            @elseif ($offer->type === 'purchase')
                                <div class="mt-2 flex items-center gap-2 text-sm">
                                    <flux:icon.currency-dollar class="size-4 text-zinc-400" />
                                    <span class="font-semibold text-zinc-900 dark:text-white">{{ $offer->amount_formatted }}</span>
                                    <span class="text-zinc-500">offered</span>
                                </div>
                            @endif

                            @if ($offer->message)
                                <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-400 italic">{{ $offer->message }}</p>
                            @endif

                            @if ($offer->status === 'countered')
                                <div class="mt-3 rounded-lg bg-amber-50 p-3 dark:bg-amber-400/10">
                                    <p class="text-sm font-medium text-amber-900 dark:text-amber-200">Counter offer from seller</p>
                                    <p class="mt-1 text-sm text-amber-800 dark:text-amber-300">
                                        {{ $offer->counter_amount_formatted }}
                                        @if ($offer->counter_message)
                                            <span class="ml-2">—</span>
                                            <span>{{ $offer->counter_message }}</span>
                                        @endif
                                    </p>
                                    <div class="mt-3 flex gap-2">
                                        <button wire:click="acceptCounter({{ $offer->id }})" class="text-sm font-medium text-brand-700 underline hover:text-brand-800 dark:text-brand-400">Accept counter</button>
                                        <button wire:click="rejectCounter({{ $offer->id }})" class="text-sm font-medium text-red-700 underline hover:text-red-800 dark:text-red-400">Reject counter</button>
                                    </div>
                                </div>
                            @endif
                        </div>

                        <div class="flex flex-col items-end gap-2 sm:ml-6 shrink-0">
                            @if ($offer->status === 'pending')
                                <div class="flex gap-2">
                                    <button wire:click="withdraw({{ $offer->id }})"
                                            class="h-9 px-3 rounded-lg border border-zinc-300 bg-white text-sm font-medium text-zinc-700 hover:bg-zinc-50 dark:border-zinc-600 dark:bg-zinc-800 dark:text-zinc-300 dark:hover:bg-zinc-700"
                                            wire:loading.attr="disabled">
                                        Withdraw
                                    </button>
                                </div>
                            @elseif ($offer->status === 'accepted')
                                <span class="text-sm font-medium text-green-700 dark:text-green-400">Awaiting payment</span>
                            @elseif ($offer->status === 'rejected' || $offer->status === 'withdrawn')
                                <span class="text-sm text-zinc-500">{{ $offer->responded_at_human }}</span>
                            @elseif ($offer->status === 'countered')
                                <span class="text-sm font-medium text-blue-700 dark:text-blue-400">Action required</span>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        {{ $offers->links() }}
    @endif
</div>