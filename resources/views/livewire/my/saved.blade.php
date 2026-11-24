<?php

use App\Services\FavoriteService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;

/** Saved cars page: the signed-in user's favourite listings. */
new #[Layout('components.layouts.app')] #[Title('Saved cars')] class extends Component {
    public function with(): array
    {
        $user = auth()->user();

        return [
            'favorites' => $user->favorites()
                ->with('car.coverImage', 'car.seller')
                ->latest()
                ->get(),
        ];
    }
}; ?>

<div class="mx-auto w-full max-w-5xl space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <flux:heading size="xl" level="1" class="font-display">Saved cars</flux:heading>
            <flux:subheading>Cars you've saved. We'll notify you if the price drops.</flux:subheading>
        </div>
        <flux:button href="{{ route('sell.start') }}" variant="primary" icon="plus" wire:navigate>{{ auth()->user()->can('create', \App\Models\Car::class) ? 'Sell a car' : 'Apply to sell' }}</flux:button>
    </div>

    @if ($favorites->isEmpty())
        <div class="rounded-3xl border border-dashed border-zinc-300 p-10 text-center dark:border-zinc-700" data-test="no-saved">
            <flux:icon.heart class="mx-auto size-10 text-zinc-400" />
            <flux:heading size="lg" class="mt-3">No saved cars yet</flux:heading>
            <flux:subheading>Click the heart icon on any listing to save it here.</flux:subheading>
            <flux:button href="{{ route('cars.index') }}" variant="primary" icon="magnifying-glass" class="mt-4" wire:navigate>Browse cars</flux:button>
        </div>
    @else
        <ul class="space-y-3" data-test="saved-cars">
            @foreach ($favorites as $favorite)
                @php
                    $car = $favorite->car;
                    $priceDrop = $favorite->dropSinceSaved();
                @endphp
                @if ($car)
                <li wire:key="saved-{{ $favorite->id }}" class="flex flex-col gap-4 rounded-2xl border border-zinc-200 bg-white p-3 sm:flex-row sm:items-center dark:border-zinc-700 dark:bg-zinc-900">
                    <div class="aspect-[3/2] w-full shrink-0 overflow-hidden rounded-xl bg-zinc-100 sm:w-36 dark:bg-zinc-800">
                        @if ($car->coverThumbUrl())
                            <img src="{{ $car->coverThumbUrl() }}" alt="" class="size-full object-cover" loading="lazy">
                        @endif
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="truncate font-display font-semibold text-zinc-900 dark:text-white">{{ $car->title }}</p>
                            @if ($priceDrop)
                                <flux:badge size="sm" color="rose" icon="arrow-trending-down" data-test="price-drop">{{ $priceDrop }}% drop since saved</flux:badge>
                            @endif
                        </div>
                        <p class="mt-0.5 text-sm"><x-naira :kobo="$car->price" class="font-semibold text-brand-700 dark:text-brand-400" /> <span class="text-zinc-500">· {{ $car->city }}, {{ $car->state }} · {{ number_format($car->views) }} views</span></p>
                        @if ($car->isHidden())
                            <p class="mt-1 text-xs text-zinc-500">{{ $car->status->label() }} · not visible to buyers</p>
                        @endif
                    </div>
                    <div class="flex shrink-0 gap-2">
                        <flux:button size="sm" variant="ghost" icon="heart" x-on:click="remove({{ $favorite->id }})" data-test="action-unsave">
                            <flux:icon.heart variant="mini" class="size-4 fill-rose-500 text-rose-500" />
                        </flux:button>
                        <flux:button size="sm" icon="eye" href="{{ route('cars.show', $car) }}">View</flux:button>
                    </div>
                </li>
                @endif
            @endforeach
        </ul>
    @endif
</div>

<script>
    function remove(favoriteId) {
        if (!confirm('Remove this car from your saved list?')) return;

        fetch(`{{ route('cars.favorite', ['car' => 'PLACEHOLDER']) }}`.replace('PLACEHOLDER', ''), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            },
            body: JSON.stringify({ saved: false }),
        }).then(() => {
            // Reload the page to reflect the change
            window.location.reload();
        });
    }
</script>