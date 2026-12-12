<?php

use App\Enums\CarStatus;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;

/** Interim "My listings" page: the signed-in user's cars with their review status. */
new #[Layout('layouts.app')] #[Title('My listings')] class extends Component {
    public bool $agree = false;
    public ?int $carId = null;
    public string $selectedCarTitle = '';

    public function with(): array
    {
        $user = auth()->user();

        return [
            'cars' => $user->cars()->with('coverImage')->latest('updated_at')->get(),
            'canCreate' => $user->can('create', \App\Models\Car::class),
            'featuredPrice' => config('autoswap.featured_price', 50000),
        ];
    }

    public function openFeaturedModal(int $carId): void
    {
        $car = \App\Models\Car::findOrFail($carId);
        $carTitle = $car->title; // from the database, not the browser

        // Authorization checks
        abort_unless($car->user_id === auth()->id(), 403);
        abort_unless(auth()->user()->isVerifiedSeller(), 403);
        abort_unless(in_array($car->status->value, \App\Enums\CarStatus::publiclyVisible(), true), 403);
        abort_if($car->isCurrentlyFeatured(), 403, 'This car is already featured.');
        abort_if($car->isFeaturePending(), 403, 'This car is already waiting for featured approval.');

        $this->carId = $carId;
        $this->selectedCarTitle = $carTitle;
        $this->agree = false;
        $this->resetValidation();
        $this->modal('featured-payment')->show();
    }

    public function confirmFeaturedPayment(): void
    {
        $this->validate([
            'carId' => ['required', 'exists:cars,id'],
            'agree' => ['required', 'accepted'],
        ]);

        $car = \App\Models\Car::findOrFail($this->carId);

        // Authorization checks
        abort_unless($car->user_id === auth()->id(), 403);
        abort_unless(auth()->user()->isVerifiedSeller(), 403);
        abort_unless(in_array($car->status->value, \App\Enums\CarStatus::publiclyVisible(), true), 403);
        abort_if($car->isCurrentlyFeatured(), 403, 'This car is already featured.');
        abort_if($car->isFeaturePending(), 403, 'This car is already waiting for featured approval.');

        // Initialize Paystack payment via AJAX
        $this->js("
            fetch('" . route('cars.feature', $car) . "', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content,
                    'Accept': 'application/json',
                },
                body: JSON.stringify({ agree: true })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success && data.authorization_url) {
                    window.location.href = data.authorization_url;
                } else {
                    alert(data.message || 'Failed to initialize payment');
                }
            })
            .catch(() => alert('An error occurred. Please try again.'));
        ");

        $this->modal('featured-payment')->close();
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

                        {{-- Make Featured button for active, non-featured cars --}}
                        @if ($car->status === CarStatus::Active && ! $car->isCurrentlyFeatured() && ! $car->isFeaturePending() && auth()->user()->isVerifiedSeller())
                            <flux:button
                                size="sm"
                                variant="outline"
                                icon="star"
                                wire:click="openFeaturedModal({{ $car->id }})"
                            >Make Featured</flux:button>
                        @endif

                        @if ($car->isCurrentlyFeatured())
                            <flux:badge size="sm" color="amber" variant="outline" icon="star">
                                Featured ({{ $car->featuredDaysRemaining() }} days left)
                            </flux:badge>
                        @elseif ($car->isFeaturePending())
                            <flux:badge size="sm" color="sky" variant="outline" icon="clock" data-test="featured-pending-{{ $car->id }}">Featured: awaiting approval</flux:badge>
                        @elseif ($car->featured_status === 'rejected')
                            <flux:badge size="sm" color="red" variant="outline" title="{{ $car->featured_rejection_reason }}">Featured request declined, you'll be refunded</flux:badge>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>
    @endif

    {{-- Featured Payment Modal --}}
    <flux:modal name="featured-payment" class="w-full max-w-md">
        <form wire:submit="confirmFeaturedPayment" class="space-y-5">
            <div>
                <flux:heading size="lg">Make listing featured</flux:heading>
                <flux:subheading>Boost "{{ $selectedCarTitle }}" to the top of search results for 30 days.</flux:subheading>
            </div>

            <input type="hidden" name="car_id" value="{{ $carId }}">

            <p class="text-sm text-zinc-600 dark:text-zinc-400">
                Price: <x-naira :kobo="$featuredPrice * 100" class="font-semibold text-brand-700 dark:text-brand-400" /> for 30 days.
                Your listing will appear at the top of search results and on the homepage featured section.
            </p>

            <flux:checkbox wire:model="agree" label="I understand this is a paid feature and the fee is non-refundable once the listing is featured." />

            <div class="flex justify-end gap-2 pt-2">
                <flux:modal.close><flux:button variant="ghost">Cancel</flux:button></flux:modal.close>
                {{-- Enabled client-side as soon as the box is ticked; the server still validates "agree" on submit. --}}
                <flux:button type="submit" variant="primary" icon="star" x-bind:disabled="! $wire.agree" data-test="pay-feature">Pay & Feature Listing</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
