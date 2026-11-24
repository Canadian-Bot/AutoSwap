<div>
    @if ($saved)
        <div class="rounded-2xl bg-white/10 p-5 text-white ring-1 ring-white/20" role="status" data-test="alert-saved">
            <p class="flex items-center gap-2 font-semibold"><flux:icon.check-circle class="size-5 text-brand-300" /> Alert saved</p>
            <p class="mt-1 text-sm text-brand-50/80">Your alert for {{ $email }} is saved. Email notifications are launching soon, and you'll start receiving matches then.</p>
            <button type="button" wire:click="$set('saved', false)" class="mt-3 text-sm font-medium text-brand-200 underline underline-offset-2 hover:text-white">Create another alert</button>
        </div>
    @else
        <form wire:submit="save" class="grid gap-4 sm:grid-cols-2 [&_[data-flux-label]]:text-white [&_[data-flux-error]]:text-rose-300">
            <div class="sm:col-span-2">
                <flux:input wire:model="email" type="email" label="Email" placeholder="you@example.com" required autocomplete="email" />
            </div>
            <flux:input wire:model="make" label="Make (optional)" placeholder="Any make" />
            <flux:input wire:model="model" label="Model (optional)" placeholder="Any model" />
            <flux:input wire:model="max_price" type="number" label="Max price in ₦ (optional)" placeholder="e.g. 15000000" min="0" inputmode="numeric" />
            <flux:select wire:model="state" label="State (optional)">
                <flux:select.option value="">Anywhere in Nigeria</flux:select.option>
                @foreach ($states as $s)
                    <flux:select.option value="{{ $s }}">{{ $s }}</flux:select.option>
                @endforeach
            </flux:select>
            <div class="sm:col-span-2">
                <flux:button type="submit" variant="primary" icon="bell" class="w-full sm:w-auto">Create alert</flux:button>
            </div>
        </form>
    @endif
</div>
