<?php

use App\Models\AdminActivity;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Volt\Component;
use Livewire\WithPagination;

/** Admin: read-only audit trail of who approved, rejected, suspended or changed what, and when. */
new #[Layout('components.layouts.admin')] #[Title('Activity log')] class extends Component {
    use WithPagination;

    #[Url] public string $group = 'all';
    #[Url] public string $admin = 'all';
    #[Url(as: 'q')] public string $search = '';

    public function boot(): void
    {
        abort_unless(Gate::allows('admin'), 403);
    }

    public function updated(): void
    {
        $this->group = $this->group === 'all' || array_key_exists($this->group, AdminActivity::GROUPS) ? $this->group : 'all';
        $this->resetPage();
    }

    public function with(): array
    {
        $search = trim($this->search);

        return [
            'entries' => AdminActivity::query()
                ->when($this->group !== 'all', fn ($q) => $q->where('action', 'like', $this->group.'.%'))
                ->when($this->admin !== 'all', fn ($q) => $q->where('admin_id', (int) $this->admin))
                ->when($search !== '', fn ($q) => $q->where('description', 'like', "%{$search}%"))
                ->latest('id')
                ->paginate(30),
            'admins' => AdminActivity::query()->whereNotNull('admin_id')->distinct()->orderBy('admin_name')->pluck('admin_name', 'admin_id'),
            'groups' => AdminActivity::GROUPS,
        ];
    }
}; ?>

<div class="mx-auto w-full max-w-5xl space-y-6">
    <div>
        <flux:heading size="xl" level="1">Activity log</flux:heading>
        <flux:subheading>Every approval, rejection, suspension and payment re-check, with who did it and when.</flux:subheading>
    </div>

    <div class="grid gap-3 sm:grid-cols-3">
        <flux:input wire:model.live.debounce.400ms="search" icon="magnifying-glass" placeholder="Search descriptions" aria-label="Search activity" />
        <flux:select wire:model.live="group" aria-label="Area">
            <flux:select.option value="all">All areas</flux:select.option>
            @foreach ($groups as $value => $label)
                <flux:select.option value="{{ $value }}">{{ $label }}</flux:select.option>
            @endforeach
        </flux:select>
        <flux:select wire:model.live="admin" aria-label="Admin">
            <flux:select.option value="all">All admins</flux:select.option>
            @foreach ($admins as $id => $name)
                <flux:select.option value="{{ $id }}">{{ $name }}</flux:select.option>
            @endforeach
        </flux:select>
    </div>

    @if ($entries->isEmpty())
        <p class="rounded-2xl border border-dashed border-zinc-300 p-10 text-center text-sm text-zinc-500 dark:border-zinc-700" data-test="activity-empty">No activity yet.</p>
    @else
        <ol class="divide-y divide-zinc-100 rounded-2xl border border-zinc-200 bg-white dark:divide-zinc-800 dark:border-zinc-700 dark:bg-zinc-900" data-test="activity-list">
            @foreach ($entries as $entry)
                <li wire:key="activity-{{ $entry->id }}" class="flex flex-col gap-1 px-4 py-3 sm:flex-row sm:items-start sm:gap-4">
                    <time class="shrink-0 text-xs text-zinc-500 sm:w-32" datetime="{{ $entry->created_at->toIso8601String() }}" title="{{ $entry->created_at->format('j M Y, H:i:s') }}">{{ $entry->created_at->format('j M, H:i') }}</time>
                    <div class="min-w-0 flex-1">
                        <p class="text-sm text-zinc-900 dark:text-white">{{ $entry->description }}</p>
                        <p class="mt-0.5 flex flex-wrap items-center gap-2 text-xs text-zinc-500">
                            <flux:badge size="sm" color="zinc">{{ $entry->groupLabel() }}</flux:badge>
                            <span>by {{ $entry->admin_name ?? 'system' }}</span>
                            @foreach ($entry->meta ?? [] as $key => $value)
                                @if (is_scalar($value) && $value !== '')
                                    <span>· {{ str_replace('_', ' ', $key) }}: {{ \Illuminate\Support\Str::limit((string) $value, 120) }}</span>
                                @endif
                            @endforeach
                        </p>
                    </div>
                </li>
            @endforeach
        </ol>

        {{ $entries->links() }}
    @endif
</div>
