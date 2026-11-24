{{-- Buy / offer / swap / pay actions (UI only for now: modals validate client-side and show a "coming soon" toast). Owners get edit links. --}}
@php
    $shareText = "{$car->title} for {$car->formattedPrice()} on AutoSwap";
    $shareUrl = route('cars.show', $car);
@endphp

@if ($isOwner)
    <div class="space-y-2" data-test="owner-actions">
        @can('update', $car)
            <flux:button href="{{ route('sell.edit', $car) }}" variant="primary" icon="pencil-square" class="w-full" data-test="edit-listing">Edit listing</flux:button>
        @endcan
        <flux:button href="{{ route('my.listings') }}" icon="rectangle-stack" class="w-full">My listings</flux:button>
    </div>
@else
    <div class="space-y-2.5">
        <x-car-action modal="make-offer" :guest-href="$guestHref" :disabled="$isSold" variant="primary" icon="banknotes" data-test="action-offer">
            Make an offer
        </x-car-action>

        @if ($car->open_to_swap)
            <x-car-action modal="propose-swap" :guest-href="$guestHref" :disabled="$isSold" icon="arrows-right-left" data-test="action-swap">
                Propose a swap
            </x-car-action>
        @endif

        <div class="grid grid-cols-2 gap-2.5">
            <x-car-action modal="pay-deposit" :guest-href="$guestHref" :disabled="$isSold || $isReserved" icon="lock-closed" data-test="action-deposit">
                Pay deposit ({{ $depositPercent }}%)
            </x-car-action>
            <x-car-action modal="buy-now" :guest-href="$guestHref" :disabled="$isSold || $isReserved" icon="shopping-cart" data-test="action-buy">
                Buy now
            </x-car-action>
        </div>

        @unless ($isSold || $isReserved)
            <p class="text-center text-xs text-zinc-500">
                Deposit <x-naira :kobo="$depositAmount" class="font-semibold text-zinc-700 dark:text-zinc-300" /> reserves the car ·
                <span class="inline-flex items-center gap-1"><flux:icon.lock-closed variant="micro" class="size-3" /> Secure payment by Paystack</span>
            </p>
        @endunless
    </div>
@endif

<div class="mt-4 flex items-center gap-2 border-t border-zinc-100 pt-4 dark:border-zinc-800">
    @if ($isOwner || $isSold)
        {{-- owners and visitors to sold cars can still share, but there's nothing to save --}}
    @elseif ($guestHref)
        <flux:button :href="$guestHref" variant="ghost" icon="heart" size="sm" data-test="action-save">Save</flux:button>
    @else
        {{-- TODO(backend): persist favourites (POST /cars/{car}/favorite) and start from the real saved state. --}}
        <div x-data="{
                saved: false,
                toggle() {
                    this.saved = ! this.saved;
                    this.$dispatch('notify', { message: this.saved ? 'Saved for this visit. Saved cars are coming soon, so this is not kept yet.' : 'Removed from saved.' });
                },
             }">
            <flux:button variant="ghost" size="sm" data-test="action-save" x-on:click="toggle()" x-bind:aria-pressed="saved.toString()">
                <flux:icon.heart variant="mini" class="size-4" x-bind:class="saved ? 'fill-rose-500 text-rose-500' : ''" />
                <span x-text="saved ? 'Saved' : 'Save'">Save</span>
            </flux:button>
        </div>
    @endif

    <flux:dropdown position="bottom" align="end">
        <flux:button variant="ghost" size="sm" icon="share" data-test="action-share">Share</flux:button>
        <flux:menu>
            <flux:menu.item icon="link"
                x-on:click="(async () => { try { await navigator.clipboard.writeText('{{ $shareUrl }}'); $dispatch('notify', { message: 'Link copied to clipboard.' }) } catch (e) { window.prompt('Copy this link:', '{{ $shareUrl }}') } })()">
                Copy link
            </flux:menu.item>
            <flux:menu.item icon="chat-bubble-oval-left-ellipsis" href="https://wa.me/?text={{ rawurlencode($shareText.' '.$shareUrl) }}" target="_blank" data-test="share-whatsapp">
                Share on WhatsApp
            </flux:menu.item>
        </flux:menu>
    </flux:dropdown>

    <span class="ml-auto inline-flex items-center gap-1 text-xs text-zinc-500" data-test="views"><flux:icon.eye variant="micro" class="size-4" /> {{ number_format($car->views) }} views</span>
</div>
