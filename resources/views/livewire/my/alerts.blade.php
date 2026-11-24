{{-- My Car Alerts: view and manage your car alerts --}}
<div>
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between mb-6">
        <flux:heading>My Car Alerts</flux:heading>
        <flux:button href="{{ route('sell.start') }}" variant="primary" icon="bell" class="sm:ml-auto">
            Create new alert
        </flux:button>
    </div>

    <div class="mb-4 flex flex-wrap gap-2" x-data="{ filter: '{{ $filter }}' }">
        <template x-for="tab in ['all', 'active', 'inactive']" :key="tab">
            <a :href="'?filter=' + tab"
               :class="['px-3 py-1.5 rounded-lg text-sm font-medium transition-colors', filter === tab ? 'bg-brand-600 text-white' : 'bg-zinc-100 text-zinc-700 hover:bg-zinc-200 dark:bg-zinc-800 dark:text-zinc-300 dark:hover:bg-zinc-700']"
               x-text="tab.charAt(0).toUpperCase() + tab.slice(1)"></a>
        </template>
    </div>

    {{-- Alerts list (outside Alpine x-data to avoid conflicts with Blade expressions) --}}
    @if ($alerts->isEmpty())
        <div class="text-center py-12">
            <flux:icon.bell class="mx-auto size-12 text-zinc-300 dark:text-zinc-600" />
            <flux:heading size="lg" class="mt-4">No alerts yet</flux:heading>
            <flux:subheading class="mt-2">Create an alert to get notified when a matching car is listed.</flux:subheading>
            <div class="mt-6 flex justify-center gap-2">
                <flux:button href="{{ route('sell.start') }}" variant="primary" icon="bell">Create your first alert</flux:button>
            </div>
        </div>
    @else
        <div class="space-y-4" data-test="alerts-list">
            @foreach ($alerts as $alert)
                @if ($editingId === $alert->id)
                    {{-- Edit mode --}}
                    <div class="rounded-xl border border-brand-600 bg-brand-50 p-5 dark:border-brand-400 dark:bg-brand-400/10"
                         wire:key="alert-edit-{{ $alert->id }}">
                        <div class="grid gap-4 sm:grid-cols-2">
                            <flux:input wire:model="editData.make" label="Make (optional)" placeholder="Any make" />
                            <flux:input wire:model="editData.model" label="Model (optional)" placeholder="Any model" />
                            <flux:input wire:model="editData.max_price" type="number" label="Max price in ₦ (optional)" placeholder="e.g. 15000000" min="0" inputmode="numeric" />
                            <flux:select wire:model="editData.state" label="State (optional)">
                                <flux:select.option value="">Anywhere in Nigeria</flux:select.option>
                                @foreach ($states as $s)
                                    <flux:select.option value="{{ $s }}">{{ $s }}</flux:select.option>
                                @endforeach
                            </flux:select>
                        </div>
                        <div class="mt-4 flex items-center gap-4">
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" wire:model="editData.active" class="accent-brand-600">
                                <span class="text-sm font-medium text-zinc-800 dark:text-white">Active</span>
                            </label>
                            <div class="flex gap-2 ml-auto">
                                <flux:button wire:click="cancelEdit" variant="ghost" size="sm">Cancel</flux:button>
                                <flux:button wire:click="saveEdit({{ $alert->id }})" variant="primary" size="sm" icon="check">Save</flux:button>
                            </div>
                        </div>
                    </div>
                @else
                    {{-- View mode --}}
                    <div class="rounded-xl border border-zinc-200 bg-white p-5 shadow-xs dark:border-zinc-700 dark:bg-zinc-900
                         {{ $alert->active ? '' : 'opacity-60' }}"
                         wire:key="alert-{{ $alert->id }}">

                        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium
                                         {{ $alert->active ? 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400' : 'bg-zinc-100 text-zinc-700 dark:bg-zinc-800 dark:text-zinc-400' }}">
                                        {{ $alert->active ? 'Active' : 'Paused' }}
                                    </span>

                                    @if ($alert->make || $alert->model)
                                        <span class="font-medium text-zinc-900 dark:text-white">
                                            {{ $alert->make ?: 'Any make' }} {{ $alert->model ?: '' }}
                                        </span>
                                    @else
                                        <span class="text-zinc-500 dark:text-zinc-400">Any make & model</span>
                                    @endif
                                </div>

                                <div class="mt-2 flex flex-wrap items-center gap-4 text-sm text-zinc-600 dark:text-zinc-400">
                                    @if ($alert->max_price)
                                        <span class="font-medium text-brand-700 dark:text-brand-400">Max: <x-naira :kobo="$alert->max_price" /></span>
                                    @endif
                                    @if ($alert->state)
                                        <span><flux:icon.map-pin variant="micro" class="size-3.5" /> {{ $alert->state }}</span>
                                    @endif
                                    <span class="text-zinc-500">Created {{ $alert->created_at->diffForHumans() }}</span>
                                    @if ($alert->last_notified_at)
                                        <span class="text-green-700 dark:text-green-400"><flux:icon.check-badge variant="micro" class="size-3.5" /> Last match {{ $alert->last_notified_at->diffForHumans() }}</span>
                                    @endif
                                </div>
                            </div>

                            <div class="flex flex-col items-end gap-2 sm:ml-6 shrink-0">
                                <div class="flex gap-2">
                                    <flux:button wire:click="startEdit({{ $alert->id }})" variant="outline" size="sm" icon="pencil">Edit</flux:button>
                                    <flux:button wire:click="toggleActive({{ $alert->id }})" variant="outline" size="sm" icon="{{ $alert->active ? 'pause' : 'play' }}">
                                        {{ $alert->active ? 'Pause' : 'Activate' }}
                                    </flux:button>
                                    <flux:button wire:click="delete({{ $alert->id }})" variant="outline" size="sm" color="rose" icon="trash" wire:confirm="Delete this alert?">Delete</flux:button>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
            @endforeach
        </div>

        {{ $alerts->links() }}
    @endif
</div>