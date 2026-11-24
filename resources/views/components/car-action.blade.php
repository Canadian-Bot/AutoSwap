@props([
    'modal' => null,      // flux modal name to open (signed-in users)
    'guestHref' => null,  // when set, the button is a link (guests go to login, then back)
    'disabled' => false,
    'variant' => 'outline',
    'icon' => null,
])
{{-- One action button on the car page, rendered as disabled, a login link, or a modal trigger. --}}
@if ($disabled)
    <flux:button :variant="$variant" :icon="$icon" disabled {{ $attributes->class('w-full') }}>{{ $slot }}</flux:button>
@elseif ($guestHref)
    <flux:button :variant="$variant" :icon="$icon" :href="$guestHref" {{ $attributes->class('w-full') }}>{{ $slot }}</flux:button>
@else
    <flux:modal.trigger :name="$modal">
        <flux:button :variant="$variant" :icon="$icon" {{ $attributes->class('w-full') }}>{{ $slot }}</flux:button>
    </flux:modal.trigger>
@endif
