{{-- Shared make / model / year / condition inputs. Expects $prefix for unique ids. --}}
<div class="grid gap-4 sm:grid-cols-2">
    <flux:input wire:model="make" label="Make" placeholder="e.g. Toyota" list="{{ $prefix }}-makes" autocomplete="off" />
    <datalist id="{{ $prefix }}-makes">
        @foreach (config('autoswap.makes') as $m)
            <option value="{{ $m }}"></option>
        @endforeach
    </datalist>
    <flux:input wire:model="model" label="Model" placeholder="e.g. Corolla" autocomplete="off" />
    <flux:input wire:model="year" type="number" label="Year" placeholder="e.g. {{ now()->year - 6 }}" min="1980" max="{{ now()->year + 1 }}" inputmode="numeric" />
    <flux:select wire:model="condition" label="Condition">
        <flux:select.option value="">Any condition</flux:select.option>
        @foreach (\App\Enums\CarCondition::options() as $value => $label)
            <flux:select.option value="{{ $value }}">{{ $label }}</flux:select.option>
        @endforeach
    </flux:select>
</div>
