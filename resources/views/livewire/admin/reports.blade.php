<?php

use App\Models\Car;
use App\Models\Report;
use App\Models\User;
use App\Notifications\ListingReviewed;
use App\Services\UserModeration;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Volt\Component;
use Livewire\WithPagination;

/** Admin: review reports about listings and people; dismiss, take the listing down, or suspend the owner. */
new #[Layout('components.layouts.admin')] #[Title('Reports')] class extends Component {
    use WithPagination;

    public const FILTERS = ['open' => 'Open', 'resolved' => 'Resolved', 'dismissed' => 'Dismissed', 'all' => 'All'];
    public const ACTIONS = ['dismiss' => 'Dismiss', 'takedown' => 'Take down listing', 'suspend' => 'Suspend owner'];

    #[Url(as: 'status')] public string $filter = 'open';

    #[Locked] public ?int $actingId = null;
    #[Locked] public string $action = '';
    public string $note = '';

    public function boot(): void
    {
        abort_unless(Gate::allows('admin'), 403);
    }

    public function updatedFilter(): void
    {
        $this->filter = array_key_exists($this->filter, self::FILTERS) ? $this->filter : 'open';
        $this->resetPage();
    }

    public function with(): array
    {
        $reports = Report::query()
            ->with(['reporter', 'resolver', 'reportable'])
            ->when($this->filter !== 'all', fn ($q) => $q->where('status', $this->filter))
            ->latest('id')
            ->paginate(20);

        // How many open reports each target has, so repeat offenders stand out.
        $openCounts = Report::query()->open()
            ->selectRaw('reportable_type, reportable_id, count(*) as total')
            ->groupBy('reportable_type', 'reportable_id')
            ->get()
            ->mapWithKeys(fn ($r) => [$r->reportable_type.'#'.$r->reportable_id => (int) $r->total]);

        return [
            'reports' => $reports,
            'openCounts' => $openCounts,
            'filters' => self::FILTERS,
            'statusCounts' => Report::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
            'acting' => $this->actingId ? Report::with('reportable')->find($this->actingId) : null,
        ];
    }

    public function start(int $id, string $action): void
    {
        abort_unless(array_key_exists($action, self::ACTIONS), 404);
        $report = Report::open()->findOrFail($id);
        abort_if($action === 'takedown' && ! $report->reportable instanceof Car, 404);

        $this->actingId = $report->id;
        $this->action = $action;
        $this->note = '';
        $this->resetValidation();
        $this->modal('act-on-report')->show();
    }

    public function confirm(UserModeration $moderation): void
    {
        $report = Report::open()->with('reportable')->findOrFail($this->actingId);
        $admin = auth()->user();

        $this->validate(['note' => [$this->action === 'dismiss' ? 'nullable' : 'required', 'string', 'max:500']], [
            'note.required' => $this->action === 'takedown' ? 'The seller sees this reason.' : 'Write down why, for the record.',
        ]);

        if ($this->action === 'takedown') {
            $car = $report->reportable;
            $moderation->takeDown($car, $this->note);
            $car->seller?->notify(new ListingReviewed($car, false, $car->rejection_reason));
            $closed = $moderation->closeReports($report, Report::RESOLVED, $admin, 'Listing taken down: '.$this->note);
            $message = "Taken down: {$car->title}.";
        } elseif ($this->action === 'suspend') {
            $owner = $report->owner();
            if (! $owner) {
                $this->addError('note', 'The reported account no longer exists.');

                return;
            }
            try {
                $takenDown = $moderation->suspend($owner, $this->note, $admin);
            } catch (InvalidArgumentException $e) {
                $this->addError('note', $e->getMessage());

                return;
            }
            $closed = $moderation->closeReports($report, Report::RESOLVED, $admin, 'Owner suspended: '.$this->note);
            // Reports about the owner themselves (or their other cars) are settled too.
            Report::open()->where('reportable_type', User::class)->where('reportable_id', $owner->id)
                ->update(['status' => Report::RESOLVED, 'resolved_by' => $admin->id, 'resolved_at' => now(), 'admin_note' => 'Owner suspended: '.trim($this->note)]);
            $message = "{$owner->name} is suspended. {$takenDown} ".str('listing')->plural($takenDown).' taken down.';
        } else {
            $closed = $moderation->closeReports($report, Report::DISMISSED, $admin, $this->note);
            $message = 'Dismissed.';
        }

        $action = ['dismiss' => 'report.dismissed', 'takedown' => 'report.takedown', 'suspend' => 'report.suspended'][$this->action];
        $meta = array_filter(['note' => trim($this->note), 'reason' => $report->reason, 'reports_closed' => $closed]);

        $this->reset('actingId', 'action', 'note');
        $this->modal('act-on-report')->close();
        \App\Support\AdminLog::flash($action, $report->reportable, $message.($closed > 1 ? " {$closed} reports closed." : ''), $meta);
    }
}; ?>

<div class="mx-auto w-full max-w-6xl space-y-6">
    <div>
        <flux:heading size="xl" level="1">Reports</flux:heading>
        <flux:subheading>What buyers and sellers have flagged. Acting on one report closes every open report about the same listing or person.</flux:subheading>
    </div>

    @if (session('status'))
        <flux:callout variant="success" icon="check-circle" :heading="session('status')" data-test="admin-flash" />
    @endif

    <div class="flex flex-wrap gap-2" role="tablist" aria-label="Filter reports">
        @foreach ($filters as $value => $label)
            @php $n = $value === 'all' ? $statusCounts->sum() : (int) ($statusCounts[$value] ?? 0); @endphp
            <button type="button" role="tab" wire:click="$set('filter', '{{ $value }}')" aria-selected="{{ $filter === $value ? 'true' : 'false' }}"
                    class="inline-flex items-center gap-2 rounded-full border px-4 py-1.5 text-sm font-medium transition {{ $filter === $value ? 'border-brand-600 bg-brand-600 text-white' : 'border-zinc-200 text-zinc-700 hover:bg-zinc-100 dark:border-zinc-700 dark:text-zinc-300 dark:hover:bg-zinc-800' }}">
                {{ $label }} <span class="rounded-full px-1.5 text-xs {{ $filter === $value ? 'bg-white/20' : 'bg-zinc-100 dark:bg-zinc-800' }}">{{ $n }}</span>
            </button>
        @endforeach
    </div>

    @if ($reports->isEmpty())
        <p class="rounded-2xl border border-dashed border-zinc-300 p-10 text-center text-sm text-zinc-500 dark:border-zinc-700" data-test="reports-empty">Nothing here{{ $filter === 'open' ? '. The queue is clear.' : '.' }}</p>
    @else
        <ul class="space-y-3" data-test="admin-reports">
            @foreach ($reports as $report)
                @php
                    $target = $report->reportable;
                    $isCar = $target instanceof \App\Models\Car;
                    $owner = $report->owner();
                    $sameTarget = $openCounts[$report->reportable_type.'#'.$report->reportable_id] ?? 0;
                @endphp
                <li wire:key="report-{{ $report->id }}" class="rounded-2xl border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900" data-test="report-{{ $report->id }}">
                    <div class="flex flex-col gap-3 lg:flex-row lg:items-start lg:justify-between">
                        <div class="min-w-0 space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <flux:badge size="sm" :color="$isCar ? 'sky' : 'violet'">{{ $isCar ? 'Listing' : 'Person' }}</flux:badge>
                                @if (! $target)
                                    <span class="text-zinc-500">Deleted</span>
                                @elseif ($isCar)
                                    <a href="{{ route('cars.show', $target) }}" target="_blank" class="font-display font-semibold text-zinc-900 hover:underline dark:text-white">{{ $target->title }}</a>
                                    <flux:badge size="sm" :color="$target->status->color()">{{ $target->status->label() }}</flux:badge>
                                @else
                                    <span class="font-display font-semibold text-zinc-900 dark:text-white">{{ $target->name }}</span>
                                @endif
                                @if ($report->status === 'open' && $sameTarget > 1)
                                    <flux:badge size="sm" color="red" data-test="repeat-{{ $report->id }}">{{ $sameTarget }} open reports</flux:badge>
                                @endif
                                @if ($owner?->isSuspended())
                                    <flux:badge size="sm" color="red" variant="outline">Owner suspended</flux:badge>
                                @endif
                            </div>
                            <p class="text-sm"><span class="font-medium">{{ $report->reasonLabel() }}</span>
                                <span class="text-zinc-500">· reported by {{ $report->reporter?->name ?? 'deleted user' }} {{ $report->created_at->diffForHumans() }}</span></p>
                            @if ($report->details)
                                <p class="rounded-lg bg-zinc-50 p-2 text-sm text-zinc-700 dark:bg-zinc-800/60 dark:text-zinc-300">{{ $report->details }}</p>
                            @endif
                            @if ($isCar && $owner)
                                <p class="text-xs text-zinc-500">Seller: {{ $owner->name }} ({{ $owner->email }})</p>
                            @endif
                            @if ($report->status !== 'open')
                                <p class="text-xs text-zinc-500">{{ ucfirst($report->status) }} {{ $report->resolved_at?->diffForHumans() }}{{ $report->resolver ? ' by '.$report->resolver->name : '' }}{{ $report->admin_note ? ': '.$report->admin_note : '' }}</p>
                            @endif
                        </div>

                        @if ($report->status === 'open' && $target)
                            <div class="flex shrink-0 flex-wrap gap-2">
                                <flux:button size="sm" variant="ghost" wire:click="start({{ $report->id }}, 'dismiss')" data-test="dismiss-{{ $report->id }}">Dismiss</flux:button>
                                @if ($isCar)
                                    <flux:button size="sm" variant="danger" icon="x-mark" wire:click="start({{ $report->id }}, 'takedown')" data-test="takedown-{{ $report->id }}">Take down</flux:button>
                                @endif
                                @if ($owner && ! $owner->isSuspended() && ! $owner->isAdmin())
                                    <flux:button size="sm" variant="danger" icon="no-symbol" wire:click="start({{ $report->id }}, 'suspend')" data-test="suspend-owner-{{ $report->id }}">Suspend owner</flux:button>
                                @endif
                            </div>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>

        {{ $reports->links() }}
    @endif

    <flux:modal name="act-on-report" class="w-full max-w-md">
        <form wire:submit="confirm" class="space-y-5">
            <div>
                <flux:heading size="lg">{{ ['dismiss' => 'Dismiss report', 'takedown' => 'Take down listing', 'suspend' => 'Suspend owner'][$action] ?? 'Review report' }}</flux:heading>
                <flux:subheading>
                    @if ($action === 'takedown') The listing is rejected and the seller sees your reason. They can fix it and resubmit.
                    @elseif ($action === 'suspend') {{ $acting?->owner()?->name }} is signed out, can't log in, and their live and pending listings are taken down.
                    @else Closes the report(s) without changing anything else.
                    @endif
                </flux:subheading>
            </div>
            <flux:textarea wire:model="note" :label="$action === 'takedown' ? 'Reason shown to the seller' : ($action === 'suspend' ? 'Reason (kept on record)' : 'Note (optional)')" rows="3" />
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Cancel</flux:button></flux:modal.close>
                <flux:button type="submit" :variant="$action === 'dismiss' ? 'primary' : 'danger'">Confirm</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
