<?php

use App\Enums\CarStatus;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;

/** Interim "My listings" page: the signed-in user's cars with their review status. */
new #[Layout('components.layouts.app')] #[Title('My listings')] class extends Component {
    public function with(): array
    {
        $user = auth()->user();

        return [
            'cars' => $user->cars()->with('coverImage')->latest('updated_at')->get(),
            'canCreate' => $user->can('create', \App\Models\Car::class),
        ];
    }
}; ?>

<div class="mx-auto w-full max-w-5xl space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <flux:heading size="xl" level="1" class="font-display">My listings</flux:heading>
            <flux:subheading>Your cars on AutoSwap. New listings and big changes are checked by our team before they go live.</flux:subheading>
        </div>
        <flux:button href="{{ route('sell.start') }}" variant="primary" icon="plus" wire:navigate>{{ $canCreate ? 'Sell a car' : 'Apply to sell' }}</flux:button>
    </div>

    @if ($cars->isEmpty())
        <div class="rounded-3xl border border-dashed border-zinc-300 p-10 text-center dark:border-zinc-700" data-test="no-listings">
            <flux:icon.rectangle-stack class="mx-auto size-10 text-zinc-400" />
            <flux:heading size="lg" class="mt-3">No listings yet</flux:heading>
            <flux:subheading>List your first car in a few minutes.</flux:subheading>
        </div>
    @else
        <ul class="space-y-3" data-test="my-listings">
            @foreach ($cars as $car)
                <li wire:key="car-{{ $car->id }}" class="flex flex-col gap-4 rounded-2xl border border-zinc-200 bg-white p-3 sm:flex-row sm:items-center dark:border-zinc-700 dark:bg-zinc-900">
                    <div class="aspect-[3/2] w-full shrink-0 overflow-hidden rounded-xl bg-zinc-100 sm:w-36 dark:bg-zinc-800">
                        @if ($car->coverThumbUrl())
                            <img src="{{ $car->coverThumbUrl() }}" alt="" class="size-full object-cover" loading="lazy">
                        @endif
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="truncate font-display font-semibold text-zinc-900 dark:text-white">{{ $car->title }}</p>
                            <flux:badge size="sm" :color="$car->status->color()" data-test="status-{{ $car->status->value }}">{{ $car->status->label() }}</flux:badge>
                        </div>
                        <p class="mt-0.5 text-sm"><x-naira :kobo="$car->price" class="font-semibold text-brand-700 dark:text-brand-400" /> <span class="text-zinc-500">· {{ $car->city }}, {{ $car->state }} · {{ number_format($car->views) }} views</span></p>
                        @if ($car->status === CarStatus::Rejected && $car->rejection_reason)
                            <p class="mt-1 text-sm text-red-700 dark:text-red-400" data-test="rejection-reason"><strong>Not approved:</strong> {{ $car->rejection_reason }}</p>
                        @elseif ($car->status === CarStatus::Pending)
                            <p class="mt-1 text-xs text-zinc-500">Submitted {{ $car->submitted_at?->diffForHumans() }}. Waiting for review.</p>
                        @endif
                    </div>
                    <div class="flex shrink-0 gap-2">
                        @can('update', $car)
                            <flux:button size="sm" icon="pencil-square" href="{{ route('sell.edit', $car) }}" wire:navigate>Edit</flux:button>
                        @endcan
                        <flux:button size="sm" variant="ghost" icon="eye" href="{{ route('cars.show', $car) }}">View</flux:button>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</div>
